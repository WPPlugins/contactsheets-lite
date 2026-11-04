<?php
/**
 * View step: API Integration for WPSyncSheets Lite For Contact Form 7
 *
 * @package contactsheets-lite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$wpsslc_google_api                   = WPSSLC_Plugin_Settings::wpsslc_google_api();
$wpsslc_google_settings_value        = $wpsslc_google_api->wpsslc_option( 'wpssc_google_settings' );
$wpsslc_client_id                    = isset( $wpsslc_google_settings_value[0] ) ? $wpsslc_google_settings_value[0] : '';
$wpsslc_client_secret                = isset( $wpsslc_google_settings_value[1] ) ? $wpsslc_google_settings_value[1] : '';
$wpsslc_is_connected                 = $wpsslc_google_api->checkcredenatials();
$wpsslc_oauth_mode                   = ContactsheetsLite\WPSSLC_Google_API_Functions::wpsslc_get_oauth_mode();
$wpsslc_google_email                 = $wpsslc_google_api->get_google_account_email();
$wpsslc_site_url                     = isset( $_SERVER['SERVER_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_NAME'] ) ) : '';
$wpsslc_site_url                     = str_replace( 'www.', '', $wpsslc_site_url );

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- External OAuth error redirect parameter.
$wpsslc_error_message = isset( $_GET['error'] ) ? sanitize_text_field( wp_unslash( $_GET['error'] ) ) : '';
$wpsslc_error_title   = esc_html__( 'Connection Error:', 'contactsheets-lite' );
if ( 'access_denied' === $wpsslc_error_message ) {
	$wpsslc_error_title   = esc_html__( 'Connection Cancelled:', 'contactsheets-lite' );
	$wpsslc_error_message = esc_html__( 'The Google Sheets connection was cancelled. Click "Connect with Google" to try again.', 'contactsheets-lite' );
} elseif ( 'invalid_grant' === $wpsslc_error_message ) {
	$wpsslc_error_title   = esc_html__( 'Connection Error:', 'contactsheets-lite' );
	$wpsslc_error_message = esc_html__( 'The authorization code is invalid or has expired. Please try connecting again.', 'contactsheets-lite' );
} elseif ( ! empty( $wpsslc_error_message ) ) {
	$wpsslc_error_title   = esc_html__( 'Connection Error:', 'contactsheets-lite' );
	$wpsslc_error_message = str_replace( '_', ' ', $wpsslc_error_message );
}
?>
<div class="wpsslc-wizard-step-content" id="wpsslc-step-api" data-oauth-mode="<?php echo esc_attr( $wpsslc_oauth_mode ); ?>">
	<h2><?php esc_html_e( 'Connect Google Sheets API', 'contactsheets-lite' ); ?></h2>
	<p><?php esc_html_e( 'Connect your WordPress site to Google Sheets to enable automated form submission synchronization.', 'contactsheets-lite' ); ?></p>

	<?php if ( ! empty( $wpsslc_error_message ) ) : ?>
		<div class="wpsslc-wizard-alert error">
			<span class="wpsslc-alert-icon">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
			</span>
			<span class="wpsslc-wizard-alert-text">
				<strong><?php echo esc_html( $wpsslc_error_title ); ?></strong> <?php echo esc_html( $wpsslc_error_message ); ?>
			</span>
			<button type="button" class="wpsslc-wizard-alert-close" aria-label="<?php esc_attr_e( 'Dismiss alert', 'contactsheets-lite' ); ?>">&times;</button>
		</div>
	<?php endif; ?>

	<!-- Direct setup section -->
	<div id="wpsslc-direct-setup-section" class="wpsslc-api-section" style="<?php echo ( 'direct' === $wpsslc_oauth_mode ) ? '' : 'display: none;'; ?>">
		<div class="wpsslc-connection-status <?php echo $wpsslc_is_connected ? 'connected' : 'ready'; ?>">
			<span class="status-indicator"></span>
			<span class="status-text">
				<?php if ( $wpsslc_is_connected ) : ?>
					<strong><?php esc_html_e( 'Google Sheets Connected ✓', 'contactsheets-lite' ); ?></strong>
				<?php else : ?>
					<strong><?php esc_html_e( 'Ready to connect', 'contactsheets-lite' ); ?></strong>
				<?php endif; ?>
			</span>
		</div>

		<?php if ( $wpsslc_is_connected && ! empty( $wpsslc_google_email ) ) : ?>
			<div class="wpsslc-connected-account-info">
				<span class="wpsslc-account-email-label"><?php esc_html_e( 'Connected Account:', 'contactsheets-lite' ); ?></span>
				<span class="wpsslc-account-email"><?php echo esc_html( $wpsslc_google_email ); ?></span>
				<span class="wpsslc-account-verified-icon">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display: block;"><circle cx="12" cy="12" r="10"></circle><polyline points="8 12 11 15 16 9"></polyline></svg>
				</span>
			</div>
		<?php endif; ?>

		<div class="wpsslc-api-actions">
			<?php if ( $wpsslc_is_connected ) : ?>
				<a href="?page=wpsyncsheets-for-contact-form-7&step=form&wizard=1" class="wpsslc-button wpsslc-button-primary"><?php esc_html_e( 'Continue', 'contactsheets-lite' ); ?></a>
				<button type="button" id="wpsslc-api-reset" class="wpsslc-button wpsslc-button-danger"><?php esc_html_e( 'Disconnect', 'contactsheets-lite' ); ?></button>
			<?php else : ?>
				<button type="button" id="wpsslc-api-connect-direct" class="wpsslc-button wpsslc-button-primary wpsslc-button-large">
					<?php esc_html_e( 'Connect with Google', 'contactsheets-lite' ); ?>
				</button>
			<?php endif; ?>
		</div>

		<?php if ( ! $wpsslc_is_connected && ! ( class_exists( 'WPSSLC_Live_Preview' ) && WPSSLC_Live_Preview::active() ) ) : // Not in a Live Preview: own credentials cannot return to a preview site. ?>
			<div class="wpsslc-advanced-toggle-container">
				<h4><?php esc_html_e( 'Advanced Setup', 'contactsheets-lite' ); ?></h4>
				<p><?php esc_html_e( 'For users who already have their own Google OAuth credentials.', 'contactsheets-lite' ); ?></p>
				<button type="button" id="wpsslc-toggle-to-manual" class="wpsslc-button wpsslc-button-secondary" onclick="document.getElementById('wpsslc-direct-setup-section').style.display='none'; document.getElementById('wpsslc-manual-setup-section').style.display='block';">
					<?php esc_html_e( 'Use Manual Setup', 'contactsheets-lite' ); ?>
				</button>
			</div>
		<?php endif; ?>
	</div>

	<!-- Manual / Legacy setup section -->
	<div id="wpsslc-manual-setup-section" class="wpsslc-api-section" style="<?php echo ( 'direct' === $wpsslc_oauth_mode ) ? 'display: none;' : ''; ?>">
		<div class="wpsslc-connection-status <?php echo $wpsslc_is_connected ? 'connected' : 'disconnected'; ?>">
			<span class="status-indicator"></span>
			<span class="status-text">
				<?php if ( $wpsslc_is_connected ) : ?>
					<strong><?php esc_html_e( 'Google Sheets Connected ✓', 'contactsheets-lite' ); ?></strong>
				<?php else : ?>
					<strong><?php esc_html_e( 'Not Connected', 'contactsheets-lite' ); ?></strong>
				<?php endif; ?>
			</span>
		</div>

		<?php if ( $wpsslc_is_connected && ! empty( $wpsslc_google_email ) ) : ?>
			<div class="wpsslc-connected-account-info">
				<span class="wpsslc-account-email-label"><?php esc_html_e( 'Connected Account:', 'contactsheets-lite' ); ?></span>
				<span class="wpsslc-account-email"><?php echo esc_html( $wpsslc_google_email ); ?></span>
				<span class="wpsslc-account-verified-icon">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display: block;"><circle cx="12" cy="12" r="10"></circle><polyline points="8 12 11 15 16 9"></polyline></svg>
				</span>
			</div>
		<?php endif; ?>

		<form id="wpsslc-api-form" method="post" action="">
			<div class="wpsslc-form-group">
				<label for="client_id"><?php esc_html_e( 'Google Client ID', 'contactsheets-lite' ); ?></label>
				<input type="text" id="client_id" name="client_id" value="<?php echo esc_attr( $wpsslc_client_id ); ?>" placeholder="<?php esc_attr_e( 'Enter your Google Client ID', 'contactsheets-lite' ); ?>" required <?php disabled( $wpsslc_is_connected ); ?> />
			</div>

			<div class="wpsslc-form-group">
				<label for="client_secret"><?php esc_html_e( 'Google Client Secret', 'contactsheets-lite' ); ?></label>
				<input type="password" id="client_secret" name="client_secret" value="<?php echo esc_attr( $wpsslc_client_secret ); ?>" placeholder="<?php esc_attr_e( 'Enter your Google Client Secret', 'contactsheets-lite' ); ?>" required <?php disabled( $wpsslc_is_connected ); ?> />
			</div>

			<div class="wpsslc-api-actions">
				<?php if ( $wpsslc_is_connected ) : ?>
					<a href="?page=wpsyncsheets-for-contact-form-7&step=form&wizard=1" class="wpsslc-button wpsslc-button-secondary"><?php esc_html_e( 'Skip / Continue', 'contactsheets-lite' ); ?></a>
					<button type="button" id="wpsslc-api-reset-manual" class="wpsslc-button wpsslc-button-danger"><?php esc_html_e( 'Disconnect', 'contactsheets-lite' ); ?></button>
				<?php else : ?>
					<button type="button" id="wpsslc-toggle-to-direct" class="wpsslc-button wpsslc-button-secondary" onclick="document.getElementById('wpsslc-manual-setup-section').style.display='none'; document.getElementById('wpsslc-direct-setup-section').style.display='block';">
						<?php esc_html_e( '← Use One-Click Setup', 'contactsheets-lite' ); ?>
					</button>
					<button type="submit" class="wpsslc-button wpsslc-button-primary">
						<?php esc_html_e( 'Authorize & Connect', 'contactsheets-lite' ); ?>
					</button>
				<?php endif; ?>
			</div>
		</form>
	</div>

	<!-- Universal Help Card -->
	<div class="wpsslc-step-help">
		<h4><?php esc_html_e( 'Need help obtaining Google API credentials?', 'contactsheets-lite' ); ?></h4>
		<p><?php
			/* translators: %s: Documentation link */
			printf( wp_kses( __( 'Please follow our step-by-step <a href="%s" target="_blank">Google Sheets API Setup Documentation</a> to create your OAuth 2.0 Client Credentials in Google Cloud Console.', 'contactsheets-lite' ), array( 'a' => array( 'href' => array(), 'target' => array() ) ) ), esc_url( 'https://docs.wpsyncsheets.com/wpssc-google-sheets-api-settings/' ) );
		?></p>
	</div>

	<!-- Universal Authorized Domain and URI Table -->
	<div class="wpsslc-api-settings-panel" style="margin-top: 20px;">
		<div class="generalSetting-section copy-url-table">
			<ul>
				<li>
					<label><?php esc_html_e( 'Authorized Domain :', 'contactsheets-lite' ); ?></label>
					<div class="copy-url-text">
						<span id="authorized_domain"><?php echo esc_html( $wpsslc_site_url ); ?></span>
						<span class="copy-icon" id="a_domain" onclick="wpsslcCopy('authorized_domain','a_domain');">
							<svg width="15" height="18" viewBox="0 0 15 18" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M2.16667 17.3334C1.70833 17.3334 1.31597 17.1702 0.989583 16.8438C0.663194 16.5174 0.5 16.1251 0.5 15.6667V4.00008H2.16667V15.6667H11.3333V17.3334H2.16667ZM5.5 14.0001C5.04167 14.0001 4.64931 13.8369 4.32292 13.5105C3.99653 13.1841 3.83333 12.7917 3.83333 12.3334V2.33341C3.83333 1.87508 3.99653 1.48272 4.32292 1.15633C4.64931 0.829942 5.04167 0.666748 5.5 0.666748H13 C13.4583 0.666748 13.8507 0.829942 14.1771 1.15633C14.5035 1.48272 14.6667 1.87508 14.6667 2.33341V12.3334C14.6667 12.7917 14.5035 13.1841 14.1771 13.5105C13.8507 13.8369 13.4583 14.0001 13 14.0001H5.5ZM5.5 12.3334H13V2.33341H5.5V12.3334Z" fill="#383E46"/>
							</svg>
							<span class="tooltip-text"><?php esc_html_e( 'Copied', 'contactsheets-lite' ); ?></span>
						</span>
					</div>
				</li>
				<li>
					<label><?php esc_html_e( 'Authorised redirect URIs :', 'contactsheets-lite' ); ?></label>
					<div class="copy-url-text">
						<span id="authorized_uri"><?php 
						$wpsslc_redirect_uri = admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7' );
						if ( is_ssl() ) {
							$wpsslc_redirect_uri = str_replace( 'http://', 'https://', $wpsslc_redirect_uri );
						}
						echo esc_html( $wpsslc_redirect_uri );
						?></span>
						<span class="copy-icon" onclick="wpsslcCopy('authorized_uri','a_uri');" id="a_uri">
							<svg width="15" height="18" viewBox="0 0 15 18" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M2.16667 17.3334C1.70833 17.3334 1.31597 17.1702 0.989583 16.8438C0.663194 16.5174 0.5 16.1251 0.5 15.6667V4.00008H2.16667V15.6667H11.3333V17.3334H2.16667ZM5.5 14.0001C5.04167 14.0001 4.64931 13.8369 4.32292 13.5105C3.99653 13.1841 3.83333 12.7917 3.83333 12.3334V2.33341C3.83333 1.87508 3.99653 1.48272 4.32292 1.15633C4.64931 0.829942 5.04167 0.666748 5.5 0.666748H13 C13.4583 0.666748 13.8507 0.829942 14.1771 1.15633C14.5035 1.48272 14.6667 1.87508 14.6667 2.33341V12.3334C14.6667 12.7917 14.5035 13.1841 14.1771 13.5105C13.8507 13.8369 13.4583 14.0001 13 14.0001H5.5ZM5.5 12.3334H13V2.33341H5.5V12.3334Z" fill="#383E46"/>
							</svg>
							<span class="tooltip-text"><?php esc_html_e( 'Copied', 'contactsheets-lite' ); ?></span>
						</span>
					</div>
				</li>
			</ul>
		</div>
	</div>

	<!-- Step Actions Bar with Exit Link -->
	<div class="wpsslc-step-actions" style="margin-top: 24px; border-top: 1px solid #e2e8f0; padding-top: 18px;">
		<div class="wpsslc-step-actions-left">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&exit_wizard=1' ) ); ?>" class="wpsslc-exit-link" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to exit the setup wizard? Your progress will be saved.', 'contactsheets-lite' ) ); ?>');">
				<?php esc_html_e( 'Exit Setup Wizard', 'contactsheets-lite' ); ?>
			</a>
		</div>
		<div class="wpsslc-step-actions-right">
			<?php if ( $wpsslc_is_connected ) : ?>
				<a href="?page=wpsyncsheets-for-contact-form-7&step=form&wizard=1" class="wpsslc-button wpsslc-button-primary">
					<?php esc_html_e( 'Continue', 'contactsheets-lite' ); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>
</div>
