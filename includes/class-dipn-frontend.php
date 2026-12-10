<?php
/**
 * Front end: assets, shortcode, and the ics / cancel pages.
 *
 * @package DiaryPin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DIPN_Frontend {

	private static $enqueued = false;

	public static function init() {
		add_shortcode( 'diary_pin', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ) );
		add_action( 'template_redirect', array( __CLASS__, 'pages' ), 1 );
		add_action( 'wp_footer', array( __CLASS__, 'footer_loader' ), 20 );
	}

	public static function register() {
		self::register_assets();
		if ( 'always' === DIPN_Settings::get( 'load_mode' ) ) {
			self::enqueue();
		}
	}

	/** Safe JSON for printing inside a <script> tag. */
	private static function js_json( $data ) {
		return wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	}

	/**
	 * Fast mode: a tiny loader instead of the full script. The window's files and settings are
	 * fetched the first time a visitor clicks a button or opens a #schedule link.
	 */
	public static function footer_loader() {
		if ( self::$enqueued || 'lazy' !== DIPN_Settings::get( 'load_mode' ) ) {
			return;
		}
		$cfg = self::js_json(
			array(
				'h'   => self::hashes(),
				'css' => DIPN_URL . 'assets/css/diary-pin.css?ver=' . DIPN_VERSION,
				'js'  => DIPN_URL . 'assets/js/diary-pin.js?ver=' . DIPN_VERSION,
				'cfg' => esc_url_raw( rest_url( 'dipn/v1/config' ) ),
			)
		);
		// Small fixed script; the only dynamic part is the JSON above.
		wp_print_inline_script_tag( '(function(){var C=' . $cfg . ',b=0;function tg(h){h=(h||"").replace(/^#/,"");for(var i=0;i<C.h.length;i++){if(h===C.h[i])return"";if(h.indexOf(C.h[i]+"-")===0)return h.slice(C.h[i].length+1)}return null}function go(t){if(window.DiaryPin){window.DiaryPin.open(t);return}if(b)return;b=1;fetch(C.cfg+(t?"?target="+encodeURIComponent(t):"")).then(function(r){return r.json()}).then(function(j){window.DIPN=j.config;var s=document.createElement("style");s.textContent=j.css;document.head.appendChild(s);var l=document.createElement("link");l.rel="stylesheet";l.href=C.css;l.onload=function(){var x=document.createElement("script");x.src=C.js;x.onload=function(){window.DiaryPin&&window.DiaryPin.open(t)};document.head.appendChild(x)};document.head.appendChild(l)}).catch(function(){b=0})}document.addEventListener("click",function(e){if(window.DiaryPin)return;var a=e.target.closest&&e.target.closest("[data-dipn-open],.dipn-open,a[href*=\"#\"]");if(!a)return;if(a.hasAttribute("data-dipn-open")||a.classList.contains("dipn-open")){e.preventDefault();go(a.getAttribute("data-dipn-open")||"");return}var h=a.getAttribute("href")||"",i=h.indexOf("#");if(i>-1){var t=tg(h.slice(i+1));if(t!==null){var p=h.slice(0,i);if(!p||p===location.pathname||p===location.href.split("#")[0]){e.preventDefault();go(t)}}}});function fh(){var t=tg(location.hash);if(t!==null)go(t)}addEventListener("hashchange",fh);fh()})();', array( 'id' => 'diary-pin-loader' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	private static function hashes() {
		return array_values( array_unique( array_filter( array( ltrim( (string) DIPN_Settings::get( 'url_hash' ), '#' ), 'book-a-meeting' ) ) ) );
	}

	/** Safe to call more than once and from any point (block themes render content before wp_head). */
	private static function register_assets() {
		if ( wp_style_is( 'diary-pin-meeting-scheduler', 'registered' ) ) {
			return;
		}
		wp_register_style( 'diary-pin-meeting-scheduler', DIPN_URL . 'assets/css/diary-pin.css', array(), DIPN_VERSION );
		wp_register_script( 'diary-pin-meeting-scheduler', DIPN_URL . 'assets/js/diary-pin.js', array(), DIPN_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	/** CSS variables from the Design settings. */
	public static function css_vars() {
		$g      = DIPN_Settings::glass();
		$hex    = function ( $c ) {
			$c = ltrim( (string) $c, '#' );
			if ( 3 === strlen( $c ) ) {
				$c = $c[0] . $c[0] . $c[1] . $c[1] . $c[2] . $c[2];
			}
			return array( hexdec( substr( $c, 0, 2 ) ), hexdec( substr( $c, 2, 2 ) ), hexdec( substr( $c, 4, 2 ) ) );
		};
		$tint   = $hex( $g['tint'] );
		$ov     = $hex( DIPN_Settings::get( 'overlay_color' ) );
		$light  = 'light' === $g['scheme'];
		$text   = $light ? '#0f1226' : '#ffffff';
		$muted  = $light ? 'rgba(15,18,38,.72)' : 'rgba(255,255,255,.78)';
		$r      = (int) DIPN_Settings::get( 'btn_radius' );
		$vars   = array(
			'--dipn-accent'       => DIPN_Settings::get( 'accent' ),
			'--dipn-accent-text'  => DIPN_Settings::get( 'accent_text' ),
			'--dipn-text'         => $text,
			'--dipn-muted'        => $muted,
			'--dipn-glass'        => sprintf( 'rgba(%d,%d,%d,%.2f)', $tint[0], $tint[1], $tint[2], $g['alpha'] / 100 ),
			'--dipn-blur'         => (int) $g['blur'] . 'px',
			'--dipn-sat'          => (int) $g['sat'] . '%',
			'--dipn-bright'       => (int) $g['bright'] . '%',
			'--dipn-edge'         => sprintf( 'rgba(255,255,255,%.2f)', $g['border'] / 100 ),
			'--dipn-grain'        => sprintf( '%.2f', $g['grain'] / 100 ),
			'--dipn-field'        => $light ? 'rgba(255,255,255,.7)' : 'rgba(255,255,255,.1)',
			'--dipn-overlay'      => sprintf( 'rgba(%d,%d,%d,%.2f)', $ov[0], $ov[1], $ov[2], DIPN_Settings::get( 'overlay_alpha' ) / 100 ),
			'--dipn-overlay-blur' => (int) DIPN_Settings::get( 'overlay_blur' ) . 'px',
			'--dipn-radius'       => (int) DIPN_Settings::get( 'd_radius' ) . 'px',
			'--dipn-tile-radius'  => (int) DIPN_Settings::get( 'tile_radius' ) . 'px',
			'--dipn-btn-radius'   => $r . 'px',
			'--dipn-width'        => (int) DIPN_Settings::get( 'max_width' ) . 'px',
			'--dipn-font'         => 'system' === DIPN_Settings::get( 'font' ) ? '-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif' : 'inherit',
		);
		$css = '';
		foreach ( $vars as $k => $v ) {
			$css .= $k . ':' . esc_attr( $v ) . ';';
		}
		return '.dipn-root,.dipn-trigger{' . $css . '}';
	}

	/** Visible text and settings handed to the script. */
	/**
	 * Settings for the window. $target is the main calendar, a calendar or a team: the person's name, photo,
	 * meeting length, meeting type and the step-1 texts come from it. Everything else is shared.
	 */
	public static function config( $target = 'main' ) {
		$r     = DIPN_Calendars::resolve( $target );
		$r     = $r ? $r : DIPN_Calendars::resolve( 'main' );
		$first = $r['members'][0];
		$team  = $r['team'];
		$m     = function ( $k ) {
			return DIPN_Settings::get( $k );
		};
		// A calendar (or the first person in a team) provides the details; a team can override the photo and texts.
		$own = function ( $k ) use ( $first, $team ) {
			if ( $team && isset( $team[ $k ] ) && '' !== $team[ $k ] ) {
				return $team[ $k ];
			}
			return DIPN_Calendars::value( $first, $k );
		};
		$text   = array();
		$prefix = array( 's1_', 's2_', 's3_', 'm_', 'col_' );
		foreach ( array_keys( DIPN_Settings::schema() ) as $k ) {
			foreach ( $prefix as $p ) {
				if ( 0 === strpos( $k, $p ) && 'col_enabled' !== $k && 'col_max' !== $k ) {
					$text[ $k ] = $m( $k );
				}
			}
		}
		$text['s1_heading']      = $own( 's1_heading' );
		$text['s1_body']         = $own( 's1_body' );
		$text['close_label']     = $m( 'close_label' );
		$text['prev_month']      = __( 'Previous month', 'diary-pin-meeting-scheduler' );
		$text['next_month']      = __( 'Next month', 'diary-pin-meeting-scheduler' );
		$text['day_unavailable'] = __( 'unavailable', 'diary-pin-meeting-scheduler' );
		$text['times_label']     = __( 'Available times', 'diary-pin-meeting-scheduler' );
		$text['preview_note']    = __( 'Preview only: nothing is booked or emailed.', 'diary-pin-meeting-scheduler' );

		$fields = array();
		foreach ( DIPN_Settings::form_fields() as $k => $def ) {
			if ( ! $m( "f_{$k}_enabled" ) ) {
				continue;
			}
			$fields[] = array(
				'key'         => $k,
				'type'        => $def['type'],
				'label'       => $m( "f_{$k}_label" ),
				'placeholder' => 'consent' === $k ? '' : $m( "f_{$k}_placeholder" ),
				'required'    => (bool) $m( "f_{$k}_required" ),
			);
		}
		$avatar_id = $own( 'host_avatar' );
		$avatar    = $avatar_id ? wp_get_attachment_image_url( (int) $avatar_id, 'thumbnail' ) : '';
		$minutes   = (int) DIPN_Calendars::value( $first, 'slot_length' );
		$host_name = $team ? $r['name'] : DIPN_Calendars::value( $first, 'host_name' );
		$hashes  = self::hashes();

		return array(
			'rest'        => esc_url_raw( rest_url( 'dipn/v1/' ) ),
			'enabled'     => (bool) $m( 'booking_enabled' ),
			'hashes'      => $hashes,
			'text'        => $text,
			'fields'      => $fields,
			'consentUrl'  => $m( 'f_consent_url' ),
			'consentLink' => $m( 'f_consent_link_text' ),
			'colleagues'  => array( 'on' => (bool) $m( 'col_enabled' ), 'max' => (int) $m( 'col_max' ) ),
			'host'        => array(
				'name'    => $host_name,
				'avatar'  => $avatar ? $avatar : '',
				'initial' => function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( (string) $host_name, 0, 1 ) ) : strtoupper( substr( (string) $host_name, 0, 1 ) ),
			),
			'duration'    => str_replace( '{minutes}', (string) $minutes, (string) $m( 'duration_text' ) ),
			'meetingType' => $own( 'meeting_type' ),
			'target'      => $r['slug'],
			'weekStart'   => (int) $m( 'week_start' ),
			'timeFormat'  => $m( 'time_format' ),
			'maxDays'     => (int) $m( 'max_days' ),
			'locale'      => str_replace( '_', '-', get_locale() ),
			'light'       => 'light' === DIPN_Settings::glass()['scheme'],
			'preview'     => false,
		);
	}

	public static function enqueue() {
		if ( self::$enqueued ) {
			return;
		}
		self::$enqueued = true;
		self::register_assets();
		wp_enqueue_style( 'diary-pin-meeting-scheduler' );
		wp_add_inline_style( 'diary-pin-meeting-scheduler', self::css_vars() );
		wp_enqueue_script( 'diary-pin-meeting-scheduler' );
		wp_add_inline_script( 'diary-pin-meeting-scheduler', 'window.DIPN=' . self::js_json( self::config() ) . ';', 'before' );
	}

	/**
	 * [diary_pin] opens the main calendar. [diary_pin for="marketing"] opens a calendar or a team.
	 */
	public static function shortcode( $atts ) {
		$a = shortcode_atts(
			array(
				'label'    => '',
				'style'    => '',
				'class'    => '',
				'for'      => '',
				'calendar' => '',
				'team'     => '',
			),
			$atts,
			'diary_pin'
		);
		$target = sanitize_key( $a['for'] ? $a['for'] : ( $a['team'] ? $a['team'] : $a['calendar'] ) );
		if ( $target && ! DIPN_Calendars::resolve( $target ) ) {
			// Tell editors what is wrong, show nothing to visitors.
			return current_user_can( 'manage_options' ) ? '<em class="dipn-notice">' . esc_html( sprintf( /* translators: %s: calendar or team name. */ __( 'Diary Pin: there is no calendar or team called "%s".', 'diary-pin-meeting-scheduler' ), $target ) ) . '</em>' : '';
		}
		self::enqueue();
		$style = in_array( $a['style'], array( 'solid', 'outline' ), true ) ? $a['style'] : DIPN_Settings::get( 'trigger_style' );
		$label = '' !== $a['label'] ? $a['label'] : DIPN_Settings::get( 'trigger_label' );
		$class = trim( 'dipn-trigger dipn-trigger--' . $style . ' ' . $a['class'] );
		return '<button type="button" class="' . esc_attr( $class ) . '" data-dipn-open="' . esc_attr( $target ) . '">' . esc_html( $label ) . '</button>';
	}

	/* ---------- .ics download and cancel page ---------- */

	public static function pages() {
		// phpcs:disable WordPress.Security.NonceVerification
		if ( isset( $_GET['dipn_ics'] ) ) {
			$b = DIPN_Bookings::by_token( sanitize_text_field( wp_unslash( $_GET['dipn_ics'] ) ) );
			if ( ! $b ) {
				return;
			}
			nocache_headers();
			header( 'Content-Type: text/calendar; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="meeting.ics"' );
			header( 'X-Robots-Tag: noindex' );
			header( 'Referrer-Policy: no-referrer' );
			echo DIPN_Mailer::ics( $b ); // phpcs:ignore WordPress.Security.EscapeOutput
			exit;
		}
		if ( isset( $_GET['dipn_cancel'] ) ) {
			$b = DIPN_Bookings::by_token( sanitize_text_field( wp_unslash( $_GET['dipn_cancel'] ) ) );
			self::cancel_page( $b );
			exit;
		}
		// phpcs:enable
	}

	private static function cancel_page( $b ) {
		$msg = '';
		$can = $b && 'confirmed' === $b->status && $b->start_ts > time();
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		if ( $can && 'POST' === $method ) {
			DIPN_Bookings::cancel( $b->id );
			DIPN_Mailer::send_cancellation( $b, true );
			$can = false;
			$msg = __( 'Your meeting has been cancelled.', 'diary-pin-meeting-scheduler' );
		} elseif ( ! $b ) {
			$msg = __( 'We could not find that meeting.', 'diary-pin-meeting-scheduler' );
		} elseif ( 'cancelled' === $b->status ) {
			$msg = __( 'This meeting has already been cancelled.', 'diary-pin-meeting-scheduler' );
		} elseif ( $b->start_ts <= time() ) {
			$msg = __( 'This meeting has already taken place.', 'diary-pin-meeting-scheduler' );
		}
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		header( 'Referrer-Policy: no-referrer' );
		header( 'X-Frame-Options: DENY' );
		header( "Content-Security-Policy: frame-ancestors 'none'" );
		$accent = sanitize_hex_color( (string) DIPN_Settings::get( 'accent' ) );
		$accent = $accent ? $accent : '#10132b';
		wp_register_style( 'dipn-cancel', false, array(), DIPN_VERSION );
		wp_add_inline_style( 'dipn-cancel', 'body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f3f4f8;font:16px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;color:#10132b}main{background:#fff;border-radius:16px;padding:36px;max-width:440px;margin:20px;box-shadow:0 10px 40px rgba(16,19,43,.12)}h1{font-size:22px;margin:0 0 8px}p{margin:0 0 18px;color:#4a4f6b}button,a.b{display:inline-block;border:0;border-radius:999px;background:' . $accent . ';color:#fff;font:inherit;font-weight:600;padding:12px 26px;cursor:pointer;text-decoration:none}' );
		$when   = '';
		if ( $b ) {
			$t    = DIPN_Mailer::tokens( $b );
			$when = $t['{date_guest}'] . ' · ' . $t['{time_guest}'] . ' (' . $t['{timezone_guest}'] . ')';
		}
		?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?php echo esc_html( __( 'Cancel meeting', 'diary-pin-meeting-scheduler' ) . ' – ' . get_bloginfo( 'name' ) ); ?></title>
<?php wp_print_styles( 'dipn-cancel' ); ?>
</head>
<body><main>
<h1><?php echo esc_html( $msg ? $msg : __( 'Cancel this meeting?', 'diary-pin-meeting-scheduler' ) ); ?></h1>
<?php if ( $when ) : ?><p><?php echo esc_html( $when ); ?></p><?php endif; ?>
<?php if ( $can ) : ?>
<form method="post"><button type="submit"><?php esc_html_e( 'Yes, cancel meeting', 'diary-pin-meeting-scheduler' ); ?></button></form>
<?php else : ?>
<a class="b" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to the website', 'diary-pin-meeting-scheduler' ); ?></a>
<?php endif; ?>
</main></body></html>
		<?php
	}
}
