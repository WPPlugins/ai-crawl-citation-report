<?php
/**
 * Optional RSL license file at /license.xml.
 *
 * @package AI_Crawl_Citation_Report
 * @link https://rslstandard.org/
 */

defined( 'ABSPATH' ) || exit;

/**
 * Serves a Really Simple Licensing (RSL) file stating which AI uses the site permits.
 */
class AICCR_Rsl {

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'parse_request', array( __CLASS__, 'maybe_serve' ), 0 );
	}

	/**
	 * License URL.
	 *
	 * @return string
	 */
	public static function url() {
		return home_url( '/license.xml' );
	}

	/**
	 * Serve /license.xml when it's turned on.
	 *
	 * @return void
	 */
	public static function maybe_serve() {
		$settings = AICCR_Settings::get();
		if ( 'off' === $settings['rsl_mode'] ) {
			return;
		}

		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path = wp_parse_url( $uri, PHP_URL_PATH );
		$want = wp_parse_url( self::url(), PHP_URL_PATH );
		if ( ! is_string( $path ) || $path !== $want ) {
			return;
		}

		status_header( 200 );
		header( 'Content-Type: application/rsl+xml; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		echo self::xml( $settings['rsl_mode'], self::content_path() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr/esc_html.
		exit;
	}

	/**
	 * Path the license covers: the site's home path, which matches everything under it.
	 *
	 * RSL 1.0 requires `<content url>` to be a robots.txt-style path (not an absolute URL) when the license is
	 * linked from robots.txt.
	 *
	 * @return string
	 */
	public static function content_path() {
		$path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		return is_string( $path ) && '' !== $path ? $path : '/';
	}

	/**
	 * Build the license document.
	 *
	 * @param string $mode no-train, no-ai or allow.
	 * @param string $path Path the license covers, like "/".
	 * @return string
	 */
	public static function xml( $mode, $path ) {
		$terms = array(
			'no-train' => array( 'search ai-index ai-input', 'ai-train' ),
			'no-ai'    => array( 'search', 'ai-all' ),
			'allow'    => array( 'all', '' ),
		);

		list( $permits, $prohibits ) = isset( $terms[ $mode ] ) ? $terms[ $mode ] : $terms['no-train'];

		$xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$xml .= '<rsl xmlns="https://rslstandard.org/rsl">' . "\n";
		$xml .= '  <content url="' . esc_attr( $path ) . '">' . "\n";
		$xml .= '    <license>' . "\n";
		$xml .= '      <permits type="usage">' . esc_html( $permits ) . '</permits>' . "\n";
		if ( '' !== $prohibits ) {
			$xml .= '      <prohibits type="usage">' . esc_html( $prohibits ) . '</prohibits>' . "\n";
		}
		$xml .= '    </license>' . "\n";
		$xml .= '  </content>' . "\n";
		$xml .= '</rsl>' . "\n";

		return $xml;
	}
}
