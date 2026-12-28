<?php
/**
 * Builds the numbers for the admin screen.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * Report data.
 */
class AICCR_Report {

	/**
	 * Build the report for the last N days.
	 *
	 * @param int $days Days.
	 * @return array
	 */
	public static function build( $days ) {
		$since = gmdate( 'Y-m-d H:i:s', time() - ( (int) $days * DAY_IN_SECONDS ) );

		return self::assemble(
			AICCR_Store::crawl_counts( $since ),
			AICCR_Store::referral_counts( $since ),
			AICCR_Store::top_paths( 'crawl', $since ),
			AICCR_Store::top_paths( 'referral', $since ),
			AICCR_Settings::get()
		);
	}

	/**
	 * Assemble report data from raw counts (pure; tested directly).
	 *
	 * @param array $crawls    Crawl counts per bot.
	 * @param array $referrals Visits per engine.
	 * @param array $crawled   Top crawled paths.
	 * @param array $cited     Top referred paths.
	 * @param array $settings  Settings.
	 * @return array
	 */
	public static function assemble( array $crawls, array $referrals, array $crawled, array $cited, array $settings ) {
		$bots    = AICCR_Bots::all();
		$empty   = array(
			'verified' => 0,
			'claimed'  => 0,
			'pending'  => 0,
		);
		$rows    = array();
		$totals  = array(
			'crawls'    => 0,
			'verified'  => 0,
			'claimed'   => 0,
			'pending'   => 0,
			'referrals' => array_sum( $referrals ),
		);
		$search  = array();
		$opt_out = array();
		foreach ( $bots as $key => $bot ) {
			if ( 'search' === $bot['purpose'] && ! isset( $search[ $bot['operator'] ] ) ) {
				$search[ $bot['operator'] ] = $key;
			}
			if ( $bot['robots_only'] && ! isset( $opt_out[ $bot['operator'] ] ) ) {
				$opt_out[ $bot['operator'] ] = $key;
			}
		}

		foreach ( $bots as $key => $bot ) {
			$counts   = isset( $crawls[ $key ] ) ? array_merge( $empty, $crawls[ $key ] ) : $empty;
			$total    = $counts['verified'] + $counts['claimed'] + $counts['pending'];
			$operator = AICCR_Bots::operator( $bot );
			$engine   = $operator['engine'];
			$visits   = '' !== $engine && isset( $referrals[ $engine ] ) ? (int) $referrals[ $engine ] : 0;
			$engine_n = '' !== $engine ? AICCR_Engines::name( $engine ) : '';

			$rows[ $key ] = array(
				'key'         => $key,
				'name'        => $bot['name'],
				'operator'    => $operator['name'],
				'purpose'     => $bot['purpose'],
				'robots_only' => (bool) $bot['robots_only'],
				'robots_rule' => empty( $bot['ignores_robots'] ),
				'verifiable'  => ! empty( $bot['verify'] ),
				'counts'      => $counts,
				'total'       => $total,
				'engine'      => $engine_n,
				'visits'      => $visits,
				// No ratio without crawls of its own: "0.0 per visit" would read as if this bot earned the engine's visits.
				'ratio'       => $visits > 0 && $total > 0 ? $total / $visits : null,
				'blocked'     => in_array( $key, $settings['robots_block'], true ),
				'suggestion'  => AICCR_Suggestions::for_bot(
					$bot,
					$counts,
					$visits,
					$engine_n,
					isset( $search[ $bot['operator'] ] ) ? $search[ $bot['operator'] ] : '',
					$operator['name'],
					isset( $opt_out[ $bot['operator'] ] ) ? $opt_out[ $bot['operator'] ] : ''
				),
			);

			$totals['crawls']   += $total;
			$totals['verified'] += $counts['verified'];
			$totals['claimed']  += $counts['claimed'];
			$totals['pending']  += $counts['pending'];
		}

		// Bots with activity first, busiest first; quiet ones keep registry order.
		$order = array_flip( array_keys( $rows ) );
		uasort(
			$rows,
			function ( $a, $b ) use ( $order ) {
				if ( $a['total'] !== $b['total'] ) {
					return $b['total'] - $a['total'];
				}
				return $order[ $a['key'] ] - $order[ $b['key'] ];
			}
		);

		// An engine's referred visits are one number shown on each of its bots; list the others so that's visible.
		$by_engine = array();
		foreach ( $rows as $row ) {
			if ( '' !== $row['engine'] && ! $row['robots_only'] ) {
				$by_engine[ $row['engine'] ][] = $row['name'];
			}
		}
		$example = '';
		foreach ( $rows as $key => $row ) {
			$siblings = isset( $by_engine[ $row['engine'] ] ) ? $by_engine[ $row['engine'] ] : array();

			$rows[ $key ]['shared_with'] = array_values( array_diff( $siblings, array( $row['name'] ) ) );

			// The busiest bot whose engine sent visits, else the busiest with an engine at all.
			if ( '' !== $row['engine'] && $row['total'] > 0 && ( '' === $example || ( 0 === $rows[ $example ]['visits'] && $row['visits'] > 0 ) ) ) {
				$example = $key;
			}
		}

		$engines = array();
		foreach ( $referrals as $engine => $count ) {
			$engines[] = array(
				'name'   => AICCR_Engines::name( $engine ),
				'visits' => (int) $count,
			);
		}
		usort(
			$engines,
			function ( $a, $b ) {
				return $b['visits'] - $a['visits'];
			}
		);

		return array(
			'bots'        => $rows,
			'totals'      => $totals,
			'engines'     => $engines,
			'example'     => $example,
			'top_crawled' => $crawled,
			'top_cited'   => $cited,
		);
	}

	/**
	 * One bot's two counts side by side, e.g. "ClaudeBot: 6 crawl requests; Claude: 1 referred visit."
	 *
	 * @param array $row Bot row from assemble().
	 * @return string
	 */
	public static function comparison( array $row ) {
		/* translators: 1: bot name, 2: number of crawl requests. */
		$crawls = sprintf( _n( '%1$s: %2$s crawl request', '%1$s: %2$s crawl requests', $row['total'], 'ai-crawl-citation-report' ), $row['name'], number_format_i18n( $row['total'] ) );

		if ( '' === $row['engine'] ) {
			/* translators: 1: "Bot: N crawl requests", 2: operator name. */
			return sprintf( __( '%1$s; %2$s runs no AI engine that sends referred visits.', 'ai-crawl-citation-report' ), $crawls, $row['operator'] );
		}

		/* translators: 1: "Bot: N crawl requests", 2: engine name, 3: number of referred visits. */
		return sprintf( _n( '%1$s; %2$s: %3$s referred visit.', '%1$s; %2$s: %3$s referred visits.', $row['visits'], 'ai-crawl-citation-report' ), $crawls, $row['engine'], number_format_i18n( $row['visits'] ) );
	}

	/**
	 * Bot keys the report suggests blocking.
	 *
	 * @param array $report Report from build().
	 * @return string[]
	 */
	public static function suggested_blocks( array $report ) {
		$keys = array();
		foreach ( $report['bots'] as $key => $row ) {
			if ( 'block' === $row['suggestion']['verdict'] ) {
				$keys[] = $key;
			}
		}
		return $keys;
	}
}
