<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @since      1.0.0
 * @package    Pg360
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( get_option( 'pg360_delete_data_on_uninstall', '0' ) === '1' ) {
	global $wpdb;

	$tables = array(
		$wpdb->prefix . 'pg360_annotation_details',
		$wpdb->prefix . 'pg360_images_details',
		$wpdb->prefix . 'pg360_project_details',
	);

	foreach ( $tables as $table ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
	}

	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( 'pg360_' ) . '%'
		)
	);
}

delete_transient( 'pg360_shortcodes_map' );
