<?php
/**
 * Room member repository.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Room_Member_Repository
 */
class RT_Chat_Room_Member_Repository {

	/**
	 * @return string
	 */
	private static function table() {
		global $wpdb;
		return $wpdb->prefix . RT_CHAT_TABLE_ROOM_MEMBERS;
	}

	/**
	 * @param int $room_id Room ID.
	 * @param int $chat_user_id Chat user ID.
	 * @return RT_Chat_Room_Member|null
	 */
	public static function find_member( $room_id, $chat_user_id ) {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE room_id = %d AND chat_user_id = %d LIMIT 1', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$room_id,
				$chat_user_id
			)
		);
		return $row ? RT_Chat_Room_Member::from_row( $row ) : null;
	}

	/**
	 * @param int    $room_id Room ID.
	 * @param int    $chat_user_id User ID.
	 * @param string $role Role.
	 * @return RT_Chat_Room_Member|WP_Error
	 */
	public static function add_member( $room_id, $chat_user_id, $role = 'member' ) {
		global $wpdb;

		if ( self::find_member( $room_id, $chat_user_id ) ) {
			return self::find_member( $room_id, $chat_user_id );
		}

		$inserted = $wpdb->insert(
			self::table(),
			array(
				'room_id'              => $room_id,
				'chat_user_id'         => $chat_user_id,
				'role'                 => $role,
				'joined_at'            => current_time( 'mysql' ),
				'last_read_message_id' => 0,
				'is_muted'             => 0,
			),
			array( '%d', '%d', '%s', '%s', '%d', '%d' )
		);

		if ( ! $inserted ) {
			return RT_Chat_Response::error(
				'rt_chat_member_add_failed',
				__( 'Failed to add room member.', 'realtime-chat-plugin' ),
				500
			);
		}

		return self::find_member( $room_id, $chat_user_id );
	}

	/**
	 * @param int $room_id Room ID.
	 * @param int $chat_user_id User ID.
	 * @return bool
	 */
	public static function remove_member( $room_id, $chat_user_id ) {
		global $wpdb;
		$deleted = $wpdb->delete(
			self::table(),
			array(
				'room_id'      => $room_id,
				'chat_user_id' => $chat_user_id,
			),
			array( '%d', '%d' )
		);
		return false !== $deleted;
	}

	/**
	 * @param int $room_id Room ID.
	 * @return RT_Chat_Room_Member[]
	 */
	public static function list_by_room( $room_id ) {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE room_id = %d ORDER BY joined_at ASC', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$room_id
			)
		);
		$items = array();
		foreach ( $rows as $row ) {
			$items[] = RT_Chat_Room_Member::from_row( $row );
		}
		return $items;
	}

	/**
	 * @param int $room_id Room ID.
	 * @param int $chat_user_id User ID.
	 * @param int $message_id Last read message ID.
	 * @return bool
	 */
	public static function update_last_read( $room_id, $chat_user_id, $message_id ) {
		global $wpdb;
		$updated = $wpdb->update(
			self::table(),
			array( 'last_read_message_id' => $message_id ),
			array(
				'room_id'      => $room_id,
				'chat_user_id' => $chat_user_id,
			),
			array( '%d' ),
			array( '%d', '%d' )
		);
		return false !== $updated;
	}

	/**
	 * @param int $room_id Room ID.
	 * @param int $chat_user_id User ID.
	 * @return int Unread count.
	 */
	public static function count_unread( $room_id, $chat_user_id ) {
		global $wpdb;
		$member = self::find_member( $room_id, $chat_user_id );
		if ( ! $member ) {
			return 0;
		}

		$messages = $wpdb->prefix . RT_CHAT_TABLE_MESSAGES;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$messages}
				WHERE room_id = %d AND id > %d AND is_deleted = 0 AND sender_id != %d",
				$room_id,
				$member->last_read_message_id,
				$chat_user_id
			)
		);
	}
}
