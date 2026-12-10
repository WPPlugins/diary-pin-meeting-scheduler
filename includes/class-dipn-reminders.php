<?php
/**
 * Automatic reminders: a cron job sends the reminder email at the right time.
 *
 * @package DiaryPin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the plugin's own bookings table; reminders are claimed with an atomic UPDATE and must never be cached.
class DIPN_Reminders {

	/** When the reminder for a booking is due (unix time). */
	public static function due_ts( $b ) {
		$start = (int) $b->start_ts;
		if ( 'hours' === DIPN_Settings::get( 'rem_mode' ) ) {
			$due = $start - max( 1, (int) DIPN_Settings::get( 'rem_hours' ) ) * HOUR_IN_SECONDS;
		} else {
			$tz  = DIPN_Availability::tz();
			$day = ( new DateTimeImmutable( '@' . $start ) )->setTimezone( $tz )->format( 'Y-m-d' );
			$dt  = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $day . ' ' . DIPN_Settings::get( 'rem_time' ), $tz );
			$due = $dt ? $dt->getTimestamp() : $start - HOUR_IN_SECONDS;
		}
		// Never later than half an hour before the meeting.
		return min( $due, $start - 30 * MINUTE_IN_SECONDS );
	}

	/** Cron job: send every reminder that is due. */
	public static function run() {
		if ( ! DIPN_Settings::get( 'rem_on' ) ) {
			return;
		}
		global $wpdb;
		$now  = time();
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE status = 'confirmed' AND reminded_at = 0 AND start_ts > %d AND start_ts < %d ORDER BY start_ts ASC LIMIT 60", DIPN_Bookings::table(), $now, $now + 3 * DAY_IN_SECONDS ) );
		foreach ( (array) $rows as $b ) {
			$due     = self::due_ts( $b );
			$created = strtotime( $b->created . ' UTC' );
			if ( $created >= $due ) {
				// Booked after the reminder time: the confirmation is enough.
				DIPN_Bookings::update_fields( $b->id, array( 'reminded_at' => -1 ) );
				continue;
			}
			if ( $now >= $due ) {
				// Claim it first: only the run that flips reminded_at from 0 sends, so two overlapping runs never double-send.
				$claimed = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET reminded_at = -3 WHERE id = %d AND reminded_at = 0', DIPN_Bookings::table(), $b->id ) );
				if ( 1 === (int) $claimed ) {
					self::send( $b );
				}
			}
		}
	}

	/** Send the reminder for one booking now. reminded_at: time sent, or -2 if it failed. */
	public static function send( $b ) {
		$ok = DIPN_Mailer::send_reminder( $b );
		DIPN_Bookings::update_fields( $b->id, array( 'reminded_at' => $ok ? time() : -2 ) );
		return $ok;
	}
}
