<?php
// File: xs-showroom/templates/account/login-form.php
/**
 * Form đăng nhập. Gửi lên bộ xử lý đăng nhập của WooCommerce (nonce: woocommerce-login-nonce).
 */
defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ đọc địa chỉ chuyển hướng, sẽ được wp_validate_redirect kiểm tra khi xử lý.
$redirect_to = isset( $_GET['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), '' ) : '';
$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' );
if ( '' === $redirect_to ) {
	$redirect_to = $account_url;
}
// phpcs:ignore WordPress.Security.NonceVerification.Missing
$username = isset( $_POST['username'] ) ? sanitize_text_field( wp_unslash( $_POST['username'] ) ) : '';
?>
<div class="xs-auth">
	<h1 class="xs-auth__title"><?php esc_html_e( 'Đăng nhập', 'xs' ); ?></h1>
	<?php wc_print_notices(); ?>
	<form class="xs-form" method="post" novalidate data-xs-form>
		<div class="xs-field">
			<label for="xs-username"><?php esc_html_e( 'Email hoặc số điện thoại', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
			<input type="text" id="xs-username" name="username" value="<?php echo esc_attr( $username ); ?>" autocomplete="username" required />
		</div>
		<div class="xs-field">
			<label for="xs-password"><?php esc_html_e( 'Mật khẩu', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
			<div class="xs-pw">
				<input type="password" id="xs-password" name="password" autocomplete="current-password" required />
				<button type="button" class="xs-pw__toggle" data-xs-pw-toggle aria-label="<?php esc_attr_e( 'Hiện/ẩn mật khẩu', 'xs' ); ?>"><?php esc_html_e( 'Hiện', 'xs' ); ?></button>
			</div>
		</div>
		<label class="xs-check"><input type="checkbox" name="rememberme" value="forever" /> <?php esc_html_e( 'Ghi nhớ đăng nhập', 'xs' ); ?></label>
		<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
		<input type="hidden" name="redirect" value="<?php echo esc_url( $redirect_to ); ?>" />
		<button type="submit" class="xs-btn xs-btn--primary xs-btn--block" name="login" value="<?php esc_attr_e( 'Đăng nhập', 'xs' ); ?>"><?php esc_html_e( 'Đăng nhập', 'xs' ); ?></button>
		<p class="xs-auth__links">
			<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Quên mật khẩu?', 'xs' ); ?></a>
			<span><?php esc_html_e( 'Chưa có tài khoản?', 'xs' ); ?> <a href="<?php echo esc_url( XS_Pages::url( 'dang-ky' ) ); ?>"><?php esc_html_e( 'Đăng ký', 'xs' ); ?></a></span>
		</p>
	</form>
</div>
