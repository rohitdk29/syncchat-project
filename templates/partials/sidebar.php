<?php
defined( 'ABSPATH' ) || exit;
?>
<aside class="rt-sidebar" id="rt-chat-sidebar">
	<header class="rt-sidebar__top">
		<button type="button" class="rt-icon-btn" id="rt-chat-sidebar-toggle" aria-label="<?php esc_attr_e( 'Toggle sidebar', 'realtime-chat-plugin' ); ?>">☰</button>
		<h2 class="rt-sidebar__title"><?php esc_html_e( 'Messages', 'realtime-chat-plugin' ); ?></h2>
		<div class="rt-sidebar__actions">
			<button type="button" class="rt-icon-btn" id="rt-chat-notify-toggle" aria-label="<?php esc_attr_e( 'Notifications', 'realtime-chat-plugin' ); ?>">🔔
				<span class="rt-badge" id="rt-chat-global-unread" hidden>0</span>
			</button>
			<button type="button" class="rt-icon-btn" id="rt-chat-profile-toggle" aria-label="<?php esc_attr_e( 'Profile', 'realtime-chat-plugin' ); ?>">👤</button>
		</div>
	</header>

	<div class="rt-notify-panel rt-glass" id="rt-chat-notify-panel" hidden>
		<div class="rt-notify-panel__head">
			<strong><?php esc_html_e( 'Notifications', 'realtime-chat-plugin' ); ?></strong>
			<button type="button" id="rt-chat-notify-mark-read" class="rt-link-btn"><?php esc_html_e( 'Mark all read', 'realtime-chat-plugin' ); ?></button>
		</div>
		<ul class="rt-notify-list" id="rt-chat-notify-list"></ul>
	</div>

	<div class="rt-search">
		<input type="search" id="rt-chat-user-search" placeholder="<?php esc_attr_e( 'Search users or chats...', 'realtime-chat-plugin' ); ?>" />
		<div class="rt-search-results" id="rt-chat-search-results"></div>
	</div>

	<section class="rt-online-section">
		<h3 class="rt-section-label"><?php esc_html_e( 'Online now', 'realtime-chat-plugin' ); ?></h3>
		<ul class="rt-online-list" id="rt-chat-online-list"></ul>
	</section>

	<ul class="rt-room-list" id="rt-chat-room-list" role="list"></ul>
</aside>
