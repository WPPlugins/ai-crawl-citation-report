<?php
/**
 * Plugin Name:       AI Crawl & Citation Report
 * Plugin URI:        https://aicrawlreport.com/?utm_source=plugin&utm_medium=wp-admin&utm_campaign=plugin-uri
 * Description:       Logs AI bot crawls and visits referred by AI engines on your own site, and shows which bots crawl you versus which engines send people back.
 * Version:           1.1.1
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Matt Pritchett
 * Author URI:        https://aicrawlreport.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ai-crawl-citation-report
 *
 * @package AI_Crawl_Citation_Report
 */

defined( 'ABSPATH' ) || exit;

define( 'AICCR_VERSION', '1.1.1' );
define( 'AICCR_FILE', __FILE__ );
define( 'AICCR_DIR', plugin_dir_path( __FILE__ ) );

require_once AICCR_DIR . 'includes/class-aiccr-bots.php';
require_once AICCR_DIR . 'includes/class-aiccr-engines.php';
require_once AICCR_DIR . 'includes/class-aiccr-classifier.php';
require_once AICCR_DIR . 'includes/class-aiccr-cidr.php';
require_once AICCR_DIR . 'includes/class-aiccr-ip-ranges.php';
require_once AICCR_DIR . 'includes/class-aiccr-verifier.php';
require_once AICCR_DIR . 'includes/class-aiccr-settings.php';
require_once AICCR_DIR . 'includes/class-aiccr-install-source.php';
require_once AICCR_DIR . 'includes/class-aiccr-store.php';
require_once AICCR_DIR . 'includes/class-aiccr-logger.php';
require_once AICCR_DIR . 'includes/class-aiccr-suggestions.php';
require_once AICCR_DIR . 'includes/class-aiccr-report.php';
require_once AICCR_DIR . 'includes/class-aiccr-robots.php';
require_once AICCR_DIR . 'includes/class-aiccr-rsl.php';
require_once AICCR_DIR . 'includes/class-aiccr-cron.php';
require_once AICCR_DIR . 'includes/class-aiccr-admin.php';
require_once AICCR_DIR . 'includes/class-aiccr-onboarding.php';
require_once AICCR_DIR . 'includes/class-aiccr-self-test.php';
require_once AICCR_DIR . 'includes/class-aiccr-plugin.php';

register_activation_hook( __FILE__, array( 'AICCR_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'AICCR_Plugin', 'deactivate' ) );

AICCR_Plugin::boot();
