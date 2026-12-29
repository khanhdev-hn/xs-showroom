<?php
// File: xs-showroom/includes/cli/class-xs-seeder.php
defined( 'ABSPATH' ) || exit;

/**
 * Tạo dữ liệu mẫu để thử nghiệm. Mọi đối tượng tạo ra đều có meta _xs_seed = 1 (hoặc user meta xs_seed)
 * để có thể xóa bằng `wp xs seed --reset`. CHỈ dùng cho môi trường thử nghiệm.
 */
final class XS_Seeder {

	private bool $reset;
	private bool $no_images;

	public function __construct( array $opts ) {
		$this->reset     = ! empty( $opts['reset'] );
		$this->no_images = ! empty( $opts['no_images'] );
	}

	private function log( string $msg ): void {
		WP_CLI::log( $msg );
	}

	public function run(): void {
		if ( ! function_exists( 'wc_get_product' ) ) {
			WP_CLI::error( 'WooCommerce chưa được kích hoạt.' );
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		if ( $this->reset ) {
			$this->purge();
		}
		if ( ! $this->no_images && ! function_exists( 'imagecreatetruecolor' ) ) {
			$this->no_images = true;
			WP_CLI::warning( 'Thiếu thư viện GD: bỏ qua tạo ảnh minh họa.' );
		}

		$this->seed_settings();
		$this->seed_vehicles();
		$this->seed_parts();
		$this->seed_banners();
		$this->seed_posts();
		$this->seed_users();
		$this->seed_extras();
		flush_rewrite_rules();
		WP_CLI::success( 'Đã tạo dữ liệu mẫu.' );
	}

	// ------------------------------------------------------------------ Dọn dữ liệu mẫu cũ.

	private function purge(): void {
		$ids = get_posts(
			array(
				'post_type'   => array( 'product', 'post', 'xs_banner', 'attachment' ),
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
				'meta_key'    => '_xs_seed', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
		$users = get_users( array( 'meta_key' => 'xs_seed', 'meta_value' => '1', 'fields' => 'ID' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $users as $uid ) {
			wp_delete_user( (int) $uid );
		}
		$this->log( sprintf( 'Đã xóa %d đối tượng mẫu và %d tài khoản mẫu.', count( $ids ), count( $users ) ) );
	}

	// ------------------------------------------------------------------ Thông tin showroom mẫu.

	private function seed_settings(): void {
		$s = XS_Settings::all();
		if ( '' === $s['address'] ) {
			$s['address'] = '123 Đường Ví Dụ, Quận 1, TP. Hồ Chí Minh';
		}
		if ( '' === $s['phone'] ) {
			$s['phone'] = '0901 234 567';
		}
		update_option( XS_Settings::OPTION, $s );
	}

	// ------------------------------------------------------------------ Ảnh minh họa (GD).

	/** Tạo ảnh JPG minh họa (không cần font) và đưa vào thư viện media. @return int ID ảnh hoặc 0. */
	private function make_image( string $label, array $rgb, int $variant ): int {
		if ( $this->no_images ) {
			return 0;
		}
		$sw = 300;
		$sh = 200;
		$im = imagecreatetruecolor( $sw, $sh );
		for ( $y = 0; $y < $sh; $y++ ) {
			$t = $y / $sh;
			$c = imagecolorallocate( $im, (int) ( $rgb[0] * ( 1 - 0.4 * $t ) ), (int) ( $rgb[1] * ( 1 - 0.4 * $t ) ), (int) ( $rgb[2] * ( 1 - 0.4 * $t ) ) );
			imageline( $im, 0, $y, $sw, $y, $c );
		}
		$white = imagecolorallocate( $im, 255, 255, 255 );
		$dark  = imagecolorallocate( $im, 20, 24, 40 );
		// Hình xe đơn giản: hai bánh và thân xe (dịch chuyển theo góc chụp).
		$shift = ( $variant - 1 ) * 18;
		imagesetthickness( $im, 3 );
		imageellipse( $im, 95 + $shift, 140, 50, 50, $white );
		imageellipse( $im, 215 + $shift, 140, 50, 50, $white );
		imageline( $im, 95 + $shift, 140, 140 + $shift, 100, $white );
		imageline( $im, 140 + $shift, 100, 200 + $shift, 100, $white );
		imageline( $im, 200 + $shift, 100, 215 + $shift, 140, $white );
		imageline( $im, 140 + $shift, 100, 160 + $shift, 140, $white );
		imageline( $im, 185 + $shift, 100, 175 + $shift, 78, $white );
		$text = strtoupper( remove_accents( $label ) );
		$text = substr( $text, 0, 30 );
		imagestring( $im, 4, max( 4, (int) ( ( $sw - strlen( $text ) * 8 ) / 2 ) ), 20, $text, $white );
		imagestring( $im, 3, 8, $sh - 18, 'ANH MINH HOA ' . $variant . '/3', $dark );

		$big = imagecreatetruecolor( 1200, 900 );
		imagecopyresampled( $big, $im, 0, 0, 0, 0, 1200, 900, $sw, $sh );
		ob_start();
		imagejpeg( $big, null, 78 );
		$data = (string) ob_get_clean();

		$name   = sanitize_title( $label ) . '-' . $variant . '-' . wp_generate_password( 4, false ) . '.jpg';
		$upload = wp_upload_bits( $name, null, $data );
		if ( ! empty( $upload['error'] ) ) {
			return 0;
		}
		$att_id = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/jpeg',
				'post_title'     => $label . ' — ảnh ' . $variant,
				'post_status'    => 'inherit',
			),
			$upload['file']
		);
		if ( is_wp_error( $att_id ) || ! $att_id ) {
			return 0;
		}
		wp_update_attachment_metadata( $att_id, wp_generate_attachment_metadata( $att_id, $upload['file'] ) );
		update_post_meta( $att_id, '_wp_attachment_image_alt', 'Ảnh minh họa ' . $label . ' (góc ' . $variant . ')' );
		update_post_meta( $att_id, '_xs_seed', '1' );
		return (int) $att_id;
	}

	// ------------------------------------------------------------------ Term.

	private function term( string $taxonomy, string $name, string $slug, int $parent = 0 ): int {
		$existing = get_term_by( 'slug', $slug, $taxonomy );
		if ( $existing ) {
			return (int) $existing->term_id;
		}
		$res = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug, 'parent' => $parent ) );
		return is_wp_error( $res ) ? 0 : (int) $res['term_id'];
	}

	// ------------------------------------------------------------------ Xe máy.

	private function vehicles(): array {
		// [tên, tình trạng, hãng, dòng, loại, năm, km, cc, giá, [màu], biển, giấy tờ, bảo hành, trạng thái, nổi bật, rgb]
		return array(
			array( 'Honda Vision 2024', 'moi', 'Honda', 'Vision', 'xe-ga', 2024, 0, 110, 31500000, array( 'trang', 'den' ), '', 'hoa_don_moi', '3 năm hoặc 30.000 km', 'available', true, array( 40, 110, 200 ) ),
			array( 'Honda Air Blade 160 2024', 'moi', 'Honda', 'Air Blade', 'xe-ga', 2024, 0, 160, 57000000, array( 'den', 'xam' ), '', 'hoa_don_moi', '3 năm hoặc 30.000 km', 'available', true, array( 30, 60, 90 ) ),
			array( 'Honda SH Mode 2024', 'moi', 'Honda', 'SH Mode', 'xe-ga', 2024, 0, 125, 62000000, array( 'trang', 'do' ), '', 'hoa_don_moi', '3 năm hoặc 30.000 km', 'available', true, array( 150, 40, 60 ) ),
			array( 'Honda Wave Alpha 2024', 'moi', 'Honda', 'Wave Alpha', 'xe-so', 2024, 0, 110, 18500000, array( 'do', 'xanh' ), '', 'hoa_don_moi', '3 năm hoặc 30.000 km', 'available', false, array( 190, 50, 50 ) ),
			array( 'Honda Winner X 2024', 'moi', 'Honda', 'Winner X', 'xe-con-tay', 2024, 0, 150, 46000000, array( 'den', 'do' ), '', 'hoa_don_moi', '3 năm hoặc 30.000 km', 'available', true, array( 25, 25, 30 ) ),
			array( 'Yamaha Exciter 155 VVA 2024', 'moi', 'Yamaha', 'Exciter', 'xe-con-tay', 2024, 0, 155, 50000000, array( 'xanh', 'den' ), '', 'hoa_don_moi', '3 năm hoặc 30.000 km', 'available', true, array( 20, 60, 140 ) ),
			array( 'Yamaha Grande 2024', 'moi', 'Yamaha', 'Grande', 'xe-ga', 2024, 0, 125, 47000000, array( 'trang', 'vang' ), '', 'hoa_don_moi', '3 năm hoặc 30.000 km', 'available', false, array( 200, 160, 40 ) ),
			array( 'VinFast Feliz S 2024', 'moi', 'VinFast', 'Feliz S', 'xe-dien', 2024, 0, 0, 29900000, array( 'trang', 'xanh' ), '', 'hoa_don_moi', '3 năm (pin 8 năm)', 'available', false, array( 20, 140, 120 ) ),
			array( 'Honda Vision 2019', 'cu', 'Honda', 'Vision', 'xe-ga', 2019, 28000, 110, 17500000, array( 'trang' ), 'Hà Nội (29)', 'chinh_chu', '3 tháng động cơ, hộp số', 'available', true, array( 90, 100, 120 ) ),
			array( 'Honda Air Blade 125 2018', 'cu', 'Honda', 'Air Blade', 'xe-ga', 2018, 41000, 125, 21000000, array( 'den' ), 'TP. Hồ Chí Minh (59)', 'chinh_chu', '3 tháng động cơ, hộp số', 'available', false, array( 45, 50, 70 ) ),
			array( 'Yamaha Exciter 150 2017', 'cu', 'Yamaha', 'Exciter', 'xe-con-tay', 2017, 52000, 150, 19000000, array( 'xanh' ), 'Đà Nẵng (43)', 'chinh_chu', '1 tháng', 'deposited', false, array( 30, 90, 160 ) ),
			array( 'Honda SH 150i 2017', 'cu', 'Honda', 'SH', 'xe-ga', 2017, 38000, 150, 58000000, array( 'bac', 'den' ), 'TP. Hồ Chí Minh (59)', 'chinh_chu', '3 tháng động cơ, hộp số', 'available', true, array( 120, 120, 130 ) ),
			array( 'Yamaha Sirius 2020', 'cu', 'Yamaha', 'Sirius', 'xe-so', 2020, 21000, 110, 12500000, array( 'do' ), 'Bình Dương (61)', 'chinh_chu', '3 tháng', 'available', false, array( 170, 60, 60 ) ),
			array( 'Vespa Sprint 2018', 'cu', 'Piaggio', 'Vespa Sprint', 'xe-ga', 2018, 19000, 125, 55000000, array( 'vang' ), 'Hà Nội (29)', 'mua_ban', '3 tháng động cơ, hộp số', 'available', true, array( 210, 170, 60 ) ),
			array( 'Honda Wave Alpha 2016', 'cu', 'Honda', 'Wave Alpha', 'xe-so', 2016, 60000, 100, 6800000, array( 'den' ), 'Đồng Nai (60)', 'mua_ban', '', 'sold', false, array( 60, 60, 60 ) ),
		);
	}

	private function inspection_for( int $index ): array {
		$names  = XS_Vehicle_Meta::default_inspection_items();
		$scores = array( array( 9, 8.5, 9, 9, 8, 9, 8, 9, 8.5, 10 ), array( 8, 8, 8.5, 8, 7.5, 8.5, 7, 9, 8, 10 ), array( 7.5, 7.5, 8, 7, 7, 8, 6.5, 8.5, 7, 9 ) );
		$pick   = $scores[ $index % 3 ];
		$items  = array();
		foreach ( $names as $i => $name ) {
			$items[] = array( 'name' => $name, 'score' => (float) $pick[ $i ], 'note' => ( 6 === $i && $pick[ $i ] < 8 ) ? 'Lốp mòn khoảng 40%, nên thay sau 3–4 tháng.' : '' );
		}
		return array(
			'items'     => $items,
			'overall'   => round( array_sum( $pick ) / count( $pick ), 1 ),
			'comment'   => 'Xe đã được kiểm tra toàn diện tại showroom. Máy êm, không đâm đụng, không ngập nước.',
			'inspector' => 'Kỹ thuật viên XeNgon',
			'date'      => wp_date( 'Y-m-d' ),
		);
	}

	private function seed_vehicles(): void {
		$cat_id = (int) get_term_by( 'slug', 'xe-may', 'product_cat' )->term_id;
		foreach ( $this->vehicles() as $i => $v ) {
			list( $name, $cond, $brand, $model, $type, $year, $km, $cc, $price, $colors, $plate, $papers, $warranty, $status, $featured, $rgb ) = $v;

			$product = new WC_Product_Simple();
			$product->set_name( $name );
			$product->set_status( 'publish' );
			$product->set_regular_price( (string) $price );
			$product->set_catalog_visibility( 'visible' );
			$product->set_featured( (bool) $featured );
			$product->set_short_description( 'Xe ' . ( 'moi' === $cond ? 'mới' : 'đã qua sử dụng' ) . ' tại showroom XeNgon, hỗ trợ đặt cọc giữ xe.' );
			$product->set_description(
				"<p>{$name} — " . ( 'moi' === $cond ? 'xe mới 100%, đầy đủ hóa đơn và giấy tờ.' : 'xe đã qua kiểm tra chất lượng, giấy tờ rõ ràng, sang tên nhanh gọn.' ) . "</p>\n<p>Khách vui lòng đến showroom để xem xe trực tiếp và hoàn tất mua bán. Cửa hàng không hỗ trợ trả góp.</p>"
			);
			if ( 'cu' === $cond ) {
				$product->set_manage_stock( true );
				$product->set_stock_quantity( 1 );
			}
			$att = array();
			for ( $k = 1; $k <= 3; $k++ ) {
				$id = $this->make_image( $name, $rgb, $k );
				if ( $id ) {
					$att[] = $id;
				}
			}
			if ( $att ) {
				$product->set_image_id( array_shift( $att ) );
				$product->set_gallery_image_ids( $att );
			}
			$product->update_meta_data( '_xs_seed', '1' );
			$pid = $product->save();

			// Term: hãng (cấp 1) + dòng (cấp 2), loại, tình trạng, màu.
			$brand_id = $this->term( 'xs_brand', $brand, sanitize_title( $brand ) );
			$model_id = $this->term( 'xs_brand', $model, sanitize_title( $brand . ' ' . $model ), $brand_id );
			wp_set_object_terms( $pid, array( $cat_id ), 'product_cat' );
			wp_set_object_terms( $pid, array( $brand_id, $model_id ), 'xs_brand' );
			wp_set_object_terms( $pid, array( (int) get_term_by( 'slug', $type, 'xs_bike_type' )->term_id ), 'xs_bike_type' );
			wp_set_object_terms( $pid, array( (int) get_term_by( 'slug', $cond, 'xs_condition' )->term_id ), 'xs_condition' );
			$color_ids = array();
			foreach ( $colors as $c ) {
				$term = get_term_by( 'slug', $c, 'xs_color' );
				if ( $term ) {
					$color_ids[] = (int) $term->term_id;
				}
			}
			wp_set_object_terms( $pid, $color_ids, 'xs_color' );

			update_post_meta( $pid, '_xs_year', $year );
			update_post_meta( $pid, '_xs_km', $km );
			if ( $cc ) {
				update_post_meta( $pid, '_xs_engine_cc', $cc );
			}
			if ( $plate ) {
				update_post_meta( $pid, '_xs_plate_province', $plate );
			}
			update_post_meta( $pid, '_xs_papers', $papers );
			if ( $warranty ) {
				update_post_meta( $pid, '_xs_warranty', $warranty );
			}
			if ( 'cu' === $cond ) {
				update_post_meta( $pid, '_xs_inspection', $this->inspection_for( $i ) );
			}
			XS_Vehicle_Status::set( $pid, $status, 'seed' );
			$this->log( "  Xe: {$name} (#{$pid})" );
		}
	}

	// ------------------------------------------------------------------ Phụ tùng.

	private function seed_parts(): void {
		$cat_id = (int) get_term_by( 'slug', 'phu-tung', 'product_cat' )->term_id;
		// [tên, giá, rgb, loại phụ tùng, tồn kho, [hãng tương thích...]]
		$parts  = array(
			array( 'Nhớt Motul 300V 10W40 (1 lít)', 265000, array( 210, 120, 30 ), 'nhot', 20, array() ),
			array( 'Má phanh trước Honda Vision', 120000, array( 90, 90, 100 ), 'phanh', 15, array( 'Honda' ) ),
			array( 'Lốp Michelin City Grip 80/90-14', 480000, array( 40, 40, 40 ), 'lop', 10, array() ),
			array( 'Bugi NGK CPR8EA-9', 95000, array( 120, 100, 60 ), 'dien', 30, array() ),
			array( 'Ắc quy GS GTZ5S', 550000, array( 60, 60, 65 ), 'dien', 8, array() ),
			array( 'Tem xe Yamaha Exciter 155', 350000, array( 30, 90, 160 ), 'nhua', 0, array( 'Yamaha' ) ),
		);
		foreach ( $parts as $p ) {
			list( $name, $price, $rgb, $type_slug, $stock, $brands ) = $p;
			$product = new WC_Product_Simple();
			$product->set_name( $name );
			$product->set_status( 'publish' );
			$product->set_regular_price( (string) $price );
			$product->set_description( '<p>Phụ tùng chính hãng. Liên hệ cửa hàng để đặt hàng và kiểm tra tình trạng còn hàng.</p>' );
			$product->set_manage_stock( true );
			$product->set_stock_quantity( $stock );
			$product->set_stock_status( $stock > 0 ? 'instock' : 'outofstock' );
			$img = $this->make_image( $name, $rgb, 1 );
			if ( $img ) {
				$product->set_image_id( $img );
			}
			$product->update_meta_data( '_xs_seed', '1' );
			$pid = $product->save();
			wp_set_object_terms( $pid, array( $cat_id ), 'product_cat' );
			$type_term = get_term_by( 'slug', $type_slug, 'xs_part_type' );
			if ( $type_term ) {
				wp_set_object_terms( $pid, array( (int) $type_term->term_id ), 'xs_part_type' );
			}
			$brand_ids = array();
			foreach ( $brands as $b ) {
				$term = get_term_by( 'slug', sanitize_title( $b ), 'xs_brand' );
				if ( $term ) {
					$brand_ids[] = (int) $term->term_id;
				}
			}
			if ( $brand_ids ) {
				wp_set_object_terms( $pid, $brand_ids, 'xs_brand' );
			}
			$this->log( "  Phụ tùng: {$name} (#{$pid})" );
		}
	}

	// ------------------------------------------------------------------ Banner, bài viết, đánh giá.

	private function seed_banners(): void {
		$items = array(
			array( 'Xe mới về tháng này', 'Honda, Yamaha, VinFast — nhận giữ xe bằng đặt cọc', 'Xem xe mới', add_query_arg( 'tinh_trang', 'moi', XS_Pages::url( 'xe-may' ) ), array( 20, 90, 200 ) ),
			array( 'Xe cũ đã kiểm tra chất lượng', 'Phiếu kiểm tra rõ ràng, giấy tờ minh bạch', 'Xem xe cũ', add_query_arg( 'tinh_trang', 'cu', XS_Pages::url( 'xe-may' ) ), array( 30, 120, 90 ) ),
			array( 'Đặt lịch bảo dưỡng', 'Chọn khung giờ phù hợp, mang xe đến showroom', 'Đặt lịch', XS_Pages::url( 'bao-duong' ), array( 200, 100, 30 ) ),
		);
		foreach ( $items as $i => $b ) {
			$id = wp_insert_post(
				array(
					'post_type'   => 'xs_banner',
					'post_status' => 'publish',
					'post_title'  => $b[0],
					'menu_order'  => $i,
				)
			);
			update_post_meta( $id, '_xs_seed', '1' );
			update_post_meta( $id, '_xs_subtitle', $b[1] );
			update_post_meta( $id, '_xs_cta', $b[2] );
			update_post_meta( $id, '_xs_link', $b[3] );
			$img = $this->no_images ? 0 : $this->make_image( $b[0], $b[4], 1 );
			if ( $img ) {
				set_post_thumbnail( $id, $img );
			}
		}
		$this->log( '  Banner: 3' );
	}

	private function seed_posts(): void {
		$posts = array(
			array( 'Chọn xe ga hay xe số cho nhu cầu đi lại hằng ngày?', 'tu-van-mua-xe', 'So sánh nhanh chi phí, độ bền và cảm giác lái giữa xe ga và xe số để chọn đúng nhu cầu.' ),
			array( 'Lịch bảo dưỡng định kỳ cho xe tay ga', 'tin-xe', 'Các mốc thay nhớt, lọc gió, bugi và kiểm tra phanh bạn nên nhớ.' ),
			array( 'Ưu đãi tháng này: tặng nón bảo hiểm khi đặt cọc', 'khuyen-mai', 'Đặt cọc giữ xe trong tháng để nhận nón bảo hiểm cao cấp.' ),
			array( 'Ưu đãi bảo dưỡng: giảm công thay nhớt', 'khuyen-mai', 'Giảm công thay nhớt cho khách đặt lịch trước qua website.' ),
		);
		foreach ( $posts as $p ) {
			$term = get_term_by( 'slug', $p[1], 'category' );
			$id   = wp_insert_post(
				array(
					'post_type'     => 'post',
					'post_status'   => 'publish',
					'post_title'    => $p[0],
					'post_excerpt'  => $p[2],
					'post_content'  => '<p>' . $p[2] . "</p>\n<p>Nội dung mẫu — cửa hàng sẽ thay bằng bài viết thật.</p>",
					'post_category' => $term ? array( (int) $term->term_id ) : array(),
				)
			);
			update_post_meta( $id, '_xs_seed', '1' );
		}
		$this->log( '  Bài viết: 4' );

		// Đánh giá mẫu, đánh dấu hiển thị ở trang chủ.
		$first = get_posts( array( 'post_type' => 'product', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_xs_seed', 'meta_value' => '1', 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => 'xe-may' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( $first ) {
			$reviews = array(
				array( 'Nguyễn Văn An', 'Nhân viên tư vấn nhiệt tình, xe đúng như mô tả. Thủ tục nhanh gọn.', 5 ),
				array( 'Trần Thị Bích', 'Phiếu kiểm tra xe cũ rất rõ ràng nên mình yên tâm đặt cọc.', 5 ),
				array( 'Lê Quốc Cường', 'Đặt lịch bảo dưỡng tiện, đến là làm ngay, không phải chờ lâu.', 4 ),
			);
			foreach ( $reviews as $r ) {
				wp_insert_comment(
					array(
						'comment_post_ID'  => $first[0],
						'comment_author'   => $r[0],
						'comment_content'  => $r[1],
						'comment_type'     => 'review',
						'comment_approved' => 1,
						'comment_meta'     => array( 'rating' => $r[2], 'verified' => 1, '_xs_featured' => 1, '_xs_seed' => 1 ),
					)
				);
			}
			if ( method_exists( 'WC_Comments', 'clear_transients' ) ) {
				WC_Comments::clear_transients( $first[0] );
			}
			$this->log( '  Đánh giá: 3' );
		}
	}

	// ------------------------------------------------------------------ Dữ liệu mẫu bổ sung (xe của khách, yêu thích, yêu cầu thu mua).

	private function seed_extras(): void {
		$khach1 = get_user_by( 'login', 'khach1' );
		if ( ! $khach1 ) {
			return;
		}
		global $wpdb;
		$now = gmdate( 'Y-m-d H:i:s' );

		// Xe của khách1.
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'INSERT IGNORE INTO ' . XS_DB::table( 'customer_vehicles' ) . ' (user_id, plate, brand, model, year, note, created_at, updated_at) VALUES (%d, %s, %s, %s, %d, %s, %s, %s)',
				$khach1->ID,
				'59-P1 123.45',
				'Honda',
				'Wave Alpha',
				2019,
				'Xe đi làm hằng ngày.',
				$now,
				$now
			)
		);

		// Yêu thích mẫu: 2 xe đầu tiên trong danh mục.
		$vehicle_ids = get_posts(
			array(
				'post_type'      => 'product',
				'posts_per_page' => 2,
				'fields'         => 'ids',
				'meta_key'       => '_xs_seed', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
				'tax_query'      => array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => 'xe-may' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( $vehicle_ids as $vid ) {
			XS_Favorite_Service::add( $khach1->ID, (int) $vid );
		}

		// Yêu cầu thu mua mẫu (chưa đặt lịch).
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			XS_DB::table( 'buyback_requests' ),
			array(
				'user_id'        => $khach1->ID,
				'brand'          => 'Yamaha',
				'model'          => 'Sirius',
				'year'           => 2015,
				'km'             => 45000,
				'plate'          => '59-P2 678.90',
				'condition_note' => 'Xe chạy tốt, có thay lốp mới, không đâm đụng.',
				'images'         => wp_json_encode( array() ),
				'name'           => $khach1->display_name,
				'phone'          => (string) get_user_meta( $khach1->ID, 'xs_phone', true ),
				'note'           => '',
				'status'         => 'new',
				'created_at'     => $now,
				'updated_at'     => $now,
			)
		);
		$this->log( '  Xe của khách, yêu thích và yêu cầu thu mua mẫu: đã tạo cho khach1.' );
	}

	// ------------------------------------------------------------------ Tài khoản mẫu.

	private function seed_users(): void {
		$users = array(
			array( 'khach1', 'khach1@example.com', 'Khach@12345', 'customer', 'Nguyễn Văn An', '0901234567', '45 Nguyễn Trãi, Quận 5, TP. Hồ Chí Minh' ),
			array( 'khach2', 'khach2@example.com', 'Khach@12345', 'customer', 'Trần Thị Bích', '0912345678', '12 Lê Lợi, Quận Hải Châu, Đà Nẵng' ),
			array( 'chucuahang', 'chucuahang@example.com', 'ChuShop@12345', 'shop_manager', 'Chủ cửa hàng XeNgon', '0987654321', '123 Đường Ví Dụ, Quận 1, TP. Hồ Chí Minh' ),
		);
		foreach ( $users as $u ) {
			if ( username_exists( $u[0] ) || email_exists( $u[1] ) ) {
				$this->log( "  Tài khoản {$u[0]} đã tồn tại — bỏ qua." );
				continue;
			}
			$uid = wp_insert_user(
				array(
					'user_login'   => $u[0],
					'user_email'   => $u[1],
					'user_pass'    => $u[2],
					'role'         => $u[3],
					'display_name' => $u[4],
					'first_name'   => $u[4],
					'nickname'     => $u[4],
				)
			);
			if ( is_wp_error( $uid ) ) {
				WP_CLI::warning( $uid->get_error_message() );
				continue;
			}
			update_user_meta( $uid, 'xs_seed', '1' );
			update_user_meta( $uid, 'xs_phone', $u[5] );
			update_user_meta( $uid, 'billing_first_name', $u[4] );
			update_user_meta( $uid, 'billing_phone', $u[5] );
			update_user_meta( $uid, 'billing_address_1', $u[6] );
			update_user_meta( $uid, 'billing_country', 'VN' );
		}
		WP_CLI::log( '' );
		WP_CLI::log( 'Tài khoản mẫu (CHỈ để thử nghiệm — xóa hoặc đổi mật khẩu trước khi chạy thật):' );
		WP_CLI::log( '  Khách hàng : khach1@example.com / 0901234567 — Khach@12345' );
		WP_CLI::log( '  Khách hàng : khach2@example.com / 0912345678 — Khach@12345' );
		WP_CLI::log( '  Chủ cửa hàng (shop_manager): chucuahang@example.com — ChuShop@12345' );
	}
}
