/**
 * Project editor: live preview on the left, settings sidebar on the right.
 */
import { __, sprintf } from '@wordpress/i18n';
import {
	useState,
	useEffect,
	useReducer,
	useCallback,
	useMemo,
	useRef,
} from '@wordpress/element';
import { useDispatch } from '@wordpress/data';
import { store as noticesStore } from '@wordpress/notices';
import {
	Button,
	Notice,
	PanelBody,
	Spinner,
	TextControl,
} from '@wordpress/components';
import { useCopyToClipboard } from '@wordpress/compose';
import { arrowLeft, undo, redo, copy } from '@wordpress/icons';

import * as api from '../api';
import { historyReducer, initialHistory } from '../history';
import {
	draftToPayload,
	isTypingTarget,
	newDraft,
	projectToDraft,
	shortcodeFor,
} from '../utils';
import Preview from './Preview';
import FramesPanel from './FramesPanel';
import HotspotsPanel from './HotspotsPanel';
import { BehaviorPanel, LookPanel, CommercePanel } from './SettingsPanels';

function ShortcodeButton( { id } ) {
	const { createSuccessNotice } = useDispatch( noticesStore );
	const ref = useCopyToClipboard( shortcodeFor( id ), () =>
		createSuccessNotice( __( 'Shortcode copied.', 'pg-360-generator' ), {
			type: 'snackbar',
		} )
	);
	return (
		<Button
			ref={ ref }
			variant="tertiary"
			icon={ copy }
			className="pg360-shortcode"
		>
			<code>{ shortcodeFor( id ) }</code>
		</Button>
	);
}

export default function Editor( { projectId, preset, navigate, setGuard } ) {
	const [ id, setId ] = useState( projectId );
	const [ loading, setLoading ] = useState( !! projectId );
	const [ loadError, setLoadError ] = useState( '' );
	const [ canEdit, setCanEdit ] = useState( true );
	const [ history, dispatch ] = useReducer( historyReducer, null, () =>
		initialHistory( projectId ? null : newDraft( preset ) )
	);
	const [ savedJson, setSavedJson ] = useState( () =>
		projectId ? '' : JSON.stringify( newDraft( preset ) )
	);
	const [ saving, setSaving ] = useState( false );
	const [ position, setPosition ] = useState( { frame: 0, row: 0 } );
	const [ selectedHotspot, setSelectedHotspot ] = useState( null );
	const [ placing, setPlacing ] = useState( false );
	const previewRef = useRef( null );
	const { createSuccessNotice, createErrorNotice } =
		useDispatch( noticesStore );

	const draft = history.present;
	const dirty = !! draft && JSON.stringify( draft ) !== savedJson;
	const isNew = ! id;

	// Load an existing project.
	useEffect( () => {
		if ( ! projectId ) {
			return;
		}
		api.getProject( projectId )
			.then( ( project ) => {
				const loaded = projectToDraft( project );
				dispatch( { type: 'reset', draft: loaded } );
				setSavedJson( JSON.stringify( loaded ) );
				setCanEdit( project.CanEdit !== false );
				setLoading( false );
			} )
			.catch( ( e ) => {
				setLoadError(
					api.errorMessage(
						e,
						__(
							'This 360° view could not be loaded.',
							'pg-360-generator'
						)
					)
				);
				setLoading( false );
			} );
	}, [ projectId ] );

	const edit = useCallback(
		( update, group ) => dispatch( { type: 'edit', update, group } ),
		[]
	);

	const save = useCallback( async () => {
		if ( ! draft || saving || ! canEdit ) {
			return;
		}
		if ( ! draft.frames.length ) {
			createErrorNotice(
				__(
					'Add at least one image before saving.',
					'pg-360-generator'
				),
				{ type: 'snackbar' }
			);
			return;
		}
		setSaving( true );
		try {
			const payload = draftToPayload( draft );
			const project = isNew
				? await api.createProject( payload )
				: await api.updateProject( id, payload );
			const saved = projectToDraft( project );
			dispatch( { type: 'replace', draft: saved } );
			setSavedJson( JSON.stringify( saved ) );
			if ( isNew ) {
				setId( project.ID );
				// Swap the URL without remounting the editor.
				window.history.replaceState(
					{},
					'',
					`${ window.pg360Admin.urls.projects }&project=${ project.ID }`
				);
			}
			createSuccessNotice(
				isNew
					? __( '360° view created.', 'pg-360-generator' )
					: __( 'Changes saved.', 'pg-360-generator' ),
				{ type: 'snackbar' }
			);
		} catch ( e ) {
			createErrorNotice(
				api.errorMessage(
					e,
					__( 'Could not save.', 'pg-360-generator' )
				),
				{ type: 'snackbar' }
			);
		}
		setSaving( false );
	}, [
		draft,
		saving,
		canEdit,
		isNew,
		id,
		createErrorNotice,
		createSuccessNotice,
	] );

	// Keyboard: Ctrl/Cmd+S save, Ctrl/Cmd+Z undo, Shift+Ctrl/Cmd+Z or Ctrl+Y redo.
	useEffect( () => {
		const onKey = ( e ) => {
			const mod = e.ctrlKey || e.metaKey;
			if ( ! mod ) {
				return;
			}
			const key = e.key.toLowerCase();
			if ( key === 's' ) {
				e.preventDefault();
				save();
			} else if (
				( key === 'z' || key === 'y' ) &&
				! isTypingTarget( e.target )
			) {
				e.preventDefault();
				dispatch( {
					type: key === 'y' || e.shiftKey ? 'redo' : 'undo',
				} );
			}
		};
		document.addEventListener( 'keydown', onKey );
		return () => document.removeEventListener( 'keydown', onKey );
	}, [ save ] );

	// Warn before leaving with unsaved changes.
	useEffect( () => {
		const onBeforeUnload = ( e ) => {
			if ( dirty ) {
				e.preventDefault();
				e.returnValue = '';
			}
		};
		window.addEventListener( 'beforeunload', onBeforeUnload );
		setGuard( () =>
			dirty
				? // eslint-disable-next-line no-alert -- Native prompt matches the browser's own leave-page dialog.
					window.confirm(
						__(
							'You have unsaved changes. Leave anyway?',
							'pg-360-generator'
						)
					)
				: true
		);
		return () => {
			window.removeEventListener( 'beforeunload', onBeforeUnload );
			setGuard( null );
		};
	}, [ dirty, setGuard ] );

	const addHotspotAt = useCallback(
		( x, y ) => {
			const newId =
				draft.hotspots.reduce(
					( m, h ) => Math.max( m, h.AnnotationID || 0 ),
					0
				) + 1;
			edit( ( d ) => {
				return {
					...d,
					hotspots: [
						...d.hotspots,
						{
							AnnotationID: newId,
							AnnotationTitle: '',
							AnnotationText: '',
							AnnotationIcon: 'pin',
							AnnotationUrl: '',
							FrameIndex: position.frame,
							FrameEnd: null,
							RowIndex: position.row,
							PosX: Math.round( x * 100 ) / 100,
							PosY: Math.round( y * 100 ) / 100,
							AnnotationView:
								window.pg360Admin.settings &&
								window.pg360Admin.settings.hotspotAllFrames
									? 1
									: 0,
							AnnotationDisplay: 1,
						},
					],
				};
			} );
			setSelectedHotspot( newId );
			setPlacing( false );
		},
		[ edit, position, draft ]
	);

	const moveHotspot = useCallback(
		( hotspotId, x, y ) =>
			edit( ( d ) => ( {
				...d,
				hotspots: d.hotspots.map( ( h ) =>
					h.AnnotationID === hotspotId
						? {
								...h,
								PosX: Math.round( x * 100 ) / 100,
								PosY: Math.round( y * 100 ) / 100,
							}
						: h
				),
			} ) ),
		[ edit ]
	);

	const payload = useMemo(
		() => ( draft ? draftToPayload( draft ) : null ),
		[ draft ]
	);

	if ( loadError ) {
		return (
			<div className="pg360-editor-error">
				<Notice status="error" isDismissible={ false }>
					{ loadError }
				</Notice>
				<Button
					variant="secondary"
					icon={ arrowLeft }
					onClick={ () => navigate( 'projects' ) }
				>
					{ __( 'Back to all 360° views', 'pg-360-generator' ) }
				</Button>
			</div>
		);
	}

	if ( loading || ! draft ) {
		return (
			<div className="pg360-loading">
				<Spinner />
			</div>
		);
	}

	const readOnly = ! canEdit;

	return (
		<div className={ `pg360-editor${ readOnly ? ' is-read-only' : '' }` }>
			<div className="pg360-editor-bar">
				<Button
					icon={ arrowLeft }
					label={ __( 'All 360° views', 'pg-360-generator' ) }
					onClick={ () => navigate( 'projects' ) }
				/>
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					className="pg360-title-input"
					label={ __( 'Title', 'pg-360-generator' ) }
					hideLabelFromVision
					placeholder={ __( 'Add title', 'pg-360-generator' ) }
					value={ draft.ProjectName }
					maxLength={ 120 }
					disabled={ readOnly }
					onChange={ ( v ) => edit( { ProjectName: v }, 'title' ) }
				/>
				<div className="pg360-editor-bar-actions">
					{ ! isNew && <ShortcodeButton id={ id } /> }
					<Button
						icon={ undo }
						label={ __( 'Undo', 'pg-360-generator' ) }
						shortcut="Ctrl+Z"
						disabled={ ! history.past.length || readOnly }
						onClick={ () => dispatch( { type: 'undo' } ) }
					/>
					<Button
						icon={ redo }
						label={ __( 'Redo', 'pg-360-generator' ) }
						shortcut="Ctrl+Shift+Z"
						disabled={ ! history.future.length || readOnly }
						onClick={ () => dispatch( { type: 'redo' } ) }
					/>
					<span className="pg360-save-state" aria-live="polite">
						{ dirty
							? __( 'Unsaved changes', 'pg-360-generator' )
							: __( 'Saved', 'pg-360-generator' ) }
					</span>
					<Button
						variant="primary"
						__next40pxDefaultSize
						isBusy={ saving }
						disabled={
							saving || readOnly || ( ! dirty && ! isNew )
						}
						onClick={ save }
						shortcut="Ctrl+S"
					>
						{ isNew
							? __( 'Create', 'pg-360-generator' )
							: __( 'Save', 'pg-360-generator' ) }
					</Button>
				</div>
			</div>

			{ readOnly && (
				<Notice status="info" isDismissible={ false }>
					{ __(
						'This 360° view belongs to another user. You can look at it and copy its shortcode, but not change it.',
						'pg-360-generator'
					) }
				</Notice>
			) }

			<div className="pg360-editor-body">
				<div className="pg360-editor-preview">
					<Preview
						ref={ previewRef }
						projectId={ id }
						payload={ payload }
						selectedHotspot={ selectedHotspot }
						placing={ placing }
						readOnly={ readOnly }
						onPosition={ setPosition }
						onPlace={ addHotspotAt }
						onMoveHotspot={ moveHotspot }
						onSelectHotspot={ setSelectedHotspot }
						onCancelPlacing={ () => setPlacing( false ) }
						onAddFrames={ () =>
							document
								.querySelector( '.pg360-frames-add' )
								?.click()
						}
					/>
					<p className="pg360-preview-help">
						{ placing
							? __(
									'Click the image where the hotspot should go. Press Esc to cancel.',
									'pg-360-generator'
								)
							: __(
									'Drag to rotate. Drag a hotspot to move it. Use the arrow keys when the preview has focus.',
									'pg-360-generator'
								) }
					</p>
				</div>
				<div
					className="pg360-editor-sidebar"
					aria-label={ __( 'Settings', 'pg-360-generator' ) }
					role="region"
				>
					<fieldset
						disabled={ readOnly }
						className="pg360-sidebar-fieldset"
					>
						<PanelBody
							title={ sprintf(
								/* translators: %d: number of frames. */
								__( 'Images (%d)', 'pg-360-generator' ),
								draft.frames.length
							) }
							initialOpen
						>
							<FramesPanel
								draft={ draft }
								edit={ edit }
								onShowFrame={ ( index ) =>
									previewRef.current &&
									previewRef.current.showFrame( index )
								}
							/>
						</PanelBody>
						<PanelBody
							title={ sprintf(
								/* translators: %d: number of hotspots. */
								__( 'Hotspots (%d)', 'pg-360-generator' ),
								draft.hotspots.length
							) }
							initialOpen={ false }
						>
							<HotspotsPanel
								draft={ draft }
								edit={ edit }
								position={ position }
								selected={ selectedHotspot }
								onSelect={ setSelectedHotspot }
								placing={ placing }
								onPlace={ () => setPlacing( ( p ) => ! p ) }
								onGoTo={ ( frame, row ) =>
									previewRef.current &&
									previewRef.current.goTo( frame, row )
								}
							/>
						</PanelBody>
						<PanelBody
							title={ __( 'Behavior', 'pg-360-generator' ) }
							initialOpen={ false }
						>
							<BehaviorPanel draft={ draft } edit={ edit } />
						</PanelBody>
						<PanelBody
							title={ __( 'Look', 'pg-360-generator' ) }
							initialOpen={ false }
						>
							<LookPanel draft={ draft } edit={ edit } />
						</PanelBody>
						<PanelBody
							title={ __(
								'Sale badge & overlay',
								'pg-360-generator'
							) }
							initialOpen={ false }
						>
							<CommercePanel draft={ draft } edit={ edit } />
						</PanelBody>
					</fieldset>
				</div>
			</div>
		</div>
	);
}
