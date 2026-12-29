<?php
/**
 * AI engines that send visitors.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registry of AI answer engines, matched on the referrer host or utm_source.
 */
class AICCR_Engines {

	/**
	 * All engines. Filterable with `aiccr_engines`.
	 *
	 * @return array<string,array{name:string,hosts:string[],utm:string[]}>
	 */
	public static function all() {
		$engines = array(
			'chatgpt'    => array(
				'name'  => 'ChatGPT',
				'hosts' => array( 'chatgpt.com', 'chat.openai.com' ),
				'utm'   => array( 'chatgpt.com', 'chatgpt', 'openai' ),
			),
			'perplexity' => array(
				'name'  => 'Perplexity',
				'hosts' => array( 'perplexity.ai', 'perplexity.com' ),
				'utm'   => array( 'perplexity', 'perplexity.ai' ),
			),
			'gemini'     => array(
				'name'  => 'Gemini',
				'hosts' => array( 'gemini.google.com', 'bard.google.com' ),
				'utm'   => array( 'gemini', 'gemini.google.com' ),
			),
			'copilot'    => array(
				'name'  => 'Copilot',
				'hosts' => array( 'copilot.microsoft.com', 'copilot.cloud.microsoft', 'copilot.com' ),
				'utm'   => array( 'copilot', 'copilot.com', 'copilot.microsoft.com' ),
			),
			'claude'     => array(
				'name'  => 'Claude',
				'hosts' => array( 'claude.ai' ),
				'utm'   => array( 'claude', 'claude.ai' ),
			),
			'mistral'    => array(
				'name'  => 'Le Chat (Mistral)',
				'hosts' => array( 'chat.mistral.ai' ),
				'utm'   => array( 'mistral', 'chat.mistral.ai' ),
			),
			'meta'       => array(
				'name'  => 'Meta AI',
				'hosts' => array( 'meta.ai' ),
				'utm'   => array( 'meta.ai' ),
			),
			'deepseek'   => array(
				'name'  => 'DeepSeek',
				'hosts' => array( 'chat.deepseek.com' ),
				'utm'   => array( 'deepseek' ),
			),
			'grok'       => array(
				'name'  => 'Grok',
				'hosts' => array( 'grok.com' ),
				'utm'   => array( 'grok', 'grok.com' ),
			),
			'duckai'     => array(
				'name'  => 'Duck.ai',
				'hosts' => array( 'duck.ai' ),
				'utm'   => array( 'duck.ai' ),
			),
			'you'        => array(
				'name'  => 'You.com',
				'hosts' => array( 'you.com' ),
				'utm'   => array( 'you.com' ),
			),
			'phind'      => array(
				'name'  => 'Phind',
				'hosts' => array( 'phind.com' ),
				'utm'   => array( 'phind' ),
			),
		);

		/**
		 * Filters the AI engines whose referrals are logged.
		 *
		 * @param array $engines Engines keyed by slug.
		 */
		$engines = (array) apply_filters( 'aiccr_engines', $engines );

		// Defaults after the filter: an engine added with only hosts (or only utm values) must not break matching.
		foreach ( $engines as $key => $engine ) {
			$engine          = (array) $engine;
			$engines[ $key ] = array(
				'name'  => isset( $engine['name'] ) ? (string) $engine['name'] : (string) $key,
				'hosts' => isset( $engine['hosts'] ) ? array_map( 'strtolower', (array) $engine['hosts'] ) : array(),
				'utm'   => isset( $engine['utm'] ) ? array_map( 'strtolower', (array) $engine['utm'] ) : array(),
			);
		}

		return $engines;
	}

	/**
	 * Which engine a referrer URL or utm_source points to.
	 *
	 * @param string $referer    Referer header (may be empty).
	 * @param string $utm_source utm_source query value (may be empty).
	 * @return string|null Engine key or null.
	 */
	public static function match( $referer, $utm_source ) {
		$engines = self::all();

		$host = '';
		if ( '' !== (string) $referer ) {
			$parsed = wp_parse_url( $referer, PHP_URL_HOST );
			$host   = is_string( $parsed ) ? strtolower( $parsed ) : '';
		}

		if ( '' !== $host ) {
			foreach ( $engines as $key => $engine ) {
				foreach ( $engine['hosts'] as $engine_host ) {
					if ( $host === $engine_host || self::ends_with( $host, '.' . $engine_host ) ) {
						return $key;
					}
				}
			}
		}

		$utm = strtolower( trim( (string) $utm_source ) );
		if ( '' !== $utm ) {
			foreach ( $engines as $key => $engine ) {
				if ( in_array( $utm, $engine['utm'], true ) ) {
					return $key;
				}
			}
		}

		return null;
	}

	/**
	 * Engine display name.
	 *
	 * @param string $key Engine key.
	 * @return string
	 */
	public static function name( $key ) {
		$engines = self::all();
		return isset( $engines[ $key ] ) ? $engines[ $key ]['name'] : (string) $key;
	}

	/**
	 * PHP 7.4-safe str_ends_with.
	 *
	 * @param string $haystack Haystack.
	 * @param string $needle   Needle.
	 * @return bool
	 */
	private static function ends_with( $haystack, $needle ) {
		$len = strlen( $needle );
		return $len <= strlen( $haystack ) && substr( $haystack, -$len ) === $needle;
	}
}
