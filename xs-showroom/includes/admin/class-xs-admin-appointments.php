<?php
// File: xs-showroom/includes/admin/class-xs-admin-appointments.php
defined( 'ABSPATH' ) || exit;

/** Showroom → Lịch hẹn: dạng danh sách và dạng lịch tuần, cho cả 3 loại (xem xe, bảo dưỡng, kiểm tra thu mua). */
final class XS_Admin_Appointments {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 10 );
		add_action( 'admin_post_xs_appt_action', array( __CLASS__, 'handle' ) );
	}

	public static function menu(): void {
		add_submenu_page( 'xs-showroom', __( 'Lịch hẹn', 'xs' ), __( 'Lịch hẹn', 'xs' ), XS_Capabilities::CAP, 'xs-appointments', array( __CLASS__, 'render' ) );
	}

	public static function render(): void {
		if ( ! current_user_can( XS_Capabilities::CAP ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'xs' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ lọc hiển thị.
		$view = isset( $_GET['view'] ) && 'week' === $_GET['view'] ? 'week' : 'list';
		echo '<div class="wrap"><h1>' . esc_html__( 'Lịch hẹn', 'xs' ) . '</h1>';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ đọc để hiển thị form.
		$add_history = isset( $_GET['add_history'] ) ? absint( wp_unslash( $_GET['add_history'] ) ) : 0;
		if ( $add_history ) {
			self::render_add_history( $add_history );
			echo '</div>';
			return;
		}
		echo '<h2 class="nav-tab-wrapper">';
		printf( '<a class="nav-tab%s" href="%s">%s</a>', 'list' === $view ? ' nav-tab-active' : '', esc_url( admin_url( 'admin.php?page=xs-appointments&view=list' ) ), esc_html__( 'Danh sách', 'xs' ) );
		printf( '<a class="nav-tab%s" href="%s">%s</a>', 'week' === $view ? ' nav-tab-active' : '', esc_url( admin_url( 'admin.php?page=xs-appointments&view=week' ) ), esc_html__( 'Lịch tuần', 'xs' ) );
		echo '</h2>';
		'week' === $view ? self::render_week() : self::render_list();
		echo '</div>';
	}

	private static function render_add_history( int $appt_id ): void {
		$appt = XS_Appointment_Service::get( $appt_id );
		if ( ! $appt || XS_Schedule::TYPE_SERVICE !== $appt->type ) {
			echo '<p>' . esc_html__( 'Không tìm thấy lịch hẹn bảo dưỡng này.', 'xs' ) . '</p>';
			return;
		}
		$vehicle = XS_Customer_Vehicle_Service::get( (int) $appt->vehicle_id );
		?>
		<h2><?php esc_html_e( 'Ghi lịch sử bảo dưỡng', 'xs' ); ?></h2>
		<p><?php echo esc_html( XS_Appointment_Service::when_label( $appt ) . ' — ' . XS_Appointment_Service::customer( $appt )['name'] ); ?></p>
		<?php if ( $vehicle ) : ?><p><strong><?php echo esc_html( XS_Customer_Vehicle_Service::label( $vehicle ) ); ?></strong></p><?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="xs_history_action" />
			<input type="hidden" name="appointment_id" value="<?php echo esc_attr( (string) $appt_id ); ?>" />
			<?php wp_nonce_field( 'xs_history_' . $appt_id ); ?>
			<table class="form-table" role="presentation"><tbody>
				<tr><th scope="row"><label for="xs_h_date"><?php esc_html_e( 'Ngày', 'xs' ); ?></label></th><td><input type="date" id="xs_h_date" name="service_date" value="<?php echo esc_attr( (string) $appt->appt_date ); ?>" required /></td></tr>
				<tr><th scope="row"><label for="xs_h_odo"><?php esc_html_e( 'Số km hiện tại', 'xs' ); ?></label></th><td><input type="number" id="xs_h_odo" name="odometer" min="0" class="small-text" /></td></tr>
				<tr><th scope="row"><label for="xs_h_work"><?php esc_html_e( 'Nội dung đã thực hiện', 'xs' ); ?></label></th><td><textarea id="xs_h_work" name="work_done" class="large-text" rows="4" required></textarea></td></tr>
				<tr><th scope="row"><label for="xs_h_cost"><?php esc_html_e( 'Chi phí (VND, không bắt buộc)', 'xs' ); ?></label></th><td><input type="number" id="xs_h_cost" name="cost" min="0" class="regular-text" /></td></tr>
				<tr><th scope="row"><label for="xs_h_note"><?php esc_html_e( 'Ghi chú', 'xs' ); ?></label></th><td><textarea id="xs_h_note" name="note" class="large-text" rows="2"></textarea></td></tr>
			</tbody></table>
			<?php submit_button( __( 'Lưu lịch sử bảo dưỡng', 'xs' ) ); ?>
		</form>
		<?php
	}

	private static function render_list(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- chỉ lọc hiển thị.
		$f = array(
			'type'   => isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '',
			'status' => isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '',
			'page'   => isset( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 1,
		);
		// phpcs:enable
		$result = XS_Appointment_Service::query( $f );
		?>
		<form method="get" class="xs-admin-filters">
			<input type="hidden" name="page" value="xs-appointments" />
			<select name="type"><option value=""><?php esc_html_e( 'Tất cả loại', 'xs' ); ?></option><?php foreach ( XS_Schedule::types() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f['type'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
			<select name="status"><option value=""><?php esc_html_e( 'Tất cả trạng thái', 'xs' ); ?></option><?php foreach ( XS_Schedule::statuses() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f['status'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
			<button type="submit" class="button"><?php esc_html_e( 'Lọc', 'xs' ); ?></button>
		</form>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Thời gian', 'xs' ); ?></th><th><?php esc_html_e( 'Loại', 'xs' ); ?></th><th><?php esc_html_e( 'Khách', 'xs' ); ?></th><th><?php esc_html_e( 'Nội dung', 'xs' ); ?></th><th><?php esc_html_e( 'Trạng thái', 'xs' ); ?></th><th><?php esc_html_e( 'Thao tác', 'xs' ); ?></th></tr></thead>
			<tbody>
			<?php if ( ! $result['rows'] ) : ?>
				<tr><td colspan="6"><?php esc_html_e( 'Không có lịch hẹn nào.', 'xs' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $result['rows'] as $a ) : ?>
				<?php $c = XS_Appointment_Service::customer( $a ); ?>
				<tr>
					<td><?php echo esc_html( XS_Appointment_Service::when_label( $a ) ); ?></td>
					<td><?php echo esc_html( XS_Schedule::types()[ $a->type ] ?? $a->type ); ?></td>
					<td><?php echo esc_html( $c['name'] ); ?><br /><small><?php echo esc_html( $c['phone'] ); ?></small></td>
					<td><?php echo esc_html( XS_Appointment_Service::target_label( $a ) ); ?></td>
					<td><span class="xs-badge is-<?php echo esc_attr( $a->status ); ?>"><?php echo esc_html( XS_Schedule::statuses()[ $a->status ] ?? $a->status ); ?></span></td>
					<td class="xs-row-actions"><?php self::row_actions( $a ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	private static function row_actions( object $a ): void {
		$mk = static function ( string $do ) use ( $a ) {
			return admin_url( 'admin-post.php?action=xs_appt_action&do=' . $do . '&id=' . (int) $a->id . '&_wpnonce=' . wp_create_nonce( 'xs_appt_' . $a->id ) );
		};
		if ( 'pending' === $a->status ) {
			printf( '<a class="button button-small button-primary" href="%s">%s</a> ', esc_url( $mk( 'confirmed' ) ), esc_html__( 'Xác nhận', 'xs' ) );
		}
		if ( in_array( $a->status, array( 'pending', 'confirmed' ), true ) ) {
			printf( '<a class="button button-small" href="%s">%s</a> ', esc_url( $mk( 'arrived' ) ), esc_html__( 'Đã đến', 'xs' ) );
			printf( '<a class="button button-small" href="%s" onclick="return confirm(\'%s\')">%s</a> ', esc_url( $mk( 'cancelled' ) ), esc_js( __( 'Hủy lịch hẹn này?', 'xs' ) ), esc_html__( 'Hủy', 'xs' ) );
		}
		if ( 'arrived' === $a->status ) {
			printf( '<a class="button button-small button-primary" href="%s">%s</a> ', esc_url( $mk( 'completed' ) ), esc_html__( 'Hoàn tất', 'xs' ) );
		}
		if ( XS_Schedule::TYPE_SERVICE === $a->type && 'completed' === $a->status ) {
			printf( '<a class="button button-small" href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=xs-appointments&add_history=' . (int) $a->id ) ), esc_html__( 'Ghi lịch sử bảo dưỡng', 'xs' ) );
		}
	}

	private static function render_week(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ điều hướng hiển thị.
		$offset = isset( $_GET['w'] ) ? (int) wp_unslash( $_GET['w'] ) : 0;
		$start  = current_datetime()->modify( 'monday this week' )->modify( $offset . ' weeks' );
		$end    = $start->modify( '+6 days' );
		$rows   = XS_Appointment_Service::between( $start->format( 'Y-m-d' ), $end->format( 'Y-m-d' ) );

		$by_day = array();
		foreach ( $rows as $a ) {
			$by_day[ (string) $a->appt_date ][] = $a;
		}
		?>
		<p>
			<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=xs-appointments&view=week&w=' . ( $offset - 1 ) ) ); ?>">&laquo; <?php esc_html_e( 'Tuần trước', 'xs' ); ?></a>
			<strong style="margin:0 10px"><?php echo esc_html( $start->format( 'd/m' ) . ' – ' . $end->format( 'd/m/Y' ) ); ?></strong>
			<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=xs-appointments&view=week&w=' . ( $offset + 1 ) ) ); ?>"><?php esc_html_e( 'Tuần sau', 'xs' ); ?> &raquo;</a>
		</p>
		<div class="xs-week">
			<?php for ( $i = 0; $i < 7; $i++ ) : ?>
				<?php $day = $start->modify( "+{$i} days" )->format( 'Y-m-d' ); ?>
				<div class="xs-week__day">
					<h3><?php echo esc_html( $start->modify( "+{$i} days" )->format( 'D d/m' ) ); ?></h3>
					<?php if ( empty( $by_day[ $day ] ) ) : ?>
						<p class="xs-hint"><?php esc_html_e( 'Không có lịch', 'xs' ); ?></p>
					<?php else : ?>
						<?php foreach ( $by_day[ $day ] as $a ) : ?>
							<div class="xs-week__item is-<?php echo esc_attr( $a->status ); ?>">
								<strong><?php echo esc_html( substr( (string) $a->slot_start, 0, 5 ) ); ?></strong> <?php echo esc_html( XS_Schedule::types()[ $a->type ] ?? '' ); ?>
								<br /><small><?php echo esc_html( XS_Appointment_Service::customer( $a )['name'] ); ?></small>
							</div>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>
			<?php endfor; ?>
		</div>
		<?php
	}

	public static function handle(): void {
		if ( ! current_user_can( XS_Capabilities::CAP ) ) {
			wp_die( esc_html__( 'Bạn không có quyền thực hiện thao tác này.', 'xs' ) );
		}
		$id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
		check_admin_referer( 'xs_appt_' . $id );
		$status = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$r      = XS_Appointment_Service::set_status( $id, $status );
		if ( is_wp_error( $r ) ) {
			set_transient( 'xs_admin_notice_' . get_current_user_id(), $r->get_error_message(), 30 );
		}
		wp_safe_redirect( wp_get_referer() ?: admin_url( 'admin.php?page=xs-appointments' ) );
		exit;
	}
}
