<?php
/**
 * Public REST endpoints used by the booking window.
 *
 * @package DiaryPin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DIPN_REST {

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		register_rest_route(
			'dipn/v1',
			'/slots',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'slots' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'from'  => array( 'required' => true, 'validate_callback' => array( __CLASS__, 'is_ymd' ) ),
					'to'    => array( 'required' => true, 'validate_callback' => array( __CLASS__, 'is_ymd' ) ),
					'first' => array( 'required' => false ),
					'target' => array( 'required' => false ),
				),
			)
		);
		register_rest_route(
			'dipn/v1',
			'/book',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'book' ),
				'permission_callback' => '__return_true',
			)
		);
		// Used by the fast loader to fetch the window's settings only when it is opened.
		register_rest_route(
			'dipn/v1',
			'/config',
			array(
				'methods'             => 'GET',
				'args'                => array( 'target' => array( 'required' => false ) ),
				'callback'            => array( __CLASS__, 'config' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public static function is_ymd( $v ) {
		return is_string( $v ) && (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v );
	}

	private static function fail( $code, $message, $status = 400, $field = '' ) {
		return new WP_REST_Response( array( 'ok' => false, 'code' => $code, 'message' => $message, 'field' => $field ), $status );
	}

	private static function nocache( $res ) {
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	}

	public static function config( WP_REST_Request $r ) {
		$target = (string) $r['target'];
		if ( '' !== $target && ! DIPN_Calendars::resolve( $target ) ) {
			return self::fail( 'unknown', DIPN_Settings::get( 'm_generic' ), 404 );
		}
		return self::nocache( new WP_REST_Response( array( 'config' => DIPN_Frontend::config( $target ), 'css' => DIPN_Frontend::css_vars() ) ) );
	}

	public static function slots( WP_REST_Request $r ) {
		$on     = DIPN_Settings::get( 'booking_enabled' );
		$target = (string) $r['target'];
		if ( '' !== $target && ! DIPN_Calendars::resolve( $target ) ) {
			return self::fail( 'unknown', DIPN_Settings::get( 'm_generic' ), 404 );
		}
		// Short cache: it only holds start times (no personal data) and is dropped when anything changes.
		$ck   = 'dipn_sl_' . md5( implode( '|', array( $target, $r['from'], $r['to'], (int) (bool) $r['first'], (int) $on, get_option( 'dipn_ver', 1 ) ) ) );
		$data = get_transient( $ck );
		if ( ! is_array( $data ) ) {
			$data = array(
				'slots' => $on ? DIPN_Availability::range( $r['from'], $r['to'], $target ) : array(),
				'first' => ( $r['first'] && $on ) ? DIPN_Availability::first( $target ) : null,
			);
			set_transient( $ck, $data, 45 );
		}
		$data['now'] = time();
		return self::nocache( new WP_REST_Response( $data ) );
	}

	/** Is this address a private, loopback or reserved one (i.e. an internal proxy, not a real visitor)? */
	public static function is_internal( $ip ) {
		return ! $ip || ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	}

	/** The right-most public address in a forwarded-for list: the one added by YOUR proxy, not by the visitor. */
	private static function last_public( $list ) {
		$parts = array_map( 'trim', explode( ',', (string) $list ) );
		for ( $i = count( $parts ) - 1; $i >= 0; $i-- ) {
			if ( filter_var( $parts[ $i ], FILTER_VALIDATE_IP ) && ! self::is_internal( $parts[ $i ] ) ) {
				return $parts[ $i ];
			}
		}
		return '';
	}

	/**
	 * The visitor's address, for rate limiting.
	 *
	 * Forwarding headers are only read when the connection comes from an internal address (a local proxy such as
	 * Varnish) or when the admin chose a header on the Advanced tab. For X-Forwarded-For the right-most public
	 * address is used, because the left-most one is written by the visitor and can be faked.
	 */
	public static function client_ip() {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$sel = DIPN_Settings::get( 'ip_header' );
		$h   = function ( $name ) {
			return isset( $_SERVER[ $name ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $name ] ) ) : '';
		};
		$found = '';
		if ( 'none' === $sel && self::is_internal( $ip ) ) {
			$cf = trim( $h( 'HTTP_CF_CONNECTING_IP' ) );
			if ( filter_var( $cf, FILTER_VALIDATE_IP ) ) {
				$found = $cf;
			} else {
				$found = self::last_public( $h( 'HTTP_X_FORWARDED_FOR' ) );
				if ( '' === $found && filter_var( trim( $h( 'HTTP_X_REAL_IP' ) ), FILTER_VALIDATE_IP ) ) {
					$found = trim( $h( 'HTTP_X_REAL_IP' ) );
				}
			}
		} elseif ( 'cf' === $sel ) {
			$cf    = trim( $h( 'HTTP_CF_CONNECTING_IP' ) );
			$found = filter_var( $cf, FILTER_VALIDATE_IP ) ? $cf : '';
		} elseif ( 'xff' === $sel ) {
			$found = self::last_public( $h( 'HTTP_X_FORWARDED_FOR' ) );
		} elseif ( 'xreal' === $sel ) {
			$xr    = trim( $h( 'HTTP_X_REAL_IP' ) );
			$found = filter_var( $xr, FILTER_VALIDATE_IP ) ? $xr : '';
		}
		if ( '' !== $found ) {
			$ip = $found;
		}
		return (string) apply_filters( 'dipn_client_ip', $ip );
	}

	/** Strip links, email addresses and markup characters from a person's name or company. */
	private static function clean_person( $v, $max = 190 ) {
		$v = is_scalar( $v ) ? sanitize_text_field( (string) $v ) : '';
		$v = preg_replace( '~(?:https?:|ftp:)?//\S*|\bwww\.\S+|\S+@\S+|\b[a-z0-9-]+\.(?:com|net|org|io|co|uk|info|biz|xyz|ru|cn|top|link|click|shop|site|online)\b\S*~iu', ' ', $v );
		$v = preg_replace( '/\+?\d[\d\s().\-]{6,}\d/', ' ', $v );
		$v = preg_replace( '/[<>"\r\n;,]+/', ' ', $v );
		$v = trim( preg_replace( '/\s+/u', ' ', $v ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $max ) : substr( $v, 0, $max );
	}

	/** Read a counter straight from the database. Needed inside the lock: an earlier read in this request is cached. */
	private static function fresh( $key ) {
		wp_cache_delete( '_transient_' . $key, 'options' );
		wp_cache_delete( '_transient_timeout_' . $key, 'options' );
		$no = wp_cache_get( 'notoptions', 'options' );
		if ( is_array( $no ) ) {
			unset( $no[ '_transient_' . $key ], $no[ '_transient_timeout_' . $key ] );
			wp_cache_set( 'notoptions', $no, 'options' );
		}
		return (int) get_transient( $key );
	}

	/** Per-address counter key (hashed, so no address is stored in the options table). */
	private static function mail_key( $email ) {
		return 'dipn_em_' . md5( strtolower( trim( $email ) ) . wp_salt() );
	}

	private static function clean( $v, $max = 190 ) {
		$v = is_scalar( $v ) ? sanitize_text_field( (string) $v ) : '';
		return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $max ) : substr( $v, 0, $max );
	}

	private static function clean_area( $v ) {
		$v = is_scalar( $v ) ? sanitize_textarea_field( (string) $v ) : '';
		return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, 3000 ) : substr( $v, 0, 3000 );
	}

	public static function book( WP_REST_Request $r ) {
		$m = function ( $k ) {
			return DIPN_Settings::get( $k );
		};

		if ( ! $m( 'booking_enabled' ) ) {
			return self::fail( 'closed', $m( 'm_closed' ), 403 );
		}

		$p = $r->get_json_params();
		$p = is_array( $p ) ? $p : array();

		// Bot checks: a hidden field and a human-speed minimum measured from when the window opened.
		if ( ! empty( $p['hp'] ) || ! isset( $p['elapsed'] ) || ! is_numeric( $p['elapsed'] ) || (float) $p['elapsed'] < (float) $m( 'min_seconds' ) ) {
			return self::fail( 'generic', $m( 'm_generic' ) );
		}

		// Limits. Counted per visitor, per email address and for the whole site.
		$ip       = self::client_ip();
		$k_ip     = 'dipn_ip_' . md5( $ip . wp_salt() );
		$k_try    = 'dipn_try_' . md5( $ip . wp_salt() );
		$k_site   = 'dipn_site';
		$limit    = (int) $m( 'rate_limit' );
		if ( (int) get_transient( $k_ip ) >= $limit || (int) get_transient( $k_try ) >= $limit * 6 || (int) get_transient( $k_site ) >= (int) $m( 'site_limit' ) ) {
			return self::fail( 'rate', $m( 'm_rate' ), 429 );
		}
		set_transient( $k_try, (int) get_transient( $k_try ) + 1, HOUR_IN_SECONDS );

		$d = array(
			'name'    => self::clean_person( isset( $p['name'] ) ? $p['name'] : '', 80 ),
			'email'   => sanitize_email( isset( $p['email'] ) ? (string) $p['email'] : '' ),
			'phone'   => self::clean( isset( $p['phone'] ) ? $p['phone'] : '', 60 ),
			'company' => self::clean_person( isset( $p['company'] ) ? $p['company'] : '' ),
			'message' => self::clean_area( isset( $p['message'] ) ? $p['message'] : '' ),
			'custom1' => self::clean( isset( $p['custom1'] ) ? $p['custom1'] : '', 500 ),
			'custom2' => self::clean( isset( $p['custom2'] ) ? $p['custom2'] : '', 500 ),
		);

		foreach ( array( 'name', 'email', 'phone', 'company', 'message', 'custom1', 'custom2' ) as $f ) {
			if ( ! $m( "f_{$f}_enabled" ) ) {
				$d[ $f ] = '';
				continue;
			}
			if ( $m( "f_{$f}_required" ) && '' === $d[ $f ] ) {
				return self::fail( 'required', $m( 'm_required' ), 400, $f );
			}
		}
		if ( ! is_email( $d['email'] ) ) {
			return self::fail( 'email', $m( 'm_email' ), 400, 'email' );
		}
		if ( $m( 'f_consent_enabled' ) && $m( 'f_consent_required' ) && empty( $p['consent'] ) ) {
			return self::fail( 'consent', $m( 'm_consent' ), 400, 'consent' );
		}

		$max_mail = (int) apply_filters( 'dipn_max_bookings_per_email_per_day', 3 );
		$k_mail   = self::mail_key( $d['email'] );
		if ( (int) get_transient( $k_mail ) >= $max_mail ) {
			return self::fail( 'rate', $m( 'm_rate' ), 429 );
		}

		$colleagues = array();
		if ( $m( 'col_enabled' ) && ! empty( $p['colleagues'] ) && is_array( $p['colleagues'] ) ) {
			foreach ( array_slice( $p['colleagues'], 0, (int) $m( 'col_max' ) ) as $c ) {
				$c = sanitize_email( is_scalar( $c ) ? (string) $c : '' );
				if ( '' === $c ) {
					continue;
				}
				if ( ! is_email( $c ) ) {
					return self::fail( 'email', $m( 'm_email' ), 400, 'colleague' );
				}
				$colleagues[] = $c;
			}
		}
		// Colleagues are emailed too, so they count against the same per-address daily limit. Over-limit ones are dropped quietly.
		$colleagues = array_values(
			array_filter(
				array_unique( array_map( 'strtolower', $colleagues ) ),
				function ( $c ) use ( $max_mail, $d ) {
					return strtolower( $d['email'] ) !== $c && (int) get_transient( self::mail_key( $c ) ) < $max_mail;
				}
			)
		);
		$d['attendees'] = implode( ', ', $colleagues );
		$d['guest_tz']  = isset( $p['tz'] ) && is_string( $p['tz'] ) && in_array( $p['tz'], timezone_identifiers_list(), true ) ? $p['tz'] : '';

		$ts         = isset( $p['start'] ) ? (int) $p['start'] : 0;
		$d['start'] = $ts;
		$target     = DIPN_Calendars::resolve( isset( $p['target'] ) ? (string) $p['target'] : '' );
		if ( ! $target ) {
			return self::fail( 'generic', $m( 'm_generic' ) );
		}

		// Take a lock so two visitors cannot book the same time. Some hosts do not support
		// database locks: then we book anyway and double-check straight afterwards.
		global $wpdb;
		$got    = $wpdb->get_var( "SELECT GET_LOCK('dipn_book', 5)" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$locked = ( '1' === (string) $got );
		if ( null !== $got && ! $locked && '0' === (string) $got ) {
			return self::fail( 'generic', $m( 'm_generic' ), 503 ); // Another booking is in progress for more than 5 seconds.
		}
		$b     = false;
		$free  = array();
		$limited = false;
		// Inside the lock, so parallel requests cannot all read the counters before any of them is written.
		if ( self::fresh( $k_ip ) >= $limit || self::fresh( $k_site ) >= (int) $m( 'site_limit' ) || self::fresh( $k_mail ) >= $max_mail ) {
			$limited = true;
		}
		foreach ( $limited ? array() : $target['members'] as $member ) {
			if ( DIPN_Availability::is_valid( $ts, $member ) ) {
				$free[] = $member;
			}
		}
		$valid = (bool) $free;
		if ( $valid ) {
			// A team gives the booking to whoever is free and has the fewest upcoming meetings.
			$d['calendar'] = DIPN_Calendars::assign( $free );
			$d['end']      = $ts + (int) DIPN_Calendars::value( $d['calendar'], 'slot_length' ) * 60;
			$b             = DIPN_Bookings::create( $d );
			if ( $b && DIPN_Bookings::has_earlier_conflict( $b ) ) {
				DIPN_Bookings::delete( $b->id );
				$b     = false;
				$valid = false;
			}
			if ( $b ) {
				set_transient( $k_ip, self::fresh( $k_ip ) + 1, HOUR_IN_SECONDS );
				set_transient( $k_site, self::fresh( $k_site ) + 1, HOUR_IN_SECONDS );
				foreach ( array_merge( array( $d['email'] ), $colleagues ) as $addr ) {
					$k = self::mail_key( $addr );
					set_transient( $k, self::fresh( $k ) + 1, DAY_IN_SECONDS );
				}
			}
		}
		if ( $locked ) {
			$wpdb->query( "SELECT RELEASE_LOCK('dipn_book')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		if ( $limited ) {
			return self::fail( 'rate', $m( 'm_rate' ), 429 );
		}
		if ( ! $valid ) {
			return self::fail( 'taken', $m( 'm_slot_taken' ), 409 );
		}
		if ( ! $b ) {
			return self::fail( 'generic', $m( 'm_generic' ), 500 );
		}

		DIPN_Mailer::send_confirmation( $b );

		return new WP_REST_Response(
			array(
				'ok'     => true,
				'start'  => (int) $b->start_ts,
				'end'    => (int) $b->end_ts,
				'link'    => DIPN_Mailer::link( $b ),
				'details' => DIPN_Mailer::details( $b ),
				'google' => DIPN_Mailer::google_url( $b ),
				'ics'    => DIPN_Mailer::ics_url( $b ),
			)
		);
	}
}
