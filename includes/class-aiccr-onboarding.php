<?php
/**
 * First run: the activation notice, the empty report's "what happens next", and the review prompt.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * Onboarding.
 */
class AICCR_Onboarding {

	const OPTION = 'aiccr_onboarding';

	const NOTICE_TRANSIENT = 'aiccr_just_activated';

	const REVIEW_META = 'aiccr_review';

	const REVIEW_URL = 'https://wordpress.org/support/plugin/ai-crawl-citation-report/reviews/#new-post';

	/**
	 * Days after logging starts before the review prompt can show.
	 */
	const REVIEW_AFTER_DAYS = 3;

	/**
	 * Hits in the period on screen before the review prompt can show.
	 */
	const REVIEW_AFTER_HITS = 10;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_notices', array( __CLASS__, 'activation_notice' ) );
		add_action( 'admin_post_aiccr_review', array( __CLASS__, 'review_choice' ) );
	}

	/**
	 * On activation: note when logging started (first activation wins) and queue the one-time notice.
	 *
	 * @return void
	 */
	public static function activated() {
		self::started();
		set_transient( self::NOTICE_TRANSIENT, 1, 10 * MINUTE_IN_SECONDS );
	}

	/**
	 * When logging started on this site. Sites that had the plugin before this was kept (or were network
	 * activated, which skips the hook on other sites) start counting the first time they ask.
	 *
	 * @return int Unix time.
	 */
	public static function started() {
		$state = get_option( self::OPTION );
		if ( is_array( $state ) && ! empty( $state['started'] ) ) {
			return (int) $state['started'];
		}
		$now = time();
		update_option( self::OPTION, array( 'started' => $now ), false );
		return $now;
	}

	/**
	 * The notice on the Plugins screen right after activation, shown once: where the report is and what it does.
	 *
	 * @return void
	 */
	public static function activation_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'manage_options' ) || ! get_transient( self::NOTICE_TRANSIENT ) ) {
			return;
		}
		delete_transient( self::NOTICE_TRANSIENT );
		?>
		<div class="notice notice-success is-dismissible">
			<p>
				<strong><?php esc_html_e( 'AI Crawl & Citation Report is logging now.', 'ai-crawl-citation-report' ); ?></strong>
				<?php esc_html_e( 'From here on it notes each AI bot that reads your site and each visit an AI engine sends. Your report is under Tools > AI Crawl Report.', 'ai-crawl-citation-report' ); ?>
			</p>
			<p><a class="button button-primary" href="<?php echo esc_url( AICCR_Admin::page_url() ); ?>"><?php esc_html_e( 'Open the report', 'ai-crawl-citation-report' ); ?></a></p>
		</div>
		<?php
	}

	/**
	 * What the empty report says instead of three zeros: since when, what to expect, and what can stop bots showing.
	 *
	 * @return array{started:int,cache:bool,hidden:bool}
	 */
	public static function first_run() {
		return array(
			'started' => self::started(),
			'cache'   => defined( 'WP_CACHE' ) && WP_CACHE,
			'hidden'  => '0' === (string) get_option( 'blog_public' ),
		);
	}

	/**
	 * Whether to ask this user for a review: logging has run a few days, the period on screen has real numbers,
	 * and they haven't answered yet.
	 *
	 * @param array $report  The report on screen.
	 * @param int   $user_id User.
	 * @return bool
	 */
	public static function wants_review( array $report, $user_id ) {
		if ( '' !== (string) get_user_meta( $user_id, self::REVIEW_META, true ) ) {
			return false;
		}
		if ( time() - self::started() < self::REVIEW_AFTER_DAYS * DAY_IN_SECONDS ) {
			return false;
		}
		return $report['totals']['crawls'] + $report['totals']['referrals'] >= self::REVIEW_AFTER_HITS;
	}

	/**
	 * Save a review answer.
	 *
	 * @param string $choice  "review" (going to leave one) or "no" (don't ask again).
	 * @param int    $user_id User.
	 * @return string Where to send them next.
	 */
	public static function save_choice( $choice, $user_id ) {
		$choice = 'review' === $choice ? 'review' : 'no';
		update_user_meta( $user_id, self::REVIEW_META, $choice );
		return 'review' === $choice ? self::REVIEW_URL : AICCR_Admin::page_url();
	}

	/**
	 * The review prompt's buttons.
	 *
	 * @return void
	 */
	public static function review_choice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'ai-crawl-citation-report' ) );
		}
		check_admin_referer( 'aiccr_review' );
		$choice = isset( $_POST['choice'] ) ? sanitize_key( wp_unslash( $_POST['choice'] ) ) : 'no';
		$url    = self::save_choice( $choice, get_current_user_id() );
		if ( self::REVIEW_URL === $url ) {
			wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- a fixed wordpress.org address.
		} else {
			wp_safe_redirect( $url );
		}
		exit;
	}
}
