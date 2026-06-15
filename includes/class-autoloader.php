<?php
/**
 * PSR-4-style autoloader for RT_Chat_* classes.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Autoloader
 */
class RT_Chat_Autoloader {

	/**
	 * Register the autoloader.
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Autoload RT_Chat_* classes from known directories.
	 *
	 * @param string $class Class name.
	 * @return void
	 */
	public static function autoload( $class ) {
		if ( strpos( $class, 'RT_Chat_' ) !== 0 ) {
			return;
		}

		$relative = strtolower( str_replace( '_', '-', substr( $class, strlen( 'RT_Chat_' ) ) ) );
		$file     = 'class-' . $relative . '.php';

		$directories = array(
			RT_CHAT_PLUGIN_DIR . 'includes/',
			RT_CHAT_PLUGIN_DIR . 'database/',
			RT_CHAT_PLUGIN_DIR . 'includes/api/',
			RT_CHAT_PLUGIN_DIR . 'includes/controllers/',
			RT_CHAT_PLUGIN_DIR . 'includes/services/',
			RT_CHAT_PLUGIN_DIR . 'includes/repositories/',
			RT_CHAT_PLUGIN_DIR . 'includes/models/',
			RT_CHAT_PLUGIN_DIR . 'includes/middleware/',
			RT_CHAT_PLUGIN_DIR . 'includes/helpers/',
			RT_CHAT_PLUGIN_DIR . 'includes/dtos/',
			RT_CHAT_PLUGIN_DIR . 'includes/hooks/',
			RT_CHAT_PLUGIN_DIR . 'includes/admin/',
			RT_CHAT_PLUGIN_DIR . 'includes/shortcodes/',
		);

		foreach ( $directories as $directory ) {
			$path = $directory . $file;
			if ( is_readable( $path ) ) {
				require_once $path;
				return;
			}
		}
	}
}
