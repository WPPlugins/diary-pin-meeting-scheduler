<?php
/**
 * One-time move of data saved by earlier versions (released under earlier names)
 * to the names used by Diary Pin, so settings and bookings are kept on update.
 *
 * @package DiaryPin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DIPN_Migrate {

	const DONE = 'dipn_migrated';

	/** Old option name => new option name. */
	private static function options() {
		return array(
			'slotwise_settings'  => 'dipn_settings',
			'slotwise_calendars' => 'dipn_calendars',
			'slotwise_teams'     => 'dipn_teams',
			'slw_db_version'     => 'dipn_db_version',
			'slw_mail_log'       => 'dipn_mail_log',
			'slw_logo_png'       => 'dipn_logo_png',
			'slw_ver'            => 'dipn_ver',
		);
	}

	public static function run() {
		if ( get_option( self::DONE ) ) {
			return;
		}
		global $wpdb;

		foreach ( self::options() as $old => $new ) {
			$value = get_option( $old, null );
			if ( null === $value ) {
				continue;
			}
			if ( false === get_option( $new, false ) ) {
				add_option( $new, $value, '', in_array( $new, array( 'dipn_settings' ), true ) ? 'yes' : 'no' );
			}
			delete_option( $old );
		}

		// Bookings table.
		$old_table = $wpdb->prefix . 'slw_bookings';
		$new_table = DIPN_Bookings::table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$has_old = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $old_table ) ) );
		$has_new = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $new_table ) ) );
		if ( $has_old && ! $has_new ) {
			$wpdb->query( $wpdb->prepare( 'RENAME TABLE %i TO %i', $old_table, $new_table ) );
		}
		// phpcs:enable

		// Old scheduled jobs.
		wp_clear_scheduled_hook( 'slw_daily' );
		wp_clear_scheduled_hook( 'slw_reminders' );

		update_option( self::DONE, '1', false );
	}
}
