<?php
/**
 * Removes the plugin's settings when it is deleted.
 *
 * Order data is left alone: it belongs to the store. Only the plugin's own
 * options are removed, on every site of a network.
 *
 * @package Rewuu_Feedback_Forms
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Deletes the plugin's options for the current site.
 *
 * @return void
 */
function rewuu_wc_uninstall_site() {
	$options = array(
		'rewuu_delivery_url',
		'rewuu_signing_secret',
		'rewuu_api_key',
		'rewuu_statuses',
		'rewuu_send_created',
		'rewuu_send_once',
		'rewuu_wc_last_delivery',
		'rewuu_wc_test_result',
	);

	foreach ( $options as $option ) {
		delete_option( $option );
	}

	// Events still waiting for a retry would run against a plugin that is gone.
	wp_unschedule_hook( 'rewuu_wc_deliver_order_event' );

	// Delivery receipts and locks are transients, so they are not covered by
	// delete_option(). They are named rewuu_wc_done_* and rewuu_wc_lock_*;
	// removing them by name keeps a deleted plugin from leaving rows behind.
	global $wpdb;

	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_rewuu_wc_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_rewuu_wc_' ) . '%'
		)
	);
}

if ( is_multisite() ) {
	$rewuu_wc_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $rewuu_wc_sites as $rewuu_wc_site_id ) {
		switch_to_blog( (int) $rewuu_wc_site_id );
		rewuu_wc_uninstall_site();
		restore_current_blog();
	}
} else {
	rewuu_wc_uninstall_site();
}
