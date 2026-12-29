<?php
// File: xs-showroom/includes/core/class-xs-capabilities.php
defined( 'ABSPATH' ) || exit;

/** Capability quản trị showroom, cấp cho shop_manager và administrator. */
final class XS_Capabilities {

	public const CAP = 'manage_xs_showroom';

	public static function add(): void {
		foreach ( array( 'administrator', 'shop_manager' ) as $role_name ) {
			$role = get_role( $role_name );
			if ( $role && ! $role->has_cap( self::CAP ) ) {
				$role->add_cap( self::CAP );
			}
		}
	}

	public static function is_staff(): bool {
		return current_user_can( self::CAP );
	}
}
