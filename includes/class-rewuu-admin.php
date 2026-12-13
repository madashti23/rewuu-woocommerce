<?php
/**
 * Admin-side glue: sanitizing, the connection test, and its button.
 *
 * @package Rewuu_Feedback_Forms
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hooks that only run in wp-admin.
 */
final class Rewuu_WC_Admin {

	/**
	 * Registers the admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_rewuu_wc_test', array( __CLASS__, 'handle_test' ) );
		add_action( 'woocommerce_admin_field_rewuu_test', array( __CLASS__, 'render_test_field' ) );
		add_action( 'admin_init', array( __CLASS__, 'add_privacy_policy_content' ) );

		add_filter( 'woocommerce_admin_settings_sanitize_option_rewuu_delivery_url', array( __CLASS__, 'sanitize_delivery_url' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option_rewuu_signing_secret', array( __CLASS__, 'sanitize_secret' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option_rewuu_api_key', array( __CLASS__, 'sanitize_api_key' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option_rewuu_statuses', array( __CLASS__, 'sanitize_statuses' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option_rewuu_send_created', array( __CLASS__, 'sanitize_checkbox' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option_rewuu_send_once', array( __CLASS__, 'sanitize_checkbox' ) );
	}

	/**
	 * Adds the plugin's data-sharing note to WordPress's privacy policy guide.
	 *
	 * The plugin sends order facts to a service outside the store, so the
	 * site's privacy policy needs to say so. WordPress shows this text under
	 * Settings → Privacy → Policy guide.
	 *
	 * @return void
	 */
	public static function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content  = '<p>' . esc_html__(
			'When an order reaches a status the store owner chooses, Rewuu Feedback Forms sends the order ID, its status, its created and modified times, up to 20 product IDs, the customer ID when the customer was signed in, and the billing email address or phone number to the Rewuu app address configured under WooCommerce → Settings → Rewuu. Billing names, street addresses and order notes are not sent. Rewuu handles that data under its privacy policy at https://rewuu.com/privacy.',
			'rewuu-feedback-forms-for-woocommerce'
		) . '</p>';

		wp_add_privacy_policy_content( 'Rewuu Feedback Forms', wp_kses_post( $content ) );
	}

	/**
	 * Keeps only a full HTTPS delivery address.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize_delivery_url( $value ) {
		$value = esc_url_raw( trim( (string) $value ) );

		if ( '' === $value ) {
			return '';
		}

		$parts = wp_parse_url( $value );
		$host  = isset( $parts['host'] ) ? strtolower( $parts['host'] ) : '';
		$path  = isset( $parts['path'] ) ? $parts['path'] : '';

		if ( empty( $parts['scheme'] ) || 'https' !== strtolower( $parts['scheme'] ) || '' === $host ) {
			self::error( __( 'The Rewuu delivery URL must be a full HTTPS address.', 'rewuu-feedback-forms-for-woocommerce' ) );
			return '';
		}

		$is_rewuu = 'rewuu.com' === $host || '.rewuu.com' === substr( $host, -10 );

		if ( $is_rewuu && 0 !== strpos( $path, '/api/incoming/forms/' ) ) {
			self::error( __( 'A Rewuu delivery URL starts with https://rewuu.com/api/incoming/forms/.', 'rewuu-feedback-forms-for-woocommerce' ) );
			return '';
		}

		return $value;
	}

	/**
	 * Trims the signing secret without changing its characters.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize_secret( $value ) {
		$value = preg_replace( '/[\r\n\t]+/', '', (string) $value );
		$value = trim( (string) $value );

		return substr( $value, 0, 4096 );
	}

	/**
	 * Accepts a key in Rewuu's format, or nothing.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize_api_key( $value ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return '';
		}

		if ( ! preg_match( '/^rwu_[A-Za-z0-9_\-]{8,}$/', $value ) ) {
			self::error( __( 'The API key was not saved: a Rewuu API key starts with rwu_.', 'rewuu-feedback-forms-for-woocommerce' ) );
			return '';
		}

		return $value;
	}

	/**
	 * Keeps only known order statuses.
	 *
	 * @param mixed $value Submitted value.
	 * @return string[]
	 */
	public static function sanitize_statuses( $value ) {
		$value = is_array( $value ) ? $value : array();
		$value = array_map( 'sanitize_key', $value );

		return array_values( array_intersect( $value, array_keys( Rewuu_WC_Options::statuses() ) ) );
	}

	/**
	 * Stores a checkbox as `yes` or `no`.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function sanitize_checkbox( $value ) {
		return 'yes' === $value ? 'yes' : 'no';
	}

	/**
	 * Draws the connection test row and the last delivery.
	 *
	 * @return void
	 */
	public static function render_test_field() {
		$url    = wp_nonce_url( admin_url( 'admin-post.php?action=rewuu_wc_test' ), 'rewuu_wc_test' );
		$result = get_option( 'rewuu_wc_test_result' );
		$last   = get_option( 'rewuu_wc_last_delivery' );

		echo '<tr valign="top"><th scope="row" class="titledesc">';
		echo esc_html__( 'Connection test', 'rewuu-feedback-forms-for-woocommerce' );
		echo '</th><td class="forminp">';
		echo '<a class="button" href="' . esc_url( $url ) . '">';
		echo esc_html__( 'Send a test notification', 'rewuu-feedback-forms-for-woocommerce' );
		echo '</a>';
		echo '<p class="description">';
		echo esc_html__( 'Sends the notification WooCommerce sends when a webhook is saved, and checks the API key if one is saved. Save your changes first.', 'rewuu-feedback-forms-for-woocommerce' );
		echo '</p>';

		if ( is_array( $result ) && ! empty( $result['lines'] ) && is_array( $result['lines'] ) ) {
			echo '<ul class="rewuu-test-results" style="margin:8px 0 0;list-style:disc;padding-left:20px;">';
			foreach ( $result['lines'] as $line ) {
				if ( ! is_array( $line ) || empty( $line['text'] ) ) {
					continue;
				}
				$color = ! empty( $line['ok'] ) ? '#1e7b34' : '#b32d2e';
				echo '<li style="color:' . esc_attr( $color ) . ';">' . esc_html( $line['text'] ) . '</li>';
			}
			echo '</ul>';
		}

		if ( is_array( $last ) && ! empty( $last['time'] ) ) {
			$code  = isset( $last['code'] ) ? (int) $last['code'] : 0;
			$order = isset( $last['order_id'] ) ? (int) $last['order_id'] : 0;
			$when  = date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $last['time'] );

			$text = 0 === $code
				/* translators: 1: order ID, 2: date and time. */
				? sprintf( __( 'Last event: order %1$d, not delivered, %2$s.', 'rewuu-feedback-forms-for-woocommerce' ), $order, $when )
				/* translators: 1: order ID, 2: HTTP status code, 3: date and time. */
				: sprintf( __( 'Last event: order %1$d, HTTP %2$d, %3$s.', 'rewuu-feedback-forms-for-woocommerce' ), $order, $code, $when );

			echo '<p class="description" style="margin-top:8px;">' . esc_html( $text ) . '</p>';
		}

		echo '</td></tr>';
	}

	/**
	 * Sends the reachability notification and checks the API key.
	 *
	 * @return void
	 */
	public static function handle_test() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die(
				esc_html__( 'You are not allowed to do that.', 'rewuu-feedback-forms-for-woocommerce' ),
				esc_html__( 'Rewuu', 'rewuu-feedback-forms-for-woocommerce' ),
				array( 'response' => 403 )
			);
		}

		check_admin_referer( 'rewuu_wc_test' );

		$connection = Rewuu_WC_Options::connection();
		$lines      = array();

		if ( '' === $connection['url'] ) {
			$lines[] = array(
				'ok'   => false,
				'text' => __( 'No delivery URL is saved yet.', 'rewuu-feedback-forms-for-woocommerce' ),
			);
		} else {
			$response = wp_remote_post(
				$connection['url'],
				array(
					'timeout'     => 15,
					'redirection' => 0,
					'headers'     => array( 'Content-Type' => 'application/x-www-form-urlencoded; charset=utf-8' ),
					'body'        => 'webhook_id=1',
					'user-agent'  => 'Rewuu-Feedback-Forms/' . REWUU_WC_VERSION,
				)
			);

			if ( is_wp_error( $response ) ) {
				$lines[] = array(
					'ok'   => false,
					'text' => sprintf(
						/* translators: %s: error message. */
						__( 'The delivery URL could not be reached: %s', 'rewuu-feedback-forms-for-woocommerce' ),
						$response->get_error_message()
					),
				);
			} else {
				$code    = (int) wp_remote_retrieve_response_code( $response );
				$lines[] = array(
					'ok'   => 200 === $code,
					'text' => 200 === $code
						? __( 'Delivery URL reached. Rewuu acknowledged the test notification.', 'rewuu-feedback-forms-for-woocommerce' )
						: sprintf(
							/* translators: %d: HTTP status code. */
							__( 'The delivery URL answered with HTTP %d. Check that the address is complete and belongs to this store.', 'rewuu-feedback-forms-for-woocommerce' ),
							$code
						),
				);
			}
		}

		if ( '' !== $connection['api_key'] ) {
			$response = wp_remote_get(
				REWUU_WC_API_BASE . '/me',
				array(
					'timeout'     => 15,
					'redirection' => 0,
					'headers'     => array(
						'Authorization' => 'Bearer ' . $connection['api_key'],
						'Accept'        => 'application/json',
					),
					'user-agent'  => 'Rewuu-Feedback-Forms/' . REWUU_WC_VERSION,
				)
			);

			if ( is_wp_error( $response ) ) {
				$lines[] = array(
					'ok'   => false,
					'text' => sprintf(
						/* translators: %s: error message. */
						__( 'The API key could not be checked: %s', 'rewuu-feedback-forms-for-woocommerce' ),
						$response->get_error_message()
					),
				);
			} else {
				$code    = (int) wp_remote_retrieve_response_code( $response );
				$lines[] = array(
					'ok'   => 200 === $code,
					'text' => 200 === $code
						? __( 'API key accepted.', 'rewuu-feedback-forms-for-woocommerce' )
						: sprintf(
							/* translators: %d: HTTP status code. */
							__( 'The API key was refused with HTTP %d. Make a new key in Rewuu and paste it again.', 'rewuu-feedback-forms-for-woocommerce' ),
							$code
						),
				);
			}
		}

		update_option(
			'rewuu_wc_test_result',
			array(
				'time'  => time(),
				'lines' => $lines,
			),
			false
		);

		wp_safe_redirect( admin_url( 'admin.php?page=wc-settings&tab=rewuu' ) );
		exit;
	}

	/**
	 * Shows an error in WooCommerce's settings screen.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	private static function error( $message ) {
		if ( class_exists( 'WC_Admin_Settings' ) ) {
			WC_Admin_Settings::add_error( $message );
		}
	}
}
