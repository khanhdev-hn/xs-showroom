<?php
// File: xs-showroom/templates/part/filter-form.php
/** Bộ lọc phụ tùng (form GET). Biến: array $params, string $page_url. */
defined( 'ABSPATH' ) || exit;

$params = isset( $params ) ? (array) $params : array();
$page_url = isset( $page_url ) ? (string) $page_url : '';
$val    = static fn( string $k ) => isset( $params[ $k ] ) ? (string) $params[ $k ] : '';
$types  = get_terms( array( 'taxonomy' => 'xs_part_type', 'hide_empty' => true ) );
$brands = get_terms( array( 'taxonomy' => 'xs_brand', 'hide_empty' => false, 'parent' => 0 ) );
$types  = is_wp_error( $types ) ? array() : $types;
$brands = is_wp_error( $brands ) ? array() : $brands;
?>
<form class="xs-filter__form xs-filter__form--static" method="get" action="<?php echo esc_url( $page_url ); ?>" role="search" aria-label="<?php esc_attr_e( 'Lọc phụ tùng', 'xs' ); ?>">
	<div class="xs-field xs-field--wide">
		<label for="xs-p-q"><?php esc_html_e( 'Từ khóa', 'xs' ); ?></label>
		<input type="search" id="xs-p-q" name="q" value="<?php echo esc_attr( $val( 'q' ) ); ?>" maxlength="100" />
	</div>
	<div class="xs-field">
		<label for="xs-p-loai"><?php esc_html_e( 'Loại phụ tùng', 'xs' ); ?></label>
		<select id="xs-p-loai" name="loai">
			<option value=""><?php esc_html_e( 'Tất cả loại', 'xs' ); ?></option>
			<?php foreach ( $types as $t ) : ?><option value="<?php echo esc_attr( $t->slug ); ?>" <?php selected( $val( 'loai' ), $t->slug ); ?>><?php echo esc_html( $t->name ); ?></option><?php endforeach; ?>
		</select>
	</div>
	<div class="xs-field">
		<label for="xs-p-hang"><?php esc_html_e( 'Hãng xe tương thích', 'xs' ); ?></label>
		<select id="xs-p-hang" name="hang">
			<option value=""><?php esc_html_e( 'Tất cả hãng', 'xs' ); ?></option>
			<?php foreach ( $brands as $b ) : ?><option value="<?php echo esc_attr( $b->slug ); ?>" <?php selected( $val( 'hang' ), $b->slug ); ?>><?php echo esc_html( $b->name ); ?></option><?php endforeach; ?>
		</select>
	</div>
	<div class="xs-field xs-field--wide">
		<label class="xs-check"><input type="checkbox" name="con_hang" value="1" <?php checked( $val( 'con_hang' ), '1' ); ?> /> <?php esc_html_e( 'Chỉ hiện phụ tùng còn hàng', 'xs' ); ?></label>
	</div>
	<div class="xs-filter__actions xs-field--wide">
		<button type="submit" class="xs-btn xs-btn--primary"><?php esc_html_e( 'Lọc', 'xs' ); ?></button>
		<a class="xs-btn xs-btn--ghost" href="<?php echo esc_url( $page_url ); ?>"><?php esc_html_e( 'Xóa bộ lọc', 'xs' ); ?></a>
	</div>
</form>
