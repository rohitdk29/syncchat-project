<?php
/**
 * Notification REST controller.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Notification_Controller
 */
class RT_Chat_Notification_Controller extends RT_Chat_REST_Controller_Base {

	/**
	 * Register notification routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/notifications',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_notifications' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/notifications/read',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'mark_read' ),
				'permission_callback' => array( $this, 'require_auth' ),
			)
		);
	}

	/**
	 * GET /notifications
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function list_notifications( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}

		$p           = RT_Chat_Pagination::from_request( $request );
		$unread_only = (bool) $request->get_param( 'unread_only' );

		return $this->respond(
			RT_Chat_Notification_Service::list_notifications( $user, $p['page'], $p['per_page'], $unread_only )
		);
	}

	/**
	 * PUT /notifications/read
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function mark_read( WP_REST_Request $request ) {
		$user = $this->current_user();
		if ( is_wp_error( $user ) ) {
			return $this->respond( $user, 401 );
		}
		return $this->respond(
			RT_Chat_Notification_Service::mark_read( $user, $this->get_json_params( $request ) )
		);
	}
}
