<?php
// File: xs-showroom/includes/frontend/class-xs-catalog.php
defined( 'ABSPATH' ) || exit;

/** Shortcode [xs_vehicle_catalog]: trang /xe-may/ với bộ lọc GET (chạy được khi tắt JS) + AJAX. */
final class XS_Catalog {

	public static function init(): void {
		add_shortcode( 'xs_vehicle_catalog', array( __CLASS__, 'render' ) );
	}

	public static function render(): string {
		// Bộ lọc chỉ ĐỌC dữ liệu công khai nên không cần nonce; mọi tham số đều được làm sạch/whitelist.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$params = XS_Vehicle_Query::params_from( wp_unslash( $_GET ) );
		$query  = XS_Vehicle_Query::run( $params );
		$html   = XS_Template::render(
			'vehicle/catalog.php',
			array(
				'params'   => $params,
				'query'    => $query,
				'page_url' => XS_Pages::url( 'xe-may' ),
			)
		);
		wp_reset_postdata();
		return $html;
	}

	/** Danh sách hãng và dòng xe cho ô lọc: [ ['slug'=>, 'name'=>, 'models'=>[ ['slug'=>,'name'=>], ... ] ], ... ]. */
	public static function brand_tree(): array {
		$brands = get_terms( array( 'taxonomy' => 'xs_brand', 'hide_empty' => true, 'parent' => 0, 'pad_counts' => true ) );
		if ( is_wp_error( $brands ) ) {
			return array();
		}
		$tree = array();
		foreach ( $brands as $brand ) {
			$models = get_terms( array( 'taxonomy' => 'xs_brand', 'hide_empty' => true, 'parent' => $brand->term_id ) );
			$tree[] = array(
				'slug'   => $brand->slug,
				'name'   => $brand->name,
				'models' => is_wp_error( $models ) ? array() : array_map( static fn( $m ) => array( 'slug' => $m->slug, 'name' => $m->name ), $models ),
			);
		}
		return $tree;
	}
}
