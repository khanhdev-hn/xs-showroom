<?php
// File: xs-showroom/includes/core/class-xs-plugin.php
defined( 'ABSPATH' ) || exit;

/**
 * Lớp khởi động: gắn các module vào WordPress.
 */
final class XS_Plugin {

	private static ?XS_Plugin $instance = null;

	public static function instance(): XS_Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'notice_missing_wc' ) );
			return;
		}

		add_action( 'init', array( $this, 'load_textdomain' ), 1 );
		add_action( 'init', array( 'XS_DB', 'maybe_upgrade' ), 20 ); // Sau khi post type/taxonomy đã đăng ký.

		// Dữ liệu và quy tắc.
		XS_Post_Types::init();
		XS_Permalinks::init();
		XS_Catalog_Rules::init();
		XS_Vehicle_Meta::init();

		// Front-end.
		XS_Assets::init();
		XS_Login_Guard::init();
		XS_Account::init();
		XS_Catalog::init();
		XS_Vehicle_Page::init();
		XS_Schema::init();
		XS_Rest_Vehicles::init();

		// Giai đoạn 2: đặt cọc, tư vấn, lịch hẹn, tin nhắn.
		XS_Cron::init();
		XS_Payment_Setup::init();
		XS_Deposit_Service::init();
		XS_Deposit_Page::init();
		XS_Contact_Page::init();
		XS_Booking_Page::init();
		XS_Chat_Page::init();
		XS_Rest_Appointments::init();
		XS_Rest_Messages::init();

		// Giai đoạn 3: xe của tôi, bảo dưỡng, phụ tùng, thu mua, yêu thích, đánh giá, ưu đãi.
		XS_MyVehicles_Page::init();
		XS_Maintenance_Page::init();
		XS_Parts_Page::init();
		XS_Buyback_Page::init();
		XS_Favorites_Page::init();
		XS_Promotions_Page::init();
		XS_Reviews::init();
		XS_Rest_Buyback::init();
		XS_Rest_Favorites::init();

		// Quản trị.
		if ( is_admin() ) {
			XS_Admin_Menu::init();
			XS_Admin_Settings::init();
			XS_Admin_Banner::init();
			XS_Admin_Deposits::init();
			XS_Admin_Appointments::init();
			XS_Admin_Inquiries::init();
			XS_Admin_Messages::init();
			XS_Admin_Buyback::init();
			XS_Admin_History::init();
			XS_Admin_Customer_Vehicles::init();
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			XS_CLI::register();
		}
	}

	public function load_textdomain(): void {
		load_plugin_textdomain( 'xs', false, dirname( XS_PLUGIN_BASENAME ) . '/languages' );
	}

	public function notice_missing_wc(): void {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'XeNgon Showroom cần WooCommerce được cài đặt và kích hoạt.', 'xs' ) . '</p></div>';
	}
}
