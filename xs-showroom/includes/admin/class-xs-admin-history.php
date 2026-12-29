<?php
// File: xs-showroom/includes/admin/class-xs-admin-history.php
defined( 'ABSPATH' ) || exit;

/** Xử lý lưu lịch sử bảo dưỡng (form ở Showroom → Lịch hẹn → Ghi lịch sử bảo dưỡng). */
final class XS_Admin_History {

	public static function init(): void {
		add_action( 'admin_post_xs_history_action', array( __CLASS__, 'handle' ) );
	}

	public static function handle(): void {
		if ( ! current_user_can( XS_Capabilities::CAP ) ) {
			wp_die( esc_html__( 'Bạn không có quyền thực hiện thao tác này.', 'xs' ) );
		}
		$appt_id = isset( $_POST['appointment_id'] ) ? absint( wp_unslash( $_POST['appointment_id'] ) ) : 0;
		check_admin_referer( 'xs_history_' . $appt_id );
		$appt = XS_Appointment_Service::get( $appt_id );
		if ( ! $appt || XS_Schedule::TYPE_SERVICE !== $appt->type ) {
			wp_die( esc_html__( 'Không tìm thấy lịch hẹn bảo dưỡng này.', 'xs' ) );
		}
		$r = XS_Service_History_Service::create(
			array(
				'vehicle_id'     => (int) $appt->vehicle_id,
				'appointment_id' => $appt_id,
				'service_date'   => isset( $_POST['service_date'] ) ? sanitize_text_field( wp_unslash( $_POST['service_date'] ) ) : '',
				'odometer'       => isset( $_POST['odometer'] ) ? sanitize_text_field( wp_unslash( $_POST['odometer'] ) ) : '',
				'work_done'      => isset( $_POST['work_done'] ) ? sanitize_textarea_field( wp_unslash( $_POST['work_done'] ) ) : '',
				'note'           => isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '',
				'cost'           => isset( $_POST['cost'] ) ? sanitize_text_field( wp_unslash( $_POST['cost'] ) ) : '',
			)
		);
		if ( is_wp_error( $r ) ) {
			set_transient( 'xs_admin_notice_' . get_current_user_id(), $r->get_error_message(), 30 );
			wp_safe_redirect( admin_url( 'admin.php?page=xs-appointments&add_history=' . $appt_id ) );
			exit;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=xs-appointments' ) );
		exit;
	}
}
