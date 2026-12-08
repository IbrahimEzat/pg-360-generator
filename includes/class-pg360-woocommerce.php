<?php
/**
 * WooCommerce integration: show a 360° view in the product gallery.
 *
 * Loaded only when WooCommerce is active. A product gets a 360° view from the
 * "360° view" box on its edit screen; products without one are untouched.
 *
 * @package Pg360
 * @since   4.0.0
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * WooCommerce module.
 */
class Pg360_WooCommerce {

	/** Product meta: attached project ID. */
	const META_PROJECT = '_pg360_project_id';

	/** Product meta: how the view is shown (gallery|button). */
	const META_DISPLAY = '_pg360_display';

	/** Allowed display modes. */
	const DISPLAYS = array( 'gallery', 'button' );

	/**
	 * Products whose gallery already holds the 360° view on this request.
	 *
	 * @var array<int, bool>
	 */
	private static $rendered = array();

	/**
	 * Declare compatibility with WooCommerce features.
	 *
	 * Runs on `before_woocommerce_init`. The plugin stores nothing on orders
	 * and does not touch the cart or checkout.
	 */
	public static function declare_compatibility() {
		if ( ! class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			return;
		}
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', PG360_PLUGIN_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', PG360_PLUGIN_FILE, true );
	}

	/**
	 * Hook the module in when WooCommerce is active.
	 */
	public static function init() {
		/**
		 * Whether the WooCommerce integration runs.
		 *
		 * @since 4.0.0
		 *
		 * @param bool $enabled Default true when WooCommerce is active.
		 */
		if ( ! class_exists( 'WooCommerce' ) || ! apply_filters( 'pg360_woocommerce_enabled', true ) ) {
			return;
		}

		add_action( 'init', array( __CLASS__, 'register_meta' ) );
		add_action( 'add_meta_boxes_product', array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post_product', array( __CLASS__, 'save_meta_box' ) );

		add_filter( 'woocommerce_single_product_image_thumbnail_html', array( __CLASS__, 'gallery_slide' ), 10, 2 );
		add_action( 'woocommerce_product_thumbnails', array( __CLASS__, 'gallery_button' ), 99 );
		add_filter( 'woocommerce_single_product_carousel_options', array( __CLASS__, 'carousel_options' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Expose the product meta to the REST API (and the product block editor).
	 */
	public static function register_meta() {
		$auth = static function ( $allowed, $meta_key, $post_id ) {
			return current_user_can( 'edit_post', $post_id );
		};
		register_post_meta(
			'product',
			self::META_PROJECT,
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => 0,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => $auth,
			)
		);
		register_post_meta(
			'product',
			self::META_DISPLAY,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => 'gallery',
				'show_in_rest'      => array(
					'schema' => array( 'enum' => self::DISPLAYS ),
				),
				'sanitize_callback' => array( __CLASS__, 'sanitize_display' ),
				'auth_callback'     => $auth,
			)
		);
	}

	/**
	 * Sanitize a display mode.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function sanitize_display( $value ) {
		return in_array( $value, self::DISPLAYS, true ) ? (string) $value : 'gallery';
	}

	/**
	 * The project attached to a product, if it still exists.
	 *
	 * @param int $product_id Product ID.
	 * @return int Project ID or 0.
	 */
	public static function product_project( $product_id ) {
		$project_id = absint( get_post_meta( $product_id, self::META_PROJECT, true ) );
		if ( ! $project_id || ! Pg360_DB::is_project( $project_id ) || 'publish' !== get_post_status( $project_id ) ) {
			return 0;
		}
		return $project_id;
	}

	/**
	 * How a product shows its 360° view.
	 *
	 * @param int $product_id Product ID.
	 * @return string gallery|button
	 */
	public static function product_display( $product_id ) {
		return self::sanitize_display( get_post_meta( $product_id, self::META_DISPLAY, true ) );
	}

	/**
	 * Add the "360° view" box to the product edit screen.
	 */
	public static function add_meta_box() {
		add_meta_box(
			'pg360-product-view',
			__( '360° view', 'pg-360-generator' ),
			array( __CLASS__, 'render_meta_box' ),
			'product',
			'side',
			'default'
		);
	}

	/**
	 * Render the product box.
	 *
	 * @param WP_Post $post Product.
	 */
	public static function render_meta_box( $post ) {
		$current  = absint( get_post_meta( $post->ID, self::META_PROJECT, true ) );
		$display  = self::product_display( $post->ID );
		$projects = Pg360_DB::get_all_projects();

		wp_nonce_field( 'pg360_product_view', 'pg360_product_view_nonce' );
		?>
		<p>
			<label for="pg360-product-project"><?php esc_html_e( '360° view to show', 'pg-360-generator' ); ?></label>
			<select id="pg360-product-project" name="pg360_project_id" class="widefat">
				<option value="0"><?php esc_html_e( '— None —', 'pg-360-generator' ); ?></option>
				<?php foreach ( $projects as $project ) : ?>
					<option value="<?php echo esc_attr( (string) $project['ID'] ); ?>" <?php selected( $current, (int) $project['ID'] ); ?>>
						<?php echo esc_html( '' !== $project['ProjectName'] ? $project['ProjectName'] : '#' . $project['ID'] ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>
		<fieldset>
			<legend class="screen-reader-text"><?php esc_html_e( 'Where to show it', 'pg-360-generator' ); ?></legend>
			<p>
				<label>
					<input type="radio" name="pg360_display" value="gallery" <?php checked( 'gallery', $display ); ?> />
					<?php esc_html_e( 'First image of the product gallery', 'pg-360-generator' ); ?>
				</label><br />
				<label>
					<input type="radio" name="pg360_display" value="button" <?php checked( 'button', $display ); ?> />
					<?php esc_html_e( '“360°” button that opens it in a lightbox', 'pg-360-generator' ); ?>
				</label>
			</p>
		</fieldset>
		<p class="description">
			<?php
			if ( current_user_can( 'upload_files' ) ) {
				printf(
					/* translators: %s: link to the 360° editor. */
					esc_html__( 'Create views in %s.', 'pg-360-generator' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=pg360-new' ) ) . '">' . esc_html__( '360° Generator', 'pg-360-generator' ) . '</a>'
				);
			}
			?>
		</p>
		<?php
	}

	/**
	 * Save the product box.
	 *
	 * @param int $post_id Product ID.
	 */
	public static function save_meta_box( $post_id ) {
		if ( ! isset( $_POST['pg360_product_view_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['pg360_product_view_nonce'] ) ), 'pg360_product_view' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$project_id = isset( $_POST['pg360_project_id'] ) ? absint( wp_unslash( $_POST['pg360_project_id'] ) ) : 0;
		if ( $project_id && ! Pg360_DB::is_project( $project_id ) ) {
			$project_id = 0;
		}
		$display = isset( $_POST['pg360_display'] ) ? self::sanitize_display( sanitize_key( wp_unslash( $_POST['pg360_display'] ) ) ) : 'gallery';

		if ( $project_id ) {
			update_post_meta( $post_id, self::META_PROJECT, $project_id );
			update_post_meta( $post_id, self::META_DISPLAY, $display );
		} else {
			delete_post_meta( $post_id, self::META_PROJECT );
			delete_post_meta( $post_id, self::META_DISPLAY );
		}
	}

	/**
	 * The current single product's ID, if it has a 360° view in a given display mode.
	 *
	 * @param string $display gallery|button.
	 * @return int Project ID or 0.
	 */
	private static function current_project( $display ) {
		global $product;
		if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
			return 0;
		}
		$product_id = (int) $product->get_id();
		if ( self::product_display( $product_id ) !== $display ) {
			return 0;
		}
		return self::product_project( $product_id );
	}

	/**
	 * Gallery mode: put the 360° view in front of the product's first image.
	 *
	 * @param string $html          Image HTML.
	 * @param int    $attachment_id Image ID.
	 * @return string
	 */
	public static function gallery_slide( $html, $attachment_id = 0 ) {
		global $product;
		$project_id = self::current_project( 'gallery' );
		if ( ! $project_id ) {
			return $html;
		}
		$product_id = (int) $product->get_id();
		if ( ! empty( self::$rendered[ $product_id ] ) ) {
			return $html;
		}
		$viewer = Pg360_Renderer::render( $project_id, array( 'width' => 100 ) );
		if ( '' === $viewer ) {
			return $html;
		}
		self::$rendered[ $product_id ] = true;
		self::enqueue();

		$project = Pg360_DB::get_project( $project_id );
		$thumb   = $project && '' !== $project['Thumbnail'] ? $project['Thumbnail'] : '';

		$slide = sprintf(
			'<div class="woocommerce-product-gallery__image pg360-wc-slide" data-thumb="%1$s" data-thumb-alt="%2$s" data-pg360-label="%3$s">%4$s</div>',
			esc_url( $thumb ),
			esc_attr__( '360° view', 'pg-360-generator' ),
			esc_attr__( '360°', 'pg-360-generator' ),
			$viewer
		);

		return $slide . $html;
	}

	/**
	 * Button mode: a "360°" button over the gallery that opens a lightbox.
	 */
	public static function gallery_button() {
		$project_id = self::current_project( 'button' );
		if ( ! $project_id ) {
			return;
		}
		$viewer = Pg360_Renderer::render( $project_id, array( 'width' => 100 ) );
		if ( '' === $viewer ) {
			return;
		}
		self::enqueue();
		$dialog_id = 'pg360-wc-dialog-' . $project_id;
		?>
		<button type="button" class="pg360-wc-open" aria-haspopup="dialog" aria-controls="<?php echo esc_attr( $dialog_id ); ?>" hidden>
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8" /><path d="M21 3v5h-5" /></svg>
			<span><?php esc_html_e( '360° view', 'pg-360-generator' ); ?></span>
		</button>
		<dialog id="<?php echo esc_attr( $dialog_id ); ?>" class="pg360-wc-dialog" aria-label="<?php esc_attr_e( '360° view', 'pg-360-generator' ); ?>">
			<button type="button" class="pg360-wc-close" aria-label="<?php esc_attr_e( 'Close', 'pg-360-generator' ); ?>">&times;</button>
			<template class="pg360-wc-template"><?php echo $viewer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer. ?></template>
			<div class="pg360-wc-body"></div>
		</dialog>
		<?php
	}

	/**
	 * Swiping the gallery would fight with dragging the 360° view.
	 *
	 * @param array<string, mixed> $options Flexslider options.
	 * @return array<string, mixed>
	 */
	public static function carousel_options( $options ) {
		global $product;
		if ( is_object( $product ) && method_exists( $product, 'get_id' ) && self::current_project( 'gallery' ) ) {
			$options['touch'] = false;
		}
		return $options;
	}

	/**
	 * Register the integration script.
	 */
	public static function register_assets() {
		wp_register_script(
			'pg360-woocommerce',
			PG360_PLUGIN_URL . 'public/js/pg360-woocommerce.js',
			array( 'pg360-viewer' ),
			PG360_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Enqueue the integration assets.
	 */
	private static function enqueue() {
		wp_enqueue_style( 'pg360-public' );
		wp_enqueue_script( 'pg360-woocommerce' );
	}
}
