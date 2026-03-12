<?php
if (!defined('ABSPATH')) exit;

global $wpdb;

$form_id  = isset($_GET['form_id']) ? intval($_GET['form_id']) : 0;
$entry_id = isset($_GET['entryid']) ? intval($_GET['entryid']) : 0;

if (!$form_id || !$entry_id) { ?>
    <div class="entry-notes wpssc-entry-notes-postbox">                  
        <div class="note" data-id="<?php echo $entry_id; ?>" data-type="notification" data-sub-type="failed" style="padding: 0 !important;">
            <?php
            $status_class = 'wpssc_note_error';
            $sheet_message = 'Invalid entry request.';
            ?>
            
            <div class="note-content wpssc_note_notification alert <?php echo $status_class; ?>">
                <?php echo $sheet_message; ?>
            </div>

        </div>
    </div>
    <?php
    return;
}

$table_name = $wpdb->prefix . 'wpssc_form_entry';

/*--------------------------------------------------------------
# Handle Delete
--------------------------------------------------------------*/
if (
    isset($_POST['delete_entry_id']) &&
    wp_verify_nonce($_POST['_wpnonce'], 'delete_single_entry')
) {

    $delete_id = intval($_POST['delete_entry_id']);

    // 1️ Delete from DB first
    $deleted = $wpdb->delete(
        $table_name,
        [
            'cf7_id'  => $form_id,
            'data_id' => $delete_id
        ],
        ['%d','%d']
    );

    // 2️ If DB delete successful → sync sheet
    if ($deleted !== false && $deleted > 0) {

        $service = WPSSLC_Service::get_instance();

        if ($service->wpssc_is_sheet_sync_active($form_id)) {

            // Pass as array (same format as bulk delete)
            $service->wpssc_delete_entries_from_sheet(
                $form_id,
                [$delete_id]
            );
        }
    }

    // 3️ Redirect back
    wp_redirect(
        admin_url(
            'admin.php?page=wpsyncsheets-contact-form-7&form_id=' .
            $form_id .
            '&view=entries&deleted=1'
        )
    );
    exit;
}

/*--------------------------------------------------------------
# Fetch Entry
--------------------------------------------------------------*/

$rows = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT name,value
         FROM {$table_name}
         WHERE cf7_id=%d AND data_id=%d",
        $form_id,
        $entry_id
    ),
    ARRAY_A
);

$back_url = admin_url(
    'admin.php?page=wpsyncsheets-contact-form-7&form_id=' .
    $form_id .
    '&view=entries'
);

if (empty($rows)) { ?>
    <div class="entry-notes wpssc-entry-notes-postbox">                  
        <div class="note" data-id="<?php echo $entry_id; ?>" data-type="notification" data-sub-type="failed" style="padding: 0 !important;">
            <?php
            $status_class = 'wpssc_note_error';
            $sheet_message = '<strong>Entry not found.</strong> The requested submission may have been deleted or does not exist.';
            ?>
            
            <div class="note-content wpssc_note_notification alert <?php echo $status_class; ?>">
                <?php echo $sheet_message; ?>
            </div>

        </div>
    </div>
<?php
    return;
}

/*--------------------------------------------------------------
# Organize Data
--------------------------------------------------------------*/

$entry_data     = [];
$submit_time    = '';
$submit_ip      = '';
$page_url       = '';
$user_agent     = '';
$google_submission_speed_ms = '';
$db_submission_speed_ms = '';
$is_status = '';

foreach ($rows as $row) {

    $value = maybe_unserialize($row['value']);
    if (is_array($value)) {
        $value = implode(', ', $value);
    }

    if ($row['name'] === 'submit_time') {
        $submit_time = $value;
        continue;
    }

    if ($row['name'] === 'submit_ip') {
        $submit_ip = $value;
        continue;
    }

    if ($row['name'] === 'page_url') {
        $page_url = $value;
        continue;
    }

    if ($row['name'] === 'user_agent') {
        $user_agent = $value;
        continue;
    }
    if ($row['name'] === '_db_submission_speed_ms') {
        $db_submission_speed_ms = $value;
        continue;
    }
    if ($row['name'] === '_google_submission_speed_ms') {
        $google_submission_speed_ms = $value;
        continue;
    }
    if ($row['name'] === '_is_status') {
        $is_status = $value;
        continue;
    }

    $entry_data[$row['name']] = $value;
}

/*--------------------------------------------------------------
# Previous / Next Navigation
--------------------------------------------------------------*/

$prev_id = $wpdb->get_var(
    $wpdb->prepare(
        "SELECT MAX(data_id)
         FROM {$table_name}
         WHERE cf7_id=%d AND data_id < %d",
        $form_id,
        $entry_id
    )
);

$next_id = $wpdb->get_var(
    $wpdb->prepare(
        "SELECT MIN(data_id)
         FROM {$table_name}
         WHERE cf7_id=%d AND data_id > %d",
        $form_id,
        $entry_id
    )
);

$base_url = admin_url('admin.php?page=wpsyncsheets-contact-form-7&form_id=' . $form_id . '&view=entry');

?>

<div class="wpssc-entry-wrap singleentry">
    <div class="wpssc-entry-layout">
        <!-- LEFT COLUMN -->
        <?php
    /*--------------------------------------------------------------
    # Get Custom Labels Only
    --------------------------------------------------------------*/
    $settings      = get_option('wpssc_form_columns_' . $form_id, []);
    $field_labels  = isset($settings['wpssc_labels']) ? $settings['wpssc_labels'] : [];
?>

<div class="wpssc-entry-main">

    <div class="postbox">
        <div class="postbox-header">
            <h2 class="hndle">Submission Details <a href="" onclick="return false;">#<?php echo $entry_id; ?></a></h2>
        </div>

        <div class="inside">

            <table class="widefat striped wpssc-entry-table">
                <tbody>

                <?php
                if (!empty($rows)):

                    foreach ($rows as $row):

                        $field_key = $row['name'];

                        // Skip system fields
                        if (in_array($field_key, ['submit_time', 'submit_ip','page_url','user_agent','_db_submission_speed_ms','_google_submission_speed_ms','_is_status'])) {
                            continue;
                        }

                        $value = maybe_unserialize($row['value']);

                        if (is_array($value)) {
                            $value = implode(', ', $value);
                        }

                        // Use custom label if exists
                        $label = isset($field_labels[$field_key])
                            ? $field_labels[$field_key]
                            : ucwords(str_replace(['-','_'], ' ', $field_key));
                ?>

                        <tr>
                            <th>
                                <?php echo esc_html($label); ?>
                            </th>
                            <td>
                                <?php echo nl2br(esc_html($value)); ?>
                            </td>
                        </tr>

                <?php
                    endforeach;

                else:
                    echo '<tr><td colspan="2">No submission data available.</td></tr>';
                endif;
                ?>

                </tbody>
            </table>

        </div>
    </div>
    <?php if ( 'no' !== (string) get_post_meta( $form_id, 'wpssc_all_settings', true ) ) { ?>
    <div class="postbox wpssc-entry-notes-postbox">
        <div id="normal-sortables" class="meta-box-sortables ui-sortable">
            
            <div id="notes" class="postbox">
                
                <div class="postbox-header">
                    <h2 class="hndle ui-sortable-handle">Notes</h2>
                </div>

                <div class="inside">

                    
                    <div class="entry-notes">
                        
                        <h3 class="entry-notes-print-header">Notes</h3>

                        <!-- Note 1 -->
                        <div class="note" data-id="<?php echo $entry_id; ?>" data-type="notification" data-sub-type="<?php echo $is_status; ?>">
                            <?php
                            $status_class = 'wpssc_note_error';
                            $sheet_message = '';
                            if ( $is_status === 'success' ) {
                                $sheet_message = 'Entry successfully saved to Google Sheet.';
                                $status_class = 'wpssc_note_success';
                            } elseif ( $is_status === 'failed' ) {
                                $sheet_message = 'Entry failed to save to Google Sheet.';
                            } elseif ( $is_status === 'skipped' ) {
                                $sheet_message = 'Entry skipped for Google Sheet.';
                                $status_class = 'wpssc_note_info';
                            } else {
                                $sheet_message = 'Entry was not processed for Google Sheet.';
                            }
                            ?>
                            
                            <div class="note-content wpssc_note_notification alert <?php echo $status_class; ?>">
                                <?php echo $sheet_message; ?>
                            </div>

                        </div>

                    </div>
                    
                </div>
            </div>

        </div>
    </div>
    <?php } ?>
</div>

        <!-- RIGHT SIDEBAR -->
        <div class="wpssc-entry-sidebar">

            <div class="postbox">
                <div class="postbox-header">
                    <h2 class="hndle">Entry Information</h2>
                </div>
                <div class="inside">

                    <div class="wpssc-meta-row">
                        <span class="label">Page URL</span>
                        <span class="value"><?php //echo esc_html($page_url ?: '—'); ?>
                            <?php
                            if(!empty($page_url)){
                            $trimmed    = ( strlen( $page_url ) > 35 ) ? substr( $page_url, 0, 35 ) . '...' : $page_url;
                            ?>
                            <span class="wpssc-custom-page-link-span">
                                <?php echo esc_html( $trimmed ); ?>
                            </span>
                            <a href="<?php echo esc_url( $page_url ); ?>" target="_blank" class="wpssc-custom-page-link">
                                <img src="<?php echo esc_url( WPSSLC_URL . 'assets/images/external-link-icon.svg' ); ?>" alt="" >
                            </a>
                            <?php }else{
                                echo esc_html($page_url ?: '—');
                            } ?>
                        </span>
                    </div>

                    <div class="wpssc-meta-row">
                        <span class="label">User Agent</span>
                        <span class="value"><?php echo esc_html($user_agent ?: '—'); ?></span>
                    </div>

                    <div class="wpssc-meta-row">
                        <span class="label">Submitted On</span>
                        <span class="value"><?php echo esc_html($submit_time ?: '—'); ?></span>
                    </div>

                    <div class="wpssc-meta-row">
                        <span class="label">IP Address</span>
                        <span class="value"><?php echo esc_html($submit_ip ?: '—'); ?></span>
                    </div>

                    <div class="wpssc-navigation">

                        <?php if ($prev_id): ?>
                            <a class="button"
                               href="<?php echo esc_url($base_url . '&entryid=' . $prev_id); ?>">
                                ← Previous Entry
                            </a>
                        <?php endif; ?>

                        <?php if ($next_id): ?>
                            <a class="button"
                               href="<?php echo esc_url($base_url . '&entryid=' . $next_id); ?>">
                                Next Entry →
                            </a>
                        <?php endif; ?>

                    </div>

                </div>
            </div>

            <!-- Delete Section -->
            <div class="postbox wpssc-danger-box">
                <div class="postbox-header">
                    <h2 class="hndle">Delete Entry</h2>
                </div>
                <div class="inside">

                    <p class="description">
                        Permanently remove this submission from the database.
                        This action cannot be undone.
                    </p>

                    <form method="post">
                        <?php wp_nonce_field('delete_single_entry'); ?>
                        <input type="hidden" name="delete_entry_id" value="<?php echo esc_attr($entry_id); ?>">
                        <button type="submit" class="wpssc-delete-btn">
                            Delete Permanently
                        </button>
                    </form>

                </div>
            </div>

            <div class="postbox">
                <div class="postbox-header">
                    <h2 class="hndle">Submission Speed (ms)</h2>
                </div>
                <div class="inside">

                    <div class="wpssc-meta-row">
                        <span class="label">Google Submission Speed</span>
                        <span class="value"><?php echo esc_html($google_submission_speed_ms ?: '—'); ?></span>
                    </div>
                    <div class="wpssc-meta-row">
                        <span class="label">DB Submission Speed</span>
                        <span class="value"><?php echo esc_html($db_submission_speed_ms ?: '—'); ?></span>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>