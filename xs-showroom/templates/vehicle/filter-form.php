<?php
// File: xs-showroom/templates/vehicle/filter-form.php
/**
 * Bộ lọc xe (form GET — hoạt động khi tắt JS). Biến: array $params, string $page_url.
 */
defined( 'ABSPATH' ) || exit;

$params   = isset( $params ) ? (array) $params : array();
$page_url = isset( $page_url ) ? (string) $page_url : '';
$active   = XS_Vehicle_Query::active_count( $params );
$val      = static fn( string $k ) => isset( $params[ $k ] ) ? (string) $params[ $k ] : '';

$tree   = XS_Catalog::brand_tree();
$types  = get_terms( array( 'taxonomy' => 'xs_bike_type', 'hide_empty' => true ) );
$colors = get_terms( array( 'taxonomy' => 'xs_color', 'hide_empty' => true ) );
$types  = is_wp_error( $types ) ? array() : $types;
$colors = is_wp_error( $colors ) ? array() : $colors;

// Dòng xe hiển thị: nếu đã chọn hãng thì chỉ dòng của hãng đó.
$models = array();
foreach ( $tree as $b ) {
	if ( '' === $val( 'hang' ) || $b['slug'] === $val( 'hang' ) ) {
		$models = array_merge( $models, $b['models'] );
	}
}

$select = static function ( string $name, string $label, array $options, string $current, string $placeholder ): void {
	printf( '<div class="xs-field"><label for="xs-f-%1$s">%2$s</label><select id="xs-f-%1$s" name="%1$s"><option value="">%3$s</option>', esc_attr( $name ), esc_html( $label ), esc_html( $placeholder ) );
	foreach ( $options as $value => $text ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( (string) $value ), selected( $current, (string) $value, false ), esc_html( $text ) );
	}
	echo '</select></div>';
};
$years = array();
for ( $y = (int) wp_date( 'Y' ) + 1; $y >= 2000; $y-- ) {
	$years[ $y ] = (string) $y;
}
?>
<details class="xs-filter" open data-xs-filter data-active="<?php echo esc_attr( (string) $active ); ?>">
	<summary class="xs-filter__toggle">
		<?php echo esc_html__( 'Bộ lọc', 'xs' ); ?>
		<?php if ( $active ) : ?>
			<span class="xs-filter__count"><?php echo esc_html( (string) $active ); ?></span>
		<?php endif; ?>
	</summary>
	<form class="xs-filter__form" method="get" action="<?php echo esc_url( $page_url ); ?>" role="search" aria-label="<?php esc_attr_e( 'Lọc xe', 'xs' ); ?>">
		<div class="xs-field xs-field--wide">
			<label for="xs-f-q"><?php esc_html_e( 'Từ khóa', 'xs' ); ?></label>
			<input type="search" id="xs-f-q" name="q" value="<?php echo esc_attr( $val( 'q' ) ); ?>" placeholder="<?php esc_attr_e( 'Tên xe, dòng xe…', 'xs' ); ?>" maxlength="100" />
		</div>
		<?php
		$select( 'hang', __( 'Hãng xe', 'xs' ), wp_list_pluck( $tree, 'name', 'slug' ), $val( 'hang' ), __( 'Tất cả hãng', 'xs' ) );
		$select( 'dong', __( 'Dòng xe', 'xs' ), wp_list_pluck( $models, 'name', 'slug' ), $val( 'dong' ), __( 'Tất cả dòng xe', 'xs' ) );
		$select( 'loai', __( 'Loại xe', 'xs' ), wp_list_pluck( $types, 'name', 'slug' ), $val( 'loai' ), __( 'Tất cả loại', 'xs' ) );
		$select( 'tinh_trang', __( 'Tình trạng', 'xs' ), array( 'moi' => __( 'Xe mới', 'xs' ), 'cu' => __( 'Xe cũ', 'xs' ) ), $val( 'tinh_trang' ), __( 'Mới và cũ', 'xs' ) );
		$select( 'gia', __( 'Khoảng giá', 'xs' ), XS_Vehicle_Query::price_presets(), $val( 'gia' ), __( 'Mọi mức giá', 'xs' ) );
		$select( 'nam_tu', __( 'Từ năm', 'xs' ), $years, $val( 'nam_tu' ), __( 'Bất kỳ', 'xs' ) );
		$select( 'nam_den', __( 'Đến năm', 'xs' ), $years, $val( 'nam_den' ), __( 'Bất kỳ', 'xs' ) );
		$select( 'km_max', __( 'Số km', 'xs' ), XS_Vehicle_Query::km_options(), $val( 'km_max' ), __( 'Bất kỳ', 'xs' ) );
		$select( 'cc', __( 'Dung tích', 'xs' ), XS_Vehicle_Query::cc_presets(), $val( 'cc' ), __( 'Bất kỳ', 'xs' ) );
		$select( 'mau', __( 'Màu sắc', 'xs' ), wp_list_pluck( $colors, 'name', 'slug' ), $val( 'mau' ), __( 'Tất cả màu', 'xs' ) );
		$select( 'sap_xep', __( 'Sắp xếp', 'xs' ), XS_Vehicle_Query::sort_options(), $val( 'sap_xep' ), __( 'Mặc định', 'xs' ) );
		?>
		<div class="xs-field xs-field--wide">
			<label class="xs-check"><input type="checkbox" name="con_hang" value="1" <?php checked( $val( 'con_hang' ), '1' ); ?> /> <?php esc_html_e( 'Chỉ hiện xe còn hàng', 'xs' ); ?></label>
		</div>
		<div class="xs-filter__actions xs-field--wide">
			<button type="submit" class="xs-btn xs-btn--primary"><?php esc_html_e( 'Lọc xe', 'xs' ); ?></button>
			<a class="xs-btn xs-btn--ghost" href="<?php echo esc_url( $page_url ); ?>"><?php esc_html_e( 'Xóa bộ lọc', 'xs' ); ?></a>
		</div>
	</form>
</details>
