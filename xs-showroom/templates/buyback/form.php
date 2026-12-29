<?php
// File: xs-showroom/templates/buyback/form.php
/** Form gửi yêu cầu thu mua xe cũ. Biến: string $intro. */
defined( 'ABSPATH' ) || exit;
$user = wp_get_current_user();
?>
<div class="xs-buyback">
	<h1 class="xs-page__title"><?php esc_html_e( 'Thu mua xe cũ', 'xs' ); ?></h1>
	<div class="xs-notice xs-notice--warn"><?php echo esc_html( $intro ); ?></div>

	<form class="xs-form" method="post" enctype="multipart/form-data" data-xs-form>
		<input type="hidden" name="xs_action" value="buyback_submit" />
		<?php wp_nonce_field( 'xs_buyback_submit', 'xs_nonce' ); ?>
		<div class="xs-grid-2">
			<div class="xs-field">
				<label for="xs-b-brand"><?php esc_html_e( 'Hãng xe', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
				<input type="text" id="xs-b-brand" name="xs_brand" maxlength="100" required />
			</div>
			<div class="xs-field">
				<label for="xs-b-model"><?php esc_html_e( 'Dòng xe', 'xs' ); ?></label>
				<input type="text" id="xs-b-model" name="xs_model" maxlength="100" />
			</div>
			<div class="xs-field">
				<label for="xs-b-year"><?php esc_html_e( 'Năm sản xuất', 'xs' ); ?></label>
				<input type="number" id="xs-b-year" name="xs_year" min="1980" max="<?php echo esc_attr( (string) ( (int) gmdate( 'Y' ) + 1 ) ); ?>" />
			</div>
			<div class="xs-field">
				<label for="xs-b-km"><?php esc_html_e( 'Số km đã đi', 'xs' ); ?></label>
				<input type="number" id="xs-b-km" name="xs_km" min="0" />
			</div>
			<div class="xs-field xs-field--wide">
				<label for="xs-b-plate"><?php esc_html_e( 'Biển số', 'xs' ); ?></label>
				<input type="text" id="xs-b-plate" name="xs_plate" maxlength="20" />
			</div>
		</div>
		<div class="xs-field">
			<label for="xs-b-cond"><?php esc_html_e( 'Tình trạng xe', 'xs' ); ?></label>
			<textarea id="xs-b-cond" name="xs_condition" rows="3" maxlength="1000" placeholder="<?php esc_attr_e( 'Ví dụ: xe chạy tốt, có trầy nhẹ ở yên sau...', 'xs' ); ?>"></textarea>
		</div>
		<div class="xs-field">
			<label for="xs-b-images"><?php esc_html_e( 'Ảnh xe (tối đa 6 ảnh, mỗi ảnh dưới 5MB)', 'xs' ); ?></label>
			<input type="file" id="xs-b-images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple />
		</div>
		<div class="xs-field">
			<label for="xs-b-name"><?php esc_html_e( 'Họ và tên', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
			<input type="text" id="xs-b-name" name="xs_name" value="<?php echo esc_attr( $user->ID ? $user->display_name : '' ); ?>" minlength="2" maxlength="100" required />
		</div>
		<div class="xs-field">
			<label for="xs-b-phone"><?php esc_html_e( 'Số điện thoại', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label>
			<input type="tel" id="xs-b-phone" name="xs_phone" value="<?php echo esc_attr( $user->ID ? (string) get_user_meta( $user->ID, 'xs_phone', true ) : '' ); ?>" pattern="(\+84|84|0)(3|5|7|8|9)[0-9]{8}" required />
		</div>
		<div class="xs-field">
			<label for="xs-b-note"><?php esc_html_e( 'Ghi chú thêm', 'xs' ); ?></label>
			<textarea id="xs-b-note" name="xs_note" rows="2" maxlength="500"></textarea>
		</div>
		<div class="xs-hp" aria-hidden="true"><label>Website<input type="text" name="xs_website" tabindex="-1" autocomplete="off" /></label></div>
		<button type="submit" class="xs-btn xs-btn--primary xs-btn--block"><?php esc_html_e( 'Gửi yêu cầu', 'xs' ); ?></button>
	</form>
</div>
