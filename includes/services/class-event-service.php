<?php
/**
 * Long-polling event service.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Event_Service
 */
class RT_Chat_Event_Service {

	/**
	 * Long-poll for new events (holds connection up to timeout).
	 *
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @param WP_REST_Request   $request   Request.
	 * @return array|WP_Error
	 */
	public static function poll( RT_Chat_Chat_User $chat_user, WP_REST_Request $request ) {
		$rate = RT_Chat_Rate_Limit_Middleware::check_poll_allowed( $chat_user->id );
		if ( is_wp_error( $rate ) ) {
			return $rate;
		}

		$room_id = (int) $request->get_param( 'room_id' );
		$since   = (int) $request->get_param( 'since' );
		$timeout = (int) $request->get_param( 'timeout' );

		if ( $since <= 0 ) {
			$since = RT_Chat_Event_Repository::get_cursor( $chat_user->id );
		}

		if ( $timeout <= 0 || $timeout > RT_CHAT_POLL_TIMEOUT ) {
			$timeout = RT_CHAT_POLL_TIMEOUT;
		}

		if ( $room_id > 0 ) {
			$check = RT_Chat_Room_Middleware::require_membership( $room_id, $chat_user );
			if ( is_wp_error( $check ) ) {
				return $check;
			}
		}

		$deadline = time() + $timeout;
		$events   = array();

		while ( time() < $deadline ) {
			$rows = RT_Chat_Event_Repository::fetch_for_user(
				$chat_user->id,
				$since,
				$room_id,
				RT_CHAT_EVENT_BATCH_SIZE
			);

			if ( ! empty( $rows ) ) {
				$events = RT_Chat_Event_DTO::collection( $rows );
				break;
			}

			// Attach live typing state for active room poll.
			if ( $room_id > 0 ) {
				$typing_live = RT_Chat_Typing_Service::get_typing_users( $room_id );
				if ( ! empty( $typing_live ) ) {
					// Return lightweight typing snapshot on timeout path handled below.
				}
			}

			usleep( RT_CHAT_POLL_SLEEP_US );
		}

		$last_id = $since;
		if ( ! empty( $events ) ) {
			$last_id = (int) $events[ count( $events ) - 1 ]['id'];
			RT_Chat_Event_Repository::acknowledge( $chat_user->id, $last_id );
		}

		$typing = $room_id > 0 ? RT_Chat_Typing_Service::get_typing_users( $room_id ) : array();

		return array(
			'events'        => $events,
			'last_event_id' => $last_id,
			'since'         => $since,
			'timed_out'     => empty( $events ),
			'typing'        => $typing,
			'poll_after_ms' => empty( $events ) ? 100 : 0,
		);
	}

	/**
	 * Acknowledge events explicitly.
	 *
	 * @param RT_Chat_Chat_User $chat_user Current user.
	 * @param array             $data      Request body.
	 * @return array
	 */
	public static function acknowledge_events( RT_Chat_Chat_User $chat_user, array $data ) {
		$last_id = ! empty( $data['last_event_id'] ) ? (int) $data['last_event_id'] : 0;
		if ( $last_id > 0 ) {
			RT_Chat_Event_Repository::acknowledge( $chat_user->id, $last_id );
		}
		return array(
			'last_event_id' => $last_id,
			'message'       => __( 'Events acknowledged.', 'realtime-chat-plugin' ),
		);
	}
}
