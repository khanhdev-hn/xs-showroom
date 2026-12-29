<?php
// File: xs-showroom/includes/data/class-xs-vehicle-meta.php
defined( 'ABSPATH' ) || exit;

/**
 * Meta box tự viết cho xe (tiền tố _xs_): thông số, trạng thái, tỷ lệ cọc, phiếu kiểm tra chất lượng.
 */
final class XS_Vehicle_Meta {

	private const NONCE_ACTION = 'xs_vehicle_meta';
	private const NONCE_NAME   = 'xs_vehicle_nonce';

	public static function init(): void {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_boxes' ) );
		// Chạy sau khi WooCommerce lưu dữ liệu sản phẩm để tồn kho do trạng thái xe quyết định.
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save' ), 50 );
		add_filter( 'manage_edit-product_columns', array( __CLASS__, 'columns' ), 20 );
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
	}

	public static function papers_options(): array {
		return array(
			''            => __( '— Chọn —', 'xs' ),
			'chinh_chu'   => __( 'Chính chủ, cà vẹt gốc', 'xs' ),
			'mua_ban'     => __( 'Giấy mua bán công chứng', 'xs' ),
			'hoa_don_moi' => __( 'Hóa đơn xe mới, đầy đủ giấy tờ', 'xs' ),
			'khac'        => __( 'Khác (ghi trong mô tả)', 'xs' ),
		);
	}

	/** Hạng mục kiểm tra mặc định gợi ý cho xe cũ. */
	public static function default_inspection_items(): array {
		return array( 'Động cơ', 'Hộp số / côn', 'Khung sườn', 'Hệ thống phanh', 'Giảm xóc', 'Hệ thống điện', 'Lốp và vành', 'Đèn và còi', 'Ngoại hình, tem xe', 'Giấy tờ' );
	}

	public static function add_boxes(): void {
		add_meta_box( 'xs_vehicle', __( 'Thông tin xe (XeNgon)', 'xs' ), array( __CLASS__, 'render_specs' ), 'product', 'normal', 'high' );
		add_meta_box( 'xs_inspection', __( 'Phiếu kiểm tra chất lượng (chỉ xe cũ)', 'xs' ), array( __CLASS__, 'render_inspection' ), 'product', 'normal', 'default' );
	}

	public static function render_specs( WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		$g = static fn( string $k ) => get_post_meta( $post->ID, $k, true );

		echo '<p class="description">' . esc_html__( 'Điền cho sản phẩm thuộc danh mục "Xe máy". Giá xe nhập ở tab "Dữ liệu sản phẩm" → Giá thông thường (VND).', 'xs' ) . '</p>';
		echo '<div class="xs-admin-grid">';

		self::field_number( 'Năm sản xuất', '_xs_year', $g( '_xs_year' ), array( 'min' => 1990, 'max' => (int) gmdate( 'Y' ) + 1 ) );
		self::field_number( 'Số km đã đi (xe mới để 0)', '_xs_km', $g( '_xs_km' ), array( 'min' => 0, 'step' => 100 ) );
		self::field_number( 'Dung tích (cc)', '_xs_engine_cc', $g( '_xs_engine_cc' ), array( 'min' => 0 ) );
		self::field_text( 'Tỉnh/TP của biển số', '_xs_plate_province', (string) $g( '_xs_plate_province' ) );

		echo '<p class="form-field"><label for="_xs_papers">' . esc_html__( 'Loại giấy tờ', 'xs' ) . '</label><select id="_xs_papers" name="_xs_papers">';
		foreach ( self::papers_options() as $val => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $val ), selected( (string) $g( '_xs_papers' ), $val, false ), esc_html( $label ) );
		}
		echo '</select></p>';

		self::field_text( 'Bảo hành (vd: 12 tháng hoặc 20.000 km)', '_xs_warranty', (string) $g( '_xs_warranty' ) );
		self::field_number( 'Tỷ lệ đặt cọc riêng (%) — để trống = dùng mặc định', '_xs_deposit_percent', $g( '_xs_deposit_percent' ), array( 'min' => 0, 'max' => 100, 'step' => 0.5 ) );

		$status = XS_Vehicle::status( $post->ID );
		echo '<p class="form-field"><label for="_xs_status"><strong>' . esc_html__( 'Trạng thái xe', 'xs' ) . '</strong></label><select id="_xs_status" name="_xs_status">';
		foreach ( XS_Vehicle_Status::labels() as $val => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $val ), selected( $status, $val, false ), esc_html( $label ) );
		}
		echo '</select></p>';
		echo '</div>';
		echo '<p class="description">' . esc_html__( 'Xe cũ: tồn kho luôn là 1 khi "Còn xe" và 0 khi "Đã đặt cọc"/"Đã bán" — trạng thái xe là nguồn quyết định.', 'xs' ) . '</p>';
	}

	private static function field_number( string $label, string $key, $value, array $attrs = array() ): void {
		$html = '';
		foreach ( $attrs as $k => $v ) {
			$html .= sprintf( ' %s="%s"', esc_attr( $k ), esc_attr( (string) $v ) );
		}
		printf(
			'<p class="form-field"><label for="%1$s">%2$s</label><input type="number" id="%1$s" name="%1$s" value="%3$s"%4$s /></p>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( (string) $value ),
			$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- đã esc từng thuộc tính.
		);
	}

	private static function field_text( string $label, string $key, string $value ): void {
		printf(
			'<p class="form-field"><label for="%1$s">%2$s</label><input type="text" id="%1$s" name="%1$s" value="%3$s" maxlength="120" /></p>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( $value )
		);
	}

	public static function render_inspection( WP_Post $post ): void {
		$data  = get_post_meta( $post->ID, '_xs_inspection', true );
		$data  = is_array( $data ) ? $data : array();
		$items = $data['items'] ?? array();
		if ( ! $items ) {
			foreach ( self::default_inspection_items() as $name ) {
				$items[] = array( 'name' => $name, 'score' => '', 'note' => '' );
			}
		}
		echo '<p class="description">' . esc_html__( 'Chấm từng hạng mục từ 0 đến 10 (bước 0,5). Hạng mục để trống điểm sẽ bị bỏ qua. Điểm tổng được tính tự động.', 'xs' ) . '</p>';
		echo '<table class="widefat xs-insp-table"><thead><tr><th>' . esc_html__( 'Hạng mục', 'xs' ) . '</th><th style="width:90px">' . esc_html__( 'Điểm (0–10)', 'xs' ) . '</th><th>' . esc_html__( 'Ghi chú', 'xs' ) . '</th><th style="width:40px"></th></tr></thead><tbody id="xs-insp-body">';
		foreach ( array_values( $items ) as $i => $row ) {
			self::inspection_row( (string) $i, $row );
		}
		echo '</tbody></table>';
		echo '<p><button type="button" class="button" id="xs-insp-add">' . esc_html__( 'Thêm hạng mục', 'xs' ) . '</button></p>';

		echo '<template id="xs-insp-row">';
		self::inspection_row( '__i__', array() );
		echo '</template>';

		printf(
			'<p class="form-field"><label for="xs_insp_inspector">%s</label><input type="text" id="xs_insp_inspector" name="xs_insp[inspector]" value="%s" maxlength="100" /></p>',
			esc_html__( 'Người kiểm tra', 'xs' ),
			esc_attr( (string) ( $data['inspector'] ?? '' ) )
		);
		printf(
			'<p class="form-field"><label for="xs_insp_date">%s</label><input type="date" id="xs_insp_date" name="xs_insp[date]" value="%s" /></p>',
			esc_html__( 'Ngày kiểm tra', 'xs' ),
			esc_attr( (string) ( $data['date'] ?? '' ) )
		);
		printf(
			'<p class="form-field"><label for="xs_insp_comment">%s</label><textarea id="xs_insp_comment" name="xs_insp[comment]" rows="3" style="width:100%%">%s</textarea></p>',
			esc_html__( 'Nhận xét chung', 'xs' ),
			esc_textarea( (string) ( $data['comment'] ?? '' ) )
		);
		if ( isset( $data['overall'] ) ) {
			printf( '<p><strong>%s</strong> %s / 10</p>', esc_html__( 'Điểm tổng hiện tại:', 'xs' ), esc_html( number_format_i18n( (float) $data['overall'], 1 ) ) );
		}
	}

	private static function inspection_row( string $index, array $row ): void {
		printf(
			'<tr><td><input type="text" class="widefat" name="xs_insp[items][%1$s][name]" value="%2$s" maxlength="80" /></td>' .
			'<td><input type="number" class="widefat" name="xs_insp[items][%1$s][score]" value="%3$s" min="0" max="10" step="0.5" /></td>' .
			'<td><input type="text" class="widefat" name="xs_insp[items][%1$s][note]" value="%4$s" maxlength="200" /></td>' .
			'<td><button type="button" class="button-link-delete xs-insp-remove" aria-label="%5$s">&times;</button></td></tr>',
			esc_attr( $index ),
			esc_attr( (string) ( $row['name'] ?? '' ) ),
			esc_attr( (string) ( $row['score'] ?? '' ) ),
			esc_attr( (string) ( $row['note'] ?? '' ) ),
			esc_attr__( 'Xóa hạng mục', 'xs' )
		);
	}

	public static function save( int $post_id ): void {
		$nonce = isset( $_POST[ self::NONCE_NAME ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) || 'product' !== get_post_type( $post_id ) ) {
			return;
		}

		$is_vehicle = XS_Vehicle::is_vehicle( $post_id );

		// Số nguyên: rỗng thì xóa meta (riêng số km của xe luôn có giá trị, mặc định 0).
		foreach ( array( '_xs_year', '_xs_km', '_xs_engine_cc' ) as $key ) {
			$raw = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
			if ( '' === $raw ) {
				if ( '_xs_km' === $key && $is_vehicle ) {
					update_post_meta( $post_id, $key, 0 );
				} else {
					delete_post_meta( $post_id, $key );
				}
			} else {
				update_post_meta( $post_id, $key, absint( $raw ) );
			}
		}

		foreach ( array( '_xs_plate_province', '_xs_warranty' ) as $key ) {
			$val = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
			'' === $val ? delete_post_meta( $post_id, $key ) : update_post_meta( $post_id, $key, $val );
		}

		$papers = isset( $_POST['_xs_papers'] ) ? sanitize_key( wp_unslash( $_POST['_xs_papers'] ) ) : '';
		( '' !== $papers && isset( self::papers_options()[ $papers ] ) ) ? update_post_meta( $post_id, '_xs_papers', $papers ) : delete_post_meta( $post_id, '_xs_papers' );

		$pct = isset( $_POST['_xs_deposit_percent'] ) ? sanitize_text_field( wp_unslash( $_POST['_xs_deposit_percent'] ) ) : '';
		if ( '' === $pct ) {
			delete_post_meta( $post_id, '_xs_deposit_percent' );
		} else {
			update_post_meta( $post_id, '_xs_deposit_percent', min( 100, max( 0, round( (float) $pct, 1 ) ) ) );
		}

		self::save_inspection( $post_id );

		// Trạng thái xe (đồng bộ tồn kho xe cũ) — làm sau cùng vì cần term tình trạng đã lưu.
		$status = isset( $_POST['_xs_status'] ) ? sanitize_key( wp_unslash( $_POST['_xs_status'] ) ) : XS_Vehicle_Status::AVAILABLE;
		XS_Vehicle_Status::set( $post_id, $status, 'admin_edit' );
	}

	private static function save_inspection( int $post_id ): void {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- làm sạch từng phần tử bên dưới.
		$raw = isset( $_POST['xs_insp'] ) && is_array( $_POST['xs_insp'] ) ? wp_unslash( $_POST['xs_insp'] ) : array();
		$items = array();
		$rows  = isset( $raw['items'] ) && is_array( $raw['items'] ) ? $raw['items'] : array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$name  = sanitize_text_field( (string) ( $row['name'] ?? '' ) );
			$score = isset( $row['score'] ) ? trim( (string) $row['score'] ) : '';
			if ( '' === $name || '' === $score || ! is_numeric( $score ) ) {
				continue;
			}
			$items[] = array(
				'name'  => $name,
				'score' => round( min( 10, max( 0, (float) $score ) ) * 2 ) / 2,
				'note'  => sanitize_text_field( (string) ( $row['note'] ?? '' ) ),
			);
		}
		if ( ! $items ) {
			delete_post_meta( $post_id, '_xs_inspection' );
			return;
		}
		$date = isset( $raw['date'] ) ? sanitize_text_field( (string) $raw['date'] ) : '';
		update_post_meta(
			$post_id,
			'_xs_inspection',
			array(
				'items'     => $items,
				'overall'   => round( array_sum( wp_list_pluck( $items, 'score' ) ) / count( $items ), 1 ),
				'comment'   => sanitize_textarea_field( (string) ( $raw['comment'] ?? '' ) ),
				'inspector' => sanitize_text_field( (string) ( $raw['inspector'] ?? '' ) ),
				'date'      => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '',
			)
		);
	}

	public static function columns( array $cols ): array {
		$out = array();
		foreach ( $cols as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'name' === $key ) {
				$out['xs_status'] = __( 'Trạng thái xe', 'xs' );
			}
		}
		return $out;
	}

	public static function column_content( string $column, int $post_id ): void {
		if ( 'xs_status' !== $column ) {
			return;
		}
		if ( ! XS_Vehicle::is_vehicle( $post_id ) ) {
			echo '&mdash;';
			return;
		}
		echo esc_html( XS_Vehicle_Status::labels()[ XS_Vehicle::status( $post_id ) ] );
	}
}
