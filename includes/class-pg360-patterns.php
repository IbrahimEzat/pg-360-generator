<?php
/**
 * Block patterns that use the 360° View block.
 *
 * @package Pg360
 * @since   4.0.0
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Pattern registration.
 */
class Pg360_Patterns {

	/** Pattern category slug. */
	const CATEGORY = 'pg360';

	/**
	 * Register the category and patterns.
	 */
	public static function register() {
		if ( ! function_exists( 'register_block_pattern' ) || ! WP_Block_Type_Registry::get_instance()->is_registered( 'pg360/viewer' ) ) {
			return;
		}

		register_block_pattern_category(
			self::CATEGORY,
			array(
				'label'       => __( '360° views', 'pg-360-generator' ),
				'description' => __( 'Layouts built around an interactive 360° view.', 'pg-360-generator' ),
			)
		);

		register_block_pattern(
			'pg360/product-showcase',
			array(
				'title'         => __( 'Product showcase with 360° spin', 'pg-360-generator' ),
				'description'   => __( 'A 360° product spin next to a heading, a short description, feature list, and a button.', 'pg-360-generator' ),
				'categories'    => array( self::CATEGORY, 'featured' ),
				'keywords'      => array( '360', 'product', 'spin', 'showcase' ),
				'blockTypes'    => array( 'pg360/viewer' ),
				'viewportWidth' => 1200,
				'content'       => self::product_showcase(),
			)
		);

		register_block_pattern(
			'pg360/virtual-tour',
			array(
				'title'         => __( 'Virtual tour section', 'pg-360-generator' ),
				'description'   => __( 'A full-width 360° panorama with a heading and a short introduction.', 'pg-360-generator' ),
				'categories'    => array( self::CATEGORY, 'featured' ),
				'keywords'      => array( '360', 'panorama', 'tour', 'room' ),
				'blockTypes'    => array( 'pg360/viewer' ),
				'viewportWidth' => 1400,
				'content'       => self::virtual_tour(),
			)
		);
	}

	/**
	 * "Product showcase with 360° spin" markup.
	 *
	 * @return string
	 */
	private static function product_showcase() {
		$heading     = esc_html__( 'See every angle', 'pg-360-generator' );
		$text        = esc_html__( 'Drag the product to turn it. Zoom in to see the details up close.', 'pg-360-generator' );
		$feature_one = esc_html__( 'Hand-finished materials', 'pg-360-generator' );
		$feature_two = esc_html__( 'Free shipping and returns', 'pg-360-generator' );
		$feature_thr = esc_html__( 'Two-year warranty', 'pg-360-generator' );
		$button      = esc_html__( 'Shop now', 'pg-360-generator' );

		return implode(
			"\n",
			array(
				'<!-- wp:group {"align":"wide","layout":{"type":"constrained"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}}} -->',
				'<div class="wp-block-group alignwide" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">',
				'<!-- wp:columns {"verticalAlignment":"center","align":"wide"} -->',
				'<div class="wp-block-columns alignwide are-vertically-aligned-center">',
				'<!-- wp:column {"verticalAlignment":"center","width":"58%"} -->',
				'<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:58%">',
				'<!-- wp:pg360/viewer {"variation":"spin"} /-->',
				'</div>',
				'<!-- /wp:column -->',
				'<!-- wp:column {"verticalAlignment":"center","width":"42%"} -->',
				'<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:42%">',
				'<!-- wp:heading -->',
				'<h2 class="wp-block-heading">' . $heading . '</h2>',
				'<!-- /wp:heading -->',
				'<!-- wp:paragraph -->',
				'<p>' . $text . '</p>',
				'<!-- /wp:paragraph -->',
				'<!-- wp:list -->',
				'<ul class="wp-block-list">',
				'<!-- wp:list-item -->',
				'<li>' . $feature_one . '</li>',
				'<!-- /wp:list-item -->',
				'<!-- wp:list-item -->',
				'<li>' . $feature_two . '</li>',
				'<!-- /wp:list-item -->',
				'<!-- wp:list-item -->',
				'<li>' . $feature_thr . '</li>',
				'<!-- /wp:list-item -->',
				'</ul>',
				'<!-- /wp:list -->',
				'<!-- wp:buttons -->',
				'<div class="wp-block-buttons">',
				'<!-- wp:button -->',
				'<div class="wp-block-button"><a class="wp-block-button__link wp-element-button">' . $button . '</a></div>',
				'<!-- /wp:button -->',
				'</div>',
				'<!-- /wp:buttons -->',
				'</div>',
				'<!-- /wp:column -->',
				'</div>',
				'<!-- /wp:columns -->',
				'</div>',
				'<!-- /wp:group -->',
			)
		);
	}

	/**
	 * "Virtual tour section" markup.
	 *
	 * @return string
	 */
	private static function virtual_tour() {
		$heading = esc_html__( 'Take the virtual tour', 'pg-360-generator' );
		$text    = esc_html__( 'Drag to look around. Use the full-screen button for the best view.', 'pg-360-generator' );

		return implode(
			"\n",
			array(
				'<!-- wp:group {"align":"full","layout":{"type":"constrained"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}}} -->',
				'<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">',
				'<!-- wp:heading {"textAlign":"center"} -->',
				'<h2 class="wp-block-heading has-text-align-center">' . $heading . '</h2>',
				'<!-- /wp:heading -->',
				'<!-- wp:paragraph {"align":"center"} -->',
				'<p class="has-text-align-center">' . $text . '</p>',
				'<!-- /wp:paragraph -->',
				'<!-- wp:pg360/viewer {"variation":"panorama","aspectRatio":"21/9","align":"wide"} /-->',
				'</div>',
				'<!-- /wp:group -->',
			)
		);
	}
}
