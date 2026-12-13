<?php
/**
 * Builds, signs and sends order events to Rewuu.
 *
 * @package Rewuu_Feedback_Forms
 */

defined( 'ABSPATH' ) || exit;

/**
 * Delivers one event per order change, in the background.
 *
 * The customer's request never waits for Rewuu: a status change schedules a
 * single WP-Cron event, and the request is made from that event with a short
 * timeout. The body is signed the way WooCommerce signs its own webhooks, so
 * Rewuu's WooCommerce app address accepts it unchanged.
 */
final class Rewuu_WC_Delivery {

	/**
	 * WP-Cron hook used for one delivery.
	 *
	 * @var string
	 */
	const CRON_HOOK = 'rewuu_wc_deliver_order_event';

	/**
	 * How many times a temporary failure is retried.
	 *
	 * @var int
	 */
	const MAX_RETRIES = 2;

	/**
	 * Schedules a delivery shortly after the order change.
	 *
	 * @param WC_Order $order  Order that changed.
	 * @param string   $topic  `order.created` or `order.updated`.
	 * @param string   $status Status at the moment of the change.
	 * @return void
	 */
	public static function schedule( $order, $topic, $status ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$modified = $order->get_date_modified() ? $order->get_date_modified()->getTimestamp() : time();
		$args     = array( (int) $order->get_id(), (string) $topic, (string) $status, (int) $modified );

		if ( wp_next_scheduled( self::CRON_HOOK, $args ) ) {
			return;
		}

		wp_schedule_single_event( time() + 5, self::CRON_HOOK, $args );
	}

	/**
	 * Sends one scheduled event.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $topic    `order.created` or `order.updated`.
	 * @param string $status   Status that triggered the event.
	 * @param int    $modified Order modification time at scheduling.
	 * @param int    $attempt  Retry number, starting at 0.
	 * @return void
	 */
	public static function deliver( $order_id, $topic, $status, $modified, $attempt = 0 ) {
		$order_id = (int) $order_id;
		$attempt  = (int) $attempt;
		$order    = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		// A later status change has its own scheduled event; this one would
		// describe a status the order no longer has.
		if ( 'order.updated' === $topic && $order->get_status() !== (string) $status ) {
			return;
		}

		$connection = Rewuu_WC_Options::connection();

		if ( '' === $connection['url'] || '' === $connection['secret'] ) {
			self::log(
				sprintf(
					/* translators: %d: order ID. */
					__( 'Order %d was not sent because the Rewuu delivery URL or signing secret is missing.', 'rewuu-feedback-forms-for-woocommerce' ),
					$order_id
				),
				'error'
			);
			return;
		}

		$store = home_url( '/' );
		$key   = hash( 'sha256', implode( '|', array( $store, $order_id, $topic, $status, $modified ) ) );
		$short = substr( $key, 0, 32 );
		$done  = 'rewuu_wc_done_' . $short;
		$lock  = 'rewuu_wc_lock_' . $short;

		// Rewuu collapses a repeated signed body by itself; this keeps the
		// store from making the same request twice for the same change.
		if ( 'yes' === get_option( 'rewuu_send_once', 'yes' ) && get_transient( $done ) ) {
			return;
		}

		if ( get_transient( $lock ) ) {
			return;
		}

		set_transient( $lock, 1, 5 * MINUTE_IN_SECONDS );

		$payload = self::payload( $order );
		$body    = wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		if ( ! is_string( $body ) || '' === $body ) {
			delete_transient( $lock );
			self::log(
				sprintf(
					/* translators: %d: order ID. */
					__( 'Order %d was not sent because its event could not be encoded.', 'rewuu-feedback-forms-for-woocommerce' ),
					$order_id
				),
				'error'
			);
			return;
		}

		$signature = base64_encode( hash_hmac( 'sha256', $body, $connection['secret'], true ) );

		$headers = array(
			'Content-Type'             => 'application/json; charset=utf-8',
			'Accept'                   => 'application/json',
			'X-WC-Webhook-Topic'       => $topic,
			'X-WC-Webhook-Event'       => 'order.created' === $topic ? 'created' : 'updated',
			'X-WC-Webhook-Resource'    => 'order',
			'X-WC-Webhook-Source'      => $store,
			'X-WC-Webhook-Delivery-ID' => wp_generate_uuid4(),
			'X-WC-Webhook-Signature'   => $signature,
			'X-Rewuu-Idempotency-Key'  => $short,
		);

		/**
		 * Filters the request timeout for one delivery, in seconds.
		 *
		 * @param int $timeout Timeout in seconds. Default 8.
		 */
		$timeout = max( 1, (int) apply_filters( 'rewuu_wc_request_timeout', 8 ) );

		$response = wp_remote_post(
			$connection['url'],
			array(
				'timeout'     => $timeout,
				'redirection' => 0,
				'blocking'    => true,
				'sslverify'   => true,
				'headers'     => $headers,
				'body'        => $body,
				'user-agent'  => 'Rewuu-Feedback-Forms/' . REWUU_WC_VERSION . '; ' . $store,
			)
		);

		if ( is_wp_error( $response ) ) {
			delete_transient( $lock );
			self::log(
				sprintf(
					/* translators: 1: order ID, 2: error message. */
					__( 'Order %1$d could not be sent to Rewuu: %2$s', 'rewuu-feedback-forms-for-woocommerce' ),
					$order_id,
					$response->get_error_message()
				),
				'error'
			);
			self::retry( $order_id, $topic, $status, $modified, $attempt, 0 );
			self::remember( $order_id, $topic, 0, false );
			return;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$ok   = $code >= 200 && $code < 300;

		delete_transient( $lock );

		if ( $ok ) {
			if ( 'yes' === get_option( 'rewuu_send_once', 'yes' ) ) {
				set_transient( $done, 1, 7 * DAY_IN_SECONDS );
			}

			self::log(
				sprintf(
					/* translators: 1: order ID, 2: HTTP status code. */
					__( 'Order %1$d was delivered to Rewuu (HTTP %2$d).', 'rewuu-feedback-forms-for-woocommerce' ),
					$order_id,
					$code
				),
				'info'
			);
		} else {
			self::log( self::message_for_code( $code, $order_id ), 'error' );
			self::retry( $order_id, $topic, $status, $modified, $attempt, $code );
		}

		self::remember( $order_id, $topic, $code, $ok );
	}

	/**
	 * Builds the body Rewuu reads for a WooCommerce order.
	 *
	 * Only the fields Rewuu's WooCommerce address reads are included: order
	 * ID, status, dates, up to 20 product IDs, a signed-in customer ID, and
	 * billing email or phone. Names, street addresses and order notes never
	 * leave the store.
	 *
	 * @param WC_Order $order Order.
	 * @return array<string,mixed>
	 */
	private static function payload( $order ) {
		$billing = array();

		$email = sanitize_email( $order->get_billing_email() );
		if ( '' !== $email ) {
			$billing['email'] = $email;
		}

		$phone = trim( (string) $order->get_billing_phone() );
		if ( '' !== $phone ) {
			$billing['phone'] = $phone;
		}

		$created  = $order->get_date_created();
		$modified = $order->get_date_modified();
		$items    = array();
		$seen     = array();

		foreach ( $order->get_items() as $item ) {
			$product_id = (int) $item->get_product_id();

			if ( $product_id > 0 && ! isset( $seen[ $product_id ] ) ) {
				$seen[ $product_id ] = true;
				$items[]             = array( 'product_id' => (string) $product_id );
			}

			if ( count( $items ) >= 20 ) {
				break;
			}
		}

		$payload = array(
			'id'                => (int) $order->get_id(),
			'status'            => (string) $order->get_status(),
			'date_created_gmt'  => $created ? gmdate( 'Y-m-d\TH:i:s', $created->getTimestamp() ) : '',
			'date_modified_gmt' => $modified ? gmdate( 'Y-m-d\TH:i:s', $modified->getTimestamp() ) : '',
			'line_items'        => $items,
		);

		$customer_id = (int) $order->get_customer_id();
		if ( $customer_id > 0 ) {
			$payload['customer_id'] = $customer_id;
		}

		if ( ! empty( $billing ) ) {
			$payload['billing'] = $billing;
		}

		return $payload;
	}

	/**
	 * Schedules a retry after a temporary failure.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $topic    Topic.
	 * @param string $status   Status.
	 * @param int    $modified Modification time.
	 * @param int    $attempt  Attempts already made.
	 * @param int    $code     HTTP status code, 0 for a transport error.
	 * @return void
	 */
	private static function retry( $order_id, $topic, $status, $modified, $attempt, $code ) {
		if ( $attempt >= self::MAX_RETRIES ) {
			return;
		}

		// A refusal that will not change on its own (a wrong secret, a wrong
		// address) is not retried; a rate limit or a temporary outage is.
		if ( 0 !== $code && 429 !== $code && $code < 500 ) {
			return;
		}

		wp_schedule_single_event(
			time() + 10 * MINUTE_IN_SECONDS,
			self::CRON_HOOK,
			array( $order_id, $topic, $status, $modified, $attempt + 1 )
		);
	}

	/**
	 * Explains a non-success status in the store owner's terms.
	 *
	 * @param int $code     HTTP status code.
	 * @param int $order_id Order ID.
	 * @return string
	 */
	private static function message_for_code( $code, $order_id ) {
		switch ( $code ) {
			case 401:
				$reason = __( 'the signing secret does not match the app address in Rewuu', 'rewuu-feedback-forms-for-woocommerce' );
				break;
			case 404:
				$reason = __( 'the delivery URL is not a live app address', 'rewuu-feedback-forms-for-woocommerce' );
				break;
			case 413:
				$reason = __( 'the event was too large', 'rewuu-feedback-forms-for-woocommerce' );
				break;
			case 415:
				$reason = __( 'the event was not accepted as JSON', 'rewuu-feedback-forms-for-woocommerce' );
				break;
			case 429:
				$reason = __( 'the app address is receiving too many events', 'rewuu-feedback-forms-for-woocommerce' );
				break;
			case 503:
				$reason = __( 'Rewuu is temporarily unavailable', 'rewuu-feedback-forms-for-woocommerce' );
				break;
			default:
				$reason = __( 'Rewuu did not accept the event', 'rewuu-feedback-forms-for-woocommerce' );
				break;
		}

		return sprintf(
			/* translators: 1: order ID, 2: HTTP status code, 3: reason. */
			__( 'Order %1$d was not delivered (HTTP %2$d): %3$s.', 'rewuu-feedback-forms-for-woocommerce' ),
			$order_id,
			$code,
			$reason
		);
	}

	/**
	 * Records the last delivery for the settings screen.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $topic    Topic.
	 * @param int    $code     HTTP status code, 0 for a transport error.
	 * @param bool   $ok       Whether Rewuu accepted the event.
	 * @return void
	 */
	private static function remember( $order_id, $topic, $code, $ok ) {
		update_option(
			'rewuu_wc_last_delivery',
			array(
				'time'     => time(),
				'order_id' => (int) $order_id,
				'topic'    => (string) $topic,
				'code'     => (int) $code,
				'ok'       => (bool) $ok,
			),
			false
		);
	}

	/**
	 * Writes one line to WooCommerce's log.
	 *
	 * @param string $message Message.
	 * @param string $level   `info` or `error`.
	 * @return void
	 */
	private static function log( $message, $level = 'info' ) {
		if ( ! function_exists( 'wc_get_logger' ) ) {
			return;
		}

		wc_get_logger()->log(
			'error' === $level ? 'error' : 'info',
			$message,
			array( 'source' => 'rewuu-feedback-forms-for-woocommerce' )
		);
	}
}
