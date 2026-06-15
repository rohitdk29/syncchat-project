<?php
/**
 * Message service — send, history, delete, read receipts.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Message_Service
 */
class RT_Chat_Message_Service {

	/**
	 * Send a message to a room.
	 *
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @param array             $data      Request data.
	 * @return array|WP_Error
	 */
	public static function send( RT_Chat_Chat_User $chat_user, array $data ) {
		$errors = RT_Chat_Validator::validate_message_send( $data );
		if ( ! empty( $errors ) ) {
			return RT_Chat_Response::validation_error( $errors );
		}

		$rate = RT_Chat_Rate_Limit_Middleware::check_message_send_allowed( $chat_user->id );
		if ( is_wp_error( $rate ) ) {
			return $rate;
		}

		$room_id = (int) $data['room_id'];
		$check   = RT_Chat_Room_Middleware::require_membership( $room_id, $chat_user );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$body = wp_kses_post( trim( (string) $data['body'] ) );
		$mood = RT_Chat_Mood_Service::analyze( $body );

		$message = RT_Chat_Message_Repository::create(
			array(
				'room_id'         => $room_id,
				'sender_id'       => $chat_user->id,
				'body'            => $body,
				'message_type'    => ! empty( $data['message_type'] ) ? sanitize_text_field( $data['message_type'] ) : 'text',
				'reply_to_id'     => ! empty( $data['reply_to_id'] ) ? (int) $data['reply_to_id'] : null,
				'sentiment_score' => $mood['sentiment_score'],
				'mood_tag'        => $mood['mood_tag'],
			)
		);

		if ( is_wp_error( $message ) ) {
			return $message;
		}

		RT_Chat_Room_Repository::touch_last_message( $room_id, $message->created_at );
		RT_Chat_Room_Repository::update_mood_theme( $room_id, $mood['mood_tag'] );
		RT_Chat_Notification_Service::notify_room_message( $room_id, $chat_user, $message );
		RT_Chat_Event_Broadcast_Service::message_sent( $room_id, $message, $chat_user, $mood );
		RT_Chat_Event_Broadcast_Service::mood_update( $room_id, $mood, $mood['mood_tag'] );

		return array(
			'message' => RT_Chat_Message_DTO::from_model( $message, $chat_user, 'sent' ),
			'mood'    => $mood,
		);
	}

	/**
	 * Get paginated chat history for a room.
	 *
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @param WP_REST_Request   $request   REST request.
	 * @return array|WP_Error
	 */
	public static function history( RT_Chat_Chat_User $chat_user, WP_REST_Request $request ) {
		$room_id = (int) $request->get_param( 'room_id' );
		$check   = RT_Chat_Room_Middleware::require_membership( $room_id, $chat_user );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$pagination = RT_Chat_Pagination::from_request( $request );
		$before_id  = (int) $request->get_param( 'before_id' );
		$search     = sanitize_text_field( (string) $request->get_param( 'search' ) );

		$result = RT_Chat_Message_Repository::get_history(
			$room_id,
			$pagination['offset'],
			$pagination['per_page'],
			$before_id,
			$search
		);

		$member = RT_Chat_Room_Member_Repository::find_member( $room_id, $chat_user->id );
		$items  = array();

		foreach ( $result['items'] as $message ) {
			$sender = RT_Chat_User_Repository::find_by_id( $message->sender_id );
			$status = self::resolve_message_status( $message, $member );
			$items[] = RT_Chat_Message_DTO::from_model( $message, $sender, $status );
		}

		return RT_Chat_Pagination_DTO::wrap(
			$items,
			RT_Chat_Pagination::meta( $pagination['page'], $pagination['per_page'], $result['total'] )
		);
	}

	/**
	 * Soft-delete a message.
	 *
	 * @param RT_Chat_Chat_User $chat_user  Current user.
	 * @param int               $message_id Message ID.
	 * @return array|WP_Error
	 */
	public static function delete( RT_Chat_Chat_User $chat_user, $message_id ) {
		$message = RT_Chat_Message_Repository::find_by_id( $message_id );
		if ( ! $message || $message->is_deleted ) {
			return RT_Chat_Response::error(
				'rt_chat_message_not_found',
				__( 'Message not found.', 'realtime-chat-plugin' ),
				404
			);
		}

		$check = RT_Chat_Room_Middleware::require_membership( $message->room_id, $chat_user );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$can_delete = (int) $message->sender_id === (int) $chat_user->id
			|| user_can( $chat_user->wp_user_id, 'rt_chat_moderate' );

		if ( ! $can_delete ) {
			return RT_Chat_Response::error(
				'rt_chat_forbidden',
				__( 'You cannot delete this message.', 'realtime-chat-plugin' ),
				403
			);
		}

		RT_Chat_Message_Repository::soft_delete( $message_id );
		RT_Chat_Event_Repository::push(
			$message->room_id,
			'message_deleted',
			array( 'message_id' => $message_id )
		);

		return array( 'message' => __( 'Message deleted.', 'realtime-chat-plugin' ) );
	}

	/**
	 * Mark messages as read up to message_id.
	 *
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @param array             $data      Request data.
	 * @return array|WP_Error
	 */
	public static function mark_read( RT_Chat_Chat_User $chat_user, array $data ) {
		$errors = RT_Chat_Validator::validate_message_read( $data );
		if ( ! empty( $errors ) ) {
			return RT_Chat_Response::validation_error( $errors );
		}

		$room_id    = (int) $data['room_id'];
		$message_id = (int) $data['message_id'];

		$check = RT_Chat_Room_Middleware::require_membership( $room_id, $chat_user );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$message = RT_Chat_Message_Repository::find_by_id( $message_id );
		if ( ! $message || (int) $message->room_id !== $room_id ) {
			return RT_Chat_Response::error(
				'rt_chat_message_not_found',
				__( 'Message not found in this room.', 'realtime-chat-plugin' ),
				404
			);
		}

		RT_Chat_Room_Member_Repository::update_last_read( $room_id, $chat_user->id, $message_id );
		RT_Chat_Event_Broadcast_Service::messages_read( $room_id, $chat_user->id, $message_id );

		return array(
			'room_id'    => $room_id,
			'message_id' => $message_id,
			'unread_count' => RT_Chat_Room_Member_Repository::count_unread( $room_id, $chat_user->id ),
		);
	}

	/**
	 * Resolve read status for a message relative to viewer.
	 *
	 * @param RT_Chat_Message      $message Message.
	 * @param RT_Chat_Room_Member|null $member  Viewer membership.
	 * @return string sent|delivered|read
	 */
	private static function resolve_message_status( RT_Chat_Message $message, $member ) {
		if ( ! $member ) {
			return 'sent';
		}

		if ( (int) $message->id <= (int) $member->last_read_message_id ) {
			return 'read';
		}

		return 'delivered';
	}
}
