<?php
/**
 * Main ContactsheetsLite\WPSSLC_Google_API namespace.
 *
 * @since 1.0.0
 * @package contactsheets-lite
 */

namespace ContactsheetsLite;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
if ( ! defined( 'WPSSLC_CENTRAL_OAUTH_CALLBACK' ) ) {
	define( 'WPSSLC_CENTRAL_OAUTH_CALLBACK', 'https://api.wpsyncsheets.com/server-relay/callback.php' );
}
if ( ! defined( 'WPSSLC_DIRECT_REDIRECT_URI' ) ) {
	define( 'WPSSLC_DIRECT_REDIRECT_URI', WPSSLC_CENTRAL_OAUTH_CALLBACK );
}
if ( ! defined( 'WPSSLC_CENTRAL_OAUTH_URL' ) ) {
	define( 'WPSSLC_CENTRAL_OAUTH_URL', 'https://api.wpsyncsheets.com/server-relay/oauth.php' );
}
if ( ! defined( 'WPSSLC_PLUGIN_ID' ) ) {
	define( 'WPSSLC_PLUGIN_ID', 'contactsheets-lite' );
}

/**
 * WPSSLC Google API Method Class
 *
 * @since 1.0.0
 */
class WPSSLC_Google_API_Functions extends \WPSSLC_Google_API {

	/**
	 * Generate secure random string safely without pluggable dependency.
	 *
	 * @param int  $length
	 * @param bool $special_chars
	 * @param bool $extra_special_chars
	 * @return string
	 */
	public static function generate_random_password( $length = 12, $special_chars = false, $extra_special_chars = false ) {
		if ( ! function_exists( 'wp_generate_password' ) && defined( 'ABSPATH' ) && defined( 'WPINC' ) && file_exists( ABSPATH . WPINC . '/pluggable.php' ) ) {
			require_once ABSPATH . WPINC . '/pluggable.php';
		}
		if ( function_exists( 'wp_generate_password' ) ) {
			return wp_generate_password( $length, $special_chars, $extra_special_chars );
		}
		$chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
		if ( $special_chars ) {
			$chars .= '!@#$%^&*()';
		}
		$str = '';
		$max = strlen( $chars ) - 1;
		for ( $i = 0; $i < $length; $i++ ) {
			$rand = wp_rand( 0, $max );
			$str .= $chars[ $rand ];
		}
		return $str;
	}

	/**
	 * Get or securely generate a unique installation ID.
	 *
	 * @return string
	 */
	public static function wpsslc_get_installation_id() {
		$inst_id = get_option( 'wpssc_installation_id' );
		if ( empty( $inst_id ) ) {
			$inst_id = 'CSL-' . strtoupper( self::generate_random_password( 12, false, false ) );
			update_option( 'wpssc_installation_id', $inst_id );
		}
		return $inst_id;
	}

	/**
	 * Get current OAuth connection mode.
	 *
	 * @return string 'direct'|'legacy'
	 */
	public static function wpsslc_get_oauth_mode() {
		$mode = get_option( 'wpssc_oauth_mode' );
		if ( ! $mode ) {
			$settings = self::wpsslc_option( 'wpssc_google_settings' );
			$clientid = isset( $settings[0] ) ? $settings[0] : '';
			$clientsecert = isset( $settings[1] ) ? $settings[1] : '';
			if ( ! empty( $clientid ) && ! empty( $clientsecert ) ) {
				$mode = 'legacy';
				update_option( 'wpssc_oauth_mode', 'legacy' );
			} else {
				$mode = 'direct';
			}
		}
		return $mode;
	}

	/**
	 * Fetch connected Google account email.
	 */
	public function fetch_google_account_email( $access_token ) {
		$response = wp_remote_get( 'https://www.googleapis.com/oauth2/v2/userinfo', array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Bearer ' . $access_token,
			),
		) );

		if ( is_wp_error( $response ) ) {
			return '';
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		return isset( $data['email'] ) ? $data['email'] : '';
	}
	/**
	 * Google Sheet Object
	 *
	 * @var object
	 * @since 1.0.0
	 */
	private static $instance_service = null;
	/**
	 * Google Drive Object
	 *
	 * @var object
	 * @since 1.0.0
	 */
	private static $instance_drive = null;
	/**
	 * Primary class constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		if ( self::checkcredenatials() ) {
			self::loadobject();
		}
	}
	/**
	 * Load Google API Library.
	 *
	 * @since 1.0.0
	 */
	public function loadobject() {
		self::$instance_service = self::get_client_object();
		self::$instance_drive   = self::get_drive_object();
	}
	/**
	 * Include Google API Library.
	 *
	 * @since 1.0.0
	 */
	public function wpsslc_load_library() {
		if ( ! class_exists( 'ComposerAutoloaderInita672e4231f706419bd66ef535c4ab40e' ) ) {
			require_once WPSSLC_DIR . 'lib/vendor/autoload.php';
		}
	}
	/**
	 * In a Live Preview (WordPress Playground), send Google requests through PHP streams.
	 *
	 * Playground's curl cannot reuse a connection for a POST after a GET: the request never completes, and the
	 * preview's PHP dies with it (the wizard reads the sheet list, then posts the header row on the same client).
	 * PHP streams have no such problem there. Real sites keep the Google client's default.
	 *
	 * @param \Google_Client $client Google client.
	 */
	private static function wpsslc_live_preview_http( \Google_Client $client ) {
		if ( ! class_exists( 'WPSSLC_Live_Preview' ) || ! \WPSSLC_Live_Preview::active() ) {
			return;
		}
		if ( ! class_exists( 'GuzzleHttp\Client' ) || ! class_exists( 'GuzzleHttp\Handler\StreamHandler' ) ) {
			return;
		}
		$client->setHttpClient(
			new \GuzzleHttp\Client(
				array(
					'base_uri'    => $client->getConfig( 'base_path' ),
					'http_errors' => false,
					'handler'     => \GuzzleHttp\HandlerStack::create( new \GuzzleHttp\Handler\StreamHandler() ),
					'timeout'     => 30,
				)
			)
		);
	}
	/**
	 * Generate Google Sheet Object.
	 *
	 * @since 1.0.0
	 */
	public function get_client_object() {
		if ( null === self::$instance_service ) {
			$client                 = self::getClient();
			self::$instance_service = new \Google_Service_Sheets( $client );
		}
		return self::$instance_service;
	}
	/**
	 * Regenerate Google Sheet Object.
	 *
	 * @since 1.0.0
	 */
	public function refreshobject() {
		self::$instance_service = null;
		self::get_client_object();
	}
	/**
	 * Regenerate Google Drive Object.
	 *
	 * @since 1.0.0
	 */
	public function get_drive_object() {
		if ( null === self::$instance_drive ) {
			$client               = self::getClient();
			self::$instance_drive = new \Google_Service_Drive( $client );
		}
		return self::$instance_drive;
	}
	/**
	 * Get Google Drive Object.
	 */
	public static function get_object_drive_object() {
		self::$instance_drive = null;
	}
	/**
	 * Whether the connected Google account may edit a spreadsheet.
	 *
	 * Google Drive lists, and Google Picker lets the user choose, spreadsheets shared with the account as Viewer or
	 * Commenter too; the plugin can read those but every write is refused with 403 "The caller does not have
	 * permission". Asked before saving a form's settings, so the user gets a clear message instead.
	 *
	 * @param string $spreadsheet_id Spreadsheet ID.
	 * @return bool|null True or false from Google, null when it could not be checked (the save goes on as before).
	 */
	public function wpsslc_can_edit_spreadsheet( $spreadsheet_id ) {
		$spreadsheet_id = (string) $spreadsheet_id;
		if ( '' === $spreadsheet_id || 'new' === $spreadsheet_id ) {
			return null;
		}
		try {
			self::get_object_drive_object();
			$file         = self::get_drive_object()->files->get(
				$spreadsheet_id,
				array(
					'fields'            => 'capabilities(canEdit)',
					'supportsAllDrives' => true,
				)
			);
			$capabilities = is_object( $file ) ? $file->getCapabilities() : null;
			if ( is_object( $capabilities ) && null !== $capabilities->getCanEdit() ) {
				return (bool) $capabilities->getCanEdit();
			}
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'WPSyncSheets Lite: spreadsheet permission check failed: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
		}
		return null;
	}
	public function checkcredenatials() {
		if ( 'direct' === self::wpsslc_get_oauth_mode() ) {
			$auth_token = self::wpsslc_option( 'wpssc_google_accessToken' );
			if ( empty( $auth_token ) ) {
				return false;
			}
			try {
				$client = self::getClient();
				if ( $client instanceof \Google_Client ) {
					return true;
				} else {
					return false;
				}
			} catch ( Exception $e ) {
				return false;
			}
		}

		$wpsslc_google_settings_value = self::wpsslc_option( 'wpssc_google_settings' );
		$clientid                     = isset( $wpsslc_google_settings_value[0] ) ? $wpsslc_google_settings_value[0] : '';
		$clientsecert                 = isset( $wpsslc_google_settings_value[1] ) ? $wpsslc_google_settings_value[1] : '';
		$auth_token                   = isset( $wpsslc_google_settings_value[2] ) ? $wpsslc_google_settings_value[2] : '';
		if ( empty( $clientid ) || empty( $clientsecert ) || empty( $auth_token ) ) {
			return false;
		} else {
			try {
				$client = self::getClient();
				if ( $client instanceof \Google_Client ) {
					return true;
				} else {
					return false;
				}
			} catch ( Exception $e ) {
				return false;
			}
		}
	}
	/**
	 * Get meta vlaue.
	 *
	 * @param object $key plugin meta key.
	 * @param string $type boolean value.
	 * @param int    $form_id .
	 */
	public static function wpsslc_option( $key = '', $type = '', $form_id = '' ) {
		$value                = '';
		$wpsslc_old_keys      = self::wpsslc_old_option_keys();
		$wpsslc_old_post_keys = self::wpsslc_old_post_option_keys();
		$postmetas            = get_post_meta( $form_id );
		$wpsslc_oldmeta_keys  = array_keys( $wpsslc_old_keys );
		if ( in_array( $key, $wpsslc_oldmeta_keys, true ) ) {
			self::wpsslc_database_update();
		}
		if ( array_key_exists( $key, $wpsslc_old_keys ) ) {
			$value = parent::wpsslc_option( $key, $type );
		}

		if ( ! empty( $form_id ) && array_key_exists( $key, $wpsslc_old_post_keys ) && isset( $postmetas[ $key ] ) ) {
			$value = get_post_meta( $form_id, $key );
		} elseif ( ! empty( $form_id ) && isset( $postmetas[ $wpsslc_old_post_keys[ $key ] ] ) ) {
			$value = get_post_meta( $form_id, $wpsslc_old_post_keys[ $key ] );
		}
		return $value;
	}

	/**
	 * Update meta value.
	 *
	 * @param object $key plugin meta key.
	 * @param string $value plugin meta value.
	 */
	public static function wpsslc_update_option( $key = '', $value = '' ) {
		$wpsslc_old_keys     = self::wpsslc_old_option_keys();
		$wpsslc_oldmeta_keys = array_keys( $wpsslc_old_keys );
		if ( in_array( $key, $wpsslc_oldmeta_keys, true ) ) {
			self::wpsslc_database_update();
		}
		$value = parent::wpsslc_update_option( $key, $value );
		return $value;
	}
	/**
	 * Update database.
	 */
	public static function wpsslc_database_update() {
		$wpsslc_is_updated = self::wpsslc_option( 'wpssc_database_updated' );
		$wpsslc_old_keys   = self::wpsslc_old_option_keys();

		global $wpdb;

		if ( 'yes' !== $wpsslc_is_updated ) {
			$table_name = $wpdb->prefix;
			$table_name = $table_name . 'options';
			foreach ( $wpsslc_old_keys as $newkey => $oldkey ) {
				// @codingStandardsIgnoreStart
				$sql    = $wpdb->prepare( "UPDATE `$table_name` SET `option_name`=%s WHERE `option_name`=%s", $newkey, $oldkey ); // db call ok.
				$result = $wpdb->get_results( $sql );
				// @codingStandardsIgnoreEnd
			}
			self::wpsslc_update_option( 'wpssc_database_updated', 'yes' );
		}
	}

	/**
	 * Return old option keys.
	 *
	 * @return array
	 */
	public static function wpsslc_old_option_keys() {
		return array(
			'wpssc_google_settings'    => 'advc_cf_google_settings',
			'wpssc_google_accessToken' => 'contactsheets_google_accessToken',
		);
	}

	/**
	 * Return old post meta option keys.
	 *
	 * @return array
	 */
	public static function wpsslc_old_post_option_keys() {
		return array(
			'wpssc_cf_settings'    => 'advc_cf_settings',
			'wpssc_active_headers' => 'contactsheets_active_headers',
		);
	}


	/**
	 * Generate token for the user and refresh the token if it's expired.
	 *
	 * @param int $flag for getting error code.
	 * @return array
	 */
	public function getClient( $flag = 0 ) {
		$this->wpsslc_load_library();
		$mode                         = self::wpsslc_get_oauth_mode();
		$wpsslc_google_settings_value = self::wpsslc_option( 'wpssc_google_settings' );
		$clientid                     = isset( $wpsslc_google_settings_value[0] ) ? $wpsslc_google_settings_value[0] : '';
		$clientsecert                 = isset( $wpsslc_google_settings_value[1] ) ? $wpsslc_google_settings_value[1] : '';
		$auth_token                   = isset( $wpsslc_google_settings_value[2] ) ? $wpsslc_google_settings_value[2] : '';
		$client                       = new \Google_Client();
		self::wpsslc_live_preview_http( $client );
		$client->setApplicationName( 'WPSyncSheets Lite For Contact Form 7 - Contact Form 7 Google Spreadsheet Addon' );
		$client->setScopes( \Google_Service_Sheets::SPREADSHEETS_READONLY );
		$client->setScopes( \Google_Service_Drive::DRIVE_METADATA_READONLY );
		$client->addScope( \Google_Service_Sheets::SPREADSHEETS );

		if ( 'direct' === $mode ) {
			$cached_token_str = parent::wpsslc_option( 'wpssc_google_accessToken' );
			$cached_token     = ! empty( $cached_token_str ) ? json_decode( $cached_token_str, true ) : null;

			if ( empty( $cached_token ) || ! isset( $cached_token['access_token'] ) || $this->is_token_expired( $cached_token ) ) {
				$refresh_token = ( is_array( $cached_token ) && isset( $cached_token['refresh_token'] ) ) ? $cached_token['refresh_token'] : '';
				$cached_token  = $this->fetch_token_from_central_server( $refresh_token );
				if ( ! is_array( $cached_token ) || isset( $cached_token['error'] ) ) {
					if ( $flag ) {
						return isset( $cached_token['error'] ) ? $cached_token['error'] : 'Failed to retrieve access token from central server.';
					}
					return false;
				}
				parent::wpsslc_update_option( 'wpssc_google_accessToken', wp_json_encode( $cached_token ) );
			}

			// Initialize Google_Client using retrieved access token
			try {
				$client = new \Google_Client();
				self::wpsslc_live_preview_http( $client );
				$client->setAccessToken( $cached_token );
				return $client;
			} catch ( \Exception $e ) {
				if ( $flag ) {
					return $e->getMessage();
				}
				return false;
			}
		} else {
			$client->setClientId( $clientid );
			$client->setClientSecret( $clientsecert );
			$redirect_uri = admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7' );
			if ( is_ssl() ) {
				$redirect_uri = str_replace( 'http://', 'https://', $redirect_uri );
			}
			$client->setRedirectUri( $redirect_uri );
		}

		$client->setAccessType( 'offline' );
		$client->setPrompt('consent');
		$client->setApprovalPrompt('force');
		// Load previously authorized credentials from a database.
		try {
			if ( empty( $auth_token ) ) {
				$auth_url = $client->createAuthUrl();
				return $auth_url;
			}
			$wpsslc_accesstoken = self::wpsslc_option( 'wpssc_google_accessToken' );
			if ( ! empty( $wpsslc_accesstoken ) ) {
				$accesstoken = json_decode( $wpsslc_accesstoken, true );
				if ( is_array( $accesstoken ) && isset( $accesstoken['error'] ) ) {
					parent::wpsslc_update_option( 'wpssc_google_accessToken', '' );
					$accesstoken = null;
				}
			}
			
			if ( empty( $accesstoken ) ) {
				if ( empty( $auth_token ) ) {
					$auth_url = $client->createAuthUrl();
					return $auth_url;
				} else {
					$authcode = trim( $auth_token );
					// Exchange authorization code for an access token.
					$accesstoken = $client->fetchAccessTokenWithAuthCode( $authcode );
					if ( is_array( $accesstoken ) && isset( $accesstoken['error'] ) && ! empty( $accesstoken['error'] ) ) {
						if ( $flag ) {
							return $accesstoken['error'];
						}
						return false;
					}
					if ( ! isset( $accesstoken['refresh_token'] ) || empty( $accesstoken['refresh_token'] ) ) {
						$accesstoken['refresh_token'] = $client->getRefreshToken();
					}
					// Store the credentials to disk.
					parent::wpsslc_update_option( 'wpssc_google_accessToken', wp_json_encode( $accesstoken ) );
				}
			}
			// Check for invalid token.
			if ( is_array( $accesstoken ) && isset( $accesstoken['error'] ) && ! empty( $accesstoken['error'] ) ) {
				if ( $flag ) {
					return $accesstoken['error'];
				}
				return false;
			}
			$client->setAccessToken( $accesstoken );
			// Refresh the token if it's expired.
			if ( $client->isAccessTokenExpired() ) {
				// save refresh token to some variable.				
				$refreshtokensaved = ( isset( $accesstoken['refresh_token'] ) && !empty( $accesstoken['refresh_token'] ) ) ? $accesstoken['refresh_token'] : $client->getRefreshToken();
				if( null === $refreshtokensaved || empty( $refreshtokensaved ) ){
					if ( $flag ) {
						$m = 'Please revoke the token and generate it again.';
						return $m;
					} else {
						return false;
					}
				}

				$newaccesstoken = $client->fetchAccessTokenWithRefreshToken( $refreshtokensaved );

				if ( is_array( $newaccesstoken ) && isset( $newaccesstoken['error'] ) && ! empty( $newaccesstoken['error'] ) ) {
					if ( $flag ) {
						return $newaccesstoken['error'];
					}
					return false;
				}
				
				// pass access token to some variable.
				$accesstokenupdated = $client->getAccessToken();

				if(! isset( $accesstokenupdated['refresh_token'] ) ){
					// append refresh token.
					$accesstokenupdated['refresh_token'] = $refreshtokensaved;
				}
				// Set the new access token.
				parent::wpsslc_update_option( 'wpssc_google_accessToken', wp_json_encode( $accesstokenupdated ) );
				$accesstoken = json_decode( wp_json_encode( $accesstokenupdated ), true );
				$client->setAccessToken( $accesstoken );
			}
		} catch ( Exception $e ) {
			if ( $flag ) {
				return $e->getMessage();
			} else {
				return false;
			}
		}

		return $client;
	}

	/**
	 * Check if a cached access token is expired.
	 */
	private function is_token_expired( $token ) {
		if ( ! is_array( $token ) || ! isset( $token['created'] ) || ! isset( $token['expires_in'] ) ) {
			return true;
		}
		// Consider token expired 5 minutes early for safety margin
		return ( $token['created'] + $token['expires_in'] - 300 ) < time();
	}

	/**
	 * Retrieve a fresh temporary access token from central server.
	 */
	private function fetch_token_from_central_server( $refresh_token = '' ) {
		$installation_id = self::wpsslc_get_installation_id();

		$response = wp_remote_post( add_query_arg( 'action', 'token', WPSSLC_CENTRAL_OAUTH_URL ), array(
			'timeout' => 30,
			'body'    => array(
				'plugin_id'       => WPSSLC_PLUGIN_ID,
				'installation_id' => $installation_id,
				'refresh_token'   => $refresh_token,
			),
		) );

		if ( is_wp_error( $response ) ) {
			return array( 'error' => $response->get_error_message() );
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
			$msg = ( is_array( $data ) && isset( $data['data']['message'] ) ) ? $data['data']['message'] : 'Invalid response from central token server.';
			return array( 'error' => $msg );
		}

		$returned_refresh = ( isset( $data['data']['refresh_token'] ) && ! empty( $data['data']['refresh_token'] ) ) ? $data['data']['refresh_token'] : $refresh_token;

		return array(
			'access_token'  => $data['data']['access_token'],
			'refresh_token' => $returned_refresh,
			'expires_in'    => isset( $data['data']['expires_in'] ) ? intval( $data['data']['expires_in'] ) : 3600,
			'created'       => time(),
		);
	}
	/**
	 * Fetch Spreadsheet list from Google Drive.
	 *
	 * @param array $sheetarray Spreadsheet array.
	 * @since 1.0.0
	 *
	 * @return array.
	 */
	public function get_spreadsheet_listing( $sheetarray = array() ) {

		if ( self::checkcredenatials() ) {
			self::get_object_drive_object();
			self::loadobject();
		} else {
			return $sheetarray;
		}

		$opt_params = array(
			'fields' => 'nextPageToken, files(id, name, mimeType)',
			'q'      => "mimeType='application/vnd.google-apps.spreadsheet' and trashed = false",
		);
		$files = array();
		try {
			$results = self::$instance_drive->files->listFiles( $opt_params );
			foreach ( $results->getFiles() as $file ) {
				$files[ $file->getId() ] = $file->getName();
			}
		} catch ( \Throwable $e ) {
			// A rejected or expired connection: an empty list, not a fatal error that takes the
			// whole Contact Form 7 editor down with it.
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'WPSyncSheets Lite: Google Drive listing failed: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
		}
		$files['new'] = empty( $files ) ? __( 'Create New', 'contactsheets-lite' ) : __( 'Create New Spreadsheet', 'contactsheets-lite' );
		// One-Click: the spreadsheets picked in Google Drive, even before Google's listing shows them.
		if ( class_exists( 'WPSSLC_Sheet_Picker' ) ) {
			$files = \WPSSLC_Sheet_Picker::with_authorized_spreadsheets( $files );
		}
		return $sheetarray + $files;
	}
	/**
	 * Retrieve the list of sheets from the Google Spreadsheet.
	 *
	 * @param string $spreadsheetid Spreadsheet id.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function get_sheet_listing( $spreadsheetid = '' ) {
		self::refreshobject();
		return parent::get_sheets( self::$instance_service, $spreadsheetid );
	}
	/**
	 * Fetch row from Google Sheet.
	 *
	 * @param array $spreadsheetid Spreadsheet ID.
	 * @param array $sheetname Sheet Name.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function get_row_list( $spreadsheetid, $sheetname ) {
		self::refreshobject();
		$param                  = array();
		$param['spreadsheetid'] = trim( $spreadsheetid );
		// $sheetname is a full A1 range; callers quote the sheet name themselves.
		$param['sheetname']     = trim( $sheetname );
		return parent::get_values( self::$instance_service, $param );
	}
	/**
	 * Create sheet array.
	 *
	 * @param object $response_object google sheet object.
	 * @since 1.0.0
	 *
	 * @return array.
	 */
	public function get_sheet_list( $response_object ) {

	    $sheets = array();

	    try {

	        // If Google API failed or returned nothing
	        if ( empty($response_object) || !is_object($response_object) ) {
	            return array();
	        }

	        if ( !method_exists($response_object, 'getSheets') ) {
	            return array();
	        }

	        $google_sheets = $response_object->getSheets();

	        if ( empty($google_sheets) || !is_array($google_sheets) ) {
	            return array();
	        }

	        foreach ( $google_sheets as $sheet_obj ) {

	            // Ensure valid Google Sheet object
	            if ( !is_object($sheet_obj) || !method_exists($sheet_obj, 'getProperties') ) {
	                continue;
	            }

	            $properties = $sheet_obj->getProperties();

	            if ( !is_object($properties) ) {
	                continue;
	            }

	            $title   = method_exists($properties, 'getTitle') ? $properties->getTitle() : null;
	            $sheet_id = method_exists($properties, 'getSheetId') ? $properties->getSheetId() : null;

	            if ( !empty($title) && null !== $sheet_id ) {
	                $sheets[(string)$title] = $sheet_id;
	            }
	        }

	    } catch (Throwable $e) {
	        // Prevent WordPress fatal error
	        if (defined('WP_DEBUG') && WP_DEBUG) {
	        	error_log('WPSyncSheets get_sheet_list error: '.$e->getMessage()); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	        }
	        return array();
	    }

	    return $sheets;
	}
	/**
	 * Create insertDimension Object.
	 *
	 * @param array $param contains sheetid,startindex,endindex.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function insertdimensionobject( $param = array() ) {
		$requests           = new \Google_Service_Sheets_Request(
			array(
				'insertDimension' => array(
					'range' => array(
						'sheetId'    => $param['sheetid'],
						'dimension'  => 'ROWS',
						'startIndex' => $param['startindex'],
						'endIndex'   => $param['endindex'],
					),
				),
			)
		);
		$batchupdaterequest = new \Google_Service_Sheets_BatchUpdateSpreadsheetRequest(
			array(
				'requests' => $requests,
			)
		);
		return $batchupdaterequest;
	}
	/**
	 * Create moveDimension Object.
	 *
	 * @param array $param contains sheetid,startindex,endindex,destinationIndex.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function moveDimensionrequests( $param = array() ) {
		$requests = new \Google_Service_Sheets_Request(
			array(
				'moveDimension' => array(
					'source'           => array(
						'dimension'  => 'COLUMNS',
						'sheetId'    => $param['sheetid'],
						'startIndex' => $param['startindex'],
						'endIndex'   => $param['endindex'],
					),
					'destinationIndex' => $param['destindex'],
				),
			)
		);
		return $requests;
	}
	/**
	 * Create deleteDimension Object.
	 *
	 * @param array $param contains sheetid,startindex,endindex.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function deleteDimensionrequests( $param = array(), $dimension = 'COLUMNS' ) {
		$requests = new \Google_Service_Sheets_Request(
			array(
				'deleteDimension' => array(
					'range' => array(
						'sheetId'    => $param['sheetid'],
						'dimension'  => $dimension,
						'startIndex' => $param['startindex'],
						'endIndex'   => $param['endindex'],
					),
				),
			)
		);
		return $requests;
	}
	/**
	 * Create insertDimension Object.
	 *
	 * @param array $param contains sheetid,startindex,endindex.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function insertdimensionrequests( $param = array() ) {
		$requests = new \Google_Service_Sheets_Request(
			array(
				'insertDimension' => array(
					'range' => array(
						'sheetId'    => $param['sheetid'],
						'dimension'  => 'COLUMNS',
						'startIndex' => $param['startindex'],
						'endIndex'   => $param['endindex'],
					),
				),
			)
		);

		return $requests;
	}
	/**
	 * Update batch requests.
	 *
	 * @param array $param contains requests.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function updatebachrequests( $param = array() ) {
		$batchupdaterequest             = new \Google_Service_Sheets_BatchUpdateSpreadsheetRequest(
			array(
				'requests' => $param['requestarray'],
			)
		);
		$requestobject['spreadsheetid'] = $param['spreadsheetid'];
		$requestobject['requestbody']   = $batchupdaterequest;

		return parent::batchupdate( self::$instance_service, $requestobject );
	}
	/**
	 * Freeze Row Object
	 *
	 * @param int $sheetid Sheet ID.
	 * @param int $wpsslc_freeze 0 - Unfreeze Row, 1 - Freeze Row.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function freezeobject( $sheetid = 0, $wpsslc_freeze = 0 ) {
		$requestbody = new \Google_Service_Sheets_BatchUpdateSpreadsheetRequest(
			array(
				'requests' => array(
					'updateSheetProperties' => array(
						'properties' => array(
							'sheetId'        => $sheetid,
							'gridProperties' => array(
								'frozenRowCount' => $wpsslc_freeze,
							),
						),
						'fields'     => 'gridProperties.frozenRowCount',
					),
				),
			)
		);
		return $requestbody;
	}
	/**
	 * Google_Service_Sheets_Spreadsheet Object
	 *
	 * @param string $spreadsheetname Spreadsheet Name.
	 * @param string $sheetname Sheet Name.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function newspreadsheetobject( $spreadsheetname = '', $sheetname = '' ) {
		$requestbody = new \Google_Service_Sheets_Spreadsheet(
			array(
				'properties' => array(
					'title' => $spreadsheetname,
				),
				'sheets'     => array(
					'properties' => array(
						'title' => $sheetname,
					),
				),
			)
		);
		return $requestbody;
	}
	/**
	 * Create new sheet
	 *
	 * @param string $param .
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function newsheetobject( $param = array() ) {
		$batchupdaterequest   = new \Google_Service_Sheets_BatchUpdateSpreadsheetRequest(
			array(
				'requests' => array(
					'addSheet' => array(
						'properties' => array(
							'title' => $param['sheetname'],
						),
					),
				),
			)
		);
		$param['requestbody'] = $batchupdaterequest;
		return parent::batchupdate( self::$instance_service, $param );
	}
	/**
	 * Quote a sheet/tab name for use in an A1 notation range.
	 *
	 * An unquoted name is parsed as a cell reference when it looks like one, so a
	 * tab called "CF7" resolves to column CF row 7 instead of the sheet. Wrapping
	 * the name in single quotes removes that ambiguity, and also covers names
	 * containing spaces. Embedded apostrophes are escaped by doubling them, as
	 * the A1 grammar requires.
	 *
	 * @param string $sheetname Sheet/tab name.
	 * @since 1.8.1
	 *
	 * @return string Quoted name, or an empty string when no name was given.
	 */
	public static function wpsslc_quote_sheet_name( $sheetname ) {
		$sheetname = trim( (string) $sheetname );

		if ( '' === $sheetname ) {
			return '';
		}

		return "'" . str_replace( "'", "''", $sheetname ) . "'";
	}
	/**
	 * Prepare parameter array.
	 *
	 * @param string $spreadsheetid Spreadsheet Name.
	 * @param string $range Sheet Name.
	 * @param array  $requestbody requestbody param.
	 * @param array  $params array.
	 * @since 1.0.0
	 *
	 * @return array.
	 */
	public function setparamater( $spreadsheetid = '', $range = '', $requestbody = array(), $params = array() ) {
		$param                  = array();
		$param['spreadsheetid'] = $spreadsheetid;
		$param['range']         = $range;
		$param['requestbody']   = $requestbody;
		$param['params']        = $params;
		return $param;
	}
	/**
	 * Create Google_Service_Sheets_ValueRange Object.
	 *
	 * @param array $values_data Values Array.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function valuerangeobject( $values_data = array() ) {
		$requestbody = new \Google_Service_Sheets_ValueRange( array( 'values' => $values_data ) );
		return $requestbody;
	}
	/**
	 * Create Google_Service_Sheets_ClearValuesRequest Object.
	 *
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function clearobject() {
		$requestbody = new \Google_Service_Sheets_ClearValuesRequest();
		return $requestbody;
	}
	/**
	 * Insert new column, Freeze first row to google spreadsheet.
	 *
	 * @param array $param contains spreadsheetid,requestbody.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function formatsheet( $param = array() ) {
		return parent::batchupdate( self::$instance_service, $param );
	}
	/**
	 * Update entry to google sheet.
	 *
	 * @param array $param contains spreadsheetid, range, requestbody, params.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function updateentry( $param = array() ) {
		return parent::update_entry( self::$instance_service, $param );
	}
	/**
	 * Append entry to google sheet.
	 *
	 * @param array $param contains spreadsheetid, range, requestbody, params.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function appendentry( $param = array() ) {
		return parent::append_entry( self::$instance_service, $param );
	}
	/**
	 * Create new spreadsheet in Google Drive.
	 *
	 * @param array $requestbody requestbody object.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function createspreadsheet( $requestbody = array() ) {
		return parent::create_spreadsheet( self::$instance_service, $requestbody );
	}
	/**
	 * Clear Sheet Value.
	 *
	 * @param array $param spreadsheetid,sheetname,requestbody.
	 * @since 1.0.0
	 *
	 * @return object.
	 */
	public function clear( $param = array() ) {
		return parent::clearsheet( self::$instance_service, $param );
	}

	/**
	 * Verify if Google Sheets API is enabled in the Google Cloud Console.
	 * 
	 * @return bool
	 * @throws \Google_Service_Exception
	 */
	public function test_sheets_api() {
		try {
			self::refreshobject();
			if ( empty( self::$instance_service ) ) {
				return false;
			}
			// Attempt to fetch metadata for a dummy spreadsheet ID '1'
			self::$instance_service->spreadsheets->get('1');
		} catch ( \Google_Service_Exception $e ) {
			$errors = $e->getErrors();
			if ( ! empty( $errors ) ) {
				foreach ( $errors as $err ) {
					$reason = isset( $err['reason'] ) ? $err['reason'] : '';
					if ( 'accessNotConfigured' === $reason || 'serviceDisabled' === $reason ) {
						// Sheets API is disabled, throw the exception to trigger the settings page error banner
						throw $e;
					}
				}
			}
		} catch ( \Exception $e ) {
			// Other exceptions
		}
		return true;
	}

	public function get_direct_auth_client() {
		$this->wpsslc_load_library();
		$client = new \Google_Client();
		$client->setApplicationName( 'WPSyncSheets Lite For Contact Form 7 - Contact Form 7 Google Spreadsheet Addon' );
		$client->setScopes( \Google_Service_Sheets::SPREADSHEETS_READONLY );
		$client->setScopes( \Google_Service_Drive::DRIVE_METADATA_READONLY );
		$client->addScope( \Google_Service_Sheets::SPREADSHEETS );
		$client->setClientId( WPSSLC_DIRECT_CLIENT_ID );
		$client->setRedirectUri( WPSSLC_DIRECT_REDIRECT_URI );
		$client->setAccessType( 'offline' );
		$client->setPrompt( 'consent' );
		return $client;
	}

	public function start_direct_connection( $is_wizard = false ) {
		$installation_id = self::wpsslc_get_installation_id();

		// 1. Backend registration request
		$register_response = wp_remote_post( add_query_arg( 'action', 'register', WPSSLC_CENTRAL_OAUTH_URL ), array(
			'timeout' => 15,
			'body'    => array(
				'plugin_id'       => WPSSLC_PLUGIN_ID,
				'installation_id' => $installation_id,
				'site_url'        => site_url(),
				'home_url'        => home_url(),
				'plugin_version'  => WPSSLC_VERSION,
			),
		) );

		if ( is_wp_error( $register_response ) ) {
			return new \WP_Error( 'register_failed', 'cURL Error: ' . $register_response->get_error_message() );
		}

		$register_body = wp_remote_retrieve_body( $register_response );
		
		// Clean and decode JSON safely
		$register_data = null;
		$start = strpos( $register_body, '{' );
		$end   = strrpos( $register_body, '}' );
		if ( false !== $start && false !== $end ) {
			$register_data = json_decode( substr( $register_body, $start, $end - $start + 1 ), true );
		}

		if ( ! is_array( $register_data ) || ! isset( $register_data['success'] ) || ! $register_data['success'] ) {
			$error_msg = ( is_array( $register_data ) && isset( $register_data['data']['message'] ) ) ? $register_data['data']['message'] : 'Registration rejected. Response: ' . substr( wp_strip_all_tags( $register_body ), 0, 300 );
			return new \WP_Error( 'register_failed', $error_msg );
		}

		// 2. Build secure base64 state parameters
		if ( $is_wizard ) {
			$return_url = admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&step=api&wizard=1' );
		} else {
			$return_url = admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&tab=wpsslc-nav-googleapi' );
		}
		if ( is_ssl() ) {
			$return_url = str_replace( 'http://', 'https://', $return_url );
		}
		$state_secret = self::generate_random_password( 24, false );
		set_transient( 'wpssc_oauth_state', $state_secret, 600 ); // Save local state check

		$state_payload = array(
			'plugin_id'       => WPSSLC_PLUGIN_ID,
			'installation_id' => $installation_id,
			'return_url'      => $return_url,
			'state'           => $state_secret,
			'site_url'        => site_url(),
		);
		$state = str_replace( array( '+', '/', '=' ), array( '-', '_', '' ), base64_encode( wp_json_encode( $state_payload ) ) );

		// 3. Generate redirect start URL
		$auth_url = add_query_arg( array(
			'action'          => 'start',
			'plugin_id'       => WPSSLC_PLUGIN_ID,
			'installation_id' => $installation_id,
			'state'           => $state,
			'return_url'      => $return_url,
		), WPSSLC_CENTRAL_OAUTH_URL );

		return $auth_url;
	}

	public function disconnect_site() {
		$mode = get_option( 'wpssc_oauth_mode' );
		if ( 'direct' === $mode ) {
			wp_remote_post( add_query_arg( 'action', 'disconnect', WPSSLC_CENTRAL_OAUTH_URL ), array(
				'timeout' => 15,
				'body'    => array(
					'plugin_id'       => WPSSLC_PLUGIN_ID,
					'installation_id' => self::wpsslc_get_installation_id(),
				),
			) );
		}

		// Clean local database settings
		delete_option( 'wpssc_google_account_email' );
		parent::wpsslc_update_option( 'wpssc_google_accessToken', '' );
	}

	/**
	 * Get connected Google account email, resolving and caching if not yet saved.
	 *
	 * @return string
	 */
	public function get_google_account_email() {
		$email = get_option( 'wpssc_google_account_email', '' );
		if ( ! empty( $email ) ) {
			return $email;
		}

		if ( ! $this->checkcredenatials() ) {
			return '';
		}

		// Try to extract from cached token payload or fetch from Google API
		$token_str = parent::wpsslc_option( 'wpssc_google_accessToken' );
		$token     = ! empty( $token_str ) ? json_decode( $token_str, true ) : null;

		if ( is_array( $token ) && ! empty( $token['id_token'] ) ) {
			$jwt_parts = explode( '.', $token['id_token'] );
			if ( isset( $jwt_parts[1] ) ) {
				$payload = json_decode( base64_decode( strtr( $jwt_parts[1], '-_', '+/' ) ), true );
				if ( is_array( $payload ) && ! empty( $payload['email'] ) ) {
					$email = sanitize_email( $payload['email'] );
					update_option( 'wpssc_google_account_email', $email );
					return $email;
				}
			}
		}

		$client = $this->getClient();
		if ( $client instanceof \Google_Client ) {
			$access_token_data = $client->getAccessToken();
			$access_token      = is_array( $access_token_data ) && isset( $access_token_data['access_token'] ) ? $access_token_data['access_token'] : '';
			if ( ! empty( $access_token ) ) {
				$email = $this->fetch_google_account_email( $access_token );
			}

			if ( empty( $email ) ) {
				try {
					$drive = new \Google_Service_Drive( $client );
					$about = $drive->about->get( array( 'fields' => 'user(emailAddress)' ) );
					if ( $about && $about->getUser() && $about->getUser()->getEmailAddress() ) {
						$email = $about->getUser()->getEmailAddress();
					}
				} catch ( \Exception $e ) {
					// Fall through.
				}
			}

			if ( ! empty( $email ) ) {
				$email = sanitize_email( $email );
				update_option( 'wpssc_google_account_email', $email );
				return $email;
			}
		}

		return '';
	}
}
