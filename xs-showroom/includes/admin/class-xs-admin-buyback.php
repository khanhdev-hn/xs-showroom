<?php
// File: xs-showroom/includes/admin/class-xs-admin-buyback.php
defined( 'ABSPATH' ) || exit;

/** Showroom → Thu mua xe: danh sách yêu cầu, xem ảnh, đổi trạng thái. */
final class XS_Admin_Buyback {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 10 );
		add_action( 'admin_post_xs_buyback_action', array( __CLASS__, 'handle' ) );
	}

	public static function menu(): void {
		add_submenu_page( 'xs-showroom', __( 'Thu mua xe', 'xs' ), __( 'Thu mua xe', 'xs' ), XS_Capabilities::CAP, 'xs-buyback', array( __CLASS__, 'render' ) );
	}

	public static function render(): void {
		if ( ! current_user_can( XS_Capabilities::CAP ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'xs' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ lọc hiển thị.
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$result = XS_Buyback_Service::query( $status );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Thu mua xe cũ', 'xs' ); ?></h1>
			<h2 class="nav-tab-wrapper">
				<a class="nav-tab<?php echo '' === $status ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=xs-buyback' ) ); ?>"><?php esc_html_e( 'Tất cả', 'xs' ); ?></a>
				<?php foreach ( XS_Buyback_Service::statuses() as $key => $label ) : ?>
					<a class="nav-tab<?php echo $key === $status ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=xs-buyback&status=' . $key ) ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</h2>
			<?php if ( ! $result['rows'] ) : ?>
				<p><?php esc_html_e( 'Không có yêu cầu nào.', 'xs' ); ?></p>
			<?php endif; ?>
			<?php foreach ( $result['rows'] as $r ) : ?>
				<div class="xs-buyback-card">
					<div class="xs-buyback-card__main">
						<h3><?php echo esc_html( trim( $r->brand . ' ' . $r->model ) ); ?> <span class="xs-badge"><?php echo esc_html( XS_Buyback_Service::statuses()[ $r->status ] ?? $r->status ); ?></span></h3>
						<p><?php echo esc_html( sprintf( '%s · %s km · %s', $r->year ?: '—', $r->km ? XS_Helpers::number( (int) $r->km ) : '—', $r->plate ?: '—' ) ); ?></p>
						<p><?php echo esc_html( $r->name . ' — ' . $r->phone ); ?></p>
						<?php if ( $r->condition_note ) : ?><p class="xs-hint"><?php echo esc_html( $r->condition_note ); ?></p><?php endif; ?>
						<?php if ( $r->appointment_id ) : ?>
							<?php $appt = XS_Appointment_Service::get( (int) $r->appointment_id ); ?>
							<?php if ( $appt ) : ?><p><strong><?php esc_html_e( 'Lịch hẹn kiểm tra:', 'xs' ); ?></strong> <?php echo esc_html( XS_Appointment_Service::when_label( $appt ) ); ?> (<?php echo esc_html( XS_Schedule::statuses()[ $appt->status ] ?? '' ); ?>)</p><?php endif; ?>
						<?php endif; ?>
						<div class="xs-row-actions">
							<?php foreach ( XS_Buyback_Service::statuses() as $key => $label ) : ?>
								<?php if ( $key !== $r->status ) : ?>
									<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin-post.php?action=xs_buyback_action&id=' . (int) $r->id . '&status=' . $key . '&_wpnonce=' . wp_create_nonce( 'xs_buyback_' . $r->id ) ) ); ?>"><?php echo esc_html( $label ); ?></a>
								<?php endif; ?>
							<?php endforeach; ?>
						</div>
					</div>
					<?php $images = XS_Buyback_Service::images( $r ); ?>
					<?php if ( $images ) : ?>
						<div class="xs-buyback-card__photos">
							<?php foreach ( $images as $i => $img ) : ?>
								<a href="<?php echo esc_url( rest_url( 'xs/v1/buyback-file/' . (int) $r->id . '/' . $i ) ); ?>" target="_blank" rel="noopener"><img src="<?php echo esc_url( rest_url( 'xs/v1/buyback-file/' . (int) $r->id . '/' . $i ) ); ?>" alt="" /></a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	public static function handle(): void {
		if ( ! current_user_can( XS_Capabilities::CAP ) ) {
			wp_die( esc_html__( 'Bạn không có quyền thực hiện thao tác này.', 'xs' ) );
		}
		$id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
		check_admin_referer( 'xs_buyback_' . $id );
		XS_Buyback_Service::set_status( $id, isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '' );
		wp_safe_redirect( wp_get_referer() ?: admin_url( 'admin.php?page=xs-buyback' ) );
		exit;
	}
}
