/**
 * Frames: sortable grid, Media Library picker, parallel uploads, warnings.
 */
import { __, _n, sprintf } from '@wordpress/i18n';
import { useState, useRef, useMemo } from '@wordpress/element';
import { speak } from '@wordpress/a11y';
import {
	Button,
	DropdownMenu,
	DropZone,
	FormFileUpload,
	Notice,
} from '@wordpress/components';
import { media, upload, moreVertical, close } from '@wordpress/icons';

import * as api from '../api';
import {
	detectRows,
	frameFromAttachment,
	frameFromMedia,
	naturalCompare,
	resolveMode,
} from '../utils';

const CONCURRENCY = 3;

function move( list, from, to ) {
	if ( to < 0 || to >= list.length || from === to ) {
		return list;
	}
	const next = list.slice();
	const [ item ] = next.splice( from, 1 );
	next.splice( to, 0, item );
	return next;
}

export default function FramesPanel( { draft, edit, onShowFrame } ) {
	const frames = draft.frames;
	const [ uploads, setUploads ] = useState( [] );
	const [ dragIndex, setDragIndex ] = useState( null );
	const [ overIndex, setOverIndex ] = useState( null );
	const grid = useRef( null );

	const setFrames = ( next, group ) =>
		edit(
			( d ) => ( {
				...d,
				frames: typeof next === 'function' ? next( d.frames ) : next,
			} ),
			group
		);

	const openLibrary = () => {
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}
		const frame = window.wp.media( {
			title: __( 'Choose images', 'pg-360-generator' ),
			button: { text: __( 'Add to 360° view', 'pg-360-generator' ) },
			library: { type: 'image' },
			multiple: 'add',
		} );
		frame.on( 'select', () => {
			const picked = frame
				.state()
				.get( 'selection' )
				.toJSON()
				.map( frameFromAttachment )
				.sort( ( a, b ) => naturalCompare( a.filename, b.filename ) );
			setFrames( ( list ) => [ ...list, ...picked ] );
			speak(
				sprintf(
					/* translators: %d: number of images. */
					_n(
						'%d image added.',
						'%d images added.',
						picked.length,
						'pg-360-generator'
					),
					picked.length
				)
			);
		} );
		frame.open();
	};

	/**
	 * Upload files a few at a time; frames are added in file-name order.
	 * @param files
	 */
	const uploadFiles = async ( files ) => {
		const images = Array.from( files )
			.filter( ( f ) => /^image\//.test( f.type ) )
			.sort( ( a, b ) => naturalCompare( a.name, b.name ) );
		if ( ! images.length ) {
			return;
		}
		const batch = images.map( ( file ) => ( {
			id: `${ file.name }-${ Math.random().toString( 36 ).slice( 2 ) }`,
			file,
			status: 'queued',
			error: '',
			result: null,
		} ) );
		setUploads( ( list ) => [
			...list.filter( ( u ) => u.status !== 'done' ),
			...batch,
		] );
		await runQueue( batch );
	};

	const runQueue = async ( batch ) => {
		const update = ( item, patch ) => {
			Object.assign( item, patch );
			setUploads( ( list ) =>
				list.map( ( u ) => ( u.id === item.id ? { ...item } : u ) )
			);
		};
		let next = 0;
		const worker = async () => {
			while ( next < batch.length ) {
				const item = batch[ next++ ];
				update( item, { status: 'uploading', error: '' } );
				try {
					const result = await api.uploadFile( item.file );
					update( item, {
						status: 'done',
						result: frameFromMedia( result ),
					} );
				} catch ( e ) {
					update( item, {
						status: 'error',
						error: api.errorMessage(
							e,
							__( 'Upload failed.', 'pg-360-generator' )
						),
					} );
				}
			}
		};
		await Promise.all(
			Array.from(
				{ length: Math.min( CONCURRENCY, batch.length ) },
				worker
			)
		);
		const added = batch
			.filter( ( u ) => u.status === 'done' )
			.map( ( u ) => u.result );
		if ( added.length ) {
			setFrames( ( list ) => [ ...list, ...added ] );
			setUploads( ( list ) =>
				list.filter(
					( u ) => ! batch.includes( u ) || u.status !== 'done'
				)
			);
		}
		const failed = batch.filter( ( u ) => u.status === 'error' ).length;
		speak(
			failed
				? sprintf(
						/* translators: 1: uploaded count, 2: failed count. */
						__( '%1$d uploaded, %2$d failed.', 'pg-360-generator' ),
						added.length,
						failed
					)
				: sprintf(
						/* translators: %d: number of images. */
						_n(
							'%d image uploaded.',
							'%d images uploaded.',
							added.length,
							'pg-360-generator'
						),
						added.length
					)
		);
	};

	const retry = () => {
		const failed = uploads.filter( ( u ) => u.status === 'error' );
		runQueue( failed );
	};

	const remove = ( index ) => {
		setFrames( ( list ) => list.filter( ( _, i ) => i !== index ) );
		speak( __( 'Image removed.', 'pg-360-generator' ) );
	};

	const onTileKeyDown = ( e, index ) => {
		if ( e.altKey && ( e.key === 'ArrowLeft' || e.key === 'ArrowRight' ) ) {
			e.preventDefault();
			const to = index + ( e.key === 'ArrowLeft' ? -1 : 1 );
			if ( to < 0 || to >= frames.length ) {
				return;
			}
			setFrames( ( list ) => move( list, index, to ) );
			speak(
				sprintf(
					/* translators: 1: new position, 2: number of images. */
					__( 'Moved to position %1$d of %2$d.', 'pg-360-generator' ),
					to + 1,
					frames.length
				)
			);
			// Keep focus on the moved tile.
			window.requestAnimationFrame( () => {
				const tiles =
					grid.current &&
					grid.current.querySelectorAll( '.pg360-frame-tile' );
				if ( tiles && tiles[ to ] ) {
					tiles[ to ].focus();
				}
			} );
		} else if ( e.key === 'Delete' || e.key === 'Backspace' ) {
			e.preventDefault();
			remove( index );
		} else if ( e.key === 'Enter' || e.key === ' ' ) {
			e.preventDefault();
			onShowFrame( index );
		}
	};

	const rows = Math.max( 1, parseInt( draft.NoOfLayer, 10 ) || 1 );
	const mode = resolveMode( draft.Mode, frames.length );
	const warnings = useMemo( () => {
		const list = [];
		if ( mode === 'spin' && rows > 1 && frames.length % rows !== 0 ) {
			list.push(
				sprintf(
					/* translators: 1: number of images, 2: number of rows, 3: images that will be ignored. */
					__(
						'%1$d images do not split evenly into %2$d rows: the last %3$d will not be shown.',
						'pg-360-generator'
					),
					frames.length,
					rows,
					frames.length % rows
				)
			);
		}
		const sized = frames.filter( ( f ) => f.width && f.height );
		const ratios = new Set(
			sized.map( ( f ) => ( f.width / f.height ).toFixed( 2 ) )
		);
		if ( mode === 'spin' && ratios.size > 1 ) {
			list.push(
				__(
					'The images have different shapes. The view may jump while it turns; use photos of the same size.',
					'pg-360-generator'
				)
			);
		}
		if (
			mode === 'sphere' &&
			sized[ 0 ] &&
			Math.abs( sized[ 0 ].width / sized[ 0 ].height - 2 ) > 0.05
		) {
			list.push(
				__(
					'A 360° photo should be twice as wide as it is tall (2:1).',
					'pg-360-generator'
				)
			);
		}
		if (
			( mode === 'panorama' || mode === 'sphere' || mode === 'still' ) &&
			frames.length > 1
		) {
			list.push(
				__(
					'This mode shows only the first image.',
					'pg-360-generator'
				)
			);
		}
		return list;
	}, [ frames, rows, mode ] );

	const detected = useMemo(
		() => detectRows( frames.map( ( f ) => f.filename ) ),
		[ frames ]
	);

	const active = uploads.filter(
		( u ) => u.status === 'queued' || u.status === 'uploading'
	).length;
	const failedUploads = uploads.filter( ( u ) => u.status === 'error' );

	return (
		<div className="pg360-frames">
			<DropZone
				onFilesDrop={ uploadFiles }
				label={ __( 'Drop images to upload', 'pg-360-generator' ) }
			/>
			<div className="pg360-frames-actions">
				<Button
					variant="secondary"
					icon={ media }
					className="pg360-frames-add"
					onClick={ openLibrary }
				>
					{ __( 'Media Library', 'pg-360-generator' ) }
				</Button>
				<FormFileUpload
					accept="image/*"
					multiple
					onChange={ ( e ) => {
						uploadFiles( e.target.files );
						e.target.value = '';
					} }
					render={ ( { openFileDialog } ) => (
						<Button
							variant="secondary"
							icon={ upload }
							onClick={ openFileDialog }
						>
							{ __( 'Upload', 'pg-360-generator' ) }
						</Button>
					) }
				/>
				<DropdownMenu
					icon={ moreVertical }
					label={ __( 'More image actions', 'pg-360-generator' ) }
					disabled={ frames.length < 2 }
					controls={ [
						{
							title: __(
								'Sort by file name',
								'pg-360-generator'
							),
							onClick: () =>
								setFrames( ( list ) =>
									list
										.slice()
										.sort( ( a, b ) =>
											naturalCompare(
												a.filename,
												b.filename
											)
										)
								),
						},
						{
							title: __( 'Reverse order', 'pg-360-generator' ),
							onClick: () =>
								setFrames( ( list ) => list.slice().reverse() ),
						},
						{
							title: __(
								'Remove all images',
								'pg-360-generator'
							),
							onClick: () => setFrames( [] ),
						},
					] }
				/>
			</div>

			{ active > 0 && (
				<p className="pg360-upload-status" role="status">
					{ sprintf(
						/* translators: %d: number of files. */
						_n(
							'Uploading %d image…',
							'Uploading %d images…',
							active,
							'pg-360-generator'
						),
						active
					) }
				</p>
			) }
			{ failedUploads.length > 0 && (
				<Notice status="error" isDismissible={ false }>
					<ul className="pg360-upload-errors">
						{ failedUploads.map( ( u ) => (
							<li key={ u.id }>
								<strong>{ u.file.name }</strong>: { u.error }
							</li>
						) ) }
					</ul>
					<Button
						variant="secondary"
						size="compact"
						onClick={ retry }
						disabled={ active > 0 }
					>
						{ __( 'Retry', 'pg-360-generator' ) }
					</Button>{ ' ' }
					<Button
						variant="tertiary"
						size="compact"
						onClick={ () =>
							setUploads( ( list ) =>
								list.filter( ( u ) => u.status !== 'error' )
							)
						}
					>
						{ __( 'Dismiss', 'pg-360-generator' ) }
					</Button>
				</Notice>
			) }

			{ frames.length > 0 ? (
				<>
					<p className="pg360-frames-help" id="pg360-frames-help">
						{ __(
							'Drag to reorder. With the keyboard: Alt + arrow keys move an image, Delete removes it, Enter shows it in the preview.',
							'pg-360-generator'
						) }
					</p>
					<ol className="pg360-frame-grid" ref={ grid }>
						{ frames.map( ( frame, index ) => (
							// eslint-disable-next-line jsx-a11y/no-noninteractive-element-interactions -- Focusable, labelled tile with documented keyboard shortcuts.
							<li
								key={ frame.key }
								className={ `pg360-frame-tile${ dragIndex === index ? ' is-dragging' : '' }${ overIndex === index ? ' is-over' : '' }` }
								tabIndex={ 0 }
								draggable
								aria-describedby="pg360-frames-help"
								aria-label={ sprintf(
									/* translators: 1: position, 2: file name. */
									__(
										'Image %1$d: %2$s',
										'pg-360-generator'
									),
									index + 1,
									frame.filename || frame.url
								) }
								onKeyDown={ ( e ) => onTileKeyDown( e, index ) }
								onClick={ () => onShowFrame( index ) }
								onDragStart={ ( e ) => {
									setDragIndex( index );
									e.dataTransfer.effectAllowed = 'move';
									e.dataTransfer.setData(
										'text/plain',
										String( index )
									);
								} }
								onDragOver={ ( e ) => {
									if ( dragIndex === null ) {
										return;
									}
									e.preventDefault();
									setOverIndex( index );
								} }
								onDrop={ ( e ) => {
									if ( dragIndex === null ) {
										return;
									}
									e.preventDefault();
									e.stopPropagation();
									setFrames( ( list ) =>
										move( list, dragIndex, index )
									);
									setDragIndex( null );
									setOverIndex( null );
								} }
								onDragEnd={ () => {
									setDragIndex( null );
									setOverIndex( null );
								} }
							>
								<img
									src={ frame.thumb }
									alt=""
									loading="lazy"
									draggable={ false }
								/>
								<span className="pg360-frame-num">
									{ index + 1 }
								</span>
								<Button
									className="pg360-frame-remove"
									icon={ close }
									size="small"
									label={ __(
										'Remove image',
										'pg-360-generator'
									) }
									tabIndex={ -1 }
									onClick={ ( e ) => {
										e.stopPropagation();
										remove( index );
									} }
								/>
							</li>
						) ) }
					</ol>
					<p className="pg360-frames-summary">
						{ mode === 'spin'
							? sprintf(
									/* translators: 1: rows, 2: images per row. */
									_n(
										'%1$d row of %2$d images',
										'%1$d rows of %2$d images',
										rows,
										'pg-360-generator'
									),
									rows,
									Math.floor( frames.length / rows )
								)
							: '' }
					</p>
				</>
			) : (
				<p className="pg360-frames-empty">
					{ __(
						'No images yet. Drop files here, upload them, or pick them from the Media Library.',
						'pg-360-generator'
					) }
				</p>
			) }

			{ detected > 1 && detected !== rows && (
				<Notice status="info" isDismissible={ false }>
					{ sprintf(
						/* translators: %d: number of rows. */
						__(
							'The file names look like %d rows of photos.',
							'pg-360-generator'
						),
						detected
					) }{ ' ' }
					<Button
						variant="link"
						onClick={ () =>
							edit( { NoOfLayer: detected, Mode: 'spin' } )
						}
					>
						{ __( 'Use them', 'pg-360-generator' ) }
					</Button>
				</Notice>
			) }
			{ warnings.map( ( w ) => (
				<Notice key={ w } status="warning" isDismissible={ false }>
					{ w }
				</Notice>
			) ) }
		</div>
	);
}
