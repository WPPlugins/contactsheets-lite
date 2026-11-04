<?php
/**
 * Setup Wizard main class
 *
 * @package contactsheets-lite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class WPSSLC_Setup_Wizard {

	/**
	 * Instance of this class.
	 *
	 * @var WPSSLC_Setup_Wizard
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Include state manager.
		require_once plugin_dir_path( __FILE__ ) . 'class-wpsslc-setup-wizard-state.php';
		// Include AJAX handlers.
		require_once plugin_dir_path( __FILE__ ) . 'class-wpsslc-setup-wizard-ajax.php';

		add_action( 'admin_init', array( $this, 'maybe_init_wizard' ), 1 );
		add_action( 'admin_init', array( $this, 'handle_wizard_actions' ), 5 );
		add_action( 'admin_init', array( $this, 'handle_activation_redirect' ) );
		add_action( 'admin_init', array( $this, 'handle_oauth_callback' ), 9 ); // Run before parent OAuth code
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * If existing setup exists, mark wizard completed and delete redirect transient.
	 * Skip while the wizard is actively in progress so Step 2+ can continue.
	 */
	public function maybe_init_wizard() {
		if ( wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		if ( class_exists( 'WPSSLC_Setup_Wizard_State' ) && WPSSLC_Setup_Wizard_State::is_wizard_request() ) {
			return;
		}

		if ( class_exists( 'WPSSLC_Setup_Wizard_State' ) && WPSSLC_Setup_Wizard_State::has_existing_setup() ) {
			delete_transient( 'wpsslc_setup_wizard_redirect' );
			$completed = get_option( WPSSLC_Setup_Wizard_State::COMPLETED_OPTION, null );
			if ( 1 !== (int) $completed ) {
				WPSSLC_Setup_Wizard_State::mark_completed();
			}
		}
	}

	/**
	 * Early intercept for wizard exit/reset parameters.
	 */
	public function handle_wizard_actions() {
		if ( wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( 'wpsyncsheets-for-contact-form-7' === sanitize_key( WPSSLC_Setup_Wizard_State::get_query_arg( 'page' ) ) ) {
			if ( '' !== WPSSLC_Setup_Wizard_State::get_query_arg( 'exit_wizard' ) ) {
				delete_transient( 'wpsslc_wizard_in_progress' );
				WPSSLC_Setup_Wizard_State::mark_completed();
				wp_safe_redirect( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7' ) );
				exit;
			}

			if ( '' !== WPSSLC_Setup_Wizard_State::get_query_arg( 'reset_wizard' ) ) {
				delete_transient( 'wpsslc_wizard_in_progress' );
				WPSSLC_Setup_Wizard_State::reset();
				$google_api = WPSSLC_Plugin_Settings::wpsslc_google_api();
				$google_api->wpsslc_update_option( 'wpssc_google_accessToken', '' );
				$google_api->wpsslc_update_option( 'wpssc_google_settings', array( '', '', '' ) );
				delete_option( 'wpssc_google_account_email' );
				delete_option( 'wpssc_oauth_mode' );
				wp_safe_redirect( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&wizard=1' ) );
				exit;
			}
		}
	}

	/**
	 * Handle redirect on activation.
	 */
	public function handle_activation_redirect() {
		if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Ensure existing setups are never redirected
		if ( class_exists( 'WPSSLC_Setup_Wizard_State' ) && WPSSLC_Setup_Wizard_State::has_existing_setup() ) {
			delete_transient( 'wpsslc_setup_wizard_redirect' );
			return;
		}

		if ( get_transient( 'wpsslc_setup_wizard_redirect' ) ) {
			delete_transient( 'wpsslc_setup_wizard_redirect' );

			if ( ! WPSSLC_Setup_Wizard_State::is_completed() ) {
				wp_safe_redirect( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&wizard=1' ) );
				exit;
			}
		}
	}

	/**
	 * Intercept OAuth code callback if redirecting to main plugin page.
	 */
	public function handle_oauth_callback() {
		if ( wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle direct OAuth error returns (e.g. user clicked Cancel on Google consent screen).
		$error_code = WPSSLC_Setup_Wizard_State::get_query_arg( 'error' );
		if ( '' !== $error_code && 'wpsyncsheets-for-contact-form-7' === sanitize_key( WPSSLC_Setup_Wizard_State::get_query_arg( 'page' ) ) ) {
			$state_param = WPSSLC_Setup_Wizard_State::get_query_arg( 'state' );

			$url_safe_state = str_replace( array( '-', '_' ), array( '+', '/' ), $state_param );
			$mod4           = strlen( $url_safe_state ) % 4;
			if ( $mod4 ) {
				$url_safe_state .= substr( '====', $mod4 );
			}
			$decoded_state = json_decode( base64_decode( $url_safe_state ), true );
			$return_url    = ( is_array( $decoded_state ) && isset( $decoded_state['return_url'] ) ) ? $decoded_state['return_url'] : '';

			$wizard_param = WPSSLC_Setup_Wizard_State::get_query_arg( 'wizard' );
			$has_tab      = ( strpos( $return_url, 'tab=' ) !== false ) || ( '' !== WPSSLC_Setup_Wizard_State::get_query_arg( 'tab' ) );
			$is_wizard    = ! $has_tab && ( '1' === $wizard_param || ( strpos( $return_url, 'wizard=1' ) !== false ) );

			if ( $is_wizard && ( '' === $wizard_param || '' === WPSSLC_Setup_Wizard_State::get_query_arg( 'step' ) ) ) {
				wp_safe_redirect( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&step=api&wizard=1&error=' . urlencode( $error_code ) ) );
				exit;
			}
		}

		// Incoming OAuth 2.0 redirect from Google; verified via the OAuth state transient below.
		$code = WPSSLC_Setup_Wizard_State::get_query_arg( 'code' );
		if ( '' !== $code && 'wpsyncsheets-for-contact-form-7' === sanitize_key( WPSSLC_Setup_Wizard_State::get_query_arg( 'page' ) ) ) {
			$google_api = WPSSLC_Plugin_Settings::wpsslc_google_api();

			// Direct Mode Callback Verification
			$state_param = WPSSLC_Setup_Wizard_State::get_query_arg( 'state' );
			$saved_state = get_transient( 'wpssc_oauth_state' );

			// Check if state is base64 encoded JSON
			$url_safe_state = str_replace( array( '-', '_' ), array( '+', '/' ), $state_param );
			$mod4 = strlen( $url_safe_state ) % 4;
			if ( $mod4 ) {
				$url_safe_state .= substr( '====', $mod4 );
			}
			$decoded_state   = json_decode( base64_decode( $url_safe_state ), true );
			$incoming_secret = ( is_array( $decoded_state ) && isset( $decoded_state['state'] ) ) ? $decoded_state['state'] : $state_param;
			$return_url      = ( is_array( $decoded_state ) && isset( $decoded_state['return_url'] ) ) ? $decoded_state['return_url'] : '';
			$has_tab         = ( strpos( $return_url, 'tab=' ) !== false ) || ( '' !== WPSSLC_Setup_Wizard_State::get_query_arg( 'tab' ) );
			$is_wizard       = ! $has_tab && ( '1' === WPSSLC_Setup_Wizard_State::get_query_arg( 'wizard' ) || ( strpos( $return_url, 'wizard=1' ) !== false ) );

			if ( ! empty( $state_param ) ) {
				// Direct Mode Callback Verification
				if ( ! empty( $saved_state ) && ( $incoming_secret === $saved_state || $state_param === $saved_state ) ) {
					delete_transient( 'wpssc_oauth_state' );

					// Exchange the one-time exchange code on the central server and save the connection
					$error = self::complete_direct_exchange( $code );

					if ( '' !== $error ) {
						$redirect_tab = $is_wizard ? '&step=api&wizard=1' : ( WPSSLC_Setup_Wizard_State::is_completed() ? '&tab=wpsslc-nav-googleapi' : '&step=api&wizard=1' );
						wp_safe_redirect( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7' . $redirect_tab . '&error=' . urlencode( $error ) ) );
						exit;
					}

					// Successfully connected
					wp_safe_redirect( self::after_connection_url( $is_wizard ) );
					exit;
				} else {
					$redirect_tab = $is_wizard ? '&step=api&wizard=1' : ( WPSSLC_Setup_Wizard_State::is_completed() ? '&tab=wpsslc-nav-googleapi' : '&step=api&wizard=1' );
					wp_safe_redirect( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7' . $redirect_tab . '&error=' . urlencode( __( 'OAuth state verification failed. Please try connecting again.', 'contactsheets-lite' ) ) ) );
					exit;
				}
			} else {
				// Legacy/Manual Mode Callback
				update_option( 'wpssc_oauth_mode', 'legacy' );

				$wpsslc_google_settings = $google_api->wpsslc_option( 'wpssc_google_settings' );
				if ( ! is_array( $wpsslc_google_settings ) ) {
					$wpsslc_google_settings = array( '', '', '' );
				}
				$wpsslc_google_settings[2] = $code;
				$google_api->wpsslc_update_option( 'wpssc_google_settings', $wpsslc_google_settings );

				// Clear access token to force fresh exchange
				$google_api->wpsslc_update_option( 'wpssc_google_accessToken', '' );

				// Perform token exchange
				$result = $google_api->getClient( 1 );

				if ( ! is_object( $result ) || is_string( $result ) ) {
					$msg = is_string( $result ) ? $result : __( 'Could not connect to Google API. Please verify Client ID and Secret.', 'contactsheets-lite' );
					$redirect_tab = WPSSLC_Setup_Wizard_State::is_completed() ? '&tab=wpsslc-nav-googleapi' : '&step=api';
					wp_safe_redirect( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7' . $redirect_tab . '&error=' . urlencode( $msg ) ) );
					exit;
				} else {
					// Fetch and save connected Google account email
					$tokens_json = $google_api->wpsslc_option( 'wpssc_google_accessToken' );
					if ( ! empty( $tokens_json ) ) {
						$tokens = json_decode( $tokens_json, true );
						$access_token = isset( $tokens['access_token'] ) ? $tokens['access_token'] : '';
						if ( ! empty( $access_token ) ) {
							$email = $google_api->fetch_google_account_email( $access_token );
							if ( ! empty( $email ) ) {
								update_option( 'wpssc_google_account_email', $email );
							}
						}
					}

					$legacy_is_wizard = '1' === WPSSLC_Setup_Wizard_State::get_query_arg( 'wizard' ) || 'api' === WPSSLC_Setup_Wizard_State::get_query_arg( 'step' );

					if ( $legacy_is_wizard || WPSSLC_Setup_Wizard_State::is_wizard_request() ) {
						// Save step state
						WPSSLC_Setup_Wizard_State::update_state( array(
							'current_step' => 'form',
						) );
						wp_safe_redirect( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&step=form&wizard=1' ) );
					} else {
						wp_safe_redirect( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&tab=wpsslc-nav-googleapi' ) );
					}
					exit;
				}
			}
		}
	}

	/**
	 * Swap a One-Click exchange code for the connection and save it (the relay's action=exchange). Used by the
	 * return from Google and by the Live Preview, whose code arrives by polling (WPSSLC_Live_Preview).
	 *
	 * @param string $code One-time exchange code from the relay.
	 * @return string '' when connected, otherwise the error message.
	 */
	public static function complete_direct_exchange( $code ) {
		$google_api = WPSSLC_Plugin_Settings::wpsslc_google_api();

		update_option( 'wpssc_oauth_mode', 'direct' );

		// Exchange the one-time exchange code on the central server
		$installation_id = ContactsheetsLite\WPSSLC_Google_API_Functions::wpsslc_get_installation_id();

		$response = wp_remote_post( add_query_arg( 'action', 'exchange', WPSSLC_CENTRAL_OAUTH_URL ), array(
			'timeout' => 15,
			'body'    => array(
				'plugin_id'       => WPSSLC_PLUGIN_ID,
				'installation_id' => $installation_id,
				'code'            => $code,
			),
		) );

		if ( is_wp_error( $response ) ) {
			return $response->get_error_message();
		}

		$body = wp_remote_retrieve_body( $response );

		// Clean and decode JSON safely (bypassing any whitespace/PHP warnings)
		$data = null;
		$start = strpos( $body, '{' );
		$end   = strrpos( $body, '}' );
		if ( false !== $start && false !== $end ) {
			$data = json_decode( substr( $body, $start, $end - $start + 1 ), true );
		}

		if ( ! is_array( $data ) || ! isset( $data['success'] ) || ! $data['success'] ) {
			return ( is_array( $data ) && isset( $data['data']['message'] ) ) ? $data['data']['message'] : 'Exchange failed.';
		}

		// Successfully connected
		$google_email = isset( $data['data']['google_email'] ) ? $data['data']['google_email'] : '';
		if ( ! empty( $google_email ) ) {
			update_option( 'wpssc_google_account_email', $google_email );
		}

		// Reset local configurations so they start using central tokens
		$google_api->wpsslc_update_option( 'wpssc_google_settings', array( '', '', '' ) );

		// Save stateless tokens received from the exchange response, preserving existing refresh token if not returned
		$existing_token_str = $google_api->wpsslc_option( 'wpssc_google_accessToken' );
		$existing_token     = ! empty( $existing_token_str ) ? json_decode( $existing_token_str, true ) : array();
		$existing_refresh   = ( is_array( $existing_token ) && ! empty( $existing_token['refresh_token'] ) ) ? $existing_token['refresh_token'] : '';
		$new_refresh        = ( isset( $data['data']['refresh_token'] ) && ! empty( $data['data']['refresh_token'] ) ) ? $data['data']['refresh_token'] : $existing_refresh;

		$token_array = array(
			'access_token'  => isset( $data['data']['access_token'] ) ? $data['data']['access_token'] : '',
			'refresh_token' => $new_refresh,
			'expires_in'    => isset( $data['data']['expires_in'] ) ? intval( $data['data']['expires_in'] ) : 3600,
			'created'       => time(),
		);
		$google_api->wpsslc_update_option( 'wpssc_google_accessToken', wp_json_encode( $token_array ) );

		// Pre-fetch initial access token and verify
		$result = $google_api->getClient( 1 );

		if ( is_string( $result ) && ! empty( $result ) ) {
			return $result;
		}

		return '';
	}

	/**
	 * Where to go once Google is connected: the wizard's next step (the wizard state moves on), or API Integration.
	 *
	 * @param bool $is_wizard Whether the connection was started in the setup wizard.
	 * @return string
	 */
	public static function after_connection_url( $is_wizard ) {
		if ( $is_wizard ) {
			// Save step state and transition
			WPSSLC_Setup_Wizard_State::update_state( array(
				'current_step' => 'form',
			) );
			return admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&step=form&wizard=1' );
		}
		return admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&tab=wpsslc-nav-googleapi' );
	}

	/**
	 * Enqueue assets only on main plugin page if setup not completed.
	 */
	public function enqueue_assets( $hook ) {
		if ( 'wpsyncsheets-for-contact-form-7' === sanitize_key( WPSSLC_Setup_Wizard_State::get_query_arg( 'page' ) ) ) {
			if ( WPSSLC_Setup_Wizard_State::is_wizard_request() || ! WPSSLC_Setup_Wizard_State::is_completed() ) {
				// Silently ensure database tables are created without a separate wizard step.
				WPSSLC_Plugin_Settings::wpssc_cf7_create_entry_table();

				// Enqueue styles and scripts
				wp_enqueue_style( 'wpsslc-fonts', plugins_url( '../assets/css/wpsslc-fonts.css', __FILE__ ), array(), WPSSLC_VERSION );
				wp_enqueue_style( 'wpsslc-admin-setting', plugins_url( '../assets/css/wpsslc-admin-setting.css', __FILE__ ), array(), WPSSLC_VERSION );
				wp_enqueue_style( 'wpsslc-setup-wizard-css', plugins_url( 'assets/css/wpsslc-setup-wizard.css', __FILE__ ), array(), WPSSLC_VERSION . '-' . filemtime( dirname( __FILE__ ) . '/assets/css/wpsslc-setup-wizard.css' ) );

				wp_enqueue_script( 'jquery' );
				wp_enqueue_script( 'jquery-ui-sortable' );
				wp_enqueue_script( 'wpsslc-setup-wizard-js', plugins_url( 'assets/js/wpsslc-setup-wizard.js', __FILE__ ), array( 'jquery', 'jquery-ui-sortable' ), WPSSLC_VERSION . '-' . filemtime( dirname( __FILE__ ) . '/assets/js/wpsslc-setup-wizard.js' ), true );

				$form_id = WPSSLC_Setup_Wizard_State::get_selected_form_id();
				$cf7_settings_url = admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7' ); // default fallback
				if ( $form_id ) {
					$cf7_settings_url = admin_url( 'admin.php?page=wpcf7&post=' . $form_id . '&active-tab=google-sheets' );
				}

				wp_localize_script( 'wpsslc-setup-wizard-js', 'wpsslc_wizard_params', array(
					'ajax_url'   => admin_url( 'admin-ajax.php' ),
					'nonce'      => wp_create_nonce( 'wpsslc_setup_wizard_nonce' ),
					'admin_url'  => admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7' ),
					'cf7_settings_url' => $cf7_settings_url,
				) );
			}
		}
	}
}

// Instantiate.
WPSSLC_Setup_Wizard::get_instance();
