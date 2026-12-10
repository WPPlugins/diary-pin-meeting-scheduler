<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Data is only removed if "Delete all data when the plugin is deleted" is switched on.
 *
 * @package DiaryPin
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove this plugin's data from the current site.
 */
function dipn_uninstall_site() {
	global $wpdb;
	$settings = get_option( 'dipn_settings', array() );
	wp_clear_scheduled_hook( 'dipn_daily' );
	wp_clear_scheduled_hook( 'dipn_reminders' );
	wp_clear_scheduled_hook( 'slw_daily' );
	wp_clear_scheduled_hook( 'slw_reminders' );
	if ( is_array( $settings ) && ! empty( $settings['delete_data'] ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}dipn_bookings" );
		delete_option( 'dipn_settings' );
		delete_option( 'dipn_db_version' );
		delete_option( 'dipn_mail_log' );
		delete_option( 'dipn_calendars' );
		delete_option( 'dipn_teams' );
	}
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $dipn_blog_id ) {
		switch_to_blog( $dipn_blog_id );
		dipn_uninstall_site();
		restore_current_blog();
	}
} else {
	dipn_uninstall_site();
}
