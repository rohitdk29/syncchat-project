<?php
defined( 'ABSPATH' ) || exit;
?>
<aside class="rt-profile-panel rt-glass" id="rt-chat-profile-panel" hidden>
	<h3><?php esc_html_e( 'Your profile', 'realtime-chat-plugin' ); ?></h3>
	<div class="rt-profile-avatar">
		<div class="rt-avatar-ring" id="rt-profile-avatar">👤</div>
		<input type="file" id="rt-profile-avatar-input" accept="image/*" hidden />
		<button type="button" class="rt-link-btn" id="rt-profile-avatar-btn"><?php esc_html_e( 'Change photo', 'realtime-chat-plugin' ); ?></button>
	</div>
	<label class="rt-field"><span><?php esc_html_e( 'Display name', 'realtime-chat-plugin' ); ?></span>
		<input type="text" id="rt-profile-name" /></label>
	<label class="rt-field"><span><?php esc_html_e( 'Status message', 'realtime-chat-plugin' ); ?></span>
		<input type="text" id="rt-profile-status" placeholder="<?php esc_attr_e( 'Available for chat', 'realtime-chat-plugin' ); ?>" /></label>
	<p class="rt-profile-meta" id="rt-profile-last-seen"></p>
	<button type="button" id="rt-chat-profile-save" class="rt-btn rt-btn--primary"><?php esc_html_e( 'Save profile', 'realtime-chat-plugin' ); ?></button>
</aside>
