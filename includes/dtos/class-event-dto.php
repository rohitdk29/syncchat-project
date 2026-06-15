<?php
/**
 * Event DTO for long-poll responses.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Event_DTO
 */
class RT_Chat_Event_DTO {

	/**
	 * @param object $row Event DB row.
	 * @return array<string, mixed>
	 */
	public static function from_row( $row ) {
		$payload = json_decode( (string) $row->payload, true );

		return array(
			'id'         => (int) $row->id,
			'room_id'    => (int) $row->room_id,
			'event_type' => (string) $row->event_type,
			'payload'    => is_array( $payload ) ? $payload : array(),
			'created_at' => (string) $row->created_at,
		);
	}

	/**
	 * @param array<int, object> $rows Event rows.
	 * @return array<int, array>
	 */
	public static function collection( array $rows ) {
		$events = array();
		foreach ( $rows as $row ) {
			$events[] = self::from_row( $row );
		}
		return $events;
	}
}
