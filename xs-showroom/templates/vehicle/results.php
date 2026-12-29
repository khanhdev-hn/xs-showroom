<?php
// File: xs-showroom/templates/vehicle/results.php
/**
 * Kết quả lọc (dùng cho render trực tiếp và cho REST). Biến: array $params, WP_Query $query, string $page_url.
 */
defined( 'ABSPATH' ) || exit;

$total   = (int) $query->found_posts;
$pages   = (int) $query->max_num_pages;
$current = max( 1, (int) ( $params['trang'] ?? 1 ) );
?>
<p class="xs-results__count" role="status">
	<?php
	echo wp_kses(
		sprintf(
			/* translators: %s: số xe */
			__( 'Tìm thấy <strong>%s</strong> xe', 'xs' ),
			esc_html( number_format_i18n( $total ) )
		),
		array( 'strong' => array() )
	);
	?>
</p>

<?php if ( $query->have_posts() ) : ?>
	<?php update_post_thumbnail_cache( $query ); ?>
	<div class="xs-grid">
		<?php foreach ( $query->posts as $i => $vehicle_post ) : ?>
			<?php XS_Template::get( 'vehicle/card.php', array( 'vehicle_id' => (int) $vehicle_post->ID, 'priority' => ( 1 === $current && $i < 2 ) ) ); ?>
		<?php endforeach; ?>
	</div>

	<?php
	if ( $pages > 1 ) :
		// Dùng số làm chỗ giữ chỗ vì add_query_arg() sẽ mã hóa ký tự đặc biệt của "%#%".
		$clean = $params;
		unset( $clean['trang'] );
		$placeholder = 999999999;
		$base        = add_query_arg( array_merge( $clean, array( 'trang' => $placeholder ) ), $page_url );
		$links       = paginate_links(
			array(
				'base'      => str_replace( (string) $placeholder, '%#%', esc_url( $base ) ),
				'format'    => '',
				'current'   => $current,
				'total'     => $pages,
				'type'      => 'list',
				'prev_text' => esc_html__( 'Trước', 'xs' ),
				'next_text' => esc_html__( 'Sau', 'xs' ),
				'mid_size'  => 1,
			)
		);
		?>
		<nav class="xs-pagination" aria-label="<?php esc_attr_e( 'Phân trang', 'xs' ); ?>"><?php echo wp_kses_post( (string) $links ); ?></nav>
	<?php endif; ?>
<?php else : ?>
	<div class="xs-empty">
		<?php echo XS_Helpers::icon( 'search', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<p><strong><?php esc_html_e( 'Không có xe phù hợp với bộ lọc.', 'xs' ); ?></strong></p>
		<p><?php esc_html_e( 'Thử bỏ bớt điều kiện lọc hoặc mở rộng khoảng giá.', 'xs' ); ?></p>
		<a class="xs-btn xs-btn--outline" href="<?php echo esc_url( $page_url ); ?>"><?php esc_html_e( 'Xóa bộ lọc', 'xs' ); ?></a>
	</div>
<?php endif; ?>
