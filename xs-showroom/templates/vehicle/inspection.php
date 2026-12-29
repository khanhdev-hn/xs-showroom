<?php
// File: xs-showroom/templates/vehicle/inspection.php
/**
 * Phiếu kiểm tra chất lượng (xe cũ), có bản in bằng CSS print. Biến: int $vehicle_id.
 */
defined( 'ABSPATH' ) || exit;

$vehicle_id = isset( $vehicle_id ) ? (int) $vehicle_id : 0;
$data       = XS_Vehicle::inspection( $vehicle_id );
if ( ! $data ) {
	return;
}
$overall = (float) ( $data['overall'] ?? 0 );
?>
<section class="xs-inspection" id="xs-inspection">
	<header class="xs-inspection__head">
		<div>
			<h3><?php esc_html_e( 'Phiếu kiểm tra chất lượng', 'xs' ); ?></h3>
			<p class="xs-inspection__sub"><?php echo esc_html( get_the_title( $vehicle_id ) ); ?></p>
			<?php if ( ! empty( $data['inspector'] ) || ! empty( $data['date'] ) ) : ?>
				<p class="xs-inspection__sub">
					<?php
					$bits = array();
					if ( ! empty( $data['inspector'] ) ) {
						/* translators: %s: tên người kiểm tra */
						$bits[] = sprintf( __( 'Người kiểm tra: %s', 'xs' ), $data['inspector'] );
					}
					if ( ! empty( $data['date'] ) ) {
						/* translators: %s: ngày kiểm tra */
						$bits[] = sprintf( __( 'Ngày: %s', 'xs' ), wp_date( 'd/m/Y', strtotime( (string) $data['date'] ) ) );
					}
					echo esc_html( implode( ' — ', $bits ) );
					?>
				</p>
			<?php endif; ?>
		</div>
		<div class="xs-score" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: điểm */ __( 'Điểm tổng %s trên 10', 'xs' ), number_format_i18n( $overall, 1 ) ) ); ?>">
			<span class="xs-score__value"><?php echo esc_html( number_format_i18n( $overall, 1 ) ); ?></span>
			<span class="xs-score__max">/ 10</span>
		</div>
	</header>

	<ul class="xs-checklist">
		<?php foreach ( $data['items'] as $item ) : ?>
			<li>
				<div class="xs-checklist__row">
					<span class="xs-checklist__name"><?php echo esc_html( $item['name'] ); ?></span>
					<span class="xs-checklist__score"><?php echo esc_html( number_format_i18n( (float) $item['score'], 1 ) ); ?></span>
				</div>
				<div class="xs-bar" role="presentation"><span style="width:<?php echo esc_attr( (string) ( (float) $item['score'] * 10 ) ); ?>%"></span></div>
				<?php if ( ! empty( $item['note'] ) ) : ?>
					<p class="xs-checklist__note"><?php echo esc_html( $item['note'] ); ?></p>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php if ( ! empty( $data['comment'] ) ) : ?>
		<div class="xs-inspection__comment">
			<h4><?php esc_html_e( 'Nhận xét chung', 'xs' ); ?></h4>
			<p><?php echo nl2br( esc_html( $data['comment'] ) ); ?></p>
		</div>
	<?php endif; ?>

	<button type="button" class="xs-btn xs-btn--outline xs-no-print" data-xs-print>
		<?php echo XS_Helpers::icon( 'print', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php esc_html_e( 'In phiếu kiểm tra', 'xs' ); ?>
	</button>
</section>
