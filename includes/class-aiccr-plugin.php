<?php
/**
 * Bootstrap.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wires everything up.
 */
class AICCR_Plugin {

	/**
	 * Hook every part in.
	 *
	 * @return void
	 */
	public static function boot() {
		AICCR_Logger::init();
		AICCR_Robots::init();
		AICCR_Rsl::init();
		AICCR_Cron::init();
		AICCR_Admin::init();
		AICCR_Onboarding::init();
		AICCR_Self_Test::init();
		add_action( 'plugins_loaded', array( 'AICCR_Store', 'maybe_upgrade' ) );
		add_filter( 'wpmu_drop_tables', array( 'AICCR_Store', 'drop_with_site' ), 10, 2 );
	}

	/**
	 * Activation: create the table, schedule the jobs and note where the plugin came from and when logging started.
	 *
	 * @return void
	 */
	public static function activate() {
		AICCR_Store::install();
		if ( false === get_option( AICCR_Settings::OPTION ) ) {
			add_option( AICCR_Settings::OPTION, AICCR_Settings::defaults() );
		}
		AICCR_Cron::schedule();
		AICCR_Install_Source::record();
		AICCR_Onboarding::activated();
	}

	/**
	 * Deactivation: stop the jobs. Data stays until the plugin is deleted.
	 *
	 * @return void
	 */
	public static function deactivate() {
		AICCR_Cron::unschedule();
	}
}
