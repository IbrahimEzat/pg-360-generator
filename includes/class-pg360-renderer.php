<?php
/**
 * Unified HTML renderer for PG 360° Generator shortcodes, Gutenberg blocks, and previews.
 *
 * @since      3.0.0
 * @package    Pg360
 * @subpackage Pg360/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Pg360_Renderer {

	/**
	 * Render a 360° viewer for a project array or project ID.
	 *
	 * @param array<string,mixed>|int $project Project data array or ID.
	 * @param array<string,mixed>     $atts    Optional display overrides (align, autoplay, width, preview).
	 * @return string Escaped HTML markup.
	 */
	public static function render( $project, $atts = array() ) {
		if ( is_numeric( $project ) ) {
			$project = Pg360_DB::get_project( (int) $project );
		}

		if ( empty( $project ) || empty( $project['images'] ) ) {
			return '';
		}

		// Ensure frontend assets are enqueued only when a viewer is rendered.
		if ( ! is_admin() ) {
			wp_enqueue_style( 'pg360-public' );
			wp_enqueue_script( 'pg360-viewer' );
		}

		$images      = $project['images'];
		$is_panorama = ( 1 === count( $images ) );
		$first_img   = $images[0];

		$width_pct  = isset( $atts['width'] ) && (int) $atts['width'] > 0
			? Pg360_DB::clamp_int( $atts['width'], 10, 100 )
			: (int) $project['ProjectWidth'];
		$height_pct = (int) $project['ProjectHeight'];

		$cursor_map = array(
			'hand'       => 'grab',
			'grab'       => 'grab',
			'default'    => 'default',
			'none'       => 'none',
			'alias'      => 'alias',
			'col-resize' => 'col-resize',
			'row-resize' => 'row-resize',
			'ew-resize'  => 'ew-resize',
			'ns-resize'  => 'ns-resize',
			''           => 'grab',
		);
		$cursor = isset( $cursor_map[ $project['CursorShape'] ] ) ? $cursor_map[ $project['CursorShape'] ] : 'grab';

		$filter_css = self::build_filter_css( $project['ColorFilter'], $project['FilterSettings'] );

		$autoplay = isset( $atts['autoplay'] ) ? (bool) $atts['autoplay'] : ( (int) $project['Speed'] > 0 );
		$speed    = (int) $project['Speed'];
		if ( $autoplay && $speed <= 0 ) {
			// Autoplay was forced on for a project whose own speed is "off": use a sensible default.
			$speed = 35;
		}

		$config = array(
			'id'                => (int) $project['ID'],
			'name'              => $project['ProjectName'],
			'mode'              => $is_panorama ? 'panorama' : ( $project['NoOfLayer'] > 1 ? '3d' : '360' ),
			'images'            => array_values( array_map( function ( $img ) {
				return $img['ImageURL'];
			}, $images ) ),
			'rows'              => (int) $project['NoOfLayer'],
			'framesPerRow'      => $is_panorama ? 1 : max( 1, (int) floor( count( $images ) / max( 1, (int) $project['NoOfLayer'] ) ) ),
			'loop'              => ( 'loops' === $project['360Type'] ),
			'speed'             => $autoplay ? $speed : 0,
			'cw'                => (bool) $project['CW'],
			'interactive'       => (bool) $project['Interactive'],
			'clickFree'         => (bool) $project['ClickFree'],
			'wheelable'         => (bool) $project['wheelable'],
			'orientable'        => (bool) $project['Orientable'],
			'shy'               => empty( $atts['is_preview'] ) && (bool) $project['Shy'],
			'disableRightClick' => (bool) $project['DisableRightClick'],
			'enableZoom'        => (bool) $project['EnableZoom'],
			'cursor'            => $cursor,
			'preloaderHeight'   => (int) $project['Preloader'],
			'annotations'       => $project['annotations'],
			'annotationStyles'  => array(
				'iconColor' => sanitize_hex_color( (string) Pg360_DB::get_option( 'pg360_annotation_icon_color' ) ) ?: '#ff4500',
				'titleSize' => absint( Pg360_DB::get_option( 'pg360_annotation_title_size' ) ) ?: 14,
				'titleColor'=> sanitize_hex_color( (string) Pg360_DB::get_option( 'pg360_annotation_title_color' ) ) ?: '#ffffff',
				'textSize'  => absint( Pg360_DB::get_option( 'pg360_annotation_text_size' ) ) ?: 13,
				'textColor' => sanitize_hex_color( (string) Pg360_DB::get_option( 'pg360_annotation_text_color' ) ) ?: '#e2e8f0',
				'bgColor'   => sanitize_hex_color( (string) Pg360_DB::get_option( 'pg360_annotation_background_color' ) ) ?: '#0f172a',
			),
		);

		$preloader_color = sanitize_hex_color( (string) Pg360_DB::get_option( 'pg360_preloader_color' ) ) ?: '#ff4500';
		$ctrl_color      = sanitize_hex_color( (string) Pg360_DB::get_option( 'pg360_ctl_btn_color' ) ) ?: '#1e293b';
		$ctrl_bg         = sanitize_hex_color( (string) Pg360_DB::get_option( 'pg360_ctl_background_color' ) ) ?: '#ffffff';
		$hint_color      = sanitize_hex_color( (string) Pg360_DB::get_option( 'pg360_360Hint_color' ) ) ?: '#ffffff';
		$hint_bg         = sanitize_hex_color( (string) Pg360_DB::get_option( 'pg360_360Hint_background_color' ) ) ?: '#0f172a';
		$sale_color      = sanitize_hex_color( (string) Pg360_DB::get_option( 'pg360_sale_color' ) ) ?: '#ef4444';
		$sale_align      = ( 'right' === Pg360_DB::get_option( 'pg360_sale_align' ) ) ? 'right' : 'left';

		$wm_enabled  = (bool) $project['EnableWatermark'] || ( '1' === (string) Pg360_DB::get_option( 'pg360_watermark_chkbox' ) );
		$wm_text     = '' !== $project['WatermarkText'] ? $project['WatermarkText'] : (string) Pg360_DB::get_option( 'pg360_watermark' );
		$wm_color    = sanitize_hex_color( (string) Pg360_DB::get_option( 'pg360_watermark_color' ) ) ?: '#696969';
		$wm_size     = max( 10, min( 100, (int) Pg360_DB::get_option( 'pg360_watermark_size' ) ) );
		$wm_opacity  = max( 0.05, min( 1.0, (float) Pg360_DB::get_option( 'pg360_watermark_opacity' ) ) );
		$wm_angle    = max( -180, min( 180, (int) Pg360_DB::get_option( 'pg360_watermark_angle' ) ) );
		$wm_position = in_array( Pg360_DB::get_option( 'pg360_watermark_position' ), array( 'top', 'center', 'bottom' ), true )
			? Pg360_DB::get_option( 'pg360_watermark_position' )
			: 'center';

		$align_class = '';
		if ( ! empty( $atts['align'] ) ) {
			$align_class = ' align' . sanitize_html_class( $atts['align'] );
		}

		$aspect_style = '';
		if ( ! $is_panorama && $first_img['Width'] > 0 && $first_img['Height'] > 0 ) {
			$ratio = round( ( $first_img['Height'] / $first_img['Width'] ) * ( $height_pct / 100 ) * 100, 3 );
			if ( $ratio > 0 ) {
				$aspect_style = 'aspect-ratio: ' . $first_img['Width'] . ' / ' . max( 1, round( $first_img['Height'] * ( $height_pct / 100 ) ) ) . ';';
			}
		} elseif ( $is_panorama ) {
			$aspect_style = 'aspect-ratio: 16 / 9;';
		}

		$wrapper_vars = sprintf(
			'--pg360-preloader:%s;--pg360-preloader-h:%dpx;--pg360-ctrl-color:%s;--pg360-ctrl-bg:%s;--pg360-hint-color:%s;--pg360-hint-bg:%s;--pg360-sale-color:%s;--pg360-filter:%s;',
			esc_attr( $preloader_color ),
			(int) $project['Preloader'],
			esc_attr( $ctrl_color ),
			esc_attr( $ctrl_bg ),
			esc_attr( $hint_color ),
			esc_attr( $hint_bg ),
			esc_attr( $sale_color ),
			esc_attr( $filter_css )
		);

		$title_attr = ( ! empty( $project['DisplayMouseHint'] ) && '' !== $project['MouseHint'] )
			? ' title="' . esc_attr( $project['MouseHint'] ) . '"'
			: '';

		ob_start();
		?>
		<div class="pg360-wrapper<?php echo esc_attr( $align_class ); ?>"
			style="width: <?php echo esc_attr( (string) $width_pct ); ?>%; <?php echo $wrapper_vars; ?>"
			data-pg360-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>"
			<?php echo $title_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>

			<div class="pg360-stage" style="<?php echo esc_attr( $aspect_style ); ?> cursor: <?php echo esc_attr( $cursor ); ?>;">
				<?php if ( $is_panorama ) : ?>
					<div class="pg360-panorama-layer"
						role="img"
						aria-label="<?php echo esc_attr( $project['ProjectName'] ); ?>"
						style="background-image: url('<?php echo esc_url( $first_img['ImageURL'] ); ?>');">
					</div>
				<?php else : ?>
					<img class="pg360-frame-img"
						src="<?php echo esc_url( $first_img['ImageURL'] ); ?>"
						alt="<?php echo esc_attr( $project['ProjectName'] ); ?>"
						draggable="false" />
				<?php endif; ?>

				<div class="pg360-preloader-bar" aria-hidden="true"><span></span></div>

				<?php if ( '' !== $project['saleText'] ) : ?>
					<div class="pg360-sale-badge pg360-sale-<?php echo esc_attr( $sale_align ); ?>">
						<?php echo esc_html( $project['saleText'] ); ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $project['overlay'] ) && '' !== $project['overlayText'] ) : ?>
					<div class="pg360-hover-overlay">
						<span><?php echo esc_html( $project['overlayText'] ); ?></span>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $project['Display360Hint'] ) && '' !== $project['360Hint'] ) : ?>
					<div class="pg360-rotate-hint">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
							<path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8" />
							<path d="M21 3v5h-5" />
						</svg>
						<span><?php echo esc_html( $project['360Hint'] ); ?></span>
					</div>
				<?php endif; ?>

				<?php if ( $wm_enabled && '' !== $wm_text ) : ?>
					<div class="pg360-watermark pg360-wm-<?php echo esc_attr( $wm_position ); ?>"
						style="color: <?php echo esc_attr( $wm_color ); ?>; opacity: <?php echo esc_attr( (string) $wm_opacity ); ?>; font-size: <?php echo esc_attr( (string) round( $wm_size * 0.45 ) ); ?>px; transform: rotate(<?php echo esc_attr( (string) -$wm_angle ); ?>deg);">
						<?php echo esc_html( $wm_text ); ?>
					</div>
				<?php endif; ?>

				<?php if ( $config['shy'] ) : ?>
					<button type="button" class="pg360-shy-trigger" aria-label="<?php esc_attr_e( 'Load 360° View', 'pg-360-generator' ); ?>">
						<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
							<circle cx="12" cy="12" r="10" />
							<polygon points="10 8 16 12 10 16 10 8" fill="currentColor" />
						</svg>
						<span><?php esc_html_e( 'Click to Load 360°', 'pg-360-generator' ); ?></span>
					</button>
				<?php endif; ?>

				<div class="pg360-hotspots-layer" aria-live="polite"></div>
			</div>

			<?php if ( ! empty( $project['DisplayControlBtn'] ) ) : ?>
				<div class="pg360-controls" role="toolbar" aria-label="<?php esc_attr_e( '360° Viewer Controls', 'pg-360-generator' ); ?>">
					<button type="button" class="pg360-ctrl-btn" data-pg360-action="prev" title="<?php esc_attr_e( 'Previous frame', 'pg-360-generator' ); ?>" aria-label="<?php esc_attr_e( 'Previous frame', 'pg-360-generator' ); ?>">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6" /></svg>
					</button>
					<button type="button" class="pg360-ctrl-btn" data-pg360-action="toggle-play" title="<?php esc_attr_e( 'Play / Pause', 'pg-360-generator' ); ?>" aria-label="<?php esc_attr_e( 'Play / Pause', 'pg-360-generator' ); ?>">
						<svg class="pg360-icon-play" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4" /></svg>
						<svg class="pg360-icon-pause" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" style="display:none"><rect x="6" y="4" width="4" height="16" /><rect x="14" y="4" width="4" height="16" /></svg>
					</button>
					<?php if ( ! empty( $project['EnableZoom'] ) ) : ?>
						<button type="button" class="pg360-ctrl-btn" data-pg360-action="zoom" title="<?php esc_attr_e( 'Toggle zoom', 'pg-360-generator' ); ?>" aria-label="<?php esc_attr_e( 'Toggle zoom', 'pg-360-generator' ); ?>">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8" /><line x1="21" y1="21" x2="16.65" y2="16.65" /><line x1="11" y1="8" x2="11" y2="14" /><line x1="8" y1="11" x2="14" y2="11" /></svg>
						</button>
					<?php endif; ?>
					<button type="button" class="pg360-ctrl-btn" data-pg360-action="fullscreen" title="<?php esc_attr_e( 'Fullscreen', 'pg-360-generator' ); ?>" aria-label="<?php esc_attr_e( 'Fullscreen', 'pg-360-generator' ); ?>">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 3 21 3 21 9" /><polyline points="9 21 3 21 3 15" /><line x1="21" y1="3" x2="14" y2="10" /><line x1="3" y1="21" x2="10" y2="14" /></svg>
					</button>
					<button type="button" class="pg360-ctrl-btn" data-pg360-action="next" title="<?php esc_attr_e( 'Next frame', 'pg-360-generator' ); ?>" aria-label="<?php esc_attr_e( 'Next frame', 'pg-360-generator' ); ?>">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6" /></svg>
					</button>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Build CSS filter string from preset name or custom sliders.
	 *
	 * @param string              $preset   Preset key.
	 * @param array<string, int>  $settings Custom filter settings.
	 * @return string
	 */
	public static function build_filter_css( $preset, $settings ) {
		switch ( $preset ) {
			case 'BW':
				return 'grayscale(100%)';
			case 'PGfilter1':
				return 'sepia(80%) contrast(105%)';
			case 'PGfilter2':
				return 'saturate(180%)';
			case 'PGfilter3':
				return 'hue-rotate(310deg) saturate(135%)';
			case 'PGfilter4':
				return 'hue-rotate(85deg) saturate(130%)';
			case 'PGfilter5':
				return 'brightness(110%) contrast(92%) saturate(120%)';
			case 'PGfilter6':
				return 'contrast(145%) brightness(105%)';
			case 'custom':
				return sprintf(
					'brightness(%d%%) contrast(%d%%) grayscale(%d%%) saturate(%d%%) sepia(%d%%) opacity(%d%%)',
					(int) ( $settings['brightness'] ?? 100 ),
					(int) ( $settings['contrast'] ?? 100 ),
					(int) ( $settings['grayscale'] ?? 0 ),
					(int) ( $settings['saturate'] ?? 100 ),
					(int) ( $settings['sepia'] ?? 0 ),
					(int) ( $settings['opacity'] ?? 100 )
				);
			default:
				return 'none';
		}
	}
}
