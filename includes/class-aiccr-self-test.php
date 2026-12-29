<?php
/**
 * "Test it now": loads the site's own home page from the server, the way a bot would, to show whether a visit
 * reaches the plugin or a page cache answers first.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * Self-test. Only the site's own home URL is requested, and only when an admin presses the button.
 */
class AICCR_Self_Test {

	const OPTION = 'aiccr_self_test';

	const TOKEN = 'aiccr_self_test_token';

	const SEEN = 'aiccr_self_test_seen';

	/**
	 * The request header carrying the test's token; PHP sees it as HTTP_X_AICCR_SELF_TEST.
	 */
	const HEADER = 'X-AICCR-Self-Test';

	/**
	 * Test visits per run. A cache often lets the first one through and serves the second.
	 */
	const VISITS = 2;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp', array( __CLASS__, 'mark_seen' ), 0 );
		add_action( 'admin_post_aiccr_self_test', array( __CLASS__, 'handle' ) );
	}

	/**
	 * On the `wp` hook, where the logger runs: count a test visit that carries this run's token.
	 *
	 * @return void
	 */
	public static function mark_seen() {
		$sent = isset( $_SERVER['HTTP_X_AICCR_SELF_TEST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_AICCR_SELF_TEST'] ) ) : '';
		if ( '' === $sent ) {
			return;
		}
		$token = get_transient( self::TOKEN );
		if ( ! is_string( $token ) || '' === $token || ! hash_equals( $token, $sent ) ) {
			return;
		}
		set_transient( self::SEEN, self::seen() + 1, 5 * MINUTE_IN_SECONDS );
	}

	/**
	 * Test visits that reached the plugin in this run, read fresh (the visits ran in other PHP processes).
	 *
	 * @return int
	 */
	private static function seen() {
		if ( ! wp_using_ext_object_cache() ) {
			wp_cache_delete( '_transient_' . self::SEEN, 'options' );
			wp_cache_delete( 'notoptions', 'options' );
		}
		return (int) get_transient( self::SEEN );
	}

	/**
	 * Run the test and keep the result.
	 *
	 * @return array{result:string,time:int,detail:string} result is reached, cached or failed.
	 */
	public static function run() {
		$token = wp_generate_password( 32, false, false );
		set_transient( self::TOKEN, $token, 5 * MINUTE_IN_SECONDS );
		delete_transient( self::SEEN );

		$result = 'reached';
		$detail = '';
		for ( $i = 0; $i < self::VISITS; $i++ ) {
			$response = wp_remote_get(
				home_url( '/' ),
				array(
					'timeout'     => 10,
					'redirection' => 3,
					'user-agent'  => 'Mozilla/5.0 (compatible; AICCR-SelfTest/' . AICCR_VERSION . ')',
					'headers'     => array( self::HEADER => $token ),
					// Core's own filter for requests to this site, as Site Health's loopback test uses.
					'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook.
				)
			);
			if ( is_wp_error( $response ) ) {
				$result = 'failed';
				$detail = $response->get_error_message();
				break;
			}
			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( $code < 200 || $code >= 300 ) {
				$result = 'failed';
				/* translators: %d: HTTP status code. */
				$detail = sprintf( __( 'HTTP %d', 'ai-crawl-citation-report' ), $code );
				break;
			}
		}

		if ( 'reached' === $result && self::seen() < self::VISITS ) {
			$result = 'cached';
		}
		delete_transient( self::TOKEN );
		delete_transient( self::SEEN );

		$state = array(
			'result' => $result,
			'time'   => time(),
			'detail' => $detail,
		);
		update_option( self::OPTION, $state, false );
		return $state;
	}

	/**
	 * The last result, or null before the first run.
	 *
	 * @return array{result:string,time:int,detail:string}|null
	 */
	public static function last() {
		$state = get_option( self::OPTION );
		if ( ! is_array( $state ) || ! isset( $state['result'], $state['time'] ) ) {
			return null;
		}
		return array(
			'result' => (string) $state['result'],
			'time'   => (int) $state['time'],
			'detail' => isset( $state['detail'] ) ? (string) $state['detail'] : '',
		);
	}

	/**
	 * The report's "Test it now" button.
	 *
	 * @return void
	 */
	public static function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'ai-crawl-citation-report' ) );
		}
		check_admin_referer( 'aiccr_self_test' );
		self::run();
		$days = isset( $_POST['days'] ) ? absint( $_POST['days'] ) : 30;
		wp_safe_redirect( AICCR_Admin::page_url( array( 'days' => $days ) ) . '#aiccr-self-test' );
		exit;
	}
}
