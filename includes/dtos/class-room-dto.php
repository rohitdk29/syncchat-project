<?php
/**
 * Room response DTO.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Room_DTO
 */
class RT_Chat_Room_DTO {

	/**
	 * @param RT_Chat_Room $room            Room model.
	 * @param array        $extra           Extra fields (members, unread_count, etc.).
	 * @return array<string, mixed>
	 */
	public static function from_model( RT_Chat_Room $room, array $extra = array() ) {
		return array_merge(
			array(
				'id'              => $room->id,
				'type'            => $room->type,
				'name'            => $room->name,
				'slug'            => $room->slug,
				'avatar_url'      => $room->avatar_url,
				'created_by'      => $room->created_by,
				'last_message_at' => $room->last_message_at,
				'mood_theme'      => $room->mood_theme,
				'created_at'      => $room->created_at,
			),
			$extra
		);
	}
}
