<?php
/**
 * The Rewuu tab under WooCommerce → Settings.
 *
 * @package Rewuu_Feedback_Forms
 */

defined( 'ABSPATH' ) || exit;

/**
 * Declares the settings the store owner edits.
 *
 * Values are read through Rewuu_WC_Options and sanitized in Rewuu_WC_Admin.
 */
final class Rewuu_WC_Settings extends WC_Settings_Page {

	/**
	 * Sets the tab's name.
	 */
	public function __construct() {
		$this->id    = 'rewuu';
		$this->label = __( 'Rewuu', 'rewuu-feedback-forms-for-woocommerce' );

		parent::__construct();
	}

	/**
	 * The tab's fields.
	 *
	 * @param string $current_section Current section.
	 * @return array
	 */
	public function get_settings( $current_section = '' ) {
		$statuses = Rewuu_WC_Options::statuses();

		$settings = array(
			array(
				'title' => __( 'Connection', 'rewuu-feedback-forms-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Connect this store to an app address in Rewuu. In Rewuu, open Settings → Integrations → App addresses, choose Add address, pick your published form and WooCommerce, then copy the values below.', 'rewuu-feedback-forms-for-woocommerce' ),
				'id'    => 'rewuu_connection',
			),
			array(
				'title'       => __( 'Delivery URL', 'rewuu-feedback-forms-for-woocommerce' ),
				'id'          => 'rewuu_delivery_url',
				'type'        => 'url',
				'desc'        => __( 'The Delivery URL Rewuu shows for the app address. It starts with https://rewuu.com/api/incoming/forms/.', 'rewuu-feedback-forms-for-woocommerce' ),
				'desc_tip'    => true,
				'placeholder' => 'https://rewuu.com/api/incoming/forms/…',
				'default'     => '',
				'css'         => 'min-width:420px;',
			),
			array(
				'title'       => __( 'Signing secret', 'rewuu-feedback-forms-for-woocommerce' ),
				'id'          => 'rewuu_signing_secret',
				'type'        => 'password',
				'desc'        => __( 'The Signing secret of the same app address. Every event is signed with it, and Rewuu refuses an event that does not match.', 'rewuu-feedback-forms-for-woocommerce' ),
				'desc_tip'    => true,
				'default'     => '',
				'css'         => 'min-width:420px;',
			),
			array(
				'title'       => __( 'API key (optional)', 'rewuu-feedback-forms-for-woocommerce' ),
				'id'          => 'rewuu_api_key',
				'type'        => 'password',
				'desc'        => __( 'A key starting with rwu_, made in Rewuu under Settings → Integrations → API keys. The connection test uses it to read your business with GET /me; deliveries do not need it.', 'rewuu-feedback-forms-for-woocommerce' ),
				'desc_tip'    => true,
				'default'     => '',
				'css'         => 'min-width:420px;',
			),
			array(
				'type' => 'rewuu_test',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'rewuu_connection',
			),
			array(
				'title' => __( 'Events', 'rewuu-feedback-forms-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Choose when the store asks Rewuu for a feedback link. Rewuu checks each event against your form’s rules before it makes a link.', 'rewuu-feedback-forms-for-woocommerce' ),
				'id'    => 'rewuu_events',
			),
			array(
				'title'   => __( 'Send when an order becomes', 'rewuu-feedback-forms-for-woocommerce' ),
				'id'      => 'rewuu_statuses',
				'type'    => 'multiselect',
				'class'   => 'wc-enhanced-select',
				'options' => $statuses,
				'desc'    => __( 'Completed is the usual choice. Nothing is sent until an order enters one of the chosen statuses.', 'rewuu-feedback-forms-for-woocommerce' ),
				'default' => array( 'completed' ),
			),
			array(
				'title'   => __( 'Also send when an order is created', 'rewuu-feedback-forms-for-woocommerce' ),
				'id'      => 'rewuu_send_created',
				'type'    => 'checkbox',
				'label'   => __( 'Send an order.created event', 'rewuu-feedback-forms-for-woocommerce' ),
				'desc'    => __( 'Useful when a form should invite the customer straight after checkout. Rewuu still applies the form’s rules, so unpaid orders can be ignored there.', 'rewuu-feedback-forms-for-woocommerce' ),
				'default' => 'no',
			),
			array(
				'title'   => __( 'Send each event once', 'rewuu-feedback-forms-for-woocommerce' ),
				'id'      => 'rewuu_send_once',
				'type'    => 'checkbox',
				'label'   => __( 'Do not repeat an event for the same order change', 'rewuu-feedback-forms-for-woocommerce' ),
				'desc'    => __( 'Rewuu also avoids asking the same customer about the same form again for 30 days by default.', 'rewuu-feedback-forms-for-woocommerce' ),
				'default' => 'yes',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'rewuu_events',
			),
		);

		/**
		 * Filters the Rewuu settings fields.
		 *
		 * @param array  $settings        Settings fields.
		 * @param string $current_section Current section.
		 */
		return apply_filters( 'rewuu_wc_settings', $settings, $current_section );
	}
}
