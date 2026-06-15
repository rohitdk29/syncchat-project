<?php
/**
 * User REST controller — search and profiles.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_User_Controller
 */
class RT_Chat_User_Controller extends RT_Chat_REST_Controller_Base {

	/**
	 * Register user routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/users/search',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'search' ),
				'permission_callback' => array( $this, 'require_auth' ),
				'args'                => array(
					'q' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/users/me',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_me' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/users/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_profile' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);
	}

	/**
	 * GET /users/search?q=
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function search( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}

		$query = sanitize_text_field( (string) $request->get_param( 'q' ) );
		if ( strlen( $query ) < 2 ) {
			return $this->respond(
				RT_Chat_Response::validation_error(
					array( 'q' => __( 'Search query must be at least 2 characters.', 'realtime-chat-plugin' ) )
				),
				422
			);
		}

		$p = RT_Chat_Pagination::from_request( $request );
		return $this->respond( RT_Chat_User_Service::search( $query, $p['page'], $p['per_page'] ) );
	}

	/**
	 * GET /users/{id}
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_profile( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}
		return $this->respond( RT_Chat_User_Service::get_profile( (int) $request['id'] ) );
	}

	/**
	 * PUT /users/me — update profile.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_me( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}
		return $this->respond(
			RT_Chat_User_Service::update_me( $user, $this->get_json_params( $request ) )
		);
	}
}
