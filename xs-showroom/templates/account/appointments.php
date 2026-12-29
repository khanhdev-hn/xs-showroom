<?php
// File: xs-showroom/templates/account/appointments.php
/**
 * Mục "Lịch hẹn" trong tài khoản. Biến: object[] $appointments (đã lọc theo người dùng hiện tại).
 */
defined( 'ABSPATH' ) || exit;

$types    = XS_Schedule::types();
$statuses = XS_Schedule::statuses();
$now      = current_datetime();
?>
<div class="xs-appts">
	<h2><?php esc_html_e( 'Lịch hẹn của tôi', 'xs' ); ?></h2>
	<?php if ( ! $appointments ) : ?>
		<div class="xs-empty">
			<?php echo XS_Helpers::icon( 'pin', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p><strong><?php esc_html_e( 'Bạn chưa có lịch hẹn nào.', 'xs' ); ?></strong></p>
			<a class="xs-btn xs-btn--primary" href="<?php echo esc_url( XS_Pages::url( 'xe-may' ) ); ?>"><?php esc_html_e( 'Chọn xe để đặt lịch xem', 'xs' ); ?></a>
		</div>
	<?php else : ?>
		<ul class="xs-appts__list">
			<?php foreach ( $appointments as $a ) : ?>
				<?php
				$starts     = XS_Schedule::starts_at( $a );
				$cancelable = in_array( $a->status, array( 'pending', 'confirmed' ), true ) && $starts && $starts >= $now->modify( '+' . XS_Appointment_Service::CUSTOMER_CANCEL_MIN . ' minutes' );
				?>
				<li class="xs-appt is-<?php echo esc_attr( $a->status ); ?>">
					<div class="xs-appt__head">
						<strong><?php echo esc_html( $types[ $a->type ] ?? $a->type ); ?></strong>
						<span class="xs-badge is-<?php echo esc_attr( $a->status ); ?>"><?php echo esc_html( $statuses[ $a->status ] ?? $a->status ); ?></span>
					</div>
					<p class="xs-appt__when"><?php echo esc_html( XS_Appointment_Service::when_label( $a ) ); ?></p>
					<?php $what = XS_Appointment_Service::target_label( $a ); ?>
					<?php if ( $what ) : ?><p class="xs-appt__what"><?php echo esc_html( $what ); ?></p><?php endif; ?>
					<?php if ( $a->note ) : ?><p class="xs-hint"><?php echo esc_html( $a->note ); ?></p><?php endif; ?>
					<?php if ( $cancelable ) : ?>
						<form method="post" action="<?php echo esc_url( wc_get_account_endpoint_url( 'lich-hen' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Bạn chắc chắn muốn hủy lịch hẹn này?', 'xs' ) ); ?>');">
							<input type="hidden" name="xs_action" value="cancel_appointment" />
							<input type="hidden" name="appointment_id" value="<?php echo esc_attr( (string) $a->id ); ?>" />
							<?php wp_nonce_field( 'xs_cancel_appt_' . (int) $a->id, 'xs_nonce' ); ?>
							<button type="submit" class="xs-btn xs-btn--ghost"><?php esc_html_e( 'Hủy lịch', 'xs' ); ?></button>
						</form>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
