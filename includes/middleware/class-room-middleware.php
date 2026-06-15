<?php
/**
 * Room membership authorization middleware.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Room_Middleware
 */
class RT_Chat_Room_Middleware {

	/**
	 * Ensure current user is a member of the room.
	 *
	 * @param int                  $room_id   Room ID.
	 * @param RT_Chat_Chat_User    $chat_user Current chat user.
	 * @param array<string>        $roles     Allowed roles (empty = any member).
	 * @return true|WP_Error
	 */
	public static function require_membership( $room_id, RT_Chat_Chat_User $chat_user, $roles = array() ) {
		$room = RT_Chat_Room_Repository::find_by_id( $room_id );
		if ( ! $room ) {
			return RT_Chat_Response::error(
				'rt_chat_room_not_found',
				__( 'Room not found.', 'realtime-chat-plugin' ),
				404
			);
		}

		$member = RT_Chat_Room_Member_Repository::find_member( $room_id, $chat_user->id );
		if ( ! $member ) {
			return RT_Chat_Response::error(
				'rt_chat_room_forbidden',
				__( 'You are not a member of this room.', 'realtime-chat-plugin' ),
				403
			);
		}

		if ( ! empty( $roles ) && ! in_array( $member->role, $roles, true ) ) {
			return RT_Chat_Response::error(
				'rt_chat_room_forbidden',
				__( 'You do not have permission for this action.', 'realtime-chat-plugin' ),
				403
			);
		}

		return true;
	}

	/**
	 * Ensure user can access room by ID from request param.
	 *
	 * @param WP_REST_Request   $request   Request.
	 * @param string            $param_key Parameter name (default room_id).
	 * @return true|WP_Error
	 */
	public static function require_membership_from_request( WP_REST_Request $request, $param_key = 'room_id' ) {
		$chat_user = RT_Chat_Auth_Middleware::get_current_chat_user();
		if ( ! $chat_user ) {
			return RT_Chat_Response::error(
				'rt_chat_unauthorized',
				__( 'Authentication required.', 'realtime-chat-plugin' ),
				401
			);
		}

		$room_id = (int) $request->get_param( $param_key );
		if ( $room_id <= 0 ) {
			$body = $request->get_json_params();
			if ( is_array( $body ) && ! empty( $body[ $param_key ] ) ) {
				$room_id = (int) $body[ $param_key ];
			}
		}

		if ( $room_id <= 0 ) {
			return RT_Chat_Response::error(
				'rt_chat_invalid_room',
				__( 'Valid room ID is required.', 'realtime-chat-plugin' ),
				400
			);
		}

		return self::require_membership( $room_id, $chat_user );
	}
}
