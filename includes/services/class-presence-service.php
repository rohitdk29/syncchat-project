<?php
/**
 * Presence service — online status and heartbeat.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Presence_Service
 */
class RT_Chat_Presence_Service {

	/**
	 * Heartbeat ping — mark user online.
	 *
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @return array
	 */
	public static function ping( RT_Chat_Chat_User $chat_user ) {
		self::sweep_stale_presence();
		RT_Chat_User_Repository::mark_online( $chat_user->id );

		// Broadcast presence to global channel (room_id 0).
		RT_Chat_Event_Broadcast_Service::presence( 0, $chat_user->id, true );

		return array(
			'chat_user_id' => $chat_user->id,
			'is_online'    => true,
			'last_seen_at' => current_time( 'mysql' ),
			'heartbeat_in' => RT_CHAT_HEARTBEAT_INTERVAL,
		);
	}

	/**
	 * List online users (recent heartbeat within timeout).
	 *
	 * @return array
	 */
	public static function list_online_users() {
		global $wpdb;

		$table   = $wpdb->prefix . RT_CHAT_TABLE_USERS;
		$cutoff  = date( 'Y-m-d H:i:s', current_time( 'timestamp' ) - RT_CHAT_PRESENCE_TIMEOUT );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table}
				WHERE is_online = 1 AND last_seen_at >= %s
				ORDER BY last_seen_at DESC
				LIMIT 100",
				$cutoff
			)
		);

		$users = array();
		foreach ( $rows as $row ) {
			$user    = RT_Chat_Chat_User::from_row( $row );
			$users[] = RT_Chat_User_DTO::from_model( $user );
		}

		return array( 'users' => $users );
	}

	/**
	 * Mark stale users offline (called on ping optionally).
	 *
	 * @return void
	 */
	public static function sweep_stale_presence() {
		global $wpdb;

		$table  = $wpdb->prefix . RT_CHAT_TABLE_USERS;
		$cutoff = date( 'Y-m-d H:i:s', current_time( 'timestamp' ) - RT_CHAT_PRESENCE_TIMEOUT );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$offline_users = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE is_online = 1 AND last_seen_at < %s",
				$cutoff
			)
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET is_online = 0 WHERE is_online = 1 AND last_seen_at < %s",
				$cutoff
			)
		);

		foreach ( $offline_users as $uid ) {
			RT_Chat_Event_Broadcast_Service::presence( 0, (int) $uid, false );
		}
	}
}
