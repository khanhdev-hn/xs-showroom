<?php
// File: xs-showroom/includes/services/class-xs-payment-setup.php
defined( 'ABSPATH' ) || exit;

/**
 * Thanh toán tiền cọc.
 *  - Mặc định: chuyển khoản ngân hàng của WooCommerce (BACS). Thông tin tài khoản trong plugin chỉ là CHỖ TRỐNG:
 *    chủ cửa hàng phải điền tài khoản thật ở WooCommerce → Cài đặt → Thanh toán → Chuyển khoản ngân hàng.
 *  - Cổng "Thanh toán thử (giả lập)": chỉ để thử nghiệm luồng tự xác nhận; TẮT mặc định.
 *  - Cổng thật (VNPay, MoMo, PayOS...) chưa tích hợp: cắm thêm sau bằng plugin cổng thanh toán tương thích WooCommerce.
 */
final class XS_Payment_Setup {

	public static function init(): void {
		add_filter( 'woocommerce_payment_gateways', array( __CLASS__, 'register_gateways' ) );
		add_filter( 'wc_order_statuses', array( __CLASS__, 'status_labels' ) );
	}

	public static function register_gateways( array $gateways ): array {
		$gateways[] = 'XS_Gateway_Sandbox';
		return $gateways;
	}

	/** Đổi tên trạng thái đơn cho đúng nghiệp vụ đặt cọc (áp dụng cả trong admin và tài khoản khách). */
	public static function status_labels( array $statuses ): array {
		$map = array(
			'wc-pending'    => __( 'Chờ thanh toán cọc', 'xs' ),
			'wc-on-hold'    => __( 'Chờ xác nhận chuyển khoản', 'xs' ),
			'wc-processing' => __( 'Đã nhận cọc', 'xs' ),
			'wc-completed'  => __( 'Hoàn tất (đã bán)', 'xs' ),
			'wc-cancelled'  => __( 'Đã hủy', 'xs' ),
			'wc-refunded'   => __( 'Đã hoàn cọc', 'xs' ),
			'wc-failed'     => __( 'Thanh toán thất bại', 'xs' ),
		);
		foreach ( $map as $key => $label ) {
			if ( isset( $statuses[ $key ] ) ) {
				$statuses[ $key ] = $label;
			}
		}
		return $statuses;
	}

	/** Đặt mặc định chuyển khoản (chỉ khi chủ cửa hàng chưa tự cấu hình). Gọi khi kích hoạt và khi nâng cấp. */
	public static function configure(): void {
		$bacs = get_option( 'woocommerce_bacs_settings' );
		if ( ! is_array( $bacs ) || empty( $bacs ) ) {
			update_option(
				'woocommerce_bacs_settings',
				array(
					'enabled'      => 'yes',
					'title'        => 'Chuyển khoản ngân hàng',
					'description'  => 'Chuyển khoản tiền đặt cọc theo thông tin bên dưới. Xe được giữ trong thời hạn thanh toán.',
					'instructions' => 'Vui lòng chuyển khoản đúng số tiền cọc, nội dung ghi: mã đơn + họ tên. Cửa hàng sẽ xác nhận sau khi nhận được tiền.',
				)
			);
		}
		$accounts = get_option( 'woocommerce_bacs_accounts' );
		if ( empty( $accounts ) ) {
			update_option(
				'woocommerce_bacs_accounts',
				array(
					array(
						'account_name'   => '[CẦN CẤU HÌNH] Tên chủ tài khoản',
						'account_number' => '[CẦN CẤU HÌNH] Số tài khoản',
						'bank_name'      => '[CẦN CẤU HÌNH] Ngân hàng',
						'sort_code'      => '',
						'iban'           => '',
						'bic'            => '',
					),
				)
			);
		}
	}
}
