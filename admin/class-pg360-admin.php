<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @since      1.0.0
 * @package    Pg360
 * @subpackage Pg360/admin
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Pg360_Admin {

	/**
	 * Plugin slug.
	 *
	 * @var string
	 */
	private $pg360_generator;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	private $pg360_version;

	/**
	 * Initialize class properties.
	 *
	 * @param string $pg360_generator Plugin slug.
	 * @param string $pg360_version   Plugin version.
	 */
	public function __construct( $pg360_generator, $pg360_version ) {
		$this->pg360_generator = $pg360_generator;
		$this->pg360_version   = $pg360_version;
	}

	/**
	 * Check if current admin screen belongs to PG 360° Generator.
	 *
	 * @param string $hook_suffix Current admin hook suffix.
	 * @return string Page key or empty string.
	 */
	private function get_current_pg360_page( $hook_suffix ) {
		$pages = array(
			'pg360-new',
			'pg360-gallery',
			'pg360-settings',
			'pg360-help',
		);
		foreach ( $pages as $slug ) {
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
		$page = $this->get_current_pg360_page( $hook_suffix );
		if ( '' === $page ) {
			return;
		}

		wp_enqueue_style(
			'pg360-admin',
			PG360_PLUGIN_URL . 'admin/css/pg360-admin.css',
			array(),
			$this->pg360_version
		);

		if ( 'pg360-gallery' === $page ) {
			wp_enqueue_style(
				'pg360-public',
				PG360_PLUGIN_URL . 'public/css/pg360-public.css',
				array(),
				$this->pg360_version
			);
		}

		if ( 'pg360-settings' === $page ) {
			wp_enqueue_style( 'wp-color-picker' );
		}
	}

	/**
	 * Register admin JavaScript files.
	 *
	 * @param string $hook_suffix Admin page hook suffix.
	 */
	public function pg360_enqueue_scripts( $hook_suffix ) {
		$page = $this->get_current_pg360_page( $hook_suffix );
		if ( '' === $page ) {
			return;
		}

		if ( 'pg360-new' === $page ) {
			wp_enqueue_media();
			wp_enqueue_script(
				'pg360-handle-media',
				PG360_PLUGIN_URL . 'admin/js/pg360_handle_media.js',
				array( 'wp-api-fetch' ),
				$this->pg360_version,
				true
			);
			wp_localize_script(
				'pg360-handle-media',
				'pg360AdminConfig',
				array(
					'galleryUrl'   => admin_url( 'admin.php?page=pg360-gallery' ),
					'defaultName'  => Pg360_DB::get_option( 'pg360_project_name' ),
					'defaultLayer' => (int) Pg360_DB::get_option( 'pg360_no_of_vertical_layer' ),
					'restNonce'    => wp_create_nonce( 'wp_rest' ),
					'restBase'     => esc_url_raw( rest_url( 'pg360/v1' ) ),
				)
			);
		}

		if ( 'pg360-gallery' === $page ) {
			wp_enqueue_media();
			wp_enqueue_script(
				'pg360-viewer',
				PG360_PLUGIN_URL . 'public/js/pg360-viewer.js',
				array(),
				$this->pg360_version,
				true
			);
			wp_enqueue_script(
				'pg360-gallery',
				PG360_PLUGIN_URL . 'admin/js/pg360_gallery.js',
				array( 'wp-api-fetch', 'pg360-viewer' ),
				$this->pg360_version,
				true
			);
			wp_localize_script(
				'pg360-gallery',
				'pg360GalleryData',
				array(
					'restNonce' => wp_create_nonce( 'wp_rest' ),
					'restBase'  => esc_url_raw( rest_url( 'pg360/v1' ) ),
					'newUrl'    => admin_url( 'admin.php?page=pg360-new' ),
				)
			);
		}

		if ( 'pg360-settings' === $page ) {
			wp_enqueue_script(
				'pg360-setting',
				PG360_PLUGIN_URL . 'admin/js/pg360_setting.js',
				array( 'jquery', 'wp-color-picker', 'wp-api-fetch' ),
				$this->pg360_version,
				true
			);
		}
	}

	/**
	 * Register Admin Menu and Submenus.
	 */
	public function pg360_menu() {
		$icon_url = PG360_PLUGIN_URL . 'images/PG20.png';

		add_menu_page(
			__( '360° Generator', 'pg360' ),
			__( '360° Generator', 'pg360' ),
			'upload_files',
			'pg360-gallery',
			array( $this, 'render_gallery_page' ),
			$icon_url,
			25
		);

		add_submenu_page(
			'pg360-gallery',
			__( '360° Gallery', 'pg360' ),
			__( '360° Gallery', 'pg360' ),
			'upload_files',
			'pg360-gallery',
			array( $this, 'render_gallery_page' )
		);

		add_submenu_page(
			'pg360-gallery',
			__( 'Add New 360°', 'pg360' ),
			__( 'Add New 360°', 'pg360' ),
			'upload_files',
			'pg360-new',
			array( $this, 'render_new_page' )
		);

		add_submenu_page(
			'pg360-gallery',
			__( '360° Settings', 'pg360' ),
			__( 'Settings', 'pg360' ),
			'manage_options',
			'pg360-settings',
			array( $this, 'render_settings_page' )
		);

		add_submenu_page(
			'pg360-gallery',
			__( 'Help & System Info', 'pg360' ),
			__( 'Help / Docs', 'pg360' ),
			'upload_files',
			'pg360-help',
			array( $this, 'render_help_page' )
		);
	}

	/**
	 * Render Gallery admin page.
	 */
	public function render_gallery_page() {
		require PG360_PLUGIN_DIR . 'admin/partials/pg360_gallery.php';
	}

	/**
	 * Render Add New admin page.
	 */
	public function render_new_page() {
		require PG360_PLUGIN_DIR . 'admin/partials/pg360_new.php';
	}

	/**
	 * Render Settings admin page.
	 */
	public function render_settings_page() {
		require PG360_PLUGIN_DIR . 'admin/partials/pg360_setting.php';
	}

	/**
	 * Render Help admin page.
	 */
	public function render_help_page() {
		require PG360_PLUGIN_DIR . 'admin/partials/pg360_help.php';
	}

	/**
	 * Register Settings API groups, sections, and sanitized fields.
	 */
	public function pg360_main_setting() {
		$defaults_group  = 'pg360_default_settings';
		$view_group      = 'pg360_view_settings';
		$ann_group       = 'pg360_ann_settings';
		$commerce_group  = 'pg360_commerce_settings';

		// Tab 1: Default Project Options.
		$this->register_option( $defaults_group, 'pg360_project_name', array( $this, 'sanitize_name' ) );
		$this->register_option( $defaults_group, 'pg360_image_width', array( $this, 'sanitize_percent' ) );
		$this->register_option( $defaults_group, 'pg360_image_height', array( $this, 'sanitize_percent' ) );
		$this->register_option( $defaults_group, 'pg360_rotation_speed', array( $this, 'sanitize_speed' ) );
		$this->register_option( $defaults_group, 'pg360_loadingbar_width', array( $this, 'sanitize_preloader' ) );
		$this->register_option( $defaults_group, 'pg360_no_of_vertical_layer', array( $this, 'sanitize_layers' ) );
		$this->register_option( $defaults_group, 'pg360_type360', array( $this, 'sanitize_loop_type' ) );
		$this->register_option( $defaults_group, 'pg360_interactive', array( $this, 'sanitize_checkbox' ) );
		$this->register_option( $defaults_group, 'pg360_responsive', array( $this, 'sanitize_checkbox' ) );
		$this->register_option( $defaults_group, 'pg360_click_free', array( $this, 'sanitize_checkbox' ) );
		$this->register_option( $defaults_group, 'pg360_control_button', array( $this, 'sanitize_checkbox' ) );
		$this->register_option( $defaults_group, 'pg360_inverse', array( $this, 'sanitize_checkbox' ) );
		$this->register_option( $defaults_group, 'pg360_shy', array( $this, 'sanitize_checkbox' ) );
		$this->register_option( $defaults_group, 'pg360_wheelable', array( $this, 'sanitize_checkbox' ) );
		$this->register_option( $defaults_group, 'pg360_enable_zoom', array( $this, 'sanitize_checkbox' ) );
		$this->register_option( $defaults_group, 'pg360_DRC', array( $this, 'sanitize_checkbox' ) );
		$this->register_option( $defaults_group, 'pg360_display_mouse_hint', array( $this, 'sanitize_checkbox' ) );
		$this->register_option( $defaults_group, 'pg360_mouse_hint', 'sanitize_text_field' );
		$this->register_option( $defaults_group, 'pg360_display_360Hint', array( $this, 'sanitize_checkbox' ) );
		$this->register_option( $defaults_group, 'pg360_360Hint', 'sanitize_text_field' );

		// Tab 2: View & Watermark Options.
		$this->register_option( $view_group, 'pg360_watermark_chkbox', array( $this, 'sanitize_checkbox' ) );
		$this->register_option( $view_group, 'pg360_watermark', 'sanitize_text_field' );
		$this->register_option( $view_group, 'pg360_watermark_color', 'sanitize_hex_color' );
		$this->register_option( $view_group, 'pg360_watermark_size', array( $this, 'sanitize_percent' ) );
		$this->register_option( $view_group, 'pg360_watermark_position', array( $this, 'sanitize_wm_position' ) );
		$this->register_option( $view_group, 'pg360_watermark_opacity', array( $this, 'sanitize_opacity' ) );
		$this->register_option( $view_group, 'pg360_watermark_angle', array( $this, 'sanitize_angle' ) );
		$this->register_option( $view_group, 'pg360_ctl_btn_color', 'sanitize_hex_color' );
		$this->register_option( $view_group, 'pg360_ctl_background_color', 'sanitize_hex_color' );
		$this->register_option( $view_group, 'pg360_preloader_color', 'sanitize_hex_color' );
		$this->register_option( $view_group, 'pg360_360Hint_color', 'sanitize_hex_color' );
		$this->register_option( $view_group, 'pg360_360Hint_background_color', 'sanitize_hex_color' );

		// Tab 3: HotSpot Options.
		$this->register_option( $ann_group, 'pg360_annotation_view', array( $this, 'sanitize_checkbox' ) );
		$this->register_option( $ann_group, 'pg360_annotation_display', array( $this, 'sanitize_checkbox' ) );
		$this->register_option( $ann_group, 'pg360_annotation_icon_color', 'sanitize_hex_color' );
		$this->register_option( $ann_group, 'pg360_annotation_title_size', 'absint' );
		$this->register_option( $ann_group, 'pg360_annotation_title_color', 'sanitize_hex_color' );
		$this->register_option( $ann_group, 'pg360_annotation_text_size', 'absint' );
		$this->register_option( $ann_group, 'pg360_annotation_text_color', 'sanitize_hex_color' );
		$this->register_option( $ann_group, 'pg360_annotation_background_color', 'sanitize_hex_color' );

		// Tab 4: E-Commerce & Data Options.
		$this->register_option( $commerce_group, 'pg360_sale_align', array( $this, 'sanitize_sale_align' ) );
		$this->register_option( $commerce_group, 'pg360_sale_color', 'sanitize_hex_color' );
		$this->register_option( $commerce_group, 'pg360_delete_data_on_uninstall', array( $this, 'sanitize_checkbox' ) );
	}

	/**
	 * Helper to register a setting with sanitization callback.
	 *
	 * @param string          $group    Option group.
	 * @param string          $name     Option name.
	 * @param callable|string $callback Sanitization callback.
	 */
	private function register_option( $group, $name, $callback ) {
		register_setting(
			$group,
			$name,
			array(
				'sanitize_callback' => $callback,
			)
		);
	}

	public function sanitize_name( $val ) {
		return Pg360_DB::sanitize_project_name( $val );
	}

	public function sanitize_percent( $val ) {
		return Pg360_DB::clamp_int( $val, 10, 100 );
	}

	public function sanitize_speed( $val ) {
		return Pg360_DB::clamp_int( $val, 0, 100 );
	}

	public function sanitize_preloader( $val ) {
		return Pg360_DB::clamp_int( $val, 1, 10 );
	}

	public function sanitize_layers( $val ) {
		return Pg360_DB::clamp_int( $val, 1, 20 );
	}

	public function sanitize_loop_type( $val ) {
		return 'non-loop' === $val ? 'non-loop' : 'loops';
	}

	public function sanitize_checkbox( $val ) {
		return ! empty( $val ) ? '1' : '0';
	}

	public function sanitize_wm_position( $val ) {
		return in_array( $val, array( 'top', 'center', 'bottom' ), true ) ? $val : 'center';
	}

	public function sanitize_opacity( $val ) {
		return max( 0.05, min( 1.0, floatval( $val ) ) );
	}

	public function sanitize_angle( $val ) {
		return max( -180, min( 180, intval( $val ) ) );
	}

	public function sanitize_sale_align( $val ) {
		return 'right' === $val ? 'right' : 'left';
	}
}
