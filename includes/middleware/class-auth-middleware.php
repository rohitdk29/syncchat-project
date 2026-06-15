<?php
/**
 * JWT authentication middleware for protected REST routes.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Auth_Middleware
 */
class RT_Chat_Auth_Middleware {

	/**
	 * Authenticated chat user for current request.
	 *
	 * @var RT_Chat_Chat_User|null
	 */
	private static $current_chat_user = null;

	/**
	 * Decoded JWT payload for current request.
	 *
	 * @var array|null
	 */
	private static $token_payload = null;

	/**
	 * Permission callback — validates Bearer JWT.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return bool|WP_Error
	 */
	public static function authenticate_request( WP_REST_Request $request ) {
		self::reset();

		$token = self::extract_bearer_token( $request );
		if ( ! $token ) {
			return RT_Chat_Response::error(
				'rt_chat_token_missing',
				__( 'Authorization Bearer token is required.', 'realtime-chat-plugin' ),
				401
			);
		}

		$payload = RT_Chat_JWT_Service::validate_token( $token );
		if ( is_wp_error( $payload ) ) {
			return $payload;
		}

		$chat_user = RT_Chat_User_Repository::find_by_id( (int) $payload['chat_user_id'] );
		if ( ! $chat_user ) {
			return RT_Chat_Response::error(
				'rt_chat_user_not_found',
				__( 'Chat user profile not found.', 'realtime-chat-plugin' ),
				401
			);
		}

		// Ensure WP user still exists and is allowed to access chat.
		$wp_user = get_userdata( $chat_user->wp_user_id );
		if ( ! $wp_user || ! user_can( $wp_user, 'rt_chat_access' ) ) {
			return RT_Chat_Response::error(
				'rt_chat_forbidden',
				__( 'You do not have permission to access chat.', 'realtime-chat-plugin' ),
				403
			);
		}

		self::$token_payload     = $payload;
		self::$current_chat_user = $chat_user;

		// Set WordPress current user for hooks that rely on it.
		wp_set_current_user( $chat_user->wp_user_id );

		return true;
	}

	/**
	 * Get authenticated chat user.
	 *
	 * @return RT_Chat_Chat_User|null
	 */
	public static function get_current_chat_user() {
		return self::$current_chat_user;
	}

	/**
	 * Get decoded token payload.
	 *
	 * @return array|null
	 */
	public static function get_token_payload() {
		return self::$token_payload;
	}

	/**
	 * Extract Bearer token from Authorization header.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return string|null
	 */
	public static function extract_bearer_token( WP_REST_Request $request ) {
		$header = $request->get_header( 'authorization' );

		if ( empty( $header ) && ! empty( $_SERVER['HTTP_AUTHORIZATION'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$header = sanitize_text_field( wp_unslash( $_SERVER['HTTP_AUTHORIZATION'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}

		if ( empty( $header ) || ! preg_match( '/Bearer\s+(\S+)/i', $header, $matches ) ) {
			return null;
		}

		return $matches[1];
	}

	/**
	 * Reset per-request auth state.
	 *
	 * @return void
	 */
	private static function reset() {
		self::$current_chat_user = null;
		self::$token_payload     = null;
	}
}
