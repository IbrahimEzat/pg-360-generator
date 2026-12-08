<?php
/**
 * Migrates 2.x/3.x custom-table projects into `pg360_project` posts.
 *
 * @since      4.0.0
 * @package    Pg360
 * @subpackage Pg360/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Resumable, idempotent migration from the legacy tables.
 *
 * - Runs in time-boxed batches on `init`, so it never blocks a request for long
 *   and continues on the next request if a site has many projects.
 * - Each migrated post stores `_pg360_legacy_id`, so a project is never copied
 *   twice and `[pg360 id="…"]` / block IDs from 3.x keep resolving.
 * - Legacy tables are left untouched (read only), so a rollback to 3.x still works.
 * - Hotspots placed in the 3.x HotSpots Studio (a 4:3 box with the frame
 *   letterboxed inside) are converted to frame-image percentages.
 */
class Pg360_Migrator {

	const STATE_OPTION = 'pg360_migration';
	const LOCK         = 'pg360_migration_lock';
	const TIME_BUDGET  = 8; // Seconds per request.

	/**
	 * Mark the migration as needed or done. Called on install/upgrade.
	 */
	public static function schedule() {
		$state = get_option( self::STATE_OPTION );
		if ( is_array( $state ) && 'done' === ( $state['state'] ?? '' ) ) {
			return;
		}
		update_option(
			self::STATE_OPTION,
			array(
				'state'   => self::legacy_table_exists() ? 'pending' : 'done',
				'last_id' => 0,
				'report'  => self::empty_report(),
			),
			false
		);
	}

	/**
	 * Run one batch if the migration is pending. Hooked to `init`, after the
	 * post type is registered.
	 */
	public static function maybe_run() {
		$state = get_option( self::STATE_OPTION );
		if ( ! is_array( $state ) || 'done' === ( $state['state'] ?? '' ) ) {
			return;
		}
		if ( get_transient( self::LOCK ) ) {
			return;
		}
		set_transient( self::LOCK, 1, 2 * self::TIME_BUDGET + 30 );
		try {
			self::run_batch();
		} finally {
			delete_transient( self::LOCK );
		}
	}

	/**
	 * Migrate projects until done or out of time.
	 *
	 * @return array<string, mixed> The updated state.
	 */
	public static function run_batch() {
		global $wpdb;
		$state = get_option( self::STATE_OPTION );
		$state = is_array( $state ) ? $state : array();
		$state = array_merge(
			array(
				'state'   => 'pending',
				'last_id' => 0,
				'report'  => self::empty_report(),
			),
			$state
		);

		if ( ! self::legacy_table_exists() ) {
			$state['state'] = 'done';
			update_option( self::STATE_OPTION, $state, false );
			return $state;
		}

		$tables  = Pg360_DB::tables();
		$started = microtime( true );

		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$row = $wpdb->get_row(
				$wpdb->prepare( 'SELECT * FROM %i WHERE ID > %d ORDER BY ID ASC LIMIT 1', $tables['projects'], (int) $state['last_id'] ),
				ARRAY_A
			);

			if ( ! $row ) {
				$state['state'] = 'done';
				self::check_id_collisions( $state );
				break;
			}

			self::migrate_project( $row, $state['report'] );
			$state['last_id'] = (int) $row['ID'];
			update_option( self::STATE_OPTION, $state, false );
		} while ( microtime( true ) - $started < self::TIME_BUDGET );

		update_option( self::STATE_OPTION, $state, false );
		Pg360_DB::clear_cache();
		return $state;
	}

	/**
	 * Migrate one legacy project row.
	 *
	 * @param array<string, mixed> $row    Project row.
	 * @param array<string, mixed> $report Report, updated in place.
	 */
	private static function migrate_project( $row, &$report ) {
		global $wpdb;
		$tables    = Pg360_DB::tables();
		$legacy_id = (int) $row['ID'];

		if ( self::find_by_legacy_id( $legacy_id ) ) {
			// Already migrated (e.g. a batch was interrupted after the insert).
			++$report['skipped'];
			return;
		}

		// Frames.
		$image_cols = self::columns( $tables['images'] );
		$order      = in_array( 'SortOrder', $image_cols, true ) ? 'SortOrder ASC, ImageID ASC' : 'ImageID ASC';
		// The table name comes from $wpdb->prefix and $order is one of two fixed strings.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$images = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM `{$tables['images']}` WHERE ProjectID = %d ORDER BY {$order}", $legacy_id ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		$frames = array();
		foreach ( (array) $images as $img ) {
			$att_id = absint( $img['AttachmentID'] ?? 0 );
			$url    = (string) ( $img['ImageURL'] ?? '' );
			if ( 0 === $att_id && '' !== $url ) {
				$att_id = (int) attachment_url_to_postid( $url );
				if ( $att_id > 0 ) {
					++$report['frames_linked'];
				}
			}
			if ( $att_id > 0 && wp_attachment_is_image( $att_id ) ) {
				$frames[] = array(
					'key'           => wp_generate_uuid4(),
					'attachment_id' => $att_id,
				);
			} elseif ( '' !== $url ) {
				$frames[] = array(
					'key'           => wp_generate_uuid4(),
					'attachment_id' => 0,
					'url'           => esc_url_raw( $url ),
					'width'         => absint( $img['Width'] ?? 0 ),
					'height'        => absint( $img['Height'] ?? 0 ),
				);
				++$report['frames_unlinked'];
			}
		}

		if ( empty( $frames ) ) {
			++$report['empty'];
			$report['notes'][] = sprintf( 'Project #%d "%s" has no frames and was not migrated.', $legacy_id, (string) $row['ProjectName'] );
			return;
		}

		// Settings.
		$config = Pg360_DB::default_config();
		foreach ( array( 'ProjectWidth', 'ProjectHeight', 'NoOfLayer', 'CursorShape', 'ColorFilter', 'Speed', 'Preloader', '360Type', 'MouseHint', '360Hint', 'saleText', 'overlayText', 'WatermarkText' ) as $key ) {
			if ( isset( $row[ $key ] ) ) {
				$config[ $key ] = $row[ $key ];
			}
		}
		foreach ( array( 'DisplayControlBtn', 'Interactive', 'Orientable', 'ClickFree', 'CW', 'Shy', 'wheelable', 'DisableRightClick', 'DisplayMouseHint', 'Display360Hint', 'overlay', 'EnableZoom', 'EnableWatermark' ) as $key ) {
			if ( isset( $row[ $key ] ) ) {
				$config[ $key ] = self::bit_to_int( $row[ $key ] ) ? 1 : 0;
			}
		}
		if ( ! empty( $row['FilterSettings'] ) ) {
			$decoded = json_decode( (string) $row['FilterSettings'], true );
			if ( is_array( $decoded ) ) {
				$config['FilterSettings'] = Pg360_DB::sanitize_filter_settings( $decoded );
			}
		}

		$post_id = wp_insert_post(
			array(
				'post_type'   => Pg360_Post_Type::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => Pg360_DB::sanitize_title( (string) $row['ProjectName'] ),
				'post_author' => absint( $row['AuthorID'] ?? 0 ),
				'post_date'   => ! empty( $row['CreationTime'] ) ? (string) $row['CreationTime'] : current_time( 'mysql' ),
				// The legacy ID is written with the post so an interrupted batch never duplicates it.
				'meta_input'  => array( Pg360_DB::META_LEGACY_ID => $legacy_id ),
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			++$report['failed'];
			$report['notes'][] = sprintf( 'Project #%d could not be migrated: %s', $legacy_id, $post_id->get_error_message() );
			return;
		}

		if ( ! empty( $row['ShortCode'] ) ) {
			update_post_meta( $post_id, Pg360_DB::META_LEGACY_TAG, sanitize_text_field( (string) $row['ShortCode'] ) );
		}
		update_post_meta( $post_id, Pg360_DB::META_FRAMES, $frames );
		update_post_meta( $post_id, Pg360_DB::META_CONFIG, $config );
		update_post_meta( $post_id, Pg360_DB::META_HOTSPOTS, self::migrate_hotspots( $legacy_id, $frames, $report ) );

		++$report['migrated'];
	}

	/**
	 * Convert legacy hotspot rows.
	 *
	 * @param int                  $legacy_id Legacy project ID.
	 * @param array<int, mixed>    $frames    Migrated frames.
	 * @param array<string, mixed> $report    Report, updated in place.
	 * @return array<int, array<string, mixed>>
	 */
	private static function migrate_hotspots( $legacy_id, $frames, &$report ) {
		global $wpdb;
		$tables = Pg360_DB::tables();
		if ( ! self::table_exists( $tables['annotations'] ) ) {
			return array();
		}

		$cols = self::columns( $tables['annotations'] );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM %i WHERE Project360ID = %d ORDER BY AnnotationID ASC', $tables['annotations'], $legacy_id ),
			ARRAY_A
		);
		if ( empty( $rows ) ) {
			return array();
		}

		$is_panorama           = 1 === count( $frames );
		list( $img_w, $img_h ) = self::frame_size( $frames[0] );

		$hotspots = array();
		$next_id  = 1;
		foreach ( $rows as $ann ) {
			$has_pos   = in_array( 'PosX', $cols, true );
			$x         = $has_pos ? (float) $ann['PosX'] : 50.0;
			$y         = $has_pos ? (float) $ann['PosY'] : 50.0;
			$legacy_xy = ! empty( $ann['XArray'] ) || ! empty( $ann['YArray'] );
			$is_v2     = ! $has_pos || ( $legacy_xy && 50.0 === $x && 50.0 === $y );

			$hotspot = array(
				'id'         => $next_id++,
				'title'      => (string) ( $ann['AnnotationTitle'] ?? '' ),
				'text'       => (string) ( $ann['AnnotationText'] ?? '' ),
				'icon'       => (string) ( $ann['AnnotationIcon'] ?? 'pin' ),
				'url'        => esc_url_raw( (string) ( $ann['AnnotationUrl'] ?? '' ) ),
				'frame'      => absint( $ann['FrameIndex'] ?? 0 ),
				'row'        => absint( $ann['RowIndex'] ?? 0 ),
				'x'          => 50.0,
				'y'          => 50.0,
				'all_frames' => (bool) self::bit_to_int( $ann['AnnotationView'] ?? 0 ),
				// 2.x/3.x viewers never read AnnotationDisplay and the 3.x studio
				// always saved 0, so every legacy hotspot was visible: keep it so.
				'display'    => true,
			);

			if ( $is_v2 ) {
				// 2.x stored positions in a format that cannot be mapped reliably.
				// Keep the raw values and place the pin in the centre for review.
				$hotspot['needs_review'] = true;
				$hotspot['legacy']       = array(
					'XArray' => (string) ( $ann['XArray'] ?? '' ),
					'YArray' => (string) ( $ann['YArray'] ?? '' ),
					'XoMax'  => (int) ( $ann['XoMax'] ?? 0 ),
					'YoMax'  => (int) ( $ann['YoMax'] ?? 0 ),
				);
				++$report['hotspots_review'];
			} elseif ( 0 === $img_w || 0 === $img_h ) {
				$hotspot['x'] = $x;
				$hotspot['y'] = $y;
				++$report['hotspots'];
			} elseif ( $is_panorama ) {
				list( $hotspot['x'], $hotspot['y'] ) = self::panorama_to_image( $x, $y, $img_w, $img_h );
				++$report['hotspots'];
			} else {
				list( $hotspot['x'], $hotspot['y'] ) = self::studio_to_image( $x, $y, $img_w, $img_h );
				++$report['hotspots'];
			}

			$hotspots[] = $hotspot;
		}

		return $hotspots;
	}

	/**
	 * Convert a 3.x panorama position (percent of a 16:9 viewport showing the
	 * strip at full height from its left edge) to percent of the image.
	 *
	 * @param float $x     Percent of viewport width.
	 * @param float $y     Percent of viewport height (equals image height).
	 * @param int   $img_w Image width.
	 * @param int   $img_h Image height.
	 * @return array{0: float, 1: float}
	 */
	public static function panorama_to_image( $x, $y, $img_w, $img_h ) {
		$image_x = $x * ( 16 / 9 ) / ( $img_w / $img_h );
		$image_x = fmod( $image_x, 100.0 );
		if ( $image_x < 0 ) {
			$image_x += 100.0;
		}
		return array( round( $image_x, 2 ), round( max( 0.0, min( 100.0, $y ) ), 2 ) );
	}

	/**
	 * Convert a 3.x studio position (percent of a 4:3 box with the frame
	 * letterboxed inside by `object-fit: contain`) to percent of the frame image.
	 *
	 * @param float $x     Percent of studio width.
	 * @param float $y     Percent of studio height.
	 * @param int   $img_w Frame width.
	 * @param int   $img_h Frame height.
	 * @return array{0: float, 1: float}
	 */
	public static function studio_to_image( $x, $y, $img_w, $img_h ) {
		$box_w  = 1.0;
		$box_h  = 0.75;
		$scale  = min( $box_w / $img_w, $box_h / $img_h );
		$disp_w = $img_w * $scale;
		$disp_h = $img_h * $scale;
		$off_x  = ( $box_w - $disp_w ) / 2;
		$off_y  = ( $box_h - $disp_h ) / 2;

		$ix = ( ( $x / 100 ) * $box_w - $off_x ) / $disp_w;
		$iy = ( ( $y / 100 ) * $box_h - $off_y ) / $disp_h;

		return array(
			round( max( 0, min( 1, $ix ) ) * 100, 2 ),
			round( max( 0, min( 1, $iy ) ) * 100, 2 ),
		);
	}

	/**
	 * After the last batch, warn if a migrated post ID equals another project's
	 * 3.x ID (an old embed of that ID would then show the wrong project).
	 *
	 * @param array<string, mixed> $state Migration state, updated in place.
	 */
	private static function check_id_collisions( &$state ) {
		global $wpdb;
		$tables = Pg360_DB::tables();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$legacy_ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM %i', $tables['projects'] ) ) );
		foreach ( $legacy_ids as $legacy_id ) {
			$post_for_id = self::find_by_legacy_id( $legacy_id );
			if ( $post_for_id && Pg360_DB::is_project( $legacy_id ) && $post_for_id !== $legacy_id ) {
				$state['report']['notes'][] = sprintf(
					'Old embeds using ID %1$d now show project #%1$d instead of the migrated project #%2$d. Update those blocks or shortcodes to id="%2$d".',
					$legacy_id,
					$post_for_id
				);
			}
		}
	}

	/**
	 * Find the post migrated from a legacy ID.
	 *
	 * @param int $legacy_id Legacy project ID.
	 * @return int Post ID or 0.
	 */
	private static function find_by_legacy_id( $legacy_id ) {
		$found = get_posts(
			array(
				'post_type'      => Pg360_Post_Type::POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_key'       => Pg360_DB::META_LEGACY_ID, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => (string) (int) $legacy_id, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return $found ? (int) $found[0] : 0;
	}

	/**
	 * Width and height of a migrated frame.
	 *
	 * @param array<string, mixed> $frame Frame item.
	 * @return array{0: int, 1: int}
	 */
	private static function frame_size( $frame ) {
		$att_id = absint( $frame['attachment_id'] ?? 0 );
		if ( $att_id > 0 ) {
			$meta = wp_get_attachment_metadata( $att_id );
			if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
				return array( (int) $meta['width'], (int) $meta['height'] );
			}
		}
		return array( absint( $frame['width'] ?? 0 ), absint( $frame['height'] ?? 0 ) );
	}

	/**
	 * Current migration state for the admin notice and Help screen.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_state() {
		$state = get_option( self::STATE_OPTION );
		return is_array( $state ) ? $state : array(
			'state'  => 'done',
			'report' => self::empty_report(),
		);
	}

	/**
	 * Empty report structure.
	 *
	 * @return array<string, mixed>
	 */
	private static function empty_report() {
		return array(
			'migrated'        => 0,
			'skipped'         => 0,
			'empty'           => 0,
			'failed'          => 0,
			'frames_linked'   => 0,
			'frames_unlinked' => 0,
			'hotspots'        => 0,
			'hotspots_review' => 0,
			'notes'           => array(),
		);
	}

	/**
	 * Whether the legacy projects table exists.
	 *
	 * @return bool
	 */
	public static function legacy_table_exists() {
		$tables = Pg360_DB::tables();
		return self::table_exists( $tables['projects'] );
	}

	/**
	 * Whether a table exists.
	 *
	 * @param string $table Table name.
	 * @return bool
	 */
	private static function table_exists( $table ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
	}

	/**
	 * Column names of a table.
	 *
	 * @param string $table Table name.
	 * @return array<int, string>
	 */
	private static function columns( $table ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return array_map( 'strval', (array) $wpdb->get_col( $wpdb->prepare( 'SHOW COLUMNS FROM %i', $table ) ) );
	}

	/**
	 * Convert MySQL bit(1) ("\x00"/"\x01") or numeric string to int.
	 *
	 * @param mixed $val Raw value.
	 * @return int
	 */
	private static function bit_to_int( $val ) {
		if ( is_string( $val ) && 1 === strlen( $val ) && ( "\x00" === $val || "\x01" === $val ) ) {
			return ord( $val );
		}
		return (int) $val;
	}
}
