<?php
/**
 * Pagination helper for REST list endpoints.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Pagination
 */
class RT_Chat_Pagination {

	/**
	 * Parse pagination args from request.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return array{page: int, per_page: int, offset: int}
	 */
	public static function from_request( WP_REST_Request $request ) {
		$page     = max( 1, (int) $request->get_param( 'page' ) );
		$per_page = (int) $request->get_param( 'per_page' );

		if ( $per_page <= 0 ) {
			$per_page = RT_CHAT_PER_PAGE;
		}

		$per_page = min( $per_page, RT_CHAT_PER_PAGE_MAX );
		$offset   = ( $page - 1 ) * $per_page;

		return array(
			'page'     => $page,
			'per_page' => $per_page,
			'offset'   => $offset,
		);
	}

	/**
	 * Build pagination meta for API responses.
	 *
	 * @param int $page       Current page.
	 * @param int $per_page   Items per page.
	 * @param int $total      Total items.
	 * @return array<string, int|bool>
	 */
	public static function meta( $page, $per_page, $total ) {
		$total_pages = $per_page > 0 ? (int) ceil( $total / $per_page ) : 0;

		return array(
			'page'        => $page,
			'per_page'    => $per_page,
			'total'       => $total,
			'total_pages' => $total_pages,
			'has_more'    => $page < $total_pages,
		);
	}
}
