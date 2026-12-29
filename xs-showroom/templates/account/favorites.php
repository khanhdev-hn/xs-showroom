<?php
// File: xs-showroom/templates/account/favorites.php
/** Danh sách xe/phụ tùng yêu thích. Biến: int[] $ids. */
defined( 'ABSPATH' ) || exit;
?>
<div class="xs-favorites">
	<h2><?php esc_html_e( 'Yêu thích', 'xs' ); ?></h2>
	<?php if ( ! $ids ) : ?>
		<div class="xs-empty">
			<?php echo XS_Helpers::icon( 'heart', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p><strong><?php esc_html_e( 'Bạn chưa lưu xe hoặc phụ tùng nào.', 'xs' ); ?></strong></p>
			<a class="xs-btn xs-btn--primary" href="<?php echo esc_url( XS_Pages::url( 'xe-may' ) ); ?>"><?php esc_html_e( 'Xem xe máy', 'xs' ); ?></a>
		</div>
	<?php else : ?>
		<div class="xs-grid">
			<?php foreach ( $ids as $id ) : ?>
				<?php XS_Vehicle::is_part( $id ) ? XS_Template::get( 'part/card.php', array( 'part_id' => $id ) ) : XS_Template::get( 'vehicle/card.php', array( 'vehicle_id' => $id ) ); ?>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
