<?php
/**
 * Shortcodes and Classic Editor insertion button for PG 360° Generator.
 *
 * @since      1.0.0
 * @package    Pg360
 * @subpackage Pg360/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class pg360_gallery_shortcode_button {

	/**
	 * Register universal [pg360] shortcode and cached legacy [prodgraphy-*] shortcodes.
	 */
	public function register_shortcodes() {
		add_shortcode( 'pg360', array( $this, 'render_modern_shortcode' ) );

		$map = Pg360_DB::get_shortcode_map();
		foreach ( $map as $tag => $project_id ) {
			if ( ! shortcode_exists( $tag ) ) {
				add_shortcode( $tag, array( $this, 'render_legacy_shortcode' ) );
			}
		}
	}

	/**
	 * Render [pg360 id="123" name="..." width="100" autoplay="1"].
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_modern_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'       => 0,
				'name'     => '',
				'width'    => 0,
				'autoplay' => '',
				'align'    => '',
			),
			is_array( $atts ) ? $atts : array(),
			'pg360'
		);

		$project = null;
		if ( absint( $atts['id'] ) > 0 ) {
			$project = Pg360_DB::get_project( Pg360_DB::resolve_project_id( $atts['id'] ) );
		} elseif ( '' !== trim( (string) $atts['name'] ) ) {
			$project = Pg360_DB::get_project_by_identifier( $atts['name'] );
		}

		if ( ! $project ) {
			return '';
		}

		$render_atts = array(
			'width' => absint( $atts['width'] ),
			'align' => sanitize_html_class( (string) $atts['align'] ),
		);
		if ( '' !== $atts['autoplay'] ) {
			$render_atts['autoplay'] = filter_var( $atts['autoplay'], FILTER_VALIDATE_BOOLEAN );
		}

		return Pg360_Renderer::render( $project, $render_atts );
	}

	/**
	 * Render legacy [prodgraphy-ProjectName] shortcodes.
	 *
	 * @param array<string, mixed>|string $atts    Shortcode attributes.
	 * @param string|null                 $content Shortcode content.
	 * @param string                      $tag     Shortcode tag.
	 * @return string
	 */
	public function render_legacy_shortcode( $atts, $content = null, $tag = '' ) {
		$map = Pg360_DB::get_shortcode_map();
		if ( isset( $map[ $tag ] ) ) {
			$project = Pg360_DB::get_project( (int) $map[ $tag ] );
		} else {
			$project = Pg360_DB::get_project_by_identifier( $tag );
		}

		if ( ! $project ) {
			return '';
		}

		return Pg360_Renderer::render( $project );
	}

	/**
	 * Render "Add 360°" media button above Classic Editor.
	 */
	public function pg360_button() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		?>
		<button type="button" class="button pg360-classic-insert-btn" id="pg360-open-picker">
			<span class="dashicons dashicons-images-alt2" style="vertical-align:text-top;margin-right:4px;"></span>
			<?php esc_html_e( 'Add 360°', 'pg-360-generator' ); ?>
		</button>
		<?php
	}

	/**
	 * Enqueue lightweight Classic Editor picker script when media buttons load.
	 */
	public function pg360_enqueue_shortcode_scripts() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		wp_enqueue_style(
			'pg360-shortcode-picker',
			PG360_PLUGIN_URL . 'admin/css/pg360_shortcode.css',
			array(),
			PG360_VERSION
		);

		wp_enqueue_script(
			'pg360-shortcode-picker',
			PG360_PLUGIN_URL . 'admin/js/pg360_shortcode.js',
			array( 'wp-api-fetch' ),
			PG360_VERSION,
			true
		);

		wp_localize_script(
			'pg360-shortcode-picker',
			'pg360PickerData',
			array(
				'title'      => __( 'Insert 360° View', 'pg-360-generator' ),
				'insertText' => __( 'Insert Selected', 'pg-360-generator' ),
				'cancelText' => __( 'Cancel', 'pg-360-generator' ),
				'emptyText'  => __( 'No 360° projects found. Create one in 360° Generator → Add New.', 'pg-360-generator' ),
			)
		);
	}
}
