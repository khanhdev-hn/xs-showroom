<?php
// File: xs-showroom/includes/services/class-xs-inquiry-service.php
defined( 'ABSPATH' ) || exit;

/** Yêu cầu tư vấn (S6) và yêu cầu đặt phụ tùng (S9, giai đoạn 3) — bảng xs_inquiries. */
final class XS_Inquiry_Service {

	public const TYPE_CONSULT = 'tu_van';
	public const TYPE_PART    = 'phu_tung';

	public static function statuses(): array {
		return array(
			'new'       => __( 'Mới', 'xs' ),
			'contacted' => __( 'Đã liên hệ', 'xs' ),
			'done'      => __( 'Hoàn tất', 'xs' ),
		);
	}

	public static function types(): array {
		return array(
			self::TYPE_CONSULT => __( 'Tư vấn xe', 'xs' ),
			self::TYPE_PART    => __( 'Đặt phụ tùng', 'xs' ),
		);
	}

	/**
	 * Tạo yêu cầu. $d: type, product_id, user_id, name, phone, message (đã được kiểm tra ở lớp gọi; ở đây làm sạch lần nữa).
	 *
	 * @return int|WP_Error
	 */
	public static function create( array $d ) {
		global $wpdb;
		$type  = isset( self::types()[ $d['type'] ?? '' ] ) ? $d['type'] : self::TYPE_CONSULT;
		$name  = mb_substr( sanitize_text_field( (string) ( $d['name'] ?? '' ) ), 0, 100 );
		$phone = XS_Helpers::normalize_phone( (string) ( $d['phone'] ?? '' ) );
		$msg   = mb_substr( sanitize_textarea_field( (string) ( $d['message'] ?? '' ) ), 0, 1000 );
		$pid   = absint( $d['product_id'] ?? 0 );

		if ( mb_strlen( $name ) < 2 ) {
			return new WP_Error( 'name', __( 'Vui lòng nhập họ và tên.', 'xs' ) );
		}
		if ( '' === $phone ) {
			return new WP_Error( 'phone', __( 'Số điện thoại không hợp lệ. Ví dụ: 0901234567.', 'xs' ) );
		}
		if ( $pid && 'product' !== get_post_type( $pid ) ) {
			$pid = 0;
		}

		$now = gmdate( 'Y-m-d H:i:s' );
		$ok  = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			XS_DB::table( 'inquiries' ),
			array(
				'type'       => $type,
				'product_id' => $pid ?: null,
				'user_id'    => ! empty( $d['user_id'] ) ? absint( $d['user_id'] ) : null,
				'name'       => $name,
				'phone'      => $phone,
				'message'    => $msg,
				'status'     => 'new',
				'created_at' => $now,
				'updated_at' => $now,
			)
		);
		if ( ! $ok ) {
			return new WP_Error( 'db', __( 'Không thể gửi yêu cầu lúc này. Vui lòng thử lại.', 'xs' ) );
		}
		$id = (int) $wpdb->insert_id;
		self::email_shop( $id, $type, $name, $phone, $msg, $pid );
		return $id;
	}

	public static function get( int $id ): ?object {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . XS_DB::table( 'inquiries' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
		return $row ?: null;
	}

	/** @return array{rows:array,total:int} */
	public static function query( string $status = '', int $page = 1, int $per_page = 20 ): array {
		global $wpdb;
		$table = XS_DB::table( 'inquiries' );
		$where = '';
		$args  = array();
		if ( '' !== $status && isset( self::statuses()[ $status ] ) ) {
			$where  = 'WHERE status = %s';
			$args[] = $status;
		}
		$total = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} {$where}", $args ) ) : $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) ); // phpcs:ignore WordPress.DB
		$args[] = $per_page;
		$args[] = max( 0, ( $page - 1 ) * $per_page );
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} {$where} ORDER BY id DESC LIMIT %d OFFSET %d", $args ) ); // phpcs:ignore WordPress.DB
		return array( 'rows' => $rows ?: array(), 'total' => $total );
	}

	public static function count_new(): int {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . XS_DB::table( 'inquiries' ) . " WHERE status = 'new'" ); // phpcs:ignore WordPress.DB
	}

	public static function set_status( int $id, string $status ): bool {
		global $wpdb;
		if ( ! isset( self::statuses()[ $status ] ) || ! self::get( $id ) ) {
			return false;
		}
		$wpdb->update( XS_DB::table( 'inquiries' ), array( 'status' => $status, 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ), array( 'id' => $id ), array( '%s', '%s' ), array( '%d' ) ); // phpcs:ignore WordPress.DB
		XS_Logger::log( 'inquiry_status', 'inquiry', $id, array( 'status' => $status ) );
		return true;
	}

	private static function email_shop( int $id, string $type, string $name, string $phone, string $msg, int $pid ): void {
		$rows = array(
			__( 'Loại', 'xs' )        => self::types()[ $type ],
			__( 'Họ tên', 'xs' )      => $name,
			__( 'Điện thoại', 'xs' )  => $phone,
		);
		if ( $pid ) {
			$rows[ __( 'Sản phẩm', 'xs' ) ] = get_the_title( $pid );
		}
		if ( '' !== $msg ) {
			$rows[ __( 'Lời nhắn', 'xs' ) ] = $msg;
		}
		$body = XS_Mailer::p( __( 'Có một yêu cầu mới từ website.', 'xs' ) ) . XS_Mailer::rows( $rows ) . XS_Mailer::button( admin_url( 'admin.php?page=xs-inquiries' ), __( 'Mở danh sách yêu cầu', 'xs' ) );
		XS_Mailer::send( XS_Mailer::shop_email(), __( 'Yêu cầu tư vấn mới', 'xs' ), __( 'Yêu cầu mới', 'xs' ), $body );
	}
}
