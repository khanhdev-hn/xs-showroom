<?php
// File: xs-showroom/includes/admin/class-xs-admin-settings.php
defined( 'ABSPATH' ) || exit;

/** Showroom → Cài đặt: thông tin showroom, đặt cọc, lịch hẹn, dịch vụ bảo dưỡng, gỡ cài đặt. */
final class XS_Admin_Settings {

	private const GROUP = 'xs_settings_group';

	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_filter( 'option_page_capability_' . self::GROUP, static fn() => XS_Capabilities::CAP );
	}

	public static function register(): void {
		register_setting(
			self::GROUP,
			XS_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'XS_Settings', 'sanitize' ),
				'default'           => XS_Settings::defaults(),
			)
		);
	}

	private static function text_row( string $key, string $label, array $s, string $type = 'text', string $desc = '' ): void {
		printf(
			'<tr><th scope="row"><label for="xs_%1$s">%2$s</label></th><td><input type="%3$s" class="regular-text" id="xs_%1$s" name="%4$s[%1$s]" value="%5$s" />%6$s</td></tr>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( $type ),
			esc_attr( XS_Settings::OPTION ),
			esc_attr( (string) $s[ $key ] ),
			$desc ? '<p class="description">' . esc_html( $desc ) . '</p>' : '' // phpcs:ignore WordPress.Security.EscapeOutput
		);
	}

	public static function render(): void {
		if ( ! current_user_can( XS_Capabilities::CAP ) ) {
			wp_die( esc_html__( 'Bạn không có quyền truy cập trang này.', 'xs' ) );
		}
		$s      = XS_Settings::all();
		$opt    = XS_Settings::OPTION;
		$days   = array( 1 => __( 'Thứ hai', 'xs' ), 2 => __( 'Thứ ba', 'xs' ), 3 => __( 'Thứ tư', 'xs' ), 4 => __( 'Thứ năm', 'xs' ), 5 => __( 'Thứ sáu', 'xs' ), 6 => __( 'Thứ bảy', 'xs' ), 7 => __( 'Chủ nhật', 'xs' ) );
		echo '<div class="wrap"><h1>' . esc_html__( 'Showroom — Cài đặt', 'xs' ) . '</h1>';
		echo '<form method="post" action="options.php">';
		settings_fields( self::GROUP );

		echo '<h2>' . esc_html__( 'Thông tin showroom', 'xs' ) . '</h2><table class="form-table" role="presentation"><tbody>';
		self::text_row( 'shop_name', __( 'Tên cửa hàng', 'xs' ), $s );
		self::text_row( 'address', __( 'Địa chỉ', 'xs' ), $s );
		self::text_row( 'phone', __( 'Số điện thoại', 'xs' ), $s, 'tel' );
		self::text_row( 'zalo', __( 'Số Zalo', 'xs' ), $s, 'tel', __( 'Để trống nếu trùng số điện thoại.', 'xs' ) );
		self::text_row( 'email_notify', __( 'Email nhận thông báo', 'xs' ), $s, 'email' );
		self::text_row( 'maps_url', __( 'Liên kết Google Maps', 'xs' ), $s, 'url', __( 'Để trống sẽ tự tạo từ địa chỉ.', 'xs' ) );
		self::text_row( 'facebook_url', __( 'Trang Facebook', 'xs' ), $s, 'url' );
		printf(
			'<tr><th scope="row"><label for="xs_hours_text">%s</label></th><td><textarea id="xs_hours_text" class="large-text" rows="3" name="%s[hours_text]">%s</textarea><p class="description">%s</p></td></tr>',
			esc_html__( 'Giờ mở cửa (hiển thị)', 'xs' ),
			esc_attr( $opt ),
			esc_textarea( (string) $s['hours_text'] ),
			esc_html__( 'Dòng chữ hiển thị công khai. Giờ dùng để TÍNH khung giờ đặt lịch nằm ở mục "Lịch hẹn" bên dưới.', 'xs' )
		);
		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Đặt cọc', 'xs' ) . '</h2><table class="form-table" role="presentation"><tbody>';
		printf( '<tr><th scope="row"><label for="xs_dp">%s</label></th><td><input type="number" min="0" max="100" step="0.5" id="xs_dp" name="%s[deposit_percent]" value="%s" class="small-text" />%% <p class="description">%s</p></td></tr>', esc_html__( 'Tỷ lệ đặt cọc mặc định', 'xs' ), esc_attr( $opt ), esc_attr( (string) $s['deposit_percent'] ), esc_html__( 'Có thể ghi đè riêng cho từng xe ở trang sửa sản phẩm.', 'xs' ) );
		printf( '<tr><th scope="row"><label for="xs_dr">%s</label></th><td><select id="xs_dr" name="%s[deposit_rounding]">', esc_html__( 'Quy tắc làm tròn', 'xs' ), esc_attr( $opt ) );
		foreach ( array( 1 => __( 'Không làm tròn', 'xs' ), 1000 => __( 'Đến nghìn đồng', 'xs' ), 10000 => __( 'Đến chục nghìn đồng', 'xs' ), 100000 => __( 'Đến trăm nghìn đồng', 'xs' ) ) as $val => $label ) {
			printf( '<option value="%d"%s>%s</option>', $val, selected( (int) $s['deposit_rounding'], $val, false ), esc_html( $label ) );
		}
		echo '</select></td></tr>';
		printf( '<tr><th scope="row"><label for="xs_dh">%s</label></th><td><input type="number" min="1" max="720" id="xs_dh" name="%s[deposit_hold_hours]" value="%s" class="small-text" /> %s</td></tr>', esc_html__( 'Số giờ chờ thanh toán cọc', 'xs' ), esc_attr( $opt ), esc_attr( (string) $s['deposit_hold_hours'] ), esc_html__( 'giờ', 'xs' ) );
		echo '</tbody></table>';
		echo '<p class="description">' . esc_html__( 'Cấu hình tài khoản nhận chuyển khoản ở WooCommerce → Cài đặt → Thanh toán → Chuyển khoản ngân hàng.', 'xs' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=bacs' ) ) . '">' . esc_html__( 'Mở cài đặt chuyển khoản', 'xs' ) . '</a></p>';

		echo '<h2>' . esc_html__( 'Lịch hẹn', 'xs' ) . '</h2><table class="form-table" role="presentation"><tbody>';
		printf( '<tr><th scope="row"><label for="xs_sm">%s</label></th><td><select id="xs_sm" name="%s[slot_minutes]">', esc_html__( 'Độ dài mỗi khung giờ', 'xs' ), esc_attr( $opt ) );
		foreach ( array( 30, 45, 60, 90, 120 ) as $m ) {
			printf( '<option value="%1$d"%2$s>%1$d %3$s</option>', $m, selected( (int) $s['slot_minutes'], $m, false ), esc_html__( 'phút', 'xs' ) );
		}
		echo '</select></td></tr>';
		printf( '<tr><th scope="row"><label for="xs_lead">%s</label></th><td><input type="number" min="0" max="1440" id="xs_lead" name="%s[min_lead_minutes]" value="%s" class="small-text" /> %s</td></tr>', esc_html__( 'Thời gian đặt trước tối thiểu', 'xs' ), esc_attr( $opt ), esc_attr( (string) $s['min_lead_minutes'] ), esc_html__( 'phút', 'xs' ) );
		printf( '<tr><th scope="row"><label for="xs_hz">%s</label></th><td><input type="number" min="1" max="180" id="xs_hz" name="%s[booking_horizon_days]" value="%s" class="small-text" /> %s</td></tr>', esc_html__( 'Cho phép đặt trước tối đa', 'xs' ), esc_attr( $opt ), esc_attr( (string) $s['booking_horizon_days'] ), esc_html__( 'ngày', 'xs' ) );

		echo '<tr><th scope="row">' . esc_html__( 'Giờ mở cửa theo thứ', 'xs' ) . '</th><td><table class="widefat" style="max-width:560px"><thead><tr><th></th><th>' . esc_html__( 'Mở cửa', 'xs' ) . '</th><th>' . esc_html__( 'Từ', 'xs' ) . '</th><th>' . esc_html__( 'Đến', 'xs' ) . '</th></tr></thead><tbody>';
		foreach ( $days as $d => $label ) {
			$row = $s['hours'][ $d ] ?? array( 'open' => 1, 'start' => '08:00', 'end' => '18:00' );
			printf(
				'<tr><td>%1$s</td><td><input type="checkbox" name="%2$s[hours][%3$d][open]" value="1" %4$s /></td><td><input type="time" name="%2$s[hours][%3$d][start]" value="%5$s" /></td><td><input type="time" name="%2$s[hours][%3$d][end]" value="%6$s" /></td></tr>',
				esc_html( $label ),
				esc_attr( $opt ),
				$d,
				checked( ! empty( $row['open'] ), true, false ),
				esc_attr( (string) $row['start'] ),
				esc_attr( (string) $row['end'] )
			);
		}
		echo '</tbody></table></td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Số lượt tối đa mỗi khung giờ', 'xs' ) . '</th><td>';
		foreach ( XS_Schedule::types() as $key => $label ) {
			printf( '<p><label for="xs_cap_%1$s">%2$s</label> <input type="number" min="0" max="50" id="xs_cap_%1$s" name="%3$s[capacity][%1$s]" value="%4$s" class="small-text" /></p>', esc_attr( $key ), esc_html( $label ), esc_attr( $opt ), esc_attr( (string) ( $s['capacity'][ $key ] ?? 0 ) ) );
		}
		echo '<p class="description">' . esc_html__( 'Đặt 0 để tạm ngừng nhận loại lịch hẹn đó.', 'xs' ) . '</p></td></tr>';

		printf(
			'<tr><th scope="row"><label for="xs_holidays">%s</label></th><td><textarea id="xs_holidays" class="large-text" rows="3" name="%s[holidays]" placeholder="%s">%s</textarea><p class="description">%s</p></td></tr>',
			esc_html__( 'Ngày nghỉ', 'xs' ),
			esc_attr( $opt ),
			esc_attr__( 'VD: 01/01/2027', 'xs' ),
			esc_textarea( (string) $s['holidays'] ),
			esc_html__( 'Mỗi ngày một dòng, định dạng dd/mm/yyyy.', 'xs' )
		);
		printf(
			'<tr><th scope="row"><label for="xs_services">%s</label></th><td><textarea id="xs_services" class="large-text" rows="5" name="%s[services]">%s</textarea><p class="description">%s</p></td></tr>',
			esc_html__( 'Dịch vụ bảo dưỡng', 'xs' ),
			esc_attr( $opt ),
			esc_textarea( (string) $s['services'] ),
			esc_html__( 'Mỗi dịch vụ một dòng. Khách chọn khi đặt lịch bảo dưỡng.', 'xs' )
		);
		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Phụ tùng và thu mua xe cũ', 'xs' ) . '</h2><table class="form-table" role="presentation"><tbody>';
		printf( '<tr><th scope="row">%s</th><td><input type="hidden" name="%s[_present_parts]" value="1" /><label><input type="checkbox" name="%s[show_part_stock]" value="1" %s /> %s</label></td></tr>',
			esc_html__( 'Hiển thị tình trạng còn hàng', 'xs' ), esc_attr( $opt ), esc_attr( $opt ), checked( ! empty( $s['show_part_stock'] ), true, false ), esc_html__( 'Hiện nhãn Còn hàng/Hết hàng trên trang phụ tùng.', 'xs' ) );
		printf(
			'<tr><th scope="row"><label for="xs_buyback_intro">%s</label></th><td><textarea id="xs_buyback_intro" class="large-text" rows="3" name="%s[buyback_intro]">%s</textarea><p class="description">%s</p></td></tr>',
			esc_html__( 'Lời giới thiệu trang Thu mua xe', 'xs' ),
			esc_attr( $opt ),
			esc_textarea( (string) $s['buyback_intro'] ),
			esc_html__( 'Nhắc rõ cửa hàng không định giá online.', 'xs' )
		);
		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Gỡ cài đặt', 'xs' ) . '</h2><table class="form-table" role="presentation"><tbody><tr><th scope="row">' . esc_html__( 'Dữ liệu', 'xs' ) . '</th><td>';
		printf( '<input type="hidden" name="%s[_present_general]" value="1" />', esc_attr( $opt ) );
		printf(
			'<label><input type="checkbox" name="%s[delete_data_on_uninstall]" value="1" %s /> %s</label>',
			esc_attr( $opt ),
			checked( ! empty( $s['delete_data_on_uninstall'] ), true, false ),
			esc_html__( 'Xóa toàn bộ dữ liệu của XeNgon Showroom khi gỡ plugin (không thể khôi phục).', 'xs' )
		);
		echo '</td></tr></tbody></table>';
		submit_button();
		echo '</form></div>';
	}
}
