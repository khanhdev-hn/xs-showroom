<?php
// File: xs-showroom/includes/data/class-xs-db.php
defined( 'ABSPATH' ) || exit;

/**
 * Bảng riêng của plugin (tạo bằng dbDelta) + quản lý phiên bản/migration.
 * Thời gian created_at/updated_at lưu theo UTC; ngày giờ hẹn (appt_date, slot_*) lưu theo giờ địa phương.
 */
final class XS_DB {

	public static function table( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . 'xs_' . $name;
	}

	/** Tạo/cập nhật cấu trúc bảng (dbDelta an toàn khi chạy lại). */
	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();

		$tables = array();

		$tables[] = 'CREATE TABLE ' . self::table( 'customer_vehicles' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  plate varchar(20) NOT NULL,
  brand varchar(100) NOT NULL DEFAULT '',
  model varchar(100) NOT NULL DEFAULT '',
  year smallint(5) unsigned DEFAULT NULL,
  note text,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY user_plate (user_id,plate),
  KEY user_id (user_id)
) $c;";

		$tables[] = 'CREATE TABLE ' . self::table( 'appointments' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  type varchar(30) NOT NULL,
  vehicle_id bigint(20) unsigned DEFAULT NULL,
  product_id bigint(20) unsigned DEFAULT NULL,
  buyback_id bigint(20) unsigned DEFAULT NULL,
  appt_date date NOT NULL,
  slot_start time NOT NULL,
  slot_end time NOT NULL,
  service varchar(255) NOT NULL DEFAULT '',
  note text,
  admin_note text,
  status varchar(20) NOT NULL DEFAULT 'pending',
  reminder_sent tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY user_id (user_id),
  KEY slot_lookup (appt_date,slot_start,type),
  KEY status (status)
) $c;";

		$tables[] = 'CREATE TABLE ' . self::table( 'service_history' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  vehicle_id bigint(20) unsigned NOT NULL,
  appointment_id bigint(20) unsigned DEFAULT NULL,
  service_date date NOT NULL,
  odometer int(10) unsigned DEFAULT NULL,
  work_done text NOT NULL,
  note text,
  cost bigint(20) unsigned DEFAULT NULL,
  created_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY vehicle_id (vehicle_id)
) $c;";

		$tables[] = 'CREATE TABLE ' . self::table( 'inquiries' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  type varchar(20) NOT NULL DEFAULT 'tu_van',
  product_id bigint(20) unsigned DEFAULT NULL,
  user_id bigint(20) unsigned DEFAULT NULL,
  name varchar(100) NOT NULL,
  phone varchar(20) NOT NULL,
  message text,
  status varchar(20) NOT NULL DEFAULT 'new',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY status (status),
  KEY product_id (product_id)
) $c;";

		$tables[] = 'CREATE TABLE ' . self::table( 'buyback_requests' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned DEFAULT NULL,
  brand varchar(100) NOT NULL DEFAULT '',
  model varchar(100) NOT NULL DEFAULT '',
  year smallint(5) unsigned DEFAULT NULL,
  km int(10) unsigned DEFAULT NULL,
  plate varchar(20) NOT NULL DEFAULT '',
  condition_note text,
  images text,
  name varchar(100) NOT NULL,
  phone varchar(20) NOT NULL,
  note text,
  appointment_id bigint(20) unsigned DEFAULT NULL,
  status varchar(20) NOT NULL DEFAULT 'new',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY user_id (user_id),
  KEY status (status)
) $c;";

		$tables[] = 'CREATE TABLE ' . self::table( 'threads' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  last_message_id bigint(20) unsigned NOT NULL DEFAULT 0,
  last_message_at datetime DEFAULT NULL,
  customer_unread int(10) unsigned NOT NULL DEFAULT 0,
  staff_unread int(10) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY user_id (user_id),
  KEY last_message_at (last_message_at)
) $c;";

		$tables[] = 'CREATE TABLE ' . self::table( 'messages' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  thread_id bigint(20) unsigned NOT NULL,
  sender_id bigint(20) unsigned NOT NULL,
  sender_role varchar(10) NOT NULL DEFAULT 'customer',
  body text NOT NULL,
  product_id bigint(20) unsigned DEFAULT NULL,
  attachment_id bigint(20) unsigned DEFAULT NULL,
  attachment_path varchar(255) DEFAULT NULL,
  attachment_mime varchar(50) DEFAULT NULL,
  is_read tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY thread_cursor (thread_id,id)
) $c;";

		$tables[] = 'CREATE TABLE ' . self::table( 'favorites' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  product_id bigint(20) unsigned NOT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY user_product (user_id,product_id)
) $c;";

		$tables[] = 'CREATE TABLE ' . self::table( 'activity_log' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  action varchar(60) NOT NULL,
  object_type varchar(40) NOT NULL DEFAULT '',
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  details longtext,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY object_lookup (object_type,object_id)
) $c;";

		foreach ( $tables as $sql ) {
			dbDelta( $sql );
		}
		update_option( 'xs_db_version', XS_DB_VERSION );
	}

	/** Danh sách migration theo phiên bản: 'x.y.z' => callable. Thêm bước mới ở giai đoạn sau. */
	private static function migrations(): array {
		return array(
			'1.0.0' => array( __CLASS__, 'migrate_1_0_0' ),
			'1.1.0' => array( __CLASS__, 'migrate_1_1_0' ),
			'1.2.0' => array( __CLASS__, 'migrate_1_2_0' ),
		);
	}

	/** Chạy khi phiên bản DB trong option thấp hơn XS_DB_VERSION. */
	public static function maybe_upgrade(): void {
		$installed = (string) get_option( 'xs_db_version', '0' );
		if ( version_compare( $installed, XS_DB_VERSION, '>=' ) ) {
			return;
		}
		self::install(); // dbDelta cập nhật cấu trúc bảng.
		foreach ( self::migrations() as $version => $callback ) {
			if ( version_compare( $installed, $version, '<' ) ) {
				call_user_func( $callback );
			}
		}
		update_option( 'xs_db_version', XS_DB_VERSION );
	}

	/** 1.1.0 (giai đoạn 2): trang mới, thay nội dung tạm, chuyển khoản mặc định, lịch cron. */
	private static function migrate_1_1_0(): void {
		XS_Pages::install();
		XS_Payment_Setup::configure();
		XS_Cron::schedule();
	}

	/** 1.2.0 (giai đoạn 3): trang mới, taxonomy phụ tùng, term "Không xác định" cho hãng xe của khách. */
	private static function migrate_1_2_0(): void {
		XS_Pages::install();
	}

	/** Baseline 1.0.0: bổ sung capability nếu role được tạo sau lần kích hoạt đầu. */
	private static function migrate_1_0_0(): void {
		XS_Capabilities::add();
	}
}
