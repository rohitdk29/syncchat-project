<?php
/**
 * Main plugin bootstrap — wires hooks for later phases.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Plugin_Bootstrap
 */
class RT_Chat_Plugin_Bootstrap {

	/**
	 * Initialize plugin services and hooks.
	 *
	 * @return void
	 */
	public static function init() {
		self::load_textdomain();
		self::register_hooks();
	}

	/**
	 * Load plugin translations.
	 *
	 * @return void
	 */
	private static function load_textdomain() {
		load_plugin_textdomain(
			'realtime-chat-plugin',
			false,
			dirname( RT_CHAT_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Register WordPress hooks (extended in later phases).
	 *
	 * @return void
	 */
	private static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'on_init' ) );
		add_action( 'rest_api_init', array( 'RT_Chat_REST_Route_Registrar', 'register_routes' ) );
		RT_Chat_Asset_Hooks::register();
		RT_Chat_Cron_Hooks::register();
	}

	/**
	 * General init hook handler.
	 *
	 * @return void
	 */
	public static function on_init() {
		/**
		 * Fires when Realtime Chat has finished loading.
		 *
		 * @since 1.0.0
		 */
		do_action( 'rt_chat_loaded' );
	}

	/**
	 * Get a plugin table name with prefix.
	 *
	 * @param string $logical_key Key from RT_Chat_DB_Installer::get_table_names().
	 * @return string|null
	 */
	public static function get_table( $logical_key ) {
		$tables = RT_Chat_DB_Installer::get_table_names();

		return isset( $tables[ $logical_key ] ) ? $tables[ $logical_key ] : null;
	}
}
