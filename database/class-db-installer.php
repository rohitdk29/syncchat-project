<?php
/**
 * Database installer — creates and updates custom tables via dbDelta().
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_DB_Installer
 */
class RT_Chat_DB_Installer {

	/**
	 * Install or upgrade all plugin tables.
	 *
	 * @return void
	 */
	public static function install() {
		self::run_dbdelta();
	}

	/**
	 * Drop all plugin tables (used on uninstall).
	 *
	 * @return void
	 */
	public static function drop_tables() {
		global $wpdb;

		$tables = self::get_table_names();

		// Disable FK checks so drops succeed in any order.
		$wpdb->query( 'SET FOREIGN_KEY_CHECKS = 0' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		foreach ( array_reverse( $tables ) as $table ) {
			$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		$wpdb->query( 'SET FOREIGN_KEY_CHECKS = 1' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Get fully-qualified table names (with prefix).
	 *
	 * @return array<string, string> Logical key => table name.
	 */
	public static function get_table_names() {
		global $wpdb;

		return array(
			'users'         => $wpdb->prefix . RT_CHAT_TABLE_USERS,
			'rooms'         => $wpdb->prefix . RT_CHAT_TABLE_ROOMS,
			'room_members'  => $wpdb->prefix . RT_CHAT_TABLE_ROOM_MEMBERS,
			'messages'      => $wpdb->prefix . RT_CHAT_TABLE_MESSAGES,
			'notifications' => $wpdb->prefix . RT_CHAT_TABLE_NOTIFICATIONS,
			'events'        => $wpdb->prefix . RT_CHAT_TABLE_EVENTS,
		);
	}

	/**
	 * Run dbDelta() for each table schema.
	 *
	 * @return void
	 */
	private static function run_dbdelta() {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$schemas = self::get_dbdelta_schemas();

		foreach ( $schemas as $sql ) {
			dbDelta( $sql );
		}
	}

	/**
	 * Build CREATE TABLE statements formatted for dbDelta().
	 *
	 * dbDelta requirements:
	 * - One field per line.
	 * - PRIMARY KEY with two spaces: PRIMARY KEY  (id)
	 * - KEY instead of INDEX.
	 * - No FOREIGN KEY clauses (added separately by RT_Chat_Migrator).
	 *
	 * @return array<int, string>
	 */
	public static function get_dbdelta_schemas() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		$users         = $wpdb->prefix . RT_CHAT_TABLE_USERS;
		$rooms         = $wpdb->prefix . RT_CHAT_TABLE_ROOMS;
		$room_members  = $wpdb->prefix . RT_CHAT_TABLE_ROOM_MEMBERS;
		$messages      = $wpdb->prefix . RT_CHAT_TABLE_MESSAGES;
		$notifications = $wpdb->prefix . RT_CHAT_TABLE_NOTIFICATIONS;
		$events        = $wpdb->prefix . RT_CHAT_TABLE_EVENTS;

		return array(
			// Chat users profile table.
			"CREATE TABLE {$users} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				wp_user_id bigint(20) unsigned NOT NULL,
				display_name varchar(100) NOT NULL DEFAULT '',
				avatar_url varchar(500) NOT NULL DEFAULT '',
				status_message varchar(255) NOT NULL DEFAULT '',
				is_online tinyint(1) NOT NULL DEFAULT 0,
				last_seen_at datetime DEFAULT NULL,
				refresh_token_hash varchar(255) DEFAULT NULL,
				dark_mode tinyint(1) NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY wp_user_id (wp_user_id),
				KEY is_online (is_online),
				KEY last_seen_at (last_seen_at)
			) {$charset_collate};",

			// Chat rooms (DM and group).
			"CREATE TABLE {$rooms} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				type varchar(10) NOT NULL DEFAULT 'dm',
				name varchar(150) DEFAULT NULL,
				slug varchar(150) NOT NULL DEFAULT '',
				avatar_url varchar(500) NOT NULL DEFAULT '',
				created_by bigint(20) unsigned DEFAULT NULL,
				last_message_at datetime DEFAULT NULL,
				mood_theme varchar(50) NOT NULL DEFAULT 'neutral',
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY slug (slug),
				KEY type (type),
				KEY created_by (created_by),
				KEY last_message_at (last_message_at)
			) {$charset_collate};",

			// Room membership.
			"CREATE TABLE {$room_members} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				room_id bigint(20) unsigned NOT NULL,
				chat_user_id bigint(20) unsigned NOT NULL,
				role varchar(20) NOT NULL DEFAULT 'member',
				joined_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				last_read_message_id bigint(20) unsigned NOT NULL DEFAULT 0,
				is_muted tinyint(1) NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				UNIQUE KEY room_user (room_id, chat_user_id),
				KEY room_id (room_id),
				KEY chat_user_id (chat_user_id),
				KEY role (role)
			) {$charset_collate};",

			// Messages.
			"CREATE TABLE {$messages} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				room_id bigint(20) unsigned NOT NULL,
				sender_id bigint(20) unsigned NOT NULL,
				body longtext NOT NULL,
				message_type varchar(20) NOT NULL DEFAULT 'text',
				sentiment_score decimal(4,3) DEFAULT NULL,
				mood_tag varchar(20) NOT NULL DEFAULT 'neutral',
				reply_to_id bigint(20) unsigned DEFAULT NULL,
				is_deleted tinyint(1) NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY room_created (room_id, created_at),
				KEY room_id_id (room_id, id),
				KEY sender_id (sender_id),
				KEY reply_to_id (reply_to_id),
				KEY is_deleted (is_deleted)
			) {$charset_collate};",

			// Notifications.
			"CREATE TABLE {$notifications} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				chat_user_id bigint(20) unsigned NOT NULL,
				type varchar(50) NOT NULL DEFAULT 'message',
				title varchar(200) NOT NULL DEFAULT '',
				payload longtext DEFAULT NULL,
				is_read tinyint(1) NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY chat_user_id (chat_user_id),
				KEY user_read (chat_user_id, is_read),
				KEY type (type),
				KEY created_at (created_at)
			) {$charset_collate};",

			// Long-poll event queue.
			"CREATE TABLE {$events} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				room_id bigint(20) unsigned NOT NULL,
				event_type varchar(50) NOT NULL DEFAULT '',
				payload longtext DEFAULT NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY room_created (room_id, created_at),
				KEY event_type (event_type)
			) {$charset_collate};",
		);
	}
}
