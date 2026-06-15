<?php
/**
 * Plugin activation handler.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Activator
 */
class RT_Chat_Activator {

	/**
	 * Run on plugin activation.
	 *
	 * @return void
	 */
	public static function activate() {
		self::check_requirements();

		// Create / update tables and run versioned migrations.
		RT_Chat_Migrator::migrate();

		// Register custom capabilities for roles.
		rt_chat_register_capabilities();

		// Store activation metadata.
		update_option( 'rt_chat_activated_at', current_time( 'mysql' ) );
		update_option( 'rt_chat_version', RT_CHAT_VERSION );

		// Schedule any future cron jobs (placeholder for later phases).
		if ( ! wp_next_scheduled( 'rt_chat_daily_cleanup' ) ) {
			wp_schedule_event( time(), 'daily', 'rt_chat_daily_cleanup' );
		}

		flush_rewrite_rules();
	}

	/**
	 * Verify WordPress and PHP versions before activation proceeds.
	 *
	 * @return void
	 */
	private static function check_requirements() {
		global $wp_version;

		if ( version_compare( PHP_VERSION, RT_CHAT_MIN_PHP_VERSION, '<' ) ) {
			deactivate_plugins( RT_CHAT_PLUGIN_BASENAME );
			wp_die(
				esc_html(
					sprintf(
						/* translators: %s: minimum PHP version */
						__( 'Realtime Chat requires PHP %s or higher.', 'realtime-chat-plugin' ),
						RT_CHAT_MIN_PHP_VERSION
					)
				),
				esc_html__( 'Plugin Activation Error', 'realtime-chat-plugin' ),
				array( 'back_link' => true )
			);
		}

		if ( version_compare( $wp_version, RT_CHAT_MIN_WP_VERSION, '<' ) ) {
			deactivate_plugins( RT_CHAT_PLUGIN_BASENAME );
			wp_die(
				esc_html(
					sprintf(
						/* translators: %s: minimum WordPress version */
						__( 'Realtime Chat requires WordPress %s or higher.', 'realtime-chat-plugin' ),
						RT_CHAT_MIN_WP_VERSION
					)
				),
				esc_html__( 'Plugin Activation Error', 'realtime-chat-plugin' ),
				array( 'back_link' => true )
			);
		}
	}
}
