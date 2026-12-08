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

global $wp_version;
$pg360_migration = Pg360_Migrator::get_state();
$pg360_report    = $pg360_migration['report'] ?? array();
?>
<div class="wrap pg360-admin-wrap">
	<div class="pg360-page-header">
		<div>
			<h1><?php esc_html_e( 'Help, Shortcodes & System Status', 'pg-360-generator' ); ?></h1>
			<p class="pg360-subtitle"><?php esc_html_e( 'Quick guide to creating and embedding interactive 360°, 3D, and Panorama views in modern WordPress.', 'pg-360-generator' ); ?></p>
		</div>
	</div>

	<div class="pg360-creator-grid">
		<div class="pg360-card">
			<h2><?php esc_html_e( 'Quick Start Guide', 'pg-360-generator' ); ?></h2>
			<ol class="pg360-help-list">
				<li><strong><?php esc_html_e( 'Create a Project:', 'pg-360-generator' ); ?></strong> <?php esc_html_e( 'Go to 360° Generator → Add New 360°, pick a starting point, then drop your images onto the editor (or choose them from the Media Library). Frames are sorted by file name; drag tiles to reorder them.', 'pg-360-generator' ); ?></li>
				<li><strong><?php esc_html_e( 'Customize & Add Hotspots:', 'pg-360-generator' ); ?></strong> <?php esc_html_e( 'Open a project from All 360° Views. The live preview updates as you change speed, look, watermark, or sale badge. Click "Add hotspot", then click the preview to pin a marker; drag it to move it.', 'pg-360-generator' ); ?></li>
				<li><strong><?php esc_html_e( 'Embed Anywhere:', 'pg-360-generator' ); ?></strong> <?php esc_html_e( 'Use the "360° Generator Viewer" Gutenberg block in the Block Editor, or paste a shortcode:', 'pg-360-generator' ); ?>
					<div style="margin-top:8px;">
						<code>[pg360 id="1"]</code> <?php esc_html_e( 'or', 'pg-360-generator' ); ?> <code>[pg360 id="1" width="80" autoplay="true"]</code><br />
						<small><?php esc_html_e( 'Legacy shortcodes like [prodgraphy-ProjectName] remain fully supported.', 'pg-360-generator' ); ?></small>
					</div>
				</li>
			</ol>

			<h3><?php esc_html_e( 'Links & Support', 'pg-360-generator' ); ?></h3>
			<ul>
				<li><a href="https://wordpress.org/plugins/pg-360-generator/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'WordPress.org Plugin Page', 'pg-360-generator' ); ?></a></li>
				<li><a href="https://wordpress.org/support/plugin/pg-360-generator/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support Forum', 'pg-360-generator' ); ?></a></li>
				<li><a href="https://github.com/IbrahimEzat/pg-360-generator" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'GitHub Repository', 'pg-360-generator' ); ?></a></li>
			</ul>
		</div>

		<div class="pg360-card">
			<h2><?php esc_html_e( 'Environment & Diagnostics', 'pg-360-generator' ); ?></h2>
			<table class="widefat striped">
				<tbody>
					<tr><th><?php esc_html_e( 'Plugin Version', 'pg-360-generator' ); ?></th><td><?php echo esc_html( PG360_VERSION ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Database Schema', 'pg-360-generator' ); ?></th><td><?php echo esc_html( get_option( 'pg360_db_version', 'N/A' ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'WordPress Version', 'pg-360-generator' ); ?></th><td><?php echo esc_html( $wp_version ); ?></td></tr>
					<tr><th><?php esc_html_e( 'PHP Version', 'pg-360-generator' ); ?></th><td><?php echo esc_html( PHP_VERSION ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Block Editor Support', 'pg-360-generator' ); ?></th><td><?php echo function_exists( 'register_block_type' ) ? '✅ ' . esc_html__( 'Active', 'pg-360-generator' ) : '❌'; ?></td></tr>
					<tr><th><?php esc_html_e( 'REST API', 'pg-360-generator' ); ?></th><td>✅ <code>/wp-json/pg360/v1/</code></td></tr>
					<tr>
						<th><?php esc_html_e( '360° Projects', 'pg-360-generator' ); ?></th>
						<td><?php echo esc_html( (string) count( Pg360_DB::get_all_projects() ) ); ?></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Data migration from 3.x', 'pg-360-generator' ); ?></th>
						<td>
							<?php if ( 'done' === ( $pg360_migration['state'] ?? 'done' ) ) : ?>
								✅ <?php esc_html_e( 'Complete', 'pg-360-generator' ); ?>
							<?php else : ?>
								⏳ <?php esc_html_e( 'In progress (continues automatically)', 'pg-360-generator' ); ?>
							<?php endif; ?>
							<?php if ( ! empty( $pg360_report['migrated'] ) || ! empty( $pg360_report['hotspots_review'] ) ) : ?>
								<br /><small>
								<?php
								printf(
									/* translators: 1: migrated projects, 2: hotspots converted, 3: hotspots needing review */
									esc_html__( '%1$d projects migrated · %2$d hotspots converted · %3$d hotspots to review', 'pg-360-generator' ),
									(int) ( $pg360_report['migrated'] ?? 0 ),
									(int) ( $pg360_report['hotspots'] ?? 0 ),
									(int) ( $pg360_report['hotspots_review'] ?? 0 )
								);
								?>
								</small>
							<?php endif; ?>
							<?php foreach ( (array) ( $pg360_report['notes'] ?? array() ) as $pg360_note ) : ?>
								<br /><small>⚠️ <?php echo esc_html( $pg360_note ); ?></small>
							<?php endforeach; ?>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>
</div>
