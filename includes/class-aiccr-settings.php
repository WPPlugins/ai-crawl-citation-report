<?php
/**
 * Plugin settings.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * One option holding every setting.
 */
class AICCR_Settings {

	const OPTION = 'aiccr_settings';

	/**
	 * Defaults: keep 90 days, no robots.txt rules, no license file, bot verification off (it downloads the bots'
	 * published IP lists, so it waits for the admin to turn it on).
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'retention_days' => 90,
			'robots_block'   => array(),
			'rsl_mode'       => 'off',
			'verify_bots'    => false,
		);
	}

	/**
	 * Whether the admin has turned on bot verification (the only thing that makes outbound requests).
	 *
	 * @return bool
	 */
	public static function verifying() {
		return self::get()['verify_bots'];
	}

	/**
	 * RSL presets.
	 *
	 * @return array<string,string>
	 */
	public static function rsl_modes() {
		return array(
			'off'      => __( 'Off: no license.xml', 'ai-crawl-citation-report' ),
			'no-train' => __( 'Allow search and AI answers, prohibit AI training', 'ai-crawl-citation-report' ),
			'no-ai'    => __( 'Allow search only, prohibit all AI use', 'ai-crawl-citation-report' ),
			'allow'    => __( 'Allow all uses', 'ai-crawl-citation-report' ),
		);
	}

	/**
	 * Current settings merged over defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return self::sanitize( is_array( $saved ) ? array_merge( self::defaults(), $saved ) : self::defaults() );
	}

	/**
	 * Clean a settings array.
	 *
	 * @param array $input Raw settings.
	 * @return array
	 */
	public static function sanitize( array $input ) {
		$defaults = self::defaults();
		$bots     = AICCR_Bots::all();

		$days = isset( $input['retention_days'] ) ? (int) $input['retention_days'] : $defaults['retention_days'];
		$days = max( 7, min( 730, $days ) );

		$block = array();
		if ( isset( $input['robots_block'] ) && is_array( $input['robots_block'] ) ) {
			foreach ( $input['robots_block'] as $key ) {
				$key = (string) $key;
				if ( isset( $bots[ $key ] ) && empty( $bots[ $key ]['ignores_robots'] ) ) {
					$block[] = $key;
				}
			}
		}

		$mode = isset( $input['rsl_mode'] ) ? (string) $input['rsl_mode'] : 'off';
		if ( ! array_key_exists( $mode, self::rsl_modes() ) ) {
			$mode = 'off';
		}

		return array(
			'retention_days' => $days,
			'robots_block'   => array_values( array_unique( $block ) ),
			'rsl_mode'       => $mode,
			'verify_bots'    => ! empty( $input['verify_bots'] ),
		);
	}

	/**
	 * Save settings.
	 *
	 * @param array $input Raw settings.
	 * @return void
	 */
	public static function save( array $input ) {
		update_option( self::OPTION, self::sanitize( $input ) );
	}
}
