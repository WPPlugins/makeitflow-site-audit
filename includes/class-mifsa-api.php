<?php
/**
 * Calls to the Make It Flow service. Every request here is started by an
 * administrator (connect, run audit, disconnect) or, for usage statistics,
 * only after the site owner has opted in.
 *
 * @package MakeItFlowSiteAudit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thin wrapper around the WordPress HTTP API.
 */
class MIFSA_Api {

	/**
	 * Exchange the one-time connect code for the site's access token.
	 *
	 * @param string $code  One-time code from the return URL.
	 * @param string $state The state this site generated when connecting.
	 * @return array|WP_Error Decoded response with token, name, email.
	 */
	public static function exchange_code( $code, $state ) {
		return self::request(
			'POST',
			'/api/wordpress/token',
			array(
				'code'     => $code,
				'state'    => $state,
				'site_url' => home_url(),
			),
			false
		);
	}

	/**
	 * The connected account: name, email, plan and today's remaining audits.
	 *
	 * @return array|WP_Error
	 */
	public static function me() {
		return self::request( 'GET', '/api/wordpress/me' );
	}

	/**
	 * Queue an audit of this site's home page.
	 *
	 * @param bool $force Skip a recent result and run a fresh audit.
	 * @return array|WP_Error
	 */
	public static function start_audit( $force = false ) {
		return self::request(
			'POST',
			'/api/wordpress/audit',
			array(
				'url'   => home_url( '/' ),
				'force' => (bool) $force,
			)
		);
	}

	/**
	 * Read an audit's status and result.
	 *
	 * @param string $id Audit UUID.
	 * @return array|WP_Error
	 */
	public static function get_audit( $id ) {
		return self::request( 'GET', '/api/wordpress/audit/' . rawurlencode( $id ) );
	}

	/**
	 * Revoke this site's token on the service.
	 *
	 * @param bool $blocking Wait for the answer.
	 * @return array|WP_Error
	 */
	public static function revoke( $blocking = true ) {
		return self::request( 'DELETE', '/api/wordpress/token', array(), true, $blocking );
	}

	/**
	 * Send one opt-in usage event. Never blocks the page.
	 *
	 * @param array $payload Event fields.
	 * @return void
	 */
	public static function send_event( array $payload ) {
		wp_remote_post(
			mifsa_service_url() . '/api/wordpress/event',
			array(
				'timeout'  => 3,
				'blocking' => false,
				'headers'  => array(
					'Accept'       => 'application/json',
					'Content-Type' => 'application/json',
				),
				'body'     => wp_json_encode( $payload ),
			)
		);
	}

	/**
	 * Make a JSON request.
	 *
	 * @param string $method   HTTP method.
	 * @param string $path     Path on the service.
	 * @param array  $body     JSON body (POST) or ignored (GET).
	 * @param bool   $auth     Send the stored token.
	 * @param bool   $blocking Wait for the answer.
	 * @return array|WP_Error Decoded JSON body, or an error with a readable message.
	 */
	private static function request( $method, $path, array $body = array(), $auth = true, $blocking = true ) {
		$headers = array( 'Accept' => 'application/json' );

		if ( $auth ) {
			$connection = mifsa_connection();

			if ( ! $connection ) {
				return new WP_Error( 'mifsa_not_connected', __( 'Connect a free Make It Flow account first.', 'makeitflow-site-audit' ) );
			}

			$headers['Authorization'] = 'Bearer ' . $connection['token'];
		}

		$args = array(
			'method'   => $method,
			'timeout'  => 20,
			'blocking' => $blocking,
			'headers'  => $headers,
		);

		if ( 'GET' !== $method && ! empty( $body ) ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}

		$response = wp_remote_request( mifsa_service_url() . $path, $args );

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'mifsa_http',
				/* translators: %s: error message from the HTTP request. */
				sprintf( __( 'Could not reach Make It Flow: %s', 'makeitflow-site-audit' ), $response->get_error_message() )
			);
		}

		if ( ! $blocking ) {
			return array();
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		$data = is_array( $data ) ? $data : array();

		if ( $code >= 200 && $code < 300 ) {
			return $data;
		}

		$message = isset( $data['message'] ) && is_string( $data['message'] )
			? $data['message']
			/* translators: %d: HTTP status code. */
			: sprintf( __( 'Make It Flow answered with an error (HTTP %d). Please try again later.', 'makeitflow-site-audit' ), $code );

		return new WP_Error( 'mifsa_http_' . $code, $message, array( 'status' => $code ) );
	}
}
