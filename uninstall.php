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
}

if ( is_multisite() ) {
	$sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $sites as $site_id ) {
		switch_to_blog( (int) $site_id );
		rewuu_wc_uninstall_site();
		restore_current_blog();
	}
} else {
	rewuu_wc_uninstall_site();
}
