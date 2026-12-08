<?php
/**
 * REST API controller for PG 360° Generator.
 *
 * @since      3.0.0
 * @package    Pg360
 * @subpackage Pg360/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * REST API controller for the `pg360/v1` namespace.
 */
class Pg360_REST {

	const NAMESPACE = 'pg360/v1';

	/**
	 * Register REST API routes.
	 */
	public function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/projects',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_projects' ),
					'permission_callback' => array( $this, 'can_edit_posts' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_project' ),
					'permission_callback' => array( $this, 'can_manage_projects' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/projects/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_project' ),
					'permission_callback' => array( $this, 'can_edit_posts' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_project' ),
					'permission_callback' => array( $this, 'can_edit_project' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_project' ),
					'permission_callback' => array( $this, 'can_edit_project' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/projects/(?P<id>\d+)/duplicate',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'duplicate_project' ),
					'permission_callback' => array( $this, 'can_manage_projects' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/preview',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'preview' ),
					// Anyone who can embed a project may preview it; drafts need upload_files (checked in the callback).
					'permission_callback' => array( $this, 'can_edit_posts' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/projects/(?P<id>\d+)/annotations',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'add_annotation' ),
					'permission_callback' => array( $this, 'can_edit_project' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_all_annotations' ),
					'permission_callback' => array( $this, 'can_edit_project' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/projects/(?P<id>\d+)/annotations/(?P<annotation_id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_annotation' ),
					'permission_callback' => array( $this, 'can_edit_project' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/upload',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'upload_media' ),
					'permission_callback' => array( $this, 'can_upload_files' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/settings/restore',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'restore_settings' ),
					'permission_callback' => array( $this, 'can_manage_options' ),
				),
			)
		);
	}

	/**
	 * Permission: post authors+ can view projects in editor block picker.
	 */
	public function can_edit_posts() {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Permission: users who can upload/edit content can manage 360 projects.
	 */
	public function can_manage_projects() {
		return current_user_can( 'upload_files' );
	}

	/**
	 * Whether the current user may modify a given project.
	 *
	 * Uses core post capabilities on the `pg360_project` post type: Authors can
	 * edit their own projects, Editors and Administrators can edit all of them.
	 * Projects migrated from before 3.0.1 have no owner, so only users who can
	 * edit others' posts can change them.
	 *
	 * @since 3.0.1
	 *
	 * @param int $project_id Project ID.
	 * @return bool
	 */
	public static function user_can_edit_project( $project_id ) {
		$project_id = absint( $project_id );
		return Pg360_DB::is_project( $project_id )
			&& current_user_can( 'upload_files' )
			&& current_user_can( 'edit_post', $project_id );
	}

	/**
	 * Permission: modify the project in the route's {id}.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function can_edit_project( WP_REST_Request $request ) {
		$project_id = (int) $request['id'];
		if ( ! Pg360_DB::is_project( $project_id ) ) {
			return current_user_can( 'upload_files' )
				? new WP_Error( 'pg360_not_found', __( 'Project not found.', 'pg-360-generator' ), array( 'status' => 404 ) )
				: $this->forbidden();
		}
		$deletes_project = WP_REST_Server::DELETABLE === $request->get_method()
			&& 1 === preg_match( '#/projects/\d+/?$#', (string) $request->get_route() );
		if ( $deletes_project && ! current_user_can( 'delete_post', $project_id ) ) {
			return $this->forbidden();
		}
		return self::user_can_edit_project( $project_id ) ? true : $this->forbidden();
	}

	/**
	 * Add what the current user may do with a project (for the admin app).
	 *
	 * @param array<string, mixed>|null $project Project.
	 * @return array<string, mixed>|null
	 */
	public function with_permissions( $project ) {
		if ( is_array( $project ) ) {
			$project['CanEdit']   = self::user_can_edit_project( (int) $project['ID'] );
			$project['CanDelete'] = $project['CanEdit'] && current_user_can( 'delete_post', (int) $project['ID'] );
		}
		return $project;
	}

	/**
	 * Standard 403 error.
	 *
	 * @return WP_Error
	 */
	private function forbidden() {
		return new WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to edit this 360° project.', 'pg-360-generator' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * Permission: file upload capability.
	 */
	public function can_upload_files() {
		return current_user_can( 'upload_files' );
	}

	/**
	 * Permission: administrator capability for global settings.
	 */
	public function can_manage_options() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * List all 360 projects.
	 */
	public function get_projects() {
		return rest_ensure_response( array_map( array( $this, 'with_permissions' ), Pg360_DB::get_all_projects() ) );
	}

	/**
	 * Get single 360 project.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function get_project( WP_REST_Request $request ) {
		$project = Pg360_DB::get_project( (int) $request['id'] );
		if ( ! $project ) {
			return new WP_Error( 'pg360_not_found', __( 'Project not found.', 'pg-360-generator' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( $this->with_permissions( $project ) );
	}

	/**
	 * Create a new 360 project.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function create_project( WP_REST_Request $request ) {
		$params         = $request->get_json_params();
		$name           = isset( $params['ProjectName'] ) ? $params['ProjectName'] : '';
		$attachment_ids = isset( $params['attachment_ids'] ) ? (array) $params['attachment_ids'] : array();
		$overrides      = isset( $params['settings'] ) && is_array( $params['settings'] ) ? $params['settings'] : array();

		// The v4 editor sends the same payload as an update: `frames` plus settings and hotspots.
		if ( empty( $attachment_ids ) && isset( $params['frames'] ) && is_array( $params['frames'] ) ) {
			$attachment_ids = array_filter( array_map( 'absint', wp_list_pluck( array_filter( $params['frames'], 'is_array' ), 'attachment_id' ) ) );
		}

		$result = Pg360_DB::create_project( $name, $attachment_ids, $overrides );
		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 400 ) );
			return $result;
		}

		$rest = array_diff_key( (array) $params, array_flip( array( 'ProjectName', 'attachment_ids', 'frames', 'settings' ) ) );
		if ( $rest ) {
			Pg360_DB::update_project( $result, $rest );
		}

		$response = rest_ensure_response( $this->with_permissions( Pg360_DB::get_project( $result ) ) );
		$response->set_status( 201 );
		return $response;
	}

	/**
	 * Update project settings or frame order.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function update_project( WP_REST_Request $request ) {
		$id     = (int) $request['id'];
		$params = (array) $request->get_json_params();

		$result = Pg360_DB::update_project( $id, $params );
		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 400 ) );
			return $result;
		}

		return rest_ensure_response( $this->with_permissions( Pg360_DB::get_project( $id ) ) );
	}

	/**
	 * Delete a project.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function delete_project( WP_REST_Request $request ) {
		$id                 = (int) $request['id'];
		$delete_attachments = filter_var( $request->get_param( 'delete_attachments' ), FILTER_VALIDATE_BOOLEAN );

		if ( ! Pg360_DB::delete_project( $id, $delete_attachments ) ) {
			return new WP_Error( 'pg360_delete_failed', __( 'Could not delete project.', 'pg-360-generator' ), array( 'status' => 400 ) );
		}

		return rest_ensure_response(
			array(
				'deleted' => true,
				'id'      => $id,
			)
		);
	}

	/**
	 * Duplicate a project.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function duplicate_project( WP_REST_Request $request ) {
		if ( ! Pg360_DB::get_project( (int) $request['id'] ) ) {
			return new WP_Error( 'pg360_not_found', __( 'Project not found.', 'pg-360-generator' ), array( 'status' => 404 ) );
		}
		$result = Pg360_DB::duplicate_project( (int) $request['id'] );
		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 400 ) );
			return $result;
		}
		$response = rest_ensure_response( $this->with_permissions( Pg360_DB::get_project( $result ) ) );
		$response->set_status( 201 );
		return $response;
	}

	/**
	 * Render viewer markup for unsaved editor data or settings.
	 *
	 * Body: `project_id` (optional), and either draft project fields with
	 * `frames` and `hotspots`, or nothing to show the saved project. Users who
	 * can manage options may pass `settings` to preview global settings.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function preview( WP_REST_Request $request ) {
		$params     = (array) $request->get_json_params();
		$project_id = absint( $params['project_id'] ?? 0 );

		if ( ! empty( $params['settings'] ) && is_array( $params['settings'] ) && current_user_can( 'manage_options' ) ) {
			Pg360_Settings::override( $params['settings'] );
		}

		if ( isset( $params['frames'] ) ) {
			if ( ! $this->can_manage_projects() ) {
				Pg360_Settings::clear_overrides();
				return new WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to preview unsaved projects.', 'pg-360-generator' ), array( 'status' => rest_authorization_required_code() ) );
			}
			$project = Pg360_DB::preview_project( $params, $project_id );
		} else {
			$project = $project_id ? Pg360_DB::get_project( Pg360_DB::resolve_project_id( $project_id ) ) : null;
		}

		// Display options used by the block preview.
		$atts = array( 'is_preview' => true );
		if ( isset( $params['width'] ) ) {
			$atts['width'] = absint( $params['width'] );
		}
		if ( isset( $params['autoplay'] ) ) {
			$atts['autoplay'] = (bool) $params['autoplay'];
		}
		if ( ! empty( $params['ratio'] ) ) {
			$atts['ratio'] = (string) $params['ratio'];
		}

		$html = $project ? Pg360_Renderer::render( $project, $atts ) : '';
		Pg360_Settings::clear_overrides();

		return rest_ensure_response( array( 'html' => $html ) );
	}

	/**
	 * Add a hotspot annotation.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function add_annotation( WP_REST_Request $request ) {
		$project_id = (int) $request['id'];
		$params     = (array) $request->get_json_params();

		$ann_id = Pg360_DB::add_annotation( $project_id, $params );
		if ( is_wp_error( $ann_id ) ) {
			$ann_id->add_data( array( 'status' => 400 ) );
			return $ann_id;
		}

		return rest_ensure_response( $this->with_permissions( Pg360_DB::get_project( $project_id ) ) );
	}

	/**
	 * Delete all hotspot annotations for a project.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function delete_all_annotations( WP_REST_Request $request ) {
		$project_id = (int) $request['id'];
		Pg360_DB::delete_all_annotations( $project_id );
		return rest_ensure_response( $this->with_permissions( Pg360_DB::get_project( $project_id ) ) );
	}

	/**
	 * Delete single hotspot annotation.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function delete_annotation( WP_REST_Request $request ) {
		$project_id = (int) $request['id'];
		$ann_id     = (int) $request['annotation_id'];
		if ( ! Pg360_DB::delete_annotation( $project_id, $ann_id ) ) {
			return new WP_Error( 'pg360_not_found', __( 'Hotspot not found.', 'pg-360-generator' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( $this->with_permissions( Pg360_DB::get_project( $project_id ) ) );
	}

	/**
	 * Upload an image file into the WordPress Media Library.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function upload_media( WP_REST_Request $request ) {
		$files = $request->get_file_params();
		if ( empty( $files['file'] ) ) {
			return new WP_Error( 'pg360_no_file', __( 'No image file received.', 'pg-360-generator' ), array( 'status' => 400 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$file          = $files['file'];
		$allowed_mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'gif'          => 'image/gif',
			'webp'         => 'image/webp',
			'avif'         => 'image/avif',
		);

		$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], $allowed_mimes );
		if ( empty( $check['type'] ) ) {
			return new WP_Error( 'pg360_invalid_type', __( 'Only JPG, PNG, GIF, WebP, and AVIF images are allowed.', 'pg-360-generator' ), array( 'status' => 400 ) );
		}

		$_FILES['pg360_upload'] = $file;
		$attachment_id          = media_handle_upload( 'pg360_upload', 0 );

		if ( is_wp_error( $attachment_id ) ) {
			return new WP_Error( 'pg360_upload_failed', $attachment_id->get_error_message(), array( 'status' => 400 ) );
		}

		$meta = wp_get_attachment_metadata( $attachment_id );
		return rest_ensure_response(
			array(
				'id'       => (int) $attachment_id,
				'url'      => wp_get_attachment_url( $attachment_id ),
				'thumb'    => wp_get_attachment_image_url( $attachment_id, 'medium' ) ? wp_get_attachment_image_url( $attachment_id, 'medium' ) : wp_get_attachment_url( $attachment_id ),
				'filename' => basename( (string) get_attached_file( $attachment_id ) ),
				'width'    => isset( $meta['width'] ) ? (int) $meta['width'] : 0,
				'height'   => isset( $meta['height'] ) ? (int) $meta['height'] : 0,
			)
		);
	}

	/**
	 * Reset all global options to defaults.
	 */
	public function restore_settings() {
		Pg360_Settings::reset();
		return rest_ensure_response(
			array(
				'restored' => true,
				'settings' => Pg360_Settings::all(),
			)
		);
	}
}
