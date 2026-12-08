<?php
/**
 * Define the internationalization functionality.
 *
 * @since      1.0.0
 * @package    Pg360
 * @subpackage Pg360/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Pg360_i18n {

	/**
	 * Load the plugin text domain for translation.
	 *
	 * @since 1.0.0
	 */
	public function load_plugin_textdomain() {
		load_plugin_textdomain(
			'pg360',
			false,
			dirname( plugin_basename( PG360_PLUGIN_FILE ) ) . '/languages/'
		);
	}
}
