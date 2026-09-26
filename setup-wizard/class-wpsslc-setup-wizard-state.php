<?php
/**
 * Setup Wizard State Manager
 *
 * @package contactsheets-lite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class WPSSLC_Setup_Wizard_State {

	/**
	 * Option keys.
	 */
	const STATE_OPTION = 'wpssc_setup_wizard_state';
	const COMPLETED_OPTION = 'wpssc_setup_wizard_completed';

	/**
	 * Get option (multisite aware).
	 */
	private static function get_opt( $key, $default = false ) {
		if ( is_multisite() ) {
			return get_site_option( $key, $default );
		}
		return get_option( $key, $default );
	}

	/**
	 * Update option (multisite aware).
	 */
	private static function update_opt( $key, $value ) {
		if ( is_multisite() ) {
			return update_site_option( $key, $value );
		}
		return update_option( $key, $value );
	}

	/**
	 * Delete option (multisite aware).
	 */
	private static function delete_opt( $key ) {
		if ( is_multisite() ) {
			return delete_site_option( $key );
		}
		return delete_option( $key );
	}

	/**
	 * Get the current wizard state.
	 *
	 * @return array
	 */
	public static function get_state() {
		$default = array(
			'current_step'     => 'api',
			'selected_form_id' => 0,
		);

		$state = self::get_opt( self::STATE_OPTION, array() );
		if ( ! is_array( $state ) ) {
			$state = array();
		}

		$merged = wp_parse_args( $state, $default );
		if ( 'database' === $merged['current_step'] ) {
			$merged['current_step'] = 'form';
		}
		return $merged;
	}

	/**
	 * Update the wizard state.
	 *
	 * @param array $new_state State updates.
	 * @return bool
	 */
	public static function update_state( $new_state ) {
		$state = self::get_state();
		$updated = array_merge( $state, $new_state );
		return self::update_opt( self::STATE_OPTION, $updated );
	}

	/**
	 * Get currently selected form ID.
	 *
	 * @return int
	 */
	public static function get_selected_form_id() {
		$state = self::get_state();
		return isset( $state['selected_form_id'] ) ? intval( $state['selected_form_id'] ) : 0;
	}

	/**
	 * Check whether this site already has Contact Form 7 sync settings or connected Google API.
	 *
	 * @return bool
	 */
	public static function has_existing_setup() {
		global $wpdb;

		// 1. Check Google connection via Google API instance.
		if ( class_exists( 'WPSSLC_Plugin_Settings' ) ) {
			$google_api = WPSSLC_Plugin_Settings::wpsslc_google_api();
			if ( is_object( $google_api ) && method_exists( $google_api, 'checkcredenatials' ) && $google_api->checkcredenatials() ) {
				return true;
			}
		}

		// 2. Check Google settings.
		$google_settings = self::get_opt( 'wpssc_google_settings' );
		if ( is_array( $google_settings ) ) {
			if ( ! empty( $google_settings[0] ) || ! empty( $google_settings[2] ) ) {
				return true;
			}
		}

		// 3. Check Google access token.
		$google_token = self::get_opt( 'wpssc_google_accessToken' );
		if ( ! empty( $google_token ) && '""' !== $google_token && '[]' !== $google_token ) {
			return true;
		}

		// 4. Check Google account email or OAuth mode.
		$google_email = self::get_opt( 'wpssc_google_account_email' );
		if ( ! empty( $google_email ) ) {
			return true;
		}

		// 5. Check if custom entries table exists and has data.
		$table_name = $wpdb->prefix . 'wpssc_form_entry';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) === $table_name ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Internal table existence check.
			$count = (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$table_name}" );
			if ( $count > 0 ) {
				return true;
			}
		}

		// 7. Check if any Contact Form 7 form has wpsyncsheets meta configured.
		$forms_meta = get_posts( array(
			'post_type'      => 'wpcf7_contact_form',
			'posts_per_page' => 1,
			'post_status'    => 'any',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to check legacy existence for one post only.
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'     => 'wpssc_all_settings',
					'compare' => 'EXISTS',
				),
				array(
					'key'     => 'wpssc_cf_settings',
					'compare' => 'EXISTS',
				),
				array(
					'key'     => 'wpssc_enable_db_save',
					'compare' => 'EXISTS',
				),
			),
		) );
		if ( ! empty( $forms_meta ) ) {
			return true;
		}

		// 8. Check if any form columns option exists.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$form_col_opt = $wpdb->get_var( "SELECT option_id FROM {$wpdb->options} WHERE option_name LIKE 'wpssc_form_columns_%' LIMIT 1" );
		if ( ! empty( $form_col_opt ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Allowed wizard step keys.
	 *
	 * @return array
	 */
	public static function get_allowed_steps() {
		return array( 'api', 'database', 'form', 'mapping', 'settings', 'testing', 'complete' );
	}

	/**
	 * Read a sanitized value from the request query string.
	 *
	 * The wizard is routed entirely through GET links and the Google OAuth
	 * redirect, neither of which can carry a nonce, so these reads are
	 * sanitized here in one place. Callers must do their own capability and
	 * nonce checks before acting on the value.
	 *
	 * @param string $key Query argument name.
	 * @return string Sanitized value, or an empty string when absent.
	 */
	public static function get_query_arg( $key ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only routing value; see doc block.
		if ( ! isset( $_GET[ $key ] ) || ! is_scalar( $_GET[ $key ] ) ) {
			return '';
		}

		return sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Whether the current admin request is part of the setup wizard.
	 *
	 * @return bool
	 */
	public static function is_wizard_request() {
		if ( get_transient( 'wpsslc_wizard_in_progress' ) ) {
			return true;
		}

		if ( '1' === self::get_query_arg( 'wizard' ) ) {
			return true;
		}

		$step = sanitize_key( self::get_query_arg( 'step' ) );
		if ( '' !== $step && in_array( $step, self::get_allowed_steps(), true ) ) {
			return true;
		}

		if ( wp_doing_ajax() ) {
			$referer = wp_get_referer();
			if ( $referer && ( false !== strpos( $referer, 'wizard=' ) || false !== strpos( $referer, 'step=' ) ) && false === strpos( $referer, 'tab=' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Keep the in-progress lock so later wizard steps are not auto-completed.
	 */
	public static function keep_in_progress() {
		set_transient( 'wpsslc_wizard_in_progress', 1, 30 * MINUTE_IN_SECONDS );
	}

	/**
	 * Check if wizard is completed.
	 *
	 * @return bool
	 */
	public static function is_completed() {
		// 1. If wizard is actively in progress, it is NOT completed.
		if ( self::is_wizard_request() ) {
			return false;
		}

		// 2. If site already has an existing setup or connected account, it is ALWAYS completed.
		if ( self::has_existing_setup() ) {
			$completed = self::get_opt( self::COMPLETED_OPTION, null );
			if ( 1 !== (int) $completed ) {
				self::mark_completed();
			}
			return true;
		}

		// 3. If wizard was marked completed (1), return true.
		$completed = self::get_opt( self::COMPLETED_OPTION, null );
		if ( 1 === (int) $completed ) {
			return true;
		}

		// 4. Otherwise (fresh site with no existing setup), return false so wizard runs.
		return false;
	}

	/**
	 * Mark wizard as completed.
	 *
	 * @return bool
	 */
	public static function mark_completed() {
		delete_transient( 'wpsslc_wizard_in_progress' );
		self::delete_opt( self::STATE_OPTION );
		return self::update_opt( self::COMPLETED_OPTION, 1 );
	}

	/**
	 * Initialize setup wizard state.
	 */
	public static function initialize() {
		if ( self::is_wizard_request() ) {
			self::keep_in_progress();
			return;
		}

		if ( self::has_existing_setup() ) {
			self::mark_completed();
			return;
		}

		self::keep_in_progress();
		$completed = self::get_opt( self::COMPLETED_OPTION, null );
		if ( null === $completed ) {
			self::update_opt( self::COMPLETED_OPTION, 0 );
		}
	}

	/**
	 * Reset wizard.
	 *
	 * @return bool
	 */
	public static function reset() {
		delete_transient( 'wpsslc_wizard_in_progress' );
		self::update_opt( self::COMPLETED_OPTION, 0 );
		return self::update_opt( self::STATE_OPTION, array(
			'current_step'     => 'api',
			'selected_form_id' => 0,
		) );
	}
}
