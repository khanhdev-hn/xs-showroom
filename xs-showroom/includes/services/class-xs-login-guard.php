<?php
// File: xs-showroom/includes/services/class-xs-login-guard.php
defined( 'ABSPATH' ) || exit;

/**
 * Giới hạn đăng nhập sai: 5 lần / 15 phút cho mỗi cặp (IP + tài khoản), 30 lần / 15 phút cho mỗi IP.
 * Đồng thời gộp thông báo lỗi để không lộ việc email/số điện thoại có tồn tại hay không.
 */
final class XS_Login_Guard {

	private const MAX_PER_ACCOUNT = 5;
	private const MAX_PER_IP      = 30;
	private const WINDOW          = 900; // 15 phút.

	public static function init(): void {
		add_filter( 'authenticate', array( __CLASS__, 'check_lock' ), 40, 3 );
		add_filter( 'authenticate', array( __CLASS__, 'generic_error' ), 99, 3 );
		add_action( 'wp_login_failed', array( __CLASS__, 'record_failure' ), 10, 1 );
		add_action( 'wp_login', array( __CLASS__, 'reset' ), 10, 2 );
	}

	private static function key_account( string $username ): string {
		return 'xs_lg_a_' . md5( XS_Helpers::client_ip() . '|' . strtolower( $username ) );
	}

	private static function key_ip(): string {
		return 'xs_lg_i_' . md5( XS_Helpers::client_ip() );
	}

	/** Trả về số giây còn bị khóa (0 nếu không khóa). */
	private static function locked_seconds( string $key, int $max ): int {
		$state = get_transient( $key );
		if ( is_array( $state ) && $state['n'] >= $max ) {
			return max( 0, $state['t'] + self::WINDOW - time() );
		}
		return 0;
	}

	private static function bump( string $key ): void {
		$state = get_transient( $key );
		$now   = time();
		if ( ! is_array( $state ) || $now >= $state['t'] + self::WINDOW ) {
			$state = array( 'n' => 0, 't' => $now );
		}
		++$state['n'];
		set_transient( $key, $state, max( 1, $state['t'] + self::WINDOW - $now ) );
	}

	/** Chạy sau các bộ xác thực mặc định: nếu đang bị khóa thì từ chối kể cả khi mật khẩu đúng. */
	public static function check_lock( $user, $username, $password ) {
		if ( ! is_string( $username ) || '' === $username ) {
			return $user;
		}
		$wait = max(
			self::locked_seconds( self::key_account( $username ), self::MAX_PER_ACCOUNT ),
			self::locked_seconds( self::key_ip(), self::MAX_PER_IP )
		);
		if ( $wait > 0 ) {
			return new WP_Error(
				'xs_too_many_attempts',
				sprintf(
					/* translators: %d: số phút */
					__( 'Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau %d phút.', 'xs' ),
					(int) ceil( $wait / 60 )
				)
			);
		}
		return $user;
	}

	public static function generic_error( $user, $username, $password ) {
		if ( is_wp_error( $user ) && in_array( $user->get_error_code(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ), true ) ) {
			return new WP_Error( 'xs_invalid_login', __( 'Thông tin đăng nhập không đúng.', 'xs' ) );
		}
		return $user;
	}

	public static function record_failure( $username ): void {
		if ( ! is_string( $username ) || '' === $username ) {
			return;
		}
		self::bump( self::key_account( $username ) );
		self::bump( self::key_ip() );
	}

	public static function reset( $user_login, $user ): void {
		delete_transient( self::key_account( (string) $user_login ) );
	}
}
