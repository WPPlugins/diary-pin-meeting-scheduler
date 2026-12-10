<?php
/**
 * Settings: one schema describes every editable option, so the admin screen,
 * the defaults and the sanitising all come from the same place.
 *
 * @package DiaryPin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DIPN_Settings {

	const OPTION = 'dipn_settings';

	/** @var array|null */
	private static $cache = null;

	/** Weekdays in the order the schedule is shown. */
	public static function days() {
		return array(
			'mon' => __( 'Monday', 'diary-pin-meeting-scheduler' ),
			'tue' => __( 'Tuesday', 'diary-pin-meeting-scheduler' ),
			'wed' => __( 'Wednesday', 'diary-pin-meeting-scheduler' ),
			'thu' => __( 'Thursday', 'diary-pin-meeting-scheduler' ),
			'fri' => __( 'Friday', 'diary-pin-meeting-scheduler' ),
			'sat' => __( 'Saturday', 'diary-pin-meeting-scheduler' ),
			'sun' => __( 'Sunday', 'diary-pin-meeting-scheduler' ),
		);
	}

	/** Form fields that can be switched on, in display order. */
	public static function form_fields() {
		return array(
			'name'    => array( 'type' => 'text', 'locked' => true ),
			'email'   => array( 'type' => 'email', 'locked' => true ),
			'phone'   => array( 'type' => 'tel' ),
			'company' => array( 'type' => 'text' ),
			'message' => array( 'type' => 'textarea' ),
			'consent' => array( 'type' => 'checkbox' ),
			'custom1' => array( 'type' => 'text' ),
			'custom2' => array( 'type' => 'text' ),
		);
	}

	/**
	 * Ready-made glass styles (frosted glass looks).
	 * blur px, saturate %, brightness %, tint colour + opacity %, border opacity %, grain %, scheme dark|light.
	 */
	public static function presets() {
		return array(
			'dark_frost'  => array( 'label' => __( 'Dark Frost', 'diary-pin-meeting-scheduler' ), 'blur' => 30, 'sat' => 140, 'bright' => 100, 'tint' => '#0b0d2a', 'alpha' => 58, 'border' => 18, 'grain' => 0, 'scheme' => 'dark' ),
			'glass_frost' => array( 'label' => __( 'Glass Frost', 'diary-pin-meeting-scheduler' ), 'blur' => 22, 'sat' => 150, 'bright' => 100, 'tint' => '#ffffff', 'alpha' => 14, 'border' => 24, 'grain' => 0, 'scheme' => 'dark' ),
			'grain_frost' => array( 'label' => __( 'Grain Frost', 'diary-pin-meeting-scheduler' ), 'blur' => 20, 'sat' => 140, 'bright' => 100, 'tint' => '#0b0d2a', 'alpha' => 40, 'border' => 20, 'grain' => 34, 'scheme' => 'dark' ),
			'soft_mist'   => array( 'label' => __( 'Soft Mist', 'diary-pin-meeting-scheduler' ), 'blur' => 38, 'sat' => 120, 'bright' => 106, 'tint' => '#ffffff', 'alpha' => 24, 'border' => 28, 'grain' => 0, 'scheme' => 'dark' ),
			'fine_frost'  => array( 'label' => __( 'Fine Frost', 'diary-pin-meeting-scheduler' ), 'blur' => 8, 'sat' => 130, 'bright' => 100, 'tint' => '#0b0d2a', 'alpha' => 46, 'border' => 18, 'grain' => 0, 'scheme' => 'dark' ),
			'light_frost' => array( 'label' => __( 'Light Frost', 'diary-pin-meeting-scheduler' ), 'blur' => 18, 'sat' => 160, 'bright' => 110, 'tint' => '#ffffff', 'alpha' => 66, 'border' => 70, 'grain' => 0, 'scheme' => 'light' ),
			'heavy_frost' => array( 'label' => __( 'Heavy Frost', 'diary-pin-meeting-scheduler' ), 'blur' => 56, 'sat' => 130, 'bright' => 100, 'tint' => '#0b0d2a', 'alpha' => 52, 'border' => 20, 'grain' => 14, 'scheme' => 'dark' ),
			'custom'      => array( 'label' => __( 'Custom (use the settings below)', 'diary-pin-meeting-scheduler' ), 'blur' => 28, 'sat' => 140, 'bright' => 100, 'tint' => '#0b0d2a', 'alpha' => 58, 'border' => 20, 'grain' => 0, 'scheme' => 'dark' ),
		);
	}

	/** Build the schema. Each field: tab, section, type, label, default, help, options, min, max. */
	public static function schema() {
		static $s = null;
		if ( null !== $s ) {
			return $s;
		}
		$s = array();
		$add = function ( $key, $tab, $section, $type, $label, $default, $extra = array() ) use ( &$s ) {
			$s[ $key ] = array_merge(
				array(
					'tab'     => $tab,
					'section' => $section,
					'type'    => $type,
					'label'   => $label,
					'default' => $default,
				),
				$extra
			);
		};

		/* ---------------- Content ---------------- */
		$add( 'booking_enabled', 'content', 'host', 'toggle', __( 'Accept bookings', 'diary-pin-meeting-scheduler' ), 1, array( 'help' => __( 'Switch off to pause bookings. Visitors will see the "paused" message instead.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'host_name', 'content', 'host', 'text', __( 'Host name', 'diary-pin-meeting-scheduler' ), get_bloginfo( 'name' ), array( 'help' => __( 'Used in emails and the calendar invite.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'host_avatar', 'content', 'host', 'media', __( 'Host picture', 'diary-pin-meeting-scheduler' ), 0, array( 'help' => __( 'Shown in the top left of the window. If empty, the first letter of the host name is shown.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'duration_text', 'content', 'host', 'text', __( 'Duration text', 'diary-pin-meeting-scheduler' ), __( '{minutes} min', 'diary-pin-meeting-scheduler' ), array( 'help' => __( '{minutes} is replaced with the meeting length from the Availability tab.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'meeting_type', 'content', 'host', 'text', __( 'Meeting type text', 'diary-pin-meeting-scheduler' ), __( 'Video call', 'diary-pin-meeting-scheduler' ), array( 'help' => __( 'For example "Google Meet", "Zoom" or "Phone call".', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'meeting_link', 'content', 'host', 'textarea', __( 'Meeting link and details', 'diary-pin-meeting-scheduler' ), '', array( 'rows' => 5, 'help' => __( 'Paste a link (Google Meet, Zoom, Teams...) or a whole invite with the meeting ID, passcode and dial-in numbers. The link becomes the Join button and all of the text is shown in the emails. Used as {meeting_link} and {meeting_details}.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'trigger_label', 'content', 'trigger', 'text', __( 'Button text', 'diary-pin-meeting-scheduler' ), __( 'Book a meeting', 'diary-pin-meeting-scheduler' ), array( 'help' => __( 'Used by the [diary_pin] shortcode.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'url_hash', 'content', 'trigger', 'text', __( 'Open automatically for this link ending', 'diary-pin-meeting-scheduler' ), 'schedule', array( 'help' => __( 'A link ending in #schedule opens the window. Any link to #book-a-meeting, or any element with the attribute data-dipn-open, opens it too.', 'diary-pin-meeting-scheduler' ) ) );

		$add( 's1_heading', 'content', 'step1', 'text', __( 'Heading', 'diary-pin-meeting-scheduler' ), __( 'Choose a time 🕟', 'diary-pin-meeting-scheduler' ) );
		$add( 's1_body', 'content', 'step1', 'textarea', __( 'Text', 'diary-pin-meeting-scheduler' ), __( "This is a short, friendly introduction call.\n\nWe'd like to hear what you're working on and where you might need help.\n\nPick a time that suits you and we'll take it from there.", 'diary-pin-meeting-scheduler' ), array( 'help' => __( 'Leave a blank line between paragraphs.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 's1_select_time', 'content', 'step1', 'text', __( 'Times column heading', 'diary-pin-meeting-scheduler' ), __( 'Select time', 'diary-pin-meeting-scheduler' ) );
		$add( 's1_next', 'content', 'step1', 'text', __( 'Next button', 'diary-pin-meeting-scheduler' ), __( 'Next', 'diary-pin-meeting-scheduler' ) );
		$add( 's1_loading', 'content', 'step1', 'text', __( 'Loading text', 'diary-pin-meeting-scheduler' ), __( 'Loading available times…', 'diary-pin-meeting-scheduler' ) );
		$add( 's1_empty_day', 'content', 'step1', 'text', __( 'No times on the chosen day', 'diary-pin-meeting-scheduler' ), __( 'No times available on this day.', 'diary-pin-meeting-scheduler' ) );
		$add( 's1_empty_month', 'content', 'step1', 'text', __( 'No availability this month', 'diary-pin-meeting-scheduler' ), __( 'No availability this month. Try the next month.', 'diary-pin-meeting-scheduler' ) );
		$add( 's1_tz_note', 'content', 'step1', 'text', __( 'Time zone note', 'diary-pin-meeting-scheduler' ), __( 'Times are shown in your time zone: {timezone}', 'diary-pin-meeting-scheduler' ), array( 'help' => __( '{timezone} is replaced with the visitor\'s time zone.', 'diary-pin-meeting-scheduler' ) ) );

		$add( 's2_heading', 'content', 'step2', 'text', __( 'Heading', 'diary-pin-meeting-scheduler' ), __( 'Almost there', 'diary-pin-meeting-scheduler' ) );
		$add( 's2_body', 'content', 'step2', 'textarea', __( 'Text', 'diary-pin-meeting-scheduler' ), __( "The call is relaxed and informal, and there is nothing to prepare.\n\nEnter your details and we'll send you a confirmation with the meeting link. Want a colleague to join as well? Add their email below.", 'diary-pin-meeting-scheduler' ) );
		$add( 's2_summary_title', 'content', 'step2', 'text', __( 'Summary box title', 'diary-pin-meeting-scheduler' ), __( 'Your meeting', 'diary-pin-meeting-scheduler' ) );
		$add( 's2_change', 'content', 'step2', 'text', __( '"Change time" link', 'diary-pin-meeting-scheduler' ), __( 'Change time', 'diary-pin-meeting-scheduler' ) );
		$add( 's2_submit', 'content', 'step2', 'text', __( 'Book button', 'diary-pin-meeting-scheduler' ), __( 'Book meeting', 'diary-pin-meeting-scheduler' ) );
		$add( 's2_submitting', 'content', 'step2', 'text', __( 'Text while booking', 'diary-pin-meeting-scheduler' ), __( 'Booking…', 'diary-pin-meeting-scheduler' ) );

		$add( 's3_heading', 'content', 'step3', 'text', __( 'Heading', 'diary-pin-meeting-scheduler' ), __( "You're booked 🎉", 'diary-pin-meeting-scheduler' ) );
		$add( 's3_body', 'content', 'step3', 'textarea', __( 'Text', 'diary-pin-meeting-scheduler' ), __( "We've sent a confirmation to {email}.\n\nWe look forward to speaking with you.", 'diary-pin-meeting-scheduler' ), array( 'help' => __( 'You can use {name}, {email}, {date} and {time}.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 's3_when_label', 'content', 'step3', 'text', __( '"When" label', 'diary-pin-meeting-scheduler' ), __( 'When', 'diary-pin-meeting-scheduler' ) );
		$add( 's3_link_label', 'content', 'step3', 'text', __( '"Join link" label', 'diary-pin-meeting-scheduler' ), __( 'Join link', 'diary-pin-meeting-scheduler' ) );
		$add( 's3_add_calendar', 'content', 'step3', 'text', __( '"Add to calendar" label', 'diary-pin-meeting-scheduler' ), __( 'Add to calendar', 'diary-pin-meeting-scheduler' ) );
		$add( 's3_google', 'content', 'step3', 'text', __( 'Google Calendar button', 'diary-pin-meeting-scheduler' ), __( 'Google Calendar', 'diary-pin-meeting-scheduler' ) );
		$add( 's3_ics', 'content', 'step3', 'text', __( 'Download button', 'diary-pin-meeting-scheduler' ), __( 'Apple / Outlook (.ics)', 'diary-pin-meeting-scheduler' ) );
		$add( 's3_close', 'content', 'step3', 'text', __( 'Close button', 'diary-pin-meeting-scheduler' ), __( 'Close', 'diary-pin-meeting-scheduler' ) );

		$add( 'close_label', 'content', 'messages', 'text', __( 'Close icon label (for screen readers)', 'diary-pin-meeting-scheduler' ), __( 'Close', 'diary-pin-meeting-scheduler' ) );
		$add( 'm_closed', 'content', 'messages', 'text', __( 'Bookings paused', 'diary-pin-meeting-scheduler' ), __( 'Online booking is paused at the moment. Please get in touch by email instead.', 'diary-pin-meeting-scheduler' ) );
		$add( 'm_generic', 'content', 'messages', 'text', __( 'Something went wrong', 'diary-pin-meeting-scheduler' ), __( 'Sorry, something went wrong. Please try again in a moment.', 'diary-pin-meeting-scheduler' ) );
		$add( 'm_slot_taken', 'content', 'messages', 'text', __( 'Time just taken', 'diary-pin-meeting-scheduler' ), __( 'Sorry, that time has just been taken. Please choose another.', 'diary-pin-meeting-scheduler' ) );
		$add( 'm_required', 'content', 'messages', 'text', __( 'Required field empty', 'diary-pin-meeting-scheduler' ), __( 'This field is required.', 'diary-pin-meeting-scheduler' ) );
		$add( 'm_email', 'content', 'messages', 'text', __( 'Invalid email', 'diary-pin-meeting-scheduler' ), __( 'Please enter a valid email address.', 'diary-pin-meeting-scheduler' ) );
		$add( 'm_consent', 'content', 'messages', 'text', __( 'Consent not ticked', 'diary-pin-meeting-scheduler' ), __( 'Please tick the box to continue.', 'diary-pin-meeting-scheduler' ) );
		$add( 'm_rate', 'content', 'messages', 'text', __( 'Too many attempts', 'diary-pin-meeting-scheduler' ), __( 'Too many attempts. Please try again later.', 'diary-pin-meeting-scheduler' ) );

		/* ---------------- Form ---------------- */
		$labels = array(
			'name'    => array( __( 'Name', 'diary-pin-meeting-scheduler' ), __( 'Your name', 'diary-pin-meeting-scheduler' ), 1, 1 ),
			'email'   => array( __( 'Work email', 'diary-pin-meeting-scheduler' ), __( 'you@company.com', 'diary-pin-meeting-scheduler' ), 1, 1 ),
			'phone'   => array( __( 'Phone number', 'diary-pin-meeting-scheduler' ), '', 0, 0 ),
			'company' => array( __( 'Company', 'diary-pin-meeting-scheduler' ), '', 0, 0 ),
			'message' => array( __( 'What would you like to talk about?', 'diary-pin-meeting-scheduler' ), '', 0, 0 ),
			'consent' => array( __( 'I agree to the {link}', 'diary-pin-meeting-scheduler' ), '', 0, 1 ),
			'custom1' => array( __( 'Extra question 1', 'diary-pin-meeting-scheduler' ), '', 0, 0 ),
			'custom2' => array( __( 'Extra question 2', 'diary-pin-meeting-scheduler' ), '', 0, 0 ),
		);
		foreach ( $labels as $k => $v ) {
			$sec = 'f_' . $k;
			$add( "f_{$k}_enabled", 'form', $sec, 'toggle', __( 'Show this field', 'diary-pin-meeting-scheduler' ), $v[2], array( 'locked' => ( 'name' === $k || 'email' === $k ) ) );
			$add( "f_{$k}_required", 'form', $sec, 'toggle', __( 'Required', 'diary-pin-meeting-scheduler' ), $v[3], array( 'locked' => ( 'name' === $k || 'email' === $k ) ) );
			$add( "f_{$k}_label", 'form', $sec, 'text', __( 'Label', 'diary-pin-meeting-scheduler' ), $v[0] );
			if ( 'consent' !== $k ) {
				$add( "f_{$k}_placeholder", 'form', $sec, 'text', __( 'Placeholder', 'diary-pin-meeting-scheduler' ), $v[1] );
			}
		}
		$add( 'f_consent_url', 'form', 'f_consent', 'url', __( 'Link address', 'diary-pin-meeting-scheduler' ), get_privacy_policy_url() );
		$add( 'f_consent_link_text', 'form', 'f_consent', 'text', __( 'Link text', 'diary-pin-meeting-scheduler' ), __( 'privacy policy', 'diary-pin-meeting-scheduler' ), array( 'help' => __( 'Replaces {link} in the label.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'col_enabled', 'form', 'colleagues', 'toggle', __( 'Allow adding colleagues', 'diary-pin-meeting-scheduler' ), 1, array( 'help' => __( 'Colleagues receive the confirmation email and the calendar invite.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'col_label', 'form', 'colleagues', 'text', __( '"Add colleague" link', 'diary-pin-meeting-scheduler' ), __( 'Add colleague', 'diary-pin-meeting-scheduler' ) );
		$add( 'col_placeholder', 'form', 'colleagues', 'text', __( 'Colleague email placeholder', 'diary-pin-meeting-scheduler' ), __( 'Colleague\'s email', 'diary-pin-meeting-scheduler' ) );
		$add( 'col_remove', 'form', 'colleagues', 'text', __( '"Remove" label', 'diary-pin-meeting-scheduler' ), __( 'Remove', 'diary-pin-meeting-scheduler' ) );
		$add( 'col_max', 'form', 'colleagues', 'number', __( 'Most colleagues', 'diary-pin-meeting-scheduler' ), 3, array( 'min' => 1, 'max' => 10 ) );

		/* ---------------- Availability ---------------- */
		$defaults = array(
			'mon' => 1, 'tue' => 1, 'wed' => 1, 'thu' => 1, 'fri' => 1, 'sat' => 0, 'sun' => 0,
		);
		foreach ( self::days() as $d => $name ) {
			$add( "av_{$d}_on", 'availability', 'days', 'toggle', $name, $defaults[ $d ] );
			$add( "av_{$d}_o1", 'availability', 'days', 'toggle', sprintf( /* translators: %s: weekday name */ __( '%s morning on', 'diary-pin-meeting-scheduler' ), $name ), 1 );
			$add( "av_{$d}_o2", 'availability', 'days', 'toggle', sprintf( /* translators: %s: weekday name */ __( '%s afternoon on', 'diary-pin-meeting-scheduler' ), $name ), 1 );
			$add( "av_{$d}_s1", 'availability', 'days', 'time', sprintf( /* translators: %s: weekday name */ __( '%s from', 'diary-pin-meeting-scheduler' ), $name ), '09:30' );
			$add( "av_{$d}_e1", 'availability', 'days', 'time', sprintf( /* translators: %s: weekday name */ __( '%s to', 'diary-pin-meeting-scheduler' ), $name ), '12:30' );
			$add( "av_{$d}_s2", 'availability', 'days', 'time', sprintf( /* translators: %s: weekday name */ __( '%s from', 'diary-pin-meeting-scheduler' ), $name ), '14:00' );
			$add( "av_{$d}_e2", 'availability', 'days', 'time', sprintf( /* translators: %s: weekday name */ __( '%s to', 'diary-pin-meeting-scheduler' ), $name ), '17:00' );
		}
		$add( 'slot_length', 'availability', 'rules', 'select', __( 'Meeting length', 'diary-pin-meeting-scheduler' ), '30', array( 'options' => array( '15' => '15 min', '20' => '20 min', '30' => '30 min', '45' => '45 min', '60' => '60 min', '90' => '90 min' ) ) );
		$add( 'slot_step', 'availability', 'rules', 'select', __( 'Start times every', 'diary-pin-meeting-scheduler' ), '30', array( 'options' => array( '15' => '15 min', '30' => '30 min', '60' => '60 min' ), 'help' => __( 'How often a new start time is offered, for example every 30 minutes.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'buffer', 'availability', 'rules', 'number', __( 'Gap between meetings (minutes)', 'diary-pin-meeting-scheduler' ), 0, array( 'min' => 0, 'max' => 240 ) );
		$add( 'min_notice', 'availability', 'rules', 'number', __( 'Minimum notice (hours)', 'diary-pin-meeting-scheduler' ), 12, array( 'min' => 0, 'max' => 720, 'help' => __( 'People cannot book a time sooner than this.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'max_days', 'availability', 'rules', 'number', __( 'Book up to (days ahead)', 'diary-pin-meeting-scheduler' ), 60, array( 'min' => 1, 'max' => 365 ) );
		$add( 'per_day', 'availability', 'rules', 'number', __( 'Most meetings per day', 'diary-pin-meeting-scheduler' ), 0, array( 'min' => 0, 'max' => 50, 'help' => __( '0 means no limit.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'timezone', 'availability', 'rules', 'timezone', __( 'Your time zone', 'diary-pin-meeting-scheduler' ), ( in_array( wp_timezone_string(), timezone_identifiers_list(), true ) ? wp_timezone_string() : 'UTC' ), array( 'help' => __( 'Opening hours above are in this time zone. Visitors see times in their own time zone.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'week_start', 'availability', 'rules', 'select', __( 'Calendar week starts on', 'diary-pin-meeting-scheduler' ), '1', array( 'options' => array( '1' => __( 'Monday', 'diary-pin-meeting-scheduler' ), '0' => __( 'Sunday', 'diary-pin-meeting-scheduler' ) ) ) );
		$add( 'time_format', 'availability', 'rules', 'select', __( 'Time format', 'diary-pin-meeting-scheduler' ), 'auto', array( 'options' => array( 'auto' => __( 'Automatic (visitor\'s device)', 'diary-pin-meeting-scheduler' ), '12' => __( '12 hour (9:30 AM)', 'diary-pin-meeting-scheduler' ), '24' => __( '24 hour (09:30)', 'diary-pin-meeting-scheduler' ) ) ) );
		$add( 'blocked_dates', 'availability', 'blocked', 'textarea', __( 'Days off', 'diary-pin-meeting-scheduler' ), '', array( 'help' => __( 'One per line: a date (2026-12-25) or a range (2026-12-24 to 2027-01-02). Bank holidays, holidays, anything you want to close.', 'diary-pin-meeting-scheduler' ) ) );

		/* ---------------- Emails ---------------- */
		$tokens = '{name} {email} {phone} {company} {message} {custom1} {custom2} {date_guest} {time_guest} {timezone_guest} {date_host} {time_host} {timezone_host} {minutes} {meeting_link} {meeting_details} {cancel_link} {calendar_link} {attendees} {host_name} {calendar} {site_name} {site_url}';
		$add( 'from_name', 'emails', 'sender', 'text', __( 'From name', 'diary-pin-meeting-scheduler' ), get_bloginfo( 'name' ) );
		$add( 'from_email', 'emails', 'sender', 'email', __( 'From email', 'diary-pin-meeting-scheduler' ), get_option( 'admin_email' ), array( 'help' => __( 'Use an address on your own domain so emails are not marked as spam.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'attach_ics', 'emails', 'sender', 'toggle', __( 'Attach a calendar file (.ics)', 'diary-pin-meeting-scheduler' ), 1 );
		$add( 'email_format', 'emails', 'look', 'select', __( 'Email style', 'diary-pin-meeting-scheduler' ), 'html', array( 'options' => array( 'html' => __( 'Designed (HTML with a plain-text fallback)', 'diary-pin-meeting-scheduler' ), 'plain' => __( 'Plain text only', 'diary-pin-meeting-scheduler' ) ) ) );
		$add( 'email_header', 'emails', 'look', 'select', __( 'Top of the email shows', 'diary-pin-meeting-scheduler' ), 'logo', array( 'options' => array( 'logo' => __( 'Logo', 'diary-pin-meeting-scheduler' ), 'text' => __( 'Text', 'diary-pin-meeting-scheduler' ), 'both' => __( 'Logo and text', 'diary-pin-meeting-scheduler' ) ), 'help' => __( 'If you pick the logo but have none, the text is shown instead.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'email_logo', 'emails', 'look', 'media', __( 'Logo', 'diary-pin-meeting-scheduler' ), 0, array( 'help' => __( 'Shown at the top of every email. Leave empty to use your site logo, or your site name if there is none. SVG logos are converted to a PNG for you, automatically.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'email_logo_height', 'emails', 'look', 'number', __( 'Logo height (px)', 'diary-pin-meeting-scheduler' ), 40, array( 'min' => 20, 'max' => 90 ) );
		$add( 'email_header_text', 'emails', 'look', 'text', __( 'Header text', 'diary-pin-meeting-scheduler' ), '{site_name}', array( 'help' => __( 'Shown when the top of the email is set to Text or Logo and text. {site_name} is your site name.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'email_footer', 'emails', 'look', 'textarea', __( 'Footer text', 'diary-pin-meeting-scheduler' ), __( 'Sent by {site_name}', 'diary-pin-meeting-scheduler' ) . "\n{site_url}", array( 'rows' => 3, 'help' => __( 'Small print at the bottom of every email. The accent colour on the Design tab is used for the buttons and links.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'guest_on', 'emails', 'guest', 'toggle', __( 'Send a confirmation to the visitor', 'diary-pin-meeting-scheduler' ), 1 );
		$add( 'guest_heading', 'emails', 'guest', 'text', __( 'Heading inside the email', 'diary-pin-meeting-scheduler' ), __( 'Your meeting is confirmed', 'diary-pin-meeting-scheduler' ) );
		$add( 'guest_subject', 'emails', 'guest', 'text', __( 'Subject', 'diary-pin-meeting-scheduler' ), __( 'Your meeting with {host_name} is confirmed', 'diary-pin-meeting-scheduler' ) );
		$add( 'guest_body', 'emails', 'guest', 'textarea', __( 'Message', 'diary-pin-meeting-scheduler' ), __( "Hi {name},\n\nThanks for booking a meeting with {host_name}. Your time is confirmed and the details are below.\n\nNeed to talk before then? Just reply to this email.\n\nSpeak soon,\n{host_name}", 'diary-pin-meeting-scheduler' ), array( 'rows' => 8, 'help' => __( 'The meeting details, join button and calendar buttons are added automatically underneath. Available tokens: ', 'diary-pin-meeting-scheduler' ) . $tokens ) );
		$add( 'admin_on', 'emails', 'admin', 'toggle', __( 'Send a notification to you', 'diary-pin-meeting-scheduler' ), 1 );
		$add( 'admin_to', 'emails', 'admin', 'emails', __( 'Send to', 'diary-pin-meeting-scheduler' ), get_option( 'admin_email' ), array( 'help' => __( 'Separate several addresses with commas.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'admin_heading', 'emails', 'admin', 'text', __( 'Heading inside the email', 'diary-pin-meeting-scheduler' ), __( 'New meeting booked', 'diary-pin-meeting-scheduler' ) );
		$add( 'admin_subject', 'emails', 'admin', 'text', __( 'Subject', 'diary-pin-meeting-scheduler' ), __( 'New meeting: {name}, {date_host} at {time_host}', 'diary-pin-meeting-scheduler' ) );
		$add( 'admin_body', 'emails', 'admin', 'textarea', __( 'Message', 'diary-pin-meeting-scheduler' ), __( "{name} has booked a meeting with you.\n\nTheir details and the time are below. Reply to this email to answer them directly.", 'diary-pin-meeting-scheduler' ), array( 'rows' => 5, 'help' => __( 'The visitor\'s details are added automatically underneath.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'rem_on', 'emails', 'reminder', 'toggle', __( 'Send a reminder to the visitor', 'diary-pin-meeting-scheduler' ), 1, array( 'help' => __( 'Sent automatically before the meeting. Meetings booked too late for the reminder to make sense are skipped.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'rem_mode', 'emails', 'reminder', 'select', __( 'When to send it', 'diary-pin-meeting-scheduler' ), 'day', array( 'options' => array( 'day' => __( 'On the morning of the meeting', 'diary-pin-meeting-scheduler' ), 'hours' => __( 'A set number of hours before', 'diary-pin-meeting-scheduler' ) ) ) );
		$add( 'rem_time', 'emails', 'reminder', 'time', __( 'Morning reminder time', 'diary-pin-meeting-scheduler' ), '08:00', array( 'help' => __( 'Used when it is sent on the morning of the meeting, in your time zone.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'rem_hours', 'emails', 'reminder', 'number', __( 'Hours before', 'diary-pin-meeting-scheduler' ), 2, array( 'min' => 1, 'max' => 48, 'help' => __( 'Used when it is sent a set number of hours before.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'rem_host_on', 'emails', 'reminder', 'toggle', __( 'Also remind you', 'diary-pin-meeting-scheduler' ), 0, array( 'help' => __( 'Sends a reminder to the notification address of the calendar too.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'rem_subject', 'emails', 'reminder', 'text', __( 'Subject', 'diary-pin-meeting-scheduler' ), __( 'Reminder: your meeting on {date_guest} at {time_guest}', 'diary-pin-meeting-scheduler' ) );
		$add( 'rem_heading', 'emails', 'reminder', 'text', __( 'Heading inside the email', 'diary-pin-meeting-scheduler' ), __( 'A quick reminder', 'diary-pin-meeting-scheduler' ) );
		$add( 'rem_body', 'emails', 'reminder', 'textarea', __( 'Message', 'diary-pin-meeting-scheduler' ), __( "Hi {name},\n\nJust a reminder that your meeting with {host_name} is coming up. Everything you need is below.\n\nSee you soon,\n{host_name}", 'diary-pin-meeting-scheduler' ), array( 'rows' => 6, 'help' => __( 'The meeting details and join button are added automatically underneath. If you add a meeting link to a booking yourself, that link is used.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'upd_on', 'emails', 'update', 'toggle', __( 'Allow emailing the visitor when you update a booking', 'diary-pin-meeting-scheduler' ), 1, array( 'help' => __( 'When you change the time or the meeting link of a booking you can tick a box to send this email.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'upd_subject', 'emails', 'update', 'text', __( 'Subject', 'diary-pin-meeting-scheduler' ), __( 'Your meeting has been updated: {date_guest} at {time_guest}', 'diary-pin-meeting-scheduler' ) );
		$add( 'upd_heading', 'emails', 'update', 'text', __( 'Heading inside the email', 'diary-pin-meeting-scheduler' ), __( 'Your meeting has been updated', 'diary-pin-meeting-scheduler' ) );
		$add( 'upd_body', 'emails', 'update', 'textarea', __( 'Message', 'diary-pin-meeting-scheduler' ), __( "Hi {name},\n\nWe have updated your meeting. Please use the new details below.\n\nSee you soon,\n{host_name}", 'diary-pin-meeting-scheduler' ), array( 'rows' => 6 ) );
		$add( 'cancel_guest_on', 'emails', 'cancel', 'toggle', __( 'Tell the visitor when a meeting is cancelled', 'diary-pin-meeting-scheduler' ), 1 );
		$add( 'cancel_admin_on', 'emails', 'cancel', 'toggle', __( 'Tell you when a visitor cancels', 'diary-pin-meeting-scheduler' ), 1 );
		$add( 'cancel_heading', 'emails', 'cancel', 'text', __( 'Heading inside the email', 'diary-pin-meeting-scheduler' ), __( 'Meeting cancelled', 'diary-pin-meeting-scheduler' ) );
		$add( 'cancel_subject', 'emails', 'cancel', 'text', __( 'Subject', 'diary-pin-meeting-scheduler' ), __( 'Meeting cancelled: {date_guest} at {time_guest}', 'diary-pin-meeting-scheduler' ) );
		$add( 'cancel_body', 'emails', 'cancel', 'textarea', __( 'Message', 'diary-pin-meeting-scheduler' ), __( "Hi {name},\n\nThe meeting on {date_guest} at {time_guest} ({timezone_guest}) has been cancelled.\n\nYou are welcome to book another time whenever suits you.\n\n{host_name}", 'diary-pin-meeting-scheduler' ), array( 'rows' => 7 ) );

		/* ---------------- Design ---------------- */
		$presets = array();
		foreach ( self::presets() as $k => $p ) {
			$presets[ $k ] = $p['label'];
		}
		$add( 'd_preset', 'design', 'glass', 'preset', __( 'Glass style', 'diary-pin-meeting-scheduler' ), 'dark_frost', array( 'options' => $presets ) );
		$add( 'd_blur', 'design', 'custom', 'range', __( 'Blur (px)', 'diary-pin-meeting-scheduler' ), 28, array( 'min' => 0, 'max' => 80 ) );
		$add( 'd_sat', 'design', 'custom', 'range', __( 'Colour boost (%)', 'diary-pin-meeting-scheduler' ), 140, array( 'min' => 50, 'max' => 250 ) );
		$add( 'd_bright', 'design', 'custom', 'range', __( 'Brightness (%)', 'diary-pin-meeting-scheduler' ), 100, array( 'min' => 60, 'max' => 150 ) );
		$add( 'd_tint', 'design', 'custom', 'color', __( 'Glass tint', 'diary-pin-meeting-scheduler' ), '#0b0d2a' );
		$add( 'd_alpha', 'design', 'custom', 'range', __( 'Tint strength (%)', 'diary-pin-meeting-scheduler' ), 58, array( 'min' => 0, 'max' => 95 ) );
		$add( 'd_border', 'design', 'custom', 'range', __( 'Edge highlight (%)', 'diary-pin-meeting-scheduler' ), 20, array( 'min' => 0, 'max' => 100 ) );
		$add( 'd_grain', 'design', 'custom', 'range', __( 'Frost grain (%)', 'diary-pin-meeting-scheduler' ), 0, array( 'min' => 0, 'max' => 60 ) );
		$add( 'd_scheme', 'design', 'custom', 'select', __( 'Text colour', 'diary-pin-meeting-scheduler' ), 'dark', array( 'options' => array( 'dark' => __( 'White text (for dark glass)', 'diary-pin-meeting-scheduler' ), 'light' => __( 'Dark text (for light glass)', 'diary-pin-meeting-scheduler' ) ) ) );
		$add( 'accent', 'design', 'colours', 'color', __( 'Accent colour', 'diary-pin-meeting-scheduler' ), '#3b5bfd', array( 'help' => __( 'Buttons and the selected day and time.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'accent_text', 'design', 'colours', 'color', __( 'Text on accent colour', 'diary-pin-meeting-scheduler' ), '#ffffff' );
		$add( 'overlay_color', 'design', 'colours', 'color', __( 'Page dimming colour', 'diary-pin-meeting-scheduler' ), '#05061a' );
		$add( 'overlay_alpha', 'design', 'colours', 'range', __( 'Page dimming strength (%)', 'diary-pin-meeting-scheduler' ), 38, array( 'min' => 0, 'max' => 90 ) );
		$add( 'overlay_blur', 'design', 'colours', 'range', __( 'Page blur behind the window (px)', 'diary-pin-meeting-scheduler' ), 6, array( 'min' => 0, 'max' => 30 ) );
		$add( 'd_radius', 'design', 'shape', 'range', __( 'Window corner radius (px)', 'diary-pin-meeting-scheduler' ), 22, array( 'min' => 0, 'max' => 48 ) );
		$add( 'tile_radius', 'design', 'shape', 'range', __( 'Day and time corner radius (px)', 'diary-pin-meeting-scheduler' ), 10, array( 'min' => 0, 'max' => 30 ) );
		$add( 'btn_radius', 'design', 'shape', 'range', __( 'Button corner radius (px)', 'diary-pin-meeting-scheduler' ), 999, array( 'min' => 0, 'max' => 999 ) );
		$add( 'max_width', 'design', 'shape', 'number', __( 'Window width (px)', 'diary-pin-meeting-scheduler' ), 1120, array( 'min' => 640, 'max' => 1600 ) );
		$add( 'font', 'design', 'shape', 'select', __( 'Font', 'diary-pin-meeting-scheduler' ), 'inherit', array( 'options' => array( 'inherit' => __( 'Use the site font', 'diary-pin-meeting-scheduler' ), 'system' => __( 'System font', 'diary-pin-meeting-scheduler' ) ) ) );
		$add( 'trigger_style', 'design', 'shape', 'select', __( 'Shortcode button style', 'diary-pin-meeting-scheduler' ), 'solid', array( 'options' => array( 'solid' => __( 'Solid (accent colour)', 'diary-pin-meeting-scheduler' ), 'outline' => __( 'Outline', 'diary-pin-meeting-scheduler' ) ) ) );

		/* ---------------- Advanced ---------------- */
		$add( 'load_mode', 'advanced', 'general', 'select', __( 'When to load the booking window', 'diary-pin-meeting-scheduler' ), 'lazy', array( 'options' => array( 'lazy' => __( 'Fast: load it only when someone opens it (recommended)', 'diary-pin-meeting-scheduler' ), 'always' => __( 'Load on every page', 'diary-pin-meeting-scheduler' ), 'shortcode' => __( 'Only on pages that contain the shortcode', 'diary-pin-meeting-scheduler' ) ), 'help' => __( 'Fast mode adds only a tiny script to each page and fetches the rest when a visitor clicks a button or a #schedule link. "Only on pages that contain the shortcode" will not open from a link on other pages.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'rate_limit', 'advanced', 'protection', 'number', __( 'Most bookings per visitor per hour', 'diary-pin-meeting-scheduler' ), 5, array( 'min' => 1, 'max' => 100 ) );
		$add( 'site_limit', 'advanced', 'protection', 'number', __( 'Most bookings per hour, whole site', 'diary-pin-meeting-scheduler' ), 40, array( 'min' => 1, 'max' => 1000, 'help' => __( 'A safety net against floods of fake bookings.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'ip_header', 'advanced', 'protection', 'select', __( 'Where to read the visitor address from', 'diary-pin-meeting-scheduler' ), 'none', array( 'options' => array( 'none' => __( 'Standard (most sites)', 'diary-pin-meeting-scheduler' ), 'cf' => __( 'Cloudflare (CF-Connecting-IP)', 'diary-pin-meeting-scheduler' ), 'xff' => __( 'Proxy or load balancer (X-Forwarded-For)', 'diary-pin-meeting-scheduler' ), 'xreal' => __( 'Nginx proxy (X-Real-IP)', 'diary-pin-meeting-scheduler' ) ), 'help' => __( 'If your site is behind Cloudflare or another proxy, choose it here. Otherwise every visitor looks like the same person and the limits above would block everyone. Only pick a proxy you really use, because these headers can be faked on sites without one.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'min_seconds', 'advanced', 'protection', 'number', __( 'Fastest a person can book (seconds)', 'diary-pin-meeting-scheduler' ), 3, array( 'min' => 0, 'max' => 60, 'help' => __( 'Counted from when the window opens. A simple check against bots that fill the form instantly.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'retention_days', 'advanced', 'privacy', 'number', __( 'Delete bookings after (days)', 'diary-pin-meeting-scheduler' ), 0, array( 'min' => 0, 'max' => 3650, 'help' => __( 'Automatically removes bookings (names, emails, messages) this many days after the meeting. 0 keeps them until you delete them. Many privacy laws expect you to keep personal data only as long as you need it.', 'diary-pin-meeting-scheduler' ) ) );
		$add( 'delete_data', 'advanced', 'privacy', 'toggle', __( 'Delete all data when the plugin is deleted', 'diary-pin-meeting-scheduler' ), 0, array( 'help' => __( 'Removes settings and every booking. Leave off to keep your bookings.', 'diary-pin-meeting-scheduler' ) ) );

		return $s;
	}

	public static function defaults() {
		$out = array();
		foreach ( self::schema() as $k => $f ) {
			$out[ $k ] = $f['default'];
		}
		return $out;
	}

	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		}
		return self::$cache;
	}

	public static function get( $key, $fallback = '' ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : $fallback;
	}

	public static function flush() {
		self::$cache = null;
	}

	/** Resolve the active glass recipe (preset or custom). */
	public static function glass() {
		$presets = self::presets();
		$key     = self::get( 'd_preset', 'dark_frost' );
		if ( 'custom' === $key || ! isset( $presets[ $key ] ) ) {
			return array(
				'blur'   => (int) self::get( 'd_blur' ),
				'sat'    => (int) self::get( 'd_sat' ),
				'bright' => (int) self::get( 'd_bright' ),
				'tint'   => self::get( 'd_tint' ),
				'alpha'  => (int) self::get( 'd_alpha' ),
				'border' => (int) self::get( 'd_border' ),
				'grain'  => (int) self::get( 'd_grain' ),
				'scheme' => self::get( 'd_scheme' ),
			);
		}
		return $presets[ $key ];
	}

	/** Clean the posted form. Returns the full option array. */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? wp_unslash( $input ) : array();
		$clean = array();
		foreach ( self::schema() as $key => $f ) {
			$raw  = array_key_exists( $key, $input ) ? $input[ $key ] : null;
			$type = $f['type'];
			if ( ! empty( $f['locked'] ) && 'toggle' === $type ) {
				$clean[ $key ] = 1; // Name and email are always shown and required.
				continue;
			}
			switch ( $type ) {
				case 'toggle':
					$clean[ $key ] = ( null !== $raw && '0' !== $raw && '' !== $raw ) ? 1 : 0;
					break;
				case 'number':
				case 'range':
					$n             = is_numeric( $raw ) ? (int) $raw : (int) $f['default'];
					$n             = max( isset( $f['min'] ) ? $f['min'] : 0, min( isset( $f['max'] ) ? $f['max'] : 100000, $n ) );
					$clean[ $key ] = $n;
					break;
				case 'select':
				case 'preset':
					$opts          = isset( $f['options'] ) ? $f['options'] : array();
					$clean[ $key ] = ( null !== $raw && isset( $opts[ (string) $raw ] ) ) ? (string) $raw : (string) $f['default'];
					break;
				case 'color':
					$c             = sanitize_hex_color( (string) $raw );
					$clean[ $key ] = $c ? $c : $f['default'];
					break;
				case 'email':
					$e             = sanitize_email( (string) $raw );
					$clean[ $key ] = $e ? $e : $f['default'];
					break;
				case 'emails':
					$list = array();
					foreach ( explode( ',', (string) $raw ) as $e ) {
						$e = sanitize_email( trim( $e ) );
						if ( $e ) {
							$list[] = $e;
						}
					}
					$clean[ $key ] = $list ? implode( ', ', $list ) : $f['default'];
					break;
				case 'url':
					$clean[ $key ] = esc_url_raw( (string) $raw );
					break;
				case 'media':
					$clean[ $key ] = absint( $raw );
					break;
				case 'time':
					$clean[ $key ] = ( is_string( $raw ) && preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $raw ) ) ? $raw : $f['default'];
					break;
				case 'timezone':
					$ok            = is_string( $raw ) && in_array( $raw, timezone_identifiers_list(), true );
					$clean[ $key ] = $ok ? $raw : ( in_array( wp_timezone_string(), timezone_identifiers_list(), true ) ? wp_timezone_string() : 'UTC' );
					break;
				case 'textarea':
					$clean[ $key ] = sanitize_textarea_field( (string) $raw );
					break;
				default: // text.
					$clean[ $key ] = sanitize_text_field( (string) $raw );
			}
		}
		return $clean;
	}
}
