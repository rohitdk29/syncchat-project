<?php
/**
 * Room REST controller.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Room_Controller
 */
class RT_Chat_Room_Controller extends RT_Chat_REST_Controller_Base {

	/**
	 * Register room routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/rooms/create',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'create' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/rooms',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_rooms' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/rooms/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_room' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/rooms/join',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'join' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/rooms/leave',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'leave' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);
	}

	/**
	 * POST /rooms/create
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}
		return $this->respond( RT_Chat_Room_Service::create( $user, $this->get_json_params( $request ) ), 201 );
	}

	/**
	 * GET /rooms
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function list_rooms( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}
		$p = RT_Chat_Pagination::from_request( $request );
		return $this->respond( RT_Chat_Room_Service::list_rooms( $user, $p['page'], $p['per_page'] ) );
	}

	/**
	 * GET /rooms/{id}
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_room( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}
		return $this->respond( RT_Chat_Room_Service::get_room( $user, (int) $request['id'] ) );
	}

	/**
	 * POST /rooms/join
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function join( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}
		return $this->respond( RT_Chat_Room_Service::join( $user, $this->get_json_params( $request ) ) );
	}

	/**
	 * POST /rooms/leave
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function leave( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}
		return $this->respond( RT_Chat_Room_Service::leave( $user, $this->get_json_params( $request ) ) );
	}
}
