<?php
/**
 * Bookings stored in their own table.
 *
 * @package DiaryPin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- bookings live in the plugin's own table; they must always be read live (double-booking protection) and are never cached.
class DIPN_Bookings {

	const DB_VERSION = '6';

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'dipn_bookings';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				created datetime NOT NULL,
				start_ts bigint(20) NOT NULL,
				end_ts bigint(20) NOT NULL,
				name varchar(190) NOT NULL DEFAULT '',
				email varchar(190) NOT NULL DEFAULT '',
				phone varchar(60) NOT NULL DEFAULT '',
				company varchar(190) NOT NULL DEFAULT '',
				message text NULL,
				custom1 text NULL,
				custom2 text NULL,
				attendees text NULL,
				guest_tz varchar(64) NOT NULL DEFAULT '',
				status varchar(12) NOT NULL DEFAULT 'confirmed',
				mail_status varchar(10) NOT NULL DEFAULT '',
				calendar varchar(60) NOT NULL DEFAULT 'main',
				meeting_link text NULL,
				reminded_at bigint(20) NOT NULL DEFAULT 0,
				notes text NULL,
				token varchar(40) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				KEY start_ts (start_ts),
				KEY status (status),
				KEY calendar (calendar),
				UNIQUE KEY token (token)
			) {$charset};"
		);
		update_option( 'dipn_db_version', self::DB_VERSION );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'dipn_db_version' ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	/** Confirmed bookings of one calendar overlapping a window, as array( start, end ) pairs. */
	public static function busy_between( $from, $to, $cal = 'main' ) {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT start_ts, end_ts FROM %i WHERE status = 'confirmed' AND calendar = %s AND end_ts > %d AND start_ts < %d",
				self::table(),
				$cal,
				(int) $from,
				(int) $to
			),
			ARRAY_N
		);
		$out = array();
		foreach ( (array) $rows as $r ) {
			$out[] = array( (int) $r[0], (int) $r[1] );
		}
		return $out;
	}

	/** Insert a booking. The caller holds the lock. Returns the row or false. */
	public static function create( $d ) {
		global $wpdb;
		$token = wp_generate_password( 32, false, false );
		$ok    = $wpdb->insert(
			self::table(),
			array(
				'created'   => current_time( 'mysql', true ),
				'start_ts'  => (int) $d['start'],
				'end_ts'    => (int) $d['end'],
				'name'      => $d['name'],
				'email'     => $d['email'],
				'phone'     => $d['phone'],
				'company'   => $d['company'],
				'message'   => $d['message'],
				'custom1'   => $d['custom1'],
				'custom2'   => $d['custom2'],
				'attendees' => $d['attendees'],
				'guest_tz'  => $d['guest_tz'],
				'status'    => 'confirmed',
				'calendar'  => isset( $d['calendar'] ) ? $d['calendar'] : 'main',
				'token'     => $token,
			)
		);
		self::bump();
		return $ok ? self::get( $wpdb->insert_id ) : false;
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::table(), (int) $id ) );
	}

	public static function by_token( $token ) {
		global $wpdb;
		if ( ! preg_match( '/^[A-Za-z0-9]{20,40}$/', (string) $token ) ) {
			return null;
		}
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE token = %s', self::table(), $token ) );
	}

	/** Does another confirmed booking of this calendar overlap the time (allowing for the gap setting)? */
	public static function has_conflict( $cal, $start, $end, $exclude_id ) {
		global $wpdb;
		$buffer = max( 0, (int) DIPN_Settings::get( 'buffer' ) ) * 60;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i WHERE status = 'confirmed' AND calendar = %s AND id <> %d AND start_ts < %d AND end_ts > %d",
				self::table(),
				$cal,
				(int) $exclude_id,
				(int) $end + $buffer,
				(int) $start - $buffer
			)
		) > 0;
	}

	/** Drop cached availability (called whenever a booking or a setting changes). */
	public static function bump() {
		update_option( 'dipn_ver', microtime( true ) );
	}

	/** Change a few fields of one booking. */
	public static function update_fields( $id, $fields ) {
		global $wpdb;
		self::bump();
		return false !== $wpdb->update( self::table(), $fields, array( 'id' => (int) $id ) );
	}

	/** Remember whether the emails for a booking went out: ok | failed. */
	public static function set_mail_status( $id, $status ) {
		global $wpdb;
		if ( $id ) {
			$wpdb->update( self::table(), array( 'mail_status' => $status ), array( 'id' => (int) $id ) );
		}
	}

	/** Upcoming confirmed bookings whose emails failed. */
	public static function failed() {
		global $wpdb;
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE status = 'confirmed' AND mail_status = 'failed' AND end_ts >= %d ORDER BY start_ts ASC LIMIT 100", self::table(), time() ) );
	}

	/** Another confirmed booking that was made first and overlaps this one (belt and braces for hosts without locks). */
	public static function has_earlier_conflict( $b ) {
		global $wpdb;
		$buffer = max( 0, (int) DIPN_Settings::get( 'buffer' ) ) * 60;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i WHERE status = 'confirmed' AND calendar = %s AND id < %d AND start_ts < %d AND end_ts > %d",
				self::table(),
				$b->calendar,
				(int) $b->id,
				(int) $b->end_ts + $buffer,
				(int) $b->start_ts - $buffer
			)
		) > 0;
	}

	/** Delete bookings whose meeting ended more than $days days ago. */
	public static function purge( $days ) {
		global $wpdb;
		$days = (int) $days;
		if ( $days < 1 ) {
			return 0;
		}
		return (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE end_ts < %d', self::table(), time() - $days * DAY_IN_SECONDS ) );
	}

	/** Upcoming confirmed meetings of a calendar (used to share bookings fairly in a team). */
	public static function upcoming_count( $cal ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'confirmed' AND calendar = %s AND start_ts >= %d", self::table(), $cal, time() ) );
	}

	public static function cancel( $id ) {
		global $wpdb;
		self::bump();
		return false !== $wpdb->update( self::table(), array( 'status' => 'cancelled' ), array( 'id' => (int) $id ) );
	}

	public static function delete( $id ) {
		global $wpdb;
		self::bump();
		return false !== $wpdb->delete( self::table(), array( 'id' => (int) $id ) );
	}

	/**
	 * @param string $view upcoming|past|cancelled|all
	 * @param string $cal  Calendar slug to filter by, or '' for all.
	 */
	public static function all( $view = 'upcoming', $cal = '' ) {
		global $wpdb;
		$t    = self::table();
		$args = array();
		$cond = '1=1';
		switch ( $view ) {
			case 'past':
				$cond   = "status = 'confirmed' AND start_ts < %d";
				$args[] = time();
				$tail   = 'ORDER BY start_ts DESC LIMIT 500';
				break;
			case 'cancelled':
				$cond = "status = 'cancelled'";
				$tail = 'ORDER BY start_ts DESC LIMIT 500';
				break;
			case 'all':
				$tail = 'ORDER BY start_ts DESC LIMIT 5000';
				break;
			default:
				$cond   = "status = 'confirmed' AND start_ts >= %d";
				$args[] = time();
				$tail   = 'ORDER BY start_ts ASC LIMIT 500';
		}
		if ( '' !== $cal ) {
			$cond  .= ' AND calendar = %s';
			$args[] = $cal;
		}
		// $cond and $tail are fixed strings chosen above (never user input); every value goes through placeholders.
		$sql = 'SELECT * FROM %i WHERE ' . $cond . ' ' . $tail;
		array_unshift( $args, $t );
		return (array) $wpdb->get_results( $wpdb->prepare( $sql, $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- see comment above.
	}

	public static function counts( $cal = '' ) {
		global $wpdb;
		$t   = self::table();
		$now = time();
		if ( '' !== $cal ) {
			return array(
				'upcoming'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'confirmed' AND start_ts >= %d AND calendar = %s", $t, $now, $cal ) ),
				'past'      => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'confirmed' AND start_ts < %d AND calendar = %s", $t, $now, $cal ) ),
				'cancelled' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'cancelled' AND calendar = %s", $t, $cal ) ),
			);
		}
		return array(
			'upcoming'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'confirmed' AND start_ts >= %d", $t, $now ) ),
			'past'      => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'confirmed' AND start_ts < %d", $t, $now ) ),
			'cancelled' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'cancelled'", $t ) ),
		);
	}
}
