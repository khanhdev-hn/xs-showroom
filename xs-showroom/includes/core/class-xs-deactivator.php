<?php
// File: xs-showroom/includes/core/class-xs-deactivator.php
defined( 'ABSPATH' ) || exit;

/** Hủy kích hoạt: chỉ dọn rewrite và cron; KHÔNG xóa dữ liệu. */
final class XS_Deactivator {

	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'xs_cancel_expired_deposits' ); // Đăng ký ở giai đoạn 2.
		wp_clear_scheduled_hook( 'xs_send_appointment_reminders' ); // Đăng ký ở giai đoạn 2.
		flush_rewrite_rules();
	}
}
