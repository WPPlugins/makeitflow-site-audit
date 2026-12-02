<?php
/**
 * Plugin Name:       Make It Flow – Website Audit, SEO & Security Checker
 * Plugin URI:        https://makeitflow.si/wordpress-plugin
 * Description:       Instant WordPress health checks for SEO, security and settings, plus a full website audit (speed, SEO, security, email and DNS) with copy-paste fixes when you connect a free Make It Flow account.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Make It Flow
 * Author URI:        https://makeitflow.si
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       makeitflow-site-audit
 *
 * @package MakeItFlowSiteAudit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MIFSA_VERSION', '1.0.0' );
define( 'MIFSA_FILE', __FILE__ );
define( 'MIFSA_DIR', plugin_dir_path( __FILE__ ) );
define( 'MIFSA_URL', plugin_dir_url( __FILE__ ) );

/** The Make It Flow service the plugin talks to (only on user action or opt-in). */
define( 'MIFSA_SERVICE_URL', 'https://makeitflow.si' );

/** Admin page slugs. */
define( 'MIFSA_PAGE', 'makeitflow-site-audit' );
define( 'MIFSA_SETTINGS_PAGE', 'makeitflow-site-audit-settings' );

require_once MIFSA_DIR . 'includes/functions.php';
require_once MIFSA_DIR . 'includes/class-mifsa-api.php';
require_once MIFSA_DIR . 'includes/class-mifsa-local-checks.php';
require_once MIFSA_DIR . 'includes/class-mifsa-usage.php';
require_once MIFSA_DIR . 'includes/class-mifsa-admin.php';

register_activation_hook( __FILE__, array( 'MIFSA_Usage', 'on_activate' ) );
register_deactivation_hook( __FILE__, array( 'MIFSA_Usage', 'on_deactivate' ) );

MIFSA_Usage::init();

if ( is_admin() ) {
	MIFSA_Admin::init();
}
