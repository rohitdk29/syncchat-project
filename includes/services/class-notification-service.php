<?php
/**
 * Notification service.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Notification_Service
 */
class RT_Chat_Notification_Service {

	/**
	 * Create notifications for room members on new message.
	 *
	 * @param int               $room_id   Room ID.
	 * @param RT_Chat_Chat_User $sender    Sender.
	 * @param RT_Chat_Message   $message   Message.
	 * @return void
	 */
	public static function notify_room_message( $room_id, RT_Chat_Chat_User $sender, RT_Chat_Message $message ) {
		$members = RT_Chat_Room_Member_Repository::list_by_room( $room_id );

		foreach ( $members as $member ) {
			if ( (int) $member->chat_user_id === (int) $sender->id ) {
				continue;
			}

			if ( $member->is_muted ) {
				continue;
			}

			$notification = RT_Chat_Notification_Repository::create(
				array(
					'chat_user_id' => $member->chat_user_id,
					'type'         => 'message',
					'title'        => sprintf(
						/* translators: %s: sender display name */
						__( 'New message from %s', 'realtime-chat-plugin' ),
						$sender->display_name
					),
					'payload'      => array(
						'room_id'    => $room_id,
						'message_id' => $message->id,
						'sender_id'  => $sender->id,
						'preview'    => wp_trim_words( wp_strip_all_tags( $message->body ), 12, '...' ),
					),
				)
			);

			if ( ! is_wp_error( $notification ) ) {
				RT_Chat_Event_Broadcast_Service::notification( $member->chat_user_id, $notification );
			}
		}
	}

	/**
	 * List notifications for user.
	 *
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @param int               $page      Page.
	 * @param int               $per_page  Per page.
	 * @param bool              $unread_only Unread filter.
	 * @return array
	 */
	public static function list_notifications( RT_Chat_Chat_User $chat_user, $page, $per_page, $unread_only = false ) {
		$offset = ( $page - 1 ) * $per_page;
		$result = RT_Chat_Notification_Repository::list_for_user(
			$chat_user->id,
			$offset,
			$per_page,
			$unread_only
		);

		$items = array();
		foreach ( $result['items'] as $notification ) {
			$items[] = RT_Chat_Notification_DTO::from_model( $notification );
		}

		return RT_Chat_Pagination_DTO::wrap(
			$items,
			RT_Chat_Pagination::meta( $page, $per_page, $result['total'] )
		);
	}

	/**
	 * Mark notifications as read.
	 *
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @param array             $data      Request data.
	 * @return array
	 */
	public static function mark_read( RT_Chat_Chat_User $chat_user, array $data ) {
		$ids = array();
		if ( ! empty( $data['notification_ids'] ) && is_array( $data['notification_ids'] ) ) {
			$ids = array_map( 'intval', $data['notification_ids'] );
		}

		$updated = RT_Chat_Notification_Repository::mark_read( $chat_user->id, $ids );

		return array(
			'updated' => $updated,
			'message' => __( 'Notifications marked as read.', 'realtime-chat-plugin' ),
		);
	}
}
