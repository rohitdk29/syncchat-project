<?php
/**
 * Registers all plugin REST API routes.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_REST_Route_Registrar
 */
class RT_Chat_REST_Route_Registrar {

	/**
	 * Register routes on rest_api_init.
	 *
	 * @return void
	 */
	public static function register_routes() {
	$controllers = array(
    new RT_Chat_Auth_Controller(),
    new RT_Chat_Room_Controller(),
    new RT_Chat_Message_Controller(),
    new RT_Chat_Presence_Controller(),
    new RT_Chat_Event_Controller(),
    new RT_Chat_Notification_Controller(),
);

		foreach ( $controllers as $controller ) {
			$controller->register_routes();
		}
	}
}
