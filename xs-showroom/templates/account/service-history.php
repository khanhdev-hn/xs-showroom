<?php
// File: xs-showroom/templates/account/service-history.php
/** Lịch sử bảo dưỡng của khách, theo từng xe. Biến: object[] $history. */
defined( 'ABSPATH' ) || exit;
?>
<div class="xs-history">
	<h2><?php esc_html_e( 'Lịch sử bảo dưỡng', 'xs' ); ?></h2>
	<?php if ( ! $history ) : ?>
		<div class="xs-empty">
			<?php echo XS_Helpers::icon( 'wrench', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p><strong><?php esc_html_e( 'Chưa có lịch sử bảo dưỡng.', 'xs' ); ?></strong></p>
		</div>
	<?php else : ?>
		<ul class="xs-history__list">
			<?php foreach ( $history as $h ) : ?>
				<?php $vehicle = XS_Customer_Vehicle_Service::get( (int) $h->vehicle_id ); ?>
				<li class="xs-history__item">
					<div class="xs-history__head">
						<strong><?php echo esc_html( wp_date( 'd/m/Y', strtotime( $h->service_date ) ) ); ?></strong>
						<?php if ( $vehicle ) : ?><span class="xs-hint"><?php echo esc_html( XS_Customer_Vehicle_Service::label( $vehicle ) ); ?></span><?php endif; ?>
					</div>
					<p><?php echo esc_html( $h->work_done ); ?></p>
					<?php if ( $h->odometer ) : ?><p class="xs-hint"><?php echo esc_html( sprintf( /* translators: %s: số km */ __( 'Số km khi bảo dưỡng: %s', 'xs' ), XS_Helpers::number( (int) $h->odometer ) ) ); ?></p><?php endif; ?>
					<?php if ( $h->note ) : ?><p class="xs-hint"><?php echo esc_html( $h->note ); ?></p><?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
