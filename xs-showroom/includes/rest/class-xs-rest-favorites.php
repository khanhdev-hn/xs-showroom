<?php
// File: xs-showroom/includes/rest/class-xs-rest-favorites.php
defined( 'ABSPATH' ) || exit;

/** REST cho Yêu thích (S12). Chỉ thao tác trên danh sách của NGƯỜI ĐANG ĐĂNG NHẬP. */
final class XS_Rest_Favorites {

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes(): void {
		$logged_in = static fn() => is_user_logged_in();

		register_rest_route( 'xs/v1', '/favorites', array( 'methods' => WP_REST_Server::READABLE, 'callback' => array( __CLASS__, 'list_favorites' ), 'permission_callback' => $logged_in ) );

		register_rest_route(
			'xs/v1',
			'/favorites',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'toggle' ),
				'permission_callback' => $logged_in,
				'args'                => array(
					'product_id' => array( 'type' => 'integer', 'required' => true ),
					'state'      => array( 'type' => 'boolean', 'required' => true ),
				),
			)
		);

		register_rest_route(
			'xs/v1',
			'/favorites/merge',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'merge' ),
				'permission_callback' => $logged_in,
				'args'                => array( 'ids' => array( 'type' => 'array', 'required' => true ) ),
			)
		);
	}

	public static function list_favorites(): WP_REST_Response {
		return new WP_REST_Response( array( 'ids' => XS_Favorite_Service::ids_for_user( get_current_user_id() ) ) );
	}

	public static function toggle( WP_REST_Request $req ): WP_REST_Response {
		$pid   = absint( $req->get_param( 'product_id' ) );
		$state = (bool) $req->get_param( 'state' );
		$uid   = get_current_user_id();
		$state ? XS_Favorite_Service::add( $uid, $pid ) : XS_Favorite_Service::remove( $uid, $pid );
		return new WP_REST_Response( array( 'ok' => true, 'favorite' => $state ) );
	}

	public static function merge( WP_REST_Request $req ): WP_REST_Response {
		$ids = (array) $req->get_param( 'ids' );
		XS_Favorite_Service::merge( get_current_user_id(), array_map( 'absint', $ids ) );
		return new WP_REST_Response( array( 'ids' => XS_Favorite_Service::ids_for_user( get_current_user_id() ) ) );
	}
}
