<?php
/**
 * Custom capabilities and role assignments.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Capability definitions for the chat plugin.
 *
 * @return array<string, string> Capability => human-readable label.
 */
function rt_chat_get_capability_map() {
	return array(
		'rt_chat_access'   => __( 'Access realtime chat', 'realtime-chat-plugin' ),
		'rt_chat_moderate' => __( 'Moderate chat rooms', 'realtime-chat-plugin' ),
		'rt_chat_admin'    => __( 'Manage chat plugin settings', 'realtime-chat-plugin' ),
	);
}

/**
 * Assign chat capabilities to WordPress roles on activation.
 *
 * @return void
 */
function rt_chat_register_capabilities() {
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		$admin->add_cap( 'rt_chat_access' );
		$admin->add_cap( 'rt_chat_moderate' );
		$admin->add_cap( 'rt_chat_admin' );
	}

	$editor = get_role( 'editor' );
	if ( $editor ) {
		$editor->add_cap( 'rt_chat_access' );
		$editor->add_cap( 'rt_chat_moderate' );
	}

	$author = get_role( 'author' );
	if ( $author ) {
		$author->add_cap( 'rt_chat_access' );
	}

	$contributor = get_role( 'contributor' );
	if ( $contributor ) {
		$contributor->add_cap( 'rt_chat_access' );
	}

	$subscriber = get_role( 'subscriber' );
	if ( $subscriber ) {
		$subscriber->add_cap( 'rt_chat_access' );
	}
}

/**
 * Remove chat capabilities from all roles on uninstall.
 *
 * @return void
 */
function rt_chat_remove_capabilities() {
	$caps = array_keys( rt_chat_get_capability_map() );

	foreach ( wp_roles()->roles as $role_slug => $role_data ) {
		$role = get_role( $role_slug );
		if ( ! $role ) {
			continue;
		}
		foreach ( $caps as $cap ) {
			$role->remove_cap( $cap );
		}
	}
}
