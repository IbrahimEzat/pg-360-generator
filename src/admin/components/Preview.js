/**
 * Live preview: server-rendered viewer markup for the unsaved draft.
 *
 * The markup comes from Pg360_Renderer (via /pg360/v1/preview), so it matches
 * the front end exactly. Hotspot-only edits are applied to the running viewer
 * without a request. Hotspots can be dragged, and clicking the image places a
 * new hotspot while `placing` is on.
 */
import { __ } from '@wordpress/i18n';
import {
	forwardRef,
	useEffect,
	useImperativeHandle,
	useRef,
	useState,
} from '@wordpress/element';
import { Button, Placeholder, Spinner, Notice } from '@wordpress/components';
import { image as imageIcon } from '@wordpress/icons';

import * as api from '../api';

const DEBOUNCE = 350;

function Preview(
	{
		projectId,
		payload,
		selectedHotspot,
		placing,
		readOnly,
		onPosition,
		onPlace,
		onMoveHotspot,
		onSelectHotspot,
		onCancelPlacing,
		onAddFrames,
	},
	ref
) {
	const box = useRef( null );
	const viewer = useRef( null );
	const position = useRef( { frame: 0, row: 0 } );
	const latest = useRef( {} );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );

	latest.current = {
		payload,
		selectedHotspot,
		placing,
		readOnly,
		onPosition,
		onPlace,
		onMoveHotspot,
		onSelectHotspot,
		onCancelPlacing,
	};

	const hasFrames = !! ( payload && payload.frames.length );
	// Everything except hotspots: a change here needs new markup.
	const markupKey = hasFrames
		? JSON.stringify( { ...payload, hotspots: undefined } )
		: '';
	const hotspotsKey = payload ? JSON.stringify( payload.hotspots ) : '';

	useImperativeHandle( ref, () => ( {
		goTo( frame, row ) {
			if ( viewer.current && viewer.current.goTo ) {
				viewer.current.goTo( frame, row );
			}
		},
		showFrame( index ) {
			const v = viewer.current;
			if ( v && v.perRow ) {
				v.goTo( index % v.perRow, Math.floor( index / v.perRow ) );
			}
		},
	} ) );

	const markSelected = () => {
		if ( ! box.current ) {
			return;
		}
		box.current.querySelectorAll( '.pg360-hotspot' ).forEach( ( pin ) => {
			pin.classList.toggle(
				'is-selected',
				String( latest.current.selectedHotspot ) ===
					pin.getAttribute( 'data-hotspot-id' )
			);
		} );
	};

	const applyHotspots = () => {
		const v = viewer.current;
		if ( ! v || ! v.config ) {
			return;
		}
		v.config.annotations = latest.current.payload.hotspots.map( ( h ) => ( {
			...h,
			// Hidden hotspots stay visible (faded) in the editor so they can be found.
			AnnotationDisplay: 1,
			hiddenInEditor: ! h.AnnotationDisplay,
		} ) );
		v.renderHotspots();
		box.current.querySelectorAll( '.pg360-hotspot' ).forEach( ( pin ) => {
			const h = latest.current.payload.hotspots.find(
				( x ) =>
					String( x.AnnotationID ) ===
					pin.getAttribute( 'data-hotspot-id' )
			);
			pin.classList.toggle(
				'is-hidden-hotspot',
				!! ( h && ! h.AnnotationDisplay )
			);
		} );
		markSelected();
	};

	// Fetch new markup when settings or frames change.
	useEffect( () => {
		if ( ! hasFrames ) {
			if ( viewer.current ) {
				viewer.current.destroy();
				viewer.current = null;
			}
			return undefined;
		}
		const controller = new window.AbortController();
		const timer = setTimeout( () => {
			setBusy( true );
			api.previewProject(
				{ ...latest.current.payload, project_id: projectId || 0 },
				controller.signal
			)
				.then( ( res ) => {
					setBusy( false );
					setError( '' );
					mount( res.html );
				} )
				.catch( ( e ) => {
					if ( e && e.name === 'AbortError' ) {
						return;
					}
					setBusy( false );
					setError(
						api.errorMessage(
							e,
							__(
								'The preview could not be updated.',
								'pg-360-generator'
							)
						)
					);
				} );
		}, DEBOUNCE );
		return () => {
			clearTimeout( timer );
			controller.abort();
		};
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ markupKey, projectId ] );

	// Hotspot edits: update the running viewer.
	useEffect( () => {
		applyHotspots();
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ hotspotsKey ] );

	useEffect( markSelected, [ selectedHotspot ] );

	useEffect( () => () => viewer.current && viewer.current.destroy(), [] );

	function mount( html ) {
		const container =
			box.current && box.current.querySelector( '.pg360-preview-mount' );
		if ( ! container ) {
			return;
		}
		if ( viewer.current ) {
			viewer.current.destroy();
			viewer.current = null;
		}
		container.innerHTML = html;
		const wrapper = container.querySelector( '.pg360-wrapper' );
		if ( ! wrapper || ! window.PG360 ) {
			return;
		}
		wrapper.style.width = '100%';
		const v = window.PG360.initElement( wrapper );
		viewer.current = v;
		if ( ! v ) {
			return;
		}
		v.pause();
		const restore = { ...position.current };
		wrapper.addEventListener( 'pg360:ready', () => {
			applyHotspots();
			if ( restore.frame || restore.row ) {
				v.goTo( restore.frame, restore.row );
			}
		} );
		wrapper.addEventListener( 'pg360:frameChange', ( e ) => {
			position.current = { frame: e.detail.frame, row: e.detail.row };
			latest.current.onPosition( position.current );
		} );
	}

	// Pointer handling: drag hotspots, place new ones.
	useEffect( () => {
		const el = box.current;
		if ( ! el ) {
			return undefined;
		}
		let drag = null;
		let down = null;
		let swallowClick = false;

		const onPointerDown = ( e ) => {
			down = { x: e.clientX, y: e.clientY };
			const pin = e.target.closest( '.pg360-hotspot' );
			if ( ! pin || latest.current.readOnly || ! viewer.current ) {
				return;
			}
			drag = {
				pin,
				id: parseInt( pin.getAttribute( 'data-hotspot-id' ), 10 ),
				x: e.clientX,
				y: e.clientY,
				moved: false,
				pos: null,
			};
			pin.setPointerCapture( e.pointerId );
			e.stopPropagation();
		};
		const onPointerMove = ( e ) => {
			if ( ! drag ) {
				return;
			}
			if (
				! drag.moved &&
				Math.hypot( e.clientX - drag.x, e.clientY - drag.y ) < 4
			) {
				return;
			}
			drag.moved = true;
			const pos = viewer.current.clientToImage( e.clientX, e.clientY );
			if ( ! pos ) {
				return;
			}
			drag.pos = pos;
			const at = viewer.current.project( pos.x, pos.y );
			if ( at ) {
				drag.pin.style.left = `${ at.left }px`;
				drag.pin.style.top = `${ at.top }px`;
			}
			drag.pin.classList.add( 'is-dragging' );
		};
		const onPointerUp = () => {
			if ( ! drag ) {
				return;
			}
			const d = drag;
			drag = null;
			d.pin.classList.remove( 'is-dragging' );
			if ( d.moved ) {
				swallowClick = true;
				if ( d.pos ) {
					latest.current.onMoveHotspot( d.id, d.pos.x, d.pos.y );
				}
			} else {
				latest.current.onSelectHotspot( d.id );
			}
		};
		const onClick = ( e ) => {
			if ( swallowClick ) {
				swallowClick = false;
				e.stopPropagation();
				e.preventDefault();
				return;
			}
			if ( ! latest.current.placing || ! viewer.current ) {
				return;
			}
			if (
				! e.target.closest( '.pg360-stage' ) ||
				e.target.closest( '.pg360-hotspot' )
			) {
				return;
			}
			if (
				down &&
				Math.hypot( e.clientX - down.x, e.clientY - down.y ) > 5
			) {
				return; // That was a drag to rotate.
			}
			const pos = viewer.current.clientToImage( e.clientX, e.clientY );
			if ( pos ) {
				e.stopPropagation();
				latest.current.onPlace( pos.x, pos.y );
			}
		};
		const onKey = ( e ) => {
			if ( e.key === 'Escape' && latest.current.placing ) {
				latest.current.onCancelPlacing();
			}
		};
		el.addEventListener( 'pointerdown', onPointerDown, true );
		el.addEventListener( 'pointermove', onPointerMove, true );
		el.addEventListener( 'pointerup', onPointerUp, true );
		el.addEventListener( 'pointercancel', onPointerUp, true );
		el.addEventListener( 'click', onClick, true );
		document.addEventListener( 'keydown', onKey );
		return () => {
			el.removeEventListener( 'pointerdown', onPointerDown, true );
			el.removeEventListener( 'pointermove', onPointerMove, true );
			el.removeEventListener( 'pointerup', onPointerUp, true );
			el.removeEventListener( 'pointercancel', onPointerUp, true );
			el.removeEventListener( 'click', onClick, true );
			document.removeEventListener( 'keydown', onKey );
		};
	}, [] );

	return (
		<div
			ref={ box }
			className={ `pg360-preview${ placing ? ' is-placing' : '' }${ busy ? ' is-busy' : '' }` }
		>
			{ ! hasFrames && (
				<Placeholder
					icon={ imageIcon }
					label={ __( 'Add your images', 'pg-360-generator' ) }
					instructions={ __(
						'Upload or choose the photos for this view. For a spin, use 12–72 photos taken all the way around the object; for a panorama or 360° photo, use one image.',
						'pg-360-generator'
					) }
				>
					<Button
						variant="primary"
						onClick={ onAddFrames }
						disabled={ readOnly }
					>
						{ __( 'Add images', 'pg-360-generator' ) }
					</Button>
				</Placeholder>
			) }
			<div className="pg360-preview-mount" hidden={ ! hasFrames } />
			{ busy && (
				<div className="pg360-preview-busy" aria-hidden="true">
					<Spinner />
				</div>
			) }
			{ error && (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) }
		</div>
	);
}

export default forwardRef( Preview );
