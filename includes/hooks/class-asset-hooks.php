<?php
/**
 * Enqueue frontend assets for chat UI.
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Asset_Hooks
 */
class RT_Chat_Asset_Hooks {

	/**
	 * @var bool
	 */
	private static $force_enqueue = false;

	/**
	 * Register asset hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_shortcode( 'rt_chat_app', array( __CLASS__, 'render_shortcode' ) );
	}

	/**
	 * Enqueue styles and scripts.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( ! self::$force_enqueue && ! self::should_enqueue() ) {
			return;
		}

		$version = RT_CHAT_VERSION;
		$base    = RT_CHAT_PLUGIN_URL . 'assets/';
		$css     = $base . 'css/';
		$js      = $base . 'js/';

		// Tailwind CSS (CDN) — optional local build: assets/css/tailwind-built.css.
		wp_enqueue_style(
			'rt-chat-tailwind',
			'https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css',
			array(),
			'2.2.19'
		);

		$styles = array(
			'rt-chat-dark'     => 'dark-mode.css',
			'rt-chat-layout'   => 'chat-layout.css',
			'rt-chat-mood'     => 'mood-themes.css',
			'rt-chat-animate'  => 'animations.css',
			'rt-chat-responsive' => 'responsive.css',
		);

		$prev = array( 'rt-chat-tailwind' );
		foreach ( $styles as $handle => $file ) {
			wp_enqueue_style( $handle, $css . $file, $prev, $version );
			$prev = array( $handle );
		}

		$scripts = array(
			'rt-chat-sanitize'   => array( $js . 'utils/sanitize.js', array() ),
			'rt-chat-api'        => array( $js . 'api-client.js', array() ),
			'rt-chat-state'      => array( $js . 'state-manager.js', array( 'rt-chat-api' ) ),
			'rt-chat-toast'      => array( $js . 'ui/components/toast.js', array() ),
			'rt-chat-skeleton'   => array( $js . 'ui/components/skeleton.js', array() ),
			'rt-chat-poller'     => array( $js . 'event-poller.js', array( 'rt-chat-state' ) ),
			'rt-chat-presence'   => array( $js . 'presence.js', array( 'rt-chat-api', 'rt-chat-state' ) ),
			'rt-chat-typing'     => array( $js . 'typing-indicator.js', array( 'rt-chat-api', 'rt-chat-state' ) ),
			'rt-chat-mood'       => array( $js . 'mood-ui.js', array( 'rt-chat-state' ) ),
			'rt-chat-notify'     => array( $js . 'notifications.js', array( 'rt-chat-state', 'rt-chat-toast' ) ),
			'rt-chat-auth'       => array( $js . 'auth.js', array( 'rt-chat-api', 'rt-chat-state', 'rt-chat-toast' ) ),
			'rt-chat-rooms'      => array( $js . 'room-manager.js', array( 'rt-chat-api', 'rt-chat-state', 'rt-chat-skeleton', 'rt-chat-mood' ) ),
			'rt-chat-messages'   => array( $js . 'message-handler.js', array( 'rt-chat-state', 'rt-chat-sanitize', 'rt-chat-toast' ) ),
			'rt-chat-app'        => array( $js . 'app.js', array(
				'rt-chat-auth',
				'rt-chat-rooms',
				'rt-chat-messages',
				'rt-chat-poller',
				'rt-chat-presence',
				'rt-chat-typing',
				'rt-chat-notify',
				'rt-chat-mood',
			) ),
		);

		foreach ( $scripts as $handle => $info ) {
			wp_enqueue_script( $handle, $info[0], $info[1], $version, true );
		}

		wp_localize_script(
			'rt-chat-api',
			'rtChatConfig',
			array(
				'apiBase'           => esc_url_raw( rest_url( RT_CHAT_REST_NAMESPACE ) ),
				'pollTimeout'       => RT_CHAT_POLL_TIMEOUT,
				'heartbeatInterval' => RT_CHAT_HEARTBEAT_INTERVAL,
				'typingTtl'         => RT_CHAT_TYPING_TTL,
				'soundUrl'          => $base . 'sounds/notify.mp3',
				'nonce'             => wp_create_nonce( 'wp_rest' ),
				'lostPasswordUrl'   => esc_url( wp_lostpassword_url() ),
			)
		);
	}

	/**
	 * @return bool
	 */
	private static function should_enqueue() {
		if ( is_singular() ) {
			global $post;
			if ( $post && has_shortcode( $post->post_content, 'rt_chat_app' ) ) {
				return true;
			}
		}
		return (bool) apply_filters( 'rt_chat_enqueue_assets', false );
	}

	/**
	 * @return string
	 */
	public static function render_shortcode() {
		self::$force_enqueue = true;
		self::enqueue();

		ob_start();
		require RT_CHAT_PLUGIN_DIR . 'includes/views/chat-app.php';
		return ob_get_clean();
	}
}
