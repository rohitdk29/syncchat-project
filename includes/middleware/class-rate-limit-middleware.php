<?php
/**
 * Rate limiting middleware for login attempts.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Rate_Limit_Middleware
 */
class RT_Chat_Rate_Limit_Middleware {

	/**
	 * Check whether login is rate limited for IP and login identifier.
	 *
	 * @param string $login Username or email used for login.
	 * @return true|WP_Error True if allowed, WP_Error if blocked.
	 */
	public static function check_login_allowed( $login ) {
		$ip_key   = 'rt_chat_login_ip_' . md5( self::get_client_ip() );
		$user_key = 'rt_chat_login_user_' . md5( strtolower( $login ) );

		$ip_attempts   = (int) get_transient( $ip_key );
		$user_attempts = (int) get_transient( $user_key );

		if ( $ip_attempts >= RT_CHAT_LOGIN_RATE_LIMIT || $user_attempts >= RT_CHAT_LOGIN_RATE_LIMIT ) {
			return RT_Chat_Response::error(
				'rt_chat_rate_limited',
				__( 'Too many login attempts. Please try again later.', 'realtime-chat-plugin' ),
				429,
				array( 'retry_after' => RT_CHAT_LOGIN_RATE_WINDOW )
			);
		}

		return true;
	}

	/**
	 * Record a failed login attempt.
	 *
	 * @param string $login Username or email.
	 * @return void
	 */
	public static function record_failed_login( $login ) {
		self::increment_attempt( 'rt_chat_login_ip_' . md5( self::get_client_ip() ) );
		self::increment_attempt( 'rt_chat_login_user_' . md5( strtolower( $login ) ) );
	}

	/**
	 * Clear rate limit counters after successful login.
	 *
	 * @param string $login Username or email.
	 * @return void
	 */
	public static function clear_login_attempts( $login ) {
		delete_transient( 'rt_chat_login_ip_' . md5( self::get_client_ip() ) );
		delete_transient( 'rt_chat_login_user_' . md5( strtolower( $login ) ) );
	}

	/**
	 * Increment attempt counter transient.
	 *
	 * @param string $key Transient key.
	 * @return void
	 */
	private static function increment_attempt( $key ) {
		$attempts = (int) get_transient( $key );
		++$attempts;

		set_transient( $key, $attempts, RT_CHAT_LOGIN_RATE_WINDOW );
	}

	/**
	 * Resolve client IP for rate limiting.
	 *
	 * @return string
	 */
	private static function get_client_ip() {
		if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$ips = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			return trim( $ips[0] );
		}

		if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			return sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}

		return '0.0.0.0';
	}

	/**
	 * Rate limit message sending per chat user.
	 *
	 * @param int $chat_user_id Chat user ID.
	 * @return true|WP_Error
	 */
	public static function check_message_send_allowed( $chat_user_id ) {
		$key      = 'rt_chat_msg_' . $chat_user_id;
		$attempts = (int) get_transient( $key );

		if ( $attempts >= RT_CHAT_MESSAGE_RATE_LIMIT ) {
			return RT_Chat_Response::error(
				'rt_chat_rate_limited',
				__( 'You are sending messages too quickly. Please slow down.', 'realtime-chat-plugin' ),
				429
			);
		}

		set_transient( $key, $attempts + 1, 60 );
		return true;
	}

	/**
	 * Rate limit long-poll requests per user.
	 *
	 * @param int $chat_user_id Chat user ID.
	 * @return true|WP_Error
	 */
	public static function check_poll_allowed( $chat_user_id ) {
		$key      = 'rt_chat_poll_' . (int) $chat_user_id;
		$attempts = (int) get_transient( $key );

		if ( $attempts >= RT_CHAT_POLL_RATE_LIMIT ) {
			return RT_Chat_Response::error(
				'rt_chat_rate_limited',
				__( 'Too many polling requests. Please wait.', 'realtime-chat-plugin' ),
				429
			);
		}

		set_transient( $key, $attempts + 1, 60 );
		return true;
	}
}
