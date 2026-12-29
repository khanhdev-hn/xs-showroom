<?php
// File: xs-showroom/includes/admin/class-xs-admin-menu.php
defined( 'ABSPATH' ) || exit;

/** Menu quản trị "Showroom": Tổng quan, Banner (CPT), Cài đặt. Các mục khác thêm ở giai đoạn 2–3. */
final class XS_Admin_Menu {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register' ), 9 );
	}

	public static function register(): void {
		add_menu_page( __( 'Showroom', 'xs' ), __( 'Showroom', 'xs' ), XS_Capabilities::CAP, 'xs-showroom', array( __CLASS__, 'render_overview' ), 'dashicons-store', 26 );
		add_submenu_page( 'xs-showroom', __( 'Tổng quan', 'xs' ), __( 'Tổng quan', 'xs' ), XS_Capabilities::CAP, 'xs-showroom', array( __CLASS__, 'render_overview' ) );
		add_submenu_page( 'xs-showroom', __( 'Cài đặt', 'xs' ), __( 'Cài đặt', 'xs' ), XS_Capabilities::CAP, 'xs-settings', array( 'XS_Admin_Settings', 'render' ) );
		add_action( 'admin_notices', array( __CLASS__, 'flash_notice' ) );
	}

	/** Hiển thị một lần thông báo lỗi được các trang admin-post đặt qua transient (vd: không thể khôi phục lịch đã hủy). */
	public static function flash_notice(): void {
		$key = 'xs_admin_notice_' . get_current_user_id();
		$msg = get_transient( $key );
		if ( $msg ) {
			delete_transient( $key );
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
		}
	}

	private static function count_vehicles( string $status ): int {
		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'tax_query'      => array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array( 'xe-may' ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		);
		if ( XS_Vehicle_Status::AVAILABLE === $status ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'OR',
				array( 'key' => '_xs_status', 'value' => $status ),
				array( 'key' => '_xs_status', 'compare' => 'NOT EXISTS' ),
			);
		} else {
			$args['meta_key']   = '_xs_status'; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['meta_value'] = $status; // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		return (int) ( new WP_Query( $args ) )->found_posts;
	}

	public static function render_overview(): void {
		if ( ! current_user_can( XS_Capabilities::CAP ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'xs' ) );
		}
		$counts    = count_users();
		$customers = (int) ( $counts['avail_roles']['customer'] ?? 0 );
		echo '<div class="wrap"><h1>' . esc_html__( 'Showroom — Tổng quan', 'xs' ) . '</h1>';
		echo '<table class="widefat striped" style="max-width:520px"><tbody>';
		foreach ( XS_Vehicle_Status::labels() as $status => $label ) {
			printf( '<tr><td>%s</td><td><strong>%d</strong></td></tr>', esc_html( sprintf( /* translators: %s: trạng thái xe */ __( 'Xe: %s', 'xs' ), $label ) ), self::count_vehicles( $status ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		printf( '<tr><td>%s</td><td><strong>%d</strong></td></tr>', esc_html__( 'Khách hàng có tài khoản', 'xs' ), $customers ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '</tbody></table>';

		$appt_today = XS_Appointment_Service::query( array( 'from' => current_datetime()->format( 'Y-m-d' ), 'to' => current_datetime()->format( 'Y-m-d' ), 'per_page' => 100 ) )['total'];
		$deposits_awaiting = count( wc_get_orders( array( 'status' => XS_Deposit_Service::AWAITING_STATUSES, 'limit' => -1, 'return' => 'ids', 'meta_query' => array( array( 'key' => '_xs_is_deposit', 'value' => '1' ) ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$new_inquiries = XS_Inquiry_Service::count_new();
		$unread        = XS_Message_Service::total_staff_unread();
		$new_buyback   = XS_Buyback_Service::count_new();

		echo '<h2 style="margin-top:24px">' . esc_html__( 'Cần xử lý', 'xs' ) . '</h2>';
		echo '<table class="widefat striped" style="max-width:520px"><tbody>';
		printf( '<tr><td><a href="%s">%s</a></td><td><strong>%d</strong></td></tr>', esc_url( admin_url( 'admin.php?page=xs-deposits&tab=active' ) ), esc_html__( 'Đơn cọc chờ xử lý', 'xs' ), (int) $deposits_awaiting ); // phpcs:ignore WordPress.Security.EscapeOutput
		printf( '<tr><td><a href="%s">%s</a></td><td><strong>%d</strong></td></tr>', esc_url( admin_url( 'admin.php?page=xs-appointments' ) ), esc_html__( 'Lịch hẹn hôm nay', 'xs' ), (int) $appt_today ); // phpcs:ignore WordPress.Security.EscapeOutput
		printf( '<tr><td><a href="%s">%s</a></td><td><strong>%d</strong></td></tr>', esc_url( admin_url( 'admin.php?page=xs-inquiries&status=new' ) ), esc_html__( 'Yêu cầu tư vấn mới', 'xs' ), (int) $new_inquiries ); // phpcs:ignore WordPress.Security.EscapeOutput
		printf( '<tr><td><a href="%s">%s</a></td><td><strong>%d</strong></td></tr>', esc_url( admin_url( 'admin.php?page=xs-messages' ) ), esc_html__( 'Tin nhắn chưa đọc', 'xs' ), (int) $unread ); // phpcs:ignore WordPress.Security.EscapeOutput
		printf( '<tr><td><a href="%s">%s</a></td><td><strong>%d</strong></td></tr>', esc_url( admin_url( 'admin.php?page=xs-buyback&status=new' ) ), esc_html__( 'Yêu cầu thu mua mới', 'xs' ), (int) $new_buyback ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '</tbody></table>';

		echo '<p style="margin-top:16px">';
		printf( '<a class="button button-primary" href="%s">%s</a> ', esc_url( admin_url( 'post-new.php?post_type=product' ) ), esc_html__( 'Thêm xe / phụ tùng', 'xs' ) );
		printf( '<a class="button" href="%s">%s</a> ', esc_url( admin_url( 'edit.php?post_type=product&product_cat=xe-may' ) ), esc_html__( 'Danh sách xe máy', 'xs' ) );
		printf( '<a class="button" href="%s">%s</a>', esc_url( admin_url( 'edit.php?post_type=xs_banner' ) ), esc_html__( 'Banner trang chủ', 'xs' ) );
		echo '</p></div>';
	}
}
