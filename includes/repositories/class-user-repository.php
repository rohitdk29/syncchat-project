<?php
/**
 * User repository — CRUD for wp_chat_users linked to wp_users.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_User_Repository
 */
class RT_Chat_User_Repository {

	/**
	 * Get the chat users table name.
	 *
	 * @return string
	 */
	private static function table() {
		global $wpdb;

		return $wpdb->prefix . RT_CHAT_TABLE_USERS;
	}

	/**
	 * Find chat user by primary key.
	 *
	 * @param int $id Chat user ID.
	 * @return RT_Chat_Chat_User|null
	 */
	public static function find_by_id( $id ) {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE id = %d LIMIT 1', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$id
			)
		);

		return $row ? RT_Chat_Chat_User::from_row( $row ) : null;
	}

	/**
	 * Find chat user by WordPress user ID.
	 *
	 * @param int $wp_user_id WordPress user ID.
	 * @return RT_Chat_Chat_User|null
	 */
	public static function find_by_wp_user_id( $wp_user_id ) {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE wp_user_id = %d LIMIT 1', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$wp_user_id
			)
		);

		return $row ? RT_Chat_Chat_User::from_row( $row ) : null;
	}

	/**
	 * Create chat profile for an existing WordPress user.
	 *
	 * @param int    $wp_user_id   WordPress user ID.
	 * @param string $display_name Optional display name override.
	 * @return RT_Chat_Chat_User|WP_Error
	 */
	public static function create_from_wp_user( $wp_user_id, $display_name = '' ) {
		global $wpdb;

		$existing = self::find_by_wp_user_id( $wp_user_id );
		if ( $existing ) {
			return $existing;
		}

		$wp_user = get_userdata( $wp_user_id );
		if ( ! $wp_user ) {
			return RT_Chat_Response::error(
				'rt_chat_user_not_found',
				__( 'WordPress user not found.', 'realtime-chat-plugin' ),
				404
			);
		}

		if ( empty( $display_name ) ) {
			$display_name = $wp_user->display_name ? $wp_user->display_name : $wp_user->user_login;
		}

		$avatar = get_avatar_url( $wp_user_id, array( 'size' => 96 ) );

		$inserted = $wpdb->insert(
			self::table(),
			array(
				'wp_user_id'     => $wp_user_id,
				'display_name'   => RT_Chat_Sanitizer::display_name( $display_name ),
				'avatar_url'     => RT_Chat_Sanitizer::avatar_url( $avatar ? $avatar : '' ),
				'status_message' => '',
				'is_online'      => 0,
				'dark_mode'      => 0,
				'created_at'     => current_time( 'mysql' ),
				'updated_at'     => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
		);

		if ( ! $inserted ) {
			return RT_Chat_Response::error(
				'rt_chat_profile_create_failed',
				__( 'Could not create chat profile.', 'realtime-chat-plugin' ),
				500
			);
		}

		return self::find_by_id( (int) $wpdb->insert_id );
	}

	/**
	 * Store hashed refresh token for a chat user.
	 *
	 * @param int    $chat_user_id Chat user ID.
	 * @param string $token_hash   Hashed refresh token.
	 * @return bool
	 */
	public static function update_refresh_token_hash( $chat_user_id, $token_hash ) {
		global $wpdb;

		$updated = $wpdb->update(
			self::table(),
			array(
				'refresh_token_hash' => $token_hash,
				'updated_at'         => current_time( 'mysql' ),
			),
			array( 'id' => $chat_user_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		return false !== $updated;
	}

	/**
	 * Clear refresh token on logout.
	 *
	 * @param int $chat_user_id Chat user ID.
	 * @return bool
	 */
	public static function clear_refresh_token_hash( $chat_user_id ) {
		global $wpdb;

		$updated = $wpdb->update(
			self::table(),
			array(
				'refresh_token_hash' => null,
				'updated_at'         => current_time( 'mysql' ),
			),
			array( 'id' => $chat_user_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		return false !== $updated;
	}

	/**
	 * Get stored refresh token hash for verification.
	 *
	 * @param int $chat_user_id Chat user ID.
	 * @return string|null
	 */
	public static function get_refresh_token_hash( $chat_user_id ) {
		global $wpdb;

		$hash = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT refresh_token_hash FROM ' . self::table() . ' WHERE id = %d LIMIT 1', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$chat_user_id
			)
		);

		return $hash ? (string) $hash : null;
	}

	/**
	 * Mark user online and update last seen.
	 *
	 * @param int $chat_user_id Chat user ID.
	 * @return void
	 */
	public static function mark_online( $chat_user_id ) {
		global $wpdb;

		$wpdb->update(
			self::table(),
			array(
				'is_online'    => 1,
				'last_seen_at' => current_time( 'mysql' ),
				'updated_at'   => current_time( 'mysql' ),
			),
			array( 'id' => $chat_user_id ),
			array( '%d', '%s', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Mark user offline.
	 *
	 * @param int $chat_user_id Chat user ID.
	 * @return void
	 */
	/**
	 * Update chat user profile fields.
	 *
	 * @param int   $chat_user_id Chat user ID.
	 * @param array $data         Fields to update.
	 * @return RT_Chat_Chat_User|null
	 */
	public static function update_profile( $chat_user_id, array $data ) {
		global $wpdb;

		$allowed = array();
		if ( isset( $data['display_name'] ) ) {
			$allowed['display_name'] = RT_Chat_Sanitizer::display_name( $data['display_name'] );
		}
		if ( isset( $data['status_message'] ) ) {
			$allowed['status_message'] = sanitize_text_field( $data['status_message'] );
		}
		if ( isset( $data['avatar_url'] ) ) {
			$allowed['avatar_url'] = RT_Chat_Sanitizer::avatar_url( $data['avatar_url'] );
		}
		if ( isset( $data['dark_mode'] ) ) {
			$allowed['dark_mode'] = (int) (bool) $data['dark_mode'];
		}

		if ( empty( $allowed ) ) {
			return self::find_by_id( $chat_user_id );
		}

		$allowed['updated_at'] = current_time( 'mysql' );

		$formats = array();
		foreach ( array_keys( $allowed ) as $key ) {
			$formats[] = 'dark_mode' === $key ? '%d' : '%s';
		}

		$wpdb->update(
			self::table(),
			$allowed,
			array( 'id' => $chat_user_id ),
			$formats,
			array( '%d' )
		);

		return self::find_by_id( $chat_user_id );
	}

	/**
	 * @param int $chat_user_id Chat user ID.
	 * @return void
	 */
	public static function mark_offline( $chat_user_id ) {
		global $wpdb;

		$wpdb->update(
			self::table(),
			array(
				'is_online'    => 0,
				'last_seen_at' => current_time( 'mysql' ),
				'updated_at'   => current_time( 'mysql' ),
			),
			array( 'id' => $chat_user_id ),
			array( '%d', '%s', '%s' ),
			array( '%d' )
		);
	}
}
