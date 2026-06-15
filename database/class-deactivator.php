<?php
/**
 * Plugin deactivation handler.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Deactivator
 */
class RT_Chat_Deactivator {

	/**
	 * Run on plugin deactivation.
	 *
	 * Tables and options are preserved so data survives reactivation.
	 * Full cleanup runs only from uninstall.php.
	 *
	 * @return void
	 */
	public static function deactivate() {
		// Clear scheduled cron hooks.
		$timestamp = wp_next_scheduled( 'rt_chat_daily_cleanup' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'rt_chat_daily_cleanup' );
		}

		flush_rewrite_rules();
	}
}
