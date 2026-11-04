<?php
/**
 * View step: Form Configuration
 *
 * @package contactsheets-lite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

$wpsslc_args = array(
	'post_type'      => 'wpcf7_contact_form',
	'posts_per_page' => -1,
);
$wpsslc_forms = get_posts( $wpsslc_args );

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading current form id from query param in admin view.
$wpsslc_saved_form_id = isset( $_GET['form_id'] ) ? intval( $_GET['form_id'] ) : WPSSLC_Setup_Wizard_State::get_selected_form_id();
if ( ! $wpsslc_saved_form_id && ! empty( $wpsslc_forms ) ) {
	$wpsslc_saved_form_id = $wpsslc_forms[0]->ID;
}

$wpsslc_google_api     = WPSSLC_Plugin_Settings::wpsslc_google_api();
$wpsslc_is_connected   = $wpsslc_google_api->checkcredenatials();
$wpsslc_form_data      = $wpsslc_google_api->wpsslc_option( 'wpssc_cf_settings', '', $wpsslc_saved_form_id );
$wpsslc_spreadsheet_id = isset( $wpsslc_form_data[0]['spreadsheetname'] ) ? $wpsslc_form_data[0]['spreadsheetname'] : '';
$wpsslc_sheet_name     = isset( $wpsslc_form_data[0]['sheetname'] ) ? $wpsslc_form_data[0]['sheetname'] : '';

// Attempt spreadsheet listing directly in PHP if connected
$wpsslc_sheets = array();
if ( $wpsslc_is_connected ) {
	try {
		$wpsslc_sheets = $wpsslc_google_api->get_spreadsheet_listing();
	} catch ( Exception $e ) {
		// Ignore if credentials not initialized
		$wpsslc_sheets = array();
	}
}

// Reset if the saved spreadsheet is not found in the connected Google Drive
if ( ! empty( $wpsslc_spreadsheet_id ) && ( empty( $wpsslc_sheets ) || ! isset( $wpsslc_sheets[ $wpsslc_spreadsheet_id ] ) ) ) {
	$wpsslc_spreadsheet_id = '';
	$wpsslc_sheet_name     = '';
}
?>
<div class="wpsslc-wizard-step-content" id="wpsslc-step-form">
	<h2><?php esc_html_e( 'Form & Google Sheet Configuration', 'contactsheets-lite' ); ?></h2>
	<p><?php esc_html_e( 'Select the form you wish to connect, and choose or create the target Google Spreadsheet.', 'contactsheets-lite' ); ?></p>

	<?php if ( empty( $wpsslc_forms ) ) : ?>
		<div class="wpsslc-wizard-empty-form-state" style="text-align: center; padding: 40px 20px;">
			<div class="wpsslc-empty-icon-wrap" style="margin-bottom: 16px;">
				<svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
					<path d="M9 5H7C5.89543 5 5 5.89543 5 7V19C5 20.1046 5.89543 21 7 21H17C18.1046 21 19 20.1046 19 19V7C19 5.89543 18.1046 5 17 5H15M9 5C9 5.55228 9.44772 6 10 6H14C14.5523 6 15 5.55228 15 5M9 5C9 4.44772 9.44772 4 10 4H14C14.5523 4 15 4.44772 15 5" stroke="#94A3B8" stroke-width="1.8" stroke-linecap="round"/>
				</svg>
			</div>
			<h3 style="margin-bottom: 8px; font-weight: 600;"><?php esc_html_e( 'No Contact Form 7 Forms Found', 'contactsheets-lite' ); ?></h3>
			<p style="color: #64748b; margin-bottom: 20px;"><?php esc_html_e( 'Please create a form in Contact Form 7 first before connecting it with Google Sheets.', 'contactsheets-lite' ); ?></p>
			<div class="wpsslc-empty-actions" style="display: flex; gap: 12px; justify-content: center;">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpcf7-new' ) ); ?>" target="_blank" class="wpsslc-button wpsslc-button-primary">
					<?php esc_html_e( '+ Create Form in CF7', 'contactsheets-lite' ); ?>
				</a>
				<button type="button" class="wpsslc-button wpsslc-button-secondary" onclick="window.location.reload();">
					<?php esc_html_e( '↻ Refresh Forms', 'contactsheets-lite' ); ?>
				</button>
			</div>
		</div>
		<div class="wpsslc-step-actions" style="margin-top: 30px; border-top: 1px solid #e2e8f0; padding-top: 18px;">
			<div class="wpsslc-step-actions-left">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&exit_wizard=1' ) ); ?>" class="wpsslc-exit-link" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to exit the setup wizard? Your progress will be saved.', 'contactsheets-lite' ) ); ?>');"><?php esc_html_e( 'Exit Setup Wizard', 'contactsheets-lite' ); ?></a>
			</div>
			<div class="wpsslc-step-actions-right">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&step=api&wizard=1' ) ); ?>" class="wpsslc-button wpsslc-button-secondary"><?php esc_html_e( 'Back', 'contactsheets-lite' ); ?></a>
			</div>
		</div>
	<?php else : ?>
		<form id="wpsslc-form-config" method="post" action="">
			<div class="wpsslc-form-group" style="margin-bottom: 24px;">
				<label class="wpsslc-label" for="form_id"><?php esc_html_e( 'Select Contact Form', 'contactsheets-lite' ); ?></label>
				<div class="wpsslc-custom-input-box">
					<span class="wpsslc-box-lead-icon">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
							<polyline points="14 2 14 8 20 8"></polyline>
							<line x1="16" y1="13" x2="8" y2="13"></line>
							<line x1="16" y1="17" x2="8" y2="17"></line>
							<polyline points="10 9 9 9 8 9"></polyline>
						</svg>
					</span>
					<select id="form_id" name="form_id" class="wpsslc-custom-select" required>
						<option value=""><?php esc_html_e( 'Select Contact Form', 'contactsheets-lite' ); ?></option>
						<?php foreach ( $wpsslc_forms as $wpsslc_form ) : ?>
							<option value="<?php echo esc_attr( $wpsslc_form->ID ); ?>" <?php selected( $wpsslc_form->ID, $wpsslc_saved_form_id ); ?>>
								<?php echo esc_html( $wpsslc_form->post_title ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<span class="wpsslc-box-tail-chevron">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
					</span>
				</div>
			</div>

			<div class="wpsslc-form-group">
				<label class="wpsslc-label"><?php esc_html_e( 'Choose Spreadsheet Option', 'contactsheets-lite' ); ?></label>
				<div class="wpsslc-radio-card-grid">
					<label class="wpsslc-radio-card <?php echo empty( $wpsslc_spreadsheet_id ) ? 'active' : ''; ?>" for="createanew_spreadsheet">
						<input type="radio" name="spreadsheet_selection" value="new" id="createanew_spreadsheet" class="spreadsheet-mode-radio" <?php checked( empty( $wpsslc_spreadsheet_id ) ); ?>>
						<span class="wpsslc-radio-circle"></span>
						<div class="wpsslc-radio-card-icon-wrap green-icon">
							<svg width="32" height="42" viewBox="0 0 372 512" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M0 32C0 14.3 14.3 0 32 0H231L372 141V480C372 497.7 357.7 512 340 512H32C14.3 512 0 497.7 0 480V32Z" fill="#0F9D58"/>
								<path d="M231 141H372L231 282V141Z" fill="#0B8043" opacity="0.3"/>
								<path d="M231 0L372 141H256C242.2 141 231 129.8 231 116V0Z" fill="#87D37C"/>
								<rect x="95" y="255" width="182" height="162" rx="14" fill="#FFFFFF"/>
								<rect x="116" y="276" width="59" height="25" rx="4" fill="#0F9D58"/>
								<rect x="197" y="276" width="59" height="25" rx="4" fill="#0F9D58"/>
								<rect x="116" y="323" width="59" height="26" rx="4" fill="#0F9D58"/>
								<rect x="197" y="323" width="59" height="26" rx="4" fill="#0F9D58"/>
								<rect x="116" y="371" width="59" height="25" rx="4" fill="#0F9D58"/>
								<rect x="197" y="371" width="59" height="25" rx="4" fill="#0F9D58"/>
							</svg>
						</div>
						<div class="wpsslc-radio-card-content">
							<strong class="wpsslc-radio-card-title"><?php esc_html_e( 'Create New Spreadsheet', 'contactsheets-lite' ); ?></strong>
							<span class="wpsslc-radio-card-desc"><?php esc_html_e( 'Auto-create a fresh sheet in your Google Drive', 'contactsheets-lite' ); ?></span>
						</div>
					</label>

					<label class="wpsslc-radio-card <?php echo ! empty( $wpsslc_spreadsheet_id ) ? 'active' : ''; ?>" for="existing_spreadsheet">
						<input type="radio" name="spreadsheet_selection" value="existing" id="existing_spreadsheet" class="spreadsheet-mode-radio" <?php checked( ! empty( $wpsslc_spreadsheet_id ) ); ?>>
						<span class="wpsslc-radio-circle"></span>
						<div class="wpsslc-radio-card-icon-wrap blue-icon">
							<svg width="32" height="42" viewBox="0 0 372 512" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M0 32C0 14.3 14.3 0 32 0H231L372 141V480C372 497.7 357.7 512 340 512H32C14.3 512 0 497.7 0 480V32Z" fill="#1D6EF2"/>
								<path d="M231 141H372L231 282V141Z" fill="#1558C0" opacity="0.3"/>
								<path d="M231 0L372 141H256C242.2 141 231 129.8 231 116V0Z" fill="#A8C7FA"/>
								<rect x="95" y="255" width="182" height="162" rx="14" fill="#FFFFFF"/>
								<rect x="116" y="276" width="59" height="25" rx="4" fill="#1D6EF2"/>
								<rect x="197" y="276" width="59" height="25" rx="4" fill="#1D6EF2"/>
								<rect x="116" y="323" width="59" height="26" rx="4" fill="#1D6EF2"/>
								<rect x="197" y="323" width="59" height="26" rx="4" fill="#1D6EF2"/>
								<rect x="116" y="371" width="59" height="25" rx="4" fill="#1D6EF2"/>
								<rect x="197" y="371" width="59" height="25" rx="4" fill="#1D6EF2"/>
							</svg>
						</div>
						<div class="wpsslc-radio-card-content">
							<strong class="wpsslc-radio-card-title"><?php esc_html_e( 'Select Existing Spreadsheet', 'contactsheets-lite' ); ?></strong>
							<span class="wpsslc-radio-card-desc"><?php esc_html_e( 'Sync entries into an existing spreadsheet', 'contactsheets-lite' ); ?></span>
						</div>
					</label>
				</div>
			</div>

			<!-- Dynamic fields for CREATE NEW -->
			<div class="wpsslc-conditional-fields" id="wpsslc-new-spreadsheet-fields" style="<?php echo empty( $wpsslc_spreadsheet_id ) ? '' : 'display: none;'; ?>">
				<div class="wpsslc-form-group" style="margin-bottom: 20px;">
					<label class="wpsslc-label" for="new_spreadsheet_name"><?php esc_html_e( 'New Spreadsheet Name', 'contactsheets-lite' ); ?></label>
					<div class="wpsslc-custom-input-box">
						<span class="wpsslc-box-lead-icon">
							<svg width="22" height="20" viewBox="0 0 87.3 78">
								<path d="m6.6 66.85 3.85 6.65c.8 1.4 1.95 2.5 3.3 3.3l13.75-23.8h-27.5c0 1.55.4 3.1 1.2 4.5z" fill="#0066da"/>
								<path d="m43.65 25-13.75-23.8c-1.35.8-2.5 1.9-3.3 3.3l-25.4 44c-.8 1.4-1.2 2.95-1.2 4.5h27.5z" fill="#00ac47"/>
								<path d="m73.55 76.8c1.35-.8 2.5-1.9 3.3-3.3l1.6-2.75 7.65-13.25c.8-1.4 1.2-2.95 1.2-4.5h-27.502l5.852 11.5z" fill="#ea4335"/>
								<path d="m43.65 25 13.75-23.8c-1.35-.8-2.9-1.2-4.5-1.2h-18.5c-1.6 0-3.15.45-4.5 1.2z" fill="#00832d"/>
								<path d="m59.8 53h-32.3l-13.75 23.8c1.35.8 2.9 1.2 4.5 1.2h50.8c1.6 0 3.15-.45 4.5-1.2z" fill="#2684fc"/>
								<path d="m73.4 26.5-12.7-22c-.8-1.4-1.95-2.5-3.3-3.3l-13.75 23.8 16.15 28h27.45c0-1.55-.4-3.1-1.2-4.5z" fill="#ffba00"/>
							</svg>
						</span>
						<input type="text" id="new_spreadsheet_name" name="new_spreadsheet_name" class="wpsslc-custom-input" value="" placeholder="<?php esc_attr_e( 'Enter Spreadsheet Name', 'contactsheets-lite' ); ?>" autocomplete="off" />
					</div>
					<small class="description" style="display: block; margin-top: 6px; color: #64748b; font-size: 13px;">
						<?php esc_html_e( 'A new Google Spreadsheet will be created in your Google Drive automatically.', 'contactsheets-lite' ); ?>
					</small>
				</div>

				<div class="wpsslc-form-group" style="margin-bottom: 20px;">
					<label class="wpsslc-label" for="new_sheet_name"><?php esc_html_e( 'Sheet Tab Name', 'contactsheets-lite' ); ?></label>
					<div class="wpsslc-custom-input-box">
						<span class="wpsslc-box-lead-icon">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M19 3H5C3.9 3 3 3.9 3 5V19C3 20.1 3.9 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3ZM19 7H5V5H19V7ZM19 11H13V9H19V11ZM11 9V11H5V9H11ZM5 13H11V15H5V13ZM13 13H19V15H13V13ZM5 19V17H11V19H5ZM13 19V17H19V19H13Z" fill="#64748b"/>
							</svg>
						</span>
						<input type="text" id="new_sheet_name" name="new_sheet_name" class="wpsslc-custom-input" placeholder="<?php esc_attr_e( 'e.g. Sheet1', 'contactsheets-lite' ); ?>" value="" autocomplete="off" />
					</div>
				</div>
			</div>

			<!-- Dynamic fields for SELECT EXISTING -->
			<div class="wpsslc-conditional-fields" id="wpsslc-existing-spreadsheet-fields" style="<?php echo empty( $wpsslc_spreadsheet_id ) ? 'display: none;' : ''; ?>">
				<div class="wpsslc-form-group" style="margin-bottom: 20px;">
					<label class="wpsslc-label" for="spreadsheet_id"><?php esc_html_e( 'Select Google Spreadsheet', 'contactsheets-lite' ); ?></label>
					<div class="wpsslc-custom-input-box">
						<span class="wpsslc-box-lead-icon">
							<svg width="22" height="20" viewBox="0 0 87.3 78">
								<path d="m6.6 66.85 3.85 6.65c.8 1.4 1.95 2.5 3.3 3.3l13.75-23.8h-27.5c0 1.55.4 3.1 1.2 4.5z" fill="#0066da"/>
								<path d="m43.65 25-13.75-23.8c-1.35.8-2.5 1.9-3.3 3.3l-25.4 44c-.8 1.4-1.2 2.95-1.2 4.5h27.5z" fill="#00ac47"/>
								<path d="m73.55 76.8c1.35-.8 2.5-1.9 3.3-3.3l1.6-2.75 7.65-13.25c.8-1.4 1.2-2.95 1.2-4.5h-27.502l5.852 11.5z" fill="#ea4335"/>
								<path d="m43.65 25 13.75-23.8c-1.35-.8-2.9-1.2-4.5-1.2h-18.5c-1.6 0-3.15.45-4.5 1.2z" fill="#00832d"/>
								<path d="m59.8 53h-32.3l-13.75 23.8c1.35.8 2.9 1.2 4.5 1.2h50.8c1.6 0 3.15-.45 4.5-1.2z" fill="#2684fc"/>
								<path d="m73.4 26.5-12.7-22c-.8-1.4-1.95-2.5-3.3-3.3l-13.75 23.8 16.15 28h27.45c0-1.55-.4-3.1-1.2-4.5z" fill="#ffba00"/>
							</svg>
						</span>
						<select id="spreadsheet_id" name="spreadsheet_id" class="wpsslc-custom-select" data-selected="<?php echo esc_attr( $wpsslc_spreadsheet_id ); ?>">
							<option value=""><?php esc_html_e( 'Select Google Spreadsheet List', 'contactsheets-lite' ); ?></option>
							<?php if ( ! empty( $wpsslc_sheets ) && is_array( $wpsslc_sheets ) ) : ?>
								<?php foreach ( $wpsslc_sheets as $wpsslc_s_id => $wpsslc_s_name ) : ?>
									<?php if ( 'new' === $wpsslc_s_id ) continue; ?>
									<option value="<?php echo esc_attr( $wpsslc_s_id ); ?>" <?php selected( $wpsslc_spreadsheet_id, $wpsslc_s_id ); ?>>
										<?php echo esc_html( $wpsslc_s_name ); ?>
									</option>
								<?php endforeach; ?>
							<?php endif; ?>
						</select>
						<span class="wpsslc-box-tail-chevron">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
						</span>
					</div>
					<?php if ( class_exists( 'WPSSLC_Sheet_Picker' ) && WPSSLC_Sheet_Picker::available() ) : ?>
						<div class="wpsslc-picker-row" data-wpsslc-picker-row>
							<?php echo wp_kses_post( WPSSLC_Sheet_Picker::button_html( '#spreadsheet_id', '', 'wpsslc-sheet-picker--wizard' ) ); ?>
							<div class="wpsslc-sheet-notices" data-wpsslc-sheet-notices></div>
						</div>
					<?php endif; ?>
				</div>

				<div class="wpsslc-form-group" style="margin-bottom: 20px;">
					<label class="wpsslc-label" for="sheet_name"><?php esc_html_e( 'Select Sheet Tab', 'contactsheets-lite' ); ?></label>
					<div class="wpsslc-custom-input-box">
						<span class="wpsslc-box-lead-icon">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M19 3H5C3.9 3 3 3.9 3 5V19C3 20.1 3.9 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3ZM19 7H5V5H19V7ZM19 11H13V9H19V11ZM11 9V11H5V9H11ZM5 13H11V15H5V13ZM13 13H19V15H13V13ZM5 19V17H11V19H5ZM13 19V17H19V19H13Z" fill="#64748b"/>
							</svg>
						</span>
						<select id="sheet_name" name="sheet_name" class="wpsslc-custom-select" data-selected="<?php echo esc_attr( $wpsslc_sheet_name ); ?>">
							<option value=""><?php esc_html_e( 'Select Sheet', 'contactsheets-lite' ); ?></option>
						</select>
						<span class="wpsslc-box-tail-chevron">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
						</span>
					</div>
				</div>

				<div class="wpsslc-form-group" id="wpsslc-new-sheet-name-group" style="display: none; margin-bottom: 20px;">
					<label class="wpsslc-label" for="new_sheet_name_existing"><?php esc_html_e( 'New Sheet Tab Name', 'contactsheets-lite' ); ?></label>
					<div class="wpsslc-custom-input-box">
						<span class="wpsslc-box-lead-icon">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M19 3H5C3.9 3 3 3.9 3 5V19C3 20.1 3.9 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3ZM19 7H5V5H19V7ZM19 11H13V9H19V11ZM11 9V11H5V9H11ZM5 13H11V15H5V13ZM13 13H19V15H13V13ZM5 19V17H11V19H5ZM13 19V17H19V19H13Z" fill="#64748b"/>
							</svg>
						</span>
						<input type="text" id="new_sheet_name_existing" name="new_sheet_name_existing" class="wpsslc-custom-input" value="" placeholder="<?php esc_attr_e( 'e.g. Sheet2', 'contactsheets-lite' ); ?>" autocomplete="off" />
					</div>
				</div>
			</div>

			<div class="wpsslc-step-actions" style="margin-top: 30px; border-top: 1px solid #e2e8f0; padding-top: 18px;">
				<div class="wpsslc-step-actions-left">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&exit_wizard=1' ) ); ?>" class="wpsslc-exit-link" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to exit the setup wizard? Your progress will be saved.', 'contactsheets-lite' ) ); ?>');"><?php esc_html_e( 'Exit Setup Wizard', 'contactsheets-lite' ); ?></a>
				</div>
				<div class="wpsslc-step-actions-right">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&step=api&wizard=1' ) ); ?>" class="wpsslc-button wpsslc-button-secondary"><?php esc_html_e( 'Back', 'contactsheets-lite' ); ?></a>
					<button type="submit" class="wpsslc-button wpsslc-button-primary">
						<?php esc_html_e( 'Save & Continue', 'contactsheets-lite' ); ?>
					</button>
				</div>
			</div>
		</form>
	<?php endif; ?>
</div>
