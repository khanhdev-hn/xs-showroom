<?php
// File: xs-showroom/includes/data/class-xs-permalinks.php
defined( 'ABSPATH' ) || exit;

/**
 * Đường dẫn: xe máy  → /xe-may/[slug]/ ; phụ tùng → /phu-tung/[slug]/.
 * Trang danh mục là các Page thường (/xe-may/, /phu-tung/), không dùng archive mặc định của WooCommerce.
 * Chỉ flush_rewrite_rules() khi kích hoạt / hủy kích hoạt plugin.
 */
final class XS_Permalinks {

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'add_rules' ), 20 );
		add_filter( 'post_type_link', array( __CLASS__, 'product_link' ), 20, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'canonical_redirects' ), 1 );
	}

	public static function add_rules(): void {
		add_rewrite_rule( '^xe-may/([^/]+)/?$', 'index.php?product=$matches[1]', 'top' );
		add_rewrite_rule( '^phu-tung/([^/]+)/?$', 'index.php?product=$matches[1]', 'top' );
	}

	public static function product_link( string $link, WP_Post $post ): string {
		if ( 'product' !== $post->post_type || '' === $post->post_name || in_array( $post->post_status, array( 'draft', 'pending', 'auto-draft' ), true ) ) {
			return $link;
		}
		if ( (int) get_option( 'xs_deposit_product_id', 0 ) === (int) $post->ID ) {
			return home_url( '/' );
		}
		$base = has_term( 'phu-tung', 'product_cat', $post ) ? 'phu-tung' : 'xe-may';
		return home_url( '/' . $base . '/' . $post->post_name . '/' );
	}

	/** 301 về URL chuẩn; chuyển các trang mặc định của WooCommerce về trang của cửa hàng. */
	public static function canonical_redirects(): void {
		if ( is_admin() || is_preview() || is_customize_preview() ) {
			return;
		}

		// Trang cửa hàng/danh mục/giỏ hàng mặc định của WooCommerce không dùng.
		if ( is_shop() || is_product_taxonomy() ) {
			$to = ( is_product_category( 'phu-tung' ) ) ? XS_Pages::url( 'phu-tung' ) : XS_Pages::url( 'xe-may' );
			wp_safe_redirect( $to, 301 );
			exit;
		}
		if ( is_cart() ) {
			wp_safe_redirect( home_url( '/' ), 302 );
			exit;
		}

		if ( is_singular( 'product' ) ) {
			$id = (int) get_queried_object_id();
			// Sản phẩm hệ thống "Đặt cọc" không có trang riêng.
			if ( (int) get_option( 'xs_deposit_product_id', 0 ) === $id ) {
				wp_safe_redirect( home_url( '/' ), 302 );
				exit;
			}
			$canonical = get_permalink( $id );
			$req_path  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
			$can_path  = (string) wp_parse_url( (string) $canonical, PHP_URL_PATH );
			if ( $canonical && trim( $req_path, '/' ) !== trim( $can_path, '/' ) ) {
				$qs = isset( $_SERVER['QUERY_STRING'] ) ? sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ) ) : '';
				wp_safe_redirect( $canonical . ( $qs ? '?' . $qs : '' ), 301 );
				exit;
			}
		}
	}
}
