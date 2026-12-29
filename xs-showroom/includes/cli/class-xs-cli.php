<?php
// File: xs-showroom/includes/cli/class-xs-cli.php
defined( 'ABSPATH' ) || exit;

/** Lệnh WP-CLI của plugin: `wp xs seed`. */
final class XS_CLI {

	public static function register(): void {
		WP_CLI::add_command( 'xs', __CLASS__ );
	}

	/**
	 * Tạo dữ liệu mẫu: hãng/dòng/loại xe, ~15 xe mới và cũ, phụ tùng, banner, bài viết, đánh giá, tài khoản mẫu.
	 *
	 * ## OPTIONS
	 *
	 * [--reset]
	 * : Xóa dữ liệu mẫu đã tạo trước đó (nhận biết bằng meta _xs_seed) rồi tạo lại.
	 *
	 * [--no-images]
	 * : Không tạo ảnh minh họa (nhanh hơn, hoặc khi máy chủ thiếu thư viện GD).
	 *
	 * ## EXAMPLES
	 *
	 *     wp xs seed
	 *     wp xs seed --reset --no-images
	 *
	 * @param array $args       Tham số vị trí.
	 * @param array $assoc_args Tham số tên.
	 */
	public function seed( $args, $assoc_args ): void {
		unset( $args );
		$seeder = new XS_Seeder(
			array(
				'reset'     => ! empty( $assoc_args['reset'] ),
				'no_images' => ! empty( $assoc_args['no-images'] ),
			)
		);
		$seeder->run();
	}
}
