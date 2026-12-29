<?php
// File: xs-showroom/xs-showroom.php
/**
 * Plugin Name:       XeNgon Showroom
 * Plugin URI:        https://example.com/xengon
 * Description:       Chức năng riêng cho showroom xe máy XeNgon (WooCommerce): danh mục xe, phiếu kiểm tra chất lượng, tài khoản khách, đặt cọc, lịch hẹn, tin nhắn.
 * Version:           1.2.0
 * Requires at least: 6.3
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            XeNgon
 * License:           GPL-2.0-or-later
 * Text Domain:       xs
 * Domain Path:       /languages
 * WC requires at least: 8.0
 */

defined( 'ABSPATH' ) || exit;

if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'XeNgon Showroom cần PHP 8.1 trở lên.', 'xs' ) . '</p></div>';
		}
	);
	return;
}

define( 'XS_VERSION', '1.2.0' );
define( 'XS_DB_VERSION', '1.2.0' );
define( 'XS_PLUGIN_FILE', __FILE__ );
define( 'XS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'XS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'XS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once XS_PLUGIN_DIR . 'includes/core/class-xs-autoloader.php';
XS_Autoloader::register();

register_activation_hook( __FILE__, array( 'XS_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'XS_Deactivator', 'deactivate' ) );

// Khai báo tương thích HPOS (lưu đơn hàng dạng bảng riêng).
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', XS_PLUGIN_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', array( 'XS_Plugin', 'instance' ), 20 );
