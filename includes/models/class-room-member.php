<?php
/**
 * Room member model.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Room_Member
 */
class RT_Chat_Room_Member {

	/** @var int */
	public $id = 0;
	/** @var int */
	public $room_id = 0;
	/** @var int */
	public $chat_user_id = 0;
	/** @var string */
	public $role = 'member';
	/** @var string */
	public $joined_at = '';
	/** @var int */
	public $last_read_message_id = 0;
	/** @var bool */
	public $is_muted = false;

	/**
	 * @param object|null $row DB row.
	 * @return self
	 */
	public static function from_row( $row ) {
		$m = new self();
		if ( ! $row ) {
			return $m;
		}
		$m->id                    = (int) $row->id;
		$m->room_id               = (int) $row->room_id;
		$m->chat_user_id          = (int) $row->chat_user_id;
		$m->role                  = (string) $row->role;
		$m->joined_at             = (string) $row->joined_at;
		$m->last_read_message_id  = (int) $row->last_read_message_id;
		$m->is_muted              = (bool) $row->is_muted;
		return $m;
	}
}
