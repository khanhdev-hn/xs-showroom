<?php
// File: xs-showroom/includes/frontend/class-xs-schema.php
defined( 'ABSPATH' ) || exit;

/**
 * JSON-LD: Product (trang chi tiết xe), MotorcycleDealer/LocalBusiness (trang chủ), BreadcrumbList.
 * Tắt structured data Product mặc định của WooCommerce để tránh trùng lặp.
 * Nếu dùng Rank Math/Yoast: kiểm tra bằng Rich Results Test và tắt schema Product của plugin SEO trên sản phẩm.
 */
final class XS_Schema {

	public static function init(): void {
		add_action( 'wp_head', array( __CLASS__, 'output' ), 30 );
		add_filter( 'woocommerce_structured_data_product', '__return_empty_array', 99 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
	}

	/** Không lập chỉ mục các trang khu vực riêng tư/động (tài khoản, đặt cọc, đặt lịch, thu mua, checkout). */
	public static function robots( array $robots ): array {
		$private = function_exists( 'is_account_page' ) && is_account_page();
		$private = $private || XS_Pages::is( 'dat-coc' ) || XS_Pages::is( 'dat-lich-xem-xe' ) || is_checkout() || is_cart();
		if ( $private ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}

	private static function print_json( array $data ): void {
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public static function output(): void {
		if ( is_singular( 'product' ) && XS_Vehicle::is_vehicle( (int) get_queried_object_id() ) ) {
			self::print_json( self::vehicle( (int) get_queried_object_id() ) );
		}
		if ( is_singular( 'product' ) && XS_Vehicle::is_part( (int) get_queried_object_id() ) ) {
			self::print_json( self::part( (int) get_queried_object_id() ) );
		}
		if ( is_front_page() ) {
			self::print_json( self::local_business() );
		}
		$items = XS_Breadcrumbs::items();
		if ( count( $items ) > 1 ) {
			$list = array();
			foreach ( $items as $i => $item ) {
				$el = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $item[0] );
				if ( '' !== $item[1] ) {
					$el['item'] = $item[1];
				}
				$list[] = $el;
			}
			self::print_json( array( '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list ) );
		}
	}

	private static function vehicle( int $id ): array {
		$product = wc_get_product( $id );
		$status  = XS_Vehicle::status( $id );
		$avail   = array(
			XS_Vehicle_Status::AVAILABLE => 'https://schema.org/InStock',
			XS_Vehicle_Status::DEPOSITED => 'https://schema.org/OutOfStock',
			XS_Vehicle_Status::SOLD      => 'https://schema.org/SoldOut',
		);
		$images = array();
		if ( $product ) {
			foreach ( array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) as $img_id ) {
				$url = wp_get_attachment_image_url( (int) $img_id, 'large' );
				if ( $url ) {
					$images[] = $url;
				}
			}
		}
		$bt   = XS_Vehicle::brand_terms( $id );
		$data = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Product',
			'name'        => get_the_title( $id ),
			'url'         => get_permalink( $id ),
			'description' => wp_html_excerpt( wp_strip_all_tags( (string) get_post_field( 'post_content', $id ) ), 300, '…' ),
			'itemCondition' => XS_Vehicle::is_used( $id ) ? 'https://schema.org/UsedCondition' : 'https://schema.org/NewCondition',
			'offers'      => array(
				'@type'         => 'Offer',
				'price'         => (string) (int) XS_Vehicle::price( $id ),
				'priceCurrency' => 'VND',
				'availability'  => $avail[ $status ],
				'url'           => get_permalink( $id ),
				'seller'        => array( '@type' => 'Organization', 'name' => (string) XS_Settings::get( 'shop_name' ) ),
			),
		);
		if ( $images ) {
			$data['image'] = $images;
		}
		if ( $bt['brand'] ) {
			$data['brand'] = array( '@type' => 'Brand', 'name' => $bt['brand']->name );
		}
		if ( $bt['model'] ) {
			$data['model'] = $bt['model']->name;
		}
		$props = array();
		foreach ( array( '_xs_year' => 'Năm sản xuất', '_xs_km' => 'Số km đã đi', '_xs_engine_cc' => 'Dung tích (cc)' ) as $key => $label ) {
			$val = XS_Vehicle::meta_int( $id, $key );
			if ( $val > 0 || ( '_xs_km' === $key && XS_Vehicle::is_used( $id ) ) ) {
				$props[] = array( '@type' => 'PropertyValue', 'name' => $label, 'value' => $val );
			}
		}
		if ( $props ) {
			$data['additionalProperty'] = $props;
		}
		if ( $product && $product->get_review_count() > 0 ) {
			$data['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => (string) $product->get_average_rating(),
				'reviewCount' => (int) $product->get_review_count(),
			);
		}
		return $data;
	}

	private static function part( int $id ): array {
		$product = wc_get_product( $id );
		$data    = array(
			'@context' => 'https://schema.org',
			'@type'    => 'Product',
			'name'     => get_the_title( $id ),
			'url'      => get_permalink( $id ),
			'offers'   => array(
				'@type'         => 'Offer',
				'price'         => (string) (int) ( $product ? $product->get_price() : 0 ),
				'priceCurrency' => 'VND',
				'availability'  => ( $product && $product->is_in_stock() ) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
				'url'           => get_permalink( $id ),
			),
		);
		$image = get_the_post_thumbnail_url( $id, 'large' );
		if ( $image ) {
			$data['image'] = array( $image );
		}
		return $data;
	}

	private static function local_business(): array {
		$s    = XS_Settings::all();
		$data = array(
			'@context'  => 'https://schema.org',
			'@type'     => 'MotorcycleDealer',
			'name'      => $s['shop_name'],
			'url'       => home_url( '/' ),
			'address'   => array( '@type' => 'PostalAddress', 'streetAddress' => $s['address'], 'addressCountry' => 'VN' ),
		);
		if ( $s['phone'] ) {
			$data['telephone'] = $s['phone'];
		}
		$logo = get_theme_mod( 'custom_logo' );
		if ( $logo ) {
			$data['image'] = wp_get_attachment_image_url( (int) $logo, 'full' );
		}
		if ( $s['facebook_url'] ) {
			$data['sameAs'] = array( $s['facebook_url'] );
		}
		$maps = XS_Home::maps_url();
		if ( $maps ) {
			$data['hasMap'] = $maps;
		}
		return $data;
	}
}
