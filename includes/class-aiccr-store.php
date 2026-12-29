<?php
/**
 * The hits table.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes the custom table. All times are UTC.
 */
class AICCR_Store {

	const DB_VERSION        = '1';
	const DB_VERSION_OPTION = 'aiccr_db_version';

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'aiccr_hits';
	}

	/**
	 * Create or upgrade the table.
	 *
	 * @return void
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				created_at datetime NOT NULL,
				kind varchar(10) NOT NULL,
				agent varchar(64) NOT NULL,
				verified tinyint(1) unsigned NOT NULL DEFAULT 0,
				post_id bigint(20) unsigned NOT NULL DEFAULT 0,
				path varchar(191) NOT NULL DEFAULT '',
				ip varchar(45) NOT NULL DEFAULT '',
				user_agent varchar(255) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				KEY kind_created (kind,created_at),
				KEY verified_agent (verified,agent),
				KEY created_at (created_at)
			) {$charset};"
		);

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
	}

	/**
	 * Install when the stored schema version is behind.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( get_option( self::DB_VERSION_OPTION ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Record a hit.
	 *
	 * @param array $row kind, agent, verified, post_id, path, ip, user_agent.
	 * @return int The new row's ID, 0 when the insert failed.
	 */
	public static function insert( array $row ) {
		global $wpdb;
		$ok = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom table.
			self::table(),
			array(
				'created_at' => isset( $row['created_at'] ) ? $row['created_at'] : gmdate( 'Y-m-d H:i:s' ),
				'kind'       => $row['kind'],
				'agent'      => substr( (string) $row['agent'], 0, 64 ),
				'verified'   => isset( $row['verified'] ) ? (int) $row['verified'] : 0,
				'post_id'    => isset( $row['post_id'] ) ? (int) $row['post_id'] : 0,
				'path'       => isset( $row['path'] ) ? substr( (string) $row['path'], 0, 191 ) : '',
				'ip'         => isset( $row['ip'] ) ? substr( (string) $row['ip'], 0, 45 ) : '',
				'user_agent' => isset( $row['user_agent'] ) ? substr( (string) $row['user_agent'], 0, 255 ) : '',
			),
			array( '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s' )
		);
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Delete one hit.
	 *
	 * @param int $id Row ID.
	 * @return void
	 */
	public static function delete( $id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'id' => (int) $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
	}

	/**
	 * Delete hits older than the given number of days.
	 *
	 * @param int $days Days to keep.
	 * @return int Rows deleted.
	 */
	public static function prune( $days ) {
		global $wpdb;
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( max( 1, (int) $days ) * DAY_IN_SECONDS ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		return (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s', self::table(), $cutoff ) );
	}

	/**
	 * Distinct (agent, ip) pairs still waiting for verification.
	 *
	 * @param int $limit Max pairs.
	 * @return array<int,array{agent:string,ip:string}>
	 */
	public static function pending( $limit = 200 ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT agent, ip FROM %i WHERE kind = 'crawl' AND verified = %d LIMIT %d", self::table(), AICCR_Verifier::PENDING, (int) $limit ), ARRAY_A );
	}

	/**
	 * Set the verification result for every pending hit from one agent and IP.
	 *
	 * @param string $agent  Bot key.
	 * @param string $ip     IP.
	 * @param int    $status AICCR_Verifier status.
	 * @return void
	 */
	public static function set_verified( $agent, $ip, $status ) {
		global $wpdb;
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
			self::table(),
			array( 'verified' => (int) $status ),
			array(
				'kind'     => 'crawl',
				'agent'    => $agent,
				'ip'       => $ip,
				'verified' => AICCR_Verifier::PENDING,
			),
			array( '%d' ),
			array( '%s', '%s', '%s', '%d' )
		);
	}

	/**
	 * Crawl counts per bot and verification status since a time.
	 *
	 * @param string $since UTC datetime.
	 * @return array<string,array{verified:int,claimed:int,pending:int}>
	 */
	public static function crawl_counts( $since ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT agent, verified, COUNT(*) AS hits FROM %i WHERE kind = 'crawl' AND created_at >= %s GROUP BY agent, verified", self::table(), $since ), ARRAY_A );

		$names  = array(
			AICCR_Verifier::VERIFIED => 'verified',
			AICCR_Verifier::CLAIMED  => 'claimed',
			AICCR_Verifier::PENDING  => 'pending',
		);
		$counts = array();
		foreach ( $rows as $row ) {
			$agent = $row['agent'];
			if ( ! isset( $counts[ $agent ] ) ) {
				$counts[ $agent ] = array(
					'verified' => 0,
					'claimed'  => 0,
					'pending'  => 0,
				);
			}
			$status                       = isset( $names[ (int) $row['verified'] ] ) ? $names[ (int) $row['verified'] ] : 'claimed';
			$counts[ $agent ][ $status ] += (int) $row['hits'];
		}
		return $counts;
	}

	/**
	 * Whether anything has been logged at all (within retention), for the first-run screen.
	 *
	 * @return bool
	 */
	public static function has_hits() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		return null !== $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i LIMIT 1', self::table() ) );
	}

	/**
	 * Referral visits per engine since a time.
	 *
	 * @param string $since UTC datetime.
	 * @return array<string,int>
	 */
	public static function referral_counts( $since ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT agent, COUNT(*) AS hits FROM %i WHERE kind = 'referral' AND created_at >= %s GROUP BY agent ORDER BY hits DESC", self::table(), $since ), ARRAY_A );

		$counts = array();
		foreach ( $rows as $row ) {
			$counts[ $row['agent'] ] = (int) $row['hits'];
		}
		return $counts;
	}

	/**
	 * Most-hit paths for crawls or referrals. Unverified (claimed) crawls are left out so impostors don't skew the list.
	 *
	 * @param string $kind  'crawl' or 'referral'.
	 * @param string $since UTC datetime.
	 * @param int    $limit Rows.
	 * @return array<int,array{path:string,post_id:int,hits:int}>
	 */
	public static function top_paths( $kind, $since, $limit = 10 ) {
		global $wpdb;
		// Leaves out claimed crawls; referrals are never "claimed", so it doesn't touch them. Grouped by post too: a
		// post reached by /?p=ID (a shortlink, or plain permalinks) logs path "/", and must not take the home page's row.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT path, post_id, COUNT(*) AS hits FROM %i WHERE kind = %s AND created_at >= %s AND ( kind <> %s OR verified <> %d ) GROUP BY path, post_id ORDER BY hits DESC, path ASC, post_id ASC LIMIT %d', self::table(), $kind, $since, 'crawl', AICCR_Verifier::CLAIMED, (int) $limit ), ARRAY_A );

		return array_map(
			function ( $row ) {
				return array(
					'path'    => (string) $row['path'],
					'post_id' => (int) $row['post_id'],
					'hits'    => (int) $row['hits'],
				);
			},
			$rows
		);
	}

	/**
	 * The wpmu_drop_tables filter: a deleted subsite's hits table goes with it. WordPress drops only the tables
	 * it knows, and uninstall later loops over the sites that still exist, so without this the table would stay.
	 *
	 * @param string[] $tables  Tables WordPress will drop.
	 * @param int      $site_id The site being deleted.
	 * @return string[]
	 */
	public static function drop_with_site( $tables, $site_id ) {
		global $wpdb;
		$tables = (array) $tables;
		$table  = $wpdb->get_blog_prefix( (int) $site_id ) . 'aiccr_hits';
		if ( ! in_array( $table, $tables, true ) ) {
			$tables[] = $table;
		}
		return $tables;
	}

	/**
	 * Drop the table (uninstall only).
	 *
	 * @return void
	 */
	public static function drop() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- uninstall.
		delete_option( self::DB_VERSION_OPTION );
	}
}
