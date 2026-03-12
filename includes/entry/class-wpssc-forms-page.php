<?php
    
    if (!defined('ABSPATH')) exit;
    
    require_once plugin_dir_path(__FILE__) . '/class-wpssc-forms-list-table.php';

    $view       = isset($_GET['view']) ? sanitize_text_field($_GET['view']) : '';
    $form_id    = isset($_GET['form_id']) ? intval($_GET['form_id']) : 0;
    $entry_id   = isset($_GET['entryid']) ? intval($_GET['entryid']) : 0;

    if ( $view !== 'entries' ) {
        $table = new WPSSLC_Forms_List_Table();
        $table->process_bulk_action();
        $table->prepare_items();
    }
    ?>
    <div class="wpssc-top-subtext generalSetting-section">
        <div class="generalSetting-left">
        <?php 
            if ( $view === 'entries' && $form_id ) { ?>
                <?php
                    $back_forms_url = add_query_arg([
                            'page' => 'wpsyncsheets-contact-form-7',
                            'view' => 'forms',
                        ], admin_url('admin.php'));
                    ?>
                <h4><?php echo esc_html__( 'Form Entries', 'wpssc' ); ?></h4>
                <p><?php echo esc_html__( 'View and manage all submissions for the selected Contact Form 7 form. Filter, search, and export entries in CSV or Excel format with ease.', 'wpssc' ); ?></p>
            <?php }else if( $view === 'entry' && $form_id && $entry_id ){ 
                $back_url = admin_url('admin.php?page=wpsyncsheets-contact-form-7&form_id=' . $form_id . '&view=entries');
                ?>
                <h4><?php echo esc_html__( 'Entry Details', 'wpssc' ); ?></h4>
                <p><?php echo esc_html__( 'View complete submission data including form fields and tracking information. Access metadata like IP address, user agent, and submission time.', 'wpssc' ); ?></p>
            <?php }else{ ?>
                    <h4><?php echo esc_html__( 'Contact Form 7 Database Settings', 'wpssc' ); ?></h4>
                    <p><?php echo esc_html__( 'Automatically store all Contact Form 7 entries securely inside your WordPress database & Google Spreadsheets. View, manage, and access submissions anytime directly from your dashboard.', 'wpssc' ); ?></p>
                <?php } ?>
        </div>
    </div>
    <div class="wrap">
        <?php 
            if ( $view === 'entries' && $form_id ) {
                require_once plugin_dir_path(__FILE__) . '/class-wpssc-entries-page.php';
            }else if( $view === 'entry' && $form_id && $entry_id ){
                $selected_form = isset($_GET['form_id']) ? absint($_GET['form_id']) : 0;
                $back_forms_url = add_query_arg([
                        'page' => 'wpsyncsheets-contact-form-7',
                        'form_id' => $form_id,
                        'view' => 'entries'
                    ], admin_url('admin.php'));

                ?>
                <div class="top-section wpssc-single-entry-top-section">
                    <a href="<?php echo esc_url($back_forms_url); ?>" class="backtoform-btn">← Back</a>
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
                </div>
                <?php
                require_once plugin_dir_path(__FILE__) . '/class-wpssc-single-entry.php';
            }else{
                ?>
                <form method="post">
                    <input type="hidden" name="page" value="wpsyncsheets-contact-form-7" />
                    <input type="hidden" name="view" value="forms" />
                    <?php wp_nonce_field( 'bulk-' . $table->_args['plural'] ); ?>
                    <?php
                    $table->search_box('Search Forms', 'form');
                    $table->display();
                    ?>
                </form>
                <?php
            }
        ?>
    </div>

    <?php
?>
