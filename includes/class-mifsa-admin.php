<?php
/**
 * Admin screens: the Make It Flow page, settings, the dashboard widget, and
 * the connect / disconnect / audit actions behind them.
 *
 * @package MakeItFlowSiteAudit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything the plugin shows in wp-admin.
 */
class MIFSA_Admin {

	const CAPABILITY = 'manage_options';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_finish_connect' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'dashboard_widget' ) );
		add_action( 'admin_post_mifsa_connect', array( __CLASS__, 'start_connect' ) );
		add_action( 'admin_post_mifsa_disconnect', array( __CLASS__, 'disconnect' ) );
		add_action( 'wp_ajax_mifsa_run_audit', array( __CLASS__, 'ajax_run_audit' ) );
		add_action( 'wp_ajax_mifsa_audit_status', array( __CLASS__, 'ajax_audit_status' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MIFSA_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/* ------------------------------------------------------------------
	 * Menus, settings and assets
	 * ------------------------------------------------------------------ */

	/**
	 * Admin menu entries.
	 *
	 * @return void
	 */
	public static function menu() {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Static SVG menu icon.
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="none" stroke="black" stroke-width="2.4" stroke-linecap="round" d="M2 14c.6-3 2.6-5.5 4.8-5.5 1.6 0 2.4 1 2.4 2.7 0 2 1 3.4 2.3 3.4 1.4 0 2.3-1.3 2.3-3.2 0-3 1.7-5.3 3.8-5.3"/><circle cx="3" cy="4.5" r="2.2" fill="black"/></svg>'
		);

		add_menu_page(
			__( 'Make It Flow Site Audit', 'makeitflow-site-audit' ),
			__( 'Make It Flow', 'makeitflow-site-audit' ),
			self::CAPABILITY,
			MIFSA_PAGE,
			array( __CLASS__, 'render_main' ),
			$icon,
			81
		);

		add_submenu_page( MIFSA_PAGE, __( 'Site Audit', 'makeitflow-site-audit' ), __( 'Site Audit', 'makeitflow-site-audit' ), self::CAPABILITY, MIFSA_PAGE, array( __CLASS__, 'render_main' ) );
		add_submenu_page( MIFSA_PAGE, __( 'Make It Flow Settings', 'makeitflow-site-audit' ), __( 'Settings', 'makeitflow-site-audit' ), self::CAPABILITY, MIFSA_SETTINGS_PAGE, array( __CLASS__, 'render_settings' ) );
	}

	/**
	 * The settings option.
	 *
	 * @return void
	 */
	public static function register_settings() {
		register_setting(
			'mifsa_settings_group',
			'mifsa_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => array( 'usage_optin' => false ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitize the settings form.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize_settings( $input ) {
		return array(
			'usage_optin' => is_array( $input ) && ! empty( $input['usage_optin'] ),
		);
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( mifsa_page_url() ) . '">' . esc_html__( 'Site Audit', 'makeitflow-site-audit' ) . '</a>' );

		return $links;
	}

	/**
	 * CSS and JS, only on the plugin's own screens and the dashboard.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function assets( $hook ) {
		$ours = in_array( $hook, array( 'toplevel_page_' . MIFSA_PAGE, 'make-it-flow_page_' . MIFSA_SETTINGS_PAGE, 'index.php' ), true )
			|| false !== strpos( (string) $hook, MIFSA_SETTINGS_PAGE );

		if ( ! $ours ) {
			return;
		}

		wp_enqueue_style( 'mifsa-admin', MIFSA_URL . 'admin/css/admin.css', array(), MIFSA_VERSION );
		wp_enqueue_script( 'mifsa-admin', MIFSA_URL . 'admin/js/admin.js', array(), MIFSA_VERSION, true );
		wp_localize_script(
			'mifsa-admin',
			'mifsaAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'mifsa_audit' ),
				'i18n'    => array(
					'starting' => __( 'Starting the audit…', 'makeitflow-site-audit' ),
					'running'  => __( 'Auditing your site. This usually takes 30 to 90 seconds…', 'makeitflow-site-audit' ),
					'timeout'  => __( 'The audit is taking longer than usual. Reload this page in a minute to see the result.', 'makeitflow-site-audit' ),
					'error'    => __( 'Something went wrong. Please try again.', 'makeitflow-site-audit' ),
					'copied'   => __( 'Copied', 'makeitflow-site-audit' ),
					'copy'     => __( 'Copy', 'makeitflow-site-audit' ),
				),
			)
		);
	}

	/* ------------------------------------------------------------------
	 * Connect / disconnect
	 * ------------------------------------------------------------------ */

	/**
	 * "Connect free Make It Flow account": remember a random state for this
	 * administrator and send the browser to makeitflow.si.
	 *
	 * @return void
	 */
	public static function start_connect() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'makeitflow-site-audit' ), 403 );
		}

		check_admin_referer( 'mifsa_connect' );

		$state = wp_generate_password( 40, false, false );
		set_transient( 'mifsa_connect_state_' . get_current_user_id(), $state, 15 * MINUTE_IN_SECONDS );

		$url = add_query_arg(
			array(
				'site'         => rawurlencode( home_url() ),
				'return'       => rawurlencode( mifsa_page_url() ),
				'state'        => rawurlencode( $state ),
				'utm_source'   => 'wordpress-plugin',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'connect',
			),
			mifsa_service_url() . '/wordpress/connect'
		);

		wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Deliberate redirect to the Make It Flow connect page.
		exit;
	}

	/**
	 * Back from makeitflow.si with ?mifsa_code=…&state=…: check the state,
	 * exchange the one-time code for the token server to server, then reload
	 * the page without the code in the address bar.
	 *
	 * @return void
	 */
	public static function maybe_finish_connect() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The per-user random "state" stored in a transient is the CSRF check for this return URL.
		if ( ! isset( $_GET['page'], $_GET['mifsa_code'] ) || MIFSA_PAGE !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}

		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$code  = preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_GET['mifsa_code'] ) ) );
		$state = isset( $_GET['state'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', sanitize_text_field( wp_unslash( $_GET['state'] ) ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$key      = 'mifsa_connect_state_' . get_current_user_id();
		$expected = (string) get_transient( $key );
		delete_transient( $key );

		if ( '' === $expected || '' === $state || ! hash_equals( $expected, $state ) ) {
			self::flash( 'error', __( 'The connection could not be verified (it may have expired). Please click Connect again.', 'makeitflow-site-audit' ) );
		} else {
			$result = MIFSA_Api::exchange_code( $code, $state );

			if ( is_wp_error( $result ) || empty( $result['token'] ) ) {
				self::flash( 'error', is_wp_error( $result ) ? $result->get_error_message() : __( 'Make It Flow did not return an access token. Please try again.', 'makeitflow-site-audit' ) );
			} else {
				update_option(
					'mifsa_connection',
					array(
						'token'        => sanitize_text_field( $result['token'] ),
						'name'         => isset( $result['name'] ) ? sanitize_text_field( $result['name'] ) : '',
						'email'        => isset( $result['email'] ) ? sanitize_email( $result['email'] ) : '',
						'connected_at' => time(),
					),
					false
				);
				delete_option( 'mifsa_last_audit' );
				self::flash( 'success', __( 'Connected. You can now run a full audit of your site.', 'makeitflow-site-audit' ) );
			}
		}

		wp_safe_redirect( mifsa_page_url() );
		exit;
	}

	/**
	 * "Disconnect": revoke the token on Make It Flow and forget it here.
	 *
	 * @return void
	 */
	public static function disconnect() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'makeitflow-site-audit' ), 403 );
		}

		check_admin_referer( 'mifsa_disconnect' );

		if ( mifsa_connection() ) {
			MIFSA_Api::revoke();
		}

		delete_option( 'mifsa_connection' );
		delete_option( 'mifsa_last_audit' );
		self::flash( 'success', __( 'Disconnected from Make It Flow. The local checks keep working.', 'makeitflow-site-audit' ) );

		wp_safe_redirect( mifsa_settings_url() );
		exit;
	}

	/* ------------------------------------------------------------------
	 * Audit (AJAX)
	 * ------------------------------------------------------------------ */

	/**
	 * Start an audit.
	 *
	 * @return void
	 */
	public static function ajax_run_audit() {
		self::guard_ajax();

		$force  = ! empty( $_POST['force'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in guard_ajax().
		$result = MIFSA_Api::start_audit( $force );

		self::answer( $result );
	}

	/**
	 * Poll the running audit.
	 *
	 * @return void
	 */
	public static function ajax_audit_status() {
		self::guard_ajax();

		$last = get_option( 'mifsa_last_audit' );

		if ( ! is_array( $last ) || empty( $last['id'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No audit is running.', 'makeitflow-site-audit' ) ) );
		}

		self::answer( MIFSA_Api::get_audit( $last['id'] ) );
	}

	/**
	 * Nonce and capability for the AJAX actions.
	 *
	 * @return void
	 */
	private static function guard_ajax() {
		check_ajax_referer( 'mifsa_audit', 'nonce' );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'makeitflow-site-audit' ) ), 403 );
		}
	}

	/**
	 * Store the audit and send back its rendered card.
	 *
	 * @param array|WP_Error $result API result.
	 * @return void
	 */
	private static function answer( $result ) {
		if ( is_wp_error( $result ) ) {
			$data = $result->get_error_data();

			// The token was revoked on the website: forget it so the page offers Connect again.
			if ( is_array( $data ) && isset( $data['status'] ) && 401 === (int) $data['status'] ) {
				delete_option( 'mifsa_connection' );
				wp_send_json_error( array( 'message' => __( 'This site is no longer connected to Make It Flow. Reload the page and connect again.', 'makeitflow-site-audit' ) ) );
			}

			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$audit               = self::clean_audit( $result );
		$audit['fetched_at'] = time();
		update_option( 'mifsa_last_audit', $audit, false );

		ob_start();
		self::render_audit( $audit );
		$html = ob_get_clean();

		wp_send_json_success(
			array(
				'status' => $audit['status'],
				'html'   => $html,
			)
		);
	}

	/**
	 * Keep only the fields the plugin shows, as plain scalars.
	 *
	 * @param array $raw Decoded API response.
	 * @return array
	 */
	private static function clean_audit( array $raw ) {
		$text = function ( $value ) {
			return is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : '';
		};

		$audit = array(
			'id'           => isset( $raw['id'] ) ? preg_replace( '/[^a-fA-F0-9-]/', '', (string) $raw['id'] ) : '',
			'status'       => isset( $raw['status'] ) ? sanitize_key( $raw['status'] ) : 'failed',
			'score'        => isset( $raw['score'] ) && is_numeric( $raw['score'] ) ? (int) $raw['score'] : null,
			'grade'        => isset( $raw['grade'] ) ? substr( sanitize_text_field( (string) $raw['grade'] ), 0, 2 ) : '',
			'report_url'   => isset( $raw['report_url'] ) ? esc_url_raw( (string) $raw['report_url'] ) : '',
			'failure'      => isset( $raw['failure_reason'] ) ? $text( $raw['failure_reason'] ) : '',
			'completed_at' => isset( $raw['completed_at'] ) ? sanitize_text_field( (string) $raw['completed_at'] ) : '',
			'summary'      => array(),
			'categories'   => array(),
			'issues'       => array(),
		);

		if ( isset( $raw['summary'] ) && is_array( $raw['summary'] ) ) {
			foreach ( array( 'critical', 'improve', 'passed' ) as $key ) {
				$audit['summary'][ $key ] = isset( $raw['summary'][ $key ] ) ? (int) $raw['summary'][ $key ] : 0;
			}
		}

		foreach ( isset( $raw['categories'] ) && is_array( $raw['categories'] ) ? $raw['categories'] : array() as $cat ) {
			if ( ! is_array( $cat ) ) {
				continue;
			}
			$audit['categories'][] = array(
				'label'   => $text( isset( $cat['label'] ) ? $cat['label'] : '' ),
				'score'   => isset( $cat['score'] ) && is_numeric( $cat['score'] ) ? (int) $cat['score'] : null,
				'grade'   => substr( $text( isset( $cat['grade'] ) ? $cat['grade'] : '' ), 0, 2 ),
				'counted' => ! isset( $cat['counts_toward_overall'] ) || (bool) $cat['counts_toward_overall'],
			);
		}

		foreach ( isset( $raw['issues'] ) && is_array( $raw['issues'] ) ? array_slice( $raw['issues'], 0, 10 ) : array() as $issue ) {
			if ( ! is_array( $issue ) ) {
				continue;
			}
			$fix = isset( $issue['fix'] ) && is_array( $issue['fix'] ) ? $issue['fix'] : null;

			$snippets = array();
			if ( $fix && isset( $fix['snippets'] ) && is_array( $fix['snippets'] ) ) {
				foreach ( $fix['snippets'] as $name => $snippet ) {
					$snippets[ $text( $name ) ] = $text( $snippet );
				}
			}

			$audit['issues'][] = array(
				'status'   => isset( $issue['status'] ) && 'fail' === $issue['status'] ? 'fail' : 'warn',
				'label'    => $text( isset( $issue['label'] ) ? $issue['label'] : '' ),
				'category' => $text( isset( $issue['category_label'] ) ? $issue['category_label'] : '' ),
				'advice'   => $text( isset( $issue['advice'] ) ? $issue['advice'] : '' ),
				'fix'      => $fix ? array(
					'label'    => $text( isset( $fix['label'] ) ? $fix['label'] : '' ),
					'value'    => $text( isset( $fix['value'] ) ? $fix['value'] : '' ),
					'note'     => $text( isset( $fix['note'] ) ? $fix['note'] : '' ),
					'snippets' => $snippets,
				) : null,
			);
		}

		return $audit;
	}

	/* ------------------------------------------------------------------
	 * Rendering
	 * ------------------------------------------------------------------ */

	/**
	 * Remember a message to show at the top of the next plugin page.
	 *
	 * @param string $type    success or error.
	 * @param string $message Text.
	 * @return void
	 */
	private static function flash( $type, $message ) {
		set_transient(
			'mifsa_flash_' . get_current_user_id(),
			array(
				'type'    => $type,
				'message' => $message,
			),
			MINUTE_IN_SECONDS
		);
	}

	/**
	 * Print and clear the pending message. Only ever called on the plugin's own pages.
	 *
	 * @return void
	 */
	private static function render_flash() {
		$key   = 'mifsa_flash_' . get_current_user_id();
		$flash = get_transient( $key );

		if ( ! is_array( $flash ) || empty( $flash['message'] ) ) {
			return;
		}

		delete_transient( $key );
		$class = 'error' === $flash['type'] ? 'notice-error' : 'notice-success';

		printf( '<div class="notice %1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $flash['message'] ) );
	}

	/**
	 * Main page: audit card and local checks.
	 *
	 * @return void
	 */
	public static function render_main() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$connection = mifsa_connection();
		$audit      = get_option( 'mifsa_last_audit' );
		$checks     = MIFSA_Local_Checks::run();
		$counts     = MIFSA_Local_Checks::counts( $checks );

		include MIFSA_DIR . 'admin/views/page-main.php';
	}

	/**
	 * Settings page.
	 *
	 * @return void
	 */
	public static function render_settings() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$connection = mifsa_connection();
		$settings   = mifsa_settings();

		include MIFSA_DIR . 'admin/views/page-settings.php';
	}

	/**
	 * The "Connect free Make It Flow account" button (a small POST form).
	 *
	 * @param string $class Extra button class.
	 * @return void
	 */
	public static function render_connect_button( $class = 'button-primary' ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mifsa-inline-form">
			<input type="hidden" name="action" value="mifsa_connect">
			<?php wp_nonce_field( 'mifsa_connect' ); ?>
			<button type="submit" class="button <?php echo esc_attr( $class ); ?>"><?php esc_html_e( 'Connect free Make It Flow account', 'makeitflow-site-audit' ); ?></button>
		</form>
		<?php
	}

	/**
	 * The audit result card (also returned over AJAX).
	 *
	 * @param array $audit Stored audit.
	 * @return void
	 */
	public static function render_audit( $audit ) {
		include MIFSA_DIR . 'admin/views/audit-result.php';
	}

	/**
	 * CSS modifier for a 0–100 score.
	 *
	 * @param int|null $score Score.
	 * @return string
	 */
	public static function band( $score ) {
		if ( null === $score ) {
			return 'na';
		}
		if ( $score >= 90 ) {
			return 'good';
		}

		return $score >= 50 ? 'avg' : 'poor';
	}

	/* ------------------------------------------------------------------
	 * Dashboard widget
	 * ------------------------------------------------------------------ */

	/**
	 * Register the widget for administrators.
	 *
	 * @return void
	 */
	public static function dashboard_widget() {
		if ( current_user_can( self::CAPABILITY ) ) {
			wp_add_dashboard_widget( 'mifsa_dashboard', __( 'Make It Flow: Site Audit', 'makeitflow-site-audit' ), array( __CLASS__, 'render_widget' ) );
		}
	}

	/**
	 * Widget body: the last audit (from the stored copy, no network request) and the local checks.
	 *
	 * @return void
	 */
	public static function render_widget() {
		$audit  = get_option( 'mifsa_last_audit' );
		$counts = MIFSA_Local_Checks::counts( MIFSA_Local_Checks::run() );

		include MIFSA_DIR . 'admin/views/widget.php';
	}
}
