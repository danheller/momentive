<?php
/**
 * Database functions for Momentive Thermometer plugin
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Create database tables on plugin activation
 */
function momentive_thermometer_create_tables() {
    global $wpdb;

    $charset_collate = $wpdb->get_charset_collate();

    // Submissions table
    $submissions_table = $wpdb->prefix . 'momentive_thermometer_submissions';
    $sql_submissions = "CREATE TABLE IF NOT EXISTS $submissions_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        first_name varchar(100) NOT NULL,
        last_name varchar(100) NOT NULL,
        email varchar(100) NOT NULL,
        organization varchar(200) NOT NULL,
        form_type varchar(50) NOT NULL,
        thermometer_data text NOT NULL,
        utm_source varchar(255) DEFAULT NULL,
        utm_medium varchar(255) DEFAULT NULL,
        utm_campaign varchar(255) DEFAULT NULL,
        utm_term varchar(255) DEFAULT NULL,
        utm_content varchar(255) DEFAULT NULL,
        submitted_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY email (email),
        KEY submitted_at (submitted_at),
        KEY form_type (form_type)
    ) $charset_collate;";

    // HubSpot logs table
    $hubspot_logs_table = $wpdb->prefix . 'momentive_thermometer_hubspot_logs';
    $sql_hubspot_logs = "CREATE TABLE IF NOT EXISTS $hubspot_logs_table (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        submission_id bigint(20) DEFAULT NULL,
        hubspot_contact_id varchar(100) DEFAULT NULL,
        email varchar(100) NOT NULL,
        first_name varchar(100) DEFAULT NULL,
        last_name varchar(100) DEFAULT NULL,
        organization varchar(200) DEFAULT NULL,
        phone varchar(50) DEFAULT NULL,
        demo_requested varchar(10) DEFAULT NULL,
        field_data text DEFAULT NULL,
        request_data longtext DEFAULT NULL,
        response_status int(11) DEFAULT NULL,
        response_data longtext DEFAULT NULL,
        error_message text DEFAULT NULL,
        operation_type varchar(50) DEFAULT NULL,
        created_at datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY email (email),
        KEY hubspot_contact_id (hubspot_contact_id),
        KEY created_at (created_at),
        KEY response_status (response_status),
        KEY operation_type (operation_type)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql_submissions);
    dbDelta($sql_hubspot_logs);

    // Store database version
    update_option('momentive_thermometer_db_version', '1.1.0');
}

/**
 * Check and upgrade database if needed
 */
add_action('plugins_loaded', 'momentive_thermometer_check_db_version');

function momentive_thermometer_check_db_version() {
    $current_version = get_option('momentive_thermometer_db_version', '0.0.0');
    $required_version = '1.1.0';

    if (version_compare($current_version, $required_version, '<')) {
        momentive_thermometer_create_tables();
    }
}

/**
 * Get submissions with pagination
 *
 * @param int $page Current page number
 * @param int $per_page Items per page
 * @return array Array containing submissions and total count
 */
function momentive_thermometer_get_submissions($page = 1, $per_page = 20) {
    global $wpdb;

    $table_name = $wpdb->prefix . 'momentive_thermometer_submissions';
    $offset = ($page - 1) * $per_page;

    $total = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");

    $submissions = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM $table_name ORDER BY submitted_at DESC LIMIT %d OFFSET %d",
            $per_page,
            $offset
        )
    );

    return array(
        'submissions' => $submissions,
        'total' => $total,
        'pages' => ceil($total / $per_page),
    );
}

/**
 * Delete a submission by ID
 *
 * @param int $id Submission ID
 * @return bool Success status
 */
function momentive_thermometer_delete_submission($id) {
    global $wpdb;

    $table_name = $wpdb->prefix . 'momentive_thermometer_submissions';

    $result = $wpdb->delete(
        $table_name,
        array('id' => $id),
        array('%d')
    );

    return $result !== false;
}

/**
 * Escape a single CSV cell value to prevent formula injection.
 * Prefixes cells that begin with =, +, -, @, tab, or CR with a single quote
 * so spreadsheet applications treat them as plain text.
 *
 * @param mixed $value Raw cell value.
 * @return string Safe cell value.
 */
function momentive_thermometer_csv_escape( $value ): string {
    $value = (string) $value;
    if ( $value !== '' && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
        $value = "'" . $value;
    }
    return $value;
}

/**
 * Export submissions to CSV
 *
 * @return string CSV content
 */
function momentive_thermometer_export_csv() {
    global $wpdb;

    $table_name = $wpdb->prefix . 'momentive_thermometer_submissions';

    $submissions = $wpdb->get_results("SELECT * FROM $table_name ORDER BY submitted_at DESC", ARRAY_A);

    $csv_output = '';

    if (!empty($submissions)) {
        // Headers
        $headers = array(
            'ID',
            'First Name',
            'Last Name',
            'Email',
            'Organization',
            'Form Type',
            'Thermometer Title',
            'Goal Amount',
            'Amount Raised',
            'Title Color',
            'Border Color',
            'Fill Color',
            'UTM Source',
            'UTM Medium',
            'UTM Campaign',
            'UTM Term',
            'UTM Content',
            'Submitted At',
        );

        $csv_output .= '"' . implode('","', $headers) . '"' . "\n";

        // Data rows
        foreach ($submissions as $submission) {
            $thermometer_data = json_decode($submission['thermometer_data'], true);

            $raw_row = array(
                $submission['id'],
                $submission['first_name'],
                $submission['last_name'],
                $submission['email'],
                $submission['organization'],
                $submission['form_type'],
                isset($thermometer_data['title']) ? $thermometer_data['title'] : '',
                isset($thermometer_data['goalAmount']) ? $thermometer_data['goalAmount'] : '',
                isset($thermometer_data['amountRaised']) ? $thermometer_data['amountRaised'] : '',
                isset($thermometer_data['titleColor']) ? $thermometer_data['titleColor'] : '',
                isset($thermometer_data['borderColor']) ? $thermometer_data['borderColor'] : '',
                isset($thermometer_data['fillColor']) ? $thermometer_data['fillColor'] : '',
                $submission['utm_source'],
                $submission['utm_medium'],
                $submission['utm_campaign'],
                $submission['utm_term'],
                $submission['utm_content'],
                $submission['submitted_at'],
            );

            $row = array_map( 'momentive_thermometer_csv_escape', $raw_row );
            $csv_output .= '"' . implode('","', $row) . '"' . "\n";
        }
    }

    return $csv_output;
}

/**
 * Log HubSpot submission
 *
 * @param array $data Log data
 * @return int|false Log ID or false on failure
 */
function momentive_thermometer_log_hubspot_submission($data) {
    global $wpdb;

    $table_name = $wpdb->prefix . 'momentive_thermometer_hubspot_logs';

    $log_data = array(
        'submission_id'      => isset($data['submission_id']) ? $data['submission_id'] : null,
        'hubspot_contact_id' => isset($data['hubspot_contact_id']) ? $data['hubspot_contact_id'] : null,
        'email'              => isset($data['email']) ? $data['email'] : '',
        'first_name'         => isset($data['first_name']) ? $data['first_name'] : null,
        'last_name'          => isset($data['last_name']) ? $data['last_name'] : null,
        'organization'       => isset($data['organization']) ? $data['organization'] : null,
        'phone'              => isset($data['phone']) ? $data['phone'] : null,
        'demo_requested'     => isset($data['demo_requested']) ? $data['demo_requested'] : null,
        'field_data'         => isset($data['field_data']) ? wp_json_encode($data['field_data']) : null,
        'request_data'       => isset($data['request_data']) ? wp_json_encode($data['request_data']) : null,
        'response_status'    => isset($data['response_status']) ? (int) $data['response_status'] : null,
        'response_data'      => isset($data['response_data']) ? wp_json_encode($data['response_data']) : null,
        'error_message'      => isset($data['error_message']) ? $data['error_message'] : null,
        'operation_type'     => isset($data['operation_type']) ? $data['operation_type'] : 'create',
        'created_at'         => current_time('mysql'),
    );

    $result = $wpdb->insert(
        $table_name,
        $log_data,
        array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s')
    );

    if ($result !== false) {
        return $wpdb->insert_id;
    }

    return false;
}

/**
 * Get HubSpot logs with pagination
 *
 * @param int $page Current page number
 * @param int $per_page Items per page
 * @return array Array containing logs and total count
 */
function momentive_thermometer_get_hubspot_logs($page = 1, $per_page = 20) {
    global $wpdb;

    $table_name = $wpdb->prefix . 'momentive_thermometer_hubspot_logs';
    $offset = ($page - 1) * $per_page;

    $total = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");

    $logs = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM $table_name ORDER BY created_at DESC LIMIT %d OFFSET %d",
            $per_page,
            $offset
        )
    );

    return array(
        'logs' => $logs,
        'total' => $total,
        'pages' => ceil($total / $per_page),
    );
}

/**
 * Delete a HubSpot log by ID
 *
 * @param int $id Log ID
 * @return bool Success status
 */
function momentive_thermometer_delete_hubspot_log($id) {
    global $wpdb;

    $table_name = $wpdb->prefix . 'momentive_thermometer_hubspot_logs';

    $result = $wpdb->delete(
        $table_name,
        array('id' => $id),
        array('%d')
    );

    return $result !== false;
}
