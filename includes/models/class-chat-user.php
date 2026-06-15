<?php
/**
 * Chat user model — represents a row in wp_chat_users.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Chat_User
 */
class RT_Chat_Chat_User {

	/**
	 * Chat user ID.
	 *
	 * @var int
	 */
	public $id = 0;

	/**
	 * Linked WordPress user ID.
	 *
	 * @var int
	 */
	public $wp_user_id = 0;

	/**
	 * Display name shown in chat.
	 *
	 * @var string
	 */
	public $display_name = '';

	/**
	 * Avatar image URL.
	 *
	 * @var string
	 */
	public $avatar_url = '';

	/**
	 * Status message / bio.
	 *
	 * @var string
	 */
	public $status_message = '';

	/**
	 * Online flag.
	 *
	 * @var bool
	 */
	public $is_online = false;

	/**
	 * Last seen datetime (MySQL format).
	 *
	 * @var string|null
	 */
	public $last_seen_at = null;

	/**
	 * Dark mode preference.
	 *
	 * @var bool
	 */
	public $dark_mode = false;

	/**
	 * Created timestamp.
	 *
	 * @var string
	 */
	public $created_at = '';

	/**
	 * Updated timestamp.
	 *
	 * @var string
	 */
	public $updated_at = '';

	/**
	 * Create model from database row object.
	 *
	 * @param object $row Database row.
	 * @return self
	 */
	public static function from_row( $row ) {
		$user = new self();

		if ( ! $row ) {
			return $user;
		}

		$user->id             = (int) $row->id;
		$user->wp_user_id     = (int) $row->wp_user_id;
		$user->display_name   = (string) $row->display_name;
		$user->avatar_url     = (string) $row->avatar_url;
		$user->status_message = (string) $row->status_message;
		$user->is_online      = (bool) $row->is_online;
		$user->last_seen_at   = $row->last_seen_at ? (string) $row->last_seen_at : null;
		$user->dark_mode      = (bool) $row->dark_mode;
		$user->created_at     = (string) $row->created_at;
		$user->updated_at     = (string) $row->updated_at;

		return $user;
	}

	/**
	 * Convert to safe array for API responses (no secrets).
	 *
	 * @return array<string, mixed>
	 */
	public function to_public_array() {
		return array(
			'id'             => $this->id,
			'wp_user_id'     => $this->wp_user_id,
			'display_name'   => $this->display_name,
			'avatar_url'     => $this->avatar_url,
			'status_message' => $this->status_message,
			'is_online'      => $this->is_online,
			'last_seen_at'   => $this->last_seen_at,
			'dark_mode'      => $this->dark_mode,
			'created_at'     => $this->created_at,
		);
	}
}
