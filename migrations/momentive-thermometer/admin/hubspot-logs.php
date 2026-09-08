<?php
/**
 * HubSpot Logs Page
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add HubSpot Logs submenu to admin menu
 */
add_action('admin_menu', 'momentive_thermometer_hubspot_logs_menu', 11);

function momentive_thermometer_hubspot_logs_menu() {
    add_submenu_page(
        'tools.php',
        __('HubSpot Logs', 'momentive-thermometer'),
        __('HubSpot Logs', 'momentive-thermometer'),
        'manage_options',
        'momentive-thermometer-hubspot-logs',
        'momentive_thermometer_hubspot_logs_page'
    );
}

/**
 * Handle delete log action
 */
add_action('admin_init', 'momentive_thermometer_handle_delete_hubspot_log');

function momentive_thermometer_handle_delete_hubspot_log() {
    if (!isset($_GET['action']) || $_GET['action'] !== 'delete_hubspot_log') {
        return;
    }

    if (!isset($_GET['id']) || !isset($_GET['_wpnonce'])) {
        return;
    }

    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Unauthorized', 'momentive-thermometer'));
    }

    $log_id = intval($_GET['id']);
    $nonce = sanitize_text_field(wp_unslash($_GET['_wpnonce']));

    if (!wp_verify_nonce($nonce, 'delete_hubspot_log_' . $log_id)) {
        wp_die(esc_html__('Invalid nonce', 'momentive-thermometer'));
    }

    if (momentive_thermometer_delete_hubspot_log($log_id)) {
        wp_safe_redirect(
            add_query_arg(
                array(
                    'page' => 'momentive-thermometer-hubspot-logs',
                    'deleted' => '1',
                ),
                admin_url('admin.php')
            )
        );
        exit;
    }
}

/**
 * Render HubSpot logs page
 */
function momentive_thermometer_hubspot_logs_page() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Unauthorized', 'momentive-thermometer'));
    }

    $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
    $per_page = 20;

    $logs_data = momentive_thermometer_get_hubspot_logs($current_page, $per_page);
    $logs = $logs_data['logs'];
    $total_pages = $logs_data['pages'];
    $total_logs = $logs_data['total'];

    ?>
    <div class="wrap">
        <h1><?php echo esc_html__('HubSpot Submission Logs', 'momentive-thermometer'); ?></h1>

        <?php if (isset($_GET['deleted']) && $_GET['deleted'] === '1'): ?>
            <div class="notice notice-success is-dismissible">
                <p><?php echo esc_html__('Log deleted successfully!', 'momentive-thermometer'); ?></p>
            </div>
        <?php endif; ?>

        <p class="description">
            <?php
            echo esc_html(
                sprintf(
                    __('Total logs: %d', 'momentive-thermometer'),
                    $total_logs
                )
            );
            ?>
        </p>

        <?php if (empty($logs)): ?>
            <div class="notice notice-info">
                <p><?php echo esc_html__('No HubSpot logs found.', 'momentive-thermometer'); ?></p>
            </div>
        <?php else: ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th style="width: 50px;"><?php echo esc_html__('ID', 'momentive-thermometer'); ?></th>
                        <th><?php echo esc_html__('Date/Time', 'momentive-thermometer'); ?></th>
                        <th><?php echo esc_html__('Email', 'momentive-thermometer'); ?></th>
                        <th><?php echo esc_html__('Name', 'momentive-thermometer'); ?></th>
                        <th><?php echo esc_html__('Organization', 'momentive-thermometer'); ?></th>
                        <th><?php echo esc_html__('HubSpot ID', 'momentive-thermometer'); ?></th>
                        <th><?php echo esc_html__('Status', 'momentive-thermometer'); ?></th>
                        <th><?php echo esc_html__('Operation', 'momentive-thermometer'); ?></th>
                        <th><?php echo esc_html__('Actions', 'momentive-thermometer'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <?php
                        $status_class = '';
                        $status_text = '';

                        if ($log->response_status >= 200 && $log->response_status < 300) {
                            $status_class = 'success';
                            $status_text = __('Success', 'momentive-thermometer');
                        } elseif ($log->response_status >= 400) {
                            $status_class = 'error';
                            $status_text = __('Error', 'momentive-thermometer');
                        } else {
                            $status_class = 'warning';
                            $status_text = __('Unknown', 'momentive-thermometer');
                        }
                        ?>
                        <tr>
                            <td><?php echo esc_html($log->id); ?></td>
                            <td><?php echo esc_html($log->created_at); ?></td>
                            <td><?php echo esc_html($log->email); ?></td>
                            <td><?php echo esc_html($log->first_name . ' ' . $log->last_name); ?></td>
                            <td><?php echo esc_html($log->organization); ?></td>
                            <td>
                                <?php if (!empty($log->hubspot_contact_id)): ?>
                                    <a href="https://app.hubspot.com/contacts/<?php echo esc_attr($log->hubspot_contact_id); ?>" target="_blank">
                                        <?php echo esc_html($log->hubspot_contact_id); ?>
                                    </a>
                                <?php else: ?>
                                    <span style="color: #999;">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo esc_attr($status_class); ?>">
                                    <?php echo esc_html($status_text . ' (' . $log->response_status . ')'); ?>
                                </span>
                            </td>
                            <td>
                                <span class="operation-badge operation-<?php echo esc_attr($log->operation_type); ?>">
                                    <?php echo esc_html(ucfirst($log->operation_type)); ?>
                                </span>
                            </td>
                            <td>
                                <a href="#" class="button button-small view-details-btn" data-log-id="<?php echo esc_attr($log->id); ?>">
                                    <?php echo esc_html__('View Details', 'momentive-thermometer'); ?>
                                </a>
                                <a href="<?php echo esc_url(
                                    wp_nonce_url(
                                        add_query_arg(
                                            array(
                                                'page' => 'momentive-thermometer-hubspot-logs',
                                                'action' => 'delete_hubspot_log',
                                                'id' => $log->id,
                                            ),
                                            admin_url('admin.php')
                                        ),
                                        'delete_hubspot_log_' . $log->id
                                    )
                                ); ?>" class="button button-small button-link-delete" onclick="return confirm('<?php echo esc_js(__('Are you sure you want to delete this log?', 'momentive-thermometer')); ?>');">
                                    <?php echo esc_html__('Delete', 'momentive-thermometer'); ?>
                                </a>
                            </td>
                        </tr>

                        <!-- Hidden details row -->
                        <tr id="log-details-<?php echo esc_attr($log->id); ?>" class="log-details-row" style="display: none;">
                            <td colspan="9">
                                <div class="log-details-container">
                                    <h3><?php echo esc_html__('Submission Details', 'momentive-thermometer'); ?></h3>

                                    <div class="log-details-section">
                                        <h4><?php echo esc_html__('Contact Information', 'momentive-thermometer'); ?></h4>
                                        <table class="form-table">
                                            <tr>
                                                <th><?php echo esc_html__('Email:', 'momentive-thermometer'); ?></th>
                                                <td><?php echo esc_html($log->email); ?></td>
                                            </tr>
                                            <tr>
                                                <th><?php echo esc_html__('First Name:', 'momentive-thermometer'); ?></th>
                                                <td><?php echo esc_html($log->first_name); ?></td>
                                            </tr>
                                            <tr>
                                                <th><?php echo esc_html__('Last Name:', 'momentive-thermometer'); ?></th>
                                                <td><?php echo esc_html($log->last_name); ?></td>
                                            </tr>
                                            <tr>
                                                <th><?php echo esc_html__('Organization:', 'momentive-thermometer'); ?></th>
                                                <td><?php echo esc_html($log->organization); ?></td>
                                            </tr>
                                            <?php if (!empty($log->hubspot_contact_id)): ?>
                                                <tr>
                                                    <th><?php echo esc_html__('HubSpot Contact ID:', 'momentive-thermometer'); ?></th>
                                                    <td>
                                                        <a href="https://app.hubspot.com/contacts/<?php echo esc_attr($log->hubspot_contact_id); ?>" target="_blank">
                                                            <?php echo esc_html($log->hubspot_contact_id); ?>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </table>
                                    </div>

                                    <?php if (!empty($log->field_data)): ?>
                                        <div class="log-details-section">
                                            <h4><?php echo esc_html__('Field Data Sent to HubSpot', 'momentive-thermometer'); ?></h4>
                                            <pre><?php echo esc_html(wp_json_encode(json_decode($log->field_data), JSON_PRETTY_PRINT)); ?></pre>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($log->request_data)): ?>
                                        <div class="log-details-section">
                                            <h4><?php echo esc_html__('Request Data', 'momentive-thermometer'); ?></h4>
                                            <pre><?php echo esc_html(wp_json_encode(json_decode($log->request_data), JSON_PRETTY_PRINT)); ?></pre>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($log->response_data)): ?>
                                        <div class="log-details-section">
                                            <h4><?php echo esc_html__('Response Data', 'momentive-thermometer'); ?></h4>
                                            <pre><?php echo esc_html(wp_json_encode(json_decode($log->response_data), JSON_PRETTY_PRINT)); ?></pre>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($log->error_message)): ?>
                                        <div class="log-details-section error-section">
                                            <h4><?php echo esc_html__('Error Message', 'momentive-thermometer'); ?></h4>
                                            <p class="error-message"><?php echo esc_html($log->error_message); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ($total_pages > 1): ?>
                <div class="tablenav">
                    <div class="tablenav-pages">
                        <?php
                        echo wp_kses(
                            paginate_links(
                                array(
                                    'base' => add_query_arg('paged', '%#%'),
                                    'format' => '',
                                    'prev_text' => __('&laquo;', 'momentive-thermometer'),
                                    'next_text' => __('&raquo;', 'momentive-thermometer'),
                                    'total' => $total_pages,
                                    'current' => $current_page,
                                )
                            ),
                            array(
                                'a' => array('class' => array(), 'href' => array()),
                                'span' => array('class' => array(), 'aria-current' => array()),
                            )
                        );
                        ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <style>
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-success {
            background-color: #d4edda;
            color: #155724;
        }

        .status-error {
            background-color: #f8d7da;
            color: #721c24;
        }

        .status-warning {
            background-color: #fff3cd;
            color: #856404;
        }

        .operation-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 600;
            background-color: #e7f3ff;
            color: #004085;
        }

        .operation-update {
            background-color: #fff3cd;
            color: #856404;
        }

        .log-details-container {
            padding: 20px;
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .log-details-section {
            margin-bottom: 20px;
        }

        .log-details-section h4 {
            margin-top: 0;
            margin-bottom: 10px;
            font-size: 14px;
            font-weight: 600;
            color: #333;
        }

        .log-details-section pre {
            background-color: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 10px;
            overflow-x: auto;
            font-size: 12px;
            line-height: 1.5;
        }

        .log-details-section.error-section {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 15px;
            border-radius: 4px;
        }

        .log-details-section.error-section h4 {
            color: #721c24;
        }

        .error-message {
            color: #721c24;
            margin: 0;
            font-weight: 500;
        }

        .log-details-section table {
            background-color: #fff;
        }

        .log-details-section table th {
            width: 200px;
            font-weight: 600;
            padding-right: 10px;
        }
    </style>

    <script>
        jQuery(document).ready(function($) {
            $('.view-details-btn').on('click', function(e) {
                e.preventDefault();
                var logId = $(this).data('log-id');
                var detailsRow = $('#log-details-' + logId);

                if (detailsRow.is(':visible')) {
                    detailsRow.hide();
                    $(this).text('<?php echo esc_js(__('View Details', 'momentive-thermometer')); ?>');
                } else {
                    detailsRow.show();
                    $(this).text('<?php echo esc_js(__('Hide Details', 'momentive-thermometer')); ?>');
                }
            });
        });
    </script>
    <?php
}
