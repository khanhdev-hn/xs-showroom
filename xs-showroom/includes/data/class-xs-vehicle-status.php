<?php
// File: xs-showroom/includes/data/class-xs-vehicle-status.php
defined( 'ABSPATH' ) || exit;

/**
 * Dịch vụ trạng thái xe. TRẠNG THÁI LÀ NGUỒN SỰ THẬT:
 * xe cũ luôn quản lý tồn kho số lượng 1 — available → tồn 1 (còn hàng); deposited/sold → tồn 0 (hết hàng).
 * Xe mới: chỉ ghi trạng thái, không ép tồn kho (chủ cửa hàng có thể có nhiều xe cùng mẫu).
 */
final class XS_Vehicle_Status {

	public const AVAILABLE = 'available';
	public const DEPOSITED = 'deposited';
	public const SOLD      = 'sold';

	private static bool $syncing = false;

	public static function labels(): array {
		return array(
			self::AVAILABLE => __( 'Còn xe', 'xs' ),
			self::DEPOSITED => __( 'Đã đặt cọc', 'xs' ),
			self::SOLD      => __( 'Đã bán', 'xs' ),
		);
	}

	/**
	 * Đặt trạng thái xe (dùng chung cho meta box, đặt cọc, cron hủy cọc ở giai đoạn 2).
	 */
	public static function set( int $product_id, string $status, string $reason = '' ): bool {
		if ( ! isset( self::labels()[ $status ] ) || self::$syncing ) {
			return false;
		}
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return false;
		}

		self::$syncing = true;
		$old           = (string) $product->get_meta( '_xs_status', true );

		$product->update_meta_data( '_xs_status', $status );
		if ( XS_Vehicle::is_used( $product_id ) ) {
			$in_stock = ( self::AVAILABLE === $status );
			$product->set_manage_stock( true );
			$product->set_backorders( 'no' );
			$product->set_stock_quantity( $in_stock ? 1 : 0 );
			$product->set_stock_status( $in_stock ? 'instock' : 'outofstock' );
		}
		$product->save();
		self::$syncing = false;

		if ( $old !== $status ) {
			XS_Logger::log( 'vehicle_status_changed', 'product', $product_id, array( 'from' => $old, 'to' => $status, 'reason' => $reason ) );
		}
		return true;
	}
}
