<?php
// File: xs-showroom/templates/deposit/confirm.php
/**
 * Trang xác nhận đặt cọc.
 * Biến: int $vehicle_id, true|WP_Error $can, array $calc, string[] $missing, WP_User $user, int $hours.
 */
defined( 'ABSPATH' ) || exit;

$vehicle_id = (int) $vehicle_id;
$title      = $vehicle_id ? get_the_title( $vehicle_id ) : '';
$percent    = rtrim( rtrim( number_format( (float) $calc['percent'], 1, ',', '.' ), '0' ), ',' );
$address    = (string) get_user_meta( $user->ID, 'billing_address_1', true );
$phone      = (string) get_user_meta( $user->ID, 'xs_phone', true );
?>
<div class="xs-deposit">
	<h1 class="xs-page__title"><?php esc_html_e( 'Xác nhận đặt cọc', 'xs' ); ?></h1>

	<?php if ( is_wp_error( $can ) ) : ?>
		<div class="xs-notice xs-notice--warn"><?php echo esc_html( $can->get_error_message() ); ?></div>
		<p>
			<?php if ( 'mine' === $can->get_error_code() ) : ?>
				<a class="xs-btn xs-btn--primary" href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'Xem đơn đặt cọc của tôi', 'xs' ); ?></a>
			<?php endif; ?>
			<a class="xs-btn xs-btn--outline" href="<?php echo esc_url( XS_Pages::url( 'xe-may' ) ); ?>"><?php esc_html_e( 'Xem xe khác', 'xs' ); ?></a>
		</p>
	<?php else : ?>
		<section class="xs-deposit__card" aria-labelledby="xs-deposit-vehicle">
			<div class="xs-deposit__thumb">
				<?php
				if ( has_post_thumbnail( $vehicle_id ) ) {
					echo get_the_post_thumbnail( $vehicle_id, 'medium', array( 'alt' => $title, 'loading' => 'eager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				}
				?>
			</div>
			<div>
				<h2 id="xs-deposit-vehicle"><a href="<?php echo esc_url( get_permalink( $vehicle_id ) ); ?>"><?php echo esc_html( $title ); ?></a></h2>
				<dl class="xs-deposit__rows">
					<div><dt><?php esc_html_e( 'Giá xe', 'xs' ); ?></dt><dd><?php echo esc_html( XS_Helpers::price( $calc['price'] ) ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Tỷ lệ đặt cọc', 'xs' ); ?></dt><dd><?php echo esc_html( $percent . '%' ); ?></dd></div>
					<div class="is-total"><dt><?php esc_html_e( 'Số tiền cọc', 'xs' ); ?></dt><dd><?php echo esc_html( XS_Helpers::price( $calc['amount'] ) ); ?></dd></div>
				</dl>
			</div>
		</section>

		<section class="xs-deposit__terms">
			<h2><?php esc_html_e( 'Điều khoản đặt cọc (tóm tắt)', 'xs' ); ?></h2>
			<ul>
				<li><?php
					/* translators: %d: số giờ */
					echo esc_html( sprintf( __( 'Sau khi tạo đơn, xe được giữ %d giờ để chờ thanh toán cọc; quá hạn đơn tự hủy.', 'xs' ), (int) $hours ) );
				?></li>
				<li><?php esc_html_e( 'Cọc được xác nhận khi cửa hàng nhận đủ tiền; khi đó xe chuyển sang trạng thái "Đã đặt cọc".', 'xs' ); ?></li>
				<li><?php esc_html_e( 'Việc hủy hoặc hoàn cọc do cửa hàng xử lý trực tiếp với bạn.', 'xs' ); ?></li>
				<li><?php esc_html_e( 'Mua bán được hoàn tất tại showroom. Cửa hàng không hỗ trợ trả góp.', 'xs' ); ?></li>
			</ul>
			<p><a href="<?php echo esc_url( XS_Pages::url( 'dieu-khoan-dat-coc' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Đọc đầy đủ điều khoản đặt cọc', 'xs' ); ?></a></p>
		</section>

		<section class="xs-deposit__contact">
			<h2><?php esc_html_e( 'Thông tin của bạn', 'xs' ); ?></h2>
			<?php if ( $missing ) : ?>
				<div class="xs-notice xs-notice--warn">
					<?php
					/* translators: %s: danh sách trường còn thiếu */
					echo esc_html( sprintf( __( 'Hồ sơ còn thiếu: %s. Vui lòng bổ sung trước khi đặt cọc.', 'xs' ), implode( ', ', $missing ) ) );
					?>
				</div>
				<p><a class="xs-btn xs-btn--primary" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'Cập nhật hồ sơ', 'xs' ); ?></a></p>
			<?php else : ?>
				<dl class="xs-deposit__rows">
					<div><dt><?php esc_html_e( 'Họ và tên', 'xs' ); ?></dt><dd><?php echo esc_html( $user->display_name ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Số điện thoại', 'xs' ); ?></dt><dd><?php echo esc_html( $phone ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Địa chỉ', 'xs' ); ?></dt><dd><?php echo esc_html( $address ); ?></dd></div>
				</dl>
				<p class="xs-hint"><a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'Chỉnh sửa thông tin', 'xs' ); ?></a></p>

				<form method="post" class="xs-form" action="<?php echo esc_url( add_query_arg( 'xe', $vehicle_id, XS_Pages::url( 'dat-coc' ) ) ); ?>">
					<input type="hidden" name="xs_action" value="deposit_start" />
					<input type="hidden" name="vehicle_id" value="<?php echo esc_attr( (string) $vehicle_id ); ?>" />
					<?php wp_nonce_field( 'xs_deposit_start_' . $vehicle_id, 'xs_nonce' ); ?>
					<label class="xs-check"><input type="checkbox" name="xs_agree" value="1" required /> <?php esc_html_e( 'Tôi đã đọc và đồng ý với điều khoản đặt cọc', 'xs' ); ?></label>
					<button type="submit" class="xs-btn xs-btn--primary xs-btn--block"><?php esc_html_e( 'Tiếp tục đến thanh toán cọc', 'xs' ); ?></button>
				</form>
			<?php endif; ?>
		</section>
	<?php endif; ?>
</div>
