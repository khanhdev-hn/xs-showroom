<?php
// File: xs-showroom/includes/frontend/class-xs-promotions-page.php
defined( 'ABSPATH' ) || exit;

/** S13 — Trang /uu-dai/: banner riêng (vị trí "Trang Ưu đãi") + bài viết chuyên mục Khuyến mãi. */
final class XS_Promotions_Page {

	public static function init(): void {
		add_shortcode( 'xs_promotions', array( __CLASS__, 'render' ) );
	}

	public static function render(): string {
		$posts = get_posts(
			array(
				'post_type'      => 'post',
				'posts_per_page' => 20,
				'category_name'  => 'khuyen-mai',
				'ignore_sticky_posts' => true,
			)
		);
		return XS_Template::render(
			'promotions/list.php',
			array(
				'banners' => XS_Home::banners( 6, 'uu-dai' ),
				'posts'   => $posts,
			)
		);
	}
}
