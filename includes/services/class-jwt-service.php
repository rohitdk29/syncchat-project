<?php
/**
 * JWT service — HS256 encode/decode using wp_salt() secret.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_JWT_Service
 */
class RT_Chat_JWT_Service {

	/**
	 * JWT algorithm.
	 */
	const ALGORITHM = 'HS256';

	/**
	 * Get signing secret derived from WordPress salts.
	 *
	 * @return string
	 */
	public static function get_secret() {
		return wp_salt( 'rt_chat_jwt' );
	}

	/**
	 * Issue an access token for a chat user.
	 *
	 * @param RT_Chat_Chat_User $chat_user Chat user model.
	 * @return string Encoded JWT.
	 */
	public static function issue_access_token( RT_Chat_Chat_User $chat_user ) {
		$now = time();

		$payload = array(
			'iss'          => get_site_url(),
			'sub'          => (string) $chat_user->wp_user_id,
			'chat_user_id' => $chat_user->id,
			'iat'          => $now,
			'exp'          => $now + RT_CHAT_JWT_EXPIRY,
			'jti'          => wp_generate_uuid4(),
			'type'         => 'access',
		);

		return self::encode( $payload );
	}

	/**
	 * Encode payload to JWT string.
	 *
	 * @param array $payload Claims.
	 * @return string
	 */
	public static function encode( array $payload ) {
		$header = array(
			'typ' => 'JWT',
			'alg' => self::ALGORITHM,
		);

		$segments = array(
			self::base64url_encode( wp_json_encode( $header ) ),
			self::base64url_encode( wp_json_encode( $payload ) ),
		);

		$signing_input = $segments[0] . '.' . $segments[1];
		$signature     = self::base64url_encode(
			hash_hmac( 'sha256', $signing_input, self::get_secret(), true )
		);

		return $signing_input . '.' . $signature;
	}

	/**
	 * Validate and decode a JWT access token.
	 *
	 * @param string $token Raw JWT.
	 * @return array|WP_Error Decoded payload or error.
	 */
	public static function validate_token( $token ) {
		if ( empty( $token ) || ! is_string( $token ) ) {
			return RT_Chat_Response::error(
				'rt_chat_token_missing',
				__( 'Authentication token is required.', 'realtime-chat-plugin' ),
				401
			);
		}

		$parts = explode( '.', $token );
		if ( 3 !== count( $parts ) ) {
			return self::invalid_token_error();
		}

		list( $header64, $payload64, $signature64 ) = $parts;

		$signing_input = $header64 . '.' . $payload64;
		$expected_sig  = self::base64url_encode(
			hash_hmac( 'sha256', $signing_input, self::get_secret(), true )
		);

		if ( ! hash_equals( $expected_sig, $signature64 ) ) {
			return self::invalid_token_error();
		}

		$header  = json_decode( self::base64url_decode( $header64 ), true );
		$payload = json_decode( self::base64url_decode( $payload64 ), true );

		if ( empty( $header['alg'] ) || self::ALGORITHM !== $header['alg'] ) {
			return self::invalid_token_error();
		}

		if ( empty( $payload ) || ! is_array( $payload ) ) {
			return self::invalid_token_error();
		}

		if ( empty( $payload['exp'] ) || time() > (int) $payload['exp'] ) {
			return RT_Chat_Response::error(
				'rt_chat_token_expired',
				__( 'Authentication token has expired.', 'realtime-chat-plugin' ),
				401
			);
		}

		if ( empty( $payload['iss'] ) || $payload['iss'] !== get_site_url() ) {
			return self::invalid_token_error();
		}

		if ( empty( $payload['type'] ) || 'access' !== $payload['type'] ) {
			return self::invalid_token_error();
		}

		if ( empty( $payload['chat_user_id'] ) || empty( $payload['sub'] ) ) {
			return self::invalid_token_error();
		}

		return $payload;
	}

	/**
	 * Invalid token error helper.
	 *
	 * @return WP_Error
	 */
	private static function invalid_token_error() {
		return RT_Chat_Response::error(
			'rt_chat_token_invalid',
			__( 'Authentication token is invalid.', 'realtime-chat-plugin' ),
			401
		);
	}

	/**
	 * Base64url encode.
	 *
	 * @param string $data Raw data.
	 * @return string
	 */
	private static function base64url_encode( $data ) {
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
	}

	/**
	 * Base64url decode.
	 *
	 * @param string $data Encoded data.
	 * @return string
	 */
	private static function base64url_decode( $data ) {
		$padding = 4 - ( strlen( $data ) % 4 );
		if ( $padding < 4 ) {
			$data .= str_repeat( '=', $padding );
		}

		return base64_decode( strtr( $data, '-_', '+/' ) );
	}
}
