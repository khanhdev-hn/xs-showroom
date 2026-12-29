<?php
// File: xs-showroom/includes/services/class-xs-service-history-service.php
defined( 'ABSPATH' ) || exit;

/** S8 "Lịch sử bảo dưỡng" — bảng xs_service_history. Khách chỉ xem; chủ cửa hàng ghi sau khi hoàn tất lịch hẹn. */
final class XS_Service_History_Service {

	/** Lịch sử của MỘT xe, chỉ trả về nếu xe thuộc $user_id (chống IDOR). */
	public static function for_vehicle( int $vehicle_id, int $user_id ): array {
		if ( ! XS_Customer_Vehicle_Service::get_owned( $vehicle_id, $user_id ) ) {
			return array();
		}
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . XS_DB::table( 'service_history' ) . ' WHERE vehicle_id = %d ORDER BY service_date DESC, id DESC', $vehicle_id ) ); // phpcs:ignore WordPress.DB
		return $rows ?: array();
	}

	/** Toàn bộ lịch sử của khách, gộp theo mọi xe của họ. */
	public static function for_user( int $user_id ): array {
		global $wpdb;
		$t1 = XS_DB::table( 'service_history' );
		$t2 = XS_DB::table( 'customer_vehicles' );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT h.* FROM {$t1} h INNER JOIN {$t2} v ON v.id = h.vehicle_id WHERE v.user_id = %d ORDER BY h.service_date DESC, h.id DESC", $user_id ) ); // phpcs:ignore WordPress.DB
		return $rows ?: array();
	}

	public static function get( int $id ): ?object {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . XS_DB::table( 'service_history' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
		return $row ?: null;
	}

	/** Chủ cửa hàng ghi lịch sử sau khi lịch hẹn bảo dưỡng hoàn tất. @return int|WP_Error */
	public static function create( array $d ) {
		$vid = absint( $d['vehicle_id'] ?? 0 );
		if ( ! $vid || ! XS_Customer_Vehicle_Service::get( $vid ) ) {
			return new WP_Error( 'vehicle', __( 'Không tìm thấy xe của khách.', 'xs' ) );
		}
		$work = mb_substr( sanitize_textarea_field( (string) ( $d['work_done'] ?? '' ) ), 0, 1000 );
		if ( '' === $work ) {
			return new WP_Error( 'work', __( 'Vui lòng nhập nội dung đã thực hiện.', 'xs' ) );
		}
		global $wpdb;
		$now = gmdate( 'Y-m-d H:i:s' );
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			XS_DB::table( 'service_history' ),
			array(
				'vehicle_id'     => $vid,
				'appointment_id' => ! empty( $d['appointment_id'] ) ? absint( $d['appointment_id'] ) : null,
				'service_date'   => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $d['service_date'] ?? '' ) ) ? $d['service_date'] : current_datetime()->format( 'Y-m-d' ),
				'odometer'       => isset( $d['odometer'] ) && '' !== $d['odometer'] ? absint( $d['odometer'] ) : null,
				'work_done'      => $work,
				'note'           => mb_substr( sanitize_textarea_field( (string) ( $d['note'] ?? '' ) ), 0, 500 ),
				'cost'           => isset( $d['cost'] ) && '' !== $d['cost'] ? absint( $d['cost'] ) : null,
				'created_by'     => get_current_user_id(),
				'created_at'     => $now,
			)
		);
		$id = (int) $wpdb->insert_id;
		XS_Logger::log( 'service_history_added', 'service_history', $id, array( 'vehicle_id' => $vid ) );
		return $id;
	}
}
