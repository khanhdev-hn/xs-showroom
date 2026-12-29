<?php
// File: xs-showroom/templates/deposit/summary.php
/**
 * Tóm tắt đơn cọc phía trên form checkout. Biến: int $vehicle_id, true|WP_Error $can, array $calc, int $hours.
 */
defined( 'ABSPATH' ) || exit;

$vehicle_id = (int) $vehicle_id;
$percent    = rtrim( rtrim( number_format( (float) $calc['percent'], 1, ',', '.' ), '0' ), ',' );
?>
<div class="xs-deposit">
	<h1 class="xs-page__title"><?php esc_html_e( 'Thanh toán tiền đặt cọc', 'xs' ); ?></h1>
	<section class="xs-deposit__card">
		<div>
			<h2><a href="<?php echo esc_url( get_permalink( $vehicle_id ) ); ?>"><?php echo esc_html( get_the_title( $vehicle_id ) ); ?></a></h2>
			<dl class="xs-deposit__rows">
				<div><dt><?php esc_html_e( 'Giá xe', 'xs' ); ?></dt><dd><?php echo esc_html( XS_Helpers::price( $calc['price'] ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Tỷ lệ đặt cọc', 'xs' ); ?></dt><dd><?php echo esc_html( $percent . '%' ); ?></dd></div>
				<div class="is-total"><dt><?php esc_html_e( 'Số tiền cọc', 'xs' ); ?></dt><dd><?php echo esc_html( XS_Helpers::price( $calc['amount'] ) ); ?></dd></div>
			</dl>
		</div>
	</section>

	<?php if ( is_wp_error( $can ) ) : ?>
		<div class="xs-notice xs-notice--warn"><?php echo esc_html( $can->get_error_message() ); ?></div>
		<?php if ( 'mine' === $can->get_error_code() ) : ?>
			<p><a class="xs-btn xs-btn--primary" href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'Xem đơn đặt cọc của tôi', 'xs' ); ?></a></p>
		<?php endif; ?>
	<?php else : ?>
		<p class="xs-hint">
			<?php
			/* translators: %d: số giờ */
			echo esc_html( sprintf( __( 'Sau khi xác nhận, xe được giữ %d giờ để chờ thanh toán cọc.', 'xs' ), (int) $hours ) );
			?>
		</p>
	<?php endif; ?>

	<form method="post" class="xs-deposit__reset" action="<?php echo esc_url( XS_Pages::url( 'dat-coc' ) ); ?>">
		<input type="hidden" name="xs_action" value="deposit_reset" />
		<input type="hidden" name="vehicle_id" value="<?php echo esc_attr( (string) $vehicle_id ); ?>" />
		<?php wp_nonce_field( 'xs_deposit_reset_' . $vehicle_id, 'xs_nonce' ); ?>
		<button type="submit" class="xs-btn xs-btn--ghost"><?php esc_html_e( 'Hủy và chọn xe khác', 'xs' ); ?></button>
	</form>
</div>
