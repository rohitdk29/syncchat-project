<?php
/**
 * Chat message model.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Message
 */
class RT_Chat_Message {

	/** @var int */
	public $id = 0;
	/** @var int */
	public $room_id = 0;
	/** @var int */
	public $sender_id = 0;
	/** @var string */
	public $body = '';
	/** @var string */
	public $message_type = 'text';
	/** @var float|null */
	public $sentiment_score = null;
	/** @var string */
	public $mood_tag = 'neutral';
	/** @var int|null */
	public $reply_to_id = null;
	/** @var bool */
	public $is_deleted = false;
	/** @var string */
	public $created_at = '';

	/**
	 * @param object|null $row DB row.
	 * @return self
	 */
	public static function from_row( $row ) {
		$message = new self();
		if ( ! $row ) {
			return $message;
		}
		$message->id              = (int) $row->id;
		$message->room_id         = (int) $row->room_id;
		$message->sender_id       = (int) $row->sender_id;
		$message->body            = (string) $row->body;
		$message->message_type    = (string) $row->message_type;
		$message->sentiment_score = null !== $row->sentiment_score ? (float) $row->sentiment_score : null;
		$message->mood_tag        = (string) $row->mood_tag;
		$message->reply_to_id     = $row->reply_to_id ? (int) $row->reply_to_id : null;
		$message->is_deleted      = (bool) $row->is_deleted;
		$message->created_at      = (string) $row->created_at;
		return $message;
	}
}
