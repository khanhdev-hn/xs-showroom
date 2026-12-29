<?php
// File: xs-showroom/includes/core/class-xs-autoloader.php
defined( 'ABSPATH' ) || exit;

/**
 * Autoload lớp có tiền tố XS_: XS_Foo_Bar → class-xs-foo-bar.php
 * trong một trong các thư mục con của includes/.
 */
final class XS_Autoloader {

	private const DIRS = array( 'core', 'data', 'services', 'frontend', 'rest', 'admin', 'cli' );

	public static function register(): void {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	public static function load( string $class_name ): void {
		if ( 0 !== strpos( $class_name, 'XS_' ) ) {
			return;
		}
		$file = 'class-' . str_replace( '_', '-', strtolower( $class_name ) ) . '.php';
		foreach ( self::DIRS as $dir ) {
			$path = XS_PLUGIN_DIR . 'includes/' . $dir . '/' . $file;
			if ( is_readable( $path ) ) {
				require_once $path;
				return;
			}
		}
	}
}
