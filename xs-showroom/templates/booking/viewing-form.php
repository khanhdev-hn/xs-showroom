<?php
// File: xs-showroom/templates/booking/viewing-form.php
/**
 * Form đặt lịch xem xe. Biến: int $vehicle_id, string $status, string $date, array $slots, string $error, string $min_date, string $max_date.
 */
defined( 'ABSPATH' ) || exit;

$vehicle_id = (int) $vehicle_id;
$title      = get_the_title( $vehicle_id );
$page_url   = XS_Pages::url( 'dat-lich-xem-xe' );
?>
<div class="xs-booking" data-xs-booking data-type="<?php echo esc_attr( XS_Schedule::TYPE_VIEW ); ?>">
	<h1 class="xs-page__title"><?php esc_html_e( 'Đặt lịch xem xe', 'xs' ); ?></h1>

	<section class="xs-deposit__card">
		<div class="xs-deposit__thumb">
			<?php
			if ( has_post_thumbnail( $vehicle_id ) ) {
				echo get_the_post_thumbnail( $vehicle_id, 'medium', array( 'alt' => $title, 'loading' => 'eager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
		</div>
		<div>
			<h2><a href="<?php echo esc_url( get_permalink( $vehicle_id ) ); ?>"><?php echo esc_html( $title ); ?></a></h2>
			<p class="xs-card__price"><?php echo esc_html( XS_Helpers::price( XS_Vehicle::price( $vehicle_id ) ) ); ?></p>
		</div>
	</section>

	<?php if ( XS_Vehicle_Status::AVAILABLE !== $status ) : ?>
		<div class="xs-notice xs-notice--warn"><?php esc_html_e( 'Xe này không còn nhận đặt lịch xem (đã có người đặt cọc hoặc đã bán).', 'xs' ); ?></div>
		<p><a class="xs-btn xs-btn--outline" href="<?php echo esc_url( XS_Pages::url( 'xe-may' ) ); ?>"><?php esc_html_e( 'Xem xe khác', 'xs' ); ?></a></p>
	<?php else : ?>
		<form class="xs-form xs-booking__date" method="get" action="<?php echo esc_url( $page_url ); ?>" data-xs-date-form>
			<input type="hidden" name="xe" value="<?php echo esc_attr( (string) $vehicle_id ); ?>" />
			<div class="xs-field">
				<label for="xs-b-date"><?php esc_html_e( 'Chọn ngày', 'xs' ); ?></label>
				<input type="date" id="xs-b-date" name="ngay" value="<?php echo esc_attr( $date ); ?>" min="<?php echo esc_attr( $min_date ); ?>" max="<?php echo esc_attr( $max_date ); ?>" required />
			</div>
			<button type="submit" class="xs-btn xs-btn--outline"><?php esc_html_e( 'Xem giờ trống', 'xs' ); ?></button>
		</form>

		<div data-xs-slots-wrap>
			<p class="xs-notice xs-notice--error" data-xs-slots-error role="alert"<?php echo $error ? '' : ' hidden'; ?>><?php echo esc_html( $error ); ?></p>

			<form class="xs-form" method="post" action="<?php echo esc_url( $page_url ); ?>" data-xs-book-form<?php echo ( $slots ? '' : ' hidden' ); ?>>
				<input type="hidden" name="xs_action" value="book_viewing" />
				<input type="hidden" name="vehicle_id" value="<?php echo esc_attr( (string) $vehicle_id ); ?>" />
				<input type="hidden" name="xs_date" value="<?php echo esc_attr( $date ); ?>" />
				<?php wp_nonce_field( 'xs_book_viewing_' . $vehicle_id, 'xs_nonce' ); ?>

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
					<label for="xs-b-note"><?php esc_html_e( 'Ghi chú (không bắt buộc)', 'xs' ); ?></label>
					<textarea id="xs-b-note" name="xs_note" rows="3" maxlength="500"></textarea>
				</div>
				<button type="submit" class="xs-btn xs-btn--primary xs-btn--block"><?php esc_html_e( 'Gửi yêu cầu đặt lịch', 'xs' ); ?></button>
				<p class="xs-hint"><?php esc_html_e( 'Cửa hàng sẽ xác nhận lịch hẹn qua email/điện thoại. Xe cần được xem trực tiếp tại showroom.', 'xs' ); ?></p>
			</form>
		</div>
	<?php endif; ?>
</div>
