<?php
/**
 * Request validation helpers for auth endpoints.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Validator
 */
class RT_Chat_Validator {

	/**
	 * Validate registration payload.
	 *
	 * @param array $data Request data.
	 * @return array<string, string> Empty array if valid, else field errors.
	 */
	public static function validate_register( $data ) {
		$errors = array();

		$username = isset( $data['username'] ) ? sanitize_user( $data['username'], true ) : '';
		$email    = isset( $data['email'] ) ? sanitize_email( $data['email'] ) : '';
		$password = isset( $data['password'] ) ? (string) $data['password'] : '';

		if ( empty( $username ) || strlen( $username ) < 3 ) {
			$errors['username'] = __( 'Username must be at least 3 characters.', 'realtime-chat-plugin' );
		} elseif ( username_exists( $username ) ) {
			$errors['username'] = __( 'Username is already taken.', 'realtime-chat-plugin' );
		}

		if ( empty( $email ) || ! is_email( $email ) ) {
			$errors['email'] = __( 'A valid email address is required.', 'realtime-chat-plugin' );
		} elseif ( email_exists( $email ) ) {
			$errors['email'] = __( 'Email is already registered.', 'realtime-chat-plugin' );
		}

		if ( strlen( $password ) < 8 ) {
			$errors['password'] = __( 'Password must be at least 8 characters.', 'realtime-chat-plugin' );
		}

		if ( ! empty( $data['display_name'] ) && strlen( (string) $data['display_name'] ) > 100 ) {
			$errors['display_name'] = __( 'Display name cannot exceed 100 characters.', 'realtime-chat-plugin' );
		}

		return $errors;
	}

	/**
	 * Validate login payload.
	 *
	 * @param array $data Request data.
	 * @return array<string, string> Field errors.
	 */
	public static function validate_login( $data ) {
		$errors = array();

		$login    = isset( $data['login'] ) ? sanitize_text_field( $data['login'] ) : '';
		$password = isset( $data['password'] ) ? (string) $data['password'] : '';

		if ( empty( $login ) ) {
			$errors['login'] = __( 'Username or email is required.', 'realtime-chat-plugin' );
		}

		if ( empty( $password ) ) {
			$errors['password'] = __( 'Password is required.', 'realtime-chat-plugin' );
		}

		return $errors;
	}

	/**
	 * Validate refresh token payload.
	 *
	 * @param array $data Request data.
	 * @return array<string, string> Field errors.
	 */
	public static function validate_refresh( $data ) {
		$errors = array();

		if ( empty( $data['refresh_token'] ) ) {
			$errors['refresh_token'] = __( 'Refresh token is required.', 'realtime-chat-plugin' );
		}

		return $errors;
	}

	/**
	 * Validate room create payload.
	 *
	 * @param array $data Request data.
	 * @return array<string, string>
	 */
	public static function validate_room_create( $data ) {
		$errors = array();
		$type   = isset( $data['type'] ) ? sanitize_text_field( $data['type'] ) : 'group';

		if ( ! in_array( $type, array( 'dm', 'group' ), true ) ) {
			$errors['type'] = __( 'Room type must be dm or group.', 'realtime-chat-plugin' );
		}

		if ( 'dm' === $type ) {
			if ( empty( $data['target_user_id'] ) ) {
				$errors['target_user_id'] = __( 'Target user is required for DM.', 'realtime-chat-plugin' );
			}
		} else {
			if ( empty( $data['name'] ) ) {
				$errors['name'] = __( 'Group name is required.', 'realtime-chat-plugin' );
			}
		}

		return $errors;
	}

	/**
	 * Validate message send payload.
	 *
	 * @param array $data Request data.
	 * @return array<string, string>
	 */
	public static function validate_message_send( $data ) {
		$errors = array();

		if ( empty( $data['room_id'] ) ) {
			$errors['room_id'] = __( 'Room ID is required.', 'realtime-chat-plugin' );
		}

		$body = isset( $data['body'] ) ? trim( (string) $data['body'] ) : '';
		if ( '' === $body ) {
			$errors['body'] = __( 'Message body cannot be empty.', 'realtime-chat-plugin' );
		} elseif ( strlen( $body ) > 10000 ) {
			$errors['body'] = __( 'Message is too long.', 'realtime-chat-plugin' );
		}

		return $errors;
	}

	/**
	 * Validate room join/leave payload.
	 *
	 * @param array $data Request data.
	 * @return array<string, string>
	 */
	public static function validate_room_action( $data ) {
		$errors = array();
		if ( empty( $data['room_id'] ) ) {
			$errors['room_id'] = __( 'Room ID is required.', 'realtime-chat-plugin' );
		}
		return $errors;
	}

	/**
	 * Validate mark messages read payload.
	 *
	 * @param array $data Request data.
	 * @return array<string, string>
	 */
	public static function validate_message_read( $data ) {
		$errors = array();
		if ( empty( $data['room_id'] ) ) {
			$errors['room_id'] = __( 'Room ID is required.', 'realtime-chat-plugin' );
		}
		if ( empty( $data['message_id'] ) ) {
			$errors['message_id'] = __( 'Message ID is required.', 'realtime-chat-plugin' );
		}
		return $errors;
	}

	/**
	 * Validate typing payload.
	 *
	 * @param array $data Request data.
	 * @return array<string, string>
	 */
	public static function validate_typing( $data ) {
		$errors = array();
		if ( empty( $data['room_id'] ) ) {
			$errors['room_id'] = __( 'Room ID is required.', 'realtime-chat-plugin' );
		}
		return $errors;
	}
}
