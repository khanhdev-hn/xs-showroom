<?php
// File: xs-showroom/includes/core/class-xs-logger.php
defined( 'ABSPATH' ) || exit;

/** Nhật ký thao tác quan trọng (đổi trạng thái xe, xác nhận cọc, xóa dữ liệu...). */
final class XS_Logger {

	public static function log( string $action, string $object_type = '', int $object_id = 0, array $data = array() ): void {
		global $wpdb;
		$wpdb->insert(
			XS_DB::table( 'activity_log' ),
			array(
				'user_id'     => get_current_user_id(),
				'action'      => sanitize_key( $action ),
				'object_type' => sanitize_key( $object_type ),
				'object_id'   => $object_id,
				'details'     => wp_json_encode( $data, JSON_UNESCAPED_UNICODE ),
				'created_at'  => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%d', '%s', '%s', '%d', '%s', '%s' )
		);
	}
}
