<?php
/**
 * Google Picker for a One-Click connection ("Choose from Google Drive"), as WPSyncSheets For Contact Form 7 Pro.
 *
 * With One-Click the central WPSyncSheets app has Google's drive.file access: it sees only the
 * spreadsheets it created and those the user picks for it. Spreadsheets made under a Manual
 * connection are therefore invisible after switching, and forms that write to them fail. Picking a
 * spreadsheet in Google Picker grants the app access to it.
 *
 * Google Picker only runs on origins registered with the central app, so it opens in a popup on
 * the relay (api.wpsyncsheets.com). The relay posts the picked file back to this site's
 * admin-ajax callback, which remembers it and hands it to the page through localStorage.
 *
 * The picked list and the remembered spreadsheet names use the same options as Pro (the two share
 * the installation and the Google connection), so a pick made in Lite still counts after upgrading.
 *
 * @package contactsheets-lite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WPSSLC_Sheet_Picker' ) ) {

	/**
	 * Google Picker endpoints and the list of picked spreadsheets.
	 */
	final class WPSSLC_Sheet_Picker {

		/**
		 * Nonce action of the token request.
		 */
		const NONCE = 'wpsslc_picker_nonce';

		/**
		 * Script handle of the picker script.
		 */
		const SCRIPT = 'wpsslc-sheet-picker';

		/**
		 * Prefix of the one-time picker secrets (transients) and of the localStorage keys.
		 */
		const PREFIX = 'wpsslc_picker_';

		/**
		 * How long a picker request may take, in seconds.
		 */
		const TTL = 900;

		/**
		 * Option holding the spreadsheets picked in Google Picker (shared with Pro).
		 */
		const AUTHORIZED_OPTION = 'wpssc_authorized_spreadsheets';

		/**
		 * Option holding the names of the spreadsheets the forms use (shared with Pro), so a
		 * spreadsheet that can no longer be opened can still be named.
		 */
		const TITLES_OPTION = 'wpssc_spreadsheet_titles';

		/**
		 * Register the hooks.
		 *
		 * @return void
		 */
		public static function hooks() {
			add_action( 'wp_ajax_wpsslc_get_picker_token', array( __CLASS__, 'ajax_get_picker_token' ) );
			// The relay posts back without a WordPress session; the one-time secret in "state" proves the request.
			add_action( 'wp_ajax_wpsslc_picker_callback', array( __CLASS__, 'ajax_picker_callback' ) );
			add_action( 'wp_ajax_nopriv_wpsslc_picker_callback', array( __CLASS__, 'ajax_picker_callback' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ), 20 );
		}

		/**
		 * Whether the picker applies: a One-Click connection with a token. Never with Manual, which
		 * already sees every spreadsheet in the account.
		 *
		 * @return bool
		 */
		public static function available() {
			// Not in a Live Preview: the relay cannot post a pick back to a preview site (and it has no older spreadsheets).
			if ( class_exists( 'WPSSLC_Live_Preview' ) && \WPSSLC_Live_Preview::active() ) {
				return false;
			}
			return 'direct' === \ContactsheetsLite\WPSSLC_Google_API_Functions::wpsslc_get_oauth_mode()
				&& '' !== (string) get_option( 'wpssc_google_accessToken', '' );
		}

		/**
		 * Whether the current user may use the picker.
		 *
		 * @return bool
		 */
		private static function user_can() {
			return current_user_can( 'manage_options' ) || current_user_can( 'edit_wpsyncsheets_contact_form_7_lite_form_settings' );
		}

		/**
		 * Load the picker script on the screens with a spreadsheet list (form editor, settings, wizard).
		 *
		 * @return void
		 */
		public static function maybe_enqueue() {
			$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Which screen; display only.
			if ( ! self::available() || ! in_array( $page, array( 'wpcf7', 'wpcf7-new', 'wpsyncsheets-for-contact-form-7' ), true ) ) {
				return;
			}
			$file = WPSSLC_PATH . 'assets/js/wpsslc-sheet-picker.js';
			wp_enqueue_script( self::SCRIPT, WPSSLC_URL . 'assets/js/wpsslc-sheet-picker.js', array( 'jquery' ), WPSSLC_VERSION . '-' . ( file_exists( $file ) ? filemtime( $file ) : '0' ), true );
			wp_localize_script(
				self::SCRIPT,
				'wpsslcPicker',
				array(
					'ajaxurl'   => admin_url( 'admin-ajax.php' ),
					'nonce'     => wp_create_nonce( self::NONCE ),
					'driveIcon' => self::icon_url(),
					'i18n'      => array(
						'opening'     => __( 'Opening Google Drive…', 'contactsheets-lite' ),
						'blocked'     => __( 'The Google Drive window was blocked by the browser. Allow pop-ups for this site and try again.', 'contactsheets-lite' ),
						'failed'      => __( 'Google Drive could not be opened. Please try again.', 'contactsheets-lite' ),
						/* translators: %s: spreadsheet name. */
						'pickedTitle' => __( 'Spreadsheet selected: %s', 'contactsheets-lite' ),
						'pickedSave'  => __( 'Choose the sheet below, then click "Save" to use it for this form.', 'contactsheets-lite' ),
						'pickedNext'  => __( 'Choose the sheet below to use it for this form.', 'contactsheets-lite' ),
					),
				)
			);
			$css = WPSSLC_PATH . 'assets/css/wpsslc-sheet-picker.css';
			wp_enqueue_style( self::SCRIPT, WPSSLC_URL . 'assets/css/wpsslc-sheet-picker.css', array(), WPSSLC_VERSION . '-' . ( file_exists( $css ) ? filemtime( $css ) : '0' ) );
		}

		/**
		 * The Drive logo (an <img>: wp_kses_post() removes inline <svg>).
		 *
		 * @return string
		 */
		public static function icon_url() {
			return WPSSLC_URL . 'assets/images/google-drive.svg';
		}

		/**
		 * "Choose from Google Drive" and its hint, for the spreadsheet list given by $target. Empty
		 * unless the picker applies.
		 *
		 * @param string $target   Selector of the spreadsheet <select>.
		 * @param string $id       Id of the wrapper.
		 * @param string $modifier Extra class of the wrapper.
		 * @return string
		 */
		public static function button_html( $target, $id = '', $modifier = '' ) {
			if ( ! self::available() ) {
				return '';
			}
			return '<div class="wpsslc-sheet-picker' . ( '' !== $modifier ? ' ' . esc_attr( $modifier ) : '' ) . '"' . ( '' !== $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '>'
				. '<button type="button" class="wpsslc-sheet-picker__button" data-wpsslc-picker-target="' . esc_attr( $target ) . '">'
				. '<img class="wpsslc-sheet-picker__icon" src="' . esc_url( self::icon_url() ) . '" width="20" height="18" alt="" />'
				. '<span class="wpsslc-sheet-picker__label">' . esc_html__( 'Choose from Google Drive', 'contactsheets-lite' ) . '</span>'
				. '</button>'
				. '<p class="wpsslc-sheet-picker__text">' . esc_html__( 'Not in the list? Spreadsheets you used before One-Click appear here once you choose them in Google Drive.', 'contactsheets-lite' ) . '</p>'
				. '</div>';
		}

		/**
		 * The notice under the spreadsheet list, for a saved spreadsheet that cannot be opened. The
		 * quoted "Choose from Google Drive" becomes a button in the page script.
		 *
		 * @param string[] $lines Message lines (missing_message()).
		 * @return string
		 */
		public static function missing_notice_html( array $lines ) {
			if ( empty( $lines ) ) {
				return '';
			}
			$html = '<div class="wpsslc-sheet-notice wpsslc-sheet-notice--warning wpsslc-sheet-notice--missing" role="alert">'
				. '<span class="wpsslc-sheet-notice__icon dashicons dashicons-warning" aria-hidden="true"></span>'
				. '<div class="wpsslc-sheet-notice__body">';
			foreach ( array_values( $lines ) as $index => $line ) {
				$html .= '<p' . ( 0 === $index && count( $lines ) > 1 ? ' class="wpsslc-sheet-notice__title"' : '' ) . '>' . esc_html( $line ) . '</p>';
			}
			return $html . '</div></div>';
		}

		/* ------------------------------------------------------------- picked spreadsheets */

		/**
		 * Who the picked list belongs to: the installation and the Google account. A list made with
		 * another account (after reconnecting) names files this connection cannot open.
		 *
		 * @return string
		 */
		private static function owner() {
			return md5( (string) get_option( 'wpssc_installation_id', '' ) . '|' . strtolower( (string) get_option( 'wpssc_google_account_email', '' ) ) );
		}

		/**
		 * Spreadsheets picked in Google Picker for the current connection, newest last.
		 *
		 * @return array array( id => name )
		 */
		public static function get_authorized_spreadsheets() {
			$saved = get_option( self::AUTHORIZED_OPTION, array() );
			if ( ! is_array( $saved ) || ! isset( $saved['owner'], $saved['files'] ) || ! is_array( $saved['files'] ) || $saved['owner'] !== self::owner() ) {
				return array();
			}
			return $saved['files'];
		}

		/**
		 * Remember a spreadsheet picked in Google Picker.
		 *
		 * @param string $spreadsheet_id   Spreadsheet ID.
		 * @param string $spreadsheet_name Spreadsheet name.
		 * @return void
		 */
		public static function add_authorized_spreadsheet( $spreadsheet_id, $spreadsheet_name = '' ) {
			$spreadsheet_id = (string) $spreadsheet_id;
			if ( ! preg_match( '/^[A-Za-z0-9_-]{20,}$/', $spreadsheet_id ) ) {
				return;
			}
			$files                    = self::get_authorized_spreadsheets();
			$files[ $spreadsheet_id ] = '' !== (string) $spreadsheet_name ? sanitize_text_field( $spreadsheet_name ) : ( isset( $files[ $spreadsheet_id ] ) ? $files[ $spreadsheet_id ] : $spreadsheet_id );
			update_option(
				self::AUTHORIZED_OPTION,
				array(
					'owner' => self::owner(),
					'files' => $files,
				),
				false
			);
		}

		/**
		 * Add the picked spreadsheets to a Drive listing (One-Click only; a Manual connection already
		 * lists every spreadsheet in the account). "Create New Spreadsheet" stays last.
		 *
		 * @param array $files array( id => name ) from Drive.
		 * @return array
		 */
		public static function with_authorized_spreadsheets( array $files ) {
			if ( 'direct' !== \ContactsheetsLite\WPSSLC_Google_API_Functions::wpsslc_get_oauth_mode() ) {
				return $files;
			}
			$picked = self::get_authorized_spreadsheets();
			if ( empty( $picked ) ) {
				return $files;
			}
			$new = isset( $files['new'] ) ? $files['new'] : __( 'Create New Spreadsheet', 'contactsheets-lite' );
			unset( $files['new'] );
			foreach ( $picked as $id => $name ) {
				if ( ! isset( $files[ $id ] ) ) {
					$files[ $id ] = $name;
				}
			}
			$files['new'] = $new;
			return $files;
		}

		/**
		 * Remember a spreadsheet's name (the latest 200, not autoloaded).
		 *
		 * @param string $spreadsheet_id Spreadsheet ID.
		 * @param string $title          Name.
		 * @return void
		 */
		public static function remember_title( $spreadsheet_id, $title ) {
			$spreadsheet_id = (string) $spreadsheet_id;
			$title          = trim( wp_strip_all_tags( (string) $title ) );
			if ( '' === $spreadsheet_id || 'new' === $spreadsheet_id || '' === $title || $title === $spreadsheet_id ) {
				return;
			}
			$titles = get_option( self::TITLES_OPTION, array() );
			$titles = is_array( $titles ) ? $titles : array();
			if ( isset( $titles[ $spreadsheet_id ] ) && $titles[ $spreadsheet_id ] === $title ) {
				return;
			}
			unset( $titles[ $spreadsheet_id ] );
			$titles[ $spreadsheet_id ] = $title;
			update_option( self::TITLES_OPTION, array_slice( $titles, -200, null, true ), false );
		}

		/**
		 * Remember the names of a whole listing (only for the spreadsheets forms use, to keep it small).
		 *
		 * @param array $listing array( id => name ).
		 * @return void
		 */
		public static function remember_titles( array $listing ) {
			foreach ( $listing as $id => $name ) {
				if ( '' !== (string) $id && 'new' !== (string) $id ) {
					self::remember_title( $id, $name );
				}
			}
		}

		/**
		 * A remembered spreadsheet name, or ''.
		 *
		 * @param string $spreadsheet_id Spreadsheet ID.
		 * @return string
		 */
		public static function title( $spreadsheet_id ) {
			$titles = get_option( self::TITLES_OPTION, array() );
			return ( is_array( $titles ) && isset( $titles[ (string) $spreadsheet_id ] ) ) ? (string) $titles[ (string) $spreadsheet_id ] : '';
		}

		/**
		 * Whether this site used a Manual connection before One-Click (Pro records it when One-Click
		 * replaces it; a saved Client ID and Secret say the same).
		 *
		 * @return bool
		 */
		private static function was_manual() {
			if ( get_option( 'wpssc_manual_connection_used' ) ) {
				return true;
			}
			$settings = get_option( 'wpssc_google_settings' );
			return is_array( $settings ) && ! empty( $settings[0] ) && ! empty( $settings[1] );
		}

		/**
		 * What to tell the user about a form's spreadsheet that cannot be opened with One-Click, one
		 * paragraph per line. Google answers "not found" both for a deleted spreadsheet and for one the
		 * One-Click app was never given, so the message covers both cases and claims neither.
		 *
		 * @param string $spreadsheet_id Spreadsheet ID.
		 * @return string[]
		 */
		public static function missing_message( $spreadsheet_id ) {
			$title = self::title( $spreadsheet_id );
			if ( '' !== $title ) {
				/* translators: %s: spreadsheet name. */
				$first = sprintf( __( 'This form\'s spreadsheet "%s" can\'t be opened with the One-Click connection.', 'contactsheets-lite' ), $title );
				/* translators: %s: spreadsheet name. */
				$still = sprintf( __( 'Still have it? Click "Choose from Google Drive" and select "%s". Nothing in the spreadsheet changes.', 'contactsheets-lite' ), $title );
			} else {
				$first = __( 'This form\'s spreadsheet can\'t be opened with the One-Click connection.', 'contactsheets-lite' );
				$still = __( 'Still have it? Click "Choose from Google Drive" and select it. Nothing in the spreadsheet changes.', 'contactsheets-lite' );
			}
			if ( self::was_manual() ) {
				$first .= ' ' . __( 'It may have been set up with your Manual connection.', 'contactsheets-lite' );
			}
			return array(
				$first,
				$still,
				__( 'Deleted it, or can\'t find it? Choose another spreadsheet, or create a new one.', 'contactsheets-lite' ),
			);
		}

		/* ------------------------------------------------------------------------ AJAX */

		/**
		 * AJAX: the relay URL that opens Google Picker for this site.
		 *
		 * @return void
		 */
		public static function ajax_get_picker_token() {
			check_ajax_referer( self::NONCE, 'nonce' );
			if ( ! self::user_can() ) {
				wp_send_json_error( array( 'message' => esc_html__( 'You do not have permission to perform this action.', 'contactsheets-lite' ) ), 403 );
			}
			if ( ! self::available() ) {
				wp_send_json_error( array( 'message' => esc_html__( 'Selecting from Google Drive is available with the One-Click connection. Connect Google first.', 'contactsheets-lite' ) ) );
			}

			// A one-time secret, so only the picker this user opened can report back (the installation
			// ID alone is visible in the popup address and would let anyone post a callback).
			$secret = wp_generate_password( 32, false, false );
			set_transient( self::PREFIX . $secret, get_current_user_id(), self::TTL );
			$storage_key = self::PREFIX . strtolower( wp_generate_password( 10, false, false ) );

			$installation_id = \ContactsheetsLite\WPSSLC_Google_API_Functions::wpsslc_get_installation_id();
			$state           = array(
				'plugin_id'       => WPSSLC_PLUGIN_ID,
				'installation_id' => $installation_id,
				'storage_key'     => $storage_key,
				'secret'          => $secret,
				'site_url'        => site_url(),
			);
			$state_enc = rtrim( strtr( base64_encode( wp_json_encode( $state ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- URL-safe state for the relay round trip.

			$popup_url = add_query_arg(
				array(
					'action'          => 'picker',
					'plugin_id'       => WPSSLC_PLUGIN_ID,
					'installation_id' => $installation_id,
					'return_url'      => rawurlencode( admin_url( 'admin-ajax.php?action=wpsslc_picker_callback' ) ),
					'state'           => $state_enc,
				),
				WPSSLC_CENTRAL_OAUTH_URL
			);

			wp_send_json_success(
				array(
					'popup_url'   => $popup_url,
					'storage_key' => $storage_key,
				)
			);
		}

		/**
		 * Callback the relay posts after the user picked a spreadsheet: remember it, hand it to the
		 * page that opened the picker (localStorage), and close the popup.
		 *
		 * @return void
		 */
		public static function ajax_picker_callback() {
			// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended -- Posted by the relay (no WordPress session); the one-time secret in "state" is checked below.
			$source     = ! empty( $_POST ) ? $_POST : $_GET;
			$sheet_id   = isset( $source['sheet_id'] ) ? sanitize_text_field( wp_unslash( $source['sheet_id'] ) ) : '';
			$sheet_name = isset( $source['sheet_name'] ) ? sanitize_text_field( wp_unslash( $source['sheet_name'] ) ) : '';
			$state_raw  = isset( $source['state'] ) ? sanitize_text_field( wp_unslash( $source['state'] ) ) : '';
			// phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended

			$storage_key = '';
			$valid       = false;
			if ( '' !== $state_raw ) {
				$padded  = strtr( $state_raw, '-_', '+/' );
				$padded .= str_repeat( '=', ( 4 - strlen( $padded ) % 4 ) % 4 );
				$decoded = json_decode( (string) base64_decode( $padded ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decoding our own URL-safe state payload.
				if ( is_array( $decoded ) ) {
					$secret    = isset( $decoded['secret'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) $decoded['secret'] ) : '';
					$installed = (string) get_option( 'wpssc_installation_id', '' );
					$owner     = '' !== $secret ? get_transient( self::PREFIX . $secret ) : false;
					$valid     = false !== $owner
						&& '' !== $installed
						&& isset( $decoded['installation_id'] )
						&& hash_equals( $installed, (string) $decoded['installation_id'] );
					if ( $valid ) {
						delete_transient( self::PREFIX . $secret ); // One use only.
					}
					$requested = isset( $decoded['storage_key'] ) ? sanitize_key( (string) $decoded['storage_key'] ) : '';
					if ( 0 === strpos( $requested, self::PREFIX ) ) {
						$storage_key = $requested;
					}
				}
			}

			$picked = $valid && '' !== $sheet_id && preg_match( '/^[A-Za-z0-9_-]{20,}$/', $sheet_id );
			if ( $picked ) {
				self::add_authorized_spreadsheet( $sheet_id, $sheet_name );
				self::remember_title( $sheet_id, $sheet_name );
			}
			$payload = array(
				'valid'      => $valid ? 1 : 0,
				'success'    => $picked ? 1 : 0,
				'sheet_id'   => $picked ? $sheet_id : '',
				'sheet_name' => $picked ? $sheet_name : '',
			);
			nocache_headers();
			header( 'Content-Type: text/html; charset=utf-8' );
			?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="robots" content="noindex">
	<title><?php echo esc_html( $picked ? __( 'Spreadsheet selected', 'contactsheets-lite' ) : __( 'WPSyncSheets', 'contactsheets-lite' ) ); ?></title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; padding: 24px; color: #1e293b;">
	<p><?php echo esc_html( $picked ? __( 'Spreadsheet selected. You can close this window.', 'contactsheets-lite' ) : __( 'This selection could not be confirmed (it may have expired). Close this window and try again.', 'contactsheets-lite' ) ); ?></p>
	<script>
		( function () {
			var storageKey = <?php echo wp_json_encode( $storage_key, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			var data       = <?php echo wp_json_encode( $payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			if ( storageKey && data.valid ) {
				try {
					window.localStorage.setItem( storageKey, JSON.stringify( data ) );
				} catch ( e ) {}
			}
			if ( data.success ) {
				window.close();
			}
		} )();
	</script>
</body>
</html>
			<?php
			exit;
		}
	}
}
