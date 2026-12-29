<?php
// File: xs-showroom/includes/services/class-xs-gateway-sandbox.php
defined( 'ABSPATH' ) || exit;

/**
 * Cổng thanh toán GIẢ LẬP để thử luồng "thanh toán thành công → tự xác nhận cọc".
 * Không thu tiền thật. Mặc định TẮT; chỉ bật ở môi trường thử nghiệm
 * (WooCommerce → Cài đặt → Thanh toán → "XeNgon — Thanh toán thử").
 */
class XS_Gateway_Sandbox extends WC_Payment_Gateway {

	public function __construct() {
		$this->id                 = 'xs_sandbox';
		$this->method_title       = 'XeNgon — Thanh toán thử (giả lập)';
		$this->method_description = 'CHỈ DÙNG ĐỂ THỬ NGHIỆM: đơn được đánh dấu đã thanh toán ngay, không thu tiền thật. Tắt cổng này trước khi chạy thật.';
		$this->has_fields         = false;
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();
		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );
		$this->enabled     = $this->get_option( 'enabled' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	public function init_form_fields(): void {
		$this->form_fields = array(
			'enabled'     => array( 'title' => 'Bật/tắt', 'type' => 'checkbox', 'label' => 'Bật cổng thanh toán thử', 'default' => 'no' ),
			'title'       => array( 'title' => 'Tiêu đề', 'type' => 'text', 'default' => 'Thanh toán thử (giả lập)' ),
			'description' => array( 'title' => 'Mô tả', 'type' => 'textarea', 'default' => 'Chế độ thử nghiệm: không thu tiền thật.' ),
		);
	}

	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return array( 'result' => 'failure' );
		}
		$order->payment_complete(); // → processing → XS_Deposit_Service::confirm().
		$order->add_order_note( 'Thanh toán thử (giả lập) — không có giao dịch thật.' );
		WC()->cart->empty_cart();
		return array( 'result' => 'success', 'redirect' => $this->get_return_url( $order ) );
	}
}
