<?php
if (!defined('ABSPATH')) exit;

if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class WPSSLC_CF7_Entries_Table extends WP_List_Table {

    private $form_id;
    private $table_name;

    public function __construct($form_id) {

        global $wpdb;

        $this->form_id = absint($form_id);
        $this->table_name = $wpdb->prefix . 'wpssc_form_entry';

        parent::__construct([
            'singular' => 'entry',
            'plural'   => 'entries',
            'ajax'     => false
        ]);
    }

    /*--------------------------------------------------------------
    # Columns
    --------------------------------------------------------------*/
    public function get_columns() {

        global $wpdb;

        $columns = [
            'cb'      => '<input type="checkbox" />',
            'data_id' => __('Entry ID', 'wpssc'),
        ];

        $fields = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT DISTINCT name
                 FROM {$this->table_name}
                 WHERE cf7_id = %d",
                $this->form_id
            )
        );

        if (empty($fields)) {
            return $columns;
        }

        $settings = get_option("wpssc_form_columns_{$this->form_id}", []);

        $visible = $settings['wpssc_visible'] ?? $fields;
        $labels  = $settings['wpssc_labels'] ?? [];
        $order   = $settings['column_order'] ?? $fields;

        foreach ($order as $field) {

            if (!in_array($field, $visible)) {
                continue;
            }

            if (in_array($field, ['submit_time', '_db_submission_speed_ms', '_google_submission_speed_ms', '_is_status'], true)) {
                continue;
            }

            $label = $labels[$field] ?? ucwords(str_replace(['-','_'], ' ', $field));

            $columns[$field] = $label;
        }
        $columns['submit_time'] = __('Submitted On', 'wpssc');
        return $columns;
    }

    protected function get_sortable_columns() {

        return [
            'data_id' => ['data_id', true],
            'submit_time' => ['submit_time', false],
        ];
    }

    /*--------------------------------------------------------------
    # Bulk Actions
    --------------------------------------------------------------*/

    protected function get_bulk_actions() {
        return [
            'delete' => __('Delete', 'wpssc')
        ];
    }

    protected function extra_tablenav($which) {

        if ($which === 'top') {
            ?>
            <!-- Hidden Fields -->
            <input type="hidden" name="wpssc_export_mode" id="wpssc-export-hidden" value="">
            <input type="hidden" name="wpssc_export_type" id="wpssc-export-type" value="">
            <input type="hidden" name="wpssc_do_export" value="">

            <!-- Other Export Dropdown -->
            <select id="wpssc-export-mode">
                <option value="">Export...</option>
                <option value="filtered">Export Filtered</option>
                <option value="selected">Export Selected</option>
            </select>

            <?php wp_nonce_field('wpssc_export_nonce', 'wpssc_export_nonce_field'); ?>
            <button type="button" class="wpssc-export-btn" id="wpssc-export-btn">Export</button>



            <!-- Export All Buttons -->
            <button type="button" class="wpssc-exportall-button" 
                onclick="wpsscExportAll('csv')">
                CSV
            </button>

            <button type="button" class="wpssc-exportall-button" 
                onclick="wpsscExportAll('excel')">
                Excel
            </button>

            <script>
            function wpsscExportAll(type) {

                document.getElementById('wpssc-export-hidden').value = 'all';
                document.getElementById('wpssc-export-type').value   = type;

                var form = document.getElementById('entryfilter');

                var exportFlag = document.querySelector('input[name="wpssc_do_export"]');
                exportFlag.value = '1';

                document.querySelector('#wpssc-export-mode').value = '';

                form.submit();
                exportFlag.value = '0';

                document.getElementById('wpssc-export-hidden').value = '';
                document.getElementById('wpssc-export-type').value   = '';
            }

            document.getElementById('wpssc-export-btn').addEventListener('click', function() {

                var mode = document.getElementById('wpssc-export-mode').value;

                if (!mode) {
                    alert('Please select export option.');
                    return;
                }

                document.getElementById('wpssc-export-hidden').value = mode;
                document.getElementById('wpssc-export-type').value   = 'csv'; // default

                var exportFlag = document.querySelector('input[name="wpssc_do_export"]');
                exportFlag.value = '1';

                this.closest('form').submit();
                exportFlag.value = '0';

                document.getElementById('wpssc-export-hidden').value = '';
                document.getElementById('wpssc-export-type').value   = '';
            });
            </script>

            <?php
        }
    }
    protected function pagination( $which ) {

        // Stop only top pagination
        if ( 'top' === $which ) {
            return;
        }

        $view = isset( $_REQUEST['view'] ) && ! empty( $_REQUEST['view'] )
            ? sanitize_text_field( $_REQUEST['view'] )
            : 'entries';

        $base = add_query_arg(
            array(
                'page'    => 'wpsyncsheets-contact-form-7',
                'form_id' => $this->form_id,
                'view'    => $view,
            ),
            admin_url( 'admin.php' )
        );

        $this->_pagination_args['base'] = $base . '%_%';

        parent::pagination( $which );
    }

    protected function process_bulk_action() {

        if (!isset($_POST['_wpnonce']) || 
            !wp_verify_nonce($_POST['_wpnonce'], 'bulk-' . $this->_args['plural'])) {
            return;
        }

        $action = $this->current_action();
        $entries = isset($_POST['entry']) ? array_map('absint', $_POST['entry']) : [];

        if (empty($entries)) {
            return;
        }

        $service = WPSSLC_Service::get_instance();

        if ( $service->wpssc_is_sheet_sync_active( $this->form_id ) ) {
            $service->wpssc_delete_entries_from_sheet( $this->form_id, $entries );
        }
        

        global $wpdb;

        if ($action === 'delete') {

            foreach ($entries as $data_id) {
                $wpdb->delete(
                    $this->table_name,
                    [
                        'cf7_id' => $this->form_id,
                        'data_id' => $data_id
                    ],
                    ['%d','%d']
                );
            }
        }


    }

    /*--------------------------------------------------------------
    # Data Handling
    --------------------------------------------------------------*/
    public function prepare_items() {

        global $wpdb;

        $this->process_bulk_action();

        $per_page = 10;
        $paged    = $this->get_pagenum();
        $offset   = ($paged - 1) * $per_page;

        $search = isset($_POST['s']) ? sanitize_text_field($_POST['s']) : '';

        $orderby = isset($_GET['orderby']) ? sanitize_text_field($_GET['orderby']) : 'data_id';
        $order   = isset($_GET['order']) ? strtoupper(sanitize_text_field($_GET['order'])) : 'DESC';
        $order   = $order === 'ASC' ? 'ASC' : 'DESC';

        $date_filter = isset($_GET['date_filter']) ? sanitize_text_field($_GET['date_filter']) : '';
        $date_from   = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : '';
        $date_to     = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : '';

        // ==========================
        // BUILD BASE WHERE
        // ==========================

        $where = $wpdb->prepare("WHERE t1.cf7_id = %d", $this->form_id);

        // ==========================
        // SEARCH FILTER
        // ==========================

        if ($search) {
            $where .= $wpdb->prepare(
                " AND t1.data_id IN (
                    SELECT data_id FROM {$this->table_name}
                    WHERE cf7_id=%d AND value LIKE %s
                )",
                $this->form_id,
                '%' . $wpdb->esc_like($search) . '%'
            );
        }

        // ==========================
        // DATE FILTER
        // ==========================

        if ($date_filter) {

            switch ($date_filter) {

                case 'today':
                    $today = current_time('Y-m-d');
                    $where .= $wpdb->prepare(
                        " AND t1.data_id IN (
                            SELECT data_id FROM {$this->table_name}
                            WHERE cf7_id=%d
                            AND name='submit_time'
                            AND DATE(value) = %s
                        )",
                        $this->form_id,
                        $today
                    );
                    break;

                case '7days':
                    $from = date('Y-m-d', strtotime('-7 days'));
                    $where .= $wpdb->prepare(
                        " AND t1.data_id IN (
                            SELECT data_id FROM {$this->table_name}
                            WHERE cf7_id=%d
                            AND name='submit_time'
                            AND DATE(value) >= %s
                        )",
                        $this->form_id,
                        $from
                    );
                    break;

                case 'month':
                    $month = date('m');
                    $year  = date('Y');

                    $where .= $wpdb->prepare(
                        " AND t1.data_id IN (
                            SELECT data_id FROM {$this->table_name}
                            WHERE cf7_id=%d
                            AND name='submit_time'
                            AND MONTH(value)=%d
                            AND YEAR(value)=%d
                        )",
                        $this->form_id,
                        $month,
                        $year
                    );
                    break;

                case 'custom':
                    if ($date_from && $date_to) {
                        $where .= $wpdb->prepare(
                            " AND t1.data_id IN (
                                SELECT data_id FROM {$this->table_name}
                                WHERE cf7_id=%d
                                AND name='submit_time'
                                AND DATE(value) BETWEEN %s AND %s
                            )",
                            $this->form_id,
                            $date_from,
                            $date_to
                        );
                    }
                    break;
            }
        }

        // ==========================
        // GET PAGINATED DATA IDS
        // ==========================

        if ($orderby === 'data_id') {

            $data_ids = $wpdb->get_col($wpdb->prepare("
                SELECT DISTINCT t1.data_id
                FROM {$this->table_name} t1
                $where
                ORDER BY t1.data_id $order
                LIMIT %d OFFSET %d
            ", $per_page, $offset));

        } else {

            $data_ids = $wpdb->get_col($wpdb->prepare("
                SELECT t1.data_id
                FROM {$this->table_name} t1
                INNER JOIN {$this->table_name} t2
                    ON t1.data_id = t2.data_id
                    AND t2.name = %s
                $where
                GROUP BY t1.data_id
                ORDER BY MAX(t2.value) $order
                LIMIT %d OFFSET %d
            ", $orderby, $per_page, $offset));
        }

        if (empty($data_ids)) {
            $this->items = [];

            $this->set_pagination_args([
                'total_items' => 0,
                'per_page'    => $per_page,
                'total_pages' => 0
            ]);

            return;
        }

        // ==========================
        // FETCH ALL ENTRY ROWS (1 QUERY)
        // ==========================

        $placeholders = implode(',', array_fill(0, count($data_ids), '%d'));

        $rows = $wpdb->get_results($wpdb->prepare("
            SELECT data_id, name, value
            FROM {$this->table_name}
            WHERE cf7_id = %d
            AND data_id IN ($placeholders)
        ", array_merge([$this->form_id], $data_ids)));

        // ==========================
        // GROUP ENTRIES
        // ==========================

        $grouped = [];

        foreach ($rows as $row) {

            if (!isset($grouped[$row->data_id])) {
                $grouped[$row->data_id] = ['data_id' => $row->data_id];
            }

            $value = maybe_unserialize($row->value);

            if (is_array($value)) {
                $value = implode(', ', $value);
            }

            $grouped[$row->data_id][$row->name] = $value;
        }

        if( $order === 'DESC' )
            $grouped = array_reverse($grouped);

        $this->items = array_values($grouped);

        // ==========================
        // TOTAL COUNT (WITH FILTERS)
        // ==========================

        $total_items = (int) $wpdb->get_var("
            SELECT COUNT(DISTINCT t1.data_id)
            FROM {$this->table_name} t1
            $where
        ");

        $columns  = $this->get_columns();
        $hidden   = [];
        $sortable = $this->get_sortable_columns();

        $this->_column_headers = [$columns, $hidden, $sortable];

        $this->set_pagination_args([
            'total_items' => $total_items,
            'per_page'    => $per_page,
            'total_pages' => ceil($total_items / $per_page)
        ]);
    }

    public function column_default($item, $column_name) {

        if (!isset($item[$column_name])) {
            return '-';
        }

        $value = $item[$column_name];

        // If value is array → convert to comma separated string
        if (is_array($value)) {
            $value = implode(', ', $value);
        }

        return esc_html($value);
    }
    public function column_data_id($item) {

        $view_url = add_query_arg([
            'page'     => 'wpsyncsheets-contact-form-7',
            'form_id'  => $this->form_id,
            'entryid'  => $item['data_id'],
            'view'     => 'entry'
        ], admin_url('admin.php'));

        return sprintf(
            '<a href="%s"><strong>#%d</strong></a>',
            esc_url($view_url),
            $item['data_id']
        );
    }

    public function column_cb($item) {
        return sprintf(
            '<input type="checkbox" name="entry[]" value="%s" />',
            esc_attr($item['data_id'])
        );
    }
    public function display() {
        ?>
        <div class="tablenav top">
            <div class="alignleft actions bulkactions">
                <?php 
                $this->bulk_actions('top'); // Bulk actions 
                ?>
            </div>
            <?php $this->extra_tablenav( 'top' ); ?>
        </div>

        <table class="wp-list-table <?php echo implode( ' ', $this->get_table_classes() ); ?>">
            <thead>
                <tr>
                    <?php $this->print_column_headers(); ?>
                </tr>
            </thead>

            <tbody id="the-list">
                <?php $this->display_rows_or_placeholder(); ?>
            </tbody>

            <?php /* Removed tfoot (bottom titles) */ ?>
        </table>

        <div class="tablenav bottom">
            <?php $this->pagination( 'bottom' ); ?>
        </div>
        <?php
    }
}