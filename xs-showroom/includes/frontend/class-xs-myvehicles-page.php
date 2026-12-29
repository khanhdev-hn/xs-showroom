<?php
// File: xs-showroom/includes/frontend/class-xs-myvehicles-page.php
defined( 'ABSPATH' ) || exit;

/** S8 "Xe của tôi" và "Lịch sử bảo dưỡng" trong tài khoản. */
final class XS_MyVehicles_Page {

	public static function init(): void {
		add_action( 'xs_account_render_xe-cua-toi', array( __CLASS__, 'render_vehicles' ) );
		add_action( 'xs_account_render_lich-su-bao-duong', array( __CLASS__, 'render_history' ) );
		add_action( 'wp_loaded', array( __CLASS__, 'handle_post' ), 30 );
	}

	public static function render_vehicles(): void {
		wc_print_notices();
		$user_id = get_current_user_id();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ chọn xe đang sửa để hiển thị form.
		$edit_id = isset( $_GET['sua'] ) ? absint( wp_unslash( $_GET['sua'] ) ) : 0;
		$editing = $edit_id ? XS_Customer_Vehicle_Service::get_owned( $edit_id, $user_id ) : null;
		XS_Template::get(
			'account/vehicles.php',
			array(
				'vehicles' => XS_Customer_Vehicle_Service::for_user( $user_id ),
				'editing'  => $editing,
			)
		);
	}

	public static function render_history(): void {
		wc_print_notices();
		XS_Template::get(
			'account/service-history.php',
			array( 'history' => XS_Service_History_Service::for_user( get_current_user_id() ) )
		);
	}

	public static function handle_post(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce kiểm tra theo từng hành động.
		if ( is_admin() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['xs_action'] ) || ! is_user_logged_in() ) {
			return;
		}
		$action = sanitize_key( wp_unslash( $_POST['xs_action'] ) );
		// phpcs:enable
		if ( ! in_array( $action, array( 'save_vehicle', 'delete_vehicle' ), true ) ) {
			return;
		}
		$user_id = get_current_user_id();
		$back    = wc_get_account_endpoint_url( 'xe-cua-toi' );
		$nonce   = isset( $_POST['xs_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_nonce'] ) ) : '';

		if ( 'delete_vehicle' === $action ) {
			$id = isset( $_POST['vehicle_id'] ) ? absint( wp_unslash( $_POST['vehicle_id'] ) ) : 0;
			if ( wp_verify_nonce( $nonce, 'xs_del_vehicle_' . $id ) ) {
				$r = XS_Customer_Vehicle_Service::delete( $id, $user_id );
				is_wp_error( $r ) ? wc_add_notice( $r->get_error_message(), 'error' ) : wc_add_notice( __( 'Đã xóa xe.', 'xs' ) );
			}
			wp_safe_redirect( $back );
			exit;
		}

		// save_vehicle
		$id = isset( $_POST['vehicle_id'] ) ? absint( wp_unslash( $_POST['vehicle_id'] ) ) : 0;
		if ( ! wp_verify_nonce( $nonce, 'xs_save_vehicle_' . $id ) ) {
			wc_add_notice( __( 'Phiên làm việc đã hết hạn. Vui lòng thử lại.', 'xs' ), 'error' );
			wp_safe_redirect( $back );
			exit;
		}
		$data = array(
			'plate' => isset( $_POST['xs_plate'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_plate'] ) ) : '',
			'brand' => isset( $_POST['xs_brand'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_brand'] ) ) : '',
			'model' => isset( $_POST['xs_model'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_model'] ) ) : '',
			'year'  => isset( $_POST['xs_year'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_year'] ) ) : '',
			'note'  => isset( $_POST['xs_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['xs_note'] ) ) : '',
		);
		$r = $id ? XS_Customer_Vehicle_Service::update( $id, $user_id, $data ) : XS_Customer_Vehicle_Service::create( $user_id, $data );
		if ( is_wp_error( $r ) ) {
			wc_add_notice( $r->get_error_message(), 'error' );
			wp_safe_redirect( $id ? add_query_arg( 'sua', $id, $back ) : $back );
			exit;
		}
		wc_add_notice( $id ? __( 'Đã cập nhật xe.', 'xs' ) : __( 'Đã thêm xe.', 'xs' ) );
		wp_safe_redirect( $back );
		exit;
	}
}
