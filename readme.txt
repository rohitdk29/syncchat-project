=== Realtime Chat ===
Contributors: realtimechat
Tags: chat, messaging, realtime, groups
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Real-time multi-user chat for WordPress with secure authentication, DMs, groups, and mood-aware UI.

== Description ==

Production-ready WhatsApp/Discord-style chat built as a WordPress plugin.

== Installation ==

1. Upload `realtime-chat-plugin` to `/wp-content/plugins/`
2. Activate through the 'Plugins' menu in WordPress
3. Database tables are created automatically on activation

== Changelog ==

= 1.0.0 =
* Database schema, migrations, activation system
* JWT authentication REST API (register, login, logout, refresh, me)
* Real-time long polling, presence, typing, mood events, chat UI shortcode
