<?php
defined( 'ABSPATH' ) || exit;
?>
<div class="rt-chat-body">
	<div class="rt-messages" id="rt-chat-messages" role="log" aria-live="polite"></div>
	<div class="rt-typing" id="rt-chat-typing" hidden aria-live="polite"></div>
</div>
<footer class="rt-composer rt-glass">
	<div class="rt-emoji-bar" id="rt-chat-emoji-suggestions"></div>
	<div class="rt-composer__row">
		<textarea id="rt-chat-input" rows="1" placeholder="<?php esc_attr_e( 'Type a message…', 'realtime-chat-plugin' ); ?>" aria-label="<?php esc_attr_e( 'Message', 'realtime-chat-plugin' ); ?>"></textarea>
		<button type="button" id="rt-chat-send" class="rt-btn rt-btn--primary"><?php esc_html_e( 'Send', 'realtime-chat-plugin' ); ?></button>
	</div>
</footer>
