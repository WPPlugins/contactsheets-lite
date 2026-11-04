<?php
/**
 * View step: Field Mapping
 *
 * @package contactsheets-lite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

$wpsslc_form_id = ! empty( $wpsslc_form_id ) ? intval( $wpsslc_form_id ) : ( isset( $form_id ) ? intval( $form_id ) : 0 );

if ( ! $wpsslc_form_id ) {
	?>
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
}

$wpsslc_service     = WPSSLC_Service::get_instance();
$wpsslc_post_data   = $wpsslc_service->get_form_data( $wpsslc_form_id );
$wpsslc_form_fields = WPSSLC_Service::single_array( $wpsslc_post_data );

if ( ! is_array( $wpsslc_form_fields ) ) {
	$wpsslc_form_fields = array();
}

// Define default metadata fields
$wpsslc_meta_fields = array(
	'IP-address'      => esc_html__( 'IP Address', 'contactsheets-lite' ),
	'page-URL'        => esc_html__( 'Page URL', 'contactsheets-lite' ),
	'submission-date' => esc_html__( 'Submission Date', 'contactsheets-lite' ),
	'submission-time' => esc_html__( 'Submission Time', 'contactsheets-lite' ),
);

// Get existing mappings
$wpsslc_saved_mappings = get_post_meta( $wpsslc_form_id, 'field_mapping_settings', true );
if ( ! is_array( $wpsslc_saved_mappings ) ) {
	$wpsslc_saved_mappings = array();
}

$wpsslc_active_headers_meta = get_post_meta( $wpsslc_form_id, 'wpssc_active_headers', true );
$wpsslc_saved_active = null;
if ( is_array( $wpsslc_active_headers_meta ) ) {
	if ( isset( $wpsslc_active_headers_meta[0] ) && is_array( $wpsslc_active_headers_meta[0] ) ) {
		$wpsslc_saved_active = $wpsslc_active_headers_meta[0];
	} else {
		$wpsslc_saved_active = $wpsslc_active_headers_meta;
	}
}

// If active_headers has never been saved for this form, enable all by default
$wpsslc_is_first_time = ( null === $wpsslc_saved_active );

// Collect fields in canonical sequence matching reference:
// 1. Entry ID
// 2. Contact Form 7 Form Fields
// 3. System Metadata Fields (IP Address, Page URL, Submission Date, Submission Time)
$wpsslc_ordered_fields = array();

$wpsslc_ordered_fields['entry-id'] = array(
	'label'      => isset( $wpsslc_saved_mappings['entry-id'] ) ? $wpsslc_saved_mappings['entry-id'] : esc_html__( 'Entry ID', 'contactsheets-lite' ),
	'is_default' => true,
);

foreach ( $wpsslc_form_fields as $wpsslc_field ) {
	if ( empty( $wpsslc_field ) || 'entry-id' === $wpsslc_field || isset( $wpsslc_meta_fields[ $wpsslc_field ] ) ) {
		continue;
	}
	$wpsslc_ordered_fields[ $wpsslc_field ] = array(
		'label'      => isset( $wpsslc_saved_mappings[ $wpsslc_field ] ) ? $wpsslc_saved_mappings[ $wpsslc_field ] : $wpsslc_field,
		'is_default' => false,
	);
}

foreach ( $wpsslc_meta_fields as $wpsslc_meta_key => $wpsslc_meta_label ) {
	$wpsslc_ordered_fields[ $wpsslc_meta_key ] = array(
		'label'      => isset( $wpsslc_saved_mappings[ $wpsslc_meta_key ] ) ? $wpsslc_saved_mappings[ $wpsslc_meta_key ] : $wpsslc_meta_label,
		'is_default' => false,
	);
}

// Define entryid sortable class
$wpsslc_class = ( null === $wpsslc_saved_active || isset( $wpsslc_saved_active['entry-id'] ) ) ? 'wpssc-ui-entryid-sortable' : 'wpssc-ui-no-entryid-sortable';
?>
<div class="wpsslc-wizard-step-content" id="wpsslc-step-mapping">
	<div class="td-wpsslc-headers">
		<div class="wpsslc_headers">
			<div class="generalSetting-sheet-headers-row">
				<div class="generalSetting-left">
					<h2><?php esc_html_e( 'Sheet Headers', 'contactsheets-lite' ); ?></h2>
					<p><?php esc_html_e( 'Any disabled sheet headers will be automatically removed from the current spreadsheet. Re-enable the desired headers, save the settings, and your spreadsheet will be updated with the latest headers.', 'contactsheets-lite' ); ?></p>
				</div>
			</div>
			<div class="selectall-btnset">
				<button type="button" class="wpsslc-button wpsslc-button-primary" id="selectall"><?php esc_html_e( 'Select All', 'contactsheets-lite' ); ?></button>                
				<button type="button" class="wpsslc-button wpsslc-button-secondary" id="selectnone"><?php esc_html_e( 'Select None', 'contactsheets-lite' ); ?></button>
			</div>

			<form id="wpsslc-mapping-form" method="post" action="">
				<input type="hidden" name="form_id" value="<?php echo esc_attr( $wpsslc_form_id ); ?>" />
				<input type="hidden" name="wpsslc_total_mapping_fields" value="<?php echo esc_attr( count( $wpsslc_ordered_fields ) ); ?>">

				<ul class="sheet-headers ui-sortable wpsslc-ui-sortable <?php echo esc_attr( $wpsslc_class ); ?>" id="sortable">
					<?php 
					$wpsslc_i = 0;
					foreach ( $wpsslc_ordered_fields as $wpsslc_key => $wpsslc_data ) : 
						$wpsslc_is_active = ( $wpsslc_is_first_time || 'entry-id' === $wpsslc_key || ! empty( $wpsslc_saved_active[ $wpsslc_key ] ) ) ? 'checked' : '';
						?>
						<li class="default-form-sheet ui-state-default ui-sortable-handle">				
							<div class="orderSheet-left">
								<label for="c_<?php echo esc_attr( $wpsslc_i ); ?>" class="orderSheet-label">
									<span class="contacttextfield"><?php echo esc_html( $wpsslc_data['label'] ); ?></span>
									<span class="fieldsmap"><?php echo esc_html__( 'Map Field : ', 'contactsheets-lite' ) . esc_html( $wpsslc_key ); ?></span>
								</label>
							</div>
							<div class="orderSheet-right">
								<?php if ( 'entry-id' !== $wpsslc_key ) : ?>
									<span class="ui-icon ui-icon-pencil wpss-tooltio-link disabled-pro-version"<?php echo class_exists( 'WPSSLC_Pro_Features' ) ? WPSSLC_Pro_Features::attrs( 'edit_headers' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in attrs(). ?>>
										<span class="pencil-icon">
											<svg width="12" height="12" viewBox="0 0 13 13" fill="none" xmlns="http://www.w3.org/2000/svg">
												<path d="M1.33333 11.6668H2.26667L8.01667 5.91677L7.08333 4.98343L1.33333 10.7334V11.6668ZM10.8667 4.9501L8.03333 2.1501L8.96667 1.21677C9.22222 0.961213 9.53611 0.833435 9.90833 0.833435C10.2806 0.833435 10.5944 0.961213 10.85 1.21677L11.7833 2.1501C12.0389 2.40566 12.1722 2.71399 12.1833 3.0751C12.1944 3.43621 12.0722 3.74455 11.8167 4.0001L10.8667 4.9501ZM9.9 5.93343L2.83333 13.0001H0V10.1668L7.06667 3.1001L9.9 5.93343Z" fill="#64748B" />
											</svg>
										</span>
										<span class="tooltip-text edit-tooltip"><?php esc_html_e( 'Upgrade To Pro', 'contactsheets-lite' ); ?></span>
									</span>
									<label for="c_<?php echo esc_attr( $wpsslc_i ); ?>" style="display:inline-flex; align-items:center; margin:0; cursor:pointer;">
										<input type="checkbox" class="wpsslc_active" id="c_<?php echo esc_attr( $wpsslc_i ); ?>" name="active_header_value_<?php echo esc_attr( $wpsslc_i ); ?>" value="1" <?php echo esc_attr( $wpsslc_is_active ); ?> >
										<span class="checkbox-switch-new"></span>
									</label>
									<span class="ui-icon ui-icon-caret-2-n-s wpss-tooltio-link disabled-pro-version"<?php echo class_exists( 'WPSSLC_Pro_Features' ) ? WPSSLC_Pro_Features::attrs( 'sort_headers' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in attrs(). ?>>
										<svg width="8" height="12" viewBox="0 0 8 12" fill="none" xmlns="http://www.w3.org/2000/svg">
											<path d="M1.95875 11.67C1.55759 11.67 1.21418 11.5272 0.928508 11.2415C0.642836 10.9558 0.5 10.6124 0.5 10.2113C0.5 9.81009 0.642836 9.46668 0.928508 9.18101C1.21418 8.89534 1.55759 8.7525 1.95875 8.7525C2.35991 8.7525 2.70332 8.89534 2.98899 9.18101C3.27466 9.46668 3.4175 9.81009 3.4175 10.2113C3.4175 10.6124 3.27466 10.9558 2.98899 11.2415C2.70332 11.5272 2.35991 11.67 1.95875 11.67ZM6.335 11.67C5.93384 11.67 5.59043 11.5272 5.30476 11.2415C5.01909 10.9558 4.87625 10.6124 4.87625 10.2113C4.87625 9.81009 5.01909 9.46668 5.30476 9.18101C5.59043 8.89534 5.93384 8.7525 6.335 8.7525C6.73616 8.7525 7.07957 8.89534 7.36524 9.18101C7.65091 9.46668 7.79375 9.81009 7.79375 10.2113C7.79375 10.6124 7.65091 10.9558 7.36524 11.2415C7.07957 11.5272 6.73616 11.67 6.335 11.67ZM1.95875 7.29375C1.55759 7.29375 1.21418 7.15091 0.928508 6.86524C0.642836 6.57957 0.5 6.23616 0.5 5.835C0.5 5.43384 0.642836 5.09043 0.928508 4.80476C1.21418 4.51909 1.55759 4.37625 1.95875 4.37625C2.35991 4.37625 2.70332 4.51909 2.98899 4.80476C3.27466 5.09043 3.4175 5.43384 3.4175 5.835C3.4175 6.23616 3.27466 6.57957 2.98899 6.86524C2.70332 7.15091 2.35991 7.29375 1.95875 7.29375ZM6.335 7.29375C5.93384 7.29375 5.59043 7.15091 5.30476 6.86524C5.01909 6.57957 4.87625 6.23616 4.87625 5.835C4.87625 5.43384 5.01909 5.09043 5.30476 4.80476C5.59043 4.51909 5.93384 4.37625 6.335 4.37625C6.73616 4.37625 7.07957 4.51909 7.36524 4.80476C7.65091 5.09043 7.79375 5.43384 7.79375 5.835C7.79375 6.23616 7.65091 6.57957 7.36524 6.86524C7.07957 7.15091 6.73616 7.29375 6.335 7.29375ZM1.95875 2.9175C1.55759 2.9175 1.21418 2.77466 0.928508 2.48899C0.642836 2.20332 0.5 1.85991 0.5 1.45875C0.5 1.05759 0.642836 0.71418 0.928508 0.428508C1.21418 0.142836 1.55759 0 1.95875 0C2.35991 0 2.70332 0.142836 2.98899 0.428508C3.27466 0.71418 3.4175 1.05759 3.4175 1.45875C3.4175 1.85991 3.27466 2.20332 2.98899 2.48899C2.70332 2.77466 2.35991 2.9175 1.95875 2.9175ZM6.335 2.9175C5.93384 2.9175 5.59043 2.77466 5.30476 2.48899C5.01909 2.20332 4.87625 1.85991 4.87625 1.45875C4.87625 1.05759 5.01909 0.71418 5.30476 0.428508C5.59043 0.142836 5.93384 0 6.335 0C6.73616 0 7.07957 0.142836 7.36524 0.428508C7.65091 0.71418 7.79375 1.05759 7.79375 1.45875C7.79375 1.85991 7.65091 2.20332 7.36524 2.48899C7.07957 2.77466 6.73616 2.9175 6.335 2.9175Z" fill="#64748B"/>
										</svg>
										<span class="tooltip-text"><?php esc_html_e( 'Upgrade To Pro', 'contactsheets-lite' ); ?></span>
									</span>
								<?php else : ?>
									<input type="hidden" class="wpsslc_active" id="c_<?php echo esc_attr( $wpsslc_i ); ?>" name="active_header_value_<?php echo esc_attr( $wpsslc_i ); ?>" value="1">
								<?php endif; ?>
								<input type="hidden" class="header_shortcode" name="header_shortcode_<?php echo esc_attr( $wpsslc_i ); ?>" value="<?php echo esc_attr( $wpsslc_key ); ?>">
								<input type="hidden" class="header_value" name="header_value_<?php echo esc_attr( $wpsslc_i ); ?>" value="<?php echo esc_attr( $wpsslc_data['label'] ); ?>">
							</div>
						</li>
						<?php 
						$wpsslc_i++;
					endforeach; 
					?>
				</ul>

				<div class="wpsslc-step-actions" style="margin-top: 30px; border-top: 1px solid #e2e8f0; padding-top: 18px;">
					<div class="wpsslc-step-actions-left">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&exit_wizard=1' ) ); ?>" class="wpsslc-exit-link" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to exit the setup wizard? Your progress will be saved.', 'contactsheets-lite' ) ); ?>');"><?php esc_html_e( 'Exit Setup Wizard', 'contactsheets-lite' ); ?></a>
					</div>
					<div class="wpsslc-step-actions-right">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&step=form&wizard=1' ) ); ?>" class="wpsslc-button wpsslc-button-secondary"><?php esc_html_e( 'Back', 'contactsheets-lite' ); ?></a>
						<button type="submit" class="wpsslc-button wpsslc-button-primary">
							<?php esc_html_e( 'Save & Continue', 'contactsheets-lite' ); ?>
						</button>
					</div>
				</div>
			</form>
		</div>
	</div>
</div>
