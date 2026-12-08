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

	$pg360_tables = array(
		$wpdb->prefix . 'pg360_annotation_details',
		$wpdb->prefix . 'pg360_images_details',
		$wpdb->prefix . 'pg360_project_details',
	);

	// 4.x projects (pg360_project posts and their meta). Media attachments are kept.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$pg360_project_ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'pg360_project' ) );
	foreach ( $pg360_project_ids as $pg360_project_id ) {
		wp_delete_post( (int) $pg360_project_id, true );
	}

	// 2.x/3.x tables, kept read-only after migration.
	foreach ( $pg360_tables as $pg360_table ) {
		// Table names are fixed above. Uninstall must drop them; there is nothing to cache.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		$wpdb->query( "DROP TABLE IF EXISTS `{$pg360_table}`" );
	}

	// Every option the plugin has ever stored starts with pg360_.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( 'pg360_' ) . '%'
		)
	);
}

delete_transient( 'pg360_shortcodes_map' );
