<?php
// File: xs-showroom/templates/account/buyback.php
/** Mục "Yêu cầu thu mua" trong tài khoản. Biến: object[] $requests. */
defined( 'ABSPATH' ) || exit;
?>
<div class="xs-buyback-mine">
	<h2><?php esc_html_e( 'Yêu cầu thu mua của tôi', 'xs' ); ?></h2>
	<?php if ( ! $requests ) : ?>
		<div class="xs-empty">
			<?php echo XS_Helpers::icon( 'bike', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p><strong><?php esc_html_e( 'Bạn chưa gửi yêu cầu thu mua nào.', 'xs' ); ?></strong></p>
			<a class="xs-btn xs-btn--primary" href="<?php echo esc_url( XS_Pages::url( 'thu-mua-xe' ) ); ?>"><?php esc_html_e( 'Gửi yêu cầu thu mua', 'xs' ); ?></a>
		</div>
	<?php else : ?>
		<ul class="xs-appts__list">
			<?php foreach ( $requests as $r ) : ?>
				<li class="xs-appt is-<?php echo esc_attr( $r->status ); ?>">
					<div class="xs-appt__head">
						<strong><?php echo esc_html( trim( $r->brand . ' ' . $r->model ) ); ?></strong>
						<span class="xs-badge"><?php echo esc_html( XS_Buyback_Service::statuses()[ $r->status ] ?? $r->status ); ?></span>
					</div>
					<p class="xs-hint"><?php echo esc_html( sprintf( '%s · %s km · %s', $r->year ?: '—', $r->km ? XS_Helpers::number( (int) $r->km ) : '—', $r->plate ?: '—' ) ); ?></p>
					<?php if ( $r->appointment_id ) : ?>
						<?php $appt = XS_Appointment_Service::get( (int) $r->appointment_id ); ?>
						<?php if ( $appt ) : ?><p><?php esc_html_e( 'Lịch hẹn kiểm tra:', 'xs' ); ?> <?php echo esc_html( XS_Appointment_Service::when_label( $appt ) ); ?></p><?php endif; ?>
					<?php elseif ( 'new' === $r->status ) : ?>
						<a class="xs-btn xs-btn--outline" href="<?php echo esc_url( add_query_arg( 'yeu_cau', (int) $r->id, XS_Pages::url( 'thu-mua-xe' ) ) ); ?>"><?php esc_html_e( 'Đặt lịch hẹn kiểm tra', 'xs' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
