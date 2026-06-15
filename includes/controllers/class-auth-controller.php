<?php
/**
 * Authentication REST controller.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Auth_Controller
 */
class RT_Chat_Auth_Controller extends RT_Chat_REST_Controller_Base {

	/**
	 * Register auth routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/auth/register',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'register' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			$this->namespace,
			'/auth/login',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'login' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			$this->namespace,
			'/auth/logout',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'logout' ),
				'permission_callback' => array( 'RT_Chat_Auth_Middleware', 'authenticate_request' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/auth/refresh',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'refresh' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			$this->namespace,
			'/auth/me',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'me' ),
				'permission_callback' => array( 'RT_Chat_Auth_Middleware', 'authenticate_request' ),
			)
		);
	}

	/**
	 * POST /auth/register
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function register( WP_REST_Request $request ) {
		$result = RT_Chat_Auth_Service::register( $this->get_json_params( $request ) );
		return $this->respond( $result, 201 );
	}

	/**
	 * POST /auth/login
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function login( WP_REST_Request $request ) {
		$result = RT_Chat_Auth_Service::login( $this->get_json_params( $request ) );
		return $this->respond( $result, 200 );
	}

	/**
	 * POST /auth/logout
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function logout( WP_REST_Request $request ) {
		$chat_user = RT_Chat_Auth_Middleware::get_current_chat_user();
		$result    = RT_Chat_Auth_Service::logout( $chat_user );
		return $this->respond( $result, 200 );
	}

	/**
	 * POST /auth/refresh
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function refresh( WP_REST_Request $request ) {
		$result = RT_Chat_Auth_Service::refresh( $this->get_json_params( $request ) );
		return $this->respond( $result, 200 );
	}

	/**
	 * GET /auth/me
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function me( WP_REST_Request $request ) {
		$chat_user = RT_Chat_Auth_Middleware::get_current_chat_user();
		$result    = RT_Chat_Auth_Service::me( $chat_user );
		return $this->respond( $result, 200 );
	}
}
