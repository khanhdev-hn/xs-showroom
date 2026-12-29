<?php
// File: xs-showroom/includes/rest/class-xs-rest-messages.php
defined( 'ABSPATH' ) || exit;

/**
 * REST /xs/v1/... cho tin nhắn riêng. Mọi route yêu cầu đăng nhập; luồng luôn được xác định
 * từ NGƯỜI DÙNG ĐANG ĐĂNG NHẬP (khách) hoặc kiểm tra quyền nhân viên — không tin thread_id gửi lên
 * để chọn luồng của người khác (chống IDOR).
 */
final class XS_Rest_Messages {

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	private static function is_staff(): bool {
		return current_user_can( XS_Capabilities::CAP );
	}

	public static function register_routes(): void {
		$logged_in = static fn() => is_user_logged_in();

		register_rest_route( 'xs/v1', '/thread', array( 'methods' => WP_REST_Server::READABLE, 'callback' => array( __CLASS__, 'my_thread' ), 'permission_callback' => $logged_in ) );

		register_rest_route(
			'xs/v1',
			'/messages',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'list_messages' ),
				'permission_callback' => $logged_in,
				'args'                => array(
					'thread_id' => array( 'type' => 'integer', 'required' => false ),
					'after'     => array( 'type' => 'integer', 'required' => false, 'default' => 0 ),
				),
			)
		);

		register_rest_route(
			'xs/v1',
			'/messages',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'send_message' ),
				'permission_callback' => $logged_in,
			)
		);

		register_rest_route(
			'xs/v1',
			'/messages/read',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'mark_read' ),
				'permission_callback' => $logged_in,
				'args'                => array( 'thread_id' => array( 'type' => 'integer', 'required' => false ) ),
			)
		);

		register_rest_route(
			'xs/v1',
			'/threads',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'list_threads' ),
				'permission_callback' => static fn() => self::is_staff(),
			)
		);

		register_rest_route(
			'xs/v1',
			'/chat-file/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_file' ),
				'permission_callback' => $logged_in,
			)
		);
	}

	/** Xác định thread theo vai trò: khách → luồng của chính mình; nhân viên → thread_id trong request. */
	private static function resolve_thread( WP_REST_Request $req ) {
		if ( self::is_staff() ) {
			$tid    = (int) $req->get_param( 'thread_id' );
			$thread = $tid ? XS_Message_Service::get_thread( $tid ) : null;
			return $thread ?: new WP_Error( 'xs_thread', __( 'Không tìm thấy luồng tin nhắn.', 'xs' ), array( 'status' => 404 ) );
		}
		return XS_Message_Service::thread_for_user( get_current_user_id() );
	}

	public static function my_thread(): WP_REST_Response {
		$thread = XS_Message_Service::thread_for_user( get_current_user_id() );
		return new WP_REST_Response( array( 'thread_id' => $thread ? (int) $thread->id : 0, 'unread' => $thread ? (int) $thread->customer_unread : 0 ) );
	}

	public static function list_messages( WP_REST_Request $req ) {
		$thread = self::resolve_thread( $req );
		if ( is_wp_error( $thread ) ) {
			return $thread;
		}
		$rows = XS_Message_Service::messages( (int) $thread->id, (int) $req->get_param( 'after' ) );
		$role = self::is_staff() ? 'staff' : 'customer';
		$out  = array_map( static fn( $m ) => self::format( $m, $role ), $rows );
		return new WP_REST_Response( array( 'thread_id' => (int) $thread->id, 'messages' => $out, 'last_id' => $rows ? (int) end( $rows )->id : (int) $req->get_param( 'after' ) ) );
	}

	private static function format( object $m, string $viewer_role ): array {
		return array(
			'id'         => (int) $m->id,
			'mine'       => $m->sender_role === $viewer_role,
			'role'       => $m->sender_role,
			'body'       => $m->body,
			'attachment' => XS_Message_Service::attachment_url( $m ),
			'time'       => wp_date( 'H:i d/m', strtotime( $m->created_at . ' UTC' ) ),
		);
	}

	public static function send_message( WP_REST_Request $req ) {
		if ( self::is_staff() ) {
			$tid    = (int) $req->get_param( 'thread_id' );
			$thread = $tid ? XS_Message_Service::get_thread( $tid ) : null;
			if ( ! $thread ) {
				return new WP_Error( 'xs_thread', __( 'Không tìm thấy luồng tin nhắn.', 'xs' ), array( 'status' => 404 ) );
			}
			$role = 'staff';
		} else {
			$thread = XS_Message_Service::thread_for_user( get_current_user_id() );
			$role   = 'customer';
		}

		$body = sanitize_textarea_field( (string) $req->get_param( 'body' ) );
		$pid  = absint( $req->get_param( 'product_id' ) );
		if ( $pid && ! XS_Vehicle::is_vehicle( $pid ) ) {
			$pid = 0;
		}
		$files = $req->get_file_params();
		$file  = ! empty( $files['file'] ) ? $files['file'] : null;

		$msg = XS_Message_Service::send( (int) $thread->id, get_current_user_id(), $role, $body, $file, $pid ?: null );
		if ( is_wp_error( $msg ) ) {
			return new WP_Error( $msg->get_error_code(), $msg->get_error_message(), array( 'status' => 400 ) );
		}
		return new WP_REST_Response( self::format( $msg, $role ), 201 );
	}

	public static function mark_read( WP_REST_Request $req ) {
		$thread = self::resolve_thread( $req );
		if ( is_wp_error( $thread ) ) {
			return $thread;
		}
		XS_Message_Service::mark_read( (int) $thread->id, self::is_staff() ? 'staff' : 'customer' );
		return new WP_REST_Response( array( 'ok' => true ) );
	}

	public static function list_threads(): WP_REST_Response {
		$out = array();
		foreach ( XS_Message_Service::threads_for_admin() as $t ) {
			$u     = get_userdata( (int) $t->user_id );
			$out[] = array(
				'thread_id'  => (int) $t->id,
				'name'       => $u ? $u->display_name : __( '(đã xóa)', 'xs' ),
				'unread'     => (int) $t->staff_unread,
				'last_at'    => $t->last_message_at ? wp_date( 'H:i d/m', strtotime( $t->last_message_at . ' UTC' ) ) : '',
			);
		}
		return new WP_REST_Response( $out );
	}

	/** Phục vụ ảnh đính kèm sau khi kiểm tra quyền (chủ luồng hoặc nhân viên). */
	public static function get_file( WP_REST_Request $req ) {
		global $wpdb;
		$id = (int) $req->get_param( 'id' );
		$m  = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . XS_DB::table( 'messages' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
		if ( ! $m || ! $m->attachment_path ) {
			return new WP_Error( 'xs_missing', __( 'Không tìm thấy ảnh.', 'xs' ), array( 'status' => 404 ) );
		}
		$thread = XS_Message_Service::get_thread( (int) $m->thread_id );
		if ( ! $thread || ( ! self::is_staff() && (int) $thread->user_id !== get_current_user_id() ) ) {
			return new WP_Error( 'xs_forbidden', __( 'Bạn không có quyền xem ảnh này.', 'xs' ), array( 'status' => 403 ) );
		}
		$upload_dir = wp_upload_dir();
		$path       = trailingslashit( $upload_dir['basedir'] ) . 'xs-chat/' . $m->attachment_path;
		$real_base  = realpath( trailingslashit( $upload_dir['basedir'] ) . 'xs-chat' );
		$real_path  = realpath( $path );
		if ( ! $real_path || ! $real_base || 0 !== strpos( $real_path, $real_base ) || ! is_readable( $real_path ) ) {
			return new WP_Error( 'xs_missing', __( 'Không tìm thấy ảnh.', 'xs' ), array( 'status' => 404 ) );
		}
		header( 'Content-Type: ' . ( $m->attachment_mime ?: 'application/octet-stream' ) );
		header( 'Cache-Control: private, max-age=86400' );
		header( 'Content-Length: ' . (string) filesize( $real_path ) );
		readfile( $real_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
