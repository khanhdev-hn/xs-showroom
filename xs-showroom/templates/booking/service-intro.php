<?php
// File: xs-showroom/templates/booking/service-intro.php
/** Hiện khi khách chưa đăng nhập vào trang Bảo dưỡng. Biến: string $login_url. */
defined( 'ABSPATH' ) || exit;
?>
<div class="xs-empty">
	<?php echo XS_Helpers::icon( 'wrench', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<h1><?php esc_html_e( 'Đặt lịch bảo dưỡng', 'xs' ); ?></h1>
	<p><?php esc_html_e( 'Vui lòng đăng nhập để đặt lịch và quản lý xe của bạn.', 'xs' ); ?></p>
	<p><?php esc_html_e( 'Khách mang xe đến showroom theo lịch hẹn. Cửa hàng không có dịch vụ đón xe hoặc sửa chữa tại nhà.', 'xs' ); ?></p>
	<a class="xs-btn xs-btn--primary" href="<?php echo esc_url( $login_url ); ?>"><?php esc_html_e( 'Đăng nhập', 'xs' ); ?></a>
</div>
