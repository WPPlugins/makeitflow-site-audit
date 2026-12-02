<?php
/**
 * Runs when the plugin is deleted from wp-admin: revokes the access token on
 * Make It Flow (only if the site was connected), sends the "uninstall" usage
 * event (only if the owner opted in), and removes every option, transient and
 * scheduled event the plugin created.
 *
 * @package MakeItFlowSiteAudit
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/includes/functions.php';

if ( ! defined( 'MIFSA_VERSION' ) ) {
	define( 'MIFSA_VERSION', '1.0.0' );
}
if ( ! defined( 'MIFSA_SERVICE_URL' ) ) {
	define( 'MIFSA_SERVICE_URL', 'https://makeitflow.si' );
}
if ( ! defined( 'MIFSA_PAGE' ) ) {
	define( 'MIFSA_PAGE', 'makeitflow-site-audit' );
}
if ( ! defined( 'MIFSA_SETTINGS_PAGE' ) ) {
	define( 'MIFSA_SETTINGS_PAGE', 'makeitflow-site-audit-settings' );
}

require_once __DIR__ . '/includes/class-mifsa-api.php';
require_once __DIR__ . '/includes/class-mifsa-usage.php';

/**
 * Clean up one site.
 *
 * @return void
 */
function mifsa_uninstall_site() {
	if ( mifsa_connection() ) {
		MIFSA_Api::revoke( false );
	}

	MIFSA_Usage::send( 'uninstall' );
	MIFSA_Usage::unschedule();

	foreach ( array( 'mifsa_settings', 'mifsa_connection', 'mifsa_last_audit', 'mifsa_install_sent' ) as $mifsa_option ) {
		delete_option( $mifsa_option );
	}

	global $wpdb;
	// Per-user transients (connect state, one-off messages) have dynamic names.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup on uninstall.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_mifsa_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_mifsa_' ) . '%'
		)
	);
}

if ( is_multisite() ) {
	$mifsa_blog_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $mifsa_blog_ids as $mifsa_blog_id ) {
		switch_to_blog( $mifsa_blog_id );
		mifsa_uninstall_site();
		restore_current_blog();
	}
} else {
	mifsa_uninstall_site();
}
