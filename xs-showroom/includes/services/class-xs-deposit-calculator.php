<?php
// File: xs-showroom/includes/services/class-xs-deposit-calculator.php
defined( 'ABSPATH' ) || exit;

/**
 * Tính tiền đặt cọc TẠI SERVER: số tiền = giá xe × tỷ lệ %, làm tròn theo quy tắc trong Cài đặt.
 * Không bao giờ nhận số tiền/tỷ lệ từ trình duyệt.
 */
final class XS_Deposit_Calculator {

	/** Tỷ lệ áp dụng cho xe: ưu tiên tỷ lệ riêng của xe, nếu trống dùng tỷ lệ mặc định. */
	public static function percent_for( int $vehicle_id ): float {
		$own = get_post_meta( $vehicle_id, '_xs_deposit_percent', true );
		if ( '' !== $own && is_numeric( $own ) ) {
			return min( 100, max( 0, (float) $own ) );
		}
		return min( 100, max( 0, (float) XS_Settings::get( 'deposit_percent', 10 ) ) );
	}

	/**
	 * @return array{price:float,percent:float,amount:int,rounding:int}
	 * amount = 0 nghĩa là xe chưa thể đặt cọc (chưa có giá hoặc tỷ lệ = 0).
	 */
	public static function compute( int $vehicle_id ): array {
		$price    = XS_Vehicle::price( $vehicle_id );
		$percent  = self::percent_for( $vehicle_id );
		$rounding = max( 1, (int) XS_Settings::get( 'deposit_rounding', 1000 ) );
		$amount   = 0;

		if ( $price > 0 && $percent > 0 ) {
			$raw    = $price * $percent / 100;
			$amount = (int) ( round( $raw / $rounding ) * $rounding );
			if ( $amount <= 0 ) {
				$amount = $rounding; // Không để tiền cọc về 0 do làm tròn.
			}
			$amount = (int) min( $amount, $price ); // Không vượt quá giá xe.
		}
		return array( 'price' => $price, 'percent' => $percent, 'amount' => $amount, 'rounding' => $rounding );
	}
}
