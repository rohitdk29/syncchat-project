<?php
/**
 * Plugin constants.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin version (semver).
 */
if ( ! defined( 'RT_CHAT_VERSION' ) ) {
	define( 'RT_CHAT_VERSION', '1.0.0' );
}

/**
 * Database schema version — bump when migrations change.
 */
if ( ! defined( 'RT_CHAT_DB_VERSION' ) ) {
	define( 'RT_CHAT_DB_VERSION', '1.0.0' );
}

/**
 * Option name storing the installed DB version.
 */
if ( ! defined( 'RT_CHAT_DB_VERSION_OPTION' ) ) {
	define( 'RT_CHAT_DB_VERSION_OPTION', 'rt_chat_db_version' );
}

/**
 * Minimum WordPress version.
 */
if ( ! defined( 'RT_CHAT_MIN_WP_VERSION' ) ) {
	define( 'RT_CHAT_MIN_WP_VERSION', '6.0' );
}

/**
 * Minimum PHP version.
 */
if ( ! defined( 'RT_CHAT_MIN_PHP_VERSION' ) ) {
	define( 'RT_CHAT_MIN_PHP_VERSION', '8.1' );
}

/**
 * Custom table suffixes (without $wpdb->prefix).
 */
if ( ! defined( 'RT_CHAT_TABLE_USERS' ) ) {
	define( 'RT_CHAT_TABLE_USERS', 'chat_users' );
}
if ( ! defined( 'RT_CHAT_TABLE_ROOMS' ) ) {
	define( 'RT_CHAT_TABLE_ROOMS', 'chat_rooms' );
}
if ( ! defined( 'RT_CHAT_TABLE_ROOM_MEMBERS' ) ) {
	define( 'RT_CHAT_TABLE_ROOM_MEMBERS', 'chat_room_members' );
}
if ( ! defined( 'RT_CHAT_TABLE_MESSAGES' ) ) {
	define( 'RT_CHAT_TABLE_MESSAGES', 'chat_messages' );
}
if ( ! defined( 'RT_CHAT_TABLE_NOTIFICATIONS' ) ) {
	define( 'RT_CHAT_TABLE_NOTIFICATIONS', 'chat_notifications' );
}
if ( ! defined( 'RT_CHAT_TABLE_EVENTS' ) ) {
	define( 'RT_CHAT_TABLE_EVENTS', 'chat_events' );
}

/**
 * REST API namespace (used in /wp-json/{namespace}/).
 */
if ( ! defined( 'RT_CHAT_REST_NAMESPACE' ) ) {
	define( 'RT_CHAT_REST_NAMESPACE', 'rt-chat/v1' );
}

/**
 * JWT access token lifetime in seconds (24 hours).
 */
if ( ! defined( 'RT_CHAT_JWT_EXPIRY' ) ) {
	define( 'RT_CHAT_JWT_EXPIRY', 86400 );
}

/**
 * Refresh token lifetime in seconds (7 days).
 */
if ( ! defined( 'RT_CHAT_JWT_REFRESH_EXPIRY' ) ) {
	define( 'RT_CHAT_JWT_REFRESH_EXPIRY', 604800 );
}

/**
 * Max failed login attempts before rate limit.
 */
if ( ! defined( 'RT_CHAT_LOGIN_RATE_LIMIT' ) ) {
	define( 'RT_CHAT_LOGIN_RATE_LIMIT', 5 );
}

/**
 * Login rate limit window in seconds (15 minutes).
 */
if ( ! defined( 'RT_CHAT_LOGIN_RATE_WINDOW' ) ) {
	define( 'RT_CHAT_LOGIN_RATE_WINDOW', 900 );
}

/**
 * Default pagination page size.
 */
if ( ! defined( 'RT_CHAT_PER_PAGE' ) ) {
	define( 'RT_CHAT_PER_PAGE', 20 );
}

/**
 * Maximum pagination page size.
 */
if ( ! defined( 'RT_CHAT_PER_PAGE_MAX' ) ) {
	define( 'RT_CHAT_PER_PAGE_MAX', 100 );
}

/**
 * Typing indicator transient TTL in seconds.
 */
if ( ! defined( 'RT_CHAT_TYPING_TTL' ) ) {
	define( 'RT_CHAT_TYPING_TTL', 5 );
}

/**
 * Online presence timeout in seconds (user considered offline after).
 */
if ( ! defined( 'RT_CHAT_PRESENCE_TIMEOUT' ) ) {
	define( 'RT_CHAT_PRESENCE_TIMEOUT', 60 );
}

/**
 * Message send rate limit per minute.
 */
if ( ! defined( 'RT_CHAT_MESSAGE_RATE_LIMIT' ) ) {
	define( 'RT_CHAT_MESSAGE_RATE_LIMIT', 60 );
}

/**
 * Long-poll hold timeout in seconds.
 */
if ( ! defined( 'RT_CHAT_POLL_TIMEOUT' ) ) {
	define( 'RT_CHAT_POLL_TIMEOUT', 25 );
}

/**
 * Long-poll sleep interval in microseconds (500ms).
 */
if ( ! defined( 'RT_CHAT_POLL_SLEEP_US' ) ) {
	define( 'RT_CHAT_POLL_SLEEP_US', 500000 );
}

/**
 * Max events returned per poll batch.
 */
if ( ! defined( 'RT_CHAT_EVENT_BATCH_SIZE' ) ) {
	define( 'RT_CHAT_EVENT_BATCH_SIZE', 50 );
}

/**
 * Poll requests per minute per user.
 */
if ( ! defined( 'RT_CHAT_POLL_RATE_LIMIT' ) ) {
	define( 'RT_CHAT_POLL_RATE_LIMIT', 30 );
}

/**
 * Days to retain processed events before cleanup.
 */
if ( ! defined( 'RT_CHAT_EVENT_RETENTION_DAYS' ) ) {
	define( 'RT_CHAT_EVENT_RETENTION_DAYS', 7 );
}

/**
 * Recommended presence heartbeat interval (frontend).
 */
if ( ! defined( 'RT_CHAT_HEARTBEAT_INTERVAL' ) ) {
	define( 'RT_CHAT_HEARTBEAT_INTERVAL', 30 );
}
