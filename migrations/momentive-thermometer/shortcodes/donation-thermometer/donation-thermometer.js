(function($) {
    'use strict';

    /**
     * Get UTM parameters and Google tracking parameters from URL or cookies
     */
    function getUTMParameters() {
        const utmParams = {
            utm_source: '',
            utm_medium: '',
            utm_campaign: '',
            utm_term: '',
            utm_content: '',
            gclid: '',  // Google Click ID
            fbclid: '', // Facebook Click ID
            msclkid: '', // Microsoft/Bing Click ID
            hs_google_click_id: '' // HubSpot Google Click ID
        };

        // First, try to get from URL parameters
        const urlParams = new URLSearchParams(window.location.search);
        Object.keys(utmParams).forEach(function(key) {
            const value = urlParams.get(key);
            if (value) {
                utmParams[key] = value;
            }
        });

        // Then, try to get from cookies (if not found in URL)
        Object.keys(utmParams).forEach(function(key) {
            if (!utmParams[key]) {
                const cookieValue = getCookie(key);
                if (cookieValue) {
                    utmParams[key] = cookieValue;
                }
            }
        });

        // If gclid is present, also set hs_google_click_id
        if (utmParams.gclid) {
            utmParams.hs_google_click_id = utmParams.gclid;
        }

        return utmParams;
    }

    /**
     * Get cookie value by name
     */
    function getCookie(name) {
        const value = '; ' + document.cookie;
        const parts = value.split('; ' + name + '=');
        if (parts.length === 2) {
            return parts.pop().split(';').shift();
        }
        return '';
    }

    /**
     * Numeric field validation
     */
    function validateMinValue(input, minValue) {
        minValue = minValue || 1;
        const value = parseFloat(input.value);

        if (isNaN(value) || value < minValue) {
            input.value = minValue;
            return minValue;
        }

        return value;
    }

    /**
     * Initialize validations
     */
    function initValidations() {
        const goalInput = document.getElementById('thermometerGoalAmount');
        const raisedInput = document.getElementById('thermometerAmountRaised');

        if (!goalInput || !raisedInput) {
            return;
        }

        goalInput.addEventListener('blur', function() {
            validateMinValue(this, 1);
            this.dispatchEvent(new Event('input', { bubbles: true }));
        });

        goalInput.addEventListener('input', function() {
            const value = parseFloat(this.value);
            if (!isNaN(value) && value < 1) {
                this.value = 1;
            }
        });

        raisedInput.addEventListener('blur', function() {
            validateMinValue(this, 1);
            this.dispatchEvent(new Event('input', { bubbles: true }));
        });

        raisedInput.addEventListener('input', function() {
            const value = parseFloat(this.value);
            if (!isNaN(value) && value < 1) {
                this.value = 1;
            }
        });

        [goalInput, raisedInput].forEach(function(input) {
            input.addEventListener('keydown', function(e) {
                // Allow: Delete, Backspace, Tab, Escape, Enter, navigation keys, Ctrl+A/C/V/X
                var allowedKeys = ['Delete', 'Backspace', 'Tab', 'Escape', 'Enter',
                                   'Home', 'End', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'];
                if (allowedKeys.indexOf(e.key) !== -1 ||
                    ((e.key === 'a' || e.key === 'c' || e.key === 'v' || e.key === 'x') && e.ctrlKey)) {
                    return;
                }
                if (e.key === '-' || e.key === 'Subtract') {
                    e.preventDefault();
                }
            });
        });
    }

    /**
     * Update thermometer visual
     */
    function updateThermometer() {
        const titleInput = document.getElementById('thermometerTitle');
        const goalInput = document.getElementById('thermometerGoalAmount');
        const raisedInput = document.getElementById('thermometerAmountRaised');
        const titleColorInput = document.getElementById('thermometerTitleColor');
        const borderColorInput = document.getElementById('thermometerBorderColor');
        const fillColorInput = document.getElementById('thermometerFillColor');

        const titleText = document.getElementById('titleText');
        const goalText = document.getElementById('goalText');
        const amountText = document.getElementById('amountText');
        const labelGroup = document.getElementById('labelGroup');
        const arrowWrap = document.getElementById('arrowWrap');
        const fillClip = document.getElementById('fillClip');

        if (!titleInput || !goalInput || !raisedInput) {
            return;
        }

        const title = titleInput.value;
        const goal = parseFloat(goalInput.value) || 0;
        const raised = parseFloat(raisedInput.value) || 0;
        const titleColor = titleColorInput.value;
        const borderColor = borderColorInput.value;
        const fillColor = fillColorInput.value;

        titleText.textContent = title;
        titleText.style.color = titleColor;
        goalText.textContent = '$' + goal.toLocaleString();
        goalText.style.color = fillColor;
        amountText.textContent = '$' + raised.toLocaleString();

        const percentage = goal > 0 ? Math.min((raised / goal) * 100, 100) : 0;

        const borderPath = document.getElementById('borderPath');
        if (borderPath) borderPath.setAttribute('fill', borderColor);

        const fillPath = document.getElementById('fillPath');
        if (fillPath) fillPath.setAttribute('fill', fillColor);

        const linesGroup = document.getElementById('linesGroup');
        if (linesGroup) {
            const paths = linesGroup.querySelectorAll('path');
            paths.forEach(function(p) {
                p.setAttribute('fill', fillColor);
            });
        }

        const arrowPath = document.getElementById('arrowPath');
        if (arrowPath) arrowPath.setAttribute('fill', fillColor);

        // Update SVG clipPath
        const TOTAL_HEIGHT = 475;
        const TUBE_HEIGHT = 361;
        const BULB_HEIGHT = 114;
        const tubeFilledHeight = (TUBE_HEIGHT * percentage) / 100;
        const totalVisibleHeight = BULB_HEIGHT + tubeFilledHeight;
        const clipY = TOTAL_HEIGHT - totalVisibleHeight;
        const clipHeight = totalVisibleHeight;

        const clipPathRect = fillClip.querySelector('#thermometerClipPath rect');
        if (clipPathRect) {
            clipPathRect.setAttribute('y', clipY);
            clipPathRect.setAttribute('height', clipHeight);
        }

        fillClip.style.clipPath = 'inset(' + clipY + 'px 0 0 0)';

        // Update arrow position
        const FIRST_LINE_Y = 0;
        const LAST_LINE_Y = 295.351;
        const LINES_RANGE = LAST_LINE_Y - FIRST_LINE_Y;
        const ARROW_HALF_HEIGHT = 12;

        let arrowTranslateY;

        if (percentage === 0) {
            arrowTranslateY = 312.351;
        } else {
            const positionYInLines = LAST_LINE_Y - ((LINES_RANGE * percentage) / 100);
            arrowTranslateY = positionYInLines - ARROW_HALF_HEIGHT;
        }

        arrowWrap.style.transform = 'translateY(' + arrowTranslateY + 'px)';

        labelGroup.style.display = raised > 0 ? 'flex' : 'none';
    }

    /**
     * Initialize thermometer
     */
    function initThermometer() {
        initValidations();

        const titleInput = document.getElementById('thermometerTitle');
        const goalInput = document.getElementById('thermometerGoalAmount');
        const raisedInput = document.getElementById('thermometerAmountRaised');
        const titleColorInput = document.getElementById('thermometerTitleColor');
        const borderColorInput = document.getElementById('thermometerBorderColor');
        const fillColorInput = document.getElementById('thermometerFillColor');

        const borderSVG = document.getElementById('borderSVG');
        const fillClip = document.getElementById('fillClip');
        const linesSVG = document.getElementById('linesSVG');
        const arrowSVG = document.getElementById('arrowSVG');

        // Initialize SVG elements
        if (borderSVG) {
            borderSVG.innerHTML = '<svg width="160" height="519" viewBox="0 0 160 519" fill="none" xmlns="http://www.w3.org/2000/svg"><path id="borderPath" opacity="0.4" d="M80.0017 518.255C35.8909 518.255 0 482.367 0 438.253C0 409.675 15.241 383.667 39.1694 369.455V40.8323C39.1694 18.3163 57.4857 0 80.0017 0C102.518 0 120.834 18.3163 120.834 40.8323V369.459C144.762 383.67 160.003 409.678 160.003 438.257C160.003 482.367 124.116 518.258 80.0017 518.258V518.255Z" fill="#F1A189"/><path d="M99.2314 383.108V40.8329C99.2314 30.2116 90.6219 21.5988 79.9973 21.5988C69.3726 21.5988 60.7631 30.2082 60.7631 40.8329V383.108C37.9592 391.061 21.5938 412.74 21.5938 438.254C21.5938 470.507 47.7405 496.657 79.9973 496.657C112.254 496.657 138.401 470.51 138.401 438.254C138.401 412.74 122.035 391.061 99.2314 383.108Z" fill="white"/></svg>';
        }

        if (fillClip) {
            fillClip.innerHTML = '<svg width="117" height="475" viewBox="0 0 117 475" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none"><defs><clipPath id="thermometerClipPath"><rect x="0" y="0" width="117" height="475" /></clipPath></defs><g clip-path="url(#thermometerClipPath)"><path id="fillPath" d="M77.6376 361.34V19.2341C77.6376 8.61286 69.0282 0 58.4035 0C47.7788 0 39.1694 8.60947 39.1694 19.2341V361.34C16.3654 369.293 0 390.972 0 416.486C0 448.739 26.1468 474.889 58.4035 474.889C90.6602 474.889 116.807 448.742 116.807 416.486C116.807 390.972 100.442 369.293 77.6376 361.34Z" fill="#CB4D26"/></g></svg>';
        }

        if (linesSVG) {
            linesSVG.innerHTML = '<svg width="25" height="298" viewBox="0 0 25 298" fill="none" xmlns="http://www.w3.org/2000/svg"><g id="linesGroup"><path d="M24.9038 295.351H0V297.163H24.9038V295.351Z" fill="#CB4D26"/><path d="M13.7914 287.968H0V289.78H13.7914V287.968Z" fill="#CB4D26"/><path d="M24.9038 280.584H0V282.396H24.9038V280.584Z" fill="#CB4D26"/><path d="M13.7914 273.2H0V275.012H13.7914V273.2Z" fill="#CB4D26"/><path d="M24.9038 265.817H0V267.629H24.9038V265.817Z" fill="#CB4D26"/><path d="M13.7914 258.431H0V260.243H13.7914V258.431Z" fill="#CB4D26"/><path d="M24.9038 251.046H0V252.858H24.9038V251.046Z" fill="#CB4D26"/><path d="M13.7914 243.663H0V245.475H13.7914V243.663Z" fill="#CB4D26"/><path d="M24.9038 236.28H0V238.092H24.9038V236.28Z" fill="#CB4D26"/><path d="M13.7914 228.897H0V230.709H13.7914V228.897Z" fill="#CB4D26"/><path d="M24.9038 221.513H0V223.325H24.9038V221.513Z" fill="#CB4D26"/><path d="M13.7914 214.129H0V215.941H13.7914V214.129Z" fill="#CB4D26"/><path d="M24.9038 206.746H0V208.558H24.9038V206.746Z" fill="#CB4D26"/><path d="M13.7914 199.363H0V201.175H13.7914V199.363Z" fill="#CB4D26"/><path d="M24.9038 191.975H0V193.787H24.9038V191.975Z" fill="#CB4D26"/><path d="M13.7914 184.593H0V186.405H13.7914V184.593Z" fill="#CB4D26"/><path d="M24.9038 177.209H0V179.021H24.9038V177.209Z" fill="#CB4D26"/><path d="M13.7914 169.826H0V171.638H13.7914V169.826Z" fill="#CB4D26"/><path d="M24.9038 162.443H0V164.255H24.9038V162.443Z" fill="#CB4D26"/><path d="M13.7914 155.059H0V156.871H13.7914V155.059Z" fill="#CB4D26"/><path d="M24.9038 147.676H0V149.488H24.9038V147.676Z" fill="#CB4D26"/><path d="M13.7914 140.292H0V142.104H13.7914V140.292Z" fill="#CB4D26"/><path d="M24.9038 132.909H0V134.721H24.9038V132.909Z" fill="#CB4D26"/><path d="M13.7914 125.525H0V127.337H13.7914V125.525Z" fill="#CB4D26"/><path d="M24.9038 118.139H0V119.951H24.9038V118.139Z" fill="#CB4D26"/><path d="M13.7914 110.755H0V112.567H13.7914V110.755Z" fill="#CB4D26"/><path d="M24.9038 103.372H0V105.184H24.9038V103.372Z" fill="#CB4D26"/><path d="M13.7914 95.9877H0V97.7997H13.7914V95.9877Z" fill="#CB4D26"/><path d="M24.9038 88.6049H0V90.4168H24.9038V88.6049Z" fill="#CB4D26"/><path d="M13.7914 81.2212H0V83.0332H13.7914V81.2212Z" fill="#CB4D26"/><path d="M24.9038 73.8384H0V75.6504H24.9038V73.8384Z" fill="#CB4D26"/><path d="M13.7914 66.4536H0V68.2656H13.7914V66.4536Z" fill="#CB4D26"/><path d="M24.9038 59.0708H0V60.8828H24.9038V59.0708Z" fill="#CB4D26"/><path d="M13.7914 51.6843H0V53.4963H13.7914V51.6843Z" fill="#CB4D26"/><path d="M24.9038 44.3005H0V46.1125H24.9038V44.3005Z" fill="#CB4D26"/><path d="M24.9038 29.5341H0V31.346H24.9038V29.5341Z" fill="#CB4D26"/><path d="M13.7914 36.9169H0V38.7289H13.7914V36.9169Z" fill="#CB4D26"/><path d="M24.9038 14.7675H0V16.5794H24.9038V14.7675Z" fill="#CB4D26"/><path d="M13.7914 22.1512H0V23.9632H13.7914V22.1512Z" fill="#CB4D26"/><path d="M24.9038 0H0V1.81199H24.9038V0Z" fill="#CB4D26"/><path d="M13.7914 7.38367H0V9.19565H13.7914V7.38367Z" fill="#CB4D26"/></g></svg>';
        }

        if (arrowSVG) {
            arrowSVG.innerHTML = '<svg width="23" height="24" viewBox="0 0 23 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path id="arrowPath" d="M2.33494 15.8215C-0.77804 14.0703 -0.778035 9.5883 2.33495 7.83711L15.2081 0.595367C18.2615 -1.12232 22.0344 1.08419 22.0344 4.58757L22.0344 19.071C22.0344 22.5744 18.2615 24.7809 15.2081 23.0633L2.33494 15.8215Z" fill="#CB4D26"/></svg>';
        }

        if (titleInput) titleInput.addEventListener('input', updateThermometer);
        if (goalInput) goalInput.addEventListener('input', updateThermometer);
        if (raisedInput) raisedInput.addEventListener('input', updateThermometer);

        if (titleColorInput) {
            titleColorInput.addEventListener('input', function() {
                updateThermometer();
                const label = document.getElementById('titleColorLabel');
                if (label) label.textContent = this.value.toUpperCase();
            });
        }

        if (borderColorInput) {
            borderColorInput.addEventListener('input', function() {
                updateThermometer();
                const label = document.getElementById('borderColorLabel');
                if (label) label.textContent = this.value.toUpperCase();
            });
        }

        if (fillColorInput) {
            fillColorInput.addEventListener('input', function() {
                updateThermometer();
                const label = document.getElementById('fillColorLabel');
                if (label) label.textContent = this.value.toUpperCase();
            });
        }

        updateThermometer();
    }

    /**
     * Download image from data URL
     */
    function downloadImageFromDataUrl(dataUrl, filename) {
        const link = document.createElement('a');
        link.download = filename;
        link.href = dataUrl;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    /**
     * Show a temporary inline status message below a button.
     * type: 'success' | 'error'
     */
    function showButtonMessage(button, message, type) {
        var existing = button.parentNode.querySelector('.thermometer-status-msg');
        if (existing) existing.remove();

        var msg = document.createElement('p');
        msg.className = 'thermometer-status-msg thermometer-status-' + type;
        msg.textContent = message;
        button.parentNode.insertBefore(msg, button.nextSibling);

        setTimeout(function() { msg.remove(); }, 5000);
    }

    /**
     * Download JPEG
     */
    function downloadThermometerJPEG() {
        const button = document.getElementById('downloadJPEGBtn');
        const originalHTML = button.innerHTML;

        button.disabled = true;
        button.innerHTML = '<span class="thermometer-spinner"></span> Generating...';

        const container = document.getElementById('printThermometerContainer');

        modernScreenshot.domToJpeg(container, {
            scale: 2,
            quality: 0.95,
            backgroundColor: '#FFFFFF',
            width: 600,
            height: 800
        }).then(function(dataUrl) {
            downloadImageFromDataUrl(dataUrl, 'thermometer.jpg');
            showButtonMessage(button, 'Your download is starting.', 'success');

            // Log the anonymous download — fire-and-forget, no UI feedback needed.
            const trackingParams = getUTMParameters();
            $.post(momentiveThermometer.ajaxUrl, Object.assign({
                action:           'momentive_thermometer_log_jpeg',
                thermometerTitle: document.getElementById('thermometerTitle').value,
                goalAmount:       document.getElementById('thermometerGoalAmount').value,
                amountRaised:     document.getElementById('thermometerAmountRaised').value,
                titleColor:       document.getElementById('thermometerTitleColor').value,
                borderColor:      document.getElementById('thermometerBorderColor').value,
                fillColor:        document.getElementById('thermometerFillColor').value,
                security:         momentiveThermometer.nonce,
            }, trackingParams));
        }).catch(function(error) {
            console.error('Error generating image:', error);
            showButtonMessage(button, 'Error generating image. Please try again.', 'error');
        }).finally(function() {
            button.disabled = false;
            button.innerHTML = originalHTML;
        });
    }

    /**
     * Download PNG and submit form data
     */
    function downloadThermometerPNG() {
        const firstName = document.getElementById('thermometerFirstName').value.trim();
        const lastName = document.getElementById('thermometerLastName').value.trim();
        const email = document.getElementById('thermometerEmail').value.trim();
        const organization = document.getElementById('thermometerOrganization').value.trim();
        const personalizedDemoChecked = document.getElementById('thermometerPersonalizedDemo').checked;
        const phoneInput = document.getElementById('thermometerPhone');

        const pngButton = document.getElementById('downloadPNGBtn');

        // Validate required fields
        if (!firstName || !lastName || !email || !organization) {
            showButtonMessage(pngButton, 'Please fill in all required fields.', 'error');
            return;
        }

        // Validate email
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            showButtonMessage(pngButton, 'Please enter a valid email address.', 'error');
            return;
        }

        // Validate phone if personalized demo is checked
        if (personalizedDemoChecked) {
            const phoneValue = phoneInput.value.trim();
            if (!phoneValue) {
                showButtonMessage(pngButton, 'Please enter a phone number.', 'error');
                return;
            }
            if (itiInstance && !itiInstance.isValidNumber()) {
                showButtonMessage(pngButton, 'Please enter a valid phone number.', 'error');
                return;
            }
        }

        const button = document.getElementById('downloadPNGBtn');
        const originalHTML = button.innerHTML;

        button.disabled = true;
        button.innerHTML = '<span class="thermometer-spinner"></span> Sending to HubSpot...';

        // Get thermometer values (Goal Amount and Amount Raised)
        const goalAmount = document.getElementById('thermometerGoalAmount').value;
        const amountRaised = document.getElementById('thermometerAmountRaised').value;

        // Get thermometer tracking field
        const thermometerTracking = document.getElementById('thermometerTracking').value;

        // Get UTM and tracking parameters
        const trackingParams = getUTMParameters();

        // Get phone number if personalized demo is checked
        let phoneNumber = '';
        if (personalizedDemoChecked && itiInstance) {
            phoneNumber = itiInstance.getNumber();
        }

        // Prepare data for HubSpot
        const hubspotData = {
            action: 'momentive_thermometer_send_to_hubspot',
            firstName: firstName,
            lastName: lastName,
            email: email,
            organization: organization,
            fundraising_goal: goalAmount,
            funds_raised: amountRaised,
            thermometer: thermometerTracking,
            security: momentiveThermometer.nonce
        };

        // Add phone number if personalized demo is checked
        if (personalizedDemoChecked && phoneNumber) {
            hubspotData.phone = phoneNumber;
        }

        // Add all tracking parameters to the data
        Object.keys(trackingParams).forEach(function(key) {
            if (trackingParams[key]) {
                hubspotData[key] = trackingParams[key];
            }
        });

        // First, send to HubSpot
        $.ajax({
            url: momentiveThermometer.ajaxUrl,
            type: 'POST',
            data: hubspotData,
            success: function(hubspotResponse) {
                if (!hubspotResponse.success) {
                    console.warn('HubSpot submission warning:', hubspotResponse.data);
                    // Continue with download even if HubSpot fails
                }

                // Proceed with PNG generation
                button.innerHTML = '<span class="thermometer-spinner"></span> Generating...';
                generateAndDownloadPNG(firstName, lastName, email, organization, button, originalHTML);
            },
            error: function(xhr, status, error) {
                console.error('HubSpot AJAX error:', error);
                // Continue with download even if HubSpot fails
                button.innerHTML = '<span class="thermometer-spinner"></span> Generating...';
                generateAndDownloadPNG(firstName, lastName, email, organization, button, originalHTML);
            }
        });
    }

    /**
     * Generate and download PNG image
     */
    function generateAndDownloadPNG(firstName, lastName, email, organization, button, originalHTML) {
        const container = document.getElementById('printThermometerContainer');
        const logo = document.getElementById('logoImg');

        const originalDisplay = logo.style.display;
        logo.style.display = 'none';

        setTimeout(function() {
            modernScreenshot.domToPng(container, {
                backgroundColor: "#FFFFFF00",
                scale: 2,
                width: 600,
                height: 800
            }).then(function(dataUrl) {
                logo.style.display = originalDisplay;

                downloadImageFromDataUrl(dataUrl, 'thermometer-unbranded.png');

                // Get phone number if personalized demo is checked
                const personalizedDemoChecked = document.getElementById('thermometerPersonalizedDemo').checked;
                let phoneNumber = '';
                if (personalizedDemoChecked && itiInstance) {
                    phoneNumber = itiInstance.getNumber();
                }

                // Get thermometer data
                const thermometerData = {
                    firstName: firstName,
                    lastName: lastName,
                    email: email,
                    organization: organization,
                    formType: 'PNG',
                    thermometerTitle: document.getElementById('thermometerTitle').value,
                    goalAmount: document.getElementById('thermometerGoalAmount').value,
                    amountRaised: document.getElementById('thermometerAmountRaised').value,
                    titleColor: document.getElementById('thermometerTitleColor').value,
                    borderColor: document.getElementById('thermometerBorderColor').value,
                    fillColor: document.getElementById('thermometerFillColor').value,
                    security: momentiveThermometer.nonce
                };

                // Add phone number if personalized demo is checked
                if (personalizedDemoChecked && phoneNumber) {
                    thermometerData.phone = phoneNumber;
                }

                // Add UTM parameters
                const utmParams = getUTMParameters();
                Object.keys(utmParams).forEach(function(key) {
                    thermometerData[key] = utmParams[key];
                });

                // Send data to local database
                $.ajax({
                    url: momentiveThermometer.ajaxUrl,
                    type: 'POST',
                    data: Object.assign({ action: 'momentive_thermometer_submit' }, thermometerData),
                    success: function(response) {
                        if (response.success) {
                            showButtonMessage(
                                document.getElementById('downloadPNGBtn'),
                                'Thank you! Your download is starting.',
                                'success'
                            );
                            // Clear form fields
                            document.getElementById('thermometerFirstName').value = '';
                            document.getElementById('thermometerLastName').value = '';
                            document.getElementById('thermometerEmail').value = '';
                            document.getElementById('thermometerOrganization').value = '';
                            document.getElementById('thermometerPersonalizedDemo').checked = false;
                            document.getElementById('thermometerPhone').value = '';
                            document.getElementById('thermometerPhoneGroup').style.display = 'none';
                        } else {
                            console.error('Server error:', response.data);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX error:', error);
                    }
                });

            }).catch(function(error) {
                console.error('Error generating image:', error);
                alert('Error generating image. Please try again.');
                logo.style.display = originalDisplay;
            }).finally(function() {
                button.disabled = false;
                button.innerHTML = originalHTML;
            });
        }, 100);
    }

    /**
     * Initialize intl-tel-input
     */
    var itiInstance = null;
    function initPhoneInput() {
        const phoneInput = document.querySelector("#thermometerPhone");
        if (phoneInput && !itiInstance) {
            itiInstance = window.intlTelInput(phoneInput, {
                allowDropdown: false,
                countrySearch: false,
                initialCountry: "us",
                separateDialCode: false,
                showFlags: true,
                strictMode: true,
                utilsScript: "https://cdn.jsdelivr.net/npm/intl-tel-input@24.8.2/build/js/utils.js",
                containerClass: "thermometer-phone-container",
                customContainer: "width: 100%;"
            });

            // Force flag position to left after initialization
            setTimeout(function() {
                const container = phoneInput.closest('.iti');
                if (container) {
                    const countryContainer = container.querySelector('.iti__country-container');
                    if (countryContainer) {
                        countryContainer.style.left = '0';
                        countryContainer.style.right = 'auto';
                    }
                }
                phoneInput.style.paddingLeft = '70px';
                phoneInput.style.paddingRight = '12px';
            }, 50);
        }
    }

    /**
     * Toggle phone field based on checkbox
     */
    function initPersonalizedDemoToggle() {
        const checkbox = document.getElementById('thermometerPersonalizedDemo');
        const phoneGroup = document.getElementById('thermometerPhoneGroup');

        if (checkbox && phoneGroup) {
            checkbox.addEventListener('change', function() {
                if (this.checked) {
                    phoneGroup.style.display = 'block';
                    initPhoneInput();
                } else {
                    phoneGroup.style.display = 'none';
                }
            });
        }
    }

    // Initialize on document ready
    $(document).ready(function() {
        initThermometer();
        initPersonalizedDemoToggle();

        // Attach event handlers
        $('#downloadJPEGBtn').on('click', function(e) {
            e.preventDefault();
            downloadThermometerJPEG();
        });

        $('#downloadPNGBtn').on('click', function(e) {
            e.preventDefault();
            downloadThermometerPNG();
        });
    });

})(jQuery);
