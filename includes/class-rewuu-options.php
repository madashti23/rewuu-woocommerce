<?php
/**
 * Stored settings and the values derived from them.
 *
 * @package Rewuu_Feedback_Forms
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads the plugin's options.
 *
 * Kept free of admin classes so the background delivery can use it on any
 * request, including WP-Cron.
 */
final class Rewuu_WC_Options {

	/**
	 * Statuses a new install sends on.
	 *
	 * @var string[]
	 */
	const DEFAULT_STATUSES = array( 'completed' );

	/**
	 * The three connection values.
	 *
	 * @return array{url:string,secret:string,api_key:string}
	 */
	public static function connection() {
		return array(
			'url'     => trim( (string) get_option( 'rewuu_delivery_url', '' ) ),
			'secret'  => (string) get_option( 'rewuu_signing_secret', '' ),
			'api_key' => trim( (string) get_option( 'rewuu_api_key', '' ) ),
		);
	}

	/**
	 * Whether an event can be delivered at all.
	 *
	 * @return bool
	 */
	public static function is_configured() {
		$connection = self::connection();

		return '' !== $connection['url'] && '' !== $connection['secret'];
	}

	/**
	 * Every order status, keyed without the `wc-` prefix Rewuu receives.
	 *
	 * @return array<string,string>
	 */
	public static function statuses() {
		$statuses = array();

		if ( function_exists( 'wc_get_order_statuses' ) ) {
			foreach ( wc_get_order_statuses() as $key => $label ) {
				$name              = 0 === strpos( $key, 'wc-' ) ? substr( $key, 3 ) : $key;
				$statuses[ $name ] = $label;
			}
		}

		return $statuses;
	}

	/**
	 * The statuses the store owner chose.
	 *
	 * An empty list is respected: choosing nothing sends nothing.
	 *
	 * @return string[]
	 */
	public static function enabled_statuses() {
		$saved = get_option( 'rewuu_statuses', self::DEFAULT_STATUSES );

		if ( ! is_array( $saved ) ) {
			$saved = self::DEFAULT_STATUSES;
		}

		$known = array_keys( self::statuses() );

		return array_values( array_intersect( array_map( 'strval', $saved ), $known ) );
	}
}
