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
	 * Filters whose content may hold legacy `[prodgraphy-*]` shortcodes.
	 *
	 * @var string[]
	 */
	const LEGACY_CONTENT_FILTERS = array( 'the_content', 'widget_text_content', 'widget_block_content', 'woocommerce_short_description' );

	/**
	 * Register the [pg360] shortcode.
	 *
	 * Legacy `[prodgraphy-*]` tags from 2.x/3.x are not registered up front
	 * (that cost one shortcode per project on every request). They are
	 * registered on demand, just before content that uses them is parsed.
	 */
	public function register_shortcodes() {
		add_shortcode( 'pg360', array( $this, 'render_modern_shortcode' ) );

		foreach ( self::LEGACY_CONTENT_FILTERS as $filter ) {
			// Before do_shortcode() (priority 11) and do_blocks() (priority 9).
			add_filter( $filter, array( $this, 'prepare_legacy_shortcodes' ), 8 );
		}
		add_filter( 'pg360_prepare_legacy_shortcodes', array( $this, 'prepare_legacy_shortcodes' ) );
	}

	/**
	 * Register the legacy shortcode tags that appear in a piece of content.
	 *
	 * Also usable by themes before calling do_shortcode() on custom fields:
	 * `apply_filters( 'pg360_prepare_legacy_shortcodes', $text )`.
	 *
	 * @since 4.0.0
	 *
	 * @param mixed $content Content.
	 * @return mixed The content, unchanged.
	 */
	public function prepare_legacy_shortcodes( $content ) {
		if ( ! is_string( $content ) ) {
			return $content;
		}
		foreach ( self::find_legacy_tags( $content ) as $tag ) {
			if ( ! shortcode_exists( $tag ) ) {
				add_shortcode( $tag, array( $this, 'render_legacy_shortcode' ) );
			}
		}
		return $content;
	}

	/**
	 * Legacy shortcode tags used in some content that map to a project.
	 *
	 * @since 4.0.0
	 *
	 * @param string $content Content.
	 * @return string[]
	 */
	public static function find_legacy_tags( $content ) {
		if ( false === strpos( $content, '[' ) ) {
			return array();
		}
		$map = Pg360_DB::get_shortcode_map();
		if ( empty( $map ) ) {
			return array();
		}
		// Same characters as core's shortcode tag pattern.
		if ( ! preg_match_all( '/\[([^<>&\/\[\]\x00-\x20=]+)/', $content, $matches ) ) {
			return array();
		}
		return array_values( array_unique( array_intersect( $matches[1], array_keys( $map ) ) ) );
	}

	/**
	 * Render [pg360 id="123" name="..." width="100" autoplay="1" ratio="16/9"].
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
				'ratio'    => '',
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
			'ratio' => (string) $atts['ratio'],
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
