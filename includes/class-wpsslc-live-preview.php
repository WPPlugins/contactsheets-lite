<?php
/**
 * Live Preview on wordpress.org (WordPress Playground).
 *
 * A preview site runs in the visitor's browser and has no address the WPSyncSheets relay could send the browser back
 * to after the Google sign-in. In a preview, "Connect with Google" therefore opens the sign-in in a new tab with
 * handoff=poll: the relay ends the sign-in on its own page and keeps the one-time exchange code for this site, which
 * collects it with action=poll and the secret only it knows (or the visitor pastes the code the relay page shows).
 * The connection is then saved exactly as after a normal sign-in (WPSSLC_Setup_Wizard::complete_direct_exchange()).
 *
 * Nothing here runs on a real site.
 *
 * @package contactsheets-lite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WPSSLC_Live_Preview' ) ) {

	/**
	 * Class WPSSLC_Live_Preview.
	 */
	final class WPSSLC_Live_Preview {

		/**
		 * Hosts WordPress Playground serves a preview site from.
		 */
		const HOSTS = array( 'playground.wordpress.net', 'wpsandbox.wordpress.net' );

		/**
		 * Nonce action of the preview's AJAX requests.
		 */
		const NONCE = 'wpsslc_live_preview';

		/**
		 * Transient prefix of the sign-in in progress (one per administrator): the poll secret and where to go afterwards.
		 */
		const PENDING = 'wpsslc_preview_poll_';

		/**
		 * Hook the handlers (only in a preview).
		 */
		public static function init() {
			if ( ! self::active() ) {
				return;
			}
			add_action( 'wp_ajax_wpsslc_preview_start', array( __CLASS__, 'ajax_start' ) );
			add_action( 'wp_ajax_wpsslc_preview_poll', array( __CLASS__, 'ajax_poll' ) );
			add_action( 'wp_ajax_wpsslc_preview_code', array( __CLASS__, 'ajax_code' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 30 );
		}

		/**
		 * Whether this site is a Live Preview: the blueprint's constant, or a Playground host.
		 *
		 * @return bool
		 */
		public static function active() {
			if ( defined( 'WPSSLC_PLAYGROUND' ) && WPSSLC_PLAYGROUND ) {
				return true;
			}
			$host = wp_parse_url( site_url(), PHP_URL_HOST );
			return is_string( $host ) && in_array( strtolower( $host ), self::HOSTS, true );
		}

		/**
		 * Stop a request that is not from an administrator of this preview with a valid nonce.
		 */
		protected static function verify() {
			check_ajax_referer( self::NONCE, 'nonce' );
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'contactsheets-lite' ) ), 403 );
			}
		}

		/**
		 * AJAX: start the sign-in. Registers the site with the relay and answers with the sign-in address (handoff=poll).
		 *
		 * Prepares the connection as the wizard's own "Connect with Google" does (WPSSLC_Setup_Wizard_AJAX::save_api_direct()).
		 */
		public static function ajax_start() {
			self::verify();
			$google_api = WPSSLC_Plugin_Settings::wpsslc_google_api();

			// One-Click mode, with no leftovers of an earlier connection.
			update_option( 'wpssc_oauth_mode', 'direct' );
			$google_api->wpsslc_update_option( 'wpssc_google_accessToken', '' );
			$google_api->wpsslc_update_option( 'wpssc_google_settings', array( '', '', '' ) );

			// Where to go afterwards, as for a normal sign-in: the wizard's next step, or the API Integration tab.
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in self::verify().
			$is_wizard = empty( $_POST['from_settings'] );

			$auth_url = $google_api->start_direct_connection( $is_wizard );
			if ( is_wp_error( $auth_url ) ) {
				wp_send_json_error( array( 'message' => wp_strip_all_tags( $auth_url->get_error_message() ) ) );
			}
			if ( ! filter_var( $auth_url, FILTER_VALIDATE_URL ) ) {
				wp_send_json_error( array( 'message' => esc_html__( 'Failed to generate Google direct auth URL.', 'contactsheets-lite' ) ) );
			}
			if ( $is_wizard ) {
				WPSSLC_Setup_Wizard_State::update_state( array( 'current_step' => 'api' ) );
			}

			// The secret stays here; the relay only gets its hash, and releases the code to whoever proves the secret.
			$secret = wp_generate_password( 48, false, false );
			set_transient(
				self::PENDING . get_current_user_id(),
				array(
					'secret' => $secret,
					'wizard' => $is_wizard,
				),
				15 * MINUTE_IN_SECONDS
			);
			$auth_url = add_query_arg(
				array(
					'handoff'   => 'poll',
					'poll_hash' => hash( 'sha256', $secret ),
				),
				$auth_url
			);
			wp_send_json_success( array( 'auth_url' => $auth_url ) );
		}

		/**
		 * The sign-in in progress for the current administrator.
		 *
		 * @return array { secret: string, wizard: bool }, empty when there is none.
		 */
		protected static function pending() {
			$pending = get_transient( self::PENDING . get_current_user_id() );
			if ( ! is_array( $pending ) || empty( $pending['secret'] ) || ! is_string( $pending['secret'] ) ) {
				return array();
			}
			return array(
				'secret' => $pending['secret'],
				'wizard' => ! empty( $pending['wizard'] ),
			);
		}

		/**
		 * AJAX: ask the relay whether the sign-in is done; when it is, save the connection.
		 */
		public static function ajax_poll() {
			self::verify();
			$pending = self::pending();
			if ( empty( $pending ) ) {
				wp_send_json_error( array( 'message' => __( 'The sign-in has expired. Click "Connect with Google" again.', 'contactsheets-lite' ) ) );
			}

			$response = wp_remote_post(
				add_query_arg( 'action', 'poll', WPSSLC_CENTRAL_OAUTH_URL ),
				array(
					'timeout' => 15,
					'body'    => array(
						'plugin_id'       => WPSSLC_PLUGIN_ID,
						'installation_id' => \ContactsheetsLite\WPSSLC_Google_API_Functions::wpsslc_get_installation_id(),
						'poll_secret'     => $pending['secret'],
					),
				)
			);
			if ( is_wp_error( $response ) ) {
				// A network hiccup: the script simply asks again.
				wp_send_json_success( array( 'ready' => false ) );
			}
			$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
			$data = is_array( $data ) && ! empty( $data['success'] ) && isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : array();
			if ( empty( $data['ready'] ) ) {
				wp_send_json_success( array( 'ready' => false ) );
			}

			delete_transient( self::PENDING . get_current_user_id() );
			if ( ! empty( $data['error'] ) ) {
				/* translators: %s: reason from Google, e.g. access_denied */
				wp_send_json_error( array( 'message' => sprintf( __( 'Google sign-in was not completed (%s). Click "Connect with Google" to try again.', 'contactsheets-lite' ), sanitize_text_field( (string) $data['error'] ) ) ) );
			}
			self::finish( isset( $data['code'] ) ? (string) $data['code'] : '', $pending['wizard'] );
		}

		/**
		 * AJAX: the code from the relay page, pasted by the visitor.
		 */
		public static function ajax_code() {
			self::verify();
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in self::verify().
			$code = isset( $_POST['code'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_POST['code'] ) ) : '';
			if ( strlen( $code ) < 20 ) {
				wp_send_json_error( array( 'message' => __( 'That code is not complete. Copy it again from the WPSyncSheets page.', 'contactsheets-lite' ) ) );
			}
			$pending = self::pending();
			delete_transient( self::PENDING . get_current_user_id() );
			self::finish( $code, empty( $pending ) ? ! WPSSLC_Setup_Wizard_State::is_completed() : $pending['wizard'] );
		}

		/**
		 * Save the connection from an exchange code and answer with where to go next.
		 *
		 * @param string $code      One-time exchange code.
		 * @param bool   $is_wizard Whether the sign-in was started in the setup wizard.
		 */
		protected static function finish( $code, $is_wizard ) {
			if ( '' === $code ) {
				wp_send_json_error( array( 'message' => __( 'Google did not return a connection code. Click "Connect with Google" to try again.', 'contactsheets-lite' ) ) );
			}
			$error = WPSSLC_Setup_Wizard::complete_direct_exchange( $code );
			if ( '' !== $error ) {
				wp_send_json_error( array( 'message' => wp_strip_all_tags( $error ) ) );
			}
			wp_send_json_success(
				array(
					'ready'    => true,
					'redirect' => WPSSLC_Setup_Wizard::after_connection_url( $is_wizard ),
				)
			);
		}

		/**
		 * The preview's script on the plugin's screens (settings and setup wizard).
		 */
		public static function enqueue() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the screen.
			if ( ! isset( $_GET['page'] ) || 'wpsyncsheets-for-contact-form-7' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
				return;
			}
			$js  = WPSSLC_PATH . 'assets/js/wpsslc-live-preview.js';
			$css = WPSSLC_PATH . 'assets/css/wpsslc-live-preview.css';
			wp_enqueue_style( 'wpsslc-live-preview', WPSSLC_URL . 'assets/css/wpsslc-live-preview.css', array(), WPSSLC_VERSION . '-' . ( file_exists( $css ) ? filemtime( $css ) : '0' ) );
			wp_enqueue_script( 'wpsslc-live-preview', WPSSLC_URL . 'assets/js/wpsslc-live-preview.js', array( 'jquery' ), WPSSLC_VERSION . '-' . ( file_exists( $js ) ? filemtime( $js ) : '0' ), true );
			wp_localize_script(
				'wpsslc-live-preview',
				'wpsslcLivePreview',
				array(
					'ajaxurl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( self::NONCE ),
					'i18n'    => array(
						'notice'   => __( 'This is a temporary Live Preview site. Your Google account is connected to it only until you close this preview. Spreadsheets you create stay in your Google Drive.', 'contactsheets-lite' ),
						'waiting'  => __( 'Waiting for Google sign-in…', 'contactsheets-lite' ),
						'steps'    => __( 'Sign in with Google in the new tab, then come back here. This page finishes connecting by itself.', 'contactsheets-lite' ),
						'pasteLbl' => __( 'Or paste the code shown after signing in:', 'contactsheets-lite' ),
						'pasteBtn' => __( 'Connect with code', 'contactsheets-lite' ),
						'cancel'   => __( 'Cancel', 'contactsheets-lite' ),
						'blocked'  => __( 'The browser blocked the new tab. Allow pop-ups for this site, or open the sign-in here:', 'contactsheets-lite' ),
						'openLink' => __( 'Open Google sign-in', 'contactsheets-lite' ),
						'starting' => __( 'Opening Google sign-in…', 'contactsheets-lite' ),
						'done'     => __( 'Connected. Loading…', 'contactsheets-lite' ),
						'timeout'  => __( 'Still waiting. If you finished signing in, paste the code shown on the WPSyncSheets page.', 'contactsheets-lite' ),
						'failed'   => __( 'Could not reach the connection service. Please try again.', 'contactsheets-lite' ),
					),
				)
			);
		}
	}
	WPSSLC_Live_Preview::init();
}
