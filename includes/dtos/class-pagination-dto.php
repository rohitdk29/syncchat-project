<?php
/**
 * Pagination DTO for list responses.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Pagination_DTO
 */
class RT_Chat_Pagination_DTO {

	/**
	 * @param array<int, array> $items List items.
	 * @param array             $meta  Pagination meta.
	 * @return array<string, mixed>
	 */
	public static function wrap( array $items, array $meta ) {
		return array(
			'items'      => $items,
			'pagination' => $meta,
		);
	}
}
