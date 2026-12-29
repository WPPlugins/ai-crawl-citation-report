<?php
/**
 * Report screen.
 *
 * @package AI_Crawl_Citation_Report
 *
 * @var int    $days
 * @var array  $report
 * @var array  $settings
 * @var array  $ranges
 * @var string $notice
 * @var array|null $first  First-run facts when nothing is logged yet (AICCR_Onboarding::first_run), else null.
 * @var bool   $review Whether to ask for a review.
 * @var array|null $self_test The last "Test it now" result (AICCR_Self_Test::last), else null.
 * @var bool   $show_test Whether to show "Check it works now" outside the first-run panel.
 */

defined( 'ABSPATH' ) || exit;

$aiccr_purposes = AICCR_Bots::purposes();
$aiccr_totals   = $report['totals'];
$aiccr_verdicts = array(
	'allow'  => __( 'Allow', 'ai-crawl-citation-report' ),
	'block'  => __( 'Consider blocking', 'ai-crawl-citation-report' ),
	'choice' => __( 'Your call', 'ai-crawl-citation-report' ),
);
$aiccr_ratio    = $aiccr_totals['referrals'] > 0 ? $aiccr_totals['crawls'] / $aiccr_totals['referrals'] : null;
$aiccr_waitlist = AICCR_Admin::waitlist_url();
$aiccr_suggest  = array_diff( AICCR_Report::suggested_blocks( $report ), $settings['robots_block'] );
?>
<div class="wrap aiccr">
	<div class="aiccr-head">
		<h1><?php esc_html_e( 'AI Crawl & Citation Report', 'ai-crawl-citation-report' ); ?></h1>
		<nav class="aiccr-periods" aria-label="<?php esc_attr_e( 'Reporting period', 'ai-crawl-citation-report' ); ?>">
			<?php foreach ( AICCR_Admin::periods() as $aiccr_period ) : ?>
				<a href="<?php echo esc_url( AICCR_Admin::page_url( array( 'days' => $aiccr_period ) ) ); ?>" class="<?php echo $aiccr_period === $days ? 'is-current' : ''; ?>" <?php echo $aiccr_period === $days ? 'aria-current="page"' : ''; ?>>
					<?php
					/* translators: %d: number of days. */
					echo esc_html( sprintf( __( '%d days', 'ai-crawl-citation-report' ), $aiccr_period ) );
					?>
				</a>
			<?php endforeach; ?>
		</nav>
	</div>
	<p class="aiccr-lede"><?php esc_html_e( 'Which AI bots read your site, and which AI engines send people to it. Everything here is logged and kept on this site.', 'ai-crawl-citation-report' ); ?></p>

	<?php if ( 'settings' === $notice ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'ai-crawl-citation-report' ); ?></p></div>
	<?php elseif ( 'suggestions' === $notice ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Suggested robots.txt rules applied.', 'ai-crawl-citation-report' ); ?></p></div>
	<?php elseif ( 'verify' === $notice ) : ?>
		<div class="notice notice-success inline"><p><?php esc_html_e( 'Bot verification is on. The bots logged so far are being checked now.', 'ai-crawl-citation-report' ); ?></p></div>
	<?php endif; ?>

	<?php if ( null !== $first ) : ?>
		<section class="aiccr-first" aria-labelledby="aiccr-first-title">
			<h2 id="aiccr-first-title">
				<?php
				/* translators: %s: time since logging started, e.g. "5 mins". */
				echo esc_html( sprintf( __( 'Logging started %s ago. Nothing to report yet.', 'ai-crawl-citation-report' ), human_time_diff( $first['started'] ) ) );
				?>
			</h2>
			<p><?php esc_html_e( 'The report fills in as AI bots read your pages and people click through to you from AI answers. It can only see what happens from now on, not before the plugin was turned on. On a public site the first AI crawlers usually turn up within a few days.', 'ai-crawl-citation-report' ); ?></p>
			<?php
			// The test is the better answer: once it has run, a WP_CACHE guess no longer needs its own warning.
			$aiccr_cache_note = $first['cache'] && null === $self_test;
			?>
			<?php if ( $first['hidden'] || $aiccr_cache_note ) : ?>
				<ul class="aiccr-first-checks">
					<?php if ( $first['hidden'] ) : ?>
						<li>
							<strong><?php esc_html_e( 'Search engine visibility is off.', 'ai-crawl-citation-report' ); ?></strong>
							<?php esc_html_e( 'WordPress is asking every bot to stay away, so AI bots that follow robots.txt won\'t show up here.', 'ai-crawl-citation-report' ); ?>
							<a href="<?php echo esc_url( admin_url( 'options-reading.php' ) ); ?>"><?php esc_html_e( 'Change it in Settings > Reading', 'ai-crawl-citation-report' ); ?></a>
						</li>
					<?php endif; ?>
					<?php if ( $aiccr_cache_note ) : ?>
						<li>
							<strong><?php esc_html_e( 'This site uses a page cache.', 'ai-crawl-citation-report' ); ?></strong>
							<?php esc_html_e( 'A bot served a cached page never reaches WordPress, so it isn\'t logged. If your cache can skip some user agents, add the AI bots\' names from the table below.', 'ai-crawl-citation-report' ); ?>
						</li>
					<?php endif; ?>
				</ul>
			<?php endif; ?>
			<?php
			$aiccr_test_tag = 'h3';
			include AICCR_DIR . 'includes/views/self-test.php';
			?>
			<p><?php esc_html_e( 'You don\'t have to wait to decide who may read your site:', 'ai-crawl-citation-report' ); ?> <a href="#aiccr-bots"><?php esc_html_e( 'choose AI bots to block in robots.txt', 'ai-crawl-citation-report' ); ?></a></p>
		</section>
	<?php endif; ?>

	<?php if ( ! $settings['verify_bots'] ) : ?>
		<div class="notice notice-info inline aiccr-verify-off">
			<p><strong><?php esc_html_e( 'Bot verification is off, so crawls are logged but not checked.', 'ai-crawl-citation-report' ); ?></strong> <?php esc_html_e( 'Anyone can call themselves GPTBot. Turn it on and the plugin downloads the IP lists the AI companies publish for their bots once a day, to tell the real ones from fakes. Nothing about your site or visitors is sent.', 'ai-crawl-citation-report' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="aiccr_verify_on" />
				<input type="hidden" name="days" value="<?php echo esc_attr( $days ); ?>" />
				<?php wp_nonce_field( 'aiccr_verify_on' ); ?>
				<p><?php submit_button( __( 'Turn on bot verification', 'ai-crawl-citation-report' ), 'primary', 'aiccr_verify_on', false ); ?></p>
			</form>
		</div>
	<?php endif; ?>

	<?php if ( null === $first && $show_test ) : ?>
		<section class="aiccr-first aiccr-first--test">
			<?php
			$aiccr_test_tag = 'h2';
			include AICCR_DIR . 'includes/views/self-test.php';
			?>
		</section>
	<?php endif; ?>

	<?php if ( null === $first ) : ?>
		<div class="aiccr-stats">
			<div class="aiccr-stat">
				<span class="aiccr-stat-label"><?php esc_html_e( 'AI crawl requests', 'ai-crawl-citation-report' ); ?></span>
				<span class="aiccr-stat-value"><?php echo esc_html( number_format_i18n( $aiccr_totals['crawls'] ) ); ?></span>
				<span class="aiccr-stat-note">
					<?php
					/* translators: 1: verified count, 2: claimed count. */
					echo esc_html( sprintf( __( '%1$s verified · %2$s claimed', 'ai-crawl-citation-report' ), number_format_i18n( $aiccr_totals['verified'] ), number_format_i18n( $aiccr_totals['claimed'] ) ) );
					if ( $aiccr_totals['pending'] > 0 ) {
						echo ' · ' . esc_html(
							$settings['verify_bots']
								/* translators: %s: pending count. */
								? sprintf( __( '%s checking', 'ai-crawl-citation-report' ), number_format_i18n( $aiccr_totals['pending'] ) )
								/* translators: %s: count of hits not checked because bot verification is off. */
								: sprintf( __( '%s not checked', 'ai-crawl-citation-report' ), number_format_i18n( $aiccr_totals['pending'] ) )
						);
					}
					?>
				</span>
			</div>
			<div class="aiccr-stat">
				<span class="aiccr-stat-label"><?php esc_html_e( 'Referred visits', 'ai-crawl-citation-report' ); ?></span>
				<span class="aiccr-stat-value"><?php echo esc_html( number_format_i18n( $aiccr_totals['referrals'] ) ); ?></span>
				<span class="aiccr-stat-note">
					<?php
					if ( $report['engines'] ) {
						$aiccr_engine_counts = array();
						foreach ( array_slice( $report['engines'], 0, 3 ) as $aiccr_engine ) {
							$aiccr_engine_counts[] = $aiccr_engine['name'] . ' ' . number_format_i18n( $aiccr_engine['visits'] );
						}
						if ( count( $report['engines'] ) > 3 ) {
							/* translators: %s: number of other engines. */
							$aiccr_engine_counts[] = sprintf( _n( '%s other', '%s others', count( $report['engines'] ) - 3, 'ai-crawl-citation-report' ), number_format_i18n( count( $report['engines'] ) - 3 ) );
						}
						/* translators: %s: engines and their visit counts, e.g. "ChatGPT 3 · Perplexity 1". */
						echo esc_html( sprintf( __( 'People who clicked through from an AI engine: %s', 'ai-crawl-citation-report' ), implode( ' · ', $aiccr_engine_counts ) ) );
					} else {
						esc_html_e( 'People who clicked through from an AI engine. None yet in this period.', 'ai-crawl-citation-report' );
					}
					?>
				</span>
			</div>
			<div class="aiccr-stat">
				<span class="aiccr-stat-label"><?php esc_html_e( 'Crawl requests per referred visit', 'ai-crawl-citation-report' ); ?></span>
				<span class="aiccr-stat-value"><?php echo null === $aiccr_ratio ? '—' : esc_html( number_format_i18n( $aiccr_ratio, $aiccr_ratio < 10 ? 1 : 0 ) ); ?></span>
				<span class="aiccr-stat-note"><?php esc_html_e( 'The first number divided by the second. They are counted separately; no visit is matched to a crawl.', 'ai-crawl-citation-report' ); ?></span>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( $review ) : ?>
		<div class="aiccr-review">
			<p><?php esc_html_e( 'Is this report useful? A short review on WordPress.org helps other site owners find it.', 'ai-crawl-citation-report' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="aiccr_review" />
				<?php wp_nonce_field( 'aiccr_review' ); ?>
				<button type="submit" name="choice" value="review" class="button button-primary" formtarget="_blank"><?php esc_html_e( 'Leave a review', 'ai-crawl-citation-report' ); ?><span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'ai-crawl-citation-report' ); ?></span></button>
				<button type="submit" name="choice" value="no" class="button"><?php esc_html_e( 'Don\'t ask again', 'ai-crawl-citation-report' ); ?></button>
			</form>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="aiccr_save" />
		<input type="hidden" name="days" value="<?php echo esc_attr( $days ); ?>" />
		<?php wp_nonce_field( 'aiccr_save' ); ?>

		<h2 class="aiccr-section"><?php esc_html_e( 'Crawl to referral, per bot', 'ai-crawl-citation-report' ); ?></h2>
		<div class="aiccr-explain">
			<p>
				<?php
				esc_html_e( 'Two separate counts, side by side. Crawl requests are page fetches by that bot. Referred visits are people who clicked through to your site from the same company\'s AI engine.', 'ai-crawl-citation-report' );
				if ( '' !== $report['example'] ) {
					echo ' ';
					/* translators: %s: example comparison, e.g. "ClaudeBot: 6 crawl requests; Claude: 1 referred visit." */
					echo esc_html( sprintf( __( 'From this period: %s', 'ai-crawl-citation-report' ), AICCR_Report::comparison( $report['bots'][ $report['example'] ] ) ) );
				} else {
					echo ' ';
					/* translators: %s: example comparison. */
					echo esc_html( sprintf( __( 'For example: %s', 'ai-crawl-citation-report' ), __( 'ClaudeBot: 6 crawl requests; Claude: 1 referred visit.', 'ai-crawl-citation-report' ) ) );
				}
				?>
			</p>
			<p><?php esc_html_e( 'An engine\'s referred visits are one total, shown on each of its bots. They aren\'t traced back to any particular crawl, and AI answers that mention your site without anyone clicking don\'t show up here. "Claimed" means a request used the bot\'s name but couldn\'t be traced to the company that runs it.', 'ai-crawl-citation-report' ); ?></p>
		</div>

		<table class="widefat aiccr-bots" id="aiccr-bots">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Bot', 'ai-crawl-citation-report' ); ?></th>
					<th scope="col" class="num"><?php esc_html_e( 'Crawl requests', 'ai-crawl-citation-report' ); ?></th>
					<th scope="col" class="num aiccr-visits-col"><?php esc_html_e( 'Referred visits (whole engine)', 'ai-crawl-citation-report' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Suggestion', 'ai-crawl-citation-report' ); ?></th>
					<th scope="col" class="aiccr-block-col"><?php esc_html_e( 'Block in robots.txt', 'ai-crawl-citation-report' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $report['bots'] as $aiccr_bot ) : ?>
					<tr class="<?php echo 0 === $aiccr_bot['total'] ? 'is-quiet' : ''; ?>">
						<td>
							<strong class="aiccr-bot-name"><?php echo esc_html( $aiccr_bot['name'] ); ?></strong>
							<span class="aiccr-meta"><?php echo esc_html( $aiccr_bot['operator'] . ' · ' . $aiccr_purposes[ $aiccr_bot['purpose'] ] ); ?></span>
						</td>
						<td class="num">
							<?php if ( $aiccr_bot['robots_only'] ) : ?>
								<span class="aiccr-meta"><?php esc_html_e( 'robots.txt only', 'ai-crawl-citation-report' ); ?></span>
							<?php else : ?>
								<span class="aiccr-count"><?php echo esc_html( number_format_i18n( $aiccr_bot['total'] ) ); ?></span>
								<?php if ( $aiccr_bot['total'] > 0 ) : ?>
									<span class="aiccr-meta">
										<?php
										if ( ! $aiccr_bot['verifiable'] ) {
											esc_html_e( 'all claimed: no published way to verify', 'ai-crawl-citation-report' );
										} else {
											/* translators: 1: verified, 2: claimed. */
											echo esc_html( sprintf( __( '%1$s verified · %2$s claimed', 'ai-crawl-citation-report' ), number_format_i18n( $aiccr_bot['counts']['verified'] ), number_format_i18n( $aiccr_bot['counts']['claimed'] ) ) );
											if ( $aiccr_bot['counts']['pending'] > 0 ) {
												echo ' · ' . esc_html(
													$settings['verify_bots']
														/* translators: %s: pending count. */
														? sprintf( __( '%s checking', 'ai-crawl-citation-report' ), number_format_i18n( $aiccr_bot['counts']['pending'] ) )
														/* translators: %s: count of hits not checked because bot verification is off. */
														: sprintf( __( '%s not checked', 'ai-crawl-citation-report' ), number_format_i18n( $aiccr_bot['counts']['pending'] ) )
												);
											}
										}
										?>
									</span>
								<?php endif; ?>
							<?php endif; ?>
						</td>
						<td class="num aiccr-visits-col">
							<?php if ( '' === $aiccr_bot['engine'] ) : ?>
								<span class="aiccr-meta"><?php esc_html_e( 'no AI engine', 'ai-crawl-citation-report' ); ?></span>
							<?php else : ?>
								<span class="aiccr-count"><?php echo esc_html( number_format_i18n( $aiccr_bot['visits'] ) ); ?></span>
								<span class="aiccr-meta">
									<?php
									if ( $aiccr_bot['shared_with'] ) {
										// Each bot name stays on one line; hyphenated names otherwise break mid-name in this narrow column.
										$aiccr_shared = array();
										foreach ( $aiccr_bot['shared_with'] as $aiccr_name ) {
											$aiccr_shared[] = '<span class="aiccr-nowrap">' . esc_html( $aiccr_name ) . '</span>';
										}
										/* translators: 1: engine, 2: other bots of the same engine, comma separated. */
										echo wp_kses_post( sprintf( esc_html__( 'all from %1$s, also shown for %2$s', 'ai-crawl-citation-report' ), '<span class="aiccr-nowrap">' . esc_html( $aiccr_bot['engine'] ) . '</span>', implode( ', ', $aiccr_shared ) ) );
									} else {
										/* translators: %s: engine. */
										echo esc_html( sprintf( __( 'all from %s', 'ai-crawl-citation-report' ), $aiccr_bot['engine'] ) );
									}
									?>
								</span>
								<?php if ( null !== $aiccr_bot['ratio'] ) : ?>
									<span class="aiccr-meta">
										<?php
										/* translators: %s: crawl requests per referred visit. */
										echo esc_html( sprintf( __( '%s crawl requests per referred visit', 'ai-crawl-citation-report' ), number_format_i18n( $aiccr_bot['ratio'], $aiccr_bot['ratio'] < 10 ? 1 : 0 ) ) );
										?>
									</span>
								<?php endif; ?>
							<?php endif; ?>
						</td>
						<td class="aiccr-suggestion">
							<span class="aiccr-verdict is-<?php echo esc_attr( $aiccr_bot['suggestion']['verdict'] ); ?>"><?php echo esc_html( $aiccr_verdicts[ $aiccr_bot['suggestion']['verdict'] ] ); ?></span>
							<span class="aiccr-why"><?php echo esc_html( $aiccr_bot['suggestion']['text'] ); ?></span>
						</td>
						<td class="aiccr-block-col">
							<?php if ( ! $aiccr_bot['robots_rule'] ) : ?>
								<span class="aiccr-meta"><?php esc_html_e( 'ignores robots.txt', 'ai-crawl-citation-report' ); ?></span>
							<?php else : ?>
								<label class="aiccr-toggle">
									<input type="checkbox" name="robots_block[]" value="<?php echo esc_attr( $aiccr_bot['key'] ); ?>" <?php checked( $aiccr_bot['blocked'] ); ?> />
									<span class="screen-reader-text">
										<?php
										/* translators: %s: bot name. */
										echo esc_html( sprintf( __( 'Block %s in robots.txt', 'ai-crawl-citation-report' ), $aiccr_bot['name'] ) );
										?>
									</span>
								</label>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<div class="aiccr-actions">
			<?php submit_button( __( 'Save robots.txt rules', 'ai-crawl-citation-report' ), 'primary', 'aiccr_save_rules', false ); ?>
			<?php if ( $aiccr_suggest ) : ?>
				<?php
				submit_button(
					/* translators: %s: number of bots. */
					sprintf( _n( 'Block the %s suggested bot', 'Block the %s suggested bots', count( $aiccr_suggest ), 'ai-crawl-citation-report' ), number_format_i18n( count( $aiccr_suggest ) ) ),
					'secondary',
					'aiccr_apply_suggestions',
					false
				);
				?>
			<?php endif; ?>
			<span class="aiccr-meta"><?php esc_html_e( 'Rules are added to the robots.txt WordPress generates. Well-behaved bots follow them; this plugin never blocks requests itself.', 'ai-crawl-citation-report' ); ?></span>
		</div>
		<?php if ( AICCR_Robots::physical_file_exists() ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'This site has a robots.txt file on disk, which replaces the one WordPress generates, so these rules won\'t show up until you remove it or copy them into it.', 'ai-crawl-citation-report' ); ?></p></div>
		<?php endif; ?>

		<div class="aiccr-columns">
			<div>
				<h2 class="aiccr-section"><?php esc_html_e( 'Top pages by crawl requests', 'ai-crawl-citation-report' ); ?></h2>
				<?php if ( $report['top_crawled'] ) : ?>
					<ol class="aiccr-list">
						<?php foreach ( $report['top_crawled'] as $aiccr_row ) : ?>
							<li><span class="aiccr-list-label"><?php echo wp_kses_post( AICCR_Admin::path_label( $aiccr_row ) ); ?></span><span class="aiccr-list-count"><?php echo esc_html( number_format_i18n( $aiccr_row['hits'] ) ); ?></span></li>
						<?php endforeach; ?>
					</ol>
				<?php else : ?>
					<p class="aiccr-empty"><?php esc_html_e( 'No AI crawl requests logged in this period yet.', 'ai-crawl-citation-report' ); ?></p>
				<?php endif; ?>
			</div>
			<div>
				<h2 class="aiccr-section"><?php esc_html_e( 'Top pages by referred visits', 'ai-crawl-citation-report' ); ?></h2>
				<?php if ( $report['top_cited'] ) : ?>
					<ol class="aiccr-list">
						<?php foreach ( $report['top_cited'] as $aiccr_row ) : ?>
							<li><span class="aiccr-list-label"><?php echo wp_kses_post( AICCR_Admin::path_label( $aiccr_row ) ); ?></span><span class="aiccr-list-count"><?php echo esc_html( number_format_i18n( $aiccr_row['hits'] ) ); ?></span></li>
						<?php endforeach; ?>
					</ol>
				<?php else : ?>
					<p class="aiccr-empty"><?php esc_html_e( 'No referred visits from AI engines in this period yet.', 'ai-crawl-citation-report' ); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<p class="description"><?php esc_html_e( 'Crawl requests here are verified or not yet checked; claimed ones are left out. Referred visits are people who landed on the page from an AI engine; a page an AI answer cites without anyone clicking through won\'t appear.', 'ai-crawl-citation-report' ); ?></p>

		<h2 class="aiccr-section"><?php esc_html_e( 'Settings', 'ai-crawl-citation-report' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="aiccr-rsl"><?php esc_html_e( 'License file (RSL)', 'ai-crawl-citation-report' ); ?></label></th>
				<td>
					<select id="aiccr-rsl" name="rsl_mode">
						<?php foreach ( AICCR_Settings::rsl_modes() as $aiccr_mode => $aiccr_label ) : ?>
							<option value="<?php echo esc_attr( $aiccr_mode ); ?>" <?php selected( $settings['rsl_mode'], $aiccr_mode ); ?>><?php echo esc_html( $aiccr_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description">
						<?php
						printf(
							/* translators: %s: license.xml URL. */
							esc_html__( 'Publishes your terms for AI use at %s and points to it from robots.txt, using the Really Simple Licensing standard.', 'ai-crawl-citation-report' ),
							'<code>' . esc_html( AICCR_Rsl::url() ) . '</code>'
						);
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="aiccr-retention"><?php esc_html_e( 'Keep data for', 'ai-crawl-citation-report' ); ?></label></th>
				<td>
					<input id="aiccr-retention" name="retention_days" type="number" min="7" max="730" class="small-text" value="<?php echo esc_attr( $settings['retention_days'] ); ?>" /> <?php esc_html_e( 'days', 'ai-crawl-citation-report' ); ?>
					<p class="description"><?php esc_html_e( 'Older rows are deleted once a day.', 'ai-crawl-citation-report' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Bot verification', 'ai-crawl-citation-report' ); ?></th>
				<td>
					<label for="aiccr-verify"><input id="aiccr-verify" name="verify_bots" type="checkbox" value="1" aria-describedby="aiccr-verify-note" <?php checked( $settings['verify_bots'] ); ?> /> <?php esc_html_e( 'Check bots against their operators\' published IP lists', 'ai-crawl-citation-report' ); ?></label>
					<p class="description" id="aiccr-verify-note">
						<?php
						if ( ! $settings['verify_bots'] ) {
							esc_html_e( 'Off: crawls are logged but not checked, and the plugin makes no requests to other sites.', 'ai-crawl-citation-report' );
							echo ' ';
						} elseif ( ! empty( $ranges['fetched_at'] ) ) {
							/* translators: %s: time ago. */
							echo esc_html( sprintf( __( 'Published IP ranges last refreshed %s ago.', 'ai-crawl-citation-report' ), human_time_diff( (int) $ranges['fetched_at'] ) ) ) . ' ';
						} else {
							esc_html_e( 'Published IP ranges haven\'t been fetched yet; that happens shortly.', 'ai-crawl-citation-report' );
							echo ' ';
						}
						esc_html_e( 'When on, once a day the plugin downloads the IP lists that OpenAI, Anthropic, Perplexity, Google, Apple, Amazon, Common Crawl, Mistral and DuckDuckGo publish for their bots, and looks up Applebot, Amazonbot and CCBot addresses in DNS. Those are the only requests it makes to other sites; nothing about your site or visitors is sent anywhere.', 'ai-crawl-citation-report' );
						?>
					</p>
				</td>
			</tr>
		</table>
		<?php submit_button( __( 'Save settings', 'ai-crawl-citation-report' ), 'primary', 'aiccr_save_settings' ); ?>
	</form>

	<div class="aiccr-upsell">
		<div>
			<h2><?php esc_html_e( 'Want this explained every week?', 'ai-crawl-citation-report' ); ?></h2>
			<p><?php esc_html_e( 'A paid tier is coming with specific recommendations for your site and a weekly email digest of what AI read and what it sent back.', 'ai-crawl-citation-report' ); ?></p>
		</div>
		<?php if ( '' !== $aiccr_waitlist ) : ?>
			<a class="button button-primary aiccr-upsell-button" href="<?php echo esc_url( $aiccr_waitlist ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Join the waitlist', 'ai-crawl-citation-report' ); ?></a>
		<?php else : ?>
			<span class="aiccr-upsell-soon"><?php esc_html_e( 'Waitlist opening soon', 'ai-crawl-citation-report' ); ?></span>
		<?php endif; ?>
	</div>
</div>
