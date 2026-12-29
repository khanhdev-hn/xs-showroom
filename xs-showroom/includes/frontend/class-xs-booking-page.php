<?php
// File: xs-showroom/includes/frontend/class-xs-booking-page.php
defined( 'ABSPATH' ) || exit;

/**
 * S7 — Đặt lịch xem xe (/dat-lich-xem-xe/?xe=ID) và mục "Lịch hẹn" trong tài khoản.
 * Hoạt động cả khi tắt JS: chọn ngày (GET) → server hiển thị khung giờ → chọn giờ và gửi (POST).
 */
final class XS_Booking_Page {

	public static function init(): void {
		add_shortcode( 'xs_book_viewing', array( __CLASS__, 'render_viewing' ) );
		add_action( 'template_redirect', array( __CLASS__, 'guard' ), 4 );
		add_action( 'wp_loaded', array( __CLASS__, 'handle_post' ), 30 );
		add_action( 'xs_account_render_lich-hen', array( __CLASS__, 'render_account' ) );
	}

	public static function guard(): void {
		if ( XS_Pages::is( 'dat-lich-xem-xe' ) && ! is_user_logged_in() ) {
			wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( XS_Account::current_url() ), XS_Pages::url( 'dang-nhap' ) ) );
			exit;
		}
		if ( XS_Pages::is( 'dat-lich-xem-xe' ) && ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
			nocache_headers();
		}
	}

	public static function render_viewing(): string {
		// Chỉ ĐỌC tham số để hiển thị; thao tác ghi kiểm tra nonce ở handle_post().
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$vid  = isset( $_GET['xe'] ) ? absint( wp_unslash( $_GET['xe'] ) ) : 0;
		$date = isset( $_GET['ngay'] ) ? sanitize_text_field( wp_unslash( $_GET['ngay'] ) ) : '';
		// phpcs:enable

		ob_start();
		wc_print_notices();

		$valid_vehicle = $vid && 'publish' === get_post_status( $vid ) && XS_Vehicle::is_vehicle( $vid );
		if ( ! $valid_vehicle ) {
			echo '<div class="xs-empty"><p><strong>' . esc_html__( 'Vui lòng chọn xe cần xem.', 'xs' ) . '</strong></p><a class="xs-btn xs-btn--primary" href="' . esc_url( XS_Pages::url( 'xe-may' ) ) . '">' . esc_html__( 'Xem xe máy', 'xs' ) . '</a></div>';
			return (string) ob_get_clean();
		}

		$slots = array();
		$error = '';
		if ( '' !== $date ) {
			$valid = XS_Schedule::validate_date( $date );
			if ( is_wp_error( $valid ) ) {
				$error = $valid->get_error_message();
			} else {
				$slots = XS_Schedule::slots( $date, XS_Schedule::TYPE_VIEW );
			}
		}
		XS_Template::get(
			'booking/viewing-form.php',
			array(
				'vehicle_id' => $vid,
				'status'     => XS_Vehicle::status( $vid ),
				'date'       => $date,
				'slots'      => $slots,
				'error'      => $error,
				'min_date'   => current_datetime()->format( 'Y-m-d' ),
				'max_date'   => current_datetime()->modify( '+' . max( 1, (int) XS_Settings::get( 'booking_horizon_days', 30 ) ) . ' days' )->format( 'Y-m-d' ),
			)
		);
		return (string) ob_get_clean();
	}

	public static function render_account(): void {
		$user_id = get_current_user_id();
		wc_print_notices();
		XS_Template::get(
			'account/appointments.php',
			array(
				'appointments' => XS_Appointment_Service::for_user( $user_id ),
			)
		);
	}

	public static function handle_post(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce kiểm tra bên dưới cho từng hành động.
		if ( is_admin() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['xs_action'] ) ) {
			return;
		}
		$action = sanitize_key( wp_unslash( $_POST['xs_action'] ) );
		// phpcs:enable
		if ( ! in_array( $action, array( 'book_viewing', 'cancel_appointment' ), true ) || ! is_user_logged_in() || ! function_exists( 'wc_add_notice' ) ) {
			return;
		}
		$user_id = get_current_user_id();
		$nonce   = isset( $_POST['xs_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_nonce'] ) ) : '';

		if ( 'cancel_appointment' === $action ) {
			$id = isset( $_POST['appointment_id'] ) ? absint( wp_unslash( $_POST['appointment_id'] ) ) : 0;
			if ( ! wp_verify_nonce( $nonce, 'xs_cancel_appt_' . $id ) ) {
				wc_add_notice( __( 'Phiên làm việc đã hết hạn. Vui lòng thử lại.', 'xs' ), 'error' );
			} else {
				$r = XS_Appointment_Service::cancel_by_customer( $id, $user_id ); // Chỉ hủy được lịch của chính mình.
				is_wp_error( $r ) ? wc_add_notice( $r->get_error_message(), 'error' ) : wc_add_notice( __( 'Đã hủy lịch hẹn.', 'xs' ) );
			}
			wp_safe_redirect( wc_get_account_endpoint_url( 'lich-hen' ) );
			exit;
		}

		// book_viewing
		$vid   = isset( $_POST['vehicle_id'] ) ? absint( wp_unslash( $_POST['vehicle_id'] ) ) : 0;
		$date  = isset( $_POST['xs_date'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_date'] ) ) : '';
		$start = isset( $_POST['xs_slot'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_slot'] ) ) : '';
		$note  = isset( $_POST['xs_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['xs_note'] ) ) : '';
		$back  = add_query_arg( array( 'xe' => $vid, 'ngay' => $date ), XS_Pages::url( 'dat-lich-xem-xe' ) );

		if ( ! wp_verify_nonce( $nonce, 'xs_book_viewing_' . $vid ) ) {
			wc_add_notice( __( 'Phiên làm việc đã hết hạn. Vui lòng thử lại.', 'xs' ), 'error' );
			wp_safe_redirect( $back );
			exit;
		}
		if ( ! $vid || 'publish' !== get_post_status( $vid ) || ! XS_Vehicle::is_vehicle( $vid ) || XS_Vehicle_Status::AVAILABLE !== XS_Vehicle::status( $vid ) ) {
			wc_add_notice( __( 'Xe này không còn nhận đặt lịch xem.', 'xs' ), 'error' );
			wp_safe_redirect( XS_Pages::url( 'xe-may' ) );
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
				'type'       => XS_Schedule::TYPE_VIEW,
				'date'       => $date,
				'start'      => $start,
				'product_id' => $vid,
				'note'       => $note,
			)
		);
		if ( is_wp_error( $result ) ) {
			wc_add_notice( $result->get_error_message(), 'error' );
			wp_safe_redirect( $back );
			exit;
		}
		wc_add_notice( __( 'Đã gửi yêu cầu đặt lịch xem xe. Cửa hàng sẽ xác nhận với bạn sớm.', 'xs' ) );
		wp_safe_redirect( wc_get_account_endpoint_url( 'lich-hen' ) );
		exit;
	}
}
