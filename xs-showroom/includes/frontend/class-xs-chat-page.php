<?php
// File: xs-showroom/includes/frontend/class-xs-chat-page.php
defined( 'ABSPATH' ) || exit;

/** S11 (phần khách) — mục "Tin nhắn" trong tài khoản: khung chat, polling 5 giây, đính kèm ảnh. */
final class XS_Chat_Page {

	public static function init(): void {
		add_action( 'xs_account_render_tin-nhan', array( __CLASS__, 'render' ) );
	}

	public static function render(): void {
		$thread = XS_Message_Service::thread_for_user( get_current_user_id() );
		XS_Template::get( 'account/chat.php', array( 'thread_id' => $thread ? (int) $thread->id : 0 ) );
	}
}
