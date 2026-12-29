<?php
// File: xs-showroom/templates/promotions/list.php
/** Trang Ưu đãi. Biến: array $banners, WP_Post[] $posts. */
defined( 'ABSPATH' ) || exit;
?>
<div class="xs-promotions">
	<h1 class="xs-page__title"><?php esc_html_e( 'Ưu đãi', 'xs' ); ?></h1>

	<?php if ( $banners ) : ?>
		<div class="xs-promo-banners">
			<?php foreach ( $banners as $b ) : ?>
				<a class="xs-promo-banner" href="<?php echo esc_url( $b['link'] ?: '#' ); ?>">
					<?php echo wp_get_attachment_image( $b['image_id'], 'xs-banner', false, array( 'alt' => $b['title'], 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="xs-promo-banner__copy">
						<strong><?php echo esc_html( $b['title'] ); ?></strong>
						<?php if ( $b['subtitle'] ) : ?><span><?php echo esc_html( $b['subtitle'] ); ?></span><?php endif; ?>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( $posts ) : ?>
		<div class="xs-cards3" style="margin-top:20px">
			<?php
			global $post;
			foreach ( $posts as $post ) { // phpcs:ignore WordPress.WP.GlobalVariablesOverride
				setup_postdata( $post );
				get_template_part( 'template-parts/post-card' );
			}
			wp_reset_postdata();
			?>
		</div>
	<?php else : ?>
		<div class="xs-empty"><p><strong><?php esc_html_e( 'Hiện chưa có chương trình ưu đãi nào.', 'xs' ); ?></strong></p></div>
	<?php endif; ?>
</div>
