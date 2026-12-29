<?php
// File: xs-showroom/includes/core/class-xs-cron.php
defined( 'ABSPATH' ) || exit;

/**
 * WP-Cron: hủy đơn cọc quá hạn thanh toán và gửi email nhắc lịch hẹn (mỗi giờ).
 *
 * Khuyến nghị khi chạy thật: tắt WP-Cron theo lượt truy cập và gọi bằng cron của máy chủ.
 *   wp-config.php : define( 'DISABLE_WP_CRON', true );
 *   crontab       : 0-59/5 * * * * cd /đường/dẫn/site && wp cron event run --due-now >/dev/null 2>&1
 */
final class XS_Cron {

	public const HOOK_DEPOSITS  = 'xs_cancel_expired_deposits';
	public const HOOK_REMINDERS = 'xs_send_appointment_reminders';

	public static function init(): void {
		add_action( self::HOOK_DEPOSITS, array( 'XS_Deposit_Service', 'expire_overdue' ) );
		add_action( self::HOOK_REMINDERS, array( 'XS_Appointment_Service', 'send_due_reminders' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ), 30 ); // Tự lên lịch lại nếu bị mất.
	}

	public static function schedule(): void {
		foreach ( array( self::HOOK_DEPOSITS, self::HOOK_REMINDERS ) as $hook ) {
			if ( ! wp_next_scheduled( $hook ) ) {
				wp_schedule_event( time() + 300, 'hourly', $hook );
			}
		}
	}
}
