<?php
/**
 * AI Mood Detection — lexicon-based sentiment analysis (no external API).
 *
 * @package RT_Chat
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class RT_Chat_Mood_Service
 */
class RT_Chat_Mood_Service {

	/**
	 * Mood → UI color map.
	 *
	 * @var array<string, string>
	 */
	private static $colors = array(
		'happy'   => '#22c55e',
		'sad'     => '#6366f1',
		'angry'   => '#ef4444',
		'excited' => '#f59e0b',
		'neutral' => '#64748b',
	);

	/**
	 * Mood → suggested emojis.
	 *
	 * @var array<string, array<int, string>>
	 */
	private static $emojis = array(
		'happy'   => array( '😊', '🎉', '👍' ),
		'sad'     => array( '💙', '🫂', '😔' ),
		'angry'   => array( '😤', '👊', '😡' ),
		'excited' => array( '🔥', '🚀', '✨' ),
		'neutral' => array( '👋', '🙂', '👍' ),
	);

	/**
	 * Analyze message text and return mood data.
	 *
	 * @param string $text Message body.
	 * @return array{sentiment_score: float, mood_tag: string, color: string, emojis: string[]}
	 */
	public static function analyze( $text ) {
		$text  = strtolower( wp_strip_all_tags( $text ) );
		$lex   = self::get_lexicon();
		$scores = array(
			'happy'   => 0,
			'sad'     => 0,
			'angry'   => 0,
			'excited' => 0,
		);

		foreach ( $scores as $mood => $unused ) {
			if ( empty( $lex[ $mood ] ) ) {
				continue;
			}
			foreach ( $lex[ $mood ] as $word ) {
				if ( false !== strpos( $text, strtolower( $word ) ) ) {
					++$scores[ $mood ];
				}
			}
		}

		$max_score = max( $scores );
		$mood_tag  = 'neutral';
		$sentiment = 0.0;

		if ( $max_score > 0 ) {
			$mood_tag = array_search( $max_score, $scores, true );
			$sentiment = self::mood_to_score( $mood_tag, $max_score );
		}

		/**
		 * Filter mood analysis result.
		 *
		 * @param array  $result Analysis result.
		 * @param string $text   Original text.
		 */
		$result = apply_filters(
			'rt_chat_mood_analyze',
			array(
				'sentiment_score' => $sentiment,
				'mood_tag'        => $mood_tag,
				'color'           => self::$colors[ $mood_tag ] ?? self::$colors['neutral'],
				'emojis'          => self::$emojis[ $mood_tag ] ?? self::$emojis['neutral'],
			),
			$text
		);

		return $result;
	}

	/**
	 * Convert mood tag to -1..1 sentiment score.
	 *
	 * @param string $mood  Mood tag.
	 * @param int    $hits  Keyword hits.
	 * @return float
	 */
	private static function mood_to_score( $mood, $hits ) {
		$strength = min( 1.0, $hits * 0.25 );

		switch ( $mood ) {
			case 'happy':
			case 'excited':
				return round( $strength, 3 );
			case 'sad':
				return round( -$strength, 3 );
			case 'angry':
				return round( -$strength * 0.8, 3 );
			default:
				return 0.0;
		}
	}

	/**
	 * Load lexicon JSON from plugin directory.
	 *
	 * @return array<string, array<int, string>>
	 */
	private static function get_lexicon() {
		static $lexicon = null;

		if ( null !== $lexicon ) {
			return $lexicon;
		}

		$path = RT_CHAT_PLUGIN_DIR . 'includes/mood/data/lexicon-en.json';
		if ( ! is_readable( $path ) ) {
			$lexicon = array();
			return $lexicon;
		}

		$data = json_decode( file_get_contents( $path ), true );
		$lexicon = is_array( $data ) ? $data : array();

		return $lexicon;
	}
}
