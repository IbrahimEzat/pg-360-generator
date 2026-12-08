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

/**
 * Renders the viewer markup and its JSON config.
 */
class Pg360_Renderer {

	/**
	 * A hex colour option, or a default.
	 *
	 * @param string $option  Option name.
	 * @param string $fallback Default colour.
	 * @return string
	 */
	private static function color( $option, $fallback ) {
		$value = sanitize_hex_color( (string) Pg360_DB::get_option( $option ) );
		return $value ? $value : $fallback;
	}

	/**
	 * A positive integer option, or a default.
	 *
	 * @param string $option  Option name.
	 * @param int    $fallback Default value.
	 * @return int
	 */
	private static function int_option( $option, $fallback ) {
		$value = absint( Pg360_DB::get_option( $option ) );
		return $value ? $value : $fallback;
	}

	/**
	 * Render a 360° viewer for a project array or project ID.
	 *
	 * @param array<string,mixed>|int $project Project data array or ID.
	 * @param array<string,mixed>     $atts    Optional display overrides (align, autoplay, width, ratio, is_preview).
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

		$images = $project['images'];
		$mode   = self::resolve_mode( $project );
		if ( 'spin' !== $mode ) {
			// Panoramas, spheres and stills use the first frame only.
			$images = array( $images[0] );
		}
		$is_panorama = in_array( $mode, array( 'panorama', 'sphere' ), true );
		$first_img   = $images[0];
		$frames      = self::frame_sources( $images );
		$rows        = 'spin' === $mode ? max( 1, (int) $project['NoOfLayer'] ) : 1;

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
		$cursor     = isset( $cursor_map[ $project['CursorShape'] ] ) ? $cursor_map[ $project['CursorShape'] ] : 'grab';

		$filter_css = self::build_filter_css( $project['ColorFilter'], $project['FilterSettings'] );

		$autoplay = isset( $atts['autoplay'] ) ? (bool) $atts['autoplay'] : ( (int) $project['Speed'] > 0 );
		$speed    = (int) $project['Speed'];
		if ( $autoplay && $speed <= 0 ) {
			// Autoplay was forced on for a project whose own speed is "off": use a sensible default.
			$speed = 35;
		}

		$config = array(
			'version'           => 4,
			'id'                => (int) $project['ID'],
			'name'              => $project['ProjectName'],
			'mode'              => $mode,
			'frames'            => $frames,
			'images'            => array_values( wp_list_pluck( $frames, 'src' ) ),
			'rows'              => $rows,
			'framesPerRow'      => max( 1, (int) floor( count( $images ) / $rows ) ),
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
				'iconColor'  => self::color( 'pg360_annotation_icon_color', '#ff4500' ),
				'titleSize'  => self::int_option( 'pg360_annotation_title_size', 14 ),
				'titleColor' => self::color( 'pg360_annotation_title_color', '#ffffff' ),
				'textSize'   => self::int_option( 'pg360_annotation_text_size', 13 ),
				'textColor'  => self::color( 'pg360_annotation_text_color', '#e2e8f0' ),
				'bgColor'    => self::color( 'pg360_annotation_background_color', '#0f172a' ),
			),
			'i18n'              => self::viewer_strings(),
		);

		$preloader_color = self::color( 'pg360_preloader_color', '#ff4500' );
		$ctrl_color      = self::color( 'pg360_ctl_btn_color', '#1e293b' );
		$ctrl_bg         = self::color( 'pg360_ctl_background_color', '#ffffff' );
		$hint_color      = self::color( 'pg360_360Hint_color', '#ffffff' );
		$hint_bg         = self::color( 'pg360_360Hint_background_color', '#0f172a' );
		$sale_color      = self::color( 'pg360_sale_color', '#ef4444' );
		$sale_align      = ( 'right' === Pg360_DB::get_option( 'pg360_sale_align' ) ) ? 'right' : 'left';

		$wm_enabled  = (bool) $project['EnableWatermark'] || ( '1' === (string) Pg360_DB::get_option( 'pg360_watermark_chkbox' ) );
		$wm_text     = '' !== $project['WatermarkText'] ? $project['WatermarkText'] : (string) Pg360_DB::get_option( 'pg360_watermark' );
		$wm_color    = self::color( 'pg360_watermark_color', '#696969' );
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

		$aspect_style = 'aspect-ratio: 16 / 9;';
		if ( ! $is_panorama && $first_img['Width'] > 0 && $first_img['Height'] > 0 ) {
			$aspect_style = 'aspect-ratio: ' . (int) $first_img['Width'] . ' / ' . max( 1, (int) round( $first_img['Height'] * ( $height_pct / 100 ) ) ) . ';';
		}

		$ratio = isset( $atts['ratio'] ) ? self::sanitize_ratio( $atts['ratio'] ) : '';
		if ( '' !== $ratio ) {
			$aspect_style = 'aspect-ratio: ' . $ratio . ';';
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
			style="width: <?php echo esc_attr( (string) $width_pct ); ?>%; <?php echo $wrapper_vars; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each value is escaped in the sprintf above. ?>"
			data-pg360-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>"
			<?php echo $title_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>

			<div class="pg360-stage" style="<?php echo esc_attr( $aspect_style ); ?> cursor: <?php echo esc_attr( $cursor ); ?>;">
				<img class="pg360-frame-img<?php echo $is_panorama ? ' pg360-frame-cover' : ''; ?>"
					src="<?php echo esc_url( self::pick_source( $frames[0], 1024 ) ); ?>"
					<?php if ( count( $frames[0]['set'] ) > 1 ) : ?>
						srcset="<?php echo esc_attr( self::srcset( $frames[0] ) ); ?>"
						sizes="(max-width: 782px) 100vw, <?php echo esc_attr( (string) $width_pct ); ?>vw"
					<?php endif; ?>
					<?php if ( $first_img['Width'] > 0 && $first_img['Height'] > 0 ) : ?>
						width="<?php echo esc_attr( (string) $first_img['Width'] ); ?>"
						height="<?php echo esc_attr( (string) $first_img['Height'] ); ?>"
					<?php endif; ?>
					alt="<?php echo esc_attr( $project['ProjectName'] ); ?>"
					decoding="async"
					draggable="false" />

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

				<div class="pg360-hotspots-layer"></div>
			</div>

			<?php if ( ! empty( $project['DisplayControlBtn'] ) ) : ?>
				<div class="pg360-controls" role="toolbar" aria-label="<?php esc_attr_e( '360° Viewer Controls', 'pg-360-generator' ); ?>">
					<button type="button" class="pg360-ctrl-btn" data-pg360-action="prev" title="<?php esc_attr_e( 'Previous frame', 'pg-360-generator' ); ?>" aria-label="<?php esc_attr_e( 'Previous frame', 'pg-360-generator' ); ?>">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><polyline points="15 18 9 12 15 6" /></svg>
					</button>
					<button type="button" class="pg360-ctrl-btn" data-pg360-action="toggle-play" title="<?php esc_attr_e( 'Play / Pause', 'pg-360-generator' ); ?>" aria-label="<?php esc_attr_e( 'Play / Pause', 'pg-360-generator' ); ?>" aria-pressed="false">
						<svg class="pg360-icon-play" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><polygon points="6 4 20 12 6 20 6 4" /></svg>
						<svg class="pg360-icon-pause" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false" style="display:none"><rect x="6" y="4" width="4" height="16" /><rect x="14" y="4" width="4" height="16" /></svg>
					</button>
					<?php if ( ! empty( $project['EnableZoom'] ) ) : ?>
						<button type="button" class="pg360-ctrl-btn" data-pg360-action="zoom" title="<?php esc_attr_e( 'Toggle zoom', 'pg-360-generator' ); ?>" aria-label="<?php esc_attr_e( 'Toggle zoom', 'pg-360-generator' ); ?>" aria-pressed="false">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="8" /><line x1="21" y1="21" x2="16.65" y2="16.65" /><line x1="11" y1="8" x2="11" y2="14" /><line x1="8" y1="11" x2="14" y2="11" /></svg>
						</button>
					<?php endif; ?>
					<button type="button" class="pg360-ctrl-btn" data-pg360-action="fullscreen" title="<?php esc_attr_e( 'Fullscreen', 'pg-360-generator' ); ?>" aria-label="<?php esc_attr_e( 'Fullscreen', 'pg-360-generator' ); ?>">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><polyline points="15 3 21 3 21 9" /><polyline points="9 21 3 21 3 15" /><line x1="21" y1="3" x2="14" y2="10" /><line x1="3" y1="21" x2="10" y2="14" /></svg>
					</button>
					<button type="button" class="pg360-ctrl-btn" data-pg360-action="next" title="<?php esc_attr_e( 'Next frame', 'pg-360-generator' ); ?>" aria-label="<?php esc_attr_e( 'Next frame', 'pg-360-generator' ); ?>">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><polyline points="9 18 15 12 9 6" /></svg>
					</button>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Validate an aspect ratio such as "16/9" or "4 / 3".
	 *
	 * @since 4.0.0
	 *
	 * @param mixed $ratio Ratio.
	 * @return string "W / H", or '' when invalid.
	 */
	public static function sanitize_ratio( $ratio ) {
		if ( ! is_string( $ratio ) || ! preg_match( '#^\s*(\d{1,3})\s*[/:]\s*(\d{1,3})\s*$#', $ratio, $m ) ) {
			return '';
		}
		$w = (int) $m[1];
		$h = (int) $m[2];
		return ( $w > 0 && $h > 0 ) ? $w . ' / ' . $h : '';
	}

	/**
	 * Resolve the viewer mode for a project.
	 *
	 * @param array<string,mixed> $project Project data.
	 * @return string spin|panorama|sphere|still
	 */
	public static function resolve_mode( $project ) {
		$mode = isset( $project['Mode'] ) ? (string) $project['Mode'] : 'auto';
		if ( in_array( $mode, array( 'spin', 'panorama', 'sphere', 'still' ), true ) ) {
			return ( 'spin' === $mode && count( $project['images'] ) < 2 ) ? 'still' : $mode;
		}
		return 1 === count( $project['images'] ) ? 'panorama' : 'spin';
	}

	/**
	 * Responsive sources for each frame.
	 *
	 * Uses the sizes WordPress already generated (no extra image size is
	 * registered, so uploads are not multiplied site-wide). Each frame gets
	 * `set`: a list of [url, width] pairs, smallest first, ending with the
	 * original file for zoom.
	 *
	 * @param array<int, array<string,mixed>> $images 3.x-shaped image rows.
	 * @return array<int, array<string,mixed>>
	 */
	public static function frame_sources( $images ) {
		$ids = array_filter( array_map( 'absint', wp_list_pluck( $images, 'AttachmentID' ) ) );
		if ( $ids ) {
			update_postmeta_cache( $ids );
		}

		$wanted = array( 'medium_large', 'large', '1536x1536', '2048x2048' );
		$frames = array();
		foreach ( $images as $img ) {
			$src    = (string) $img['ImageURL'];
			$width  = (int) $img['Width'];
			$height = (int) $img['Height'];
			$set    = array();

			$att_id = (int) $img['AttachmentID'];
			$meta   = $att_id ? wp_get_attachment_metadata( $att_id ) : false;
			$sizes  = is_array( $meta ) && ! empty( $meta['sizes'] ) ? $meta['sizes'] : array();
			$base   = trailingslashit( dirname( $src ) );
			foreach ( $wanted as $size ) {
				if ( ! isset( $sizes[ $size ] ) ) {
					continue;
				}
				$w = (int) $sizes[ $size ]['width'];
				$h = max( 1, (int) $sizes[ $size ]['height'] );
				// Skip sizes that crop to a different aspect ratio.
				if ( $width > 0 && $height > 0 && abs( ( $width / $height ) - ( $w / $h ) ) > 0.02 * ( $width / $height ) ) {
					continue;
				}
				if ( $width <= 0 || $w < $width ) {
					$set[ $w ] = array( esc_url_raw( $base . rawurlencode( (string) $sizes[ $size ]['file'] ) ), $w );
				}
			}
			$set[ max( 1, $width ) + 100000 ] = array( esc_url_raw( $src ), $width );
			ksort( $set );

			$frames[] = array(
				'src' => esc_url_raw( $src ),
				'w'   => $width,
				'h'   => $height,
				'set' => array_values( $set ),
			);
		}
		return $frames;
	}

	/**
	 * Smallest source at least $target px wide (or the largest one).
	 *
	 * @param array<string,mixed> $frame  Frame from frame_sources().
	 * @param int                 $target Target width in px.
	 * @return string
	 */
	public static function pick_source( $frame, $target ) {
		foreach ( $frame['set'] as $candidate ) {
			if ( $candidate[1] >= $target ) {
				return $candidate[0];
			}
		}
		return $frame['src'];
	}

	/**
	 * Srcset attribute value for a frame.
	 *
	 * @param array<string,mixed> $frame Frame from frame_sources().
	 * @return string
	 */
	public static function srcset( $frame ) {
		$parts = array();
		foreach ( $frame['set'] as $candidate ) {
			if ( $candidate[1] > 0 ) {
				$parts[] = $candidate[0] . ' ' . (int) $candidate[1] . 'w';
			}
		}
		return implode( ', ', $parts );
	}

	/**
	 * Translated strings used by the viewer script.
	 *
	 * @return array<string, string>
	 */
	public static function viewer_strings() {
		return array(
			'label'           => __( '360° view', 'pg-360-generator' ),
			'roledescription' => __( '360° viewer', 'pg-360-generator' ),
			/* translators: 1: current frame number, 2: total number of frames. */
			'frameOf'         => __( 'Frame %1$d of %2$d', 'pg-360-generator' ),
			/* translators: 1: current row number, 2: total number of rows. */
			'rowOf'           => __( 'row %1$d of %2$d', 'pg-360-generator' ),
			/* translators: %d: zoom level in percent. */
			'zoom'            => __( 'Zoom %d%%', 'pg-360-generator' ),
			'viewDetails'     => __( 'View details', 'pg-360-generator' ),
			'hotspot'         => __( 'Hotspot', 'pg-360-generator' ),
			'keyboardHelp'    => __( 'Use arrow keys to rotate, plus and minus to zoom, space to play or pause.', 'pg-360-generator' ),
		);
	}

	/**
	 * Build CSS filter string from preset name or custom sliders.
	 *
	 * @param string             $preset   Preset key.
	 * @param array<string, int> $settings Custom filter settings.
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
