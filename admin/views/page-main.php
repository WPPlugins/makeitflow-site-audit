<?php
/**
 * Main "Make It Flow" page.
 *
 * @package MakeItFlowSiteAudit
 *
 * @var array|null $connection Stored connection.
 * @var mixed      $audit      Stored last audit.
 * @var array      $checks     Local check results.
 * @var array      $counts     Local check counts.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// An audit still "running" after 20 minutes was abandoned (closed tab, lost token): offer a fresh run instead of polling forever.
$mifsa_running = is_array( $audit ) && in_array( $audit['status'], array( 'queued', 'running' ), true );
$mifsa_stale   = $mifsa_running && ( time() - ( isset( $audit['fetched_at'] ) ? (int) $audit['fetched_at'] : 0 ) ) > 20 * MINUTE_IN_SECONDS;
$mifsa_total   = count( $checks );
$mifsa_issues  = (int) $counts['critical'] + (int) $counts['warning'];
$mifsa_good    = $mifsa_total - $mifsa_issues;

$mifsa_status_labels = array(
	'critical' => __( 'Critical', 'makeitflow-site-audit' ),
	'warning'  => __( 'Recommended', 'makeitflow-site-audit' ),
	'good'     => __( 'Good', 'makeitflow-site-audit' ),
);
?>
<div class="wrap mifsa-wrap">
	<h1 class="mifsa-title"><?php esc_html_e( 'Make It Flow Site Audit', 'makeitflow-site-audit' ); ?></h1>
	<?php self::render_flash(); ?>

	<div class="mifsa-grid">
		<section class="mifsa-card mifsa-audit-card">
			<div class="mifsa-card-head">
				<h2><?php esc_html_e( 'Full website audit', 'makeitflow-site-audit' ); ?></h2>
				<p><?php esc_html_e( 'Speed, SEO, security, email and DNS checks of your home page, run by Make It Flow, with the exact fix for each issue.', 'makeitflow-site-audit' ); ?></p>
			</div>

			<?php if ( ! $connection ) : ?>
				<div class="mifsa-connect">
					<p><?php esc_html_e( 'Connect a free Make It Flow account to run the full audit from here. The free plan includes several audits a day and needs no card.', 'makeitflow-site-audit' ); ?></p>
					<?php self::render_connect_button(); ?>
					<?php if ( ! mifsa_site_is_public() ) : ?>
						<p class="mifsa-muted"><?php esc_html_e( 'This looks like a local or private site. The full audit needs an address that can be reached from the internet.', 'makeitflow-site-audit' ); ?></p>
					<?php endif; ?>
					<p class="mifsa-muted">
						<?php esc_html_e( 'Connecting opens makeitflow.si in this window. Your site sends its address to Make It Flow only when you connect or run an audit.', 'makeitflow-site-audit' ); ?>
						<a href="<?php echo esc_url( mifsa_site_link( '/wordpress-plugin', 'privacy' ) . '#privacy' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'What is sent', 'makeitflow-site-audit' ); ?></a>
					</p>
				</div>
			<?php else : ?>
				<div class="mifsa-actions">
					<button type="button" class="button button-primary" id="mifsa-run" data-force="0"><?php esc_html_e( 'Run audit', 'makeitflow-site-audit' ); ?></button>
					<?php if ( is_array( $audit ) && 'completed' === $audit['status'] ) : ?>
						<button type="button" class="button" id="mifsa-rerun" data-force="1"><?php esc_html_e( 'Run a fresh audit', 'makeitflow-site-audit' ); ?></button>
					<?php endif; ?>
					<span class="mifsa-muted">
						<?php
						/* translators: %s: account email. */
						printf( esc_html__( 'Connected as %s', 'makeitflow-site-audit' ), esc_html( $connection['email'] ) );
						?>
					</span>
				</div>
				<p class="mifsa-progress" id="mifsa-progress" role="status" aria-live="polite" hidden></p>
				<div id="mifsa-result" data-poll="<?php echo esc_attr( $mifsa_running && ! $mifsa_stale ? '1' : '0' ); ?>">
					<?php
					if ( $mifsa_stale ) {
						echo '<p class="mifsa-muted">' . esc_html__( 'The last audit did not finish. Click Run audit to start a new one.', 'makeitflow-site-audit' ) . '</p>';
					} elseif ( is_array( $audit ) ) {
						self::render_audit( $audit );
					} else {
						echo '<p class="mifsa-muted">' . esc_html__( 'No audit yet. Click Run audit to check your site.', 'makeitflow-site-audit' ) . '</p>';
					}
					?>
				</div>
			<?php endif; ?>
		</section>

		<aside class="mifsa-card mifsa-side">
			<h2><?php esc_html_e( 'More free tools', 'makeitflow-site-audit' ); ?></h2>
			<p><?php esc_html_e( 'Make It Flow has free SEO, speed, DNS and email tools you can run on any site.', 'makeitflow-site-audit' ); ?></p>
			<p><a class="button" href="<?php echo esc_url( mifsa_site_link( '/tools', 'sidebar' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Browse free tools', 'makeitflow-site-audit' ); ?></a></p>
			<p class="mifsa-muted"><a href="<?php echo esc_url( mifsa_settings_url() ); ?>"><?php esc_html_e( 'Plugin settings', 'makeitflow-site-audit' ); ?></a></p>
		</aside>
	</div>

	<section class="mifsa-card">
		<div class="mifsa-card-head">
			<h2><?php esc_html_e( 'WordPress health checks', 'makeitflow-site-audit' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: 1: number of critical issues, 2: number of recommendations. */
					esc_html__( 'Instant checks of this install. No account needed, nothing is sent anywhere. %1$d critical, %2$d recommended.', 'makeitflow-site-audit' ),
					(int) $counts['critical'],
					(int) $counts['warning']
				);
				?>
			</p>
		</div>
		<div class="mifsa-filter" role="group" aria-label="<?php esc_attr_e( 'Filter checks', 'makeitflow-site-audit' ); ?>" data-default="<?php echo esc_attr( $mifsa_issues > 0 ? 'issues' : 'all' ); ?>">
			<button type="button" class="mifsa-filter-btn" data-filter="issues" aria-pressed="false"<?php disabled( 0, $mifsa_issues ); ?>>
				<?php esc_html_e( 'To fix', 'makeitflow-site-audit' ); ?> <span class="mifsa-count"><?php echo (int) $mifsa_issues; ?></span>
			</button>
			<button type="button" class="mifsa-filter-btn mifsa-filter-btn--critical" data-filter="critical" aria-pressed="false"<?php disabled( 0, (int) $counts['critical'] ); ?>>
				<?php echo esc_html( $mifsa_status_labels['critical'] ); ?> <span class="mifsa-count"><?php echo (int) $counts['critical']; ?></span>
			</button>
			<button type="button" class="mifsa-filter-btn mifsa-filter-btn--warning" data-filter="warning" aria-pressed="false"<?php disabled( 0, (int) $counts['warning'] ); ?>>
				<?php echo esc_html( $mifsa_status_labels['warning'] ); ?> <span class="mifsa-count"><?php echo (int) $counts['warning']; ?></span>
			</button>
			<button type="button" class="mifsa-filter-btn mifsa-filter-btn--good" data-filter="good" aria-pressed="false"<?php disabled( 0, $mifsa_good ); ?>>
				<?php echo esc_html( $mifsa_status_labels['good'] ); ?> <span class="mifsa-count"><?php echo (int) $mifsa_good; ?></span>
			</button>
			<button type="button" class="mifsa-filter-btn" data-filter="all" aria-pressed="false">
				<?php esc_html_e( 'All', 'makeitflow-site-audit' ); ?> <span class="mifsa-count"><?php echo (int) $mifsa_total; ?></span>
			</button>
		</div>
		<ul class="mifsa-checks">
			<?php foreach ( $checks as $mifsa_check ) : ?>
				<li class="mifsa-check mifsa-check--<?php echo esc_attr( $mifsa_check['status'] ); ?>" data-status="<?php echo esc_attr( $mifsa_check['status'] ); ?>">
					<span class="mifsa-badge mifsa-badge--<?php echo esc_attr( $mifsa_check['status'] ); ?>"><?php echo esc_html( $mifsa_status_labels[ $mifsa_check['status'] ] ); ?></span>
					<div class="mifsa-check-body">
						<strong><?php echo esc_html( $mifsa_check['label'] ); ?></strong>
						<p><?php echo esc_html( $mifsa_check['message'] ); ?></p>
						<?php if ( '' !== $mifsa_check['action_url'] ) : ?>
							<a href="<?php echo esc_url( $mifsa_check['action_url'] ); ?>"><?php echo esc_html( $mifsa_check['action_label'] ); ?></a>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( $mifsa_issues > 0 && $mifsa_good > 0 ) : ?>
			<p class="mifsa-passed-note" id="mifsa-passed-note">
				<button type="button" class="button-link" data-filter="all">
					<?php
					/* translators: %d: number of checks that passed. */
					printf( esc_html( _n( 'Show %d passed check', 'Show %d passed checks', $mifsa_good, 'makeitflow-site-audit' ) ), (int) $mifsa_good );
					?>
				</button>
			</p>
		<?php endif; ?>
	</section>
</div>
