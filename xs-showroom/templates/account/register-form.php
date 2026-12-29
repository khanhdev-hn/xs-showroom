<?php
// File: xs-showroom/templates/account/register-form.php
/**
 * Form đăng ký. Gửi lên bộ xử lý đăng ký của WooCommerce (nonce: woocommerce-register-nonce);
 * XS_Account kiểm tra thêm họ tên, số điện thoại, địa chỉ và chống spam.
 */
defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Missing -- chỉ điền lại giá trị đã nhập khi có lỗi.
$old = array(
	'name'    => isset( $_POST['xs_full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_full_name'] ) ) : '',
	'phone'   => isset( $_POST['xs_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_phone'] ) ) : '',
	'address' => isset( $_POST['xs_address'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_address'] ) ) : '',
	'email'   => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
);
// phpcs:enable
?>
<div class="xs-auth">
	<h1 class="xs-auth__title"><?php esc_html_e( 'Đăng ký tài khoản', 'xs' ); ?></h1>
	<?php wc_print_notices(); ?>
	<form class="xs-form" method="post" novalidate data-xs-form>
		<div class="xs-field">
			<label for="xs-full-name"><?php esc_html_e( 'Họ và tên', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
			<input type="text" id="xs-full-name" name="xs_full_name" value="<?php echo esc_attr( $old['name'] ); ?>" autocomplete="name" minlength="2" maxlength="100" required />
		</div>
		<div class="xs-field">
			<label for="xs-phone"><?php esc_html_e( 'Số điện thoại', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
			<input type="tel" id="xs-phone" name="xs_phone" value="<?php echo esc_attr( $old['phone'] ); ?>" autocomplete="tel" inputmode="tel" placeholder="0901234567" pattern="(\+84|84|0)(3|5|7|8|9)[0-9]{8}" required />
			<p class="xs-hint"><?php esc_html_e( 'Dùng để đăng nhập và để cửa hàng liên hệ.', 'xs' ); ?></p>
		</div>
		<div class="xs-field">
			<label for="xs-address"><?php esc_html_e( 'Địa chỉ', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
			<input type="text" id="xs-address" name="xs_address" value="<?php echo esc_attr( $old['address'] ); ?>" autocomplete="street-address" minlength="5" maxlength="255" required />
		</div>
		<div class="xs-field">
			<label for="xs-email"><?php esc_html_e( 'Email', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
			<input type="email" id="xs-email" name="email" value="<?php echo esc_attr( $old['email'] ); ?>" autocomplete="email" required />
		</div>
		<div class="xs-field">
			<label for="xs-password"><?php esc_html_e( 'Mật khẩu', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
			<div class="xs-pw">
				<input type="password" id="xs-password" name="password" autocomplete="new-password" minlength="8" required />
				<button type="button" class="xs-pw__toggle" data-xs-pw-toggle aria-label="<?php esc_attr_e( 'Hiện/ẩn mật khẩu', 'xs' ); ?>"><?php esc_html_e( 'Hiện', 'xs' ); ?></button>
			</div>
			<p class="xs-hint"><?php esc_html_e( 'Tối thiểu 8 ký tự.', 'xs' ); ?></p>
		</div>
		<!-- Honeypot chống spam: người dùng thật không thấy và không điền ô này. -->
		<div class="xs-hp" aria-hidden="true"><label>Website<input type="text" name="xs_website" tabindex="-1" autocomplete="off" /></label></div>
		<?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>
		<button type="submit" class="xs-btn xs-btn--primary xs-btn--block" name="register" value="<?php esc_attr_e( 'Đăng ký', 'xs' ); ?>"><?php esc_html_e( 'Đăng ký', 'xs' ); ?></button>
		<p class="xs-auth__links"><span><?php esc_html_e( 'Đã có tài khoản?', 'xs' ); ?> <a href="<?php echo esc_url( XS_Pages::url( 'dang-nhap' ) ); ?>"><?php esc_html_e( 'Đăng nhập', 'xs' ); ?></a></span></p>
	</form>
</div>
