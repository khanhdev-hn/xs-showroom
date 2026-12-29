<?php
// File: xs-showroom/includes/core/class-xs-mailer.php
defined( 'ABSPATH' ) || exit;

/**
 * Email HTML đơn giản qua wp_mail. Mọi giá trị động đều được escape trước khi đưa vào thân email.
 * Cấu hình SMTP thật (nhà cung cấp email) làm bằng plugin SMTP; mặc định dùng wp_mail của máy chủ.
 */
final class XS_Mailer {

	public static function shop_email(): string {
		$to = (string) XS_Settings::get( 'email_notify' );
		return is_email( $to ) ? $to : (string) get_option( 'admin_email' );
	}

	/** Khung HTML dùng chung. $body_html phải là HTML đã escape. */
	private static function wrap( string $heading, string $body_html ): string {
		$name  = esc_html( (string) XS_Settings::get( 'shop_name' ) );
		$addr  = esc_html( (string) XS_Settings::get( 'address' ) );
		$phone = esc_html( (string) XS_Settings::get( 'phone' ) );
		return '<!DOCTYPE html><html><body style="margin:0;background:#f6f8fb;font-family:Arial,Helvetica,sans-serif;color:#101828">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px">'
			. '<table role="presentation" width="100%" style="max-width:560px;background:#fff;border-radius:12px;overflow:hidden" cellpadding="0" cellspacing="0">'
			. '<tr><td style="background:#C24F1D;color:#fff;padding:18px 24px;font-size:20px;font-weight:bold">' . $name . '</td></tr>'
			. '<tr><td style="padding:24px"><h1 style="margin:0 0 12px;font-size:20px">' . esc_html( $heading ) . '</h1>' . $body_html . '</td></tr>'
			. '<tr><td style="padding:16px 24px;background:#f6f8fb;color:#667085;font-size:13px">' . $addr . ( $phone ? ' · ' . $phone : '' ) . '</td></tr>'
			. '</table></td></tr></table></body></html>';
	}

	public static function send( string $to, string $subject, string $heading, string $body_html ): bool {
		if ( ! is_email( $to ) ) {
			return false;
		}
		return (bool) wp_mail( $to, $subject, self::wrap( $heading, $body_html ), array( 'Content-Type: text/html; charset=UTF-8' ) );
	}

	/** Dòng "nhãn: giá trị" (giá trị được escape tại đây). */
	public static function rows( array $rows ): string {
		$html = '<table role="presentation" cellpadding="6" cellspacing="0" style="width:100%;font-size:15px">';
		foreach ( $rows as $label => $value ) {
			$html .= '<tr><td style="color:#667085;width:38%;vertical-align:top">' . esc_html( (string) $label ) . '</td><td><strong>' . esc_html( (string) $value ) . '</strong></td></tr>';
		}
		return $html . '</table>';
	}

	public static function button( string $url, string $label ): string {
		return '<p style="margin:20px 0 0"><a href="' . esc_url( $url ) . '" style="display:inline-block;background:#C24F1D;color:#fff;text-decoration:none;padding:12px 20px;border-radius:10px;font-weight:bold">' . esc_html( $label ) . '</a></p>';
	}

	public static function p( string $text ): string {
		return '<p style="margin:0 0 12px;line-height:1.6">' . esc_html( $text ) . '</p>';
	}
}
