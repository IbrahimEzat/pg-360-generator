<?php
/**
 * The public-facing functionality of the plugin.
 *
 * @since      1.0.0
 * @package    Pg360
 * @subpackage Pg360/public
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Pg360_Public {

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
	private $pg360_generator_version;

	/**
	 * Initialize class properties.
	 *
	 * @param string $pg360_generator         Plugin slug.
	 * @param string $pg360_generator_version Plugin version.
	 */
	public function __construct( $pg360_generator, $pg360_generator_version ) {
		$this->pg360_generator         = $pg360_generator;
		$this->pg360_generator_version = $pg360_generator_version;
	}

	/**
	 * Register public styles and scripts (enqueued conditionally when a viewer is rendered).
	 *
	 * @since 3.0.0
	 */
	public function pg360_register_assets() {
		wp_register_style(
			'pg360-public',
			PG360_PLUGIN_URL . 'public/css/pg360-public.css',
			array(),
			$this->pg360_generator_version,
			'all'
		);

		wp_register_script(
			'pg360-viewer',
			PG360_PLUGIN_URL . 'public/js/pg360-viewer.js',
			array(),
			$this->pg360_generator_version,
			true
		);
	}
}
