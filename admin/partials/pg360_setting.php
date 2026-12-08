<?php
/**
 * Admin View: Plugin Global Settings.
 *
 * @since      3.0.0
 * @package    Pg360
 * @subpackage Pg360/admin/partials
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have permission to access these settings.', 'pg-360-generator' ) );
}

$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'tab_one';
$tabs       = array(
	'tab_one'   => __( 'Default Project Options', 'pg-360-generator' ),
	'tab_two'   => __( 'View & Watermark', 'pg-360-generator' ),
	'tab_three' => __( 'HotSpot Styles', 'pg-360-generator' ),
	'tab_four'  => __( 'E-Commerce & Data', 'pg-360-generator' ),
);
if ( ! isset( $tabs[ $active_tab ] ) ) {
	$active_tab = 'tab_one';
}
?>
<div class="wrap pg360-admin-wrap">
	<div class="pg360-page-header">
		<div>
			<h1><span style="color:#ff4500">PG</span> <?php esc_html_e( '360° Generator Settings', 'pg-360-generator' ); ?></h1>
			<p class="pg360-subtitle"><?php esc_html_e( 'Configure default behavior for new projects and global appearance across your site.', 'pg-360-generator' ); ?></p>
		</div>
	</div>

	<?php settings_errors(); ?>

	<nav class="nav-tab-wrapper">
		<?php foreach ( $tabs as $tab_key => $tab_label ) : ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=pg360-settings&tab=' . $tab_key ) ); ?>"
				class="nav-tab <?php echo $active_tab === $tab_key ? 'nav-tab-active' : ''; ?>">
				<?php echo esc_html( $tab_label ); ?>
			</a>
		<?php endforeach; ?>
	</nav>

	<form method="post" action="options.php" class="pg360-card pg360-settings-form">
		<?php if ( 'tab_one' === $active_tab ) : ?>
			<?php settings_fields( 'pg360_default_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="pg360_project_name"><?php esc_html_e( 'Default Project Name', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_project_name" name="pg360_project_name" type="text" class="regular-text" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_project_name' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_image_width"><?php esc_html_e( 'Default Width (%)', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_image_width" name="pg360_image_width" type="number" min="10" max="100" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_image_width' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_image_height"><?php esc_html_e( 'Default Height Scale (%)', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_image_height" name="pg360_image_height" type="number" min="10" max="100" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_image_height' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_rotation_speed"><?php esc_html_e( 'Default Auto-Rotate Speed (0–100)', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_rotation_speed" name="pg360_rotation_speed" type="number" min="0" max="100" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_rotation_speed' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_loadingbar_width"><?php esc_html_e( 'Preloader Bar Thickness (px)', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_loadingbar_width" name="pg360_loadingbar_width" type="number" min="1" max="10" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_loadingbar_width' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_no_of_vertical_layer"><?php esc_html_e( 'Default Vertical Layers', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_no_of_vertical_layer" name="pg360_no_of_vertical_layer" type="number" min="1" max="20" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_no_of_vertical_layer' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_type360"><?php esc_html_e( 'Default 360° Type', 'pg-360-generator' ); ?></label></th>
					<td>
						<select id="pg360_type360" name="pg360_type360">
							<option value="loops" <?php selected( Pg360_DB::get_option( 'pg360_type360' ), 'loops' ); ?>><?php esc_html_e( 'Loop 360°', 'pg-360-generator' ); ?></option>
							<option value="non-loop" <?php selected( Pg360_DB::get_option( 'pg360_type360' ), 'non-loop' ); ?>><?php esc_html_e( 'Non-Loop (Bounce)', 'pg-360-generator' ); ?></option>
						</select>
					</td>
				</tr>
				<?php
				$checkboxes = array(
					'pg360_interactive'        => __( 'Interactive Drag & Touch', 'pg-360-generator' ),
					'pg360_responsive'         => __( 'Gyroscope Tilt Support', 'pg-360-generator' ),
					'pg360_click_free'         => __( 'Mouse Hover Spin (Click-Free)', 'pg-360-generator' ),
					'pg360_control_button'     => __( 'Display Control Buttons', 'pg-360-generator' ),
					'pg360_enable_zoom'        => __( 'Enable Zoom', 'pg-360-generator' ),
					'pg360_inverse'            => __( 'Inverse Rotation Direction', 'pg-360-generator' ),
					'pg360_wheelable'          => __( 'Interact with Mouse Wheel', 'pg-360-generator' ),
					'pg360_shy'                => __( 'Click to Load (Lazy / Shy Mode)', 'pg-360-generator' ),
					'pg360_DRC'                => __( 'Disable Right-Click Menu', 'pg-360-generator' ),
					'pg360_display_360Hint'    => __( 'Show Rotate Hint Badge', 'pg-360-generator' ),
					'pg360_display_mouse_hint' => __( 'Show Mouse Tooltip Hint', 'pg-360-generator' ),
				);
				foreach ( $checkboxes as $opt_key => $opt_label ) :
					?>
					<tr>
						<th><?php echo esc_html( $opt_label ); ?></th>
						<td><input type="checkbox" name="<?php echo esc_attr( $opt_key ); ?>" value="1" <?php checked( Pg360_DB::get_option( $opt_key ), '1' ); ?> /></td>
					</tr>
				<?php endforeach; ?>
				<tr>
					<th><label for="pg360_360Hint"><?php esc_html_e( 'Rotate Hint Text', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_360Hint" name="pg360_360Hint" type="text" class="regular-text" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_360Hint' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_mouse_hint"><?php esc_html_e( 'Mouse Hint Tooltip', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_mouse_hint" name="pg360_mouse_hint" type="text" class="regular-text" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_mouse_hint' ) ); ?>" /></td>
				</tr>
			</table>

		<?php elseif ( 'tab_two' === $active_tab ) : ?>
			<?php settings_fields( 'pg360_view_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th><?php esc_html_e( 'Enable Global Watermark', 'pg-360-generator' ); ?></th>
					<td><input type="checkbox" name="pg360_watermark_chkbox" value="1" <?php checked( Pg360_DB::get_option( 'pg360_watermark_chkbox' ), '1' ); ?> /></td>
				</tr>
				<tr>
					<th><label for="pg360_watermark"><?php esc_html_e( 'Watermark Text', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_watermark" name="pg360_watermark" type="text" class="regular-text" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_watermark' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_watermark_color"><?php esc_html_e( 'Watermark Color', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_watermark_color" name="pg360_watermark_color" class="pg360_color" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_watermark_color' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_watermark_size"><?php esc_html_e( 'Watermark Size (10–100)', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_watermark_size" name="pg360_watermark_size" type="number" min="10" max="100" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_watermark_size' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_watermark_position"><?php esc_html_e( 'Watermark Position', 'pg-360-generator' ); ?></label></th>
					<td>
						<select id="pg360_watermark_position" name="pg360_watermark_position">
							<option value="top" <?php selected( Pg360_DB::get_option( 'pg360_watermark_position' ), 'top' ); ?>><?php esc_html_e( 'Top', 'pg-360-generator' ); ?></option>
							<option value="center" <?php selected( Pg360_DB::get_option( 'pg360_watermark_position' ), 'center' ); ?>><?php esc_html_e( 'Center', 'pg-360-generator' ); ?></option>
							<option value="bottom" <?php selected( Pg360_DB::get_option( 'pg360_watermark_position' ), 'bottom' ); ?>><?php esc_html_e( 'Bottom', 'pg-360-generator' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th><label for="pg360_watermark_opacity"><?php esc_html_e( 'Watermark Opacity (0.05–1)', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_watermark_opacity" name="pg360_watermark_opacity" type="number" min="0.05" max="1" step="0.05" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_watermark_opacity' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_watermark_angle"><?php esc_html_e( 'Watermark Angle (deg)', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_watermark_angle" name="pg360_watermark_angle" type="number" min="-180" max="180" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_watermark_angle' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_ctl_btn_color"><?php esc_html_e( 'Control Button Icon Color', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_ctl_btn_color" name="pg360_ctl_btn_color" class="pg360_color" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_ctl_btn_color' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_ctl_background_color"><?php esc_html_e( 'Control Button Background', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_ctl_background_color" name="pg360_ctl_background_color" class="pg360_color" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_ctl_background_color' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_preloader_color"><?php esc_html_e( 'Preloader Bar Color', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_preloader_color" name="pg360_preloader_color" class="pg360_color" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_preloader_color' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_360Hint_color"><?php esc_html_e( 'Rotate Hint Text Color', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_360Hint_color" name="pg360_360Hint_color" class="pg360_color" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_360Hint_color' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_360Hint_background_color"><?php esc_html_e( 'Rotate Hint Background', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_360Hint_background_color" name="pg360_360Hint_background_color" class="pg360_color" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_360Hint_background_color' ) ); ?>" /></td>
				</tr>
			</table>

		<?php elseif ( 'tab_three' === $active_tab ) : ?>
			<?php settings_fields( 'pg360_ann_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="pg360_annotation_icon_color"><?php esc_html_e( 'HotSpot Pin Color', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_annotation_icon_color" name="pg360_annotation_icon_color" class="pg360_color" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_annotation_icon_color' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_annotation_background_color"><?php esc_html_e( 'HotSpot Card Background', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_annotation_background_color" name="pg360_annotation_background_color" class="pg360_color" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_annotation_background_color' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_annotation_title_color"><?php esc_html_e( 'HotSpot Title Color', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_annotation_title_color" name="pg360_annotation_title_color" class="pg360_color" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_annotation_title_color' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_annotation_title_size"><?php esc_html_e( 'HotSpot Title Size (px)', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_annotation_title_size" name="pg360_annotation_title_size" type="number" min="10" max="32" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_annotation_title_size' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_annotation_text_color"><?php esc_html_e( 'HotSpot Text Color', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_annotation_text_color" name="pg360_annotation_text_color" class="pg360_color" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_annotation_text_color' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><label for="pg360_annotation_text_size"><?php esc_html_e( 'HotSpot Text Size (px)', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_annotation_text_size" name="pg360_annotation_text_size" type="number" min="10" max="28" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_annotation_text_size' ) ); ?>" /></td>
				</tr>
			</table>

		<?php else : ?>
			<?php settings_fields( 'pg360_commerce_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="pg360_sale_align"><?php esc_html_e( 'Sale Badge Alignment', 'pg-360-generator' ); ?></label></th>
					<td>
						<select id="pg360_sale_align" name="pg360_sale_align">
							<option value="left" <?php selected( Pg360_DB::get_option( 'pg360_sale_align' ), 'left' ); ?>><?php esc_html_e( 'Left', 'pg-360-generator' ); ?></option>
							<option value="right" <?php selected( Pg360_DB::get_option( 'pg360_sale_align' ), 'right' ); ?>><?php esc_html_e( 'Right', 'pg-360-generator' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th><label for="pg360_sale_color"><?php esc_html_e( 'Sale Badge Color', 'pg-360-generator' ); ?></label></th>
					<td><input id="pg360_sale_color" name="pg360_sale_color" class="pg360_color" value="<?php echo esc_attr( Pg360_DB::get_option( 'pg360_sale_color' ) ); ?>" /></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Delete Data on Uninstall', 'pg-360-generator' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="pg360_delete_data_on_uninstall" value="1" <?php checked( Pg360_DB::get_option( 'pg360_delete_data_on_uninstall' ), '1' ); ?> />
							<?php esc_html_e( 'Remove all 360° database tables and plugin settings when uninstalling the plugin.', 'pg-360-generator' ); ?>
						</label>
					</td>
				</tr>
			</table>
		<?php endif; ?>

		<div class="pg360-settings-actions">
			<button type="button" class="button button-secondary" id="pg360_setting_restore_default">
				<?php esc_html_e( 'Restore All Defaults', 'pg-360-generator' ); ?>
			</button>
			<?php submit_button( __( 'Save Changes', 'pg-360-generator' ), 'primary', 'submit', false ); ?>
		</div>
	</form>
</div>
