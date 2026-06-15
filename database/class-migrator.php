<?php
/**
 * Database migration runner — versioned upgrades after dbDelta install.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Migrator
 */
class RT_Chat_Migrator {

	/**
	 * Ordered list of migration callbacks keyed by version.
	 *
	 * @var array<string, callable>
	 */
	private static $migrations = array(
		'1.0.0' => array( __CLASS__, 'migration_1_0_0' ),
	);

	/**
	 * Run pending migrations up to RT_CHAT_DB_VERSION.
	 *
	 * @return void
	 */
	public static function migrate() {
		$installed_version = get_option( RT_CHAT_DB_VERSION_OPTION, '0' );
		$target_version    = RT_CHAT_DB_VERSION;

		if ( version_compare( $installed_version, $target_version, '>=' ) ) {
			return;
		}

		// Always ensure tables exist via dbDelta before versioned migrations.
		RT_Chat_DB_Installer::install();

		foreach ( self::$migrations as $version => $callback ) {
			if ( version_compare( $installed_version, $version, '<' ) ) {
				call_user_func( $callback );
				update_option( RT_CHAT_DB_VERSION_OPTION, $version );
				$installed_version = $version;
			}
		}

		// Final stamp to target (covers when target > last migration key).
		if ( version_compare( $installed_version, $target_version, '<' ) ) {
			update_option( RT_CHAT_DB_VERSION_OPTION, $target_version );
		}
	}

	/**
	 * Migration 1.0.0 — initial foreign keys and engine normalization.
	 *
	 * @return void
	 */
	public static function migration_1_0_0() {
		self::ensure_innodb_engines();
		self::apply_foreign_keys();
	}

	/**
	 * Force plugin tables to InnoDB (required for foreign keys).
	 *
	 * @return void
	 */
	private static function ensure_innodb_engines() {
		global $wpdb;

		foreach ( RT_Chat_DB_Installer::get_table_names() as $table ) {
			$wpdb->query( "ALTER TABLE `{$table}` ENGINE=InnoDB" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}
	}

	/**
	 * Apply foreign key constraints between chat tables.
	 *
	 * @return void
	 */
	private static function apply_foreign_keys() {
		$tables = RT_Chat_DB_Installer::get_table_names();

		$constraints = array(
			array(
				'table'      => $tables['rooms'],
				'name'       => 'fk_rt_chat_rooms_created_by',
				'definition' => "FOREIGN KEY (created_by) REFERENCES `{$tables['users']}` (id) ON DELETE SET NULL ON UPDATE CASCADE",
			),
			array(
				'table'      => $tables['room_members'],
				'name'       => 'fk_rt_chat_members_room',
				'definition' => "FOREIGN KEY (room_id) REFERENCES `{$tables['rooms']}` (id) ON DELETE CASCADE ON UPDATE CASCADE",
			),
			array(
				'table'      => $tables['room_members'],
				'name'       => 'fk_rt_chat_members_user',
				'definition' => "FOREIGN KEY (chat_user_id) REFERENCES `{$tables['users']}` (id) ON DELETE CASCADE ON UPDATE CASCADE",
			),
			array(
				'table'      => $tables['messages'],
				'name'       => 'fk_rt_chat_messages_room',
				'definition' => "FOREIGN KEY (room_id) REFERENCES `{$tables['rooms']}` (id) ON DELETE CASCADE ON UPDATE CASCADE",
			),
			array(
				'table'      => $tables['messages'],
				'name'       => 'fk_rt_chat_messages_sender',
				'definition' => "FOREIGN KEY (sender_id) REFERENCES `{$tables['users']}` (id) ON DELETE CASCADE ON UPDATE CASCADE",
			),
			array(
				'table'      => $tables['messages'],
				'name'       => 'fk_rt_chat_messages_reply',
				'definition' => "FOREIGN KEY (reply_to_id) REFERENCES `{$tables['messages']}` (id) ON DELETE SET NULL ON UPDATE CASCADE",
			),
			array(
				'table'      => $tables['notifications'],
				'name'       => 'fk_rt_chat_notifications_user',
				'definition' => "FOREIGN KEY (chat_user_id) REFERENCES `{$tables['users']}` (id) ON DELETE CASCADE ON UPDATE CASCADE",
			),
			array(
				'table'      => $tables['events'],
				'name'       => 'fk_rt_chat_events_room',
				'definition' => "FOREIGN KEY (room_id) REFERENCES `{$tables['rooms']}` (id) ON DELETE CASCADE ON UPDATE CASCADE",
			),
		);

		foreach ( $constraints as $constraint ) {
			self::add_foreign_key(
				$constraint['table'],
				$constraint['name'],
				$constraint['definition']
			);
		}

		// Optional: link chat users to WordPress users when wp_users is InnoDB.
		self::maybe_add_wp_users_foreign_key( $tables['users'] );
	}

	/**
	 * Add a foreign key if it does not already exist.
	 *
	 * @param string $table      Table name.
	 * @param string $name       Constraint name.
	 * @param string $definition FK SQL fragment (FOREIGN KEY ...).
	 * @return bool True on success.
	 */
	private static function add_foreign_key( $table, $name, $definition ) {
		global $wpdb;

		if ( self::foreign_key_exists( $table, $name ) ) {
			return true;
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$result = $wpdb->query( "ALTER TABLE `{$table}` ADD CONSTRAINT `{$name}` {$definition}" );

		return false !== $result;
	}

	/**
	 * Check whether a named foreign key exists on a table.
	 *
	 * @param string $table Table name.
	 * @param string $name  Constraint name.
	 * @return bool
	 */
	private static function foreign_key_exists( $table, $name ) {
		global $wpdb;

		$db_name = defined( 'DB_NAME' ) ? DB_NAME : '';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$count = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
				WHERE CONSTRAINT_SCHEMA = %s
				AND TABLE_NAME = %s
				AND CONSTRAINT_NAME = %s
				AND CONSTRAINT_TYPE = %s',
				$db_name,
				$table,
				$name,
				'FOREIGN KEY'
			)
		);

		return (int) $count > 0;
	}

	/**
	 * Add FK from chat_users.wp_user_id to wp_users.ID when supported.
	 *
	 * Skipped silently when wp_users is not InnoDB (common on legacy installs).
	 *
	 * @param string $chat_users_table Chat users table name.
	 * @return void
	 */
	private static function maybe_add_wp_users_foreign_key( $chat_users_table ) {
		global $wpdb;

		$wp_users_table = $wpdb->users;
		$constraint     = 'fk_rt_chat_users_wp_user';

		if ( self::foreign_key_exists( $chat_users_table, $constraint ) ) {
			return;
		}

		if ( ! self::table_uses_innodb( $wp_users_table ) ) {
			return;
		}

		self::add_foreign_key(
			$chat_users_table,
			$constraint,
			"FOREIGN KEY (wp_user_id) REFERENCES `{$wp_users_table}` (ID) ON DELETE CASCADE ON UPDATE CASCADE"
		);
	}

	/**
	 * Determine if a table uses the InnoDB storage engine.
	 *
	 * @param string $table Table name.
	 * @return bool
	 */
	private static function table_uses_innodb( $table ) {
		global $wpdb;

		$db_name = defined( 'DB_NAME' ) ? DB_NAME : '';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$engine = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT ENGINE FROM information_schema.TABLES
				WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s',
				$db_name,
				$table
			)
		);

		return 'InnoDB' === $engine;
	}
}
