<?php
// File: xs-showroom/includes/frontend/class-xs-maintenance-page.php
defined( 'ABSPATH' ) || exit;

/**
 * S8 — Đặt lịch bảo dưỡng tại /bao-duong/ ([xs_book_service]): chỉ đặt lịch đưa xe TẬN QUÁN,
 * không có đón xe hoặc dịch vụ tại nhà. Khách chọn một xe trong "Xe của tôi" (thêm nhanh nếu chưa có),
 * chọn dịch vụ (theo Cài đặt), ngày và khung giờ (dùng chung engine lịch hẹn).
 */
final class XS_Maintenance_Page {

	public static function init(): void {
		add_shortcode( 'xs_book_service', array( __CLASS__, 'render' ) );
		add_action( 'template_redirect', array( __CLASS__, 'guard' ), 4 );
		add_action( 'wp_loaded', array( __CLASS__, 'handle_post' ), 30 );
	}

	public static function guard(): void {
		if ( XS_Pages::is( 'bao-duong' ) ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			nocache_headers();
		}
	}

	public static function render(): string {
		ob_start();
		wc_print_notices();

		if ( ! is_user_logged_in() ) {
			XS_Template::get(
				'booking/service-intro.php',
				array( 'login_url' => add_query_arg( 'redirect_to', rawurlencode( XS_Pages::url( 'bao-duong' ) ), XS_Pages::url( 'dang-nhap' ) ) )
			);
			return (string) ob_get_clean();
		}

		$user_id = get_current_user_id();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- chỉ đọc để hiển thị.
		$date = isset( $_GET['ngay'] ) ? sanitize_text_field( wp_unslash( $_GET['ngay'] ) ) : '';
		$vid  = isset( $_GET['xe'] ) ? absint( wp_unslash( $_GET['xe'] ) ) : 0;
		// phpcs:enable

		$vehicles = XS_Customer_Vehicle_Service::for_user( $user_id );
		$vid      = XS_Customer_Vehicle_Service::get_owned( $vid, $user_id ) ? $vid : 0;

		$slots = array();
		$error = '';
		if ( '' !== $date ) {
			$valid = XS_Schedule::validate_date( $date );
			if ( is_wp_error( $valid ) ) {
				$error = $valid->get_error_message();
			} else {
				$slots = XS_Schedule::slots( $date, XS_Schedule::TYPE_SERVICE );
			}
		}

		XS_Template::get(
			'booking/service-form.php',
			array(
				'vehicles' => $vehicles,
				'vehicle_id' => $vid,
				'services' => XS_Schedule::services(),
				'date'     => $date,
				'slots'    => $slots,
				'error'    => $error,
				'min_date' => current_datetime()->format( 'Y-m-d' ),
				'max_date' => current_datetime()->modify( '+' . max( 1, (int) XS_Settings::get( 'booking_horizon_days', 30 ) ) . ' days' )->format( 'Y-m-d' ),
			)
		);
		return (string) ob_get_clean();
	}

	public static function handle_post(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce kiểm tra bên dưới.
		if ( is_admin() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || 'book_service' !== ( $_POST['xs_action'] ?? '' ) || ! is_user_logged_in() ) {
			return;
		}
		// phpcs:enable
		$user_id = get_current_user_id();
		$nonce   = isset( $_POST['xs_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_nonce'] ) ) : '';
		$date    = isset( $_POST['xs_date'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_date'] ) ) : '';
		$start   = isset( $_POST['xs_slot'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_slot'] ) ) : '';
		$service = isset( $_POST['xs_service'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_service'] ) ) : '';
		$vid     = isset( $_POST['vehicle_id'] ) ? absint( wp_unslash( $_POST['vehicle_id'] ) ) : 0;
		$note    = isset( $_POST['xs_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['xs_note'] ) ) : '';
		$back    = add_query_arg( array( 'xe' => $vid, 'ngay' => $date ), XS_Pages::url( 'bao-duong' ) );

		if ( ! wp_verify_nonce( $nonce, 'xs_book_service' ) ) {
			wc_add_notice( __( 'Phiên làm việc đã hết hạn. Vui lòng thử lại.', 'xs' ), 'error' );
			wp_safe_redirect( $back );
			exit;
		}
		if ( ! XS_Customer_Vehicle_Service::get_owned( $vid, $user_id ) ) {
			wc_add_notice( __( 'Vui lòng chọn một xe hợp lệ trong "Xe của tôi".', 'xs' ), 'error' );
			wp_safe_redirect( XS_Pages::url( 'bao-duong' ) );
			exit;
		}
		if ( XS_Account::missing_profile_fields( $user_id ) ) {
			wc_add_notice( __( 'Vui lòng bổ sung họ tên, số điện thoại và địa chỉ trong hồ sơ trước khi đặt lịch.', 'xs' ), 'error' );
			wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
			exit;
		}
		if ( ! XS_Helpers::throttle( 'book_' . $user_id, 10, HOUR_IN_SECONDS ) ) {
			wc_add_notice( __( 'Bạn thao tác quá nhiều lần. Vui lòng thử lại sau.', 'xs' ), 'error' );
			wp_safe_redirect( $back );
			exit;
		}

		$result = XS_Appointment_Service::create(
			array(
				'user_id'    => $user_id,
				'type'       => XS_Schedule::TYPE_SERVICE,
				'date'       => $date,
				'start'      => $start,
				'vehicle_id' => $vid,
				'service'    => $service,
				'note'       => $note,
			)
		);
		if ( is_wp_error( $result ) ) {
			wc_add_notice( $result->get_error_message(), 'error' );
			wp_safe_redirect( $back );
			exit;
		}
		wc_add_notice( __( 'Đã gửi yêu cầu đặt lịch bảo dưỡng. Cửa hàng sẽ xác nhận với bạn sớm.', 'xs' ) );
		wp_safe_redirect( wc_get_account_endpoint_url( 'lich-hen' ) );
		exit;
	}
}
