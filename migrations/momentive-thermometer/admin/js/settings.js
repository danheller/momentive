jQuery(document).ready(function($) {
    'use strict';

    const $testButton = $('#test-connection-btn');
    const $connectionStatus = $('#connection-status');
    const $tokenInput = $('#hubspot_token');

    /**
     * Test HubSpot connection
     */
    $testButton.on('click', function(e) {
        e.preventDefault();

        const token = $tokenInput.val().trim();

        if (!token) {
            showStatus('error', 'Please enter a HubSpot token first');
            return;
        }

        // Show loading state
        $testButton.addClass('testing');
        $testButton.find('.dashicons').removeClass('dashicons-yes-alt').addClass('dashicons-update');
        showStatus('', '');

        // Make AJAX request
        $.ajax({
            url: momentiveThermometerSettings.ajaxUrl,
            type: 'POST',
            data: {
                action: 'momentive_thermometer_test_hubspot',
                security: momentiveThermometerSettings.nonce,
                token: token
            },
            success: function(response) {
                if (response.success) {
                    showStatus('success', response.data.message);
                } else {
                    showStatus('error', response.data.message);
                }
            },
            error: function(xhr, status, error) {
                showStatus('error', 'Connection failed: ' + error);
            },
            complete: function() {
                // Reset button state
                $testButton.removeClass('testing');
                $testButton.find('.dashicons').removeClass('dashicons-update').addClass('dashicons-yes-alt');
            }
        });
    });

    /**
     * Show connection status
     */
    function showStatus(type, message) {
        $connectionStatus.removeClass('success error hidden');

        if (type && message) {
            $connectionStatus.addClass(type).text(message).removeClass('hidden');

            // Auto-hide after 5 seconds
            setTimeout(function() {
                $connectionStatus.addClass('hidden');
            }, 5000);
        } else {
            $connectionStatus.addClass('hidden');
        }
    }

    /**
     * Copy shortcode to clipboard
     */
    $('.momentive-copy-btn').on('click', function(e) {
        e.preventDefault();

        const $btn = $(this);
        const shortcode = $btn.data('shortcode');
        const originalText = $btn.html();

        // Copy to clipboard
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(shortcode).then(function() {
                // Show success state
                $btn.addClass('copied');
                $btn.html('<span class="dashicons dashicons-yes"></span> Copied!');

                // Reset after 2 seconds
                setTimeout(function() {
                    $btn.removeClass('copied');
                    $btn.html(originalText);
                }, 2000);
            }).catch(function(err) {
                console.error('Failed to copy:', err);
                alert('Failed to copy shortcode. Please copy it manually.');
            });
        } else {
            // Fallback for older browsers
            const $temp = $('<textarea>');
            $('body').append($temp);
            $temp.val(shortcode).select();

            try {
                document.execCommand('copy');

                // Show success state
                $btn.addClass('copied');
                $btn.html('<span class="dashicons dashicons-yes"></span> Copied!');

                // Reset after 2 seconds
                setTimeout(function() {
                    $btn.removeClass('copied');
                    $btn.html(originalText);
                }, 2000);
            } catch (err) {
                console.error('Failed to copy:', err);
                alert('Failed to copy shortcode. Please copy it manually.');
            }

            $temp.remove();
        }
    });
});
