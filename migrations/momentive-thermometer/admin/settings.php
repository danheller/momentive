<?php
/**
 * HubSpot Settings Page
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Resolve the logo URL shown on the thermometer preview and in downloaded images.
 * Reads the admin setting, falling back to the site's custom logo, then to an
 * empty string (no logo). Filterable for code-level overrides.
 *
 * @return string
 */
function momentive_thermometer_logo_url(): string {
    $stored = get_option( 'momentive_thermometer_logo_url', '' );
    if ( $stored ) {
        return apply_filters( 'momentive_thermometer_logo_url', $stored );
    }

    // Fall back to the site's custom logo (Customizer / FSE site logo).
    $logo_id = get_theme_mod( 'custom_logo' );
    if ( $logo_id ) {
        $url = wp_get_attachment_image_url( $logo_id, 'full' );
        if ( $url ) {
            return apply_filters( 'momentive_thermometer_logo_url', $url );
        }
    }

    return apply_filters( 'momentive_thermometer_logo_url', '' );
}

/**
 * Add settings page to WordPress admin menu
 */
add_action('admin_menu', 'momentive_thermometer_settings_menu');

function momentive_thermometer_settings_menu() {
    add_submenu_page(
        'tools.php',
        __('Thermometer Settings', 'momentive-thermometer'),
        __('Thermometer', 'momentive-thermometer'),
        'manage_options',
        'momentive-thermometer-settings',
        'momentive_thermometer_settings_page'
    );

    add_submenu_page(
        'tools.php',
        __('Thermometer Submissions', 'momentive-thermometer'),
        __('Thermometer Submissions', 'momentive-thermometer'),
        'manage_options',
        'momentive-thermometer-submissions',
        'momentive_thermometer_submissions_page'
    );
}

/**
 * Enqueue admin assets for settings page
 */
add_action('admin_enqueue_scripts', 'momentive_thermometer_settings_assets');

function momentive_thermometer_settings_assets($hook) {
    if ($hook !== 'tools_page_momentive-thermometer-settings') {
        return;
    }

    wp_enqueue_style(
        'momentive-thermometer-settings-css',
        MOMENTIVE_THERMOMETER_URL . 'admin/css/settings.css',
        array(),
        MOMENTIVE_THERMOMETER_VERSION
    );

    wp_enqueue_script(
        'momentive-thermometer-settings-js',
        MOMENTIVE_THERMOMETER_URL . 'admin/js/settings.js',
        array('jquery'),
        MOMENTIVE_THERMOMETER_VERSION,
        true
    );

    wp_localize_script(
        'momentive-thermometer-settings-js',
        'momentiveThermometerSettings',
        array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('momentive_thermometer_settings_nonce'),
        )
    );
}

/**
 * AJAX handler to test HubSpot connection
 */
add_action('wp_ajax_momentive_thermometer_test_hubspot', 'momentive_thermometer_test_hubspot');

function momentive_thermometer_test_hubspot() {
    check_ajax_referer('momentive_thermometer_settings_nonce', 'security');

    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Unauthorized', 'momentive-thermometer')));
        return;
    }

    $token = isset($_POST['token']) ? sanitize_text_field(wp_unslash($_POST['token'])) : '';

    if (empty($token)) {
        wp_send_json_error(array('message' => __('Token is required', 'momentive-thermometer')));
        return;
    }

    // Test HubSpot API connection by fetching contacts (limit 1)
    $response = wp_remote_get(
        'https://api.hubapi.com/crm/v3/objects/contacts?limit=1',
        array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json',
            ),
            'timeout' => 15,
        )
    );

    if (is_wp_error($response)) {
        wp_send_json_error(array(
            'message' => __('Connection failed: ', 'momentive-thermometer') . $response->get_error_message(),
        ));
        return;
    }

    $status_code = wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);

    if ($status_code === 200) {
        wp_send_json_success(array(
            'message' => __('Connection successful! HubSpot API is working correctly.', 'momentive-thermometer'),
        ));
    } else {
        $error_data = json_decode($body, true);
        $error_message = isset($error_data['message']) ? $error_data['message'] : __('Unknown error', 'momentive-thermometer');

        wp_send_json_error(array(
            'message' => sprintf(
                __('Connection failed (Status %d): %s', 'momentive-thermometer'),
                $status_code,
                $error_message
            ),
        ));
    }
}

/**
 * AJAX handler to send contact to HubSpot
 */
add_action('wp_ajax_momentive_thermometer_send_to_hubspot', 'momentive_thermometer_send_to_hubspot');
add_action('wp_ajax_nopriv_momentive_thermometer_send_to_hubspot', 'momentive_thermometer_send_to_hubspot');

function momentive_thermometer_send_to_hubspot() {
    check_ajax_referer('momentive_thermometer_nonce', 'security');
    if ( ! momentive_thermometer_rate_limit( 'hubspot' ) ) {
        return;
    }

    // Get HubSpot token from settings
    $hubspot_token = get_option('momentive_thermometer_hubspot_token', '');

    if (empty($hubspot_token)) {
        wp_send_json_error(array('message' => __('HubSpot not configured', 'momentive-thermometer')));
        return;
    }

    // Sanitize and validate inputs
    $first_name = isset($_POST['firstName']) ? sanitize_text_field(wp_unslash($_POST['firstName'])) : '';
    $last_name = isset($_POST['lastName']) ? sanitize_text_field(wp_unslash($_POST['lastName'])) : '';
    $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    $organization = isset($_POST['organization']) ? sanitize_text_field(wp_unslash($_POST['organization'])) : '';
    $phone = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
    // HubSpot booleancheckbox expects "true" or "false" as strings
    $thermometer = (isset($_POST['thermometer']) && $_POST['thermometer'] === 'true') ? 'true' : 'false';

    // Fundraising fields (Goal Amount and Funds Raised)
    $fundraising_goal = isset($_POST['fundraising_goal']) ? floatval(wp_unslash($_POST['fundraising_goal'])) : null;
    $funds_raised = isset($_POST['funds_raised']) ? floatval(wp_unslash($_POST['funds_raised'])) : null;

    // UTM and tracking parameters
    $utm_source = isset($_POST['utm_source']) ? sanitize_text_field(wp_unslash($_POST['utm_source'])) : '';
    $utm_medium = isset($_POST['utm_medium']) ? sanitize_text_field(wp_unslash($_POST['utm_medium'])) : '';
    $utm_campaign = isset($_POST['utm_campaign']) ? sanitize_text_field(wp_unslash($_POST['utm_campaign'])) : '';
    $utm_term = isset($_POST['utm_term']) ? sanitize_text_field(wp_unslash($_POST['utm_term'])) : '';
    $utm_content = isset($_POST['utm_content']) ? sanitize_text_field(wp_unslash($_POST['utm_content'])) : '';
    $gclid = isset($_POST['gclid']) ? sanitize_text_field(wp_unslash($_POST['gclid'])) : '';
    $fbclid = isset($_POST['fbclid']) ? sanitize_text_field(wp_unslash($_POST['fbclid'])) : '';
    $msclkid = isset($_POST['msclkid']) ? sanitize_text_field(wp_unslash($_POST['msclkid'])) : '';
    $hs_google_click_id = isset($_POST['hs_google_click_id']) ? sanitize_text_field(wp_unslash($_POST['hs_google_click_id'])) : '';

    // Initialize log data
    $log_data = array(
        'email'          => $email,
        'first_name'     => $first_name,
        'last_name'      => $last_name,
        'organization'   => $organization,
        'phone'          => $phone,
        'demo_requested' => $thermometer, // 'true'|'false' — maps to the "I want a personalized demo" checkbox
        'thermometer'    => $thermometer,
        'fundraising_goal' => $fundraising_goal,
        'funds_raised' => $funds_raised,
        'utm_source' => $utm_source,
        'utm_medium' => $utm_medium,
        'utm_campaign' => $utm_campaign,
        'utm_term' => $utm_term,
        'utm_content' => $utm_content,
        'gclid' => $gclid,
        'hs_google_click_id' => $hs_google_click_id,
        'operation_type' => 'create',
    );

    // Validate required fields
    if (empty($first_name) || empty($last_name) || empty($email) || empty($organization)) {
        $log_data['error_message'] = __('Validation failed: All fields are required', 'momentive-thermometer');
        $log_data['response_status'] = 400;
        momentive_thermometer_log_hubspot_submission($log_data);

        wp_send_json_error(array('message' => __('All fields are required', 'momentive-thermometer')));
        return;
    }

    // Validate email
    if (!is_email($email)) {
        $log_data['error_message'] = __('Validation failed: Invalid email address', 'momentive-thermometer');
        $log_data['response_status'] = 400;
        momentive_thermometer_log_hubspot_submission($log_data);

        wp_send_json_error(array('message' => __('Invalid email address', 'momentive-thermometer')));
        return;
    }

    // Prepare contact data for HubSpot
    $contact_data = array(
        'properties' => array(
            'email' => $email,
            'firstname' => $first_name,
            'lastname' => $last_name,
            'company' => $organization,
            'gs_thermometer' => $thermometer,
        ),
    );

    // Add phone number if provided
    if (!empty($phone)) {
        $contact_data['properties']['phone'] = $phone;
    }

    // Add fundraising fields if provided
    if ($fundraising_goal !== null && $fundraising_goal > 0) {
        $contact_data['properties']['fundraising_goal'] = $fundraising_goal;
    }
    if ($funds_raised !== null && $funds_raised > 0) {
        $contact_data['properties']['funds_raised'] = $funds_raised;
    }

    // Add UTM parameters if provided
    if (!empty($utm_source)) {
        $contact_data['properties']['utm_source'] = $utm_source;
    }
    if (!empty($utm_medium)) {
        $contact_data['properties']['utm_medium'] = $utm_medium;
    }
    if (!empty($utm_campaign)) {
        $contact_data['properties']['utm_campaign'] = $utm_campaign;
    }
    if (!empty($utm_term)) {
        $contact_data['properties']['utm_term'] = $utm_term;
    }
    if (!empty($utm_content)) {
        $contact_data['properties']['utm_content'] = $utm_content;
    }

    // Add Google/Facebook/Bing tracking IDs if provided
    if (!empty($gclid)) {
        $contact_data['properties']['gclid'] = $gclid;
    }
    if (!empty($hs_google_click_id)) {
        $contact_data['properties']['hs_google_click_id'] = $hs_google_click_id;
    }
    if (!empty($fbclid)) {
        // Note: HubSpot might not have an fbclid field, but we include it if available
        $contact_data['properties']['fbclid'] = $fbclid;
    }
    if (!empty($msclkid)) {
        // Note: HubSpot might not have an msclkid field, but we include it if available
        $contact_data['properties']['msclkid'] = $msclkid;
    }

    // Store field data and request data for logging
    $log_data['field_data'] = $contact_data['properties'];
    $log_data['request_data'] = array(
        'endpoint' => 'https://api.hubapi.com/crm/v3/objects/contacts',
        'method' => 'POST',
        'body' => $contact_data,
    );

    // Send to HubSpot CRM API
    $response = wp_remote_post(
        'https://api.hubapi.com/crm/v3/objects/contacts',
        array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $hubspot_token,
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode($contact_data),
            'timeout' => 15,
        )
    );

    if (is_wp_error($response)) {
        $error_message = __('Failed to send to HubSpot: ', 'momentive-thermometer') . $response->get_error_message();
        $log_data['error_message'] = $error_message;
        $log_data['response_status'] = 0;
        momentive_thermometer_log_hubspot_submission($log_data);

        wp_send_json_error(array(
            'message' => $error_message,
        ));
        return;
    }

    $status_code = wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    $response_data = json_decode($body, true);

    $log_data['response_status'] = $status_code;
    $log_data['response_data'] = $response_data;

    // HubSpot returns 201 for successful creation or 200 for update
    if ($status_code === 201 || $status_code === 200) {
        // Extract contact ID from response
        if (isset($response_data['id'])) {
            $log_data['hubspot_contact_id'] = $response_data['id'];
        }

        momentive_thermometer_log_hubspot_submission($log_data);

        wp_send_json_success(array(
            'message' => __('Contact sent to HubSpot successfully', 'momentive-thermometer'),
            'contact_id' => isset($response_data['id']) ? $response_data['id'] : null,
        ));
    } else {
        // Handle 409 conflict (contact already exists)
        if ($status_code === 409) {
            // Extract the existing contact ID directly from the 409 response message
            // HubSpot returns: "Contact already exists. Existing ID: 78150176060"
            $existing_id = null;
            if (isset($response_data['message']) && preg_match('/Existing ID:\s*(\d+)/i', $response_data['message'], $matches)) {
                $existing_id = $matches[1];
            }

            $allow_update = get_option('momentive_thermometer_hubspot_update_existing', '0');

            if ($allow_update !== '1') {
                // Update disabled: log and return informational success
                if ($existing_id) {
                    $log_data['hubspot_contact_id'] = $existing_id;
                }
                $log_data['operation_type'] = 'skipped_existing';
                momentive_thermometer_log_hubspot_submission($log_data);

                wp_send_json_success(array(
                    'message' => __('Contact already exists in HubSpot (update disabled)', 'momentive-thermometer'),
                    'contact_id' => $existing_id,
                ));
                return;
            }

            // Update is enabled — use the ID from the 409 response, fall back to API lookup
            $contact_id = $existing_id;
            if (!$contact_id) {
                $contact_id = momentive_thermometer_get_hubspot_contact_by_email($email, $hubspot_token);
            }

            if ($contact_id) {
                $log_data['hubspot_contact_id'] = $contact_id;
                $log_data['operation_type'] = 'update';
                $log_data['request_data'] = array(
                    'endpoint' => 'https://api.hubapi.com/crm/v3/objects/contacts/' . $contact_id,
                    'method' => 'PATCH',
                    'body' => $contact_data,
                );

                $update_response = wp_remote_request(
                    'https://api.hubapi.com/crm/v3/objects/contacts/' . $contact_id,
                    array(
                        'method' => 'PATCH',
                        'headers' => array(
                            'Authorization' => 'Bearer ' . $hubspot_token,
                            'Content-Type' => 'application/json',
                        ),
                        'body' => wp_json_encode($contact_data),
                        'timeout' => 15,
                    )
                );

                if (!is_wp_error($update_response)) {
                    $update_status = wp_remote_retrieve_response_code($update_response);
                    $update_body = wp_remote_retrieve_body($update_response);
                    $update_data = json_decode($update_body, true);

                    $log_data['response_status'] = $update_status;
                    $log_data['response_data'] = $update_data;

                    if ($update_status === 200) {
                        momentive_thermometer_log_hubspot_submission($log_data);

                        wp_send_json_success(array(
                            'message' => __('Contact updated in HubSpot successfully', 'momentive-thermometer'),
                            'contact_id' => $contact_id,
                        ));
                        return;
                    }

                    // Update returned non-200
                    $update_error = isset($update_data['message']) ? $update_data['message'] : __('Unknown error during update', 'momentive-thermometer');
                    $log_data['error_message'] = sprintf(
                        __('HubSpot update failed (Status %d): %s', 'momentive-thermometer'),
                        $update_status,
                        $update_error
                    );
                    momentive_thermometer_log_hubspot_submission($log_data);

                    wp_send_json_error(array(
                        'message' => $log_data['error_message'],
                    ));
                    return;
                } else {
                    $log_data['error_message'] = $update_response->get_error_message();
                    momentive_thermometer_log_hubspot_submission($log_data);

                    wp_send_json_error(array(
                        'message' => __('Failed to update contact in HubSpot: ', 'momentive-thermometer') . $update_response->get_error_message(),
                    ));
                    return;
                }
            }

            // Could not resolve contact ID
            $log_data['error_message'] = __('Contact exists in HubSpot but ID could not be determined', 'momentive-thermometer');
            momentive_thermometer_log_hubspot_submission($log_data);

            wp_send_json_error(array(
                'message' => $log_data['error_message'],
            ));
        } else {
            $error_message = isset($response_data['message']) ? $response_data['message'] : __('Unknown error', 'momentive-thermometer');
            $log_data['error_message'] = sprintf(
                __('HubSpot API error (Status %d): %s', 'momentive-thermometer'),
                $status_code,
                $error_message
            );

            momentive_thermometer_log_hubspot_submission($log_data);

            wp_send_json_error(array(
                'message' => $log_data['error_message'],
            ));
        }
    }
}

/**
 * Helper function to get HubSpot contact by email
 */
function momentive_thermometer_get_hubspot_contact_by_email($email, $token) {
    $response = wp_remote_get(
        'https://api.hubapi.com/crm/v3/objects/contacts/' . rawurlencode($email) . '?idProperty=email',
        array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json',
            ),
            'timeout' => 15,
        )
    );

    if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
        $body = json_decode(wp_remote_retrieve_body($response), true);
        return isset($body['id']) ? $body['id'] : null;
    }

    return null;
}

/**
 * Render settings page
 */
function momentive_thermometer_settings_page() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Unauthorized', 'momentive-thermometer'));
    }

    // Handle form submission
    if (isset($_POST['submit']) &&
        isset($_POST['_wpnonce']) &&
        wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'momentive_thermometer_save_settings')) {

        $hubspot_token = isset($_POST['hubspot_token']) ?
                        sanitize_text_field(wp_unslash($_POST['hubspot_token'])) : '';

        $hubspot_update_existing = isset($_POST['hubspot_update_existing']) ? '1' : '0';

        $logo_url = isset($_POST['thermometer_logo_url']) ?
                    esc_url_raw(wp_unslash($_POST['thermometer_logo_url'])) : '';

        update_option('momentive_thermometer_hubspot_token', $hubspot_token);
        update_option('momentive_thermometer_hubspot_update_existing', $hubspot_update_existing);
        update_option('momentive_thermometer_logo_url', $logo_url);

        echo '<div class="notice notice-success is-dismissible"><p>' .
             esc_html__('Settings saved successfully!', 'momentive-thermometer') .
             '</p></div>';
    }

    $hubspot_token = get_option('momentive_thermometer_hubspot_token', '');
    $hubspot_update_existing = get_option('momentive_thermometer_hubspot_update_existing', '0');
    $logo_url_setting = get_option('momentive_thermometer_logo_url', '');
    ?>
    <div class="wrap momentive-thermometer-settings">
        <h1><?php echo esc_html__('Thermometer Settings', 'momentive-thermometer'); ?></h1>

        <div class="momentive-settings-card momentive-shortcode-card">
            <h2><?php echo esc_html__('🎯 Shortcode', 'momentive-thermometer'); ?></h2>
            <p class="description">
                <?php echo esc_html__('Use this shortcode to display the donation thermometer on any page or post:', 'momentive-thermometer'); ?>
            </p>
            <div class="momentive-shortcode-container">
                <code class="momentive-shortcode">[donation_thermometer]</code>
                <button type="button" class="button button-secondary momentive-copy-btn" data-shortcode="[donation_thermometer]">
                    <span class="dashicons dashicons-clipboard"></span>
                    <?php echo esc_html__('Copy', 'momentive-thermometer'); ?>
                </button>
            </div>
            <p class="description" style="margin-top: 10px;">
                <?php echo esc_html__('Simply paste this shortcode into any page, post, or widget area where you want the thermometer to appear.', 'momentive-thermometer'); ?>
            </p>
        </div>

        <div class="momentive-settings-card">
            <h2><?php echo esc_html__('HubSpot Integration', 'momentive-thermometer'); ?></h2>
            <p class="description">
                <?php echo esc_html__('Configure HubSpot integration to automatically send form submissions as contacts to your HubSpot CRM.', 'momentive-thermometer'); ?>
            </p>

            <form method="post" id="momentive-settings-form">
                <?php wp_nonce_field('momentive_thermometer_save_settings'); ?>

                <table class="form-table" role="presentation">
                    <tbody>
                        <tr>
                            <th scope="row">
                                <label for="hubspot_token">
                                    <?php echo esc_html__('HubSpot Private App Token', 'momentive-thermometer'); ?>
                                </label>
                            </th>
                            <td>
                                <input
                                    type="password"
                                    id="hubspot_token"
                                    name="hubspot_token"
                                    value="<?php echo esc_attr($hubspot_token); ?>"
                                    class="regular-text"
                                    autocomplete="off"
                                />
                                <p class="description">
                                    <?php
                                    echo wp_kses(
                                        __('Enter your HubSpot Private App access token. You can create one in HubSpot Settings > Integrations > Private Apps. Required scopes: <code>crm.objects.contacts.write</code> and <code>crm.objects.contacts.read</code>', 'momentive-thermometer'),
                                        array('code' => array())
                                    );
                                    ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="hubspot_update_existing">
                                    <?php echo esc_html__('Update Existing Contacts', 'momentive-thermometer'); ?>
                                </label>
                            </th>
                            <td>
                                <label>
                                    <input
                                        type="checkbox"
                                        id="hubspot_update_existing"
                                        name="hubspot_update_existing"
                                        value="1"
                                        <?php checked('1', $hubspot_update_existing); ?>
                                    />
                                    <?php echo esc_html__('Update contact data if the email already exists in HubSpot', 'momentive-thermometer'); ?>
                                </label>
                                <p class="description">
                                    <?php echo esc_html__('When enabled, if a contact with the same email already exists in HubSpot, their properties will be updated with the new form data. When disabled, the submission is recorded but no update is sent to HubSpot.', 'momentive-thermometer'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="thermometer_logo_url">
                                    <?php echo esc_html__('Logo URL', 'momentive-thermometer'); ?>
                                </label>
                            </th>
                            <td>
                                <input
                                    type="url"
                                    id="thermometer_logo_url"
                                    name="thermometer_logo_url"
                                    value="<?php echo esc_attr($logo_url_setting); ?>"
                                    class="regular-text"
                                    placeholder="https://"
                                />
                                <p class="description">
                                    <?php echo esc_html__('Override the logo shown at the bottom of the thermometer image. Leave blank to use the site\'s logo set in Appearance → Customize.', 'momentive-thermometer'); ?>
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="momentive-settings-actions">
                    <button type="submit" name="submit" class="button button-primary">
                        <?php echo esc_html__('Save Settings', 'momentive-thermometer'); ?>
                    </button>

                    <button type="button" id="test-connection-btn" class="button button-secondary">
                        <span class="dashicons dashicons-yes-alt"></span>
                        <?php echo esc_html__('Test Connection', 'momentive-thermometer'); ?>
                    </button>

                    <span id="connection-status" class="momentive-connection-status"></span>
                </div>
            </form>
        </div>

        <div class="momentive-settings-card">
            <h2><?php echo esc_html__('How to Create a HubSpot Private App', 'momentive-thermometer'); ?></h2>
            <ol>
                <li><?php echo esc_html__('Log in to your HubSpot account', 'momentive-thermometer'); ?></li>
                <li><?php echo esc_html__('Go to Settings (gear icon) > Integrations > Private Apps', 'momentive-thermometer'); ?></li>
                <li><?php echo esc_html__('Click "Create a private app"', 'momentive-thermometer'); ?></li>
                <li><?php echo esc_html__('Give your app a name (e.g., "Momentive Thermometer")', 'momentive-thermometer'); ?></li>
                <li><?php echo esc_html__('Go to the "Scopes" tab and enable:', 'momentive-thermometer'); ?>
                    <ul>
                        <li><code>crm.objects.contacts.write</code></li>
                        <li><code>crm.objects.contacts.read</code></li>
                    </ul>
                </li>
                <li><?php echo esc_html__('Click "Create app"', 'momentive-thermometer'); ?></li>
                <li><?php echo esc_html__('Copy the generated access token and paste it above', 'momentive-thermometer'); ?></li>
            </ol>
        </div>
    </div>
    <?php
}
