<?php
/**
 * Admin View: 360° Gallery & Project Manager.
 *
 * @since      3.0.0
 * @package    Pg360
 * @subpackage Pg360/admin/partials
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

$pg360_projects = Pg360_DB::get_all_projects();
?>
<div class="wrap pg360-admin-wrap">
	<div class="pg360-page-header">
		<div>
			<h1><?php esc_html_e( '360° Generator Gallery', 'pg-360-generator' ); ?></h1>
			<p class="pg360-subtitle"><?php esc_html_e( 'Preview, customize, add interactive hotspots, and copy shortcodes or insert via the Gutenberg "360° Generator Viewer" block.', 'pg-360-generator' ); ?></p>
		</div>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=pg360-new' ) ); ?>" class="button button-primary button-large">
			+ <?php esc_html_e( 'Add New 360°', 'pg-360-generator' ); ?>
		</a>
	</div>

	<?php if ( empty( $pg360_projects ) ) : ?>
		<div class="pg360-card pg360-empty-state">
			<span class="dashicons dashicons-image-rotate"></span>
			<h2><?php esc_html_e( 'No 360° Projects Yet', 'pg-360-generator' ); ?></h2>
			<p><?php esc_html_e( 'Upload a sequence of product photos or a panorama image to generate your first interactive 360° view.', 'pg-360-generator' ); ?></p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=pg360-new' ) ); ?>" class="button button-primary button-hero">
				<?php esc_html_e( 'Create Your First 360°', 'pg-360-generator' ); ?>
			</a>
		</div>
	<?php else : ?>
		<div class="pg360-gallery-grid">
			<?php foreach ( $pg360_projects as $project ) : ?>
				<?php
				$frame_count = count( $project['images'] );
				$mode_labels = array(
					'panorama' => __( 'Panorama', 'pg-360-generator' ),
					'sphere'   => __( '360° Sphere', 'pg-360-generator' ),
					'still'    => __( 'Still Image', 'pg-360-generator' ),
					'spin'     => $project['NoOfLayer'] > 1 ? __( '3D Multi-Row', 'pg-360-generator' ) : __( '360° Spin', 'pg-360-generator' ),
				);
				$mode_label  = $mode_labels[ Pg360_Renderer::resolve_mode( $project ) ];
				$modern_sc   = sprintf( '[pg360 id="%d"]', (int) $project['ID'] );
				$legacy_sc   = sprintf( '[%s]', $project['ShortCode'] );
				$can_edit    = Pg360_REST::user_can_edit_project( (int) $project['ID'] );
				?>
				<div class="pg360-card pg360-project-card" data-project-id="<?php echo esc_attr( $project['ID'] ); ?>">
					<div class="pg360-card-top">
						<div>
							<h3 class="pg360-card-title"><?php echo esc_html( $project['ProjectName'] ); ?></h3>
							<span class="pg360-meta-line">
								<?php
								printf(
									/* translators: 1: mode label, 2: frame count, 3: hotspot count */
									esc_html__( '%1$s • %2$d frames • %3$d hotspots', 'pg-360-generator' ),
									esc_html( $mode_label ),
									(int) $frame_count,
									count( $project['annotations'] )
								);
								?>
							</span>
						</div>
						<span class="pg360-id-pill">#<?php echo esc_html( $project['ID'] ); ?></span>
					</div>

					<div class="pg360-card-preview">
						<?php
						echo Pg360_Renderer::render(
							$project,
							array(
								'width'      => 100,
								'is_preview' => true,
								'autoplay'   => false,
							)
						); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
						?>
					</div>

					<div class="pg360-shortcode-box">
						<div class="pg360-sc-row">
							<code><?php echo esc_html( $modern_sc ); ?></code>
							<button type="button" class="button button-small pg360-copy-sc" data-shortcode="<?php echo esc_attr( $modern_sc ); ?>">
								<?php esc_html_e( 'Copy', 'pg-360-generator' ); ?>
							</button>
						</div>
						<?php if ( '' !== $project['ShortCode'] ) : ?>
						<div class="pg360-sc-legacy">
							<small><?php esc_html_e( 'Legacy:', 'pg-360-generator' ); ?> <code><?php echo esc_html( $legacy_sc ); ?></code></small>
						</div>
						<?php endif; ?>
					</div>

					<?php if ( ! $can_edit ) : ?>
					<div class="pg360-card-actions">
						<span class="description"><?php esc_html_e( 'View only: this project belongs to another user.', 'pg-360-generator' ); ?></span>
					</div>
					<?php else : ?>
					<div class="pg360-card-actions">
						<button type="button" class="button button-primary pg360-btn-edit" data-project-id="<?php echo esc_attr( $project['ID'] ); ?>">
							<span class="dashicons dashicons-edit"></span> <?php esc_html_e( 'Edit Options', 'pg-360-generator' ); ?>
						</button>
						<button type="button" class="button pg360-btn-hotspots" data-project-id="<?php echo esc_attr( $project['ID'] ); ?>">
							<span class="dashicons dashicons-location"></span> <?php esc_html_e( 'HotSpots', 'pg-360-generator' ); ?>
						</button>
						<button type="button" class="button pg360-btn-frames" data-project-id="<?php echo esc_attr( $project['ID'] ); ?>">
							<span class="dashicons dashicons-images-alt2"></span> <?php esc_html_e( 'Frames', 'pg-360-generator' ); ?>
						</button>
						<button type="button" class="button pg360-btn-delete-wrap pg360-btn-delete" data-project-id="<?php echo esc_attr( $project['ID'] ); ?>">
							<span class="dashicons dashicons-trash"></span>
						</button>
					</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>

<!-- Edit Options Modal -->
<div id="pg360-edit-modal" class="pg360-modal" hidden>
	<div class="pg360-modal-backdrop"></div>
	<div class="pg360-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="pg360-edit-modal-title">
		<div class="pg360-modal-header">
			<h2 id="pg360-edit-modal-title"><?php esc_html_e( 'Edit 360° Options', 'pg-360-generator' ); ?></h2>
			<button type="button" class="pg360-modal-close" aria-label="<?php esc_attr_e( 'Close', 'pg-360-generator' ); ?>">&times;</button>
		</div>
		<div class="pg360-modal-tabs">
			<button type="button" class="pg360-tab-btn is-active" data-tab="general"><?php esc_html_e( 'General', 'pg-360-generator' ); ?></button>
			<button type="button" class="pg360-tab-btn" data-tab="filters"><?php esc_html_e( 'Color & Filters', 'pg-360-generator' ); ?></button>
			<button type="button" class="pg360-tab-btn" data-tab="behavior"><?php esc_html_e( '360° Behavior', 'pg-360-generator' ); ?></button>
			<button type="button" class="pg360-tab-btn" data-tab="commerce"><?php esc_html_e( 'E-Commerce & Watermark', 'pg-360-generator' ); ?></button>
		</div>
		<form id="pg360-edit-form" class="pg360-modal-body">
			<input type="hidden" name="ID" id="edit-ID" />

			<div class="pg360-tab-panel is-active" data-panel="general">
				<div class="pg360-field-grid">
					<label>
						<span><?php esc_html_e( 'Project Name', 'pg-360-generator' ); ?></span>
						<input type="text" name="ProjectName" id="edit-ProjectName" required maxlength="120" />
					</label>
					<label>
						<span><?php esc_html_e( 'Cursor Shape', 'pg-360-generator' ); ?></span>
						<select name="CursorShape" id="edit-CursorShape">
							<option value="grab"><?php esc_html_e( 'Hand / Grab', 'pg-360-generator' ); ?></option>
							<option value="default"><?php esc_html_e( 'Default Arrow', 'pg-360-generator' ); ?></option>
							<option value="col-resize"><?php esc_html_e( 'Horizontal Arrows', 'pg-360-generator' ); ?></option>
							<option value="row-resize"><?php esc_html_e( 'Vertical Arrows', 'pg-360-generator' ); ?></option>
							<option value="alias"><?php esc_html_e( 'Alias', 'pg-360-generator' ); ?></option>
							<option value="none"><?php esc_html_e( 'Hide Cursor', 'pg-360-generator' ); ?></option>
						</select>
					</label>
					<label>
						<span><?php esc_html_e( 'Width (%)', 'pg-360-generator' ); ?></span>
						<input type="number" name="ProjectWidth" id="edit-ProjectWidth" min="10" max="100" />
					</label>
					<label>
						<span><?php esc_html_e( 'Height Scale (%)', 'pg-360-generator' ); ?></span>
						<input type="number" name="ProjectHeight" id="edit-ProjectHeight" min="10" max="100" />
					</label>
					<label class="pg360-checkbox-field">
						<input type="checkbox" name="Display360Hint" id="edit-Display360Hint" />
						<span><?php esc_html_e( 'Show "Drag to Rotate" Hint', 'pg-360-generator' ); ?></span>
					</label>
					<label>
						<span><?php esc_html_e( 'Rotate Hint Text', 'pg-360-generator' ); ?></span>
						<input type="text" name="360Hint" id="edit-360Hint" maxlength="100" />
					</label>
					<label class="pg360-checkbox-field">
						<input type="checkbox" name="DisplayMouseHint" id="edit-DisplayMouseHint" />
						<span><?php esc_html_e( 'Show Browser Tooltip (Mouse Hint)', 'pg-360-generator' ); ?></span>
					</label>
					<label>
						<span><?php esc_html_e( 'Mouse Hint Text', 'pg-360-generator' ); ?></span>
						<input type="text" name="MouseHint" id="edit-MouseHint" maxlength="100" />
					</label>
					<label class="pg360-checkbox-field">
						<input type="checkbox" name="DisableRightClick" id="edit-DisableRightClick" />
						<span><?php esc_html_e( 'Disable Right-Click on Viewer', 'pg-360-generator' ); ?></span>
					</label>
				</div>
			</div>

			<div class="pg360-tab-panel" data-panel="filters">
				<div class="pg360-filter-editor">
					<div class="pg360-filter-preview-box">
						<img id="edit-filter-preview-img" src="" alt="" />
						<button type="button" class="button button-small" id="edit-filter-reset"><?php esc_html_e( 'Reset Filters', 'pg-360-generator' ); ?></button>
					</div>
					<div class="pg360-filter-controls">
						<label>
							<span><?php esc_html_e( 'Preset Filter', 'pg-360-generator' ); ?></span>
							<select name="ColorFilter" id="edit-ColorFilter">
								<option value="default"><?php esc_html_e( 'Default (None)', 'pg-360-generator' ); ?></option>
								<option value="BW"><?php esc_html_e( 'Black & White', 'pg-360-generator' ); ?></option>
								<option value="PGfilter1"><?php esc_html_e( 'Vintage / Old', 'pg-360-generator' ); ?></option>
								<option value="PGfilter2"><?php esc_html_e( 'Saturated', 'pg-360-generator' ); ?></option>
								<option value="PGfilter3"><?php esc_html_e( 'Pinky Tint', 'pg-360-generator' ); ?></option>
								<option value="PGfilter4"><?php esc_html_e( 'Greeny Tint', 'pg-360-generator' ); ?></option>
								<option value="PGfilter5"><?php esc_html_e( 'Soft Glow', 'pg-360-generator' ); ?></option>
								<option value="PGfilter6"><?php esc_html_e( 'High Contrast', 'pg-360-generator' ); ?></option>
								<option value="custom"><?php esc_html_e( 'Custom Sliders', 'pg-360-generator' ); ?></option>
							</select>
						</label>
						<div class="pg360-sliders-grid">
							<label><span><?php esc_html_e( 'Brightness', 'pg-360-generator' ); ?> (<em id="val-brightness">100</em>%)</span><input type="range" id="fs-brightness" min="0" max="200" value="100" /></label>
							<label><span><?php esc_html_e( 'Contrast', 'pg-360-generator' ); ?> (<em id="val-contrast">100</em>%)</span><input type="range" id="fs-contrast" min="0" max="200" value="100" /></label>
							<label><span><?php esc_html_e( 'Grayscale', 'pg-360-generator' ); ?> (<em id="val-grayscale">0</em>%)</span><input type="range" id="fs-grayscale" min="0" max="100" value="0" /></label>
							<label><span><?php esc_html_e( 'Saturate', 'pg-360-generator' ); ?> (<em id="val-saturate">100</em>%)</span><input type="range" id="fs-saturate" min="0" max="200" value="100" /></label>
							<label><span><?php esc_html_e( 'Sepia', 'pg-360-generator' ); ?> (<em id="val-sepia">0</em>%)</span><input type="range" id="fs-sepia" min="0" max="100" value="0" /></label>
							<label><span><?php esc_html_e( 'Opacity', 'pg-360-generator' ); ?> (<em id="val-opacity">100</em>%)</span><input type="range" id="fs-opacity" min="10" max="100" value="100" /></label>
						</div>
					</div>
				</div>
			</div>

			<div class="pg360-tab-panel" data-panel="behavior">
				<div class="pg360-field-grid">
					<label>
						<span><?php esc_html_e( 'Viewer Mode', 'pg-360-generator' ); ?></span>
						<select name="Mode" id="edit-Mode">
							<option value="auto"><?php esc_html_e( 'Automatic (spin, or panorama for one image)', 'pg-360-generator' ); ?></option>
							<option value="spin"><?php esc_html_e( '360° / 3D Spin', 'pg-360-generator' ); ?></option>
							<option value="panorama"><?php esc_html_e( 'Flat Panorama (scrolling strip)', 'pg-360-generator' ); ?></option>
							<option value="sphere"><?php esc_html_e( '360° Sphere (equirectangular photo)', 'pg-360-generator' ); ?></option>
							<option value="still"><?php esc_html_e( 'Still Image with Hotspots', 'pg-360-generator' ); ?></option>
						</select>
					</label>
					<label>
						<span><?php esc_html_e( '360° Type', 'pg-360-generator' ); ?></span>
						<select name="360Type" id="edit-360Type">
							<option value="loops"><?php esc_html_e( 'Loop 360°', 'pg-360-generator' ); ?></option>
							<option value="non-loop"><?php esc_html_e( 'Non-Loop (Bounce)', 'pg-360-generator' ); ?></option>
						</select>
					</label>
					<label>
						<span><?php esc_html_e( 'Vertical Layers (3D Rows)', 'pg-360-generator' ); ?></span>
						<input type="number" name="NoOfLayer" id="edit-NoOfLayer" min="1" max="20" />
					</label>
					<label>
						<span><?php esc_html_e( 'Auto-Rotate Speed (0 = Off, 100 = Max)', 'pg-360-generator' ); ?></span>
						<input type="number" name="Speed" id="edit-Speed" min="0" max="100" />
					</label>
					<label>
						<span><?php esc_html_e( 'Preloader Bar Height (px)', 'pg-360-generator' ); ?></span>
						<input type="number" name="Preloader" id="edit-Preloader" min="1" max="10" />
					</label>
					<label class="pg360-checkbox-field"><input type="checkbox" name="Interactive" id="edit-Interactive" /><span><?php esc_html_e( 'Interactive (Drag / Touch)', 'pg-360-generator' ); ?></span></label>
					<label class="pg360-checkbox-field"><input type="checkbox" name="DisplayControlBtn" id="edit-DisplayControlBtn" /><span><?php esc_html_e( 'Display Control Toolbar', 'pg-360-generator' ); ?></span></label>
					<label class="pg360-checkbox-field"><input type="checkbox" name="EnableZoom" id="edit-EnableZoom" /><span><?php esc_html_e( 'Enable Zoom & Double-Click Zoom', 'pg-360-generator' ); ?></span></label>
					<label class="pg360-checkbox-field"><input type="checkbox" name="CW" id="edit-CW" /><span><?php esc_html_e( 'Inverse Rotation Direction', 'pg-360-generator' ); ?></span></label>
					<label class="pg360-checkbox-field"><input type="checkbox" name="wheelable" id="edit-wheelable" /><span><?php esc_html_e( 'Rotate with Mouse Wheel', 'pg-360-generator' ); ?></span></label>
					<label class="pg360-checkbox-field"><input type="checkbox" name="ClickFree" id="edit-ClickFree" /><span><?php esc_html_e( 'Spin on Mouse Hover (Click-Free)', 'pg-360-generator' ); ?></span></label>
					<label class="pg360-checkbox-field"><input type="checkbox" name="Orientable" id="edit-Orientable" /><span><?php esc_html_e( 'Gyroscope Tilt Support', 'pg-360-generator' ); ?></span></label>
					<label class="pg360-checkbox-field"><input type="checkbox" name="Shy" id="edit-Shy" /><span><?php esc_html_e( 'Click to Load (Lazy / Shy Mode)', 'pg-360-generator' ); ?></span></label>
				</div>
			</div>

			<div class="pg360-tab-panel" data-panel="commerce">
				<div class="pg360-field-grid">
					<label>
						<span><?php esc_html_e( 'Product Sale / Badge Text', 'pg-360-generator' ); ?></span>
						<input type="text" name="saleText" id="edit-saleText" maxlength="40" placeholder="<?php esc_attr_e( 'e.g. SALE 20%', 'pg-360-generator' ); ?>" />
					</label>
					<label class="pg360-checkbox-field">
						<input type="checkbox" name="overlay" id="edit-overlay" />
						<span><?php esc_html_e( 'Enable Hover Overlay Text', 'pg-360-generator' ); ?></span>
					</label>
					<label>
						<span><?php esc_html_e( 'Hover Overlay Text', 'pg-360-generator' ); ?></span>
						<input type="text" name="overlayText" id="edit-overlayText" maxlength="120" placeholder="<?php esc_attr_e( 'e.g. Out of Stock', 'pg-360-generator' ); ?>" />
					</label>
					<label class="pg360-checkbox-field">
						<input type="checkbox" name="EnableWatermark" id="edit-EnableWatermark" />
						<span><?php esc_html_e( 'Show Watermark on this 360°', 'pg-360-generator' ); ?></span>
					</label>
					<label>
						<span><?php esc_html_e( 'Custom Watermark Text', 'pg-360-generator' ); ?></span>
						<input type="text" name="WatermarkText" id="edit-WatermarkText" maxlength="120" placeholder="<?php esc_attr_e( 'Uses global watermark if blank', 'pg-360-generator' ); ?>" />
					</label>
				</div>
			</div>

			<div class="pg360-modal-footer">
				<span id="pg360-edit-status" class="pg360-feedback"></span>
				<button type="button" class="button pg360-modal-close"><?php esc_html_e( 'Cancel', 'pg-360-generator' ); ?></button>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Changes', 'pg-360-generator' ); ?></button>
			</div>
		</form>
	</div>
</div>

<!-- HotSpots Modal -->
<div id="pg360-hotspots-modal" class="pg360-modal" hidden>
	<div class="pg360-modal-backdrop"></div>
	<div class="pg360-modal-dialog pg360-modal-wide" role="dialog" aria-modal="true">
		<div class="pg360-modal-header">
			<h2><?php esc_html_e( 'Interactive HotSpots Studio', 'pg-360-generator' ); ?></h2>
			<button type="button" class="pg360-modal-close" aria-label="<?php esc_attr_e( 'Close', 'pg-360-generator' ); ?>">&times;</button>
		</div>
		<div class="pg360-modal-body pg360-hotspot-studio">
			<div class="pg360-hs-stage-col">
				<p class="description"><?php esc_html_e( 'Spin to the desired frame, then click anywhere on the image to place a hotspot pin.', 'pg-360-generator' ); ?></p>
				<div id="pg360-hs-preview-mount"></div>
				<div class="pg360-hs-coords">
					<span id="pg360-hs-frame-label">Frame 1 / Row 1</span>
					<span id="pg360-hs-pos-label">X: 50% • Y: 50%</span>
				</div>
			</div>
			<div class="pg360-hs-form-col">
				<form id="pg360-hs-form">
					<input type="hidden" id="hs-project-id" />
					<input type="hidden" id="hs-frame-index" value="0" />
					<input type="hidden" id="hs-row-index" value="0" />
					<input type="hidden" id="hs-pos-x" value="50" />
					<input type="hidden" id="hs-pos-y" value="50" />

					<label><span><?php esc_html_e( 'HotSpot Title', 'pg-360-generator' ); ?></span><input type="text" id="hs-title" required maxlength="120" /></label>
					<label><span><?php esc_html_e( 'Description', 'pg-360-generator' ); ?></span><textarea id="hs-text" rows="2"></textarea></label>
					<label><span><?php esc_html_e( 'Optional Link URL', 'pg-360-generator' ); ?></span><input type="url" id="hs-url" placeholder="https://..." /></label>
					<label class="pg360-checkbox-field"><input type="checkbox" id="hs-all-frames" /><span><?php esc_html_e( 'Show on all frames (explicit)', 'pg-360-generator' ); ?></span></label>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Add HotSpot', 'pg-360-generator' ); ?></button>
				</form>
				<hr />
				<div class="pg360-hs-list-head">
					<strong><?php esc_html_e( 'Existing HotSpots', 'pg-360-generator' ); ?></strong>
					<button type="button" class="button button-small" id="pg360-hs-clear-all"><?php esc_html_e( 'Delete All', 'pg-360-generator' ); ?></button>
				</div>
				<div id="pg360-hs-list" class="pg360-hs-list"></div>
			</div>
		</div>
	</div>
</div>

<!-- Manage Frames Modal -->
<div id="pg360-frames-modal" class="pg360-modal" hidden>
	<div class="pg360-modal-backdrop"></div>
	<div class="pg360-modal-dialog pg360-modal-wide" role="dialog" aria-modal="true">
		<div class="pg360-modal-header">
			<h2><?php esc_html_e( 'Manage Frames', 'pg-360-generator' ); ?></h2>
			<button type="button" class="pg360-modal-close" aria-label="<?php esc_attr_e( 'Close', 'pg-360-generator' ); ?>">&times;</button>
		</div>
		<div class="pg360-modal-body">
			<div class="pg360-frames-tools" style="margin-bottom:12px;">
				<button type="button" class="button button-primary" id="pg360-mf-add"><?php esc_html_e( '+ Add from Media Library', 'pg-360-generator' ); ?></button>
				<button type="button" class="button" id="pg360-mf-sort"><?php esc_html_e( 'Sort A→Z', 'pg-360-generator' ); ?></button>
				<button type="button" class="button" id="pg360-mf-reverse"><?php esc_html_e( 'Reverse', 'pg-360-generator' ); ?></button>
			</div>
			<div id="pg360-mf-grid" class="pg360-frames-grid"></div>
			<div class="pg360-modal-footer">
				<button type="button" class="button pg360-modal-close"><?php esc_html_e( 'Cancel', 'pg-360-generator' ); ?></button>
				<button type="button" class="button button-primary" id="pg360-mf-save"><?php esc_html_e( 'Save Frame Order', 'pg-360-generator' ); ?></button>
			</div>
		</div>
	</div>
</div>

<!-- Delete Confirmation Modal -->
<div id="pg360-delete-modal" class="pg360-modal" hidden>
	<div class="pg360-modal-backdrop"></div>
	<div class="pg360-modal-dialog pg360-modal-sm" role="dialog" aria-modal="true">
		<div class="pg360-modal-header">
			<h2><?php esc_html_e( 'Delete 360° Project', 'pg-360-generator' ); ?></h2>
			<button type="button" class="pg360-modal-close" aria-label="<?php esc_attr_e( 'Close', 'pg-360-generator' ); ?>">&times;</button>
		</div>
		<div class="pg360-modal-body">
			<p><?php esc_html_e( 'Are you sure you want to permanently delete this 360° project and its hotspots?', 'pg-360-generator' ); ?></p>
			<label class="pg360-checkbox-field">
				<input type="checkbox" id="pg360-delete-media-chk" />
				<span><?php esc_html_e( 'Also delete uploaded images from the WordPress Media Library', 'pg-360-generator' ); ?></span>
			</label>
			<div class="pg360-modal-footer">
				<button type="button" class="button pg360-modal-close"><?php esc_html_e( 'Cancel', 'pg-360-generator' ); ?></button>
				<button type="button" class="button button-link-delete" id="pg360-confirm-delete"><?php esc_html_e( 'Delete Permanently', 'pg-360-generator' ); ?></button>
			</div>
		</div>
	</div>
</div>
