<?php
// File: xs-showroom/includes/services/class-xs-customer-vehicle-service.php
defined( 'ABSPATH' ) || exit;

/** S8 "Xe của tôi" — bảng xs_customer_vehicles. Không giới hạn số xe mỗi khách. */
final class XS_Customer_Vehicle_Service {

	public static function for_user( int $user_id ): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . XS_DB::table( 'customer_vehicles' ) . ' WHERE user_id = %d ORDER BY created_at DESC', $user_id ) ); // phpcs:ignore WordPress.DB
		return $rows ?: array();
	}

	public static function get( int $id ): ?object {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . XS_DB::table( 'customer_vehicles' ) . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
		return $row ?: null;
	}

	/** Chỉ trả về xe nếu thuộc về $user_id — chống IDOR. */
	public static function get_owned( int $id, int $user_id ): ?object {
		$v = self::get( $id );
		return ( $v && (int) $v->user_id === $user_id ) ? $v : null;
	}

	public static function label( object $v ): string {
		return trim( implode( ' ', array_filter( array( $v->brand, $v->model ) ) ) ) . ( $v->plate ? ' — ' . $v->plate : '' );
	}

	/** @return int|WP_Error */
	public static function create( int $user_id, array $d ) {
		global $wpdb;
		$plate = strtoupper( preg_replace( '/\s+/', '', sanitize_text_field( (string) ( $d['plate'] ?? '' ) ) ) );
		$brand = mb_substr( sanitize_text_field( (string) ( $d['brand'] ?? '' ) ), 0, 100 );
		$model = mb_substr( sanitize_text_field( (string) ( $d['model'] ?? '' ) ), 0, 100 );
		$year  = ! empty( $d['year'] ) ? absint( $d['year'] ) : null;
		$note  = mb_substr( sanitize_textarea_field( (string) ( $d['note'] ?? '' ) ), 0, 500 );

		if ( '' === $plate || mb_strlen( $plate ) > 20 ) {
			return new WP_Error( 'plate', __( 'Vui lòng nhập biển số hợp lệ.', 'xs' ) );
		}
		if ( '' === $brand ) {
			return new WP_Error( 'brand', __( 'Vui lòng nhập hãng xe.', 'xs' ) );
		}
		if ( $year && ( $year < 1980 || $year > (int) gmdate( 'Y' ) + 1 ) ) {
			return new WP_Error( 'year', __( 'Năm sản xuất không hợp lệ.', 'xs' ) );
		}
		$now = gmdate( 'Y-m-d H:i:s' );
		$ok  = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			XS_DB::table( 'customer_vehicles' ),
			array( 'user_id' => $user_id, 'plate' => $plate, 'brand' => $brand, 'model' => $model, 'year' => $year, 'note' => $note, 'created_at' => $now, 'updated_at' => $now )
		);
		if ( ! $ok ) {
			return new WP_Error( 'dup', __( 'Bạn đã thêm biển số này rồi.', 'xs' ) );
		}
		return (int) $wpdb->insert_id;
	}

	/** @return true|WP_Error */
	public static function update( int $id, int $user_id, array $d ) {
		if ( ! self::get_owned( $id, $user_id ) ) {
			return new WP_Error( 'missing', __( 'Không tìm thấy xe này.', 'xs' ) );
		}
		global $wpdb;
		$plate = strtoupper( preg_replace( '/\s+/', '', sanitize_text_field( (string) ( $d['plate'] ?? '' ) ) ) );
		$brand = mb_substr( sanitize_text_field( (string) ( $d['brand'] ?? '' ) ), 0, 100 );
		$model = mb_substr( sanitize_text_field( (string) ( $d['model'] ?? '' ) ), 0, 100 );
		$year  = ! empty( $d['year'] ) ? absint( $d['year'] ) : null;
		$note  = mb_substr( sanitize_textarea_field( (string) ( $d['note'] ?? '' ) ), 0, 500 );
		if ( '' === $plate || '' === $brand ) {
			return new WP_Error( 'invalid', __( 'Vui lòng nhập đủ biển số và hãng xe.', 'xs' ) );
		}
		$ok = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			XS_DB::table( 'customer_vehicles' ),
			array( 'plate' => $plate, 'brand' => $brand, 'model' => $model, 'year' => $year, 'note' => $note, 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ),
			array( 'id' => $id, 'user_id' => $user_id )
		);
		if ( false === $ok ) {
			return new WP_Error( 'dup', __( 'Biển số này đã tồn tại trong danh sách xe của bạn.', 'xs' ) );
		}
		return true;
	}

	/** @return true|WP_Error */
	public static function delete( int $id, int $user_id ) {
		global $wpdb;
		if ( ! self::get_owned( $id, $user_id ) ) {
			return new WP_Error( 'missing', __( 'Không tìm thấy xe này.', 'xs' ) );
		}
		$wpdb->delete( XS_DB::table( 'customer_vehicles' ), array( 'id' => $id, 'user_id' => $user_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return true;
	}

	/** Danh sách xe của khách cho admin (chỉ đọc). @return array{rows:array,total:int} */
	public static function search_admin( string $q = '', int $page = 1, int $per_page = 20 ): array {
		global $wpdb;
		$t     = XS_DB::table( 'customer_vehicles' );
		$where = '1=1';
		$args  = array();
		if ( '' !== $q ) {
			$where  = '(plate LIKE %s OR brand LIKE %s OR model LIKE %s)';
			$like   = '%' . $wpdb->esc_like( $q ) . '%';
			$args   = array( $like, $like, $like );
		}
		$total = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE {$where}", $args ) ) : $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" ) ); // phpcs:ignore WordPress.DB
		$args[] = $per_page;
		$args[] = ( $page - 1 ) * $per_page;
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d", $args ) ); // phpcs:ignore WordPress.DB
		return array( 'rows' => $rows ?: array(), 'total' => $total );
	}
}
