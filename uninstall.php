<?php
/**
 * Uninstall routine.
 *
 * Runs when the plugin is deleted from the Plugins screen. It removes the
 * plugin's own settings and cached state.
 *
 * Submitted form entries are deliberately left alone: the `wpssc_form_entry`
 * table holds the site owner's own data, and deleting a plugin should not
 * silently destroy it. Remove that table by hand if it is no longer wanted.
 *
 * @package contactsheets-lite
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete this plugin's options and transients for the current site.
 *
 * @return void
 */
function wpsslc_uninstall_cleanup_site() {
	global $wpdb;

	$options = array(
		'wpssc_database_updated',
		'wpssc_google_accessToken',
		'wpssc_google_account_email',
		'wpssc_google_settings',
		'wpssc_installation_id',
		'wpssc_oauth_mode',
		'wpssc_table_created',
		'wpssc_setup_wizard_state',
		'wpssc_setup_wizard_completed',
		'wpsslc_active_coming_soon_time',
		'wpsslc_active_time',
		'wpsslc_coming_soon_dismiss',
		'wpsslc_review_dismiss',
		'active_wpsslc',
	);

	foreach ( $options as $option ) {
		delete_option( $option );
	}

	$transients = array(
		'wpssc_oauth_state',
		'wpsslc_setup_wizard_redirect',
		'wpsslc_wizard_in_progress',
	);

	foreach ( $transients as $transient ) {
		delete_transient( $transient );
	}

	// Per-form options are named with the form ID appended, so they have to be
	// looked up by prefix rather than listed.
	$prefixes = array( 'wpssc_form_columns_', 'wpssc_form_entry_' );

	foreach ( $prefixes as $prefix ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off uninstall cleanup; no caching layer to use.
		$names = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( $prefix ) . '%'
			)
		);

		foreach ( $names as $name ) {
			delete_option( $name );
		}
	}
}

/**
 * Delete this plugin's network-wide options.
 *
 * @return void
 */
function wpsslc_uninstall_cleanup_network() {
	$site_options = array(
		'wpsslc_active_coming_soon_time',
		'wpsslc_active_time',
		'wpsslc_coming_soon_dismiss',
		'wpsslc_review_dismiss',
		'wpssc_setup_wizard_state',
		'wpssc_setup_wizard_completed',
	);

	foreach ( $site_options as $site_option ) {
		delete_site_option( $site_option );
	}
}

if ( is_multisite() ) {
	$wpsslc_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $wpsslc_site_ids as $wpsslc_site_id ) {
		switch_to_blog( $wpsslc_site_id );
		wpsslc_uninstall_cleanup_site();
		restore_current_blog();
	}

	wpsslc_uninstall_cleanup_network();
} else {
	wpsslc_uninstall_cleanup_site();
}
