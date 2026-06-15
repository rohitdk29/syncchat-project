<?php
/**
 * Main chat application shell.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

$tpl = RT_CHAT_PLUGIN_DIR . 'templates/partials/';
?>
<div id="rt-chat-app" class="rt-chat-app rt-glass" data-theme="dark" data-mood="neutral">
	<?php include $tpl . 'auth.php'; ?>

	<div class="rt-dashboard" id="rt-chat-dashboard">
		<?php include $tpl . 'sidebar.php'; ?>

		<main class="rt-main" id="rt-chat-main">
			<?php include $tpl . 'chat-header.php'; ?>
			<?php include $tpl . 'chat-window.php'; ?>
			<?php include $tpl . 'group-panel.php'; ?>
		</main>

		<?php include $tpl . 'profile-panel.php'; ?>
		<?php include $tpl . 'settings-panel.php'; ?>
	</div>

	<div class="rt-toast-root" id="rt-chat-toast-root" aria-live="polite"></div>
</div>
