<?php
// File: xs-showroom/templates/vehicle/card.php
/**
 * Thẻ xe. Biến: int $vehicle_id, bool $priority (ảnh đầu trang: tải ngay).
 */
defined( 'ABSPATH' ) || exit;

$vehicle_id = isset( $vehicle_id ) ? (int) $vehicle_id : 0;
$priority   = ! empty( $priority );
$product    = $vehicle_id ? wc_get_product( $vehicle_id ) : null;
if ( ! $product ) {
	return;
}

$status = XS_Vehicle::status( $vehicle_id );
$year   = XS_Vehicle::meta_int( $vehicle_id, '_xs_year' );
$km     = XS_Vehicle::meta_int( $vehicle_id, '_xs_km' );
$is_used = XS_Vehicle::is_used( $vehicle_id );
$meta_bits = array();
if ( $year ) {
	$meta_bits[] = (string) $year;
}
if ( $is_used ) {
	$meta_bits[] = XS_Helpers::number( $km ) . ' km';
}
$link  = get_permalink( $vehicle_id );
$title = get_the_title( $vehicle_id );
$attr  = array(
	'class'    => 'xs-card__img',
	'alt'      => $title,
	'sizes'    => '(min-width: 900px) 25vw, 50vw',
	'decoding' => 'async',
	'loading'  => $priority ? 'eager' : 'lazy',
);
if ( $priority ) {
	$attr['fetchpriority'] = 'high';
}
?>
<article class="xs-card is-<?php echo esc_attr( $status ); ?>">
	<a class="xs-card__media" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true">
		<?php
		if ( has_post_thumbnail( $vehicle_id ) ) {
			echo get_the_post_thumbnail( $vehicle_id, 'medium_large', $attr ); // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			echo '<span class="xs-card__placeholder">' . XS_Helpers::icon( 'bike', 48 ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		?>
		<span class="xs-card__badges">
			<?php foreach ( XS_Vehicle::badges( $vehicle_id ) as $badge ) : ?>
				<span class="xs-badge <?php echo esc_attr( $badge['class'] ); ?>"><?php echo esc_html( $badge['label'] ); ?></span>
			<?php endforeach; ?>
		</span>
	</a>
	<div class="xs-card__body">
		<h3 class="xs-card__title"><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $title ); ?></a></h3>
		<?php if ( $meta_bits ) : ?>
			<p class="xs-card__meta"><?php echo esc_html( implode( ' · ', $meta_bits ) ); ?></p>
		<?php endif; ?>
		<p class="xs-card__price"><?php echo esc_html( XS_Helpers::price( XS_Vehicle::price( $vehicle_id ) ) ); ?></p>
	</div>
</article>
