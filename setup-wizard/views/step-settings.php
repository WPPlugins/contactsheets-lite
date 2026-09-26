<?php
/**
 * View step: Settings
 *
 * @package contactsheets-lite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

$wpsslc_form_id = ! empty( $wpsslc_form_id ) ? intval( $wpsslc_form_id ) : ( isset( $form_id ) ? intval( $form_id ) : 0 );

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

$wpsslc_db_save = get_post_meta( $wpsslc_form_id, 'wpssc_enable_db_save', true );
if ( empty( $wpsslc_db_save ) ) {
	$wpsslc_db_save = 'yes'; // Default to yes
}

$wpsslc_freeze_header = get_post_meta( $wpsslc_form_id, 'freeze_header', true );
if ( '' === $wpsslc_freeze_header ) {
	$wpsslc_freeze_header = 'yes'; // Default to yes
}
$wpsslc_is_freeze_checked = ( 'yes' === $wpsslc_freeze_header || '1' === (string) $wpsslc_freeze_header || 1 === $wpsslc_freeze_header );
?>
<div class="wpsslc-wizard-step-content" id="wpsslc-step-settings">
	<h2><?php esc_html_e( 'Additional Settings', 'contactsheets-lite' ); ?></h2>
	<p><?php esc_html_e( 'Configure options to optimize form entry storage and readability.', 'contactsheets-lite' ); ?></p>

	<form id="wpsslc-settings-form" method="post" action="">
		<input type="hidden" name="form_id" value="<?php echo esc_attr( $wpsslc_form_id ); ?>" />

		<div class="wpsslc-settings-card">
			<div class="wpsslc-setting-option">
				<div class="setting-desc">
					<h3><?php esc_html_e( 'Save Submissions to WordPress Database', 'contactsheets-lite' ); ?></h3>
					<p><?php esc_html_e( 'Enable this option to store contact form submissions directly inside your website database. This acts as a reliable backup and allows you to view entries within your admin panel.', 'contactsheets-lite' ); ?></p>
				</div>
				<div class="setting-toggle">
					<label class="wpsslc-switch">
						<input type="checkbox" name="db_save" value="yes" <?php checked( $wpsslc_db_save, 'yes' ); ?> />
						<span class="wpsslc-slider"></span>
					</label>
				</div>
			</div>

			<div class="wpsslc-setting-option">
				<div class="setting-desc">
					<h3><?php esc_html_e( 'Freeze Google Sheet Header Row', 'contactsheets-lite' ); ?></h3>
					<p><?php esc_html_e( 'Freezes the first row (column headers) of your spreadsheet so it stays visible while scrolling through submission records.', 'contactsheets-lite' ); ?></p>
				</div>
				<div class="setting-toggle">
					<label class="wpsslc-switch">
						<input type="checkbox" name="freeze_header" value="yes" <?php checked( $wpsslc_is_freeze_checked, true ); ?> />
						<span class="wpsslc-slider"></span>
					</label>
				</div>
			</div>
		</div>

		<div class="wpsslc-step-actions" style="margin-top: 30px; border-top: 1px solid #e2e8f0; padding-top: 18px;">
			<div class="wpsslc-step-actions-left">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&exit_wizard=1' ) ); ?>" class="wpsslc-exit-link" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to exit the setup wizard? Your progress will be saved.', 'contactsheets-lite' ) ); ?>');"><?php esc_html_e( 'Exit Setup Wizard', 'contactsheets-lite' ); ?></a>
			</div>
			<div class="wpsslc-step-actions-right">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&step=mapping&wizard=1' ) ); ?>" class="wpsslc-button wpsslc-button-secondary"><?php esc_html_e( 'Back', 'contactsheets-lite' ); ?></a>
				<button type="submit" class="wpsslc-button wpsslc-button-primary">
					<?php esc_html_e( 'Save & Continue', 'contactsheets-lite' ); ?>
				</button>
			</div>
		</div>
	</form>
</div>
