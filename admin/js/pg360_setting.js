/**
 * PG 360° Generator - Settings Page Scripts
 *
 * @since 3.0.0
 */
jQuery(document).ready(function ($) {
	$('.pg360_color').wpColorPicker();

	$('#pg360_setting_restore_default').on('click', async function (e) {
		e.preventDefault();
		if (!window.confirm('Restore all 360° Generator settings to their factory defaults?')) {
			return;
		}
		try {
			await wp.apiFetch({
				path: '/pg360/v1/settings/restore',
				method: 'POST',
			});
			window.location.reload();
		} catch (err) {
			window.alert(err.message || 'Could not restore defaults.');
		}
	});
});
