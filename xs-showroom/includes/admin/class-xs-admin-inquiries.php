<?php
// File: xs-showroom/includes/admin/class-xs-admin-inquiries.php
defined( 'ABSPATH' ) || exit;

/** Showroom → Yêu cầu tư vấn và phụ tùng: danh sách + đổi trạng thái. */
final class XS_Admin_Inquiries {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 10 );
		add_action( 'admin_post_xs_inquiry_action', array( __CLASS__, 'handle' ) );
	}

	public static function menu(): void {
		add_submenu_page( 'xs-showroom', __( 'Yêu cầu tư vấn', 'xs' ), __( 'Yêu cầu tư vấn', 'xs' ), XS_Capabilities::CAP, 'xs-inquiries', array( __CLASS__, 'render' ) );
	}

	public static function render(): void {
		if ( ! current_user_can( XS_Capabilities::CAP ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'xs' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ lọc hiển thị.
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page   = isset( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 1;
		$result = XS_Inquiry_Service::query( $status, $page );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Yêu cầu tư vấn và phụ tùng', 'xs' ); ?></h1>
			<h2 class="nav-tab-wrapper">
				<a class="nav-tab<?php echo '' === $status ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=xs-inquiries' ) ); ?>"><?php esc_html_e( 'Tất cả', 'xs' ); ?></a>
				<?php foreach ( XS_Inquiry_Service::statuses() as $key => $label ) : ?>
					<a class="nav-tab<?php echo $key === $status ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=xs-inquiries&status=' . $key ) ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</h2>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Thời gian', 'xs' ); ?></th><th><?php esc_html_e( 'Loại', 'xs' ); ?></th><th><?php esc_html_e( 'Họ tên', 'xs' ); ?></th><th><?php esc_html_e( 'Điện thoại', 'xs' ); ?></th><th><?php esc_html_e( 'Sản phẩm', 'xs' ); ?></th><th><?php esc_html_e( 'Lời nhắn', 'xs' ); ?></th><th><?php esc_html_e( 'Trạng thái', 'xs' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php if ( ! $result['rows'] ) : ?>
					<tr><td colspan="8"><?php esc_html_e( 'Không có yêu cầu nào.', 'xs' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $result['rows'] as $row ) : ?>
					<tr>
						<td><?php echo esc_html( wp_date( 'H:i d/m/Y', strtotime( $row->created_at . ' UTC' ) ) ); ?></td>
						<td><?php echo esc_html( XS_Inquiry_Service::types()[ $row->type ] ?? $row->type ); ?></td>
						<td><?php echo esc_html( $row->name ); ?></td>
						<td><a href="<?php echo esc_url( XS_Helpers::tel_url( $row->phone ), array( 'tel' ) ); ?>"><?php echo esc_html( $row->phone ); ?></a></td>
						<td><?php echo $row->product_id ? '<a href="' . esc_url( (string) get_edit_post_link( (int) $row->product_id ) ) . '">' . esc_html( get_the_title( (int) $row->product_id ) ) . '</a>' : '&mdash;'; ?></td>
						<td><?php echo esc_html( wp_trim_words( (string) $row->message, 15, '…' ) ); ?></td>
						<td><span class="xs-badge"><?php echo esc_html( XS_Inquiry_Service::statuses()[ $row->status ] ?? $row->status ); ?></span></td>
						<td class="xs-row-actions">
							<?php foreach ( XS_Inquiry_Service::statuses() as $key => $label ) : ?>
								<?php if ( $key !== $row->status ) : ?>
									<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin-post.php?action=xs_inquiry_action&id=' . (int) $row->id . '&status=' . $key . '&_wpnonce=' . wp_create_nonce( 'xs_inquiry_' . $row->id ) ) ); ?>"><?php echo esc_html( $label ); ?></a>
								<?php endif; ?>
							<?php endforeach; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function handle(): void {
		if ( ! current_user_can( XS_Capabilities::CAP ) ) {
			wp_die( esc_html__( 'Bạn không có quyền thực hiện thao tác này.', 'xs' ) );
		}
		$id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
		check_admin_referer( 'xs_inquiry_' . $id );
		XS_Inquiry_Service::set_status( $id, isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '' );
		wp_safe_redirect( wp_get_referer() ?: admin_url( 'admin.php?page=xs-inquiries' ) );
		exit;
	}
}
