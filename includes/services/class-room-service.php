<?php
/**
 * Room service — create, list, join, leave, DM handling.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Room_Service
 */
class RT_Chat_Room_Service {

	/**
	 * Create a group or DM room.
	 *
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @param array             $data      Request data.
	 * @return array|WP_Error
	 */
	public static function create( RT_Chat_Chat_User $chat_user, array $data ) {
		$errors = RT_Chat_Validator::validate_room_create( $data );
		if ( ! empty( $errors ) ) {
			return RT_Chat_Response::validation_error( $errors );
		}

		$type = sanitize_text_field( $data['type'] );

		if ( 'dm' === $type ) {
			return self::create_or_get_dm( $chat_user, (int) $data['target_user_id'] );
		}

		return self::create_group( $chat_user, $data );
	}

	/**
	 * List rooms for current user.
	 *
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @param int               $page      Page.
	 * @param int               $per_page  Per page.
	 * @return array
	 */
	public static function list_rooms( RT_Chat_Chat_User $chat_user, $page, $per_page ) {
		$offset = ( $page - 1 ) * $per_page;
		$result = RT_Chat_Room_Repository::list_for_user( $chat_user->id, $offset, $per_page );

		$items = array();
		foreach ( $result['items'] as $room ) {
			$items[] = self::format_room( $room, $chat_user->id );
		}

		return RT_Chat_Pagination_DTO::wrap(
			$items,
			RT_Chat_Pagination::meta( $page, $per_page, $result['total'] )
		);
	}

	/**
	 * Get single room details.
	 *
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @param int               $room_id   Room ID.
	 * @return array|WP_Error
	 */
	public static function get_room( RT_Chat_Chat_User $chat_user, $room_id ) {
		$check = RT_Chat_Room_Middleware::require_membership( $room_id, $chat_user );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$room = RT_Chat_Room_Repository::find_by_id( $room_id );
		return self::format_room( $room, $chat_user->id, true );
	}

	/**
	 * Join a group room.
	 *
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @param array             $data      Request data.
	 * @return array|WP_Error
	 */
	public static function join( RT_Chat_Chat_User $chat_user, array $data ) {
		$errors = RT_Chat_Validator::validate_room_action( $data );
		if ( ! empty( $errors ) ) {
			return RT_Chat_Response::validation_error( $errors );
		}

		$room_id = (int) $data['room_id'];
		$room    = RT_Chat_Room_Repository::find_by_id( $room_id );

		if ( ! $room ) {
			return RT_Chat_Response::error( 'rt_chat_room_not_found', __( 'Room not found.', 'realtime-chat-plugin' ), 404 );
		}

		if ( 'dm' === $room->type ) {
			return RT_Chat_Response::error(
				'rt_chat_invalid_action',
				__( 'Cannot join a direct message room.', 'realtime-chat-plugin' ),
				400
			);
		}

		$member = RT_Chat_Room_Member_Repository::add_member( $room_id, $chat_user->id, 'member' );
		if ( is_wp_error( $member ) ) {
			return $member;
		}

		RT_Chat_Event_Repository::push( $room_id, 'member_joined', array( 'chat_user_id' => $chat_user->id ) );

		return array(
			'message' => __( 'Joined room successfully.', 'realtime-chat-plugin' ),
			'room'    => self::format_room( $room, $chat_user->id ),
		);
	}

	/**
	 * Leave a room.
	 *
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @param array             $data      Request data.
	 * @return array|WP_Error
	 */
	public static function leave( RT_Chat_Chat_User $chat_user, array $data ) {
		$errors = RT_Chat_Validator::validate_room_action( $data );
		if ( ! empty( $errors ) ) {
			return RT_Chat_Response::validation_error( $errors );
		}

		$room_id = (int) $data['room_id'];
		$check   = RT_Chat_Room_Middleware::require_membership( $room_id, $chat_user );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		RT_Chat_Room_Member_Repository::remove_member( $room_id, $chat_user->id );
		RT_Chat_Event_Repository::push( $room_id, 'member_left', array( 'chat_user_id' => $chat_user->id ) );

		return array( 'message' => __( 'Left room successfully.', 'realtime-chat-plugin' ) );
	}

	/**
	 * @param RT_Chat_Chat_User $chat_user    Current user.
	 * @param int               $target_id    Target chat user ID.
	 * @return array|WP_Error
	 */
	private static function create_or_get_dm( RT_Chat_Chat_User $chat_user, $target_id ) {
		if ( $target_id === $chat_user->id ) {
			return RT_Chat_Response::error(
				'rt_chat_invalid_dm',
				__( 'Cannot create a DM with yourself.', 'realtime-chat-plugin' ),
				400
			);
		}

		$target = RT_Chat_User_Repository::find_by_id( $target_id );
		if ( ! $target ) {
			return RT_Chat_Response::error(
				'rt_chat_user_not_found',
				__( 'Target user not found.', 'realtime-chat-plugin' ),
				404
			);
		}

		$existing = RT_Chat_Room_Repository::find_dm_between_users( $chat_user->id, $target_id );
		if ( $existing ) {
			return array( 'room' => self::format_room( $existing, $chat_user->id, true ) );
		}

		$min  = min( $chat_user->id, $target_id );
		$max  = max( $chat_user->id, $target_id );
		$slug = 'dm-' . $min . '-' . $max;

		$room = RT_Chat_Room_Repository::create(
			array(
				'type'       => 'dm',
				'name'       => null,
				'slug'       => $slug,
				'created_by' => $chat_user->id,
			)
		);

		if ( is_wp_error( $room ) ) {
			return $room;
		}

		RT_Chat_Room_Member_Repository::add_member( $room->id, $chat_user->id, 'member' );
		RT_Chat_Room_Member_Repository::add_member( $room->id, $target_id, 'member' );

		return array( 'room' => self::format_room( $room, $chat_user->id, true ) );
	}

	/**
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @param array             $data      Request data.
	 * @return array|WP_Error
	 */
	private static function create_group( RT_Chat_Chat_User $chat_user, array $data ) {
		$name = sanitize_text_field( $data['name'] );
		$slug = sanitize_title( $name ) . '-' . wp_generate_password( 6, false );

		$room = RT_Chat_Room_Repository::create(
			array(
				'type'       => 'group',
				'name'       => $name,
				'slug'       => $slug,
				'created_by' => $chat_user->id,
				'avatar_url' => ! empty( $data['avatar_url'] ) ? RT_Chat_Sanitizer::avatar_url( $data['avatar_url'] ) : '',
			)
		);

		if ( is_wp_error( $room ) ) {
			return $room;
		}

		RT_Chat_Room_Member_Repository::add_member( $room->id, $chat_user->id, 'owner' );

		if ( ! empty( $data['member_ids'] ) && is_array( $data['member_ids'] ) ) {
			foreach ( $data['member_ids'] as $member_id ) {
				$member_id = (int) $member_id;
				if ( $member_id && $member_id !== $chat_user->id ) {
					RT_Chat_Room_Member_Repository::add_member( $room->id, $member_id, 'member' );
				}
			}
		}

		return array( 'room' => self::format_room( $room, $chat_user->id, true ) );
	}

	/**
	 * Format room with members and unread count.
	 *
	 * @param RT_Chat_Room $room       Room.
	 * @param int          $viewer_id  Viewing chat user ID.
	 * @param bool         $with_members Include members list.
	 * @return array
	 */
	private static function format_room( RT_Chat_Room $room, $viewer_id, $with_members = false ) {
		$extra = array(
			'unread_count' => RT_Chat_Room_Member_Repository::count_unread( $room->id, $viewer_id ),
		);

		if ( $with_members ) {
			$members = RT_Chat_Room_Member_Repository::list_by_room( $room->id );
			$member_data = array();
			foreach ( $members as $member ) {
				$user = RT_Chat_User_Repository::find_by_id( $member->chat_user_id );
				if ( $user ) {
					$member_data[] = array_merge(
						RT_Chat_User_DTO::from_model( $user ),
						array( 'role' => $member->role )
					);
				}
			}
			$extra['members'] = $member_data;
		}

		return RT_Chat_Room_DTO::from_model( $room, $extra );
	}
}
