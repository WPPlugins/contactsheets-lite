<?php
/**
 * View step: Database Setup (Deprecated)
 *
 * Automatically redirects to the form configuration step.
 *
 * @package contactsheets-lite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$wpsslc_target_url = admin_url( 'admin.php?page=wpsyncsheets-for-contact-form-7&step=form&wizard=1' );

// Database step is deprecated and handled silently; redirect to form step.
if ( ! headers_sent() ) {
	wp_safe_redirect( $wpsslc_target_url );
	exit;
}
?>
<div class="wpsslc-wizard-card">
	<p><?php esc_html_e( 'Redirecting to Form Configuration...', 'contactsheets-lite' ); ?></p>
	<p>
		<a href="<?php echo esc_url( $wpsslc_target_url ); ?>" class="wpsslc-button wpsslc-button-primary">
			<?php esc_html_e( 'Click here if you are not redirected automatically', 'contactsheets-lite' ); ?>
		</a>
	</p>
</div>
<script>
	window.location.href = <?php echo wp_json_encode( $wpsslc_target_url ); ?>;
</script>
<?php
return;

?>