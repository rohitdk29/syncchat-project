<?php
/**
 * Standardized REST API response helpers.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Response
 */
class RT_Chat_Response {

	/**
	 * Build a successful REST response.
	 *
	 * @param mixed $data   Response payload.
	 * @param int   $status HTTP status code.
	 * @return WP_REST_Response
	 */
	public static function success( $data, $status = 200 ) {
		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => $data,
			),
			$status
		);
	}

	/**
	 * Build an error REST response.
	 *
	 * @param string $code    Machine-readable error code.
	 * @param string $message Human-readable message.
	 * @param int    $status  HTTP status code.
	 * @param array  $extra   Additional error fields.
	 * @return WP_Error
	 */
	public static function error( $code, $message, $status = 400, $extra = array() ) {
		$data = array_merge(
			array(
				'status' => $status,
			),
			$extra
		);

		return new WP_Error( $code, $message, $data );
	}

	/**
	 * Convert validation errors to a single WP_Error.
	 *
	 * @param array<string, string> $errors Field => message map.
	 * @return WP_Error
	 */
	public static function validation_error( $errors ) {
		return self::error(
			'rt_chat_validation_failed',
			__( 'Validation failed.', 'realtime-chat-plugin' ),
			422,
			array( 'fields' => $errors )
		);
	}
}
