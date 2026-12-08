<?php
/**
 * Fired during plugin deactivation.
 *
 * @since      1.0.0
 * @package    Pg360
 * @subpackage Pg360/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Pg360_Deactivator {

	/**
	 * Clean up transient caches on deactivation without deleting user data.
	 *
	 * @since 1.0.0
	 */
	public static function pg360_deactivate() {
		delete_transient( 'pg360_shortcodes_map' );
	}
}
