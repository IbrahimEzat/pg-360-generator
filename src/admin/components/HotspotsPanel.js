/**
 * Hotspots: list with inline editing, icon picker, visibility range.
 */
import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useRef } from '@wordpress/element';
import {
	Button,
	SelectControl,
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';
import { plus, trash, copy, mapMarker } from '@wordpress/icons';

import { resolveMode } from '../utils';

const ICONS = {
	pin: '<circle cx="12" cy="12" r="4" fill="currentColor"/>',
	info: '<path d="M12 11v6M12 7.5v.01" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>',
	tag: '<path d="M4 12V5h7l9 9-7 7-9-9z" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="8.5" cy="8.5" r="1.4" fill="currentColor"/>',
	star: '<path d="M12 4l2.4 5 5.4.6-4 3.7 1.1 5.4L12 16l-4.9 2.7 1.1-5.4-4-3.7 5.4-.6z" fill="currentColor"/>',
	cart: '<path d="M4 5h2l2 10h9l2-7H7" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="9.5" cy="19" r="1.4" fill="currentColor"/><circle cx="16.5" cy="19" r="1.4" fill="currentColor"/>',
	plus: '<path d="M12 6v12M6 12h12" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/>',
};

const ICON_LABELS = () => ( {
	pin: __( 'Dot', 'pg-360-generator' ),
	info: __( 'Info', 'pg-360-generator' ),
	tag: __( 'Tag', 'pg-360-generator' ),
	star: __( 'Star', 'pg-360-generator' ),
	cart: __( 'Cart', 'pg-360-generator' ),
	plus: __( 'Plus', 'pg-360-generator' ),
} );

function HotspotIcon( { name } ) {
	return (
		<svg
			viewBox="0 0 24 24"
			width="16"
			height="16"
			aria-hidden="true"
			focusable="false"
			// Static SVG from the list above, not user input.
			dangerouslySetInnerHTML={ { __html: ICONS[ name ] || ICONS.pin } }
		/>
	);
}

function visibility( h ) {
	if ( Number( h.AnnotationView ) ) {
		return 'all';
	}
	return h.FrameEnd !== null && h.FrameEnd !== undefined ? 'range' : 'frame';
}

export default function HotspotsPanel( {
	draft,
	edit,
	position,
	selected,
	onSelect,
	placing,
	onPlace,
	onGoTo,
} ) {
	const listRef = useRef( null );
	const mode = resolveMode( draft.Mode, draft.frames.length );
	const isSpin = mode === 'spin';
	const rows = Math.max( 1, parseInt( draft.NoOfLayer, 10 ) || 1 );
	const perRow = Math.max( 1, Math.floor( draft.frames.length / rows ) );
	const labels = ICON_LABELS();

	// Scroll the selected hotspot into view (e.g. after clicking its pin).
	useEffect( () => {
		const item =
			listRef.current &&
			listRef.current.querySelector( `[data-id="${ selected }"]` );
		if ( item ) {
			item.scrollIntoView( { block: 'nearest' } );
		}
	}, [ selected ] );

	const update = ( id, patch, group ) =>
		edit(
			( d ) => ( {
				...d,
				hotspots: d.hotspots.map( ( h ) =>
					h.AnnotationID === id ? { ...h, ...patch } : h
				),
			} ),
			group ? `hotspot-${ id }-${ group }` : undefined
		);

	const remove = ( id ) => {
		edit( ( d ) => ( {
			...d,
			hotspots: d.hotspots.filter( ( h ) => h.AnnotationID !== id ),
		} ) );
		onSelect( null );
	};

	const duplicate = ( h ) => {
		const newId =
			draft.hotspots.reduce(
				( m, x ) => Math.max( m, x.AnnotationID || 0 ),
				0
			) + 1;
		edit( ( d ) => ( {
			...d,
			hotspots: [
				...d.hotspots,
				{
					...h,
					AnnotationID: newId,
					PosX: Math.min( 100, h.PosX + 3 ),
					PosY: Math.min( 100, h.PosY + 3 ),
				},
			],
		} ) );
		onSelect( newId );
	};

	const where = ( h ) => {
		if ( ! isSpin ) {
			return '';
		}
		const v = visibility( h );
		if ( v === 'all' ) {
			return __( 'All frames', 'pg-360-generator' );
		}
		const rowText =
			rows > 1
				? sprintf(
						/* translators: %d: row number. */ __(
							', row %d',
							'pg-360-generator'
						),
						h.RowIndex + 1
					)
				: '';
		if ( v === 'range' ) {
			return (
				sprintf(
					/* translators: 1: first frame, 2: last frame. */
					__( 'Frames %1$d–%2$d', 'pg-360-generator' ),
					h.FrameIndex + 1,
					h.FrameEnd + 1
				) + rowText
			);
		}
		return (
			sprintf(
				/* translators: %d: frame number. */ __(
					'Frame %d',
					'pg-360-generator'
				),
				h.FrameIndex + 1
			) + rowText
		);
	};

	return (
		<div className="pg360-hotspots">
			<Button
				variant={ placing ? 'primary' : 'secondary' }
				icon={ plus }
				onClick={ onPlace }
				disabled={ ! draft.frames.length }
				aria-pressed={ placing }
			>
				{ placing
					? __( 'Click the preview…', 'pg-360-generator' )
					: __( 'Add hotspot', 'pg-360-generator' ) }
			</Button>
			{ isSpin && (
				<p className="pg360-hint-text">
					{ sprintf(
						/* translators: 1: frame number, 2: row number. */
						__(
							'New hotspots go on the frame shown in the preview (now frame %1$d, row %2$d).',
							'pg-360-generator'
						),
						position.frame + 1,
						position.row + 1
					) }
				</p>
			) }

			{ ! draft.hotspots.length && (
				<p className="pg360-hint-text">
					{ __(
						'Hotspots are clickable markers with a title, a description and an optional link: point out features, materials or prices.',
						'pg-360-generator'
					) }
				</p>
			) }

			<ul className="pg360-hotspot-list" ref={ listRef }>
				{ draft.hotspots.map( ( h ) => {
					const open = selected === h.AnnotationID;
					const v = visibility( h );
					return (
						<li
							key={ h.AnnotationID }
							data-id={ h.AnnotationID }
							className={ `pg360-hotspot-item${ open ? ' is-open' : '' }` }
						>
							<button
								type="button"
								className="pg360-hotspot-summary"
								aria-expanded={ open }
								onClick={ () => {
									onSelect( open ? null : h.AnnotationID );
									if ( ! open && isSpin && v !== 'all' ) {
										onGoTo( h.FrameIndex, h.RowIndex );
									}
								} }
							>
								<span className="pg360-hotspot-icon">
									<HotspotIcon name={ h.AnnotationIcon } />
								</span>
								<span className="pg360-hotspot-name">
									{ h.AnnotationTitle ||
										__(
											'Untitled hotspot',
											'pg-360-generator'
										) }
								</span>
								<span className="pg360-hotspot-where">
									{ where( h ) }
								</span>
								{ ! Number( h.AnnotationDisplay ) && (
									<span className="pg360-hotspot-off">
										{ __( 'Hidden', 'pg-360-generator' ) }
									</span>
								) }
							</button>
							{ open && (
								<div className="pg360-hotspot-fields">
									<TextControl
										__nextHasNoMarginBottom
										__next40pxDefaultSize
										label={ __(
											'Title',
											'pg-360-generator'
										) }
										value={ h.AnnotationTitle }
										maxLength={ 120 }
										onChange={ ( val ) =>
											update(
												h.AnnotationID,
												{ AnnotationTitle: val },
												'title'
											)
										}
									/>
									<TextareaControl
										__nextHasNoMarginBottom
										label={ __(
											'Description',
											'pg-360-generator'
										) }
										value={ h.AnnotationText }
										rows={ 3 }
										onChange={ ( val ) =>
											update(
												h.AnnotationID,
												{ AnnotationText: val },
												'text'
											)
										}
									/>
									<TextControl
										__nextHasNoMarginBottom
										__next40pxDefaultSize
										type="url"
										label={ __(
											'Link (optional)',
											'pg-360-generator'
										) }
										placeholder="https://"
										value={ h.AnnotationUrl }
										onChange={ ( val ) =>
											update(
												h.AnnotationID,
												{ AnnotationUrl: val },
												'url'
											)
										}
									/>
									<fieldset className="pg360-icon-picker">
										<legend>
											{ __( 'Icon', 'pg-360-generator' ) }
										</legend>
										{ Object.keys( ICONS ).map(
											( name ) => (
												<Button
													key={ name }
													className="pg360-icon-choice"
													label={ labels[ name ] }
													isPressed={
														( h.AnnotationIcon ||
															'pin' ) === name
													}
													onClick={ () =>
														update(
															h.AnnotationID,
															{
																AnnotationIcon:
																	name,
															}
														)
													}
												>
													<HotspotIcon
														name={ name }
													/>
												</Button>
											)
										) }
									</fieldset>
									{ isSpin && (
										<SelectControl
											__nextHasNoMarginBottom
											__next40pxDefaultSize
											label={ __(
												'Show on',
												'pg-360-generator'
											) }
											value={ v }
											options={ [
												{
													value: 'frame',
													label: __(
														'One frame',
														'pg-360-generator'
													),
												},
												{
													value: 'range',
													label: __(
														'A range of frames',
														'pg-360-generator'
													),
												},
												{
													value: 'all',
													label: __(
														'Every frame',
														'pg-360-generator'
													),
												},
											] }
											onChange={ ( val ) =>
												update( h.AnnotationID, {
													AnnotationView:
														val === 'all' ? 1 : 0,
													FrameEnd:
														val === 'range'
															? Math.min(
																	perRow - 1,
																	h.FrameIndex +
																		2
																)
															: null,
												} )
											}
										/>
									) }
									{ isSpin && v !== 'all' && (
										<div className="pg360-field-row">
											<TextControl
												__nextHasNoMarginBottom
												__next40pxDefaultSize
												type="number"
												min={ 1 }
												max={ perRow }
												label={
													v === 'range'
														? __(
																'From frame',
																'pg-360-generator'
															)
														: __(
																'Frame',
																'pg-360-generator'
															)
												}
												value={ h.FrameIndex + 1 }
												onChange={ ( val ) => {
													const frame = Math.max(
														0,
														Math.min(
															perRow - 1,
															( parseInt(
																val,
																10
															) || 1 ) - 1
														)
													);
													update( h.AnnotationID, {
														FrameIndex: frame,
														FrameEnd:
															v === 'range'
																? Math.max(
																		frame +
																			1,
																		h.FrameEnd
																	)
																: null,
													} );
													onGoTo( frame, h.RowIndex );
												} }
											/>
											{ v === 'range' && (
												<TextControl
													__nextHasNoMarginBottom
													__next40pxDefaultSize
													type="number"
													min={ h.FrameIndex + 2 }
													max={ perRow }
													label={ __(
														'To frame',
														'pg-360-generator'
													) }
													value={ h.FrameEnd + 1 }
													onChange={ ( val ) =>
														update(
															h.AnnotationID,
															{
																FrameEnd:
																	Math.max(
																		h.FrameIndex +
																			1,
																		Math.min(
																			perRow -
																				1,
																			( parseInt(
																				val,
																				10
																			) ||
																				1 ) -
																				1
																		)
																	),
															}
														)
													}
												/>
											) }
											{ rows > 1 && (
												<TextControl
													__nextHasNoMarginBottom
													__next40pxDefaultSize
													type="number"
													min={ 1 }
													max={ rows }
													label={ __(
														'Row',
														'pg-360-generator'
													) }
													value={ h.RowIndex + 1 }
													onChange={ ( val ) => {
														const row = Math.max(
															0,
															Math.min(
																rows - 1,
																( parseInt(
																	val,
																	10
																) || 1 ) - 1
															)
														);
														update(
															h.AnnotationID,
															{ RowIndex: row }
														);
														onGoTo(
															h.FrameIndex,
															row
														);
													} }
												/>
											) }
										</div>
									) }
									<div className="pg360-field-row">
										<TextControl
											__nextHasNoMarginBottom
											__next40pxDefaultSize
											type="number"
											min={ 0 }
											max={ 100 }
											step={ 0.1 }
											label={ __(
												'Across (%)',
												'pg-360-generator'
											) }
											value={ h.PosX }
											onChange={ ( val ) =>
												update(
													h.AnnotationID,
													{
														PosX: Math.max(
															0,
															Math.min(
																100,
																parseFloat(
																	val
																) || 0
															)
														),
													},
													'x'
												)
											}
										/>
										<TextControl
											__nextHasNoMarginBottom
											__next40pxDefaultSize
											type="number"
											min={ 0 }
											max={ 100 }
											step={ 0.1 }
											label={ __(
												'Down (%)',
												'pg-360-generator'
											) }
											value={ h.PosY }
											onChange={ ( val ) =>
												update(
													h.AnnotationID,
													{
														PosY: Math.max(
															0,
															Math.min(
																100,
																parseFloat(
																	val
																) || 0
															)
														),
													},
													'y'
												)
											}
										/>
									</div>
									<ToggleControl
										__nextHasNoMarginBottom
										label={ __(
											'Show to visitors',
											'pg-360-generator'
										) }
										checked={
											!! Number( h.AnnotationDisplay )
										}
										onChange={ ( on ) =>
											update( h.AnnotationID, {
												AnnotationDisplay: on ? 1 : 0,
											} )
										}
									/>
									<div className="pg360-hotspot-actions">
										{ isSpin && v !== 'all' && (
											<Button
												variant="tertiary"
												size="compact"
												icon={ mapMarker }
												onClick={ () =>
													onGoTo(
														h.FrameIndex,
														h.RowIndex
													)
												}
											>
												{ __(
													'Show in preview',
													'pg-360-generator'
												) }
											</Button>
										) }
										<Button
											variant="tertiary"
											size="compact"
											icon={ copy }
											onClick={ () => duplicate( h ) }
										>
											{ __(
												'Duplicate',
												'pg-360-generator'
											) }
										</Button>
										<Button
											variant="tertiary"
											size="compact"
											icon={ trash }
											isDestructive
											onClick={ () =>
												remove( h.AnnotationID )
											}
										>
											{ __(
												'Delete',
												'pg-360-generator'
											) }
										</Button>
									</div>
								</div>
							) }
						</li>
					);
				} ) }
			</ul>
			{ draft.hotspots.some(
				( h ) => ! Number( h.AnnotationDisplay )
			) && (
				<p className="pg360-hint-text">
					{ __(
						'Hidden hotspots are shown faded in the preview and are not shown to visitors.',
						'pg-360-generator'
					) }
				</p>
			) }
		</div>
	);
}
