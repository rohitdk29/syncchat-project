<?php
/**
 * Chat room model.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Room
 */
class RT_Chat_Room {

	/** @var int */
	public $id = 0;
	/** @var string */
	public $type = 'dm';
	/** @var string|null */
	public $name = null;
	/** @var string */
	public $slug = '';
	/** @var string */
	public $avatar_url = '';
	/** @var int|null */
	public $created_by = null;
	/** @var string|null */
	public $last_message_at = null;
	/** @var string */
	public $mood_theme = 'neutral';
	/** @var string */
	public $created_at = '';

	/**
	 * @param object|null $row DB row.
	 * @return self
	 */
	public static function from_row( $row ) {
		$room = new self();
		if ( ! $row ) {
			return $room;
		}
		$room->id              = (int) $row->id;
		$room->type            = (string) $row->type;
		$room->name            = $row->name ? (string) $row->name : null;
		$room->slug            = (string) $row->slug;
		$room->avatar_url      = (string) $row->avatar_url;
		$room->created_by      = $row->created_by ? (int) $row->created_by : null;
		$room->last_message_at = $row->last_message_at ? (string) $row->last_message_at : null;
		$room->mood_theme      = (string) $row->mood_theme;
		$room->created_at      = (string) $row->created_at;
		return $room;
	}
}
