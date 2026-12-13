<?php
/**
 * Plugin Name:       Rewuu Feedback Forms for WooCommerce
 * Plugin URI:        https://rewuu.com/docs/integrations/from-woocommerce
 * Description:       Requests an individual Rewuu feedback link when a WooCommerce order reaches a chosen status.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Rewuu
 * Author URI:        https://rewuu.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rewuu-feedback-forms
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.2
 * WC tested up to: 9.9
 *
 * @package Rewuu_Feedback_Forms
 */

defined( 'ABSPATH' ) || exit;

define( 'REWUU_WC_VERSION', '1.0.0' );
define( 'REWUU_WC_PLUGIN_FILE', __FILE__ );
define( 'REWUU_WC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'REWUU_WC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'REWUU_WC_API_BASE', 'https://rewuu.com/api/rest/v1' );

/**
 * Declares compatibility with WooCommerce's order storage.
 *
 * WooCommerce reads this declaration to decide whether the plugin may run on
 * the high-performance order storage tables instead of the posts table.
 *
 * @return void
 */
function rewuu_wc_declare_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			REWUU_WC_PLUGIN_FILE,
			true
		);
	}
}
add_action( 'before_woocommerce_init', 'rewuu_wc_declare_compatibility' );

/**
 * Loads translations.
 *
 * WordPress.org loads them automatically; this keeps installs from a ZIP working too.
 *
 * @return void
 */
function rewuu_wc_load_textdomain() {
	load_plugin_textdomain(
		'rewuu-feedback-forms',
		false,
		dirname( plugin_basename( REWUU_WC_PLUGIN_FILE ) ) . '/languages'
	);
}
add_action( 'init', 'rewuu_wc_load_textdomain' );

/**
 * Explains that WooCommerce is required when it is missing.
 *
 * @return void
 */
function rewuu_wc_missing_woocommerce_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p>';
	echo esc_html__(
		'Rewuu Feedback Forms for WooCommerce needs WooCommerce to be installed and active.',
		'rewuu-feedback-forms'
	);
	echo '</p></div>';
}

/**
 * Starts the plugin once WooCommerce is available.
 *
 * @return void
 */
function rewuu_wc_bootstrap() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'rewuu_wc_missing_woocommerce_notice' );
		return;
	}

	require_once REWUU_WC_PLUGIN_DIR . 'includes/class-rewuu-options.php';
	require_once REWUU_WC_PLUGIN_DIR . 'includes/class-rewuu-delivery.php';
	require_once REWUU_WC_PLUGIN_DIR . 'includes/class-rewuu-order-events.php';
	require_once REWUU_WC_PLUGIN_DIR . 'includes/class-rewuu-plugin.php';

	if ( is_admin() ) {
		require_once REWUU_WC_PLUGIN_DIR . 'includes/class-rewuu-admin.php';
		Rewuu_WC_Admin::init();
	}

	Rewuu_WC_Plugin::instance();
}
add_action( 'plugins_loaded', 'rewuu_wc_bootstrap' );

/**
 * Sets the defaults a new install starts with.
 *
 * The delivery URL and signing secret are left empty on purpose: they belong
 * to one app address in Rewuu and must be entered by the store owner.
 *
 * @return void
 */
function rewuu_wc_activate() {
	add_option( 'rewuu_statuses', array( 'completed' ) );
	add_option( 'rewuu_send_created', 'no' );
	add_option( 'rewuu_send_once', 'yes' );
}
register_activation_hook( __FILE__, 'rewuu_wc_activate' );
