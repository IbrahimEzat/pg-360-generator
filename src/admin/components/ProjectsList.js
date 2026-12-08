/**
 * Projects list: grid/table views, search, mode filter, bulk delete.
 */
import { __, _n, sprintf } from '@wordpress/i18n';
import { useState, useEffect, useMemo } from '@wordpress/element';
import { useDispatch } from '@wordpress/data';
import { store as noticesStore } from '@wordpress/notices';
import {
	Button,
	CheckboxControl,
	DropdownMenu,
	MenuGroup,
	MenuItem,
	Modal,
	Notice,
	SearchControl,
	SelectControl,
	Spinner,
} from '@wordpress/components';
import { useCopyToClipboard } from '@wordpress/compose';
import {
	plus,
	grid,
	formatListBullets,
	moreVertical,
	copy,
	trash,
	pencil,
	backup,
} from '@wordpress/icons';

import * as api from '../api';
import { config, modeLabel, resolveMode, shortcodeFor } from '../utils';
import Logo from './Logo';

const PER_PAGE = 24;

function CopyShortcode( { id } ) {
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
			size="compact"
			className="pg360-shortcode"
			label={ __( 'Copy shortcode', 'pg-360-generator' ) }
			showTooltip
		>
			<code>{ shortcodeFor( id ) }</code>
		</Button>
	);
}

function ProjectActions( { project, onEdit, onDuplicate, onDelete } ) {
	return (
		<DropdownMenu
			icon={ moreVertical }
			label={ sprintf(
				/* translators: %s: project title. */
				__( 'Actions for %s', 'pg-360-generator' ),
				project.ProjectName
			) }
			toggleProps={ { size: 'compact' } }
		>
			{ ( { onClose } ) => (
				<MenuGroup>
					<MenuItem
						icon={ pencil }
						onClick={ () => {
							onClose();
							onEdit();
						} }
					>
						{ project.CanEdit
							? __( 'Edit', 'pg-360-generator' )
							: __( 'View', 'pg-360-generator' ) }
					</MenuItem>
					<MenuItem
						icon={ copy }
						onClick={ () => {
							onClose();
							onDuplicate();
						} }
					>
						{ __( 'Duplicate', 'pg-360-generator' ) }
					</MenuItem>
					{ project.CanDelete && (
						<MenuItem
							icon={ trash }
							isDestructive
							onClick={ () => {
								onClose();
								onDelete();
							} }
						>
							{ __( 'Delete', 'pg-360-generator' ) }
						</MenuItem>
					) }
				</MenuGroup>
			) }
		</DropdownMenu>
	);
}

function DeleteModal( { projects, onCancel, onConfirm, busy } ) {
	const [ deleteMedia, setDeleteMedia ] = useState( false );
	const title =
		projects.length === 1
			? sprintf(
					/* translators: %s: project title. */
					__( 'Delete “%s”?', 'pg-360-generator' ),
					projects[ 0 ].ProjectName
				)
			: sprintf(
					/* translators: %d: number of projects. */
					__( 'Delete %d projects?', 'pg-360-generator' ),
					projects.length
				);
	return (
		<Modal title={ title } onRequestClose={ onCancel } size="small">
			<p>
				{ __(
					'Pages that show these views will show nothing in their place. This cannot be undone.',
					'pg-360-generator'
				) }
			</p>
			<CheckboxControl
				__nextHasNoMarginBottom
				label={ __(
					'Also delete the images from the Media Library',
					'pg-360-generator'
				) }
				help={ __(
					'Only images you are allowed to delete are removed. Leave this off if the images are used anywhere else.',
					'pg-360-generator'
				) }
				checked={ deleteMedia }
				onChange={ setDeleteMedia }
			/>
			<div className="pg360-modal-actions">
				<Button
					variant="tertiary"
					onClick={ onCancel }
					disabled={ busy }
				>
					{ __( 'Cancel', 'pg-360-generator' ) }
				</Button>
				<Button
					variant="primary"
					isDestructive
					isBusy={ busy }
					disabled={ busy }
					onClick={ () => onConfirm( deleteMedia ) }
				>
					{ __( 'Delete', 'pg-360-generator' ) }
				</Button>
			</div>
		</Modal>
	);
}

/**
 * First-run screen: choose what to make.
 * @param root0
 * @param root0.navigate
 */
function EmptyState( { navigate } ) {
	const kinds = [
		{
			preset: 'spin',
			title: __( 'Product spin', 'pg-360-generator' ),
			text: __(
				'12–72 photos taken all the way around an object.',
				'pg-360-generator'
			),
		},
		{
			preset: '3d',
			title: __( '3D object', 'pg-360-generator' ),
			text: __(
				'Several rings of photos from different heights, so visitors can tilt as well as turn.',
				'pg-360-generator'
			),
		},
		{
			preset: 'panorama',
			title: __( 'Panorama', 'pg-360-generator' ),
			text: __(
				'One wide stitched photo of a room, venue or landscape.',
				'pg-360-generator'
			),
		},
		{
			preset: 'sphere',
			title: __( '360° photo', 'pg-360-generator' ),
			text: __(
				'One 2:1 photo from a 360° camera: look all around, up and down.',
				'pg-360-generator'
			),
		},
	];
	return (
		<div className="pg360-empty">
			<h2>{ __( 'What are you making?', 'pg-360-generator' ) }</h2>
			<p>
				{ __(
					'Pick a starting point. You can change everything later.',
					'pg-360-generator'
				) }
			</p>
			<div className="pg360-empty-grid">
				{ kinds.map( ( kind ) => (
					<button
						type="button"
						key={ kind.preset }
						className={ `pg360-empty-card pg360-kind-${ kind.preset }` }
						onClick={ () =>
							navigate( 'new', { preset: kind.preset } )
						}
					>
						<span className="pg360-empty-title">
							{ kind.title }
						</span>
						<span className="pg360-empty-text">{ kind.text }</span>
					</button>
				) ) }
			</div>
		</div>
	);
}

export default function ProjectsList( { navigate } ) {
	const [ projects, setProjects ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ search, setSearch ] = useState( '' );
	const [ mode, setMode ] = useState( '' );
	const [ layout, setLayout ] = useState(
		() => window.localStorage.getItem( 'pg360-layout' ) || 'grid'
	);
	const [ page, setPage ] = useState( 1 );
	const [ selected, setSelected ] = useState( [] );
	const [ toDelete, setToDelete ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const { createSuccessNotice, createErrorNotice } =
		useDispatch( noticesStore );

	const load = () =>
		api
			.getProjects()
			.then( ( list ) => {
				setProjects( list );
				setError( '' );
			} )
			.catch( ( e ) =>
				setError(
					api.errorMessage(
						e,
						__(
							'Could not load your 360° views.',
							'pg-360-generator'
						)
					)
				)
			);

	useEffect( () => {
		load();
	}, [] );

	useEffect( () => {
		window.localStorage.setItem( 'pg360-layout', layout );
	}, [ layout ] );

	const filtered = useMemo( () => {
		if ( ! projects ) {
			return [];
		}
		const q = search.trim().toLowerCase();
		return projects.filter( ( p ) => {
			if (
				q &&
				! p.ProjectName.toLowerCase().includes( q ) &&
				! String( p.ID ).includes( q )
			) {
				return false;
			}
			if ( mode ) {
				const m = resolveMode( p.Mode, p.images.length );
				const kind = m === 'spin' && p.NoOfLayer > 1 ? '3d' : m;
				return kind === mode;
			}
			return true;
		} );
	}, [ projects, search, mode ] );

	const pages = Math.max( 1, Math.ceil( filtered.length / PER_PAGE ) );
	const current = Math.min( page, pages );
	const visible = filtered.slice(
		( current - 1 ) * PER_PAGE,
		current * PER_PAGE
	);
	const deletable = visible.filter( ( p ) => p.CanDelete );

	const duplicate = ( project ) =>
		api
			.duplicateProject( project.ID )
			.then( ( copyOf ) => {
				setProjects( ( list ) => [ copyOf, ...list ] );
				createSuccessNotice(
					sprintf(
						/* translators: %s: project title. */
						__( 'Created “%s”.', 'pg-360-generator' ),
						copyOf.ProjectName
					),
					{ type: 'snackbar' }
				);
			} )
			.catch( ( e ) =>
				createErrorNotice(
					api.errorMessage(
						e,
						__( 'Could not duplicate.', 'pg-360-generator' )
					),
					{ type: 'snackbar' }
				)
			);

	const confirmDelete = async ( deleteMedia ) => {
		setBusy( true );
		const failed = [];
		for ( const project of toDelete ) {
			try {
				await api.deleteProject( project.ID, deleteMedia );
			} catch {
				failed.push( project );
			}
		}
		const removed = toDelete
			.filter( ( p ) => ! failed.includes( p ) )
			.map( ( p ) => p.ID );
		setProjects( ( list ) =>
			list.filter( ( p ) => ! removed.includes( p.ID ) )
		);
		setSelected( ( ids ) =>
			ids.filter( ( id ) => ! removed.includes( id ) )
		);
		setBusy( false );
		setToDelete( null );
		if ( removed.length ) {
			createSuccessNotice(
				sprintf(
					/* translators: %d: number of projects. */
					_n(
						'%d project deleted.',
						'%d projects deleted.',
						removed.length,
						'pg-360-generator'
					),
					removed.length
				),
				{ type: 'snackbar' }
			);
		}
		if ( failed.length ) {
			createErrorNotice(
				sprintf(
					/* translators: %d: number of projects. */
					_n(
						'%d project could not be deleted.',
						'%d projects could not be deleted.',
						failed.length,
						'pg-360-generator'
					),
					failed.length
				),
				{ type: 'snackbar' }
			);
		}
	};

	const toggle = ( id, on ) =>
		setSelected( ( ids ) =>
			on ? [ ...ids, id ] : ids.filter( ( x ) => x !== id )
		);

	const header = (
		<div className="pg360-header">
			<div className="pg360-header-title">
				<Logo />
				<div>
					<h1>{ __( '360° Views', 'pg-360-generator' ) }</h1>
					<p className="pg360-header-sub">
						{ __(
							'Product spins, 3D objects and panoramas for your pages and products.',
							'pg-360-generator'
						) }
					</p>
				</div>
			</div>
			<Button
				variant="primary"
				icon={ plus }
				__next40pxDefaultSize
				onClick={ () => navigate( 'new' ) }
			>
				{ __( 'Add New', 'pg-360-generator' ) }
			</Button>
		</div>
	);

	if ( error ) {
		return (
			<>
				{ header }
				<Notice status="error" isDismissible={ false }>
					{ error }{ ' ' }
					<Button variant="link" onClick={ load }>
						{ __( 'Try again', 'pg-360-generator' ) }
					</Button>
				</Notice>
			</>
		);
	}

	if ( ! projects ) {
		return (
			<>
				{ header }
				<div className="pg360-loading">
					<Spinner />
				</div>
			</>
		);
	}

	if ( ! projects.length ) {
		return (
			<>
				{ header }
				<EmptyState navigate={ navigate } />
			</>
		);
	}

	const meta = ( p ) =>
		[
			modeLabel( p.Mode, p.images.length, p.NoOfLayer ),
			sprintf(
				/* translators: %d: number of frames. */
				_n(
					'%d frame',
					'%d frames',
					p.images.length,
					'pg-360-generator'
				),
				p.images.length
			),
			sprintf(
				/* translators: %d: number of hotspots. */
				_n(
					'%d hotspot',
					'%d hotspots',
					p.annotations.length,
					'pg-360-generator'
				),
				p.annotations.length
			),
		].join( ' · ' );

	const open = ( p ) => navigate( 'edit', { id: p.ID } );

	return (
		<>
			{ header }

			{ config.migrationNotice && (
				<Notice
					status="warning"
					isDismissible={ false }
					className="pg360-migration-notice"
				>
					{ config.migrationNotice }
				</Notice>
			) }

			<div className="pg360-toolbar">
				<SearchControl
					__nextHasNoMarginBottom
					value={ search }
					onChange={ ( v ) => {
						setSearch( v );
						setPage( 1 );
					} }
					placeholder={ __(
						'Search 360° views',
						'pg-360-generator'
					) }
				/>
				<SelectControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Type', 'pg-360-generator' ) }
					hideLabelFromVision
					value={ mode }
					onChange={ ( v ) => {
						setMode( v );
						setPage( 1 );
					} }
					options={ [
						{
							value: '',
							label: __( 'All types', 'pg-360-generator' ),
						},
						{
							value: 'spin',
							label: __( '360° Spin', 'pg-360-generator' ),
						},
						{
							value: '3d',
							label: __( '3D Multi-Row', 'pg-360-generator' ),
						},
						{
							value: 'panorama',
							label: __( 'Panorama', 'pg-360-generator' ),
						},
						{
							value: 'sphere',
							label: __( '360° Sphere', 'pg-360-generator' ),
						},
						{
							value: 'still',
							label: __( 'Still image', 'pg-360-generator' ),
						},
					] }
				/>
				<div className="pg360-toolbar-spacer" />
				{ selected.length > 0 && (
					<Button
						variant="secondary"
						isDestructive
						icon={ trash }
						onClick={ () =>
							setToDelete(
								projects.filter( ( p ) =>
									selected.includes( p.ID )
								)
							)
						}
					>
						{ sprintf(
							/* translators: %d: number of selected projects. */
							__( 'Delete (%d)', 'pg-360-generator' ),
							selected.length
						) }
					</Button>
				) }
				<div
					className="pg360-layout-toggle"
					role="group"
					aria-label={ __( 'Layout', 'pg-360-generator' ) }
				>
					<Button
						icon={ grid }
						label={ __( 'Grid', 'pg-360-generator' ) }
						isPressed={ layout === 'grid' }
						onClick={ () => setLayout( 'grid' ) }
					/>
					<Button
						icon={ formatListBullets }
						label={ __( 'Table', 'pg-360-generator' ) }
						isPressed={ layout === 'table' }
						onClick={ () => setLayout( 'table' ) }
					/>
				</div>
			</div>

			{ ! filtered.length && (
				<p className="pg360-no-results">
					{ __(
						'No 360° views match your search.',
						'pg-360-generator'
					) }
				</p>
			) }

			{ layout === 'grid' ? (
				<ul className="pg360-grid">
					{ visible.map( ( p ) => (
						<li
							key={ p.ID }
							className={ `pg360-card${ selected.includes( p.ID ) ? ' is-selected' : '' }` }
						>
							<button
								type="button"
								className="pg360-card-thumb"
								onClick={ () => open( p ) }
								aria-label={ sprintf(
									/* translators: %s: project title. */
									__( 'Open %s', 'pg-360-generator' ),
									p.ProjectName
								) }
							>
								{ p.Thumbnail ? (
									<img
										src={ p.Thumbnail }
										alt=""
										loading="lazy"
									/>
								) : (
									<span className="pg360-card-nothumb" />
								) }
								<span className="pg360-badge">
									{ modeLabel(
										p.Mode,
										p.images.length,
										p.NoOfLayer
									) }
								</span>
							</button>
							<div className="pg360-card-body">
								{ p.CanDelete && (
									<CheckboxControl
										__nextHasNoMarginBottom
										className="pg360-card-check"
										label={ sprintf(
											/* translators: %s: project title. */
											__(
												'Select %s',
												'pg-360-generator'
											),
											p.ProjectName
										) }
										checked={ selected.includes( p.ID ) }
										onChange={ ( on ) =>
											toggle( p.ID, on )
										}
									/>
								) }
								<div className="pg360-card-text">
									<button
										type="button"
										className="pg360-card-title"
										onClick={ () => open( p ) }
									>
										{ p.ProjectName }
									</button>
									<span className="pg360-card-meta">
										{ meta( p ) }
									</span>
								</div>
								<ProjectActions
									project={ p }
									onEdit={ () => open( p ) }
									onDuplicate={ () => duplicate( p ) }
									onDelete={ () => setToDelete( [ p ] ) }
								/>
							</div>
							<div className="pg360-card-foot">
								<CopyShortcode id={ p.ID } />
							</div>
						</li>
					) ) }
				</ul>
			) : (
				<table className="wp-list-table widefat striped pg360-table">
					<thead>
						<tr>
							<td className="check-column">
								<CheckboxControl
									__nextHasNoMarginBottom
									label={ __(
										'Select all',
										'pg-360-generator'
									) }
									checked={
										deletable.length > 0 &&
										deletable.every( ( p ) =>
											selected.includes( p.ID )
										)
									}
									onChange={ ( on ) =>
										setSelected( ( ids ) =>
											on
												? [
														...new Set( [
															...ids,
															...deletable.map(
																( p ) => p.ID
															),
														] ),
													]
												: ids.filter(
														( id ) =>
															! deletable.some(
																( p ) =>
																	p.ID === id
															)
													)
										)
									}
								/>
							</td>
							<th scope="col">
								{ __( 'Title', 'pg-360-generator' ) }
							</th>
							<th scope="col">
								{ __( 'Type', 'pg-360-generator' ) }
							</th>
							<th scope="col">
								{ __( 'Frames', 'pg-360-generator' ) }
							</th>
							<th scope="col">
								{ __( 'Hotspots', 'pg-360-generator' ) }
							</th>
							<th scope="col">
								{ __( 'Shortcode', 'pg-360-generator' ) }
							</th>
							<th scope="col">
								<span className="screen-reader-text">
									{ __( 'Actions', 'pg-360-generator' ) }
								</span>
							</th>
						</tr>
					</thead>
					<tbody>
						{ visible.map( ( p ) => (
							<tr key={ p.ID }>
								<th scope="row" className="check-column">
									{ p.CanDelete && (
										<CheckboxControl
											__nextHasNoMarginBottom
											label={ sprintf(
												/* translators: %s: project title. */
												__(
													'Select %s',
													'pg-360-generator'
												),
												p.ProjectName
											) }
											checked={ selected.includes(
												p.ID
											) }
											onChange={ ( on ) =>
												toggle( p.ID, on )
											}
										/>
									) }
								</th>
								<td className="pg360-table-title">
									{ p.Thumbnail && (
										<img
											src={ p.Thumbnail }
											alt=""
											loading="lazy"
										/>
									) }
									<button
										type="button"
										className="pg360-card-title"
										onClick={ () => open( p ) }
									>
										{ p.ProjectName }
									</button>
								</td>
								<td>
									{ modeLabel(
										p.Mode,
										p.images.length,
										p.NoOfLayer
									) }
								</td>
								<td>{ p.images.length }</td>
								<td>{ p.annotations.length }</td>
								<td>
									<CopyShortcode id={ p.ID } />
								</td>
								<td>
									<ProjectActions
										project={ p }
										onEdit={ () => open( p ) }
										onDuplicate={ () => duplicate( p ) }
										onDelete={ () => setToDelete( [ p ] ) }
									/>
								</td>
							</tr>
						) ) }
					</tbody>
				</table>
			) }

			{ pages > 1 && (
				<nav
					className="pg360-pagination"
					aria-label={ __( 'Pages', 'pg-360-generator' ) }
				>
					<Button
						variant="secondary"
						disabled={ current <= 1 }
						onClick={ () => setPage( current - 1 ) }
					>
						{ __( 'Previous', 'pg-360-generator' ) }
					</Button>
					<span>
						{ sprintf(
							/* translators: 1: current page, 2: number of pages. */
							__( 'Page %1$d of %2$d', 'pg-360-generator' ),
							current,
							pages
						) }
					</span>
					<Button
						variant="secondary"
						disabled={ current >= pages }
						onClick={ () => setPage( current + 1 ) }
					>
						{ __( 'Next', 'pg-360-generator' ) }
					</Button>
				</nav>
			) }

			{ toDelete && (
				<DeleteModal
					projects={ toDelete }
					busy={ busy }
					onCancel={ () => setToDelete( null ) }
					onConfirm={ confirmDelete }
				/>
			) }
			<p className="pg360-footnote">
				<Button
					variant="link"
					icon={ backup }
					href={ config.urls && config.urls.help }
				>
					{ __(
						'Help, shortcodes and system status',
						'pg-360-generator'
					) }
				</Button>
			</p>
		</>
	);
}
