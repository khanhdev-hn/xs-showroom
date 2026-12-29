<?php
// File: xs-showroom/includes/core/class-xs-assets.php
defined( 'ABSPATH' ) || exit;

/** CSS/JS của plugin — chỉ nạp ở trang cần dùng. */
final class XS_Assets {

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'frontend' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin' ) );
	}

	private static function ver( string $rel ): string {
		$file = XS_PLUGIN_DIR . $rel;
		return is_readable( $file ) ? (string) filemtime( $file ) : XS_VERSION;
	}

	private static function is_vehicle_page(): bool {
		return is_singular( 'product' ) && XS_Vehicle::is_vehicle( (int) get_queried_object_id() );
	}

	private static function is_auth_page(): bool {
		return XS_Pages::is( 'dang-nhap' ) || XS_Pages::is( 'dang-ky' ) || ( function_exists( 'is_account_page' ) && is_account_page() );
	}

	private static function is_catalog_page(): bool {
		return XS_Pages::is( 'xe-may' );
	}

	private static function is_booking_page(): bool {
		return XS_Pages::is( 'dat-lich-xem-xe' );
	}

	/** Trang có khung chat: trang Liên hệ hiện không cần, chỉ mục Tin nhắn trong tài khoản. */
	private static function is_chat_page(): bool {
		return function_exists( 'is_wc_endpoint_url' ) && is_account_page() && is_wc_endpoint_url( 'tin-nhan' );
	}

	private static function is_deposit_page(): bool {
		return XS_Pages::is( 'dat-coc' );
	}

	public static function frontend(): void {
		$vehicle  = self::is_vehicle_page();
		$auth     = self::is_auth_page();
		$catalog  = self::is_catalog_page();
		$booking  = self::is_booking_page();
		$chat     = self::is_chat_page();
		$deposit  = self::is_deposit_page();
		$contact  = XS_Pages::is( 'lien-he' );

		// CSS thành phần (thẻ xe, bộ lọc, chi tiết xe, biểu mẫu, đặt cọc, đặt lịch, chat) — nạp ở trang liên quan.
		$parts_pages = XS_Pages::is( 'phu-tung' ) || ( is_singular( 'product' ) && XS_Vehicle::is_part( (int) get_queried_object_id() ) );
		$other_pages = XS_Pages::is( 'bao-duong' ) || XS_Pages::is( 'thu-mua-xe' ) || XS_Pages::is( 'uu-dai' );
		if ( is_front_page() || $vehicle || $auth || $catalog || $booking || $chat || $deposit || $contact || $parts_pages || $other_pages || is_account_page() ) {
			wp_enqueue_style( 'xs-components', XS_PLUGIN_URL . 'assets/css/xs-components.css', array(), self::ver( 'assets/css/xs-components.css' ) );
		}
		if ( $catalog ) {
			wp_enqueue_script( 'xs-catalog', XS_PLUGIN_URL . 'assets/js/xs-catalog.js', array(), self::ver( 'assets/js/xs-catalog.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
			wp_localize_script( 'xs-catalog', 'xsCatalog', array( 'brands' => XS_Catalog::brand_tree(), 'allModels' => __( 'Tất cả dòng xe', 'xs' ) ) );
		}
		if ( $vehicle ) {
			wp_enqueue_script( 'xs-vehicle', XS_PLUGIN_URL . 'assets/js/xs-vehicle.js', array(), self::ver( 'assets/js/xs-vehicle.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
			wp_localize_script(
				'xs-vehicle',
				'xsVehicle',
				array(
					'i18n' => array(
						'copied' => __( 'Đã sao chép liên kết', 'xs' ),
						'soon'   => __( 'Tính năng này đang được hoàn thiện, vui lòng gọi hoặc nhắn Zalo cho cửa hàng.', 'xs' ),
						'close'  => __( 'Đóng', 'xs' ),
						'prev'   => __( 'Ảnh trước', 'xs' ),
						'next'   => __( 'Ảnh sau', 'xs' ),
					),
				)
			);
			wp_enqueue_script( 'xs-favorites', XS_PLUGIN_URL . 'assets/js/xs-favorites.js', array(), self::ver( 'assets/js/xs-favorites.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
			wp_localize_script(
				'xs-favorites',
				'xsFavorites',
				array(
					'rest'     => esc_url_raw( rest_url( 'xs/v1/' ) ),
					'nonce'    => wp_create_nonce( 'wp_rest' ),
					'loggedIn' => is_user_logged_in(),
					'i18n'     => array( 'add' => __( 'Yêu thích', 'xs' ), 'remove' => __( 'Đã yêu thích', 'xs' ) ),
				)
			);
		}
		if ( $auth || $contact || $other_pages || is_account_page() ) {
			wp_enqueue_script( 'xs-forms', XS_PLUGIN_URL . 'assets/js/xs-forms.js', array(), self::ver( 'assets/js/xs-forms.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
		}
		if ( $booking || XS_Pages::is( 'bao-duong' ) || XS_Pages::is( 'thu-mua-xe' ) ) {
			wp_enqueue_script( 'xs-booking', XS_PLUGIN_URL . 'assets/js/xs-booking.js', array(), self::ver( 'assets/js/xs-booking.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
			wp_localize_script(
				'xs-booking',
				'xsBooking',
				array(
					'rest'  => esc_url_raw( rest_url( 'xs/v1/' ) ),
					'nonce' => wp_create_nonce( 'wp_rest' ),
					'i18n'  => array(
						'left'        => __( 'còn %d chỗ', 'xs' ),
						'unavailable' => __( 'không nhận', 'xs' ),
						'none'        => __( 'Không còn khung giờ trống trong ngày này.', 'xs' ),
					),
				)
			);
		}
		if ( $chat ) {
			wp_enqueue_script( 'xs-chat', XS_PLUGIN_URL . 'assets/js/xs-chat.js', array(), self::ver( 'assets/js/xs-chat.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
			// Đến từ trang chi tiết xe (?xe=ID): gắn kèm xe đó vào tin nhắn đầu tiên gửi đi.
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ dùng để hiển thị/gắn kèm, REST tự kiểm tra lại quyền và tính hợp lệ.
			$product_id = isset( $_GET['xe'] ) ? absint( wp_unslash( $_GET['xe'] ) ) : 0;
			wp_localize_script(
				'xs-chat',
				'xsChat',
				array(
					'rest'      => esc_url_raw( rest_url( 'xs/v1/' ) ),
					'nonce'     => wp_create_nonce( 'wp_rest' ),
					'productId' => ( $product_id && XS_Vehicle::is_vehicle( $product_id ) ) ? $product_id : 0,
					'i18n'      => array( 'error' => __( 'Không gửi được tin nhắn. Vui lòng thử lại.', 'xs' ) ),
				)
			);
		}
		if ( is_user_logged_in() && ! is_admin() ) {
			// Số tin chưa đọc cho thanh điều hướng dưới (mobile-nav) — polling nhẹ mỗi 30 giây.
			wp_enqueue_script( 'xs-unread', XS_PLUGIN_URL . 'assets/js/xs-unread.js', array(), self::ver( 'assets/js/xs-unread.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
			wp_localize_script( 'xs-unread', 'xsUnread', array( 'rest' => esc_url_raw( rest_url( 'xs/v1/thread' ) ), 'nonce' => wp_create_nonce( 'wp_rest' ) ) );
		}
	}

	public static function admin( string $hook ): void {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		if ( 'product' === $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_style( 'xs-admin', XS_PLUGIN_URL . 'assets/css/xs-admin.css', array(), self::ver( 'assets/css/xs-admin.css' ) );
			wp_enqueue_script( 'xs-admin', XS_PLUGIN_URL . 'assets/js/xs-admin.js', array(), self::ver( 'assets/js/xs-admin.js' ), array( 'in_footer' => true ) );
		}
	}
}
