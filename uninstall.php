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

if ( '1' === (string) get_option( 'pg360_delete_data_on_uninstall', '0' ) ) {
	global $wpdb;

	$tables = array(
		$wpdb->prefix . 'pg360_annotation_details',
		$wpdb->prefix . 'pg360_images_details',
		$wpdb->prefix . 'pg360_project_details',
	);

	// 4.x projects (pg360_project posts and their meta). Media attachments are kept.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$project_ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'pg360_project' ) );
	foreach ( $project_ids as $project_id ) {
		wp_delete_post( (int) $project_id, true );
	}

	// 2.x/3.x tables, kept read-only after migration.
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
