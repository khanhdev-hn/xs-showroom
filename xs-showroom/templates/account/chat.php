<?php
// File: xs-showroom/templates/account/chat.php
/** Khung chat của khách. Biến: int $thread_id. */
defined( 'ABSPATH' ) || exit;
?>
<div class="xs-chat" data-xs-chat data-thread="<?php echo esc_attr( (string) $thread_id ); ?>">
	<h2><?php esc_html_e( 'Tin nhắn với cửa hàng', 'xs' ); ?></h2>
	<div class="xs-chat__log" data-xs-chat-log aria-live="polite"></div>
	<form class="xs-chat__form" data-xs-chat-form>
		<label class="screen-reader-text" for="xs-chat-input"><?php esc_html_e( 'Nhập tin nhắn', 'xs' ); ?></label>
		<textarea id="xs-chat-input" name="body" rows="1" maxlength="2000" placeholder="<?php esc_attr_e( 'Nhập tin nhắn…', 'xs' ); ?>"></textarea>
		<label class="xs-chat__attach" title="<?php esc_attr_e( 'Đính kèm ảnh', 'xs' ); ?>">
			<?php echo XS_Helpers::icon( 'share', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<input type="file" name="file" accept="image/png,image/jpeg,image/webp" hidden />
		</label>
		<button type="submit" class="xs-btn xs-btn--primary"><?php esc_html_e( 'Gửi', 'xs' ); ?></button>
	</form>
	<p class="xs-hint" data-xs-chat-filename></p>
</div>
