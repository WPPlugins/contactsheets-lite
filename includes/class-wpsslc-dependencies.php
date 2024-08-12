<?php
/**
 * Main ContactsheetsLite namespace.
 *
 * @package contactsheets-lite
 */

/**
 * WPSSLC Dependency Checker
 */
class WPSSLC_Dependencies {
	/**
	 * Active plugins
	 *
	 * @var $active_plugins
	 */
	private static $active_plugins;
	/**
	 * Initialization
	 */
	public static function init() {
		if ( is_multisite() ) {
			if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
				require_once ABSPATH . '/wp-admin/includes/plugin.php';
			}
			// Check Contact Form 7 active at the network site.
			if ( is_plugin_active_for_network( 'contact-form-7/wp-contact-form-7.php' ) ) {
				self::$active_plugins = (array) get_site_option( 'active_sitewide_plugins', array() );
			} else { // Check Contact Form 7 active at the network individual site.
				self::$active_plugins = (array) get_option( 'active_plugins', array() );
			}
		} else {
			self::$active_plugins = (array) get_option( 'active_plugins', array() );
		}
	}
	/**
	 * Check contact-form-7 exist
	 *
	 * @return Boolean
	 */
	public static function wpsslc_contact_form_7_active_check() {
		if ( ! self::$active_plugins ) {
			self::init();
		}
		if ( in_array( 'contact-form-7/wp-contact-form-7.php', self::$active_plugins, true ) || array_key_exists( 'contact-form-7/wp-contact-form-7.php', self::$active_plugins ) ) {
			if ( ! function_exists( 'is_plugin_active' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			return true;
		}
		return false;
	}
	/**
	 * Check if contact-form-7 active
	 *
	 * @return Boolean
	 */
	public static function wpsslc_is_contact_form_7_plugin_active() {
		return self::wpsslc_contact_form_7_active_check();
	}
}
