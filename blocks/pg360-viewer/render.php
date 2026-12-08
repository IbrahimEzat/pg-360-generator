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

// Accepts v4 project IDs and 3.x IDs saved in older blocks.
$pg360_project_id = isset( $attributes['projectId'] ) ? Pg360_DB::resolve_project_id( $attributes['projectId'] ) : 0;
if ( 0 === $pg360_project_id ) {
	return '';
}

$pg360_atts = array(
	'width' => isset( $attributes['width'] ) ? absint( $attributes['width'] ) : 100,
	'align' => isset( $attributes['align'] ) ? sanitize_html_class( (string) $attributes['align'] ) : '',
);

// Autoplay follows the project's own speed setting unless the block overrides it.
// Blocks saved by 3.0.0 only stored `autoplay` when it was switched off.
$pg360_autoplay_mode = isset( $attributes['autoplayMode'] ) ? (string) $attributes['autoplayMode'] : 'project';
if ( 'on' === $pg360_autoplay_mode ) {
	$pg360_atts['autoplay'] = true;
} elseif ( 'off' === $pg360_autoplay_mode || ( isset( $attributes['autoplay'] ) && false === $attributes['autoplay'] ) ) {
	$pg360_atts['autoplay'] = false;
}

echo Pg360_Renderer::render( $pg360_project_id, $pg360_atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
