<?php
/**
 * Project repository and sanitization helpers for 360° Generator.
 *
 * Since 4.0.0 projects are stored as `pg360_project` posts (see Pg360_Post_Type).
 * The public methods keep the 3.x array shape so the renderer, REST API, and
 * admin screens work unchanged while they are rebuilt.
 *
 * @since      3.0.0
 * @package    Pg360
 * @subpackage Pg360/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Repository for 360° projects stored in the `pg360_project` post type.
 */
class Pg360_DB {

	const META_FRAMES     = '_pg360_frames';
	const META_CONFIG     = '_pg360_config';
	const META_HOTSPOTS   = '_pg360_hotspots';
	const META_LEGACY_ID  = '_pg360_legacy_id';
	const META_LEGACY_TAG = '_pg360_legacy_tag';

	const CACHE_KEY = 'pg360_shortcodes_map';

	/**
	 * Viewer modes. "auto" = panorama for one image, spin otherwise.
	 *
	 * @var array<int, string>
	 */
	const MODES = array( 'auto', 'spin', 'panorama', 'sphere', 'still' );

	/**
	 * Names of the 2.x/3.x custom tables (read only by the migrator and uninstaller).
	 *
	 * @return array<string, string>
	 */
	public static function tables() {
		global $wpdb;
		return array(
			'projects'    => $wpdb->prefix . 'pg360_project_details',
			'images'      => $wpdb->prefix . 'pg360_images_details',
			'annotations' => $wpdb->prefix . 'pg360_annotation_details',
		);
	}

	/**
	 * Default global settings values.
	 *
	 * @return array<string, mixed>
	 */
	public static function default_options() {
		return array(
			'pg360_project_name'                => 'Project',
			'pg360_image_width'                 => 100,
			'pg360_image_height'                => 100,
			'pg360_rotation_speed'              => 35,
			'pg360_loadingbar_width'            => 3,
			'pg360_no_of_vertical_layer'        => 1,
			'pg360_type360'                     => 'loops',
			'pg360_interactive'                 => '1',
			'pg360_responsive'                  => '1',
			'pg360_click_free'                  => '0',
			'pg360_control_button'              => '1',
			'pg360_inverse'                     => '0',
			'pg360_shy'                         => '0',
			'pg360_wheelable'                   => '1',
			'pg360_DRC'                         => '0',
			'pg360_enable_zoom'                 => '1',
			'pg360_display_mouse_hint'          => '1',
			'pg360_mouse_hint'                  => '',
			'pg360_display_360Hint'             => '1',
			'pg360_360Hint'                     => __( 'Drag to Rotate', 'pg-360-generator' ),
			'pg360_watermark_chkbox'            => '0',
			'pg360_watermark'                   => '',
			'pg360_watermark_color'             => '#696969',
			'pg360_watermark_size'              => 35,
			'pg360_watermark_position'          => 'center',
			'pg360_watermark_opacity'           => 0.5,
			'pg360_watermark_angle'             => 0,
			'pg360_ctl_btn_color'               => '#1e293b',
			'pg360_ctl_background_color'        => '#ffffff',
			'pg360_preloader_color'             => '#ff4500',
			'pg360_360Hint_color'               => '#ffffff',
			'pg360_360Hint_background_color'    => '#0f172a',
			'pg360_sale_align'                  => 'left',
			'pg360_sale_color'                  => '#ef4444',
			'pg360_annotation_view'             => '0',
			'pg360_annotation_display'          => '1',
			'pg360_annotation_icon_color'       => '#ff4500',
			'pg360_annotation_title_size'       => 14,
			'pg360_annotation_title_color'      => '#ffffff',
			'pg360_annotation_text_size'        => 13,
			'pg360_annotation_text_color'       => '#e2e8f0',
			'pg360_annotation_background_color' => '#0f172a',
			'pg360_delete_data_on_uninstall'    => '0',
		);
	}

	/**
	 * Read a global setting by its 3.x option name.
	 *
	 * Settings live in the single `pg360_settings` option since 4.0
	 * (see Pg360_Settings); this keeps the old names working.
	 *
	 * @param string $key Option name, e.g. `pg360_watermark`.
	 * @return mixed
	 */
	public static function get_option( $key ) {
		$value = Pg360_Settings::get_legacy( $key );
		if ( null !== $value ) {
			return $value;
		}
		$defaults = self::default_options();
		return get_option( $key, array_key_exists( $key, $defaults ) ? $defaults[ $key ] : '' );
	}

	/**
	 * Sanitize a project name (letters, numbers, dashes, underscores, up to 80 chars).
	 *
	 * Kept for the legacy settings screen; v4 project titles are free text.
	 *
	 * @param string $raw Raw name.
	 * @return string
	 */
	public static function sanitize_project_name( $raw ) {
		$clean = preg_replace( '/[^A-Za-z0-9_-]/', '', sanitize_text_field( (string) $raw ) );
		$clean = substr( (string) $clean, 0, 80 );
		return '' !== $clean ? $clean : 'Project';
	}

	/**
	 * Sanitize a free-text project title.
	 *
	 * @since 4.0.0
	 *
	 * @param mixed $raw Raw title.
	 * @return string
	 */
	public static function sanitize_title( $raw ) {
		$title = trim( sanitize_text_field( (string) $raw ) );
		$title = mb_substr( $title, 0, 120 );
		return '' !== $title ? $title : __( 'Untitled 360°', 'pg-360-generator' );
	}

	/**
	 * Invalidate cached shortcode map.
	 */
	public static function clear_cache() {
		delete_transient( self::CACHE_KEY );
	}

	/**
	 * Return [ legacy shortcode tag => project ID ] map (cached).
	 *
	 * @return array<string, int>
	 */
	public static function get_shortcode_map() {
		$cached = get_transient( self::CACHE_KEY );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT pm.post_id, pm.meta_value FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s AND p.post_type = %s AND p.post_status = 'publish'",
				self::META_LEGACY_TAG,
				Pg360_Post_Type::POST_TYPE
			)
		);

		$map = array();
		foreach ( (array) $rows as $row ) {
			if ( '' !== (string) $row->meta_value ) {
				$map[ (string) $row->meta_value ] = (int) $row->post_id;
			}
		}

		set_transient( self::CACHE_KEY, $map, DAY_IN_SECONDS );
		return $map;
	}

	/**
	 * Whether a post ID is a 360° project.
	 *
	 * @since 4.0.0
	 *
	 * @param int $id Post ID.
	 * @return bool
	 */
	public static function is_project( $id ) {
		$id = absint( $id );
		return $id > 0 && Pg360_Post_Type::POST_TYPE === get_post_type( $id );
	}

	/**
	 * Resolve an ID from a block or shortcode to a project post ID.
	 *
	 * Accepts v4 post IDs and the project IDs used by 3.x (stored in
	 * `_pg360_legacy_id` during migration).
	 *
	 * @since 4.0.0
	 *
	 * @param int $id Post ID or 3.x project ID.
	 * @return int Project post ID, or 0.
	 */
	public static function resolve_project_id( $id ) {
		$id = absint( $id );
		if ( 0 === $id ) {
			return 0;
		}
		if ( self::is_project( $id ) ) {
			return $id;
		}
		$found = get_posts(
			array(
				'post_type'        => Pg360_Post_Type::POST_TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => true,
				'meta_key'         => self::META_LEGACY_ID, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'       => (string) $id, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return $found ? (int) $found[0] : 0;
	}

	/**
	 * Get all projects with their frames and hotspots (newest first).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_all_projects() {
		$posts = get_posts(
			array(
				'post_type'        => Pg360_Post_Type::POST_TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => -1,
				'orderby'          => 'date',
				'order'            => 'DESC',
				'no_found_rows'    => true,
				'suppress_filters' => true,
			)
		);

		$result = array();
		foreach ( $posts as $post ) {
			$project = self::build_project( $post );
			if ( ! empty( $project['images'] ) ) {
				$result[] = $project;
			}
		}
		return $result;
	}

	/**
	 * Get a single project by post ID.
	 *
	 * @param int $project_id Project post ID.
	 * @return array<string, mixed>|null
	 */
	public static function get_project( $project_id ) {
		$project_id = absint( $project_id );
		if ( ! self::is_project( $project_id ) ) {
			return null;
		}
		$post = get_post( $project_id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return null;
		}
		return self::build_project( $post );
	}

	/**
	 * Get a project by legacy shortcode tag, title, or slug.
	 *
	 * @param string $identifier Legacy tag, project title, or slug.
	 * @return array<string, mixed>|null
	 */
	public static function get_project_by_identifier( $identifier ) {
		$identifier = sanitize_text_field( (string) $identifier );
		if ( '' === $identifier ) {
			return null;
		}

		$map = self::get_shortcode_map();
		if ( isset( $map[ $identifier ] ) ) {
			return self::get_project( $map[ $identifier ] );
		}
		if ( isset( $map[ 'prodgraphy-' . $identifier ] ) ) {
			return self::get_project( $map[ 'prodgraphy-' . $identifier ] );
		}

		$base = array(
			'post_type'        => Pg360_Post_Type::POST_TYPE,
			'post_status'      => 'publish',
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
		);

		$found = get_posts( $base + array( 'title' => $identifier ) );
		if ( ! $found ) {
			$found = get_posts( $base + array( 'name' => sanitize_title( $identifier ) ) );
		}
		return $found ? self::get_project( (int) $found[0] ) : null;
	}

	/**
	 * Default viewer configuration for a new project, from the global settings.
	 *
	 * @since 4.0.0
	 *
	 * @return array<string, mixed>
	 */
	public static function default_config() {
		return array(
			'ProjectWidth'      => self::clamp_int( self::get_option( 'pg360_image_width' ), 10, 100 ),
			'ProjectHeight'     => self::clamp_int( self::get_option( 'pg360_image_height' ), 10, 100 ),
			'NoOfLayer'         => self::clamp_int( self::get_option( 'pg360_no_of_vertical_layer' ), 1, 20 ),
			'Mode'              => 'auto',
			'CursorShape'       => 'grab',
			'ColorFilter'       => 'default',
			'FilterSettings'    => self::default_filter_settings(),
			'DisplayControlBtn' => (int) (bool) self::get_option( 'pg360_control_button' ),
			'Speed'             => self::clamp_int( self::get_option( 'pg360_rotation_speed' ), 0, 100 ),
			'Preloader'         => self::clamp_int( self::get_option( 'pg360_loadingbar_width' ), 1, 10 ),
			'Interactive'       => (int) (bool) self::get_option( 'pg360_interactive' ),
			'Orientable'        => (int) (bool) self::get_option( 'pg360_responsive' ),
			'ClickFree'         => (int) (bool) self::get_option( 'pg360_click_free' ),
			'CW'                => (int) (bool) self::get_option( 'pg360_inverse' ),
			'Shy'               => (int) (bool) self::get_option( 'pg360_shy' ),
			'wheelable'         => (int) (bool) self::get_option( 'pg360_wheelable' ),
			'360Type'           => 'non-loop' === self::get_option( 'pg360_type360' ) ? 'non-loop' : 'loops',
			'DisableRightClick' => (int) (bool) self::get_option( 'pg360_DRC' ),
			'DisplayMouseHint'  => (int) (bool) self::get_option( 'pg360_display_mouse_hint' ),
			'MouseHint'         => sanitize_text_field( (string) self::get_option( 'pg360_mouse_hint' ) ),
			'Display360Hint'    => (int) (bool) self::get_option( 'pg360_display_360Hint' ),
			'360Hint'           => sanitize_text_field( (string) self::get_option( 'pg360_360Hint' ) ),
			'saleText'          => '',
			'overlay'           => 0,
			'overlayText'       => '',
			'EnableZoom'        => (int) (bool) self::get_option( 'pg360_enable_zoom' ),
			'EnableWatermark'   => (int) (bool) self::get_option( 'pg360_watermark_chkbox' ),
			'WatermarkText'     => sanitize_text_field( (string) self::get_option( 'pg360_watermark' ) ),
		);
	}

	/**
	 * Create a new 360° project from ordered attachment IDs.
	 *
	 * @param string              $name           Project title.
	 * @param array<int, int>     $attachment_ids Ordered attachment IDs.
	 * @param array<string,mixed> $overrides      Optional settings overrides.
	 * @return int|WP_Error New project ID or error.
	 */
	public static function create_project( $name, $attachment_ids, $overrides = array() ) {
		$attachment_ids = array_values( array_filter( array_map( 'absint', (array) $attachment_ids ), 'wp_attachment_is_image' ) );
		if ( empty( $attachment_ids ) ) {
			return new WP_Error( 'pg360_no_images', __( 'Please select or upload at least one image.', 'pg-360-generator' ) );
		}

		$post_id = wp_insert_post(
			array(
				'post_type'   => Pg360_Post_Type::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => self::sanitize_title( $name ? $name : self::get_option( 'pg360_project_name' ) ),
				'post_author' => get_current_user_id(),
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return new WP_Error( 'pg360_db_insert_failed', __( 'Could not create 360° project.', 'pg-360-generator' ) );
		}

		$frames = array();
		foreach ( $attachment_ids as $att_id ) {
			$frames[] = array(
				'key'           => wp_generate_uuid4(),
				'attachment_id' => $att_id,
			);
		}
		update_post_meta( $post_id, self::META_FRAMES, $frames );
		update_post_meta( $post_id, self::META_HOTSPOTS, array() );
		update_post_meta( $post_id, self::META_CONFIG, self::default_config() );

		// Apply overrides through the same validation as updates.
		$allowed_overrides = array_intersect_key(
			(array) $overrides,
			array_flip( array( 'NoOfLayer', 'Mode', 'ProjectWidth', 'ProjectHeight', 'CursorShape', 'ColorFilter', 'DisplayControlBtn', 'Speed', 'Preloader', 'Interactive', 'Orientable', 'ClickFree', 'CW', 'Shy', 'wheelable', '360Type', 'DisableRightClick', 'EnableZoom' ) )
		);
		if ( $allowed_overrides ) {
			self::update_project( $post_id, $allowed_overrides );
		}

		self::clear_cache();
		return (int) $post_id;
	}

	/**
	 * Update a project. Only fields present in $raw are changed.
	 *
	 * @param int   $project_id Project ID.
	 * @param mixed $raw        Input payload (array of fields).
	 * @return bool|WP_Error
	 */
	public static function update_project( $project_id, $raw ) {
		$project_id = absint( $project_id );
		if ( ! self::is_project( $project_id ) ) {
			return new WP_Error( 'pg360_not_found', __( 'Project not found.', 'pg-360-generator' ) );
		}

		$raw    = is_array( $raw ) ? $raw : array();
		$has    = static function ( $key ) use ( $raw ) {
			return array_key_exists( $key, $raw );
		};
		$config = array_merge( self::default_config(), (array) get_post_meta( $project_id, self::META_CONFIG, true ) );

		if ( $has( 'ProjectName' ) ) {
			$updated = wp_update_post(
				array(
					'ID'         => $project_id,
					'post_title' => self::sanitize_title( $raw['ProjectName'] ),
				),
				true
			);
			if ( is_wp_error( $updated ) ) {
				return new WP_Error( 'pg360_update_failed', __( 'Failed to update project.', 'pg-360-generator' ) );
			}
		}

		$config = self::sanitize_config( $raw, $config );
		update_post_meta( $project_id, self::META_CONFIG, $config );

		if ( $has( 'hotspots' ) && is_array( $raw['hotspots'] ) ) {
			update_post_meta( $project_id, self::META_HOTSPOTS, self::sanitize_hotspots( $raw['hotspots'] ) );
		}

		if ( $has( 'frames' ) && is_array( $raw['frames'] ) ) {
			$synced = self::sync_project_frames( $project_id, $raw['frames'] );
			if ( is_wp_error( $synced ) ) {
				return $synced;
			}
		} elseif ( $has( 'attachment_ids' ) && is_array( $raw['attachment_ids'] ) ) {
			$frames = array();
			foreach ( $raw['attachment_ids'] as $att_id ) {
				$frames[] = array( 'attachment_id' => $att_id );
			}
			$synced = self::sync_project_frames( $project_id, $frames );
			if ( is_wp_error( $synced ) ) {
				return $synced;
			}
		}

		self::clear_cache();
		return true;
	}

	/**
	 * Apply the viewer settings present in $raw to $config.
	 *
	 * @since 4.0.0
	 *
	 * @param array<string, mixed> $raw    Input (3.x project keys).
	 * @param array<string, mixed> $config Current config.
	 * @return array<string, mixed>
	 */
	public static function sanitize_config( $raw, $config ) {
		$has = static function ( $key ) use ( $raw ) {
			return array_key_exists( $key, $raw );
		};

		if ( $has( 'NoOfLayer' ) ) {
			$config['NoOfLayer'] = self::clamp_int( $raw['NoOfLayer'], 1, 20 );
		}

		if ( $has( 'Mode' ) ) {
			$mode           = sanitize_key( (string) $raw['Mode'] );
			$config['Mode'] = in_array( $mode, self::MODES, true ) ? $mode : 'auto';
		}

		if ( $has( 'CursorShape' ) ) {
			$allowed               = array( 'grab', 'hand', 'default', 'none', 'alias', 'col-resize', 'row-resize', 'ew-resize', 'ns-resize', '' );
			$cursor                = sanitize_text_field( (string) $raw['CursorShape'] );
			$config['CursorShape'] = in_array( $cursor, $allowed, true ) ? $cursor : 'grab';
		}

		if ( $has( 'ColorFilter' ) ) {
			$allowed               = array( 'default', 'BW', 'PGfilter1', 'PGfilter2', 'PGfilter3', 'PGfilter4', 'PGfilter5', 'PGfilter6', 'custom' );
			$filter                = sanitize_text_field( (string) $raw['ColorFilter'] );
			$config['ColorFilter'] = in_array( $filter, $allowed, true ) ? $filter : 'default';
		}

		if ( $has( 'FilterSettings' ) && is_array( $raw['FilterSettings'] ) ) {
			$config['FilterSettings'] = self::sanitize_filter_settings( $raw['FilterSettings'] );
		}

		$ranges = array(
			'ProjectWidth'  => array( 10, 100 ),
			'ProjectHeight' => array( 10, 100 ),
			'Speed'         => array( 0, 100 ),
			'Preloader'     => array( 1, 10 ),
		);
		foreach ( $ranges as $key => $range ) {
			if ( $has( $key ) ) {
				$config[ $key ] = self::clamp_int( $raw[ $key ], $range[0], $range[1] );
			}
		}

		foreach ( array( 'DisplayControlBtn', 'Interactive', 'Orientable', 'ClickFree', 'CW', 'Shy', 'wheelable', 'DisableRightClick', 'DisplayMouseHint', 'Display360Hint', 'overlay', 'EnableZoom', 'EnableWatermark' ) as $key ) {
			if ( $has( $key ) ) {
				$config[ $key ] = self::to_bool( $raw[ $key ] ) ? 1 : 0;
			}
		}

		if ( $has( '360Type' ) ) {
			$config['360Type'] = 'non-loop' === $raw['360Type'] ? 'non-loop' : 'loops';
		}

		foreach ( array(
			'MouseHint'     => 100,
			'360Hint'       => 100,
			'saleText'      => 40,
			'overlayText'   => 120,
			'WatermarkText' => 120,
		) as $key => $max ) {
			if ( $has( $key ) ) {
				$config[ $key ] = mb_substr( sanitize_text_field( (string) $raw[ $key ] ), 0, $max );
			}
		}

		return $config;
	}

	/**
	 * Validate a list of hotspots (3.x keys) for storage.
	 *
	 * Hotspots keep their ID when they have one; new ones get the next free ID.
	 *
	 * @since 4.0.0
	 *
	 * @param array<int, mixed> $items Hotspots.
	 * @return array<int, array<string, mixed>>
	 */
	public static function sanitize_hotspots( $items ) {
		$used = array();
		$out  = array();
		foreach ( (array) $items as $raw ) {
			if ( is_array( $raw ) ) {
				$id = absint( $raw['AnnotationID'] ?? 0 );
				if ( $id > 0 && ! isset( $used[ $id ] ) ) {
					$used[ $id ] = true;
				}
			}
		}
		$next = $used ? max( array_keys( $used ) ) + 1 : 1;
		$seen = array();
		foreach ( (array) $items as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$id = absint( $raw['AnnotationID'] ?? 0 );
			if ( 0 === $id || isset( $seen[ $id ] ) ) {
				$id = $next++;
			}
			$seen[ $id ] = true;
			$out[]       = self::sanitize_hotspot( $raw, $id );
		}
		return $out;
	}

	/**
	 * Validate one hotspot (3.x keys) into the stored shape.
	 *
	 * @since 4.0.0
	 *
	 * @param array<string, mixed> $raw Hotspot.
	 * @param int                  $id  Hotspot ID.
	 * @return array<string, mixed>
	 */
	public static function sanitize_hotspot( $raw, $id ) {
		$allowed_icons = array( 'pin', 'info', 'tag', 'star', 'cart', 'plus' );
		$icon          = isset( $raw['AnnotationIcon'] ) ? sanitize_key( (string) $raw['AnnotationIcon'] ) : 'pin';
		$url           = isset( $raw['AnnotationUrl'] ) ? trim( (string) $raw['AnnotationUrl'] ) : '';
		$frame         = absint( $raw['FrameIndex'] ?? 0 );
		$frame_end     = isset( $raw['FrameEnd'] ) && '' !== $raw['FrameEnd'] ? absint( $raw['FrameEnd'] ) : null;

		return array(
			'id'         => (int) $id,
			'title'      => mb_substr( sanitize_text_field( (string) ( $raw['AnnotationTitle'] ?? '' ) ), 0, 120 ),
			'text'       => mb_substr( sanitize_textarea_field( (string) ( $raw['AnnotationText'] ?? '' ) ), 0, 1000 ),
			'icon'       => in_array( $icon, $allowed_icons, true ) ? $icon : 'pin',
			'url'        => ( '' === $url || '#' === $url ) ? '' : esc_url_raw( $url, array( 'http', 'https' ) ),
			'frame'      => $frame,
			'frame_end'  => ( null !== $frame_end && $frame_end > $frame ) ? $frame_end : null,
			'row'        => absint( $raw['RowIndex'] ?? 0 ),
			'x'          => round( max( 0, min( 100, (float) ( $raw['PosX'] ?? 50 ) ) ), 2 ),
			'y'          => round( max( 0, min( 100, (float) ( $raw['PosY'] ?? 50 ) ) ), 2 ),
			'all_frames' => ! empty( $raw['AnnotationView'] ),
			'display'    => ! array_key_exists( 'AnnotationDisplay', $raw ) || ! empty( $raw['AnnotationDisplay'] ),
		);
	}

	/**
	 * Reorder, add, and remove frames while keeping existing frames intact.
	 *
	 * Each item is either array( 'image_id' => key ) for a frame already in the
	 * project (including 2.x frames without an attachment) or
	 * array( 'attachment_id' => n ) for a new frame from the Media Library.
	 *
	 * @param int               $project_id Project ID.
	 * @param array<int, mixed> $frames     Ordered frame descriptors.
	 * @return true|WP_Error
	 */
	public static function sync_project_frames( $project_id, $frames ) {
		$next = self::resolve_frames( $project_id, $frames );
		if ( empty( $next ) ) {
			return new WP_Error( 'pg360_no_images', __( 'A 360° project needs at least one frame.', 'pg-360-generator' ) );
		}
		update_post_meta( absint( $project_id ), self::META_FRAMES, $next );
		return true;
	}

	/**
	 * Turn frame descriptors into stored frames without saving them.
	 *
	 * @since 4.0.0
	 *
	 * @param int               $project_id Project ID (0 for a new project).
	 * @param array<int, mixed> $frames     Ordered frame descriptors.
	 * @return array<int, array<string, mixed>>
	 */
	public static function resolve_frames( $project_id, $frames ) {
		$existing = array();
		if ( $project_id > 0 ) {
			foreach ( (array) get_post_meta( absint( $project_id ), self::META_FRAMES, true ) as $frame ) {
				if ( is_array( $frame ) && ! empty( $frame['key'] ) ) {
					$existing[ (string) $frame['key'] ] = $frame;
				}
			}
		}

		$next = array();
		$used = array();
		foreach ( (array) $frames as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$key    = isset( $item['image_id'] ) ? (string) $item['image_id'] : '';
			$att_id = isset( $item['attachment_id'] ) ? absint( $item['attachment_id'] ) : 0;

			if ( '' !== $key && isset( $existing[ $key ] ) && ! isset( $used[ $key ] ) ) {
				$next[]       = $existing[ $key ];
				$used[ $key ] = true;
			} elseif ( $att_id > 0 && wp_attachment_is_image( $att_id ) ) {
				$next[] = array(
					'key'           => wp_generate_uuid4(),
					'attachment_id' => $att_id,
				);
			}
		}
		return $next;
	}

	/**
	 * Build a project array from unsaved editor data, for the live preview.
	 *
	 * @since 4.0.0
	 *
	 * @param array<string, mixed> $raw        Draft (3.x keys, `frames`, `hotspots`).
	 * @param int                  $project_id Project being edited, or 0.
	 * @return array<string, mixed>|null Null when there are no usable frames.
	 */
	public static function preview_project( $raw, $project_id = 0 ) {
		$project_id = self::is_project( $project_id ) ? absint( $project_id ) : 0;
		$base       = $project_id ? (array) get_post_meta( $project_id, self::META_CONFIG, true ) : array();
		$config     = self::sanitize_config( $raw, array_merge( self::default_config(), $base ) );
		$frames     = self::resolve_frames( $project_id, isset( $raw['frames'] ) ? (array) $raw['frames'] : array() );
		$hotspots   = self::sanitize_hotspots( isset( $raw['hotspots'] ) ? (array) $raw['hotspots'] : array() );
		if ( empty( $frames ) ) {
			return null;
		}

		$post    = new WP_Post(
			(object) array(
				'ID'          => $project_id,
				'post_title'  => self::sanitize_title( $raw['ProjectName'] ?? '' ),
				'post_author' => get_current_user_id(),
				'post_date'   => current_time( 'mysql' ),
			)
		);
		$project = self::build_project( $post, compact( 'config', 'frames', 'hotspots' ) );
		return $project['images'] ? $project : null;
	}

	/**
	 * Copy a project (same media, settings and hotspots).
	 *
	 * @since 4.0.0
	 *
	 * @param int $project_id Project to copy.
	 * @return int|WP_Error New project ID.
	 */
	public static function duplicate_project( $project_id ) {
		$source = self::get_project( $project_id );
		if ( ! $source ) {
			return new WP_Error( 'pg360_not_found', __( 'Project not found.', 'pg-360-generator' ) );
		}
		$post_id = wp_insert_post(
			array(
				'post_type'   => Pg360_Post_Type::POST_TYPE,
				'post_status' => 'publish',
				/* translators: %s: project title. */
				'post_title'  => self::sanitize_title( sprintf( __( '%s (copy)', 'pg-360-generator' ), $source['ProjectName'] ) ),
				'post_author' => get_current_user_id(),
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return new WP_Error( 'pg360_db_insert_failed', __( 'Could not create 360° project.', 'pg-360-generator' ) );
		}
		$frames = array();
		foreach ( (array) get_post_meta( $source['ID'], self::META_FRAMES, true ) as $frame ) {
			if ( is_array( $frame ) ) {
				$frame['key'] = wp_generate_uuid4();
				$frames[]     = $frame;
			}
		}
		update_post_meta( $post_id, self::META_FRAMES, $frames );
		update_post_meta( $post_id, self::META_CONFIG, (array) get_post_meta( $source['ID'], self::META_CONFIG, true ) );
		update_post_meta( $post_id, self::META_HOTSPOTS, (array) get_post_meta( $source['ID'], self::META_HOTSPOTS, true ) );
		self::clear_cache();
		return (int) $post_id;
	}

	/**
	 * Delete a project (optionally deleting its media attachments).
	 *
	 * @param int  $project_id         Project ID.
	 * @param bool $delete_attachments Whether to delete Media Library attachments.
	 * @return bool
	 */
	public static function delete_project( $project_id, $delete_attachments = false ) {
		$project_id = absint( $project_id );
		if ( ! self::is_project( $project_id ) ) {
			return false;
		}

		if ( $delete_attachments ) {
			foreach ( (array) get_post_meta( $project_id, self::META_FRAMES, true ) as $frame ) {
				$att_id = isset( $frame['attachment_id'] ) ? absint( $frame['attachment_id'] ) : 0;
				// Only remove media the current user is allowed to delete.
				if ( $att_id > 0 && current_user_can( 'delete_post', $att_id ) ) {
					wp_delete_attachment( $att_id, true );
				}
			}
		}

		$deleted = wp_delete_post( $project_id, true );
		self::clear_cache();
		return (bool) $deleted;
	}

	/**
	 * Add a hotspot to a project.
	 *
	 * @param int                 $project_id Project ID.
	 * @param array<string,mixed> $raw        Hotspot payload (3.x keys).
	 * @return int|WP_Error Hotspot ID or error.
	 */
	public static function add_annotation( $project_id, $raw ) {
		$project_id = absint( $project_id );
		if ( ! self::is_project( $project_id ) ) {
			return new WP_Error( 'pg360_not_found', __( 'Project not found.', 'pg-360-generator' ) );
		}

		$hotspots = (array) get_post_meta( $project_id, self::META_HOTSPOTS, true );
		$next_id  = 1;
		foreach ( $hotspots as $hotspot ) {
			$next_id = max( $next_id, (int) ( $hotspot['id'] ?? 0 ) + 1 );
		}

		$hotspots[] = self::sanitize_hotspot( (array) $raw, $next_id );

		update_post_meta( $project_id, self::META_HOTSPOTS, array_values( $hotspots ) );
		return $next_id;
	}

	/**
	 * Delete a single hotspot.
	 *
	 * @param int $project_id    Project ID.
	 * @param int $annotation_id Hotspot ID.
	 * @return bool True when a hotspot was removed.
	 */
	public static function delete_annotation( $project_id, $annotation_id ) {
		$project_id    = absint( $project_id );
		$annotation_id = absint( $annotation_id );
		$hotspots      = (array) get_post_meta( $project_id, self::META_HOTSPOTS, true );
		$kept          = array_values(
			array_filter(
				$hotspots,
				static function ( $h ) use ( $annotation_id ) {
					return (int) ( $h['id'] ?? 0 ) !== $annotation_id;
				}
			)
		);
		if ( count( $kept ) === count( $hotspots ) ) {
			return false;
		}
		update_post_meta( $project_id, self::META_HOTSPOTS, $kept );
		return true;
	}

	/**
	 * Delete all hotspots for a project.
	 *
	 * @param int $project_id Project ID.
	 * @return bool
	 */
	public static function delete_all_annotations( $project_id ) {
		return false !== update_post_meta( absint( $project_id ), self::META_HOTSPOTS, array() );
	}

	/**
	 * Build the 3.x-shaped project array from a post.
	 *
	 * @param WP_Post              $post  Project post.
	 * @param array<string, mixed> $draft Optional unsaved `config`, `frames`, `hotspots` (preview).
	 * @return array<string, mixed>
	 */
	private static function build_project( $post, $draft = array() ) {
		$config = array_merge( self::default_config(), $draft['config'] ?? (array) get_post_meta( $post->ID, self::META_CONFIG, true ) );
		$frames = $draft['frames'] ?? (array) get_post_meta( $post->ID, self::META_FRAMES, true );
		$spots  = $draft['hotspots'] ?? (array) get_post_meta( $post->ID, self::META_HOTSPOTS, true );

		$images = array();
		$sort   = 0;
		foreach ( $frames as $frame ) {
			$image = self::build_image( $post->ID, $frame, $sort );
			if ( $image ) {
				$images[] = $image;
				++$sort;
			}
		}

		$annotations = array();
		foreach ( $spots as $hotspot ) {
			if ( is_array( $hotspot ) ) {
				$annotations[] = array(
					'AnnotationID'      => (int) ( $hotspot['id'] ?? 0 ),
					'Project360ID'      => (int) $post->ID,
					'AnnotationTitle'   => (string) ( $hotspot['title'] ?? '' ),
					'AnnotationText'    => (string) ( $hotspot['text'] ?? '' ),
					'AnnotationIcon'    => (string) ( $hotspot['icon'] ?? 'pin' ),
					'AnnotationUrl'     => (string) ( $hotspot['url'] ?? '' ),
					'FrameIndex'        => (int) ( $hotspot['frame'] ?? 0 ),
					'FrameEnd'          => isset( $hotspot['frame_end'] ) ? (int) $hotspot['frame_end'] : null,
					'RowIndex'          => (int) ( $hotspot['row'] ?? 0 ),
					'PosX'              => (float) ( $hotspot['x'] ?? 50 ),
					'PosY'              => (float) ( $hotspot['y'] ?? 50 ),
					'AnnotationView'    => ! empty( $hotspot['all_frames'] ) ? 1 : 0,
					'AnnotationDisplay' => ( ! isset( $hotspot['display'] ) || $hotspot['display'] ) ? 1 : 0,
				);
			}
		}

		$filter_settings = array_merge( self::default_filter_settings(), (array) $config['FilterSettings'] );
		$layers          = max( 1, (int) $config['NoOfLayer'] );

		return array(
			'ID'                => (int) $post->ID,
			'ProjectName'       => (string) $post->post_title,
			'ShortCode'         => (string) get_post_meta( $post->ID, self::META_LEGACY_TAG, true ),
			'LegacyID'          => (int) get_post_meta( $post->ID, self::META_LEGACY_ID, true ),
			'AuthorID'          => (int) $post->post_author,
			'CreationTime'      => (string) $post->post_date,
			'ProjectWidth'      => self::clamp_int( $config['ProjectWidth'], 10, 100 ),
			'ProjectHeight'     => self::clamp_int( $config['ProjectHeight'], 10, 100 ),
			'NoPerLayer'        => max( 1, (int) floor( max( 1, count( $images ) ) / $layers ) ),
			'NoOfLayer'         => $layers,
			'Mode'              => in_array( $config['Mode'], self::MODES, true ) ? (string) $config['Mode'] : 'auto',
			'CursorShape'       => (string) $config['CursorShape'],
			'ColorFilter'       => (string) $config['ColorFilter'],
			'FilterSettings'    => $filter_settings,
			'DisplayControlBtn' => (int) (bool) $config['DisplayControlBtn'],
			'Speed'             => self::clamp_int( $config['Speed'], 0, 100 ),
			'Preloader'         => self::clamp_int( $config['Preloader'], 1, 10 ),
			'Interactive'       => (int) (bool) $config['Interactive'],
			'Orientable'        => (int) (bool) $config['Orientable'],
			'ClickFree'         => (int) (bool) $config['ClickFree'],
			'CW'                => (int) (bool) $config['CW'],
			'Shy'               => (int) (bool) $config['Shy'],
			'wheelable'         => (int) (bool) $config['wheelable'],
			'360Type'           => 'non-loop' === $config['360Type'] ? 'non-loop' : 'loops',
			'DisableRightClick' => (int) (bool) $config['DisableRightClick'],
			'DisplayMouseHint'  => (int) (bool) $config['DisplayMouseHint'],
			'MouseHint'         => (string) $config['MouseHint'],
			'Display360Hint'    => (int) (bool) $config['Display360Hint'],
			'360Hint'           => '' !== (string) $config['360Hint'] ? (string) $config['360Hint'] : __( 'Drag to Rotate', 'pg-360-generator' ),
			'saleText'          => (string) $config['saleText'],
			'overlay'           => (int) (bool) $config['overlay'],
			'overlayText'       => (string) $config['overlayText'],
			'EnableZoom'        => (int) (bool) $config['EnableZoom'],
			'EnableWatermark'   => (int) (bool) $config['EnableWatermark'],
			'WatermarkText'     => (string) $config['WatermarkText'],
			'Thumbnail'         => $images ? $images[0]['Thumb'] : '',
			'Modified'          => (string) $post->post_modified,
			'images'            => $images,
			'annotations'       => $annotations,
		);
	}

	/**
	 * Build the 3.x-shaped image array for a frame.
	 *
	 * @param int   $project_id Project ID.
	 * @param mixed $frame      Frame meta item.
	 * @param int   $sort       Position.
	 * @return array<string, mixed>|null
	 */
	private static function build_image( $project_id, $frame, $sort ) {
		if ( ! is_array( $frame ) ) {
			return null;
		}
		$att_id = absint( $frame['attachment_id'] ?? 0 );
		$url    = (string) ( $frame['url'] ?? '' );
		$width  = absint( $frame['width'] ?? 0 );
		$height = absint( $frame['height'] ?? 0 );

		$thumb = '';
		if ( $att_id > 0 ) {
			$att_url = wp_get_attachment_url( $att_id );
			if ( $att_url ) {
				$url  = $att_url;
				$meta = wp_get_attachment_metadata( $att_id );
				if ( is_array( $meta ) ) {
					$width  = absint( $meta['width'] ?? $width );
					$height = absint( $meta['height'] ?? $height );
					// Built from metadata: cheaper than image_downsize() for every frame.
					foreach ( array( 'medium', 'thumbnail' ) as $size ) {
						if ( ! empty( $meta['sizes'][ $size ]['file'] ) ) {
							$thumb = trailingslashit( dirname( $url ) ) . rawurlencode( (string) $meta['sizes'][ $size ]['file'] );
							break;
						}
					}
				}
			}
		}

		if ( '' === $url ) {
			return null;
		}

		return array(
			'ImageID'      => (string) ( $frame['key'] ?? '' ),
			'ProjectID'    => (int) $project_id,
			'AttachmentID' => $att_id,
			'ImageURL'     => esc_url_raw( $url ),
			'Width'        => $width,
			'Height'       => $height,
			'SortOrder'    => (int) $sort,
			'Thumb'        => esc_url_raw( '' !== $thumb ? $thumb : $url ),
			'Filename'     => rawurldecode( wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ),
		);
	}

	/**
	 * Sanitize custom filter sliders.
	 *
	 * @param array<string, mixed> $raw Raw slider values.
	 * @return array<string, int>
	 */
	public static function sanitize_filter_settings( $raw ) {
		return array(
			'brightness' => self::clamp_int( $raw['brightness'] ?? 100, 0, 200 ),
			'contrast'   => self::clamp_int( $raw['contrast'] ?? 100, 0, 200 ),
			'grayscale'  => self::clamp_int( $raw['grayscale'] ?? 0, 0, 100 ),
			'saturate'   => self::clamp_int( $raw['saturate'] ?? 100, 0, 200 ),
			'sepia'      => self::clamp_int( $raw['sepia'] ?? 0, 0, 100 ),
			'opacity'    => self::clamp_int( $raw['opacity'] ?? 100, 10, 100 ),
		);
	}

	/**
	 * Interpret a boolean-ish payload value ("0", "false", 0, false → false).
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	public static function to_bool( $value ) {
		if ( is_string( $value ) ) {
			return filter_var( $value, FILTER_VALIDATE_BOOLEAN );
		}
		return (bool) $value;
	}

	/**
	 * Default custom filter sliders.
	 *
	 * @return array<string, int>
	 */
	public static function default_filter_settings() {
		return array(
			'brightness' => 100,
			'contrast'   => 100,
			'grayscale'  => 0,
			'saturate'   => 100,
			'sepia'      => 0,
			'opacity'    => 100,
		);
	}

	/**
	 * Clamp an integer between min and max.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $min   Min value.
	 * @param int   $max   Max value.
	 * @return int
	 */
	public static function clamp_int( $value, $min, $max ) {
		return max( $min, min( $max, (int) $value ) );
	}
}
