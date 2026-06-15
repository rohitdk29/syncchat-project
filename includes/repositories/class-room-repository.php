<?php
/**
 * Room repository.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Room_Repository
 */
class RT_Chat_Room_Repository {

	/**
	 * @return string
	 */
	private static function table() {
		global $wpdb;
		return $wpdb->prefix . RT_CHAT_TABLE_ROOMS;
	}

	/**
	 * @param int $id Room ID.
	 * @return RT_Chat_Room|null
	 */
	public static function find_by_id( $id ) {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE id = %d LIMIT 1', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$id
			)
		);
		return $row ? RT_Chat_Room::from_row( $row ) : null;
	}

	/**
	 * @param string $slug Room slug.
	 * @return RT_Chat_Room|null
	 */
	public static function find_by_slug( $slug ) {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE slug = %s LIMIT 1', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$slug
			)
		);
		return $row ? RT_Chat_Room::from_row( $row ) : null;
	}

	/**
	 * Find existing DM room between two chat users.
	 *
	 * @param int $user_a Chat user ID.
	 * @param int $user_b Chat user ID.
	 * @return RT_Chat_Room|null
	 */
	public static function find_dm_between_users( $user_a, $user_b ) {
		global $wpdb;
		$members_table = $wpdb->prefix . RT_CHAT_TABLE_ROOM_MEMBERS;
		$rooms_table   = self::table();

		$min = min( $user_a, $user_b );
		$max = max( $user_a, $user_b );
		$slug = 'dm-' . $min . '-' . $max;

		$room = self::find_by_slug( $slug );
		if ( $room ) {
			return $room;
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT r.* FROM {$rooms_table} r
				INNER JOIN {$members_table} m1 ON m1.room_id = r.id AND m1.chat_user_id = %d
				INNER JOIN {$members_table} m2 ON m2.room_id = r.id AND m2.chat_user_id = %d
				WHERE r.type = 'dm' LIMIT 1",
				$user_a,
				$user_b
			)
		);

		return $row ? RT_Chat_Room::from_row( $row ) : null;
	}

	/**
	 * @param array $data Room fields.
	 * @return RT_Chat_Room|WP_Error
	 */
	public static function create( array $data ) {
		global $wpdb;

		$inserted = $wpdb->insert(
			self::table(),
			array(
				'type'            => $data['type'],
				'name'            => $data['name'],
				'slug'            => $data['slug'],
				'avatar_url'      => $data['avatar_url'] ?? '',
				'created_by'      => $data['created_by'],
				'last_message_at' => null,
				'mood_theme'      => $data['mood_theme'] ?? 'neutral',
				'created_at'      => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
		);

		if ( ! $inserted ) {
			return RT_Chat_Response::error(
				'rt_chat_room_create_failed',
				__( 'Failed to create room.', 'realtime-chat-plugin' ),
				500
			);
		}

		return self::find_by_id( (int) $wpdb->insert_id );
	}

	/**
	 * Update aggregated room mood theme.
	 *
	 * @param int    $room_id Room ID.
	 * @param string $mood    Mood tag.
	 * @return void
	 */
	public static function update_mood_theme( $room_id, $mood ) {
		global $wpdb;
		$wpdb->update(
			self::table(),
			array( 'mood_theme' => sanitize_text_field( $mood ) ),
			array( 'id' => $room_id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/**
	 * @param int    $room_id Room ID.
	 * @param string $datetime MySQL datetime.
	 * @return void
	 */
	public static function touch_last_message( $room_id, $datetime = null ) {
		global $wpdb;
		$wpdb->update(
			self::table(),
			array( 'last_message_at' => $datetime ? $datetime : current_time( 'mysql' ) ),
			array( 'id' => $room_id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/**
	 * List rooms for a chat user with pagination.
	 *
	 * @param int $chat_user_id Chat user ID.
	 * @param int $offset       Offset.
	 * @param int $per_page     Limit.
	 * @return array{items: RT_Chat_Room[], total: int}
	 */
	public static function list_for_user( $chat_user_id, $offset, $per_page ) {
		global $wpdb;
		$members = $wpdb->prefix . RT_CHAT_TABLE_ROOM_MEMBERS;
		$rooms   = self::table();

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$rooms} r
				INNER JOIN {$members} m ON m.room_id = r.id
				WHERE m.chat_user_id = %d",
				$chat_user_id
			)
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT r.* FROM {$rooms} r
				INNER JOIN {$members} m ON m.room_id = r.id
				WHERE m.chat_user_id = %d
				ORDER BY r.last_message_at DESC, r.id DESC
				LIMIT %d OFFSET %d",
				$chat_user_id,
				$per_page,
				$offset
			)
		);

		$items = array();
		foreach ( $rows as $row ) {
			$items[] = RT_Chat_Room::from_row( $row );
		}

		return array( 'items' => $items, 'total' => $total );
	}
}
