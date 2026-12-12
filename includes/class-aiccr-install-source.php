<?php
/**
 * Where this site got the plugin, so the waitlist link can say so (for example WordPress.org's plugin
 * directory) and a sign-up from it is credited there.
 *
 * Worked out once, on activation, from how the plugin was activated: WP-CLI, another plugin, theme or
 * must-use plugin on the call stack, a zip upload, or the plugin directory in wp-admin. Kept on the site
 * in the `aiccr_install_source` option (not autoloaded). A zip from aicrawlreport.com also holds
 * aiccr-origin.json with a random download ID (no name, address or site), kept in the same option. Neither is
 * ever sent anywhere: they only ride on the waitlist link (as utm tags and aiccr_dl) when someone clicks it.
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

/**
 * Install source detection and storage.
 */
class AICCR_Install_Source {

	const OPTION = 'aiccr_install_source';

	const ORIGIN_FILE = 'aiccr-origin.json';

	/**
	 * Note how the plugin got here, on activation. The first answer wins; later activations keep it.
	 *
	 * @return void
	 */
	public static function record() {
		if ( ! is_array( get_option( self::OPTION ) ) ) {
			self::detect_and_save();
		}
		self::download_id();
	}

	/**
	 * Work out the source of this activation and save it.
	 *
	 * @return void
	 */
	private static function detect_and_save() {

		// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read only to classify the request, never stored raw.
		$request = array(
			'action'  => isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? wp_unslash( $_REQUEST['action'] ) : '',
			'referer' => isset( $_SERVER['HTTP_REFERER'] ) ? (string) wp_unslash( $_SERVER['HTTP_REFERER'] ) : '',
			'wp_cli'  => defined( 'WP_CLI' ) && WP_CLI,
		);
		// phpcs:enable

		$found = self::detect( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS ), $request, self::places() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- the call stack is the signal.
		if ( null !== $found ) {
			update_option( self::OPTION, $found + array( 'at' => time() ), false );
		}
	}

	/**
	 * Classify an activation.
	 *
	 * @param array $trace   debug_backtrace() frames.
	 * @param array $request The activating request: action, referer, wp_cli.
	 * @param array $places  Directories to look for a caller in: [dir, medium, fixed source name ('' for the folder name)].
	 * @return array{source: string, medium: string}|null
	 */
	public static function detect( array $trace, array $request, array $places ) {
		if ( ! empty( $request['wp_cli'] ) ) {
			return array(
				'source' => 'wp-cli',
				'medium' => 'hosting',
			);
		}

		$caller = self::caller( $trace, $places, basename( dirname( __DIR__ ) ) );
		if ( null !== $caller ) {
			return $caller;
		}

		$referer = isset( $request['referer'] ) ? (string) $request['referer'] : '';
		$action  = isset( $request['action'] ) ? (string) $request['action'] : '';

		if ( 'upload-plugin' === $action || false !== strpos( $referer, 'action=upload-plugin' ) ) {
			return array(
				'source' => 'zip-upload',
				'medium' => 'upload',
			);
		}

		if ( 'install-plugin' === $action || false !== strpos( $referer, 'plugin-install.php' ) || false !== strpos( $referer, 'action=install-plugin' ) ) {
			return array(
				'source' => 'wordpress.org',
				'medium' => 'plugin-directory',
			);
		}

		return null;
	}

	/**
	 * Another plugin, a theme or a must-use plugin on the call stack: its folder name is the source.
	 *
	 * @param array  $trace  debug_backtrace() frames.
	 * @param array  $places Directory, medium, fixed name.
	 * @param string $own    This plugin's folder name.
	 * @return array{source: string, medium: string}|null
	 */
	public static function caller( array $trace, array $places, $own ) {
		foreach ( $trace as $frame ) {
			$file = isset( $frame['file'] ) ? wp_normalize_path( (string) $frame['file'] ) : '';
			if ( '' === $file ) {
				continue;
			}
			foreach ( $places as list( $dir, $medium, $name ) ) {
				$dir = '' === $dir ? '' : trailingslashit( wp_normalize_path( $dir ) );
				if ( '' === $dir || 0 !== strpos( $file, $dir ) ) {
					continue;
				}
				$folder = strtolower( (string) strtok( substr( $file, strlen( $dir ) ), '/' ) );
				if ( 'partner' === $medium && strtolower( (string) $own ) === $folder ) {
					break;
				}
				if ( '' !== $name || 1 === preg_match( '/^[a-z0-9][a-z0-9._-]{0,63}$/', $folder ) ) {
					return array(
						'source' => '' !== $name ? $name : $folder,
						'medium' => $medium,
					);
				}
			}
		}

		return null;
	}

	/**
	 * The directories a caller can live in on this site.
	 *
	 * @return array
	 */
	private static function places() {
		return array(
			array( defined( 'WPMU_PLUGIN_DIR' ) ? (string) WPMU_PLUGIN_DIR : '', 'hosting', 'mu-plugin' ),
			array( defined( 'WP_PLUGIN_DIR' ) ? (string) WP_PLUGIN_DIR : '', 'partner', '' ),
			array( function_exists( 'get_theme_root' ) ? (string) get_theme_root() : '', 'theme', '' ),
		);
	}

	/**
	 * The download ID from aicrawlreport.com's zip (aiccr-origin.json), read once and kept in the option.
	 *
	 * @param string|null $dir The plugin's folder; the real one when left out.
	 * @return string The 12-character ID, or '' when the zip came from somewhere else.
	 */
	public static function download_id( $dir = null ) {
		$known = get_option( self::OPTION );
		$known = is_array( $known ) ? $known : array();
		if ( isset( $known['download'] ) && self::valid_id( $known['download'] ) ) {
			return $known['download'];
		}

		$file = trailingslashit( null === $dir ? dirname( __DIR__ ) : (string) $dir ) . self::ORIGIN_FILE;
		if ( ! is_readable( $file ) ) {
			return '';
		}
		$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file in the plugin's own folder.
		$id   = is_array( $data ) && isset( $data['download'] ) ? $data['download'] : '';
		if ( ! self::valid_id( $id ) ) {
			return '';
		}

		update_option( self::OPTION, array( 'download' => $id ) + $known, false );

		return $id;
	}

	/**
	 * A download ID is 12 lowercase hex characters.
	 *
	 * @param mixed $id The value.
	 * @return bool
	 */
	private static function valid_id( $id ) {
		return is_string( $id ) && 1 === preg_match( '/^[a-f0-9]{12}$/', $id );
	}

	/**
	 * The recorded source as utm_source and utm_medium, or none when it is unknown.
	 *
	 * @return array<string, string>
	 */
	public static function utm_params() {
		$known = get_option( self::OPTION );
		if ( ! is_array( $known ) || empty( $known['source'] ) || empty( $known['medium'] ) ) {
			return array();
		}

		return array(
			'utm_source' => (string) $known['source'],
			'utm_medium' => (string) $known['medium'],
		);
	}
}
