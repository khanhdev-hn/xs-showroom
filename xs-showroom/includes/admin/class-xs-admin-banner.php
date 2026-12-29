<?php
// File: xs-showroom/includes/admin/class-xs-admin-banner.php
defined( 'ABSPATH' ) || exit;

/** Meta box của Banner: phụ đề, liên kết, chữ trên nút. Ảnh banner = Ảnh đại diện; thứ tự = "Thứ tự" ở hộp Thuộc tính. */
final class XS_Admin_Banner {

	private const NONCE_ACTION = 'xs_banner_meta';
	private const NONCE_NAME   = 'xs_banner_nonce';

	public static function init(): void {
		add_action( 'add_meta_boxes_xs_banner', array( __CLASS__, 'add_box' ) );
		add_action( 'save_post_xs_banner', array( __CLASS__, 'save' ) );
	}

	public static function add_box(): void {
		add_meta_box( 'xs_banner_meta', __( 'Nội dung banner', 'xs' ), array( __CLASS__, 'render' ), 'xs_banner', 'normal', 'high' );
	}

	public static function render( WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		$rows = array(
			'_xs_subtitle' => __( 'Dòng phụ', 'xs' ),
			'_xs_link'     => __( 'Liên kết khi bấm (URL)', 'xs' ),
			'_xs_cta'      => __( 'Chữ trên nút (vd: Xem xe)', 'xs' ),
		);
		foreach ( $rows as $key => $label ) {
			printf(
				'<p><label for="%1$s"><strong>%2$s</strong></label><br /><input type="text" class="widefat" id="%1$s" name="%1$s" value="%3$s" /></p>',
				esc_attr( $key ),
				esc_html( $label ),
				esc_attr( (string) get_post_meta( $post->ID, $key, true ) )
			);
		}
		$placement = (string) get_post_meta( $post->ID, '_xs_placement', true ) ?: 'home';
		echo '<p><label for="_xs_placement"><strong>' . esc_html__( 'Hiển thị ở', 'xs' ) . '</strong></label><br /><select id="_xs_placement" name="_xs_placement">';
		foreach ( array( 'home' => __( 'Trang chủ', 'xs' ), 'uu-dai' => __( 'Trang Ưu đãi', 'xs' ) ) as $val => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $val ), selected( $placement, $val, false ), esc_html( $label ) );
		}
		echo '</select></p>';
		echo '<p class="description">' . esc_html__( 'Đặt ảnh banner ở hộp "Ảnh đại diện" (khuyên dùng ngang 1600×700 px). Số nhỏ ở "Thứ tự" hiển thị trước.', 'xs' ) . '</p>';
	}

	public static function save( int $post_id ): void {
		$nonce = isset( $_POST[ self::NONCE_NAME ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_xs_subtitle', isset( $_POST['_xs_subtitle'] ) ? sanitize_text_field( wp_unslash( $_POST['_xs_subtitle'] ) ) : '' );
		update_post_meta( $post_id, '_xs_cta', isset( $_POST['_xs_cta'] ) ? sanitize_text_field( wp_unslash( $_POST['_xs_cta'] ) ) : '' );
		update_post_meta( $post_id, '_xs_link', isset( $_POST['_xs_link'] ) ? esc_url_raw( wp_unslash( $_POST['_xs_link'] ) ) : '' );
		$placement = isset( $_POST['_xs_placement'] ) ? sanitize_key( wp_unslash( $_POST['_xs_placement'] ) ) : 'home';
		update_post_meta( $post_id, '_xs_placement', in_array( $placement, array( 'home', 'uu-dai' ), true ) ? $placement : 'home' );
	}
}
