<?php
// File: xs-showroom/templates/booking/service-form.php
/**
 * Form đặt lịch bảo dưỡng. Biến: object[] $vehicles, int $vehicle_id, string[] $services,
 * string $date, array $slots, string $error, string $min_date, string $max_date.
 */
defined( 'ABSPATH' ) || exit;
$page_url = XS_Pages::url( 'bao-duong' );
?>
<div class="xs-booking" data-xs-booking data-type="<?php echo esc_attr( XS_Schedule::TYPE_SERVICE ); ?>">
	<h1 class="xs-page__title"><?php esc_html_e( 'Đặt lịch bảo dưỡng', 'xs' ); ?></h1>
	<p class="xs-hint"><?php esc_html_e( 'Khách mang xe đến showroom theo lịch hẹn. Cửa hàng không có dịch vụ đón xe hoặc sửa chữa tại nhà.', 'xs' ); ?></p>

	<?php if ( ! $vehicles ) : ?>
		<div class="xs-notice xs-notice--warn"><?php esc_html_e( 'Bạn chưa có xe nào trong "Xe của tôi". Vui lòng thêm xe trước khi đặt lịch.', 'xs' ); ?></div>
		<p><a class="xs-btn xs-btn--primary" href="<?php echo esc_url( wc_get_account_endpoint_url( 'xe-cua-toi' ) ); ?>"><?php esc_html_e( 'Thêm xe của tôi', 'xs' ); ?></a></p>
	<?php else : ?>
		<form class="xs-form xs-booking__date" method="get" action="<?php echo esc_url( $page_url ); ?>" data-xs-date-form>
			<div class="xs-field">
				<label for="xs-s-xe"><?php esc_html_e( 'Chọn xe', 'xs' ); ?></label>
				<select id="xs-s-xe" name="xe" required>
					<option value=""><?php esc_html_e( '— Chọn xe —', 'xs' ); ?></option>
					<?php foreach ( $vehicles as $item ) : ?>
						<option value="<?php echo esc_attr( (string) $item->id ); ?>" <?php selected( $vehicle_id, (int) $item->id ); ?>><?php echo esc_html( XS_Customer_Vehicle_Service::label( $item ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="xs-field">
				<label for="xs-s-date"><?php esc_html_e( 'Chọn ngày', 'xs' ); ?></label>
				<input type="date" id="xs-s-date" name="ngay" value="<?php echo esc_attr( $date ); ?>" min="<?php echo esc_attr( $min_date ); ?>" max="<?php echo esc_attr( $max_date ); ?>" required />
			</div>
			<button type="submit" class="xs-btn xs-btn--outline"><?php esc_html_e( 'Xem giờ trống', 'xs' ); ?></button>
		</form>

		<div data-xs-slots-wrap>
			<p class="xs-notice xs-notice--error" data-xs-slots-error role="alert"<?php echo $error ? '' : ' hidden'; ?>><?php echo esc_html( $error ); ?></p>

			<form class="xs-form" method="post" action="<?php echo esc_url( $page_url ); ?>" data-xs-book-form<?php echo ( $slots && $vehicle_id ) ? '' : ' hidden'; ?>>
				<input type="hidden" name="xs_action" value="book_service" />
				<input type="hidden" name="vehicle_id" value="<?php echo esc_attr( (string) $vehicle_id ); ?>" data-xs-vehicle-mirror />
				<input type="hidden" name="xs_date" value="<?php echo esc_attr( $date ); ?>" />
				<?php wp_nonce_field( 'xs_book_service', 'xs_nonce' ); ?>

				<div class="xs-field">
					<label for="xs-s-service"><?php esc_html_e( 'Dịch vụ', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
					<select id="xs-s-service" name="xs_service" required>
						<option value=""><?php esc_html_e( '— Chọn dịch vụ —', 'xs' ); ?></option>
						<?php foreach ( $services as $s ) : ?><option value="<?php echo esc_attr( $s ); ?>"><?php echo esc_html( $s ); ?></option><?php endforeach; ?>
					</select>
				</div>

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
				<div class="xs-field">
					<label for="xs-s-note"><?php esc_html_e( 'Ghi chú (không bắt buộc)', 'xs' ); ?></label>
					<textarea id="xs-s-note" name="xs_note" rows="3" maxlength="500"></textarea>
				</div>
				<button type="submit" class="xs-btn xs-btn--primary xs-btn--block"><?php esc_html_e( 'Gửi yêu cầu đặt lịch', 'xs' ); ?></button>
			</form>
		</div>
	<?php endif; ?>
</div>
