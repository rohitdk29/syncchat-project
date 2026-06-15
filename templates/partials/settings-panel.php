<?php
defined( 'ABSPATH' ) || exit;
?>
<aside class="rt-settings-panel rt-glass" id="rt-chat-settings-panel" hidden>
	<h3><?php esc_html_e( 'Settings', 'realtime-chat-plugin' ); ?></h3>
	<label class="rt-switch">
		<input type="checkbox" id="rt-setting-sound" checked />
		<span><?php esc_html_e( 'Notification sounds', 'realtime-chat-plugin' ); ?></span>
	</label>
	<label class="rt-switch">
		<input type="checkbox" id="rt-setting-dark" checked />
		<span><?php esc_html_e( 'Dark mode', 'realtime-chat-plugin' ); ?></span>
	</label>
	<button type="button" id="rt-chat-logout-btn" class="rt-btn rt-btn--danger"><?php esc_html_e( 'Logout', 'realtime-chat-plugin' ); ?></button>
</aside>
