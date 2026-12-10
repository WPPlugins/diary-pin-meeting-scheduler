<?php
/**
 * Emails, calendar links and the .ics file.
 *
 * @package DiaryPin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DIPN_Mailer {

	const LOG = 'dipn_mail_log';

	/** Format a date or time in a given zone. */
	private static function fmt( $kind, $ts, $tzname ) {
		try {
			$tz = new DateTimeZone( $tzname ? $tzname : 'UTC' );
		} catch ( Exception $e ) {
			$tz = new DateTimeZone( 'UTC' );
		}
		if ( 'date' === $kind ) {
			return wp_date( 'l j F Y', (int) $ts, $tz );
		}
		$f = DIPN_Settings::get( 'time_format' );
		$f = '24' === $f ? 'H:i' : ( '12' === $f ? 'g:i A' : get_option( 'time_format', 'g:i a' ) );
		return wp_date( $f, (int) $ts, $tz );
	}

	/** The calendar a booking belongs to. */
	private static function cal( $b ) {
		return ( isset( $b->calendar ) && $b->calendar ) ? $b->calendar : 'main';
	}

	/** The raw meeting text for a booking: the one added to this booking, else the calendar's. */
	public static function raw_meeting( $b ) {
		$own = isset( $b->meeting_link ) ? trim( (string) $b->meeting_link ) : '';
		return '' !== $own ? $own : trim( (string) DIPN_Calendars::value( self::cal( $b ), 'meeting_link' ) );
	}

	/**
	 * Split meeting text into the join link and the full details.
	 * Works with a plain link or a whole pasted Teams, Zoom or Meet invite (the video-call link is preferred).
	 *
	 * @return array{url:string,info:string}
	 */
	public static function parse_meeting( $raw ) {
		$raw = trim( str_replace( "\r", '', (string) $raw ) );
		if ( '' === $raw ) {
			return array( 'url' => '', 'info' => '' );
		}
		if ( ! preg_match_all( '~https?://[^\s<>"\']+~i', $raw, $m ) ) {
			return array( 'url' => '', 'info' => $raw );
		}
		$pick = $m[0][0];
		foreach ( $m[0] as $u ) {
			if ( preg_match( '~(teams\.microsoft\.com|teams\.live\.com|meet\.google\.com|zoom\.(us|com)|whereby\.com|webex\.com|gotomeet|meet\.jit\.si|bluejeans\.com)~i', $u ) ) {
				$pick = $u;
				break;
			}
		}
		$pick = esc_url_raw( rtrim( $pick, '.,;:)>]' ), array( 'http', 'https' ) );
		$info = ( rtrim( $raw, '/' ) === rtrim( $pick, '/' ) ) ? '' : $raw;
		return array( 'url' => $pick, 'info' => $info );
	}

	/** The join link (for the button) for a booking. */
	public static function link( $b ) {
		return self::parse_meeting( self::raw_meeting( $b ) )['url'];
	}

	/** Extra joining text (meeting ID, passcode, dial-in...) for a booking, or ''. */
	public static function details( $b ) {
		return self::parse_meeting( self::raw_meeting( $b ) )['info'];
	}

	public static function cancel_url( $b ) {
		return add_query_arg( 'dipn_cancel', $b->token, home_url( '/' ) );
	}

	public static function ics_url( $b ) {
		return add_query_arg( 'dipn_ics', $b->token, home_url( '/' ) );
	}

	public static function google_url( $b ) {
		$fmt  = function ( $ts ) {
			return gmdate( 'Ymd\THis\Z', (int) $ts );
		};
		$host = DIPN_Calendars::value( self::cal( $b ), 'host_name' );
		$link = self::link( $b );
		$args = array(
			'action' => 'TEMPLATE',
			'text'   => rawurlencode( sprintf( 'Meeting with %s', $host ) ),
			'dates'  => $fmt( $b->start_ts ) . '/' . $fmt( $b->end_ts ),
		);
		$info = self::details( $b );
		if ( $link || $info ) {
			$args['details']  = rawurlencode( substr( $info ? $info : 'Join: ' . $link, 0, 1500 ) );
		}
		if ( $link ) {
			$args['location'] = rawurlencode( $link );
		}
		return add_query_arg( $args, 'https://calendar.google.com/calendar/render' );
	}

	/** Token map for the templates. */
	public static function tokens( $b ) {
		$host_tz  = DIPN_Settings::get( 'timezone' );
		$guest_tz = $b->guest_tz ? $b->guest_tz : $host_tz;
		$att      = trim( (string) $b->attendees );
		return array(
			'{name}'           => $b->name,
			'{email}'          => $b->email,
			'{phone}'          => $b->phone ? $b->phone : '-',
			'{company}'        => $b->company ? $b->company : '-',
			'{message}'        => $b->message ? $b->message : '-',
			'{custom1}'        => $b->custom1 ? $b->custom1 : '-',
			'{custom2}'        => $b->custom2 ? $b->custom2 : '-',
			'{date_guest}'     => self::fmt( 'date', $b->start_ts, $guest_tz ),
			'{time_guest}'     => self::fmt( 'time', $b->start_ts, $guest_tz ),
			'{timezone_guest}' => $guest_tz,
			'{date_host}'      => self::fmt( 'date', $b->start_ts, $host_tz ),
			'{time_host}'      => self::fmt( 'time', $b->start_ts, $host_tz ),
			'{timezone_host}'  => $host_tz,
			'{minutes}'        => (string) round( ( $b->end_ts - $b->start_ts ) / 60 ),
			'{meeting_link}'   => self::link( $b ) ? self::link( $b ) : __( 'to be confirmed', 'diary-pin-meeting-scheduler' ),
			'{meeting_details}' => self::raw_meeting( $b ) ? self::raw_meeting( $b ) : __( 'to be confirmed', 'diary-pin-meeting-scheduler' ),
			'{cancel_link}'    => self::cancel_url( $b ),
			'{calendar_link}'  => self::google_url( $b ),
			'{attendees}'      => $att ? $att : '-',
			'{host_name}'      => DIPN_Calendars::value( self::cal( $b ), 'host_name' ),
			'{calendar}'       => DIPN_Calendars::name( self::cal( $b ) ),
			'{site_name}'      => get_bloginfo( 'name' ),
			'{site_url}'       => home_url( '/' ),
		);
	}

	private static function render( $tpl, $tokens, $oneline = false ) {
		$out = strtr( (string) $tpl, $tokens );
		return $oneline ? trim( preg_replace( '/\s+/', ' ', $out ) ) : $out;
	}

	private static function headers( $html = true ) {
		$name  = preg_replace( '/[\r\n<>",;]/', '', (string) DIPN_Settings::get( 'from_name' ) );
		$email = sanitize_email( DIPN_Settings::get( 'from_email' ) );
		$h     = array( 'Content-Type: ' . ( $html ? 'text/html' : 'text/plain' ) . '; charset=UTF-8' );
		if ( $email ) {
			$h[] = 'From: ' . $name . ' <' . $email . '>';
		}
		return $h;
	}

	/** The address visitors reply to: the first notification address. */
	private static function host_reply( $b ) {
		$first = trim( explode( ',', (string) DIPN_Calendars::value( self::cal( $b ), 'admin_to' ) )[0] );
		return is_email( $first ) ? $first : '';
	}

	/** Build an .ics file body. */
	public static function ics( $b ) {
		$esc        = function ( $s ) {
			return str_replace( array( '\\', ';', ',', "\r\n", "\n", "\r" ), array( '\\\\', '\;', '\,', '\n', '\n', '\n' ), (string) $s );
		};
		$host       = DIPN_Calendars::value( self::cal( $b ), 'host_name' );
		$link       = self::link( $b );
		$host_email = sanitize_email( DIPN_Settings::get( 'from_email' ) );
		$l          = array(
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:-//Diary Pin//EN',
			'CALSCALE:GREGORIAN',
			'METHOD:PUBLISH',
			'BEGIN:VEVENT',
			'UID:' . $b->token . '@' . wp_parse_url( home_url(), PHP_URL_HOST ),
			'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
			'DTSTART:' . gmdate( 'Ymd\THis\Z', (int) $b->start_ts ),
			'DTEND:' . gmdate( 'Ymd\THis\Z', (int) $b->end_ts ),
			'SUMMARY:' . $esc( 'Meeting with ' . $host ),
			'DESCRIPTION:' . $esc( self::details( $b ) ? self::details( $b ) : ( $link ? 'Join: ' . $link : 'Meeting with ' . $host ) ),
		);
		if ( $link ) {
			$l[] = 'LOCATION:' . $esc( $link );
			$l[] = 'URL:' . $link;
		}
		if ( $host_email ) {
			$l[] = 'ORGANIZER;CN=' . $esc( $host ) . ':mailto:' . $host_email;
		}
		$l[] = 'STATUS:CONFIRMED';
		$l[] = 'END:VEVENT';
		$l[] = 'END:VCALENDAR';
		return implode( "\r\n", $l ) . "\r\n";
	}

	/**
	 * Send one email. The calendar file is attached in memory (no temp files) and HTML mail gets a
	 * plain-text alternative. Failures are written to the log so the admin can see them.
	 */
	private static function send( $to, $subject, $message, $headers, $ics, $booking_id, $alt = '' ) {
		$errors = array();
		$catch  = function ( $err ) use ( &$errors ) {
			$errors[] = is_wp_error( $err ) ? $err->get_error_message() : 'unknown error';
		};
		$extras = function ( $mailer ) use ( $ics, $alt ) {
			try {
				if ( $alt ) {
					$mailer->AltBody = $alt; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
				}
				if ( $ics ) {
					$mailer->addStringAttachment( $ics, 'meeting.ics', 'base64', 'text/calendar; charset=utf-8; method=PUBLISH' );
				}
			} catch ( Exception $e ) {
				return; // Send without the attachment rather than not at all.
			}
		};
		add_action( 'wp_mail_failed', $catch );
		add_action( 'phpmailer_init', $extras );
		$ok = wp_mail( $to, $subject, $message, $headers );
		remove_action( 'wp_mail_failed', $catch );
		remove_action( 'phpmailer_init', $extras );
		if ( ! $ok ) {
			self::log( $to, $subject, $errors ? implode( '; ', $errors ) : __( 'WordPress could not send the email.', 'diary-pin-meeting-scheduler' ), $booking_id );
		}
		return (bool) $ok;
	}

	private static function log( $to, $subject, $error, $booking_id ) {
		$log = get_option( self::LOG, array() );
		$log = is_array( $log ) ? $log : array();
		array_unshift(
			$log,
			array(
				't'       => time(),
				'to'      => is_array( $to ) ? implode( ', ', $to ) : (string) $to,
				'subject' => (string) $subject,
				'error'   => (string) $error,
				'booking' => (int) $booking_id,
			)
		);
		// Keep at most 30 entries from the last 30 days: the log contains visitor addresses.
		$log = array_filter( $log, function ( $e ) {
			return isset( $e['t'] ) && $e['t'] > time() - 30 * DAY_IN_SECONDS;
		} );
		update_option( self::LOG, array_slice( array_values( $log ), 0, 30 ), false );
	}

	private static function when_text( $t, $who ) {
		return $t[ '{date_' . $who . '}' ] . ' · ' . $t[ '{time_' . $who . '}' ] . ' (' . $t[ '{timezone_' . $who . '}' ] . ')';
	}

	/**
	 * Build one email: subject, body and plain-text alternative.
	 *
	 * @param string $kind guest | admin | cancel
	 * @return array{subject:string,body:string,alt:string,html:bool}
	 */
	public static function compose( $kind, $b ) {
		// Reminders reuse the visitor and host layouts, with their own wording.
		$layout = ( 'reminder' === $kind || 'update' === $kind ) ? 'guest' : ( ( 'reminder_admin' === $kind ) ? 'admin' : $kind );
		$p      = array( 'guest' => 'guest', 'admin' => 'admin', 'cancel' => 'cancel', 'reminder' => 'rem', 'update' => 'upd' );
		$t      = self::tokens( $b );
		$link   = self::link( $b );
		$info   = self::details( $b );
		if ( 'reminder_admin' === $kind ) {
			$subject = self::render( __( 'Meeting reminder: {name}, {date_host} at {time_host}', 'diary-pin-meeting-scheduler' ), $t, true );
			$heading = __( 'A meeting is coming up', 'diary-pin-meeting-scheduler' );
			$intro   = self::render( __( 'You have a meeting with {name} coming up. The details are below.', 'diary-pin-meeting-scheduler' ), $t );
		} else {
			$subject = self::render( DIPN_Settings::get( $p[ $kind ] . '_subject' ), $t, true );
			$heading = self::render( DIPN_Settings::get( $p[ $kind ] . '_heading' ), $t, true );
			$intro   = self::render( DIPN_Settings::get( $p[ $kind ] . '_body' ), $t );
		}
		$o = array(
			'subject'   => $subject,
			'heading'   => $heading,
			'intro'     => $intro,
			'footer'    => self::render( DIPN_Settings::get( 'email_footer' ), $t ),
			'rows'      => array(),
			'buttons'   => array(),
			'preheader' => $t['{date_guest}'] . ' · ' . $t['{time_guest}'],
		);

		if ( 'guest' === $layout ) {
			$o['rows'][] = array( __( 'When', 'diary-pin-meeting-scheduler' ), self::when_text( $t, 'guest' ) );
			/* translators: %s: number of minutes. */
			$o['rows'][] = array( __( 'Length', 'diary-pin-meeting-scheduler' ), sprintf( __( '%s minutes', 'diary-pin-meeting-scheduler' ), $t['{minutes}'] ) );
			$o['rows'][] = array( __( 'With', 'diary-pin-meeting-scheduler' ), $t['{host_name}'] );
			if ( $info ) {
				$o['rows'][] = array( __( 'Joining details', 'diary-pin-meeting-scheduler' ), $info, true );
			} elseif ( $link ) {
				$o['rows'][] = array( __( 'Join link', 'diary-pin-meeting-scheduler' ), $link, $link );
			} elseif ( 'reminder' === $kind || 'update' === $kind ) {
				$o['rows'][] = array( __( 'Join link', 'diary-pin-meeting-scheduler' ), __( 'We will send the link separately.', 'diary-pin-meeting-scheduler' ) );
			}
			if ( trim( (string) $b->attendees ) ) {
				$o['rows'][] = array( __( 'Also invited', 'diary-pin-meeting-scheduler' ), $b->attendees );
			}
			if ( $link ) {
				$o['buttons'][] = array( __( 'Join meeting', 'diary-pin-meeting-scheduler' ), $link, true );
			}
			$o['buttons'][] = array( __( 'Add to Google Calendar', 'diary-pin-meeting-scheduler' ), self::google_url( $b ), ! $link );
			$o['buttons'][] = array( __( 'Apple / Outlook (.ics)', 'diary-pin-meeting-scheduler' ), self::ics_url( $b ), false );
			$o['note']      = array( 'text' => __( 'Need to cancel?', 'diary-pin-meeting-scheduler' ), 'label' => __( 'Cancel this meeting', 'diary-pin-meeting-scheduler' ), 'url' => self::cancel_url( $b ) );
		} elseif ( 'admin' === $layout ) {
			$o['preheader'] = $b->name . ' · ' . $t['{date_host}'] . ' ' . $t['{time_host}'];
			if ( DIPN_Calendars::calendars() ) {
				$o['rows'][] = array( __( 'Calendar', 'diary-pin-meeting-scheduler' ), $t['{calendar}'] );
			}
			$o['rows'][] = array( __( 'When', 'diary-pin-meeting-scheduler' ), self::when_text( $t, 'host' ) );
			if ( $t['{timezone_guest}'] !== $t['{timezone_host}'] ) {
				$o['rows'][] = array( __( "Visitor's time", 'diary-pin-meeting-scheduler' ), self::when_text( $t, 'guest' ) );
			}
			$o['rows'][] = array( DIPN_Settings::get( 'f_name_label' ), $b->name );
			$o['rows'][] = array( DIPN_Settings::get( 'f_email_label' ), $b->email, 'mailto:' . $b->email );
			foreach ( array( 'phone', 'company', 'message', 'custom1', 'custom2' ) as $f ) {
				if ( '' !== (string) $b->$f && DIPN_Settings::get( "f_{$f}_enabled" ) ) {
					$o['rows'][] = array( DIPN_Settings::get( "f_{$f}_label" ), $b->$f );
				}
			}
			if ( $info ) {
				$o['rows'][] = array( __( 'Joining details', 'diary-pin-meeting-scheduler' ), $info, true );
			} elseif ( $link ) {
				$o['rows'][] = array( __( 'Join link', 'diary-pin-meeting-scheduler' ), $link, $link );
			}
			if ( trim( (string) $b->attendees ) ) {
				$o['rows'][] = array( __( 'Colleagues', 'diary-pin-meeting-scheduler' ), $b->attendees );
			}
			$join_first = ( $link && 'reminder_admin' === $kind );
			if ( $join_first ) {
				$o['buttons'][] = array( __( 'Join meeting', 'diary-pin-meeting-scheduler' ), $link, true );
			}
			/* translators: %s: visitor name. */
			$o['buttons'][] = array( sprintf( __( 'Reply to %s', 'diary-pin-meeting-scheduler' ), $b->name ), 'mailto:' . $b->email, ! $join_first );
			$o['buttons'][] = array( __( 'Open bookings', 'diary-pin-meeting-scheduler' ), admin_url( 'admin.php?page=diary-pin' ), false );
		} else { // cancel.
			$o['rows'][]    = array( __( 'Was scheduled for', 'diary-pin-meeting-scheduler' ), self::when_text( $t, 'guest' ) );
			$o['buttons'][] = array( __( 'Book another time', 'diary-pin-meeting-scheduler' ), home_url( '/' ), true );
		}

		$r    = DIPN_Email::render( $o );
		$html = 'plain' !== DIPN_Settings::get( 'email_format' );
		return array(
			'subject' => $subject,
			'body'    => $html ? $r['html'] : $r['text'],
			'alt'     => $html ? $r['text'] : '',
			'html'    => $html,
		);
	}

	/** Tell the visitor their meeting was updated (new time and/or link), with a fresh calendar file. */
	public static function send_update( $b ) {
		$id  = isset( $b->id ) ? (int) $b->id : 0;
		$ics = DIPN_Settings::get( 'attach_ics' ) ? self::ics( $b ) : '';
		$m   = self::compose( 'update', $b );
		$h   = self::headers( $m['html'] );
		foreach ( array_filter( array_map( 'trim', explode( ',', (string) $b->attendees ) ) ) as $cc ) {
			if ( is_email( $cc ) ) {
				$h[] = 'Cc: ' . $cc;
			}
		}
		if ( self::host_reply( $b ) ) {
			$h[] = 'Reply-To: ' . self::host_reply( $b );
		}
		return self::send( $b->email, $m['subject'], $m['body'], $h, $ics, $id, $m['alt'] );
	}

	/**
	 * Send the reminder (or the meeting link) for one booking: to the visitor, and to the host if switched on.
	 *
	 * @return bool True when everything that should be sent was sent.
	 */
	public static function send_reminder( $b ) {
		$id  = isset( $b->id ) ? (int) $b->id : 0;
		$ics = DIPN_Settings::get( 'attach_ics' ) ? self::ics( $b ) : '';
		$ok  = true;
		$m   = self::compose( 'reminder', $b );
		$h   = self::headers( $m['html'] );
		foreach ( array_filter( array_map( 'trim', explode( ',', (string) $b->attendees ) ) ) as $cc ) {
			if ( is_email( $cc ) ) {
				$h[] = 'Cc: ' . $cc;
			}
		}
		if ( self::host_reply( $b ) ) {
			$h[] = 'Reply-To: ' . self::host_reply( $b );
		}
		$ok = self::send( $b->email, $m['subject'], $m['body'], $h, $ics, $id, $m['alt'] ) && $ok;
		if ( DIPN_Settings::get( 'rem_host_on' ) ) {
			$m     = self::compose( 'reminder_admin', $b );
			$h     = self::headers( $m['html'] );
			$reply = trim( preg_replace( '/[\r\n<>",;]/', '', (string) $b->name ) );
			$h[]   = 'Reply-To: ' . $reply . ' <' . sanitize_email( $b->email ) . '>';
			$ok    = self::send( DIPN_Calendars::value( self::cal( $b ), 'admin_to' ), $m['subject'], $m['body'], $h, $ics, $id, $m['alt'] ) && $ok;
		}
		return $ok;
	}

	/** @return bool True when every email that should be sent was sent. */
	public static function send_confirmation( $b ) {
		$ics = DIPN_Settings::get( 'attach_ics' ) ? self::ics( $b ) : '';
		$ok  = true;
		$id  = isset( $b->id ) ? (int) $b->id : 0;

		if ( DIPN_Settings::get( 'guest_on' ) ) {
			$m = self::compose( 'guest', $b );
			$h = self::headers( $m['html'] );
			foreach ( array_filter( array_map( 'trim', explode( ',', (string) $b->attendees ) ) ) as $cc ) {
				if ( is_email( $cc ) ) {
					$h[] = 'Cc: ' . $cc;
				}
			}
			if ( self::host_reply( $b ) ) {
				$h[] = 'Reply-To: ' . self::host_reply( $b );
			}
			$ok = self::send( $b->email, $m['subject'], $m['body'], $h, $ics, $id, $m['alt'] ) && $ok;
		}

		if ( DIPN_Settings::get( 'admin_on' ) ) {
			$m     = self::compose( 'admin', $b );
			$h     = self::headers( $m['html'] );
			$reply = trim( preg_replace( '/[\r\n<>",;]/', '', (string) $b->name ) );
			$h[]   = 'Reply-To: ' . $reply . ' <' . sanitize_email( $b->email ) . '>';
			$ok    = self::send( DIPN_Calendars::value( self::cal( $b ), 'admin_to' ), $m['subject'], $m['body'], $h, $ics, $id, $m['alt'] ) && $ok;
		}

		DIPN_Bookings::set_mail_status( $id, $ok ? 'ok' : 'failed' );
		return $ok;
	}

	/** @param bool $by_guest True when the visitor cancelled (so tell the host). */
	public static function send_cancellation( $b, $by_guest ) {
		$m  = self::compose( 'cancel', $b );
		$id = isset( $b->id ) ? (int) $b->id : 0;
		if ( DIPN_Settings::get( 'cancel_guest_on' ) ) {
			$h = self::headers( $m['html'] );
			if ( self::host_reply( $b ) ) {
				$h[] = 'Reply-To: ' . self::host_reply( $b );
			}
			self::send( $b->email, $m['subject'], $m['body'], $h, '', $id, $m['alt'] );
		}
		if ( $by_guest && DIPN_Settings::get( 'cancel_admin_on' ) ) {
			self::send( DIPN_Calendars::value( self::cal( $b ), 'admin_to' ), $m['subject'], $m['body'], self::headers( $m['html'] ), '', $id, $m['alt'] );
		}
	}

	public static function get_log() {
		$log = get_option( self::LOG, array() );
		return is_array( $log ) ? $log : array();
	}

	public static function clear_log() {
		delete_option( self::LOG );
	}
}
