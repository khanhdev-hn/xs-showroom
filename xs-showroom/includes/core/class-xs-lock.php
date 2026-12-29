<?php
// File: xs-showroom/includes/core/class-xs-lock.php
defined( 'ABSPATH' ) || exit;

/**
 * Khóa nguyên tử dùng bảng options (option_name có chỉ mục UNIQUE nên INSERT IGNORE chỉ thành công với MỘT tiến trình).
 * Dùng để tránh đặt trùng khung giờ và tránh hai khách cùng đặt cọc một xe. Khóa tự hết hạn (TTL) phòng khi tiến trình chết.
 */
final class XS_Lock {

	private static function name( string $key ): string {
		return 'xs_lock_' . md5( $key );
	}

	public static function acquire( string $key, int $ttl = 30 ): bool {
		global $wpdb;
		$name = self::name( $key );
		$now  = time();

		// Dọn khóa đã hết hạn.
		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( null !== $existing && (int) $existing < $now ) {
			$wpdb->delete( $wpdb->options, array( 'option_name' => $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}

		$rows = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
				$name,
				(string) ( $now + $ttl )
			)
		);
		return 1 === (int) $rows;
	}

	public static function release( string $key ): void {
		global $wpdb;
		$wpdb->delete( $wpdb->options, array( 'option_name' => self::name( $key ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/** Thử lấy khóa vài lần (mỗi lần cách ~150ms) rồi mới bỏ cuộc. */
	public static function acquire_retry( string $key, int $ttl = 15, int $tries = 4 ): bool {
		for ( $i = 0; $i < $tries; $i++ ) {
			if ( self::acquire( $key, $ttl ) ) {
				return true;
			}
			usleep( 150000 );
		}
		return false;
	}
}
