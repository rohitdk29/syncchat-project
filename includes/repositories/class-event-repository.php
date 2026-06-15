<?php
/**
 * Event queue repository — store and deliver real-time events.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Event_Repository
 */
class RT_Chat_Event_Repository {

	/**
	 * @return string
	 */
	private static function table() {
		global $wpdb;
		return $wpdb->prefix . RT_CHAT_TABLE_EVENTS;
	}

	/**
	 * Push an event to the queue.
	 *
	 * @param int    $room_id    Room ID (0 = user-global).
	 * @param string $event_type Event type slug.
	 * @param array  $payload    Serializable payload.
	 * @return int Inserted event ID.
	 */
	public static function push( $room_id, $event_type, array $payload = array() ) {
		global $wpdb;

		$wpdb->insert(
			self::table(),
			array(
				'room_id'    => $room_id,
				'event_type' => $event_type,
				'payload'    => wp_json_encode( $payload ),
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Fetch events for a user after cursor, optionally filtered by room.
	 *
	 * @param int $chat_user_id Chat user ID.
	 * @param int $since        Last event ID received.
	 * @param int $room_id      Optional room filter (0 = all accessible).
	 * @param int $limit        Max events.
	 * @return array<int, object>
	 */
	public static function fetch_for_user( $chat_user_id, $since, $room_id = 0, $limit = RT_CHAT_EVENT_BATCH_SIZE ) {
		global $wpdb;

		$events_table  = self::table();
		$members_table = $wpdb->prefix . RT_CHAT_TABLE_ROOM_MEMBERS;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$room_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT room_id FROM {$members_table} WHERE chat_user_id = %d",
				$chat_user_id
			)
		);

		if ( empty( $room_ids ) ) {
			$room_ids = array( 0 );
		} else {
			$room_ids[] = 0;
		}

		if ( $room_id > 0 ) {
			$room_ids_int = array_map( 'intval', $room_ids );
			if ( ! in_array( $room_id, $room_ids_int, true ) ) {
				return array();
			}
			$room_ids = array( $room_id );
		}

		$placeholders = implode( ',', array_fill( 0, count( $room_ids ), '%d' ) );
		$params       = array_merge( array( $since ), array_map( 'intval', $room_ids ), array( $limit ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$sql = "SELECT * FROM {$events_table}
			WHERE id > %d AND room_id IN ({$placeholders})
			ORDER BY id ASC
			LIMIT %d";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );

		return self::filter_user_events( $rows, $chat_user_id );
	}

	/**
	 * Filter user-global events (room_id=0) to the target recipient.
	 *
	 * @param array $rows         DB rows.
	 * @param int   $chat_user_id Current user.
	 * @return array<int, object>
	 */
	private static function filter_user_events( $rows, $chat_user_id ) {
		$filtered = array();

		foreach ( $rows as $row ) {
			if ( 0 === (int) $row->room_id && 'notification' === $row->event_type ) {
				$payload = json_decode( (string) $row->payload, true );
				if ( empty( $payload['target_chat_user_id'] ) || (int) $payload['target_chat_user_id'] !== (int) $chat_user_id ) {
					continue;
				}
			}
			$filtered[] = $row;
		}

		return $filtered;
	}

	/**
	 * Delete events older than retention period.
	 *
	 * @return int Rows deleted.
	 */
	public static function cleanup_old_events() {
		global $wpdb;

		$cutoff = date( 'Y-m-d H:i:s', strtotime( '-' . RT_CHAT_EVENT_RETENTION_DAYS . ' days', current_time( 'timestamp' ) ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (int) $wpdb->query(
			$wpdb->prepare(
				'DELETE FROM ' . self::table() . ' WHERE created_at < %s',
				$cutoff
			)
		);
	}

	/**
	 * Store last acknowledged event cursor for a chat user.
	 *
	 * @param int $chat_user_id Chat user ID.
	 * @param int $last_id      Last delivered event ID.
	 * @return void
	 */
	public static function acknowledge( $chat_user_id, $last_id ) {
		update_option( 'rt_chat_event_cursor_' . (int) $chat_user_id, (int) $last_id, false );
	}

	/**
	 * Get stored event cursor.
	 *
	 * @param int $chat_user_id Chat user ID.
	 * @return int
	 */
	public static function get_cursor( $chat_user_id ) {
		return (int) get_option( 'rt_chat_event_cursor_' . (int) $chat_user_id, 0 );
	}
}
