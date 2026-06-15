<?php
/**
 * Base REST controller with shared request helpers.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_REST_Controller_Base
 */
abstract class RT_Chat_REST_Controller_Base extends WP_REST_Controller {

	/**
	 * REST namespace for this plugin.
	 *
	 * @var string
	 */
	protected $namespace = RT_CHAT_REST_NAMESPACE;

	/**
	 * Get JSON body as array.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return array
	 */
	protected function get_json_params( WP_REST_Request $request ) {
		$params = $request->get_json_params();

		return is_array( $params ) ? $params : array();
	}

	/**
	 * JWT authentication permission callback.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return bool|WP_Error
	 */
	public function require_auth( WP_REST_Request $request ) {
		return RT_Chat_Auth_Middleware::authenticate_request( $request );
	}

	/**
	 * Get authenticated chat user or error.
	 *
	 * @return RT_Chat_Chat_User|WP_Error
	 */
	protected function current_user() {
		$user = RT_Chat_Auth_Middleware::get_current_chat_user();
		if ( ! $user ) {
			return RT_Chat_Response::error(
				'rt_chat_unauthorized',
				__( 'Authentication required.', 'realtime-chat-plugin' ),
				401
			);
		}
		return $user;
	}

	/**
	 * Send service result as REST response.
	 *
	 * @param array|WP_Error $result Service result.
	 * @param int            $status Success HTTP status.
	 * @return WP_REST_Response|WP_Error
	 */
	protected function respond( $result, $status = 200 ) {
		if ( is_wp_error( $result ) ) {
			$data   = $result->get_error_data();
			$code   = isset( $data['status'] ) ? (int) $data['status'] : 400;
			$extra  = is_array( $data ) ? $data : array();
			$fields = isset( $extra['fields'] ) ? $extra['fields'] : array();

			return new WP_REST_Response(
				array(
					'success' => false,
					'error'   => array(
						'code'    => $result->get_error_code(),
						'message' => $result->get_error_message(),
						'fields'  => $fields,
					),
				),
				$code
			);
		}

		return RT_Chat_Response::success( $result, $status );
	}
}
