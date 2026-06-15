<?php
/**
 * Plugin Name:       Realtime Chat
 * Plugin URI:        https://example.com/realtime-chat-plugin
 * Description:       Production-ready real-time multi-user chat for WordPress with JWT auth, groups, and mood-aware UI.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * Author:            Realtime Chat Team
 * Author URI:        https://example.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       realtime-chat-plugin
 * Domain Path:       /languages
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin root file path.
 */
define( 'RT_CHAT_PLUGIN_FILE', __FILE__ );

/**
 * Plugin basename for activation/deactivation helpers.
 */
define( 'RT_CHAT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Absolute path to the plugin directory.
 */
define( 'RT_CHAT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Public URL to the plugin directory.
 */
define( 'RT_CHAT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Load core configuration and autoloader.
 *
 * @return void
 */
function rt_chat_load_core() {
	static $loaded = false;

	if ( $loaded ) {
		return;
	}

	require_once RT_CHAT_PLUGIN_DIR . 'config/constants.php';
	require_once RT_CHAT_PLUGIN_DIR . 'config/capabilities.php';
	require_once RT_CHAT_PLUGIN_DIR . 'includes/class-autoloader.php';

	RT_Chat_Autoloader::register();

	$loaded = true;
}

/**
 * Plugin activation callback.
 *
 * @return void
 */
function rt_chat_on_activate() {
	rt_chat_load_core();

	RT_Chat_Activator::activate();
}

/**
 * Plugin deactivation callback.
 *
 * @return void
 */
function rt_chat_on_deactivate() {
	rt_chat_load_core();

	RT_Chat_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'rt_chat_on_activate' );
register_deactivation_hook( __FILE__, 'rt_chat_on_deactivate' );

rt_chat_load_core();

/**
 * Initialize plugin after WordPress loads.
 *
 * @return void
 */
function rt_chat_init_plugin() {
	RT_Chat_Plugin_Bootstrap::init();
}

add_action( 'plugins_loaded', 'rt_chat_init_plugin' );

/**
 * Run database migrations when an admin loads the dashboard (safety net for upgrades).
 *
 * @return void
 */
function rt_chat_maybe_upgrade_database() {
	if ( ! is_admin() || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	$installed = get_option( RT_CHAT_DB_VERSION_OPTION, '0' );

	if ( version_compare( $installed, RT_CHAT_DB_VERSION, '<' ) ) {
		RT_Chat_Migrator::migrate();
	}
}

add_action( 'admin_init', 'rt_chat_maybe_upgrade_database' );
