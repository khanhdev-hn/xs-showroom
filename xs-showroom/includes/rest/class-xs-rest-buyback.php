<?php
// File: xs-showroom/includes/rest/class-xs-rest-buyback.php
defined( 'ABSPATH' ) || exit;

/** REST: phục vụ ảnh thu mua xe cũ sau khi kiểm tra quyền (chủ yêu cầu hoặc nhân viên). */
final class XS_Rest_Buyback {

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes(): void {
		register_rest_route(
			'xs/v1',
			'/buyback-file/(?P<id>\d+)/(?P<index>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_file' ),
				'permission_callback' => '__return_true', // Kiểm tra quyền cụ thể bên trong (khách vãng lai không có tài khoản để so is_user_logged_in).
			)
		);
	}

	public static function get_file( WP_REST_Request $req ) {
		$id    = (int) $req->get_param( 'id' );
		$index = (int) $req->get_param( 'index' );
		$item  = XS_Buyback_Service::get( $id );
		if ( ! $item ) {
			return new WP_Error( 'xs_missing', __( 'Không tìm thấy.', 'xs' ), array( 'status' => 404 ) );
		}
		$is_owner = is_user_logged_in() && $item->user_id && (int) $item->user_id === get_current_user_id();
		if ( ! current_user_can( XS_Capabilities::CAP ) && ! $is_owner ) {
			return new WP_Error( 'xs_forbidden', __( 'Bạn không có quyền xem ảnh này.', 'xs' ), array( 'status' => 403 ) );
		}
		$images = XS_Buyback_Service::images( $item );
		if ( ! isset( $images[ $index ] ) ) {
			return new WP_Error( 'xs_missing', __( 'Không tìm thấy ảnh.', 'xs' ), array( 'status' => 404 ) );
		}
		$upload_dir = wp_upload_dir();
		$base       = trailingslashit( $upload_dir['basedir'] ) . 'xs-buyback';
		$real_base  = realpath( $base );
		$real_path  = realpath( $base . '/' . $images[ $index ] );
		if ( ! $real_path || ! $real_base || 0 !== strpos( $real_path, $real_base ) || ! is_readable( $real_path ) ) {
			return new WP_Error( 'xs_missing', __( 'Không tìm thấy ảnh.', 'xs' ), array( 'status' => 404 ) );
		}
		$mime = wp_check_filetype( $real_path )['type'] ?: 'application/octet-stream';
		header( 'Content-Type: ' . $mime );
		header( 'Cache-Control: private, max-age=86400' );
		header( 'Content-Length: ' . (string) filesize( $real_path ) );
		readfile( $real_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
