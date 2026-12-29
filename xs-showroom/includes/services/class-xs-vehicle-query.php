<?php
// File: xs-showroom/includes/services/class-xs-vehicle-query.php
defined( 'ABSPATH' ) || exit;

/**
 * Dựng truy vấn danh mục xe từ tham số bộ lọc (URL query).
 * Vài trăm xe nên dùng tax_query + meta_query là đủ (không cần bảng chỉ mục riêng).
 */
final class XS_Vehicle_Query {

	public const PER_PAGE = 12;

	public static function price_presets(): array {
		return array(
			'0-20000000'         => __( 'Dưới 20 triệu', 'xs' ),
			'20000000-40000000'  => __( '20 – 40 triệu', 'xs' ),
			'40000000-60000000'  => __( '40 – 60 triệu', 'xs' ),
			'60000000-100000000' => __( '60 – 100 triệu', 'xs' ),
			'100000000-'         => __( 'Trên 100 triệu', 'xs' ),
		);
	}

	public static function cc_presets(): array {
		return array(
			'1-110'  => __( 'Đến 110 cc', 'xs' ),
			'111-125' => __( '111 – 125 cc', 'xs' ),
			'126-160' => __( '126 – 160 cc', 'xs' ),
			'161-'   => __( 'Trên 160 cc', 'xs' ),
		);
	}

	public static function km_options(): array {
		return array(
			5000  => __( 'Dưới 5.000 km', 'xs' ),
			10000 => __( 'Dưới 10.000 km', 'xs' ),
			20000 => __( 'Dưới 20.000 km', 'xs' ),
			30000 => __( 'Dưới 30.000 km', 'xs' ),
			50000 => __( 'Dưới 50.000 km', 'xs' ),
		);
	}

	public static function sort_options(): array {
		return array(
			'moi-nhat' => __( 'Mới nhất', 'xs' ),
			'gia-tang' => __( 'Giá tăng dần', 'xs' ),
			'gia-giam' => __( 'Giá giảm dần', 'xs' ),
		);
	}

	/**
	 * Làm sạch tham số (dữ liệu đầu vào ĐÃ được wp_unslash). Chỉ giữ khóa hợp lệ.
	 */
	public static function params_from( array $src ): array {
		$str = static function ( string $k ) use ( $src ): string {
			return isset( $src[ $k ] ) && is_scalar( $src[ $k ] ) ? (string) $src[ $k ] : '';
		};

		$p = array(
			'q'          => mb_substr( sanitize_text_field( $str( 'q' ) ), 0, 100 ),
			'hang'       => sanitize_title( $str( 'hang' ) ),
			'dong'       => sanitize_title( $str( 'dong' ) ),
			'loai'       => sanitize_title( $str( 'loai' ) ),
			'tinh_trang' => in_array( $str( 'tinh_trang' ), array( 'moi', 'cu' ), true ) ? $str( 'tinh_trang' ) : '',
			'mau'        => sanitize_title( $str( 'mau' ) ),
			'nam_tu'     => absint( $str( 'nam_tu' ) ),
			'nam_den'    => absint( $str( 'nam_den' ) ),
			'km_max'     => absint( $str( 'km_max' ) ),
			'gia'        => preg_match( '/^\d*-\d*$/', $str( 'gia' ) ) ? $str( 'gia' ) : '',
			'gia_tu'     => absint( $str( 'gia_tu' ) ),
			'gia_den'    => absint( $str( 'gia_den' ) ),
			'cc'         => preg_match( '/^\d*-\d*$/', $str( 'cc' ) ) ? $str( 'cc' ) : '',
			'con_hang'   => '1' === $str( 'con_hang' ) ? '1' : '',
			'sap_xep'    => isset( self::sort_options()[ $str( 'sap_xep' ) ] ) ? $str( 'sap_xep' ) : '',
			'trang'      => max( 1, absint( $str( 'trang' ) ) ),
		);
		// Chỉ giữ tham số có giá trị để URL gọn.
		return array_filter( $p, static fn( $v ) => '' !== $v && 0 !== $v && ! ( 1 === $v ) );
	}

	/** Số bộ lọc đang bật (không tính sắp xếp/phân trang). */
	public static function active_count( array $p ): int {
		unset( $p['sap_xep'], $p['trang'] );
		return count( $p );
	}

	private static function range( array $p, string $preset_key, string $min_key, string $max_key ): array {
		$min = 0;
		$max = 0;
		if ( ! empty( $p[ $preset_key ] ) && preg_match( '/^(\d*)-(\d*)$/', $p[ $preset_key ], $m ) ) {
			$min = (int) $m[1];
			$max = (int) $m[2];
		} elseif ( $min_key ) {
			$min = (int) ( $p[ $min_key ] ?? 0 );
			$max = (int) ( $p[ $max_key ] ?? 0 );
		}
		return array( $min, $max );
	}

	private static function num_clause( string $key, int $min, int $max ): ?array {
		if ( $min > 0 && $max > 0 ) {
			return array( 'key' => $key, 'value' => array( $min, $max ), 'type' => 'NUMERIC', 'compare' => 'BETWEEN' );
		}
		if ( $min > 0 ) {
			return array( 'key' => $key, 'value' => $min, 'type' => 'NUMERIC', 'compare' => '>=' );
		}
		if ( $max > 0 ) {
			return array( 'key' => $key, 'value' => $max, 'type' => 'NUMERIC', 'compare' => '<=' );
		}
		return null;
	}

	public static function build_args( array $p, int $per_page = self::PER_PAGE ): array {
		$tax = array( 'relation' => 'AND', array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array( 'xe-may' ) ) );
		$meta = array( 'relation' => 'AND' );

		// Dòng xe cụ thể ưu tiên hơn hãng.
		$brand_slug = ! empty( $p['dong'] ) ? $p['dong'] : ( $p['hang'] ?? '' );
		if ( $brand_slug ) {
			$tax[] = array( 'taxonomy' => 'xs_brand', 'field' => 'slug', 'terms' => array( $brand_slug ) );
		}
		foreach ( array( 'loai' => 'xs_bike_type', 'tinh_trang' => 'xs_condition', 'mau' => 'xs_color' ) as $param => $taxonomy ) {
			if ( ! empty( $p[ $param ] ) ) {
				$tax[] = array( 'taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => array( $p[ $param ] ) );
			}
		}

		list( $pmin, $pmax ) = self::range( $p, 'gia', 'gia_tu', 'gia_den' );
		$clauses             = array(
			self::num_clause( '_price', $pmin, $pmax ),
			self::num_clause( '_xs_year', (int) ( $p['nam_tu'] ?? 0 ), (int) ( $p['nam_den'] ?? 0 ) ),
			self::num_clause( '_xs_km', 0, (int) ( $p['km_max'] ?? 0 ) ),
		);
		list( $cmin, $cmax ) = self::range( $p, 'cc', '', '' );
		$clauses[]           = self::num_clause( '_xs_engine_cc', $cmin, $cmax );
		foreach ( array_filter( $clauses ) as $clause ) {
			$meta[] = $clause;
		}

		// Chỉ xe còn hàng (xe chưa có meta trạng thái coi như còn hàng).
		if ( ! empty( $p['con_hang'] ) ) {
			$meta[] = array(
				'relation' => 'OR',
				array( 'key' => '_xs_status', 'value' => XS_Vehicle_Status::AVAILABLE ),
				array( 'key' => '_xs_status', 'compare' => 'NOT EXISTS' ),
			);
		}

		$args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => $per_page,
			'paged'               => max( 1, (int) ( $p['trang'] ?? 1 ) ),
			'ignore_sticky_posts' => true,
			'tax_query'           => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery
		);
		if ( count( $meta ) > 1 ) {
			$args['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		if ( ! empty( $p['q'] ) ) {
			$args['s'] = $p['q'];
		}

		switch ( $p['sap_xep'] ?? '' ) {
			case 'gia-tang':
				$args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery
				$args['orderby']  = array( 'meta_value_num' => 'ASC', 'date' => 'DESC' );
				break;
			case 'gia-giam':
				$args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery
				$args['orderby']  = array( 'meta_value_num' => 'DESC', 'date' => 'DESC' );
				break;
			default:
				$args['orderby'] = 'date';
				$args['order']   = 'DESC';
		}
		return $args;
	}

	public static function run( array $params, int $per_page = self::PER_PAGE ): WP_Query {
		return new WP_Query( self::build_args( $params, $per_page ) );
	}

	/** Xe mới về. @return int[] */
	public static function latest( int $n = 8 ): array {
		$q = new WP_Query( array_merge( self::build_args( array(), $n ), array( 'fields' => 'ids', 'no_found_rows' => true ) ) );
		return array_map( 'intval', $q->posts );
	}

	/** Xe nổi bật (đánh dấu ★ trong danh sách sản phẩm WooCommerce). @return int[] */
	public static function featured( int $n = 8 ): array {
		$args               = self::build_args( array(), $n );
		$args['tax_query'][] = array( 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => array( 'featured' ) );
		$args['fields']     = 'ids';
		$args['no_found_rows'] = true;
		$q = new WP_Query( $args );
		return array_map( 'intval', $q->posts );
	}

	/** Xe tương tự: cùng loại xe hoặc cùng hãng, loại trừ chính nó. @return int[] */
	public static function related( int $id, int $n = 4 ): array {
		$or = array( 'relation' => 'OR' );
		$type = XS_Vehicle::first_term( $id, 'xs_bike_type' );
		if ( $type ) {
			$or[] = array( 'taxonomy' => 'xs_bike_type', 'field' => 'term_id', 'terms' => array( $type->term_id ) );
		}
		$bt = XS_Vehicle::brand_terms( $id );
		if ( $bt['brand'] ) {
			$or[] = array( 'taxonomy' => 'xs_brand', 'field' => 'term_id', 'terms' => array( $bt['brand']->term_id ) );
		}
		if ( count( $or ) < 2 ) {
			return array();
		}
		$args                  = self::build_args( array(), $n );
		$args['tax_query'][]   = $or;
		$args['post__not_in']  = array( $id );
		$args['fields']        = 'ids';
		$args['no_found_rows'] = true;
		$q = new WP_Query( $args );
		return array_map( 'intval', $q->posts );
	}
}
