/**
 * Project settings panels: behavior, look, sale badge & overlay.
 */
import { __ } from '@wordpress/i18n';
import {
	RangeControl,
	SelectControl,
	TextControl,
} from '@wordpress/components';

import { Toggle } from './controls';
import { resolveMode } from '../utils';

const bool = ( v ) => ( v ? 1 : 0 );

export function BehaviorPanel( { draft, edit } ) {
	const mode = resolveMode( draft.Mode, draft.frames.length );
	const isSpin = mode === 'spin';
	return (
		<>
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Viewer mode', 'pg-360-generator' ) }
				value={ draft.Mode || 'auto' }
				onChange={ ( v ) => edit( { Mode: v } ) }
				options={ [
					{
						value: 'auto',
						label: __( 'Automatic', 'pg-360-generator' ),
					},
					{
						value: 'spin',
						label: __( '360° / 3D spin', 'pg-360-generator' ),
					},
					{
						value: 'panorama',
						label: __( 'Flat panorama', 'pg-360-generator' ),
					},
					{
						value: 'sphere',
						label: __( '360° photo (sphere)', 'pg-360-generator' ),
					},
					{
						value: 'still',
						label: __( 'Still image', 'pg-360-generator' ),
					},
				] }
				help={ __(
					'Automatic: a spin for several images, a panorama for one.',
					'pg-360-generator'
				) }
			/>
			{ isSpin && (
				<>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Rows of photos', 'pg-360-generator' ) }
						help={ __(
							'More than 1 for a 3D view: visitors drag up and down to tilt.',
							'pg-360-generator'
						) }
						min={ 1 }
						max={ 20 }
						value={ parseInt( draft.NoOfLayer, 10 ) || 1 }
						onChange={ ( v ) =>
							edit( { NoOfLayer: v || 1 }, 'rows' )
						}
					/>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'At the last photo', 'pg-360-generator' ) }
						value={ draft[ '360Type' ] }
						onChange={ ( v ) => edit( { '360Type': v } ) }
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
				</>
			) }
			<RangeControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Auto-rotate speed', 'pg-360-generator' ) }
				help={ __(
					'0 turns auto-rotate off. Visitors who ask for reduced motion never see it.',
					'pg-360-generator'
				) }
				min={ 0 }
				max={ 100 }
				value={ parseInt( draft.Speed, 10 ) || 0 }
				onChange={ ( v ) => edit( { Speed: v || 0 }, 'speed' ) }
			/>
			<Toggle
				label={ __( 'Turn the other way', 'pg-360-generator' ) }
				value={ draft.CW }
				onChange={ ( v ) => edit( { CW: bool( v ) } ) }
			/>
			<Toggle
				label={ __( 'Visitors can drag', 'pg-360-generator' ) }
				value={ draft.Interactive }
				onChange={ ( v ) => edit( { Interactive: bool( v ) } ) }
			/>
			<Toggle
				label={ __( 'Turn on mouse hover', 'pg-360-generator' ) }
				value={ draft.ClickFree }
				onChange={ ( v ) => edit( { ClickFree: bool( v ) } ) }
			/>
			<Toggle
				label={ __( 'Turn with the mouse wheel', 'pg-360-generator' ) }
				value={ draft.wheelable }
				onChange={ ( v ) => edit( { wheelable: bool( v ) } ) }
			/>
			<Toggle
				label={ __( 'Turn by tilting the phone', 'pg-360-generator' ) }
				value={ draft.Orientable }
				onChange={ ( v ) => edit( { Orientable: bool( v ) } ) }
			/>
			<Toggle
				label={ __( 'Zoom', 'pg-360-generator' ) }
				help={ __(
					'Pinch, double-click, Ctrl + wheel or the zoom button.',
					'pg-360-generator'
				) }
				value={ draft.EnableZoom }
				onChange={ ( v ) => edit( { EnableZoom: bool( v ) } ) }
			/>
			<Toggle
				label={ __( 'Load only after a click', 'pg-360-generator' ) }
				help={ __(
					'Shows a play button first. Good for pages with many views.',
					'pg-360-generator'
				) }
				value={ draft.Shy }
				onChange={ ( v ) => edit( { Shy: bool( v ) } ) }
			/>
			<Toggle
				label={ __( 'Block the right-click menu', 'pg-360-generator' ) }
				value={ draft.DisableRightClick }
				onChange={ ( v ) => edit( { DisableRightClick: bool( v ) } ) }
			/>
		</>
	);
}

const FILTERS = () => [
	{ value: 'default', label: __( 'None', 'pg-360-generator' ) },
	{ value: 'BW', label: __( 'Black & white', 'pg-360-generator' ) },
	{ value: 'PGfilter1', label: __( 'Sepia', 'pg-360-generator' ) },
	{ value: 'PGfilter2', label: __( 'Vivid', 'pg-360-generator' ) },
	{ value: 'PGfilter3', label: __( 'Rose', 'pg-360-generator' ) },
	{ value: 'PGfilter4', label: __( 'Green tint', 'pg-360-generator' ) },
	{ value: 'PGfilter5', label: __( 'Bright', 'pg-360-generator' ) },
	{ value: 'PGfilter6', label: __( 'High contrast', 'pg-360-generator' ) },
	{ value: 'custom', label: __( 'Custom', 'pg-360-generator' ) },
];

const SLIDERS = () => [
	[ 'brightness', __( 'Brightness', 'pg-360-generator' ), 0, 200 ],
	[ 'contrast', __( 'Contrast', 'pg-360-generator' ), 0, 200 ],
	[ 'saturate', __( 'Saturation', 'pg-360-generator' ), 0, 200 ],
	[ 'grayscale', __( 'Grayscale', 'pg-360-generator' ), 0, 100 ],
	[ 'sepia', __( 'Sepia', 'pg-360-generator' ), 0, 100 ],
	[ 'opacity', __( 'Opacity', 'pg-360-generator' ), 0, 100 ],
];

export function LookPanel( { draft, edit } ) {
	const filters = draft.FilterSettings || {};
	return (
		<>
			<RangeControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __(
					'Width (% of the content area)',
					'pg-360-generator'
				) }
				min={ 10 }
				max={ 100 }
				value={ parseInt( draft.ProjectWidth, 10 ) || 100 }
				onChange={ ( v ) =>
					edit( { ProjectWidth: v || 100 }, 'width' )
				}
			/>
			<RangeControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Height (% of the image)', 'pg-360-generator' ) }
				help={ __(
					'Lower values crop the top and bottom.',
					'pg-360-generator'
				) }
				min={ 10 }
				max={ 100 }
				value={ parseInt( draft.ProjectHeight, 10 ) || 100 }
				onChange={ ( v ) =>
					edit( { ProjectHeight: v || 100 }, 'height' )
				}
			/>
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Color filter', 'pg-360-generator' ) }
				value={ draft.ColorFilter }
				options={ FILTERS() }
				onChange={ ( v ) => edit( { ColorFilter: v } ) }
			/>
			{ draft.ColorFilter === 'custom' &&
				SLIDERS().map( ( [ key, label, min, max ] ) => (
					<RangeControl
						key={ key }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ label }
						min={ min }
						max={ max }
						value={ filters[ key ] }
						onChange={ ( v ) =>
							edit(
								{ FilterSettings: { ...filters, [ key ]: v } },
								`filter-${ key }`
							)
						}
					/>
				) ) }
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Mouse pointer', 'pg-360-generator' ) }
				value={ draft.CursorShape || 'grab' }
				onChange={ ( v ) => edit( { CursorShape: v } ) }
				options={ [
					{ value: 'grab', label: __( 'Hand', 'pg-360-generator' ) },
					{
						value: 'ew-resize',
						label: __( 'Left-right arrows', 'pg-360-generator' ),
					},
					{
						value: 'col-resize',
						label: __( 'Column arrows', 'pg-360-generator' ),
					},
					{
						value: 'default',
						label: __( 'Normal arrow', 'pg-360-generator' ),
					},
				] }
			/>
			<RangeControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Loading bar height (px)', 'pg-360-generator' ) }
				min={ 1 }
				max={ 10 }
				value={ parseInt( draft.Preloader, 10 ) || 3 }
				onChange={ ( v ) => edit( { Preloader: v || 3 }, 'preloader' ) }
			/>
			<Toggle
				label={ __( 'Show the control buttons', 'pg-360-generator' ) }
				value={ draft.DisplayControlBtn }
				onChange={ ( v ) => edit( { DisplayControlBtn: bool( v ) } ) }
			/>
			<Toggle
				label={ __( 'Show a hint badge', 'pg-360-generator' ) }
				value={ draft.Display360Hint }
				onChange={ ( v ) => edit( { Display360Hint: bool( v ) } ) }
			/>
			{ !! Number( draft.Display360Hint ) && (
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Hint text', 'pg-360-generator' ) }
					value={ draft[ '360Hint' ] }
					maxLength={ 100 }
					onChange={ ( v ) => edit( { '360Hint': v }, 'hint' ) }
				/>
			) }
			<Toggle
				label={ __( 'Show a tooltip on hover', 'pg-360-generator' ) }
				value={ draft.DisplayMouseHint }
				onChange={ ( v ) => edit( { DisplayMouseHint: bool( v ) } ) }
			/>
			{ !! Number( draft.DisplayMouseHint ) && (
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Tooltip text', 'pg-360-generator' ) }
					value={ draft.MouseHint }
					maxLength={ 100 }
					onChange={ ( v ) => edit( { MouseHint: v }, 'tooltip' ) }
				/>
			) }
			<Toggle
				label={ __( 'Watermark', 'pg-360-generator' ) }
				help={ __(
					'Color, size and position are set in Settings.',
					'pg-360-generator'
				) }
				value={ draft.EnableWatermark }
				onChange={ ( v ) => edit( { EnableWatermark: bool( v ) } ) }
			/>
			{ !! Number( draft.EnableWatermark ) && (
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Watermark text', 'pg-360-generator' ) }
					value={ draft.WatermarkText }
					maxLength={ 120 }
					onChange={ ( v ) =>
						edit( { WatermarkText: v }, 'watermark' )
					}
				/>
			) }
		</>
	);
}

export function CommercePanel( { draft, edit } ) {
	return (
		<>
			<TextControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Sale badge', 'pg-360-generator' ) }
				help={ __(
					'For example “-20%” or “New”. Leave empty for no badge.',
					'pg-360-generator'
				) }
				value={ draft.saleText }
				maxLength={ 40 }
				onChange={ ( v ) => edit( { saleText: v }, 'sale' ) }
			/>
			<Toggle
				label={ __(
					'Text over the image on hover',
					'pg-360-generator'
				) }
				value={ draft.overlay }
				onChange={ ( v ) => edit( { overlay: bool( v ) } ) }
			/>
			{ !! Number( draft.overlay ) && (
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Overlay text', 'pg-360-generator' ) }
					value={ draft.overlayText }
					maxLength={ 120 }
					onChange={ ( v ) => edit( { overlayText: v }, 'overlay' ) }
				/>
			) }
		</>
	);
}
