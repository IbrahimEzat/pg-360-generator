<?php
/**
 * Admin View: Help, Shortcodes & System Diagnostics.
 *
 * @since      3.0.0
 * @package    Pg360
 * @subpackage Pg360/admin/partials
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

global $wp_version, $wpdb;
$tables = Pg360_DB::tables();
?>
<div class="wrap pg360-admin-wrap">
	<div class="pg360-page-header">
		<div>
			<h1><?php esc_html_e( 'Help, Shortcodes & System Status', 'pg360' ); ?></h1>
			<p class="pg360-subtitle"><?php esc_html_e( 'Quick guide to creating and embedding interactive 360°, 3D, and Panorama views in modern WordPress.', 'pg360' ); ?></p>
		</div>
	</div>

	<div class="pg360-creator-grid">
		<div class="pg360-card">
			<h2><?php esc_html_e( 'Quick Start Guide', 'pg360' ); ?></h2>
			<ol class="pg360-help-list">
				<li><strong><?php esc_html_e( 'Create a Project:', 'pg360' ); ?></strong> <?php esc_html_e( 'Go to 360° Generator → Add New 360°, drag and drop your image sequence (or choose from the Media Library), and use "Sort A→Z" to order frames.', 'pg360' ); ?></li>
				<li><strong><?php esc_html_e( 'Customize & Add HotSpots:', 'pg360' ); ?></strong> <?php esc_html_e( 'In 360° Gallery, click Edit Options for speed, filters, watermarks, or sale badges, and click HotSpots to pin clickable markers on any frame.', 'pg360' ); ?></li>
				<li><strong><?php esc_html_e( 'Embed Anywhere:', 'pg360' ); ?></strong> <?php esc_html_e( 'Use the "360° Generator Viewer" Gutenberg block in the Block Editor, or paste a shortcode:', 'pg360' ); ?>
					<div style="margin-top:8px;">
						<code>[pg360 id="1"]</code> <?php esc_html_e( 'or', 'pg360' ); ?> <code>[pg360 id="1" width="80" autoplay="true"]</code><br />
						<small><?php esc_html_e( 'Legacy shortcodes like [prodgraphy-ProjectName] remain fully supported.', 'pg360' ); ?></small>
					</div>
				</li>
			</ol>

			<h3><?php esc_html_e( 'Links & Support', 'pg360' ); ?></h3>
			<ul>
				<li><a href="https://wordpress.org/plugins/pg-360-generator/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'WordPress.org Plugin Page', 'pg360' ); ?></a></li>
				<li><a href="https://wordpress.org/support/plugin/pg-360-generator/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support Forum', 'pg360' ); ?></a></li>
				<li><a href="https://github.com/IbrahimEzat/pg-360-generator" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'GitHub Repository', 'pg360' ); ?></a></li>
			</ul>
		</div>

		<div class="pg360-card">
			<h2><?php esc_html_e( 'Environment & Diagnostics', 'pg360' ); ?></h2>
			<table class="widefat striped">
				<tbody>
					<tr><th><?php esc_html_e( 'Plugin Version', 'pg360' ); ?></th><td><?php echo esc_html( PG360_VERSION ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Database Schema', 'pg360' ); ?></th><td><?php echo esc_html( get_option( 'pg360_db_version', 'N/A' ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'WordPress Version', 'pg360' ); ?></th><td><?php echo esc_html( $wp_version ); ?></td></tr>
					<tr><th><?php esc_html_e( 'PHP Version', 'pg360' ); ?></th><td><?php echo esc_html( PHP_VERSION ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Block Editor Support', 'pg360' ); ?></th><td><?php echo function_exists( 'register_block_type' ) ? '✅ ' . esc_html__( 'Active', 'pg360' ) : '❌'; ?></td></tr>
					<tr><th><?php esc_html_e( 'REST API', 'pg360' ); ?></th><td>✅ <code>/wp-json/pg360/v1/</code></td></tr>
					<?php foreach ( $tables as $label => $tname ) : ?>
						<?php $exists = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tname ) ) === $tname ); ?>
						<tr>
							<th><?php echo esc_html( ucfirst( $label ) . ' Table' ); ?></th>
							<td><?php echo $exists ? '✅ ' . esc_html( $tname ) : '❌ ' . esc_html__( 'Missing', 'pg360' ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
