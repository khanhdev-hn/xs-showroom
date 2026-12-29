<?php
// File: xs-showroom/templates/vehicle/catalog.php
/**
 * Trang danh mục xe. Biến: array $params, WP_Query $query, string $page_url.
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="xs-catalog" data-xs-catalog data-endpoint="<?php echo esc_url( rest_url( 'xs/v1/vehicles' ) ); ?>" data-page-url="<?php echo esc_url( $page_url ); ?>">
	<?php XS_Template::get( 'vehicle/filter-form.php', array( 'params' => $params, 'page_url' => $page_url ) ); ?>
	<div class="xs-results" data-xs-results aria-live="polite" aria-busy="false">
		<?php XS_Template::get( 'vehicle/results.php', array( 'params' => $params, 'query' => $query, 'page_url' => $page_url ) ); ?>
	</div>
</div>
