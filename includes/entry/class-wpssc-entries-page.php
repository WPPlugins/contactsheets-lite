<?php
if (!defined('ABSPATH')) exit;
$selected_form = isset($_GET['form_id']) ? absint($_GET['form_id']) : 0; ?>
    <?php

    $view_entry = isset($_GET['entryid']) ? absint($_GET['entryid']) : 0;

    if ($view_entry > 0) {

        global $wpdb;

        $table_name = $wpdb->prefix . 'wpssc_form_entry';

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT name,value
                 FROM $table_name
                 WHERE cf7_id=%d AND data_id=%d",
                $selected_form,
                $view_entry
            )
        );
        echo '<div class="card">';
        echo '<h2>Entry #' . esc_html($view_entry) . '</h2>';
        echo '<table class="widefat striped">';

        if (!empty($rows)) {
            foreach ($rows as $row) {
                echo '<tr>';
                echo '<th>' . esc_html(ucwords(str_replace(['-','_'], ' ', $row->name))) . '</th>';
                echo '<td>' . esc_html($row->value) . '</td>';
                echo '</tr>';
            }
        }
        echo '</table>';
        echo '</div>';
    }
    if ($selected_form > 0) {
        require_once plugin_dir_path(__FILE__) . '/class-wpssc-cf7-entries-table.php';
        if (class_exists('WPSSLC_CF7_Entries_Table')) {
            $table = new WPSSLC_CF7_Entries_Table($selected_form);
            $back_forms_url = add_query_arg([
                        'page' => 'wpsyncsheets-contact-form-7',
                        'view' => 'forms',
                    ], admin_url('admin.php'));
                ?>
            <?php 
            if (isset($_GET['wpssc_export_error']) && $_GET['wpssc_export_error'] === 'no_selection') {
                ?>
                <div class="entry-notes wpssc-entry-notes-postbox">                  
                    <div class="note" data-type="notification" data-sub-type="failed" style="padding: 0 !important;">
                        <?php
                        $status_class = 'wpssc_note_error';
                        $sheet_message = 'Please select at least one entry to export.';
                        ?>
                        
                        <div class="note-content wpssc_note_notification alert <?php echo $status_class; ?>" style="margin-top:0;">
                            <?php echo $sheet_message; ?>
                        </div>

                    </div>
                </div>
            <?php
            }
            if (isset($_GET['wpssc_export_error'])) : ?>
                <script>
                    if (window.history.replaceState) {
                        const url = new URL(window.location.href);
                        url.searchParams.delete('wpssc_export_error');
                        window.history.replaceState({}, document.title, url.toString());
                    }
                </script>
            <?php endif; ?>
            <a href="<?php echo esc_url($back_forms_url); ?>" class="backtoform-btn">← Back</a>
            <div class="top-section">
                <div class="commontopbar">
                    <form method="get" class="formlisting">
                        <input type="hidden" name="page" value="<?php echo esc_attr($_REQUEST['page']); ?>" />
                        <input type="hidden" name="view" value="entries" />
                        <select name="form_id" onchange="this.form.submit()">
                            <option value="">Select Contact Form</option>
                            <?php
                            $forms = get_posts([
                                'post_type'   => 'wpcf7_contact_form',
                                'numberposts' => -1,
                            ]);

                            if (!empty($forms)) {
                                foreach ($forms as $form) {
                                    echo '<option value="' . esc_attr($form->ID) . '" ' .
                                        selected($selected_form, $form->ID, false) . '>' .
                                        esc_html($form->post_title) .
                                        '</option>';
                                }
                            }
                            ?>
                        </select>
                    </form>
                </div>
                <div class="commontopbar datefilter">
                    <form method="get">
                        <?php
                        $date_filter = isset($_GET['date_filter']) ? sanitize_text_field($_GET['date_filter']) : '';
                        $date_from   = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : '';
                        $date_to     = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : '';
                        ?>
                        <input type="hidden" name="page" value="wpsyncsheets-contact-form-7">
                        <input type="hidden" name="view" value="entries">
                        <input type="hidden" name="form_id" value="<?php echo esc_attr($selected_form); ?>">
                        <div class="date_filter">
                            <label>Filter By:</label>
                            <select name="date_filter" id="date_filter">
                                <option value="">All Dates</option>
                                <option value="today" <?php selected($_GET['date_filter'] ?? '', 'today'); ?>>Today</option>
                                <option value="7days" <?php selected($_GET['date_filter'] ?? '', '7days'); ?>>Last 7 Days</option>
                                <option value="month" <?php selected($_GET['date_filter'] ?? '', 'month'); ?>>This Month</option>
                                <option value="custom" <?php selected($_GET['date_filter'] ?? '', 'custom'); ?>>Custom Range</option>
                            </select>
                            <div class="custom-date-range" <?php echo ($date_filter != 'custom') ? 'style="display: none;"' : ''; ?>>
                                <input type="date" name="date_from" value="<?php echo esc_attr($_GET['date_from'] ?? ''); ?>">
                                <input type="date" name="date_to" value="<?php echo esc_attr($_GET['date_to'] ?? ''); ?>">
                            </div>
                            <input type="submit" class="button button-primary" value="Filter">
                        </div>
                    </form>
                </div>
                <div class="commontopbar">
                    <div class="managecolumn">
                        <?php
                        // Save column settings
                        if (isset($_POST['wpssc_save_columns'])) {
                            check_admin_referer('wpssc_columns_nonce');
                            $visible = isset($_POST['wpssc_visible']) ? array_map('sanitize_text_field', $_POST['wpssc_visible']) : [];
                            $labels  = isset($_POST['wpssc_labels']) ? array_map('sanitize_text_field', $_POST['wpssc_labels']) : [];
                            $order = isset($_POST['column_order'])
                                ? array_map('sanitize_text_field', $_POST['column_order'])
                                : [];

                            update_option("wpssc_form_columns_{$selected_form}", [
                                'wpssc_visible' => $visible,
                                'wpssc_labels'  => $labels,
                                'column_order'   => $order
                            ]);
                        }

                        global $wpdb;

                        $table_name = $wpdb->prefix . 'wpssc_form_entry';

                        $fields = $wpdb->get_col(
                            $wpdb->prepare(
                                "SELECT DISTINCT name
                                 FROM $table_name
                                 WHERE cf7_id = %d",
                                $selected_form
                            )
                        );
                        // Force add default system columns
                        $default_columns = ['submit_time', 'submit_ip', 'page_url', 'user_agent'];
                        $fields = array_unique(array_merge($fields, $default_columns));
                        $settings = get_option("wpssc_form_columns_{$selected_form}", []);

                        $visible = $settings['wpssc_visible'] ?? $fields;
                        $labels  = $settings['wpssc_labels'] ?? [];
                        $order   = $fields;//$settings['column_order'] ?? $fields;
                        ?>
                        <button type="button" class="wpssc-form-manage-col-btn" onclick="document.getElementById('wpssc-column-box').style.display='block';">
                            Manage Columns
                        </button>
                    </div>
                </div>
            </div>
            <div id="wpssc-column-box">
                <h3>Manage Columns</h3>

                <form method="post">
                    <input type="hidden" name="page" value="wpsyncsheets-contact-form-7">
                    <input type="hidden" name="view" value="entries">
                    <input type="hidden" name="form_id" value="<?php echo esc_attr($selected_form); ?>">
                    <?php wp_nonce_field('wpssc_columns_nonce'); ?>

                    <ul id="wpssc-column-sortable">
                        <?php 
                        foreach ($order as $field) :

                            if (in_array($field, ['submit_time', '_db_submission_speed_ms', '_google_submission_speed_ms', '_is_status'])) {
                                continue;
                            }

                            $is_checked = in_array($field, $visible);
                            $label = $labels[$field] ?? ucwords(str_replace(['-','_'], ' ', $field));
                            ?>
                            <li class="wpssc-column-row">
    
                                <span class="wpssc-drag-handle">☰</span>

                                <span class="wpssc-field-name">
                                    <?php echo esc_html($field); ?>
                                </span>

                                <label class="wpssc-toggle">
                                    <input type="checkbox"
                                           name="wpssc_visible[]"
                                           value="<?php echo esc_attr($field); ?>"
                                           <?php checked($is_checked); ?>>
                                    <span class="wpssc-toggle-slider"></span>
                                </label>

                                <input type="hidden" name="column_order[]" value="<?php echo esc_attr($field); ?>">

                                <input type="text"
                                       class="wpssc-label-input"
                                       name="wpssc_labels[<?php echo esc_attr($field); ?>]"
                                       value="<?php echo esc_attr($label); ?>"
                                       placeholder="Column Label">
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <br>
                    <input type="submit" name="wpssc_save_columns" class="button button-primary" value="Save Columns">
                    <button type="button" class="cancle-button" onclick="document.getElementById('wpssc-column-box').style.display='none';">
                        Cancel
                    </button>
                </form>
            </div>

            <script>
            jQuery(function($){
                $("#wpssc-column-sortable").sortable();

                function toggleDateRange() {
                    if ($('#date_filter').val() === 'custom') {
                        $('.custom-date-range').show();
                    } else {
                        $('.custom-date-range').hide();
                    }
                }

                // Run on page load
                toggleDateRange();

                // Run on change
                $('#date_filter').on('change', function () {
                    toggleDateRange();
                });
            });
            </script>
            <form method="post" id='entryfilter'>
                <input type="hidden" name="page" value="wpsyncsheets-contact-form-7">
                <input type="hidden" name="view" value="entries">
                <input type="hidden" name="form_id" value="<?php echo esc_attr($selected_form); ?>">
                <?php wp_nonce_field( 'bulk-' . $table->_args['plural'] ); ?>
            <?php
            $table->prepare_items();
            $table->search_box('Search Entries', 'cf7-search');
            $table->display();
            echo '</form>';
        } else {
            ?>
            <div class="entry-notes wpssc-entry-notes-postbox">                  
                <div class="note" data-type="notification" data-sub-type="failed" style="padding: 0 !important;">
                    <?php
                    $status_class = 'wpssc_note_error';
                    $sheet_message = 'Table class not found.';
                    ?>
                    
                    <div class="note-content wpssc_note_notification alert <?php echo $status_class; ?>">
                        <?php echo $sheet_message; ?>
                    </div>

                </div>
            </div>
        <?php 
        }
    }
    ?>