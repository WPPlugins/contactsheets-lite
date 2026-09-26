<?php
/**
 * Setup Wizard AJAX Handlers
 *
 * @package contactsheets-lite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class WPSSLC_Setup_Wizard_AJAX {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$actions = array(
			'save_api',
			'save_api_direct',
			'reset_api',
			'setup_db',
			'save_form',
			'save_mapping',
			'save_settings',
			'run_test',
			'complete',
			'get_sheets',
			'get_tabs',
		);

		foreach ( $actions as $action ) {
			add_action( 'wp_ajax_wpsslc_setup_wizard_' . $action, array( $this, $action ) );
		}
	}

	/**
	 * Capability check helper.
	 *
	 * The nonce is verified by each handler's own check_ajax_referer() call
	 * rather than here, because WordPress.Security.NonceVerification only
	 * recognises verification within the calling function's own scope.
	 */
	private function verify_request() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'contactsheets-lite' ) ) );
		}
	}

	/**
	 * Step 1: Save Google API Client ID / Secret and return auth URL.
	 */
	public function save_api() {
		check_ajax_referer( 'wpsslc_setup_wizard_nonce', 'nonce' );
		$this->verify_request();

		$client_id     = isset( $_POST['client_id'] ) ? sanitize_text_field( wp_unslash( $_POST['client_id'] ) ) : '';
		$client_secret = isset( $_POST['client_secret'] ) ? sanitize_text_field( wp_unslash( $_POST['client_secret'] ) ) : '';

		if ( empty( $client_id ) || empty( $client_secret ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Client ID and Client Secret are required.', 'contactsheets-lite' ) ) );
		}

		$google_api = WPSSLC_Plugin_Settings::wpsslc_google_api();
		
		// Update mode to legacy
		update_option( 'wpssc_oauth_mode', 'legacy' );

		// Reset/Clear old tokens
		$google_api->wpsslc_update_option( 'wpssc_google_accessToken', '' );

		// Save credentials
		$wpsslc_google_settings = array( $client_id, $client_secret, '' );
		$google_api->wpsslc_update_option( 'wpssc_google_settings', $wpsslc_google_settings );

		// Generate auth URL
		$auth_url = $google_api->getClient( 0 );

		if ( ! empty( $_POST['is_wizard'] ) ) {
			$is_wizard = true;
		} elseif ( ! empty( $_POST['from_settings'] ) ) {
			$is_wizard = false;
		} else {
			$referer   = wp_get_referer();
			$is_wizard = $referer && ( strpos( $referer, 'wizard=' ) !== false || strpos( $referer, 'step=' ) !== false ) && strpos( $referer, 'tab=' ) === false;
		}

		if ( filter_var( $auth_url, FILTER_VALIDATE_URL ) ) {
			if ( $is_wizard ) {
				// Update step state
				WPSSLC_Setup_Wizard_State::update_state( array(
					'current_step' => 'api',
				) );
			}

			wp_send_json_success( array(
				'auth_url' => $auth_url,
			) );
		} else {
			wp_send_json_error( array(
				'message' => esc_html__( 'Failed to generate Google auth URL. Please check your credentials.', 'contactsheets-lite' ),
			) );
		}
	}

	/**
	 * Step 1: Save Direct Mode redirect and return auth URL.
	 */
	public function save_api_direct() {
		check_ajax_referer( 'wpsslc_setup_wizard_nonce', 'nonce' );
		$this->verify_request();

		$google_api = WPSSLC_Plugin_Settings::wpsslc_google_api();

		// Update mode to direct
		update_option( 'wpssc_oauth_mode', 'direct' );

		// Reset/Clear old settings and tokens
		$google_api->wpsslc_update_option( 'wpssc_google_accessToken', '' );
		$google_api->wpsslc_update_option( 'wpssc_google_settings', array( '', '', '' ) );

		if ( ! empty( $_POST['is_wizard'] ) ) {
			$is_wizard = true;
		} elseif ( ! empty( $_POST['from_settings'] ) ) {
			$is_wizard = false;
		} else {
			$referer   = wp_get_referer();
			$is_wizard = $referer && ( strpos( $referer, 'wizard=' ) !== false || strpos( $referer, 'step=' ) !== false ) && strpos( $referer, 'tab=' ) === false;
		}
		$auth_url = $google_api->start_direct_connection( $is_wizard );

		if ( is_wp_error( $auth_url ) ) {
			wp_send_json_error( array(
				'message' => $auth_url->get_error_message(),
			) );
		}

		if ( filter_var( $auth_url, FILTER_VALIDATE_URL ) ) {
			if ( $is_wizard ) {
				WPSSLC_Setup_Wizard_State::update_state( array(
					'current_step' => 'api',
				) );
			}

			wp_send_json_success( array(
				'auth_url' => $auth_url,
			) );
		} else {
			wp_send_json_error( array(
				'message' => esc_html__( 'Failed to generate Google direct auth URL.', 'contactsheets-lite' ),
			) );
		}
	}

	/**
	 * Step 1: Reset/Restart Google API Credentials.
	 */
	public function reset_api() {
		check_ajax_referer( 'wpsslc_setup_wizard_nonce', 'nonce' );
		$this->verify_request();

		$google_api = WPSSLC_Plugin_Settings::wpsslc_google_api();
		$google_api->disconnect_site();

		// Reset token and options
		$google_api->wpsslc_update_option( 'wpssc_google_accessToken', '' );
		$google_api->wpsslc_update_option( 'wpssc_google_settings', array( '', '', '' ) );

		// Clear connection mode and email cache
		delete_option( 'wpssc_oauth_mode' );
		delete_option( 'wpssc_google_account_email' );

		// Reset setup wizard state so everything is clean
		$referer = wp_get_referer();
		$from_settings = ! empty( $_POST['from_settings'] ) || ( $referer && ( strpos( $referer, 'tab=' ) !== false || strpos( $referer, 'step=' ) === false ) );

		if ( $from_settings ) {
			// Keep setup completed status but reset current step state
			WPSSLC_Setup_Wizard_State::update_state( array(
				'current_step'     => 'api',
				'selected_form_id' => 0,
			) );
		} else {
			// Perform full reset including removing the completed flag
			WPSSLC_Setup_Wizard_State::reset();
		}

		wp_send_json_success( array(
			'message' => esc_html__( 'Credentials reset successfully.', 'contactsheets-lite' ),
		) );
	}

	/**
	 * Step 2: Set up Database Table.
	 */
	public function setup_db() {
		check_ajax_referer( 'wpsslc_setup_wizard_nonce', 'nonce' );
		$this->verify_request();

		global $wpdb;
		$table_name = $wpdb->prefix . 'wpssc_form_entry';

		// Trigger database creation
		delete_option( 'wpssc_table_created' );
		WPSSLC_Plugin_Settings::wpssc_cf7_create_entry_table();

		// Double check if database exists
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Runtime schema verification check
		$table_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) === $table_name;

		if ( $table_exists ) {
			WPSSLC_Setup_Wizard_State::update_state( array(
				'current_step' => 'form',
			) );
			wp_send_json_success( array(
				'message'      => esc_html__( 'Database configured successfully!', 'contactsheets-lite' ),
				'redirect_url' => admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&step=form&wizard=1' ),
			) );
		} else {
			wp_send_json_error( array(
				'message' => esc_html__( 'Failed to create database tables. Please verify database permissions.', 'contactsheets-lite' ),
			) );
		}
	}

	/**
	 * Fetch Spreadsheet Listing.
	 */
	public function get_sheets() {
		check_ajax_referer( 'wpsslc_setup_wizard_nonce', 'nonce' );
		$this->verify_request();

		$google_api = WPSSLC_Plugin_Settings::wpsslc_google_api();
		try {
			$sheets = $google_api->get_spreadsheet_listing();
			wp_send_json_success( array(
				'sheets' => $sheets,
			) );
		} catch ( \Exception $e ) {
			$raw_msg   = $e->getMessage();
			$error_msg = $raw_msg;
			$start     = strpos( $raw_msg, '{' );
			$end       = strrpos( $raw_msg, '}' );
			if ( false !== $start && false !== $end ) {
				$decoded = json_decode( substr( $raw_msg, $start, $end - $start + 1 ), true );
				if ( isset( $decoded['error']['message'] ) ) {
					$error_msg = $decoded['error']['message'];
				}
			}
			wp_send_json_error( array(
				'message' => $error_msg,
			) );
		}
	}

	/**
	 * Fetch worksheet tabs listing.
	 */
	public function get_tabs() {
		check_ajax_referer( 'wpsslc_setup_wizard_nonce', 'nonce' );
		$this->verify_request();

		$spreadsheet_id = isset( $_POST['spreadsheet_id'] ) ? sanitize_text_field( wp_unslash( $_POST['spreadsheet_id'] ) ) : '';
		if ( empty( $spreadsheet_id ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Spreadsheet ID is required.', 'contactsheets-lite' ) ) );
		}

		$google_api = WPSSLC_Plugin_Settings::wpsslc_google_api();
		try {
			$response = $google_api->get_sheet_listing( $spreadsheet_id );
			$tabs     = $google_api->get_sheet_list( $response );
			wp_send_json_success( array(
				'tabs' => array_keys( $tabs ),
			) );
		} catch ( \Exception $e ) {
			$raw_msg   = $e->getMessage();
			$error_msg = $raw_msg;

			// Clean up and parse JSON error message if returned from Google SDK
			$start = strpos( $raw_msg, '{' );
			$end   = strrpos( $raw_msg, '}' );
			if ( false !== $start && false !== $end ) {
				$decoded = json_decode( substr( $raw_msg, $start, $end - $start + 1 ), true );
				if ( isset( $decoded['error']['message'] ) ) {
					$error_msg = $decoded['error']['message'];
				}
				if ( isset( $decoded['error']['code'] ) && 404 === intval( $decoded['error']['code'] ) ) {
					$error_msg = esc_html__( 'The selected Google Spreadsheet could not be found. Please select a valid spreadsheet from your Google Drive.', 'contactsheets-lite' );
				}
			}

			// If Google Sheets API is disabled, provide helpful message
			if ( false !== stripos( $raw_msg, 'sheets.googleapis.com' ) || false !== stripos( $raw_msg, 'accessNotConfigured' ) || false !== stripos( $raw_msg, 'SERVICE_DISABLED' ) ) {
				$error_msg = sprintf(
					wp_kses_post(
						/* translators: %s: Google Sheets API settings documentation link */
						__( 'Error: Access not Configured - Please enable Google Sheets API and Google Drive API. Follow the %s to enable APIs.', 'contactsheets-lite' )
					),
					'<a target="_blank" rel="noopener noreferrer" href="' . esc_url( 'https://docs.wpsyncsheets.com/wpssc-google-sheets-api-settings/' ) . '" style="color:#721c24;text-decoration:underline;font-weight:bold;">' . esc_html__( 'Google Sheets API Settings documentation', 'contactsheets-lite' ) . '</a>'
				);
			}

			wp_send_json_error( array(
				'message' => $error_msg,
			) );
		}
	}

	/**
	 * Step 3: Save Form settings & sheets config.
	 */
	public function save_form() {
		check_ajax_referer( 'wpsslc_setup_wizard_nonce', 'nonce' );
		$this->verify_request();

		$form_id        = isset( $_POST['form_id'] ) ? intval( $_POST['form_id'] ) : 0;
		$spreadsheet_selection = isset( $_POST['spreadsheet_selection'] ) ? sanitize_text_field( wp_unslash( $_POST['spreadsheet_selection'] ) ) : 'new';
		$spreadsheet_id = isset( $_POST['spreadsheet_id'] ) ? sanitize_text_field( wp_unslash( $_POST['spreadsheet_id'] ) ) : '';
		$sheet_name     = isset( $_POST['sheet_name'] ) ? sanitize_text_field( wp_unslash( $_POST['sheet_name'] ) ) : '';

		$new_spreadsheet_name = isset( $_POST['new_spreadsheet_name'] ) ? sanitize_text_field( wp_unslash( $_POST['new_spreadsheet_name'] ) ) : '';
		$new_sheet_name       = isset( $_POST['new_sheet_name'] ) ? sanitize_text_field( wp_unslash( $_POST['new_sheet_name'] ) ) : '';

		if ( 'existing' === $spreadsheet_selection && 'new' === $sheet_name && isset( $_POST['new_sheet_name_existing'] ) ) {
			$new_sheet_name = sanitize_text_field( wp_unslash( $_POST['new_sheet_name_existing'] ) );
		}

		if ( ! $form_id ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please select a valid form.', 'contactsheets-lite' ) ) );
		}

		$google_api = WPSSLC_Plugin_Settings::wpsslc_google_api();

		try {
			if ( 'new' === $spreadsheet_selection ) {
				if ( empty( $new_spreadsheet_name ) || empty( $new_sheet_name ) ) {
					wp_send_json_error( array( 'message' => esc_html__( 'New spreadsheet name and sheet name are required.', 'contactsheets-lite' ) ) );
				}

				// Create Spreadsheet
				$requestbody = $google_api->newspreadsheetobject( $new_spreadsheet_name, $new_sheet_name );
				$response = $google_api->createspreadsheet( $requestbody );
				
				$created_id = is_object( $response ) && isset( $response->spreadsheetId ) ? $response->spreadsheetId : ( isset( $response['spreadsheetId'] ) ? $response['spreadsheetId'] : '' );

				if ( empty( $created_id ) ) {
					wp_send_json_error( array( 'message' => esc_html__( 'Failed to create a new spreadsheet. Please try again.', 'contactsheets-lite' ) ) );
				}

				$spreadsheet_id = $created_id;
				$sheet_name     = $new_sheet_name;
			} elseif ( 'new' === $sheet_name ) {
				if ( empty( $new_sheet_name ) ) {
					wp_send_json_error( array( 'message' => esc_html__( 'New sheet name is required.', 'contactsheets-lite' ) ) );
				}

				$param = array(
					'spreadsheetid' => $spreadsheet_id,
					'sheetname'     => $new_sheet_name,
				);

				// Check if a sheet tab with this name already exists in the spreadsheet
				if ( class_exists( 'WPSSLC_Service' ) && WPSSLC_Service::wpsslc_check_existing_sheet( $param ) ) {
					wp_send_json_error( array(
						'message' => sprintf(
							/* translators: %s: sheet tab name */
							esc_html__( 'A sheet tab named "%s" already exists in this spreadsheet. Please enter another name or select it from the "Select Sheet Tab" dropdown above.', 'contactsheets-lite' ),
							$new_sheet_name
						),
					) );
				}

				// Create new Sheet tab in existing spreadsheet
				$google_api->newsheetobject( $param );
				$sheet_name = $new_sheet_name;
			}

			if ( empty( $spreadsheet_id ) || empty( $sheet_name ) ) {
				wp_send_json_error( array( 'message' => esc_html__( 'Spreadsheet and Sheet must be configured.', 'contactsheets-lite' ) ) );
			}

			// Update form post metadata
			$cf_settings = array(
				'spreadsheetname' => $spreadsheet_id,
				'sheetname'       => $sheet_name,
			);
			update_post_meta( $form_id, 'wpssc_cf_settings', $cf_settings );
			update_post_meta( $form_id, 'wpssc_all_settings', 'yes' );

			WPSSLC_Setup_Wizard_State::keep_in_progress();

			// Save state
			WPSSLC_Setup_Wizard_State::update_state( array(
				'current_step'     => 'mapping',
				'selected_form_id' => $form_id,
			) );

			wp_send_json_success( array(
				'message'      => esc_html__( 'Form configuration saved successfully!', 'contactsheets-lite' ),
				'redirect_url' => admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&step=mapping&wizard=1' ),
			) );

		} catch ( \Exception $e ) {
			$raw_msg   = $e->getMessage();
			$error_msg = $raw_msg;

			// Clean up and parse JSON error message if returned from Google SDK
			$start = strpos( $raw_msg, '{' );
			$end   = strrpos( $raw_msg, '}' );
			if ( false !== $start && false !== $end ) {
				$decoded = json_decode( substr( $raw_msg, $start, $end - $start + 1 ), true );
				if ( isset( $decoded['error']['message'] ) ) {
					$error_msg = preg_replace( '/^Invalid requests\[\d+\]\.[a-zA-Z]+:\s*/', '', $decoded['error']['message'] );
				}
			}

			wp_send_json_error( array(
				'message' => $error_msg,
			) );
		}
	}

	/**
	 * Step 4: Save Field mapping and update Google Sheet headers.
	 */
	public function save_mapping() {
		check_ajax_referer( 'wpsslc_setup_wizard_nonce', 'nonce' );
		$this->verify_request();

		$form_id      = isset( $_POST['form_id'] ) ? intval( $_POST['form_id'] ) : 0;

		if ( ! $form_id ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid Form ID.', 'contactsheets-lite' ) ) );
		}

		$google_api = WPSSLC_Plugin_Settings::wpsslc_google_api();
		$form_data  = $google_api->wpsslc_option( 'wpssc_cf_settings', '', $form_id );
		
		$spreadsheet_id = isset( $form_data[0]['spreadsheetname'] ) ? $form_data[0]['spreadsheetname'] : '';
		$sheet_name     = isset( $form_data[0]['sheetname'] ) ? $form_data[0]['sheetname'] : '';

		if ( empty( $spreadsheet_id ) || empty( $sheet_name ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Form must be configured with a spreadsheet and sheet first.', 'contactsheets-lite' ) ) );
		}

		// Prepare database structures
		$mapping_settings = array();
		$active_headers   = array();
		$headers_row      = array();

		$total_fields = isset( $_POST['wpsslc_total_mapping_fields'] ) ? intval( $_POST['wpsslc_total_mapping_fields'] ) : 0;
		$active_selectable_count = 0;

		for ( $i = 0; $i < $total_fields; $i++ ) {
			if ( isset( $_POST['header_value_' . $i] ) && isset( $_POST['header_shortcode_' . $i] ) ) {
				$shortcode = sanitize_text_field( wp_unslash( $_POST['header_shortcode_' . $i] ) );
				$value     = sanitize_text_field( wp_unslash( $_POST['header_value_' . $i] ) );

				if ( empty( $value ) ) {
					continue;
				}

				// Normalize default shortcodes to match settings page logic
				if ( 'IP Address' === $shortcode || 'Page URL' === $shortcode || 'Submission Date' === $shortcode || 'Submission Time' === $shortcode ) {
					$shortcode = strtolower( str_replace( ' ', '-', $shortcode ) );
				}

				$mapping_settings[ $shortcode ] = $value;

				if ( 'entry-id' === $shortcode || isset( $_POST['active_header_value_' . $i] ) ) {
					$active_headers[ $shortcode ] = 1;
					$headers_row[]                = $value;
					if ( 'entry-id' !== $shortcode ) {
						$active_selectable_count++;
					}
				}
			}
		}

		// Save post metadata
		update_post_meta( $form_id, 'field_mapping_settings', $mapping_settings );
		update_post_meta( $form_id, 'wpssc_active_headers', $active_headers );

		try {
			// Update headers row on Google Sheet (at A1 range)
			// Pad with empty strings up to total_fields to clear any trailing columns in Google Sheets
			$padded_row  = ( $total_fields > count( $headers_row ) ) ? array_pad( $headers_row, $total_fields, '' ) : $headers_row;
			$range       = \ContactsheetsLite\WPSSLC_Google_API_Functions::wpsslc_quote_sheet_name( $sheet_name ) . '!A1';
			$values      = array( $padded_row );
			$requestbody = $google_api->valuerangeobject( $values );
			$params      = array( 'valueInputOption' => 'RAW' );

			$param    = $google_api->setparamater( $spreadsheet_id, $range, $requestbody, $params );
			$response = $google_api->updateentry( $param );

			// Save state
			WPSSLC_Setup_Wizard_State::update_state( array(
				'current_step' => 'settings',
			) );

			wp_send_json_success( array(
				'message'      => esc_html__( 'Field mapping configured successfully and sheet headers updated!', 'contactsheets-lite' ),
				'redirect_url' => admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&step=settings&wizard=1' ),
			) );

		} catch ( Exception $e ) {
			wp_send_json_error( array(
				/* translators: %s: Google API error message */
				'message' => sprintf( esc_html__( 'Google API Error: %s', 'contactsheets-lite' ), $e->getMessage() ),
			) );
		}
	}

	/**
	 * Step 5: Save Settings (Freeze Header, Save to DB).
	 */
	public function save_settings() {
		check_ajax_referer( 'wpsslc_setup_wizard_nonce', 'nonce' );
		$this->verify_request();

		$form_id           = isset( $_POST['form_id'] ) ? intval( $_POST['form_id'] ) : 0;
		$freeze_header_raw = isset( $_POST['freeze_header'] ) ? sanitize_text_field( wp_unslash( $_POST['freeze_header'] ) ) : '';
		$is_freeze         = ( 'yes' === $freeze_header_raw || '1' === $freeze_header_raw || 1 === $freeze_header_raw );
		$freeze_meta_value = $is_freeze ? 'yes' : '';
		$freeze_api_value  = $is_freeze ? 1 : 0;
		$db_save           = isset( $_POST['db_save'] ) ? sanitize_text_field( wp_unslash( $_POST['db_save'] ) ) : 'no';

		if ( ! $form_id ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid Form ID.', 'contactsheets-lite' ) ) );
		}

		update_post_meta( $form_id, 'freeze_header', $freeze_meta_value );
		update_post_meta( $form_id, 'wpssc_enable_db_save', $db_save );

		$google_api = WPSSLC_Plugin_Settings::wpsslc_google_api();
		$form_data  = $google_api->wpsslc_option( 'wpssc_cf_settings', '', $form_id );
		
		$spreadsheet_id = isset( $form_data[0]['spreadsheetname'] ) ? $form_data[0]['spreadsheetname'] : '';
		$sheet_name     = isset( $form_data[0]['sheetname'] ) ? $form_data[0]['sheetname'] : '';

		// Freeze headers inside Google Sheets
		if ( ! empty( $spreadsheet_id ) && ! empty( $sheet_name ) ) {
			try {
				$response = $google_api->get_sheet_listing( $spreadsheet_id );
				if ( ! empty( $response ) && method_exists( $response, 'getSheets' ) ) {
					foreach ( $response->getSheets() as $sheet_obj ) {
						if ( method_exists( $sheet_obj, 'getProperties' ) ) {
							$properties = $sheet_obj->getProperties();
							if ( is_object( $properties ) ) {
								$title    = method_exists( $properties, 'getTitle' ) ? (string) $properties->getTitle() : '';
								$sheet_id = method_exists( $properties, 'getSheetId' ) ? $properties->getSheetId() : null;

								if ( $title === $sheet_name && null !== $sheet_id ) {
									$requestbody = $google_api->freezeobject( $sheet_id, $freeze_api_value );
									$requestobject = array(
										'spreadsheetid' => $spreadsheet_id,
										'requestbody'   => $requestbody,
									);
									$google_api->formatsheet( $requestobject );
									break;
								}
							}
						}
					}
				}
			} catch ( Exception $e ) {
				// Prevent halting wizard on freeze headers error
			}
		}

		// Save state
		WPSSLC_Setup_Wizard_State::update_state( array(
			'current_step' => 'testing',
		) );

		wp_send_json_success( array(
			'message'      => esc_html__( 'Settings saved successfully!', 'contactsheets-lite' ),
			'redirect_url' => admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&step=testing&wizard=1' ),
		) );
	}

	/**
	 * Step 6: Test operation (Append sample row).
	 */
	public function run_test() {
		check_ajax_referer( 'wpsslc_setup_wizard_nonce', 'nonce' );
		$this->verify_request();

		$form_id = isset( $_POST['form_id'] ) ? intval( $_POST['form_id'] ) : 0;
		if ( ! $form_id ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid Form ID.', 'contactsheets-lite' ) ) );
		}

		$google_api = WPSSLC_Plugin_Settings::wpsslc_google_api();
		$form_data  = $google_api->wpsslc_option( 'wpssc_cf_settings', '', $form_id );
		
		$spreadsheet_id = isset( $form_data[0]['spreadsheetname'] ) ? $form_data[0]['spreadsheetname'] : '';
		$sheet_name     = isset( $form_data[0]['sheetname'] ) ? $form_data[0]['sheetname'] : '';

		if ( empty( $spreadsheet_id ) || empty( $sheet_name ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Google Spreadsheet connection details missing.', 'contactsheets-lite' ) ) );
		}

		$active_headers = $google_api->wpsslc_option( 'wpssc_active_headers', '', $form_id );
		if ( empty( $active_headers ) || ! is_array( $active_headers ) || empty( $active_headers[0] ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Sheet headers have not been configured yet.', 'contactsheets-lite' ) ) );
		}

		$headers  = array_keys( $active_headers[0] );
		$test_row = array();

		foreach ( $headers as $header_key ) {
			$lower_key = strtolower( $header_key );
			if ( 'entry-id' === $lower_key ) {
				$test_row[] = 'TEST-101';
			} elseif ( 'submission-date' === $lower_key ) {
				$test_row[] = gmdate( 'Y-m-d' );
			} elseif ( 'submission-time' === $lower_key ) {
				$test_row[] = gmdate( 'H:i:s' );
			} elseif ( 'ip-address' === $lower_key ) {
				$test_row[] = '127.0.0.1';
			} elseif ( 'page-url' === $lower_key ) {
				$test_row[] = site_url();
			} else {
				$test_row[] = 'Test sync: ' . $header_key;
			}
		}

		try {
			$range       = \ContactsheetsLite\WPSSLC_Google_API_Functions::wpsslc_quote_sheet_name( $sheet_name ) . '!A1';
			$values      = array( $test_row );
			$requestbody = $google_api->valuerangeobject( $values );
			$params      = array( 'valueInputOption' => 'RAW' );

			$param    = $google_api->setparamater( $spreadsheet_id, $range, $requestbody, $params );
			$response = $google_api->append_entry( $google_api->get_client_object(), $param );

			// Update state
			WPSSLC_Setup_Wizard_State::update_state( array(
				'current_step' => 'complete',
			) );

			$spreadsheet_url = ! empty( $spreadsheet_id ) ? 'https://docs.google.com/spreadsheets/d/' . $spreadsheet_id . '/edit' : '';

			wp_send_json_success( array(
				'message'         => esc_html__( 'Test row appended successfully! Google Sheets sync is functional.', 'contactsheets-lite' ),
				'test_item'       => esc_html__( 'Contact Form 7 Test Entry Row', 'contactsheets-lite' ),
				'spreadsheet_url' => $spreadsheet_url,
			) );

		} catch ( Exception $e ) {
			wp_send_json_error( array(
				/* translators: %s: Error message */
				'message' => sprintf( esc_html__( 'Failed to write test row to Google Sheet: %s', 'contactsheets-lite' ), $e->getMessage() ),
			) );
		}
	}

	/**
	 * Step 7: Finalize wizard completion.
	 */
	public function complete() {
		check_ajax_referer( 'wpsslc_setup_wizard_nonce', 'nonce' );
		$this->verify_request();

		WPSSLC_Setup_Wizard_State::mark_completed();

		wp_send_json_success( array(
			'message' => esc_html__( 'Setup Wizard completed!', 'contactsheets-lite' ),
		) );
	}
}

// Instantiate.
new WPSSLC_Setup_Wizard_AJAX();
