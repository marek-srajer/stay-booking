<?php
/**
 * Bookings table: creation and queries. All SQL goes through $wpdb->prepare().
 */

defined( 'ABSPATH' ) || exit;

final class Stay_Booking_DB {

	public const STATUSES = array( 'pending', 'confirmed', 'cancelled' );

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'sb_bookings';
	}

	/** Create or update the table with dbDelta (works on MySQL and on the SQLite integration). */
	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  unit_id bigint(20) unsigned NOT NULL,
  check_in date NOT NULL,
  check_out date NOT NULL,
  guests smallint(5) unsigned NOT NULL DEFAULT 1,
  name varchar(190) NOT NULL,
  email varchar(190) NOT NULL,
  phone varchar(60) NOT NULL DEFAULT '',
  note text NOT NULL,
  total int(10) unsigned NOT NULL DEFAULT 0,
  status varchar(20) NOT NULL DEFAULT 'pending',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY unit_dates (unit_id,check_in,check_out),
  KEY status (status)
) {$charset};"
		);

		update_option( 'stay_booking_db_version', STAY_BOOKING_VERSION );
	}

	/** @return int New booking id, or 0 on failure. */
	public static function insert( array $row ): int {
		global $wpdb;
		$row['status']     = 'pending';
		$row['created_at'] = current_time( 'mysql' );
		$ok                = $wpdb->insert(
			self::table(),
			$row,
			array( '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
		);
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	public static function get( int $id ): ?array {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ), ARRAY_A );
		return $row ?: null;
	}

	/**
	 * Active bookings of a unit that overlap the stay. Same rule as Stay_Booking_Calc::overlaps().
	 * Shortcut: check and insert are not one atomic step, so two simultaneous requests for
	 * the last free unit can both pass; use a transaction or lock if that matters.
	 */
	public static function count_overlapping( int $unit_id, string $check_in, string $check_out ): int {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . self::table() . " WHERE unit_id = %d AND status IN ('pending','confirmed') AND check_in < %s AND check_out > %s",
				$unit_id,
				$check_out,
				$check_in
			)
		);
	}

	/** @return bool True when the status actually changed. */
	public static function set_status( int $id, string $status ): bool {
		global $wpdb;
		if ( ! in_array( $status, self::STATUSES, true ) ) {
			return false;
		}
		$changed = $wpdb->query(
			$wpdb->prepare( 'UPDATE ' . self::table() . ' SET status = %s WHERE id = %d AND status <> %s', $status, $id, $status )
		);
		return (bool) $changed;
	}

	public static function pending_count(): int {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . self::table() . " WHERE status = 'pending'" );
	}
}
