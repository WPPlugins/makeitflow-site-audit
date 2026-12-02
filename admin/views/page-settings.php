<?php
/**
 * Settings page: account connection and the usage statistics opt-in.
 *
 * @package MakeItFlowSiteAudit
 *
 * @var array|null $connection Stored connection.
 * @var array      $settings   Plugin settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap mifsa-wrap">
	<h1 class="mifsa-title"><?php esc_html_e( 'Make It Flow Settings', 'makeitflow-site-audit' ); ?></h1>
	<?php self::render_flash(); ?>
	<?php settings_errors(); ?>

	<section class="mifsa-card">
		<h2><?php esc_html_e( 'Make It Flow account', 'makeitflow-site-audit' ); ?></h2>
		<?php if ( $connection ) : ?>
			<p>
				<?php
				printf(
					/* translators: 1: account name, 2: account email, 3: date. */
					esc_html__( 'Connected to %1$s (%2$s) since %3$s.', 'makeitflow-site-audit' ),
					esc_html( $connection['name'] ),
					esc_html( $connection['email'] ),
					esc_html( $connection['connected_at'] ? wp_date( get_option( 'date_format' ), $connection['connected_at'] ) : '–' )
				);
				?>
			</p>
			<p class="mifsa-muted"><?php esc_html_e( 'The access token stored on this site can only start and read audits of this site. It cannot see your other reports or audit other sites.', 'makeitflow-site-audit' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mifsa_disconnect">
				<?php wp_nonce_field( 'mifsa_disconnect' ); ?>
				<button type="submit" class="button"><?php esc_html_e( 'Disconnect', 'makeitflow-site-audit' ); ?></button>
				<a class="button-link" href="<?php echo esc_url( mifsa_site_link( '/dashboard', 'settings' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open your Make It Flow dashboard', 'makeitflow-site-audit' ); ?></a>
			</form>
		<?php else : ?>
			<p><?php esc_html_e( 'Connect a free account to run full audits (speed, SEO, security, email and DNS) from your WordPress dashboard. The local health checks work without an account.', 'makeitflow-site-audit' ); ?></p>
			<?php self::render_connect_button(); ?>
		<?php endif; ?>
	</section>

	<section class="mifsa-card">
		<h2><?php esc_html_e( 'Usage statistics', 'makeitflow-site-audit' ); ?></h2>
		<form method="post" action="options.php">
			<?php settings_fields( 'mifsa_settings_group' ); ?>
			<label for="mifsa-usage-optin">
				<input type="checkbox" id="mifsa-usage-optin" name="mifsa_settings[usage_optin]" value="1" <?php checked( $settings['usage_optin'] ); ?>>
				<?php esc_html_e( 'Share anonymous usage statistics with Make It Flow', 'makeitflow-site-audit' ); ?>
			</label>
			<p class="description">
				<?php esc_html_e( 'Off by default. When on, the plugin sends a one-way hash of your site address (not the address itself), the plugin, WordPress and PHP versions and your site language when it is installed, activated, deactivated or deleted, and once a week. No personal data, content or IP address is stored. It helps us see which versions to support.', 'makeitflow-site-audit' ); ?>
				<a href="<?php echo esc_url( mifsa_site_link( '/privacy', 'settings' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Privacy policy', 'makeitflow-site-audit' ); ?></a>
			</p>
			<?php submit_button( __( 'Save settings', 'makeitflow-site-audit' ) ); ?>
		</form>
	</section>

	<section class="mifsa-card">
		<h2><?php esc_html_e( 'Free tools', 'makeitflow-site-audit' ); ?></h2>
		<p><?php esc_html_e( 'Check headers, DNS, email authentication, page speed and more on any site.', 'makeitflow-site-audit' ); ?></p>
		<p><a class="button" href="<?php echo esc_url( mifsa_site_link( '/tools', 'settings' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Browse free tools on makeitflow.si', 'makeitflow-site-audit' ); ?></a></p>
	</section>
</div>
