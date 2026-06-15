<?php
/**
 * Authentication overlay partial.
 *
 * @package RT_Chat
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="rt-auth-overlay" id="rt-chat-auth-overlay">
	<div class="rt-auth-card rt-glass rt-animate-in">
		<div class="rt-auth-tabs">
			<button type="button" class="rt-auth-tab" data-auth-tab="login"><?php esc_html_e( 'Login', 'realtime-chat-plugin' ); ?></button>
			<button type="button" class="rt-auth-tab" data-auth-tab="register"><?php esc_html_e( 'Register', 'realtime-chat-plugin' ); ?></button>
		</div>

		<div data-auth-view="login">
			<h2><?php esc_html_e( 'Welcome back', 'realtime-chat-plugin' ); ?></h2>
			<p class="rt-auth-sub"><?php esc_html_e( 'Sign in to continue chatting', 'realtime-chat-plugin' ); ?></p>
			<label class="rt-field"><span><?php esc_html_e( 'Username or email', 'realtime-chat-plugin' ); ?></span>
				<input type="text" id="auth-login-user" autocomplete="username" /></label>
			<label class="rt-field"><span><?php esc_html_e( 'Password', 'realtime-chat-plugin' ); ?></span>
				<input type="password" id="auth-login-pass" autocomplete="current-password" /></label>
			<p class="rt-auth-error" id="auth-login-error" hidden></p>
			<button type="button" id="auth-login-btn" class="rt-btn rt-btn--primary"><?php esc_html_e( 'Sign in', 'realtime-chat-plugin' ); ?></button>
			<a href="#" id="auth-forgot-link" class="rt-link"><?php esc_html_e( 'Forgot password?', 'realtime-chat-plugin' ); ?></a>
		</div>

		<div data-auth-view="register" hidden>
			<h2><?php esc_html_e( 'Create account', 'realtime-chat-plugin' ); ?></h2>
			<label class="rt-field"><span><?php esc_html_e( 'Username', 'realtime-chat-plugin' ); ?></span>
				<input type="text" id="auth-reg-user" /></label>
			<label class="rt-field"><span><?php esc_html_e( 'Email', 'realtime-chat-plugin' ); ?></span>
				<input type="email" id="auth-reg-email" /></label>
			<label class="rt-field"><span><?php esc_html_e( 'Display name', 'realtime-chat-plugin' ); ?></span>
				<input type="text" id="auth-reg-name" /></label>
			<label class="rt-field"><span><?php esc_html_e( 'Password', 'realtime-chat-plugin' ); ?></span>
				<input type="password" id="auth-reg-pass" /></label>
			<p class="rt-auth-error" id="auth-register-error" hidden></p>
			<button type="button" id="auth-register-btn" class="rt-btn rt-btn--primary"><?php esc_html_e( 'Register', 'realtime-chat-plugin' ); ?></button>
		</div>

		<div data-auth-view="forgot" hidden>
			<h2><?php esc_html_e( 'Reset password', 'realtime-chat-plugin' ); ?></h2>
			<p><?php esc_html_e( 'Use WordPress password reset for your account:', 'realtime-chat-plugin' ); ?></p>
			<a class="rt-btn rt-btn--secondary" href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Go to reset page', 'realtime-chat-plugin' ); ?></a>
			<button type="button" id="auth-back-login" class="rt-link-btn"><?php esc_html_e( 'Back to login', 'realtime-chat-plugin' ); ?></button>
		</div>
	</div>
</div>
