<?php
// File: xs-showroom/includes/services/class-xs-deposit-service.php
defined( 'ABSPATH' ) || exit;

/**
 * Nghiệp vụ đặt cọc. Tiền cọc lưu trong ĐƠN HÀNG WooCommerce (order meta, dùng CRUD API — tương thích HPOS):
 *   _xs_is_deposit, _xs_vehicle_id, _xs_vehicle_price, _xs_deposit_percent, _xs_deposit_amount,
 *   _xs_deposit_expires_at, _xs_terms_accepted_at, _xs_deposit_confirmed_at, _xs_cancel_reason, _xs_refund_note.
 *
 * Vòng đời:
 *   Tạo đơn (chờ thanh toán) → xe được "giữ chỗ" (meta _xs_hold_* trên xe, xe vẫn "Còn xe" nhưng người khác không đặt cọc được)
 *   → đơn chuyển processing/completed = ĐÃ NHẬN CỌC → xe chuyển "Đã đặt cọc"
 *   → đơn bị hủy/quá hạn/hoàn cọc → xe về "Còn xe".
 */
final class XS_Deposit_Service {

	/** Đơn đang "chiếm" xe. */
	public const ACTIVE_STATUSES   = array( 'pending', 'on-hold', 'processing', 'completed' );
	public const AWAITING_STATUSES = array( 'pending', 'on-hold' );
	public const CONFIRMED_STATUSES = array( 'processing', 'completed' );

	public static function init(): void {
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'on_status_changed' ), 20, 4 );
	}

	public static function is_deposit_order( $order ): bool {
		return $order instanceof WC_Order && '1' === (string) $order->get_meta( '_xs_is_deposit', true );
	}

	public static function vehicle_id( WC_Order $order ): int {
		return (int) $order->get_meta( '_xs_vehicle_id', true );
	}

	/** Đơn cọc đang chiếm xe (chờ thanh toán hoặc đã nhận cọc), trừ đơn $exclude. */
	public static function active_order_for_vehicle( int $vehicle_id, int $exclude = 0 ): ?WC_Order {
		$args = array(
			'limit'      => 1,
			'status'     => self::ACTIVE_STATUSES,
			'return'     => 'objects',
			'orderby'    => 'date',
			'order'      => 'DESC',
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => '_xs_is_deposit', 'value' => '1' ),
				array( 'key' => '_xs_vehicle_id', 'value' => $vehicle_id ),
			),
		);
		if ( $exclude ) {
			$args['exclude'] = array( $exclude );
		}
		$orders = wc_get_orders( $args );
		return $orders ? $orders[0] : null;
	}

	// ------------------------------------------------------------------ Giữ chỗ.

	public static function hold_vehicle( int $vehicle_id, WC_Order $order ): void {
		update_post_meta( $vehicle_id, '_xs_hold_order_id', $order->get_id() );
		update_post_meta( $vehicle_id, '_xs_hold_until', (int) $order->get_meta( '_xs_deposit_expires_at', true ) );
	}

	public static function release_hold( int $vehicle_id ): void {
		delete_post_meta( $vehicle_id, '_xs_hold_order_id' );
		delete_post_meta( $vehicle_id, '_xs_hold_until' );
	}

	/** Thông tin giữ chỗ còn hiệu lực (đọc nhanh từ meta của xe) hoặc null. */
	public static function hold_info( int $vehicle_id ): ?array {
		$until = (int) get_post_meta( $vehicle_id, '_xs_hold_until', true );
		$oid   = (int) get_post_meta( $vehicle_id, '_xs_hold_order_id', true );
		if ( $oid && $until > time() ) {
			return array( 'order_id' => $oid, 'until' => $until );
		}
		return null;
	}

	// ------------------------------------------------------------------ Điều kiện đặt cọc.

	/**
	 * Kiểm tra khách có thể bắt đầu đặt cọc xe này không.
	 *
	 * @return true|WP_Error  Mã lỗi: invalid, unavailable, no_price, mine, taken.
	 */
	public static function can_start( int $vehicle_id, int $user_id ) {
		if ( ! $vehicle_id || 'publish' !== get_post_status( $vehicle_id ) || ! XS_Vehicle::is_vehicle( $vehicle_id ) ) {
			return new WP_Error( 'invalid', __( 'Không tìm thấy xe này.', 'xs' ) );
		}
		if ( XS_Vehicle_Status::AVAILABLE !== XS_Vehicle::status( $vehicle_id ) ) {
			return new WP_Error( 'unavailable', __( 'Xe này không còn nhận đặt cọc (đã có người đặt cọc hoặc đã bán).', 'xs' ) );
		}
		if ( XS_Deposit_Calculator::compute( $vehicle_id )['amount'] <= 0 ) {
			return new WP_Error( 'no_price', __( 'Xe này chưa thể đặt cọc trực tuyến. Vui lòng liên hệ cửa hàng.', 'xs' ) );
		}
		$active = self::active_order_for_vehicle( $vehicle_id );
		if ( $active ) {
			if ( (int) $active->get_customer_id() === $user_id ) {
				return new WP_Error( 'mine', __( 'Bạn đã có đơn đặt cọc cho xe này. Vui lòng xem trong mục "Đơn đặt cọc" của tài khoản.', 'xs' ) );
			}
			return new WP_Error( 'taken', __( 'Xe này đang có người đặt cọc. Vui lòng chọn xe khác hoặc liên hệ cửa hàng.', 'xs' ) );
		}
		return true;
	}

	// ------------------------------------------------------------------ Chuyển trạng thái đơn.

	public static function on_status_changed( $order_id, $from, $to, $order ): void {
		if ( ! self::is_deposit_order( $order ) ) {
			return;
		}
		if ( in_array( $to, self::CONFIRMED_STATUSES, true ) ) {
			self::confirm( $order );
		} elseif ( in_array( $to, array( 'cancelled', 'failed', 'refunded', 'trash' ), true ) ) {
			self::release( $order, $to );
		}
	}

	/** Đã nhận cọc: xe → "Đã đặt cọc", gửi email. Idempotent (chạy lại không gửi trùng). */
	public static function confirm( WC_Order $order ): void {
		if ( $order->get_meta( '_xs_deposit_confirmed_at', true ) ) {
			return;
		}
		$vid = self::vehicle_id( $order );
		$order->update_meta_data( '_xs_deposit_confirmed_at', time() );
		$order->save();

		if ( $vid ) {
			self::release_hold( $vid );
			if ( XS_Vehicle_Status::AVAILABLE === XS_Vehicle::status( $vid ) ) {
				XS_Vehicle_Status::set( $vid, XS_Vehicle_Status::DEPOSITED, 'deposit_confirmed:#' . $order->get_id() );
				update_post_meta( $vid, '_xs_deposit_order_id', $order->get_id() );
			}
		}
		XS_Logger::log( 'deposit_confirmed', 'order', $order->get_id(), array( 'vehicle_id' => $vid ) );
		self::email_confirmed( $order );
	}

	/** Đơn bị hủy/thất bại/hoàn cọc: trả xe về "Còn xe" nếu xe đang giữ bởi đơn này. */
	private static function release( WC_Order $order, string $to ): void {
		$vid = self::vehicle_id( $order );
		if ( $vid ) {
			if ( (int) get_post_meta( $vid, '_xs_hold_order_id', true ) === $order->get_id() ) {
				self::release_hold( $vid );
			}
			if ( (int) get_post_meta( $vid, '_xs_deposit_order_id', true ) === $order->get_id() ) {
				delete_post_meta( $vid, '_xs_deposit_order_id' );
				if ( XS_Vehicle_Status::DEPOSITED === XS_Vehicle::status( $vid ) ) {
					XS_Vehicle_Status::set( $vid, XS_Vehicle_Status::AVAILABLE, 'deposit_' . $to . ':#' . $order->get_id() );
				}
			}
		}
		XS_Logger::log( 'deposit_' . $to, 'order', $order->get_id(), array( 'vehicle_id' => $vid, 'reason' => (string) $order->get_meta( '_xs_cancel_reason', true ) ) );
		if ( 'cancelled' === $to ) {
			self::email_cancelled( $order );
		}
	}

	// ------------------------------------------------------------------ Thao tác của chủ cửa hàng.

	public static function staff_confirm( WC_Order $order ): void {
		if ( in_array( $order->get_status(), self::AWAITING_STATUSES, true ) ) {
			$order->update_status( 'processing', __( 'Chủ cửa hàng xác nhận đã nhận tiền cọc.', 'xs' ) ); // → on_status_changed → confirm().
		}
	}

	public static function cancel( WC_Order $order, string $reason ): void {
		$order->update_meta_data( '_xs_cancel_reason', $reason );
		$order->save();
		$order->update_status( 'cancelled', $reason );
	}

	/** Ghi nhận hoàn cọc (hệ thống KHÔNG chuyển tiền; chủ cửa hàng hoàn tiền thủ công). */
	public static function mark_refunded( WC_Order $order, string $note ): void {
		$order->update_meta_data( '_xs_refund_note', $note );
		$order->update_meta_data( '_xs_refunded_at', time() );
		$order->save();
		$order->update_status( 'refunded', $note );
	}

	/** Đã bán: đơn hoàn tất, xe "Đã bán". */
	public static function mark_sold( WC_Order $order ): void {
		if ( 'completed' !== $order->get_status() ) {
			$order->update_status( 'completed', __( 'Đã bán xe, hoàn tất giao dịch tại showroom.', 'xs' ) );
		}
		$vid = self::vehicle_id( $order );
		if ( $vid ) {
			XS_Vehicle_Status::set( $vid, XS_Vehicle_Status::SOLD, 'sold:#' . $order->get_id() );
			self::release_hold( $vid );
		}
	}

	/** Cron: hủy đơn chưa thanh toán quá hạn và trả xe về "Còn xe". */
	public static function expire_overdue(): void {
		$orders = wc_get_orders(
			array(
				'limit'      => 50,
				'status'     => self::AWAITING_STATUSES,
				'return'     => 'objects',
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'key' => '_xs_is_deposit', 'value' => '1' ),
					array( 'key' => '_xs_deposit_expires_at', 'value' => time(), 'compare' => '<', 'type' => 'NUMERIC' ),
				),
			)
		);
		foreach ( $orders as $order ) {
			self::cancel( $order, __( 'Quá hạn thanh toán tiền cọc.', 'xs' ) );
		}
	}

	// ------------------------------------------------------------------ Email.

	private static function order_rows( WC_Order $order ): array {
		$vid = self::vehicle_id( $order );
		return array(
			__( 'Mã đơn', 'xs' )     => '#' . $order->get_order_number(),
			__( 'Xe', 'xs' )         => $vid ? get_the_title( $vid ) : '',
			__( 'Giá xe', 'xs' )     => XS_Helpers::price( (float) $order->get_meta( '_xs_vehicle_price', true ) ),
			__( 'Tỷ lệ cọc', 'xs' ) => rtrim( rtrim( number_format( (float) $order->get_meta( '_xs_deposit_percent', true ), 1, ',', '.' ), '0' ), ',' ) . '%',
			__( 'Tiền cọc', 'xs' )   => XS_Helpers::price( (float) $order->get_meta( '_xs_deposit_amount', true ) ),
		);
	}

	private static function email_confirmed( WC_Order $order ): void {
		$rows = self::order_rows( $order );
		$name = trim( $order->get_billing_first_name() );

		$body = XS_Mailer::p( sprintf( /* translators: %s: họ tên */ __( 'Xin chào %s, cửa hàng đã nhận tiền đặt cọc của bạn. Xe được giữ cho bạn; vui lòng đến showroom để hoàn tất mua bán.', 'xs' ), $name ) )
			. XS_Mailer::rows( $rows )
			. XS_Mailer::button( $order->get_view_order_url(), __( 'Xem đơn đặt cọc', 'xs' ) );
		XS_Mailer::send( (string) $order->get_billing_email(), __( 'Đã nhận tiền đặt cọc', 'xs' ), __( 'Đã nhận tiền đặt cọc', 'xs' ), $body );

		$shop_rows = $rows + array( __( 'Khách', 'xs' ) => $name, __( 'Điện thoại', 'xs' ) => $order->get_billing_phone() );
		$shop_body = XS_Mailer::p( __( 'Một đơn đặt cọc đã được xác nhận. Xe đã chuyển sang trạng thái "Đã đặt cọc".', 'xs' ) )
			. XS_Mailer::rows( $shop_rows )
			. XS_Mailer::button( admin_url( 'admin.php?page=xs-deposits' ), __( 'Mở quản lý đặt cọc', 'xs' ) );
		XS_Mailer::send( XS_Mailer::shop_email(), __( 'Đơn đặt cọc đã xác nhận', 'xs' ), __( 'Đơn đặt cọc đã xác nhận', 'xs' ), $shop_body );
	}

	private static function email_cancelled( WC_Order $order ): void {
		$reason = (string) $order->get_meta( '_xs_cancel_reason', true );
		$body   = XS_Mailer::p( __( 'Đơn đặt cọc của bạn đã được hủy.', 'xs' ) )
			. XS_Mailer::rows( self::order_rows( $order ) + ( $reason ? array( __( 'Lý do', 'xs' ) => $reason ) : array() ) )
			. XS_Mailer::p( __( 'Nếu bạn đã chuyển tiền, vui lòng liên hệ cửa hàng để được hỗ trợ.', 'xs' ) );
		XS_Mailer::send( (string) $order->get_billing_email(), __( 'Đơn đặt cọc đã hủy', 'xs' ), __( 'Đơn đặt cọc đã hủy', 'xs' ), $body );
	}
}
