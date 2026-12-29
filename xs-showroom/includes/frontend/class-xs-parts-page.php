<?php
// File: xs-showroom/includes/frontend/class-xs-parts-page.php
defined( 'ABSPATH' ) || exit;

/** S9 — Danh mục và chi tiết phụ tùng. Không giỏ hàng: chỉ nút "Liên hệ đặt hàng" tạo yêu cầu vào xs_inquiries. */
final class XS_Parts_Page {

	public static function init(): void {
		add_shortcode( 'xs_part_catalog', array( __CLASS__, 'render_catalog' ) );
		add_filter( 'template_include', array( __CLASS__, 'single_template' ), 99 );
		add_action( 'wp_loaded', array( __CLASS__, 'handle_inquiry' ), 30 );
		// Ẩn/hiện tồn kho theo Cài đặt.
		add_filter( 'woocommerce_get_availability', array( __CLASS__, 'filter_availability' ), 10, 2 );
	}

	public static function render_catalog(): string {
		// Chỉ đọc để lọc công khai; không cần nonce.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$params = XS_Part_Query::params_from( wp_unslash( $_GET ) );
		$query  = XS_Part_Query::run( $params );
		$html   = XS_Template::render(
			'part/catalog.php',
			array( 'params' => $params, 'query' => $query, 'page_url' => XS_Pages::url( 'phu-tung' ) )
		);
		wp_reset_postdata();
		return $html;
	}

	public static function single_template( string $template ): string {
		if ( is_singular( 'product' ) && XS_Vehicle::is_part( (int) get_queried_object_id() ) ) {
			return XS_Template::locate( 'single-part.php' );
		}
		return $template;
	}

	public static function filter_availability( array $a, $product ) {
		if ( ! ( $product instanceof WC_Product ) || ! XS_Vehicle::is_part( $product->get_id() ) ) {
			return $a;
		}
		if ( empty( XS_Settings::get( 'show_part_stock', 1 ) ) ) {
			return array( 'availability' => '', 'class' => '' );
		}
		return $a;
	}

	public static function handle_inquiry(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce kiểm tra bên dưới.
		if ( is_admin() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || 'part_inquiry' !== ( $_POST['xs_action'] ?? '' ) ) {
			return;
		}
		$nonce = isset( $_POST['xs_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_nonce'] ) ) : '';
		$pid   = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		// phpcs:enable
		$back = $pid && get_permalink( $pid ) ? get_permalink( $pid ) : XS_Pages::url( 'phu-tung' );

		if ( ! wp_verify_nonce( $nonce, 'xs_part_inquiry_' . $pid ) || ! empty( $_POST['xs_website'] ) ) { // Honeypot: bot mới điền ô này.
			wp_safe_redirect( $back );
			exit;
		}
		if ( ! XS_Helpers::throttle( 'part_inquiry', 3, 10 * MINUTE_IN_SECONDS ) ) {
			wp_die( esc_html__( 'Bạn gửi quá nhiều yêu cầu. Vui lòng thử lại sau ít phút.', 'xs' ) );
		}
		$user = wp_get_current_user();
		$result = XS_Inquiry_Service::create(
			array(
				'type'       => XS_Inquiry_Service::TYPE_PART,
				'product_id' => XS_Vehicle::is_part( $pid ) ? $pid : 0,
				'user_id'    => get_current_user_id(),
				'name'       => isset( $_POST['xs_name'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_name'] ) ) : ( $user->ID ? $user->display_name : '' ),
				'phone'      => isset( $_POST['xs_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_phone'] ) ) : ( $user->ID ? (string) get_user_meta( $user->ID, 'xs_phone', true ) : '' ),
				'message'    => isset( $_POST['xs_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['xs_message'] ) ) : '',
			)
		);
		wp_safe_redirect( add_query_arg( 'gui', is_wp_error( $result ) ? 'loi' : 'ok', $back ) );
		exit;
	}
}
