<?php
/**
 * Decides whether a request is an AI crawl, an AI referral, or neither.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pure request classification, no WordPress state.
 */
class AICCR_Classifier {

	/**
	 * Classify a request.
	 *
	 * @param string $user_agent User-agent header.
	 * @param string $referer    Referer header.
	 * @param string $utm_source utm_source query value.
	 * @return array{kind:string,agent:string}|null
	 */
	public static function classify( $user_agent, $referer, $utm_source ) {
		$bot = AICCR_Bots::match( (string) $user_agent );
		if ( null !== $bot ) {
			return array(
				'kind'  => 'crawl',
				'agent' => $bot,
			);
		}

		$engine = AICCR_Engines::match( (string) $referer, (string) $utm_source );
		if ( null !== $engine ) {
			return array(
				'kind'  => 'referral',
				'agent' => $engine,
			);
		}

		return null;
	}
}
