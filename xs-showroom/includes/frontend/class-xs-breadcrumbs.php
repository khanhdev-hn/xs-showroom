<?php
// File: xs-showroom/includes/frontend/class-xs-breadcrumbs.php
defined( 'ABSPATH' ) || exit;

/** Breadcrumb hiển thị (HTML) và dữ liệu BreadcrumbList dùng chung cho JSON-LD. */
final class XS_Breadcrumbs {

	/** @return array<int,array{0:string,1:string}> [ [nhãn, url], ... ] — mục cuối không có url. */
	public static function items(): array {
		$items = array( array( __( 'Trang chủ', 'xs' ), home_url( '/' ) ) );

		if ( is_front_page() ) {
			return array();
		}

		if ( is_singular( 'product' ) ) {
			$id     = (int) get_queried_object_id();
			$is_part = XS_Vehicle::is_part( $id );
			$items[] = $is_part ? array( __( 'Phụ tùng', 'xs' ), XS_Pages::url( 'phu-tung' ) ) : array( __( 'Xe máy', 'xs' ), XS_Pages::url( 'xe-may' ) );
			$bt = XS_Vehicle::brand_terms( $id );
			if ( $bt['brand'] && ! $is_part ) {
				$items[] = array( $bt['brand']->name, add_query_arg( 'hang', $bt['brand']->slug, XS_Pages::url( 'xe-may' ) ) );
			}
			$items[] = array( get_the_title( $id ), '' );
		} elseif ( is_singular( 'post' ) ) {
			$items[] = array( __( 'Blog', 'xs' ), XS_Pages::url( 'blog' ) );
			$cats    = get_the_category();
			if ( $cats ) {
				$items[] = array( $cats[0]->name, get_category_link( $cats[0] ) );
			}
			$items[] = array( get_the_title(), '' );
		} elseif ( is_page() ) {
			$ancestors = array_reverse( get_post_ancestors( get_queried_object_id() ) );
			foreach ( $ancestors as $aid ) {
				$items[] = array( get_the_title( $aid ), get_permalink( $aid ) );
			}
			$items[] = array( get_the_title( get_queried_object_id() ), '' );
		} elseif ( is_home() ) {
			$items[] = array( __( 'Blog', 'xs' ), '' );
		} elseif ( is_category() ) {
			$items[] = array( __( 'Blog', 'xs' ), XS_Pages::url( 'blog' ) );
			$items[] = array( single_cat_title( '', false ), '' );
		} elseif ( is_search() ) {
			$items[] = array( __( 'Tìm kiếm', 'xs' ), '' );
		} else {
			return array();
		}
		return $items;
	}

	public static function render(): string {
		$items = self::items();
		if ( count( $items ) < 2 ) {
			return '';
		}
		$html = '<nav class="xs-breadcrumbs" aria-label="' . esc_attr__( 'Đường dẫn', 'xs' ) . '"><ol>';
		$last = count( $items ) - 1;
		foreach ( $items as $i => $item ) {
			if ( $i === $last || '' === $item[1] ) {
				$html .= '<li aria-current="page">' . esc_html( $item[0] ) . '</li>';
			} else {
				$html .= '<li><a href="' . esc_url( $item[1] ) . '">' . esc_html( $item[0] ) . '</a></li>';
			}
		}
		return $html . '</ol></nav>';
	}
}
