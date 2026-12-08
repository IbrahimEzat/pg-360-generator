<?php
/**
 * Admin screens.
 *
 * Since 4.0 the projects list, the project editor and the settings screen are
 * one React app (built from `src/admin` into `build/admin`). Help stays a PHP
 * screen.
 *
 * @since      1.0.0
 * @package    Pg360
 * @subpackage Pg360/admin
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Registers the admin menu and loads the admin app.
 */
class Pg360_Admin {

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	private $pg360_version;

	/**
	 * Screens served by the React app => view name.
	 *
	 * @var array<string, string>
	 */
	const APP_PAGES = array(
		'pg360-gallery'  => 'projects',
		'pg360-new'      => 'new',
		'pg360-settings' => 'settings',
	);

	/**
	 * Initialize class properties.
	 *
	 * @param string $pg360_version Plugin version.
	 */
	public function __construct( $pg360_version ) {
		$this->pg360_version = $pg360_version;
	}

	/**
	 * Which plugin screen is being shown.
	 *
	 * @param string $hook_suffix Current admin hook suffix.
	 * @return string Page slug or empty string.
	 */
	private function get_current_pg360_page( $hook_suffix ) {
		foreach ( array( 'pg360-new', 'pg360-gallery', 'pg360-settings', 'pg360-help' ) as $slug ) {
			if ( false !== strpos( $hook_suffix, $slug ) ) {
				return $slug;
			}
		}
		return '';
	}

	/**
	 * Register admin stylesheets.
	 *
	 * @param string $hook_suffix Admin page hook suffix.
	 */
	public function pg360_enqueue_styles( $hook_suffix ) {
		if ( 'pg360-help' === $this->get_current_pg360_page( $hook_suffix ) ) {
			wp_enqueue_style( 'pg360-admin', PG360_PLUGIN_URL . 'admin/css/pg360-admin.css', array(), $this->pg360_version );
		}
	}

	/**
	 * Load the admin app.
	 *
	 * @param string $hook_suffix Admin page hook suffix.
	 */
	public function pg360_enqueue_scripts( $hook_suffix ) {
		$page = $this->get_current_pg360_page( $hook_suffix );
		if ( ! isset( self::APP_PAGES[ $page ] ) ) {
			return;
		}

		$asset_file = PG360_PLUGIN_DIR . 'build/admin/index.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return; // render_app() explains how to build.
		}
		$asset = include $asset_file;

		wp_enqueue_media();

		wp_enqueue_style( 'pg360-public', PG360_PLUGIN_URL . 'public/css/pg360-public.css', array(), $this->pg360_version );
		wp_enqueue_script(
			'pg360-viewer',
			PG360_PLUGIN_URL . 'public/js/pg360-viewer.js',
			array(),
			$this->pg360_version,
			true
		);

		wp_enqueue_style(
			'pg360-admin-app',
			PG360_PLUGIN_URL . 'build/admin/style-index.css',
			array( 'wp-components' ),
			$asset['version']
		);
		wp_style_add_data( 'pg360-admin-app', 'rtl', 'replace' );
		wp_enqueue_script(
			'pg360-admin-app',
			PG360_PLUGIN_URL . 'build/admin/index.js',
			array_merge( $asset['dependencies'], array( 'pg360-viewer' ) ),
			$asset['version'],
			true
		);
		wp_set_script_translations( 'pg360-admin-app', 'pg-360-generator' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing parameter.
		$project = isset( $_GET['project'] ) ? absint( $_GET['project'] ) : 0;

		$data = array(
			'view'            => 'projects' === self::APP_PAGES[ $page ] && $project ? 'edit' : self::APP_PAGES[ $page ],
			'projectId'       => $project,
			'urls'            => array(
				'projects' => admin_url( 'admin.php?page=pg360-gallery' ),
				'new'      => admin_url( 'admin.php?page=pg360-new' ),
				'settings' => admin_url( 'admin.php?page=pg360-settings' ),
				'help'     => admin_url( 'admin.php?page=pg360-help' ),
			),
			'user'            => array(
				'id'             => get_current_user_id(),
				'canEditOthers'  => current_user_can( 'edit_others_posts' ),
				'canManage'      => current_user_can( 'manage_options' ),
				'canDeleteOther' => current_user_can( 'delete_others_posts' ),
			),
			'settings'        => current_user_can( 'manage_options' ) ? Pg360_Settings::all() : null,
			'defaults'        => Pg360_Settings::defaults(),
			'newProject'      => Pg360_DB::default_config(),
			'migrationNotice' => $this->migration_summary(),
			'version'         => $this->pg360_version,
		);
		wp_add_inline_script( 'pg360-admin-app', 'window.pg360Admin = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * A short note when migrated hotspots need checking, for the projects list.
	 *
	 * @return string
	 */
	private function migration_summary() {
		$state  = Pg360_Migrator::get_state();
		$review = (int) ( $state['report']['hotspots_review'] ?? 0 );
		if ( $review > 0 ) {
			return sprintf(
				/* translators: %d: number of hotspots. */
				_n(
					'%d hotspot from version 2.x could not be placed automatically. It is shown in the centre of its frame: open the project and drag it into place.',
					'%d hotspots from version 2.x could not be placed automatically. They are shown in the centre of their frames: open each project and drag them into place.',
					$review,
					'pg-360-generator'
				),
				$review
			);
		}
		return '';
	}

	/**
	 * Add a body class on app screens (full-width layout).
	 *
	 * @param string $classes Space-separated classes.
	 * @return string
	 */
	public function admin_body_class( $classes ) {
		$screen = get_current_screen();
		if ( $screen && isset( self::APP_PAGES[ $this->get_current_pg360_page( (string) $screen->id ) ] ) ) {
			$classes .= ' pg360-app-screen';
		}
		return $classes;
	}

	/**
	 * Admin menu icon: the logo (cube on a turntable orbit) as a one-colour SVG.
	 *
	 * Passed as a base64 data URI so WordPress repaints it in the user's admin
	 * colour scheme. Fills only: WordPress does not repaint strokes.
	 *
	 * @return string
	 */
	public static function menu_icon() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" width="20" height="20"><path fill="black" fill-opacity="0.45" d="M1.03 11.65 L1.63 11.1 L2.42 10.6 L3.4 10.15 L4.52 9.76 L5.78 9.46 L7.13 9.23 L8.55 9.1 L10 9.05 L11.45 9.1 L12.87 9.23 L14.22 9.46 L15.48 9.76 L16.6 10.15 L17.58 10.6 L18.37 11.1 L18.97 11.65 L17.75 12.09 L17.23 11.73 L16.55 11.39 L15.7 11.09 L14.73 10.83 L13.65 10.62 L12.48 10.47 L11.26 10.38 L10 10.35 L8.74 10.38 L7.52 10.47 L6.35 10.62 L5.27 10.83 L4.3 11.09 L3.45 11.39 L2.77 11.73 L2.25 12.09 Z"/><path fill="black" d="M10 1.4 L15.4 4.4 L10 7.4 L4.6 4.4 Z"/><path fill="black" fill-opacity="0.75" d="M4.6 4.4 L10 7.4 L10 13.4 L4.6 10.4 Z"/><path fill="black" fill-opacity="0.55" d="M10 7.4 L15.4 4.4 L15.4 10.4 L10 13.4 Z"/><path fill="black" d="M19.55 13.71 L19.35 14.09 L19.07 14.46 L18.7 14.81 L18.26 15.15 L17.74 15.47 L17.15 15.77 L16.5 16.04 L15.79 16.29 L15.03 16.51 L14.23 16.69 L13.38 16.84 L12.51 16.96 L11.61 17.04 L10.7 17.09 L9.79 17.1 L8.87 17.07 L7.97 17.01 L7.08 16.91 L6.22 16.78 L5.4 16.61 L4.61 16.41 L3.87 16.18 L3.19 15.92 L2.57 15.64 L3.8 14.61 L4.31 14.78 L4.88 14.94 L5.5 15.08 L6.16 15.2 L6.85 15.3 L7.56 15.38 L8.3 15.44 L9.06 15.48 L9.82 15.5 L10.59 15.49 L11.35 15.47 L12.1 15.41 L12.83 15.34 L13.53 15.25 L14.2 15.14 L14.84 15.01 L15.43 14.86 L15.97 14.69 L16.46 14.51 L16.89 14.31 L17.26 14.11 L17.57 13.89 L17.81 13.66 L17.98 13.43 Z"/><path fill="black" d="M0.1 13.66 L5.69 13.99 L3.89 17.79 Z"/></svg>';
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Data URI for the menu icon, as add_menu_page() expects.
		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}

	/**
	 * Register Admin Menu and Submenus.
	 */
	public function pg360_menu() {
		add_menu_page(
			__( '360° Generator', 'pg-360-generator' ),
			__( '360° Generator', 'pg-360-generator' ),
			'upload_files',
			'pg360-gallery',
			array( $this, 'render_app' ),
			self::menu_icon(),
			25
		);

		add_submenu_page(
			'pg360-gallery',
			__( 'All 360° Views', 'pg-360-generator' ),
			__( 'All 360° Views', 'pg-360-generator' ),
			'upload_files',
			'pg360-gallery',
			array( $this, 'render_app' )
		);

		add_submenu_page(
			'pg360-gallery',
			__( 'Add New 360°', 'pg-360-generator' ),
			__( 'Add New', 'pg-360-generator' ),
			'upload_files',
			'pg360-new',
			array( $this, 'render_app' )
		);

		add_submenu_page(
			'pg360-gallery',
			__( '360° Settings', 'pg-360-generator' ),
			__( 'Settings', 'pg-360-generator' ),
			'manage_options',
			'pg360-settings',
			array( $this, 'render_app' )
		);

		add_submenu_page(
			'pg360-gallery',
			__( 'Help & System Info', 'pg-360-generator' ),
			__( 'Help', 'pg-360-generator' ),
			'upload_files',
			'pg360-help',
			array( $this, 'render_help_page' )
		);
	}

	/**
	 * Mount point for the admin app.
	 */
	public function render_app() {
		echo '<div class="wrap pg360-app-wrap">';
		if ( ! file_exists( PG360_PLUGIN_DIR . 'build/admin/index.asset.php' ) ) {
			echo '<div class="notice notice-error"><p>';
			esc_html_e( 'The 360° Generator admin app has not been built. Run "npm ci && npm run build" in the plugin folder, or install the plugin from WordPress.org.', 'pg-360-generator' );
			echo '</p></div>';
		} else {
			echo '<div id="pg360-admin-app"><p class="pg360-app-loading">' . esc_html__( 'Loading…', 'pg-360-generator' ) . '</p></div>';
			echo '<noscript><div class="notice notice-error"><p>' . esc_html__( '360° Generator needs JavaScript to edit projects.', 'pg-360-generator' ) . '</p></div></noscript>';
		}
		echo '</div>';
	}

	/**
	 * Render Help admin page.
	 */
	public function render_help_page() {
		require PG360_PLUGIN_DIR . 'admin/partials/pg360_help.php';
	}
}
