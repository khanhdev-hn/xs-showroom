<?php
// File: xs-showroom/includes/admin/class-xs-admin-customer-vehicles.php
defined( 'ABSPATH' ) || exit;

/** Showroom → Xe của khách: danh sách chỉ đọc (tìm theo biển số/hãng/dòng), xem lịch sử bảo dưỡng. */
final class XS_Admin_Customer_Vehicles {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 10 );
	}

	public static function menu(): void {
		add_submenu_page( 'xs-showroom', __( 'Xe của khách', 'xs' ), __( 'Xe của khách', 'xs' ), XS_Capabilities::CAP, 'xs-customer-vehicles', array( __CLASS__, 'render' ) );
	}

	public static function render(): void {
		if ( ! current_user_can( XS_Capabilities::CAP ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'xs' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ tìm kiếm hiển thị.
		$q      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$result = XS_Customer_Vehicle_Service::search_admin( $q );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Xe của khách', 'xs' ); ?></h1>
			<form method="get"><input type="hidden" name="page" value="xs-customer-vehicles" /><p class="search-box"><input type="search" name="s" value="<?php echo esc_attr( $q ); ?>" placeholder="<?php esc_attr_e( 'Tìm biển số, hãng, dòng xe…', 'xs' ); ?>" /><button class="button"><?php esc_html_e( 'Tìm', 'xs' ); ?></button></p></form>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Biển số', 'xs' ); ?></th><th><?php esc_html_e( 'Hãng / dòng', 'xs' ); ?></th><th><?php esc_html_e( 'Năm', 'xs' ); ?></th><th><?php esc_html_e( 'Chủ xe', 'xs' ); ?></th><th><?php esc_html_e( 'Lịch sử', 'xs' ); ?></th></tr></thead>
				<tbody>
				<?php if ( ! $result['rows'] ) : ?>
					<tr><td colspan="5"><?php esc_html_e( 'Không tìm thấy xe nào.', 'xs' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $result['rows'] as $v ) : ?>
					<?php $u = get_userdata( (int) $v->user_id ); ?>
					<tr>
						<td><?php echo esc_html( $v->plate ); ?></td>
						<td><?php echo esc_html( trim( $v->brand . ' ' . $v->model ) ); ?></td>
						<td><?php echo esc_html( $v->year ? (string) $v->year : '—' ); ?></td>
						<td><?php echo esc_html( $u ? $u->display_name : '—' ); ?></td>
						<td><?php echo esc_html( (string) count( XS_Service_History_Service::for_vehicle( (int) $v->id, (int) $v->user_id ) ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
