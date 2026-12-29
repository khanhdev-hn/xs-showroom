<?php
// File: xs-showroom/includes/frontend/class-xs-vehicle-page.php
defined( 'ABSPATH' ) || exit;

/** Trang chi tiết xe (S4): nạp template riêng và dựng danh sách nút hành động. */
final class XS_Vehicle_Page {

	public static function init(): void {
		add_filter( 'template_include', array( __CLASS__, 'template' ), 99 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	public static function template( string $template ): string {
		if ( is_singular( 'product' ) && XS_Vehicle::is_vehicle( (int) get_queried_object_id() ) ) {
			return XS_Template::locate( 'single-vehicle.php' );
		}
		return $template;
	}

	public static function body_class( array $classes ): array {
		if ( is_singular( 'product' ) && XS_Vehicle::is_vehicle( (int) get_queried_object_id() ) ) {
			$classes[] = 'xs-vehicle-page';
		}
		return $classes;
	}

	/**
	 * Các nút hành động. Nút có 'soon' => true sẽ do giai đoạn sau kích hoạt (qua filter xs_vehicle_actions).
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function actions( int $id ): array {
		$status = XS_Vehicle::status( $id );
		$phone  = (string) XS_Settings::get( 'phone' );
		$zalo   = (string) ( XS_Settings::get( 'zalo' ) ?: $phone );

		$deposit_label = __( 'Đặt cọc', 'xs' );
		if ( XS_Vehicle_Status::DEPOSITED === $status ) {
			$deposit_label = __( 'Đã có người đặt cọc', 'xs' );
		} elseif ( XS_Vehicle_Status::SOLD === $status ) {
			$deposit_label = __( 'Xe đã bán', 'xs' );
		}

		$actions = array(
			'deposit'  => array(
				'label'    => $deposit_label,
				'icon'     => 'check',
				'class'    => 'xs-btn--primary',
				'disabled' => XS_Vehicle_Status::AVAILABLE !== $status,
				'url'      => add_query_arg( 'xe', $id, XS_Pages::url( 'dat-coc' ) ),
				'soon'     => true,
			),
			'consult'  => array( 'label' => __( 'Nhận tư vấn', 'xs' ), 'icon' => 'phone', 'class' => 'xs-btn--outline', 'url' => add_query_arg( 'xe', $id, XS_Pages::url( 'lien-he' ) ) ),
			'visit'    => array( 'label' => __( 'Đặt lịch xem xe', 'xs' ), 'icon' => 'pin', 'class' => 'xs-btn--outline', 'url' => add_query_arg( 'xe', $id, XS_Pages::url( 'dat-lich-xem-xe' ) ), 'disabled' => XS_Vehicle_Status::AVAILABLE !== $status ),
			'message'  => array( 'label' => __( 'Nhắn tin cho cửa hàng', 'xs' ), 'icon' => 'chat', 'class' => 'xs-btn--outline', 'url' => '#', 'data' => array( 'xs-message-vehicle' => (string) $id ) ),
		);
		if ( $phone ) {
			$actions['call'] = array( 'label' => __( 'Gọi', 'xs' ), 'icon' => 'phone', 'class' => 'xs-btn--outline', 'url' => XS_Helpers::tel_url( $phone ) );
		}
		if ( $zalo && XS_Helpers::zalo_url( $zalo ) ) {
			$actions['zalo'] = array( 'label' => 'Zalo', 'icon' => 'zalo', 'class' => 'xs-btn--outline', 'url' => XS_Helpers::zalo_url( $zalo ), 'external' => true );
		}
		$actions['favorite'] = array( 'label' => __( 'Yêu thích', 'xs' ), 'icon' => 'heart', 'class' => 'xs-btn--ghost xs-favorite-btn', 'url' => '#', 'is_favorite' => true );

		return apply_filters( 'xs_vehicle_actions', $actions, $id );
	}
}
