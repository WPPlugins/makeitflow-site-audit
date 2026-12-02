<?php
/**
 * One audit result: score, category grades and top issues with fixes.
 *
 * @package MakeItFlowSiteAudit
 *
 * @var array $audit Stored audit (see MIFSA_Admin::clean_audit()).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mifsa_report = '' !== $audit['report_url']
	? add_query_arg(
		array(
			'utm_source'   => 'wordpress-plugin',
			'utm_medium'   => 'plugin',
			'utm_campaign' => 'full-report',
		),
		$audit['report_url']
	)
	: '';
$mifsa_when   = isset( $audit['fetched_at'] ) ? (int) $audit['fetched_at'] : 0;
$mifsa_done   = strtotime( $audit['completed_at'] );
?>
<div class="mifsa-audit" data-status="<?php echo esc_attr( $audit['status'] ); ?>">
	<?php if ( in_array( $audit['status'], array( 'queued', 'running' ), true ) ) : ?>
		<p class="mifsa-muted"><span class="spinner is-active mifsa-spinner"></span><?php esc_html_e( 'Auditing your site. This usually takes 30 to 90 seconds…', 'makeitflow-site-audit' ); ?></p>

	<?php elseif ( 'failed' === $audit['status'] ) : ?>
		<div class="notice notice-error inline"><p>
			<?php esc_html_e( 'The audit could not be completed.', 'makeitflow-site-audit' ); ?>
			<?php echo esc_html( $audit['failure'] ); ?>
		</p></div>

	<?php else : ?>
		<div class="mifsa-score-row">
			<div class="mifsa-score mifsa-score--<?php echo esc_attr( self::band( $audit['score'] ) ); ?>">
				<span class="mifsa-score-num"><?php echo null === $audit['score'] ? '–' : esc_html( (string) $audit['score'] ); ?></span>
				<span class="mifsa-score-grade">
					<?php
					/* translators: %s: letter grade. */
					printf( esc_html__( 'Grade %s', 'makeitflow-site-audit' ), esc_html( $audit['grade'] ) );
					?>
				</span>
			</div>
			<div class="mifsa-score-meta">
				<?php if ( ! empty( $audit['summary'] ) ) : ?>
					<p>
						<?php
						printf(
							/* translators: 1: critical issues, 2: improvements, 3: passed checks. */
							esc_html__( '%1$d critical · %2$d to improve · %3$d passed', 'makeitflow-site-audit' ),
							(int) $audit['summary']['critical'],
							(int) $audit['summary']['improve'],
							(int) $audit['summary']['passed']
						);
						?>
					</p>
				<?php endif; ?>
				<p class="mifsa-muted">
					<?php
					if ( $mifsa_done ) {
						/* translators: %s: time ago, e.g. "5 mins". */
						printf( esc_html__( 'Audited %s ago', 'makeitflow-site-audit' ), esc_html( human_time_diff( $mifsa_done ) ) );
					} elseif ( $mifsa_when ) {
						/* translators: %s: time ago, e.g. "5 mins". */
						printf( esc_html__( 'Checked %s ago', 'makeitflow-site-audit' ), esc_html( human_time_diff( $mifsa_when ) ) );
					}
					?>
				</p>
				<?php if ( $mifsa_report ) : ?>
					<p><a class="button" href="<?php echo esc_url( $mifsa_report ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View full report', 'makeitflow-site-audit' ); ?></a></p>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( ! empty( $audit['categories'] ) ) : ?>
			<ul class="mifsa-cats">
				<?php foreach ( $audit['categories'] as $mifsa_cat ) : ?>
					<li class="mifsa-cat mifsa-cat--<?php echo esc_attr( self::band( $mifsa_cat['score'] ) ); ?>">
						<span class="mifsa-cat-label"><?php echo esc_html( $mifsa_cat['label'] ); ?></span>
						<span class="mifsa-cat-grade"><?php echo '' === $mifsa_cat['grade'] ? '–' : esc_html( $mifsa_cat['grade'] ); ?></span>
						<span class="mifsa-cat-score"><?php echo null === $mifsa_cat['score'] ? esc_html__( 'n/a', 'makeitflow-site-audit' ) : esc_html( $mifsa_cat['score'] . '/100' ); ?></span>
						<?php if ( ! $mifsa_cat['counted'] ) : ?>
							<span class="mifsa-cat-note"><?php esc_html_e( 'not in overall score', 'makeitflow-site-audit' ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<h3><?php esc_html_e( 'Top issues to fix', 'makeitflow-site-audit' ); ?></h3>
		<?php if ( empty( $audit['issues'] ) ) : ?>
			<p><?php esc_html_e( 'No issues found. Nice work.', 'makeitflow-site-audit' ); ?></p>
		<?php else : ?>
			<ol class="mifsa-issues">
				<?php foreach ( $audit['issues'] as $mifsa_issue ) : ?>
					<li class="mifsa-issue">
						<div class="mifsa-issue-head">
							<span class="mifsa-badge mifsa-badge--<?php echo esc_attr( 'fail' === $mifsa_issue['status'] ? 'critical' : 'warning' ); ?>">
								<?php echo 'fail' === $mifsa_issue['status'] ? esc_html__( 'Critical', 'makeitflow-site-audit' ) : esc_html__( 'Improve', 'makeitflow-site-audit' ); ?>
							</span>
							<strong><?php echo esc_html( $mifsa_issue['label'] ); ?></strong>
							<span class="mifsa-muted"><?php echo esc_html( $mifsa_issue['category'] ); ?></span>
						</div>
						<?php if ( '' !== $mifsa_issue['advice'] ) : ?>
							<p><?php echo esc_html( $mifsa_issue['advice'] ); ?></p>
						<?php endif; ?>
						<?php if ( $mifsa_issue['fix'] && ( '' !== $mifsa_issue['fix']['value'] || ! empty( $mifsa_issue['fix']['snippets'] ) ) ) : ?>
							<div class="mifsa-fix">
								<?php if ( '' !== $mifsa_issue['fix']['value'] ) : ?>
									<div class="mifsa-code">
										<span class="mifsa-code-label"><?php echo esc_html( '' !== $mifsa_issue['fix']['label'] ? $mifsa_issue['fix']['label'] : __( 'Fix', 'makeitflow-site-audit' ) ); ?></span>
										<pre><code><?php echo esc_html( $mifsa_issue['fix']['value'] ); ?></code></pre>
										<button type="button" class="button button-small mifsa-copy"><?php esc_html_e( 'Copy', 'makeitflow-site-audit' ); ?></button>
									</div>
								<?php endif; ?>
								<?php foreach ( $mifsa_issue['fix']['snippets'] as $mifsa_name => $mifsa_snippet ) : ?>
									<div class="mifsa-code">
										<span class="mifsa-code-label"><?php echo esc_html( $mifsa_name ); ?></span>
										<pre><code><?php echo esc_html( $mifsa_snippet ); ?></code></pre>
										<button type="button" class="button button-small mifsa-copy"><?php esc_html_e( 'Copy', 'makeitflow-site-audit' ); ?></button>
									</div>
								<?php endforeach; ?>
								<?php if ( '' !== $mifsa_issue['fix']['note'] ) : ?>
									<p class="mifsa-muted"><?php echo esc_html( $mifsa_issue['fix']['note'] ); ?></p>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
			<?php if ( $mifsa_report ) : ?>
				<p><a href="<?php echo esc_url( $mifsa_report ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See every check in the full report on Make It Flow', 'makeitflow-site-audit' ); ?></a></p>
			<?php endif; ?>
		<?php endif; ?>
	<?php endif; ?>
</div>
