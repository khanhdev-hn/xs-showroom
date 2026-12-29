<?php
// File: xs-showroom/includes/core/class-xs-helpers.php
defined( 'ABSPATH' ) || exit;

/** Hàm tiện ích dùng chung: giá VND, số điện thoại, giới hạn tần suất, biểu tượng SVG. */
final class XS_Helpers {

	/** Định dạng VND: 17.500.000 ₫. Giá rỗng/0 → "Liên hệ". */
	public static function price( $value ): string {
		$n = (float) $value;
		if ( $n <= 0 ) {
			return __( 'Liên hệ', 'xs' );
		}
		return number_format( $n, 0, ',', '.' ) . ' ₫';
	}

	public static function number( $value ): string {
		return number_format( (float) $value, 0, ',', '.' );
	}

	/**
	 * Chuẩn hóa số điện thoại di động Việt Nam về dạng 0xxxxxxxxx.
	 * Trả về '' nếu không hợp lệ.
	 */
	public static function normalize_phone( string $raw ): string {
		$p = preg_replace( '/[\s.\-()]/', '', $raw );
		if ( 0 === strpos( $p, '+84' ) ) {
			$p = '0' . substr( $p, 3 );
		} elseif ( 0 === strpos( $p, '84' ) && 11 === strlen( $p ) ) {
			$p = '0' . substr( $p, 2 );
		}
		return preg_match( '/^0(3|5|7|8|9)\d{8}$/', $p ) ? $p : '';
	}

	public static function tel_url( string $phone ): string {
		return 'tel:' . preg_replace( '/[^0-9+]/', '', $phone );
	}

	public static function zalo_url( string $phone ): string {
		$digits = preg_replace( '/\D/', '', $phone );
		if ( 0 === strpos( $digits, '0' ) ) {
			$digits = '84' . substr( $digits, 1 );
		}
		return '' === $digits ? '' : 'https://zalo.me/' . $digits;
	}

	public static function client_ip(): string {
		// Chỉ tin REMOTE_ADDR. Nếu site đứng sau proxy/Cloudflare, cấu hình ở tầng máy chủ để REMOTE_ADDR là IP thật.
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
	}

	/**
	 * Giới hạn tần suất theo IP. Trả về true nếu còn được phép (và ghi nhận một lượt).
	 */
	public static function throttle( string $bucket, int $limit, int $window ): bool {
		$key   = 'xs_rl_' . md5( $bucket . '|' . self::client_ip() );
		$state = get_transient( $key );
		$now   = time();
		if ( ! is_array( $state ) || $now >= $state['t'] + $window ) {
			$state = array( 'n' => 0, 't' => $now );
		}
		if ( $state['n'] >= $limit ) {
			return false;
		}
		++$state['n'];
		set_transient( $key, $state, max( 1, $state['t'] + $window - $now ) );
		return true;
	}

	/** Biểu tượng SVG nội bộ (nội dung tĩnh, tin cậy). */
	public static function icon( string $name, int $size = 22 ): string {
		$paths = array(
			'home'    => '<path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
			'search'  => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
			'wrench'  => '<path d="M14.7 6.3a4 4 0 0 0 5 5L21 13l-8 8a2.8 2.8 0 0 1-4-4l8-8z"/><path d="M14.7 6.3L17 4l3 3-2.3 2.3"/>',
			'chat'    => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>',
			'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
			'phone'   => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
			'zalo'    => '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h6l-6 4h7"/>',
			'heart'   => '<path d="M12 21s-8-5.3-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 5.7-8 11-8 11z"/>',
			'share'   => '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M8.2 10.8l7.6-3.6M8.2 13.2l7.6 3.6"/>',
			'menu'    => '<path d="M4 7h16M4 12h16M4 17h16"/>',
			'close'   => '<path d="M6 6l12 12M18 6L6 18"/>',
			'chevron' => '<path d="M9 6l6 6-6 6"/>',
			'check'   => '<path d="M5 12l5 5 9-10"/>',
			'pin'     => '<path d="M12 21s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
			'print'   => '<path d="M7 9V3h10v6M7 17H5a1 1 0 0 1-1-1v-6a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1h-2M7 14h10v7H7z"/>',
			'bike'    => '<circle cx="6" cy="17" r="3.5"/><circle cx="18" cy="17" r="3.5"/><path d="M6 17l3-7h5l4 7M9 10L8 7H6M14 10l-1-3h3"/>',
		);
		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}
		return sprintf(
			'<svg class="xs-icon xs-icon--%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
			esc_attr( $name ),
			$size,
			$paths[ $name ]
		);
	}
}
