<?php
// File: xs-showroom/includes/services/class-xs-message-service.php
defined( 'ABSPATH' ) || exit;

/**
 * S11 — Tin nhắn riêng khách ↔ cửa hàng. Mỗi khách có đúng một luồng (xs_threads.user_id UNIQUE).
 * Ảnh đính kèm lưu ngoài thư viện media công khai (uploads/xs-chat/, .htaccess chặn duyệt thư mục)
 * và chỉ phục vụ qua REST sau khi kiểm tra quyền — tránh lộ ảnh riêng tư qua URL đoán được.
 */
final class XS_Message_Service {

	private const MAX_LEN = 2000;

	public static function thread_for_user( int $user_id, bool $create = true ): ?object {
		global $wpdb;
		$t   = XS_DB::table( 'threads' );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE user_id = %d", $user_id ) ); // phpcs:ignore WordPress.DB
		if ( $row || ! $create ) {
			return $row ?: null;
		}
		$now = gmdate( 'Y-m-d H:i:s' );
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$t} (user_id, created_at) VALUES (%d, %s)", $user_id, $now ) ); // phpcs:ignore WordPress.DB
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE user_id = %d", $user_id ) ); // phpcs:ignore WordPress.DB
	}

	public static function get_thread( int $id ): ?object {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . XS_DB::table( 'threads' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
		return $row ?: null;
	}

	/** Chỉ trả về luồng nếu thuộc về $user_id — chống IDOR. */
	public static function thread_owned_by( int $thread_id, int $user_id ): ?object {
		$t = self::get_thread( $thread_id );
		return ( $t && (int) $t->user_id === $user_id ) ? $t : null;
	}

	/** Tin nhắn sau cursor $after_id (dùng cho polling), tối đa 100 tin một lần. */
	public static function messages( int $thread_id, int $after_id = 0, int $limit = 100 ): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . XS_DB::table( 'messages' ) . ' WHERE thread_id = %d AND id > %d ORDER BY id ASC LIMIT %d', $thread_id, $after_id, $limit ) ); // phpcs:ignore WordPress.DB
		return $rows ?: array();
	}

	public static function attachment_url( object $message ): string {
		return $message->attachment_path ? rest_url( 'xs/v1/chat-file/' . (int) $message->id ) : '';
	}

	/**
	 * Gửi tin. $sender_role: 'customer' hoặc 'staff'. $attachment: mảng từ $_FILES['file'] hoặc null.
	 *
	 * @return object|WP_Error tin nhắn vừa tạo
	 */
	public static function send( int $thread_id, int $sender_id, string $role, string $body, ?array $attachment = null, ?int $product_id = null ) {
		global $wpdb;
		$body = trim( wp_strip_all_tags( $body ) );
		$body = mb_substr( $body, 0, self::MAX_LEN );
		$att  = null;
		if ( $attachment && ! empty( $attachment['tmp_name'] ) ) {
			$att = self::store_attachment( $attachment );
			if ( is_wp_error( $att ) ) {
				return $att;
			}
		}
		if ( '' === $body && ! $att ) {
			return new WP_Error( 'empty', __( 'Vui lòng nhập nội dung hoặc đính kèm ảnh.', 'xs' ) );
		}

		$rate_key = 'chat_' . $sender_id;
		if ( ! XS_Helpers::throttle( $rate_key, 20, MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'rate', __( 'Bạn gửi tin quá nhanh. Vui lòng thử lại sau ít giây.', 'xs' ) );
		}

		$now  = gmdate( 'Y-m-d H:i:s' );
		$data = array(
			'thread_id'   => $thread_id,
			'sender_id'   => $sender_id,
			'sender_role' => 'staff' === $role ? 'staff' : 'customer',
			'body'        => $body,
			'product_id'  => $product_id ?: null,
			'is_read'     => 0,
			'created_at'  => $now,
		);
		$formats = array( '%d', '%d', '%s', '%s', '%d', '%d', '%s' );
		if ( $att ) {
			$data['attachment_path'] = $att['path'];
			$data['attachment_mime'] = $att['mime'];
			$formats[]                = '%s';
			$formats[]                = '%s';
		}
		$wpdb->insert( XS_DB::table( 'messages' ), $data, $formats ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$mid = (int) $wpdb->insert_id;

		$unread_col = 'staff' === $data['sender_role'] ? 'customer_unread' : 'staff_unread';
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'UPDATE ' . XS_DB::table( 'threads' ) . " SET last_message_id = %d, last_message_at = %s, {$unread_col} = {$unread_col} + 1 WHERE id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$mid,
				$now,
				$thread_id
			)
		);

		$message = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . XS_DB::table( 'messages' ) . ' WHERE id = %d', $mid ) ); // phpcs:ignore WordPress.DB
		self::notify( $thread_id, $message );
		return $message;
	}

	/** Chỉ nhận JPG/PNG/WebP, tối đa 4MB, lưu ngoài thư viện media (không public). */
	private static function store_attachment( array $file ) {
		$allowed = array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp' );
		if ( ! empty( $file['error'] ) && UPLOAD_ERR_OK !== $file['error'] ) {
			return new WP_Error( 'upload', __( 'Tải ảnh lên thất bại.', 'xs' ) );
		}
		if ( (int) $file['size'] > 4 * MB_IN_BYTES ) {
			return new WP_Error( 'size', __( 'Ảnh vượt quá 4MB.', 'xs' ) );
		}
		$type = wp_check_filetype( $file['name'] );
		$real = function_exists( 'finfo_open' ) ? ( static function () use ( $file ) {
			$f = finfo_open( FILEINFO_MIME_TYPE );
			$m = finfo_file( $f, $file['tmp_name'] );
			finfo_close( $f );
			return $m;
		} )() : ( $type['type'] ?? '' );
		if ( ! isset( $allowed[ $real ] ) ) {
			return new WP_Error( 'type', __( 'Chỉ chấp nhận ảnh JPG, PNG hoặc WebP.', 'xs' ) );
		}

		$upload_dir = wp_upload_dir();
		$dir        = trailingslashit( $upload_dir['basedir'] ) . 'xs-chat';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
			file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		$name = gmdate( 'Ymd' ) . '/' . wp_generate_password( 20, false ) . '.' . $allowed[ $real ];
		wp_mkdir_p( $dir . '/' . gmdate( 'Ymd' ) );
		$dest = $dir . '/' . $name;
		if ( ! @move_uploaded_file( $file['tmp_name'], $dest ) && ! @rename( $file['tmp_name'], $dest ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return new WP_Error( 'move', __( 'Không thể lưu ảnh. Vui lòng thử lại.', 'xs' ) );
		}
		return array( 'path' => $name, 'mime' => $real );
	}

	public static function mark_read( int $thread_id, string $role ): void {
		global $wpdb;
		$col = 'staff' === $role ? 'staff_unread' : 'customer_unread';
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . XS_DB::table( 'threads' ) . " SET {$col} = 0 WHERE id = %d", $thread_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		$other = 'staff' === $role ? 'customer' : 'staff';
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . XS_DB::table( 'messages' ) . ' SET is_read = 1 WHERE thread_id = %d AND sender_role = %s', $thread_id, $other ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	public static function unread_for_customer( int $user_id ): int {
		$t = self::thread_for_user( $user_id, false );
		return $t ? (int) $t->customer_unread : 0;
	}

	public static function total_staff_unread(): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT SUM(staff_unread) FROM ' . XS_DB::table( 'threads' ) ); // phpcs:ignore WordPress.DB
	}

	/** Danh sách luồng cho hộp thư admin, mới nhất trước. */
	public static function threads_for_admin( int $limit = 50 ): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . XS_DB::table( 'threads' ) . ' ORDER BY COALESCE(last_message_at, created_at) DESC LIMIT %d', $limit ) ) ?: array(); // phpcs:ignore WordPress.DB
	}

	private static function notify( int $thread_id, object $message ): void {
		$thread = self::get_thread( $thread_id );
		if ( ! $thread ) {
			return;
		}
		if ( 'customer' === $message->sender_role ) {
			$u    = get_userdata( (int) $thread->user_id );
			$body = XS_Mailer::p( sprintf( /* translators: %s: tên khách */ __( 'Khách %s vừa gửi một tin nhắn mới.', 'xs' ), $u ? $u->display_name : '' ) )
				. XS_Mailer::p( $message->body ?: __( '(gửi kèm ảnh)', 'xs' ) )
				. XS_Mailer::button( admin_url( 'admin.php?page=xs-messages&thread=' . $thread_id ), __( 'Trả lời ngay', 'xs' ) );
			XS_Mailer::send( XS_Mailer::shop_email(), __( 'Tin nhắn mới từ khách hàng', 'xs' ), __( 'Tin nhắn mới', 'xs' ), $body );
		} else {
			$u = get_userdata( (int) $thread->user_id );
			if ( $u ) {
				$body = XS_Mailer::p( __( 'Cửa hàng vừa trả lời tin nhắn của bạn.', 'xs' ) )
					. XS_Mailer::p( $message->body ?: __( '(gửi kèm ảnh)', 'xs' ) )
					. XS_Mailer::button( wc_get_account_endpoint_url( 'tin-nhan' ), __( 'Xem tin nhắn', 'xs' ) );
				XS_Mailer::send( (string) $u->user_email, __( 'Cửa hàng vừa trả lời', 'xs' ), __( 'Cửa hàng vừa trả lời', 'xs' ), $body );
			}
		}
	}
}
