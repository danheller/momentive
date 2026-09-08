<?php
/**
 * Plugin Name: Momentive Thermometer
 * Plugin URI: https://example.com/plugins/momentive-thermometer
 * Description: A customizable donation thermometer widget with form submissions tracking and UTM parameter capture
 * Version: 2.01
 * Author: 500 Designs
 * Author URI: https://500designs.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: momentive-thermometer
 */

if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('MOMENTIVE_THERMOMETER_VERSION', '2.01');
define('MOMENTIVE_THERMOMETER_DIR', plugin_dir_path(__FILE__));
define('MOMENTIVE_THERMOMETER_URL', plugin_dir_url(__FILE__));

// Include database functions
require_once MOMENTIVE_THERMOMETER_DIR . 'includes/database.php';

// Include shortcode
require_once MOMENTIVE_THERMOMETER_DIR . 'shortcodes/donation-thermometer/donation-thermometer.php';

// Include admin pages
require_once MOMENTIVE_THERMOMETER_DIR . 'admin/settings.php';
require_once MOMENTIVE_THERMOMETER_DIR . 'admin/submissions-list.php';
require_once MOMENTIVE_THERMOMETER_DIR . 'admin/hubspot-logs.php';

// Activation hook
register_activation_hook(__FILE__, 'momentive_thermometer_activate');

/**
 * Enforce a per-IP rate limit using a WordPress transient.
 * Returns true when the request should be allowed, false when the limit is exceeded.
 * Sends a JSON error response and exits on its own when returning false, so callers
 * can do: if ( ! momentive_thermometer_rate_limit() ) return;
 *
 * @param string $action  Short identifier for the action (used as part of the transient key).
 * @param int    $limit   Maximum allowed requests within the window (default 5).
 * @param int    $window  Window length in seconds (default 3600 — one hour).
 * @return bool
 */
function momentive_thermometer_rate_limit( string $action = 'default', int $limit = 5, int $window = 3600 ): bool {
    // Derive a stable, non-spoofable IP key. We intentionally do not trust
    // X-Forwarded-For / X-Real-IP here — those headers can be spoofed by the
    // client and would let an attacker trivially rotate their apparent IP.
    $ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
    $key = 'mth_rl_' . $action . '_' . md5( $ip );

    $count = (int) get_transient( $key );

    if ( $count >= $limit ) {
        wp_send_json_error(
            array( 'message' => __( 'Too many requests. Please try again later.', 'momentive-thermometer' ) ),
            429
        );
        return false;
    }

    if ( $count === 0 ) {
        set_transient( $key, 1, $window );
    } else {
        // Preserve the remaining TTL rather than resetting the window on every hit.
        $ttl = (int) ( get_option( '_transient_timeout_' . $key ) - time() );
        set_transient( $key, $count + 1, max( 1, $ttl ) );
    }

    return true;
}

function momentive_thermometer_activate() {
    momentive_thermometer_create_tables();
}

/**
 * Log an anonymous JPEG download (no contact info — just thermometer settings + UTM).
 * Fire-and-forget: the JS doesn't wait on a success response.
 */
function momentive_thermometer_log_jpeg_handler() {
    check_ajax_referer( 'momentive_thermometer_nonce', 'security' );
    if ( ! momentive_thermometer_rate_limit( 'jpeg' ) ) {
        return;
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'momentive_thermometer_submissions';

    $thermometer_data = wp_json_encode( array(
        'title'        => isset( $_POST['thermometerTitle'] ) ? sanitize_text_field( wp_unslash( $_POST['thermometerTitle'] ) ) : '',
        'goalAmount'   => isset( $_POST['goalAmount'] )       ? floatval( wp_unslash( $_POST['goalAmount'] ) )                  : 0,
        'amountRaised' => isset( $_POST['amountRaised'] )     ? floatval( wp_unslash( $_POST['amountRaised'] ) )                : 0,
        'titleColor'   => isset( $_POST['titleColor'] )       ? sanitize_hex_color( wp_unslash( $_POST['titleColor'] ) )        : '',
        'borderColor'  => isset( $_POST['borderColor'] )      ? sanitize_hex_color( wp_unslash( $_POST['borderColor'] ) )       : '',
        'fillColor'    => isset( $_POST['fillColor'] )        ? sanitize_hex_color( wp_unslash( $_POST['fillColor'] ) )         : '',
    ) );

    $wpdb->insert(
        $table_name,
        array(
            'first_name'       => '',
            'last_name'        => '',
            'email'            => '',
            'organization'     => '',
            'form_type'        => 'JPEG',
            'thermometer_data' => $thermometer_data,
            'utm_source'       => isset( $_POST['utm_source'] )   ? sanitize_text_field( wp_unslash( $_POST['utm_source'] ) )   : '',
            'utm_medium'       => isset( $_POST['utm_medium'] )   ? sanitize_text_field( wp_unslash( $_POST['utm_medium'] ) )   : '',
            'utm_campaign'     => isset( $_POST['utm_campaign'] ) ? sanitize_text_field( wp_unslash( $_POST['utm_campaign'] ) ) : '',
            'utm_term'         => isset( $_POST['utm_term'] )     ? sanitize_text_field( wp_unslash( $_POST['utm_term'] ) )     : '',
            'utm_content'      => isset( $_POST['utm_content'] )  ? sanitize_text_field( wp_unslash( $_POST['utm_content'] ) )  : '',
            'submitted_at'     => current_time( 'mysql' ),
        ),
        array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
    );

    // Always succeed — the JS doesn't act on this response.
    wp_send_json_success();
}

// AJAX handler for form submission (PNG download — requires contact fields)
add_action('wp_ajax_momentive_thermometer_submit', 'momentive_thermometer_ajax_handler');
add_action('wp_ajax_nopriv_momentive_thermometer_submit', 'momentive_thermometer_ajax_handler');

// AJAX handler for anonymous JPEG download logging (no contact fields required)
add_action('wp_ajax_momentive_thermometer_log_jpeg', 'momentive_thermometer_log_jpeg_handler');
add_action('wp_ajax_nopriv_momentive_thermometer_log_jpeg', 'momentive_thermometer_log_jpeg_handler');

function momentive_thermometer_ajax_handler() {
    check_ajax_referer('momentive_thermometer_nonce', 'security');
    if ( ! momentive_thermometer_rate_limit( 'png' ) ) {
        return;
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'momentive_thermometer_submissions';

    // Sanitize and validate inputs
    $first_name = isset($_POST['firstName']) ? sanitize_text_field(wp_unslash($_POST['firstName'])) : '';
    $last_name = isset($_POST['lastName']) ? sanitize_text_field(wp_unslash($_POST['lastName'])) : '';
    $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    $organization = isset($_POST['organization']) ? sanitize_text_field(wp_unslash($_POST['organization'])) : '';
    $form_type = isset($_POST['formType']) ? sanitize_text_field(wp_unslash($_POST['formType'])) : '';

    // Thermometer data
    $thermometer_title = isset($_POST['thermometerTitle']) ? sanitize_text_field(wp_unslash($_POST['thermometerTitle'])) : '';
    $goal_amount = isset($_POST['goalAmount']) ? floatval(wp_unslash($_POST['goalAmount'])) : 0;
    $amount_raised = isset($_POST['amountRaised']) ? floatval(wp_unslash($_POST['amountRaised'])) : 0;
    $title_color = isset($_POST['titleColor']) ? sanitize_hex_color(wp_unslash($_POST['titleColor'])) : '';
    $border_color = isset($_POST['borderColor']) ? sanitize_hex_color(wp_unslash($_POST['borderColor'])) : '';
    $fill_color = isset($_POST['fillColor']) ? sanitize_hex_color(wp_unslash($_POST['fillColor'])) : '';

    // UTM parameters
    $utm_source = isset($_POST['utm_source']) ? sanitize_text_field(wp_unslash($_POST['utm_source'])) : '';
    $utm_medium = isset($_POST['utm_medium']) ? sanitize_text_field(wp_unslash($_POST['utm_medium'])) : '';
    $utm_campaign = isset($_POST['utm_campaign']) ? sanitize_text_field(wp_unslash($_POST['utm_campaign'])) : '';
    $utm_term = isset($_POST['utm_term']) ? sanitize_text_field(wp_unslash($_POST['utm_term'])) : '';
    $utm_content = isset($_POST['utm_content']) ? sanitize_text_field(wp_unslash($_POST['utm_content'])) : '';

    // Validate required fields
    if (empty($first_name) || empty($last_name) || empty($email) || empty($organization)) {
        wp_send_json_error(array('message' => __('All fields are required', 'momentive-thermometer')));
        return;
    }

    // Validate email
    if (!is_email($email)) {
        wp_send_json_error(array('message' => __('Invalid email address', 'momentive-thermometer')));
        return;
    }

    // Prepare thermometer data as JSON
    $thermometer_data = wp_json_encode(array(
        'title' => $thermometer_title,
        'goalAmount' => $goal_amount,
        'amountRaised' => $amount_raised,
        'titleColor' => $title_color,
        'borderColor' => $border_color,
        'fillColor' => $fill_color,
    ));

    // Insert into database
    $result = $wpdb->insert(
        $table_name,
        array(
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'organization' => $organization,
            'form_type' => $form_type,
            'thermometer_data' => $thermometer_data,
            'utm_source' => $utm_source,
            'utm_medium' => $utm_medium,
            'utm_campaign' => $utm_campaign,
            'utm_term' => $utm_term,
            'utm_content' => $utm_content,
            'submitted_at' => current_time('mysql'),
        ),
        array(
            '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s',
        )
    );

    if ($result === false) {
        wp_send_json_error(array('message' => __('Error saving submission', 'momentive-thermometer')));
        return;
    }

    wp_send_json_success(array('message' => __('Submission saved successfully', 'momentive-thermometer')));
}
