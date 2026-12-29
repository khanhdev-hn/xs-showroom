<?php
// File: xs-showroom/includes/frontend/class-xs-reviews.php
defined( 'ABSPATH' ) || exit;

/**
 * S12 — Đánh giá: dùng đánh giá sản phẩm gốc của WooCommerce, nhưng chỉ khách ĐÃ MUA (đơn hoàn tất)
 * hoặc ĐÃ ĐẶT CỌC (đơn đặt cọc đang xử lý/hoàn tất) cho đúng xe đó mới được đánh giá.
 * Chủ cửa hàng phản hồi bằng cách trả lời bình luận như bình thường (tính năng có sẵn của WordPress).
 */
final class XS_Reviews {

	public static function init(): void {
		add_filter( 'woocommerce_product_review_comment_form_args', array( __CLASS__, 'form_args' ) );
		add_filter( 'preprocess_comment', array( __CLASS__, 'guard_submit' ) );
		add_action( 'add_meta_boxes_comment', array( __CLASS__, 'featured_meta_box' ) );
		add_action( 'edit_comment', array( __CLASS__, 'save_featured' ) );
	}

	/** Khách hàng CÓ đơn liên quan (mua hoặc đặt cọc) tới sản phẩm này chưa? */
	public static function is_verified( int $user_id, int $product_id ): bool {
		if ( ! $user_id ) {
			return false;
		}
		$orders = wc_get_orders(
			array(
				'customer_id' => $user_id,
				'status'      => array( 'completed', 'processing' ),
				'limit'       => 20,
				'return'      => 'objects',
			)
		);
		foreach ( $orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				if ( (int) $item->get_product_id() === $product_id ) {
					return true;
				}
			}
			// Đơn đặt cọc: sản phẩm trong đơn là "Đặt cọc", xe thật nằm ở meta _xs_vehicle_id.
			if ( XS_Deposit_Service::is_deposit_order( $order ) && XS_Deposit_Service::vehicle_id( $order ) === $product_id ) {
				return true;
			}
		}
		return false;
	}

	public static function form_args( array $args ): array {
		if ( ! is_singular( 'product' ) || ! XS_Vehicle::is_vehicle( (int) get_the_ID() ) ) {
			return $args; // Chỉ giới hạn đánh giá cho xe máy; phụ tùng không qua giỏ hàng/đặt cọc nên không áp dụng.
		}
		$pid = (int) get_the_ID();
		if ( ! is_user_logged_in() ) {
			$args['comment_notes_before'] = '<p class="xs-hint">' . esc_html__( 'Vui lòng đăng nhập bằng tài khoản đã mua hoặc đã đặt cọc xe này để gửi đánh giá.', 'xs' ) . '</p>';
			$args['comment_field']        = '';
		} elseif ( ! self::is_verified( get_current_user_id(), $pid ) ) {
			$args['comment_notes_before'] = '<p class="xs-hint">' . esc_html__( 'Chỉ khách đã mua hoặc đã đặt cọc xe này mới có thể đánh giá.', 'xs' ) . '</p>';
			$args['comment_field']        = '';
		}
		return $args;
	}

	/** Chặn gửi ở phía server (phòng khi ai đó gửi thẳng không qua form). */
	public static function guard_submit( array $data ): array {
		$post = get_post( (int) ( $data['comment_post_ID'] ?? 0 ) );
		if ( ! $post || 'product' !== $post->post_type || ! XS_Vehicle::is_vehicle( $post->ID ) ) {
			return $data; // Chỉ giới hạn đánh giá cho xe máy.
		}
		// Chỉ áp dụng cho việc gửi review có rating (theo cơ chế review của WooCommerce); bình luận thường không có rating để né.
		if ( empty( $_POST['rating'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce đã xử lý nonce của form đánh giá.
			return $data;
		}
		if ( ! is_user_logged_in() || ! self::is_verified( get_current_user_id(), (int) $post->ID ) ) {
			wp_die( esc_html__( 'Chỉ khách đã mua hoặc đã đặt cọc xe này mới có thể đánh giá.', 'xs' ), '', array( 'back_link' => true ) );
		}
		return $data;
	}

	/** Meta box "Hiển thị ở trang chủ" khi sửa một bình luận đánh giá trong wp-admin. */
	public static function featured_meta_box( WP_Comment $comment ): void {
		if ( 'review' !== $comment->comment_type && ! get_comment_meta( $comment->comment_ID, 'rating', true ) ) {
			return;
		}
		add_meta_box( 'xs_featured_review', __( 'XeNgon — Trang chủ', 'xs' ), static function ( $comment ) {
			wp_nonce_field( 'xs_featured_review', 'xs_featured_nonce' );
			printf(
				'<label><input type="checkbox" name="xs_featured" value="1" %s /> %s</label>',
				checked( get_comment_meta( $comment->comment_ID, '_xs_featured', true ), '1', false ),
				esc_html__( 'Hiển thị đánh giá này trong khối "Khách hàng nói gì" ở trang chủ', 'xs' )
			);
		}, 'comment', 'normal' );
	}

	public static function save_featured( int $comment_id ): void {
		$nonce = isset( $_POST['xs_featured_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_featured_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'xs_featured_review' ) || ! current_user_can( 'moderate_comments' ) ) {
			return;
		}
		empty( $_POST['xs_featured'] ) ? delete_comment_meta( $comment_id, '_xs_featured' ) : update_comment_meta( $comment_id, '_xs_featured', '1' );
	}
}
