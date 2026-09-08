<?php
/**
 * Admin page for viewing thermometer submissions
 */

if (!defined('ABSPATH')) {
    exit;
}

// Menu is now added from admin/settings.php

/**
 * Enqueue admin styles
 */
add_action('admin_enqueue_scripts', 'momentive_thermometer_admin_enqueue_styles');

function momentive_thermometer_admin_enqueue_styles($hook) {
    if ($hook !== 'tools_page_momentive-thermometer-submissions') {
        return;
    }

    wp_enqueue_style(
        'momentive-thermometer-admin-css',
        MOMENTIVE_THERMOMETER_URL . 'admin/submissions-list.css',
        array(),
        MOMENTIVE_THERMOMETER_VERSION
    );
}

/**
 * Handle delete action
 */
function momentive_thermometer_handle_delete() {
    if (!isset($_GET['action']) || $_GET['action'] !== 'delete') {
        return;
    }

    if (!isset($_GET['id']) || !isset($_GET['_wpnonce'])) {
        return;
    }

    if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'delete_submission_' . intval($_GET['id']))) {
        wp_die(esc_html__('Security check failed', 'momentive-thermometer'));
    }

    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to delete submissions', 'momentive-thermometer'));
    }

    $id = intval($_GET['id']);
    $result = momentive_thermometer_delete_submission($id);

    if ($result) {
        wp_safe_redirect(add_query_arg(
            array('page' => 'momentive-thermometer-submissions', 'deleted' => '1'),
            admin_url('admin.php')
        ));
        exit;
    } else {
        wp_die(esc_html__('Error deleting submission', 'momentive-thermometer'));
    }
}

add_action('admin_init', 'momentive_thermometer_handle_delete');

/**
 * Handle CSV export
 */
function momentive_thermometer_handle_export() {
    if (!isset($_GET['action']) || $_GET['action'] !== 'export_csv') {
        return;
    }

    if (!isset($_GET['page']) || $_GET['page'] !== 'momentive-thermometer-submissions') {
        return;
    }

    if (!isset($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'export_csv')) {
        wp_die(esc_html__('Security check failed', 'momentive-thermometer'));
    }

    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to export submissions', 'momentive-thermometer'));
    }

    $csv_content = momentive_thermometer_export_csv();

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="thermometer-submissions-' . gmdate('Y-m-d') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo $csv_content;
    exit;
}

add_action('admin_init', 'momentive_thermometer_handle_export');

/**
 * Render admin page
 */
function momentive_thermometer_submissions_page() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to access this page', 'momentive-thermometer'));
    }

    $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
    $per_page = 20;

    $data = momentive_thermometer_get_submissions($current_page, $per_page);
    $submissions = $data['submissions'];
    $total = $data['total'];
    $total_pages = $data['pages'];

    ?>
    <div class="wrap momentive-thermometer-admin-wrap">
        <h1 class="momentive-thermometer-admin-title">
            <?php echo esc_html__('Thermometer Submissions', 'momentive-thermometer'); ?>
            <a href="<?php echo esc_url(wp_nonce_url(add_query_arg(array('page' => 'momentive-thermometer-submissions', 'action' => 'export_csv'), admin_url('admin.php')), 'export_csv')); ?>" class="page-title-action">
                <?php echo esc_html__('Export to CSV', 'momentive-thermometer'); ?>
            </a>
        </h1>

        <?php if (isset($_GET['deleted']) && $_GET['deleted'] === '1') : ?>
            <div class="notice notice-success is-dismissible">
                <p><?php echo esc_html__('Submission deleted successfully', 'momentive-thermometer'); ?></p>
            </div>
        <?php endif; ?>

        <div class="momentive-thermometer-admin-stats">
            <div class="momentive-thermometer-stat-card">
                <div class="momentive-thermometer-stat-number"><?php echo esc_html($total); ?></div>
                <div class="momentive-thermometer-stat-label"><?php echo esc_html__('Total Submissions', 'momentive-thermometer'); ?></div>
            </div>
        </div>

        <?php if (empty($submissions)) : ?>
            <div class="momentive-thermometer-no-submissions">
                <p><?php echo esc_html__('No submissions yet.', 'momentive-thermometer'); ?></p>
            </div>
        <?php else : ?>
            <div class="momentive-thermometer-table-wrapper">
                <table class="wp-list-table widefat fixed striped momentive-thermometer-table">
                    <thead>
                        <tr>
                            <th><?php echo esc_html__('ID', 'momentive-thermometer'); ?></th>
                            <th><?php echo esc_html__('Name', 'momentive-thermometer'); ?></th>
                            <th><?php echo esc_html__('Email', 'momentive-thermometer'); ?></th>
                            <th><?php echo esc_html__('Organization', 'momentive-thermometer'); ?></th>
                            <th><?php echo esc_html__('Form Type', 'momentive-thermometer'); ?></th>
                            <th><?php echo esc_html__('Thermometer Data', 'momentive-thermometer'); ?></th>
                            <th><?php echo esc_html__('UTM Source', 'momentive-thermometer'); ?></th>
                            <th><?php echo esc_html__('UTM Campaign', 'momentive-thermometer'); ?></th>
                            <th><?php echo esc_html__('Date', 'momentive-thermometer'); ?></th>
                            <th><?php echo esc_html__('Actions', 'momentive-thermometer'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($submissions as $submission) :
                            $thermometer_data = json_decode($submission->thermometer_data, true);
                        ?>
                            <tr>
                                <td><?php echo esc_html($submission->id); ?></td>
                                <td>
                                    <?php if ( $submission->form_type === 'JPEG' ) : ?>
                                        <span aria-label="<?php echo esc_attr__('Not collected for JPEG downloads', 'momentive-thermometer'); ?>">—</span>
                                    <?php else : ?>
                                        <strong><?php echo esc_html( trim( $submission->first_name . ' ' . $submission->last_name ) ); ?></strong>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ( $submission->form_type === 'JPEG' ) : ?>
                                        <span aria-label="<?php echo esc_attr__('Not collected for JPEG downloads', 'momentive-thermometer'); ?>">—</span>
                                    <?php else : ?>
                                        <?php echo esc_html( $submission->email ); ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo esc_html($submission->organization); ?></td>
                                <td>
                                    <span class="momentive-thermometer-badge momentive-thermometer-badge-<?php echo esc_attr(strtolower($submission->form_type)); ?>">
                                        <?php echo esc_html($submission->form_type); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="momentive-thermometer-data-preview">
                                        <?php if (isset($thermometer_data['title'])) : ?>
                                            <strong><?php echo esc_html($thermometer_data['title']); ?></strong><br>
                                        <?php endif; ?>
                                        <?php if (isset($thermometer_data['goalAmount']) && isset($thermometer_data['amountRaised'])) : ?>
                                            <?php echo esc_html__('Goal:', 'momentive-thermometer'); ?> $<?php echo esc_html(number_format($thermometer_data['goalAmount'])); ?><br>
                                            <?php echo esc_html__('Raised:', 'momentive-thermometer'); ?> $<?php echo esc_html(number_format($thermometer_data['amountRaised'])); ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td><?php echo esc_html($submission->utm_source ? $submission->utm_source : '-'); ?></td>
                                <td><?php echo esc_html($submission->utm_campaign ? $submission->utm_campaign : '-'); ?></td>
                                <td><?php echo esc_html(mysql2date('M j, Y g:i a', $submission->submitted_at)); ?></td>
                                <td>
                                    <a href="#" class="momentive-thermometer-view-details" data-id="<?php echo esc_attr($submission->id); ?>" data-submission="<?php echo esc_attr(wp_json_encode($submission)); ?>">
                                        <?php echo esc_html__('View', 'momentive-thermometer'); ?>
                                    </a> |
                                    <a href="<?php echo esc_url(wp_nonce_url(add_query_arg(array('page' => 'momentive-thermometer-submissions', 'action' => 'delete', 'id' => $submission->id), admin_url('admin.php')), 'delete_submission_' . $submission->id)); ?>" class="momentive-thermometer-delete" onclick="return confirm('<?php echo esc_js(__('Are you sure you want to delete this submission?', 'momentive-thermometer')); ?>');">
                                        <?php echo esc_html__('Delete', 'momentive-thermometer'); ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1) : ?>
                <div class="tablenav">
                    <div class="tablenav-pages">
                        <?php
                        $pagination_args = array(
                            'base' => add_query_arg('paged', '%#%'),
                            'format' => '',
                            'prev_text' => __('&laquo;'),
                            'next_text' => __('&raquo;'),
                            'total' => $total_pages,
                            'current' => $current_page,
                        );

                        echo wp_kses_post(paginate_links($pagination_args));
                        ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Modal for viewing details -->
        <div id="momentive-thermometer-modal" class="momentive-thermometer-modal" style="display: none;">
            <div class="momentive-thermometer-modal-content">
                <span class="momentive-thermometer-modal-close">&times;</span>
                <h2><?php echo esc_html__('Submission Details', 'momentive-thermometer'); ?></h2>
                <div id="momentive-thermometer-modal-body"></div>
            </div>
        </div>

        <script>
        jQuery(document).ready(function($) {

            /**
             * Build a <tr> and append it to `tbody` using DOM methods (no innerHTML),
             * so user-supplied values are never treated as markup.
             *
             * @param {HTMLElement} tbody  The table body element.
             * @param {string}      label  Column header text (static, trusted).
             * @param {string|Node} value  Cell content — string produces a text node;
             *                             pass a DOM node for richer content (e.g. color swatches).
             */
            function appendRow(tbody, label, value) {
                var tr = document.createElement('tr');
                var th = document.createElement('th');
                var td = document.createElement('td');
                th.textContent = label + ':';
                if (value instanceof Node) {
                    td.appendChild(value);
                } else {
                    td.textContent = String(value ?? '');
                }
                tr.appendChild(th);
                tr.appendChild(td);
                tbody.appendChild(tr);
            }

            /**
             * Build a color-swatch + text node fragment for a hex color value.
             */
            function colorCell(hex) {
                var frag = document.createDocumentFragment();
                var swatch = document.createElement('span');
                // background is set to a validated hex color stored in the DB.
                swatch.style.cssText = 'display:inline-block;width:20px;height:20px;background:' + hex + ';border:1px solid #ccc;margin-right:5px;vertical-align:middle;';
                frag.appendChild(swatch);
                frag.appendChild(document.createTextNode(hex));
                return frag;
            }

            $('.momentive-thermometer-view-details').on('click', function(e) {
                e.preventDefault();

                var submission = $(this).data('submission');
                var thermometerData = {};
                try { thermometerData = JSON.parse(submission.thermometer_data); } catch(err) {}

                var isJpeg = submission.form_type === 'JPEG';

                var table = document.createElement('table');
                table.className = 'momentive-thermometer-details-table';
                var tbody = document.createElement('tbody');
                table.appendChild(tbody);

                appendRow(tbody, '<?php echo esc_js(__('ID', 'momentive-thermometer')); ?>', submission.id);

                if (isJpeg) {
                    appendRow(tbody, '<?php echo esc_js(__('Name', 'momentive-thermometer')); ?>', '—');
                    appendRow(tbody, '<?php echo esc_js(__('Email', 'momentive-thermometer')); ?>', '—');
                } else {
                    appendRow(tbody, '<?php echo esc_js(__('First Name', 'momentive-thermometer')); ?>', submission.first_name);
                    appendRow(tbody, '<?php echo esc_js(__('Last Name', 'momentive-thermometer')); ?>', submission.last_name);
                    appendRow(tbody, '<?php echo esc_js(__('Email', 'momentive-thermometer')); ?>', submission.email);
                    appendRow(tbody, '<?php echo esc_js(__('Organization', 'momentive-thermometer')); ?>', submission.organization);
                }

                appendRow(tbody, '<?php echo esc_js(__('Form Type', 'momentive-thermometer')); ?>', submission.form_type);

                if (thermometerData.title) {
                    appendRow(tbody, '<?php echo esc_js(__('Thermometer Title', 'momentive-thermometer')); ?>', thermometerData.title);
                }
                if (thermometerData.goalAmount) {
                    appendRow(tbody, '<?php echo esc_js(__('Goal Amount', 'momentive-thermometer')); ?>', '$' + parseFloat(thermometerData.goalAmount).toLocaleString());
                }
                if (thermometerData.amountRaised) {
                    appendRow(tbody, '<?php echo esc_js(__('Amount Raised', 'momentive-thermometer')); ?>', '$' + parseFloat(thermometerData.amountRaised).toLocaleString());
                }
                if (thermometerData.titleColor) {
                    appendRow(tbody, '<?php echo esc_js(__('Title Color', 'momentive-thermometer')); ?>', colorCell(thermometerData.titleColor));
                }
                if (thermometerData.borderColor) {
                    appendRow(tbody, '<?php echo esc_js(__('Border Color', 'momentive-thermometer')); ?>', colorCell(thermometerData.borderColor));
                }
                if (thermometerData.fillColor) {
                    appendRow(tbody, '<?php echo esc_js(__('Fill Color', 'momentive-thermometer')); ?>', colorCell(thermometerData.fillColor));
                }
                if (submission.utm_source)   { appendRow(tbody, '<?php echo esc_js(__('UTM Source', 'momentive-thermometer')); ?>',   submission.utm_source); }
                if (submission.utm_medium)   { appendRow(tbody, '<?php echo esc_js(__('UTM Medium', 'momentive-thermometer')); ?>',   submission.utm_medium); }
                if (submission.utm_campaign) { appendRow(tbody, '<?php echo esc_js(__('UTM Campaign', 'momentive-thermometer')); ?>', submission.utm_campaign); }
                if (submission.utm_term)     { appendRow(tbody, '<?php echo esc_js(__('UTM Term', 'momentive-thermometer')); ?>',     submission.utm_term); }
                if (submission.utm_content)  { appendRow(tbody, '<?php echo esc_js(__('UTM Content', 'momentive-thermometer')); ?>',  submission.utm_content); }

                appendRow(tbody, '<?php echo esc_js(__('Submitted At', 'momentive-thermometer')); ?>', submission.submitted_at);

                var modalBody = document.getElementById('momentive-thermometer-modal-body');
                modalBody.textContent = ''; // clear previous
                modalBody.appendChild(table);

                $('#momentive-thermometer-modal').fadeIn();
            });

            $('.momentive-thermometer-modal-close').on('click', function() {
                $('#momentive-thermometer-modal').fadeOut();
            });

            $(window).on('click', function(e) {
                if ($(e.target).is('#momentive-thermometer-modal')) {
                    $('#momentive-thermometer-modal').fadeOut();
                }
            });
        });
        </script>
    </div>
    <?php
}
