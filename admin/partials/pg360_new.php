<?php
/**
 * Admin View: Create New 360° Project.
 *
 * @since      3.0.0
 * @package    Pg360
 * @subpackage Pg360/admin/partials
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}
?>
<div class="wrap pg360-admin-wrap">
	<div class="pg360-page-header">
		<div>
			<h1><?php esc_html_e( 'Create New 360° / 3D / Panorama', 'pg-360-generator' ); ?></h1>
			<p class="pg360-subtitle"><?php esc_html_e( 'Upload sequential photos or pick them from your Media Library, arrange their order, and publish an interactive 360° viewer.', 'pg-360-generator' ); ?></p>
		</div>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=pg360-gallery' ) ); ?>" class="button button-secondary">
			<?php esc_html_e( '← Back to Gallery', 'pg-360-generator' ); ?>
		</a>
	</div>

	<div class="pg360-creator-grid">
		<div class="pg360-card">
			<h2><?php esc_html_e( '1. Project Setup', 'pg-360-generator' ); ?></h2>
			<div class="pg360-form-row">
				<label for="pg360-new-name"><strong><?php esc_html_e( 'Project Name', 'pg-360-generator' ); ?></strong></label>
				<input type="text" id="pg360-new-name" class="regular-text" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_project_name' ) ); ?>" maxlength="120" />
				<p class="description"><?php esc_html_e( 'A name to help you find this project later, for example "Running shoe – red".', 'pg-360-generator' ); ?></p>
			</div>

			<div class="pg360-form-row pg360-two-col">
				<div>
					<label for="pg360-new-layers"><strong><?php esc_html_e( 'Vertical Layers (Rows)', 'pg-360-generator' ); ?></strong></label>
					<input type="number" id="pg360-new-layers" min="1" max="20" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_no_of_vertical_layer' ) ); ?>" />
					<p class="description"><?php esc_html_e( '1 = standard 360° spin (or 1-image Panorama). >1 = multi-row 3D.', 'pg-360-generator' ); ?></p>
				</div>
				<div>
					<label><strong><?php esc_html_e( 'Detected Mode', 'pg-360-generator' ); ?></strong></label>
					<div id="pg360-mode-badge" class="pg360-mode-pill"><?php esc_html_e( 'Waiting for images…', 'pg-360-generator' ); ?></div>
				</div>
			</div>

			<h2><?php esc_html_e( '2. Upload or Select Frames', 'pg-360-generator' ); ?></h2>
			<div id="pg360-dropzone" class="pg360-dropzone" tabindex="0">
				<input type="file" id="pg360-file-input" accept="image/jpeg,image/png,image/gif,image/webp,image/avif" multiple hidden />
				<div class="pg360-dropzone-icon">
					<span class="dashicons dashicons-cloud-upload"></span>
				</div>
				<p class="pg360-dropzone-title"><?php esc_html_e( 'Drag & drop your 360° image sequence here', 'pg-360-generator' ); ?></p>
				<p class="pg360-dropzone-sub"><?php esc_html_e( 'Supports JPG, PNG, WebP, AVIF, GIF. Tip: Upload 1 wide image for a stitched Panorama, or 12–72 sequential frames for a smooth 360° spin.', 'pg-360-generator' ); ?></p>
				<div class="pg360-dropzone-actions">
					<button type="button" class="button button-primary" id="pg360-browse-files">
						<?php esc_html_e( 'Upload Images', 'pg-360-generator' ); ?>
					</button>
					<button type="button" class="button button-secondary" id="pg360-open-media-lib">
						<?php esc_html_e( 'Select from Media Library', 'pg-360-generator' ); ?>
					</button>
				</div>
			</div>

			<div id="pg360-upload-progress" class="pg360-upload-progress" hidden>
				<div class="pg360-progress-track"><div class="pg360-progress-fill" style="width:0%"></div></div>
				<span id="pg360-upload-status"></span>
			</div>
		</div>

		<div class="pg360-card">
			<div class="pg360-frames-header">
				<h2><?php esc_html_e( '3. Frame Sequence', 'pg-360-generator' ); ?> (<span id="pg360-frame-count">0</span>)</h2>
				<div class="pg360-frames-tools">
					<button type="button" class="button button-small" id="pg360-sort-natural" title="<?php esc_attr_e( 'Sort frames naturally by filename (1, 2, 10...)', 'pg-360-generator' ); ?>">
						<?php esc_html_e( 'Sort A→Z', 'pg-360-generator' ); ?>
					</button>
					<button type="button" class="button button-small" id="pg360-reverse-frames">
						<?php esc_html_e( 'Reverse', 'pg-360-generator' ); ?>
					</button>
					<button type="button" class="button button-small" id="pg360-clear-frames">
						<?php esc_html_e( 'Clear All', 'pg-360-generator' ); ?>
					</button>
				</div>
			</div>

			<p class="description"><?php esc_html_e( 'Drag frames or use arrow buttons to reorder. Frame #1 is the starting view.', 'pg-360-generator' ); ?></p>

			<div id="pg360-frames-grid" class="pg360-frames-grid">
				<div class="pg360-empty-frames"><?php esc_html_e( 'No frames added yet.', 'pg-360-generator' ); ?></div>
			</div>

			<div class="pg360-create-footer">
				<span id="pg360-create-feedback" class="pg360-feedback"></span>
				<button type="button" class="button button-primary button-hero" id="pg360-create-project" disabled>
					<?php esc_html_e( 'Create 360° Project', 'pg-360-generator' ); ?>
				</button>
			</div>
		</div>
	</div>
</div>
