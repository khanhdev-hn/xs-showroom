<?php
// File: xs-showroom/includes/services/class-xs-buyback-service.php
defined( 'ABSPATH' ) || exit;

/**
 * S10 — Thu mua xe cũ. Bảng xs_buyback_requests. KHÔNG định giá online; hệ thống chỉ quản lý
 * yêu cầu, ảnh, lịch hẹn kiểm tra (dùng chung engine lịch hẹn, loại kiem_tra_thu_mua) và trạng thái.
 * Ảnh lưu ngoài thư viện media công khai (uploads/xs-buyback/), phục vụ qua REST sau khi kiểm tra quyền.
 */
final class XS_Buyback_Service {

	public static function statuses(): array {
		return array(
			'new'       => __( 'Mới', 'xs' ),
			'scheduled' => __( 'Đã hẹn', 'xs' ),
			'inspected' => __( 'Đã kiểm tra', 'xs' ),
			'done'      => __( 'Hoàn tất', 'xs' ),
			'rejected'  => __( 'Từ chối', 'xs' ),
		);
	}

	public static function get( int $id ): ?object {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . XS_DB::table( 'buyback_requests' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
		return $row ?: null;
	}

	public static function get_owned( int $id, int $user_id ): ?object {
		$r = self::get( $id );
		return ( $r && (int) $r->user_id === $user_id ) ? $r : null;
	}

	public static function for_user( int $user_id ): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . XS_DB::table( 'buyback_requests' ) . ' WHERE user_id = %d ORDER BY id DESC', $user_id ) ); // phpcs:ignore WordPress.DB
		return $rows ?: array();
	}

	/** @return array{rows:array,total:int} */
	public static function query( string $status = '', int $page = 1, int $per_page = 20 ): array {
		global $wpdb;
		$t     = XS_DB::table( 'buyback_requests' );
		$where = '1=1';
		$args  = array();
		if ( '' !== $status && isset( self::statuses()[ $status ] ) ) {
			$where  = 'status = %s';
			$args[] = $status;
		}
		$total = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE {$where}", $args ) ) : $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" ) ); // phpcs:ignore WordPress.DB
		$args[] = $per_page;
		$args[] = ( $page - 1 ) * $per_page;
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d", $args ) ); // phpcs:ignore WordPress.DB
		return array( 'rows' => $rows ?: array(), 'total' => $total );
	}

	public static function count_new(): int {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . XS_DB::table( 'buyback_requests' ) . " WHERE status = 'new'" ); // phpcs:ignore WordPress.DB
	}

	public static function images( object $req ): array {
		$paths = json_decode( (string) $req->images, true );
		return is_array( $paths ) ? $paths : array();
	}

	/** Lưu 1 ảnh JPG/PNG/WebP tối đa 5MB, tối đa 6 ảnh mỗi yêu cầu. @return string|WP_Error tên file tương đối */
	private static function store_image( array $file ) {
		$allowed = array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp' );
		if ( ! empty( $file['error'] ) && UPLOAD_ERR_OK !== $file['error'] ) {
			return new WP_Error( 'upload', __( 'Tải ảnh lên thất bại.', 'xs' ) );
		}
		if ( (int) $file['size'] > 5 * MB_IN_BYTES ) {
			return new WP_Error( 'size', __( 'Mỗi ảnh tối đa 5MB.', 'xs' ) );
		}
		$mime = function_exists( 'finfo_open' ) ? ( static function () use ( $file ) {
			$f = finfo_open( FILEINFO_MIME_TYPE );
			$m = finfo_file( $f, $file['tmp_name'] );
			finfo_close( $f );
			return $m;
		} )() : ( wp_check_filetype( $file['name'] )['type'] ?? '' );
		if ( ! isset( $allowed[ $mime ] ) ) {
			return new WP_Error( 'type', __( 'Chỉ chấp nhận ảnh JPG, PNG hoặc WebP.', 'xs' ) );
		}
		$upload_dir = wp_upload_dir();
		$dir        = trailingslashit( $upload_dir['basedir'] ) . 'xs-buyback/' . gmdate( 'Ym' );
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		$root = trailingslashit( $upload_dir['basedir'] ) . 'xs-buyback';
		if ( ! file_exists( $root . '/.htaccess' ) ) {
			file_put_contents( $root . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			file_put_contents( $root . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		$name = gmdate( 'Ym' ) . '/' . wp_generate_password( 20, false ) . '.' . $allowed[ $mime ];
		$dest = trailingslashit( $upload_dir['basedir'] ) . 'xs-buyback/' . $name;
		if ( ! @move_uploaded_file( $file['tmp_name'], $dest ) && ! @rename( $file['tmp_name'], $dest ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return new WP_Error( 'move', __( 'Không thể lưu ảnh.', 'xs' ) );
		}
		return $name;
	}

	/** $files: mảng $_FILES['images'] dạng nhiều file (name/tmp_name/error/size là mảng). @return int|WP_Error */
	public static function create( array $d, array $files = array() ) {
		$name  = mb_substr( sanitize_text_field( (string) ( $d['name'] ?? '' ) ), 0, 100 );
		$phone = XS_Helpers::normalize_phone( (string) ( $d['phone'] ?? '' ) );
		$brand = mb_substr( sanitize_text_field( (string) ( $d['brand'] ?? '' ) ), 0, 100 );
		$model = mb_substr( sanitize_text_field( (string) ( $d['model'] ?? '' ) ), 0, 100 );
		$plate = mb_substr( sanitize_text_field( (string) ( $d['plate'] ?? '' ) ), 0, 20 );
		$year  = ! empty( $d['year'] ) ? absint( $d['year'] ) : null;
		$km    = isset( $d['km'] ) && '' !== $d['km'] ? absint( $d['km'] ) : null;
		$cond  = mb_substr( sanitize_textarea_field( (string) ( $d['condition_note'] ?? '' ) ), 0, 1000 );

		if ( mb_strlen( $name ) < 2 ) {
			return new WP_Error( 'name', __( 'Vui lòng nhập họ và tên.', 'xs' ) );
		}
		if ( '' === $phone ) {
			return new WP_Error( 'phone', __( 'Số điện thoại không hợp lệ.', 'xs' ) );
		}
		if ( '' === $brand ) {
			return new WP_Error( 'brand', __( 'Vui lòng nhập hãng xe.', 'xs' ) );
		}

		$paths = array();
		if ( ! empty( $files['name'] ) && is_array( $files['name'] ) ) {
			$count = min( count( $files['name'] ), 6 );
			for ( $i = 0; $i < $count; $i++ ) {
				if ( UPLOAD_ERR_NO_FILE === (int) $files['error'][ $i ] ) {
					continue;
				}
				$one = array( 'name' => $files['name'][ $i ], 'tmp_name' => $files['tmp_name'][ $i ], 'error' => $files['error'][ $i ], 'size' => $files['size'][ $i ] );
				$saved = self::store_image( $one );
				if ( is_wp_error( $saved ) ) {
					return $saved;
				}
				$paths[] = $saved;
			}
		}

		global $wpdb;
		$now = gmdate( 'Y-m-d H:i:s' );
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			XS_DB::table( 'buyback_requests' ),
			array(
				'user_id'        => get_current_user_id() ?: null,
				'brand'          => $brand,
				'model'          => $model,
				'year'           => $year,
				'km'             => $km,
				'plate'          => $plate,
				'condition_note' => $cond,
				'images'         => wp_json_encode( $paths ),
				'name'           => $name,
				'phone'          => $phone,
				'note'           => mb_substr( sanitize_textarea_field( (string) ( $d['note'] ?? '' ) ), 0, 500 ),
				'status'         => 'new',
				'created_at'     => $now,
				'updated_at'     => $now,
			)
		);
		$id = (int) $wpdb->insert_id;

		$rows = array( __( 'Họ tên', 'xs' ) => $name, __( 'Điện thoại', 'xs' ) => $phone, __( 'Xe', 'xs' ) => trim( "$brand $model" ), __( 'Năm', 'xs' ) => $year ?: '', __( 'Số km', 'xs' ) => $km ? XS_Helpers::number( $km ) : '' );
		XS_Mailer::send( XS_Mailer::shop_email(), __( 'Yêu cầu thu mua xe cũ mới', 'xs' ), __( 'Yêu cầu thu mua mới', 'xs' ), XS_Mailer::rows( $rows ) . XS_Mailer::button( admin_url( 'admin.php?page=xs-buyback' ), __( 'Mở quản lý thu mua', 'xs' ) ) );
		return $id;
	}

	public static function attach_appointment( int $id, int $appointment_id ): void {
		global $wpdb;
		$wpdb->update( XS_DB::table( 'buyback_requests' ), array( 'appointment_id' => $appointment_id, 'status' => 'scheduled', 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
	}

	public static function set_status( int $id, string $status ): bool {
		global $wpdb;
		if ( ! isset( self::statuses()[ $status ] ) || ! self::get( $id ) ) {
			return false;
		}
		$wpdb->update( XS_DB::table( 'buyback_requests' ), array( 'status' => $status, 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
		XS_Logger::log( 'buyback_status', 'buyback', $id, array( 'status' => $status ) );
		return true;
	}
}
