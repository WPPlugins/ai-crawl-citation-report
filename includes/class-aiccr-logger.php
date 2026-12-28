<?php
/**
 * Logs front-end requests from AI bots and AI-engine referrals.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * Request logger. Verification is deferred to WP-Cron so no visitor or bot waits on DNS.
 */
class AICCR_Logger {

	/**
	 * The referral this request logged, until a redirect shows it will be logged again where it lands.
	 *
	 * @var array{id:int,referer:string}|null
	 */
	private static $referral = null;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp', array( __CLASS__, 'log_current_request' ) );
		add_filter( 'wp_redirect', array( __CLASS__, 'drop_redirected_referral' ), PHP_INT_MAX );
	}

	/**
	 * Log the current front-end request if it's an AI crawl or AI referral.
	 *
	 * @return void
	 */
	public static function log_current_request() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( 'GET' !== $method && 'HEAD' !== $method ) {
			return;
		}

		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$referer    = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
		$utm_source = isset( $_GET['utm_source'] ) ? sanitize_text_field( wp_unslash( $_GET['utm_source'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only analytics.
		$uri        = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/'; // Not sanitize_text_field: it strips %XX octets from encoded slugs.

		$hit = self::build_hit( $user_agent, $referer, $utm_source, $uri, self::client_ip(), is_singular() ? (int) get_queried_object_id() : 0 );

		self::$referral = null;
		if ( $hit ) {
			$id = AICCR_Store::insert( $hit );
			if ( 'referral' === $hit['kind'] && $id ) {
				self::$referral = array(
					'id'      => $id,
					'referer' => $referer,
				);
			}
		}
	}

	/**
	 * The wp_redirect filter. WordPress logs a visit on `wp`, before its own redirects (/page to /page/, the
	 * canonical host) run; the browser sends the same Referer to the target, which logs the visit again. So a
	 * referral redirected within the site is dropped here when its target still shows the AI engine. A redirect
	 * off the site, to a file, wp-admin or the login screen, or one that loses the utm_source a visit was matched
	 * on, keeps it.
	 *
	 * @param string|false $location Redirect target.
	 * @return string|false Unchanged.
	 */
	public static function drop_redirected_referral( $location ) {
		if ( null === self::$referral || ! is_string( $location ) || '' === $location ) {
			return $location;
		}

		$host = wp_parse_url( $location, PHP_URL_HOST );
		if ( is_string( $host ) && strtolower( $host ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
			return $location;
		}

		// Files (an attachment page sent to its PDF), wp-admin and the login screen don't run WordPress's front end,
		// so a visit sent there is never logged again: keep it.
		$path = (string) wp_parse_url( $location, PHP_URL_PATH );
		foreach ( array( wp_get_upload_dir()['baseurl'] . '/', content_url( '/' ), includes_url(), admin_url(), site_url( 'wp-login.php' ) ) as $skip ) {
			$skip_path = (string) wp_parse_url( $skip, PHP_URL_PATH );
			if ( '' !== $skip_path && 0 === strpos( $path, $skip_path ) ) {
				return $location;
			}
		}

		$query = wp_parse_url( $location, PHP_URL_QUERY );
		$args  = array();
		if ( is_string( $query ) ) {
			wp_parse_str( $query, $args );
		}
		$utm = isset( $args['utm_source'] ) && is_string( $args['utm_source'] ) ? $args['utm_source'] : '';

		if ( null !== AICCR_Engines::match( self::$referral['referer'], $utm ) ) {
			AICCR_Store::delete( self::$referral['id'] );
			self::$referral = null;
		}

		return $location;
	}

	/**
	 * Turn request details into a row to store, or null when there's nothing to log.
	 *
	 * @param string $user_agent User agent.
	 * @param string $referer    Referer.
	 * @param string $utm_source utm_source.
	 * @param string $uri        Request URI.
	 * @param string $ip         Client IP.
	 * @param int    $post_id    Queried post ID, 0 when not a single post or page.
	 * @return array|null
	 */
	public static function build_hit( $user_agent, $referer, $utm_source, $uri, $ip, $post_id ) {
		$match = AICCR_Classifier::classify( $user_agent, $referer, $utm_source );
		if ( null === $match ) {
			return null;
		}

		// The path is everything before the query or fragment. Not wp_parse_url() for a request path: it
		// reads //feed/ as host "feed" and path "/", so a request WordPress serves as the feed logged as Home.
		$path = (string) preg_replace( '/[?#].*/s', '', (string) $uri );
		if ( '/' !== substr( $path, 0, 1 ) ) {
			$path = wp_parse_url( $path, PHP_URL_PATH ); // An absolute URL (https://host/path), from a proxy.
		}
		$path = is_string( $path ) && '' !== $path ? $path : '/';

		$hit = array(
			'kind'    => $match['kind'],
			'agent'   => $match['agent'],
			'post_id' => (int) $post_id,
			'path'    => $path,
		);

		if ( 'crawl' === $match['kind'] ) {
			$bot               = AICCR_Bots::get( $match['agent'] );
			$hit['verified']   = empty( $bot['verify'] ) ? AICCR_Verifier::CLAIMED : AICCR_Verifier::PENDING;
			$hit['ip']         = $ip;
			$hit['user_agent'] = $user_agent;
		} else {
			// People, not bots: no IP or user agent stored.
			$hit['verified'] = AICCR_Verifier::VERIFIED;
		}

		return $hit;
	}

	/**
	 * The connecting IP. Uses REMOTE_ADDR only, since forwarded headers can be forged; sites behind a proxy or CDN
	 * can supply the real address with the `aiccr_client_ip` filter.
	 *
	 * @return string
	 */
	public static function client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		/**
		 * Filters the client IP used to verify bots.
		 *
		 * @param string $ip REMOTE_ADDR.
		 */
		$ip = (string) apply_filters( 'aiccr_client_ip', $ip );

		// A dual-stack server reports an IPv4 client as ::ffff:a.b.c.d, which never matches the IPv4 ranges or DNS records.
		if ( 0 === stripos( $ip, '::ffff:' ) && false !== filter_var( substr( $ip, 7 ), FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$ip = substr( $ip, 7 );
		}

		return false !== filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}
}
