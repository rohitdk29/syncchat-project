<?php
/**
 * User service — search and profile.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_User_Service
 */
class RT_Chat_User_Service {

	/**
	 * Search chat users by display name.
	 *
	 * @param string $query    Search query.
	 * @param int    $page     Page.
	 * @param int    $per_page Per page.
	 * @return array
	 */
	public static function search( $query, $page, $per_page ) {
		global $wpdb;

		$table  = $wpdb->prefix . RT_CHAT_TABLE_USERS;
		$offset = ( $page - 1 ) * $per_page;
		$like   = '%' . $wpdb->esc_like( $query ) . '%';

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE display_name LIKE %s",
				$like
			)
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE display_name LIKE %s ORDER BY display_name ASC LIMIT %d OFFSET %d",
				$like,
				$per_page,
				$offset
			)
		);

		$items = array();
		foreach ( $rows as $row ) {
			$items[] = RT_Chat_User_DTO::from_model( RT_Chat_Chat_User::from_row( $row ) );
		}

		return RT_Chat_Pagination_DTO::wrap(
			$items,
			RT_Chat_Pagination::meta( $page, $per_page, $total )
		);
	}

	/**
	 * Get public profile by chat user ID.
	 *
	 * @param int $chat_user_id Chat user ID.
	 * @return array|WP_Error
	 */
	public static function get_profile( $chat_user_id ) {
		$user = RT_Chat_User_Repository::find_by_id( $chat_user_id );
		if ( ! $user ) {
			return RT_Chat_Response::error(
				'rt_chat_user_not_found',
				__( 'User not found.', 'realtime-chat-plugin' ),
				404
			);
		}

		return array( 'user' => RT_Chat_User_DTO::from_model( $user ) );
	}

	/**
	 * Update current user's chat profile.
	 *
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @param array             $data      Update fields.
	 * @return array|WP_Error
	 */
	public static function update_me( RT_Chat_Chat_User $chat_user, array $data ) {
		$updated = RT_Chat_User_Repository::update_profile( $chat_user->id, $data );
		if ( ! $updated ) {
			return RT_Chat_Response::error(
				'rt_chat_update_failed',
				__( 'Profile update failed.', 'realtime-chat-plugin' ),
				500
			);
		}

		return array( 'user' => RT_Chat_User_DTO::from_model( $updated ) );
	}
}
