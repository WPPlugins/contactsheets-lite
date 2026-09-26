<?php
/**
 * View step: Complete
 *
 * @package contactsheets-lite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
?>
<div class="wpsslc-wizard-step-content" id="wpsslc-step-complete" style="text-align: center; padding: 20px 0;">
	<div class="wpsslc-success-badge">
		<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#047857" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display: block;">
			<polyline points="20 6 9 17 4 12"></polyline>
		</svg>
	</div>

	<h2><?php esc_html_e( 'Setup Complete!', 'contactsheets-lite' ); ?></h2>
	<p style="font-size: 16px; color: #475569; max-width: 600px; margin: 0 auto 30px;">
		<?php esc_html_e( 'Contact Form 7 synchronization with Google Sheets is now completely set up and ready to go in real-time.', 'contactsheets-lite' ); ?>
	</p>

	<div class="wpsslc-configured-summary" style="max-width: 500px; margin: 0 auto 35px; text-align: left;">
		<h3><?php esc_html_e( 'Configuration Checklist', 'contactsheets-lite' ); ?></h3>
		<ul>
			<li>✓ <?php esc_html_e( 'API Integration', 'contactsheets-lite' ); ?></li>
			<li>✓ <?php esc_html_e( 'Database Setup', 'contactsheets-lite' ); ?></li>
			<li>✓ <?php esc_html_e( 'Form Configuration', 'contactsheets-lite' ); ?></li>
			<li>✓ <?php esc_html_e( 'Field Mapping', 'contactsheets-lite' ); ?></li>
			<li>✓ <?php esc_html_e( 'Settings', 'contactsheets-lite' ); ?></li>
			<li>✓ <?php esc_html_e( 'Testing & Verification', 'contactsheets-lite' ); ?></li>
		</ul>
	</div>

	<div class="wpsslc-complete-cards" style="display: flex; justify-content: center; gap: 16px; margin-bottom: 30px; flex-wrap: wrap;">
		<button type="button" id="wpsslc-wizard-finish" class="wpsslc-button wpsslc-button-primary" style="padding: 12px 24px; font-size: 14px;">
			<?php esc_html_e( 'Go to Dashboard', 'contactsheets-lite' ); ?>
		</button>
		<button type="button" id="wpsslc-wizard-view-settings" class="wpsslc-button wpsslc-button-secondary" style="padding: 12px 24px; font-size: 14px;">
			<?php esc_html_e( 'View Settings', 'contactsheets-lite' ); ?>
		</button>
	</div>

	<div class="wpsslc-step-help" style="border-top: 1px solid #e2e8f0; padding-top: 25px; max-width: 600px; margin: 0 auto; text-align: center;">
		<p style="color: #64748b; font-size: 13px; margin: 0;">
			<?php
			/* translators: %s: Documentation link */
			printf( wp_kses( __( 'Need help or want to configure more settings? Visit our <a href="%s" target="_blank">Documentation</a>.', 'contactsheets-lite' ), array( 'a' => array( 'href' => array(), 'target' => array() ) ) ), esc_url( defined( 'WPSSLC_DOC_MENU_URL' ) ? WPSSLC_DOC_MENU_URL . '/wpssc-introduction/' : 'https://wpsyncsheets.com/docs/' ) );
			?>
		</p>
	</div>
</div>
