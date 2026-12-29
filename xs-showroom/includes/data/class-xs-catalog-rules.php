<?php
// File: xs-showroom/includes/data/class-xs-catalog-rules.php
defined( 'ABSPATH' ) || exit;

/**
 * Quy tắc "không bán qua giỏ hàng": mọi sản phẩm KHÔNG thể mua, trừ sản phẩm hệ thống "Đặt cọc".
 * Đồng thời ẩn giỏ hàng/mini-cart và loại sản phẩm hệ thống khỏi tìm kiếm, sitemap.
 */
final class XS_Catalog_Rules {

	public static function init(): void {
		add_filter( 'woocommerce_is_purchasable', array( __CLASS__, 'block_purchase' ), 99, 2 );
		add_filter( 'woocommerce_variation_is_purchasable', array( __CLASS__, 'block_purchase' ), 99, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate_add_to_cart' ), 99, 2 );
		add_filter( 'woocommerce_loop_add_to_cart_link', '__return_empty_string', 99 );
		add_action( 'widgets_init', array( __CLASS__, 'unregister_cart_widget' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'dequeue_cart_fragments' ), 100 );
		add_action( 'pre_get_posts', array( __CLASS__, 'exclude_system_product' ) );
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'exclude_from_sitemap' ), 10, 2 );
	}

	public static function deposit_product_id(): int {
		return (int) get_option( 'xs_deposit_product_id', 0 );
	}

	/** @param mixed $product WC_Product */
	public static function block_purchase( bool $purchasable, $product ): bool {
		if ( ! $product instanceof WC_Product ) {
			return $purchasable;
		}
		return self::deposit_product_id() === $product->get_id() ? $purchasable : false;
	}

	public static function validate_add_to_cart( bool $valid, $product_id ): bool {
		if ( (int) $product_id !== self::deposit_product_id() ) {
			wc_add_notice( __( 'Sản phẩm này không bán qua giỏ hàng. Vui lòng đặt cọc hoặc liên hệ cửa hàng.', 'xs' ), 'error' );
			return false;
		}
		return $valid;
	}

	public static function unregister_cart_widget(): void {
		unregister_widget( 'WC_Widget_Cart' );
	}

	/** Bỏ script cập nhật mini-cart bằng AJAX trên mọi trang (giảm request thừa). */
	public static function dequeue_cart_fragments(): void {
		wp_dequeue_script( 'wc-cart-fragments' );
	}

	public static function exclude_system_product( WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
			return;
		}
		$id = self::deposit_product_id();
		if ( $id ) {
			$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), array( $id ) ) );
		}
	}

	public static function exclude_from_sitemap( array $args, string $post_type ): array {
		if ( 'product' === $post_type && self::deposit_product_id() ) {
			$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), array( self::deposit_product_id() ) );
		}
		return $args;
	}
}
