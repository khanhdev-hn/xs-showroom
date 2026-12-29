<?php
// File: xs-showroom/templates/part/catalog.php
/** Trang danh mục phụ tùng. Biến: array $params, WP_Query $query, string $page_url. */
defined( 'ABSPATH' ) || exit;
$total = (int) $query->found_posts;
?>
<div class="xs-catalog">
	<?php XS_Template::get( 'part/filter-form.php', array( 'params' => $params, 'page_url' => $page_url ) ); ?>
	<div class="xs-results">
		<p class="xs-results__count" role="status">
			<?php
			echo wp_kses(
				sprintf( /* translators: %s: số phụ tùng */ __( 'Tìm thấy <strong>%s</strong> phụ tùng', 'xs' ), esc_html( number_format_i18n( $total ) ) ),
				array( 'strong' => array() )
			);
			?>
		</p>
		<?php if ( $query->have_posts() ) : ?>
			<?php update_post_thumbnail_cache( $query ); ?>
			<div class="xs-grid">
				<?php foreach ( $query->posts as $p ) : ?>
					<?php XS_Template::get( 'part/card.php', array( 'part_id' => (int) $p->ID ) ); ?>
				<?php endforeach; ?>
			</div>
			<?php if ( $query->max_num_pages > 1 ) : ?>
				<?php
				$current     = max( 1, (int) ( $params['trang'] ?? 1 ) );
				$clean       = $params;
				unset( $clean['trang'] );
				$placeholder = 999999999;
				$base        = add_query_arg( array_merge( $clean, array( 'trang' => $placeholder ) ), $page_url );
				$links       = paginate_links(
					array(
						'base'    => str_replace( (string) $placeholder, '%#%', esc_url( $base ) ),
						'format'  => '',
						'current' => $current,
						'total'   => (int) $query->max_num_pages,
						'type'    => 'list',
						'prev_text' => esc_html__( 'Trước', 'xs' ),
						'next_text' => esc_html__( 'Sau', 'xs' ),
					)
				);
				?>
				<nav class="xs-pagination" aria-label="<?php esc_attr_e( 'Phân trang', 'xs' ); ?>"><?php echo wp_kses_post( (string) $links ); ?></nav>
			<?php endif; ?>
		<?php else : ?>
			<div class="xs-empty">
				<?php echo XS_Helpers::icon( 'search', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<p><strong><?php esc_html_e( 'Không có phụ tùng phù hợp.', 'xs' ); ?></strong></p>
				<a class="xs-btn xs-btn--outline" href="<?php echo esc_url( $page_url ); ?>"><?php esc_html_e( 'Xóa bộ lọc', 'xs' ); ?></a>
			</div>
		<?php endif; ?>
	</div>
</div>
