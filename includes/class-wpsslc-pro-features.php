<?php
/**
 * Pro features shown in Lite, locked: the "Upgrade To Pro" pill and the popup it opens.
 *
 * Every Pro feature appears where it would be in Pro, switched off, with the pill. Clicking a locked
 * feature (its pill, or a locked control carrying data-wpsslc-pro) opens the "Unlock this feature with
 * Pro" popup, which names the feature and links to the pricing. The popup is this plugin's own
 * markup, styles and script (no other WPSyncSheets plugin or library is needed).
 *
 * @package contactsheets-lite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WPSSLC_Pro_Features' ) ) {

	/**
	 * Locked Pro features.
	 */
	final class WPSSLC_Pro_Features {

		/**
		 * Where "Buy Pro" goes.
		 */
		const PRICING_URL = 'https://www.wpsyncsheets.com/wpsyncsheets-for-contact-form-7/#pricing_section';

		/**
		 * Script and style handle.
		 */
		const HANDLE = 'wpsslc-pro-modal';

		/**
		 * Register the hooks.
		 *
		 * @return void
		 */
		public static function hooks() {
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
			add_action( 'admin_footer', array( __CLASS__, 'print_modal' ) );
		}

		/**
		 * The Pro features, in the order the popup lists them.
		 *
		 * @return array<string,array{name:string,summary:string}>
		 */
		public static function features() {
			return array(
				'edit_headers'      => array(
					'name'    => __( 'Rename sheet headers', 'contactsheets-lite' ),
					'summary' => __( 'Rename sheet headers (spreadsheet columns)', 'contactsheets-lite' ),
				),
				'sort_headers'      => array(
					'name'    => __( 'Reorder sheet headers', 'contactsheets-lite' ),
					'summary' => __( 'Drag sheet headers into any order', 'contactsheets-lite' ),
				),
				'background_sync'   => array(
					'name'    => __( 'Background sync', 'contactsheets-lite' ),
					'summary' => __( 'Background sync to Google Sheets with automatic retries', 'contactsheets-lite' ),
				),
				'row_input_format'  => array(
					'name'    => __( 'Row Input Format Option', 'contactsheets-lite' ),
					'summary' => __( 'Row input format: User Entered or Raw', 'contactsheets-lite' ),
				),
				'user_agent'        => array(
					'name'    => __( 'User Agent column', 'contactsheets-lite' ),
					'summary' => __( 'User Agent column with every submission', 'contactsheets-lite' ),
				),
				'shorten_ip'        => array(
					'name'    => __( 'Shorten IP addresses', 'contactsheets-lite' ),
					'summary' => __( 'Shorten IP addresses for privacy rules such as GDPR', 'contactsheets-lite' ),
				),
				'sheet_status'      => array(
					'name'    => __( 'Spreadsheet checks', 'contactsheets-lite' ),
					'summary' => __( 'Check every form\'s spreadsheet from the Save to DB list', 'contactsheets-lite' ),
				),
				'connection_status' => array(
					'name'    => __( 'Connection status and test', 'contactsheets-lite' ),
					'summary' => __( 'Connection status with a one-click connection test', 'contactsheets-lite' ),
				),
				'delete_data'       => array(
					'name'    => __( 'Delete Plugin Data on Uninstall', 'contactsheets-lite' ),
					'summary' => __( 'Remove every setting and saved entry when the plugin is deleted', 'contactsheets-lite' ),
				),
			);
		}

		/**
		 * Whether this is one of the screens with locked features: the plugin's page, the Contact
		 * Form 7 editor and the Setup Wizard (same page).
		 *
		 * @return bool
		 */
		private static function on_screen() {
			$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Which screen; display only.
			return is_admin() && in_array( $page, array( 'wpcf7', 'wpcf7-new', 'wpsyncsheets-for-contact-form-7' ), true );
		}

		/**
		 * The "Pro" tag after a Pro feature's title (as WPSyncSheets For WooCommerce Lite); it opens the popup
		 * for $feature (a link to the pricing without script).
		 *
		 * @param string $feature Feature key.
		 * @return string
		 */
		public static function tag( $feature ) {
			$features = self::features();
			$name     = isset( $features[ $feature ] ) ? $features[ $feature ]['name'] : '';
			return '<a class="wpsslc-pro-tag" href="' . esc_url( self::PRICING_URL ) . '" target="_blank" rel="noopener noreferrer" data-wpsslc-pro="' . esc_attr( $feature ) . '"'
				/* translators: %s: feature name. */
				. ' aria-label="' . esc_attr( sprintf( __( '%s is a Pro feature. Upgrade To Pro', 'contactsheets-lite' ), $name ) ) . '"'
				. ' title="' . esc_attr__( 'Available in Pro', 'contactsheets-lite' ) . '">' . esc_html__( 'Pro', 'contactsheets-lite' ) . '</a>';
		}

		/**
		 * Attributes that make a locked control open the popup for $feature (for the existing icons).
		 *
		 * @param string $feature Feature key.
		 * @return string
		 */
		public static function attrs( $feature ) {
			$features = self::features();
			$name     = isset( $features[ $feature ] ) ? $features[ $feature ]['name'] : '';
			/* translators: %s: feature name. */
			return ' data-wpsslc-pro="' . esc_attr( $feature ) . '" role="button" tabindex="0" aria-label="' . esc_attr( sprintf( __( '%s is a Pro feature. Upgrade To Pro', 'contactsheets-lite' ), $name ) ) . '"';
		}

		/**
		 * The locked "User Agent" card at the end of the Sheet Headers list: no form fields, so it is
		 * never saved, counted or selected by "Select All".
		 *
		 * @return string
		 */
		public static function user_agent_header_html() {
			return '<li class="default-form-sheet ui-state-default ui-state-disabled wpsslc-pro-header"' . self::attrs( 'user_agent' ) . '>'
				. '<label><span class="orderSheet-left"><span class="contacttextfield">' . esc_html__( 'User Agent', 'contactsheets-lite' ) . '</span></span>'
				. '<span class="orderSheet-right"><span class="wpsslc-pro-tag wpsslc-pro-tag--compact">' . esc_html__( 'Pro', 'contactsheets-lite' ) . '</span></span></label>'
				. '<span class="fieldsmap">' . esc_html__( 'Map Field : ', 'contactsheets-lite' ) . 'user-agent</span>'
				. '</li>';
		}

		/**
		 * The locked "Google Sheets sync" card above the Save to DB list (Pro's background sync).
		 *
		 * @return void
		 */
		public static function sync_card() {
			?>
			<div class="wpsslc-pro-card wpsslc-pro-locked">
				<div class="wpsslc-pro-card__head">
					<h3 class="wpsslc-pro-card__title"><?php esc_html_e( 'Google Sheets sync', 'contactsheets-lite' ); ?></h3>
					<?php echo self::tag( 'background_sync' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tag(). ?>
				</div>
				<p class="wpsslc-pro-card__text"><?php esc_html_e( 'Submissions are sent to Google in the background, so visitors never wait. Rows that could not be sent are retried automatically a few times.', 'contactsheets-lite' ); ?></p>
				<div class="wpsslc-pro-card__body">
					<span class="wpsslc-pro-locked__muted"><strong>&ndash;</strong> <?php esc_html_e( 'waiting', 'contactsheets-lite' ); ?></span>
					<span class="wpsslc-pro-locked__muted"><strong>&ndash;</strong> <?php esc_html_e( 'not sent', 'contactsheets-lite' ); ?></span>
					<span class="wpsslc-pro-locked__muted"><strong>&ndash;</strong> <?php esc_html_e( 'sent (last 7 days)', 'contactsheets-lite' ); ?></span>
					<button type="button" class="wpsslc-pro-card__button wpsslc-pro-disabled" data-wpsslc-pro="background_sync"><?php esc_html_e( 'Retry now', 'contactsheets-lite' ); ?></button>
				</div>
			</div>
			<?php
		}

		/**
		 * The locked "Connection status" card on API Integration (Pro's connection test).
		 *
		 * @return void
		 */
		public static function connection_card() {
			?>
			<div class="wpsslc-pro-card wpsslc-pro-locked wpsslc-pro-card--connection">
				<div class="wpsslc-pro-card__head">
					<h3 class="wpsslc-pro-card__title"><?php esc_html_e( 'Connection status', 'contactsheets-lite' ); ?></h3>
					<?php echo self::tag( 'connection_status' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tag(). ?>
				</div>
				<p class="wpsslc-pro-card__text"><?php esc_html_e( 'Check that Google accepts the connection and that every form\'s spreadsheet can be opened, with the reason and the fix when one can\'t.', 'contactsheets-lite' ); ?></p>
				<div class="wpsslc-pro-card__body">
					<button type="button" class="wpsslc-pro-card__button wpsslc-pro-disabled" data-wpsslc-pro="connection_status"><?php esc_html_e( 'Test connection', 'contactsheets-lite' ); ?></button>
				</div>
			</div>
			<?php
		}

		/**
		 * The locked "Delete Plugin Data on Uninstall" card on API Integration: a preview only. Lite's
		 * own uninstall (uninstall.php) is unchanged.
		 *
		 * @return void
		 */
		public static function uninstall_card() {
			?>
			<div class="wpsslc-pro-card wpsslc-pro-locked wpsslc-pro-card--uninstall">
				<div class="wpsslc-pro-card__head">
					<h3 class="wpsslc-pro-card__title"><?php esc_html_e( 'Delete Plugin Data on Uninstall', 'contactsheets-lite' ); ?></h3>
					<?php echo self::tag( 'delete_data' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tag(). ?>
				</div>
				<p class="wpsslc-pro-card__text"><?php esc_html_e( 'Applies to the whole site. Off: deleting the plugin keeps your settings, Google connection, form settings and saved entries, so a reinstall picks up where you left off. On: every WPSyncSheets setting, form setting, saved entry and uploaded file is removed from this site when the plugin is deleted. Nothing in Google Sheets is changed.', 'contactsheets-lite' ); ?></p>
				<div class="wpsslc-pro-card__body">
					<button type="button" class="wpsslc-pro-switch wpsslc-pro-disabled" data-wpsslc-pro="delete_data" role="switch" aria-checked="false">
						<span class="wpsslc-pro-switch__track" aria-hidden="true"></span>
						<span class="wpsslc-pro-switch__label"><?php esc_html_e( 'Enable', 'contactsheets-lite' ); ?></span>
					</button>
				</div>
			</div>
			<?php
		}

		/**
		 * Styles and script on the screens with locked features.
		 *
		 * @return void
		 */
		public static function enqueue() {
			if ( ! self::on_screen() ) {
				return;
			}
			$css = WPSSLC_PATH . 'assets/css/wpsslc-pro-modal.css';
			$js  = WPSSLC_PATH . 'assets/js/wpsslc-pro-modal.js';
			wp_enqueue_style( 'dashicons' );
			wp_enqueue_style( self::HANDLE, WPSSLC_URL . 'assets/css/wpsslc-pro-modal.css', array( 'dashicons' ), WPSSLC_VERSION . '-' . ( file_exists( $css ) ? filemtime( $css ) : '0' ) );
			wp_enqueue_script( self::HANDLE, WPSSLC_URL . 'assets/js/wpsslc-pro-modal.js', array(), WPSSLC_VERSION . '-' . ( file_exists( $js ) ? filemtime( $js ) : '0' ), true );
			$names = array();
			foreach ( self::features() as $key => $feature ) {
				$names[ $key ] = array( $feature['name'], $feature['summary'] );
			}
			wp_localize_script(
				self::HANDLE,
				'wpsslcProFeatures',
				array(
					'features' => $names,
					'i18n'     => array(
						/* translators: %s: feature name, e.g. Shorten IP addresses */
						'titleNamed' => __( 'Unlock %s with Pro', 'contactsheets-lite' ),
						'title'      => __( 'Unlock this feature with Pro', 'contactsheets-lite' ),
						/* translators: 1: feature name, 2: the plugin name, WPSyncSheets For Contact Form 7 Pro */
						'leadNamed'  => __( '%1$s is available in %2$s. Upgrade to use it, along with every other Pro feature.', 'contactsheets-lite' ),
						/* translators: %2$s: the plugin name, WPSyncSheets For Contact Form 7 Pro */
						'lead'       => __( 'This feature is available in %2$s. Upgrade to use it, along with every other Pro feature.', 'contactsheets-lite' ),
						'product'    => __( 'WPSyncSheets For Contact Form 7 Pro', 'contactsheets-lite' ),
					),
				)
			);
		}

		/**
		 * The popup, once per screen (hidden until a locked feature is clicked), in the design of
		 * WPSyncSheets For WooCommerce Lite's Pro popup.
		 *
		 * @return void
		 */
		public static function print_modal() {
			if ( ! self::on_screen() ) {
				return;
			}
			?>
			<div class="wpsslc-pro-modal" id="wpsslc-pro-modal" hidden data-wpsslc-pro-overlay>
				<div class="wpsslc-pro-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="wpsslc-pro-modal-title" aria-describedby="wpsslc-pro-modal-text" tabindex="-1">
					<button type="button" class="wpsslc-pro-modal__close" data-wpsslc-pro-close aria-label="<?php esc_attr_e( 'Close', 'contactsheets-lite' ); ?>">
						<span class="wpsslc-pro-modal__svg" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" focusable="false"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></span>
					</button>
					<div class="wpsslc-pro-modal__head">
						<div class="wpsslc-pro-modal__icon">
							<svg width="44" height="44" viewBox="-1 -4 47 47" fill="none" role="img" aria-label="<?php esc_attr_e( 'WPSyncSheets', 'contactsheets-lite' ); ?>" focusable="false">
								<path d="M36.2002 8.61199C38.243 11.1825 39.513 14.2645 39.8852 17.5H38.6662C38.2999 14.5388 37.125 11.7211 35.2526 9.36507C32.9625 6.48338 29.7639 4.46227 26.178 3.63112C22.5922 2.79997 18.8306 3.20779 15.5062 4.7881C13.789 5.60441 12.0393 6.93826 10.5479 8.41539C9.70203 9.2531 8.90189 10.1739 8.2153 11.1251L7.50032 10.4853C9.26779 7.5443 11.8678 5.17749 14.9866 3.69493C18.558 1.99719 22.5991 1.55908 26.4513 2.45198C30.3036 3.34489 33.7399 5.51618 36.2002 8.61199Z" stroke="#4169E1" stroke-width="4"/>
								<path d="M8.5694 30.0919C6.65986 27.5804 5.4724 24.61 5.11464 21.5H6.13715C6.49006 24.3874 7.60271 27.1429 9.37769 29.4773C11.559 32.3462 14.6203 34.4211 18.093 35.3846C21.5657 36.3481 25.2585 36.1469 28.606 34.812C30.3524 34.1156 32.1489 32.8985 33.6988 31.5408C34.5551 30.7906 35.3731 29.9651 36.0936 29.1112L36.683 29.7516C34.7437 32.4346 32.076 34.5215 28.9822 35.7552C25.4284 37.1723 21.5082 37.3859 17.8215 36.363C14.1349 35.3402 10.885 33.1374 8.5694 30.0919Z" stroke="#4169E1" stroke-width="4"/>
								<path d="M33.0578 19.0665L38.9976 26L45 19H41.2131H37.0273H33L33.0578 19.0665Z" fill="#4169E1"/>
								<path d="M11.9422 21.9335L6.00243 15L0 22L3.78693 22L7.97269 22L12 22L11.9422 21.9335Z" fill="#4169E1"/>
							</svg>
						</div>
						<span class="wpsslc-pro-modal__pill">
							<span class="wpsslc-pro-modal__svg" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" focusable="false"><path d="M3 8l4.5 4L12 5l4.5 7L21 8l-2 11H5L3 8z" fill="currentColor"/></svg></span>
							<span><?php esc_html_e( 'PRO FEATURE', 'contactsheets-lite' ); ?></span>
						</span>
					</div>
					<h2 class="wpsslc-pro-modal__title" id="wpsslc-pro-modal-title"><?php esc_html_e( 'Unlock this feature with Pro', 'contactsheets-lite' ); ?></h2>
					<p class="wpsslc-pro-modal__text" id="wpsslc-pro-modal-text"></p>
					<p class="wpsslc-pro-modal__list-title"><?php esc_html_e( 'Also included in Pro:', 'contactsheets-lite' ); ?></p>
					<ul class="wpsslc-pro-modal__list" data-wpsslc-pro-list></ul>
					<div class="wpsslc-pro-modal__actions">
						<button type="button" class="wpsslc-pro-modal__button wpsslc-pro-modal__button--ghost" data-wpsslc-pro-close><?php esc_html_e( 'Maybe later', 'contactsheets-lite' ); ?></button>
						<a class="wpsslc-pro-modal__button wpsslc-pro-modal__button--primary" href="<?php echo esc_url( self::PRICING_URL ); ?>" target="_blank" rel="noopener noreferrer" data-wpsslc-pro-buy>
							<span><?php esc_html_e( 'Buy Pro', 'contactsheets-lite' ); ?></span>
							<span class="wpsslc-pro-modal__svg" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" focusable="false"><path d="M7 17L17 7M9 7h8v8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
							<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'contactsheets-lite' ); ?></span>
						</a>
					</div>
					<p class="wpsslc-pro-modal__note"><?php esc_html_e( 'Opens the pricing in a new tab. Your settings here stay as they are.', 'contactsheets-lite' ); ?></p>
				</div>
			</div>
			<?php
		}
	}
}
