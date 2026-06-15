<?php
/**
 * Message REST controller.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Message_Controller
 */
class RT_Chat_Message_Controller extends RT_Chat_REST_Controller_Base {

	/**
	 * Register message routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/messages/send',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'send' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/messages/history',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'history' ),
				'permission_callback' => array( $this, 'require_auth' ),
				'args'                => array(
					'room_id' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/messages/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/messages/read',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'mark_read' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);
	}

	/**
	 * POST /messages/send
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function send( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}
		return $this->respond( RT_Chat_Message_Service::send( $user, $this->get_json_params( $request ) ), 201 );
	}

	/**
	 * GET /messages/history
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function history( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}
		return $this->respond( RT_Chat_Message_Service::history( $user, $request ) );
	}

	/**
	 * DELETE /messages/{id}
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}
		return $this->respond( RT_Chat_Message_Service::delete( $user, (int) $request['id'] ) );
	}

	/**
	 * PUT /messages/read
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function mark_read( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}
		return $this->respond( RT_Chat_Message_Service::mark_read( $user, $this->get_json_params( $request ) ) );
	}
}
