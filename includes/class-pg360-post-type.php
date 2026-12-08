<?php
/**
 * Registers the 360° project post type and its meta.
 *
 * @since      4.0.0
 * @package    Pg360
 * @subpackage Pg360/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * The `pg360_project` post type stores each 360° project.
 *
 * Ownership, permissions, revisions-ready storage, export/import, and multisite
 * come from WordPress core. Frames, settings, and hotspots live in post meta:
 *
 * - `_pg360_frames`   Ordered frames. Each item has a stable `key` and either an
 *                     `attachment_id`, or a `url`/`width`/`height` for frames
 *                     imported from version 2.x that have no attachment.
 * - `_pg360_config`   Viewer settings (same keys as the 3.x project row).
 * - `_pg360_hotspots` Hotspots. `x`/`y` are percentages of the frame image
 *                     (not of the viewer box), so pins stay on the product at
 *                     any size or aspect ratio. Panorama hotspots use the
 *                     visible viewport instead.
 * - `_pg360_legacy_id` / `_pg360_legacy_tag` keep 3.x IDs and
 *                     `[prodgraphy-Name]` shortcodes working.
 */
class Pg360_Post_Type {

	const POST_TYPE = 'pg360_project';

	/**
	 * Register the post type and meta. Hooked to `init`.
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'           => array(
					'name'          => __( '360° Projects', 'pg-360-generator' ),
					'singular_name' => __( '360° Project', 'pg-360-generator' ),
				),
				'public'           => false,
				'show_ui'          => false,
				'show_in_rest'     => true,
				'rest_base'        => 'pg360-projects',
				'supports'         => array( 'title', 'author', 'custom-fields' ),
				'capability_type'  => 'post',
				'map_meta_cap'     => true,
				'capabilities'     => array(
					// Creating a project means uploading frames.
					'create_posts' => 'upload_files',
				),
				'can_export'       => true,
				'delete_with_user' => false,
			)
		);

		$auth = static function ( $allowed, $meta_key, $post_id ) {
			return current_user_can( 'edit_post', $post_id ) && current_user_can( 'upload_files' );
		};

		register_post_meta(
			self::POST_TYPE,
			'_pg360_frames',
			array(
				'type'          => 'array',
				'single'        => true,
				'default'       => array(),
				'auth_callback' => $auth,
				'show_in_rest'  => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array(
							'type'                 => 'object',
							'additionalProperties' => false,
							'properties'           => array(
								'key'           => array( 'type' => 'string' ),
								'attachment_id' => array(
									'type'    => 'integer',
									'minimum' => 0,
								),
								'url'           => array(
									'type'   => 'string',
									'format' => 'uri',
								),
								'width'         => array(
									'type'    => 'integer',
									'minimum' => 0,
								),
								'height'        => array(
									'type'    => 'integer',
									'minimum' => 0,
								),
							),
						),
					),
				),
			)
		);

		register_post_meta(
			self::POST_TYPE,
			'_pg360_config',
			array(
				'type'          => 'object',
				'single'        => true,
				'default'       => array(),
				'auth_callback' => $auth,
				'show_in_rest'  => array(
					'schema' => array(
						'type'                 => 'object',
						'additionalProperties' => true,
					),
				),
			)
		);

		register_post_meta(
			self::POST_TYPE,
			'_pg360_hotspots',
			array(
				'type'          => 'array',
				'single'        => true,
				'default'       => array(),
				'auth_callback' => $auth,
				'show_in_rest'  => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array(
							'type'                 => 'object',
							'additionalProperties' => true,
							'properties'           => array(
								'id'         => array( 'type' => 'integer' ),
								'title'      => array( 'type' => 'string' ),
								'text'       => array( 'type' => 'string' ),
								'icon'       => array( 'type' => 'string' ),
								'url'        => array( 'type' => 'string' ),
								'frame'      => array(
									'type'    => 'integer',
									'minimum' => 0,
								),
								'row'        => array(
									'type'    => 'integer',
									'minimum' => 0,
								),
								'x'          => array(
									'type'    => 'number',
									'minimum' => 0,
									'maximum' => 100,
								),
								'y'          => array(
									'type'    => 'number',
									'minimum' => 0,
									'maximum' => 100,
								),
								'all_frames' => array( 'type' => 'boolean' ),
								'display'    => array( 'type' => 'boolean' ),
							),
						),
					),
				),
			)
		);

		foreach ( array(
			'_pg360_legacy_id'  => 'integer',
			'_pg360_legacy_tag' => 'string',
		) as $key => $type ) {
			register_post_meta(
				self::POST_TYPE,
				$key,
				array(
					'type'          => $type,
					'single'        => true,
					'auth_callback' => '__return_false',
					'show_in_rest'  => false,
				)
			);
		}
	}
}
