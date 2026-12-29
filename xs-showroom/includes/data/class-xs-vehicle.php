<?php
// File: xs-showroom/includes/data/class-xs-vehicle.php
defined( 'ABSPATH' ) || exit;

/** Truy xuất dữ liệu xe (chỉ đọc): thông số, trạng thái, nhãn, phiếu kiểm tra. */
final class XS_Vehicle {

	public static function is_vehicle( int $id ): bool {
		return $id > 0 && has_term( 'xe-may', 'product_cat', $id );
	}

	public static function is_part( int $id ): bool {
		return $id > 0 && has_term( 'phu-tung', 'product_cat', $id );
	}

	public static function is_used( int $id ): bool {
		return has_term( 'cu', 'xs_condition', $id );
	}

	public static function is_new( int $id ): bool {
		return has_term( 'moi', 'xs_condition', $id );
	}

	/** Trạng thái xe: available | deposited | sold (mặc định available). */
	public static function status( int $id ): string {
		$s = (string) get_post_meta( $id, '_xs_status', true );
		return isset( XS_Vehicle_Status::labels()[ $s ] ) ? $s : XS_Vehicle_Status::AVAILABLE;
	}

	public static function meta_int( int $id, string $key ): int {
		return (int) get_post_meta( $id, $key, true );
	}

	public static function price( int $id ): float {
		return (float) get_post_meta( $id, '_price', true );
	}

	/** @return array{brand:?WP_Term,model:?WP_Term} */
	public static function brand_terms( int $id ): array {
		$out   = array( 'brand' => null, 'model' => null );
		$terms = get_the_terms( $id, 'xs_brand' );
		if ( ! is_array( $terms ) ) {
			return $out;
		}
		foreach ( $terms as $t ) {
			if ( 0 === (int) $t->parent ) {
				$out['brand'] = $t;
			} else {
				$out['model'] = $t;
			}
		}
		if ( ! $out['brand'] && $out['model'] ) {
			$parent = get_term( (int) $out['model']->parent, 'xs_brand' );
			if ( $parent instanceof WP_Term ) {
				$out['brand'] = $parent;
			}
		}
		return $out;
	}

	public static function first_term( int $id, string $taxonomy ): ?WP_Term {
		$terms = get_the_terms( $id, $taxonomy );
		return ( is_array( $terms ) && $terms ) ? reset( $terms ) : null;
	}

	/** Phiếu kiểm tra chất lượng (xe cũ) hoặc null nếu chưa có. */
	public static function inspection( int $id ): ?array {
		$data = get_post_meta( $id, '_xs_inspection', true );
		if ( ! is_array( $data ) || empty( $data['items'] ) ) {
			return null;
		}
		return $data;
	}

	/** Bảng thông số công khai: [ [nhãn, giá trị], ... ] — bỏ qua mục trống. */
	public static function specs( int $id ): array {
		$bt    = self::brand_terms( $id );
		$type  = self::first_term( $id, 'xs_bike_type' );
		$cond  = self::first_term( $id, 'xs_condition' );
		$colors = get_the_terms( $id, 'xs_color' );
		$year  = self::meta_int( $id, '_xs_year' );
		$km    = self::meta_int( $id, '_xs_km' );
		$cc    = self::meta_int( $id, '_xs_engine_cc' );
		$plate = (string) get_post_meta( $id, '_xs_plate_province', true );
		$papers = (string) get_post_meta( $id, '_xs_papers', true );
		$warranty = (string) get_post_meta( $id, '_xs_warranty', true );

		$rows = array(
			array( __( 'Hãng xe', 'xs' ), $bt['brand'] ? $bt['brand']->name : '' ),
			array( __( 'Dòng xe', 'xs' ), $bt['model'] ? $bt['model']->name : '' ),
			array( __( 'Loại xe', 'xs' ), $type ? $type->name : '' ),
			array( __( 'Tình trạng', 'xs' ), $cond ? $cond->name : '' ),
			array( __( 'Năm sản xuất', 'xs' ), $year ? (string) $year : '' ),
			array( __( 'Số km đã đi', 'xs' ), ( self::is_used( $id ) && $km >= 0 ) ? XS_Helpers::number( $km ) . ' km' : '' ),
			array( __( 'Dung tích', 'xs' ), $cc ? $cc . ' cc' : '' ),
			array( __( 'Màu sắc', 'xs' ), ( is_array( $colors ) && $colors ) ? implode( ', ', wp_list_pluck( $colors, 'name' ) ) : '' ),
			array( __( 'Biển số', 'xs' ), $plate ),
			array( __( 'Giấy tờ', 'xs' ), XS_Vehicle_Meta::papers_options()[ $papers ] ?? '' ),
			array( __( 'Bảo hành', 'xs' ), $warranty ),
		);
		return array_values( array_filter( $rows, static fn( $r ) => '' !== $r[1] ) );
	}

	/** Nhãn trên thẻ xe: [ ['class'=>..., 'label'=>...], ... ]. */
	public static function badges( int $id ): array {
		$status = self::status( $id );
		$badges = array(
			array(
				'class' => 'is-' . $status,
				'label' => XS_Vehicle_Status::labels()[ $status ],
			),
		);
		if ( self::is_new( $id ) ) {
			$badges[] = array( 'class' => 'is-new', 'label' => __( 'Xe mới', 'xs' ) );
		} elseif ( self::is_used( $id ) ) {
			$badges[] = array( 'class' => 'is-used', 'label' => __( 'Xe cũ', 'xs' ) );
			if ( self::inspection( $id ) ) {
				$badges[] = array( 'class' => 'is-checked', 'label' => __( 'Đã kiểm tra', 'xs' ) );
			}
		}
		return $badges;
	}
}
