<?php
/**
 * Published IP ranges for bots that have them.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fetches and caches the operators' own IP-range files (JSON, or for Amazon the official page that embeds it).
 *
 * These GET requests are the only outbound calls the plugin makes. They run only once the admin turns on bot
 * verification, at most once a day from WP-Cron, and send the plugin's own user agent, never the site's URL.
 */
class AICCR_Ip_Ranges {

	const OPTION = 'aiccr_ip_ranges';

	/**
	 * Cached ranges keyed by bot, plus a `fetched_at` timestamp.
	 *
	 * @return array
	 */
	public static function cached() {
		$cached = get_option( self::OPTION, array() );
		return is_array( $cached ) ? $cached : array();
	}

	/**
	 * User agent for the downloads: the plugin and version only. WordPress's default would add the site's URL.
	 *
	 * @return string
	 */
	public static function user_agent() {
		return 'AI-Crawl-Report/' . AICCR_VERSION;
	}

	/**
	 * Ranges for one bot.
	 *
	 * @param string $bot Bot key.
	 * @return string[]
	 */
	public static function for_bot( $bot ) {
		$cached = self::cached();
		return isset( $cached['bots'][ $bot ] ) && is_array( $cached['bots'][ $bot ] ) ? $cached['bots'][ $bot ] : array();
	}

	/**
	 * Fetch every bot's published ranges. Keeps the previous list for a bot when its fetch fails.
	 *
	 * @return array<string,int> Number of ranges stored per bot.
	 */
	public static function refresh() {
		if ( ! AICCR_Settings::verifying() ) {
			return array();
		}

		$cached  = self::cached();
		$stored  = isset( $cached['bots'] ) && is_array( $cached['bots'] ) ? $cached['bots'] : array();
		$counts  = array();
		$fetched = array();

		foreach ( AICCR_Bots::all() as $key => $bot ) {
			if ( empty( $bot['verify']['ranges'] ) ) {
				continue;
			}

			$url = $bot['verify']['ranges'];
			if ( ! isset( $fetched[ $url ] ) ) {
				$response        = wp_remote_get(
					$url,
					array(
						'timeout'     => 10,
						'redirection' => 3,
						'user-agent'  => self::user_agent(),
					)
				);
				$fetched[ $url ] = ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response )
					? self::parse( wp_remote_retrieve_body( $response ) ) : array();
			}

			if ( $fetched[ $url ] ) {
				$stored[ $key ] = $fetched[ $url ];
			}

			$counts[ $key ] = isset( $stored[ $key ] ) ? count( $stored[ $key ] ) : 0;
		}

		update_option(
			self::OPTION,
			array(
				'bots'       => $stored,
				'fetched_at' => time(),
			),
			false
		);

		return $counts;
	}

	/**
	 * Parse an IP-range file in the common `{"prefixes":[{"ipv4Prefix":"…"},{"ipv6Prefix":"…"}]}` shape.
	 * AWS-style `ip_prefix` / `ipv6_prefix` keys are read too (Amazon's Amzn-SearchBot page uses them).
	 *
	 * Amazon publishes no JSON URL: its official pages show that same JSON in a `<pre><code>` block, so an HTML
	 * body is accepted only when such a block holds the exact shape. Anything else on the page is ignored.
	 *
	 * @param string $body Raw JSON, or an HTML page embedding it.
	 * @return string[] CIDR ranges or single addresses.
	 */
	public static function parse( $body ) {
		$data = json_decode( (string) $body, true );
		if ( ! is_array( $data ) && preg_match_all( '#<pre[^>]*>\s*<code[^>]*>(.*?)</code>\s*</pre>#is', (string) $body, $blocks ) ) {
			foreach ( $blocks[1] as $block ) {
				$data = json_decode( html_entity_decode( $block, ENT_QUOTES, 'UTF-8' ), true );
				if ( is_array( $data ) && isset( $data['prefixes'] ) ) {
					break;
				}
			}
		}
		if ( ! is_array( $data ) || empty( $data['prefixes'] ) || ! is_array( $data['prefixes'] ) ) {
			return array();
		}

		$ranges = array();
		foreach ( $data['prefixes'] as $prefix ) {
			if ( ! is_array( $prefix ) ) {
				continue;
			}
			foreach ( array( 'ipv4Prefix', 'ipv6Prefix', 'ip_prefix', 'ipv6_prefix' ) as $field ) {
				if ( isset( $prefix[ $field ] ) && is_string( $prefix[ $field ] ) && self::is_range( $prefix[ $field ] ) ) {
					$ranges[] = $prefix[ $field ];
				}
			}
		}

		return array_values( array_unique( $ranges ) );
	}

	/**
	 * A CIDR range, or a single address (Amazon lists bare IPs).
	 *
	 * @param string $range Candidate.
	 * @return bool
	 */
	private static function is_range( $range ) {
		if ( ! preg_match( '#^([0-9a-fA-F:.]+)(?:/(\d{1,3}))?$#', $range, $parts ) ) {
			return false;
		}
		$packed = @inet_pton( $parts[1] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- invalid input returns false.
		if ( false === $packed ) {
			return false;
		}
		return ! isset( $parts[2] ) || (int) $parts[2] <= strlen( $packed ) * 8;
	}
}
