<?php
/**
 * Main ContactsheetsLite namespace.
 *
 * @since 1.0.0
 * @package contactsheets-lite
 */


namespace ContactsheetsLite {

	if (!defined('ABSPATH')) {
		exit; // Exit if accessed directly
	}
	/**
	 * Main ContactsheetsLite class.
	 *
	 * @since 1.0.0
	 * @package contactsheets-lite
	 */
	final class ContactsheetsLite
	{
		/**
		 * One is the loneliest number that you'll ever do.
		 *
		 * @since 1.0.0
		 *
		 * @var \ContactsheetsLite\ContactsheetsLite
		 */
		private static $instance;
		/**
		 * Plugin version for enqueueing, etc.
		 *
		 * @since 1.0.0
		 *
		 * @var string
		 */
		public $version = '';
		/**
		 * Main ContactsheetsLite Instance.
		 *
		 * Only one instance of ContactsheetsLite exists in memory at any one time.
		 * Also prevent the need to define globals all over the place.
		 *
		 * @since 1.0.0
		 *
		 * @return ContactsheetsLite
		 */
		public static function instance()
		{
			if (null === self::$instance || !self::$instance instanceof self) {
				self::$instance = new self();
				self::$instance->constants();
				self::$instance->includes();
			}
			return self::$instance;
		}
		/**
		 * Setup plugin constants.
		 * All the path/URL related constants are defined in main plugin file.
		 *
		 * @since 1.0.0
		 */
		private function constants()
		{
			$this->version = WPSSLC_VERSION;
		}
		/**
		 * Include files.
		 *
		 * @since 1.0.0
		 */
		private function includes()
		{
			// Global Includes.
			require_once WPSSLC_PATH . '/includes/class-wpsslc-google-api.php';
			require_once WPSSLC_PATH . '/includes/class-wpsslc-utility.php';
			require_once WPSSLC_PATH . '/includes/class-wpsslc-google-api-functions.php';
			require_once WPSSLC_PATH . '/includes/class-wpsslc-sheet-picker.php';
			\WPSSLC_Sheet_Picker::hooks();
			require_once WPSSLC_PATH . '/includes/class-wpsslc-pro-features.php';
			\WPSSLC_Pro_Features::hooks();
			require_once WPSSLC_PATH . '/includes/class-wpsslc-service.php';
			require_once WPSSLC_PATH . '/includes/class-wpsslc-plugin-settings.php';
			require_once WPSSLC_PATH . '/includes/class-wpsslc-notification.php';
			require_once WPSSLC_PATH . '/feedback/class-wpsslc-usersfeedback.php';

			// Setup Wizard.
			require_once WPSSLC_PATH . '/setup-wizard/class-wpsslc-setup-wizard.php';

			// Live Preview on wordpress.org (does nothing on a real site).
			require_once WPSSLC_PATH . '/includes/class-wpsslc-live-preview.php';
		}
	}
}

namespace {
	/**
	 * The function which returns the one WPSSLC instance.
	 *
	 * @since 1.0.0
	 *
	 * @return WPSSLC\wpsslc
	 */
	function wpsslc()
	{
		return ContactsheetsLite\ContactsheetsLite::instance();
	}
	class_alias('ContactsheetsLite\ContactsheetsLite', 'ContactsheetsLite');
}
