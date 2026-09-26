<?php
/**
 * View step: Testing Connection for WPSyncSheets Lite For Contact Form 7
 *
 * @package contactsheets-lite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$wpsslc_state   = WPSSLC_Setup_Wizard_State::get_state();
$wpsslc_form_id = ! empty( $wpsslc_state['selected_form_id'] ) ? intval( $wpsslc_state['selected_form_id'] ) : ( isset( $wpsslc_form_id ) ? intval( $wpsslc_form_id ) : 0 );

if ( ! $wpsslc_form_id ) : ?>
	<div class="wpsslc-wizard-empty-form-state" style="text-align: center; padding: 40px 20px;">
		<p style="color: #64748b; margin-bottom: 20px;"><?php esc_html_e( 'Please go back and select a form first.', 'contactsheets-lite' ); ?></p>
		<div class="wpsslc-step-actions" style="margin-top: 20px; border-top: 1px solid #e2e8f0; padding-top: 18px;">
			<div class="wpsslc-step-actions-left">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&step=form&wizard=1' ) ); ?>" class="wpsslc-button wpsslc-button-secondary"><?php esc_html_e( 'Back to Form Selection', 'contactsheets-lite' ); ?></a>
			</div>
		</div>
	</div>
	<?php
	return;
endif;

$wpsslc_sheet_name = 'Sheet1';
$wpsslc_form_title = 'Contact Form 7';

$wpsslc_form_post = get_post( $wpsslc_form_id );
if ( $wpsslc_form_post && ! empty( $wpsslc_form_post->post_title ) ) {
	$wpsslc_form_title = $wpsslc_form_post->post_title;
}

$wpsslc_google_api = WPSSLC_Plugin_Settings::wpsslc_google_api();
$wpsslc_form_data  = $wpsslc_google_api->wpsslc_option( 'wpssc_cf_settings', '', $wpsslc_form_id );
if ( is_array( $wpsslc_form_data ) && ! empty( $wpsslc_form_data[0]['sheetname'] ) ) {
	$wpsslc_sheet_name = $wpsslc_form_data[0]['sheetname'];
}
?>
<div class="wpsslc-wizard-step-content" id="wpsslc-step-testing" data-form-id="<?php echo esc_attr( $wpsslc_form_id ); ?>">
	<h2><?php esc_html_e( 'Test Integration & Live Sync', 'contactsheets-lite' ); ?></h2>
	<p><?php esc_html_e( 'Verify that your Google Sheets connection and column mappings are working perfectly by running an automated test synchronization.', 'contactsheets-lite' ); ?></p>

	<div class="wpsslc-test-card">
		<div class="wpsslc-test-card-header">
			<div class="wpsslc-target-config">
				<h4><?php esc_html_e( 'Target Configuration', 'contactsheets-lite' ); ?></h4>
				<span><?php
					echo wp_kses_post(
						sprintf(
							/* translators: 1: Form title, 2: Sheet tab name */
							esc_html__( 'Form: %1$s | Sheet Tab: %2$s', 'contactsheets-lite' ),
							'<strong>' . esc_html( $wpsslc_form_title ) . '</strong>',
							'<strong>' . esc_html( $wpsslc_sheet_name ) . '</strong>'
						)
					);
				?></span>
			</div>
			<button type="button" id="wpsslc-run-test-btn" class="wpsslc-button wpsslc-button-primary">
				<?php esc_html_e( 'Run Test Sync', 'contactsheets-lite' ); ?>
			</button>
		</div>

		<div id="wpsslc-test-result" class="wpsslc-test-result" style="display: none;"></div>
	</div>

	<div class="wpsslc-step-actions" style="margin-top: 30px; border-top: 1px solid #e2e8f0; padding-top: 18px;">
		<div class="wpsslc-step-actions-left">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&exit_wizard=1' ) ); ?>" class="wpsslc-exit-link" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to exit the setup wizard? Your progress will be saved.', 'contactsheets-lite' ) ); ?>');"><?php esc_html_e( 'Exit Setup Wizard', 'contactsheets-lite' ); ?></a>
		</div>
		<div class="wpsslc-step-actions-right">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&step=settings&wizard=1' ) ); ?>" class="wpsslc-button wpsslc-button-secondary"><?php esc_html_e( 'Back', 'contactsheets-lite' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&step=complete&wizard=1' ) ); ?>" id="wpsslc-continue-complete-btn" class="wpsslc-button wpsslc-button-primary"><?php esc_html_e( 'Skip / Finish Setup', 'contactsheets-lite' ); ?></a>
		</div>
	</div>
</div>
