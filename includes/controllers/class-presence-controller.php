<?php
/**
 * Presence REST controller.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Presence_Controller
 */
class RT_Chat_Presence_Controller extends RT_Chat_REST_Controller_Base {

	/**
	 * Register presence routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/presence/ping',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'ping' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/presence/online-users',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'online_users' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);
	}

	/**
	 * POST /presence/ping
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function ping( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}

		RT_Chat_Presence_Service::sweep_stale_presence();

		return $this->respond( RT_Chat_Presence_Service::ping( $user ) );
	}

	/**
	 * GET /presence/online-users
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function online_users( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}
		return $this->respond( RT_Chat_Presence_Service::list_online_users() );
	}
}
