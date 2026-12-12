<?php
/**
 * The admin screen.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tools → AI Crawl Report.
 */
class AICCR_Admin {

	const SLUG = 'ai-crawl-report';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_aiccr_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_aiccr_verify_on', array( __CLASS__, 'verify_on' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( AICCR_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Add the page under Tools.
	 *
	 * @return void
	 */
	public static function menu() {
		add_management_page(
			__( 'AI Crawl & Citation Report', 'ai-crawl-citation-report' ),
			__( 'AI Crawl Report', 'ai-crawl-citation-report' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * "Report" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Report', 'ai-crawl-citation-report' ) . '</a>' );
		return $links;
	}

	/**
	 * Styles, on our page only.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function assets( $hook ) {
		if ( 'tools_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'aiccr-admin', plugins_url( 'assets/admin.css', AICCR_FILE ), array(), AICCR_VERSION );
	}

	/**
	 * Page URL.
	 *
	 * @param array $args Extra query args.
	 * @return string
	 */
	public static function page_url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'tools.php' ) );
	}

	/**
	 * Reporting periods that fit inside the retention window (the shortest always shows).
	 *
	 * @return int[]
	 */
	public static function periods() {
		$retention = AICCR_Settings::get()['retention_days'];
		$periods   = array();
		foreach ( array( 7, 30, 90 ) as $days ) {
			if ( empty( $periods ) || $days <= $retention ) {
				$periods[] = $days;
			}
		}
		return $periods;
	}

	/**
	 * A requested period, or the longest one that fits the retention window if it is longer or unknown.
	 *
	 * @param int $days Requested days.
	 * @return int
	 */
	public static function clamp_days( $days ) {
		$periods = self::periods();
		if ( in_array( $days, $periods, true ) ) {
			return $days;
		}
		return $days > max( $periods ) || ! in_array( 30, $periods, true ) ? max( $periods ) : 30;
	}

	/**
	 * Selected period, capped at the retention window.
	 *
	 * @return int
	 */
	public static function current_days() {
		$days = isset( $_GET['days'] ) ? absint( $_GET['days'] ) : 30; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- view filter.
		return self::clamp_days( $days );
	}

	/**
	 * Waitlist URL for the paid tier, tagged so sign-ups from the plugin can be told apart, and credited to
	 * where the site got the plugin when that is known (utm_source=wordpress.org&utm_medium=plugin-directory).
	 * A zip from aicrawlreport.com adds its download ID (aiccr_dl), so the site credits the sign-up to the visit
	 * the zip was downloaded from.
	 *
	 * @return string
	 */
	public static function waitlist_url() {
		$url = add_query_arg(
			array_merge(
				array(
					'utm_source' => 'plugin',
					'utm_medium' => 'wp-admin',
				),
				AICCR_Install_Source::utm_params(),
				array( 'utm_campaign' => 'waitlist' ),
				array_filter( array( 'aiccr_dl' => AICCR_Install_Source::download_id() ) )
			),
			'https://aicrawlreport.com/waitlist'
		);

		/**
		 * Filters the paid-tier waitlist URL. Empty hides the button.
		 *
		 * @param string $url URL.
		 */
		return (string) apply_filters( 'aiccr_waitlist_url', $url );
	}

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$days     = self::current_days();
		$report   = AICCR_Report::build( $days );
		$settings = AICCR_Settings::get();
		$ranges   = AICCR_Ip_Ranges::cached();
		$notice   = isset( $_GET['aiccr_saved'] ) ? sanitize_key( $_GET['aiccr_saved'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.

		include AICCR_DIR . 'includes/views/report.php';
	}

	/**
	 * Save settings (and the one-click "apply suggestions").
	 *
	 * @return void
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'ai-crawl-citation-report' ) );
		}
		check_admin_referer( 'aiccr_save' );

		$block = isset( $_POST['robots_block'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['robots_block'] ) ) : array();
		$saved = 'settings';

		if ( isset( $_POST['aiccr_apply_suggestions'] ) ) {
			$days   = isset( $_POST['days'] ) ? absint( $_POST['days'] ) : 30;
			$report = AICCR_Report::build( self::clamp_days( $days ) );
			// The form's own boxes, ticked or not, plus the suggestions (the saved list would undo any change made in the form).
			$block = array_merge( $block, AICCR_Report::suggested_blocks( $report ) );
			$saved = 'suggestions';
		}

		$was_verifying = AICCR_Settings::verifying();
		AICCR_Settings::save(
			array(
				'retention_days' => isset( $_POST['retention_days'] ) ? absint( $_POST['retention_days'] ) : 90,
				'robots_block'   => $block,
				'rsl_mode'       => isset( $_POST['rsl_mode'] ) ? sanitize_key( $_POST['rsl_mode'] ) : 'off',
				'verify_bots'    => ! empty( $_POST['verify_bots'] ),
			)
		);
		if ( ! $was_verifying && AICCR_Settings::verifying() ) {
			AICCR_Cron::queue_verify_now();
		}

		$days = isset( $_POST['days'] ) ? absint( $_POST['days'] ) : 30;
		wp_safe_redirect(
			self::page_url(
				array(
					'days'        => $days,
					'aiccr_saved' => $saved,
				)
			)
		);
		exit;
	}

	/**
	 * The report's "Turn on bot verification" button: turns it on, keeps every other setting, and checks the hits
	 * logged so far in the background.
	 *
	 * @return void
	 */
	public static function verify_on() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'ai-crawl-citation-report' ) );
		}
		check_admin_referer( 'aiccr_verify_on' );

		AICCR_Settings::save( array_merge( AICCR_Settings::get(), array( 'verify_bots' => true ) ) );
		AICCR_Cron::queue_verify_now();

		$days = isset( $_POST['days'] ) ? absint( $_POST['days'] ) : 30;
		wp_safe_redirect(
			self::page_url(
				array(
					'days'        => $days,
					'aiccr_saved' => 'verify',
				)
			)
		);
		exit;
	}

	/**
	 * Show a path as a post title link when it maps to a post.
	 *
	 * @param array $row Row with path and post_id.
	 * @return string HTML.
	 */
	public static function path_label( array $row ) {
		if ( $row['post_id'] > 0 ) {
			$title = get_the_title( $row['post_id'] );
			if ( '' !== $title ) {
				return '<a href="' . esc_url( self::path_url( $row['path'] ) ) . '">' . esc_html( $title ) . '</a> <code>' . esc_html( $row['path'] ) . '</code>';
			}
		}
		if ( self::path_url( $row['path'] ) === home_url( '/' ) ) {
			return '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home page', 'ai-crawl-citation-report' ) . '</a> <code>/</code>';
		}
		return '<code>' . esc_html( $row['path'] ) . '</code>';
	}

	/**
	 * URL for a logged path. Paths are the full request path, so on a site whose home URL has a path
	 * (https://example.com/blog) they already start with it and must not get it twice.
	 *
	 * @param string $path Logged request path, like "/blog/guide/".
	 * @return string
	 */
	public static function path_url( $path ) {
		$home_path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$home_path = is_string( $home_path ) ? $home_path : '/';
		if ( rtrim( $path, '/' ) === rtrim( $home_path, '/' ) ) {
			return home_url( '/' );
		}
		if ( '/' !== $home_path && 0 === strpos( $path, $home_path ) ) {
			$path = substr( $path, strlen( $home_path ) - 1 );
		}
		return home_url( $path );
	}
}
