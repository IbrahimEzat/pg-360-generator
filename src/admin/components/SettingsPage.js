/**
 * Global settings with a live preview and per-section reset.
 */
import { __, sprintf } from '@wordpress/i18n';
import { useState, useEffect, useRef } from '@wordpress/element';
import { useDispatch } from '@wordpress/data';
import { store as noticesStore } from '@wordpress/notices';
import {
	Button,
	Modal,
	Notice,
	PanelBody,
	RangeControl,
	SelectControl,
	Spinner,
	TextControl,
} from '@wordpress/components';
import { arrowLeft } from '@wordpress/icons';

import * as api from '../api';
import { config } from '../utils';
import { ColorControl, Toggle } from './controls';
import Logo from './Logo';

const SECTIONS = {
	defaults: [
		'defaultTitle',
		'width',
		'height',
		'rows',
		'speed',
		'loopType',
		'preloaderHeight',
		'interactive',
		'hoverSpin',
		'wheel',
		'gyroscope',
		'zoom',
		'controls',
		'reverse',
		'clickToLoad',
		'disableRightClick',
		'showHint',
		'hint',
		'showTooltip',
		'tooltip',
	],
	look: [
		'accentColor',
		'controlsColor',
		'controlsBackground',
		'hintColor',
		'hintBackground',
	],
	watermark: [
		'watermark',
		'watermarkText',
		'watermarkColor',
		'watermarkSize',
		'watermarkPosition',
		'watermarkOpacity',
		'watermarkAngle',
	],
	hotspots: [
		'hotspotAllFrames',
		'hotspotColor',
		'hotspotBackground',
		'hotspotTitleColor',
		'hotspotTitleSize',
		'hotspotTextColor',
		'hotspotTextSize',
	],
	sale: [ 'saleColor', 'saleAlign' ],
};

/** Settings that change how the preview looks. */
const VISUAL = [
	...SECTIONS.look,
	...SECTIONS.watermark,
	...SECTIONS.hotspots,
	...SECTIONS.sale,
];

function SectionReset( { section, settings, setSettings } ) {
	const defaults = config.defaults || {};
	const changed = SECTIONS[ section ].some(
		( k ) => settings[ k ] !== defaults[ k ]
	);
	return (
		<Button
			variant="link"
			className="pg360-section-reset"
			disabled={ ! changed }
			onClick={ () => {
				const next = { ...settings };
				SECTIONS[ section ].forEach( ( k ) => {
					next[ k ] = defaults[ k ];
				} );
				setSettings( next );
			} }
		>
			{ __( 'Reset this section', 'pg-360-generator' ) }
		</Button>
	);
}

function SettingsPreview( { settings, projectId } ) {
	const box = useRef( null );
	const viewer = useRef( null );
	const [ busy, setBusy ] = useState( false );
	const visualKey = JSON.stringify( VISUAL.map( ( k ) => settings[ k ] ) );

	useEffect( () => {
		if ( ! projectId ) {
			return undefined;
		}
		const controller = new window.AbortController();
		const timer = setTimeout( () => {
			setBusy( true );
			const visual = {};
			VISUAL.forEach( ( k ) => {
				visual[ k ] = settings[ k ];
			} );
			api.previewProject(
				{ project_id: projectId, settings: visual },
				controller.signal
			)
				.then( ( res ) => {
					setBusy( false );
					if ( viewer.current ) {
						viewer.current.destroy();
					}
					box.current.innerHTML = res.html;
					const wrapper =
						box.current.querySelector( '.pg360-wrapper' );
					if ( wrapper && window.PG360 ) {
						wrapper.style.width = '100%';
						viewer.current = window.PG360.initElement( wrapper );
					}
				} )
				.catch( () => setBusy( false ) );
		}, 300 );
		return () => {
			clearTimeout( timer );
			controller.abort();
		};
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ visualKey, projectId ] );

	useEffect( () => () => viewer.current && viewer.current.destroy(), [] );

	if ( ! projectId ) {
		return (
			<p className="pg360-hint-text">
				{ __(
					'Create a 360° view to see these settings in a live preview.',
					'pg-360-generator'
				) }
			</p>
		);
	}
	return (
		<div className={ `pg360-settings-preview${ busy ? ' is-busy' : '' }` }>
			<div ref={ box } />
			{ busy && (
				<div className="pg360-preview-busy" aria-hidden="true">
					<Spinner />
				</div>
			) }
		</div>
	);
}

export default function SettingsPage( { navigate } ) {
	const [ settings, setSettings ] = useState( config.settings || null );
	const [ saved, setSaved ] = useState(
		JSON.stringify( config.settings || {} )
	);
	const [ uninstall, setUninstall ] = useState( null );
	const [ savedUninstall, setSavedUninstall ] = useState( null );
	const [ saving, setSaving ] = useState( false );
	const [ confirmReset, setConfirmReset ] = useState( false );
	const [ previewId, setPreviewId ] = useState( 0 );
	const [ error, setError ] = useState( '' );
	const { createSuccessNotice, createErrorNotice } =
		useDispatch( noticesStore );

	useEffect( () => {
		api.getSettings()
			.then( ( all ) => {
				setSettings( all.pg360_settings );
				setSaved( JSON.stringify( all.pg360_settings ) );
				setUninstall( !! all.pg360_delete_data_on_uninstall );
				setSavedUninstall( !! all.pg360_delete_data_on_uninstall );
			} )
			.catch( ( e ) =>
				setError(
					api.errorMessage(
						e,
						__( 'Could not load the settings.', 'pg-360-generator' )
					)
				)
			);
		api.getProjects()
			.then( ( list ) => list.length && setPreviewId( list[ 0 ].ID ) )
			.catch( () => {} );
	}, [] );

	if ( error ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ error }
			</Notice>
		);
	}
	if ( ! settings || uninstall === null ) {
		return (
			<div className="pg360-loading">
				<Spinner />
			</div>
		);
	}

	const set = ( key ) => ( value ) =>
		setSettings( ( s ) => ( { ...s, [ key ]: value } ) );
	const dirty =
		JSON.stringify( settings ) !== saved || uninstall !== savedUninstall;

	const save = async () => {
		setSaving( true );
		try {
			const res = await api.saveSettings( {
				pg360_settings: settings,
				pg360_delete_data_on_uninstall: uninstall,
			} );
			setSettings( res.pg360_settings );
			setSaved( JSON.stringify( res.pg360_settings ) );
			setSavedUninstall( !! res.pg360_delete_data_on_uninstall );
			setUninstall( !! res.pg360_delete_data_on_uninstall );
			createSuccessNotice( __( 'Settings saved.', 'pg-360-generator' ), {
				type: 'snackbar',
			} );
		} catch ( e ) {
			createErrorNotice(
				api.errorMessage(
					e,
					__( 'Could not save the settings.', 'pg-360-generator' )
				),
				{
					type: 'snackbar',
				}
			);
		}
		setSaving( false );
	};

	const resetAll = async () => {
		setConfirmReset( false );
		try {
			const res = await api.restoreSettings();
			setSettings( res.settings );
			setSaved( JSON.stringify( res.settings ) );
			createSuccessNotice(
				__(
					'All settings are back to their defaults.',
					'pg-360-generator'
				),
				{ type: 'snackbar' }
			);
		} catch ( e ) {
			createErrorNotice(
				api.errorMessage(
					e,
					__( 'Could not reset the settings.', 'pg-360-generator' )
				),
				{
					type: 'snackbar',
				}
			);
		}
	};

	const num = ( key, label, min, max, step = 1, help ) => (
		<RangeControl
			__nextHasNoMarginBottom
			__next40pxDefaultSize
			label={ label }
			help={ help }
			min={ min }
			max={ max }
			step={ step }
			value={ settings[ key ] }
			onChange={ ( v ) =>
				set( key )( v === undefined ? config.defaults[ key ] : v )
			}
		/>
	);
	const text = ( key, label, help ) => (
		<TextControl
			__nextHasNoMarginBottom
			__next40pxDefaultSize
			label={ label }
			help={ help }
			value={ settings[ key ] }
			maxLength={ 120 }
			onChange={ set( key ) }
		/>
	);
	const toggle = ( key, label, help ) => (
		<Toggle
			label={ label }
			help={ help }
			value={ settings[ key ] }
			onChange={ set( key ) }
		/>
	);
	const color = ( key, label ) => (
		<ColorControl
			label={ label }
			value={ settings[ key ] }
			onChange={ set( key ) }
		/>
	);

	return (
		<div className="pg360-settings">
			<div className="pg360-header">
				<div className="pg360-header-title">
					<Logo />
					<div>
						<h1>{ __( '360° Settings', 'pg-360-generator' ) }</h1>
						<p className="pg360-header-sub">
							{ __(
								'Defaults for new views, and the look of every view on your site.',
								'pg-360-generator'
							) }
						</p>
					</div>
				</div>
				<div className="pg360-header-actions">
					<Button
						variant="tertiary"
						icon={ arrowLeft }
						onClick={ () => navigate( 'projects' ) }
					>
						{ __( 'All 360° views', 'pg-360-generator' ) }
					</Button>
					<Button
						variant="primary"
						__next40pxDefaultSize
						isBusy={ saving }
						disabled={ ! dirty || saving }
						onClick={ save }
					>
						{ __( 'Save settings', 'pg-360-generator' ) }
					</Button>
				</div>
			</div>

			<div className="pg360-settings-body">
				<div className="pg360-settings-panels">
					<PanelBody
						title={ __(
							'Defaults for new 360° views',
							'pg-360-generator'
						) }
						initialOpen
					>
						<p className="pg360-hint-text">
							{ __(
								'Used when you create a view. Existing views keep their own settings.',
								'pg-360-generator'
							) }
						</p>
						{ text(
							'defaultTitle',
							__( 'Title', 'pg-360-generator' )
						) }
						{ num(
							'width',
							__(
								'Width (% of the content area)',
								'pg-360-generator'
							),
							10,
							100
						) }
						{ num(
							'height',
							__( 'Height (% of the image)', 'pg-360-generator' ),
							10,
							100
						) }
						{ num(
							'rows',
							__( 'Rows of photos', 'pg-360-generator' ),
							1,
							20
						) }
						{ num(
							'speed',
							__( 'Auto-rotate speed', 'pg-360-generator' ),
							0,
							100,
							1,
							__( '0 turns auto-rotate off.', 'pg-360-generator' )
						) }
						<SelectControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __(
								'At the last photo',
								'pg-360-generator'
							) }
							value={ settings.loopType }
							onChange={ set( 'loopType' ) }
							options={ [
								{
									value: 'loops',
									label: __(
										'Keep turning (full 360°)',
										'pg-360-generator'
									),
								},
								{
									value: 'non-loop',
									label: __(
										'Stop, or turn back when playing',
										'pg-360-generator'
									),
								},
							] }
						/>
						{ num(
							'preloaderHeight',
							__( 'Loading bar height (px)', 'pg-360-generator' ),
							1,
							10
						) }
						{ toggle(
							'interactive',
							__( 'Visitors can drag', 'pg-360-generator' )
						) }
						{ toggle(
							'hoverSpin',
							__( 'Turn on mouse hover', 'pg-360-generator' )
						) }
						{ toggle(
							'wheel',
							__(
								'Turn with the mouse wheel',
								'pg-360-generator'
							)
						) }
						{ toggle(
							'gyroscope',
							__(
								'Turn by tilting the phone',
								'pg-360-generator'
							)
						) }
						{ toggle( 'zoom', __( 'Zoom', 'pg-360-generator' ) ) }
						{ toggle(
							'controls',
							__( 'Show the control buttons', 'pg-360-generator' )
						) }
						{ toggle(
							'reverse',
							__( 'Turn the other way', 'pg-360-generator' )
						) }
						{ toggle(
							'clickToLoad',
							__( 'Load only after a click', 'pg-360-generator' )
						) }
						{ toggle(
							'disableRightClick',
							__(
								'Block the right-click menu',
								'pg-360-generator'
							)
						) }
						{ toggle(
							'showHint',
							__( 'Show a hint badge', 'pg-360-generator' )
						) }
						{ settings.showHint &&
							text(
								'hint',
								__( 'Hint text', 'pg-360-generator' )
							) }
						{ toggle(
							'showTooltip',
							__( 'Show a tooltip on hover', 'pg-360-generator' )
						) }
						{ settings.showTooltip &&
							text(
								'tooltip',
								__( 'Tooltip text', 'pg-360-generator' )
							) }
						<SectionReset
							section="defaults"
							settings={ settings }
							setSettings={ setSettings }
						/>
					</PanelBody>

					<PanelBody
						title={ __( 'Colors', 'pg-360-generator' ) }
						initialOpen={ false }
					>
						{ color(
							'accentColor',
							__(
								'Loading bar and focus ring',
								'pg-360-generator'
							)
						) }
						{ color(
							'controlsColor',
							__( 'Control button icons', 'pg-360-generator' )
						) }
						{ color(
							'controlsBackground',
							__(
								'Control button background',
								'pg-360-generator'
							)
						) }
						{ color(
							'hintColor',
							__( 'Hint badge text', 'pg-360-generator' )
						) }
						{ color(
							'hintBackground',
							__( 'Hint badge background', 'pg-360-generator' )
						) }
						<SectionReset
							section="look"
							settings={ settings }
							setSettings={ setSettings }
						/>
					</PanelBody>

					<PanelBody
						title={ __( 'Watermark', 'pg-360-generator' ) }
						initialOpen={ false }
					>
						{ toggle(
							'watermark',
							__(
								'Show a watermark on every view',
								'pg-360-generator'
							),
							__(
								'Views can also turn on their own watermark.',
								'pg-360-generator'
							)
						) }
						{ text(
							'watermarkText',
							__( 'Text', 'pg-360-generator' ),
							__(
								'Used when a view has no watermark text of its own.',
								'pg-360-generator'
							)
						) }
						{ color(
							'watermarkColor',
							__( 'Color', 'pg-360-generator' )
						) }
						{ num(
							'watermarkSize',
							__( 'Size', 'pg-360-generator' ),
							10,
							100
						) }
						<SelectControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'Position', 'pg-360-generator' ) }
							value={ settings.watermarkPosition }
							onChange={ set( 'watermarkPosition' ) }
							options={ [
								{
									value: 'top',
									label: __( 'Top', 'pg-360-generator' ),
								},
								{
									value: 'center',
									label: __( 'Center', 'pg-360-generator' ),
								},
								{
									value: 'bottom',
									label: __( 'Bottom', 'pg-360-generator' ),
								},
							] }
						/>
						{ num(
							'watermarkOpacity',
							__( 'Opacity', 'pg-360-generator' ),
							0.05,
							1,
							0.05
						) }
						{ num(
							'watermarkAngle',
							__( 'Angle (degrees)', 'pg-360-generator' ),
							-180,
							180
						) }
						<SectionReset
							section="watermark"
							settings={ settings }
							setSettings={ setSettings }
						/>
					</PanelBody>

					<PanelBody
						title={ __( 'Hotspots', 'pg-360-generator' ) }
						initialOpen={ false }
					>
						{ toggle(
							'hotspotAllFrames',
							__(
								'New hotspots show on every frame',
								'pg-360-generator'
							)
						) }
						{ color(
							'hotspotColor',
							__( 'Marker color', 'pg-360-generator' )
						) }
						{ color(
							'hotspotBackground',
							__( 'Card background', 'pg-360-generator' )
						) }
						{ color(
							'hotspotTitleColor',
							__( 'Title color', 'pg-360-generator' )
						) }
						{ num(
							'hotspotTitleSize',
							__( 'Title size (px)', 'pg-360-generator' ),
							10,
							32
						) }
						{ color(
							'hotspotTextColor',
							__( 'Text color', 'pg-360-generator' )
						) }
						{ num(
							'hotspotTextSize',
							__( 'Text size (px)', 'pg-360-generator' ),
							10,
							28
						) }
						<SectionReset
							section="hotspots"
							settings={ settings }
							setSettings={ setSettings }
						/>
					</PanelBody>

					<PanelBody
						title={ __( 'Sale badge', 'pg-360-generator' ) }
						initialOpen={ false }
					>
						{ color(
							'saleColor',
							__( 'Badge color', 'pg-360-generator' )
						) }
						<SelectControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'Corner', 'pg-360-generator' ) }
							value={ settings.saleAlign }
							onChange={ set( 'saleAlign' ) }
							options={ [
								{
									value: 'left',
									label: __( 'Top left', 'pg-360-generator' ),
								},
								{
									value: 'right',
									label: __(
										'Top right',
										'pg-360-generator'
									),
								},
							] }
						/>
						<SectionReset
							section="sale"
							settings={ settings }
							setSettings={ setSettings }
						/>
					</PanelBody>

					<PanelBody
						title={ __( 'Data', 'pg-360-generator' ) }
						initialOpen={ false }
					>
						<Toggle
							label={ __(
								'Delete all 360° views when the plugin is deleted',
								'pg-360-generator'
							) }
							help={ __(
								'Images stay in the Media Library. Leave this off if you might reinstall.',
								'pg-360-generator'
							) }
							value={ uninstall }
							onChange={ setUninstall }
						/>
						<Button
							variant="secondary"
							isDestructive
							onClick={ () => setConfirmReset( true ) }
						>
							{ __( 'Reset all settings', 'pg-360-generator' ) }
						</Button>
					</PanelBody>
				</div>

				<aside className="pg360-settings-side">
					<h2>{ __( 'Preview', 'pg-360-generator' ) }</h2>
					<SettingsPreview
						settings={ settings }
						projectId={ previewId }
					/>
					{ !! previewId && (
						<p className="pg360-hint-text">
							{ sprintf(
								/* translators: %s: setting names. */
								__(
									'Shows your newest view with the %s settings above, before you save.',
									'pg-360-generator'
								),
								__(
									'color, watermark, hotspot and badge',
									'pg-360-generator'
								)
							) }
						</p>
					) }
				</aside>
			</div>

			{ confirmReset && (
				<Modal
					title={ __( 'Reset all settings?', 'pg-360-generator' ) }
					onRequestClose={ () => setConfirmReset( false ) }
					size="small"
				>
					<p>
						{ __(
							'Every setting on this page goes back to its default. Your 360° views and the data deletion choice are not changed.',
							'pg-360-generator'
						) }
					</p>
					<div className="pg360-modal-actions">
						<Button
							variant="tertiary"
							onClick={ () => setConfirmReset( false ) }
						>
							{ __( 'Cancel', 'pg-360-generator' ) }
						</Button>
						<Button
							variant="primary"
							isDestructive
							onClick={ resetAll }
						>
							{ __( 'Reset', 'pg-360-generator' ) }
						</Button>
					</div>
				</Modal>
			) }
		</div>
	);
}
