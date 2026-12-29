<?php
// File: xs-showroom/includes/frontend/class-xs-buyback-page.php
defined( 'ABSPATH' ) || exit;

/**
 * S10 — Thu mua xe cũ. Trang /thu-mua-xe/ ([xs_buyback]): form gửi yêu cầu (không định giá online)
 * → sau khi gửi, khách chọn lịch hẹn kiểm tra tại showroom (dùng chung engine lịch hẹn, loại kiem_tra_thu_mua).
 */
final class XS_Buyback_Page {

	public static function init(): void {
		add_shortcode( 'xs_buyback', array( __CLASS__, 'render' ) );
		add_action( 'wp_loaded', array( __CLASS__, 'handle_post' ), 30 );
		add_action( 'xs_account_render_yeu-cau-thu-mua', array( __CLASS__, 'render_account' ) );
		add_action( 'template_redirect', array( __CLASS__, 'guard' ), 4 );
	}

	public static function guard(): void {
		if ( XS_Pages::is( 'thu-mua-xe' ) && ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
			nocache_headers();
		}
	}

	public static function render_account(): void {
		XS_Template::get( 'account/buyback.php', array( 'requests' => XS_Buyback_Service::for_user( get_current_user_id() ) ) );
	}

	public static function render(): string {
		ob_start();
		wc_print_notices();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- chỉ đọc để hiển thị bước tiếp theo.
		$new_id = isset( $_GET['yeu_cau'] ) ? absint( wp_unslash( $_GET['yeu_cau'] ) ) : 0;
		$date   = isset( $_GET['ngay'] ) ? sanitize_text_field( wp_unslash( $_GET['ngay'] ) ) : '';
		// phpcs:enable

		if ( $new_id ) {
			$req = XS_Buyback_Service::get( $new_id );
			// Chỉ cho xem bước đặt lịch nếu là khách vãng lai vừa gửi (session) hoặc chủ yêu cầu đã đăng nhập.
			$owns = $req && ( ( is_user_logged_in() && (int) $req->user_id === get_current_user_id() ) || ( ! $req->user_id && (int) ( WC()->session ? WC()->session->get( 'xs_buyback_guest_' . $new_id ) : 0 ) ) );
			if ( $req && $owns && 'new' === $req->status ) {
				$slots = array();
				$error = '';
				if ( '' !== $date ) {
					$valid = XS_Schedule::validate_date( $date );
					if ( is_wp_error( $valid ) ) {
						$error = $valid->get_error_message();
					} else {
						$slots = XS_Schedule::slots( $date, XS_Schedule::TYPE_BUYBACK );
					}
				}
				XS_Template::get(
					'buyback/schedule.php',
					array(
						'request_id' => $new_id,
						'date'       => $date,
						'slots'      => $slots,
						'error'      => $error,
						'min_date'   => current_datetime()->format( 'Y-m-d' ),
						'max_date'   => current_datetime()->modify( '+' . max( 1, (int) XS_Settings::get( 'booking_horizon_days', 30 ) ) . ' days' )->format( 'Y-m-d' ),
					)
				);
				return (string) ob_get_clean();
			}
		}

		XS_Template::get( 'buyback/form.php', array( 'intro' => (string) XS_Settings::get( 'buyback_intro' ) ) );
		return (string) ob_get_clean();
	}

	public static function handle_post(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce kiểm tra bên dưới cho từng hành động.
		if ( is_admin() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['xs_action'] ) ) {
			return;
		}
		$action = sanitize_key( wp_unslash( $_POST['xs_action'] ) );
		// phpcs:enable
		if ( ! in_array( $action, array( 'buyback_submit', 'buyback_schedule' ), true ) ) {
			return;
		}

		if ( 'buyback_submit' === $action ) {
			$nonce = isset( $_POST['xs_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_nonce'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, 'xs_buyback_submit' ) || ! empty( $_POST['xs_website'] ) ) {
				wp_safe_redirect( XS_Pages::url( 'thu-mua-xe' ) );
				exit;
			}
			if ( ! XS_Helpers::throttle( 'buyback', 3, 10 * MINUTE_IN_SECONDS ) ) {
				wc_add_notice( __( 'Bạn gửi quá nhiều yêu cầu. Vui lòng thử lại sau.', 'xs' ), 'error' );
				wp_safe_redirect( XS_Pages::url( 'thu-mua-xe' ) );
				exit;
			}
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- $_FILES không cần unslash.
			$files  = $_FILES['images'] ?? array();
			$result = XS_Buyback_Service::create(
				array(
					'name'           => isset( $_POST['xs_name'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_name'] ) ) : '',
					'phone'          => isset( $_POST['xs_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_phone'] ) ) : '',
					'brand'          => isset( $_POST['xs_brand'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_brand'] ) ) : '',
					'model'          => isset( $_POST['xs_model'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_model'] ) ) : '',
					'plate'          => isset( $_POST['xs_plate'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_plate'] ) ) : '',
					'year'           => isset( $_POST['xs_year'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_year'] ) ) : '',
					'km'             => isset( $_POST['xs_km'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_km'] ) ) : '',
					'condition_note' => isset( $_POST['xs_condition'] ) ? sanitize_textarea_field( wp_unslash( $_POST['xs_condition'] ) ) : '',
					'note'           => isset( $_POST['xs_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['xs_note'] ) ) : '',
				),
				$files
			);
			if ( is_wp_error( $result ) ) {
				wc_add_notice( $result->get_error_message(), 'error' );
				wp_safe_redirect( XS_Pages::url( 'thu-mua-xe' ) );
				exit;
			}
			if ( ! is_user_logged_in() && function_exists( 'WC' ) && WC()->session ) {
				WC()->session->set( 'xs_buyback_guest_' . $result, 1 ); // Cho phép khách vãng lai đặt lịch ngay sau khi gửi, trong phiên hiện tại.
			}
			wc_add_notice( __( 'Đã gửi yêu cầu. Vui lòng chọn lịch hẹn mang xe đến showroom để kiểm tra.', 'xs' ) );
			wp_safe_redirect( add_query_arg( 'yeu_cau', $result, XS_Pages::url( 'thu-mua-xe' ) ) );
			exit;
		}

		// buyback_schedule
		$req_id = isset( $_POST['request_id'] ) ? absint( wp_unslash( $_POST['request_id'] ) ) : 0;
		$nonce  = isset( $_POST['xs_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_nonce'] ) ) : '';
		$date   = isset( $_POST['xs_date'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_date'] ) ) : '';
		$start  = isset( $_POST['xs_slot'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_slot'] ) ) : '';
		$back   = add_query_arg( array( 'yeu_cau' => $req_id, 'ngay' => $date ), XS_Pages::url( 'thu-mua-xe' ) );

		if ( ! wp_verify_nonce( $nonce, 'xs_buyback_schedule_' . $req_id ) ) {
			wc_add_notice( __( 'Phiên làm việc đã hết hạn. Vui lòng thử lại.', 'xs' ), 'error' );
			wp_safe_redirect( $back );
			exit;
		}
		$req = XS_Buyback_Service::get( $req_id );
		if ( ! $req || 'new' !== $req->status ) {
			wp_safe_redirect( XS_Pages::url( 'thu-mua-xe' ) );
			exit;
		}
		$appt_id = XS_Appointment_Service::create(
			array(
				'user_id'    => get_current_user_id() ?: (int) $req->user_id, // Khách vãng lai: gán tạm cho tài khoản hệ thống 0 sẽ bị chặn ở validate — xử lý riêng bên dưới.
				'type'       => XS_Schedule::TYPE_BUYBACK,
				'date'       => $date,
				'start'      => $start,
				'buyback_id' => $req_id,
				'note'       => sprintf( /* translators: %s: hãng và dòng xe */ __( 'Kiểm tra thu mua: %s', 'xs' ), trim( $req->brand . ' ' . $req->model ) ),
			)
		);
		if ( ! get_current_user_id() ) {
			// Khách vãng lai không có tài khoản: ghi lịch hẹn trực tiếp không qua XS_Schedule::book() (bỏ qua giới hạn theo user).
			$appt_id = self::book_guest_slot( $req_id, $date, $start );
		}
		if ( is_wp_error( $appt_id ) ) {
			wc_add_notice( $appt_id->get_error_message(), 'error' );
			wp_safe_redirect( $back );
			exit;
		}
		XS_Buyback_Service::attach_appointment( $req_id, (int) $appt_id );
		wc_add_notice( __( 'Đã đặt lịch hẹn kiểm tra xe tại showroom. Cửa hàng sẽ xác nhận với bạn sớm.', 'xs' ) );
		wp_safe_redirect( XS_Pages::url( 'thu-mua-xe' ) );
		exit;
	}

	/** Đặt khung giờ cho khách vãng lai (không có user_id) — vẫn qua khóa và kiểm tra sức chứa như XS_Schedule::book(). */
	private static function book_guest_slot( int $req_id, string $date, string $start ) {
		$valid = XS_Schedule::validate_date( $date );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
		global $wpdb;
		$key = 'slot_' . $date . '_' . $start . '_' . XS_Schedule::TYPE_BUYBACK;
		if ( ! XS_Lock::acquire_retry( $key, 15 ) ) {
			return new WP_Error( 'busy', __( 'Hệ thống đang bận, vui lòng thử lại.', 'xs' ) );
		}
		try {
			if ( XS_Schedule::booked_count( $date, $start, XS_Schedule::TYPE_BUYBACK ) >= XS_Schedule::capacity( XS_Schedule::TYPE_BUYBACK ) ) {
				return new WP_Error( 'full', __( 'Khung giờ này vừa đầy. Vui lòng chọn khung giờ khác.', 'xs' ) );
			}
			$req = XS_Buyback_Service::get( $req_id );
			$now = gmdate( 'Y-m-d H:i:s' );
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				XS_DB::table( 'appointments' ),
				array(
					'user_id'    => 0,
					'type'       => XS_Schedule::TYPE_BUYBACK,
					'buyback_id' => $req_id,
					'appt_date'  => $date,
					'slot_start' => $start . ':00',
					'slot_end'   => $start . ':00',
					'note'       => $req ? trim( $req->brand . ' ' . $req->model . ' — ' . $req->name . ' (' . $req->phone . ')' ) : '',
					'status'     => 'pending',
					'created_at' => $now,
					'updated_at' => $now,
				)
			);
			$appt_id = (int) $wpdb->insert_id;
			if ( $req ) {
				$rows = array(
					__( 'Khách', 'xs' )      => $req->name,
					__( 'Điện thoại', 'xs' ) => $req->phone,
					__( 'Xe', 'xs' )         => trim( $req->brand . ' ' . $req->model ),
					__( 'Thời gian', 'xs' )  => $date . ' ' . $start,
				);
				XS_Mailer::send( XS_Mailer::shop_email(), __( 'Lịch hẹn kiểm tra thu mua mới (khách vãng lai)', 'xs' ), __( 'Lịch hẹn kiểm tra mới', 'xs' ), XS_Mailer::rows( $rows ) . XS_Mailer::button( admin_url( 'admin.php?page=xs-appointments' ), __( 'Mở quản lý lịch hẹn', 'xs' ) ) );
			}
			XS_Logger::log( 'appointment_created', 'appointment', $appt_id, array( 'type' => XS_Schedule::TYPE_BUYBACK, 'guest' => true ) );
			return $appt_id;
		} finally {
			XS_Lock::release( $key );
		}
	}
}
