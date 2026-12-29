<?php
// File: xs-showroom/includes/frontend/class-xs-contact-page.php
defined( 'ABSPATH' ) || exit;

/**
 * S6 — Trang /lien-he/ ([xs_contact]): form "Nhận tư vấn", nút gọi và Zalo.
 * Chống spam: nonce, honeypot, giới hạn 3 yêu cầu / 10 phút / IP.
 * Xử lý POST ở template_redirect (trước khi in nội dung) theo kiểu Post-Redirect-Get; lỗi thì hiển thị lại form giữ nguyên dữ liệu.
 */
final class XS_Contact_Page {

	/** @var string[] */
	private static array $errors = array();
	private static array $old    = array();

	public static function init(): void {
		add_shortcode( 'xs_contact', array( __CLASS__, 'render' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_post' ), 6 );
	}

	public static function handle_post(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce kiểm tra ngay bên dưới.
		if ( ! XS_Pages::is( 'lien-he' ) || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || 'inquiry' !== ( $_POST['xs_action'] ?? '' ) ) {
			return;
		}
		// phpcs:enable
		$nonce = isset( $_POST['xs_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'xs_inquiry' ) ) {
			self::$errors[] = __( 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và gửi lại.', 'xs' );
			return;
		}
		// Honeypot: người thật không thấy ô này. Giả vờ thành công để bot không dò được.
		if ( ! empty( $_POST['xs_website'] ) ) {
			wp_safe_redirect( add_query_arg( 'gui', 'ok', XS_Pages::url( 'lien-he' ) ) );
			exit;
		}
		self::$old = array(
			'name'    => isset( $_POST['xs_name'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_name'] ) ) : '',
			'phone'   => isset( $_POST['xs_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_phone'] ) ) : '',
			'xe'      => isset( $_POST['xs_xe'] ) ? absint( wp_unslash( $_POST['xs_xe'] ) ) : 0,
			'message' => isset( $_POST['xs_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['xs_message'] ) ) : '',
		);
		if ( ! XS_Helpers::throttle( 'inquiry', 3, 10 * MINUTE_IN_SECONDS ) ) {
			self::$errors[] = __( 'Bạn gửi quá nhiều yêu cầu. Vui lòng thử lại sau ít phút hoặc gọi trực tiếp cho cửa hàng.', 'xs' );
			return;
		}
		$pid = self::$old['xe'];
		if ( $pid && ! XS_Vehicle::is_vehicle( $pid ) ) {
			$pid = 0;
		}
		$result = XS_Inquiry_Service::create(
			array(
				'type'       => XS_Inquiry_Service::TYPE_CONSULT,
				'product_id' => $pid,
				'user_id'    => get_current_user_id(),
				'name'       => self::$old['name'],
				'phone'      => self::$old['phone'],
				'message'    => self::$old['message'],
			)
		);
		if ( is_wp_error( $result ) ) {
			self::$errors[] = $result->get_error_message();
			return;
		}
		wp_safe_redirect( add_query_arg( 'gui', 'ok', XS_Pages::url( 'lien-he' ) ) );
		exit;
	}

	public static function render(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ đọc để hiển thị.
		$sent = isset( $_GET['gui'] ) && 'ok' === $_GET['gui'];
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$xe   = isset( $_GET['xe'] ) ? absint( wp_unslash( $_GET['xe'] ) ) : 0;
		$user = wp_get_current_user();

		$old = self::$old + array(
			'name'    => $user->ID ? (string) $user->display_name : '',
			'phone'   => $user->ID ? (string) get_user_meta( $user->ID, 'xs_phone', true ) : '',
			'xe'      => XS_Vehicle::is_vehicle( $xe ) ? $xe : 0,
			'message' => '',
		);

		$vehicles = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'tax_query'      => array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array( 'xe-may' ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);

		return XS_Template::render(
			'contact/form.php',
			array(
				'sent'     => $sent,
				'errors'   => self::$errors,
				'old'      => $old,
				'vehicles' => array_map( 'intval', $vehicles->posts ),
			)
		);
	}
}
