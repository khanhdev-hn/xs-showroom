<?php
// File: xs-showroom/includes/frontend/class-xs-deposit-page.php
defined( 'ABSPATH' ) || exit;

/**
 * S5 — Trang /dat-coc/: xác nhận → checkout rút gọn → thanh toán.
 *
 *  1. GET  /dat-coc/?xe=ID     : trang xác nhận (xe, phần trăm, số tiền cọc, điều khoản).
 *  2. POST xác nhận            : kiểm tra ở server, đưa sản phẩm ảo "Đặt cọc" vào giỏ kèm dữ liệu xe, chuyển về /dat-coc/.
 *  3. GET  /dat-coc/           : tóm tắt + [woocommerce_checkout] rút gọn (chỉ thông tin liên hệ, không vận chuyển).
 *  4. Giá dòng "Tiền đặt cọc — [tên xe]" được TÍNH LẠI ở server mỗi lần tính tổng (hook before_calculate_totals).
 */
final class XS_Deposit_Page {

	private static ?string $held_lock = null;

	public static function init(): void {
		add_shortcode( 'xs_deposit', array( __CLASS__, 'render' ) );
		add_action( 'template_redirect', array( __CLASS__, 'guard' ), 4 );
		add_action( 'wp_loaded', array( __CLASS__, 'handle_post' ), 30 );
		add_action( 'xs_vehicle_after_price', array( __CLASS__, 'print_box' ) );

		// Giỏ hàng và checkout.
		add_filter( 'woocommerce_checkout_redirect_empty_cart', '__return_false' );
		add_filter( 'woocommerce_cart_needs_shipping', '__return_false' );
		add_filter( 'woocommerce_enable_order_notes_field', '__return_false' );
		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'checkout_fields' ), 99 );
		add_filter( 'woocommerce_order_button_text', static fn() => __( 'Xác nhận đặt cọc', 'xs' ) );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'set_prices' ), 20 );
		add_filter( 'woocommerce_cart_item_name', array( __CLASS__, 'cart_item_name' ), 10, 2 );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'validate_checkout' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'create_order_meta' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'line_item' ), 10, 3 );
		add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'after_order' ), 10, 3 );
		add_filter( 'woocommerce_thankyou_order_received_text', array( __CLASS__, 'thankyou_text' ), 10, 2 );

		// Danh sách đơn trong tài khoản: thêm cột "Xe".
		add_filter( 'woocommerce_account_orders_columns', array( __CLASS__, 'orders_columns' ) );
		add_action( 'woocommerce_my_account_my_orders_column_xs-vehicle', array( __CLASS__, 'orders_column_vehicle' ) );
	}

	// ------------------------------------------------------------------ Tiện ích.

	/** Dòng đặt cọc đang có trong giỏ (nếu có). */
	public static function cart_item(): ?array {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return null;
		}
		foreach ( WC()->cart->get_cart() as $key => $item ) {
			if ( ! empty( $item['xs_deposit'] ) ) {
				return $item + array( 'xs_key' => $key );
			}
		}
		return null;
	}

	public static function guard(): void {
		if ( ! XS_Pages::is( 'dat-coc' ) ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( XS_Account::current_url() ), XS_Pages::url( 'dang-nhap' ) ) );
			exit;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}

	// ------------------------------------------------------------------ Hiển thị.

	/** Hộp "Đặt cọc X% = Y" trên trang chi tiết xe. */
	public static function print_box( int $vehicle_id ): void {
		if ( XS_Vehicle_Status::AVAILABLE !== XS_Vehicle::status( $vehicle_id ) ) {
			return;
		}
		$calc = XS_Deposit_Calculator::compute( $vehicle_id );
		if ( $calc['amount'] <= 0 ) {
			echo '<p class="xs-deposit-box">' . esc_html__( 'Liên hệ cửa hàng để đặt cọc giữ xe.', 'xs' ) . '</p>';
			return;
		}
		$hours = (int) XS_Settings::get( 'deposit_hold_hours', 24 );
		printf(
			'<p class="xs-deposit-box"><span>%1$s</span> <strong>%2$s</strong> <small>(%3$s)</small><br /><small>%4$s</small></p>',
			esc_html__( 'Đặt cọc giữ xe:', 'xs' ),
			esc_html( XS_Helpers::price( $calc['amount'] ) ),
			esc_html( rtrim( rtrim( number_format( $calc['percent'], 1, ',', '.' ), '0' ), ',' ) . '% ' . __( 'giá xe', 'xs' ) ),
			/* translators: %d: số giờ */
			esc_html( sprintf( __( 'Xe được giữ %d giờ để chờ thanh toán cọc.', 'xs' ), $hours ) )
		);
	}

	public static function render(): string {
		if ( function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) ) ) {
			return do_shortcode( '[woocommerce_checkout]' );
		}
		// Chỉ ĐỌC id xe để hiển thị; thao tác ghi luôn kiểm tra nonce.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$vid = isset( $_GET['xe'] ) ? absint( wp_unslash( $_GET['xe'] ) ) : 0;

		ob_start();
		wc_print_notices();
		if ( $vid ) {
			self::render_confirm( $vid );
		} else {
			$item = self::cart_item();
			if ( $item ) {
				self::render_checkout( $item );
			} else {
				echo '<div class="xs-empty">' . XS_Helpers::icon( 'bike', 40 ) . '<p><strong>' . esc_html__( 'Bạn chưa chọn xe để đặt cọc.', 'xs' ) . '</strong></p><a class="xs-btn xs-btn--primary" href="' . esc_url( XS_Pages::url( 'xe-may' ) ) . '">' . esc_html__( 'Xem xe máy', 'xs' ) . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}
		return (string) ob_get_clean();
	}

	private static function render_confirm( int $vid ): void {
		$user = wp_get_current_user();
		XS_Template::get(
			'deposit/confirm.php',
			array(
				'vehicle_id' => $vid,
				'can'        => XS_Deposit_Service::can_start( $vid, $user->ID ),
				'calc'       => XS_Deposit_Calculator::compute( $vid ),
				'missing'    => XS_Account::missing_profile_fields( $user->ID ),
				'user'       => $user,
				'hours'      => (int) XS_Settings::get( 'deposit_hold_hours', 24 ),
			)
		);
	}

	private static function render_checkout( array $item ): void {
		$vid  = (int) $item['xs_deposit']['vehicle_id'];
		$user = wp_get_current_user();
		$can  = XS_Deposit_Service::can_start( $vid, $user->ID );
		XS_Template::get(
			'deposit/summary.php',
			array(
				'vehicle_id' => $vid,
				'can'        => $can,
				'calc'       => XS_Deposit_Calculator::compute( $vid ),
				'hours'      => (int) XS_Settings::get( 'deposit_hold_hours', 24 ),
			)
		);
		if ( true === $can ) {
			echo do_shortcode( '[woocommerce_checkout]' ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	// ------------------------------------------------------------------ Xử lý POST (xác nhận / hủy giỏ).

	public static function handle_post(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce được kiểm tra ngay bên dưới.
		if ( is_admin() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['xs_action'] ) ) {
			return;
		}
		$action = sanitize_key( wp_unslash( $_POST['xs_action'] ) );
		// phpcs:enable
		if ( ! in_array( $action, array( 'deposit_start', 'deposit_reset' ), true ) || ! is_user_logged_in() || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		$nonce_value = isset( $_POST['xs_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['xs_nonce'] ) ) : '';
		$vid         = isset( $_POST['vehicle_id'] ) ? absint( wp_unslash( $_POST['vehicle_id'] ) ) : 0;
		$user_id     = get_current_user_id();
		$back        = add_query_arg( 'xe', $vid, XS_Pages::url( 'dat-coc' ) );

		if ( ! wp_verify_nonce( $nonce_value, 'xs_' . $action . '_' . $vid ) ) {
			wc_add_notice( __( 'Phiên làm việc đã hết hạn. Vui lòng thử lại.', 'xs' ), 'error' );
			wp_safe_redirect( XS_Pages::url( 'dat-coc' ) );
			exit;
		}

		if ( 'deposit_reset' === $action ) {
			WC()->cart->empty_cart();
			wp_safe_redirect( $vid && get_post_status( $vid ) ? get_permalink( $vid ) : XS_Pages::url( 'xe-may' ) );
			exit;
		}

		// deposit_start
		if ( empty( $_POST['xs_agree'] ) ) {
			wc_add_notice( __( 'Vui lòng đồng ý với điều khoản đặt cọc để tiếp tục.', 'xs' ), 'error' );
			wp_safe_redirect( $back );
			exit;
		}
		if ( XS_Account::missing_profile_fields( $user_id ) ) {
			wc_add_notice( __( 'Vui lòng bổ sung họ tên, số điện thoại và địa chỉ trong hồ sơ trước khi đặt cọc.', 'xs' ), 'error' );
			wp_safe_redirect( $back );
			exit;
		}
		$can = XS_Deposit_Service::can_start( $vid, $user_id );
		if ( is_wp_error( $can ) ) {
			wc_add_notice( $can->get_error_message(), 'error' );
			wp_safe_redirect( $back );
			exit;
		}

		WC()->cart->empty_cart();
		$key = WC()->cart->add_to_cart(
			(int) get_option( 'xs_deposit_product_id', 0 ),
			1,
			0,
			array(),
			array( 'xs_deposit' => array( 'vehicle_id' => $vid, 'terms_at' => time() ) )
		);
		if ( ! $key ) {
			wc_add_notice( __( 'Không thể tạo đơn đặt cọc. Vui lòng thử lại hoặc liên hệ cửa hàng.', 'xs' ), 'error' );
			wp_safe_redirect( $back );
			exit;
		}
		wp_safe_redirect( XS_Pages::url( 'dat-coc' ) );
		exit;
	}

	// ------------------------------------------------------------------ Giỏ hàng & checkout.

	/** Giá dòng cọc luôn lấy từ server; dữ liệu trong giỏ chỉ chứa id xe. */
	public static function set_prices( $cart ): void {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}
		foreach ( $cart->get_cart() as $key => $item ) {
			if ( empty( $item['xs_deposit'] ) ) {
				continue;
			}
			$calc = XS_Deposit_Calculator::compute( (int) $item['xs_deposit']['vehicle_id'] );
			if ( $calc['amount'] <= 0 ) {
				$cart->remove_cart_item( $key );
				continue;
			}
			$item['data']->set_price( $calc['amount'] );
		}
	}

	public static function cart_item_name( $name, $item ) {
		if ( ! empty( $item['xs_deposit']['vehicle_id'] ) ) {
			/* translators: %s: tên xe */
			return esc_html( sprintf( __( 'Tiền đặt cọc — %s', 'xs' ), get_the_title( (int) $item['xs_deposit']['vehicle_id'] ) ) );
		}
		return $name;
	}

	/** Checkout rút gọn: họ tên, số điện thoại, email, địa chỉ. Không giao hàng, không ghi chú. */
	public static function checkout_fields( array $fields ): array {
		$keep    = array( 'billing_first_name', 'billing_phone', 'billing_email', 'billing_address_1' );
		$billing = array_intersect_key( $fields['billing'], array_flip( $keep ) );
		if ( isset( $billing['billing_first_name'] ) ) {
			$billing['billing_first_name']['label']    = __( 'Họ và tên', 'xs' );
			$billing['billing_first_name']['class']    = array( 'form-row-wide' );
			$billing['billing_first_name']['priority'] = 10;
		}
		if ( isset( $billing['billing_phone'] ) ) {
			$billing['billing_phone']['label']    = __( 'Số điện thoại', 'xs' );
			$billing['billing_phone']['required'] = true;
			$billing['billing_phone']['class']    = array( 'form-row-wide' );
			$billing['billing_phone']['priority'] = 20;
		}
		if ( isset( $billing['billing_email'] ) ) {
			$billing['billing_email']['label']    = __( 'Email', 'xs' );
			$billing['billing_email']['class']    = array( 'form-row-wide' );
			$billing['billing_email']['priority'] = 30;
		}
		if ( isset( $billing['billing_address_1'] ) ) {
			$billing['billing_address_1']['label']       = __( 'Địa chỉ', 'xs' );
			$billing['billing_address_1']['placeholder'] = '';
			$billing['billing_address_1']['class']       = array( 'form-row-wide' );
			$billing['billing_address_1']['priority']    = 40;
		}
		$fields['billing']  = $billing;
		$fields['shipping'] = array();
		$fields['order']    = array();
		return $fields;
	}

	/**
	 * Kiểm tra lần cuối khi bấm "Xác nhận đặt cọc". Có KHÓA theo xe để hai khách không cùng đặt cọc một xe:
	 * lấy khóa → kiểm tra lại điều kiện trong khóa → tạo đơn → nhả khóa (after_order hoặc khi kết thúc request).
	 */
	public static function validate_checkout( $data, $errors ): void {
		$item = self::cart_item();
		if ( ! $item ) {
			$errors->add( 'xs_no_deposit', __( 'Giỏ đặt cọc đang trống. Vui lòng chọn xe cần đặt cọc.', 'xs' ) );
			return;
		}
		$phone = isset( $data['billing_phone'] ) ? XS_Helpers::normalize_phone( (string) $data['billing_phone'] ) : '';
		if ( '' === $phone ) {
			$errors->add( 'xs_phone', __( 'Số điện thoại không hợp lệ. Ví dụ: 0901234567.', 'xs' ) );
		}
		if ( $errors->has_errors() ) {
			return;
		}

		$vid      = (int) $item['xs_deposit']['vehicle_id'];
		$lock_key = 'deposit_' . $vid;
		if ( ! XS_Lock::acquire( $lock_key, 60 ) ) {
			$errors->add( 'xs_busy', __( 'Xe này đang được xử lý đặt cọc bởi người khác. Vui lòng thử lại sau ít phút.', 'xs' ) );
			return;
		}
		self::$held_lock = $lock_key;
		register_shutdown_function( array( __CLASS__, 'release_lock' ) );

		$can = XS_Deposit_Service::can_start( $vid, get_current_user_id() );
		if ( is_wp_error( $can ) ) {
			$errors->add( 'xs_' . $can->get_error_code(), $can->get_error_message() );
			self::release_lock();
		}
	}

	public static function release_lock(): void {
		if ( null !== self::$held_lock ) {
			XS_Lock::release( self::$held_lock );
			self::$held_lock = null;
		}
	}

	public static function create_order_meta( $order, $data ): void {
		$item = self::cart_item();
		if ( ! $item ) {
			return;
		}
		$vid  = (int) $item['xs_deposit']['vehicle_id'];
		$calc = XS_Deposit_Calculator::compute( $vid );
		$hold = max( 1, (int) XS_Settings::get( 'deposit_hold_hours', 24 ) );

		$order->update_meta_data( '_xs_is_deposit', '1' );
		$order->update_meta_data( '_xs_vehicle_id', $vid );
		$order->update_meta_data( '_xs_vehicle_price', $calc['price'] );
		$order->update_meta_data( '_xs_deposit_percent', $calc['percent'] );
		$order->update_meta_data( '_xs_deposit_amount', $calc['amount'] );
		$order->update_meta_data( '_xs_deposit_expires_at', time() + $hold * HOUR_IN_SECONDS );
		$order->update_meta_data( '_xs_terms_accepted_at', (int) ( $item['xs_deposit']['terms_at'] ?? 0 ) );
		$order->set_billing_country( 'VN' );
	}

	public static function line_item( $order_item, $cart_item_key, $values ): void {
		if ( empty( $values['xs_deposit']['vehicle_id'] ) ) {
			return;
		}
		$vid = (int) $values['xs_deposit']['vehicle_id'];
		/* translators: %s: tên xe */
		$order_item->set_name( sprintf( __( 'Tiền đặt cọc — %s', 'xs' ), get_the_title( $vid ) ) );
		$order_item->add_meta_data( __( 'Xe', 'xs' ), get_the_title( $vid ), true );
		$order_item->add_meta_data( '_xs_vehicle_id', $vid, true );
	}

	/** Đơn đã được tạo: giữ chỗ xe cho khách và nhả khóa. */
	public static function after_order( $order_id, $posted, $order ): void {
		if ( XS_Deposit_Service::is_deposit_order( $order ) ) {
			XS_Deposit_Service::hold_vehicle( XS_Deposit_Service::vehicle_id( $order ), $order );
		}
		self::release_lock();
	}

	public static function thankyou_text( $text, $order ) {
		if ( ! XS_Deposit_Service::is_deposit_order( $order ) ) {
			return $text;
		}
		$until = (int) $order->get_meta( '_xs_deposit_expires_at', true );
		if ( in_array( $order->get_status(), XS_Deposit_Service::CONFIRMED_STATUSES, true ) ) {
			return __( 'Cảm ơn bạn. Cửa hàng đã nhận tiền đặt cọc. Vui lòng đến showroom để hoàn tất mua bán.', 'xs' );
		}
		/* translators: %s: thời hạn thanh toán */
		return sprintf( __( 'Cảm ơn bạn. Xe đang được giữ đến %s. Vui lòng hoàn tất chuyển khoản tiền cọc trước thời hạn này, nếu không đơn sẽ tự hủy.', 'xs' ), wp_date( 'H:i d/m/Y', $until ) );
	}

	// ------------------------------------------------------------------ Danh sách đơn của khách.

	public static function orders_columns( array $columns ): array {
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'order-number' === $key ) {
				$out['xs-vehicle'] = __( 'Xe', 'xs' );
			}
		}
		return $out;
	}

	public static function orders_column_vehicle( $order ): void {
		$vid = XS_Deposit_Service::vehicle_id( $order );
		if ( $vid && get_post_status( $vid ) ) {
			echo '<a href="' . esc_url( get_permalink( $vid ) ) . '">' . esc_html( get_the_title( $vid ) ) . '</a>';
		} else {
			echo '&mdash;';
		}
	}
}
