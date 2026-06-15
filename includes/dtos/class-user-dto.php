<?php
/**
 * Public user DTO for search/list responses.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_User_DTO
 */
class RT_Chat_User_DTO {

	/**
	 * @param RT_Chat_Chat_User $user Chat user.
	 * @return array<string, mixed>
	 */
	public static function from_model( RT_Chat_Chat_User $user ) {
		return array(
			'id'           => $user->id,
			'display_name' => $user->display_name,
			'avatar_url'   => $user->avatar_url,
			'is_online'    => $user->is_online,
			'last_seen_at' => $user->last_seen_at,
		);
	}
}
