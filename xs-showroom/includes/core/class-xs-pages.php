<?php
// File: xs-showroom/includes/core/class-xs-pages.php
defined( 'ABSPATH' ) || exit;

/**
 * Các trang do plugin tự tạo khi kích hoạt. ID lưu trong option `xs_pages` (khóa => ID).
 * Trang của giai đoạn sau có nội dung tạm (meta _xs_placeholder); giai đoạn sau sẽ thay bằng shortcode thật.
 */
final class XS_Pages {

	private const OPTION = 'xs_pages';

	/** Giai đoạn đã hoàn thiện: trang có phase <= giá trị này dùng nội dung thật, còn lại dùng nội dung tạm. */
	private const IMPLEMENTED_PHASE = 3;

	private static array $cache = array();

	/** Danh sách trang: khóa => [tiêu đề, slug, nội dung, placeholder (giai đoạn sẽ hoàn thiện)]. */
	private static function definitions(): array {
		$soon = static function ( int $phase ): string {
			/* translators: %d: số giai đoạn */
			return '<p>' . sprintf( 'Nội dung trang này đang được hoàn thiện (giai đoạn %d).', $phase ) . '</p>';
		};
		return array(
			'home'         => array( 'Trang chủ', 'trang-chu', '', 0 ),
			'xe-may'       => array( 'Xe máy', 'xe-may', '[xs_vehicle_catalog]', 0 ),
			'phu-tung'     => array( 'Phụ tùng', 'phu-tung', '[xs_part_catalog]', 3 ),
			'bao-duong'    => array( 'Bảo dưỡng', 'bao-duong', '[xs_book_service]', 3 ),
			'thu-mua-xe'   => array( 'Thu mua xe', 'thu-mua-xe', '[xs_buyback]', 3 ),
			'uu-dai'       => array( 'Ưu đãi', 'uu-dai', '[xs_promotions]', 3 ),
			'blog'         => array( 'Blog', 'blog', '', 0 ),
			'lien-he'      => array( 'Liên hệ', 'lien-he', '[xs_contact]', 2 ),
			'dat-lich-xem-xe' => array( 'Đặt lịch xem xe', 'dat-lich-xem-xe', '[xs_book_viewing]', 2 ),
			'dat-coc'      => array( 'Đặt cọc', 'dat-coc', '[xs_deposit]', 2 ),
			'tai-khoan'    => array( 'Tài khoản', 'tai-khoan', '[woocommerce_my_account]', 0 ),
			'dang-nhap'    => array( 'Đăng nhập', 'dang-nhap', '[xs_login_form]', 0 ),
			'dang-ky'      => array( 'Đăng ký', 'dang-ky', '[xs_register_form]', 0 ),
			'dieu-khoan-dat-coc' => array(
				'Điều khoản đặt cọc',
				'dieu-khoan-dat-coc',
				"<p><em>Văn bản mẫu tạm thời — cửa hàng sẽ thay bằng bản chính thức.</em></p>\n<ol><li>Khách đặt cọc theo tỷ lệ phần trăm giá xe được hiển thị tại trang xác nhận đặt cọc.</li><li>Xe được giữ cho khách trong thời hạn thanh toán cọc; quá hạn đơn cọc chưa thanh toán sẽ tự hủy.</li><li>Việc hủy hoặc hoàn cọc do cửa hàng xử lý trực tiếp với khách theo thỏa thuận.</li><li>Việc mua bán được hoàn tất tại showroom.</li></ol>",
				0,
			),
			'chinh-sach-bao-mat' => array(
				'Chính sách bảo mật',
				'chinh-sach-bao-mat',
				"<p><em>Văn bản mẫu tạm thời — cửa hàng sẽ thay bằng bản chính thức.</em></p>\n<p>Chúng tôi thu thập họ tên, số điện thoại, địa chỉ và nội dung trao đổi của khách để tư vấn, đặt lịch và đặt cọc. Thông tin chỉ được khách hàng và nhân viên có thẩm quyền của cửa hàng truy cập, không bán hoặc chia sẻ cho bên thứ ba ngoài mục đích phục vụ giao dịch.</p>",
				0,
			),
			'chinh-sach-bao-duong-thu-mua' => array(
				'Chính sách bảo dưỡng và thu mua',
				'chinh-sach-bao-duong-thu-mua',
				"<p><em>Văn bản mẫu tạm thời — cửa hàng sẽ thay bằng bản chính thức.</em></p>\n<ul><li>Bảo dưỡng: khách mang xe đến showroom theo lịch hẹn; cửa hàng không cung cấp dịch vụ đón xe hoặc sửa chữa tại nhà.</li><li>Thu mua: cửa hàng không định giá online; khách cần mang xe đến showroom để kiểm tra trước khi báo giá.</li></ul>",
				0,
			),
		);
	}

	public static function install(): void {
		$map = get_option( self::OPTION, array() );
		$map = is_array( $map ) ? $map : array();

		foreach ( self::definitions() as $key => $def ) {
			list( $title, $slug, $content, $phase ) = $def;
			if ( $phase > self::IMPLEMENTED_PHASE ) {
				$content = '<p>' . sprintf( 'Nội dung trang này đang được hoàn thiện (giai đoạn %d).', $phase ) . '</p>';
			}
			$id = isset( $map[ $key ] ) ? (int) $map[ $key ] : 0;

			if ( $id && get_post( $id ) && 'trash' !== get_post_status( $id ) ) {
				self::maybe_replace_placeholder( $id, $content, $phase );
				continue;
			}
			$id = 0;

			// Tái sử dụng trang WooCommerce "My account" để không tạo trang trùng lặp.
			if ( 'tai-khoan' === $key ) {
				$wc_id = (int) get_option( 'woocommerce_myaccount_page_id', 0 );
				if ( $wc_id && get_post( $wc_id ) && 'trash' !== get_post_status( $wc_id ) ) {
					wp_update_post(
						array(
							'ID'           => $wc_id,
							'post_title'   => $title,
							'post_name'    => $slug,
							'post_content' => $content,
						)
					);
					$id = $wc_id;
				}
			}

			if ( ! $id ) {
				$existing = get_page_by_path( $slug, OBJECT, 'page' );
				if ( $existing && 'trash' !== $existing->post_status ) {
					$id = (int) $existing->ID;
					self::maybe_replace_placeholder( $id, $content, $phase );
				}
			}

			if ( ! $id ) {
				$id = (int) wp_insert_post(
					array(
						'post_type'    => 'page',
						'post_status'  => 'publish',
						'post_title'   => $title,
						'post_name'    => $slug,
						'post_content' => $content,
						'comment_status' => 'closed',
					)
				);
				if ( $id && $phase > 0 ) {
					update_post_meta( $id, '_xs_placeholder', $phase );
				}
			}
			$map[ $key ] = $id;
		}
		update_option( self::OPTION, $map );
		self::$cache = array();

		// Trang chủ tĩnh, trang blog, trang chính sách bảo mật, trang tài khoản của WooCommerce.
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $map['home'] );
		update_option( 'page_for_posts', $map['blog'] );
		update_option( 'wp_page_for_privacy_policy', $map['chinh-sach-bao-mat'] );
		update_option( 'woocommerce_myaccount_page_id', $map['tai-khoan'] );
		update_option( 'woocommerce_checkout_page_id', $map['dat-coc'] ); // Trang xác nhận + checkout đặt cọc.
	}

	/**
	 * Nếu trang còn là bản tạm (meta _xs_placeholder) và giai đoạn của nó đã hoàn thiện thì thay bằng nội dung thật.
	 * Trang mà chủ cửa hàng đã tự sửa (không còn meta) sẽ không bị đụng tới.
	 */
	private static function maybe_replace_placeholder( int $id, string $content, int $phase ): void {
		if ( $phase > 0 && $phase <= self::IMPLEMENTED_PHASE && get_post_meta( $id, '_xs_placeholder', true ) ) {
			wp_update_post( array( 'ID' => $id, 'post_content' => $content ) );
			delete_post_meta( $id, '_xs_placeholder' );
		}
	}

	public static function id( string $key ): int {
		if ( ! self::$cache ) {
			$map         = get_option( self::OPTION, array() );
			self::$cache = is_array( $map ) ? array_map( 'intval', $map ) : array();
		}
		return self::$cache[ $key ] ?? 0;
	}

	public static function url( string $key ): string {
		$id = self::id( $key );
		if ( $id ) {
			$link = get_permalink( $id );
			if ( $link ) {
				return $link;
			}
		}
		return home_url( '/' );
	}

	/** is_page() an toàn: is_page(0) sẽ trả về true cho mọi trang nên phải chặn ID rỗng. */
	public static function is( string $key ): bool {
		$id = self::id( $key );
		return $id > 0 && is_page( $id );
	}
}
