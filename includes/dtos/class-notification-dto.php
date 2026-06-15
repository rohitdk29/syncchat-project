<?php
/**
 * Notification response DTO.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Notification_DTO
 */
class RT_Chat_Notification_DTO {

	/**
	 * @param RT_Chat_Notification $notification Notification model.
	 * @return array<string, mixed>
	 */
	public static function from_model( RT_Chat_Notification $notification ) {
		return array(
			'id'           => $notification->id,
			'type'         => $notification->type,
			'title'        => $notification->title,
			'payload'      => $notification->payload,
			'is_read'      => $notification->is_read,
			'created_at'   => $notification->created_at,
		);
	}
}
