<?php
/**
 * The core plugin class.
 *
 * @since      1.0.0
 * @package    Pg360
 * @subpackage Pg360/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Pg360 {

	/**
	 * Hook loader instance.
	 *
	 * @var Pg360_Loader
	 */
	protected $pg360_loader;

	/**
	 * Plugin slug.
	 *
	 * @var string
	 */
	protected $pg360_generator;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	protected $pg360_generator_version;

	/**
	 * Initialize plugin dependencies and hooks.
	 */
	public function __construct() {
		$this->pg360_generator_version = PG360_VERSION;
		$this->pg360_generator         = 'pg360';

		$this->pg360_load_dependencies();
		$this->pg360_define_core_hooks();
		$this->pg360_define_admin_hooks();
		$this->pg360_define_public_hooks();
	}

	/**
	 * Load required files.
	 */
	private function pg360_load_dependencies() {
		require_once PG360_PLUGIN_DIR . 'includes/class-pg360-loader.php';
		require_once PG360_PLUGIN_DIR . 'includes/class-pg360-activator.php';
		require_once PG360_PLUGIN_DIR . 'includes/class-pg360-settings.php';
		require_once PG360_PLUGIN_DIR . 'includes/class-pg360-post-type.php';
		require_once PG360_PLUGIN_DIR . 'includes/class-pg360-db.php';
		require_once PG360_PLUGIN_DIR . 'includes/class-pg360-migrator.php';
		require_once PG360_PLUGIN_DIR . 'includes/class-pg360-renderer.php';
		require_once PG360_PLUGIN_DIR . 'includes/class-pg360-rest.php';
		require_once PG360_PLUGIN_DIR . 'includes/class-pg360-shortcode-button.php';
		require_once PG360_PLUGIN_DIR . 'admin/class-pg360-admin.php';
		require_once PG360_PLUGIN_DIR . 'public/class-pg360-public.php';

		$this->pg360_loader = new Pg360_Loader();
	}

	/**
	 * Register core hooks (DB upgrades, REST API, shortcodes, Gutenberg block).
	 */
	private function pg360_define_core_hooks() {
		$this->pg360_loader->add_action( 'plugins_loaded', 'Pg360_Activator', 'maybe_upgrade' );
		$this->pg360_loader->add_action( 'init', 'Pg360_Post_Type', 'register', 5 );
		$this->pg360_loader->add_action( 'init', 'Pg360_Settings', 'register', 5 );
		// Migrate 2.x/3.x data in time-boxed batches, after the post type exists.
		$this->pg360_loader->add_action( 'init', 'Pg360_Migrator', 'maybe_run', 6 );

		$rest = new Pg360_REST();
		$this->pg360_loader->add_action( 'rest_api_init', $rest, 'register_routes' );

		$shortcode_handler = new pg360_gallery_shortcode_button();
		$this->pg360_loader->add_action( 'init', $shortcode_handler, 'register_shortcodes' );
		$this->pg360_loader->add_action( 'media_buttons', $shortcode_handler, 'pg360_button', 11 );
		$this->pg360_loader->add_action( 'wp_enqueue_media', $shortcode_handler, 'pg360_enqueue_shortcode_scripts' );

		$this->pg360_loader->add_action( 'init', $this, 'register_blocks' );
	}

	/**
	 * Register Gutenberg block.
	 */
	public function register_blocks() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		$block_dir = PG360_PLUGIN_DIR . 'blocks/pg360-viewer';
		if ( file_exists( $block_dir . '/block.json' ) ) {
			register_block_type( $block_dir );
		}
	}

	/**
	 * Register admin-area hooks.
	 */
	private function pg360_define_admin_hooks() {
		$pg360_admin = new Pg360_Admin( $this->get_pg360_generator_version() );

		$this->pg360_loader->add_action( 'admin_enqueue_scripts', $pg360_admin, 'pg360_enqueue_styles' );
		$this->pg360_loader->add_action( 'admin_enqueue_scripts', $pg360_admin, 'pg360_enqueue_scripts' );
		$this->pg360_loader->add_action( 'admin_menu', $pg360_admin, 'pg360_menu' );
		$this->pg360_loader->add_filter( 'admin_body_class', $pg360_admin, 'admin_body_class' );
	}

	/**
	 * Register public-facing hooks.
	 */
	private function pg360_define_public_hooks() {
		$pg360_public = new Pg360_Public( $this->get_pg360_generator_version() );

		$this->pg360_loader->add_action( 'wp_enqueue_scripts', $pg360_public, 'pg360_register_assets' );
	}

	/**
	 * Run the loader.
	 */
	public function run() {
		$this->pg360_loader->run();
	}

	/**
	 * Return plugin slug.
	 *
	 * @return string
	 */
	public function get_pg360_generator() {
		return $this->pg360_generator;
	}

	/**
	 * Return loader.
	 *
	 * @return Pg360_Loader
	 */
	public function get_pg360_loader() {
		return $this->pg360_loader;
	}

	/**
	 * Return plugin version.
	 *
	 * @return string
	 */
	public function get_pg360_generator_version() {
		return $this->pg360_generator_version;
	}
}
