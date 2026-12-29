<?php
// File: xs-showroom/uninstall.php
/**
 * Gỡ cài đặt: CHỈ xóa dữ liệu khi quản trị viên đã tích chọn
 * "Xóa toàn bộ dữ liệu khi gỡ plugin" trong Showroom → Cài đặt.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$xs_settings = get_option( 'xs_settings', array() );
if ( empty( $xs_settings['delete_data_on_uninstall'] ) ) {
	return; // Giữ nguyên dữ liệu.
}

global $wpdb;

// 1. Bảng riêng.
foreach ( array( 'customer_vehicles', 'appointments', 'service_history', 'inquiries', 'buyback_requests', 'threads', 'messages', 'favorites', 'activity_log' ) as $xs_table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}xs_{$xs_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

// 2. Option.
foreach ( array( 'xs_settings', 'xs_db_version', 'xs_pages', 'xs_deposit_product_id' ) as $xs_option ) {
	delete_option( $xs_option );
}

// 3. Capability.
foreach ( array( 'administrator', 'shop_manager' ) as $xs_role ) {
	$xs_role_obj = get_role( $xs_role );
	if ( $xs_role_obj ) {
		$xs_role_obj->remove_cap( 'manage_xs_showroom' );
	}
}

// 4. Banner (CPT xs_banner) và meta xe.
$xs_banners = get_posts( array( 'post_type' => 'xs_banner', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
foreach ( $xs_banners as $xs_banner_id ) {
	wp_delete_post( $xs_banner_id, true );
}
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '\_xs\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'xs\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

// 5. Ảnh riêng tư (tin nhắn, thu mua xe) lưu ngoài thư viện media.
require_once ABSPATH . 'wp-admin/includes/file.php';
global $wp_filesystem;
if ( ! function_exists( 'WP_Filesystem' ) || ! WP_Filesystem() ) {
	$wp_filesystem = null;
}
$xs_upload_dir = wp_upload_dir();
foreach ( array( 'xs-chat', 'xs-buyback' ) as $xs_folder ) {
	$xs_path = trailingslashit( $xs_upload_dir['basedir'] ) . $xs_folder;
	if ( $wp_filesystem && $wp_filesystem->is_dir( $xs_path ) ) {
		$wp_filesystem->delete( $xs_path, true );
	}
}
