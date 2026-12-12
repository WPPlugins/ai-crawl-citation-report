<?php
/**
 * Scheduled jobs.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * Daily: refresh IP ranges and prune old rows. Hourly: verify pending bot hits. Both checks wait for the admin to
 * turn on bot verification.
 */
class AICCR_Cron {

	const DAILY  = 'aiccr_daily';
	const HOURLY = 'aiccr_hourly';
	const NOW    = 'aiccr_verify_now';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( self::DAILY, array( __CLASS__, 'daily' ) );
		add_action( self::HOURLY, array( __CLASS__, 'hourly' ) );
		add_action( self::NOW, array( __CLASS__, 'verify_now' ) );
		// The activation hook runs on one site only, so a network-activated plugin's other sites get their jobs here.
		add_action( 'init', array( __CLASS__, 'schedule' ) );
	}

	/**
	 * Schedule both jobs if they aren't already.
	 *
	 * @return void
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::DAILY ) ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, 'daily', self::DAILY );
		}
		if ( ! wp_next_scheduled( self::HOURLY ) ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'hourly', self::HOURLY );
		}
	}

	/**
	 * Remove both jobs.
	 *
	 * @return void
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::DAILY );
		wp_clear_scheduled_hook( self::HOURLY );
		wp_clear_scheduled_hook( self::NOW );
	}

	/**
	 * Right after the admin turns verification on: fetch the lists and check the hits waiting so far, in the
	 * background rather than on the admin's save.
	 *
	 * @return void
	 */
	public static function queue_verify_now() {
		if ( ! wp_next_scheduled( self::NOW ) ) {
			wp_schedule_single_event( time(), self::NOW );
		}
	}

	/**
	 * The job queue_verify_now() schedules.
	 *
	 * @return void
	 */
	public static function verify_now() {
		AICCR_Ip_Ranges::refresh();
		self::verify_pending();
	}

	/**
	 * Daily job.
	 *
	 * @return void
	 */
	public static function daily() {
		AICCR_Ip_Ranges::refresh();
		$settings = AICCR_Settings::get();
		AICCR_Store::prune( $settings['retention_days'] );
	}

	/**
	 * Hourly job.
	 *
	 * @return void
	 */
	public static function hourly() {
		self::verify_pending();
	}

	/**
	 * Verify pending hits, one lookup per distinct bot + IP.
	 *
	 * @param AICCR_Verifier|null $verifier Verifier (tests pass a fake resolver).
	 * @return int Pairs verified.
	 */
	public static function verify_pending( $verifier = null ) {
		// Verification is off until the admin turns it on: hits wait, unchecked, and nothing is looked up.
		if ( ! AICCR_Settings::verifying() ) {
			return 0;
		}

		$pairs = AICCR_Store::pending();
		if ( ! $pairs ) {
			return 0;
		}

		$verifier = $verifier ? $verifier : new AICCR_Verifier();
		$cached   = AICCR_Ip_Ranges::cached();
		if ( empty( $cached['bots'] ) && empty( $cached['fetched_at'] ) ) {
			AICCR_Ip_Ranges::refresh();
		}

		foreach ( $pairs as $pair ) {
			$bot    = AICCR_Bots::get( $pair['agent'] );
			$status = $bot ? $verifier->verify( $bot, $pair['ip'], AICCR_Ip_Ranges::for_bot( $pair['agent'] ) ) : AICCR_Verifier::CLAIMED;
			AICCR_Store::set_verified( $pair['agent'], $pair['ip'], $status );
		}

		return count( $pairs );
	}
}
