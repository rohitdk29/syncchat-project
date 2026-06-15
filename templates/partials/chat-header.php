<?php
defined( 'ABSPATH' ) || exit;
?>
<header class="rt-chat-header rt-glass">
	<div class="rt-chat-header__left">
		<div class="rt-mood-bar" id="rt-chat-mood-bar" aria-hidden="true"></div>
		<div>
			<h3 id="rt-chat-room-title"><?php esc_html_e( 'Select a conversation', 'realtime-chat-plugin' ); ?></h3>
			<p id="rt-chat-room-status" class="rt-chat-header__status"></p>
			<span class="rt-mood-badge" id="rt-chat-mood-badge" hidden>neutral</span>
		</div>
	</div>
	<div class="rt-chat-header__actions">
		<button type="button" class="rt-icon-btn" id="rt-chat-settings-toggle" aria-label="<?php esc_attr_e( 'Settings', 'realtime-chat-plugin' ); ?>">⚙</button>
		<button type="button" class="rt-icon-btn" id="rt-chat-theme-toggle" aria-label="<?php esc_attr_e( 'Toggle theme', 'realtime-chat-plugin' ); ?>">🌓</button>
	</div>
</header>
