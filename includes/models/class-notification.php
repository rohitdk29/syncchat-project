<?php
/**
 * Notification model.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Notification
 */
class RT_Chat_Notification {

	/** @var int */
	public $id = 0;
	/** @var int */
	public $chat_user_id = 0;
	/** @var string */
	public $type = 'message';
	/** @var string */
	public $title = '';
	/** @var array|null */
	public $payload = null;
	/** @var bool */
	public $is_read = false;
	/** @var string */
	public $created_at = '';

	/**
	 * @param object|null $row DB row.
	 * @return self
	 */
	public static function from_row( $row ) {
		$n = new self();
		if ( ! $row ) {
			return $n;
		}
		$n->id           = (int) $row->id;
		$n->chat_user_id = (int) $row->chat_user_id;
		$n->type         = (string) $row->type;
		$n->title        = (string) $row->title;
		$n->payload      = $row->payload ? json_decode( (string) $row->payload, true ) : null;
		$n->is_read      = (bool) $row->is_read;
		$n->created_at   = (string) $row->created_at;
		return $n;
	}
}
