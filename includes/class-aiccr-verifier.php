<?php
/**
 * Checks whether a bot hit came from the bot's operator.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * Verification by published IP ranges or forward-confirmed reverse DNS.
 */
class AICCR_Verifier {

	const CLAIMED  = 0;
	const VERIFIED = 1;
	const PENDING  = 2;

	/**
	 * DNS resolver: callable( string $type, string $value ) returning a hostname (ptr) or list of IPs (a).
	 *
	 * @var callable
	 */
	private $resolver;

	/**
	 * Constructor.
	 *
	 * @param callable|null $resolver Optional DNS resolver for tests.
	 */
	public function __construct( $resolver = null ) {
		$this->resolver = $resolver ? $resolver : array( __CLASS__, 'system_resolver' );
	}

	/**
	 * Verify one hit.
	 *
	 * @param array    $bot    Bot entry from AICCR_Bots.
	 * @param string   $ip     Client IP.
	 * @param string[] $ranges The bot's published ranges, when it uses them.
	 * @return int self::VERIFIED or self::CLAIMED.
	 */
	public function verify( array $bot, $ip, array $ranges = array() ) {
		if ( '' === (string) $ip ) {
			return self::CLAIMED;
		}

		if ( ! empty( $bot['verify']['ranges'] ) && AICCR_Cidr::in_any( $ip, $ranges ) ) {
			return self::VERIFIED;
		}

		if ( ! empty( $bot['verify']['rdns'] ) ) {
			return $this->reverse_dns_matches( $ip, (array) $bot['verify']['rdns'] ) ? self::VERIFIED : self::CLAIMED;
		}

		return self::CLAIMED;
	}

	/**
	 * Reverse-resolve the IP, check the host suffix, then resolve the host forward and confirm it maps back.
	 *
	 * @param string   $ip       Client IP.
	 * @param string[] $suffixes Allowed host suffixes, like ".crawl.amazonbot.amazon".
	 * @return bool
	 */
	public function reverse_dns_matches( $ip, array $suffixes ) {
		$host = strtolower( rtrim( (string) call_user_func( $this->resolver, 'ptr', $ip ), '.' ) );
		if ( '' === $host || $host === $ip ) {
			return false;
		}

		$suffix_ok = false;
		foreach ( $suffixes as $suffix ) {
			$suffix = strtolower( $suffix );
			if ( strlen( $host ) > strlen( $suffix ) && substr( $host, -strlen( $suffix ) ) === $suffix ) {
				$suffix_ok = true;
				break;
			}
		}
		if ( ! $suffix_ok ) {
			return false;
		}

		$forward = (array) call_user_func( $this->resolver, 'a', $host );
		$packed  = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- invalid input returns false.
		foreach ( $forward as $candidate ) {
			if ( false !== $packed && @inet_pton( (string) $candidate ) === $packed ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				return true;
			}
		}

		return false;
	}

	/**
	 * Real DNS lookups, cached for a day per value.
	 *
	 * @param string $type  'ptr' or 'a'.
	 * @param string $value IP or hostname.
	 * @return string|string[]
	 */
	public static function system_resolver( $type, $value ) {
		$cache_key = 'aiccr_dns_' . md5( $type . '|' . $value );
		$cached    = get_transient( $cache_key );
		if ( false !== $cached ) {
			return $cached;
		}

		if ( 'ptr' === $type ) {
			$result = (string) gethostbyaddr( $value );
		} else {
			$result = array();
			$v4     = gethostbynamel( $value );
			if ( is_array( $v4 ) ) {
				$result = $v4;
			}
			$v6 = function_exists( 'dns_get_record' ) ? @dns_get_record( $value, DNS_AAAA ) : array(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- lookup failures return false.
			if ( is_array( $v6 ) ) {
				foreach ( $v6 as $record ) {
					if ( ! empty( $record['ipv6'] ) ) {
						$result[] = $record['ipv6'];
					}
				}
			}
		}

		set_transient( $cache_key, $result, DAY_IN_SECONDS );
		return $result;
	}
}
