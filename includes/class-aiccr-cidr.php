<?php
/**
 * CIDR matching for IPv4 and IPv6.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * IP-in-range checks.
 */
class AICCR_Cidr {

	/**
	 * Whether an IP falls inside any of the given CIDR ranges.
	 *
	 * @param string   $ip     IP address.
	 * @param string[] $ranges CIDR ranges like 192.0.2.0/24 or 2001:db8::/32.
	 * @return bool
	 */
	public static function in_any( $ip, array $ranges ) {
		foreach ( $ranges as $range ) {
			if ( self::in_range( $ip, $range ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether an IP falls inside one CIDR range.
	 *
	 * @param string $ip    IP address.
	 * @param string $range CIDR range (a bare IP counts as a single address).
	 * @return bool
	 */
	public static function in_range( $ip, $range ) {
		$parts  = explode( '/', trim( (string) $range ), 2 );
		$subnet = @inet_pton( $parts[0] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- invalid input returns false.
		$addr   = @inet_pton( (string) $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- invalid input returns false.

		if ( false === $subnet || false === $addr || strlen( $subnet ) !== strlen( $addr ) ) {
			return false;
		}

		$max  = strlen( $addr ) * 8;
		$bits = isset( $parts[1] ) && '' !== $parts[1] ? (int) $parts[1] : $max;
		if ( $bits < 0 || $bits > $max ) {
			return false;
		}

		$whole = intdiv( $bits, 8 );
		if ( substr( $addr, 0, $whole ) !== substr( $subnet, 0, $whole ) ) {
			return false;
		}

		$rest = $bits % 8;
		if ( 0 === $rest ) {
			return true;
		}

		$mask = ( 0xFF << ( 8 - $rest ) ) & 0xFF;
		return ( ord( $addr[ $whole ] ) & $mask ) === ( ord( $subnet[ $whole ] ) & $mask );
	}
}
