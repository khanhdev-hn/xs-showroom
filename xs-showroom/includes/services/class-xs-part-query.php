<?php
// File: xs-showroom/includes/services/class-xs-part-query.php
defined( 'ABSPATH' ) || exit;

/** S9 — Dựng truy vấn danh mục phụ tùng: lọc theo loại phụ tùng, hãng, dòng xe tương thích. */
final class XS_Part_Query {

	public const PER_PAGE = 12;

	public static function params_from( array $src ): array {
		$str = static fn( string $k ) => isset( $src[ $k ] ) && is_scalar( $src[ $k ] ) ? (string) $src[ $k ] : '';
		$p   = array(
			'q'      => mb_substr( sanitize_text_field( $str( 'q' ) ), 0, 100 ),
			'loai'   => sanitize_title( $str( 'loai' ) ),
			'hang'   => sanitize_title( $str( 'hang' ) ),
			'dong'   => sanitize_title( $str( 'dong' ) ),
			'con_hang' => '1' === $str( 'con_hang' ) ? '1' : '',
			'trang'  => max( 1, absint( $str( 'trang' ) ) ),
		);
		return array_filter( $p, static fn( $v ) => '' !== $v && 0 !== $v );
	}

	public static function active_count( array $p ): int {
		unset( $p['trang'] );
		return count( $p );
	}

	public static function build_args( array $p, int $per_page = self::PER_PAGE ): array {
		$tax = array( 'relation' => 'AND', array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array( 'phu-tung' ) ) );
		if ( ! empty( $p['loai'] ) ) {
			$tax[] = array( 'taxonomy' => 'xs_part_type', 'field' => 'slug', 'terms' => array( $p['loai'] ) );
		}
		$brand_slug = ! empty( $p['dong'] ) ? $p['dong'] : ( $p['hang'] ?? '' );
		if ( $brand_slug ) {
			$tax[] = array( 'taxonomy' => 'xs_brand', 'field' => 'slug', 'terms' => array( $brand_slug ) );
		}
		$args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => $per_page,
			'paged'               => (int) ( $p['trang'] ?? 1 ),
			'ignore_sticky_posts' => true,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'tax_query'           => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery
		);
		if ( ! empty( $p['q'] ) ) {
			$args['s'] = $p['q'];
		}
		if ( ! empty( $p['con_hang'] ) ) {
			$args['meta_query'] = array( array( 'key' => '_stock_status', 'value' => 'instock' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		return $args;
	}

	public static function run( array $params, int $per_page = self::PER_PAGE ): WP_Query {
		return new WP_Query( self::build_args( $params, $per_page ) );
	}

	/** Dòng xe mà phụ tùng này tương thích (dùng chung taxonomy xs_brand với xe máy). @return WP_Term[] */
	public static function compatible_models( int $part_id ): array {
		$terms = get_the_terms( $part_id, 'xs_brand' );
		return is_array( $terms ) ? $terms : array();
	}
}
