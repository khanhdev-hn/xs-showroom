<?php
// File: xs-showroom/includes/frontend/class-xs-account.php
defined( 'ABSPATH' ) || exit;

/**
 * S1 — Tài khoản khách hàng trên nền trang Tài khoản của WooCommerce:
 *  - Đăng nhập bằng email hoặc số điện thoại; đăng ký/đăng nhập ở /dang-ky/, /dang-nhap/.
 *  - Họ tên, số điện thoại, địa chỉ bắt buộc (đăng ký và cập nhật hồ sơ).
 *  - Menu tài khoản: Hồ sơ, Xe của tôi, Đơn đặt cọc, Lịch hẹn, Lịch sử bảo dưỡng, Yêu cầu thu mua, Tin nhắn, Yêu thích.
 *  - Khách không vào được /wp-admin, không thấy admin bar.
 * Mọi thao tác ghi dữ liệu luôn áp dụng lên CHÍNH người đang đăng nhập (chống IDOR).
 */
final class XS_Account {

	public static function init(): void {
		// Endpoint & menu.
		add_filter( 'woocommerce_get_query_vars', array( __CLASS__, 'query_vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'menu_items' ), 20 );
		add_filter( 'woocommerce_locate_template', array( __CLASS__, 'locate_template' ), 10, 2 );
		foreach ( self::endpoints() as $slug => $info ) {
			add_action(
				"woocommerce_account_{$slug}_endpoint",
				static function () use ( $slug ) {
					self::render_endpoint( $slug );
				}
			);
			add_filter(
				"woocommerce_endpoint_{$slug}_title",
				static function () use ( $info ) {
					return $info[0];
				}
			);
		}
		add_filter( 'woocommerce_endpoint_orders_title', static fn() => __( 'Đơn đặt cọc', 'xs' ) );

		// Điều hướng và quyền truy cập.
		add_action( 'template_redirect', array( __CLASS__, 'route_guard' ), 5 );
		add_action( 'admin_init', array( __CLASS__, 'restrict_admin' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'admin_bar' ) );
		add_filter( 'login_url', array( __CLASS__, 'login_url' ), 10, 2 );
		add_filter( 'woocommerce_login_redirect', array( __CLASS__, 'login_redirect' ), 10, 2 );
		add_filter( 'woocommerce_registration_redirect', array( __CLASS__, 'registration_redirect' ) );

		// Đăng nhập / đăng ký.
		add_shortcode( 'xs_login_form', array( __CLASS__, 'login_form' ) );
		add_shortcode( 'xs_register_form', array( __CLASS__, 'register_form' ) );
		add_filter( 'authenticate', array( __CLASS__, 'login_by_phone' ), 5, 3 );
		add_filter( 'woocommerce_process_registration_errors', array( __CLASS__, 'validate_registration' ), 10, 4 );
		add_action( 'woocommerce_created_customer', array( __CLASS__, 'save_registration' ), 10, 1 );

		// Cập nhật hồ sơ (xử lý ở front-end để dùng được thông báo của WooCommerce).
		add_action( 'wp_loaded', array( __CLASS__, 'handle_profile_post' ) );
	}

	/** Endpoint riêng: slug => [tiêu đề, giai đoạn hoàn thiện]. */
	public static function endpoints(): array {
		return array(
			'xe-cua-toi'        => array( __( 'Xe của tôi', 'xs' ), 3 ),
			'lich-hen'          => array( __( 'Lịch hẹn', 'xs' ), 2 ),
			'lich-su-bao-duong' => array( __( 'Lịch sử bảo dưỡng', 'xs' ), 3 ),
			'yeu-cau-thu-mua'   => array( __( 'Yêu cầu thu mua', 'xs' ), 3 ),
			'tin-nhan'          => array( __( 'Tin nhắn', 'xs' ), 2 ),
			'yeu-thich'         => array( __( 'Yêu thích', 'xs' ), 3 ),
		);
	}

	public static function query_vars( array $vars ): array {
		foreach ( array_keys( self::endpoints() ) as $slug ) {
			$vars[ $slug ] = $slug;
		}
		return $vars;
	}

	public static function menu_items( array $items ): array {
		$menu = array(
			'dashboard'       => __( 'Hồ sơ', 'xs' ),
			'xe-cua-toi'      => __( 'Xe của tôi', 'xs' ),
			'orders'          => __( 'Đơn đặt cọc', 'xs' ),
			'lich-hen'        => __( 'Lịch hẹn', 'xs' ),
			'lich-su-bao-duong' => __( 'Lịch sử bảo dưỡng', 'xs' ),
			'yeu-cau-thu-mua' => __( 'Yêu cầu thu mua', 'xs' ),
			'tin-nhan'        => __( 'Tin nhắn', 'xs' ),
			'yeu-thich'       => __( 'Yêu thích', 'xs' ),
			'customer-logout' => __( 'Đăng xuất', 'xs' ),
		);
		return $menu;
	}

	/** Thay template dashboard mặc định của WooCommerce bằng trang Hồ sơ của plugin. */
	public static function locate_template( string $template, string $template_name ): string {
		if ( 'myaccount/dashboard.php' === $template_name ) {
			return XS_Template::locate( 'account/dashboard.php' );
		}
		return $template;
	}

	private static function render_endpoint( string $slug ): void {
		// Module giai đoạn sau gắn nội dung qua: add_action( 'xs_account_render_{slug}', ... ).
		if ( has_action( "xs_account_render_{$slug}" ) ) {
			do_action( "xs_account_render_{$slug}" );
			return;
		}
		$info = self::endpoints()[ $slug ] ?? array( '', 0 );
		XS_Template::get( 'account/coming-soon.php', array( 'title' => $info[0], 'phase' => $info[1] ) );
	}

	public static function account_url(): string {
		return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : XS_Pages::url( 'tai-khoan' );
	}

	public static function current_url(): string {
		$home = wp_parse_url( home_url() );
		$base = ( $home['scheme'] ?? 'https' ) . '://' . ( $home['host'] ?? '' ) . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return esc_url_raw( $base . $uri );
	}

	/** Các trường hồ sơ bắt buộc còn thiếu (họ tên, số điện thoại, địa chỉ). @return string[] nhãn còn thiếu */
	public static function missing_profile_fields( int $user_id ): array {
		$user    = get_userdata( $user_id );
		$missing = array();
		if ( ! $user || mb_strlen( trim( (string) $user->display_name ) ) < 2 ) {
			$missing[] = __( 'Họ và tên', 'xs' );
		}
		if ( '' === (string) get_user_meta( $user_id, 'xs_phone', true ) ) {
			$missing[] = __( 'Số điện thoại', 'xs' );
		}
		if ( '' === trim( (string) get_user_meta( $user_id, 'billing_address_1', true ) ) ) {
			$missing[] = __( 'Địa chỉ', 'xs' );
		}
		return $missing;
	}

	// ------------------------------------------------------------------ Điều hướng / quyền.

	public static function route_guard(): void {
		$account_url = self::account_url();

		// Đã đăng nhập thì không cần vào trang đăng nhập/đăng ký.
		if ( XS_Pages::is( 'dang-nhap' ) || XS_Pages::is( 'dang-ky' ) ) {
			if ( is_user_logged_in() ) {
				wp_safe_redirect( $account_url );
				exit;
			}
			return;
		}

		if ( function_exists( 'is_account_page' ) && is_account_page() ) {
			if ( ! is_user_logged_in() ) {
				// Cho phép luồng "quên mật khẩu" chạy trên trang của WooCommerce.
				if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'lost-password' ) ) {
					return;
				}
				wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( self::current_url() ), XS_Pages::url( 'dang-nhap' ) ) );
				exit;
			}
			// Hồ sơ nằm ở trang chính của tài khoản; bỏ endpoint edit-account/edit-address mặc định.
			if ( is_wc_endpoint_url( 'edit-account' ) || is_wc_endpoint_url( 'edit-address' ) || is_wc_endpoint_url( 'downloads' ) ) {
				wp_safe_redirect( $account_url );
				exit;
			}
			// Trang khu vực tài khoản không được page cache.
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			nocache_headers();
		}
	}

	/** Khách hàng không được vào /wp-admin (trừ AJAX, cron, REST và admin-post). */
	public static function restrict_admin(): void {
		global $pagenow;
		if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || 'admin-post.php' === $pagenow ) {
			return;
		}
		if ( ! is_user_logged_in() || current_user_can( 'edit_posts' ) || current_user_can( XS_Capabilities::CAP ) ) {
			return;
		}
		wp_safe_redirect( self::account_url() );
		exit;
	}

	public static function admin_bar( $show ) {
		if ( is_user_logged_in() && ! current_user_can( 'edit_posts' ) && ! current_user_can( XS_Capabilities::CAP ) ) {
			return false;
		}
		return $show;
	}

	public static function login_url( string $login_url, string $redirect ): string {
		$url = XS_Pages::url( 'dang-nhap' );
		return $redirect ? add_query_arg( 'redirect_to', rawurlencode( $redirect ), $url ) : $url;
	}

	public static function login_redirect( string $redirect, $user ): string {
		$landing = array( XS_Pages::url( 'dang-nhap' ), XS_Pages::url( 'dang-ky' ), self::account_url() );
		$plain   = strtok( $redirect, '?' );
		if ( $user instanceof WP_User && $user->has_cap( XS_Capabilities::CAP ) && in_array( $plain, $landing, true ) ) {
			return admin_url( 'admin.php?page=xs-showroom' );
		}
		return in_array( $plain, $landing, true ) ? self::account_url() : $redirect;
	}

	public static function registration_redirect( $redirect ): string {
		return self::account_url();
	}

	// ------------------------------------------------------------------ Đăng nhập / đăng ký.

	public static function login_form(): string {
		return XS_Template::render( 'account/login-form.php' );
	}

	public static function register_form(): string {
		return XS_Template::render( 'account/register-form.php' );
	}

	/** Cho phép nhập số điện thoại ở ô "Email hoặc số điện thoại". */
	public static function login_by_phone( $user, $username, $password ) {
		if ( $user instanceof WP_User || ! is_string( $username ) || '' === $username || is_email( $username ) ) {
			return $user;
		}
		$phone = XS_Helpers::normalize_phone( $username );
		if ( '' === $phone ) {
			return $user;
		}
		$found = get_users( array( 'meta_key' => 'xs_phone', 'meta_value' => $phone, 'number' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( ! $found ) {
			return $user;
		}
		return wp_authenticate_username_password( null, $found[0]->user_login, (string) $password );
	}

	private static function phone_taken( string $phone, int $exclude_user_id = 0 ): bool {
		$found = get_users(
			array(
				'meta_key'   => 'xs_phone', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value' => $phone, // phpcs:ignore WordPress.DB.SlowDBQuery
				'exclude'    => $exclude_user_id ? array( $exclude_user_id ) : array(),
				'number'     => 1,
				'fields'     => 'ID',
			)
		);
		return ! empty( $found );
	}

	/** Đọc và kiểm tra ba trường bắt buộc: họ tên, SĐT, địa chỉ. @return array{0:array,1:WP_Error} */
	private static function read_identity_fields( string $prefix, int $user_id = 0 ): array {
		$errors = new WP_Error();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce do WooCommerce/handler gọi đã kiểm tra trước.
		$name    = isset( $_POST[ $prefix . 'full_name' ] ) ? sanitize_text_field( wp_unslash( $_POST[ $prefix . 'full_name' ] ) ) : '';
		$phone_r = isset( $_POST[ $prefix . 'phone' ] ) ? sanitize_text_field( wp_unslash( $_POST[ $prefix . 'phone' ] ) ) : '';
		$address = isset( $_POST[ $prefix . 'address' ] ) ? sanitize_text_field( wp_unslash( $_POST[ $prefix . 'address' ] ) ) : '';
		// phpcs:enable

		if ( mb_strlen( $name ) < 2 || mb_strlen( $name ) > 100 || ! preg_match( '/\p{L}/u', $name ) ) {
			$errors->add( 'xs_name', __( 'Vui lòng nhập họ và tên (2–100 ký tự).', 'xs' ) );
		}
		$phone = XS_Helpers::normalize_phone( $phone_r );
		if ( '' === $phone ) {
			$errors->add( 'xs_phone', __( 'Số điện thoại không hợp lệ. Ví dụ: 0901234567.', 'xs' ) );
		} elseif ( self::phone_taken( $phone, $user_id ) ) {
			$errors->add( 'xs_phone_taken', __( 'Số điện thoại này đã được dùng cho một tài khoản khác.', 'xs' ) );
		}
		if ( mb_strlen( $address ) < 5 || mb_strlen( $address ) > 255 ) {
			$errors->add( 'xs_address', __( 'Vui lòng nhập địa chỉ (5–255 ký tự).', 'xs' ) );
		}
		return array( array( 'name' => $name, 'phone' => $phone, 'address' => $address ), $errors );
	}

	/** Bộ lọc của WooCommerce: gọi SAU khi nonce đăng ký đã được xác thực. */
	public static function validate_registration( $errors, $username, $password, $email ) {
		// Honeypot: người thật không thấy ô này.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! empty( $_POST['xs_website'] ) ) {
			$errors->add( 'xs_spam', __( 'Yêu cầu không hợp lệ.', 'xs' ) );
			return $errors;
		}
		if ( ! XS_Helpers::throttle( 'register', 5, HOUR_IN_SECONDS ) ) {
			$errors->add( 'xs_rate', __( 'Bạn đăng ký quá nhiều lần. Vui lòng thử lại sau.', 'xs' ) );
			return $errors;
		}
		list( , $field_errors ) = self::read_identity_fields( 'xs_' );
		foreach ( $field_errors->get_error_codes() as $code ) {
			$errors->add( $code, $field_errors->get_error_message( $code ) );
		}
		return $errors;
	}

	public static function save_registration( $customer_id ): void {
		list( $f ) = self::read_identity_fields( 'xs_', (int) $customer_id );
		if ( '' === $f['phone'] || '' === $f['name'] ) {
			return;
		}
		self::store_identity( (int) $customer_id, $f['name'], $f['phone'], $f['address'] );
	}

	private static function store_identity( int $user_id, string $name, string $phone, string $address ): void {
		wp_update_user(
			array(
				'ID'           => $user_id,
				'display_name' => $name,
				'nickname'     => $name,
				'first_name'   => $name,
				'last_name'    => '',
			)
		);
		update_user_meta( $user_id, 'xs_phone', $phone );
		update_user_meta( $user_id, 'billing_first_name', $name );
		update_user_meta( $user_id, 'billing_last_name', '' );
		update_user_meta( $user_id, 'billing_phone', $phone );
		update_user_meta( $user_id, 'billing_address_1', $address );
		update_user_meta( $user_id, 'billing_country', 'VN' );
	}

	// ------------------------------------------------------------------ Cập nhật hồ sơ.

	public static function handle_profile_post(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( is_admin() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['xs_action'] ) || 'save_profile' !== $_POST['xs_action'] ) {
			return;
		}
		// phpcs:enable
		if ( ! is_user_logged_in() || ! function_exists( 'wc_add_notice' ) ) {
			return;
		}
		$back  = self::account_url();
		$nonce = isset( $_POST['xs_profile_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_profile_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'xs_save_profile' ) ) {
			wc_add_notice( __( 'Phiên làm việc đã hết hạn. Vui lòng thử lại.', 'xs' ), 'error' );
			wp_safe_redirect( $back );
			exit;
		}

		// Luôn là người dùng hiện tại: không nhận user_id từ form nên không thể sửa hồ sơ người khác.
		$user = wp_get_current_user();
		list( $f, $errors ) = self::read_identity_fields( 'xs_', $user->ID );

		$email   = isset( $_POST['xs_email'] ) ? sanitize_email( wp_unslash( $_POST['xs_email'] ) ) : '';
		$current = isset( $_POST['xs_current_password'] ) ? (string) wp_unslash( $_POST['xs_current_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$new     = isset( $_POST['xs_new_password'] ) ? (string) wp_unslash( $_POST['xs_new_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$confirm = isset( $_POST['xs_confirm_password'] ) ? (string) wp_unslash( $_POST['xs_confirm_password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

		if ( ! is_email( $email ) ) {
			$errors->add( 'xs_email', __( 'Email không hợp lệ.', 'xs' ) );
		} elseif ( strtolower( $email ) !== strtolower( $user->user_email ) && email_exists( $email ) ) {
			$errors->add( 'xs_email_taken', __( 'Email này đã được dùng cho một tài khoản khác.', 'xs' ) );
		}

		$email_changed = is_email( $email ) && strtolower( $email ) !== strtolower( $user->user_email );
		$pass_changing = '' !== $new;
		if ( $email_changed || $pass_changing ) {
			if ( ! wp_check_password( $current, $user->user_pass, $user->ID ) ) {
				$errors->add( 'xs_current_pw', __( 'Mật khẩu hiện tại không đúng.', 'xs' ) );
			}
		}
		if ( $pass_changing ) {
			if ( strlen( $new ) < 8 ) {
				$errors->add( 'xs_new_pw', __( 'Mật khẩu mới cần tối thiểu 8 ký tự.', 'xs' ) );
			} elseif ( $new !== $confirm ) {
				$errors->add( 'xs_confirm_pw', __( 'Mật khẩu nhập lại không khớp.', 'xs' ) );
			}
		}

		if ( $errors->has_errors() ) {
			foreach ( $errors->get_error_messages() as $message ) {
				wc_add_notice( $message, 'error' );
			}
			wp_safe_redirect( $back );
			exit;
		}

		self::store_identity( $user->ID, $f['name'], $f['phone'], $f['address'] );
		$update = array( 'ID' => $user->ID );
		if ( $email_changed ) {
			$update['user_email'] = $email;
			update_user_meta( $user->ID, 'billing_email', $email );
		}
		if ( $pass_changing ) {
			$update['user_pass'] = $new;
		}
		if ( count( $update ) > 1 ) {
			wp_update_user( $update );
		}
		wc_add_notice( __( 'Đã cập nhật hồ sơ.', 'xs' ) );
		wp_safe_redirect( $back );
		exit;
	}
}
