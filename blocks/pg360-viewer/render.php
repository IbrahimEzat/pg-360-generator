<?php
/**
 * Server-side render callback for the 360° Generator Gutenberg block.
 *
 * @package Pg360
 * @since   3.0.0
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$pg360_project_id = isset( $attributes['projectId'] ) ? absint( $attributes['projectId'] ) : 0;
if ( 0 === $pg360_project_id ) {
	return '';
}

$pg360_atts = array(
	'width'    => isset( $attributes['width'] ) ? absint( $attributes['width'] ) : 100,
	'autoplay' => isset( $attributes['autoplay'] ) ? (bool) $attributes['autoplay'] : true,
	'align'    => isset( $attributes['align'] ) ? sanitize_html_class( (string) $attributes['align'] ) : '',
);

echo Pg360_Renderer::render( $pg360_project_id, $pg360_atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
