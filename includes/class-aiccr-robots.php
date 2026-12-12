<?php
/**
 * Optional robots.txt rules.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds Disallow rules for chosen bots (and the RSL License line) to WordPress's virtual robots.txt.
 */
class AICCR_Robots {

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'robots_txt', array( __CLASS__, 'filter' ), 20, 2 );
	}

	/**
	 * The robots_txt filter.
	 *
	 * @param string $output Existing output.
	 * @param bool   $is_public Whether the site is public.
	 * @return string
	 */
	public static function filter( $output, $is_public ) {
		unset( $is_public );
		$settings = AICCR_Settings::get();
		$license  = 'off' !== $settings['rsl_mode'] ? AICCR_Rsl::url() : '';
		return rtrim( (string) $output ) . "\n" . self::rules( $settings['robots_block'], $license );
	}

	/**
	 * Build the block of rules.
	 *
	 * @param string[] $blocked     Bot keys to disallow.
	 * @param string   $license_url RSL license URL, or ''.
	 * @return string Empty when there's nothing to add.
	 */
	public static function rules( array $blocked, $license_url ) {
		if ( ! $blocked && '' === $license_url ) {
			return '';
		}

		$lines = array( '', '# AI Crawl & Citation Report' );
		if ( '' !== $license_url ) {
			$lines[] = 'License: ' . $license_url;
		}
		foreach ( $blocked as $bot ) {
			$lines[] = '';
			$lines[] = 'User-agent: ' . $bot;
			$lines[] = 'Disallow: /';
		}

		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Whether a real robots.txt file would shadow WordPress's virtual one.
	 *
	 * @return bool
	 */
	public static function physical_file_exists() {
		return file_exists( ABSPATH . 'robots.txt' );
	}
}
