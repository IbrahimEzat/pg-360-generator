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
 * Version:           3.0.0
 * Requires at least: 6.2
 * Tested up to:      7.1.5
 * Requires PHP:      7.4
 * Author:            Ibrahim Ezzat (ProdGraphy)
 * Author URI:        https://github.com/IbrahimEzat
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pg360
 * Domain Path:       /languages
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'PG360_VERSION', '3.0.0' );
define( 'PG360_DB_VERSION', '3.0.0' );
define( 'PG_360_GENERATOR_VERSION', PG360_VERSION );
define( 'PG360_PLUGIN_FILE', __FILE__ );
define( 'PG360_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PG360_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Run during plugin activation.
 */
function activate_pg360() {
	require_once PG360_PLUGIN_DIR . 'includes/class-pg360-activator.php';
	Pg360_Activator::pg360_activate();
}

/**
 * Run during plugin deactivation.
 */
function deactivate_pg360() {
	require_once PG360_PLUGIN_DIR . 'includes/class-pg360-deactivator.php';
	Pg360_Deactivator::pg360_deactivate();
}

register_activation_hook( __FILE__, 'activate_pg360' );
register_deactivation_hook( __FILE__, 'deactivate_pg360' );

require PG360_PLUGIN_DIR . 'includes/class-pg360.php';

/**
 * Begins execution of the plugin.
 *
 * @since 1.0.0
 */
function run_pg360() {
	$plugin = new Pg360();
	$plugin->run();
}
run_pg360();
