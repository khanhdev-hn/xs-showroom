<?php
// File: xs-showroom/templates/contact/form.php
/**
 * Trang Liên hệ / Nhận tư vấn. Biến: bool $sent, string[] $errors, array $old, int[] $vehicles.
 */
defined( 'ABSPATH' ) || exit;

$phone = (string) XS_Settings::get( 'phone' );
$zalo  = (string) ( XS_Settings::get( 'zalo' ) ?: $phone );
$addr  = (string) XS_Settings::get( 'address' );
$hours = (string) XS_Settings::get( 'hours_text' );
$maps  = XS_Home::maps_url();
?>
<div class="xs-contact">
	<div class="xs-contact__info">
		<h2><?php esc_html_e( 'Liên hệ cửa hàng', 'xs' ); ?></h2>
		<?php if ( $addr ) : ?><p><?php echo XS_Helpers::icon( 'pin', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( $addr ); ?></p><?php endif; ?>
		<?php if ( $hours ) : ?><p><?php echo nl2br( esc_html( $hours ) ); ?></p><?php endif; ?>
		<p class="xs-contact__btns">
			<?php if ( $phone ) : ?><a class="xs-btn xs-btn--primary" href="<?php echo esc_url( XS_Helpers::tel_url( $phone ), array( 'tel' ) ); ?>"><?php echo XS_Helpers::icon( 'phone', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( $phone ); ?></a><?php endif; ?>
			<?php if ( $zalo && XS_Helpers::zalo_url( $zalo ) ) : ?><a class="xs-btn xs-btn--outline" href="<?php echo esc_url( XS_Helpers::zalo_url( $zalo ) ); ?>" target="_blank" rel="noopener">Zalo</a><?php endif; ?>
			<?php if ( $maps ) : ?><a class="xs-btn xs-btn--ghost" href="<?php echo esc_url( $maps ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Chỉ đường', 'xs' ); ?></a><?php endif; ?>
		</p>
	</div>

	<div class="xs-contact__form">
		<h2><?php esc_html_e( 'Nhận tư vấn', 'xs' ); ?></h2>
		<?php if ( $sent ) : ?>
			<div class="xs-notice xs-notice--ok" role="status"><?php esc_html_e( 'Đã gửi yêu cầu. Cửa hàng sẽ liên hệ với bạn sớm nhất có thể.', 'xs' ); ?></div>
		<?php endif; ?>
		<?php foreach ( $errors as $message ) : ?>
			<div class="xs-notice xs-notice--error" role="alert"><?php echo esc_html( $message ); ?></div>
		<?php endforeach; ?>

		<form class="xs-form" method="post" novalidate data-xs-form action="<?php echo esc_url( XS_Pages::url( 'lien-he' ) ); ?>">
			<input type="hidden" name="xs_action" value="inquiry" />
			<?php wp_nonce_field( 'xs_inquiry', 'xs_nonce' ); ?>
			<div class="xs-field">
				<label for="xs-c-name"><?php esc_html_e( 'Họ và tên', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
				<input type="text" id="xs-c-name" name="xs_name" value="<?php echo esc_attr( $old['name'] ); ?>" autocomplete="name" minlength="2" maxlength="100" required />
			</div>
			<div class="xs-field">
				<label for="xs-c-phone"><?php esc_html_e( 'Số điện thoại', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
				<input type="tel" id="xs-c-phone" name="xs_phone" value="<?php echo esc_attr( $old['phone'] ); ?>" autocomplete="tel" inputmode="tel" placeholder="0901234567" pattern="(\+84|84|0)(3|5|7|8|9)[0-9]{8}" required />
			</div>
			<div class="xs-field">
				<label for="xs-c-xe"><?php esc_html_e( 'Xe quan tâm', 'xs' ); ?></label>
				<select id="xs-c-xe" name="xs_xe">
					<option value="0"><?php esc_html_e( 'Tư vấn chung / chưa chọn xe', 'xs' ); ?></option>
					<?php foreach ( $vehicles as $vid ) : ?>
						<option value="<?php echo esc_attr( (string) $vid ); ?>"<?php selected( (int) $old['xe'], $vid ); ?>><?php echo esc_html( get_the_title( $vid ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="xs-field">
				<label for="xs-c-msg"><?php esc_html_e( 'Lời nhắn', 'xs' ); ?></label>
				<textarea id="xs-c-msg" name="xs_message" rows="4" maxlength="1000"><?php echo esc_textarea( $old['message'] ); ?></textarea>
			</div>
			<div class="xs-hp" aria-hidden="true"><label>Website<input type="text" name="xs_website" tabindex="-1" autocomplete="off" /></label></div>
			<button type="submit" class="xs-btn xs-btn--primary xs-btn--block"><?php esc_html_e( 'Gửi yêu cầu tư vấn', 'xs' ); ?></button>
		</form>
	</div>
</div>
