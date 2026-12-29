<?php
// File: xs-showroom/includes/frontend/class-xs-favorites-page.php
defined( 'ABSPATH' ) || exit;

/** S12 — mục "Yêu thích" trong tài khoản (danh sách xe/phụ tùng đã lưu). */
final class XS_Favorites_Page {

	public static function init(): void {
		add_action( 'xs_account_render_yeu-thich', array( __CLASS__, 'render' ) );
	}

	public static function render(): void {
		$ids  = XS_Favorite_Service::ids_for_user( get_current_user_id() );
		$ids  = array_values( array_filter( $ids, static fn( $id ) => 'publish' === get_post_status( $id ) ) );
		XS_Template::get( 'account/favorites.php', array( 'ids' => $ids ) );
	}
}
