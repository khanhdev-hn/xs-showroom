<?php
// File: xs-showroom/includes/services/class-xs-appointment-service.php
defined( 'ABSPATH' ) || exit;

/** Lịch hẹn (bảng xs_appointments): tạo, đọc, đổi trạng thái, hủy, nhắc lịch, email. */
final class XS_Appointment_Service {

	/** Khách chỉ được tự hủy khi còn cách giờ hẹn ít nhất ngần này phút. */
	public const CUSTOMER_CANCEL_MIN = 120;

	// ------------------------------------------------------------------ Đọc.

	public static function get( int $id ): ?object {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . XS_DB::table( 'appointments' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
		return $row ?: null;
	}

	/** Chỉ trả về lịch của chính người dùng (chống IDOR). */
	public static function get_for_user( int $id, int $user_id ): ?object {
		$appt = self::get( $id );
		return ( $appt && (int) $appt->user_id === $user_id ) ? $appt : null;
	}

	public static function for_user( int $user_id, int $limit = 100 ): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . XS_DB::table( 'appointments' ) . ' WHERE user_id = %d ORDER BY appt_date DESC, slot_start DESC LIMIT %d', $user_id, $limit ) ); // phpcs:ignore WordPress.DB
		return $rows ?: array();
	}

	/**
	 * Danh sách cho trang quản trị. $f: type, status, from, to (Y-m-d), page, per_page.
	 *
	 * @return array{rows:array,total:int}
	 */
	public static function query( array $f ): array {
		global $wpdb;
		$t     = XS_DB::table( 'appointments' );
		$where = array( '1=1' );
		$args  = array();
		if ( ! empty( $f['type'] ) && isset( XS_Schedule::types()[ $f['type'] ] ) ) {
			$where[] = 'type = %s';
			$args[]  = $f['type'];
		}
		if ( ! empty( $f['status'] ) && isset( XS_Schedule::statuses()[ $f['status'] ] ) ) {
			$where[] = 'status = %s';
			$args[]  = $f['status'];
		}
		if ( ! empty( $f['from'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['from'] ) ) {
			$where[] = 'appt_date >= %s';
			$args[]  = $f['from'];
		}
		if ( ! empty( $f['to'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['to'] ) ) {
			$where[] = 'appt_date <= %s';
			$args[]  = $f['to'];
		}
		$w        = implode( ' AND ', $where );
		$per_page = max( 1, (int) ( $f['per_page'] ?? 20 ) );
		$page     = max( 1, (int) ( $f['page'] ?? 1 ) );
		$total    = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE {$w}", $args ) ) : $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE {$w}" ) ); // phpcs:ignore WordPress.DB
		$rows     = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE {$w} ORDER BY appt_date DESC, slot_start DESC, id DESC LIMIT %d OFFSET %d", array_merge( $args, array( $per_page, ( $page - 1 ) * $per_page ) ) ) ); // phpcs:ignore WordPress.DB
		return array( 'rows' => $rows ?: array(), 'total' => $total );
	}

	/** Lịch trong khoảng ngày (cho dạng lịch tuần và tổng quan), trừ lịch đã hủy. */
	public static function between( string $from, string $to, bool $include_cancelled = false ): array {
		global $wpdb;
		$sql = 'SELECT * FROM ' . XS_DB::table( 'appointments' ) . ' WHERE appt_date BETWEEN %s AND %s' . ( $include_cancelled ? '' : " AND status <> 'cancelled'" ) . ' ORDER BY appt_date, slot_start, id';
		return $wpdb->get_results( $wpdb->prepare( $sql, $from, $to ) ) ?: array(); // phpcs:ignore WordPress.DB
	}

	// ------------------------------------------------------------------ Mô tả.

	public static function customer( object $appt ): array {
		$u = (int) $appt->user_id ? get_userdata( (int) $appt->user_id ) : null;
		if ( $u ) {
			return array( 'name' => (string) $u->display_name, 'email' => (string) $u->user_email, 'phone' => (string) get_user_meta( $u->ID, 'xs_phone', true ) );
		}
		// Khách vãng lai đặt lịch kiểm tra thu mua: lấy tên/điện thoại từ yêu cầu thu mua.
		if ( ! empty( $appt->buyback_id ) ) {
			$b = XS_Buyback_Service::get( (int) $appt->buyback_id );
			if ( $b ) {
				return array( 'name' => $b->name, 'email' => '', 'phone' => $b->phone );
			}
		}
		return array( 'name' => __( '(khách vãng lai)', 'xs' ), 'email' => '', 'phone' => '' );
	}

	/** Nội dung liên quan tới lịch hẹn (xe trong showroom, xe của khách, dịch vụ...). */
	public static function target_label( object $appt ): string {
		$bits = array();
		if ( ! empty( $appt->product_id ) ) {
			$bits[] = get_the_title( (int) $appt->product_id );
		}
		if ( ! empty( $appt->vehicle_id ) ) {
			$v = XS_Customer_Vehicle_Service::get( (int) $appt->vehicle_id );
			if ( $v ) {
				$bits[] = XS_Customer_Vehicle_Service::label( $v );
			}
		}
		if ( ! empty( $appt->buyback_id ) ) {
			$b = XS_Buyback_Service::get( (int) $appt->buyback_id );
			if ( $b ) {
				/* translators: %s: hãng và dòng xe khách muốn bán */
				$bits[] = sprintf( __( 'Thu mua: %s', 'xs' ), trim( $b->brand . ' ' . $b->model ) );
			}
		}
		if ( ! empty( $appt->service ) ) {
			$bits[] = (string) $appt->service;
		}
		return implode( ' — ', array_filter( $bits ) );
	}

	public static function when_label( object $appt ): string {
		$d = self::date_label( (string) $appt->appt_date );
		return substr( (string) $appt->slot_start, 0, 5 ) . ' – ' . substr( (string) $appt->slot_end, 0, 5 ) . ', ' . $d;
	}

	public static function date_label( string $date ): string {
		$ts = strtotime( $date . ' 12:00:00 UTC' );
		return $ts ? wp_date( 'd/m/Y', $ts, new DateTimeZone( 'UTC' ) ) : $date;
	}

	// ------------------------------------------------------------------ Ghi.

	/** Tạo lịch hẹn + gửi email. @return int|WP_Error */
	public static function create( array $data ) {
		$id = XS_Schedule::book( $data );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		XS_Logger::log( 'appointment_created', 'appointment', (int) $id, array( 'type' => $data['type'] ?? '' ) );
		$appt = self::get( (int) $id );
		if ( $appt ) {
			self::email( 'created', $appt );
		}
		return (int) $id;
	}

	/** @return true|WP_Error */
	public static function set_status( int $id, string $status, string $actor = 'staff' ) {
		global $wpdb;
		$appt = self::get( $id );
		if ( ! $appt || ! isset( XS_Schedule::statuses()[ $status ] ) ) {
			return new WP_Error( 'invalid', __( 'Lịch hẹn hoặc trạng thái không hợp lệ.', 'xs' ) );
		}
		if ( $appt->status === $status ) {
			return true;
		}
		// Khôi phục lịch đã hủy chỉ khi khung giờ còn chỗ.
		if ( 'cancelled' === $appt->status && 'cancelled' !== $status && ! XS_Schedule::has_room( $appt ) ) {
			return new WP_Error( 'full', __( 'Khung giờ này đã đầy, không thể khôi phục lịch. Hãy đổi sang khung giờ khác.', 'xs' ) );
		}
		$wpdb->update( XS_DB::table( 'appointments' ), array( 'status' => $status, 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
		XS_Logger::log( 'appointment_status', 'appointment', $id, array( 'from' => $appt->status, 'to' => $status, 'actor' => $actor ) );

		$appt = self::get( $id );
		if ( 'confirmed' === $status ) {
			self::email( 'confirmed', $appt );
		} elseif ( 'cancelled' === $status ) {
			self::email( 'cancelled', $appt, $actor );
		}
		return true;
	}

	/** Khách tự hủy lịch của CHÍNH MÌNH. @return true|WP_Error */
	public static function cancel_by_customer( int $id, int $user_id ) {
		$appt = self::get_for_user( $id, $user_id );
		if ( ! $appt ) {
			return new WP_Error( 'missing', __( 'Không tìm thấy lịch hẹn.', 'xs' ) );
		}
		if ( ! in_array( $appt->status, array( 'pending', 'confirmed' ), true ) ) {
			return new WP_Error( 'status', __( 'Lịch hẹn này không thể hủy.', 'xs' ) );
		}
		$starts = XS_Schedule::starts_at( $appt );
		if ( $starts && $starts < current_datetime()->modify( '+' . self::CUSTOMER_CANCEL_MIN . ' minutes' ) ) {
			/* translators: %d: số giờ */
			return new WP_Error( 'late', sprintf( __( 'Chỉ có thể tự hủy trước giờ hẹn ít nhất %d giờ. Vui lòng gọi cho cửa hàng.', 'xs' ), (int) ( self::CUSTOMER_CANCEL_MIN / 60 ) ) );
		}
		return self::set_status( $id, 'cancelled', 'customer' );
	}

	/** @return true|WP_Error */
	public static function reschedule( int $id, string $date, string $start ) {
		$r = XS_Schedule::move( $id, $date, $start );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		XS_Logger::log( 'appointment_moved', 'appointment', $id, array( 'date' => $date, 'start' => $start ) );
		$appt = self::get( $id );
		if ( $appt ) {
			self::email( 'rescheduled', $appt );
		}
		return true;
	}

	public static function set_admin_note( int $id, string $note ): void {
		global $wpdb;
		$wpdb->update( XS_DB::table( 'appointments' ), array( 'admin_note' => mb_substr( sanitize_textarea_field( $note ), 0, 500 ), 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
	}

	// ------------------------------------------------------------------ Nhắc lịch (cron).

	/** Nhắc các lịch ĐÃ XÁC NHẬN sẽ diễn ra trong 24 giờ tới, mỗi lịch một lần. */
	public static function send_due_reminders(): void {
		global $wpdb;
		$now  = current_datetime();
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				'SELECT * FROM ' . XS_DB::table( 'appointments' ) . " WHERE status = 'confirmed' AND reminder_sent = 0 AND appt_date BETWEEN %s AND %s",
				$now->format( 'Y-m-d' ),
				$now->modify( '+1 day' )->format( 'Y-m-d' )
			)
		);
		foreach ( (array) $rows as $appt ) {
			$starts = XS_Schedule::starts_at( $appt );
			if ( ! $starts || $starts < $now || $starts > $now->modify( '+24 hours' ) ) {
				continue;
			}
			self::email( 'reminder', $appt );
			$wpdb->update( XS_DB::table( 'appointments' ), array( 'reminder_sent' => 1 ), array( 'id' => (int) $appt->id ) ); // phpcs:ignore WordPress.DB
		}
	}

	// ------------------------------------------------------------------ Email.

	private static function email( string $event, object $appt, string $actor = 'staff' ): void {
		$c     = self::customer( $appt );
		$type  = XS_Schedule::types()[ $appt->type ] ?? (string) $appt->type;
		$rows  = array(
			__( 'Loại', 'xs' )      => $type,
			__( 'Thời gian', 'xs' ) => self::when_label( $appt ),
		);
		$what = self::target_label( $appt );
		if ( $what ) {
			$rows[ __( 'Nội dung', 'xs' ) ] = $what;
		}
		$addr = (string) XS_Settings::get( 'address' );
		if ( $addr ) {
			$rows[ __( 'Địa điểm', 'xs' ) ] = $addr;
		}
		$link = wc_get_account_endpoint_url( 'lich-hen' );

		$messages = array(
			'created'     => array( __( 'Đã nhận yêu cầu đặt lịch', 'xs' ), __( 'Cửa hàng đã nhận yêu cầu đặt lịch của bạn và sẽ xác nhận sớm.', 'xs' ) ),
			'confirmed'   => array( __( 'Lịch hẹn đã được xác nhận', 'xs' ), __( 'Cửa hàng đã xác nhận lịch hẹn. Hẹn gặp bạn tại showroom.', 'xs' ) ),
			'cancelled'   => array( __( 'Lịch hẹn đã hủy', 'xs' ), __( 'Lịch hẹn dưới đây đã được hủy.', 'xs' ) ),
			'rescheduled' => array( __( 'Lịch hẹn đã được đổi', 'xs' ), __( 'Cửa hàng đã đổi thời gian lịch hẹn của bạn. Vui lòng xem thời gian mới.', 'xs' ) ),
			'reminder'    => array( __( 'Nhắc lịch hẹn sắp tới', 'xs' ), __( 'Bạn có lịch hẹn tại showroom trong 24 giờ tới.', 'xs' ) ),
		);
		list( $subject, $intro ) = $messages[ $event ];

		$body = XS_Mailer::p( $intro ) . XS_Mailer::rows( $rows ) . XS_Mailer::button( $link, __( 'Xem lịch hẹn của tôi', 'xs' ) );
		XS_Mailer::send( $c['email'], $subject, $subject, $body );

		// Báo cho cửa hàng khi có lịch mới hoặc khách tự hủy.
		if ( 'created' === $event || ( 'cancelled' === $event && 'customer' === $actor ) ) {
			$shop_rows = array( __( 'Khách', 'xs' ) => $c['name'], __( 'Điện thoại', 'xs' ) => $c['phone'] ) + $rows;
			$shop_body = XS_Mailer::p( 'created' === $event ? __( 'Có lịch hẹn mới cần xác nhận.', 'xs' ) : __( 'Khách vừa hủy lịch hẹn.', 'xs' ) )
				. XS_Mailer::rows( $shop_rows )
				. XS_Mailer::button( admin_url( 'admin.php?page=xs-appointments' ), __( 'Mở quản lý lịch hẹn', 'xs' ) );
			XS_Mailer::send( XS_Mailer::shop_email(), 'created' === $event ? __( 'Lịch hẹn mới', 'xs' ) : __( 'Khách hủy lịch hẹn', 'xs' ), $subject, $shop_body );
		}
	}
}
