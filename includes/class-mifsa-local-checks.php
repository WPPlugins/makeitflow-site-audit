<?php
/**
 * Read-only checks of this WordPress install. They only read options,
 * constants and the update information WordPress already stores, so they
 * are instant and make no network requests.
 *
 * @package MakeItFlowSiteAudit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Local health checks that need no account.
 */
class MIFSA_Local_Checks {

	/** Oldest PHP branch that still receives security fixes from the PHP project. */
	const PHP_SUPPORTED = '8.2';

	/**
	 * Run every check.
	 *
	 * @return array<int, array{id: string, label: string, status: string, message: string, action_url: string, action_label: string}>
	 */
	public static function run() {
		if ( ! function_exists( 'get_core_updates' ) ) {
			require_once ABSPATH . 'wp-admin/includes/update.php';
		}
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$checks = array(
			self::search_visibility(),
			self::https(),
			self::permalinks(),
			self::sitemap(),
			self::robots(),
			self::debug_display(),
			self::admin_username(),
			self::php_version(),
			self::wp_version(),
			self::pending_updates(),
			self::site_icon(),
		);

		// Problems first, most serious at the top.
		$order = array(
			'critical' => 0,
			'warning'  => 1,
			'good'     => 2,
		);
		usort(
			$checks,
			function ( $a, $b ) use ( $order ) {
				return $order[ $a['status'] ] - $order[ $b['status'] ];
			}
		);

		return $checks;
	}

	/**
	 * Count problems by status.
	 *
	 * @param array $checks Result of run().
	 * @return array{critical: int, warning: int, good: int}
	 */
	public static function counts( array $checks ) {
		$counts = array(
			'critical' => 0,
			'warning'  => 0,
			'good'     => 0,
		);

		foreach ( $checks as $check ) {
			++$counts[ $check['status'] ];
		}

		return $counts;
	}

	/**
	 * Build one result.
	 *
	 * @param string $id           Check ID.
	 * @param string $label        Short title.
	 * @param string $status       good, warning or critical.
	 * @param string $message      Explanation.
	 * @param string $action_url   Where to fix it (optional).
	 * @param string $action_label Link text (optional).
	 * @return array
	 */
	private static function result( $id, $label, $status, $message, $action_url = '', $action_label = '' ) {
		return compact( 'id', 'label', 'status', 'message', 'action_url', 'action_label' );
	}

	/** Settings > Reading > "Discourage search engines from indexing this site". */
	private static function search_visibility() {
		if ( '0' === (string) get_option( 'blog_public' ) ) {
			return self::result(
				'search_visibility',
				__( 'Search engines are blocked', 'makeitflow-site-audit' ),
				'critical',
				__( '"Discourage search engines from indexing this site" is switched on, so Google and Bing are asked not to index any page. Switch it off unless this is a staging site.', 'makeitflow-site-audit' ),
				admin_url( 'options-reading.php' ),
				__( 'Reading settings', 'makeitflow-site-audit' )
			);
		}

		return self::result( 'search_visibility', __( 'Search engines may index the site', 'makeitflow-site-audit' ), 'good', __( 'Search engine visibility is on.', 'makeitflow-site-audit' ) );
	}

	/** Both addresses on HTTPS and on the same host. */
	private static function https() {
		$home    = (string) get_option( 'home' );
		$siteurl = (string) get_option( 'siteurl' );
		$h_host  = strtolower( (string) wp_parse_url( $home, PHP_URL_HOST ) );
		$s_host  = strtolower( (string) wp_parse_url( $siteurl, PHP_URL_HOST ) );

		if ( 'https' !== wp_parse_url( $home, PHP_URL_SCHEME ) || 'https' !== wp_parse_url( $siteurl, PHP_URL_SCHEME ) ) {
			return self::result(
				'https',
				__( 'Site address does not use HTTPS', 'makeitflow-site-audit' ),
				'critical',
				__( 'Your WordPress Address or Site Address starts with http://. Browsers mark such sites "Not secure" and search engines prefer HTTPS. Install an SSL certificate (most hosts offer one free), then change both addresses to https://.', 'makeitflow-site-audit' ),
				admin_url( 'options-general.php' ),
				__( 'General settings', 'makeitflow-site-audit' )
			);
		}

		if ( $h_host !== $s_host ) {
			return self::result(
				'https',
				__( 'WordPress and site addresses differ', 'makeitflow-site-audit' ),
				'warning',
				/* translators: 1: site address host, 2: WordPress address host. */
				sprintf( __( 'Your Site Address uses %1$s but your WordPress Address uses %2$s. Unless this is intentional, pick one host so links, cookies and redirects stay consistent.', 'makeitflow-site-audit' ), $h_host, $s_host ),
				admin_url( 'options-general.php' ),
				__( 'General settings', 'makeitflow-site-audit' )
			);
		}

		return self::result( 'https', __( 'HTTPS is used consistently', 'makeitflow-site-audit' ), 'good', __( 'Both site addresses use HTTPS on the same host.', 'makeitflow-site-audit' ) );
	}

	/** Plain ?p=123 permalinks. */
	private static function permalinks() {
		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			return self::result(
				'permalinks',
				__( 'Plain permalinks', 'makeitflow-site-audit' ),
				'warning',
				__( 'Your URLs look like ?p=123. Readable URLs such as /sample-post/ are clearer for visitors and search results. Choose "Post name" unless you have a reason not to.', 'makeitflow-site-audit' ),
				admin_url( 'options-permalink.php' ),
				__( 'Permalink settings', 'makeitflow-site-audit' )
			);
		}

		return self::result( 'permalinks', __( 'Readable permalinks', 'makeitflow-site-audit' ), 'good', __( 'Your URLs use a readable permalink structure.', 'makeitflow-site-audit' ) );
	}

	/** Name of an active SEO plugin that provides its own sitemap, if any. */
	private static function seo_plugin() {
		if ( defined( 'WPSEO_VERSION' ) ) {
			return 'Yoast SEO';
		}
		if ( class_exists( 'RankMath' ) ) {
			return 'Rank Math';
		}
		if ( defined( 'AIOSEO_VERSION' ) ) {
			return 'All in One SEO';
		}
		if ( defined( 'SEOPRESS_VERSION' ) ) {
			return 'SEOPress';
		}
		if ( defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) {
			return 'The SEO Framework';
		}

		return '';
	}

	/** XML sitemap: WordPress core's, or one from an SEO plugin. */
	private static function sitemap() {
		$core = function_exists( 'wp_sitemaps_get_server' ) && wp_sitemaps_get_server()->sitemaps_enabled();

		if ( $core ) {
			return self::result(
				'sitemap',
				__( 'XML sitemap is available', 'makeitflow-site-audit' ),
				'good',
				__( 'WordPress publishes a sitemap that search engines can read. Submit it in Google Search Console and Bing Webmaster Tools.', 'makeitflow-site-audit' ),
				get_sitemap_url( 'index' ),
				__( 'View sitemap', 'makeitflow-site-audit' )
			);
		}

		$seo = self::seo_plugin();

		if ( '' !== $seo ) {
			/* translators: %s: SEO plugin name. */
			return self::result( 'sitemap', __( 'XML sitemap is handled by your SEO plugin', 'makeitflow-site-audit' ), 'good', sprintf( __( '%s provides the sitemap. Make sure it is enabled in its settings.', 'makeitflow-site-audit' ), $seo ) );
		}

		return self::result(
			'sitemap',
			__( 'No XML sitemap found', 'makeitflow-site-audit' ),
			'warning',
			__( 'WordPress\'s built-in sitemap is turned off (search engine visibility or another plugin can disable it) and no SEO plugin sitemap was detected. A sitemap helps search engines find every page.', 'makeitflow-site-audit' )
		);
	}

	/** robots.txt: a real file, or the one WordPress serves itself. */
	private static function robots() {
		$home_path = (string) wp_parse_url( home_url(), PHP_URL_PATH );
		$in_root   = '' === trim( $home_path, '/' );

		if ( $in_root && file_exists( ABSPATH . 'robots.txt' ) ) {
			return self::result( 'robots', __( 'robots.txt file exists', 'makeitflow-site-audit' ), 'good', __( 'A robots.txt file is in your WordPress folder. Check that it does not block pages you want found.', 'makeitflow-site-audit' ), home_url( '/robots.txt' ), __( 'View robots.txt', 'makeitflow-site-audit' ) );
		}

		if ( ! $in_root ) {
			return self::result(
				'robots',
				__( 'robots.txt must live at the domain root', 'makeitflow-site-audit' ),
				'warning',
				__( 'WordPress runs in a subfolder, so it cannot serve /robots.txt itself. Make sure a robots.txt file exists at the root of your domain.', 'makeitflow-site-audit' )
			);
		}

		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			return self::result(
				'robots',
				__( 'robots.txt may be missing', 'makeitflow-site-audit' ),
				'warning',
				__( 'There is no robots.txt file, and with plain permalinks WordPress usually cannot serve its virtual one. Switching to readable permalinks fixes this.', 'makeitflow-site-audit' ),
				admin_url( 'options-permalink.php' ),
				__( 'Permalink settings', 'makeitflow-site-audit' )
			);
		}

		return self::result( 'robots', __( 'robots.txt is served by WordPress', 'makeitflow-site-audit' ), 'good', __( 'WordPress generates a virtual robots.txt that points to your sitemap.', 'makeitflow-site-audit' ), home_url( '/robots.txt' ), __( 'View robots.txt', 'makeitflow-site-audit' ) );
	}

	/** PHP errors printed on public pages. */
	private static function debug_display() {
		$debug   = defined( 'WP_DEBUG' ) && WP_DEBUG;
		$display = ! defined( 'WP_DEBUG_DISPLAY' ) || WP_DEBUG_DISPLAY;

		if ( $debug && $display ) {
			return self::result(
				'debug_display',
				__( 'Errors are shown to visitors', 'makeitflow-site-audit' ),
				'critical',
				__( 'WP_DEBUG is on and WP_DEBUG_DISPLAY is not off, so PHP notices and errors can appear on your pages. They look broken and can reveal file paths. In wp-config.php set WP_DEBUG_DISPLAY to false (and use WP_DEBUG_LOG to keep a log instead).', 'makeitflow-site-audit' )
			);
		}

		return self::result( 'debug_display', __( 'Errors are hidden from visitors', 'makeitflow-site-audit' ), 'good', __( 'Debug output is not displayed on your pages.', 'makeitflow-site-audit' ) );
	}

	/** An account with the guessable login "admin". */
	private static function admin_username() {
		$user = get_user_by( 'login', 'admin' );

		if ( $user && user_can( $user, 'manage_options' ) ) {
			return self::result(
				'admin_username',
				__( 'An administrator is called "admin"', 'makeitflow-site-audit' ),
				'warning',
				__( 'Automated login attacks try the username "admin" first. Create a new administrator with a less obvious username, log in with it, and delete the old account (WordPress lets you attribute its content to the new one).', 'makeitflow-site-audit' ),
				admin_url( 'users.php' ),
				__( 'Users', 'makeitflow-site-audit' )
			);
		}

		return self::result( 'admin_username', __( 'No administrator is called "admin"', 'makeitflow-site-audit' ), 'good', __( 'The easiest username to guess is not in use by an administrator.', 'makeitflow-site-audit' ) );
	}

	/** PHP branch still supported upstream. */
	private static function php_version() {
		$version = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;

		if ( version_compare( $version, self::PHP_SUPPORTED, '<' ) ) {
			return self::result(
				'php_version',
				/* translators: %s: PHP version, e.g. 7.4. */
				sprintf( __( 'PHP %s is out of date', 'makeitflow-site-audit' ), $version ),
				'warning',
				/* translators: %s: oldest supported PHP version. */
				sprintf( __( 'This PHP version no longer receives security fixes. Ask your host to move the site to PHP %s or newer; newer versions are also faster.', 'makeitflow-site-audit' ), self::PHP_SUPPORTED ),
				admin_url( 'site-health.php' ),
				__( 'Site Health', 'makeitflow-site-audit' )
			);
		}

		/* translators: %s: PHP version. */
		return self::result( 'php_version', sprintf( __( 'PHP %s is supported', 'makeitflow-site-audit' ), $version ), 'good', __( 'Your PHP version still receives security fixes.', 'makeitflow-site-audit' ) );
	}

	/** WordPress core update waiting, from the update data WordPress already fetched. */
	private static function wp_version() {
		$updates = get_core_updates( array( 'dismissed' => false ) );
		$version = get_bloginfo( 'version' );

		if ( is_array( $updates ) && ! empty( $updates[0] ) && isset( $updates[0]->response ) && 'upgrade' === $updates[0]->response ) {
			return self::result(
				'wp_version',
				/* translators: %s: available WordPress version. */
				sprintf( __( 'WordPress %s is available', 'makeitflow-site-audit' ), $updates[0]->current ),
				'warning',
				/* translators: %s: installed WordPress version. */
				sprintf( __( 'You are running WordPress %s. Updates fix security issues; back up and update soon.', 'makeitflow-site-audit' ), $version ),
				admin_url( 'update-core.php' ),
				__( 'Updates', 'makeitflow-site-audit' )
			);
		}

		/* translators: %s: installed WordPress version. */
		return self::result( 'wp_version', sprintf( __( 'WordPress %s is up to date', 'makeitflow-site-audit' ), $version ), 'good', __( 'No WordPress update is waiting.', 'makeitflow-site-audit' ) );
	}

	/** Plugin and theme updates waiting. */
	private static function pending_updates() {
		$plugins = function_exists( 'get_plugin_updates' ) ? count( get_plugin_updates() ) : 0;
		$themes  = function_exists( 'get_theme_updates' ) ? count( get_theme_updates() ) : 0;

		if ( $plugins + $themes > 0 ) {
			return self::result(
				'pending_updates',
				/* translators: %d: number of updates. */
				sprintf( _n( '%d plugin or theme update waiting', '%d plugin and theme updates waiting', $plugins + $themes, 'makeitflow-site-audit' ), $plugins + $themes ),
				'warning',
				/* translators: 1: number of plugin updates, 2: number of theme updates. */
				sprintf( __( '%1$d plugin and %2$d theme updates are available. Outdated extensions are the most common way WordPress sites get hacked.', 'makeitflow-site-audit' ), $plugins, $themes ),
				admin_url( 'update-core.php' ),
				__( 'Updates', 'makeitflow-site-audit' )
			);
		}

		return self::result( 'pending_updates', __( 'Plugins and themes are up to date', 'makeitflow-site-audit' ), 'good', __( 'No plugin or theme update is waiting.', 'makeitflow-site-audit' ) );
	}

	/** Site icon (favicon). */
	private static function site_icon() {
		if ( ! has_site_icon() ) {
			return self::result(
				'site_icon',
				__( 'No site icon', 'makeitflow-site-audit' ),
				'warning',
				__( 'Browsers, bookmarks and Google\'s mobile results show a site icon next to your name. Add a square image of at least 512 × 512 pixels.', 'makeitflow-site-audit' ),
				admin_url( 'options-general.php' ),
				__( 'General settings', 'makeitflow-site-audit' )
			);
		}

		return self::result( 'site_icon', __( 'Site icon is set', 'makeitflow-site-audit' ), 'good', __( 'Your site has an icon for browser tabs and search results.', 'makeitflow-site-audit' ) );
	}
}
