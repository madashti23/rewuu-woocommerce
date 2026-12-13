<?php
/**
 * Plugin wiring.
 *
 * @package Rewuu_Feedback_Forms
 */

defined( 'ABSPATH' ) || exit;

/**
 * Holds the plugin's hooks together.
 */
final class Rewuu_WC_Plugin {

	/**
	 * The single instance.
	 *
	 * @var Rewuu_WC_Plugin|null
	 */
	private static $instance = null;

	/**
	 * The settings page, made once.
	 *
	 * @var Rewuu_WC_Settings|null
	 */
	private $settings_page = null;

	/**
	 * Returns the single instance.
	 *
	 * @return Rewuu_WC_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Registers the plugin's hooks.
	 */
	private function __construct() {
		new Rewuu_WC_Order_Events();

		add_filter( 'plugin_action_links_' . plugin_basename( REWUU_WC_PLUGIN_FILE ), array( $this, 'action_links' ) );

		if ( is_admin() ) {
			add_filter( 'woocommerce_get_settings_pages', array( $this, 'add_settings_page' ) );
		}
	}

	/**
	 * Adds the Rewuu tab to WooCommerce → Settings.
	 *
	 * The settings class extends a WooCommerce admin class, so it is loaded
	 * only when that filter runs and WooCommerce's admin classes exist.
	 *
	 * @param array $pages Settings pages.
	 * @return array
	 */
	public function add_settings_page( $pages ) {
		if ( null === $this->settings_page ) {
			if ( ! class_exists( 'WC_Settings_Page' ) ) {
				return $pages;
			}

			require_once REWUU_WC_PLUGIN_DIR . 'includes/class-rewuu-settings.php';

			if ( ! class_exists( 'Rewuu_WC_Settings' ) ) {
				return $pages;
			}

			$this->settings_page = new Rewuu_WC_Settings();
		}

		$pages[] = $this->settings_page;

		return $pages;
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=rewuu' ) ) . '">' .
			esc_html__( 'Settings', 'rewuu-feedback-forms-for-woocommerce' ) . '</a>'
		);

		return $links;
	}
}
