<?php
// File: xs-showroom/templates/buyback/schedule.php
/**
 * Bước 2: chọn lịch hẹn kiểm tra xe tại showroom. Biến: int $request_id, string $date, array $slots,
 * string $error, string $min_date, string $max_date.
 */
defined( 'ABSPATH' ) || exit;
$page_url = XS_Pages::url( 'thu-mua-xe' );
?>
<div class="xs-booking" data-xs-booking data-type="<?php echo esc_attr( XS_Schedule::TYPE_BUYBACK ); ?>">
	<h1 class="xs-page__title"><?php esc_html_e( 'Đặt lịch hẹn kiểm tra xe', 'xs' ); ?></h1>
	<div class="xs-notice xs-notice--ok"><?php esc_html_e( 'Đã nhận yêu cầu thu mua. Vui lòng chọn ngày và giờ mang xe đến showroom để kiểm tra.', 'xs' ); ?></div>

	<form class="xs-form xs-booking__date" method="get" action="<?php echo esc_url( $page_url ); ?>" data-xs-date-form>
		<input type="hidden" name="yeu_cau" value="<?php echo esc_attr( (string) $request_id ); ?>" />
		<div class="xs-field">
			<label for="xs-bb-date"><?php esc_html_e( 'Chọn ngày', 'xs' ); ?></label>
			<input type="date" id="xs-bb-date" name="ngay" value="<?php echo esc_attr( $date ); ?>" min="<?php echo esc_attr( $min_date ); ?>" max="<?php echo esc_attr( $max_date ); ?>" required />
		</div>
		<button type="submit" class="xs-btn xs-btn--outline"><?php esc_html_e( 'Xem giờ trống', 'xs' ); ?></button>
	</form>

	<div data-xs-slots-wrap>
		<p class="xs-notice xs-notice--error" data-xs-slots-error role="alert"<?php echo $error ? '' : ' hidden'; ?>><?php echo esc_html( $error ); ?></p>
		<form class="xs-form" method="post" action="<?php echo esc_url( $page_url ); ?>" data-xs-book-form<?php echo $slots ? '' : ' hidden'; ?>>
			<input type="hidden" name="xs_action" value="buyback_schedule" />
			<input type="hidden" name="request_id" value="<?php echo esc_attr( (string) $request_id ); ?>" />
			<input type="hidden" name="xs_date" value="<?php echo esc_attr( $date ); ?>" />
			<?php wp_nonce_field( 'xs_buyback_schedule_' . $request_id, 'xs_nonce' ); ?>
			<fieldset class="xs-fieldset">
				<legend><?php esc_html_e( 'Chọn khung giờ', 'xs' ); ?></legend>
				<div class="xs-slots" data-xs-slots>
					<?php foreach ( $slots as $s ) : ?>
						<label class="xs-slot<?php echo $s['bookable'] ? '' : ' is-disabled'; ?>">
							<input type="radio" name="xs_slot" value="<?php echo esc_attr( $s['start'] ); ?>" <?php disabled( ! $s['bookable'] ); ?> required />
							<span><?php echo esc_html( $s['start'] . ' – ' . $s['end'] ); ?></span>
							<small><?php echo $s['bookable'] ? esc_html( sprintf( /* translators: %d: số chỗ còn lại */ __( 'còn %d chỗ', 'xs' ), (int) $s['remaining'] ) ) : esc_html__( 'không nhận', 'xs' ); ?></small>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
			<button type="submit" class="xs-btn xs-btn--primary xs-btn--block"><?php esc_html_e( 'Xác nhận lịch hẹn', 'xs' ); ?></button>
		</form>
	</div>
</div>
