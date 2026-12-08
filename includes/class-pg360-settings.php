<?php
/**
 * Global settings stored in a single option.
 *
 * Versions up to 3.x kept about 45 separate `pg360_*` options. 4.0 stores them
 * in one `pg360_settings` option with a JSON schema, exposed through the core
 * `/wp/v2/settings` endpoint for the admin app. The uninstall preference stays
 * a separate option so "Reset to defaults" never changes it.
 *
 * @since      4.0.0
 * @package    Pg360
 * @subpackage Pg360/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Reads, validates and migrates the global settings.
 */
class Pg360_Settings {

	const OPTION = 'pg360_settings';

	const UNINSTALL_OPTION = 'pg360_delete_data_on_uninstall';

	/**
	 * Request-level cache.
	 *
	 * @var array<string, mixed>|null
	 */
	private static $cache = null;

	/**
	 * Temporary overrides (used by the settings preview).
	 *
	 * @var array<string, mixed>
	 */
	private static $overrides = array();

	/**
	 * Setting definitions: key => [type, default, legacy option, extra].
	 *
	 * Types: string, int, number, bool, color, enum. For int/number, extra is
	 * [min, max]; for enum, extra is the allowed values.
	 *
	 * @return array<string, array{0: string, 1: mixed, 2: string, 3?: array<int, mixed>}>
	 */
	public static function schema() {
		return array(
			// Defaults for new projects.
			'defaultTitle'       => array( 'string', 'Project', 'pg360_project_name' ),
			'width'              => array( 'int', 100, 'pg360_image_width', array( 10, 100 ) ),
			'height'             => array( 'int', 100, 'pg360_image_height', array( 10, 100 ) ),
			'speed'              => array( 'int', 35, 'pg360_rotation_speed', array( 0, 100 ) ),
			'preloaderHeight'    => array( 'int', 3, 'pg360_loadingbar_width', array( 1, 10 ) ),
			'rows'               => array( 'int', 1, 'pg360_no_of_vertical_layer', array( 1, 20 ) ),
			'loopType'           => array( 'enum', 'loops', 'pg360_type360', array( 'loops', 'non-loop' ) ),
			'interactive'        => array( 'bool', true, 'pg360_interactive' ),
			'gyroscope'          => array( 'bool', true, 'pg360_responsive' ),
			'hoverSpin'          => array( 'bool', false, 'pg360_click_free' ),
			'controls'           => array( 'bool', true, 'pg360_control_button' ),
			'reverse'            => array( 'bool', false, 'pg360_inverse' ),
			'clickToLoad'        => array( 'bool', false, 'pg360_shy' ),
			'wheel'              => array( 'bool', true, 'pg360_wheelable' ),
			'disableRightClick'  => array( 'bool', false, 'pg360_DRC' ),
			'zoom'               => array( 'bool', true, 'pg360_enable_zoom' ),
			'showTooltip'        => array( 'bool', true, 'pg360_display_mouse_hint' ),
			'tooltip'            => array( 'string', '', 'pg360_mouse_hint' ),
			'showHint'           => array( 'bool', true, 'pg360_display_360Hint' ),
			'hint'               => array( 'string', 'Drag to Rotate', 'pg360_360Hint' ),
			// Watermark.
			'watermark'          => array( 'bool', false, 'pg360_watermark_chkbox' ),
			'watermarkText'      => array( 'string', '', 'pg360_watermark' ),
			'watermarkColor'     => array( 'color', '#696969', 'pg360_watermark_color' ),
			'watermarkSize'      => array( 'int', 35, 'pg360_watermark_size', array( 10, 100 ) ),
			'watermarkPosition'  => array( 'enum', 'center', 'pg360_watermark_position', array( 'top', 'center', 'bottom' ) ),
			'watermarkOpacity'   => array( 'number', 0.5, 'pg360_watermark_opacity', array( 0.05, 1 ) ),
			'watermarkAngle'     => array( 'int', 0, 'pg360_watermark_angle', array( -180, 180 ) ),
			// Look.
			'controlsColor'      => array( 'color', '#1e293b', 'pg360_ctl_btn_color' ),
			'controlsBackground' => array( 'color', '#ffffff', 'pg360_ctl_background_color' ),
			'accentColor'        => array( 'color', '#ff4500', 'pg360_preloader_color' ),
			'hintColor'          => array( 'color', '#ffffff', 'pg360_360Hint_color' ),
			'hintBackground'     => array( 'color', '#0f172a', 'pg360_360Hint_background_color' ),
			// E-commerce.
			'saleAlign'          => array( 'enum', 'left', 'pg360_sale_align', array( 'left', 'right' ) ),
			'saleColor'          => array( 'color', '#ef4444', 'pg360_sale_color' ),
			// Hotspots.
			'hotspotAllFrames'   => array( 'bool', false, 'pg360_annotation_view' ),
			'hotspotColor'       => array( 'color', '#ff4500', 'pg360_annotation_icon_color' ),
			'hotspotTitleSize'   => array( 'int', 14, 'pg360_annotation_title_size', array( 10, 32 ) ),
			'hotspotTitleColor'  => array( 'color', '#ffffff', 'pg360_annotation_title_color' ),
			'hotspotTextSize'    => array( 'int', 13, 'pg360_annotation_text_size', array( 10, 28 ) ),
			'hotspotTextColor'   => array( 'color', '#e2e8f0', 'pg360_annotation_text_color' ),
			'hotspotBackground'  => array( 'color', '#0f172a', 'pg360_annotation_background_color' ),
		);
	}

	/**
	 * Default values.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		$defaults = array();
		foreach ( self::schema() as $key => $def ) {
			$defaults[ $key ] = $def[1];
		}
		$defaults['hint'] = __( 'Drag to Rotate', 'pg-360-generator' );
		return $defaults;
	}

	/**
	 * Register the option (with REST schema) on `init`.
	 */
	public static function register() {
		$properties = array();
		foreach ( self::schema() as $key => $def ) {
			$prop = array( 'type' => self::json_type( $def[0] ) );
			if ( 'enum' === $def[0] ) {
				$prop['enum'] = $def[3];
			}
			if ( in_array( $def[0], array( 'int', 'number' ), true ) ) {
				$prop['minimum'] = $def[3][0];
				$prop['maximum'] = $def[3][1];
			}
			$properties[ $key ] = $prop;
		}

		register_setting(
			'pg360',
			self::OPTION,
			array(
				'type'              => 'object',
				'description'       => __( '360° Generator settings.', 'pg-360-generator' ),
				'default'           => self::defaults(),
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'show_in_rest'      => array(
					'schema' => array(
						'type'                 => 'object',
						'properties'           => $properties,
						'additionalProperties' => false,
					),
				),
			)
		);

		register_setting(
			'pg360',
			self::UNINSTALL_OPTION,
			array(
				'type'              => 'boolean',
				'description'       => __( 'Delete all 360° Generator data when the plugin is deleted.', 'pg-360-generator' ),
				'default'           => false,
				'sanitize_callback' => array( __CLASS__, 'to_bool' ),
				'show_in_rest'      => array(
					'name'   => 'pg360_delete_data_on_uninstall',
					'schema' => array( 'type' => 'boolean' ),
				),
			)
		);

		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'flush' ) );
		add_action( 'add_option_' . self::OPTION, array( __CLASS__, 'flush' ) );
	}

	/**
	 * JSON schema type for a setting type.
	 *
	 * @param string $type Setting type.
	 * @return string
	 */
	private static function json_type( $type ) {
		switch ( $type ) {
			case 'int':
				return 'integer';
			case 'number':
				return 'number';
			case 'bool':
				return 'boolean';
			default:
				return 'string';
		}
	}

	/**
	 * All settings (validated, with defaults filled in).
	 *
	 * @return array<string, mixed>
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$stored = get_option( self::OPTION, null );
			if ( ! is_array( $stored ) ) {
				$stored = self::migrate();
			}
			self::$cache = self::sanitize( $stored );
		}
		return array_merge( self::$cache, self::$overrides );
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : null;
	}

	/**
	 * Use different values for the rest of the request (settings preview).
	 *
	 * @param array<string, mixed> $values Unsanitized values.
	 */
	public static function override( $values ) {
		$clean           = self::sanitize( array_merge( self::all(), (array) $values ) );
		self::$overrides = array_intersect_key( $clean, (array) $values );
	}

	/**
	 * Drop temporary overrides.
	 */
	public static function clear_overrides() {
		self::$overrides = array();
	}

	/**
	 * Forget the request cache.
	 */
	public static function flush() {
		self::$cache = null;
	}

	/**
	 * Restore defaults (the uninstall preference is not touched).
	 */
	public static function reset() {
		update_option( self::OPTION, self::defaults() );
		self::flush();
	}

	/**
	 * Validate a settings array. Unknown keys are dropped, missing keys get defaults.
	 *
	 * @param mixed $input Raw settings.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$clean    = array();

		foreach ( self::schema() as $key => $def ) {
			$value = array_key_exists( $key, $input ) ? $input[ $key ] : $defaults[ $key ];
			switch ( $def[0] ) {
				case 'int':
					$value = is_numeric( $value ) ? (int) round( (float) $value ) : $defaults[ $key ];
					$value = max( $def[3][0], min( $def[3][1], $value ) );
					break;
				case 'number':
					$value = is_numeric( $value ) ? (float) $value : $defaults[ $key ];
					$value = max( $def[3][0], min( $def[3][1], $value ) );
					break;
				case 'bool':
					$value = self::to_bool( $value );
					break;
				case 'color':
					$color = sanitize_hex_color( (string) $value );
					$value = $color ? $color : $defaults[ $key ];
					break;
				case 'enum':
					$value = in_array( $value, $def[3], true ) ? $value : $defaults[ $key ];
					break;
				default:
					$value = mb_substr( sanitize_text_field( (string) $value ), 0, 120 );
			}
			$clean[ $key ] = $value;
		}

		return $clean;
	}

	/**
	 * Build settings from the 2.x/3.x options and store them.
	 *
	 * The old options are left in place (uninstall removes every `pg360_*`
	 * option), so downgrading to 3.x keeps working.
	 *
	 * @return array<string, mixed>
	 */
	public static function migrate() {
		$settings = self::defaults();
		foreach ( self::schema() as $key => $def ) {
			$legacy = get_option( $def[2], null );
			if ( null !== $legacy && false !== $legacy && '' !== $legacy ) {
				$settings[ $key ] = $legacy;
			} elseif ( 'string' === $def[0] && '' === $legacy ) {
				$settings[ $key ] = '';
			}
		}
		$settings = self::sanitize( $settings );
		update_option( self::OPTION, $settings );
		self::flush();
		return $settings;
	}

	/**
	 * Value for a 3.x option name (used by older code paths).
	 *
	 * Booleans come back as '1'/'0' like they used to.
	 *
	 * @param string $legacy_key Option name such as `pg360_watermark`.
	 * @return mixed|null Null when the name is not a known setting.
	 */
	public static function get_legacy( $legacy_key ) {
		if ( self::UNINSTALL_OPTION === $legacy_key ) {
			return self::to_bool( get_option( self::UNINSTALL_OPTION, '0' ) ) ? '1' : '0';
		}
		foreach ( self::schema() as $key => $def ) {
			if ( $def[2] === $legacy_key ) {
				$value = self::get( $key );
				return 'bool' === $def[0] ? ( $value ? '1' : '0' ) : $value;
			}
		}
		return null;
	}

	/**
	 * Interpret checkbox-style values.
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	public static function to_bool( $value ) {
		if ( is_string( $value ) ) {
			return in_array( strtolower( $value ), array( '1', 'true', 'on', 'yes' ), true );
		}
		return (bool) $value;
	}
}
