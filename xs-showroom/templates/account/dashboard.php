<?php
// File: xs-showroom/templates/account/dashboard.php
/**
 * Trang chính của tài khoản = Hồ sơ. Thay thế myaccount/dashboard.php của WooCommerce.
 * Chỉ hiển thị và sửa dữ liệu của người dùng đang đăng nhập.
 */
defined( 'ABSPATH' ) || exit;

wc_print_notices();
$user    = wp_get_current_user();
$phone   = (string) get_user_meta( $user->ID, 'xs_phone', true );
$address = (string) get_user_meta( $user->ID, 'billing_address_1', true );
?>
<div class="xs-profile">
	<h2 class="xs-profile__title"><?php esc_html_e( 'Hồ sơ của tôi', 'xs' ); ?></h2>
	<p class="xs-hint">
		<?php
		/* translators: %s: họ tên */
		printf( esc_html__( 'Xin chào %s. Cập nhật thông tin để cửa hàng liên hệ và chuẩn bị hồ sơ đặt cọc nhanh hơn.', 'xs' ), '<strong>' . esc_html( $user->display_name ) . '</strong>' );
		?>
	</p>
	<form class="xs-form" method="post" novalidate data-xs-form>
		<input type="hidden" name="xs_action" value="save_profile" />
		<?php wp_nonce_field( 'xs_save_profile', 'xs_profile_nonce' ); ?>
		<div class="xs-field">
			<label for="xs-full-name"><?php esc_html_e( 'Họ và tên', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
			<input type="text" id="xs-full-name" name="xs_full_name" value="<?php echo esc_attr( $user->display_name ); ?>" minlength="2" maxlength="100" required />
		</div>
		<div class="xs-field">
			<label for="xs-phone"><?php esc_html_e( 'Số điện thoại', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
			<input type="tel" id="xs-phone" name="xs_phone" value="<?php echo esc_attr( $phone ); ?>" inputmode="tel" pattern="(\+84|84|0)(3|5|7|8|9)[0-9]{8}" required />
		</div>
		<div class="xs-field">
			<label for="xs-address"><?php esc_html_e( 'Địa chỉ', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
			<input type="text" id="xs-address" name="xs_address" value="<?php echo esc_attr( $address ); ?>" minlength="5" maxlength="255" required />
		</div>
		<div class="xs-field">
			<label for="xs-email"><?php esc_html_e( 'Email', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
			<input type="email" id="xs-email" name="xs_email" value="<?php echo esc_attr( $user->user_email ); ?>" required />
		</div>

		<fieldset class="xs-fieldset">
			<legend><?php esc_html_e( 'Đổi mật khẩu hoặc email (không bắt buộc)', 'xs' ); ?></legend>
			<div class="xs-field">
				<label for="xs-current-password"><?php esc_html_e( 'Mật khẩu hiện tại', 'xs' ); ?></label>
				<input type="password" id="xs-current-password" name="xs_current_password" autocomplete="current-password" />
				<p class="xs-hint"><?php esc_html_e( 'Cần nhập khi đổi email hoặc mật khẩu.', 'xs' ); ?></p>
			</div>
			<div class="xs-field">
				<label for="xs-new-password"><?php esc_html_e( 'Mật khẩu mới', 'xs' ); ?></label>
				<input type="password" id="xs-new-password" name="xs_new_password" autocomplete="new-password" minlength="8" />
			</div>
			<div class="xs-field">
				<label for="xs-confirm-password"><?php esc_html_e( 'Nhập lại mật khẩu mới', 'xs' ); ?></label>
				<input type="password" id="xs-confirm-password" name="xs_confirm_password" autocomplete="new-password" minlength="8" />
			</div>
		</fieldset>
		<button type="submit" class="xs-btn xs-btn--primary"><?php esc_html_e( 'Lưu thay đổi', 'xs' ); ?></button>
	</form>
</div>
