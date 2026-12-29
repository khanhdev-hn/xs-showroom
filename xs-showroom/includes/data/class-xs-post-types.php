<?php
// File: xs-showroom/includes/data/class-xs-post-types.php
defined( 'ABSPATH' ) || exit;

/**
 * Taxonomy thuộc tính xe (gắn vào product) và CPT Banner.
 *  - xs_brand     : phân cấp — cấp 1 = Hãng xe, cấp 2 = Dòng xe.
 *  - xs_bike_type : Loại xe (chọn 1).
 *  - xs_condition : Tình trạng mới/cũ (chọn 1).
 *  - xs_color     : Màu sắc (chọn nhiều).
 */
final class XS_Post_Types {

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
	}

	public static function register(): void {
		self::register_taxonomy( 'xs_brand', 'Hãng xe / Dòng xe', 'Hãng xe', 'Hãng xe hoặc dòng xe (dòng xe đặt dưới hãng)', true, null );
		self::register_taxonomy( 'xs_bike_type', 'Loại xe', 'Loại xe', 'Loại xe', true, array( __CLASS__, 'render_single_choice_box' ) );
		self::register_taxonomy( 'xs_condition', 'Tình trạng', 'Tình trạng', 'Xe mới hoặc xe cũ', true, array( __CLASS__, 'render_single_choice_box' ) );
		self::register_taxonomy( 'xs_color', 'Màu sắc', 'Màu sắc', 'Màu sắc', true, null );
		self::register_taxonomy( 'xs_part_type', 'Loại phụ tùng', 'Loại phụ tùng', 'Loại phụ tùng (nhớt, lốp, phanh...)', true, array( __CLASS__, 'render_single_choice_box' ) );

		register_post_type(
			'xs_banner',
			array(
				'labels'          => array(
					'name'          => __( 'Banner trang chủ', 'xs' ),
					'singular_name' => __( 'Banner', 'xs' ),
					'add_new_item'  => __( 'Thêm banner', 'xs' ),
					'edit_item'     => __( 'Sửa banner', 'xs' ),
					'all_items'     => __( 'Banner trang chủ', 'xs' ),
					'menu_name'     => __( 'Banner', 'xs' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'xs-showroom',
				'supports'        => array( 'title', 'thumbnail', 'page-attributes' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'rewrite'         => false,
			)
		);
	}

	private static function register_taxonomy( string $tax, string $name, string $singular, string $desc, bool $hierarchical, ?callable $meta_box_cb ): void {
		$args = array(
			'labels'             => array(
				'name'          => $name,
				'singular_name' => $singular,
				'menu_name'     => $name,
				'all_items'     => 'Tất cả',
				'edit_item'     => 'Sửa',
				'add_new_item'  => 'Thêm mới',
				'search_items'  => 'Tìm',
			),
			'description'        => $desc,
			'hierarchical'       => $hierarchical,
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_admin_column'  => in_array( $tax, array( 'xs_brand', 'xs_condition' ), true ),
			'show_in_nav_menus'  => false,
			'show_in_rest'       => true,
			'query_var'          => false,
			'rewrite'            => false,
		);
		if ( $meta_box_cb ) {
			$args['meta_box_cb'] = $meta_box_cb;
		}
		register_taxonomy( $tax, array( 'product' ), $args );
	}

	/** Hộp chọn 1 giá trị (radio) cho taxonomy dạng phân cấp: tránh chọn cùng lúc "Mới" và "Cũ". */
	public static function render_single_choice_box( WP_Post $post, array $box ): void {
		$tax      = isset( $box['args']['taxonomy'] ) ? (string) $box['args']['taxonomy'] : '';
		if ( '' === $tax ) {
			return;
		}
		$terms    = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
		$selected = wp_get_object_terms( $post->ID, $tax, array( 'fields' => 'ids' ) );
		$selected = is_wp_error( $selected ) ? array() : $selected;
		echo '<input type="hidden" name="tax_input[' . esc_attr( $tax ) . '][]" value="0" />';
		echo '<ul class="categorychecklist form-no-clear">';
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				printf(
					'<li><label><input type="radio" name="tax_input[%1$s][]" value="%2$d" %3$s /> %4$s</label></li>',
					esc_attr( $tax ),
					(int) $term->term_id,
					checked( in_array( $term->term_id, $selected, true ), true, false ),
					esc_html( $term->name )
				);
			}
		}
		echo '</ul>';
	}
}
