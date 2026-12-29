<?php
// File: xs-showroom/includes/services/class-xs-home.php
defined( 'ABSPATH' ) || exit;

/** Nguồn dữ liệu cho các khối trang chủ (theme chỉ lo phần hiển thị). */
final class XS_Home {

	/** Banner do chủ cửa hàng quản lý (CPT xs_banner), xếp theo Thứ tự. */
	public static function banners( int $limit = 6, string $placement = 'home' ): array {
		$posts = get_posts(
			array(
				'post_type'      => 'xs_banner',
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
				'meta_query'     => 'home' === $placement // phpcs:ignore WordPress.DB.SlowDBQuery
					? array( 'relation' => 'OR', array( 'key' => '_xs_placement', 'value' => 'home' ), array( 'key' => '_xs_placement', 'compare' => 'NOT EXISTS' ) )
					: array( array( 'key' => '_xs_placement', 'value' => $placement ) ),
			)
		);
		$out = array();
		foreach ( $posts as $post ) {
			$image_id = (int) get_post_thumbnail_id( $post );
			if ( ! $image_id ) {
				continue;
			}
			$out[] = array(
				'id'       => (int) $post->ID,
				'image_id' => $image_id,
				'title'    => get_the_title( $post ),
				'subtitle' => (string) get_post_meta( $post->ID, '_xs_subtitle', true ),
				'link'     => (string) get_post_meta( $post->ID, '_xs_link', true ),
				'cta'      => (string) get_post_meta( $post->ID, '_xs_cta', true ),
			);
		}
		return $out;
	}

	/** Loại xe kèm số xe còn trong danh mục. @return WP_Term[] */
	public static function bike_types(): array {
		$terms = get_terms( array( 'taxonomy' => 'xs_bike_type', 'hide_empty' => true ) );
		return is_wp_error( $terms ) ? array() : $terms;
	}

	public static function brands(): array {
		$terms = get_terms( array( 'taxonomy' => 'xs_brand', 'hide_empty' => true, 'parent' => 0, 'pad_counts' => true ) );
		return is_wp_error( $terms ) ? array() : $terms;
	}

	/** Đánh giá được chủ cửa hàng chọn hiển thị (comment meta _xs_featured = 1). */
	public static function reviews( int $limit = 6 ): array {
		return get_comments(
			array(
				'type'       => 'review',
				'status'     => 'approve',
				'number'     => $limit,
				'meta_key'   => '_xs_featured', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}

	public static function posts( int $limit = 3, string $category = '' ): array {
		$args = array( 'post_type' => 'post', 'posts_per_page' => $limit, 'ignore_sticky_posts' => true, 'no_found_rows' => true );
		if ( $category ) {
			$args['category_name'] = $category;
		}
		return get_posts( $args );
	}

	/** Dịch vụ bảo dưỡng giới thiệu ở trang chủ (giai đoạn 3 sẽ lấy từ Cài đặt). */
	public static function services(): array {
		return apply_filters(
			'xs_home_services',
			array(
				__( 'Thay nhớt và bảo dưỡng định kỳ', 'xs' ),
				__( 'Kiểm tra phanh, lốp, hệ thống điện', 'xs' ),
				__( 'Vệ sinh kim phun, buồng đốt', 'xs' ),
				__( 'Sửa chữa và thay phụ tùng chính hãng', 'xs' ),
			)
		);
	}

	public static function maps_url(): string {
		$s = XS_Settings::all();
		if ( ! empty( $s['maps_url'] ) ) {
			return (string) $s['maps_url'];
		}
		return $s['address'] ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( (string) $s['address'] ) : '';
	}
}
