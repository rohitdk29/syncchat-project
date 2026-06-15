<?php
/**
 * Typing indicator service (transient-based).
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Typing_Service
 */
class RT_Chat_Typing_Service {

	/**
	 * Transient key prefix.
	 */
	const TRANSIENT_PREFIX = 'rt_chat_typing_';

	/**
	 * Start typing in a room.
	 *
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @param array             $data      Request data.
	 * @return array|WP_Error
	 */
	public static function start( RT_Chat_Chat_User $chat_user, array $data ) {
		$errors = RT_Chat_Validator::validate_typing( $data );
		if ( ! empty( $errors ) ) {
			return RT_Chat_Response::validation_error( $errors );
		}

		$room_id = (int) $data['room_id'];
		$check   = RT_Chat_Room_Middleware::require_membership( $room_id, $chat_user );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$key = self::get_room_key( $room_id );
		$typing = get_transient( $key );
		if ( ! is_array( $typing ) ) {
			$typing = array();
		}

		$typing[ $chat_user->id ] = array(
			'chat_user_id' => $chat_user->id,
			'display_name' => $chat_user->display_name,
			'started_at'   => time(),
		);

		set_transient( $key, $typing, RT_CHAT_TYPING_TTL );
		RT_Chat_Event_Broadcast_Service::typing(
			$room_id,
			'typing_start',
			array_values( $typing ),
			$chat_user->id
		);

		return array(
			'room_id' => $room_id,
			'typing'  => array_values( $typing ),
		);
	}

	/**
	 * Stop typing in a room.
	 *
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @param array             $data      Request data.
	 * @return array|WP_Error
	 */
	public static function stop( RT_Chat_Chat_User $chat_user, array $data ) {
		$errors = RT_Chat_Validator::validate_typing( $data );
		if ( ! empty( $errors ) ) {
			return RT_Chat_Response::validation_error( $errors );
		}

		$room_id = (int) $data['room_id'];
		$check   = RT_Chat_Room_Middleware::require_membership( $room_id, $chat_user );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$key    = self::get_room_key( $room_id );
		$typing = get_transient( $key );
		if ( is_array( $typing ) ) {
			unset( $typing[ $chat_user->id ] );
			if ( empty( $typing ) ) {
				delete_transient( $key );
			} else {
				set_transient( $key, $typing, RT_CHAT_TYPING_TTL );
			}
		}

		$typing_list = array_values( $typing ?? array() );
		RT_Chat_Event_Broadcast_Service::typing(
			$room_id,
			'typing_stop',
			$typing_list,
			$chat_user->id
		);

		return array( 'room_id' => $room_id, 'typing' => $typing_list );
	}

	/**
	 * Get users currently typing in a room.
	 *
	 * @param int $room_id Room ID.
	 * @return array
	 */
	public static function get_typing_users( $room_id ) {
		$typing = get_transient( self::get_room_key( $room_id ) );
		return is_array( $typing ) ? array_values( $typing ) : array();
	}

	/**
	 * @param int $room_id Room ID.
	 * @return string
	 */
	private static function get_room_key( $room_id ) {
		return self::TRANSIENT_PREFIX . $room_id;
	}
}
