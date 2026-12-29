<?php
// File: xs-showroom/includes/admin/class-xs-admin-messages.php
defined( 'ABSPATH' ) || exit;

/** Showroom → Tin nhắn: hộp thư admin (danh sách luồng + khung chat dùng chung xs-chat.js). */
final class XS_Admin_Messages {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 10 );
	}

	public static function menu(): void {
		add_submenu_page( 'xs-showroom', __( 'Tin nhắn', 'xs' ), __( 'Tin nhắn', 'xs' ), XS_Capabilities::CAP, 'xs-messages', array( __CLASS__, 'render' ) );
	}

	public static function render(): void {
		if ( ! current_user_can( XS_Capabilities::CAP ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'xs' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ chọn luồng để xem.
		$active = isset( $_GET['thread'] ) ? absint( wp_unslash( $_GET['thread'] ) ) : 0;
		$threads = XS_Message_Service::threads_for_admin();
		if ( ! $active && $threads ) {
			$active = (int) $threads[0]->id;
		}
		wp_enqueue_style( 'xs-components', XS_PLUGIN_URL . 'assets/css/xs-components.css', array(), XS_VERSION );
		wp_enqueue_style( 'xs-admin', XS_PLUGIN_URL . 'assets/css/xs-admin.css', array( 'xs-components' ), XS_VERSION );
		wp_enqueue_script( 'xs-chat', XS_PLUGIN_URL . 'assets/js/xs-chat.js', array(), XS_VERSION, true );
		wp_localize_script(
			'xs-chat',
			'xsChat',
			array(
				'rest'  => esc_url_raw( rest_url( 'xs/v1/' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'i18n'  => array( 'error' => __( 'Không gửi được tin nhắn. Vui lòng thử lại.', 'xs' ) ),
			)
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Tin nhắn', 'xs' ); ?></h1>
			<div class="xs-admin-chat">
				<ul class="xs-admin-chat__threads">
					<?php if ( ! $threads ) : ?>
						<li class="xs-hint"><?php esc_html_e( 'Chưa có luồng tin nhắn nào.', 'xs' ); ?></li>
					<?php endif; ?>
					<?php foreach ( $threads as $t ) : ?>
						<?php $u = get_userdata( (int) $t->user_id ); ?>
						<li class="<?php echo (int) $t->id === $active ? 'is-active' : ''; ?>">
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=xs-messages&thread=' . (int) $t->id ) ); ?>">
								<?php echo esc_html( $u ? $u->display_name : __( '(đã xóa)', 'xs' ) ); ?>
								<?php if ( (int) $t->staff_unread > 0 ) : ?><span class="xs-badge-count"><?php echo esc_html( (string) $t->staff_unread ); ?></span><?php endif; ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
				<div class="xs-admin-chat__panel">
					<?php if ( $active ) : ?>
						<div data-xs-chat data-thread="<?php echo esc_attr( (string) $active ); ?>" class="xs-chat">
							<div class="xs-chat__log" data-xs-chat-log aria-live="polite"></div>
							<form class="xs-chat__form" data-xs-chat-form>
								<textarea name="body" rows="2" maxlength="2000" placeholder="<?php esc_attr_e( 'Trả lời khách…', 'xs' ); ?>"></textarea>
								<label class="xs-chat__attach"><?php echo XS_Helpers::icon( 'share', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><input type="file" name="file" accept="image/png,image/jpeg,image/webp" hidden /></label>
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Gửi', 'xs' ); ?></button>
							</form>
							<p class="xs-hint" data-xs-chat-filename></p>
						</div>
					<?php else : ?>
						<p class="xs-hint"><?php esc_html_e( 'Chọn một luồng để xem tin nhắn.', 'xs' ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}
}
