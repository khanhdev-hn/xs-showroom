<?php
// File: xs-showroom/templates/single-vehicle.php
/**
 * Trang chi tiết xe (S4). Được nạp qua template_include; child theme có thể ghi đè
 * bằng file xs-showroom/single-vehicle.php trong theme.
 */
defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="xs-main" class="xs-main xs-vehicle">
<?php
while ( have_posts() ) :
	the_post();
	$vid      = get_the_ID();
	$product  = wc_get_product( $vid );
	if ( ! $product ) {
		continue;
	}
	$status   = XS_Vehicle::status( $vid );
	$is_used  = XS_Vehicle::is_used( $vid );
	$images   = array_values( array_filter( array_merge( array( (int) $product->get_image_id() ), array_map( 'intval', $product->get_gallery_image_ids() ) ) ) );
	$specs    = XS_Vehicle::specs( $vid );
	$has_insp = $is_used && XS_Vehicle::inspection( $vid );
	$year     = XS_Vehicle::meta_int( $vid, '_xs_year' );
	$km       = XS_Vehicle::meta_int( $vid, '_xs_km' );
	$cc       = XS_Vehicle::meta_int( $vid, '_xs_engine_cc' );
	$actions  = XS_Vehicle_Page::actions( $vid );
	$url      = get_permalink( $vid );
	$title    = get_the_title();
	$related  = XS_Vehicle_Query::related( $vid, 4 );
	$reviews_open = comments_open();
	?>
	<div class="xs-container">
		<?php echo XS_Breadcrumbs::render(); // phpcs:ignore WordPress.Security.EscapeOutput ?>

		<div class="xs-vehicle__layout">
			<!-- Gallery -->
			<div class="xs-gallery" data-xs-gallery>
				<?php if ( $images ) : ?>
					<div class="xs-gallery__track" tabindex="0" role="group" aria-label="<?php esc_attr_e( 'Ảnh xe — vuốt sang trái/phải để xem thêm', 'xs' ); ?>">
						<?php foreach ( $images as $i => $img_id ) : ?>
							<figure class="xs-gallery__slide">
								<button type="button" class="xs-gallery__zoom" data-index="<?php echo esc_attr( (string) $i ); ?>" data-full="<?php echo esc_url( (string) wp_get_attachment_image_url( $img_id, 'full' ) ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: số thứ tự ảnh */ __( 'Phóng to ảnh %d', 'xs' ), $i + 1 ) ); ?>">
									<?php
									echo wp_get_attachment_image(
										$img_id,
										'large',
										false,
										array(
											'class'         => 'xs-gallery__img',
											'alt'           => trim( (string) get_post_meta( $img_id, '_wp_attachment_image_alt', true ) ) ?: $title,
											'sizes'         => '(min-width: 900px) 55vw, 100vw',
											'loading'       => 0 === $i ? 'eager' : 'lazy',
											'fetchpriority' => 0 === $i ? 'high' : 'auto',
										)
									); // phpcs:ignore WordPress.Security.EscapeOutput
									?>
								</button>
							</figure>
						<?php endforeach; ?>
					</div>
					<?php if ( count( $images ) > 1 ) : ?>
						<p class="xs-gallery__count" aria-hidden="true"><span data-xs-gallery-index>1</span> / <?php echo esc_html( (string) count( $images ) ); ?></p>
						<div class="xs-gallery__thumbs">
							<?php foreach ( $images as $i => $img_id ) : ?>
								<button type="button" class="xs-gallery__thumb<?php echo 0 === $i ? ' is-active' : ''; ?>" data-goto="<?php echo esc_attr( (string) $i ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: số thứ tự ảnh */ __( 'Xem ảnh %d', 'xs' ), $i + 1 ) ); ?>">
									<?php echo wp_get_attachment_image( $img_id, 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								</button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				<?php else : ?>
					<div class="xs-gallery__empty"><?php echo XS_Helpers::icon( 'bike', 64 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p><?php esc_html_e( 'Ảnh xe đang được cập nhật', 'xs' ); ?></p></div>
				<?php endif; ?>
			</div>

			<!-- Thông tin chính -->
			<div class="xs-vehicle__summary">
				<div class="xs-vehicle__badges">
					<?php foreach ( XS_Vehicle::badges( $vid ) as $badge ) : ?>
						<span class="xs-badge <?php echo esc_attr( $badge['class'] ); ?>"><?php echo esc_html( $badge['label'] ); ?></span>
					<?php endforeach; ?>
				</div>
				<h1 class="xs-vehicle__title"><?php echo esc_html( $title ); ?></h1>
				<p class="xs-vehicle__price"><?php echo esc_html( XS_Helpers::price( XS_Vehicle::price( $vid ) ) ); ?></p>
				<?php do_action( 'xs_vehicle_after_price', $vid ); // Giai đoạn 2: hiển thị số tiền đặt cọc. ?>

				<?php if ( XS_Vehicle_Status::DEPOSITED === $status ) : ?>
					<p class="xs-notice xs-notice--warn"><?php esc_html_e( 'Xe này đã có khách đặt cọc. Bạn có thể xem các xe tương tự bên dưới hoặc nhắn cửa hàng để được tư vấn xe khác.', 'xs' ); ?></p>
				<?php elseif ( XS_Vehicle_Status::SOLD === $status ) : ?>
					<p class="xs-notice xs-notice--muted"><?php esc_html_e( 'Xe này đã bán. Xem các xe tương tự bên dưới.', 'xs' ); ?></p>
				<?php endif; ?>

				<dl class="xs-facts">
					<?php if ( $year ) : ?><div><dt><?php esc_html_e( 'Năm', 'xs' ); ?></dt><dd><?php echo esc_html( (string) $year ); ?></dd></div><?php endif; ?>
					<?php if ( $is_used ) : ?><div><dt><?php esc_html_e( 'Số km', 'xs' ); ?></dt><dd><?php echo esc_html( XS_Helpers::number( $km ) ); ?></dd></div><?php endif; ?>
					<?php if ( $cc ) : ?><div><dt><?php esc_html_e( 'Dung tích', 'xs' ); ?></dt><dd><?php echo esc_html( $cc . ' cc' ); ?></dd></div><?php endif; ?>
				</dl>

				<div class="xs-actions" data-xs-actions>
					<?php foreach ( $actions as $key => $a ) : ?>
						<?php
						$class    = 'xs-btn ' . ( $a['class'] ?? 'xs-btn--outline' ) . ' xs-actions__' . $key;
						$icon     = ! empty( $a['icon'] ) ? XS_Helpers::icon( (string) $a['icon'], 18 ) : '';
						$disabled = ! empty( $a['disabled'] );
						if ( $disabled ) :
							?>
							<button type="button" class="<?php echo esc_attr( $class ); ?>" disabled><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( $a['label'] ); ?></button>
						<?php elseif ( ! empty( $a['soon'] ) ) : ?>
							<button type="button" class="<?php echo esc_attr( $class ); ?>" data-xs-soon><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( $a['label'] ); ?></button>
						<?php elseif ( 'message' === $key ) : ?>
							<a class="<?php echo esc_attr( $class ); ?>" href="<?php echo esc_url( is_user_logged_in() ? add_query_arg( 'xe', $vid, wc_get_account_endpoint_url( 'tin-nhan' ) ) : add_query_arg( 'redirect_to', rawurlencode( add_query_arg( 'xe', $vid, wc_get_account_endpoint_url( 'tin-nhan' ) ) ), XS_Pages::url( 'dang-nhap' ) ) ); ?>" data-xs-message-vehicle="<?php echo esc_attr( (string) $vid ); ?>"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( $a['label'] ); ?></a>
						<?php elseif ( ! empty( $a['is_favorite'] ) ) : ?>
							<button type="button" class="<?php echo esc_attr( $class ); ?>" data-xs-favorite="<?php echo esc_attr( (string) $vid ); ?>" aria-pressed="false"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput ?> <span data-xs-favorite-label><?php echo esc_html( $a['label'] ); ?></span></button>
						<?php else : ?>
							<a class="<?php echo esc_attr( $class ); ?>" href="<?php echo esc_url( $a['url'], array( 'http', 'https', 'tel' ) ); ?>"<?php echo ! empty( $a['external'] ) ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( $a['label'] ); ?></a>
						<?php endif; ?>
					<?php endforeach; ?>
					<button type="button" class="xs-btn xs-btn--ghost" data-xs-share data-url="<?php echo esc_url( $url ); ?>" data-title="<?php echo esc_attr( $title ); ?>" aria-haspopup="true" aria-expanded="false">
						<?php echo XS_Helpers::icon( 'share', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'Chia sẻ', 'xs' ); ?>
					</button>
				</div>
				<div class="xs-share" data-xs-share-menu hidden>
					<a href="<?php echo esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url ) ); ?>" target="_blank" rel="noopener">Facebook</a>
					<a href="<?php echo esc_url( 'https://sp.zalo.me/plugins/share?dl=' . rawurlencode( $url ) . '&type=link' ); ?>" target="_blank" rel="noopener">Zalo</a>
					<button type="button" data-xs-copy><?php esc_html_e( 'Sao chép liên kết', 'xs' ); ?></button>
				</div>
			</div>
		</div>

		<!-- Tab nội dung -->
		<div class="xs-tabs" data-xs-tabs>
			<div class="xs-tabs__list" role="tablist" aria-label="<?php esc_attr_e( 'Thông tin chi tiết', 'xs' ); ?>">
				<button type="button" role="tab" id="xs-tab-desc" aria-controls="xs-panel-desc" aria-selected="true"><?php esc_html_e( 'Mô tả', 'xs' ); ?></button>
				<button type="button" role="tab" id="xs-tab-specs" aria-controls="xs-panel-specs" aria-selected="false" tabindex="-1"><?php esc_html_e( 'Thông số', 'xs' ); ?></button>
				<?php if ( $has_insp ) : ?>
					<button type="button" role="tab" id="xs-tab-inspection" aria-controls="xs-panel-inspection" aria-selected="false" tabindex="-1"><?php esc_html_e( 'Kiểm tra chất lượng', 'xs' ); ?></button>
				<?php endif; ?>
				<?php if ( $reviews_open ) : ?>
					<button type="button" role="tab" id="xs-tab-reviews" aria-controls="xs-panel-reviews" aria-selected="false" tabindex="-1"><?php esc_html_e( 'Đánh giá', 'xs' ); ?></button>
				<?php endif; ?>
			</div>

			<section class="xs-tabpanel" role="tabpanel" id="xs-panel-desc" aria-labelledby="xs-tab-desc">
				<div class="xs-prose">
					<?php
					$content = get_the_content();
					echo '' !== trim( wp_strip_all_tags( $content ) ) ? apply_filters( 'the_content', $content ) : '<p>' . esc_html__( 'Cửa hàng đang cập nhật mô tả cho xe này. Vui lòng liên hệ để biết thêm chi tiết.', 'xs' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
					?>
				</div>
			</section>

			<section class="xs-tabpanel" role="tabpanel" id="xs-panel-specs" aria-labelledby="xs-tab-specs">
				<?php if ( $specs ) : ?>
					<table class="xs-specs">
						<tbody>
						<?php foreach ( $specs as $row ) : ?>
							<tr><th scope="row"><?php echo esc_html( $row[0] ); ?></th><td><?php echo esc_html( $row[1] ); ?></td></tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php else : ?>
					<p><?php esc_html_e( 'Thông số đang được cập nhật.', 'xs' ); ?></p>
				<?php endif; ?>
			</section>

			<?php if ( $has_insp ) : ?>
				<section class="xs-tabpanel" role="tabpanel" id="xs-panel-inspection" aria-labelledby="xs-tab-inspection">
					<?php XS_Template::get( 'vehicle/inspection.php', array( 'vehicle_id' => $vid ) ); ?>
				</section>
			<?php endif; ?>

			<?php if ( $reviews_open ) : ?>
				<section class="xs-tabpanel" role="tabpanel" id="xs-panel-reviews" aria-labelledby="xs-tab-reviews">
					<?php comments_template(); ?>
				</section>
			<?php endif; ?>
		</div>

		<?php if ( $related ) : ?>
			<section class="xs-related" aria-labelledby="xs-related-title">
				<h2 id="xs-related-title"><?php esc_html_e( 'Xe tương tự', 'xs' ); ?></h2>
				<div class="xs-grid">
					<?php foreach ( $related as $rid ) : ?>
						<?php XS_Template::get( 'vehicle/card.php', array( 'vehicle_id' => $rid ) ); ?>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>
	</div>
	<?php
endwhile;
?>
</main>
<?php
get_footer();
