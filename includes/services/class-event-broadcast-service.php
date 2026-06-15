<?php
/**
 * Centralized real-time event broadcasting.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Event_Broadcast_Service
 */
class RT_Chat_Event_Broadcast_Service {

	/**
	 * Broadcast new message with full payload for live UI.
	 *
	 * @param int               $room_id Room ID.
	 * @param RT_Chat_Message   $message Message model.
	 * @param RT_Chat_Chat_User $sender  Sender.
	 * @param array             $mood    Mood analysis.
	 * @return int Event ID.
	 */
	public static function message_sent( $room_id, RT_Chat_Message $message, RT_Chat_Chat_User $sender, array $mood ) {
		return RT_Chat_Event_Repository::push(
			$room_id,
			'message_sent',
			array(
				'message' => RT_Chat_Message_DTO::from_model( $message, $sender, 'sent' ),
				'mood'    => $mood,
			)
		);
	}

	/**
	 * Broadcast mood theme update for a room.
	 *
	 * @param int    $room_id   Room ID.
	 * @param array  $mood      Mood data.
	 * @param string $room_mood Aggregated room mood theme.
	 * @return int Event ID.
	 */
	public static function mood_update( $room_id, array $mood, $room_mood = 'neutral' ) {
		return RT_Chat_Event_Repository::push(
			$room_id,
			'mood_update',
			array(
				'mood_tag'   => $mood['mood_tag'],
				'color'      => $mood['color'],
				'emojis'     => $mood['emojis'],
				'room_mood'  => $room_mood,
			)
		);
	}

	/**
	 * Broadcast notification to a specific user (room_id = 0).
	 *
	 * @param int                  $chat_user_id Target user.
	 * @param RT_Chat_Notification $notification Notification model.
	 * @return int Event ID.
	 */
	public static function notification( $chat_user_id, RT_Chat_Notification $notification ) {
		return RT_Chat_Event_Repository::push(
			0,
			'notification',
			array(
				'target_chat_user_id' => $chat_user_id,
				'notification'        => RT_Chat_Notification_DTO::from_model( $notification ),
			)
		);
	}

	/**
	 * Broadcast typing state.
	 *
	 * @param int    $room_id Room ID.
	 * @param string $action  typing_start|typing_stop.
	 * @param array  $typing  Current typing users.
	 * @param int    $user_id Acting user ID.
	 * @return int Event ID.
	 */
	public static function typing( $room_id, $action, array $typing, $user_id ) {
		return RT_Chat_Event_Repository::push(
			$room_id,
			$action,
			array(
				'chat_user_id' => $user_id,
				'typing'       => $typing,
			)
		);
	}

	/**
	 * Broadcast read receipt update.
	 *
	 * @param int $room_id      Room ID.
	 * @param int $chat_user_id User who read.
	 * @param int $message_id   Last read message ID.
	 * @return int Event ID.
	 */
	public static function messages_read( $room_id, $chat_user_id, $message_id ) {
		return RT_Chat_Event_Repository::push(
			$room_id,
			'messages_read',
			array(
				'chat_user_id' => $chat_user_id,
				'message_id'   => $message_id,
			)
		);
	}

	/**
	 * Broadcast presence change.
	 *
	 * @param int    $room_id      Room ID (0 = global).
	 * @param int    $chat_user_id User ID.
	 * @param bool   $is_online    Online flag.
	 * @return int Event ID.
	 */
	public static function presence( $room_id, $chat_user_id, $is_online ) {
		return RT_Chat_Event_Repository::push(
			$room_id,
			'presence_update',
			array(
				'chat_user_id' => $chat_user_id,
				'is_online'    => $is_online,
			)
		);
	}
}
