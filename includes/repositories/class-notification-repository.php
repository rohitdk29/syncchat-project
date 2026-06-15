<?php
/**
 * Notification repository.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Notification_Repository
 */
class RT_Chat_Notification_Repository {

	/**
	 * @return string
	 */
	private static function table() {
		global $wpdb;
		return $wpdb->prefix . RT_CHAT_TABLE_NOTIFICATIONS;
	}

	/**
	 * @param array $data Notification fields.
	 * @return RT_Chat_Notification|WP_Error
	 */
	public static function create( array $data ) {
		global $wpdb;

		$payload = isset( $data['payload'] ) ? wp_json_encode( $data['payload'] ) : null;

		$inserted = $wpdb->insert(
			self::table(),
			array(
				'chat_user_id' => $data['chat_user_id'],
				'type'         => $data['type'] ?? 'message',
				'title'        => $data['title'] ?? '',
				'payload'      => $payload,
				'is_read'      => 0,
				'created_at'   => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%d', '%s' )
		);

		if ( ! $inserted ) {
			return RT_Chat_Response::error(
				'rt_chat_notification_failed',
				__( 'Failed to create notification.', 'realtime-chat-plugin' ),
				500
			);
		}

		return self::find_by_id( (int) $wpdb->insert_id );
	}

	/**
	 * @param int $id Notification ID.
	 * @return RT_Chat_Notification|null
	 */
	public static function find_by_id( $id ) {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE id = %d LIMIT 1', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$id
			)
		);
		return $row ? RT_Chat_Notification::from_row( $row ) : null;
	}

	/**
	 * @param int  $chat_user_id User ID.
	 * @param int  $offset       Offset.
	 * @param int  $per_page     Limit.
	 * @param bool $unread_only  Only unread.
	 * @return array{items: RT_Chat_Notification[], total: int}
	 */
	public static function list_for_user( $chat_user_id, $offset, $per_page, $unread_only = false ) {
		global $wpdb;
		$table = self::table();

		$where  = 'WHERE chat_user_id = %d';
		$params = array( $chat_user_id );

		if ( $unread_only ) {
			$where .= ' AND is_read = 0';
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} {$where}", $params ) );

		$params[] = $per_page;
		$params[] = $offset;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} {$where} ORDER BY id DESC LIMIT %d OFFSET %d",
				$params
			)
		);

		$items = array();
		foreach ( $rows as $row ) {
			$items[] = RT_Chat_Notification::from_row( $row );
		}

		return array( 'items' => $items, 'total' => $total );
	}

	/**
	 * @param int   $chat_user_id User ID.
	 * @param int[] $ids          Notification IDs (empty = all).
	 * @return int Rows updated.
	 */
	public static function mark_read( $chat_user_id, array $ids = array() ) {
		global $wpdb;
		$table = self::table();

		if ( empty( $ids ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			return (int) $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$table} SET is_read = 1 WHERE chat_user_id = %d AND is_read = 0",
					$chat_user_id
				)
			);
		}

		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$params       = array_merge( array( $chat_user_id ), array_map( 'intval', $ids ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (int) $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET is_read = 1 WHERE chat_user_id = %d AND id IN ({$placeholders})",
				$params
			)
		);
	}
}
