<?php
/**
 * Plain-English block / allow suggestions.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turns a bot's numbers into a suggestion.
 */
class AICCR_Suggestions {

	/**
	 * Suggestion for one bot.
	 *
	 * @param array  $bot        Bot entry (with name, purpose, verify, robots_only).
	 * @param array  $counts     Crawl counts: verified, claimed, pending.
	 * @param int    $visits     Visits from the operator's AI engine in the same period.
	 * @param string $engine     Engine display name, '' when the operator runs none.
	 * @param string $search_bot The operator's AI search crawler name, '' if none.
	 * @param string $operator   Operator display name.
	 * @param string $opt_out    The operator's robots.txt-only training token (like Applebot-Extended), '' if none.
	 * @return array{verdict:string,text:string} verdict is allow, block or choice; text explains it without repeating the verdict.
	 */
	public static function for_bot( array $bot, array $counts, $visits, $engine, $search_bot, $operator, $opt_out = '' ) {
		$visits = (int) $visits;
		$total  = (int) $counts['verified'] + (int) $counts['claimed'] + (int) $counts['pending'];

		if ( ! empty( $bot['robots_only'] ) ) {
			return array(
				'verdict' => 'choice',
				/* translators: %s: operator name. */
				'text'    => sprintf( __( "This is a robots.txt switch, not a crawler, so it never shows in the log: %s's normal crawler fetches your pages and this token decides whether they may be used for AI training. Blocking it doesn't affect your search listings.", 'ai-crawl-citation-report' ), $operator ),
			);
		}

		if ( 'user' === $bot['purpose'] ) {
			$who = '' !== $engine ? $engine : $operator;
			if ( ! empty( $bot['ignores_robots'] ) ) {
				/* translators: 1: engine or operator name, 2: operator name. */
				$text = sprintf( __( 'It only fetches a page when someone asks %1$s to, and %2$s says it generally ignores robots.txt, so a rule there wouldn\'t stop it.', 'ai-crawl-citation-report' ), $who, $operator );
			} else {
				/* translators: %s: engine or operator name. */
				$text = sprintf( __( 'It only fetches a page when someone asks %s about it, so blocking it takes you out of those answers.', 'ai-crawl-citation-report' ), $who );
			}
			return array(
				'verdict' => 'allow',
				'text'    => $text . self::visits_sentence( $visits, $engine ) . self::impostor_sentence( $bot, $counts, $total ),
			);
		}

		if ( 'search' === $bot['purpose'] ) {
			if ( '' === $engine && '' !== $opt_out ) {
				/* translators: 1: operator name, 2: robots.txt training token. */
				$text = sprintf( __( "It feeds %1\$s's search and assistant answers but doesn't send visits this plugin can see. Blocking it takes you out of those answers; to keep your pages out of %1\$s's AI training only, block %2\$s instead.", 'ai-crawl-citation-report' ), $operator, $opt_out );
			} elseif ( '' === $engine ) {
				/* translators: %s: operator name. */
				$text = sprintf( __( "It feeds %s's assistant answers but doesn't send visits this plugin can see. Block it only if you'd rather stay out of them.", 'ai-crawl-citation-report' ), $operator );
			} elseif ( $visits > 0 ) {
				/* translators: %s: engine name. */
				$text = sprintf( __( 'This is how %s finds pages to cite.', 'ai-crawl-citation-report' ), $engine ) . self::visits_sentence( $visits, $engine );
			} else {
				/* translators: %s: engine name. */
				$text = sprintf( __( 'This is how %1$s finds pages to cite, though %1$s has sent no referred visits yet in this period.', 'ai-crawl-citation-report' ), $engine );
			}
			return array(
				'verdict' => 'allow',
				'text'    => $text . self::impostor_sentence( $bot, $counts, $total ),
			);
		}

		// Training crawlers.
		if ( 0 === $total ) {
			return array(
				'verdict' => 'choice',
				'text'    => __( 'It collects pages for AI training and made no crawl requests in this period.', 'ai-crawl-citation-report' ),
			);
		}

		if ( '' === $engine ) {
			return array(
				'verdict' => 'block',
				/* translators: %s: number of crawl requests. */
				'text'    => sprintf( _n( '%s crawl request for AI training, and nothing it feeds sends referred visits.', '%s crawl requests for AI training, and nothing it feeds sends referred visits.', $total, 'ai-crawl-citation-report' ), number_format_i18n( $total ) ) . self::impostor_sentence( $bot, $counts, $total ),
			);
		}

		if ( '' !== $search_bot ) {
			/* translators: 1: engine name, 2: search crawler name. */
			$text = sprintf( __( 'It collects pages for training and sends no visitors itself. %1$s finds pages to cite through %2$s, so blocking this one won\'t take you out of %1$s answers.', 'ai-crawl-citation-report' ), $engine, $search_bot );
		} else {
			/* translators: %s: engine name. */
			$text = sprintf( __( 'It collects pages for training and sends no visitors itself; blocking it may make %s less likely to know your content.', 'ai-crawl-citation-report' ), $engine );
		}

		return array(
			'verdict' => 'choice',
			'text'    => $text . self::impostor_sentence( $bot, $counts, $total ),
		);
	}

	/**
	 * " ChatGPT sent you 12 referred visits in this period, counted for all its bots together."
	 *
	 * @param int    $visits Visits.
	 * @param string $engine Engine name.
	 * @return string
	 */
	private static function visits_sentence( $visits, $engine ) {
		if ( $visits <= 0 || '' === $engine ) {
			return '';
		}
		/* translators: 1: engine name, 2: number of visits. */
		return ' ' . sprintf( _n( '%1$s sent you %2$s referred visit in this period, counted for all its bots together.', '%1$s sent you %2$s referred visits in this period, counted for all its bots together.', $visits, 'ai-crawl-citation-report' ), $engine, number_format_i18n( $visits ) );
	}

	/**
	 * Warn when most hits from a verifiable bot failed verification.
	 *
	 * @param array $bot    Bot.
	 * @param array $counts Counts.
	 * @param int   $total  Total hits.
	 * @return string
	 */
	private static function impostor_sentence( array $bot, array $counts, $total ) {
		if ( empty( $bot['verify'] ) || $total < 5 || (int) $counts['claimed'] * 2 <= $total ) {
			return '';
		}
		return ' ' . __( "Most of these hits failed verification, so they're likely other bots using its name; robots.txt won't stop those.", 'ai-crawl-citation-report' );
	}
}
