<?php
/**
 * Removes everything the plugin stored.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-aiccr-verifier.php';
require_once __DIR__ . '/includes/class-aiccr-store.php';
require_once __DIR__ . '/includes/class-aiccr-settings.php';
require_once __DIR__ . '/includes/class-aiccr-ip-ranges.php';
require_once __DIR__ . '/includes/class-aiccr-cron.php';
require_once __DIR__ . '/includes/class-aiccr-install-source.php';
require_once __DIR__ . '/includes/class-aiccr-onboarding.php';
require_once __DIR__ . '/includes/class-aiccr-self-test.php';

/**
 * Remove one site's table, options, jobs and cached DNS lookups.
 *
 * @return void
 */
function aiccr_uninstall_site() {
	global $wpdb;

	AICCR_Store::drop();
	delete_option( AICCR_Settings::OPTION );
	delete_option( AICCR_Ip_Ranges::OPTION );
	delete_option( AICCR_Install_Source::OPTION );
	delete_option( AICCR_Onboarding::OPTION );
	delete_transient( AICCR_Onboarding::NOTICE_TRANSIENT );
	delete_option( AICCR_Self_Test::OPTION );
	AICCR_Cron::unschedule();

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- clearing our cached DNS lookups.
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_aiccr\\_%' OR option_name LIKE '\\_transient\\_timeout\\_aiccr\\_%'" );
}

// A network-activated plugin stored data on every site, not only this one.
if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $aiccr_site_id ) {
		switch_to_blog( $aiccr_site_id );
		aiccr_uninstall_site();
		restore_current_blog();
	}
} else {
	aiccr_uninstall_site();
}

// Review prompt answers are user meta, shared by every site on a network.
delete_metadata( 'user', 0, AICCR_Onboarding::REVIEW_META, '', true );
