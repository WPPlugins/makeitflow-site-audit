<?php
/**
 * Opt-in anonymous usage statistics.
 *
 * Nothing is sent unless the site owner ticks "Share anonymous usage
 * statistics" on the settings page (off by default). When on, the plugin
 * sends a one-way hash of the site address, the event name, the plugin,
 * WordPress and PHP (major.minor) versions and the site language: once when
 * the box is ticked, when the plugin is activated, deactivated or deleted,
 * and once a week while it is active.
 *
 * @package MakeItFlowSiteAudit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Usage pings and their weekly schedule.
 */
class MIFSA_Usage {

	const CRON_HOOK = 'mifsa_weekly_ping';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( self::CRON_HOOK, array( __CLASS__, 'weekly' ) );
		add_action( 'add_option_mifsa_settings', array( __CLASS__, 'settings_added' ), 10, 2 );
		add_action( 'update_option_mifsa_settings', array( __CLASS__, 'settings_updated' ), 10, 2 );
	}

	/**
	 * Whether the site owner has opted in.
	 *
	 * @return bool
	 */
	public static function enabled() {
		$settings = mifsa_settings();

		return $settings['usage_optin'];
	}

	/**
	 * Send one event if, and only if, the owner opted in.
	 *
	 * @param string $event install, activate, deactivate, uninstall or active.
	 * @return void
	 */
	public static function send( $event ) {
		if ( ! self::enabled() ) {
			return;
		}

		$wp_version = '';
		if ( preg_match( '/^\d+(\.\d+){0,2}/', get_bloginfo( 'version' ), $m ) ) {
			$wp_version = $m[0];
		}

		$locale = get_locale();

		MIFSA_Api::send_event(
			array(
				'site_hash'      => mifsa_site_hash(),
				'event'          => $event,
				'plugin_version' => MIFSA_VERSION,
				'wp_version'     => $wp_version,
				'php_version'    => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
				'locale'         => preg_match( '/^[A-Za-z]{2,3}([_-][A-Za-z0-9]{2,8}){0,2}$/', $locale ) ? $locale : null,
			)
		);
	}

	/**
	 * Plugin activated (or re-activated).
	 *
	 * @return void
	 */
	public static function on_activate() {
		if ( self::enabled() ) {
			self::schedule();
			self::send( 'activate' );
		}
	}

	/**
	 * Plugin deactivated.
	 *
	 * @return void
	 */
	public static function on_deactivate() {
		self::send( 'deactivate' );
		self::unschedule();
	}

	/**
	 * Weekly "still active" ping.
	 *
	 * @return void
	 */
	public static function weekly() {
		if ( ! self::enabled() ) {
			self::unschedule();
			return;
		}

		self::send( 'active' );
	}

	/**
	 * First save of the settings.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  New value.
	 * @return void
	 */
	public static function settings_added( $option, $value ) {
		self::settings_updated( array(), $value );
	}

	/**
	 * The opt-in box changed.
	 *
	 * @param mixed $old_value Previous value.
	 * @param mixed $value     New value.
	 * @return void
	 */
	public static function settings_updated( $old_value, $value ) {
		$was = is_array( $old_value ) && ! empty( $old_value['usage_optin'] );
		$now = is_array( $value ) && ! empty( $value['usage_optin'] );

		if ( $now && ! $was ) {
			self::schedule();
			self::send( get_option( 'mifsa_install_sent' ) ? 'activate' : 'install' );
			update_option( 'mifsa_install_sent', 1, false );
		} elseif ( ! $now && $was ) {
			self::unschedule();
		}
	}

	/**
	 * Schedule the weekly ping.
	 *
	 * @return void
	 */
	private static function schedule() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', self::CRON_HOOK );
		}
	}

	/**
	 * Remove the weekly ping.
	 *
	 * @return void
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}
}
