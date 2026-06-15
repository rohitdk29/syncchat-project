<?php
/**
 * Message repository.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Message_Repository
 */
class RT_Chat_Message_Repository {

	/**
	 * @return string
	 */
	private static function table() {
		global $wpdb;
		return $wpdb->prefix . RT_CHAT_TABLE_MESSAGES;
	}

	/**
	 * @param int $id Message ID.
	 * @return RT_Chat_Message|null
	 */
	public static function find_by_id( $id ) {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE id = %d LIMIT 1', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$id
			)
		);
		return $row ? RT_Chat_Message::from_row( $row ) : null;
	}

	/**
	 * @param array $data Message data.
	 * @return RT_Chat_Message|WP_Error
	 */
	public static function create( array $data ) {
		global $wpdb;

		$inserted = $wpdb->insert(
			self::table(),
			array(
				'room_id'         => $data['room_id'],
				'sender_id'       => $data['sender_id'],
				'body'            => $data['body'],
				'message_type'    => $data['message_type'] ?? 'text',
				'sentiment_score' => isset( $data['sentiment_score'] ) ? $data['sentiment_score'] : null,
				'mood_tag'        => $data['mood_tag'] ?? 'neutral',
				'reply_to_id'     => $data['reply_to_id'] ?? null,
				'is_deleted'      => 0,
				'created_at'      => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%s', '%s', '%f', '%s', '%d', '%d', '%s' )
		);

		if ( ! $inserted ) {
			return RT_Chat_Response::error(
				'rt_chat_message_send_failed',
				__( 'Failed to send message.', 'realtime-chat-plugin' ),
				500
			);
		}

		return self::find_by_id( (int) $wpdb->insert_id );
	}

	/**
	 * Soft-delete a message.
	 *
	 * @param int $id Message ID.
	 * @return bool
	 */
	public static function soft_delete( $id ) {
		global $wpdb;
		$updated = $wpdb->update(
			self::table(),
			array( 'is_deleted' => 1 ),
			array( 'id' => $id ),
			array( '%d' ),
			array( '%d' )
		);
		return false !== $updated;
	}

	/**
	 * Fetch paginated room history with optional search and cursor.
	 *
	 * @param int    $room_id   Room ID.
	 * @param int    $offset    Offset.
	 * @param int    $per_page  Limit.
	 * @param int    $before_id Fetch messages with id < before_id.
	 * @param string $search    Search term.
	 * @return array{items: RT_Chat_Message[], total: int}
	 */
	public static function get_history( $room_id, $offset, $per_page, $before_id = 0, $search = '' ) {
		global $wpdb;
		$table = self::table();

		$where  = 'WHERE room_id = %d AND is_deleted = 0';
		$params = array( $room_id );

		if ( $before_id > 0 ) {
			$where   .= ' AND id < %d';
			$params[] = $before_id;
		}

		if ( ! empty( $search ) ) {
			$where   .= ' AND body LIKE %s';
			$params[] = '%' . $wpdb->esc_like( $search ) . '%';
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$count_sql = "SELECT COUNT(*) FROM {$table} {$where}";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) );

		$params[] = $per_page;
		$params[] = $offset;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$sql = "SELECT * FROM {$table} {$where} ORDER BY id DESC LIMIT %d OFFSET %d";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );

		$items = array();
		foreach ( $rows as $row ) {
			$items[] = RT_Chat_Message::from_row( $row );
		}

		return array( 'items' => $items, 'total' => $total );
	}
}
