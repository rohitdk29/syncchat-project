<?php
/**
 * Long-poll events REST controller.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Event_Controller
 */
class RT_Chat_Event_Controller extends RT_Chat_REST_Controller_Base {

	/**
	 * Register event routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/events',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'poll' ),
				'permission_callback' => array( $this, 'require_auth' ),
				'args'                => array(
					'since'   => array(
						'type'              => 'integer',
						'default'           => 0,
						'sanitize_callback' => 'absint',
					),
					'room_id' => array(
						'type'              => 'integer',
						'default'           => 0,
						'sanitize_callback' => 'absint',
					),
					'timeout' => array(
						'type'              => 'integer',
						'default'           => RT_CHAT_POLL_TIMEOUT,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/events/ack',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'acknowledge' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);
	}

	/**
	 * GET /events — long poll.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function poll( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}

		// Prevent PHP max execution during hold.
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( RT_CHAT_POLL_TIMEOUT + 10 );
		}

		return $this->respond( RT_Chat_Event_Service::poll( $user, $request ) );
	}

	/**
	 * POST /events/ack — acknowledge delivered events.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function acknowledge( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}
		return $this->respond( RT_Chat_Event_Service::acknowledge_events( $user, $this->get_json_params( $request ) ) );
	}
}
