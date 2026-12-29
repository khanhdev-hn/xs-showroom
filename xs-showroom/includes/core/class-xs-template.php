<?php
// File: xs-showroom/includes/core/class-xs-template.php
defined( 'ABSPATH' ) || exit;

/**
 * Nạp template của plugin. Child theme có thể ghi đè bằng cách đặt file cùng tên
 * trong thư mục `xs-showroom/` của theme (vd: xs-showroom/vehicle/card.php).
 * Tên template chỉ do code nội bộ truyền vào (không nhận từ người dùng).
 */
final class XS_Template {

	public static function locate( string $name ): string {
		$theme_file = locate_template( 'xs-showroom/' . $name );
		return $theme_file ? $theme_file : XS_PLUGIN_DIR . 'templates/' . $name;
	}

	public static function get( string $name, array $args = array() ): void {
		$file = self::locate( $name );
		if ( ! is_readable( $file ) ) {
			return;
		}
		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		extract( $args, EXTR_SKIP );
		include $file;
	}

	public static function render( string $name, array $args = array() ): string {
		ob_start();
		self::get( $name, $args );
		return (string) ob_get_clean();
	}
}
