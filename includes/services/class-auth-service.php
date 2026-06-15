<?php
/**
 * Authentication service — register, login, logout, refresh, token issuance.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Auth_Service
 */
class RT_Chat_Auth_Service {

	/**
	 * Register a new WordPress user and chat profile.
	 *
	 * @param array $data Registration input.
	 * @return array|WP_Error Token response data.
	 */
	public static function register( array $data ) {
		$errors = RT_Chat_Validator::validate_register( $data );
		if ( ! empty( $errors ) ) {
			return RT_Chat_Response::validation_error( $errors );
		}

		$username     = sanitize_user( $data['username'], true );
		$email        = sanitize_email( $data['email'] );
		$password     = (string) $data['password'];
		$display_name = ! empty( $data['display_name'] )
			? RT_Chat_Sanitizer::display_name( $data['display_name'] )
			: $username;

		// WordPress handles secure password hashing on user creation.
		$wp_user_id = wp_create_user( $username, $password, $email );

		if ( is_wp_error( $wp_user_id ) ) {
			return RT_Chat_Response::error(
				'rt_chat_register_failed',
				$wp_user_id->get_error_message(),
				400
			);
		}

		$wp_user = get_userdata( $wp_user_id );
		$wp_user->set_role( 'subscriber' );

		wp_update_user(
			array(
				'ID'           => $wp_user_id,
				'display_name' => $display_name,
			)
		);

		$chat_user = RT_Chat_User_Repository::create_from_wp_user( $wp_user_id, $display_name );
		if ( is_wp_error( $chat_user ) ) {
			return $chat_user;
		}

		RT_Chat_User_Repository::mark_online( $chat_user->id );

		return self::build_auth_response( $chat_user );
	}

	/**
	 * Authenticate user with username/email and password.
	 *
	 * @param array $data Login input.
	 * @return array|WP_Error
	 */
	public static function login( array $data ) {
		$errors = RT_Chat_Validator::validate_login( $data );
		if ( ! empty( $errors ) ) {
			return RT_Chat_Response::validation_error( $errors );
		}

		$login    = sanitize_text_field( $data['login'] );
		$password = (string) $data['password'];

		$rate_check = RT_Chat_Rate_Limit_Middleware::check_login_allowed( $login );
		if ( is_wp_error( $rate_check ) ) {
			return $rate_check;
		}

		$wp_user = self::resolve_wp_user_by_login( $login );
		if ( ! $wp_user ) {
			RT_Chat_Rate_Limit_Middleware::record_failed_login( $login );
			return RT_Chat_Response::error(
				'rt_chat_invalid_credentials',
				__( 'Invalid username or password.', 'realtime-chat-plugin' ),
				401
			);
		}

		// wp_check_password uses WordPress password hashes (bcrypt/phpass).
		if ( ! wp_check_password( $password, $wp_user->user_pass, $wp_user->ID ) ) {
			RT_Chat_Rate_Limit_Middleware::record_failed_login( $login );
			return RT_Chat_Response::error(
				'rt_chat_invalid_credentials',
				__( 'Invalid username or password.', 'realtime-chat-plugin' ),
				401
			);
		}

		if ( ! user_can( $wp_user, 'rt_chat_access' ) ) {
			return RT_Chat_Response::error(
				'rt_chat_forbidden',
				__( 'You do not have permission to access chat.', 'realtime-chat-plugin' ),
				403
			);
		}

		RT_Chat_Rate_Limit_Middleware::clear_login_attempts( $login );

		$chat_user = RT_Chat_User_Repository::find_by_wp_user_id( $wp_user->ID );
		if ( ! $chat_user ) {
			$chat_user = RT_Chat_User_Repository::create_from_wp_user( $wp_user->ID );
			if ( is_wp_error( $chat_user ) ) {
				return $chat_user;
			}
		}

		RT_Chat_User_Repository::mark_online( $chat_user->id );

		return self::build_auth_response( $chat_user );
	}

	/**
	 * Logout — invalidate refresh token and mark offline.
	 *
	 * @param RT_Chat_Chat_User $chat_user Current chat user.
	 * @return array
	 */
	public static function logout( RT_Chat_Chat_User $chat_user ) {
		RT_Chat_User_Repository::clear_refresh_token_hash( $chat_user->id );
		RT_Chat_User_Repository::mark_offline( $chat_user->id );

		return array(
			'message' => __( 'Logged out successfully.', 'realtime-chat-plugin' ),
		);
	}

	/**
	 * Refresh access token using a valid refresh token.
	 *
	 * @param array $data Request data containing refresh_token.
	 * @return array|WP_Error
	 */
	public static function refresh( array $data ) {
		$errors = RT_Chat_Validator::validate_refresh( $data );
		if ( ! empty( $errors ) ) {
			return RT_Chat_Response::validation_error( $errors );
		}

		$refresh_token = sanitize_text_field( $data['refresh_token'] );
		$chat_user_id  = self::verify_refresh_token( $refresh_token );

		if ( is_wp_error( $chat_user_id ) ) {
			return $chat_user_id;
		}

		$chat_user = RT_Chat_User_Repository::find_by_id( $chat_user_id );
		if ( ! $chat_user ) {
			return RT_Chat_Response::error(
				'rt_chat_token_invalid',
				__( 'Refresh token is invalid.', 'realtime-chat-plugin' ),
				401
			);
		}

		return self::build_auth_response( $chat_user );
	}

	/**
	 * Get current authenticated user profile.
	 *
	 * @param RT_Chat_Chat_User $chat_user Chat user.
	 * @return array
	 */
	public static function me( RT_Chat_Chat_User $chat_user ) {
		$wp_user = get_userdata( $chat_user->wp_user_id );

		return array(
			'user'      => $chat_user->to_public_array(),
			'wp_user'   => array(
				'id'       => $wp_user ? (int) $wp_user->ID : 0,
				'email'    => $wp_user ? $wp_user->user_email : '',
				'username' => $wp_user ? $wp_user->user_login : '',
			),
			'token_exp' => RT_Chat_Auth_Middleware::get_token_payload()
				? (int) RT_Chat_Auth_Middleware::get_token_payload()['exp']
				: null,
		);
	}

	/**
	 * Build token + user response payload.
	 *
	 * @param RT_Chat_Chat_User $chat_user Chat user.
	 * @return array
	 */
	private static function build_auth_response( RT_Chat_Chat_User $chat_user ) {
		$access_token  = RT_Chat_JWT_Service::issue_access_token( $chat_user );
		$refresh_token = self::generate_refresh_token();

		self::store_refresh_token( $chat_user->id, $refresh_token );

		return array(
			'access_token'  => $access_token,
			'refresh_token' => $refresh_token,
			'token_type'    => 'Bearer',
			'expires_in'    => RT_CHAT_JWT_EXPIRY,
			'user'          => $chat_user->to_public_array(),
		);
	}

	/**
	 * Generate a cryptographically secure refresh token.
	 *
	 * @return string
	 */
	private static function generate_refresh_token() {
		return bin2hex( random_bytes( 32 ) );
	}

	/**
	 * Hash and persist refresh token.
	 *
	 * @param int    $chat_user_id  Chat user ID.
	 * @param string $refresh_token Plain refresh token.
	 * @return void
	 */
	private static function store_refresh_token( $chat_user_id, $refresh_token ) {
		$hash = self::hash_refresh_token( $refresh_token );
		RT_Chat_User_Repository::update_refresh_token_hash( $chat_user_id, $hash );
	}

	/**
	 * Hash refresh token using WordPress salt.
	 *
	 * @param string $refresh_token Plain token.
	 * @return string
	 */
	private static function hash_refresh_token( $refresh_token ) {
		return wp_hash( $refresh_token, 'rt_chat_refresh' );
	}

	/**
	 * Verify refresh token and return chat user ID.
	 *
	 * @param string $refresh_token Plain refresh token.
	 * @return int|WP_Error
	 */
	private static function verify_refresh_token( $refresh_token ) {
		global $wpdb;

		$table = $wpdb->prefix . RT_CHAT_TABLE_USERS;
		$hash  = self::hash_refresh_token( $refresh_token );

		$chat_user_id = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM ' . $table . ' WHERE refresh_token_hash = %s LIMIT 1', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$hash
			)
		);

		if ( ! $chat_user_id ) {
			return RT_Chat_Response::error(
				'rt_chat_token_invalid',
				__( 'Refresh token is invalid or expired.', 'realtime-chat-plugin' ),
				401
			);
		}

		return (int) $chat_user_id;
	}

	/**
	 * Resolve WP_User by username or email.
	 *
	 * @param string $login Username or email.
	 * @return WP_User|null
	 */
	private static function resolve_wp_user_by_login( $login ) {
		if ( is_email( $login ) ) {
			$user = get_user_by( 'email', $login );
			return $user ? $user : null;
		}

		$user = get_user_by( 'login', $login );
		return $user ? $user : null;
	}
}
