<?php
// File: xs-showroom/templates/account/coming-soon.php
/**
 * Trạng thái rỗng cho mục tài khoản sẽ hoàn thiện ở giai đoạn sau. Biến: string $title, int $phase.
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="xs-empty">
	<?php echo XS_Helpers::icon( 'wrench', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<h2><?php echo esc_html( (string) ( $title ?? '' ) ); ?></h2>
	<p><?php esc_html_e( 'Mục này đang được hoàn thiện và sẽ sớm sử dụng được.', 'xs' ); ?></p>
</div>
