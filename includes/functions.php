<?php
/**
 * Small helpers shared by the plugin.
 *
 * @package MakeItFlowSiteAudit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base URL of the Make It Flow service, without a trailing slash.
 *
 * @return string
 */
function mifsa_service_url() {
	/**
	 * Filters the Make It Flow service URL (useful for staging).
	 *
	 * @param string $url Base URL.
	 */
	$url = apply_filters( 'mifsa_service_url', MIFSA_SERVICE_URL );

	return untrailingslashit( esc_url_raw( $url ) );
}

/**
 * A link to the Make It Flow website, tagged so the visit is attributed to the plugin.
 *
 * @param string $path     Path on makeitflow.si, starting with a slash.
 * @param string $campaign Where in the plugin the link sits.
 * @return string
 */
function mifsa_site_link( $path = '/', $campaign = 'plugin' ) {
	return add_query_arg(
		array(
			'utm_source'   => 'wordpress-plugin',
			'utm_medium'   => 'plugin',
			'utm_campaign' => sanitize_key( $campaign ),
		),
		mifsa_service_url() . $path
	);
}

/**
 * The plugin's settings, with defaults. Usage statistics are off unless the
 * site owner switches them on.
 *
 * @return array{usage_optin: bool}
 */
function mifsa_settings() {
	$settings = get_option( 'mifsa_settings', array() );

	return array(
		'usage_optin' => ! empty( $settings['usage_optin'] ),
	);
}

/**
 * The stored account connection, or null when the site is not connected.
 *
 * @return array{token: string, name: string, email: string, connected_at: int}|null
 */
function mifsa_connection() {
	$connection = get_option( 'mifsa_connection' );

	if ( ! is_array( $connection ) || empty( $connection['token'] ) ) {
		return null;
	}

	return array(
		'token'        => (string) $connection['token'],
		'name'         => isset( $connection['name'] ) ? (string) $connection['name'] : '',
		'email'        => isset( $connection['email'] ) ? (string) $connection['email'] : '',
		'connected_at' => isset( $connection['connected_at'] ) ? (int) $connection['connected_at'] : 0,
	);
}

/**
 * A one-way hash of this site's address: lower-cased host without "www.",
 * plus the path without a trailing slash. Make It Flow derives the same value
 * from the address when a site is connected, so the two can be matched; the
 * address itself is never sent with usage statistics.
 *
 * @return string 64 hex characters.
 */
function mifsa_site_hash() {
	$parts = wp_parse_url( home_url() );
	$host  = strtolower( rtrim( isset( $parts['host'] ) ? $parts['host'] : '', '.' ) );
	$host  = preg_replace( '/^www\./', '', $host );
	$path  = untrailingslashit( isset( $parts['path'] ) ? $parts['path'] : '' );

	return hash( 'sha256', $host . $path );
}

/**
 * URL of the plugin's main admin page.
 *
 * @param array $args Extra query arguments.
 * @return string
 */
function mifsa_page_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => MIFSA_PAGE ), $args ), admin_url( 'admin.php' ) );
}

/**
 * URL of the plugin's settings page.
 *
 * @return string
 */
function mifsa_settings_url() {
	return add_query_arg( array( 'page' => MIFSA_SETTINGS_PAGE ), admin_url( 'admin.php' ) );
}

/**
 * Whether this site's address can be reached from the internet at all.
 * Local development sites cannot be audited or connected.
 *
 * @return bool
 */
function mifsa_site_is_public() {
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );

	if ( '' === $host || 'localhost' === $host ) {
		return false;
	}

	if ( preg_match( '/\.(local|localhost|test|invalid|example|internal|lan)$/i', $host ) ) {
		return false;
	}

	if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
		return (bool) filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	}

	return false !== strpos( $host, '.' );
}
