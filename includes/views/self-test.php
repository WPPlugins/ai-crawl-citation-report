<?php
/**
 * "Check it works now": the self-test's button and its last result. Shown in the first-run panel, and on its own
 * while a page cache is suspected or was found.
 *
 * @package AI_Crawl_Citation_Report
 *
 * @var int        $days
 * @var array|null $self_test The last result (AICCR_Self_Test::last), else null.
 * @var string     $aiccr_test_tag h3 inside the first-run panel, h2 on its own.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="aiccr-self-test" id="aiccr-self-test">
	<<?php echo tag_escape( $aiccr_test_tag ); ?> class="aiccr-self-test-title"><?php esc_html_e( 'Check it works now', 'ai-crawl-citation-report' ); ?></<?php echo tag_escape( $aiccr_test_tag ); ?>>
	<?php if ( null === $self_test ) : ?>
		<p><?php esc_html_e( 'See whether an AI bot\'s visit would reach the plugin. Your server loads your own home page twice, the way a bot would. Nothing is sent anywhere else, and the test isn\'t logged as a crawl.', 'ai-crawl-citation-report' ); ?></p>
	<?php elseif ( 'reached' === $self_test['result'] ) : ?>
		<p class="aiccr-test-result is-ok" role="status">
			<strong><?php esc_html_e( 'Working.', 'ai-crawl-citation-report' ); ?></strong>
			<?php
			/* translators: %s: time since the test ran, e.g. "2 mins". */
			echo esc_html( sprintf( __( 'Both test visits to your home page reached the plugin %s ago. AI bots will be logged the same way when they come.', 'ai-crawl-citation-report' ), human_time_diff( $self_test['time'] ) ) );
			?>
		</p>
	<?php elseif ( 'cached' === $self_test['result'] ) : ?>
		<p class="aiccr-test-result is-warn" role="status">
			<strong><?php esc_html_e( 'A page cache answered instead of WordPress.', 'ai-crawl-citation-report' ); ?></strong>
			<?php esc_html_e( 'A test visit to your home page never reached the plugin, so AI bots that get cached pages won\'t be logged and this report will stay low or empty. In your cache plugin or your host\'s cache settings, skip caching for the AI bots\' user agents (their names are in the table below), then test again.', 'ai-crawl-citation-report' ); ?>
		</p>
	<?php else : ?>
		<p class="aiccr-test-result is-warn" role="status">
			<strong><?php esc_html_e( 'The test couldn\'t load your home page from your server.', 'ai-crawl-citation-report' ); ?></strong>
			<?php
			/* translators: %s: the error, e.g. "HTTP 503" or "cURL error 28: Operation timed out". */
			echo esc_html( sprintf( __( 'The error was: %s. Some hosts stop a site from loading itself, so this can\'t tell either way. The report still logs real visits. Tools > Site Health checks the same thing as its loopback test.', 'ai-crawl-citation-report' ), '' !== $self_test['detail'] ? $self_test['detail'] : __( 'unknown', 'ai-crawl-citation-report' ) ) );
			?>
		</p>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="aiccr_self_test" />
		<input type="hidden" name="days" value="<?php echo esc_attr( $days ); ?>" />
		<?php wp_nonce_field( 'aiccr_self_test' ); ?>
		<p><?php submit_button( null === $self_test ? __( 'Test it now', 'ai-crawl-citation-report' ) : __( 'Test again', 'ai-crawl-citation-report' ), 'secondary', 'aiccr_self_test', false ); ?></p>
	</form>
</div>
