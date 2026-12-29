<?php
// File: xs-showroom/templates/part/card.php
/** Thẻ phụ tùng. Biến: int $part_id. */
defined( 'ABSPATH' ) || exit;

$part_id = isset( $part_id ) ? (int) $part_id : 0;
$product = $part_id ? wc_get_product( $part_id ) : null;
if ( ! $product ) {
	return;
}
$show_stock = (bool) XS_Settings::get( 'show_part_stock', 1 );
$in_stock   = $product->is_in_stock();
$link       = get_permalink( $part_id );
?>
<article class="xs-card">
	<a class="xs-card__media" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true">
		<?php
		if ( has_post_thumbnail( $part_id ) ) {
			echo get_the_post_thumbnail( $part_id, 'medium_large', array( 'class' => 'xs-card__img', 'alt' => get_the_title( $part_id ), 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			echo '<span class="xs-card__placeholder">' . XS_Helpers::icon( 'wrench', 40 ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		?>
		<?php if ( $show_stock ) : ?>
			<span class="xs-card__badges"><span class="xs-badge <?php echo $in_stock ? 'is-available' : 'is-sold'; ?>"><?php echo $in_stock ? esc_html__( 'Còn hàng', 'xs' ) : esc_html__( 'Hết hàng', 'xs' ); ?></span></span>
		<?php endif; ?>
	</a>
	<div class="xs-card__body">
		<h3 class="xs-card__title"><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( get_the_title( $part_id ) ); ?></a></h3>
		<p class="xs-card__price"><?php echo esc_html( XS_Helpers::price( (float) $product->get_price() ) ); ?></p>
	</div>
</article>
