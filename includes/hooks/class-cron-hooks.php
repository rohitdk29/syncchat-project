<?php
/**
 * Cron hooks — event cleanup and presence sweep.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Cron_Hooks
 */
class RT_Chat_Cron_Hooks {

	/**
	 * Register cron actions.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'rt_chat_daily_cleanup', array( __CLASS__, 'daily_cleanup' ) );
	}

	/**
	 * Daily maintenance tasks.
	 *
	 * @return void
	 */
	public static function daily_cleanup() {
		RT_Chat_Event_Repository::cleanup_old_events();
		RT_Chat_Presence_Service::sweep_stale_presence();
	}
}
