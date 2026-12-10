<?php
/**
 * Works out which start times can be booked, for a calendar or a team.
 *
 * @package DiaryPin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DIPN_Availability {

	/** Host time zone object (shared by every calendar). */
	public static function tz() {
		try {
			return new DateTimeZone( DIPN_Settings::get( 'timezone' ) );
		} catch ( Exception $e ) {
			return wp_timezone();
		}
	}

	/** Parse a "days off" box into [ [from, to], ... ] (Y-m-d strings). */
	public static function blocked_ranges( $cal = 'main' ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) DIPN_Calendars::value( $cal, 'blocked_dates' ) ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			if ( preg_match( '/^(\d{4}-\d{2}-\d{2})\s*(?:to|-|–|—)\s*(\d{4}-\d{2}-\d{2})$/i', $line, $m ) ) {
				$out[] = array( $m[1], $m[2] );
			} elseif ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $line ) ) {
				$out[] = array( $line, $line );
			}
		}
		return $out;
	}

	public static function is_blocked( $ymd, $cal = 'main' ) {
		foreach ( self::blocked_ranges( $cal ) as $r ) {
			if ( $ymd >= $r[0] && $ymd <= $r[1] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Start times (unix, UTC) available on one host-time-zone date for one calendar.
	 *
	 * @param string $ymd    Date in the host time zone.
	 * @param array  $booked List of array( start, end ) already taken for this calendar.
	 * @param string $cal    Calendar slug.
	 */
	public static function slots_for_date( $ymd, $booked, $cal = 'main' ) {
		$tz = self::tz();
		$dt = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $ymd . ' 00:00', $tz );
		if ( ! $dt ) {
			return array();
		}
		$d = strtolower( $dt->format( 'D' ) );
		if ( ! DIPN_Calendars::value( $cal, "av_{$d}_on" ) || self::is_blocked( $ymd, $cal ) ) {
			return array();
		}

		$len    = max( 5, (int) DIPN_Calendars::value( $cal, 'slot_length' ) ) * 60;
		$step   = max( 5, (int) DIPN_Settings::get( 'slot_step' ) ) * 60;
		$buffer = max( 0, (int) DIPN_Settings::get( 'buffer' ) ) * 60;
		$now    = time();
		$min    = $now + (int) DIPN_Settings::get( 'min_notice' ) * 3600;
		$max    = $now + (int) DIPN_Settings::get( 'max_days' ) * DAY_IN_SECONDS;

		$day_start = $dt->getTimestamp();
		$day_end   = $dt->modify( '+1 day' )->getTimestamp();

		$per_day = (int) DIPN_Settings::get( 'per_day' );
		if ( $per_day > 0 ) {
			$count = 0;
			foreach ( $booked as $b ) {
				if ( $b[0] >= $day_start && $b[0] < $day_end ) {
					$count++;
				}
			}
			if ( $count >= $per_day ) {
				return array();
			}
		}

		$out = array();
		foreach ( array( 1, 2 ) as $w ) {
			if ( ! DIPN_Calendars::value( $cal, "av_{$d}_o{$w}" ) ) {
				continue;
			}
			$s = (string) DIPN_Calendars::value( $cal, "av_{$d}_s{$w}" );
			$e = (string) DIPN_Calendars::value( $cal, "av_{$d}_e{$w}" );
			if ( '' === $s || '' === $e || $s >= $e ) {
				continue;
			}
			$ws = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', "$ymd $s", $tz );
			$we = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', "$ymd $e", $tz );
			if ( ! $ws || ! $we ) {
				continue;
			}
			$end = $we->getTimestamp();
			for ( $t = $ws->getTimestamp(); $t + $len <= $end; $t += $step ) {
				if ( $t < $min || $t > $max ) {
					continue;
				}
				$clash = false;
				foreach ( $booked as $b ) {
					if ( $t < $b[1] + $buffer && $t + $len + $buffer > $b[0] ) {
						$clash = true;
						break;
					}
				}
				if ( ! $clash ) {
					$out[ $t ] = $t;
				}
			}
		}
		ksort( $out );
		return array_values( $out );
	}

	/** Available start times for ONE calendar between two host dates (inclusive). */
	private static function range_one( $cal, $from, $to ) {
		$tz = self::tz();
		$a  = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $from . ' 00:00', $tz );
		$b  = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $to . ' 00:00', $tz );
		if ( ! $a || ! $b || $b < $a ) {
			return array();
		}
		if ( $b->getTimestamp() - $a->getTimestamp() > 70 * DAY_IN_SECONDS ) {
			$b = $a->modify( '+70 days' );
		}
		$booked = DIPN_Bookings::busy_between( $a->modify( '-1 day' )->getTimestamp(), $b->modify( '+2 days' )->getTimestamp(), $cal );
		$out    = array();
		for ( $d = $a; $d <= $b; $d = $d->modify( '+1 day' ) ) {
			foreach ( self::slots_for_date( $d->format( 'Y-m-d' ), $booked, $cal ) as $t ) {
				$out[] = $t;
			}
		}
		return $out;
	}

	/** All available start times for a calendar or a team (a team offers times when anyone is free). */
	public static function range( $from, $to, $target = 'main' ) {
		$r = DIPN_Calendars::resolve( $target );
		if ( ! $r ) {
			return array();
		}
		$all = array();
		foreach ( $r['members'] as $m ) {
			foreach ( self::range_one( $m, $from, $to ) as $t ) {
				$all[ $t ] = $t;
			}
		}
		ksort( $all );
		return array_values( $all );
	}

	/** The first bookable start time from today, or null. */
	public static function first( $target = 'main' ) {
		$tz    = self::tz();
		$today = new DateTimeImmutable( 'now', $tz );
		$days  = (int) DIPN_Settings::get( 'max_days' ) + 1;
		$all   = self::range( $today->format( 'Y-m-d' ), $today->modify( '+' . min( 70, $days ) . ' days' )->format( 'Y-m-d' ), $target );
		return $all ? $all[0] : null;
	}

	/** Is this exact start time still bookable on this calendar? */
	public static function is_valid( $ts, $cal = 'main' ) {
		$ts     = (int) $ts;
		$tz     = self::tz();
		$ymd    = ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( $tz )->format( 'Y-m-d' );
		$booked = DIPN_Bookings::busy_between( $ts - DAY_IN_SECONDS * 2, $ts + DAY_IN_SECONDS * 2, $cal );
		return in_array( $ts, self::slots_for_date( $ymd, $booked, $cal ), true );
	}
}
