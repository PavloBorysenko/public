<?php
/**
 * Funeral Director Registration: shortcode + handlers skeleton
 *
 * This file only wires the shortcode and endpoints. Implementation will follow next steps.
 * All comments are in English. UI text will be in English as per project rules.
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register shortcode to render the Funeral Director sign-up form container.
 * Breakdance will handle the front-end. We output minimal structure with nonce and honeypot.
 */
function atrest_fd_signup_shortcode($atts = []) {
    // if (is_user_logged_in()) {
    //     return '';
    // }

    $action_url = esc_url(admin_url('admin-post.php'));
    $nonce = wp_create_nonce('atrest_fd_signup');

    // Minimal markup for Breakdance to style/extend; no default field values per project preferences
    ob_start();
    ?>
    <form method="post" action="<?php echo $action_url; ?>" novalidate>
        <input type="hidden" name="action" value="fd_signup">
        <input type="hidden" name="_fd_nonce" value="<?php echo esc_attr($nonce); ?>">
        <input type="hidden" name="fd_redirect" value="<?php echo esc_url( ( ( is_ssl() ? 'https' : 'http' ) . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] ) ); ?>">
        <input type="text" name="company" autocomplete="off" tabindex="-1" style="position:absolute;left:-9999px;" aria-hidden="true">

        <?php
        // Read flash data from session (error + prefilled values)
        $err = '';
        $ok  = '';
        $flash = isset($_SESSION['fd_signup_flash']) && is_array($_SESSION['fd_signup_flash']) ? $_SESSION['fd_signup_flash'] : [];
        if (!empty($flash)) {
            $err = isset($flash['err']) ? sanitize_text_field($flash['err']) : '';
            $ok  = isset($flash['ok']) ? sanitize_text_field($flash['ok']) : '';
            unset($_SESSION['fd_signup_flash']);
        }
        ?>

        <?php
        // Prefill values after failed validation (UX) using session flash
        $prefill_name    = isset($flash['values']['fd_name']) ? sanitize_text_field($flash['values']['fd_name']) : '';
        $prefill_surname = isset($flash['values']['fd_surname']) ? sanitize_text_field($flash['values']['fd_surname']) : '';
        $prefill_company = isset($flash['values']['fd_company']) ? sanitize_text_field($flash['values']['fd_company']) : '';
        $prefill_email   = isset($flash['values']['fd_email']) ? sanitize_text_field($flash['values']['fd_email']) : '';
        $prefill_phone   = isset($flash['values']['fd_phone']) ? sanitize_text_field($flash['values']['fd_phone']) : '';
        ?>

        <div class="fd-form-grid">
            <div class="fd-field um-field um-field-text">
                <div class="um-field-label"><label for="fd_name">Name</label><div class="um-clear"></div></div>
                <div class="um-field-area"><input id="fd_name" name="fd_name" type="text" required placeholder="Name" class="um-form-field valid" value="<?php echo esc_attr($prefill_name); ?>"></div>
            </div>
            <div class="fd-field um-field um-field-text">
                <div class="um-field-label"><label for="fd_surname">Surname</label><div class="um-clear"></div></div>
                <div class="um-field-area"><input id="fd_surname" name="fd_surname" type="text" required placeholder="Surname" class="um-form-field valid" value="<?php echo esc_attr($prefill_surname); ?>"></div>
            </div>
            <div class="fd-field um-field um-field-text">
                <div class="um-field-label"><label for="fd_company">Company name</label><div class="um-clear"></div></div>
                <div class="um-field-area"><input id="fd_company" name="fd_company" type="text" required placeholder="Company name" class="um-form-field valid" value="<?php echo esc_attr($prefill_company); ?>"></div>
            </div>
            <?php $email_has_error = ($err === 'email_invalid' || $err === 'email_exists'); ?>
            <div class="fd-field um-field um-field-text<?php echo $email_has_error ? ' um-error' : ''; ?>">
                <div class="um-field-label"><label for="fd_email">Email</label><div class="um-clear"></div></div>
                <div class="um-field-area">
                    <input id="fd_email" name="fd_email" type="email" required placeholder="Email" class="um-form-field <?php echo $email_has_error ? 'um-error' : 'valid'; ?>" value="<?php echo esc_attr($prefill_email); ?>" <?php if ($email_has_error) { echo 'aria-invalid="true" aria-errormessage="fd-email-error"'; } ?>>
                    <div class="um-field-error" id="fd-email-error" aria-live="polite">
                        <?php if ($err === 'email_invalid') { echo '<span class="um-field-arrow"><i class="um-faicon-caret-up"></i></span>The email you entered is incorrect'; }
                        elseif ($err === 'email_exists') { echo '<span class="um-field-arrow"><i class="um-faicon-caret-up"></i></span>This email has already been used'; } ?>
                    </div>
                </div>
            </div>
            <div class="fd-field um-field um-field-text">
                <div class="um-field-label"><label for="fd_phone">Phone number</label><div class="um-clear"></div></div>
                <div class="um-field-area"><input id="fd_phone" name="fd_phone" type="tel" required placeholder="Phone number" class="um-form-field valid" value="<?php echo esc_attr($prefill_phone); ?>"></div>
            </div>
        </div>

        <div class="fd-form-actions">
            <button type="submit" name="fd_submit" value="1" class="um-button um-button-primary" disabled>Send a request</button>
        </div>
    </form>
    <script>
    (function(){
        var form = document.currentScript.previousElementSibling;
        if (!form || form.tagName !== 'FORM') { return; }
        var inputs = form.querySelectorAll('#fd_name, #fd_surname, #fd_company, #fd_email, #fd_phone');
        var submit = form.querySelector('button[type="submit"]');
        var emailInput = form.querySelector('#fd_email');
        var emailError = form.querySelector('#fd-email-error');
        var emailFieldWrap = emailInput ? (emailInput.closest ? emailInput.closest('.fd-field') : form.querySelector('.fd-field.um-field')) : null;
        var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        function showEmailError(){
            if (!emailError) {
                // Ensure error container exists (robustness if markup changes)
                var area = emailInput ? emailInput.parentElement : null;
                if (area) {
                    emailError = document.createElement('div');
                    emailError.id = 'fd-email-error';
                    emailError.className = 'um-field-error';
                    emailError.setAttribute('aria-live', 'polite');
                    area.appendChild(emailError);
                }
            }
            if (emailError) {
                emailError.innerHTML = '<span class="um-field-arrow"><i class="um-faicon-caret-up"></i></span>The email you entered is incorrect';
            }
            if (emailFieldWrap) { emailFieldWrap.classList.add('um-error'); }
            if (emailInput) {
                emailInput.classList.add('um-error');
                emailInput.setAttribute('aria-invalid', 'true');
                emailInput.setAttribute('aria-errormessage', 'fd-email-error');
            }
        }
        function validate(){
            var allFilled = true;
            inputs.forEach(function(el){ if (!el.value.trim()) { allFilled = false; } });
            // Enable only when all required fields are filled; email errors show after submit (server-side)
            submit.disabled = !allFilled;
            
        }
        inputs.forEach(function(el){ el.addEventListener('input', validate); });
        if (emailInput) {
            function maybeClearEmailError(){
                var value = emailInput.value.trim();
                if (emailPattern.test(value)) {
                    if (emailError) { emailError.innerHTML = ''; }
                    emailInput.classList.remove('um-error');
                    emailInput.removeAttribute('aria-invalid');
                    emailInput.removeAttribute('aria-errormessage');
                    if (emailFieldWrap) { emailFieldWrap.classList.remove('um-error'); }
                }
            }
            emailInput.addEventListener('input', maybeClearEmailError);
        }
        form.addEventListener('submit', function(e){
            if (!emailInput) { return; }
            var value = emailInput.value.trim();
            if (!emailPattern.test(value)) {
                e.preventDefault();
                showEmailError();
                emailInput.focus();
            }
        });
        validate();
    })();
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('fd_signup_form', 'atrest_fd_signup_shortcode');

/**
 * Register form handlers (public and logged-in safety).
 * Implementation of validation, saving, and emails will be added in subsequent steps.
 */
function atrest_fd_handle_signup_request() {
    $redirect_base = isset($_POST['fd_redirect']) ? esc_url_raw(wp_unslash($_POST['fd_redirect'])) : (wp_get_referer() ?: home_url());

    if (!isset($_POST['_fd_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_fd_nonce'])), 'atrest_fd_signup')) {
        wp_safe_redirect(add_query_arg('fd_err', 'nonce', $redirect_base));
        exit;
    }

    // Honeypot: if filled, treat as spam silently
    if (!empty($_POST['company'])) {
        wp_safe_redirect(add_query_arg('fd_ok', '1', $redirect_base));
        exit;
    }

    // Sanitize incoming fields
    $name    = isset($_POST['fd_name']) ? sanitize_text_field(wp_unslash($_POST['fd_name'])) : '';
    $surname = isset($_POST['fd_surname']) ? sanitize_text_field(wp_unslash($_POST['fd_surname'])) : '';
    $company = isset($_POST['fd_company']) ? sanitize_text_field(wp_unslash($_POST['fd_company'])) : '';
    $email   = isset($_POST['fd_email']) ? sanitize_text_field(wp_unslash($_POST['fd_email'])) : '';
    $phone   = isset($_POST['fd_phone']) ? sanitize_text_field(wp_unslash($_POST['fd_phone'])) : '';

    // Required fields check
    // Note: required check handled client-side by disabled button

    // Email format validation per spec (require dot in domain)
    if (!is_email($email) || !preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $email)) {
        $_SESSION['fd_signup_flash'] = [
            'err'    => 'email_invalid',
            'values' => [
                'fd_name'    => $name,
                'fd_surname' => $surname,
                'fd_company' => $company,
                'fd_email'   => $email,
                'fd_phone'   => $phone,
            ],
        ];
        wp_safe_redirect($redirect_base);
        exit;
    }

    // Email uniqueness across system per spec
    if (email_exists($email) || get_user_by('email', $email)) {
        $_SESSION['fd_signup_flash'] = [
            'err'    => 'email_exists',
            'values' => [
                'fd_name'    => $name,
                'fd_surname' => $surname,
                'fd_company' => $company,
                'fd_email'   => $email,
                'fd_phone'   => $phone,
            ],
        ];
        wp_safe_redirect($redirect_base);
        exit;
    }

    // Valid so far – save application and redirect back with a UTM-style marker to indicate success
    $app_id = wp_insert_post([
        'post_type'   => 'fd_application',
        'post_status' => 'pending',
        'post_title'  => trim($surname . ', ' . $name),
    ], true);
    if (!is_wp_error($app_id)) {
        update_post_meta($app_id, 'fd_name', $name);
        update_post_meta($app_id, 'fd_surname', $surname);
        update_post_meta($app_id, 'fd_company', $company);
        update_post_meta($app_id, 'fd_email', $email);
        update_post_meta($app_id, 'fd_phone', $phone);

        // Send 2.1 "Registration request received" email to applicant
        atrest_fd_send_registration_request_received_email($email, $name);

        // Send 2.5 admin notification to all admins
        atrest_fd_send_admin_new_application_email($app_id);
    }
    $success_url = add_query_arg('utm_fd', '1', $redirect_base);
    wp_safe_redirect($success_url);
    exit;
}
add_action('admin_post_nopriv_fd_signup', 'atrest_fd_handle_signup_request');
add_action('admin_post_fd_signup', 'atrest_fd_handle_signup_request');


/**
 * When a user is deleted from WP, also remove linked FD applications (by fd_user_id meta).
 */
add_action('deleted_user', function ($user_id) {
    $q = new WP_Query([
        'post_type'   => 'fd_application',
        'post_status' => ['approved', 'pending'],
        'meta_query'  => [[
            'key'     => 'fd_user_id',
            'value'   => (int) $user_id,
            'compare' => '=',
            'type'    => 'NUMERIC',
        ]],
        'fields'      => 'ids',
        'nopaging'    => true,
    ]);
    if ($q instanceof WP_Query && !empty($q->posts)) {
        foreach ($q->posts as $app_id) {
            wp_delete_post($app_id, true);
        }
    }
});

/**
 * FD Email 2.1: Registration request received
 * Reuses the system's HTML style approach from existing notifications.
 */
function atrest_fd_send_registration_request_received_email($to_email, $first_name) {
    if (!is_email($to_email)) {
        return false;
    }

    $subject = 'Registration request received';

    // Get logo from ACF options
    $logo = get_field('logotype', 'option');
    $logo_url = is_array($logo) ? $logo['url'] : $logo;
    if (!$logo_url) $logo_url = content_url('/uploads/2025/03/AtRest-logo.jpg');

    ob_start(); ?>
    <table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
        <tr>
            <td style="padding: 56px 20px" align="center">
                <table style="max-width: 662px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td style="padding-bottom: 24px" align="left">
                            <img style="display: block" src="<?php echo esc_url($logo_url); ?>" alt="Logo" width="163" height="48" />
                        </td>
                    </tr>
                </table>

                <table style="max-width: 662px;background-color: #ffffff;border-radius: 8px;padding: 32px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 22px;color: #858b96;font-weight: 500;padding-bottom: 32px">Registration request received</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 32px;font-weight: 400;color: #151411;line-height: 1.2em;padding-bottom: 32px">Thank you for your request!</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.6em;padding-bottom: 24px">Hi <?php echo esc_html($first_name); ?>,</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.6em;padding-bottom: 24px">Thank you for submitting your registration request to AtRest.ie.</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.6em;padding-bottom: 24px">Our administrator has received your details and will contact you shortly to verify and complete the setup of your account.</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 16px;line-height: 1.6em;padding: 24px 0">In case of any questions or issues, reach us via <a style="border-bottom: 1px solid #802F36;color: #802f36;text-decoration: none" href="mailto:support@atrest.ie">support@atrest.ie</a></td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;line-height: 1.5em;color: #151411">Best regards,<br />At Rest</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    <?php
    $message = ob_get_clean();

    $headers = ['Content-Type: text/html; charset=UTF-8'];
    return wp_mail($to_email, $subject, $message, $headers);
}

/**
 * FD Email 2.4: Registration rejected (application deleted)
 */
function atrest_fd_send_registration_rejection_email($to_email, $first_name) {
    if (!is_email($to_email)) {
        return false;
    }

    $subject = 'Your registration request – update';

    // Get logo from ACF options
    $logo = get_field('logotype', 'option');
    $logo_url = is_array($logo) ? $logo['url'] : $logo;
    if (!$logo_url) $logo_url = content_url('/uploads/2025/03/AtRest-logo.jpg');

    ob_start(); ?>
    <table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
        <tr>
            <td style="padding: 56px 20px" align="center">
                <table style="max-width: 662px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td style="padding-bottom: 24px" align="left">
                            <img style="display: block" src="<?php echo esc_url($logo_url); ?>" alt="Logo" width="163" height="48" />
                        </td>
                    </tr>
                </table>

                <table style="max-width: 662px;background-color: #ffffff;border-radius: 8px;padding: 32px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 22px;color: #858b96;font-weight: 500;padding-bottom: 32px">Registration update</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 32px;font-weight: 400;color: #151411;line-height: 1.3em;padding-bottom: 24px">We’re unable to proceed with your request</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.6em;padding-bottom: 24px">Hi <?php echo esc_html($first_name); ?>,</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.6em;padding-bottom: 24px">Thank you for your interest in joining AtRest.ie. After reviewing your request, we’re unable to proceed with the registration at this time.</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.6em;padding-bottom: 24px">If you believe this decision was made in error or if your details have changed, you’re welcome to submit a new application in the future.</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 16px;line-height: 1.6em;padding: 24px 0">If you have any questions, feel free to reach us at <a style="border-bottom: 1px solid #802F36;color: #802f36;text-decoration: none" href="mailto:support@atrest.ie">support@atrest.ie</a></td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;line-height: 1.5em;color: #151411">Best regards,<br />At Rest</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    <?php
    $message = ob_get_clean();

    $headers = ['Content-Type: text/html; charset=UTF-8'];
    return wp_mail($to_email, $subject, $message, $headers);
}

/**
 * FD Email 2.2: Account approved – create your password
 */
function atrest_fd_send_account_approval_email($user_obj, $reset_key) {
    $to_email   = $user_obj->user_email;
    $first_name = get_user_meta($user_obj->ID, 'first_name', true) ?: $user_obj->display_name;
    if (!is_email($to_email)) {
        return false;
    }

    $login = rawurlencode($user_obj->user_login);
    // Use custom UM-style password reset page per project flow
    $rp_url = add_query_arg([
        'funeral_director_reset' => '1',
        'key' => $reset_key,
        'login' => $login,
    ], home_url('/password-reset/'));

    $subject = 'Your account has been approved – create your password';

    // Get logo from ACF options
    $logo = get_field('logotype', 'option');
    $logo_url = is_array($logo) ? $logo['url'] : $logo;
    if (!$logo_url) $logo_url = content_url('/uploads/2025/03/AtRest-logo.jpg');

    ob_start(); ?>
    <table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
        <tr>
            <td style="padding: 56px 20px" align="center">
                <table style="max-width: 662px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td style="padding-bottom: 24px" align="left">
                            <img style="display: block" src="<?php echo esc_url($logo_url); ?>" alt="Logo" width="163" height="48" />
                        </td>
                    </tr>
                </table>

                <table style="max-width: 662px;background-color: #ffffff;border-radius: 8px;padding: 32px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 22px;color: #858b96;font-weight: 500;padding-bottom: 32px">Create your password</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 32px;font-weight: 400;color: #151411;line-height: 1.2em;padding-bottom: 24px">Your account has been approved!</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.6em;padding-bottom: 24px">Hi <?php echo esc_html($first_name); ?>,</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.6em;padding-bottom: 24px">Your registration request has been approved and your account is now ready to use!</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.6em;padding-bottom: 24px">To complete the setup, please create your password using the button below:</td>
                    </tr>
                    <tr>
                        <td style="padding: 12px 0 24px" align="left">
                            <a style="display: inline-block;padding: 17px 24px;background: #802F36;font-size: 16px;font-weight: 600;font-family: Roboto, Arial, sans-serif;color: white;text-decoration: none;text-align: center;border-radius: 50px" href="<?php echo esc_url($rp_url); ?>"> CREATE YOUR PASSWORD </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 16px;line-height: 1.6em;padding: 24px 0">In case of any questions or issues, reach us via <a style="border-bottom: 1px solid #802F36;color: #802f36;text-decoration: none" href="mailto:support@atrest.ie">support@atrest.ie</a></td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;line-height: 1.5em;color: #151411">Best regards,<br />At Rest</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    <?php
    $message = ob_get_clean();
    $headers = ['Content-Type: text/html; charset=UTF-8'];
    return wp_mail($to_email, $subject, $message, $headers);
}

/**
 * FD Email 2.3: All set (after user creates a password)
 */
function atrest_fd_send_all_set_email($user_obj) {
    $to_email   = $user_obj->user_email;
    $first_name = get_user_meta($user_obj->ID, 'first_name', true) ?: $user_obj->display_name;
    if (!is_email($to_email)) {
        return false;
    }

    $subject = 'Your account is now active';
    $login_url = home_url('/log-in/?role=funeral_director');

    // Get logo from ACF options
    $logo = get_field('logotype', 'option');
    $logo_url = is_array($logo) ? $logo['url'] : $logo;
    if (!$logo_url) $logo_url = content_url('/uploads/2025/03/AtRest-logo.jpg');

    ob_start(); ?>
    <table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
        <tr>
            <td style="padding: 56px 20px" align="center">
                <table style="max-width: 662px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td style="padding-bottom: 24px" align="left">
                            <img style="display: block" src="<?php echo esc_url($logo_url); ?>" alt="Logo" width="163" height="48" />
                        </td>
                    </tr>
                </table>

                <table style="max-width: 662px;background-color: #ffffff;border-radius: 8px;padding: 32px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 22px;color: #858b96;font-weight: 500;padding-bottom: 32px">Your account is now active</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 32px;font-weight: 400;color: #151411;line-height: 1.2em;padding-bottom: 24px">You're all set!</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.6em;padding-bottom: 24px">Hi <?php echo esc_html($first_name); ?>,</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.6em;padding-bottom: 24px">Your password has been successfully created, and your AtRest.ie account is now fully active.</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.6em;padding-bottom: 24px">To access your account, click the button below:</td>
                    </tr>
                    <tr>
                        <td style="padding: 12px 0 24px" align="left">
                            <a style="display: inline-block;padding: 17px 24px;background: #802F36;font-size: 16px;font-weight: 600;font-family: Roboto, Arial, sans-serif;color: white;text-decoration: none;text-align: center;border-radius: 50px" href="<?php echo esc_url($login_url); ?>"> GO TO LOG IN </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 16px;line-height: 1.6em;padding: 24px 0">In case of any questions or issues, reach us via <a style="border-bottom: 1px solid #802F36;color: #802f36;text-decoration: none" href="mailto:support@atrest.ie">support@atrest.ie</a></td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;line-height: 1.5em;color: #151411">Best regards,<br />At Rest</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    <?php
    $message = ob_get_clean();
    $headers = ['Content-Type: text/html; charset=UTF-8'];
    return wp_mail($to_email, $subject, $message, $headers);
}

// Hook after password reset to send All set email for FD users (only once and only from registration funnel)
add_action('password_reset', function ($user, $new_pass) {
    if (!$user instanceof WP_User) {
        return;
    }
    $roles = (array) $user->roles;
    if (!in_array('funeral_director', $roles, true)) {
        return;
    }
    if (get_user_meta($user->ID, 'fd_all_set_email_sent', true)) {
        return;
    }
    // Only send email if password reset came from FD registration funnel
    if (!get_user_meta($user->ID, 'fd_password_reset_from_funnel', true)) {
        return;
    }
    atrest_fd_send_all_set_email($user);
    update_user_meta($user->ID, 'fd_all_set_email_sent', 1);
}, 10, 2);

/**
 * FD Email 2.5: Admin notification about new application
 */
function atrest_fd_send_admin_new_application_email($app_id) {
    // Get comma-separated emails from settings; send only to provided list; if empty -> send to nobody
    $raw = get_option('atrest_fd_admin_notification_emails', '');
    $list = array_filter(array_unique(array_map(function($e){ return trim($e); }, explode(',', (string) $raw))), function($e){ return $e !== ''; });
    $recipients = [];
    foreach ($list as $email) {
        if (is_email($email)) {
            $recipients[] = $email;
        }
    }
    if (empty($recipients)) {
        return; // no recipients configured
    }

    $name    = get_post_meta($app_id, 'fd_name', true);
    $surname = get_post_meta($app_id, 'fd_surname', true);
    $company = get_post_meta($app_id, 'fd_company', true);
    $email   = get_post_meta($app_id, 'fd_email', true);
    $phone   = get_post_meta($app_id, 'fd_phone', true);

    $subject = 'New Funeral Director application received';
    $link = add_query_arg(['page' => 'fd-applications', 'status' => 'pending'], admin_url('users.php'));

    // Get logo from ACF options
    $logo = get_field('logotype', 'option');
    $logo_url = is_array($logo) ? $logo['url'] : $logo;
    if (!$logo_url) $logo_url = content_url('/uploads/2025/03/AtRest-logo.jpg');

    ob_start(); ?>
    <table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
        <tr>
            <td style="padding: 32px 20px" align="center">
                <table style="max-width: 662px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td style="padding-bottom: 16px" align="left">
                            <img style="display: block" src="<?php echo esc_url($logo_url); ?>" alt="Logo" width="163" height="48" />
                        </td>
                    </tr>
                </table>

                <table style="max-width: 662px;background-color: #ffffff;border-radius: 8px;padding: 24px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 22px;color: #858b96;font-weight: 500;padding-bottom: 16px">New application</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.6em;padding-bottom: 16px">A new Funeral Director registration request has been submitted.</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 16px;color: #151411;line-height: 1.6em;padding-bottom: 16px">
                            <strong>Name:</strong> <?php echo esc_html($name); ?> <?php echo esc_html($surname); ?><br>
                            <strong>Company:</strong> <?php echo esc_html($company); ?><br>
                            <strong>Email:</strong> <?php echo esc_html($email); ?><br>
                            <strong>Phone:</strong> <?php echo esc_html($phone); ?>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding-top: 16px" align="left">
                            <a style="display: inline-block;padding: 12px 20px;background: #802F36;font-size: 16px;font-weight: 600;font-family: Roboto, Arial, sans-serif;color: white;text-decoration: none;text-align: center;border-radius: 50px" href="<?php echo esc_url($link); ?>"> REVIEW APPLICATIONS </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    <?php
    $message = ob_get_clean();
    $headers = ['Content-Type: text/html; charset=UTF-8'];

    foreach ($recipients as $to) {
        wp_mail($to, $subject, $message, $headers);
    }
}

/**
 * Register CPT for Funeral Director applications and custom statuses.
 */
add_action('init', function () {
    register_post_type('fd_application', [
        'labels' => [
            'name'          => 'FD Applications',
            'singular_name' => 'FD Application',
        ],
        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => false, // We will add a custom submenu under Users
        'supports'      => ['title', 'custom-fields'],
        'capability_type' => 'post',
        'has_archive'   => false,
        'rewrite'       => false,
    ]);

    // Custom status: approved (internal)
    register_post_status('approved', [
        'label'       => _x('Approved', 'post'),
        'public'      => false,
        'internal'    => true,
        'label_count' => _n_noop('Approved <span class="count">(%s)</span>', 'Approved <span class="count">(%s)</span>'),
    ]);
});

/**
 * Add submenu under Users with pending counter.
 */
add_action('admin_menu', function () {
    if (!current_user_can('list_users')) {
        return;
    }

    $counts   = wp_count_posts('fd_application');
    $pending  = isset($counts->pending) ? (int) $counts->pending : 0;
    $menu_title = 'Funeral Directors';
    if ($pending > 0) {
        $menu_title .= ' <span class="awaiting-mod count-' . esc_attr($pending) . '"><span class="pending-count">' . esc_html($pending) . '</span></span>';
    }

    add_users_page(
        'Funeral Director Applications',
        $menu_title,
        'list_users',
        'fd-applications',
        'atrest_fd_render_admin_page'
    );
});

/**
 * Global admin notice about pending FD applications.
 */
add_action('admin_notices', function () {
    if (!current_user_can('list_users')) {
        return;
    }
    $screen = get_current_screen();
    // Optionally skip the notice on our own page to avoid duplication
    if ($screen && $screen->id === 'users_page_fd-applications') {
        return;
    }
    $counts  = wp_count_posts('fd_application');
    $pending = isset($counts->pending) ? (int) $counts->pending : 0;
    if ($pending > 0) {
        $url = esc_url(add_query_arg(['page' => 'fd-applications', 'status' => 'pending'], admin_url('users.php')));
        echo '<div class="notice notice-info is-dismissible"><p>There are <strong>' . (int) $pending . '</strong> pending Funeral Director applications. <a href="' . $url . '">Review now</a>.</p></div>';
    }
});

// Admin bar indicator removed per request; keep only the global admin notice

/**
 * Ensure target role exists and return its slug.
 */
function atrest_fd_get_role_slug() {
    $role = 'funeral_director';
    if (!get_role($role)) {
        add_role($role, 'Funeral Director', ['read' => true]);
    }
    return $role;
}

/**
 * Create user from application (no emails here).
 */
function atrest_fd_create_user_from_application($app_id) {
    $email   = get_post_meta($app_id, 'fd_email', true);
    $name    = get_post_meta($app_id, 'fd_name', true);
    $surname = get_post_meta($app_id, 'fd_surname', true);
    $company = get_post_meta($app_id, 'fd_company', true);
    $phone   = get_post_meta($app_id, 'fd_phone', true);

    if (!$email || !is_email($email)) {
        return new WP_Error('invalid_email', 'Invalid email for application');
    }
    if (email_exists($email)) {
        return new WP_Error('email_exists', 'Email already exists');
    }

    $username_base = sanitize_user(current(explode('@', $email)), true);
    if ($username_base === '') {
        $username_base = 'fduser';
    }
    $username = $username_base;
    $counter = 1;
    while (username_exists($username)) {
        $username = $username_base . $counter;
        $counter++;
    }

    $random_pw = wp_generate_password(20, true);
    $user_id = wp_create_user($username, $random_pw, $email);
    if (is_wp_error($user_id)) {
        return $user_id;
    }

    wp_update_user([
        'ID'           => $user_id,
        'first_name'   => $name,
        'last_name'    => $surname,
        'display_name' => trim($name . ' ' . $surname),
    ]);

    $role = atrest_fd_get_role_slug();
    $user = new WP_User($user_id);
    $user->set_role($role);

    // Persist profile fields to match existing admin profile meta keys
    update_user_meta($user_id, 'company', $company);      // backward compatibility
    update_user_meta($user_id, 'company_name', $company); // new explicit key used in profile
    update_user_meta($user_id, 'phone_number', $phone);   // align with admin profile field

    // Ensure status visible in general Users list
    update_user_meta($user_id, 'account_status', 'approved');

    // Generate password reset key and send custom approval email (2.2), suppress default
    $user_obj = get_user_by('id', $user_id);
    if ($user_obj && !is_wp_error($user_obj)) {
        $reset_key = get_password_reset_key($user_obj);
        if (!is_wp_error($reset_key)) {
            atrest_fd_send_account_approval_email($user_obj, $reset_key);
        }
    }

    return $user_id;
}

/**
 * Admin list page render with filters and actions.
 */
function atrest_fd_render_admin_page() {
    if (!current_user_can('list_users')) {
        wp_die('Insufficient permissions');
    }

    // Save settings: comma-separated notification emails
    if (isset($_POST['atrest_fd_settings_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['atrest_fd_settings_nonce'])), 'atrest_fd_settings_save')) {
        $raw = isset($_POST['fd_notify_emails']) ? (string) wp_unslash($_POST['fd_notify_emails']) : '';
        // Normalize: split, trim, keep original order unique, re-join
        $parts = array_map('trim', explode(',', $raw));
        $seen = [];
        $normalized = [];
        foreach ($parts as $p) {
            if ($p === '') { continue; }
            if (!in_array(strtolower($p), $seen, true)) {
                $seen[] = strtolower($p);
                $normalized[] = $p;
            }
        }
        update_option('atrest_fd_admin_notification_emails', implode(', ', $normalized), false);
        add_action('admin_notices', function () {
            echo '<div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>';
        });
    }

    // Handle actions: approve, delete
    if (isset($_GET['action'], $_GET['app_id'])) {
        $app_id = (int) $_GET['app_id'];
        $action = sanitize_key($_GET['action']);
        $nonce  = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
        if (!wp_verify_nonce($nonce, 'fd_app_action_' . $app_id)) {
            wp_die('Invalid nonce');
        }

        if ($action === 'approve') {
            // Suppress project-level custom new user email for this flow
            $GLOBALS['ATREST_SUPPRESS_NEW_USER_EMAIL'] = true;

            // Temporarily disable Ultimate Member admin registration handler to prevent activation email
            $um_user = function_exists('UM') ? UM()->user() : null;
            if ($um_user) {
                remove_action('user_register', array($um_user, 'user_register_via_admin'), 10);
            }

            $result = atrest_fd_create_user_from_application($app_id);
            if (!is_wp_error($result)) {
                wp_update_post(['ID' => $app_id, 'post_status' => 'approved']);
                // Link application to created user for future cleanup
                update_post_meta($app_id, 'fd_user_id', (int) $result);
                add_action('admin_notices', function () use ($app_id) {
                    echo '<div class="notice notice-success is-dismissible"><p>Application #' . (int) $app_id . ' approved and user created.</p></div>';
                });
                unset($GLOBALS['ATREST_SUPPRESS_NEW_USER_EMAIL']);
                if ($um_user) {
                    add_action('user_register', array($um_user, 'user_register_via_admin'), 10, 1);
                }
            } else {
                $err_msg = esc_html($result->get_error_message());
                add_action('admin_notices', function () use ($err_msg) {
                    echo '<div class="notice notice-error is-dismissible"><p>Approve failed: ' . $err_msg . '</p></div>';
                });
                unset($GLOBALS['ATREST_SUPPRESS_NEW_USER_EMAIL']);
                if ($um_user) {
                    add_action('user_register', array($um_user, 'user_register_via_admin'), 10, 1);
                }
            }
        } elseif ($action === 'delete') {
            // Send rejection email before deleting
            $to_email = get_post_meta($app_id, 'fd_email', true);
            $first    = get_post_meta($app_id, 'fd_name', true);
            atrest_fd_send_registration_rejection_email($to_email, $first);

            wp_delete_post($app_id, true);
            add_action('admin_notices', function () use ($app_id) {
                echo '<div class="notice notice-success is-dismissible"><p>Application #' . (int) $app_id . ' deleted.</p></div>';
            });
        }
    }

    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';

    class Atrest_FD_Applications_Table extends WP_List_Table {
        public function __construct() {
            parent::__construct([
                'singular' => 'fd_application',
                'plural'   => 'fd_applications',
                'ajax'     => false,
            ]);
        }
        public function get_columns() {
            return [
                'cb'      => '<input type="checkbox" />',
                'name'    => 'Name',
                'surname' => 'Surname',
                'company' => 'Company',
                'email'   => 'Email',
                'phone'   => 'Phone',
                'status'  => 'Status',
                'actions' => 'Actions',
            ];
        }

        public function prepare_items() {
            $per_page     = 20;
            $current_page = $this->get_pagenum();
            $status_param = isset($_GET['status']) ? sanitize_key($_GET['status']) : 'pending';

            $args = [
                'post_type'      => 'fd_application',
                'posts_per_page' => $per_page,
                'paged'          => $current_page,
                'post_status'    => $status_param === 'approved' ? ['approved'] : ['pending'],
                'orderby'        => 'date',
                'order'          => 'DESC',
            ];

            $q = new WP_Query($args);
            $this->items = $q->posts;
            $columns  = $this->get_columns();
            $hidden   = [];
            $sortable = [];
            $this->_column_headers = [$columns, $hidden, $sortable];
            $this->set_pagination_args([
                'total_items' => (int) $q->found_posts,
                'per_page'    => $per_page,
            ]);
        }

        protected function get_primary_column_name() {
            return 'name';
        }

        public function no_items() {
            echo 'No applications found.';
        }

        public function column_default($item, $column_name) {
            switch ($column_name) {
                case 'name':    return esc_html(get_post_meta($item->ID, 'fd_name', true));
                case 'surname': return esc_html(get_post_meta($item->ID, 'fd_surname', true));
                case 'company': return esc_html(get_post_meta($item->ID, 'fd_company', true));
                case 'email':   return esc_html(get_post_meta($item->ID, 'fd_email', true));
                case 'phone':   return esc_html(get_post_meta($item->ID, 'fd_phone', true));
                case 'status':
                    $st = get_post_status($item->ID);
                    if ($st === 'approved') {
                        return '<span title="Approved">✅ Approved</span>';
                    }
                    if ($st === 'pending') {
                        return '<span title="Pending">⏳ Pending</span>';
                    }
                    return esc_html($st);
                case 'actions':
                    $approve_url = wp_nonce_url(add_query_arg(['page' => 'fd-applications', 'action' => 'approve', 'app_id' => $item->ID], admin_url('users.php')), 'fd_app_action_' . $item->ID);
                    $delete_url  = wp_nonce_url(add_query_arg(['page' => 'fd-applications', 'action' => 'delete', 'app_id' => $item->ID], admin_url('users.php')), 'fd_app_action_' . $item->ID);
                    $buttons = '';
                    if (get_post_status($item->ID) !== 'approved') {
                        $buttons .= '<a class="button button-primary" href="' . esc_url($approve_url) . '" onclick="return confirm(\'Are you sure you want to approve this application and create a user?\');">Approve</a> ';
                    }
                    $buttons .= '<a class="button button-secondary" href="' . esc_url($delete_url) . '" onclick="return confirm(\'Are you sure you want to delete this application?\');">Delete</a>';
                    return $buttons;
                default:
                    return '';
            }
        }

        public function column_cb($item) {
            return '<input type="checkbox" name="app_id[]" value="' . (int) $item->ID . '" />';
        }
    }

    // Views (filters)
    $counts   = wp_count_posts('fd_application');
    $pending  = isset($counts->pending) ? (int) $counts->pending : 0;
    $approved = isset($counts->approved) ? (int) $counts->approved : 0;
    $current  = isset($_GET['status']) ? sanitize_key($_GET['status']) : 'pending';

    $base_url = add_query_arg(['page' => 'fd-applications'], admin_url('users.php'));
    $views = [
        'pending'  => '<a href="' . esc_url(add_query_arg('status', 'pending', $base_url)) . '"' . ($current === 'pending' ? ' class="current"' : '') . '>Pending <span class="count">(' . $pending . ')</span></a>',
        'approved' => '<a href="' . esc_url(add_query_arg('status', 'approved', $base_url)) . '"' . ($current === 'approved' ? ' class="current"' : '') . '>Approved <span class="count">(' . $approved . ')</span></a>',
    ];

    echo '<div class="wrap"><h1 class="wp-heading-inline">Funeral Director Applications</h1></div>';

    // Settings panel (emails input), styled similar to advertisements panels
    $emails_value = get_option('atrest_fd_admin_notification_emails', '');
    echo '<div style="background:#fff;border:1px solid #ccd0d4;padding:20px;margin:15px 0;max-width:900px;">
            <h2 style="margin-top:0;">Notifications</h2>
            <p style="font-size:14px;color:#555;margin-top:8px;">Enter comma-separated emails to notify about new applications. If empty, no emails will be sent.</p>
            <form method="post" action="">
                ' . wp_nonce_field('atrest_fd_settings_save', 'atrest_fd_settings_nonce', true, false) . '
                <input type="text" name="fd_notify_emails" value="' . esc_attr($emails_value) . '" placeholder="admin1@example.com, admin2@example.com" style="width:100%;max-width:600px;" />
                <p style="margin-top:10px;">
                    <button type="submit" class="button button-primary">Save settings</button>
                </p>
            </form>
          </div>';
    echo '<ul class="subsubsub"><li>' . implode(' | </li><li>', $views) . '</li></ul><br class="clear" />';

    $table = new Atrest_FD_Applications_Table();
    $table->prepare_items();
    echo '<form method="get"><input type="hidden" name="page" value="fd-applications" />';
    $table->display();
    echo '</form>';
}

