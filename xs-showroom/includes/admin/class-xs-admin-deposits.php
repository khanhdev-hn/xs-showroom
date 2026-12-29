<?php
// File: xs-showroom/includes/admin/class-xs-admin-deposits.php
defined( 'ABSPATH' ) || exit;

/** Showroom → Đặt cọc: danh sách đơn cọc và thao tác xác nhận/hủy/hoàn cọc/đánh dấu đã bán. */
final class XS_Admin_Deposits {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 10 );
		add_action( 'admin_post_xs_deposit_action', array( __CLASS__, 'handle' ) );
	}

	public static function menu(): void {
		add_submenu_page( 'xs-showroom', __( 'Đặt cọc', 'xs' ), __( 'Đặt cọc', 'xs' ), XS_Capabilities::CAP, 'xs-deposits', array( __CLASS__, 'render' ) );
	}

	private static function orders( string $status ): array {
		$args = array( 'limit' => 100, 'return' => 'objects', 'orderby' => 'date', 'order' => 'DESC', 'meta_query' => array( array( 'key' => '_xs_is_deposit', 'value' => '1' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( 'active' === $status ) {
			$args['status'] = XS_Deposit_Service::ACTIVE_STATUSES;
		} elseif ( '' !== $status ) {
			$args['status'] = array( $status );
		}
		return wc_get_orders( $args );
	}

	public static function render(): void {
		if ( ! current_user_can( XS_Capabilities::CAP ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'xs' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ lọc hiển thị.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'active';
		$tabs = array(
			'active'      => __( 'Đang xử lý', 'xs' ),
			'processing'  => __( 'Đã nhận cọc', 'xs' ),
			'completed'   => __( 'Đã bán', 'xs' ),
			'cancelled'   => __( 'Đã hủy', 'xs' ),
			'refunded'    => __( 'Đã hoàn cọc', 'xs' ),
		);
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'active';
		}
		$orders = self::orders( $tab );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Đặt cọc', 'xs' ); ?></h1>
			<h2 class="nav-tab-wrapper">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a class="nav-tab<?php echo $key === $tab ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=xs-deposits&tab=' . $key ) ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</h2>
			<?php if ( ! $orders ) : ?>
				<p><?php esc_html_e( 'Không có đơn nào trong mục này.', 'xs' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead><tr>
						<th><?php esc_html_e( 'Mã đơn', 'xs' ); ?></th>
						<th><?php esc_html_e( 'Xe', 'xs' ); ?></th>
						<th><?php esc_html_e( 'Khách', 'xs' ); ?></th>
						<th><?php esc_html_e( 'Tiền cọc', 'xs' ); ?></th>
						<th><?php esc_html_e( 'Trạng thái', 'xs' ); ?></th>
						<th><?php esc_html_e( 'Hạn thanh toán', 'xs' ); ?></th>
						<th><?php esc_html_e( 'Thao tác', 'xs' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $orders as $order ) : ?>
						<?php
						$vid    = XS_Deposit_Service::vehicle_id( $order );
						$expire = (int) $order->get_meta( '_xs_deposit_expires_at', true );
						$nonce  = wp_create_nonce( 'xs_deposit_' . $order->get_id() );
						?>
						<tr>
							<td>#<?php echo esc_html( $order->get_order_number() ); ?></td>
							<td><?php echo $vid ? '<a href="' . esc_url( get_edit_post_link( $vid ) ) . '">' . esc_html( get_the_title( $vid ) ) . '</a>' : '&mdash;'; ?></td>
							<td><?php echo esc_html( $order->get_billing_first_name() ); ?><br /><small><?php echo esc_html( $order->get_billing_phone() ); ?></small></td>
							<td><?php echo esc_html( XS_Helpers::price( (float) $order->get_meta( '_xs_deposit_amount', true ) ) ); ?></td>
							<td><?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></td>
							<td><?php echo $expire ? esc_html( wp_date( 'H:i d/m/Y', $expire ) ) : '&mdash;'; ?></td>
							<td class="xs-row-actions">
								<a class="button button-small" href="<?php echo esc_url( $order->get_edit_order_url() ); ?>"><?php esc_html_e( 'Xem đơn', 'xs' ); ?></a>
								<?php if ( in_array( $order->get_status(), XS_Deposit_Service::AWAITING_STATUSES, true ) ) : ?>
									<a class="button button-small button-primary" href="<?php echo esc_url( admin_url( 'admin-post.php?action=xs_deposit_action&do=confirm&order_id=' . $order->get_id() . '&_wpnonce=' . $nonce ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Xác nhận đã nhận đủ tiền cọc?', 'xs' ) ); ?>');"><?php esc_html_e( 'Xác nhận đã nhận cọc', 'xs' ); ?></a>
									<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin-post.php?action=xs_deposit_action&do=cancel&order_id=' . $order->get_id() . '&_wpnonce=' . $nonce ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Hủy đơn đặt cọc này?', 'xs' ) ); ?>');"><?php esc_html_e( 'Hủy', 'xs' ); ?></a>
								<?php elseif ( 'processing' === $order->get_status() ) : ?>
									<a class="button button-small button-primary" href="<?php echo esc_url( admin_url( 'admin-post.php?action=xs_deposit_action&do=sold&order_id=' . $order->get_id() . '&_wpnonce=' . $nonce ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Đánh dấu đã bán xe?', 'xs' ) ); ?>');"><?php esc_html_e( 'Đánh dấu đã bán', 'xs' ); ?></a>
									<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin-post.php?action=xs_deposit_action&do=refund&order_id=' . $order->get_id() . '&_wpnonce=' . $nonce ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Ghi nhận đã hoàn cọc? (Hệ thống không chuyển tiền, chỉ ghi trạng thái.)', 'xs' ) ); ?>');"><?php esc_html_e( 'Ghi nhận hoàn cọc', 'xs' ); ?></a>
									<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin-post.php?action=xs_deposit_action&do=cancel&order_id=' . $order->get_id() . '&_wpnonce=' . $nonce ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Hủy đơn đặt cọc này?', 'xs' ) ); ?>');"><?php esc_html_e( 'Hủy', 'xs' ); ?></a>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function handle(): void {
		if ( ! current_user_can( XS_Capabilities::CAP ) ) {
			wp_die( esc_html__( 'Bạn không có quyền thực hiện thao tác này.', 'xs' ) );
		}
		$order_id = isset( $_GET['order_id'] ) ? absint( wp_unslash( $_GET['order_id'] ) ) : 0;
		check_admin_referer( 'xs_deposit_' . $order_id );
		$do    = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$order = wc_get_order( $order_id );
		if ( $order && XS_Deposit_Service::is_deposit_order( $order ) ) {
			switch ( $do ) {
				case 'confirm':
					XS_Deposit_Service::staff_confirm( $order );
					break;
				case 'cancel':
					XS_Deposit_Service::cancel( $order, __( 'Chủ cửa hàng hủy đơn đặt cọc.', 'xs' ) );
					break;
				case 'sold':
					XS_Deposit_Service::mark_sold( $order );
					break;
				case 'refund':
					XS_Deposit_Service::mark_refunded( $order, __( 'Chủ cửa hàng ghi nhận đã hoàn cọc.', 'xs' ) );
					break;
			}
		}
		wp_safe_redirect( wp_get_referer() ?: admin_url( 'admin.php?page=xs-deposits' ) );
		exit;
	}
}
