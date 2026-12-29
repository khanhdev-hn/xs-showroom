<?php
// File: xs-showroom/includes/core/class-xs-activator.php
defined( 'ABSPATH' ) || exit;

/**
 * Chạy khi kích hoạt plugin: tạo bảng, capability, option, trang, term, sản phẩm "Đặt cọc".
 * Toàn bộ các bước đều idempotent (kích hoạt lại không tạo trùng).
 */
final class XS_Activator {

	public static function activate(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			deactivate_plugins( XS_PLUGIN_BASENAME );
			wp_die( esc_html__( 'Cần cài đặt và kích hoạt WooCommerce trước khi kích hoạt XeNgon Showroom.', 'xs' ), '', array( 'back_link' => true ) );
		}

		XS_DB::install();
		XS_Capabilities::add();
		XS_Settings::install_defaults();

		// Trong request kích hoạt, hook "init" của plugin chưa chạy nên đăng ký thủ công để tạo term/rewrite.
		XS_Post_Types::register();
		XS_Permalinks::add_rules();

		self::configure_wordpress();
		self::configure_woocommerce();
		self::create_terms();
		XS_Pages::install();
		self::create_deposit_product();
		XS_Payment_Setup::configure();
		XS_Cron::schedule();
		self::register_account_endpoints();

		flush_rewrite_rules();
	}

	/**
	 * Đăng ký lại endpoint của WooCommerce (endpoint tiếng Việt + endpoint riêng của plugin)
	 * ngay trong request kích hoạt để flush_rewrite_rules() ghi đủ luật.
	 */
	private static function register_account_endpoints(): void {
		add_filter( 'woocommerce_get_query_vars', array( 'XS_Account', 'query_vars' ) );
		if ( function_exists( 'WC' ) && WC()->query ) {
			WC()->query->init_query_vars();
			WC()->query->add_endpoints();
		}
	}

	/** Thiết lập WordPress cần cho URL đẹp và múi giờ Việt Nam. */
	private static function configure_wordpress(): void {
		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			update_option( 'permalink_structure', '/%postname%/' );
		}
		if ( '' === (string) get_option( 'timezone_string' ) && '' === (string) get_option( 'gmt_offset' ) ) {
			update_option( 'timezone_string', 'Asia/Ho_Chi_Minh' );
		}
	}

	/** Thiết lập WooCommerce cho cửa hàng VND, không vận chuyển, không mua khách vãng lai. */
	private static function configure_woocommerce(): void {
		$options = array(
			'woocommerce_currency'                              => 'VND',
			'woocommerce_currency_pos'                          => 'right_space',
			'woocommerce_price_thousand_sep'                    => '.',
			'woocommerce_price_decimal_sep'                     => ',',
			'woocommerce_price_num_decimals'                    => 0,
			'woocommerce_default_country'                       => 'VN',
			'woocommerce_allowed_countries'                     => 'specific',
			'woocommerce_specific_allowed_countries'            => array( 'VN' ),
			'woocommerce_ship_to_countries'                     => 'disabled',
			'woocommerce_calc_taxes'                            => 'no',
			'woocommerce_enable_guest_checkout'                 => 'no',
			'woocommerce_enable_signup_and_login_from_checkout' => 'no',
			'woocommerce_enable_myaccount_registration'         => 'yes',
			'woocommerce_registration_generate_username'        => 'yes',
			'woocommerce_registration_generate_password'        => 'no',
			'woocommerce_enable_reviews'                        => 'yes',
			'woocommerce_enable_review_rating'                  => 'yes',
			'woocommerce_review_rating_verification_required'   => 'yes',
			'woocommerce_hide_out_of_stock_items'               => 'no',
			'woocommerce_manage_stock'                          => 'yes',
			// Endpoint tiếng Việt cho trang Tài khoản.
			'woocommerce_myaccount_orders_endpoint'             => 'don-dat-coc',
			'woocommerce_myaccount_view_order_endpoint'         => 'xem-don',
			'woocommerce_myaccount_edit_account_endpoint'       => 'ho-so',
			'woocommerce_myaccount_lost_password_endpoint'      => 'quen-mat-khau',
			'woocommerce_logout_endpoint'                       => 'dang-xuat',
		);
		foreach ( $options as $key => $value ) {
			update_option( $key, $value );
		}
	}

	private static function create_terms(): void {
		$sets = array(
			'product_cat'  => array(
				'xe-may'   => 'Xe máy',
				'phu-tung' => 'Phụ tùng',
			),
			'xs_condition' => array(
				'moi' => 'Mới',
				'cu'  => 'Cũ',
			),
			'xs_bike_type' => array(
				'xe-ga'      => 'Xe ga',
				'xe-so'      => 'Xe số',
				'xe-con-tay' => 'Xe côn tay',
				'xe-dien'    => 'Xe điện',
			),
			'xs_part_type' => array(
				'nhot'   => 'Nhớt và dầu',
				'lop'    => 'Lốp và vành',
				'phanh'  => 'Phanh',
				'dien'   => 'Điện, ắc quy',
				'nhua'   => 'Nhựa, tem xe',
				'khac'   => 'Phụ tùng khác',
			),
			'xs_color'     => array(
				'den'   => 'Đen',
				'trang' => 'Trắng',
				'do'    => 'Đỏ',
				'xanh'  => 'Xanh',
				'xam'   => 'Xám',
				'bac'   => 'Bạc',
				'vang'  => 'Vàng',
				'cam'   => 'Cam',
			),
			'category'     => array(
				'tin-tuc'       => 'Tin tức',
				'tin-xe'        => 'Tin xe',
				'tu-van-mua-xe' => 'Tư vấn mua xe',
				'xu-huong-xe'   => 'Xu hướng xe',
				'thong-bao'     => 'Thông báo',
				'khuyen-mai'    => 'Khuyến mãi',
			),
		);
		foreach ( $sets as $taxonomy => $terms ) {
			foreach ( $terms as $slug => $name ) {
				if ( ! term_exists( $slug, $taxonomy ) ) {
					wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
				}
			}
		}
	}

	/**
	 * Sản phẩm ảo ẩn "Đặt cọc": sản phẩm DUY NHẤT đi qua checkout (giá đặt động ở giai đoạn 2).
	 */
	private static function create_deposit_product(): void {
		$id = (int) get_option( 'xs_deposit_product_id', 0 );
		if ( $id && 'product' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
			return;
		}
		$product = new WC_Product_Simple();
		$product->set_name( __( 'Đặt cọc', 'xs' ) );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'hidden' );
		$product->set_virtual( true );
		$product->set_regular_price( '0' );
		$product->set_tax_status( 'none' );
		$product->set_sold_individually( true );
		$product->set_reviews_allowed( false );
		$product->set_sku( 'XS-DEPOSIT' );
		$product->update_meta_data( '_xs_system_product', 'deposit' );
		$product_id = $product->save();
		update_option( 'xs_deposit_product_id', $product_id );
	}
}
