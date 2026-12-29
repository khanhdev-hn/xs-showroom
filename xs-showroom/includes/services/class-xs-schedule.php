<?php
// File: xs-showroom/includes/services/class-xs-schedule.php
defined( 'ABSPATH' ) || exit;

/**
 * ENGINE LỊCH HẸN & KHUNG GIỜ dùng chung cho: xem xe (S7), bảo dưỡng (S8), kiểm tra thu mua (S10).
 *
 * Cấu hình (Showroom → Cài đặt): giờ mở cửa theo thứ, độ dài mỗi khung, số lượt tối đa mỗi khung cho TỪNG loại lịch hẹn,
 * ngày nghỉ, thời gian đặt trước tối thiểu, số ngày cho phép đặt trước.
 *
 * Chống đặt trùng khi nhiều người cùng bấm: lấy khóa nguyên tử theo (ngày, khung giờ, loại) → kiểm tra lại sức chứa
 * TRONG khóa → ghi → nhả khóa.
 */
final class XS_Schedule {

	public const TYPE_VIEW     = 'xem_xe';
	public const TYPE_SERVICE  = 'bao_duong';
	public const TYPE_BUYBACK  = 'kiem_tra_thu_mua';

	public const MAX_ACTIVE_PER_USER = 5;

	public static function types(): array {
		return array(
			self::TYPE_VIEW    => __( 'Xem xe', 'xs' ),
			self::TYPE_SERVICE => __( 'Bảo dưỡng', 'xs' ),
			self::TYPE_BUYBACK => __( 'Kiểm tra thu mua', 'xs' ),
		);
	}

	public static function statuses(): array {
		return array(
			'pending'   => __( 'Chờ xác nhận', 'xs' ),
			'confirmed' => __( 'Đã xác nhận', 'xs' ),
			'arrived'   => __( 'Đã đến', 'xs' ),
			'completed' => __( 'Hoàn tất', 'xs' ),
			'cancelled' => __( 'Hủy', 'xs' ),
		);
	}

	/** Trạng thái đang chiếm chỗ trong khung giờ. */
	public static function occupying(): array {
		return array( 'pending', 'confirmed', 'arrived', 'completed' );
	}

	// ------------------------------------------------------------------ Cấu hình & ngày giờ.

	public static function capacity( string $type ): int {
		$cap = XS_Settings::get( 'capacity', array() );
		return isset( $cap[ $type ] ) ? max( 0, (int) $cap[ $type ] ) : 0;
	}

	public static function services(): array {
		return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) XS_Settings::get( 'services', '' ) ) ) ) );
	}

	private static function parse( string $date, string $time = '00:00' ): ?DateTimeImmutable {
		$dt = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . $time, wp_timezone() );
		$err = DateTimeImmutable::getLastErrors();
		if ( ! $dt || ( $err && ( $err['warning_count'] || $err['error_count'] ) ) ) {
			return null;
		}
		return $dt;
	}

	/** Giờ mở cửa của ngày (null nếu nghỉ hoặc ngày lễ). @return array{start:string,end:string}|null */
	public static function day_hours( string $date ): ?array {
		$dt = self::parse( $date );
		if ( ! $dt ) {
			return null;
		}
		if ( in_array( $date, XS_Settings::parse_dates( (string) XS_Settings::get( 'holidays', '' ) ), true ) ) {
			return null;
		}
		$hours = XS_Settings::get( 'hours', array() );
		$row   = $hours[ (int) $dt->format( 'N' ) ] ?? null;
		if ( ! is_array( $row ) || empty( $row['open'] ) ) {
			return null;
		}
		return array( 'start' => (string) $row['start'], 'end' => (string) $row['end'] );
	}

	/** Các khung giờ của một ngày theo cấu hình. @return array<int,array{start:string,end:string}> */
	public static function generate( string $date ): array {
		$hours = self::day_hours( $date );
		if ( ! $hours ) {
			return array();
		}
		$step  = max( 15, (int) XS_Settings::get( 'slot_minutes', 60 ) );
		$slots = array();
		$cur   = self::parse( $date, $hours['start'] );
		$end   = self::parse( $date, $hours['end'] );
		if ( ! $cur || ! $end ) {
			return array();
		}
		while ( true ) {
			$next = $cur->modify( '+' . $step . ' minutes' );
			if ( $next > $end ) {
				break;
			}
			$slots[] = array( 'start' => $cur->format( 'H:i' ), 'end' => $next->format( 'H:i' ) );
			$cur     = $next;
		}
		return $slots;
	}

	/** @return true|WP_Error */
	public static function validate_date( string $date ) {
		$dt = self::parse( $date );
		if ( ! $dt ) {
			return new WP_Error( 'date', __( 'Ngày không hợp lệ.', 'xs' ) );
		}
		$today   = current_datetime()->setTime( 0, 0 );
		$horizon = max( 1, (int) XS_Settings::get( 'booking_horizon_days', 30 ) );
		if ( $dt < $today ) {
			return new WP_Error( 'date_past', __( 'Không thể đặt lịch cho ngày đã qua.', 'xs' ) );
		}
		if ( $dt > $today->modify( '+' . $horizon . ' days' ) ) {
			/* translators: %d: số ngày */
			return new WP_Error( 'date_far', sprintf( __( 'Chỉ nhận đặt lịch trong vòng %d ngày tới.', 'xs' ), $horizon ) );
		}
		if ( ! self::day_hours( $date ) ) {
			return new WP_Error( 'date_closed', __( 'Cửa hàng nghỉ vào ngày này. Vui lòng chọn ngày khác.', 'xs' ) );
		}
		return true;
	}

	/** Khung giờ còn đủ thời gian đặt trước tối thiểu không? */
	private static function is_far_enough( string $date, string $start ): bool {
		$dt = self::parse( $date, $start );
		if ( ! $dt ) {
			return false;
		}
		$lead = max( 0, (int) XS_Settings::get( 'min_lead_minutes', 60 ) );
		return $dt >= current_datetime()->modify( '+' . $lead . ' minutes' );
	}

	// ------------------------------------------------------------------ Sức chứa.

	public static function booked_count( string $date, string $start, string $type, int $exclude_id = 0 ): int {
		global $wpdb;
		$in = implode( ',', array_fill( 0, count( self::occupying() ), '%s' ) );
		$sql = 'SELECT COUNT(*) FROM ' . XS_DB::table( 'appointments' ) . " WHERE appt_date = %s AND slot_start = %s AND type = %s AND status IN ($in) AND id <> %d";
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, array_merge( array( $date, $start . ':00', $type ), self::occupying(), array( $exclude_id ) ) ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Danh sách khung giờ của ngày cho một loại lịch hẹn.
	 *
	 * @return array<int,array{start:string,end:string,capacity:int,booked:int,remaining:int,bookable:bool}>
	 */
	public static function slots( string $date, string $type ): array {
		global $wpdb;
		$cap   = self::capacity( $type );
		$in    = implode( ',', array_fill( 0, count( self::occupying() ), '%s' ) );
		$sql   = 'SELECT slot_start, COUNT(*) AS n FROM ' . XS_DB::table( 'appointments' ) . " WHERE appt_date = %s AND type = %s AND status IN ($in) GROUP BY slot_start";
		$rows  = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( array( $date, $type ), self::occupying() ) ) ); // phpcs:ignore WordPress.DB
		$count = array();
		foreach ( (array) $rows as $r ) {
			$count[ substr( (string) $r->slot_start, 0, 5 ) ] = (int) $r->n;
		}
		$out = array();
		foreach ( self::generate( $date ) as $s ) {
			$booked    = $count[ $s['start'] ] ?? 0;
			$remaining = max( 0, $cap - $booked );
			$out[]     = $s + array(
				'capacity'  => $cap,
				'booked'    => $booked,
				'remaining' => $remaining,
				'bookable'  => $cap > 0 && $remaining > 0 && self::is_far_enough( $date, $s['start'] ),
			);
		}
		return $out;
	}

	private static function valid_slot( string $date, string $start ): bool {
		foreach ( self::generate( $date ) as $s ) {
			if ( $s['start'] === $start ) {
				return true;
			}
		}
		return false;
	}

	private static function slot_end( string $date, string $start ): string {
		foreach ( self::generate( $date ) as $s ) {
			if ( $s['start'] === $start ) {
				return $s['end'];
			}
		}
		return $start;
	}

	// ------------------------------------------------------------------ Đặt lịch.

	private static function active_future_count( int $user_id, string $type ): int {
		global $wpdb;
		$sql = 'SELECT COUNT(*) FROM ' . XS_DB::table( 'appointments' ) . " WHERE user_id = %d AND type = %s AND status IN ('pending','confirmed') AND appt_date >= %s";
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $user_id, $type, current_datetime()->format( 'Y-m-d' ) ) ); // phpcs:ignore WordPress.DB
	}

	private static function user_has( int $user_id, string $type, string $date, string $start, int $product_id ): ?string {
		global $wpdb;
		$t = XS_DB::table( 'appointments' );
		$same_slot = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE user_id = %d AND type = %s AND appt_date = %s AND slot_start = %s AND status IN ('pending','confirmed','arrived')", $user_id, $type, $date, $start . ':00' ) ); // phpcs:ignore WordPress.DB
		if ( $same_slot ) {
			return __( 'Bạn đã có lịch hẹn ở khung giờ này.', 'xs' );
		}
		if ( self::TYPE_VIEW === $type && $product_id ) {
			$same_car = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE user_id = %d AND type = %s AND product_id = %d AND status IN ('pending','confirmed') AND appt_date >= %s", $user_id, $type, $product_id, current_datetime()->format( 'Y-m-d' ) ) ); // phpcs:ignore WordPress.DB
			if ( $same_car ) {
				return __( 'Bạn đã có lịch xem chiếc xe này. Vui lòng hủy lịch cũ nếu muốn đổi giờ.', 'xs' );
			}
		}
		return null;
	}

	/**
	 * Đặt một lịch hẹn. $d: user_id, type, date (Y-m-d), start (H:i), vehicle_id, product_id, buyback_id, service, note.
	 *
	 * @return int|WP_Error id lịch hẹn
	 */
	public static function book( array $d ) {
		global $wpdb;
		$type  = (string) ( $d['type'] ?? '' );
		$date  = (string) ( $d['date'] ?? '' );
		$start = (string) ( $d['start'] ?? '' );
		$uid   = absint( $d['user_id'] ?? 0 );

		if ( ! $uid || ! isset( self::types()[ $type ] ) ) {
			return new WP_Error( 'invalid', __( 'Yêu cầu không hợp lệ.', 'xs' ) );
		}
		$valid = self::validate_date( $date );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
		if ( ! self::valid_slot( $date, $start ) ) {
			return new WP_Error( 'slot', __( 'Khung giờ không hợp lệ.', 'xs' ) );
		}
		if ( self::capacity( $type ) <= 0 ) {
			return new WP_Error( 'closed_type', __( 'Loại lịch hẹn này hiện chưa nhận đặt.', 'xs' ) );
		}

		$service = sanitize_text_field( (string) ( $d['service'] ?? '' ) );
		if ( self::TYPE_SERVICE === $type && ( '' === $service || ! in_array( $service, self::services(), true ) ) ) {
			return new WP_Error( 'service', __( 'Vui lòng chọn dịch vụ bảo dưỡng.', 'xs' ) );
		}
		if ( self::TYPE_SERVICE !== $type ) {
			$service = '';
		}

		$key = 'slot_' . $date . '_' . $start . '_' . $type;
		if ( ! XS_Lock::acquire_retry( $key, 15 ) ) {
			return new WP_Error( 'busy', __( 'Hệ thống đang bận, vui lòng thử lại sau vài giây.', 'xs' ) );
		}
		try {
			// Kiểm tra lại TRONG khóa.
			if ( ! self::is_far_enough( $date, $start ) ) {
				return new WP_Error( 'lead', __( 'Khung giờ này đã quá gần. Vui lòng chọn khung giờ muộn hơn.', 'xs' ) );
			}
			if ( self::booked_count( $date, $start, $type ) >= self::capacity( $type ) ) {
				return new WP_Error( 'full', __( 'Khung giờ này vừa đầy. Vui lòng chọn khung giờ khác.', 'xs' ) );
			}
			$dup = self::user_has( $uid, $type, $date, $start, absint( $d['product_id'] ?? 0 ) );
			if ( $dup ) {
				return new WP_Error( 'dup', $dup );
			}
			if ( self::active_future_count( $uid, $type ) >= self::MAX_ACTIVE_PER_USER ) {
				/* translators: %d: số lịch */
				return new WP_Error( 'limit', sprintf( __( 'Bạn đang có tối đa %d lịch hẹn loại này. Vui lòng hoàn tất hoặc hủy bớt trước khi đặt thêm.', 'xs' ), self::MAX_ACTIVE_PER_USER ) );
			}

			$now = gmdate( 'Y-m-d H:i:s' );
			$ok  = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				XS_DB::table( 'appointments' ),
				array(
					'user_id'    => $uid,
					'type'       => $type,
					'vehicle_id' => ! empty( $d['vehicle_id'] ) ? absint( $d['vehicle_id'] ) : null,
					'product_id' => ! empty( $d['product_id'] ) ? absint( $d['product_id'] ) : null,
					'buyback_id' => ! empty( $d['buyback_id'] ) ? absint( $d['buyback_id'] ) : null,
					'appt_date'  => $date,
					'slot_start' => $start . ':00',
					'slot_end'   => self::slot_end( $date, $start ) . ':00',
					'service'    => $service,
					'note'       => mb_substr( sanitize_textarea_field( (string) ( $d['note'] ?? '' ) ), 0, 500 ),
					'status'     => 'pending',
					'created_at' => $now,
					'updated_at' => $now,
				)
			);
			if ( ! $ok ) {
				return new WP_Error( 'db', __( 'Không thể lưu lịch hẹn. Vui lòng thử lại.', 'xs' ) );
			}
			return (int) $wpdb->insert_id;
		} finally {
			XS_Lock::release( $key );
		}
	}

	/**
	 * Đổi ngày/giờ một lịch hẹn (chủ cửa hàng). Kiểm tra sức chứa khung mới (không tính chính lịch này).
	 *
	 * @return true|WP_Error
	 */
	public static function move( int $id, string $date, string $start ) {
		global $wpdb;
		$appt = XS_Appointment_Service::get( $id );
		if ( ! $appt ) {
			return new WP_Error( 'missing', __( 'Không tìm thấy lịch hẹn.', 'xs' ) );
		}
		if ( ! self::valid_slot( $date, $start ) ) {
			return new WP_Error( 'slot', __( 'Khung giờ không hợp lệ (kiểm tra ngày nghỉ và giờ mở cửa).', 'xs' ) );
		}
		$key = 'slot_' . $date . '_' . $start . '_' . $appt->type;
		if ( ! XS_Lock::acquire_retry( $key, 15 ) ) {
			return new WP_Error( 'busy', __( 'Hệ thống đang bận, vui lòng thử lại.', 'xs' ) );
		}
		try {
			if ( self::booked_count( $date, $start, (string) $appt->type, $id ) >= self::capacity( (string) $appt->type ) ) {
				return new WP_Error( 'full', __( 'Khung giờ mới đã đầy.', 'xs' ) );
			}
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				XS_DB::table( 'appointments' ),
				array( 'appt_date' => $date, 'slot_start' => $start . ':00', 'slot_end' => self::slot_end( $date, $start ) . ':00', 'reminder_sent' => 0, 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ),
				array( 'id' => $id )
			);
			return true;
		} finally {
			XS_Lock::release( $key );
		}
	}

	/** Có thể khôi phục lịch đã hủy không (còn chỗ)? Dùng khi chủ cửa hàng đổi từ "Hủy" sang trạng thái khác. */
	public static function has_room( object $appt ): bool {
		return self::booked_count( (string) $appt->appt_date, substr( (string) $appt->slot_start, 0, 5 ), (string) $appt->type, (int) $appt->id ) < self::capacity( (string) $appt->type );
	}

	/** Thời điểm bắt đầu của lịch hẹn (giờ địa phương). */
	public static function starts_at( object $appt ): ?DateTimeImmutable {
		return self::parse( (string) $appt->appt_date, substr( (string) $appt->slot_start, 0, 5 ) );
	}
}
