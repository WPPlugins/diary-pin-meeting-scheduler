<?php
/**
 * Admin: dashboard, settings tabs, preview and tools.
 *
 * @package DiaryPin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DIPN_Admin {
	// phpcs:disable WordPress.Security.NonceVerification -- every handler calls self::guard() first, which checks the capability and runs check_admin_referer(); the checker cannot see inside that helper.

	const SLUG = 'diary-pin-meeting-scheduler';

	private static $hook = '';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_dipn_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_dipn_booking', array( __CLASS__, 'booking_action' ) );
		add_action( 'admin_post_dipn_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_dipn_test', array( __CLASS__, 'test_email' ) );
		add_action( 'admin_post_dipn_reset', array( __CLASS__, 'reset' ) );
		add_action( 'admin_post_dipn_resend', array( __CLASS__, 'resend' ) );
		add_action( 'admin_post_dipn_booking_update', array( __CLASS__, 'booking_update' ) );
		add_action( 'admin_post_dipn_booking_remind', array( __CLASS__, 'booking_remind' ) );
		add_action( 'wp_ajax_dipn_logo_png', array( __CLASS__, 'logo_png' ) );
		add_action( 'admin_post_dipn_cal_save', array( __CLASS__, 'cal_save' ) );
		add_action( 'admin_post_dipn_cal_delete', array( __CLASS__, 'cal_delete' ) );
		add_action( 'admin_post_dipn_cal_copy', array( __CLASS__, 'cal_copy' ) );
		add_action( 'admin_post_dipn_team_save', array( __CLASS__, 'team_save' ) );
		add_action( 'admin_post_dipn_team_delete', array( __CLASS__, 'team_delete' ) );
		add_action( 'admin_post_dipn_email_preview', array( __CLASS__, 'email_preview_page' ) );
		add_action( 'admin_post_dipn_clearlog', array( __CLASS__, 'clear_log' ) );
	}

	public static function tabs() {
		return array(
			'bookings'     => __( 'Bookings', 'diary-pin-meeting-scheduler' ),
			'calendars'    => __( 'Calendars & teams', 'diary-pin-meeting-scheduler' ),
			'content'      => __( 'Content', 'diary-pin-meeting-scheduler' ),
			'form'         => __( 'Form', 'diary-pin-meeting-scheduler' ),
			'availability' => __( 'Availability', 'diary-pin-meeting-scheduler' ),
			'emails'       => __( 'Emails', 'diary-pin-meeting-scheduler' ),
			'design'       => __( 'Design', 'diary-pin-meeting-scheduler' ),
			'advanced'     => __( 'Advanced', 'diary-pin-meeting-scheduler' ),
			'help'         => __( 'Help', 'diary-pin-meeting-scheduler' ),
		);
	}

	private static function sections() {
		return array(
			'host'       => array( __( 'You and the meeting', 'diary-pin-meeting-scheduler' ), '' ),
			'trigger'    => array( __( 'Opening the window', 'diary-pin-meeting-scheduler' ), '' ),
			'step1'      => array( __( 'Step 1: choose a time', 'diary-pin-meeting-scheduler' ), '' ),
			'step2'      => array( __( 'Step 2: your details', 'diary-pin-meeting-scheduler' ), '' ),
			'step3'      => array( __( 'Step 3: confirmation', 'diary-pin-meeting-scheduler' ), '' ),
			'messages'   => array( __( 'Messages', 'diary-pin-meeting-scheduler' ), '' ),
			'f_name'     => array( __( 'Name', 'diary-pin-meeting-scheduler' ), '' ),
			'f_email'    => array( __( 'Email', 'diary-pin-meeting-scheduler' ), '' ),
			'f_phone'    => array( __( 'Phone', 'diary-pin-meeting-scheduler' ), '' ),
			'f_company'  => array( __( 'Company', 'diary-pin-meeting-scheduler' ), '' ),
			'f_message'  => array( __( 'Message', 'diary-pin-meeting-scheduler' ), '' ),
			'f_consent'  => array( __( 'Consent checkbox', 'diary-pin-meeting-scheduler' ), __( 'Useful for GDPR. Ask visitors to agree to your privacy policy.', 'diary-pin-meeting-scheduler' ) ),
			'f_custom1'  => array( __( 'Extra question 1', 'diary-pin-meeting-scheduler' ), '' ),
			'f_custom2'  => array( __( 'Extra question 2', 'diary-pin-meeting-scheduler' ), '' ),
			'colleagues' => array( __( 'Colleagues', 'diary-pin-meeting-scheduler' ), '' ),
			'days'       => array( __( 'Weekly opening hours', 'diary-pin-meeting-scheduler' ), __( 'Each day has a morning and an afternoon block. Switch a day, or just one block, on or off, and set the times.', 'diary-pin-meeting-scheduler' ) ),
			'rules'      => array( __( 'Booking rules', 'diary-pin-meeting-scheduler' ), '' ),
			'blocked'    => array( __( 'Days off', 'diary-pin-meeting-scheduler' ), '' ),
			'sender'     => array( __( 'Sender', 'diary-pin-meeting-scheduler' ), '' ),
			'update'     => array( __( 'Meeting updated email', 'diary-pin-meeting-scheduler' ), __( 'Sent when you change the time or the meeting link of a booking (you choose each time whether to send it).', 'diary-pin-meeting-scheduler' ) ),
			'reminder'   => array( __( 'Reminder email', 'diary-pin-meeting-scheduler' ), __( 'Sent automatically so visitors do not forget. You can also add a meeting link to any booking and send it yourself from the Bookings tab.', 'diary-pin-meeting-scheduler' ) ),
			'look'       => array( __( 'Email look', 'diary-pin-meeting-scheduler' ), __( 'Emails are designed to look clean and modern in every email program, using your logo and the accent colour from the Design tab for buttons.', 'diary-pin-meeting-scheduler' ) ),
			'guest'      => array( __( 'Email to the visitor', 'diary-pin-meeting-scheduler' ), __( 'Sent as soon as they book.', 'diary-pin-meeting-scheduler' ) ),
			'admin'      => array( __( 'Email to you', 'diary-pin-meeting-scheduler' ), __( 'So you know the moment someone books.', 'diary-pin-meeting-scheduler' ) ),
			'cancel'     => array( __( 'Cancellations', 'diary-pin-meeting-scheduler' ), '' ),
			'glass'      => array( __( 'Glass style', 'diary-pin-meeting-scheduler' ), __( 'Pick a ready-made look, or choose Custom and fine-tune it.', 'diary-pin-meeting-scheduler' ) ),
			'custom'     => array( __( 'Fine-tune the glass', 'diary-pin-meeting-scheduler' ), __( 'These sliders apply when "Custom" is selected. Moving one switches to Custom for you.', 'diary-pin-meeting-scheduler' ) ),
			'colours'    => array( __( 'Colours', 'diary-pin-meeting-scheduler' ), '' ),
			'shape'      => array( __( 'Shape and size', 'diary-pin-meeting-scheduler' ), '' ),
			'general'    => array( __( 'General', 'diary-pin-meeting-scheduler' ), '' ),
			'protection' => array( __( 'Spam and abuse protection', 'diary-pin-meeting-scheduler' ), '' ),
			'privacy'    => array( __( 'Privacy and data', 'diary-pin-meeting-scheduler' ), '' ),
		);
	}

	public static function menu() {
		$failed = count( DIPN_Bookings::failed() );
		$bubble = $failed ? ' <span class="awaiting-mod">' . (int) $failed . '</span>' : '';
		self::$hook = add_menu_page(
			__( 'Diary Pin', 'diary-pin-meeting-scheduler' ),
			esc_html__( 'Diary Pin', 'diary-pin-meeting-scheduler' ) . $bubble,
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'page' ),
			'dashicons-calendar-alt',
			58
		);
	}

	public static function assets( $hook ) {
		if ( $hook !== self::$hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'dipn-admin', DIPN_URL . 'assets/css/admin.css', array(), DIPN_VERSION );
		wp_enqueue_script( 'dipn-admin', DIPN_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), DIPN_VERSION, true );
		wp_localize_script(
			'dipn-admin',
			'DIPNAdmin',
			array(
				'presets' => DIPN_Settings::presets(),
				'palette' => self::palette()['colors'],
				'logo'    => self::logo_job(),
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'dipn_logo_png' ),
				'logoH'   => (int) DIPN_Settings::get( 'email_logo_height' ),
				'logoOk'  => __( 'Your logo is ready for emails.', 'diary-pin-meeting-scheduler' ),
				'logoBad' => __( 'Could not prepare the logo for emails. Please upload a PNG or JPG version instead.', 'diary-pin-meeting-scheduler' ),
				'pick'    => __( 'Choose picture', 'diary-pin-meeting-scheduler' ),
				'use'     => __( 'Use this picture', 'diary-pin-meeting-scheduler' ),
			)
		);
		// Front-end window and styles so the Preview button opens the real thing.
		wp_enqueue_style( 'diary-pin-meeting-scheduler', DIPN_URL . 'assets/css/diary-pin.css', array(), DIPN_VERSION );
		wp_add_inline_style( 'diary-pin-meeting-scheduler', DIPN_Frontend::css_vars() );
		wp_enqueue_script( 'diary-pin-meeting-scheduler', DIPN_URL . 'assets/js/diary-pin.js', array(), DIPN_VERSION, true );
		$cfg            = DIPN_Frontend::config();
		$cfg['preview'] = true;
		wp_add_inline_script( 'diary-pin-meeting-scheduler', 'window.DIPN=' . wp_json_encode( $cfg ) . ';', 'before' );
	}

	/* ------------------------------------------------------------------ */

	private static function url( $tab = '', $args = array() ) {
		$args = array_merge( array( 'page' => self::SLUG ), $tab ? array( 'tab' => $tab ) : array(), $args );
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'diary-pin-meeting-scheduler' ) );
		}
		$tabs = self::tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'bookings'; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'bookings';
		}
		?>
		<div class="wrap dipn-wrap">
			<div class="dipn-top">
				<div>
					<h1><span class="dashicons dashicons-calendar-alt"></span> <?php esc_html_e( 'Diary Pin', 'diary-pin-meeting-scheduler' ); ?></h1>
					<p class="dipn-sub"><?php esc_html_e( 'Let visitors book a meeting with you in a beautiful glass window.', 'diary-pin-meeting-scheduler' ); ?></p>
				</div>
				<div class="dipn-top-actions">
					<button type="button" class="button button-primary button-hero" data-dipn-open><?php esc_html_e( 'Preview booking window', 'diary-pin-meeting-scheduler' ); ?></button>
				</div>
			</div>
			<nav class="nav-tab-wrapper dipn-tabs">
				<?php foreach ( $tabs as $k => $label ) : ?>
					<a class="nav-tab <?php echo $k === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( self::url( $k ) ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php self::notices(); ?>
			<?php
			if ( 'bookings' === $tab ) {
				self::tab_bookings();
			} elseif ( 'calendars' === $tab ) {
				self::tab_calendars();
			} elseif ( 'help' === $tab ) {
				self::tab_help();
			} else {
				self::tab_settings( $tab );
			}
			?>
			<p class="dipn-foot">
				<?php
				printf(
					/* translators: 1: plugin name, 2: version, 3: author link. */
					esc_html__( '%1$s %2$s · Built by %3$s', 'diary-pin-meeting-scheduler' ),
					'Diary Pin',
					esc_html( DIPN_VERSION ),
					'<a href="https://contentscape.co.uk" target="_blank" rel="noopener">Contentscape</a>'
				);
				?>
			</p>
		</div>
		<?php
	}

	private static function notices() {
		$map = array(
			'saved'     => array( 'success', __( 'Settings saved.', 'diary-pin-meeting-scheduler' ) ),
			'cancelled' => array( 'success', __( 'Booking cancelled and the visitor was told.', 'diary-pin-meeting-scheduler' ) ),
			'deleted'   => array( 'success', __( 'Booking deleted.', 'diary-pin-meeting-scheduler' ) ),
			'tested'    => array( 'success', __( 'Test emails sent. Check your inbox (and spam folder).', 'diary-pin-meeting-scheduler' ) ),
			'reset'     => array( 'success', __( 'This tab was reset to the defaults.', 'diary-pin-meeting-scheduler' ) ),
			'resent'    => array( 'success', __( 'Emails sent again.', 'diary-pin-meeting-scheduler' ) ),
			'updated'   => array( 'success', __( 'Booking updated.', 'diary-pin-meeting-scheduler' ) ),
			'updatedmail' => array( 'success', __( 'Booking updated and the visitor was emailed.', 'diary-pin-meeting-scheduler' ) ),
			'clash'     => array( 'error', __( 'That time overlaps another booking on the same calendar, so nothing was changed. Choose another time, or tick "Save even if it overlaps".', 'diary-pin-meeting-scheduler' ) ),
			'badfields' => array( 'error', __( 'Please give a name and a valid email address. Nothing was changed.', 'diary-pin-meeting-scheduler' ) ),
			'reminded'  => array( 'success', __( 'Reminder sent to the visitor.', 'diary-pin-meeting-scheduler' ) ),
			'remindbad' => array( 'error', __( 'The reminder could not be sent. See the email problems on the Bookings tab.', 'diary-pin-meeting-scheduler' ) ),
			'calsaved'  => array( 'success', __( 'Calendar saved. Copy its shortcode below to put a button on any page.', 'diary-pin-meeting-scheduler' ) ),
			'caldel'    => array( 'success', __( 'Calendar deleted. Its past bookings are kept.', 'diary-pin-meeting-scheduler' ) ),
			'teamsaved' => array( 'success', __( 'Team saved. Copy its shortcode below to put a button on any page.', 'diary-pin-meeting-scheduler' ) ),
			'teamdel'   => array( 'success', __( 'Team deleted.', 'diary-pin-meeting-scheduler' ) ),
			'needname'  => array( 'error', __( 'Please give it a name.', 'diary-pin-meeting-scheduler' ) ),
			'needmem'   => array( 'error', __( 'Pick at least one person for the team.', 'diary-pin-meeting-scheduler' ) ),
			'resentbad' => array( 'error', __( 'The emails still could not be sent. See the email problems below and check your WordPress email setup.', 'diary-pin-meeting-scheduler' ) ),
			'logclear'  => array( 'success', __( 'Email problem log cleared.', 'diary-pin-meeting-scheduler' ) ),
		);
		foreach ( $map as $k => $n ) {
			if ( isset( $_GET['dipn_msg'] ) && $k === $_GET['dipn_msg'] ) {
				echo '<div class="notice notice-' . esc_attr( $n[0] ) . ' is-dismissible"><p>' . esc_html( $n[1] ) . '</p></div>';
			}
		}
	}

	/* ------------------------- Bookings dashboard ------------------------- */

	private static function tab_bookings() {
		$view   = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'upcoming'; // phpcs:ignore WordPress.Security.NonceVerification
		$view   = in_array( $view, array( 'upcoming', 'past', 'cancelled' ), true ) ? $view : 'upcoming';
		$cal    = isset( $_GET['cal'] ) ? sanitize_key( wp_unslash( $_GET['cal'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$counts = DIPN_Bookings::counts( $cal );
		$up     = DIPN_Bookings::all( 'upcoming', $cal );
		$now    = time();
		$today  = 0;
		$week   = 0;
		$tz     = DIPN_Availability::tz();
		$d0     = ( new DateTimeImmutable( 'today', $tz ) )->getTimestamp();
		foreach ( $up as $b ) {
			if ( $b->start_ts < $d0 + DAY_IN_SECONDS ) {
				$today++;
			}
			if ( $b->start_ts < $now + 7 * DAY_IN_SECONDS ) {
				$week++;
			}
		}
		$next = $up ? $up[0] : null;
		?>
		<?php self::failed_panel(); ?>
		<div class="dipn-stats">
			<?php
			self::stat( __( 'Today', 'diary-pin-meeting-scheduler' ), $today );
			self::stat( __( 'Next 7 days', 'diary-pin-meeting-scheduler' ), $week );
			self::stat( __( 'Upcoming', 'diary-pin-meeting-scheduler' ), $counts['upcoming'] );
			self::stat( __( 'Completed', 'diary-pin-meeting-scheduler' ), $counts['past'] );
			self::stat( __( 'Cancelled', 'diary-pin-meeting-scheduler' ), $counts['cancelled'] );
			?>
		</div>

		<?php if ( $next ) : ?>
			<div class="dipn-next">
				<span class="dipn-pill"><?php esc_html_e( 'Next meeting', 'diary-pin-meeting-scheduler' ); ?></span>
				<strong><?php echo esc_html( self::when( $next ) ); ?></strong>
				<span><?php echo esc_html( $next->name ); ?> · <a href="mailto:<?php echo esc_attr( $next->email ); ?>"><?php echo esc_html( $next->email ); ?></a></span>
			</div>
		<?php endif; ?>

		<div class="dipn-viewbar">
			<ul class="subsubsub">
				<?php
				$i = 0;
				foreach ( array( 'upcoming' => __( 'Upcoming', 'diary-pin-meeting-scheduler' ), 'past' => __( 'Past', 'diary-pin-meeting-scheduler' ), 'cancelled' => __( 'Cancelled', 'diary-pin-meeting-scheduler' ) ) as $k => $label ) {
					printf( '<li><a href="%s" class="%s">%s <span class="count">(%d)</span></a>%s</li>', esc_url( self::url( 'bookings', array_filter( array( 'view' => $k, 'cal' => $cal ) ) ) ), $k === $view ? 'current' : '', esc_html( $label ), (int) $counts[ $k ], 2 > $i++ ? ' |' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput
				}
				?>
			</ul>
			<?php self::calendar_filter( $cal, $view ); ?>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dipn_export' ), 'dipn_export' ) ); ?>"><?php esc_html_e( 'Export all to CSV', 'diary-pin-meeting-scheduler' ); ?></a>
		</div>

		<?php
		$rows = DIPN_Bookings::all( $view, $cal );
		if ( ! $rows ) {
			echo '<div class="dipn-empty"><span class="dashicons dashicons-calendar"></span><h3>' . esc_html__( 'No bookings here yet', 'diary-pin-meeting-scheduler' ) . '</h3><p>' . esc_html__( 'When someone books a meeting it will appear here. Add the button to any page with the shortcode [diary_pin], or link to #schedule.', 'diary-pin-meeting-scheduler' ) . '</p></div>';
			return;
		}
		?>
		<table class="wp-list-table widefat striped dipn-table">
			<thead><tr>
				<th><?php esc_html_e( 'When', 'diary-pin-meeting-scheduler' ); ?></th>
				<th><?php esc_html_e( 'Who', 'diary-pin-meeting-scheduler' ); ?></th>
				<th><?php esc_html_e( 'Details', 'diary-pin-meeting-scheduler' ); ?></th>
				<th><?php esc_html_e( 'Booked', 'diary-pin-meeting-scheduler' ); ?></th>
				<th></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $rows as $b ) : ?>
				<tr class="<?php echo 'cancelled' === $b->status ? 'dipn-cancelled' : ''; ?>">
					<td><strong><?php echo esc_html( self::when( $b ) ); ?></strong>
						<?php if ( DIPN_Calendars::calendars() ) : ?><br><span class="dipn-calname"><?php echo esc_html( DIPN_Calendars::name( $b->calendar ) ); ?></span><?php endif; ?>
						<?php if ( 'cancelled' === $b->status ) : ?><br><span class="dipn-badge"><?php esc_html_e( 'Cancelled', 'diary-pin-meeting-scheduler' ); ?></span><?php endif; ?>
						<?php if ( 'failed' === $b->mail_status ) : ?><br><span class="dipn-badge"><?php esc_html_e( 'Email not sent', 'diary-pin-meeting-scheduler' ); ?></span><?php endif; ?>
						<?php if ( $b->guest_tz ) : ?><br><small><?php echo esc_html( sprintf( /* translators: %s: time zone */ __( 'Visitor zone: %s', 'diary-pin-meeting-scheduler' ), $b->guest_tz ) ); ?></small><?php endif; ?>
					</td>
					<td><strong><?php echo esc_html( $b->name ); ?></strong><br><a href="mailto:<?php echo esc_attr( $b->email ); ?>"><?php echo esc_html( $b->email ); ?></a>
						<?php if ( $b->phone ) : ?><br><?php echo esc_html( $b->phone ); ?><?php endif; ?>
						<?php if ( $b->company ) : ?><br><em><?php echo esc_html( $b->company ); ?></em><?php endif; ?>
					</td>
					<td>
						<?php
						foreach ( array( 'message', 'custom1', 'custom2' ) as $f ) {
							if ( $b->$f ) {
								echo '<div>' . esc_html( wp_trim_words( $b->$f, 30 ) ) . '</div>';
							}
						}
						if ( $b->attendees ) {
							echo '<div><small>' . esc_html__( 'Colleagues:', 'diary-pin-meeting-scheduler' ) . ' ' . esc_html( $b->attendees ) . '</small></div>';
						}
						self::booking_chips( $b );
						?>
					</td>
					<td><?php echo esc_html( get_date_from_gmt( $b->created, 'j M Y, H:i' ) ); ?></td>
					<td class="dipn-act">
						<?php if ( 'confirmed' === $b->status ) : ?>
							<button type="button" class="button button-small button-primary dipn-edit" data-booking="<?php echo esc_attr( wp_json_encode( self::edit_data( $b ) ) ); ?>"><?php esc_html_e( 'Update', 'diary-pin-meeting-scheduler' ); ?></button>
						<?php endif; ?>
						<?php if ( 'failed' === $b->mail_status && 'confirmed' === $b->status ) : ?>
							<a class="button button-small" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dipn_resend&id=' . (int) $b->id ), 'dipn_resend_' . (int) $b->id ) ); ?>"><?php esc_html_e( 'Resend emails', 'diary-pin-meeting-scheduler' ); ?></a>
						<?php endif; ?>
						<?php if ( 'confirmed' === $b->status && $b->start_ts > time() ) : ?>
							<a class="button button-small" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dipn_booking&do=cancel&id=' . (int) $b->id ), 'dipn_booking_' . (int) $b->id ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Cancel this meeting and email the visitor?', 'diary-pin-meeting-scheduler' ) ); ?>');"><?php esc_html_e( 'Cancel', 'diary-pin-meeting-scheduler' ); ?></a>
						<?php endif; ?>
						<a class="button button-small button-link-delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dipn_booking&do=delete&id=' . (int) $b->id ), 'dipn_booking_' . (int) $b->id ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this booking permanently?', 'diary-pin-meeting-scheduler' ) ); ?>');"><?php esc_html_e( 'Delete', 'diary-pin-meeting-scheduler' ); ?></a>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		self::edit_dialog();
	}

	/** A small "which calendar?" filter, shown only when there is more than one. */
	private static function calendar_filter( $cal, $view ) {
		$cals = DIPN_Calendars::calendars();
		if ( ! $cals ) {
			return;
		}
		echo '<form method="get" class="dipn-calfilter"><input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '"><input type="hidden" name="tab" value="bookings"><input type="hidden" name="view" value="' . esc_attr( $view ) . '">';
		echo '<label class="screen-reader-text" for="dipn-calsel">' . esc_html__( 'Calendar', 'diary-pin-meeting-scheduler' ) . '</label><select id="dipn-calsel" name="cal" onchange="this.form.submit()"><option value="">' . esc_html__( 'All calendars', 'diary-pin-meeting-scheduler' ) . '</option>';
		echo '<option value="main"' . selected( $cal, 'main', false ) . '>' . esc_html( DIPN_Calendars::name( 'main' ) ) . '</option>';
		foreach ( $cals as $slug => $c ) {
			echo '<option value="' . esc_attr( $slug ) . '"' . selected( $cal, $slug, false ) . '>' . esc_html( $c['name'] ) . '</option>';
		}
		echo '</select></form>';
	}

	/** One-line summary of a calendar's weekly hours, e.g. "Mon–Fri · 30 min". */
	private static function hours_summary( $slug ) {
		$on   = array();
		$days = DIPN_Settings::days();
		foreach ( $days as $d => $label ) {
			if ( DIPN_Calendars::value( $slug, "av_{$d}_on" ) ) {
				$on[] = mb_substr( $label, 0, 3 );
			}
		}
		/* translators: %d: meeting length in minutes. */
		$len = sprintf( __( '%d min', 'diary-pin-meeting-scheduler' ), (int) DIPN_Calendars::value( $slug, 'slot_length' ) );
		return ( $on ? implode( ', ', $on ) : __( 'No days open', 'diary-pin-meeting-scheduler' ) ) . ' · ' . $len;
	}

	private static function shortcode_chip( $code ) {
		return '<span class="dipn-code"><code>' . esc_html( $code ) . '</code><button type="button" class="button-link dipn-copy" data-copy="' . esc_attr( $code ) . '" data-done="' . esc_attr__( 'Copied', 'diary-pin-meeting-scheduler' ) . '">' . esc_html__( 'Copy', 'diary-pin-meeting-scheduler' ) . '</button></span>';
	}

	private static function avatar_html( $id, $name ) {
		$img = $id ? wp_get_attachment_image_url( (int) $id, 'thumbnail' ) : '';
		return $img ? '<img class="dipn-av" src="' . esc_url( $img ) . '" alt="">' : '<span class="dipn-av dipn-av--l">' . esc_html( mb_strtoupper( mb_substr( (string) $name, 0, 1 ) ) ) . '</span>';
	}

	private static function tab_calendars() {
		$edit = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : '';
		$team = isset( $_GET['team'] ) ? sanitize_key( wp_unslash( $_GET['team'] ) ) : '';
		if ( '' !== $edit ) {
			self::calendar_form( $edit );
			return;
		}
		if ( '' !== $team ) {
			self::team_form( $team );
			return;
		}
		$cals  = DIPN_Calendars::calendars();
		$teams = DIPN_Calendars::teams();
		?>
		<p class="dipn-intro"><?php esc_html_e( 'Give each person or service their own calendar, with their own times and meeting link. Group people into a team, and one button offers the times when anyone on the team is free and gives the booking to whoever is available. Then put the right button on each page.', 'diary-pin-meeting-scheduler' ); ?></p>

		<h2 class="dipn-h2"><?php esc_html_e( 'Calendars', 'diary-pin-meeting-scheduler' ); ?></h2>
		<div class="dipn-cards">
			<div class="dipn-cal dipn-cal--main">
				<div class="dipn-cal-top"><?php echo self::avatar_html( DIPN_Settings::get( 'host_avatar' ), DIPN_Settings::get( 'host_name' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><div><strong><?php echo esc_html( DIPN_Settings::get( 'host_name' ) ); ?></strong><span class="dipn-badge dipn-badge--ok"><?php esc_html_e( 'Main', 'diary-pin-meeting-scheduler' ); ?></span><small><?php echo esc_html( self::hours_summary( 'main' ) ); ?></small></div></div>
				<?php echo self::shortcode_chip( '[diary_pin]' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<div class="dipn-cal-act"><a class="button" href="<?php echo esc_url( self::url( 'availability' ) ); ?>"><?php esc_html_e( 'Edit hours', 'diary-pin-meeting-scheduler' ); ?></a> <a class="button" href="<?php echo esc_url( self::url( 'content' ) ); ?>"><?php esc_html_e( 'Edit details', 'diary-pin-meeting-scheduler' ); ?></a></div>
			</div>
			<?php foreach ( $cals as $slug => $c ) : ?>
				<div class="dipn-cal">
					<div class="dipn-cal-top"><?php echo self::avatar_html( isset( $c['host_avatar'] ) ? $c['host_avatar'] : 0, $c['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><div><strong><?php echo esc_html( $c['name'] ); ?></strong><small><?php echo esc_html( self::hours_summary( $slug ) ); ?></small></div></div>
					<?php echo self::shortcode_chip( '[diary_pin for="' . $slug . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<div class="dipn-cal-act">
						<a class="button" href="<?php echo esc_url( self::url( 'calendars', array( 'edit' => $slug ) ) ); ?>"><?php esc_html_e( 'Edit', 'diary-pin-meeting-scheduler' ); ?></a>
						<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dipn_cal_copy&slug=' . $slug ), 'dipn_cal_copy_' . $slug ) ); ?>"><?php esc_html_e( 'Duplicate', 'diary-pin-meeting-scheduler' ); ?></a>
						<a class="button button-link-delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dipn_cal_delete&slug=' . $slug ), 'dipn_cal_delete_' . $slug ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this calendar? Visitors can no longer book it. Past bookings are kept.', 'diary-pin-meeting-scheduler' ) ); ?>');"><?php esc_html_e( 'Delete', 'diary-pin-meeting-scheduler' ); ?></a>
					</div>
				</div>
			<?php endforeach; ?>
			<a class="dipn-cal dipn-cal--add" href="<?php echo esc_url( self::url( 'calendars', array( 'edit' => 'new' ) ) ); ?>"><span class="dashicons dashicons-plus-alt2"></span><?php esc_html_e( 'Add calendar', 'diary-pin-meeting-scheduler' ); ?></a>
		</div>

		<h2 class="dipn-h2"><?php esc_html_e( 'Teams', 'diary-pin-meeting-scheduler' ); ?></h2>
		<div class="dipn-cards">
			<?php foreach ( $teams as $slug => $tm ) : ?>
				<div class="dipn-cal dipn-cal--team">
					<div class="dipn-cal-top"><?php echo self::avatar_html( isset( $tm['host_avatar'] ) ? $tm['host_avatar'] : 0, $tm['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><div><strong><?php echo esc_html( $tm['name'] ); ?></strong><small><?php echo esc_html( implode( ', ', array_map( array( 'DIPN_Calendars', 'name' ), (array) $tm['members'] ) ) ); ?></small></div></div>
					<?php echo self::shortcode_chip( '[diary_pin for="' . $slug . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<div class="dipn-cal-act">
						<a class="button" href="<?php echo esc_url( self::url( 'calendars', array( 'team' => $slug ) ) ); ?>"><?php esc_html_e( 'Edit', 'diary-pin-meeting-scheduler' ); ?></a>
						<a class="button button-link-delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dipn_team_delete&slug=' . $slug ), 'dipn_team_delete_' . $slug ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this team? The calendars and their bookings are kept.', 'diary-pin-meeting-scheduler' ) ); ?>');"><?php esc_html_e( 'Delete', 'diary-pin-meeting-scheduler' ); ?></a>
					</div>
				</div>
			<?php endforeach; ?>
			<a class="dipn-cal dipn-cal--add" href="<?php echo esc_url( self::url( 'calendars', array( 'team' => 'new' ) ) ); ?>"><span class="dashicons dashicons-groups"></span><?php esc_html_e( 'Add team', 'diary-pin-meeting-scheduler' ); ?></a>
		</div>
		<p class="description"><?php esc_html_e( 'Everyone who can manage this plugin sees and edits all calendars and teams. Visitors never see the names of other people unless you put them in the window.', 'diary-pin-meeting-scheduler' ); ?></p>
		<?php
	}

	private static function row( $label, $control, $help = '' ) {
		echo '<div class="dipn-row"><div class="dipn-lab"><label>' . esc_html( $label ) . '</label>' . ( $help ? '<p class="description">' . esc_html( $help ) . '</p>' : '' ) . '</div><div class="dipn-ctl">' . $control . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- controls are built and escaped by the callers.
	}

	private static function media_control( $name, $id ) {
		$img = $id ? wp_get_attachment_image_url( (int) $id, 'thumbnail' ) : '';
		return '<div class="dipn-media"><input type="hidden" name="' . esc_attr( $name ) . '" value="' . (int) $id . '"><div class="dipn-thumb">' . ( $img ? '<img src="' . esc_url( $img ) . '" alt="">' : '' ) . '</div><button type="button" class="button dipn-pick-media">' . esc_html__( 'Choose picture', 'diary-pin-meeting-scheduler' ) . '</button> <button type="button" class="button-link dipn-clear-media"' . ( $id ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'diary-pin-meeting-scheduler' ) . '</button></div>';
	}

	private static function calendar_form( $slug ) {
		$cals   = DIPN_Calendars::calendars();
		$is_new = ( 'new' === $slug );
		if ( ! $is_new && ! isset( $cals[ $slug ] ) ) {
			echo '<p>' . esc_html__( 'That calendar no longer exists.', 'diary-pin-meeting-scheduler' ) . ' <a href="' . esc_url( self::url( 'calendars' ) ) . '">' . esc_html__( 'Back', 'diary-pin-meeting-scheduler' ) . '</a></p>';
			return;
		}
		$src  = $is_new ? 'main' : $slug; // A new calendar starts as a copy of the main one.
		$name = $is_new ? '' : $cals[ $slug ]['name'];
		$v    = function ( $k ) use ( $src ) {
			return DIPN_Calendars::value( $src, $k );
		};
		?>
		<p><a href="<?php echo esc_url( self::url( 'calendars' ) ); ?>">&larr; <?php esc_html_e( 'All calendars', 'diary-pin-meeting-scheduler' ); ?></a></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dipn-form-admin">
			<input type="hidden" name="action" value="dipn_cal_save">
			<input type="hidden" name="slug" value="<?php echo esc_attr( $slug ); ?>">
			<?php wp_nonce_field( 'dipn_cal_save' ); ?>
			<section class="dipn-card">
				<h2><?php echo $is_new ? esc_html__( 'New calendar', 'diary-pin-meeting-scheduler' ) : esc_html( sprintf( /* translators: %s: calendar name. */ __( 'Edit %s', 'diary-pin-meeting-scheduler' ), $name ) ); ?></h2>
				<div class="dipn-rows">
				<?php
				self::row( __( 'Name', 'diary-pin-meeting-scheduler' ), '<input type="text" class="regular-text" name="name" value="' . esc_attr( $name ) . '" required placeholder="' . esc_attr__( 'For example: Sarah, or Web design', 'diary-pin-meeting-scheduler' ) . '">', __( 'Shown to visitors in the window and in emails.', 'diary-pin-meeting-scheduler' ) );
				self::row( __( 'Picture', 'diary-pin-meeting-scheduler' ), self::media_control( 'dipn_cal[host_avatar]', (int) $v( 'host_avatar' ) ) );
				self::row( __( 'Meeting link and details', 'diary-pin-meeting-scheduler' ), '<textarea class="large-text" rows="4" name="dipn_cal[meeting_link]" placeholder="https://meet.google.com/...">' . esc_textarea( $v( 'meeting_link' ) ) . '</textarea>', __( 'Their own Google Meet, Zoom or Teams room. You can paste a whole invite with the meeting ID, passcode and dial-in numbers.', 'diary-pin-meeting-scheduler' ) );
				self::row( __( 'Send notifications to', 'diary-pin-meeting-scheduler' ), '<input type="text" class="regular-text" name="dipn_cal[admin_to]" value="' . esc_attr( $v( 'admin_to' ) ) . '">', __( 'Who gets the email when this calendar is booked. Separate several addresses with commas.', 'diary-pin-meeting-scheduler' ) );
				$sel = '<select name="dipn_cal[slot_length]">';
				foreach ( array( '15', '20', '30', '45', '60', '90' ) as $mins ) {
					$sel .= '<option value="' . esc_attr( $mins ) . '"' . selected( (string) $v( 'slot_length' ), $mins, false ) . '>' . esc_html( $mins . ' min' ) . '</option>';
				}
				self::row( __( 'Meeting length', 'diary-pin-meeting-scheduler' ), $sel . '</select>' );
				?>
				</div>
			</section>
			<section class="dipn-card">
				<h2><?php esc_html_e( 'Weekly hours', 'diary-pin-meeting-scheduler' ); ?></h2>
				<p class="dipn-desc"><?php esc_html_e( 'When this person or service can take meetings.', 'diary-pin-meeting-scheduler' ); ?></p>
				<?php self::days_table( array(), 'dipn_cal', $src ); ?>
			</section>
			<section class="dipn-card">
				<details>
					<summary><strong><?php esc_html_e( 'More options', 'diary-pin-meeting-scheduler' ); ?></strong> <span class="description"><?php esc_html_e( 'Optional. Leave empty to use the main settings.', 'diary-pin-meeting-scheduler' ); ?></span></summary>
					<div class="dipn-rows">
					<?php
					self::row( __( 'Days off', 'diary-pin-meeting-scheduler' ), '<textarea class="large-text" rows="3" name="dipn_cal[blocked_dates]">' . esc_textarea( $v( 'blocked_dates' ) ) . '</textarea>', __( 'One per line: a date (2026-12-25) or a range (2026-12-24 to 2027-01-02).', 'diary-pin-meeting-scheduler' ) );
					self::row( __( 'Meeting type text', 'diary-pin-meeting-scheduler' ), '<input type="text" class="regular-text" name="dipn_cal[meeting_type]" value="' . esc_attr( $v( 'meeting_type' ) ) . '">' );
					self::row( __( 'Window heading', 'diary-pin-meeting-scheduler' ), '<input type="text" class="regular-text" name="dipn_cal[s1_heading]" value="' . esc_attr( $v( 's1_heading' ) ) . '">' );
					self::row( __( 'Window text', 'diary-pin-meeting-scheduler' ), '<textarea class="large-text" rows="5" name="dipn_cal[s1_body]">' . esc_textarea( $v( 's1_body' ) ) . '</textarea>', __( 'Leave a blank line between paragraphs.', 'diary-pin-meeting-scheduler' ) );
					?>
					</div>
				</details>
			</section>
			<p class="dipn-submit"><button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save calendar', 'diary-pin-meeting-scheduler' ); ?></button> <a class="button" href="<?php echo esc_url( self::url( 'calendars' ) ); ?>"><?php esc_html_e( 'Cancel', 'diary-pin-meeting-scheduler' ); ?></a></p>
		</form>
		<?php
	}

	private static function team_form( $slug ) {
		$teams  = DIPN_Calendars::teams();
		$is_new = ( 'new' === $slug );
		if ( ! $is_new && ! isset( $teams[ $slug ] ) ) {
			echo '<p>' . esc_html__( 'That team no longer exists.', 'diary-pin-meeting-scheduler' ) . ' <a href="' . esc_url( self::url( 'calendars' ) ) . '">' . esc_html__( 'Back', 'diary-pin-meeting-scheduler' ) . '</a></p>';
			return;
		}
		$tm      = $is_new ? array( 'name' => '', 'members' => array(), 'host_avatar' => 0, 's1_heading' => '', 's1_body' => '', 'meeting_type' => '' ) : $teams[ $slug ];
		$options = array( 'main' => DIPN_Calendars::name( 'main' ) );
		foreach ( DIPN_Calendars::calendars() as $s => $c ) {
			$options[ $s ] = $c['name'];
		}
		?>
		<p><a href="<?php echo esc_url( self::url( 'calendars' ) ); ?>">&larr; <?php esc_html_e( 'All calendars', 'diary-pin-meeting-scheduler' ); ?></a></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dipn-form-admin">
			<input type="hidden" name="action" value="dipn_team_save">
			<input type="hidden" name="slug" value="<?php echo esc_attr( $slug ); ?>">
			<?php wp_nonce_field( 'dipn_team_save' ); ?>
			<section class="dipn-card">
				<h2><?php echo $is_new ? esc_html__( 'New team', 'diary-pin-meeting-scheduler' ) : esc_html( sprintf( /* translators: %s: team name. */ __( 'Edit %s', 'diary-pin-meeting-scheduler' ), $tm['name'] ) ); ?></h2>
				<div class="dipn-rows">
				<?php
				self::row( __( 'Team name', 'diary-pin-meeting-scheduler' ), '<input type="text" class="regular-text" name="name" value="' . esc_attr( $tm['name'] ) . '" required placeholder="' . esc_attr__( 'For example: Marketing team', 'diary-pin-meeting-scheduler' ) . '">', __( 'Shown to visitors in the window.', 'diary-pin-meeting-scheduler' ) );
				$boxes = '';
				foreach ( $options as $s => $label ) {
					$boxes .= '<label class="dipn-check"><input type="checkbox" name="members[]" value="' . esc_attr( $s ) . '"' . checked( in_array( $s, (array) $tm['members'], true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
				}
				if ( 1 === count( $options ) ) {
					$boxes .= '<p class="description">' . esc_html__( 'Add some calendars first, one for each person or service in the team.', 'diary-pin-meeting-scheduler' ) . '</p>';
				}
				self::row( __( 'Who is in the team', 'diary-pin-meeting-scheduler' ), '<div class="dipn-checks">' . $boxes . '</div>', __( 'Visitors see the times when at least one of them is free. The booking goes to whoever is free and has the fewest upcoming meetings.', 'diary-pin-meeting-scheduler' ) );
				self::row( __( 'Picture', 'diary-pin-meeting-scheduler' ), self::media_control( 'host_avatar', (int) $tm['host_avatar'] ) );
				?>
				</div>
			</section>
			<section class="dipn-card">
				<details>
					<summary><strong><?php esc_html_e( 'More options', 'diary-pin-meeting-scheduler' ); ?></strong> <span class="description"><?php esc_html_e( "Optional. Leave empty to use the first member's texts.", 'diary-pin-meeting-scheduler' ); ?></span></summary>
					<div class="dipn-rows">
					<?php
					self::row( __( 'Meeting type text', 'diary-pin-meeting-scheduler' ), '<input type="text" class="regular-text" name="meeting_type" value="' . esc_attr( $tm['meeting_type'] ) . '">' );
					self::row( __( 'Window heading', 'diary-pin-meeting-scheduler' ), '<input type="text" class="regular-text" name="s1_heading" value="' . esc_attr( $tm['s1_heading'] ) . '">' );
					self::row( __( 'Window text', 'diary-pin-meeting-scheduler' ), '<textarea class="large-text" rows="5" name="s1_body">' . esc_textarea( $tm['s1_body'] ) . '</textarea>' );
					?>
					</div>
				</details>
			</section>
			<p class="description"><?php esc_html_e( 'Tip: give everyone in a team the same meeting length, so any of them can take any time shown.', 'diary-pin-meeting-scheduler' ); ?></p>
			<p class="dipn-submit"><button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save team', 'diary-pin-meeting-scheduler' ); ?></button> <a class="button" href="<?php echo esc_url( self::url( 'calendars' ) ); ?>"><?php esc_html_e( 'Cancel', 'diary-pin-meeting-scheduler' ); ?></a></p>
		</form>
		<?php
	}

	/** Data the Update panel needs for one booking. */
	private static function edit_data( $b ) {
		$tz = DIPN_Availability::tz();
		return array(
			'id'       => (int) $b->id,
			'when'     => wp_date( 'Y-m-d\TH:i', (int) $b->start_ts, $tz ),
			'calendar' => $b->calendar,
			'link'     => (string) $b->meeting_link,
			'default'  => (string) wp_trim_words( DIPN_Calendars::value( $b->calendar, 'meeting_link' ), 8, '…' ),
			'name'     => $b->name,
			'email'    => $b->email,
			'phone'    => $b->phone,
			'company'  => $b->company,
			'message'  => $b->message,
			'attendees' => $b->attendees,
			'note'     => isset( $b->notes ) ? (string) $b->notes : '',
			'title'    => self::when( $b ),
		);
	}

	/** Small status chips under a booking: meeting link, private note, reminder. */
	private static function booking_chips( $b ) {
		$upcoming = ( 'confirmed' === $b->status && $b->end_ts > time() );
		if ( $upcoming ) {
			$link = DIPN_Mailer::link( $b );
			if ( $b->meeting_link ) {
				echo '<div><span class="dipn-chip dipn-chip--ok">' . esc_html__( 'Meeting link added', 'diary-pin-meeting-scheduler' ) . '</span></div>';
			} elseif ( $link ) {
				echo '<div><span class="dipn-chip">' . esc_html__( 'Uses the calendar link', 'diary-pin-meeting-scheduler' ) . '</span></div>';
			} else {
				echo '<div><span class="dipn-chip dipn-chip--warn">' . esc_html__( 'No meeting link yet', 'diary-pin-meeting-scheduler' ) . '</span></div>';
			}
		}
		if ( ! empty( $b->notes ) ) {
			echo '<div class="dipn-note"><strong>' . esc_html__( 'Note:', 'diary-pin-meeting-scheduler' ) . '</strong> ' . esc_html( wp_trim_words( $b->notes, 24 ) ) . '</div>';
		}
		$rem = (int) $b->reminded_at;
		if ( $upcoming && $rem > 0 ) {
			echo '<div class="description">' . esc_html( sprintf( /* translators: %s: date and time. */ __( 'Reminder sent %s', 'diary-pin-meeting-scheduler' ), get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $rem ), 'j M, H:i' ) ) ) . '</div>';
		} elseif ( $upcoming && -2 === $rem ) {
			echo '<div class="description">' . esc_html__( 'The automatic reminder could not be sent.', 'diary-pin-meeting-scheduler' ) . '</div>';
		}
		if ( $upcoming ) {
			echo '<div class="dipn-remindrow"><a class="button-link" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dipn_booking_remind&id=' . (int) $b->id ), 'dipn_booking_remind_' . (int) $b->id ) ) . '">' . esc_html__( 'Send reminder now', 'diary-pin-meeting-scheduler' ) . '</a></div>';
		}
	}

	/** The Update panel, shared by every row. The script fills it in. */
	private static function edit_dialog() {
		$cals = DIPN_Calendars::calendars();
		?>
		<dialog id="dipn-editdlg" class="dipn-dlg" aria-labelledby="dipn-dlg-title">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="dipn_booking_update">
				<input type="hidden" name="id" value="">
				<?php wp_nonce_field( 'dipn_booking_update' ); ?>
				<div class="dipn-dlg-head"><div><h2 id="dipn-dlg-title"><?php esc_html_e( 'Update booking', 'diary-pin-meeting-scheduler' ); ?></h2><p class="description" data-f="title"></p></div><button type="button" class="dipn-dlg-close" aria-label="<?php esc_attr_e( 'Close', 'diary-pin-meeting-scheduler' ); ?>">&times;</button></div>
				<div class="dipn-dlg-body">
					<h3><?php esc_html_e( 'Meeting', 'diary-pin-meeting-scheduler' ); ?></h3>
					<div class="dipn-dlg-grid">
						<label><span><?php esc_html_e( 'Date and time', 'diary-pin-meeting-scheduler' ); ?></span><input type="datetime-local" name="when" required></label>
						<?php if ( $cals ) : ?>
							<label><span><?php esc_html_e( 'Assigned to', 'diary-pin-meeting-scheduler' ); ?></span>
								<select name="calendar">
									<option value="main"><?php echo esc_html( DIPN_Calendars::name( 'main' ) ); ?></option>
									<?php foreach ( $cals as $slug => $c ) : ?>
										<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $c['name'] ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
						<?php endif; ?>
						<label class="dipn-wide"><span><?php esc_html_e( 'Meeting link and details', 'diary-pin-meeting-scheduler' ); ?></span><textarea name="link" rows="4" placeholder="<?php esc_attr_e( 'Paste a link, or a whole Teams / Zoom / Meet invite with the meeting ID, passcode and dial-in numbers.', 'diary-pin-meeting-scheduler' ); ?>"></textarea><small data-f="linkhelp"></small></label>
					</div>
					<h3><?php esc_html_e( 'Visitor', 'diary-pin-meeting-scheduler' ); ?></h3>
					<div class="dipn-dlg-grid">
						<label><span><?php esc_html_e( 'Name', 'diary-pin-meeting-scheduler' ); ?></span><input type="text" name="name" required></label>
						<label><span><?php esc_html_e( 'Email', 'diary-pin-meeting-scheduler' ); ?></span><input type="email" name="email" required></label>
						<label><span><?php esc_html_e( 'Phone', 'diary-pin-meeting-scheduler' ); ?></span><input type="text" name="phone"></label>
						<label><span><?php esc_html_e( 'Company', 'diary-pin-meeting-scheduler' ); ?></span><input type="text" name="company"></label>
						<label class="dipn-wide"><span><?php esc_html_e( 'Their message', 'diary-pin-meeting-scheduler' ); ?></span><textarea name="message" rows="2"></textarea></label>
						<label class="dipn-wide"><span><?php esc_html_e( 'Colleagues invited', 'diary-pin-meeting-scheduler' ); ?></span><input type="text" name="attendees" placeholder="<?php esc_attr_e( 'email, email', 'diary-pin-meeting-scheduler' ); ?>"></label>
					</div>
					<h3><?php esc_html_e( 'Private note', 'diary-pin-meeting-scheduler' ); ?></h3>
					<label class="dipn-wide"><textarea name="note" rows="3" placeholder="<?php esc_attr_e( 'Only you can see this. It is never emailed.', 'diary-pin-meeting-scheduler' ); ?>"></textarea></label>
					<div class="dipn-dlg-checks">
						<?php if ( DIPN_Settings::get( 'upd_on' ) ) : ?>
							<label class="dipn-check"><input type="checkbox" name="email_now" value="1" checked> <?php esc_html_e( 'Email the visitor if the time or the meeting link changed', 'diary-pin-meeting-scheduler' ); ?></label>
						<?php endif; ?>
						<label class="dipn-check"><input type="checkbox" name="allow_overlap" value="1"> <?php esc_html_e( 'Save even if the time overlaps another booking', 'diary-pin-meeting-scheduler' ); ?></label>
					</div>
				</div>
				<div class="dipn-dlg-foot"><button type="button" class="button dipn-dlg-close"><?php esc_html_e( 'Cancel', 'diary-pin-meeting-scheduler' ); ?></button> <button type="submit" class="button button-primary"><?php esc_html_e( 'Save changes', 'diary-pin-meeting-scheduler' ); ?></button></div>
			</form>
		</dialog>
		<?php
	}

	public static function booking_update() {
		self::guard( 'dipn_booking_update' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$b  = DIPN_Bookings::get( $id );
		$to = function ( $msg ) {
			wp_safe_redirect( self::url( 'bookings', array( 'dipn_msg' => $msg ) ) );
			exit;
		};
		if ( ! $b ) {
			$to( 'updated' );
		}
		$in    = function ( $k ) {
			return isset( $_POST[ $k ] ) ? wp_unslash( $_POST[ $k ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput,WordPress.Security.NonceVerification -- sanitised below, nonce checked in guard().
		};
		$name  = sanitize_text_field( $in( 'name' ) );
		$email = sanitize_email( $in( 'email' ) );
		if ( '' === $name || ! is_email( $email ) ) {
			$to( 'badfields' );
		}
		$people = array();
		foreach ( explode( ',', (string) $in( 'attendees' ) ) as $a ) {
			$a = sanitize_email( trim( $a ) );
			if ( is_email( $a ) ) {
				$people[] = $a;
			}
		}
		$cals = DIPN_Calendars::calendars();
		$cal  = sanitize_key( $in( 'calendar' ) );
		$cal  = ( 'main' === $cal || isset( $cals[ $cal ] ) ) ? $cal : $b->calendar;
		$tz   = DIPN_Availability::tz();
		$dt   = DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', (string) $in( 'when' ), $tz );
		$len  = max( 300, (int) $b->end_ts - (int) $b->start_ts );
		$start = $dt ? $dt->getTimestamp() : (int) $b->start_ts;
		$link  = trim( sanitize_textarea_field( (string) $in( 'link' ) ) );
		$link  = function_exists( 'mb_substr' ) ? mb_substr( $link, 0, 3000 ) : substr( $link, 0, 3000 );

		$time_changed = ( $start !== (int) $b->start_ts || $cal !== $b->calendar );
		$link_changed = ( $link !== (string) $b->meeting_link );
		if ( $time_changed && empty( $_POST['allow_overlap'] ) && DIPN_Bookings::has_conflict( $cal, $start, $start + $len, $b->id ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$to( 'clash' );
		}
		$fields = array(
			'name'         => $name,
			'email'        => $email,
			'phone'        => substr( sanitize_text_field( $in( 'phone' ) ), 0, 60 ),
			'company'      => substr( sanitize_text_field( $in( 'company' ) ), 0, 190 ),
			'message'      => substr( sanitize_textarea_field( $in( 'message' ) ), 0, 3000 ),
			'attendees'    => implode( ', ', array_unique( $people ) ),
			'notes'        => substr( sanitize_textarea_field( $in( 'note' ) ), 0, 2000 ),
			'meeting_link' => $link,
			'calendar'     => $cal,
			'start_ts'     => $start,
			'end_ts'       => $start + $len,
		);
		if ( $time_changed ) {
			$fields['reminded_at'] = 0; // The reminder is due again for the new time.
		}
		DIPN_Bookings::update_fields( $id, $fields );
		$sent = false;
		if ( ( $time_changed || $link_changed ) && ! empty( $_POST['email_now'] ) && DIPN_Settings::get( 'upd_on' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$sent = DIPN_Mailer::send_update( DIPN_Bookings::get( $id ) );
		}
		$to( $sent ? 'updatedmail' : 'updated' );
	}

	public static function booking_remind() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		self::guard( 'dipn_booking_remind_' . $id );
		$b  = DIPN_Bookings::get( $id );
		$ok = $b ? DIPN_Reminders::send( $b ) : false;
		wp_safe_redirect( self::url( 'bookings', array( 'dipn_msg' => $ok ? 'reminded' : 'remindbad' ) ) );
		exit;
	}

	/** Red panel listing bookings whose emails did not go out, and the recent mail errors. */
	private static function failed_panel() {
		$failed = DIPN_Bookings::failed();
		$log    = DIPN_Mailer::get_log();
		if ( ! $failed && ! $log ) {
			return;
		}
		echo '<div class="notice notice-error inline dipn-mailwarn"><p><strong>' . esc_html__( 'Some emails could not be sent', 'diary-pin-meeting-scheduler' ) . '</strong></p>';
		if ( $failed ) {
			echo '<p>' . esc_html(
				sprintf(
					/* translators: %d: number of bookings. */
					_n( '%d upcoming booking is saved, but its confirmation email did not go out. The visitor may not know their meeting details.', '%d upcoming bookings are saved, but their confirmation emails did not go out. The visitors may not know their meeting details.', count( $failed ), 'diary-pin-meeting-scheduler' ),
					count( $failed )
				)
			) . '</p><ul class="dipn-faillist">';
			foreach ( $failed as $b ) {
				echo '<li><strong>' . esc_html( self::when( $b ) ) . '</strong> · ' . esc_html( $b->name ) . ' · <a href="mailto:' . esc_attr( $b->email ) . '">' . esc_html( $b->email ) . '</a> <a class="button button-small" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dipn_resend&id=' . (int) $b->id ), 'dipn_resend_' . (int) $b->id ) ) . '">' . esc_html__( 'Resend emails', 'diary-pin-meeting-scheduler' ) . '</a></li>';
			}
			echo '</ul>';
		}
		if ( $log ) {
			echo '<details><summary>' . esc_html__( 'Recent email errors', 'diary-pin-meeting-scheduler' ) . '</summary><table class="widefat striped"><tbody>';
			foreach ( array_slice( $log, 0, 8 ) as $e ) {
				echo '<tr><td>' . esc_html( wp_date( 'j M H:i', (int) $e['t'] ) ) . '</td><td>' . esc_html( $e['to'] ) . '</td><td>' . esc_html( $e['error'] ) . '</td></tr>';
			}
			echo '</tbody></table><p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dipn_clearlog' ), 'dipn_clearlog' ) ) . '">' . esc_html__( 'Clear this list', 'diary-pin-meeting-scheduler' ) . '</a> <span class="description">' . esc_html__( 'Tip: install an SMTP plugin and use a From address on your own domain.', 'diary-pin-meeting-scheduler' ) . '</span></p></details>';
		}
		echo '</div>';
	}

	private static function stat( $label, $n ) {
		echo '<div class="dipn-stat"><b>' . (int) $n . '</b><span>' . esc_html( $label ) . '</span></div>';
	}

	private static function when( $b ) {
		$tz = DIPN_Availability::tz();
		return wp_date( 'D j M Y · H:i', (int) $b->start_ts, $tz ) . ' (' . $tz->getName() . ')';
	}

	/* --------------------------- Settings tabs --------------------------- */

	private static function tab_settings( $tab ) {
		$schema   = DIPN_Settings::schema();
		$sections = self::sections();
		$groups   = array();
		foreach ( $schema as $k => $f ) {
			if ( $f['tab'] === $tab ) {
				$groups[ $f['section'] ][ $k ] = $f;
			}
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dipn-form-admin">
			<input type="hidden" name="action" value="dipn_save">
			<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
			<?php wp_nonce_field( 'dipn_save_' . $tab ); ?>
			<?php
			if ( 'design' === $tab ) {
				self::design_preview();
			}
			if ( 'advanced' === $tab ) {
				self::proxy_notice();
			}
			if ( 'emails' === $tab ) {
				self::email_preview_card();
			}
			foreach ( $groups as $sec => $fields ) {
				$title = isset( $sections[ $sec ] ) ? $sections[ $sec ] : array( ucfirst( $sec ), '' );
				echo '<section class="dipn-card' . ( 'custom' === $sec ? ' dipn-card--custom' : '' ) . '"><h2>' . esc_html( $title[0] ) . '</h2>';
				if ( $title[1] ) {
					echo '<p class="dipn-desc">' . esc_html( $title[1] ) . '</p>';
				}
				if ( 'days' === $sec ) {
					self::days_table( $fields, 'dipn', 'main' );
				} elseif ( 'glass' === $sec ) {
					self::preset_picker( $fields['d_preset'] );
				} else {
					echo '<div class="dipn-rows">';
					foreach ( $fields as $k => $f ) {
						self::field( $k, $f );
					}
					echo '</div>';
				}
				if ( 'sender' === $sec ) {
					echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dipn_test' ), 'dipn_test' ) ) . '">' . esc_html__( 'Send me a test email', 'diary-pin-meeting-scheduler' ) . '</a> <span class="description">' . esc_html__( 'Save first so the test uses your latest wording.', 'diary-pin-meeting-scheduler' ) . '</span></p>';
				}
				echo '</section>';
			}
			?>
			<p class="dipn-submit">
				<button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save changes', 'diary-pin-meeting-scheduler' ); ?></button>
				<a class="button button-link-delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dipn_reset&tab=' . $tab ), 'dipn_reset_' . $tab ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Reset every setting on this tab to the defaults?', 'diary-pin-meeting-scheduler' ) ); ?>');"><?php esc_html_e( 'Reset this tab', 'diary-pin-meeting-scheduler' ); ?></a>
			</p>
		</form>
		<?php
	}

	/** Tell the admin if their visitors probably all share one address (proxy or CDN). */
	private static function proxy_notice() {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$cdn = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) || isset( $_SERVER['HTTP_X_FORWARDED_FOR'] ) || isset( $_SERVER['HTTP_X_REAL_IP'] );
		// An internal address is handled automatically. A public address plus forwarding headers means a CDN in front.
		if ( 'none' === DIPN_Settings::get( 'ip_header' ) && $cdn && ! DIPN_REST::is_internal( $ip ) ) {
			echo '<div class="notice notice-warning inline"><p><strong>' . esc_html__( 'Your site looks like it is behind a CDN or proxy.', 'diary-pin-meeting-scheduler' ) . '</strong> ' . esc_html__( 'Choose it under "Where to read the visitor address from". Until then the booking limits may count every visitor as one person.', 'diary-pin-meeting-scheduler' ) . '</p></div>';
		}
	}

	/**
	 * Colours from the active theme (block theme palette, classic editor palette, theme colours), brand-like names first.
	 *
	 * @return array{label:string,colors:string[]}
	 */
	public static function palette() {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}
		$found = array();
		if ( function_exists( 'wp_get_global_settings' ) ) {
			$pal = wp_get_global_settings( array( 'color', 'palette' ) );
			foreach ( array( 'theme', 'custom', 'default' ) as $origin ) {
				if ( isset( $pal[ $origin ] ) && is_array( $pal[ $origin ] ) ) {
					foreach ( $pal[ $origin ] as $c ) {
						if ( isset( $c['color'] ) ) {
							$found[] = array( $c['color'], isset( $c['slug'] ) ? $c['slug'] : '', 'default' === $origin ? 1 : 0 );
						}
					}
				}
			}
		}
		$sup = get_theme_support( 'editor-color-palette' );
		if ( $sup && ! empty( $sup[0] ) && is_array( $sup[0] ) ) {
			foreach ( $sup[0] as $c ) {
				if ( isset( $c['color'] ) ) {
					$found[] = array( $c['color'], isset( $c['slug'] ) ? $c['slug'] : '', 0 );
				}
			}
		}
		foreach ( array( 'background_color', 'link_color', 'accent_color', 'primary_color' ) as $mod ) {
			$v = get_theme_mod( $mod );
			if ( $v ) {
				$found[] = array( '#' . ltrim( (string) $v, '#' ), $mod, 0 );
			}
		}
		// Brand-like colour names first, WordPress default palette last.
		usort(
			$found,
			function ( $a, $b ) {
				$score = function ( $x ) {
					return ( $x[2] ? 5 : 0 ) + ( preg_match( '/primary|accent|brand|main|highlight/i', $x[1] ) ? -3 : 0 );
				};
				return $score( $a ) - $score( $b );
			}
		);
		$colors = array();
		foreach ( $found as $f ) {
			$c = sanitize_hex_color( $f[0] );
			if ( $c && ! in_array( strtolower( $c ), $colors, true ) ) {
				$colors[] = strtolower( $c );
			}
		}
		$label = __( 'From your site', 'diary-pin-meeting-scheduler' );
		if ( ! $colors ) {
			$colors = array( '#3b5bfd', '#7c3aed', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#ec4899', '#111827' );
			$label  = __( 'Suggestions', 'diary-pin-meeting-scheduler' );
		}
		$cache = array( 'label' => $label, 'colors' => array_slice( $colors, 0, 14 ) );
		return $cache;
	}

	/** If the email logo is an SVG without a PNG copy, tell the admin script to make one. */
	private static function logo_job() {
		$id = DIPN_Email::logo_id();
		if ( $id && DIPN_Email::is_svg( $id ) && ! DIPN_Email::png_for( $id ) ) {
			return array( 'id' => $id, 'url' => wp_get_attachment_url( $id ) );
		}
		return null;
	}

	/** Receives the PNG copy of an SVG logo, drawn by the admin's own browser. */
	public static function logo_png() {
		check_ajax_referer( 'dipn_logo_png', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'forbidden', 403 );
		}
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! DIPN_Email::is_svg( $id ) || empty( $_FILES['png']['tmp_name'] ) || ! is_uploaded_file( $_FILES['png']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			wp_send_json_error( 'bad request', 400 );
		}
		$tmp  = $_FILES['png']['tmp_name']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$size = filesize( $tmp );
		$info = @getimagesize( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $size || $size > 2 * MB_IN_BYTES || ! $info || IMAGETYPE_PNG !== $info[2] ) {
			wp_send_json_error( 'not a PNG', 400 );
		}
		// Re-encode the image instead of storing the upload as it came: this removes anything hidden inside the file.
		$editor = wp_get_image_editor( $tmp );
		if ( is_wp_error( $editor ) ) {
			wp_send_json_error( 'cannot read image', 400 );
		}
		$dim = $editor->get_size();
		if ( $dim['width'] > 2400 || $dim['height'] > 1200 ) {
			$editor->resize( 2400, 1200, false );
		}
		$clean = wp_tempnam( 'dipn-logo' );
		$saved = $editor->save( $clean, 'image/png' );
		if ( is_wp_error( $saved ) || empty( $saved['path'] ) ) {
			wp_delete_file( $clean );
			wp_send_json_error( 'cannot save image', 500 );
		}
		$up = wp_upload_bits( 'diary-pin-logo-' . $id . '-' . time() . '.png', null, file_get_contents( $saved['path'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		wp_delete_file( $saved['path'] );
		wp_delete_file( $clean );
		if ( ! empty( $up['error'] ) ) {
			wp_send_json_error( 'save failed', 500 );
		}
		$all = get_option( DIPN_Email::PNG_OPTION, array() );
		$all = is_array( $all ) ? $all : array();
		if ( isset( $all[ $id ]['file'] ) ) {
			wp_delete_file( $all[ $id ]['file'] ); // Replace the old copy.
		}
		$all[ $id ] = array( 'url' => $up['url'], 'file' => $up['file'], 'src' => wp_get_attachment_url( $id ) );
		update_option( DIPN_Email::PNG_OPTION, $all, false );
		wp_send_json_success( array( 'url' => $up['url'] ) );
	}

	/** A sample booking used for previews and the test email. */
	public static function sample_booking() {
		$user = wp_get_current_user();
		$ts   = time() + DAY_IN_SECONDS;
		return (object) array(
			'id'        => 0,
			'token'     => 'PREVIEWPREVIEWPREVIEWPREVIEW',
			'start_ts'  => $ts,
			'end_ts'    => $ts + (int) DIPN_Settings::get( 'slot_length' ) * 60,
			'name'      => $user->display_name ? $user->display_name : 'Alex Example',
			'email'     => $user->user_email ? $user->user_email : 'alex@example.com',
			'phone'     => '+44 7700 900123',
			'company'   => 'Example Ltd',
			'message'   => __( 'We would like to talk about a new website.', 'diary-pin-meeting-scheduler' ),
			'custom1'   => '',
			'custom2'   => '',
			'attendees' => 'colleague@example.com',
			'guest_tz'  => DIPN_Settings::get( 'timezone' ),
			'status'    => 'confirmed',
			'calendar'  => 'main',
			'meeting_link' => '',
			'reminded_at'  => 0,
			'created'   => gmdate( 'Y-m-d H:i:s' ),
		);
	}

	private static function email_preview_card() {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=dipn_email_preview' ), 'dipn_email_preview' );
		?>
		<section class="dipn-card dipn-previewcard dipn-emailpv">
			<h2><?php esc_html_e( 'Preview your emails', 'diary-pin-meeting-scheduler' ); ?></h2>
			<p class="dipn-desc"><?php esc_html_e( 'This is exactly what your visitors and you will receive, using the settings you last saved.', 'diary-pin-meeting-scheduler' ); ?></p>
			<div class="dipn-pvtabs">
				<button type="button" class="button button-primary" data-kind="guest"><?php esc_html_e( 'Visitor confirmation', 'diary-pin-meeting-scheduler' ); ?></button>
				<button type="button" class="button" data-kind="admin"><?php esc_html_e( 'Your notification', 'diary-pin-meeting-scheduler' ); ?></button>
				<button type="button" class="button" data-kind="reminder"><?php esc_html_e( 'Reminder', 'diary-pin-meeting-scheduler' ); ?></button>
				<button type="button" class="button" data-kind="update"><?php esc_html_e( 'Meeting updated', 'diary-pin-meeting-scheduler' ); ?></button>
				<button type="button" class="button" data-kind="cancel"><?php esc_html_e( 'Cancellation', 'diary-pin-meeting-scheduler' ); ?></button>
			</div>
			<iframe class="dipn-emailframe" id="dipn-emailframe" data-src="<?php echo esc_url( $url ); ?>" title="<?php esc_attr_e( 'Email preview', 'diary-pin-meeting-scheduler' ); ?>" sandbox></iframe>
		</section>
		<?php
	}

	/** Output a sample email for the preview frame. */
	public static function email_preview_page() {
		self::guard( 'dipn_email_preview' );
		$kind = isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : 'guest';
		$kind = in_array( $kind, array( 'guest', 'admin', 'cancel', 'reminder', 'update' ), true ) ? $kind : 'guest';
		$m    = DIPN_Mailer::compose( $kind, self::sample_booking() );
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( "Content-Security-Policy: sandbox; default-src 'none'; img-src * data:; style-src 'unsafe-inline'" );
		if ( $m['html'] ) {
			echo $m['body']; // phpcs:ignore WordPress.Security.EscapeOutput -- built and escaped by DIPN_Email.
		} else {
			echo '<pre style="font:14px/1.6 monospace;white-space:pre-wrap;padding:20px">' . esc_html( $m['body'] ) . '</pre>';
		}
		exit;
	}

	private static function field( $key, $f ) {
		$val  = DIPN_Settings::get( $key );
		$name = 'dipn[' . $key . ']';
		$id   = 'dipn-' . $key;
		$type = $f['type'];
		$lock = ! empty( $f['locked'] );
		echo '<div class="dipn-row dipn-row--' . esc_attr( $type ) . '"><div class="dipn-lab"><label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . '</label>';
		if ( ! empty( $f['help'] ) ) {
			echo '<p class="description">' . esc_html( $f['help'] ) . '</p>';
		}
		echo '</div><div class="dipn-ctl">';
		switch ( $type ) {
			case 'toggle':
				echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0"><label class="dipn-switch"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( (int) $val, 1, false ) . ( $lock ? ' disabled' : '' ) . '><span></span></label>';
				if ( $lock ) {
					echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="1">';
					echo '<span class="description"> ' . esc_html__( 'Always on', 'diary-pin-meeting-scheduler' ) . '</span>';
				}
				break;
			case 'textarea':
				echo '<textarea class="large-text" rows="' . (int) ( isset( $f['rows'] ) ? $f['rows'] : 6 ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $val ) . '</textarea>';
				break;
			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $f['options'] as $ov => $ol ) {
					echo '<option value="' . esc_attr( $ov ) . '" ' . selected( (string) $val, (string) $ov, false ) . '>' . esc_html( $ol ) . '</option>';
				}
				echo '</select>';
				break;
			case 'timezone':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( timezone_identifiers_list() as $z ) {
					echo '<option value="' . esc_attr( $z ) . '" ' . selected( $val, $z, false ) . '>' . esc_html( str_replace( '_', ' ', $z ) ) . '</option>';
				}
				echo '</select>';
				break;
			case 'color':
				echo '<input type="text" class="dipn-color" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" data-default-color="' . esc_attr( $f['default'] ) . '">';
				$pal = self::palette();
				// Swatches for the accent, its text and the glass tint. The accent only offers colours that stay readable with white text on top.
				if ( 'overlay_color' === $key ) {
					$pal['colors'] = array();
				} elseif ( 'accent' === $key ) {
					$pal['colors'] = array_values(
						array_filter(
							$pal['colors'],
							function ( $c ) {
								$c = ltrim( $c, '#' );
								$l = array_map(
									function ( $v ) {
										$v = hexdec( $v ) / 255;
										return $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
									},
									str_split( strlen( $c ) === 3 ? $c[0] . $c[0] . $c[1] . $c[1] . $c[2] . $c[2] : $c, 2 )
								);
								return 1.05 / ( 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2] + 0.05 ) >= 3.0;
							}
						)
					);
				}
				if ( $pal['colors'] ) {
					echo '<div class="dipn-swatches" data-for="' . esc_attr( $id ) . '"><span class="dipn-swatches-l">' . esc_html( $pal['label'] ) . '</span>';
					foreach ( $pal['colors'] as $c ) {
						echo '<button type="button" class="dipn-swatch" style="background:' . esc_attr( $c ) . '" data-color="' . esc_attr( $c ) . '" title="' . esc_attr( $c ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: colour code. */ __( 'Use %s', 'diary-pin-meeting-scheduler' ), $c ) ) . '"></button>';
					}
					echo '</div>';
				}
				break;
			case 'range':
				echo '<input type="range" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" min="' . (int) $f['min'] . '" max="' . (int) $f['max'] . '" value="' . (int) $val . '" data-key="' . esc_attr( $key ) . '"><output>' . (int) $val . '</output>';
				break;
			case 'number':
				echo '<input type="number" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" min="' . (int) $f['min'] . '" max="' . (int) $f['max'] . '" value="' . (int) $val . '">';
				break;
			case 'time':
				echo '<input type="time" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
				break;
			case 'media':
				$img = $val ? wp_get_attachment_image_url( (int) $val, 'email_logo' === $key ? 'medium' : 'thumbnail' ) : '';
				echo '<div class="dipn-media' . ( 'email_logo' === $key ? ' dipn-media--logo' : '' ) . '"><input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . (int) $val . '"><div class="dipn-thumb">' . ( $img ? '<img src="' . esc_url( $img ) . '" alt="">' : '' ) . '</div><button type="button" class="button dipn-pick-media">' . esc_html__( 'Choose picture', 'diary-pin-meeting-scheduler' ) . '</button> <button type="button" class="button-link dipn-clear-media"' . ( $val ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'diary-pin-meeting-scheduler' ) . '</button></div>';
				if ( 'email_logo' === $key ) {
					echo '<p class="dipn-logostatus description" id="dipn-logostatus" role="status"></p>';
				}
				break;
			default: // text, url, email, emails.
				$t = 'url' === $type ? 'url' : ( 'email' === $type ? 'email' : 'text' );
				echo '<input type="' . esc_attr( $t ) . '" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
		}
		echo '</div></div>';
	}

	/**
	 * The weekly hours grid. $prefix is the form field prefix and $cal the calendar whose values are shown.
	 */
	private static function days_table( $fields = array(), $prefix = 'dipn', $cal = 'main' ) {
		$switch = function ( $name, $on, $label ) {
			return '<input type="hidden" name="' . esc_attr( $name ) . '" value="0"><label class="dipn-switch"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( (int) $on, 1, false ) . ' aria-label="' . esc_attr( $label ) . '"><span></span></label>';
		};
		$val = function ( $key ) use ( $cal ) {
			return DIPN_Calendars::value( $cal, $key );
		};
		echo '<div class="dipn-hours" role="table">';
		echo '<div class="dipn-hours-head" role="row"><span>' . esc_html__( 'Day', 'diary-pin-meeting-scheduler' ) . '</span><span>' . esc_html__( 'Open', 'diary-pin-meeting-scheduler' ) . '</span><span>' . esc_html__( 'Morning', 'diary-pin-meeting-scheduler' ) . '</span><span>' . esc_html__( 'Afternoon', 'diary-pin-meeting-scheduler' ) . '</span></div>';
		foreach ( DIPN_Settings::days() as $d => $label ) {
			$on = (int) $val( "av_{$d}_on" );
			echo '<div class="dipn-hours-row' . ( $on ? '' : ' is-off' ) . '" role="row">';
			echo '<strong class="dipn-hours-day">' . esc_html( $label ) . '</strong>';
			echo '<div class="dipn-hours-open">' . $switch( $prefix . "[av_{$d}_on]", $on, $label ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			foreach ( array( 1 => array( 's1', 'e1', __( 'Morning', 'diary-pin-meeting-scheduler' ) ), 2 => array( 's2', 'e2', __( 'Afternoon', 'diary-pin-meeting-scheduler' ) ) ) as $n => $w ) {
				$w_on = (int) $val( "av_{$d}_o{$n}" );
				echo '<div class="dipn-win' . ( $w_on ? '' : ' is-off' ) . '">';
				echo $switch( $prefix . "[av_{$d}_o{$n}]", $w_on, $label . ' ' . $w[2] ); // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<input type="time" name="' . esc_attr( $prefix ) . '[av_' . esc_attr( $d ) . '_' . esc_attr( $w[0] ) . ']" value="' . esc_attr( $val( "av_{$d}_{$w[0]}" ) ) . '" aria-label="' . esc_attr( $label . ' ' . $w[2] . ' ' . __( 'from', 'diary-pin-meeting-scheduler' ) ) . '">';
				echo '<span class="dipn-to">' . esc_html__( 'to', 'diary-pin-meeting-scheduler' ) . '</span>';
				echo '<input type="time" name="' . esc_attr( $prefix ) . '[av_' . esc_attr( $d ) . '_' . esc_attr( $w[1] ) . ']" value="' . esc_attr( $val( "av_{$d}_{$w[1]}" ) ) . '" aria-label="' . esc_attr( $label . ' ' . $w[2] . ' ' . __( 'to', 'diary-pin-meeting-scheduler' ) ) . '">';
				echo '</div>';
			}
			echo '</div>';
		}
		echo '</div>';
	}

	private static function preset_picker( $f ) {
		$cur = DIPN_Settings::get( 'd_preset' );
		echo '<div class="dipn-presets" role="radiogroup">';
		foreach ( DIPN_Settings::presets() as $k => $p ) {
			echo '<label class="dipn-preset' . ( $k === $cur ? ' is-on' : '' ) . '" data-preset="' . esc_attr( $k ) . '"><input type="radio" name="dipn[d_preset]" value="' . esc_attr( $k ) . '" ' . checked( $cur, $k, false ) . '><span class="dipn-sw"><i></i></span><b>' . esc_html( $p['label'] ) . '</b></label>';
		}
		echo '</div>';
	}

	private static function design_preview() {
		/* translators: %s: contrast ratio number, for example 3.2 */
		$contrast_text = __( 'Heads up: text could be hard to read over some page backgrounds (worst case contrast %s:1, aim for 4.5:1). Make the tint stronger, or test over your busiest page.', 'diary-pin-meeting-scheduler' );
		/* translators: %s: contrast ratio number, for example 3.2 */
		$contrast_btn = __( 'Heads up: the button text is hard to read on the accent colour (contrast %s:1, aim for 4.5:1).', 'diary-pin-meeting-scheduler' );
		?>
		<section class="dipn-card dipn-previewcard">
			<h2><?php esc_html_e( 'Live preview', 'diary-pin-meeting-scheduler' ); ?></h2>
			<p class="dipn-desc"><?php esc_html_e( 'Changes show here straight away. Use "Preview booking window" at the top to try the real thing.', 'diary-pin-meeting-scheduler' ); ?></p>
			<div id="dipn-contrast" class="dipn-contrast" role="status" aria-live="polite" hidden data-text="<?php echo esc_attr( $contrast_text ); ?>" data-button="<?php echo esc_attr( $contrast_btn ); ?>"></div>
			<div class="dipn-pv" id="dipn-pv">
				<div class="dipn-pv-bg"></div>
				<div class="dipn-dialog dipn-pv-card">
					<div class="dipn-grid">
						<div class="dipn-left">
							<div class="dipn-avatar">A</div>
							<div class="dipn-meta"><span>30 min</span><span><?php echo esc_html( DIPN_Settings::get( 'meeting_type' ) ); ?></span></div>
							<h3 class="dipn-h"><?php esc_html_e( 'Choose a time', 'diary-pin-meeting-scheduler' ); ?></h3>
							<div class="dipn-copy"><p><?php esc_html_e( 'A short, friendly introduction call.', 'diary-pin-meeting-scheduler' ); ?></p></div>
						</div>
						<div class="dipn-right">
							<div class="dipn-days" style="grid-template-columns:repeat(7,1fr)">
								<?php
								for ( $i = 1; $i <= 14; $i++ ) {
									$cls = 'dipn-day' . ( 5 < $i && 11 > $i ? ' is-avail' : '' ) . ( 8 === $i ? ' is-sel' : '' );
									echo '<span class="' . esc_attr( $cls ) . '" style="display:grid;place-items:center">' . (int) $i . '</span>';
								}
								?>
							</div>
							<div class="dipn-btn" style="margin-top:16px"><?php esc_html_e( 'Next', 'diary-pin-meeting-scheduler' ); ?></div>
						</div>
					</div>
				</div>
			</div>
		</section>
		<?php
	}

	/* --------------------------------- Help -------------------------------- */

	private static function tab_help() {
		?>
		<?php
		global $wp_version;
		$info    = sprintf( "\n\n---\nDiary Pin %s\nWordPress %s\nPHP %s\nSite: %s\nTheme: %s", DIPN_VERSION, $wp_version, PHP_VERSION, home_url(), wp_get_theme()->get( 'Name' ) );
		$mailto  = 'mailto:hello@contentscape.co.uk?subject=' . rawurlencode( 'Diary Pin ' . DIPN_VERSION . ': ' ) . '&body=' . rawurlencode( __( 'Hello! I would like to...', 'diary-pin-meeting-scheduler' ) . $info );
		?>
		<section class="dipn-card dipn-support">
			<h2><?php esc_html_e( 'Questions, bugs or ideas?', 'diary-pin-meeting-scheduler' ); ?></h2>
			<p><?php esc_html_e( 'Found a bug, need a hand, or want a feature added? We would love to hear from you.', 'diary-pin-meeting-scheduler' ); ?></p>
			<p><a class="button button-primary" href="<?php echo esc_url( $mailto, array( 'mailto' ) ); ?>">hello@contentscape.co.uk</a></p>
			<p class="description"><?php esc_html_e( 'The button opens your email program with your Diary Pin, WordPress and PHP versions filled in, which helps us answer faster. For bugs, tell us what you did and what you expected to happen.', 'diary-pin-meeting-scheduler' ); ?></p>
		</section>
		<section class="dipn-card">
			<h2><?php esc_html_e( 'Show the booking window', 'diary-pin-meeting-scheduler' ); ?></h2>
			<div class="dipn-help">
				<p><strong><?php esc_html_e( '1. Shortcode', 'diary-pin-meeting-scheduler' ); ?></strong> <?php esc_html_e( 'Paste this into any page, post or widget to show a button:', 'diary-pin-meeting-scheduler' ); ?></p>
				<p><code>[diary_pin]</code></p>
				<p><?php esc_html_e( 'With your own text and style:', 'diary-pin-meeting-scheduler' ); ?></p>
				<p><code>[diary_pin label="Talk to us" style="outline"]</code></p>
				<p><?php esc_html_e( 'For a particular person, service or team, add its name. You will find the exact shortcode to copy on the Calendars & teams tab:', 'diary-pin-meeting-scheduler' ); ?></p>
				<p><code>[diary_pin for="marketing"]</code></p>
				<p><strong><?php esc_html_e( '2. Any link or button', 'diary-pin-meeting-scheduler' ); ?></strong> <?php esc_html_e( 'Point it to', 'diary-pin-meeting-scheduler' ); ?> <code>#<?php echo esc_html( ltrim( DIPN_Settings::get( 'url_hash' ), '#' ) ); ?></code> <?php esc_html_e( 'or', 'diary-pin-meeting-scheduler' ); ?> <code>#book-a-meeting</code>, <?php esc_html_e( 'or add the calendar or team name:', 'diary-pin-meeting-scheduler' ); ?> <code>#<?php echo esc_html( ltrim( DIPN_Settings::get( 'url_hash' ), '#' ) ); ?>-marketing</code>. <?php esc_html_e( 'This works in menus and in any page builder.', 'diary-pin-meeting-scheduler' ); ?></p>
				<p><strong><?php esc_html_e( '3. A CSS class', 'diary-pin-meeting-scheduler' ); ?></strong> <?php esc_html_e( 'Add the class', 'diary-pin-meeting-scheduler' ); ?> <code>dipn-open</code> <?php esc_html_e( 'to any element.', 'diary-pin-meeting-scheduler' ); ?></p>
				<p><strong><?php esc_html_e( '4. A developer call', 'diary-pin-meeting-scheduler' ); ?></strong> <code>window.DiaryPin.open()</code></p>
			</div>
		</section>
		<section class="dipn-card">
			<h2><?php esc_html_e( 'Good to know', 'diary-pin-meeting-scheduler' ); ?></h2>
			<div class="dipn-help">
				<ul>
					<li><?php esc_html_e( 'The visitor and you both get an email the moment a meeting is booked, with a calendar file attached.', 'diary-pin-meeting-scheduler' ); ?></li>
					<li><?php esc_html_e( 'The same meeting link (for example a permanent Google Meet or Zoom room) is sent to everyone. Set it on the Content tab.', 'diary-pin-meeting-scheduler' ); ?></li>
					<li><?php esc_html_e( 'Visitors see times in their own time zone. Your opening hours are in the time zone you choose on the Availability tab.', 'diary-pin-meeting-scheduler' ); ?></li>
					<li><?php esc_html_e( 'Emails are sent by WordPress. For reliable delivery use an SMTP plugin and a From address on your own domain.', 'diary-pin-meeting-scheduler' ); ?></li>
					<li><?php esc_html_e( 'If you use a caching plugin, no special setup is needed. Times are loaded live and are never cached.', 'diary-pin-meeting-scheduler' ); ?></li>
				</ul>
			</div>
		</section>
		<?php
	}

	/* ------------------------------- Handlers ------------------------------ */


	private static function guard( $nonce ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'diary-pin-meeting-scheduler' ), 403 );
		}
		check_admin_referer( $nonce );
	}

	public static function save() {
		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '';
		self::guard( 'dipn_save_' . $tab );
		$input = isset( $_POST['dipn'] ) ? (array) $_POST['dipn'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- unslashed and sanitised field by field in DIPN_Settings::sanitize().
		$clean = DIPN_Settings::sanitize( $input );
		$saved = get_option( DIPN_Settings::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		foreach ( DIPN_Settings::schema() as $k => $f ) {
			if ( $f['tab'] !== $tab ) {
				continue;
			}
			// Keep only what differs from the default, so untouched text stays translatable and picks up improvements.
			if ( (string) $clean[ $k ] === (string) $f['default'] ) {
				unset( $saved[ $k ] );
			} else {
				$saved[ $k ] = $clean[ $k ];
			}
		}
		update_option( DIPN_Settings::OPTION, $saved );
		DIPN_Settings::flush();
		DIPN_Bookings::bump();
		wp_safe_redirect( self::url( $tab, array( 'dipn_msg' => 'saved' ) ) );
		exit;
	}

	public static function reset() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		self::guard( 'dipn_reset_' . $tab );
		$saved = get_option( DIPN_Settings::OPTION, array() );
		foreach ( DIPN_Settings::schema() as $k => $f ) {
			if ( $f['tab'] === $tab ) {
				unset( $saved[ $k ] );
			}
		}
		update_option( DIPN_Settings::OPTION, $saved );
		DIPN_Settings::flush();
		wp_safe_redirect( self::url( $tab, array( 'dipn_msg' => 'reset' ) ) );
		exit;
	}

	public static function booking_action() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		self::guard( 'dipn_booking_' . $id );
		$do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$b  = DIPN_Bookings::get( $id );
		if ( $b && 'cancel' === $do ) {
			DIPN_Bookings::cancel( $id );
			DIPN_Mailer::send_cancellation( $b, false );
			$msg = 'cancelled';
		} elseif ( $b && 'delete' === $do ) {
			DIPN_Bookings::delete( $id );
			$msg = 'deleted';
		} else {
			$msg = '';
		}
		wp_safe_redirect( self::url( 'bookings', $msg ? array( 'dipn_msg' => $msg ) : array() ) );
		exit;
	}

	public static function cal_save() {
		self::guard( 'dipn_cal_save' );
		$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : 'new';
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		if ( '' === $name ) {
			wp_safe_redirect( self::url( 'calendars', array( 'edit' => $slug, 'dipn_msg' => 'needname' ) ) );
			exit;
		}
		$in   = isset( $_POST['dipn_cal'] ) ? (array) $_POST['dipn_cal'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- unslashed and sanitised key by key in DIPN_Settings::sanitize().
		$in_u = wp_unslash( $in );
		$clean = DIPN_Settings::sanitize( $in );
		$cals  = DIPN_Calendars::calendars();
		$rec   = ( 'new' !== $slug && isset( $cals[ $slug ] ) ) ? $cals[ $slug ] : array();
		$rec['name'] = $name;
		$texts = array( 'blocked_dates', 'meeting_type', 's1_heading', 's1_body' );
		foreach ( DIPN_Calendars::own_keys() as $k ) {
			if ( ! array_key_exists( $k, $in_u ) ) {
				continue;
			}
			if ( in_array( $k, $texts, true ) ) {
				// Optional texts: only keep what is filled in and differs from the main settings.
				if ( '' === $clean[ $k ] || (string) $clean[ $k ] === (string) DIPN_Settings::get( $k ) ) {
					unset( $rec[ $k ] );
				} else {
					$rec[ $k ] = $clean[ $k ];
				}
			} else {
				$rec[ $k ] = $clean[ $k ];
			}
		}
		if ( 'new' === $slug || ! isset( $cals[ $slug ] ) ) {
			$slug = DIPN_Calendars::unique_slug( $name );
		}
		$cals[ $slug ] = $rec;
		DIPN_Calendars::save_calendars( $cals );
		DIPN_Bookings::bump();
		wp_safe_redirect( self::url( 'calendars', array( 'dipn_msg' => 'calsaved' ) ) );
		exit;
	}

	public static function cal_copy() {
		$slug = isset( $_GET['slug'] ) ? sanitize_key( wp_unslash( $_GET['slug'] ) ) : '';
		self::guard( 'dipn_cal_copy_' . $slug );
		$cals = DIPN_Calendars::calendars();
		if ( isset( $cals[ $slug ] ) ) {
			$new                    = $cals[ $slug ];
			/* translators: %s: calendar name. */
			$new['name']            = sprintf( __( 'Copy of %s', 'diary-pin-meeting-scheduler' ), $cals[ $slug ]['name'] );
			$cals[ DIPN_Calendars::unique_slug( $new['name'] ) ] = $new;
			DIPN_Calendars::save_calendars( $cals );
		}
		wp_safe_redirect( self::url( 'calendars', array( 'dipn_msg' => 'calsaved' ) ) );
		exit;
	}

	public static function cal_delete() {
		$slug = isset( $_GET['slug'] ) ? sanitize_key( wp_unslash( $_GET['slug'] ) ) : '';
		self::guard( 'dipn_cal_delete_' . $slug );
		$cals = DIPN_Calendars::calendars();
		unset( $cals[ $slug ] );
		DIPN_Calendars::save_calendars( $cals );
		// Take the calendar out of every team; a team left empty goes too.
		$teams = DIPN_Calendars::teams();
		foreach ( $teams as $ts => $tm ) {
			$teams[ $ts ]['members'] = array_values( array_diff( (array) $tm['members'], array( $slug ) ) );
			if ( ! $teams[ $ts ]['members'] ) {
				unset( $teams[ $ts ] );
			}
		}
		DIPN_Calendars::save_teams( $teams );
		wp_safe_redirect( self::url( 'calendars', array( 'dipn_msg' => 'caldel' ) ) );
		exit;
	}

	public static function team_save() {
		self::guard( 'dipn_team_save' );
		$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : 'new';
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		if ( '' === $name ) {
			wp_safe_redirect( self::url( 'calendars', array( 'team' => $slug, 'dipn_msg' => 'needname' ) ) );
			exit;
		}
		$cals    = DIPN_Calendars::calendars();
		$members = array();
		foreach ( isset( $_POST['members'] ) ? (array) wp_unslash( $_POST['members'] ) : array() as $m ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$m = sanitize_key( $m );
			if ( ( 'main' === $m || isset( $cals[ $m ] ) ) && ! in_array( $m, $members, true ) ) {
				$members[] = $m;
			}
		}
		if ( ! $members ) {
			wp_safe_redirect( self::url( 'calendars', array( 'team' => $slug, 'dipn_msg' => 'needmem' ) ) );
			exit;
		}
		$teams = DIPN_Calendars::teams();
		$rec   = array(
			'name'         => $name,
			'members'      => $members,
			'host_avatar'  => isset( $_POST['host_avatar'] ) ? absint( $_POST['host_avatar'] ) : 0,
			's1_heading'   => isset( $_POST['s1_heading'] ) ? sanitize_text_field( wp_unslash( $_POST['s1_heading'] ) ) : '',
			's1_body'      => isset( $_POST['s1_body'] ) ? sanitize_textarea_field( wp_unslash( $_POST['s1_body'] ) ) : '',
			'meeting_type' => isset( $_POST['meeting_type'] ) ? sanitize_text_field( wp_unslash( $_POST['meeting_type'] ) ) : '',
		);
		if ( 'new' === $slug || ! isset( $teams[ $slug ] ) ) {
			$slug = DIPN_Calendars::unique_slug( $name );
		}
		$teams[ $slug ] = $rec;
		DIPN_Calendars::save_teams( $teams );
		wp_safe_redirect( self::url( 'calendars', array( 'dipn_msg' => 'teamsaved' ) ) );
		exit;
	}

	public static function team_delete() {
		$slug = isset( $_GET['slug'] ) ? sanitize_key( wp_unslash( $_GET['slug'] ) ) : '';
		self::guard( 'dipn_team_delete_' . $slug );
		$teams = DIPN_Calendars::teams();
		unset( $teams[ $slug ] );
		DIPN_Calendars::save_teams( $teams );
		wp_safe_redirect( self::url( 'calendars', array( 'dipn_msg' => 'teamdel' ) ) );
		exit;
	}

	public static function resend() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		self::guard( 'dipn_resend_' . $id );
		$b  = DIPN_Bookings::get( $id );
		$ok = $b ? DIPN_Mailer::send_confirmation( $b ) : false;
		wp_safe_redirect( self::url( 'bookings', array( 'dipn_msg' => $ok ? 'resent' : 'resentbad' ) ) );
		exit;
	}

	public static function clear_log() {
		self::guard( 'dipn_clearlog' );
		DIPN_Mailer::clear_log();
		wp_safe_redirect( self::url( 'bookings', array( 'dipn_msg' => 'logclear' ) ) );
		exit;
	}

	public static function test_email() {
		self::guard( 'dipn_test' );
		$b = self::sample_booking();
		DIPN_Mailer::send_confirmation( $b );
		wp_safe_redirect( self::url( 'emails', array( 'dipn_msg' => 'tested' ) ) );
		exit;
	}

	public static function export() {
		self::guard( 'dipn_export' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="diary-pin-bookings-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fputcsv( $out, array( 'ID', 'Status', 'Date', 'Time', 'Time zone', 'Name', 'Email', 'Phone', 'Company', 'Message', 'Extra 1', 'Extra 2', 'Colleagues', 'Visitor time zone', 'Booked at (UTC)', 'Calendar' ) );
		$tz = DIPN_Availability::tz();
		foreach ( DIPN_Bookings::all( 'all' ) as $b ) {
			$row = array(
				$b->id,
				$b->status,
				wp_date( 'Y-m-d', (int) $b->start_ts, $tz ),
				wp_date( 'H:i', (int) $b->start_ts, $tz ),
				$tz->getName(),
				$b->name,
				$b->email,
				$b->phone,
				$b->company,
				$b->message,
				$b->custom1,
				$b->custom2,
				$b->attendees,
				$b->guest_tz,
				$b->created,
				DIPN_Calendars::name( $b->calendar ),
			);
			// Stop spreadsheet formula injection.
			foreach ( $row as $i => $v ) {
				if ( is_string( $v ) && preg_match( '/^[=+\-@\t\r]/', $v ) ) {
					$row[ $i ] = "'" . $v;
				}
			}
			fputcsv( $out, $row );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
