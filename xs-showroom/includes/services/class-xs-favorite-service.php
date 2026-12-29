<?php
// File: xs-showroom/includes/services/class-xs-favorite-service.php
defined( 'ABSPATH' ) || exit;

/** S12 — Yêu thích. Bảng xs_favorites (UNIQUE user_id+product_id). Khách vãng lai dùng localStorage, gộp khi đăng nhập. */
final class XS_Favorite_Service {

	public static function ids_for_user( int $user_id ): array {
		global $wpdb;
		$rows = $wpdb->get_col( $wpdb->prepare( 'SELECT product_id FROM ' . XS_DB::table( 'favorites' ) . ' WHERE user_id = %d ORDER BY id DESC', $user_id ) ); // phpcs:ignore WordPress.DB
		return array_map( 'intval', $rows ?: array() );
	}

	public static function is_favorite( int $user_id, int $product_id ): bool {
		global $wpdb;
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM ' . XS_DB::table( 'favorites' ) . ' WHERE user_id = %d AND product_id = %d', $user_id, $product_id ) ); // phpcs:ignore WordPress.DB
	}

	public static function add( int $user_id, int $product_id ): bool {
		if ( 'product' !== get_post_type( $product_id ) ) {
			return false;
		}
		global $wpdb;
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'INSERT IGNORE INTO ' . XS_DB::table( 'favorites' ) . ' (user_id, product_id, created_at) VALUES (%d, %d, %s)',
				$user_id,
				$product_id,
				gmdate( 'Y-m-d H:i:s' )
			)
		);
		return true;
	}

	public static function remove( int $user_id, int $product_id ): void {
		global $wpdb;
		$wpdb->delete( XS_DB::table( 'favorites' ), array( 'user_id' => $user_id, 'product_id' => $product_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/** Gộp danh sách id (từ localStorage của khách vãng lai) vào tài khoản sau khi đăng nhập. */
	public static function merge( int $user_id, array $product_ids ): void {
		foreach ( array_slice( array_unique( array_map( 'absint', $product_ids ) ), 0, 200 ) as $pid ) {
			if ( $pid ) {
				self::add( $user_id, $pid );
			}
		}
	}
}
