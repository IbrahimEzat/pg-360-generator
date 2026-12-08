<?php
/**
 * Fired during plugin activation and upgrades.
 *
 * @since      1.0.0
 * @package    Pg360
 * @subpackage Pg360/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Activation and upgrade routines.
 */
class Pg360_Activator {

	/**
	 * Activation: register the post type and schedule the data migration.
	 *
	 * @since 1.0.0
	 */
	public static function pg360_activate() {
		require_once PG360_PLUGIN_DIR . 'includes/class-pg360-post-type.php';
		require_once PG360_PLUGIN_DIR . 'includes/class-pg360-db.php';
		require_once PG360_PLUGIN_DIR . 'includes/class-pg360-migrator.php';
		self::maybe_upgrade();
	}

	/**
	 * Run upgrade routines when the stored data version is older than the code.
	 *
	 * Since 4.0.0 projects live in the `pg360_project` post type; the 2.x/3.x
	 * tables are only read by Pg360_Migrator and are never created on new sites.
	 *
	 * @since 3.0.0
	 */
	public static function maybe_upgrade() {
		$installed = (string) get_option( 'pg360_db_version', '' );
		if ( PG360_DB_VERSION === $installed ) {
			return;
		}

		Pg360_Migrator::schedule();

		update_option( 'pg360_db_version', PG360_DB_VERSION );
		delete_transient( 'pg360_shortcodes_map' );
	}
}
