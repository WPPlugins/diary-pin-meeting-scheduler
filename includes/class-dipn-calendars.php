<?php
/**
 * Calendars (a person or a service) and teams (a group that shares bookings).
 *
 * The "main" calendar is the plugin's own settings, so a simple one-person site needs nothing else.
 * A calendar stores only what is its own (name, photo, link, hours...). Everything else is shared.
 *
 * @package DiaryPin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DIPN_Calendars {

	const CALS  = 'dipn_calendars';
	const TEAMS = 'dipn_teams';

	/** Settings a calendar can have its own value for. */
	public static function own_keys() {
		$k = array( 'host_avatar', 'meeting_link', 'admin_to', 'slot_length', 'blocked_dates', 'meeting_type', 's1_heading', 's1_body' );
		foreach ( array_keys( DIPN_Settings::days() ) as $d ) {
			foreach ( array( 'on', 'o1', 's1', 'e1', 'o2', 's2', 'e2' ) as $p ) {
				$k[] = "av_{$d}_{$p}";
			}
		}
		return $k;
	}

	/** Slugs that cannot be used because they are taken by links and the main calendar. */
	private static function reserved() {
		return array( 'main', 'schedule', 'book-a-meeting', 'dipn' );
	}

	public static function calendars() {
		$v = get_option( self::CALS, array() );
		return is_array( $v ) ? $v : array();
	}

	public static function teams() {
		$v = get_option( self::TEAMS, array() );
		return is_array( $v ) ? $v : array();
	}

	public static function save_calendars( $c ) {
		update_option( self::CALS, $c, false );
	}

	public static function save_teams( $t ) {
		update_option( self::TEAMS, $t, false );
	}

	/** A calendar's display name. */
	public static function name( $slug ) {
		$c = self::calendars();
		if ( 'main' === $slug || ! isset( $c[ $slug ] ) ) {
			return (string) DIPN_Settings::get( 'host_name' );
		}
		return (string) $c[ $slug ]['name'];
	}

	/** One setting for one calendar, falling back to the shared setting. */
	public static function value( $slug, $key ) {
		$c = self::calendars();
		if ( 'main' !== $slug && isset( $c[ $slug ] ) ) {
			if ( 'host_name' === $key ) {
				return $c[ $slug ]['name'];
			}
			if ( array_key_exists( $key, $c[ $slug ] ) ) {
				return $c[ $slug ][ $key ];
			}
		}
		return DIPN_Settings::get( $key );
	}

	/** Make a slug that is unique across calendars and teams. */
	public static function unique_slug( $name, $ignore = '' ) {
		$base = sanitize_title( $name );
		$base = $base ? $base : 'calendar';
		$used = array_merge( array_keys( self::calendars() ), array_keys( self::teams() ), self::reserved() );
		$slug = $base;
		$i    = 2;
		while ( in_array( $slug, $used, true ) && $slug !== $ignore ) {
			$slug = $base . '-' . $i++;
		}
		return $slug;
	}

	/**
	 * What a button points at: the main calendar, a calendar or a team.
	 *
	 * @return array|null type, slug, name, members (calendar slugs), team (the team record or null).
	 */
	public static function resolve( $target ) {
		$t = sanitize_key( (string) $target );
		$c = self::calendars();
		if ( '' === $t || 'main' === $t ) {
			return array( 'type' => 'calendar', 'slug' => 'main', 'name' => self::name( 'main' ), 'members' => array( 'main' ), 'team' => null );
		}
		if ( isset( $c[ $t ] ) ) {
			return array( 'type' => 'calendar', 'slug' => $t, 'name' => $c[ $t ]['name'], 'members' => array( $t ), 'team' => null );
		}
		$teams = self::teams();
		if ( isset( $teams[ $t ] ) ) {
			$members = array();
			foreach ( (array) $teams[ $t ]['members'] as $m ) {
				if ( 'main' === $m || isset( $c[ $m ] ) ) {
					$members[] = $m;
				}
			}
			if ( $members ) {
				return array( 'type' => 'team', 'slug' => $t, 'name' => $teams[ $t ]['name'], 'members' => $members, 'team' => $teams[ $t ] );
			}
		}
		return null;
	}

	/** Pick who gets a booking in a team: the free member with the fewest upcoming meetings. */
	public static function assign( $free ) {
		if ( 1 === count( $free ) ) {
			return $free[0];
		}
		$best  = $free[0];
		$least = null;
		foreach ( $free as $m ) {
			$n = DIPN_Bookings::upcoming_count( $m );
			if ( null === $least || $n < $least ) {
				$least = $n;
				$best  = $m;
			}
		}
		return $best;
	}
}
