<?php
/**
 * WooCommerce order hooks.
 *
 * @package Rewuu_Feedback_Forms
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turns order changes into scheduled Rewuu events.
 */
final class Rewuu_WC_Order_Events {

	/**
	 * Registers the hooks.
	 */
	public function __construct() {
		add_action( 'woocommerce_order_status_changed', array( $this, 'status_changed' ), 10, 4 );
		add_action( 'woocommerce_new_order', array( $this, 'new_order' ), 10, 2 );
		add_action( Rewuu_WC_Delivery::CRON_HOOK, array( 'Rewuu_WC_Delivery', 'deliver' ), 10, 5 );
	}

	/**
	 * Sends an `order.updated` event when an order enters a chosen status.
	 *
	 * @param int           $order_id    Order ID.
	 * @param string        $status_from Previous status, without `wc-`.
	 * @param string        $status_to   New status, without `wc-`.
	 * @param WC_Order|null $order       Order object when WooCommerce provides it.
	 * @return void
	 */
	public function status_changed( $order_id, $status_from, $status_to, $order = null ) {
		if ( ! in_array( (string) $status_to, Rewuu_WC_Options::enabled_statuses(), true ) ) {
			return;
		}

		if ( ! $order instanceof WC_Order ) {
			$order = wc_get_order( $order_id );
		}

		if ( ! $order ) {
			return;
		}

		// WooCommerce has one topic for an order change; Rewuu reads the
		// status from the body and applies the form's own rules to it.
		Rewuu_WC_Delivery::schedule( $order, 'order.updated', $order->get_status() );
	}

	/**
	 * Sends an `order.created` event when the store owner asked for one.
	 *
	 * @param int           $order_id Order ID.
	 * @param WC_Order|null $order    Order object when WooCommerce provides it.
	 * @return void
	 */
	public function new_order( $order_id, $order = null ) {
		if ( 'yes' !== get_option( 'rewuu_send_created', 'no' ) ) {
			return;
		}

		if ( ! $order instanceof WC_Order ) {
			$order = wc_get_order( $order_id );
		}

		if ( ! $order ) {
			return;
		}

		if ( in_array( $order->get_status(), array( 'checkout-draft', 'trash' ), true ) ) {
			return;
		}

		Rewuu_WC_Delivery::schedule( $order, 'order.created', $order->get_status() );
	}
}
