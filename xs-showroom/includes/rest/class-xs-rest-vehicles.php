<?php
// File: xs-showroom/includes/rest/class-xs-rest-vehicles.php
defined( 'ABSPATH' ) || exit;

/** REST công khai (chỉ đọc): GET /wp-json/xs/v1/vehicles trả về HTML kết quả lọc. */
final class XS_Rest_Vehicles {

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes(): void {
		$args = array();
		foreach ( array( 'q', 'hang', 'dong', 'loai', 'tinh_trang', 'mau', 'nam_tu', 'nam_den', 'km_max', 'gia', 'gia_tu', 'gia_den', 'cc', 'con_hang', 'sap_xep', 'trang' ) as $key ) {
			$args[ $key ] = array(
				'type'              => 'string',
				'required'          => false,
				'sanitize_callback' => 'sanitize_text_field',
			);
		}
		register_rest_route(
			'xs/v1',
			'/vehicles',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_vehicles' ),
				'permission_callback' => '__return_true', // Dữ liệu danh mục xe là công khai.
				'args'                => $args,
			)
		);
	}

	public static function get_vehicles( WP_REST_Request $request ): WP_REST_Response {
		$params = XS_Vehicle_Query::params_from( $request->get_query_params() );
		$query  = XS_Vehicle_Query::run( $params );
		$html   = XS_Template::render(
			'vehicle/results.php',
			array(
				'params'   => $params,
				'query'    => $query,
				'page_url' => XS_Pages::url( 'xe-may' ),
			)
		);
		wp_reset_postdata();
		return new WP_REST_Response(
			array(
				'html'  => $html,
				'total' => (int) $query->found_posts,
				'pages' => (int) $query->max_num_pages,
			)
		);
	}
}
