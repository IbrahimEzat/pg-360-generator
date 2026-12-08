<?php
/**
 * The plugin bootstrap file.
 *
 * @link              https://github.com/IbrahimEzat/pg-360-generator
 * @since             1.0.0
 * @package           Pg360
 *
 * @wordpress-plugin
 * Plugin Name:       360° Generator
 * Plugin URI:        https://wordpress.org/plugins/pg-360-generator/
 * Description:       Create interactive 360° product spins, multi-row 3D views, and stitched panoramas with hotspots, filters, watermarks, and Gutenberg block support.
 * Version:           4.0.1
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * Author:            Ibrahim Ezzat (ProdGraphy)
 * Author URI:        https://github.com/IbrahimEzat
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pg-360-generator
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

// WordPress refuses to activate on older PHP, but guard against a later PHP downgrade.
if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( '360° Generator requires PHP 8.1 or newer. Please ask your host to upgrade PHP.', 'pg-360-generator' ) . '</p></div>';
		}
	);
	return;
}

define( 'PG360_VERSION', '4.0.1' );
define( 'PG360_DB_VERSION', '4.0.0' );
define( 'PG_360_GENERATOR_VERSION', PG360_VERSION );
define( 'PG360_PLUGIN_FILE', __FILE__ );
define( 'PG360_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PG360_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Run during plugin activation.
 */
function pg360_activate_plugin() {
	require_once PG360_PLUGIN_DIR . 'includes/class-pg360-activator.php';
	Pg360_Activator::pg360_activate();
}

/**
 * Run during plugin deactivation.
 */
function pg360_deactivate_plugin() {
	require_once PG360_PLUGIN_DIR . 'includes/class-pg360-deactivator.php';
	Pg360_Deactivator::pg360_deactivate();
}

register_activation_hook( __FILE__, 'pg360_activate_plugin' );
register_deactivation_hook( __FILE__, 'pg360_deactivate_plugin' );

require PG360_PLUGIN_DIR . 'includes/class-pg360.php';

/**
 * Begins execution of the plugin.
 *
 * @since 1.0.0
 */
function pg360_run() {
	$plugin = new Pg360();
	$plugin->run();
}
pg360_run();
