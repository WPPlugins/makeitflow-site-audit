<?php
/**
 * Dashboard widget. Reads only stored data: no network request on the dashboard.
 *
 * @package MakeItFlowSiteAudit
 *
 * @var mixed $audit  Stored last audit.
 * @var array $counts Local check counts.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mifsa_has_score = is_array( $audit ) && 'completed' === $audit['status'] && null !== $audit['score'];
?>
<div class="mifsa-widget">
	<?php if ( $mifsa_has_score ) : ?>
		<div class="mifsa-score-row">
			<div class="mifsa-score mifsa-score--small mifsa-score--<?php echo esc_attr( self::band( $audit['score'] ) ); ?>">
				<span class="mifsa-score-num"><?php echo esc_html( (string) $audit['score'] ); ?></span>
				<span class="mifsa-score-grade"><?php echo esc_html( $audit['grade'] ); ?></span>
			</div>
			<ul class="mifsa-widget-cats">
				<?php foreach ( array_slice( $audit['categories'], 0, 5 ) as $mifsa_cat ) : ?>
					<li><span><?php echo esc_html( $mifsa_cat['label'] ); ?></span> <strong><?php echo '' === $mifsa_cat['grade'] ? '–' : esc_html( $mifsa_cat['grade'] ); ?></strong></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php if ( ! empty( $audit['fetched_at'] ) ) : ?>
			<p class="mifsa-muted">
				<?php
				/* translators: %s: time ago. */
				printf( esc_html__( 'Last audit %s ago.', 'makeitflow-site-audit' ), esc_html( human_time_diff( (int) $audit['fetched_at'] ) ) );
				?>
			</p>
		<?php endif; ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Run a full audit of your site (speed, SEO, security, email and DNS) and see the score here.', 'makeitflow-site-audit' ); ?></p>
	<?php endif; ?>

	<p>
		<?php
		if ( $counts['critical'] + $counts['warning'] > 0 ) {
			printf(
				/* translators: 1: critical issues, 2: recommendations. */
				esc_html__( 'WordPress health checks: %1$d critical, %2$d recommended.', 'makeitflow-site-audit' ),
				(int) $counts['critical'],
				(int) $counts['warning']
			);
		} else {
			esc_html_e( 'WordPress health checks: all good.', 'makeitflow-site-audit' );
		}
		?>
	</p>
	<p><a class="button button-primary" href="<?php echo esc_url( mifsa_page_url() ); ?>"><?php echo $mifsa_has_score ? esc_html__( 'Open site audit', 'makeitflow-site-audit' ) : esc_html__( 'Check my site', 'makeitflow-site-audit' ); ?></a></p>
</div>
