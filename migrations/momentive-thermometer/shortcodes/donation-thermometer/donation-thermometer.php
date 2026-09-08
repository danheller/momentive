<?php
/**
 * Donation Thermometer Shortcode
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register shortcode
 */
add_shortcode('donation_thermometer', 'momentive_donation_thermometer_shortcode');

/**
 * Enqueue assets for the shortcode — only on pages that actually use it.
 */
add_action('wp_enqueue_scripts', 'momentive_donation_thermometer_enqueue_assets');

function momentive_donation_thermometer_enqueue_assets() {
    if ( is_admin() ) {
        return;
    }

    // Only load on pages/posts that contain the shortcode.
    global $post;
    if ( ! is_a( $post, 'WP_Post' ) || ! has_shortcode( $post->post_content, 'donation_thermometer' ) ) {
        return;
    }

    wp_enqueue_style(
        'intl-tel-input-css',
        'https://cdn.jsdelivr.net/npm/intl-tel-input@24.8.2/build/css/intlTelInput.css',
        array(),
        '24.8.2'
    );

    wp_enqueue_style(
        'donation-thermometer-css',
        MOMENTIVE_THERMOMETER_URL . 'shortcodes/donation-thermometer/donation-thermometer.css',
        array('intl-tel-input-css'),
        MOMENTIVE_THERMOMETER_VERSION
    );

    // UMD build exposes window.modernScreenshot — the ESM dist/index.js does not.
    wp_enqueue_script(
        'modern-screenshot',
        'https://cdn.jsdelivr.net/npm/modern-screenshot@4.4.39/dist/index.umd.js',
        array(),
        '4.4.39',
        true
    );

    wp_enqueue_script(
        'intl-tel-input-js',
        'https://cdn.jsdelivr.net/npm/intl-tel-input@24.8.2/build/js/intlTelInput.min.js',
        array(),
        '24.8.2',
        true
    );

    wp_enqueue_script(
        'donation-thermometer-js',
        MOMENTIVE_THERMOMETER_URL . 'shortcodes/donation-thermometer/donation-thermometer.js',
        array('jquery', 'modern-screenshot', 'intl-tel-input-js'),
        MOMENTIVE_THERMOMETER_VERSION,
        true
    );

    wp_localize_script(
        'donation-thermometer-js',
        'momentiveThermometer',
        array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('momentive_thermometer_nonce'),
        )
    );
}

/**
 * Shortcode callback function
 */
function momentive_donation_thermometer_shortcode($atts) {
    $atts = shortcode_atts(
        array(
            'default_title' => 'Fundraising Goal',
            'default_goal' => '10000',
            'default_raised' => '1',
            'default_title_color' => '#222222',
            'default_border_color' => '#F1A189',
            'default_fill_color' => '#CB4D26',
        ),
        $atts,
        'donation_thermometer'
    );

    ob_start();
    ?>
    <div class="thermometer-widget">
        <div class="thermometer-container">
            <div class="thermometer-form-section">
                <h2><?php echo esc_html__('Add your details:', 'momentive-thermometer'); ?></h2>

                <!-- Hidden field for thermometer tracking -->
                <input type="hidden" id="thermometerTracking" value="true">

                <!-- First Form Row -->
                <div class="thermometer-form-row">
                    <div class="thermometer-form-group text-input">
                        <label for="thermometerTitle"><?php echo esc_html__('Title', 'momentive-thermometer'); ?></label>
                        <input type="text" id="thermometerTitle" value="<?php echo esc_attr($atts['default_title']); ?>">
                    </div>

                    <div class="thermometer-form-group color-input">
                        <label for="thermometerTitleColor"><?php echo esc_html__('Title Color', 'momentive-thermometer'); ?></label>
                        <div class="thermometer-color-input-group">
                            <input type="color" id="thermometerTitleColor" value="<?php echo esc_attr($atts['default_title_color']); ?>">
                            <div class="thermometer-color-label" id="titleColorLabel"><?php echo esc_html(strtoupper($atts['default_title_color'])); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Second Form Row -->
                <div class="thermometer-form-row">
                    <div class="thermometer-form-group text-input">
                        <label for="thermometerGoalAmount"><?php echo esc_html__('Goal Amount', 'momentive-thermometer'); ?></label>
                        <input type="number" id="thermometerGoalAmount" value="<?php echo esc_attr($atts['default_goal']); ?>" min="1" max="999999999999">
                    </div>

                    <div class="thermometer-form-group color-input">
                        <label for="thermometerBorderColor"><?php echo esc_html__('Border Color', 'momentive-thermometer'); ?></label>
                        <div class="thermometer-color-input-group">
                            <input type="color" id="thermometerBorderColor" value="<?php echo esc_attr($atts['default_border_color']); ?>">
                            <div class="thermometer-color-label" id="borderColorLabel"><?php echo esc_html(strtoupper($atts['default_border_color'])); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Third Form Row -->
                <div class="thermometer-form-row">
                    <div class="thermometer-form-group text-input">
                        <label for="thermometerAmountRaised"><?php echo esc_html__('Amount Raised', 'momentive-thermometer'); ?></label>
                        <input type="number" id="thermometerAmountRaised" value="<?php echo esc_attr($atts['default_raised']); ?>" min="1">
                    </div>

                    <div class="thermometer-form-group color-input">
                        <label for="thermometerFillColor"><?php echo esc_html__('Fill Color', 'momentive-thermometer'); ?></label>
                        <div class="thermometer-color-input-group">
                            <input type="color" id="thermometerFillColor" value="<?php echo esc_attr($atts['default_fill_color']); ?>">
                            <div class="thermometer-color-label" id="fillColorLabel"><?php echo esc_html(strtoupper($atts['default_fill_color'])); ?></div>
                        </div>
                    </div>
                </div>

                <button class="thermometer-button" id="downloadJPEGBtn">
                    <?php echo esc_html__('Download JPEG Image', 'momentive-thermometer'); ?>
                </button>

                <div class="thermometer-download-section">
                    <h2><?php echo esc_html__('Download the unbranded version:', 'momentive-thermometer'); ?></h2>
                    <p class="form-description"><?php echo esc_html__('Sign up for our industry-leading fundraising newsletter to download your thermometer as an unbranded, transparent PNG file you can use in your fundraising events and campaigns.', 'momentive-thermometer'); ?></p>

                    <!-- First Name & Last Name Row (50% each) -->
                    <div class="thermometer-form-row">
                        <div class="thermometer-form-group half-width">
                            <label for="thermometerFirstName"><?php echo esc_html__('First Name', 'momentive-thermometer'); ?><span class="thermometer-required">*</span></label>
                            <input type="text" id="thermometerFirstName">
                        </div>

                        <div class="thermometer-form-group half-width">
                            <label for="thermometerLastName"><?php echo esc_html__('Last Name', 'momentive-thermometer'); ?><span class="thermometer-required">*</span></label>
                            <input type="text" id="thermometerLastName">
                        </div>
                    </div>

                    <!-- Email & Organization Row (50% each) -->
                    <div class="thermometer-form-row">
                        <div class="thermometer-form-group half-width">
                            <label for="thermometerEmail"><?php echo esc_html__('Email Address', 'momentive-thermometer'); ?><span class="thermometer-required">*</span></label>
                            <input type="email" id="thermometerEmail">
                        </div>

                        <div class="thermometer-form-group half-width">
                            <label for="thermometerOrganization"><?php echo esc_html__('Organization Name', 'momentive-thermometer'); ?><span class="thermometer-required">*</span></label>
                            <input type="text" id="thermometerOrganization">
                        </div>
                    </div>

                    <!-- Personalized Demo Checkbox -->
                    <div class="thermometer-checkbox-group">
                        <input type="checkbox" id="thermometerPersonalizedDemo">
                        <label for="thermometerPersonalizedDemo" class="thermometer-checkbox-label">
                            <?php echo esc_html__('I want a personalized demo', 'momentive-thermometer'); ?>
                        </label>
                    </div>

                    <!-- Phone Number Field (Hidden by default) -->
                    <div class="thermometer-form-group full-width" id="thermometerPhoneGroup" style="display: none; margin-bottom: 12px;">
                        <label for="thermometerPhone"><?php echo esc_html__('Phone Number', 'momentive-thermometer'); ?><span class="thermometer-required">*</span></label>
                        <input type="tel" id="thermometerPhone">
                    </div>

                    <button class="thermometer-button secondary" id="downloadPNGBtn">
                        <?php echo esc_html__('Download Transparent PNG', 'momentive-thermometer'); ?>
                    </button>
                </div>
            </div>

            <div id="printThermometerContainer" class="thermometer-preview-section">
                <div class="thermometer-title" id="titleText"><?php echo esc_html($atts['default_title']); ?></div>
                <div class="thermometer-goal" id="goalText">$<?php echo esc_html(number_format($atts['default_goal'])); ?></div>
                <div class="thermometer-svg-container" id="thermometerContainer">
                    <div class="thermometer-visual">
                        <div class="thermometer-border" id="borderSVG"></div>
                        <div class="thermometer-fill">
                            <div class="thermometer-fill-clip" id="fillClip"></div>
                        </div>
                        <div class="thermometer-lines" id="linesSVG"></div>
                        <div class="thermometer-arrow-wrap" id="arrowWrap">
                            <div class="thermometer-arrow-content">
                                <div class="thermometer-arrow" id="arrowSVG"></div>
                                <div class="thermometer-label" id="labelGroup">
                                    <div class="thermometer-label-raised"><?php echo esc_html__('Raised', 'momentive-thermometer'); ?></div>
                                    <div class="thermometer-label-amount" id="amountText">$<?php echo esc_html(number_format($atts['default_raised'])); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <img class="thermometer-logo" src="<?php echo esc_url( momentive_thermometer_logo_url() ); ?>" alt="<?php echo esc_attr__('Logo', 'momentive-thermometer'); ?>" id="logoImg" crossorigin="anonymous">
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
