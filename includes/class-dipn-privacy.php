<?php
/**
 * Privacy: policy text, personal data export and erase (GDPR tools).
 *
 * @package DiaryPin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the plugin's own bookings table; personal-data export/erase must read and write it live.
class DIPN_Privacy {

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'policy_text' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
	}

	public static function policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			'Diary Pin',
			wp_kses_post(
				'<h2>' . __( 'Meeting bookings', 'diary-pin-meeting-scheduler' ) . '</h2><p>' .
				__( 'When you book a meeting we collect the details you enter (such as your name, email address and any message), the time you chose and your time zone. We use them to arrange the meeting and email you a confirmation. Bookings are stored on this website and are not shared with anyone else.', 'diary-pin-meeting-scheduler' ) . '</p>'
			)
		);
	}

	public static function register_exporter( $exporters ) {
		$exporters['diary-pin-meeting-scheduler'] = array(
			'exporter_friendly_name' => __( 'Diary Pin bookings', 'diary-pin-meeting-scheduler' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	public static function register_eraser( $erasers ) {
		$erasers['diary-pin-meeting-scheduler'] = array(
			'eraser_friendly_name' => __( 'Diary Pin bookings', 'diary-pin-meeting-scheduler' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	public static function export( $email ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE email = %s OR attendees LIKE %s', DIPN_Bookings::table(), $email, '%' . $wpdb->esc_like( $email ) . '%' ) );
		$data = array();
		foreach ( (array) $rows as $b ) {
			$data[] = array(
				'group_id'    => 'diary-pin-meeting-scheduler',
				'group_label' => __( 'Meeting bookings', 'diary-pin-meeting-scheduler' ),
				'item_id'     => 'diary-pin-' . $b->id,
				'data'        => array(
					array( 'name' => __( 'When', 'diary-pin-meeting-scheduler' ), 'value' => wp_date( 'Y-m-d H:i', (int) $b->start_ts, DIPN_Availability::tz() ) ),
					array( 'name' => __( 'Name', 'diary-pin-meeting-scheduler' ), 'value' => $b->name ),
					array( 'name' => __( 'Email', 'diary-pin-meeting-scheduler' ), 'value' => $b->email ),
					array( 'name' => __( 'Phone', 'diary-pin-meeting-scheduler' ), 'value' => $b->phone ),
					array( 'name' => __( 'Company', 'diary-pin-meeting-scheduler' ), 'value' => $b->company ),
					array( 'name' => __( 'Message', 'diary-pin-meeting-scheduler' ), 'value' => $b->message ),
					array( 'name' => __( 'Status', 'diary-pin-meeting-scheduler' ), 'value' => $b->status ),
				),
			);
		}
		return array( 'data' => $data, 'done' => true );
	}

	public static function erase( $email ) {
		global $wpdb;
		$table = DIPN_Bookings::table();
		$n     = (int) $wpdb->delete( $table, array( 'email' => $email ) );
		// The person may also appear as a colleague on other people's bookings: remove just their address.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, attendees FROM %i WHERE attendees LIKE %s', $table, '%' . $wpdb->esc_like( $email ) . '%' ) );
		foreach ( (array) $rows as $r ) {
			$keep = array_filter(
				array_map( 'trim', explode( ',', (string) $r->attendees ) ),
				function ( $a ) use ( $email ) {
					return '' !== $a && 0 !== strcasecmp( $a, $email );
				}
			);
			$wpdb->update( $table, array( 'attendees' => implode( ', ', $keep ) ), array( 'id' => (int) $r->id ) );
			$n++;
		}
		return array(
			'items_removed'  => $n > 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}
}
