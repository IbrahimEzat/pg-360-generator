/**
 * Editor UI for the 360° View block.
 */
import apiFetch from '@wordpress/api-fetch';
import {
	BlockControls,
	InspectorControls,
	MediaPlaceholder,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	Button,
	Dropdown,
	ExternalLink,
	Notice,
	PanelBody,
	Placeholder,
	RangeControl,
	SearchControl,
	SelectControl,
	Spinner,
	TextControl,
	ToolbarButton,
	ToolbarDropdownMenu,
	ToolbarGroup,
} from '@wordpress/components';
import { useDispatch } from '@wordpress/data';
import {
	useCallback,
	useEffect,
	useLayoutEffect,
	useMemo,
	useRef,
	useState,
} from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';

import { detectRows, modeLabel, naturalCompare } from '../../admin/utils';
import { BlockIcon } from './icons';

const blockConfig = window.pg360Block || {};

const RATIOS = [
	{ value: '', label: __( 'Original', 'pg-360-generator' ) },
	{ value: '1/1', label: __( 'Square 1:1', 'pg-360-generator' ) },
	{ value: '4/3', label: __( 'Standard 4:3', 'pg-360-generator' ) },
	{ value: '3/2', label: __( 'Classic 3:2', 'pg-360-generator' ) },
	{ value: '16/9', label: __( 'Wide 16:9', 'pg-360-generator' ) },
	{ value: '21/9', label: __( 'Cinema 21:9', 'pg-360-generator' ) },
];

const PRESET_MODES = {
	spin: 'spin',
	'3d': 'spin',
	panorama: 'panorama',
};

/*
 * One list request per editor session, shared by every block on the page.
 */
let projectsRequest = null;
const loadProjects = ( force = false ) => {
	if ( ! projectsRequest || force ) {
		projectsRequest = apiFetch( { path: '/pg360/v1/projects' } ).then(
			( data ) => ( Array.isArray( data ) ? data : [] ),
			( error ) => {
				projectsRequest = null;
				throw error;
			}
		);
	}
	return projectsRequest;
};

function useProjects() {
	const [ state, setState ] = useState( {
		projects: [],
		loading: true,
		error: '',
	} );
	const refresh = useCallback( ( force = false ) => {
		let active = true;
		loadProjects( force )
			.then( ( projects ) => {
				if ( active ) {
					setState( { projects, loading: false, error: '' } );
				}
			} )
			.catch( ( error ) => {
				if ( active ) {
					setState( {
						projects: [],
						loading: false,
						error:
							error?.message ||
							__(
								'The 360° projects could not be loaded.',
								'pg-360-generator'
							),
					} );
				}
			} );
		return () => {
			active = false;
		};
	}, [] );
	useEffect( () => refresh(), [ refresh ] );
	return { ...state, refresh };
}

function projectMode( project ) {
	return modeLabel(
		project.Mode,
		project.images ? project.images.length : 0,
		Number( project.NoOfLayer ) || 1
	);
}

function projectKind( project ) {
	const count = project.images ? project.images.length : 0;
	const mode = project.Mode;
	if (
		mode === 'panorama' ||
		mode === 'sphere' ||
		( mode === 'auto' && count === 1 )
	) {
		return 'panorama';
	}
	return Number( project.NoOfLayer ) > 1 ? '3d' : 'spin';
}

/**
 * Searchable list of projects with thumbnails.
 *
 * @param {Object}   props
 * @param {Object[]} props.projects   Projects.
 * @param {number}   props.selectedId Selected project.
 * @param {string}   props.preferred  Variation whose projects are listed first.
 * @param {Function} props.onSelect   Called with a project.
 */
function ProjectPicker( { projects, selectedId, preferred, onSelect } ) {
	const [ search, setSearch ] = useState( '' );
	const list = useMemo( () => {
		const term = search.trim().toLowerCase();
		const matches = projects.filter(
			( p ) =>
				! term ||
				String( p.ProjectName ).toLowerCase().includes( term ) ||
				String( p.ID ) === term
		);
		if ( preferred ) {
			matches.sort(
				( a, b ) =>
					( projectKind( b ) === preferred ) -
					( projectKind( a ) === preferred )
			);
		}
		return matches;
	}, [ projects, search, preferred ] );

	return (
		<div className="pg360-block-picker">
			<SearchControl
				__nextHasNoMarginBottom
				label={ __( 'Search 360° views', 'pg-360-generator' ) }
				value={ search }
				onChange={ setSearch }
			/>
			{ list.length === 0 ? (
				<p className="pg360-block-picker__empty">
					{ __( 'No matching 360° views.', 'pg-360-generator' ) }
				</p>
			) : (
				<ul
					className="pg360-block-picker__list"
					aria-label={ __( '360° views', 'pg-360-generator' ) }
				>
					{ list.map( ( project ) => {
						const count = project.images
							? project.images.length
							: 0;
						const isSelected =
							Number( project.ID ) === Number( selectedId );
						return (
							<li key={ project.ID }>
								<button
									type="button"
									className={ `pg360-block-picker__item${
										isSelected ? ' is-selected' : ''
									}` }
									aria-pressed={ isSelected }
									onClick={ () => onSelect( project ) }
								>
									<span className="pg360-block-picker__thumb">
										{ project.Thumbnail ? (
											<img
												src={ project.Thumbnail }
												alt=""
												loading="lazy"
											/>
										) : (
											BlockIcon
										) }
									</span>
									<span className="pg360-block-picker__text">
										<strong>
											{ project.ProjectName ||
												__(
													'(no title)',
													'pg-360-generator'
												) }
										</strong>
										<span>
											{ sprintf(
												/* translators: 1: view type such as "360° Spin", 2: number of images. */
												__(
													'%1$s · %2$d images',
													'pg-360-generator'
												),
												projectMode( project ),
												count
											) }
										</span>
									</span>
								</button>
							</li>
						);
					} ) }
				</ul>
			) }
		</div>
	);
}

/**
 * Upload or choose images and turn them into a new project.
 *
 * @param {Object}   props
 * @param {string}   props.variation Block variation.
 * @param {Function} props.onCreated Called with the new project.
 */
function CreateFromImages( { variation, onCreated } ) {
	const [ name, setName ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );
	const isPanorama = variation === 'panorama';

	const create = async ( media ) => {
		const items = ( Array.isArray( media ) ? media : [ media ] ).filter(
			( m ) => m && m.id
		);
		if ( ! items.length ) {
			return;
		}
		const fileName = ( m ) =>
			m.filename || ( m.url || '' ).split( '/' ).pop() || '';
		items.sort( ( a, b ) =>
			naturalCompare( fileName( a ), fileName( b ) )
		);

		const payload = {
			ProjectName:
				name.trim() ||
				( items[ 0 ].title && items.length === 1
					? items[ 0 ].title
					: __( 'New 360° view', 'pg-360-generator' ) ),
			frames: ( isPanorama ? items.slice( 0, 1 ) : items ).map(
				( m ) => ( { attachment_id: m.id } )
			),
		};
		if ( variation && PRESET_MODES[ variation ] ) {
			payload.Mode = PRESET_MODES[ variation ];
		}
		const rows = detectRows( items.map( fileName ) );
		if ( rows > 1 || variation === '3d' ) {
			payload.NoOfLayer = Math.max( 2, rows );
		}

		setBusy( true );
		setError( '' );
		try {
			const project = await apiFetch( {
				path: '/pg360/v1/projects',
				method: 'POST',
				data: payload,
			} );
			onCreated( project );
		} catch ( e ) {
			setError(
				e?.message ||
					__(
						'The 360° view could not be created.',
						'pg-360-generator'
					)
			);
		} finally {
			setBusy( false );
		}
	};

	if ( busy ) {
		return (
			<div className="pg360-block-create is-busy">
				<Spinner />
				{ __( 'Creating the 360° view…', 'pg-360-generator' ) }
			</div>
		);
	}

	return (
		<div className="pg360-block-create">
			{ error && (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) }
			<TextControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __( 'Name', 'pg-360-generator' ) }
				placeholder={ __( 'New 360° view', 'pg-360-generator' ) }
				value={ name }
				onChange={ setName }
			/>
			<MediaPlaceholder
				icon={ BlockIcon }
				labels={ {
					title: isPanorama
						? __( 'Panorama image', 'pg-360-generator' )
						: __( 'Photos', 'pg-360-generator' ),
					instructions: isPanorama
						? __(
								'Upload or choose one wide panorama image.',
								'pg-360-generator'
							)
						: __(
								'Upload or choose all the photos, taken while turning the object. They are ordered by file name.',
								'pg-360-generator'
							),
				} }
				accept="image/*"
				allowedTypes={ [ 'image' ] }
				multiple={ ! isPanorama }
				onSelect={ create }
				onError={ setError }
			/>
		</div>
	);
}

/**
 * Live viewer for the selected project, inside the editor canvas.
 *
 * @param {Object}   props
 * @param {number}   props.projectId Project.
 * @param {string}   props.ratio     Aspect ratio.
 * @param {?boolean} props.autoplay  Autoplay override.
 */
function LivePreview( { projectId, ratio, autoplay } ) {
	const ref = useRef();
	const [ html, setHtml ] = useState( null );
	const [ error, setError ] = useState( '' );

	useEffect( () => {
		const controller =
			typeof AbortController !== 'undefined'
				? new AbortController()
				: null;
		setError( '' );
		apiFetch( {
			path: '/pg360/v1/preview',
			method: 'POST',
			data: { project_id: projectId, width: 100, ratio, autoplay },
			signal: controller?.signal,
		} )
			.then( ( response ) => setHtml( response.html || '' ) )
			.catch( ( e ) => {
				if ( e?.name !== 'AbortError' ) {
					setError(
						e?.message ||
							__(
								'The preview could not be loaded.',
								'pg-360-generator'
							)
					);
				}
			} );
		return () => controller?.abort();
	}, [ projectId, ratio, autoplay ] );

	useLayoutEffect( () => {
		const node = ref.current;
		if ( ! node || ! html ) {
			return;
		}
		node.innerHTML = html;
		const wrapper = node.querySelector( '.pg360-wrapper' );
		// The canvas is usually an iframe with its own copy of the viewer.
		const view = node.ownerDocument.defaultView || window;
		let instance = null;
		let attempts = 0;
		let timer = 0;
		const start = () => {
			const runtime = view.PG360 || window.PG360;
			if ( runtime && wrapper ) {
				instance = runtime.initElement( wrapper );
			} else if ( attempts++ < 20 ) {
				// The viewer script can load after the block in the iframe.
				timer = view.setTimeout( start, 150 );
			}
		};
		start();
		return () => {
			view.clearTimeout( timer );
			if ( instance && typeof instance.destroy === 'function' ) {
				instance.destroy();
			}
			node.innerHTML = '';
		};
	}, [ html ] );

	if ( error ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ error }
			</Notice>
		);
	}
	if ( html === null ) {
		return (
			<div className="pg360-block-loading">
				<Spinner />
			</div>
		);
	}
	if ( html === '' ) {
		return (
			<Notice status="warning" isDismissible={ false }>
				{ __(
					'This 360° view has no images yet. Add images in the 360° editor.',
					'pg-360-generator'
				) }
			</Notice>
		);
	}
	return <div ref={ ref } className="pg360-block-preview" />;
}

export default function Edit( { attributes, setAttributes, isSelected } ) {
	const { projectId, width, autoplayMode, autoplay, aspectRatio, variation } =
		attributes;
	// Blocks saved by 3.0.0 only stored `autoplay` when it was switched off.
	let effectiveMode = 'project';
	if ( autoplayMode && autoplayMode !== 'project' ) {
		effectiveMode = autoplayMode;
	} else if ( autoplay === false ) {
		effectiveMode = 'off';
	}
	const autoplayOverride =
		effectiveMode === 'project' ? null : effectiveMode === 'on';

	const { projects, loading, error, refresh } = useProjects();
	const { createSuccessNotice } = useDispatch( noticesStore );
	const [ mode, setMode ] = useState( 'choose' );

	// Blocks saved by 3.x store the old project ID; match it too.
	const selected = useMemo( () => {
		const id = Number( projectId );
		if ( ! id ) {
			return undefined;
		}
		return (
			projects.find( ( p ) => Number( p.ID ) === id ) ||
			projects.find( ( p ) => Number( p.LegacyID ) === id )
		);
	}, [ projects, projectId ] );

	const blockProps = useBlockProps( { className: 'pg360-block' } );

	const choose = ( project ) =>
		setAttributes( { projectId: Number( project.ID ) } );

	const onCreated = ( project ) => {
		refresh( true );
		choose( project );
		createSuccessNotice(
			sprintf(
				/* translators: %s: project name. */
				__( '360° view “%s” created.', 'pg-360-generator' ),
				project.ProjectName
			),
			{ type: 'snackbar' }
		);
	};

	const editUrl =
		selected && blockConfig.editUrl
			? `${ blockConfig.editUrl }${ selected.ID }`
			: '';
	const canCreate = blockConfig.canCreate !== false;

	const inspector = (
		<InspectorControls>
			<PanelBody title={ __( 'Settings', 'pg-360-generator' ) }>
				{ selected && (
					<div className="pg360-block-current">
						{ selected.Thumbnail && (
							<img src={ selected.Thumbnail } alt="" />
						) }
						<div>
							<strong>{ selected.ProjectName }</strong>
							<span>{ projectMode( selected ) }</span>
							{ editUrl && (
								<ExternalLink href={ editUrl }>
									{ __(
										'Edit images & hotspots',
										'pg-360-generator'
									) }
								</ExternalLink>
							) }
						</div>
					</div>
				) }
				<RangeControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __( 'Width (%)', 'pg-360-generator' ) }
					value={ width }
					min={ 20 }
					max={ 100 }
					onChange={ ( value ) =>
						setAttributes( { width: value || 100 } )
					}
				/>
				<SelectControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __( 'Aspect ratio', 'pg-360-generator' ) }
					value={ aspectRatio }
					options={ RATIOS }
					onChange={ ( value ) =>
						setAttributes( { aspectRatio: value } )
					}
				/>
				<SelectControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __( 'Turn automatically', 'pg-360-generator' ) }
					value={ effectiveMode }
					options={ [
						{
							label: __(
								'Use the project setting',
								'pg-360-generator'
							),
							value: 'project',
						},
						{
							label: __( 'On', 'pg-360-generator' ),
							value: 'on',
						},
						{
							label: __( 'Off', 'pg-360-generator' ),
							value: 'off',
						},
					] }
					onChange={ ( value ) =>
						setAttributes( {
							autoplayMode: value,
							autoplay: undefined,
						} )
					}
				/>
			</PanelBody>
		</InspectorControls>
	);

	const toolbar = selected && (
		<>
			<BlockControls group="block">
				<ToolbarDropdownMenu
					icon={
						<span className="pg360-ratio-icon">
							{ aspectRatio
								? aspectRatio.replace( '/', ':' )
								: '⧉' }
						</span>
					}
					label={ __( 'Aspect ratio', 'pg-360-generator' ) }
					controls={ RATIOS.map( ( ratio ) => ( {
						title: ratio.label,
						isActive: ratio.value === aspectRatio,
						onClick: () =>
							setAttributes( { aspectRatio: ratio.value } ),
					} ) ) }
				/>
				<ToolbarButton
					icon={
						<svg
							viewBox="0 0 24 24"
							width="24"
							height="24"
							aria-hidden="true"
						>
							<path d="M12 5a7 7 0 1 0 7 7h-1.5A5.5 5.5 0 1 1 12 6.5V9l3.5-3.25L12 2.5V5z" />
						</svg>
					}
					label={ __( 'Turn automatically', 'pg-360-generator' ) }
					isPressed={ autoplayOverride === true }
					onClick={ () =>
						setAttributes( {
							autoplayMode:
								autoplayOverride === true ? 'off' : 'on',
							autoplay: undefined,
						} )
					}
				/>
			</BlockControls>
			<BlockControls group="other">
				<ToolbarGroup>
					<Dropdown
						popoverProps={ { placement: 'bottom-start' } }
						renderToggle={ ( { isOpen, onToggle } ) => (
							<ToolbarButton
								aria-expanded={ isOpen }
								onClick={ onToggle }
							>
								{ __( 'Replace', 'pg-360-generator' ) }
							</ToolbarButton>
						) }
						renderContent={ ( { onClose } ) => (
							<ProjectPicker
								projects={ projects }
								selectedId={ selected.ID }
								preferred={ variation }
								onSelect={ ( project ) => {
									choose( project );
									onClose();
								} }
							/>
						) }
					/>
					{ editUrl && (
						<ToolbarButton
							href={ editUrl }
							target="_blank"
							rel="noopener noreferrer"
						>
							{ __( 'Edit', 'pg-360-generator' ) }
						</ToolbarButton>
					) }
				</ToolbarGroup>
			</BlockControls>
		</>
	);

	let body;
	if ( loading ) {
		body = (
			<Placeholder
				icon={ BlockIcon }
				label={ __( '360° View', 'pg-360-generator' ) }
			>
				<Spinner />
			</Placeholder>
		);
	} else if ( selected ) {
		body = (
			<div
				className="pg360-block-frame"
				style={ { width: `${ width }%` } }
			>
				{ /* Clicks select the block first, then reach the viewer. */ }
				<div
					className={ `pg360-block-interaction${
						isSelected ? ' is-live' : ''
					}` }
				>
					<LivePreview
						projectId={ Number( selected.ID ) }
						ratio={ aspectRatio }
						autoplay={ autoplayOverride }
					/>
				</div>
			</div>
		);
	} else {
		const missing = projectId > 0;
		const showCreate =
			canCreate && ( mode === 'create' || projects.length === 0 );
		body = (
			<Placeholder
				icon={ BlockIcon }
				label={ __( '360° View', 'pg-360-generator' ) }
				instructions={
					missing
						? __(
								'The 360° view used here was deleted. Choose another one.',
								'pg-360-generator'
							)
						: __(
								'Choose a 360° view, or create one from your photos.',
								'pg-360-generator'
							)
				}
				className="pg360-block-placeholder"
			>
				{ error && (
					<Notice status="error" isDismissible={ false }>
						{ error }
					</Notice>
				) }
				{ projects.length > 0 && canCreate && (
					<div className="pg360-block-tabs" role="group">
						<Button
							variant={
								mode === 'choose' ? 'primary' : 'secondary'
							}
							onClick={ () => setMode( 'choose' ) }
							aria-pressed={ mode === 'choose' }
						>
							{ __( 'Choose existing', 'pg-360-generator' ) }
						</Button>
						<Button
							variant={
								mode === 'create' ? 'primary' : 'secondary'
							}
							onClick={ () => setMode( 'create' ) }
							aria-pressed={ mode === 'create' }
						>
							{ __( 'Create from images', 'pg-360-generator' ) }
						</Button>
					</div>
				) }
				{ showCreate ? (
					<CreateFromImages
						variation={ variation }
						onCreated={ onCreated }
					/>
				) : (
					<ProjectPicker
						projects={ projects }
						selectedId={ projectId }
						preferred={ variation }
						onSelect={ choose }
					/>
				) }
				{ ! canCreate && projects.length === 0 && (
					<p>
						{ __(
							'There are no 360° views yet. Ask an editor to create one.',
							'pg-360-generator'
						) }
					</p>
				) }
			</Placeholder>
		);
	}

	return (
		<>
			{ inspector }
			{ toolbar }
			<div { ...blockProps }>{ body }</div>
		</>
	);
}
