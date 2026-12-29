<?php
// File: xs-showroom/includes/rest/class-xs-rest-appointments.php
defined( 'ABSPATH' ) || exit;

/** REST: GET /xs/v1/slots?date=YYYY-MM-DD&type=xem_xe — khung giờ còn chỗ (cần đăng nhập + REST nonce). */
final class XS_Rest_Appointments {

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes(): void {
		register_rest_route(
			'xs/v1',
			'/slots',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_slots' ),
				'permission_callback' => static fn() => is_user_logged_in(),
				'args'                => array(
					'date' => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
					'type' => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_key' ),
				),
			)
		);
	}

	public static function get_slots( WP_REST_Request $req ) {
		$type = (string) $req->get_param( 'type' );
		$date = (string) $req->get_param( 'date' );
		if ( ! isset( XS_Schedule::types()[ $type ] ) ) {
			return new WP_Error( 'xs_type', __( 'Loại lịch hẹn không hợp lệ.', 'xs' ), array( 'status' => 400 ) );
		}
		$valid = XS_Schedule::validate_date( $date );
		if ( is_wp_error( $valid ) ) {
			return new WP_REST_Response( array( 'open' => false, 'message' => $valid->get_error_message(), 'slots' => array() ) );
		}
		$slots = array_map(
			static fn( $s ) => array(
				'start'     => $s['start'],
				'end'       => $s['end'],
				'remaining' => $s['remaining'],
				'bookable'  => $s['bookable'],
			),
			XS_Schedule::slots( $date, $type )
		);
		return new WP_REST_Response( array( 'open' => true, 'message' => '', 'date' => $date, 'slots' => $slots ) );
	}
}
