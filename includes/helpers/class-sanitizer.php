<?php
/**
 * Input sanitization helpers.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Sanitizer
 */
class RT_Chat_Sanitizer {

	/**
	 * Sanitize display name for chat profile.
	 *
	 * @param string $value Raw display name.
	 * @return string
	 */
	public static function display_name( $value ) {
		return sanitize_text_field( wp_unslash( $value ) );
	}

	/**
	 * Sanitize avatar URL.
	 *
	 * @param string $value Raw URL.
	 * @return string
	 */
	public static function avatar_url( $value ) {
		return esc_url_raw( wp_unslash( $value ) );
	}
}
