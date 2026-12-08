<?php
/**
 * Fired during plugin activation and schema upgrades.
 *
 * @since      1.0.0
 * @package    Pg360
 * @subpackage Pg360/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Pg360_Activator {

	/**
	 * Create or upgrade plugin database tables and default options.
	 *
	 * @since 1.0.0
	 */
	public static function pg360_activate() {
		self::maybe_upgrade();
	}

	/**
	 * Run database schema creation or migration when needed.
	 *
	 * @since 3.0.0
	 */
	public static function maybe_upgrade() {
		$installed_db_version = get_option( 'pg360_db_version', '' );

		if ( PG360_DB_VERSION === $installed_db_version ) {
			return;
		}

		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();

		$projects_table    = $wpdb->prefix . 'pg360_project_details';
		$images_table      = $wpdb->prefix . 'pg360_images_details';
		$annotations_table = $wpdb->prefix . 'pg360_annotation_details';

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql_projects = "CREATE TABLE {$projects_table} (
			ID bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			ProjectName varchar(100) NOT NULL,
			Clone tinyint(1) NOT NULL DEFAULT 0,
			ShortCode varchar(120) NOT NULL,
			AuthorID bigint(20) unsigned NOT NULL DEFAULT 0,
			CreationTime datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			ProjectWidth smallint(5) unsigned NOT NULL DEFAULT 100,
			ProjectHeight smallint(5) unsigned NOT NULL DEFAULT 100,
			NoPerLayer smallint(5) unsigned NOT NULL DEFAULT 0,
			NoOfLayer smallint(5) unsigned NOT NULL DEFAULT 1,
			CursorShape varchar(30) NOT NULL DEFAULT 'grab',
			ColorFilter varchar(30) NOT NULL DEFAULT 'default',
			FilterSettings text NULL,
			DisplayControlBtn tinyint(1) NOT NULL DEFAULT 1,
			Speed tinyint(3) unsigned NOT NULL DEFAULT 40,
			Preloader tinyint(3) unsigned NOT NULL DEFAULT 3,
			Interactive tinyint(1) NOT NULL DEFAULT 1,
			Orientable tinyint(1) NOT NULL DEFAULT 1,
			ClickFree tinyint(1) NOT NULL DEFAULT 0,
			CW tinyint(1) NOT NULL DEFAULT 0,
			Shy tinyint(1) NOT NULL DEFAULT 0,
			wheelable tinyint(1) NOT NULL DEFAULT 1,
			360Type varchar(20) NOT NULL DEFAULT 'loops',
			DisableRightClick tinyint(1) NOT NULL DEFAULT 0,
			DisplayMouseHint tinyint(1) NOT NULL DEFAULT 1,
			MouseHint varchar(100) NOT NULL DEFAULT '',
			Display360Hint tinyint(1) NOT NULL DEFAULT 1,
			360Hint varchar(100) NOT NULL DEFAULT 'Drag to Rotate',
			saleText varchar(40) NOT NULL DEFAULT '',
			overlay tinyint(1) NOT NULL DEFAULT 0,
			overlayText varchar(120) NOT NULL DEFAULT '',
			EnableZoom tinyint(1) NOT NULL DEFAULT 1,
			EnableWatermark tinyint(1) NOT NULL DEFAULT 0,
			WatermarkText varchar(120) NOT NULL DEFAULT '',
			PRIMARY KEY  (ID),
			UNIQUE KEY ProjectName (ProjectName),
			KEY ShortCode (ShortCode),
			KEY AuthorID (AuthorID)
		) {$charset_collate};";

		$sql_images = "CREATE TABLE {$images_table} (
			ImageID bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			ProjectID bigint(20) unsigned NOT NULL,
			AttachmentID bigint(20) unsigned NOT NULL DEFAULT 0,
			ImageURL text NOT NULL,
			Width mediumint(8) unsigned NOT NULL DEFAULT 0,
			Height mediumint(8) unsigned NOT NULL DEFAULT 0,
			SortOrder int(11) NOT NULL DEFAULT 0,
			UploadTime datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (ImageID),
			KEY ProjectID (ProjectID),
			KEY SortOrder (SortOrder)
		) {$charset_collate};";

		$sql_annotations = "CREATE TABLE {$annotations_table} (
			AnnotationID bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			Project360ID bigint(20) unsigned NOT NULL,
			AnnotationTitle varchar(120) NOT NULL DEFAULT '',
			AnnotationText text NULL,
			AnnotationIcon varchar(40) NOT NULL DEFAULT 'pin',
			AnnotationUrl text NULL,
			FrameIndex smallint(5) unsigned NOT NULL DEFAULT 0,
			RowIndex smallint(5) unsigned NOT NULL DEFAULT 0,
			PosX decimal(6,2) NOT NULL DEFAULT 50.00,
			PosY decimal(6,2) NOT NULL DEFAULT 50.00,
			XoMax smallint(5) unsigned NOT NULL DEFAULT 0,
			YoMax smallint(5) unsigned NOT NULL DEFAULT 0,
			XArray text NULL,
			YArray text NULL,
			AnnotationView tinyint(1) NOT NULL DEFAULT 0,
			AnnotationDisplay tinyint(1) NOT NULL DEFAULT 1,
			PRIMARY KEY  (AnnotationID),
			KEY Project360ID (Project360ID)
		) {$charset_collate};";

		dbDelta( $sql_projects );
		dbDelta( $sql_images );
		dbDelta( $sql_annotations );

		update_option( 'pg360_db_version', PG360_DB_VERSION );
		delete_transient( 'pg360_shortcodes_map' );
	}
}
