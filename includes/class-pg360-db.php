<?php
/**
 * Database repository and sanitization helpers for PG 360° Generator.
 *
 * @since      3.0.0
 * @package    Pg360
 * @subpackage Pg360/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Pg360_DB {

	/**
	 * Return plugin table names.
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
			'pg360_project_name'              => 'Project',
			'pg360_image_width'               => 100,
			'pg360_image_height'              => 100,
			'pg360_rotation_speed'            => 35,
			'pg360_loadingbar_width'          => 3,
			'pg360_no_of_vertical_layer'      => 1,
			'pg360_type360'                   => 'loops',
			'pg360_interactive'               => '1',
			'pg360_responsive'                => '1',
			'pg360_click_free'                => '0',
			'pg360_control_button'            => '1',
			'pg360_inverse'                   => '0',
			'pg360_shy'                       => '0',
			'pg360_wheelable'                 => '1',
			'pg360_DRC'                       => '0',
			'pg360_enable_zoom'               => '1',
			'pg360_display_mouse_hint'        => '1',
			'pg360_mouse_hint'                => '',
			'pg360_display_360Hint'           => '1',
			'pg360_360Hint'                   => __( 'Drag to Rotate', 'pg360' ),
			'pg360_watermark_chkbox'          => '0',
			'pg360_watermark'                 => '',
			'pg360_watermark_color'           => '#696969',
			'pg360_watermark_size'            => 35,
			'pg360_watermark_position'        => 'center',
			'pg360_watermark_opacity'         => 0.5,
			'pg360_watermark_angle'           => 0,
			'pg360_ctl_btn_color'             => '#1e293b',
			'pg360_ctl_background_color'      => '#ffffff',
			'pg360_preloader_color'           => '#ff4500',
			'pg360_360Hint_color'             => '#ffffff',
			'pg360_360Hint_background_color'  => '#0f172a',
			'pg360_sale_align'                => 'left',
			'pg360_sale_color'                => '#ef4444',
			'pg360_annotation_view'           => '0',
			'pg360_annotation_display'        => '1',
			'pg360_annotation_icon_color'     => '#ff4500',
			'pg360_annotation_title_size'     => 14,
			'pg360_annotation_title_color'    => '#ffffff',
			'pg360_annotation_text_size'      => 13,
			'pg360_annotation_text_color'     => '#e2e8f0',
			'pg360_annotation_background_color' => '#0f172a',
			'pg360_delete_data_on_uninstall'  => '0',
		);
	}

	/**
	 * Fetch a single option with fallback to default_options().
	 *
	 * @param string $key Option name.
	 * @return mixed
	 */
	public static function get_option( $key ) {
		$defaults = self::default_options();
		$default  = array_key_exists( $key, $defaults ) ? $defaults[ $key ] : '';
		$val      = get_option( $key, $default );
		if ( '' === $val && is_numeric( $default ) ) {
			return $default;
		}
		return $val;
	}

	/**
	 * Sanitize a project slug/name (letters, numbers, dashes, underscores, up to 80 chars).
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
	 * Ensure project name is unique in the database.
	 *
	 * @param string $base_name  Desired name.
	 * @param int    $exclude_id Optional ID to exclude (for updates).
	 * @return string
	 */
	public static function ensure_unique_name( $base_name, $exclude_id = 0 ) {
		global $wpdb;
		$tables    = self::tables();
		$base_name = self::sanitize_project_name( $base_name );
		$candidate = $base_name;
		$suffix    = 2;

		while ( true ) {
			if ( $exclude_id > 0 ) {
				$exists = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT ID FROM `{$tables['projects']}` WHERE ProjectName = %s AND ID <> %d LIMIT 1",
						$candidate,
						$exclude_id
					)
				);
			} else {
				$exists = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT ID FROM `{$tables['projects']}` WHERE ProjectName = %s LIMIT 1",
						$candidate
					)
				);
			}

			if ( ! $exists ) {
				return $candidate;
			}

			$candidate = substr( $base_name, 0, 72 ) . '-' . $suffix;
			++$suffix;
		}
	}

	/**
	 * Invalidate cached shortcode map.
	 */
	public static function clear_cache() {
		delete_transient( 'pg360_shortcodes_map' );
	}

	/**
	 * Return [ ShortCode => ID ] map (cached).
	 *
	 * @return array<string, int>
	 */
	public static function get_shortcode_map() {
		$cached = get_transient( 'pg360_shortcodes_map' );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;
		$tables = self::tables();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tables['projects'] ) );
		if ( $table_exists !== $tables['projects'] ) {
			return array();
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( "SELECT ID, ShortCode FROM `{$tables['projects']}`" );
		$map  = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				if ( ! empty( $row->ShortCode ) ) {
					$map[ (string) $row->ShortCode ] = (int) $row->ID;
				}
			}
		}

		set_transient( 'pg360_shortcodes_map', $map, DAY_IN_SECONDS );
		return $map;
	}

	/**
	 * Get all projects with their images and annotations.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_all_projects() {
		global $wpdb;
		$tables = self::tables();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$projects = $wpdb->get_results( "SELECT * FROM `{$tables['projects']}` ORDER BY ID DESC", ARRAY_A );
		if ( empty( $projects ) ) {
			return array();
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$all_images = $wpdb->get_results( "SELECT * FROM `{$tables['images']}` ORDER BY SortOrder ASC, ImageID ASC", ARRAY_A );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$all_annotations = $wpdb->get_results( "SELECT * FROM `{$tables['annotations']}` ORDER BY AnnotationID ASC", ARRAY_A );

		$images_by_project = array();
		foreach ( (array) $all_images as $img ) {
			$pid = (int) $img['ProjectID'];
			$images_by_project[ $pid ][] = self::normalize_image_row( $img );
		}

		$ann_by_project = array();
		foreach ( (array) $all_annotations as $ann ) {
			$pid = (int) $ann['Project360ID'];
			$ann_by_project[ $pid ][] = self::normalize_annotation_row( $ann );
		}

		$result = array();
		foreach ( $projects as $project ) {
			$pid = (int) $project['ID'];
			$imgs = isset( $images_by_project[ $pid ] ) ? $images_by_project[ $pid ] : array();
			if ( empty( $imgs ) ) {
				continue;
			}
			$project['images']      = $imgs;
			$project['annotations'] = isset( $ann_by_project[ $pid ] ) ? $ann_by_project[ $pid ] : array();
			$result[]               = self::normalize_project_row( $project );
		}

		return $result;
	}

	/**
	 * Get single project by ID.
	 *
	 * @param int $project_id Project ID.
	 * @return array<string, mixed>|null
	 */
	public static function get_project( $project_id ) {
		global $wpdb;
		$tables     = self::tables();
		$project_id = absint( $project_id );
		if ( 0 === $project_id ) {
			return null;
		}

		$project = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM `{$tables['projects']}` WHERE ID = %d", $project_id ),
			ARRAY_A
		);

		if ( ! $project ) {
			return null;
		}

		$images = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$tables['images']}` WHERE ProjectID = %d ORDER BY SortOrder ASC, ImageID ASC",
				$project_id
			),
			ARRAY_A
		);

		$annotations = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$tables['annotations']}` WHERE Project360ID = %d ORDER BY AnnotationID ASC",
				$project_id
			),
			ARRAY_A
		);

		$project['images']      = array_map( array( __CLASS__, 'normalize_image_row' ), (array) $images );
		$project['annotations'] = array_map( array( __CLASS__, 'normalize_annotation_row' ), (array) $annotations );

		return self::normalize_project_row( $project );
	}

	/**
	 * Get single project by Name or ShortCode.
	 *
	 * @param string $identifier ProjectName or ShortCode.
	 * @return array<string, mixed>|null
	 */
	public static function get_project_by_identifier( $identifier ) {
		global $wpdb;
		$tables     = self::tables();
		$identifier = sanitize_text_field( (string) $identifier );
		if ( '' === $identifier ) {
			return null;
		}

		$project_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM `{$tables['projects']}` WHERE ShortCode = %s OR ProjectName = %s LIMIT 1",
				$identifier,
				$identifier
			)
		);

		return $project_id ? self::get_project( (int) $project_id ) : null;
	}

	/**
	 * Create a new 360 project with ordered WordPress attachment IDs.
	 *
	 * @param string            $name           Project name.
	 * @param array<int, int>   $attachment_ids Ordered attachment IDs.
	 * @param array<string,mixed> $overrides    Optional settings overrides.
	 * @return int|WP_Error New project ID or error.
	 */
	public static function create_project( $name, $attachment_ids, $overrides = array() ) {
		global $wpdb;
		$tables = self::tables();

		$attachment_ids = array_values( array_filter( array_map( 'absint', (array) $attachment_ids ), 'wp_attachment_is_image' ) );
		if ( empty( $attachment_ids ) ) {
			return new WP_Error( 'pg360_no_images', __( 'Please select or upload at least one image.', 'pg360' ) );
		}

		$unique_name = self::ensure_unique_name( $name ? $name : self::get_option( 'pg360_project_name' ) );
		$layers      = isset( $overrides['NoOfLayer'] ) ? max( 1, absint( $overrides['NoOfLayer'] ) ) : max( 1, absint( self::get_option( 'pg360_no_of_vertical_layer' ) ) );
		$count       = count( $attachment_ids );
		$per_layer   = (int) max( 1, floor( $count / $layers ) );

		$insert_data = array(
			'ProjectName'       => $unique_name,
			'ShortCode'         => 'prodgraphy-' . $unique_name,
			'AuthorID'          => get_current_user_id(),
			'CreationTime'      => current_time( 'mysql' ),
			'ProjectWidth'      => isset( $overrides['ProjectWidth'] ) ? self::clamp_int( $overrides['ProjectWidth'], 10, 100 ) : self::clamp_int( self::get_option( 'pg360_image_width' ), 10, 100 ),
			'ProjectHeight'     => isset( $overrides['ProjectHeight'] ) ? self::clamp_int( $overrides['ProjectHeight'], 10, 100 ) : self::clamp_int( self::get_option( 'pg360_image_height' ), 10, 100 ),
			'NoOfLayer'         => $layers,
			'NoPerLayer'        => $per_layer,
			'CursorShape'       => isset( $overrides['CursorShape'] ) ? sanitize_text_field( $overrides['CursorShape'] ) : 'grab',
			'ColorFilter'       => isset( $overrides['ColorFilter'] ) ? sanitize_text_field( $overrides['ColorFilter'] ) : 'default',
			'FilterSettings'    => wp_json_encode( self::default_filter_settings() ),
			'DisplayControlBtn' => isset( $overrides['DisplayControlBtn'] ) ? (int) (bool) $overrides['DisplayControlBtn'] : (int) (bool) self::get_option( 'pg360_control_button' ),
			'Speed'             => isset( $overrides['Speed'] ) ? self::clamp_int( $overrides['Speed'], 0, 100 ) : self::clamp_int( self::get_option( 'pg360_rotation_speed' ), 0, 100 ),
			'Preloader'         => isset( $overrides['Preloader'] ) ? self::clamp_int( $overrides['Preloader'], 1, 10 ) : self::clamp_int( self::get_option( 'pg360_loadingbar_width' ), 1, 10 ),
			'Interactive'       => isset( $overrides['Interactive'] ) ? (int) (bool) $overrides['Interactive'] : (int) (bool) self::get_option( 'pg360_interactive' ),
			'Orientable'        => isset( $overrides['Orientable'] ) ? (int) (bool) $overrides['Orientable'] : (int) (bool) self::get_option( 'pg360_responsive' ),
			'ClickFree'         => isset( $overrides['ClickFree'] ) ? (int) (bool) $overrides['ClickFree'] : (int) (bool) self::get_option( 'pg360_click_free' ),
			'CW'                => isset( $overrides['CW'] ) ? (int) (bool) $overrides['CW'] : (int) (bool) self::get_option( 'pg360_inverse' ),
			'Shy'               => isset( $overrides['Shy'] ) ? (int) (bool) $overrides['Shy'] : (int) (bool) self::get_option( 'pg360_shy' ),
			'wheelable'         => isset( $overrides['wheelable'] ) ? (int) (bool) $overrides['wheelable'] : (int) (bool) self::get_option( 'pg360_wheelable' ),
			'360Type'           => ( isset( $overrides['360Type'] ) && 'non-loop' === $overrides['360Type'] ) ? 'non-loop' : ( 'non-loop' === self::get_option( 'pg360_type360' ) ? 'non-loop' : 'loops' ),
			'DisableRightClick' => isset( $overrides['DisableRightClick'] ) ? (int) (bool) $overrides['DisableRightClick'] : (int) (bool) self::get_option( 'pg360_DRC' ),
			'DisplayMouseHint'  => (int) (bool) self::get_option( 'pg360_display_mouse_hint' ),
			'MouseHint'         => sanitize_text_field( (string) self::get_option( 'pg360_mouse_hint' ) ),
			'Display360Hint'    => (int) (bool) self::get_option( 'pg360_display_360Hint' ),
			'360Hint'           => sanitize_text_field( (string) self::get_option( 'pg360_360Hint' ) ),
			'EnableZoom'        => isset( $overrides['EnableZoom'] ) ? (int) (bool) $overrides['EnableZoom'] : (int) (bool) self::get_option( 'pg360_enable_zoom' ),
			'EnableWatermark'   => (int) (bool) self::get_option( 'pg360_watermark_chkbox' ),
			'WatermarkText'     => sanitize_text_field( (string) self::get_option( 'pg360_watermark' ) ),
		);

		$inserted = $wpdb->insert( $tables['projects'], $insert_data );
		if ( false === $inserted ) {
			return new WP_Error( 'pg360_db_insert_failed', __( 'Could not create 360° project in database.', 'pg360' ) );
		}

		$project_id = (int) $wpdb->insert_id;
		self::sync_project_images( $project_id, $attachment_ids, $layers );
		self::clear_cache();

		return $project_id;
	}

	/**
	 * Update an existing 360 project's settings.
	 *
	 * @param int                 $project_id Project ID.
	 * @param array<string,mixed> $raw        Input payload.
	 * @return bool|WP_Error
	 */
	public static function update_project( $project_id, $raw ) {
		global $wpdb;
		$tables     = self::tables();
		$project_id = absint( $project_id );
		$existing   = self::get_project( $project_id );

		if ( ! $existing ) {
			return new WP_Error( 'pg360_not_found', __( 'Project not found.', 'pg360' ) );
		}

		// Only fields present in the payload are changed: a partial update (e.g. frame
		// reordering) must never reset settings that were not sent.
		$has = static function ( $key ) use ( $raw ) {
			return is_array( $raw ) && array_key_exists( $key, $raw );
		};
		$bool = static function ( $key ) use ( $raw, $existing, $has ) {
			return $has( $key ) ? ( self::to_bool( $raw[ $key ] ) ? 1 : 0 ) : (int) $existing[ $key ];
		};
		$text = static function ( $key, $max ) use ( $raw, $existing, $has ) {
			return $has( $key ) ? substr( sanitize_text_field( (string) $raw[ $key ] ), 0, $max ) : (string) $existing[ $key ];
		};

		$layers    = $has( 'NoOfLayer' ) ? self::clamp_int( $raw['NoOfLayer'], 1, 20 ) : (int) $existing['NoOfLayer'];
		$img_count = max( 1, count( $existing['images'] ) );

		$data = array(
			'NoOfLayer'  => $layers,
			'NoPerLayer' => (int) max( 1, floor( $img_count / $layers ) ),
		);

		if ( $has( 'ProjectName' ) ) {
			$unique_name         = self::ensure_unique_name( $raw['ProjectName'], $project_id );
			$data['ProjectName'] = $unique_name;
			$data['ShortCode']   = 'prodgraphy-' . $unique_name;
		}

		if ( $has( 'CursorShape' ) ) {
			$allowed_cursors     = array( 'grab', 'hand', 'default', 'none', 'alias', 'col-resize', 'row-resize', 'ew-resize', 'ns-resize', '' );
			$cursor              = sanitize_text_field( (string) $raw['CursorShape'] );
			$data['CursorShape'] = in_array( $cursor, $allowed_cursors, true ) ? $cursor : 'grab';
		}

		if ( $has( 'ColorFilter' ) ) {
			$allowed_filters     = array( 'default', 'BW', 'PGfilter1', 'PGfilter2', 'PGfilter3', 'PGfilter4', 'PGfilter5', 'PGfilter6', 'custom' );
			$color_filter        = sanitize_text_field( (string) $raw['ColorFilter'] );
			$data['ColorFilter'] = in_array( $color_filter, $allowed_filters, true ) ? $color_filter : 'default';
		}

		if ( $has( 'FilterSettings' ) && is_array( $raw['FilterSettings'] ) ) {
			$data['FilterSettings'] = wp_json_encode(
				array(
					'brightness' => self::clamp_int( $raw['FilterSettings']['brightness'] ?? 100, 0, 200 ),
					'contrast'   => self::clamp_int( $raw['FilterSettings']['contrast'] ?? 100, 0, 200 ),
					'grayscale'  => self::clamp_int( $raw['FilterSettings']['grayscale'] ?? 0, 0, 100 ),
					'saturate'   => self::clamp_int( $raw['FilterSettings']['saturate'] ?? 100, 0, 200 ),
					'sepia'      => self::clamp_int( $raw['FilterSettings']['sepia'] ?? 0, 0, 100 ),
					'opacity'    => self::clamp_int( $raw['FilterSettings']['opacity'] ?? 100, 10, 100 ),
				)
			);
		}

		$ranges = array(
			'ProjectWidth'  => array( 10, 100 ),
			'ProjectHeight' => array( 10, 100 ),
			'Speed'         => array( 0, 100 ),
			'Preloader'     => array( 1, 10 ),
		);
		foreach ( $ranges as $key => $range ) {
			if ( $has( $key ) ) {
				$data[ $key ] = self::clamp_int( $raw[ $key ], $range[0], $range[1] );
			}
		}

		$booleans = array( 'DisplayControlBtn', 'Interactive', 'Orientable', 'ClickFree', 'CW', 'Shy', 'wheelable', 'DisableRightClick', 'DisplayMouseHint', 'Display360Hint', 'overlay', 'EnableZoom', 'EnableWatermark' );
		foreach ( $booleans as $key ) {
			$data[ $key ] = $bool( $key );
		}

		if ( $has( '360Type' ) ) {
			$data['360Type'] = ( 'non-loop' === $raw['360Type'] ) ? 'non-loop' : 'loops';
		}

		$texts = array(
			'MouseHint'     => 100,
			'360Hint'       => 100,
			'saleText'      => 40,
			'overlayText'   => 120,
			'WatermarkText' => 120,
		);
		foreach ( $texts as $key => $max ) {
			$data[ $key ] = $text( $key, $max );
		}

		$updated = $wpdb->update(
			$tables['projects'],
			$data,
			array( 'ID' => $project_id )
		);

		if ( false === $updated ) {
			return new WP_Error( 'pg360_update_failed', __( 'Failed to update project.', 'pg360' ) );
		}

		if ( $has( 'frames' ) && is_array( $raw['frames'] ) ) {
			$synced = self::sync_project_frames( $project_id, $raw['frames'], $layers );
			if ( is_wp_error( $synced ) ) {
				return $synced;
			}
		} elseif ( $has( 'attachment_ids' ) && is_array( $raw['attachment_ids'] ) ) {
			self::sync_project_images( $project_id, $raw['attachment_ids'], $layers );
		}

		self::clear_cache();
		return true;
	}

	/**
	 * Reorder, add, and remove frames while keeping existing rows intact.
	 *
	 * Each item is either array( 'image_id' => n ) for a frame already in the project
	 * (including legacy frames without an attachment) or array( 'attachment_id' => n )
	 * for a new frame from the Media Library. Existing rows not listed are removed.
	 *
	 * @since 3.0.1
	 *
	 * @param int                $project_id Project ID.
	 * @param array<int, mixed>  $frames     Ordered frame descriptors.
	 * @param int                $layers     Number of vertical layers.
	 * @return true|WP_Error
	 */
	public static function sync_project_frames( $project_id, $frames, $layers = 1 ) {
		global $wpdb;
		$tables     = self::tables();
		$project_id = absint( $project_id );

		$rows = $wpdb->get_results(
			$wpdb->prepare( "SELECT ImageID FROM `{$tables['images']}` WHERE ProjectID = %d", $project_id ),
			ARRAY_A
		);
		$existing_ids = array_map( 'intval', wp_list_pluck( (array) $rows, 'ImageID' ) );

		$plan = array();
		foreach ( (array) $frames as $frame ) {
			if ( ! is_array( $frame ) ) {
				continue;
			}
			$image_id = isset( $frame['image_id'] ) ? absint( $frame['image_id'] ) : 0;
			$att_id   = isset( $frame['attachment_id'] ) ? absint( $frame['attachment_id'] ) : 0;
			if ( $image_id > 0 && in_array( $image_id, $existing_ids, true ) ) {
				$plan[] = array( 'image_id' => $image_id );
			} elseif ( $att_id > 0 && wp_attachment_is_image( $att_id ) ) {
				$plan[] = array( 'attachment_id' => $att_id );
			}
		}

		if ( empty( $plan ) ) {
			return new WP_Error( 'pg360_no_images', __( 'A 360° project needs at least one frame.', 'pg360' ) );
		}

		$kept = array();
		$sort = 0;
		foreach ( $plan as $item ) {
			if ( isset( $item['image_id'] ) ) {
				$wpdb->update( $tables['images'], array( 'SortOrder' => $sort ), array( 'ImageID' => $item['image_id'] ), array( '%d' ), array( '%d' ) );
				$kept[] = $item['image_id'];
				++$sort;
				continue;
			}

			$row = self::build_image_row( $project_id, $item['attachment_id'], $sort );
			if ( $row && false !== $wpdb->insert( $tables['images'], $row ) ) {
				$kept[] = (int) $wpdb->insert_id;
				++$sort;
			}
		}

		foreach ( array_diff( $existing_ids, $kept ) as $removed_id ) {
			$wpdb->delete( $tables['images'], array( 'ImageID' => $removed_id ), array( '%d' ) );
		}

		$layers    = max( 1, absint( $layers ) );
		$per_layer = max( 1, (int) floor( max( 1, $sort ) / $layers ) );
		$wpdb->update( $tables['projects'], array( 'NoPerLayer' => $per_layer ), array( 'ID' => $project_id ) );

		return true;
	}

	/**
	 * Build an images-table row for an attachment.
	 *
	 * @since 3.0.1
	 *
	 * @param int $project_id Project ID.
	 * @param int $att_id     Attachment ID.
	 * @param int $sort       Sort order.
	 * @return array<string, mixed>|null
	 */
	private static function build_image_row( $project_id, $att_id, $sort ) {
		$url = wp_get_attachment_url( $att_id );
		if ( ! $url ) {
			return null;
		}

		$meta   = wp_get_attachment_metadata( $att_id );
		$width  = isset( $meta['width'] ) ? absint( $meta['width'] ) : 0;
		$height = isset( $meta['height'] ) ? absint( $meta['height'] ) : 0;

		if ( 0 === $width || 0 === $height ) {
			$file = get_attached_file( $att_id );
			if ( $file && file_exists( $file ) ) {
				$size = @getimagesize( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				if ( is_array( $size ) ) {
					$width  = (int) $size[0];
					$height = (int) $size[1];
				}
			}
		}

		return array(
			'ProjectID'    => absint( $project_id ),
			'AttachmentID' => absint( $att_id ),
			'ImageURL'     => esc_url_raw( $url ),
			'Width'        => $width,
			'Height'       => $height,
			'SortOrder'    => (int) $sort,
			'UploadTime'   => current_time( 'mysql' ),
		);
	}

	/**
	 * Interpret a boolean-ish payload value ("0", "false", 0, false → false).
	 *
	 * @since 3.0.1
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	private static function to_bool( $value ) {
		if ( is_string( $value ) ) {
			return filter_var( $value, FILTER_VALIDATE_BOOLEAN );
		}
		return (bool) $value;
	}

	/**
	 * Return the user ID that owns a project (0 for projects created before 3.0.1).
	 *
	 * @since 3.0.1
	 *
	 * @param int $project_id Project ID.
	 * @return int|null Owner ID, or null when the project does not exist.
	 */
	public static function get_project_author( $project_id ) {
		global $wpdb;
		$tables = self::tables();
		$author = $wpdb->get_var(
			$wpdb->prepare( "SELECT AuthorID FROM `{$tables['projects']}` WHERE ID = %d", absint( $project_id ) )
		);
		return null === $author ? null : (int) $author;
	}

	/**
	 * Return the project ID an annotation belongs to.
	 *
	 * @since 3.0.1
	 *
	 * @param int $annotation_id Annotation ID.
	 * @return int 0 when not found.
	 */
	public static function get_annotation_project_id( $annotation_id ) {
		global $wpdb;
		$tables = self::tables();
		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT Project360ID FROM `{$tables['annotations']}` WHERE AnnotationID = %d", absint( $annotation_id ) )
		);
	}

	/**
	 * Sync ordered image list for a project.
	 *
	 * @param int             $project_id     Project ID.
	 * @param array<int, int> $attachment_ids Ordered attachment IDs.
	 * @param int             $layers         Number of vertical layers.
	 */
	public static function sync_project_images( $project_id, $attachment_ids, $layers = 1 ) {
		global $wpdb;
		$tables         = self::tables();
		$project_id     = absint( $project_id );
		$attachment_ids = array_values( array_filter( array_map( 'absint', $attachment_ids ) ) );

		if ( empty( $attachment_ids ) ) {
			return;
		}

		$wpdb->delete( $tables['images'], array( 'ProjectID' => $project_id ), array( '%d' ) );

		$sort = 0;
		foreach ( $attachment_ids as $att_id ) {
			if ( ! wp_attachment_is_image( $att_id ) ) {
				continue;
			}
			$row = self::build_image_row( $project_id, $att_id, $sort );
			if ( $row && false !== $wpdb->insert( $tables['images'], $row ) ) {
				++$sort;
			}
		}

		$layers    = max( 1, absint( $layers ) );
		$per_layer = max( 1, (int) floor( max( 1, $sort ) / $layers ) );
		$wpdb->update(
			$tables['projects'],
			array( 'NoPerLayer' => $per_layer ),
			array( 'ID' => $project_id )
		);
	}

	/**
	 * Delete a project and its images/annotations (optionally deleting media attachments).
	 *
	 * @param int  $project_id         Project ID.
	 * @param bool $delete_attachments Whether to delete WP Media Library attachments.
	 * @return bool
	 */
	public static function delete_project( $project_id, $delete_attachments = false ) {
		global $wpdb;
		$tables     = self::tables();
		$project_id = absint( $project_id );
		if ( 0 === $project_id ) {
			return false;
		}

		if ( $delete_attachments ) {
			$images = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT AttachmentID, ImageURL FROM `{$tables['images']}` WHERE ProjectID = %d",
					$project_id
				)
			);
			foreach ( (array) $images as $img ) {
				$att_id = ! empty( $img->AttachmentID ) ? absint( $img->AttachmentID ) : attachment_url_to_postid( (string) $img->ImageURL );
				// Only remove media the current user is allowed to delete.
				if ( $att_id > 0 && current_user_can( 'delete_post', $att_id ) ) {
					wp_delete_attachment( $att_id, true );
				}
			}
		}

		$wpdb->delete( $tables['annotations'], array( 'Project360ID' => $project_id ), array( '%d' ) );
		$wpdb->delete( $tables['images'], array( 'ProjectID' => $project_id ), array( '%d' ) );
		$deleted = $wpdb->delete( $tables['projects'], array( 'ID' => $project_id ), array( '%d' ) );

		self::clear_cache();
		return false !== $deleted;
	}

	/**
	 * Add an annotation / hotspot to a project.
	 *
	 * @param int                 $project_id Project ID.
	 * @param array<string,mixed> $raw        Hotspot payload.
	 * @return int|WP_Error Annotation ID or error.
	 */
	public static function add_annotation( $project_id, $raw ) {
		global $wpdb;
		$tables     = self::tables();
		$project_id = absint( $project_id );

		if ( ! self::get_project( $project_id ) ) {
			return new WP_Error( 'pg360_not_found', __( 'Project not found.', 'pg360' ) );
		}

		$allowed_icons = array( 'pin', 'info', 'tag', 'star', 'cart', 'plus' );
		$icon          = isset( $raw['AnnotationIcon'] ) ? sanitize_key( $raw['AnnotationIcon'] ) : 'pin';
		if ( ! in_array( $icon, $allowed_icons, true ) ) {
			$icon = 'pin';
		}

		$url = isset( $raw['AnnotationUrl'] ) ? trim( (string) $raw['AnnotationUrl'] ) : '';
		$url = ( '' === $url || '#' === $url ) ? '' : esc_url_raw( $url );

		$inserted = $wpdb->insert(
			$tables['annotations'],
			array(
				'Project360ID'      => $project_id,
				'AnnotationTitle'   => substr( sanitize_text_field( (string) ( $raw['AnnotationTitle'] ?? '' ) ), 0, 120 ),
				'AnnotationText'    => sanitize_textarea_field( (string) ( $raw['AnnotationText'] ?? '' ) ),
				'AnnotationIcon'    => $icon,
				'AnnotationUrl'     => $url,
				'FrameIndex'        => absint( $raw['FrameIndex'] ?? 0 ),
				'RowIndex'          => absint( $raw['RowIndex'] ?? 0 ),
				'PosX'              => max( 0, min( 100, floatval( $raw['PosX'] ?? 50 ) ) ),
				'PosY'              => max( 0, min( 100, floatval( $raw['PosY'] ?? 50 ) ) ),
				'AnnotationView'    => ! empty( $raw['AnnotationView'] ) ? 1 : 0,
				'AnnotationDisplay' => ! empty( $raw['AnnotationDisplay'] ) ? 1 : 0,
			)
		);

		if ( false === $inserted ) {
			return new WP_Error( 'pg360_ann_failed', __( 'Failed to save hotspot.', 'pg360' ) );
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Delete a single annotation.
	 *
	 * @param int $annotation_id Annotation ID.
	 * @return bool
	 */
	public static function delete_annotation( $annotation_id ) {
		global $wpdb;
		$tables = self::tables();
		return false !== $wpdb->delete( $tables['annotations'], array( 'AnnotationID' => absint( $annotation_id ) ), array( '%d' ) );
	}

	/**
	 * Delete all annotations for a project.
	 *
	 * @param int $project_id Project ID.
	 * @return bool
	 */
	public static function delete_all_annotations( $project_id ) {
		global $wpdb;
		$tables = self::tables();
		return false !== $wpdb->delete( $tables['annotations'], array( 'Project360ID' => absint( $project_id ) ), array( '%d' ) );
	}

	/**
	 * Normalize a raw DB project row for consistent PHP/JSON usage.
	 *
	 * @param array<string, mixed> $row Raw DB row.
	 * @return array<string, mixed>
	 */
	private static function normalize_project_row( $row ) {
		$filter_settings = self::default_filter_settings();
		if ( ! empty( $row['FilterSettings'] ) ) {
			$decoded = json_decode( (string) $row['FilterSettings'], true );
			if ( is_array( $decoded ) ) {
				$filter_settings = array_merge( $filter_settings, $decoded );
			}
		}

		return array(
			'ID'                => (int) $row['ID'],
			'ProjectName'       => (string) $row['ProjectName'],
			'ShortCode'         => (string) $row['ShortCode'],
			'AuthorID'          => (int) ( $row['AuthorID'] ?? 0 ),
			'CreationTime'      => (string) ( $row['CreationTime'] ?? '' ),
			'ProjectWidth'      => max( 10, min( 100, (int) ( $row['ProjectWidth'] ?? 100 ) ) ),
			'ProjectHeight'     => max( 10, min( 100, (int) ( $row['ProjectHeight'] ?? 100 ) ) ),
			'NoPerLayer'        => max( 1, (int) ( $row['NoPerLayer'] ?? 1 ) ),
			'NoOfLayer'         => max( 1, (int) ( $row['NoOfLayer'] ?? 1 ) ),
			'CursorShape'       => (string) ( $row['CursorShape'] ?? 'grab' ),
			'ColorFilter'       => (string) ( $row['ColorFilter'] ?? 'default' ),
			'FilterSettings'    => $filter_settings,
			'DisplayControlBtn' => (int) (bool) self::bit_to_int( $row['DisplayControlBtn'] ?? 1 ),
			'Speed'             => max( 0, min( 100, (int) ( $row['Speed'] ?? 35 ) ) ),
			'Preloader'         => max( 1, min( 10, (int) ( $row['Preloader'] ?? 3 ) ) ),
			'Interactive'       => (int) (bool) self::bit_to_int( $row['Interactive'] ?? 1 ),
			'Orientable'        => (int) (bool) self::bit_to_int( $row['Orientable'] ?? 1 ),
			'ClickFree'         => (int) (bool) self::bit_to_int( $row['ClickFree'] ?? 0 ),
			'CW'                => (int) (bool) self::bit_to_int( $row['CW'] ?? 0 ),
			'Shy'               => (int) (bool) self::bit_to_int( $row['Shy'] ?? 0 ),
			'wheelable'         => (int) (bool) self::bit_to_int( $row['wheelable'] ?? 1 ),
			'360Type'           => ( 'non-loop' === ( $row['360Type'] ?? 'loops' ) ) ? 'non-loop' : 'loops',
			'DisableRightClick' => (int) (bool) self::bit_to_int( $row['DisableRightClick'] ?? 0 ),
			'DisplayMouseHint'  => (int) (bool) self::bit_to_int( $row['DisplayMouseHint'] ?? 1 ),
			'MouseHint'         => (string) ( $row['MouseHint'] ?? '' ),
			'Display360Hint'    => (int) (bool) self::bit_to_int( $row['Display360Hint'] ?? 1 ),
			'360Hint'           => (string) ( ( $row['360Hint'] ?? '' ) !== '' ? $row['360Hint'] : __( 'Drag to Rotate', 'pg360' ) ),
			'saleText'          => (string) ( $row['saleText'] ?? '' ),
			'overlay'           => (int) (bool) self::bit_to_int( $row['overlay'] ?? 0 ),
			'overlayText'       => (string) ( $row['overlayText'] ?? '' ),
			'EnableZoom'        => (int) (bool) self::bit_to_int( $row['EnableZoom'] ?? 1 ),
			'EnableWatermark'   => (int) (bool) self::bit_to_int( $row['EnableWatermark'] ?? 0 ),
			'WatermarkText'     => (string) ( $row['WatermarkText'] ?? '' ),
			'images'            => $row['images'] ?? array(),
			'annotations'       => $row['annotations'] ?? array(),
		);
	}

	/**
	 * Normalize an image row.
	 *
	 * @param array<string, mixed> $img Raw image row.
	 * @return array<string, mixed>
	 */
	private static function normalize_image_row( $img ) {
		$att_id = (int) ( $img['AttachmentID'] ?? 0 );
		$url    = (string) ( $img['ImageURL'] ?? '' );
		if ( $att_id > 0 ) {
			$fresh = wp_get_attachment_url( $att_id );
			if ( $fresh ) {
				$url = $fresh;
			}
		}

		return array(
			'ImageID'      => (int) $img['ImageID'],
			'ProjectID'    => (int) $img['ProjectID'],
			'AttachmentID' => $att_id,
			'ImageURL'     => esc_url_raw( $url ),
			'Width'        => (int) ( $img['Width'] ?? 0 ),
			'Height'       => (int) ( $img['Height'] ?? 0 ),
			'SortOrder'    => (int) ( $img['SortOrder'] ?? 0 ),
		);
	}

	/**
	 * Normalize an annotation row.
	 *
	 * @param array<string, mixed> $ann Raw annotation row.
	 * @return array<string, mixed>
	 */
	private static function normalize_annotation_row( $ann ) {
		return array(
			'AnnotationID'      => (int) $ann['AnnotationID'],
			'Project360ID'      => (int) $ann['Project360ID'],
			'AnnotationTitle'   => (string) ( $ann['AnnotationTitle'] ?? '' ),
			'AnnotationText'    => (string) ( $ann['AnnotationText'] ?? '' ),
			'AnnotationIcon'    => (string) ( $ann['AnnotationIcon'] ?? 'pin' ),
			'AnnotationUrl'     => (string) ( $ann['AnnotationUrl'] ?? '' ),
			'FrameIndex'        => (int) ( $ann['FrameIndex'] ?? 0 ),
			'RowIndex'          => (int) ( $ann['RowIndex'] ?? 0 ),
			'PosX'              => (float) ( $ann['PosX'] ?? 50.0 ),
			'PosY'              => (float) ( $ann['PosY'] ?? 50.0 ),
			'AnnotationView'    => (int) (bool) ( $ann['AnnotationView'] ?? 0 ),
			'AnnotationDisplay' => (int) (bool) ( $ann['AnnotationDisplay'] ?? 1 ),
		);
	}

	/**
	 * Convert legacy MySQL bit(1) ("\x00"/"\x01") or numeric string to int.
	 *
	 * @param mixed $val Raw DB value.
	 * @return int
	 */
	private static function bit_to_int( $val ) {
		if ( is_string( $val ) && 1 === strlen( $val ) && ( "\x00" === $val || "\x01" === $val ) ) {
			return ord( $val );
		}
		return (int) $val;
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
