<?php
/**
 * The AI bots we know about.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registry of AI crawlers and fetchers.
 *
 * Each bot has:
 * - name:        the user-agent token (also used in robots.txt).
 * - operator:    who runs it (key into operators()).
 * - purpose:     training (builds models), search (indexes for AI answers) or user (fetches a page live because a person asked).
 * - verify:      how to check a hit really came from the operator: array( 'ranges' => URL ) for published IP-range JSON (or a page embedding it),
 *                array( 'rdns' => array( suffixes ) ) for forward-confirmed reverse DNS, or empty when the operator publishes nothing.
 * - robots_only: true for robots.txt control tokens that never appear in a user agent (Google-Extended, Applebot-Extended).
 * - ignores_robots: true when the operator says the bot generally ignores robots.txt (Google's user-triggered fetchers),
 *                so the report offers no robots.txt rule for it.
 * - aliases:     older user-agent tokens logged as this bot (Google-NotebookLM for Google-GeminiNotebook).
 */
class AICCR_Bots {

	/**
	 * Purpose labels.
	 *
	 * @return array<string,string>
	 */
	public static function purposes() {
		return array(
			'training' => __( 'Model training', 'ai-crawl-citation-report' ),
			'search'   => __( 'AI search index', 'ai-crawl-citation-report' ),
			'user'     => __( 'Live fetch for a user', 'ai-crawl-citation-report' ),
		);
	}

	/**
	 * Operators and the AI engine (referral source) each one runs, if any.
	 *
	 * @return array<string,array{name:string,engine:string}>
	 */
	public static function operators() {
		return array(
			'openai'      => array(
				'name'   => 'OpenAI',
				'engine' => 'chatgpt',
			),
			'anthropic'   => array(
				'name'   => 'Anthropic',
				'engine' => 'claude',
			),
			'perplexity'  => array(
				'name'   => 'Perplexity',
				'engine' => 'perplexity',
			),
			'google'      => array(
				'name'   => 'Google',
				'engine' => 'gemini',
			),
			'apple'       => array(
				'name'   => 'Apple',
				'engine' => '',
			),
			'amazon'      => array(
				'name'   => 'Amazon',
				'engine' => '',
			),
			'meta'        => array(
				'name'   => 'Meta',
				'engine' => 'meta',
			),
			'bytedance'   => array(
				'name'   => 'ByteDance',
				'engine' => '',
			),
			'commoncrawl' => array(
				'name'   => 'Common Crawl',
				'engine' => '',
			),
			'mistral'     => array(
				'name'   => 'Mistral',
				'engine' => 'mistral',
			),
			'duckduckgo'  => array(
				'name'   => 'DuckDuckGo',
				'engine' => 'duckai',
			),
			'cohere'      => array(
				'name'   => 'Cohere',
				'engine' => '',
			),
			'diffbot'     => array(
				'name'   => 'Diffbot',
				'engine' => '',
			),
			'you'         => array(
				'name'   => 'You.com',
				'engine' => 'you',
			),
			'ai2'         => array(
				'name'   => 'Allen Institute for AI',
				'engine' => '',
			),
			'timpi'       => array(
				'name'   => 'Timpi',
				'engine' => '',
			),
		);
	}

	/**
	 * All bots, keyed by user-agent token. Filterable with `aiccr_bots`.
	 *
	 * @return array<string,array>
	 */
	public static function all() {
		$bots = array(
			'GPTBot'                => array(
				'operator' => 'openai',
				'purpose'  => 'training',
				'verify'   => array( 'ranges' => 'https://openai.com/gptbot.json' ),
			),
			'OAI-SearchBot'         => array(
				'operator' => 'openai',
				'purpose'  => 'search',
				'verify'   => array( 'ranges' => 'https://openai.com/searchbot.json' ),
			),
			'ChatGPT-User'          => array(
				'operator' => 'openai',
				'purpose'  => 'user',
				'verify'   => array( 'ranges' => 'https://openai.com/chatgpt-user.json' ),
			),
			'ClaudeBot'             => array(
				'operator' => 'anthropic',
				'purpose'  => 'training',
				'verify'   => array( 'ranges' => 'https://claude.com/crawling/bots.json' ),
			),
			'Claude-SearchBot'      => array(
				'operator' => 'anthropic',
				'purpose'  => 'search',
				'verify'   => array( 'ranges' => 'https://claude.com/crawling/bots.json' ),
			),
			'Claude-User'           => array(
				'operator' => 'anthropic',
				'purpose'  => 'user',
				'verify'   => array( 'ranges' => 'https://claude.com/crawling/bots.json' ),
			),
			'PerplexityBot'         => array(
				'operator' => 'perplexity',
				'purpose'  => 'search',
				'verify'   => array( 'ranges' => 'https://www.perplexity.com/perplexitybot.json' ),
			),
			'Perplexity-User'       => array(
				'operator' => 'perplexity',
				'purpose'  => 'user',
				'verify'   => array( 'ranges' => 'https://www.perplexity.com/perplexity-user.json' ),
			),
			'Google-Agent'          => array(
				'operator'       => 'google',
				'purpose'        => 'user',
				'verify'         => array( 'ranges' => 'https://developers.google.com/static/crawling/ipranges/user-triggered-agents.json' ),
				'ignores_robots' => true,
			),
			// Only the Google-owned list: user-triggered-fetchers.json is for fetchers Google Cloud customers run.
			'Google-GeminiNotebook' => array(
				'operator'       => 'google',
				'purpose'        => 'user',
				'verify'         => array( 'ranges' => 'https://developers.google.com/static/crawling/ipranges/user-triggered-fetchers-google.json' ),
				'ignores_robots' => true,
				'aliases'        => array( 'Google-NotebookLM' ),
			),
			'Google-Extended'       => array(
				'operator'    => 'google',
				'purpose'     => 'training',
				'verify'      => array(),
				'robots_only' => true,
			),
			'Applebot'              => array(
				'operator' => 'apple',
				'purpose'  => 'search',
				'verify'   => array(
					'ranges' => 'https://search.developer.apple.com/applebot.json',
					'rdns'   => array( '.applebot.apple.com' ),
				),
			),
			'Applebot-Extended'     => array(
				'operator'    => 'apple',
				'purpose'     => 'training',
				'verify'      => array(),
				'robots_only' => true,
			),
			'Amazonbot'             => array(
				'operator' => 'amazon',
				'purpose'  => 'training',
				'verify'   => array(
					'ranges' => 'https://developer.amazon.com/amazonbot/ip-addresses/',
					'rdns'   => array( '.crawl.amazonbot.amazon' ),
				),
			),
			'Amzn-SearchBot'        => array(
				'operator' => 'amazon',
				'purpose'  => 'search',
				'verify'   => array( 'ranges' => 'https://developer.amazon.com/amazonbot/searchbot-ip-addresses/' ),
			),
			'Amzn-User'             => array(
				'operator' => 'amazon',
				'purpose'  => 'user',
				'verify'   => array( 'ranges' => 'https://developer.amazon.com/amazonbot/live-ip-addresses/' ),
			),
			'Meta-WebIndexer'       => array(
				'operator' => 'meta',
				'purpose'  => 'search',
				'verify'   => array(),
			),
			'Meta-ExternalAgent'    => array(
				'operator' => 'meta',
				'purpose'  => 'training',
				'verify'   => array(),
			),
			'Meta-ExternalFetcher'  => array(
				'operator' => 'meta',
				'purpose'  => 'user',
				'verify'   => array(),
			),
			'Bytespider'            => array(
				'operator' => 'bytedance',
				'purpose'  => 'training',
				'verify'   => array(),
			),
			'CCBot'                 => array(
				'operator' => 'commoncrawl',
				'purpose'  => 'training',
				'verify'   => array(
					'ranges' => 'https://index.commoncrawl.org/ccbot.json',
					'rdns'   => array( '.crawl.commoncrawl.org' ),
				),
			),
			'MistralAI-User'        => array(
				'operator' => 'mistral',
				'purpose'  => 'user',
				'verify'   => array( 'ranges' => 'https://mistral.ai/mistralai-user-ips.json' ),
			),
			'MistralAI-Index'       => array(
				'operator' => 'mistral',
				'purpose'  => 'search',
				'verify'   => array( 'ranges' => 'https://mistral.ai/mistralai-index-ips.json' ),
			),
			'MistralAI-Training'    => array(
				'operator' => 'mistral',
				'purpose'  => 'training',
				'verify'   => array(),
			),
			'DuckAssistBot'         => array(
				'operator' => 'duckduckgo',
				'purpose'  => 'user',
				'verify'   => array( 'ranges' => 'https://duckduckgo.com/duckassistbot.json' ),
			),
			'cohere-ai'             => array(
				'operator' => 'cohere',
				'purpose'  => 'training',
				'verify'   => array(),
			),
			'Diffbot'               => array(
				'operator' => 'diffbot',
				'purpose'  => 'training',
				'verify'   => array(),
			),
			'YouBot'                => array(
				'operator' => 'you',
				'purpose'  => 'search',
				'verify'   => array(),
			),
			'AI2Bot'                => array(
				'operator' => 'ai2',
				'purpose'  => 'training',
				'verify'   => array(),
			),
			'Timpibot'              => array(
				'operator' => 'timpi',
				'purpose'  => 'training',
				'verify'   => array(),
			),
		);

		/**
		 * Filters the list of AI bots the plugin detects.
		 *
		 * @param array $bots Bots keyed by user-agent token.
		 */
		$bots = (array) apply_filters( 'aiccr_bots', $bots );

		// Defaults after the filter, so a bot added there needs only its operator and purpose.
		foreach ( $bots as $key => $bot ) {
			$bots[ $key ] = array_merge(
				array(
					'name'           => (string) $key,
					'operator'       => '',
					'purpose'        => 'training',
					'verify'         => array(),
					'robots_only'    => false,
					'ignores_robots' => false,
					'aliases'        => array(),
				),
				(array) $bot
			);
		}

		return $bots;
	}

	/**
	 * Find the bot a user agent belongs to.
	 *
	 * @param string $user_agent Raw user-agent header.
	 * @return string|null Bot key, or null when it isn't an AI bot we know.
	 */
	public static function match( $user_agent ) {
		if ( '' === (string) $user_agent ) {
			return null;
		}

		$best     = null;
		$best_len = 0;
		foreach ( self::all() as $key => $bot ) {
			if ( $bot['robots_only'] ) {
				continue;
			}
			// Longest token wins so "Claude-SearchBot" never counts as a shorter token that happens to match.
			foreach ( array_merge( array( $key ), (array) $bot['aliases'] ) as $token ) {
				if ( strlen( $token ) > $best_len && false !== stripos( $user_agent, $token ) ) {
					$best     = $key;
					$best_len = strlen( $token );
				}
			}
		}

		return $best;
	}

	/**
	 * One bot by key.
	 *
	 * @param string $key Bot key.
	 * @return array|null
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Operator details for a bot.
	 *
	 * @param array $bot Bot entry.
	 * @return array{name:string,engine:string}
	 */
	public static function operator( array $bot ) {
		$operators = self::operators();
		if ( isset( $operators[ $bot['operator'] ] ) ) {
			return $operators[ $bot['operator'] ];
		}
		return array(
			'name'   => (string) $bot['operator'],
			'engine' => '',
		);
	}
}
