<?php
// File: xs-showroom/includes/core/class-xs-settings.php
defined( 'ABSPATH' ) || exit;

/** Cài đặt showroom lưu trong một option duy nhất `xs_settings`. */
final class XS_Settings {

	public const OPTION = 'xs_settings';

	public static function defaults(): array {
		$hours = array();
		for ( $d = 1; $d <= 7; $d++ ) { // 1 = Thứ hai … 7 = Chủ nhật (ISO-8601).
			$hours[ $d ] = array( 'open' => 1, 'start' => '08:00', 'end' => '18:00' );
		}
		return array(
			// Thông tin showroom.
			'shop_name'                => 'XeNgon',
			'address'                  => '',
			'phone'                    => '',
			'zalo'                     => '',
			'email_notify'             => (string) get_option( 'admin_email', '' ),
			'hours_text'               => 'Thứ 2 – Chủ nhật: 8:00 – 18:00',
			'maps_url'                 => '',
			'facebook_url'             => '',
			// Đặt cọc.
			'deposit_percent'          => 10,
			'deposit_rounding'         => 1000,
			'deposit_hold_hours'       => 24,
			// Lịch hẹn.
			'slot_minutes'             => 60,
			'min_lead_minutes'         => 60,
			'booking_horizon_days'     => 30,
			'hours'                    => $hours,
			'capacity'                 => array( 'xem_xe' => 2, 'bao_duong' => 3, 'kiem_tra_thu_mua' => 1 ),
			'holidays'                 => '',
			'services'                 => "Thay nhớt\nBảo dưỡng định kỳ\nKiểm tra phanh và lốp\nVệ sinh kim phun\nSửa chữa khác",
			// Phụ tùng.
			'show_part_stock'          => 1,
			'buyback_intro'            => 'Cửa hàng không định giá online. Vui lòng điền thông tin xe và mang xe đến showroom để được kiểm tra và báo giá trực tiếp.',
			// Gỡ plugin.
			'delete_data_on_uninstall' => 0,
		);
	}

	public static function all(): array {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/** @return mixed */
	public static function get( string $key, $default = '' ) {
		$all = self::all();
		return $all[ $key ] ?? $default;
	}

	public static function install_defaults(): void {
		add_option( self::OPTION, self::defaults() );
	}

	/** Chuẩn hóa chuỗi giờ HH:MM; sai định dạng thì trả về giá trị dự phòng. */
	private static function norm_time( $raw, string $fallback ): string {
		$raw = is_string( $raw ) ? trim( $raw ) : '';
		if ( preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', $raw, $m ) ) {
			return sprintf( '%02d:%s', (int) $m[1], $m[2] );
		}
		return $fallback;
	}

	/** Đọc danh sách ngày (mỗi dòng một ngày, dạng d/m/Y hoặc Y-m-d) → mảng Y-m-d đã sắp xếp. */
	public static function parse_dates( string $text ): array {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n|,/', $text ) as $line ) {
			$line = trim( $line );
			if ( preg_match( '#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $line, $m ) ) {
				$y = (int) $m[3];
				$mo = (int) $m[2];
				$d = (int) $m[1];
			} elseif ( preg_match( '#^(\d{4})-(\d{1,2})-(\d{1,2})$#', $line, $m ) ) {
				$y = (int) $m[1];
				$mo = (int) $m[2];
				$d = (int) $m[3];
			} else {
				continue;
			}
			if ( checkdate( $mo, $d, $y ) ) {
				$out[] = sprintf( '%04d-%02d-%02d', $y, $mo, $d );
			}
		}
		$out = array_values( array_unique( $out ) );
		sort( $out );
		return $out;
	}

	/** Làm sạch dữ liệu từ form; khóa không gửi lên thì giữ giá trị hiện tại. */
	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$cur   = self::all();
		$out   = $cur;

		$text = static function ( string $k ) use ( $input, $cur ): string {
			return isset( $input[ $k ] ) ? sanitize_text_field( (string) $input[ $k ] ) : (string) $cur[ $k ];
		};

		$out['shop_name'] = '' !== $text( 'shop_name' ) ? $text( 'shop_name' ) : 'XeNgon';
		$out['address']   = $text( 'address' );
		$out['phone']     = preg_replace( '/[^0-9+ .\-]/', '', $text( 'phone' ) );
		$out['zalo']      = preg_replace( '/[^0-9+ .\-]/', '', $text( 'zalo' ) );
		if ( isset( $input['email_notify'] ) ) {
			$email               = sanitize_email( (string) $input['email_notify'] );
			$out['email_notify'] = is_email( $email ) ? $email : (string) get_option( 'admin_email', '' );
		}
		if ( isset( $input['hours_text'] ) ) {
			$out['hours_text'] = sanitize_textarea_field( (string) $input['hours_text'] );
		}
		if ( isset( $input['maps_url'] ) ) {
			$out['maps_url'] = esc_url_raw( (string) $input['maps_url'] );
		}
		if ( isset( $input['facebook_url'] ) ) {
			$out['facebook_url'] = esc_url_raw( (string) $input['facebook_url'] );
		}

		// Đặt cọc.
		if ( isset( $input['deposit_percent'] ) ) {
			$out['deposit_percent'] = min( 100, max( 0, round( (float) $input['deposit_percent'], 1 ) ) );
		}
		if ( isset( $input['deposit_rounding'] ) ) {
			$r                       = absint( $input['deposit_rounding'] );
			$out['deposit_rounding'] = in_array( $r, array( 1, 1000, 10000, 100000 ), true ) ? $r : 1000;
		}
		if ( isset( $input['deposit_hold_hours'] ) ) {
			$out['deposit_hold_hours'] = max( 1, min( 720, absint( $input['deposit_hold_hours'] ) ) );
		}

		// Lịch hẹn.
		if ( isset( $input['slot_minutes'] ) ) {
			$m                   = absint( $input['slot_minutes'] );
			$out['slot_minutes'] = in_array( $m, array( 30, 45, 60, 90, 120 ), true ) ? $m : 60;
		}
		if ( isset( $input['min_lead_minutes'] ) ) {
			$out['min_lead_minutes'] = min( 1440, absint( $input['min_lead_minutes'] ) );
		}
		if ( isset( $input['booking_horizon_days'] ) ) {
			$out['booking_horizon_days'] = max( 1, min( 180, absint( $input['booking_horizon_days'] ) ) );
		}
		if ( isset( $input['hours'] ) && is_array( $input['hours'] ) ) {
			$hours = array();
			for ( $d = 1; $d <= 7; $d++ ) {
				$row   = isset( $input['hours'][ $d ] ) && is_array( $input['hours'][ $d ] ) ? $input['hours'][ $d ] : array();
				$start = self::norm_time( $row['start'] ?? '', '08:00' );
				$end   = self::norm_time( $row['end'] ?? '', '18:00' );
				if ( $end <= $start ) {
					$start = '08:00';
					$end   = '18:00';
				}
				$hours[ $d ] = array( 'open' => empty( $row['open'] ) ? 0 : 1, 'start' => $start, 'end' => $end );
			}
			$out['hours'] = $hours;
		}
		if ( isset( $input['capacity'] ) && is_array( $input['capacity'] ) ) {
			foreach ( array( 'xem_xe', 'bao_duong', 'kiem_tra_thu_mua' ) as $type ) {
				if ( isset( $input['capacity'][ $type ] ) ) {
					$out['capacity'][ $type ] = min( 50, absint( $input['capacity'][ $type ] ) );
				}
			}
		}
		if ( isset( $input['holidays'] ) ) {
			$out['holidays'] = implode( "\n", self::parse_dates( (string) $input['holidays'] ) );
		}
		if ( isset( $input['services'] ) ) {
			$lines = array_filter( array_map( 'sanitize_text_field', preg_split( '/\r\n|\r|\n/', (string) $input['services'] ) ) );
			$out['services'] = implode( "\n", array_slice( array_values( array_unique( $lines ) ), 0, 30 ) );
		}
		if ( isset( $input['_present_parts'] ) ) {
			$out['show_part_stock'] = empty( $input['show_part_stock'] ) ? 0 : 1;
		}
		if ( isset( $input['buyback_intro'] ) ) {
			$out['buyback_intro'] = sanitize_textarea_field( (string) $input['buyback_intro'] );
		}

		// Ô tích chọn: form gửi kèm trường ẩn "_present_general" để phân biệt "bỏ tích" với "không gửi".
		if ( isset( $input['_present_general'] ) ) {
			$out['delete_data_on_uninstall'] = empty( $input['delete_data_on_uninstall'] ) ? 0 : 1;
		}
		return $out;
	}
}
