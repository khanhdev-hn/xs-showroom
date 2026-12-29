<?php
// File: xs-showroom/templates/single-part.php
/** Trang chi tiết phụ tùng (S9): gallery đơn giản, giá, dòng xe tương thích, nút "Liên hệ đặt hàng". */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="xs-main" class="xs-main">
<?php
while ( have_posts() ) :
	the_post();
	$pid     = get_the_ID();
	$product = wc_get_product( $pid );
	if ( ! $product ) {
		continue;
	}
	$models     = XS_Part_Query::compatible_models( $pid );
	$show_stock = (bool) XS_Settings::get( 'show_part_stock', 1 );
	$in_stock   = $product->is_in_stock();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ đọc để hiển thị thông báo.
	$sent = isset( $_GET['gui'] ) ? sanitize_key( wp_unslash( $_GET['gui'] ) ) : '';
	$user = wp_get_current_user();
	?>
	<div class="xs-container">
		<?php echo XS_Breadcrumbs::render(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="xs-vehicle__layout">
			<div class="xs-gallery">
				<?php if ( has_post_thumbnail() ) : ?>
					<?php the_post_thumbnail( 'large', array( 'class' => 'xs-gallery__img', 'style' => 'border-radius:12px', 'alt' => get_the_title() ) ); ?>
				<?php else : ?>
					<div class="xs-gallery__empty"><?php echo XS_Helpers::icon( 'wrench', 64 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<?php endif; ?>
			</div>
			<div class="xs-vehicle__summary">
				<?php if ( $show_stock ) : ?>
					<div class="xs-vehicle__badges"><span class="xs-badge <?php echo $in_stock ? 'is-available' : 'is-sold'; ?>"><?php echo $in_stock ? esc_html__( 'Còn hàng', 'xs' ) : esc_html__( 'Hết hàng', 'xs' ); ?></span></div>
				<?php endif; ?>
				<h1 class="xs-vehicle__title"><?php the_title(); ?></h1>
				<p class="xs-vehicle__price"><?php echo esc_html( XS_Helpers::price( (float) $product->get_price() ) ); ?></p>

				<?php if ( $models ) : ?>
					<p><strong><?php esc_html_e( 'Tương thích với:', 'xs' ); ?></strong> <?php echo esc_html( implode( ', ', wp_list_pluck( $models, 'name' ) ) ); ?></p>
				<?php endif; ?>

				<div class="xs-prose"><?php the_content(); ?></div>

				<?php if ( 'ok' === $sent ) : ?>
					<div class="xs-notice xs-notice--ok" role="status"><?php esc_html_e( 'Đã gửi yêu cầu. Cửa hàng sẽ liên hệ với bạn sớm.', 'xs' ); ?></div>
				<?php elseif ( 'loi' === $sent ) : ?>
					<div class="xs-notice xs-notice--error" role="alert"><?php esc_html_e( 'Không gửi được yêu cầu. Vui lòng thử lại hoặc gọi trực tiếp cho cửa hàng.', 'xs' ); ?></div>
				<?php endif; ?>

				<form class="xs-form" method="post" data-xs-form>
					<input type="hidden" name="xs_action" value="part_inquiry" />
					<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $pid ); ?>" />
					<?php wp_nonce_field( 'xs_part_inquiry_' . $pid, 'xs_nonce' ); ?>
					<div class="xs-field"><label for="xs-pi-name"><?php esc_html_e( 'Họ và tên', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label><input type="text" id="xs-pi-name" name="xs_name" value="<?php echo esc_attr( $user->ID ? $user->display_name : '' ); ?>" minlength="2" maxlength="100" required /></div>
					<div class="xs-field"><label for="xs-pi-phone"><?php esc_html_e( 'Số điện thoại', 'xs' ); ?> <span class="xs-req" aria-hidden="true">*</span></label><input type="tel" id="xs-pi-phone" name="xs_phone" value="<?php echo esc_attr( $user->ID ? (string) get_user_meta( $user->ID, 'xs_phone', true ) : '' ); ?>" pattern="(\+84|84|0)(3|5|7|8|9)[0-9]{8}" required /></div>
					<div class="xs-field"><label for="xs-pi-msg"><?php esc_html_e( 'Số lượng / ghi chú', 'xs' ); ?></label><textarea id="xs-pi-msg" name="xs_message" rows="3" maxlength="1000"></textarea></div>
					<div class="xs-hp" aria-hidden="true"><label>Website<input type="text" name="xs_website" tabindex="-1" autocomplete="off" /></label></div>
					<button type="submit" class="xs-btn xs-btn--primary xs-btn--block"><?php esc_html_e( 'Liên hệ đặt hàng', 'xs' ); ?></button>
				</form>

				<?php $phone = (string) XS_Settings::get( 'phone' ); $zalo = (string) ( XS_Settings::get( 'zalo' ) ?: $phone ); ?>
				<?php if ( $phone || $zalo ) : ?>
					<p class="xs-contact__btns" style="margin-top:12px">
						<?php if ( $phone ) : ?><a class="xs-btn xs-btn--outline" href="<?php echo esc_url( XS_Helpers::tel_url( $phone ), array( 'tel' ) ); ?>"><?php echo XS_Helpers::icon( 'phone', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Gọi ngay', 'xs' ); ?></a><?php endif; ?>
						<?php if ( $zalo && XS_Helpers::zalo_url( $zalo ) ) : ?><a class="xs-btn xs-btn--outline" href="<?php echo esc_url( XS_Helpers::zalo_url( $zalo ) ); ?>" target="_blank" rel="noopener">Zalo</a><?php endif; ?>
					</p>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
endwhile;
?>
</main>
<?php
get_footer();
