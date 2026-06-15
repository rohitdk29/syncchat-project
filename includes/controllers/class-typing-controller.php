<?php
/**
 * Typing indicator REST controller.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Typing_Controller
 */
class RT_Chat_Typing_Controller extends RT_Chat_REST_Controller_Base {

	/**
	 * Register typing routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/typing/start',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'start' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/typing/stop',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'stop' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);
	}

	/**
	 * POST /typing/start
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function start( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}
		return $this->respond( RT_Chat_Typing_Service::start( $user, $this->get_json_params( $request ) ) );
	}

	/**
	 * POST /typing/stop
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function stop( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}
		return $this->respond( RT_Chat_Typing_Service::stop( $user, $this->get_json_params( $request ) ) );
	}
}
