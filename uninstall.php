<?php
/**
 * Uninstall cleanup — runs when the plugin is deleted from WordPress.
 *
 * @package RT_Chat
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Load minimal plugin files required for uninstall.
 *
 * @return void
 */
function rt_chat_uninstall_load() {
	$plugin_dir = dirname( __FILE__ );

	if ( ! defined( 'RT_CHAT_PLUGIN_DIR' ) ) {
		define( 'RT_CHAT_PLUGIN_DIR', trailingslashit( $plugin_dir ) );
	}

	require_once RT_CHAT_PLUGIN_DIR . 'config/constants.php';
	require_once RT_CHAT_PLUGIN_DIR . 'config/capabilities.php';
	require_once RT_CHAT_PLUGIN_DIR . 'database/class-db-installer.php';
}

rt_chat_uninstall_load();

// Drop custom tables.
RT_Chat_DB_Installer::drop_tables();

// Remove capabilities from all roles.
rt_chat_remove_capabilities();

// Delete plugin options.
$options = array(
	RT_CHAT_DB_VERSION_OPTION,
	'rt_chat_version',
	'rt_chat_activated_at',
);

foreach ( $options as $option ) {
	delete_option( $option );
}

// Remove site options on multisite when applicable.
if ( is_multisite() ) {
	foreach ( $options as $option ) {
		delete_site_option( $option );
	}
}

// Clear any remaining scheduled events.
wp_clear_scheduled_hook( 'rt_chat_daily_cleanup' );
