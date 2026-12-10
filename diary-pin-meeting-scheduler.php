<?php
/**
 * Plugin Name:       Diary Pin – Meeting Scheduler
 * Description:       A polished "Book a meeting" window: visitors pick a day and time, enter their details and get a confirmation. Every text, field, opening hour, email and the glass design can be edited in the admin. Built by Contentscape.
 * Version:           1.7.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Contentscape
 * Author URI:        https://contentscape.co.uk
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       diary-pin-meeting-scheduler
 * Domain Path:       /languages
 *
 * @package DiaryPin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DIPN_VERSION', '1.7.1' );
define( 'DIPN_FILE', __FILE__ );
define( 'DIPN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DIPN_URL', plugin_dir_url( __FILE__ ) );

require_once DIPN_DIR . 'includes/class-dipn-settings.php';
require_once DIPN_DIR . 'includes/class-dipn-migrate.php';
require_once DIPN_DIR . 'includes/class-dipn-calendars.php';
require_once DIPN_DIR . 'includes/class-dipn-availability.php';
require_once DIPN_DIR . 'includes/class-dipn-bookings.php';
require_once DIPN_DIR . 'includes/class-dipn-email.php';
require_once DIPN_DIR . 'includes/class-dipn-mailer.php';
require_once DIPN_DIR . 'includes/class-dipn-reminders.php';
require_once DIPN_DIR . 'includes/class-dipn-rest.php';
require_once DIPN_DIR . 'includes/class-dipn-frontend.php';
require_once DIPN_DIR . 'includes/class-dipn-admin.php';
require_once DIPN_DIR . 'includes/class-dipn-privacy.php';

register_activation_hook(
	__FILE__,
	function () {
		DIPN_Migrate::run();
		DIPN_Bookings::install();
	}
);
register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( 'dipn_daily' );
		wp_clear_scheduled_hook( 'dipn_reminders' );
	}
);

add_filter(
	'cron_schedules',
	function ( $s ) {
		$s['dipn_5min'] = array( 'interval' => 300, 'display' => 'Every 5 minutes' );
		return $s;
	}
);

add_action(
	'plugins_loaded',
	function () {
		// Move data saved by earlier versions (earlier plugin names) to the new names, once.
		DIPN_Migrate::run();
		// Create or upgrade the bookings table when the plugin is updated.
		DIPN_Bookings::maybe_upgrade();
		DIPN_REST::init();
		DIPN_Frontend::init();
		DIPN_Privacy::init();
		if ( is_admin() ) {
			DIPN_Admin::init();
		}
		// Daily housekeeping: remove old bookings if a retention period is set.
		add_action(
			'dipn_daily',
			function () {
				DIPN_Bookings::purge( (int) DIPN_Settings::get( 'retention_days' ) );
				// Trim old entries from the email problem log (it holds visitor addresses).
				$log = get_option( 'dipn_mail_log', array() );
				if ( is_array( $log ) && $log ) {
					update_option( 'dipn_mail_log', array_values( array_filter( $log, function ( $e ) {
						return isset( $e['t'] ) && $e['t'] > time() - 30 * DAY_IN_SECONDS;
					} ) ), false );
				}
			}
		);
		add_action( 'dipn_reminders', array( 'DIPN_Reminders', 'run' ) );
		if ( ! wp_next_scheduled( 'dipn_reminders' ) ) {
			wp_schedule_event( time() + 60, 'dipn_5min', 'dipn_reminders' );
		}
		if ( ! wp_next_scheduled( 'dipn_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'dipn_daily' );
		}
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=diary-pin' ) ) . '">' . esc_html__( 'Settings', 'diary-pin-meeting-scheduler' ) . '</a>' );
		return $links;
	}
);

add_filter(
	'plugin_row_meta',
	function ( $links, $file ) {
		if ( plugin_basename( __FILE__ ) === $file ) {
			$links[] = '<a href="mailto:hello@contentscape.co.uk">' . esc_html__( 'Support', 'diary-pin-meeting-scheduler' ) . '</a>';
		}
		return $links;
	},
	10,
	2
);
