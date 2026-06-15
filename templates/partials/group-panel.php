<?php
defined( 'ABSPATH' ) || exit;
?>
<aside class="rt-group-panel rt-glass" id="rt-chat-group-panel" hidden>
	<h4><?php esc_html_e( 'Group members', 'realtime-chat-plugin' ); ?></h4>
	<ul class="rt-group-members" id="rt-chat-group-members"></ul>
	<button type="button" class="rt-btn rt-btn--secondary rt-btn--sm" id="rt-chat-leave-group"><?php esc_html_e( 'Leave group', 'realtime-chat-plugin' ); ?></button>
</aside>
