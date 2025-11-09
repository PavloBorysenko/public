<?php
/**
 * Security and Authorization Functions
 * 
 * This file contains all security-related functions, access controls,
 * authentication, and authorization features.
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Funeral Director Access Restrictions
 */
function atrest_restrict_funeral_director_access() {
    if (!current_user_can('funeral_director')) {
        return;
    }

    remove_menu_page('edit.php');
    remove_menu_page('edit.php?post_type=donations');
    remove_menu_page('edit.php?post_type=services-directory');
    remove_menu_page('tools.php');
    remove_menu_page('edit-comments.php');

    $screen = get_current_screen();
    if ($screen && in_array($screen->id, ['edit-donations', 'edit-services-directory', 'edit-post', 'tools'])) {
        wp_die('You do not have permission to access this page.');
    }
}
add_action('admin_menu', 'atrest_restrict_funeral_director_access', 999);
add_action('admin_init', 'atrest_restrict_funeral_director_access');

/**
 * Filter Funeral Director Comments
 */
function atrest_filter_funeral_director_comments($query) {
    if (is_admin() && current_user_can('funeral_director') && $query->query_vars['post_type'] === 'comment') {
        $query->query_vars['post__in'] = get_posts([
            'author' => get_current_user_id(),
            'fields' => 'ids',
            'post_type' => 'any',
            'posts_per_page' => -1
        ]);
    }
}
add_action('pre_get_comments', 'atrest_filter_funeral_director_comments');

/**
 * Delete User Account
 */
function atrest_delete_user_account() {
    if (isset($_POST['user_id']) && is_user_logged_in()) {
        $current_user_id = get_current_user_id();
        $user_id = intval($_POST['user_id']);

        if ($user_id === $current_user_id) {
            require_once(ABSPATH . 'wp-admin/includes/user.php');
            $result = wp_delete_user($user_id);

            if ($result) {
                wp_send_json_success();
            } else {
                wp_send_json_error(array('message' => 'An error occurred while deleting your account.'));
            }
        } else {
            wp_send_json_error(array('message' => 'You cannot delete another user\'s account.'));
        }
    } else {
        wp_send_json_error(array('message' => 'You are not logged in.'));
    }
}
add_action('wp_ajax_delete_user_account', 'atrest_delete_user_account');

/**
 * Redirect Funeral Director After Login
 */
function atrest_redirect_funeral_director_after_login($redirect_to, $request, $user) {
    if (isset($user->roles) && is_array($user->roles)) {
        if (in_array('funeral_director', $user->roles)) {
            return home_url('/funeral-director/');
        }
    }
    return $redirect_to;
}
add_filter('login_redirect', 'atrest_redirect_funeral_director_after_login', 10, 3);

/**
 * Custom Password Reset Email
 */
function atrest_custom_password_reset_email($message, $key, $user_login, $user_data) {
    $reset_url = home_url("/password-reset/?funeral_director_reset=1&key=$key&login=" . rawurlencode($user_login));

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
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 22px;color: #858b96;font-weight: 500;padding-bottom: 32px">Password Reset</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 32px;font-weight: 400;color: #151411;line-height: 1.3em;padding-bottom: 32px">Reset your password</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.5em;padding-bottom: 32px">
                            We received a request to reset the password for your account.<br/>
                            If you didn't request it, simply ignore this email.
                        </td>
                    </tr>
                    <tr>
                        <td style="padding-bottom: 32px" align="left">
                            <a style="display: inline-block;width: 285px;padding: 17px 0;background: #802F36;font-size: 16px;font-weight: 600;font-family: Roboto, Arial, sans-serif;color: white;text-decoration: none;text-align: center;border-radius: 50px" href="<?php echo esc_url($reset_url); ?>"> RESET PASSWORD </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 20px;background: #FAFAFA;border-radius: 20px">
                            <table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td align="left" valign="top" width="40">
                                        <img style="display: block" src="<?php echo esc_url(content_url('/uploads/2025/05/24.png')); ?>" width="24" height="26" />
                                    </td>
                                    <td style="font-family: Roboto, Arial, sans-serif;font-size: 16px;line-height: 1.5em;color: #151411">
                                        If you don't see the button, copy and paste this link into your browser:<br/>
                                        <a href="<?php echo esc_url($reset_url); ?>" style="color: #802F36; word-break: break-all;"><?php echo esc_url($reset_url); ?></a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 16px;line-height: 1.5em;padding: 32px 0">
                            In case of any questions or issues, reach us via <a style="border-bottom: 1px solid #802F36;color: #802f36;text-decoration: none" href="mailto:support@atrest.ie">support@atrest.ie</a>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;line-height: 1.5em;color: #151411">Best regards,<br />At Rest</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    <?php
    return ob_get_clean();
}
add_filter('retrieve_password_message', 'atrest_custom_password_reset_email', 10, 4);

/**
 * Send Custom Email Change Notification
 */
function atrest_send_custom_email_change_notification($user_id, $old_user_data) {
    $user = get_userdata($user_id);

    // Check if email was changed
    if ($user->user_email !== $old_user_data->user_email) {
        $new_email = $user->user_email;

        $confirm_key = md5($user->user_login . time()); // Generate key
        update_user_meta($user_id, '_new_email_confirm_key', $confirm_key);
        update_user_meta($user_id, '_new_email_old', $old_user_data->user_email);
        update_user_meta($user_id, '_new_email_new', $new_email);

        $confirm_url = admin_url("profile.php?newuseremail={$confirm_key}");

        ob_start(); ?>
        <html>
        <body style="font-family: Arial; background-color: #f8f8f8; padding: 40px;">
            <table width="100%" style="max-width: 600px; margin: auto; background-color: #fff; border-radius: 8px; padding: 30px;">
                <tr>
                    <td align="left" style="padding-bottom: 20px;">
                        <img src="<?php echo esc_url($logo_url); ?>" alt="AtRest Logo" width="163" height="48">
                    </td>
                </tr>
                <tr>
                    <td style="font-size: 20px; color: #333; font-weight: bold; padding-bottom: 10px;">
                        Confirm Your Email Change
                    </td>
                </tr>
                <tr>
                    <td style="font-size: 16px; color: #555; padding-bottom: 20px;">
                        We received a request to change the email for your AtRest account.<br>
                        If this was you, please confirm the change by clicking the button below.
                    </td>
                </tr>
                <tr>
                    <td align="center" style="padding-bottom: 30px;">
                        <a href="<?php echo esc_url($confirm_url); ?>" style="background-color: #802F36; color: white; padding: 14px 28px; text-decoration: none; border-radius: 50px; display: inline-block;">
                            Confirm Email Change
                        </a>
                    </td>
                </tr>
                <tr>
                    <td style="font-size: 14px; color: #999;">
                        If you didn't request this, you can safely ignore this email.
                    </td>
                </tr>
            </table>
        </body>
        </html>
        <?php

        $body = ob_get_clean();

        wp_mail(
            $new_email,
            'Confirm your email change',
            $body
        );
    }
}
add_action('profile_update', 'atrest_send_custom_email_change_notification', 10, 2);

/**
 * Restrict Funeral Director Login
 */
function atrest_restrict_funeral_director_login($user, $password) {
    // Check if ?role=funeral_director parameter is set
    $is_funeral_director_form = isset($_GET['role']) && $_GET['role'] === 'funeral_director';

    // Get user roles
    $roles = (array) $user->roles;

    // If user is NOT funeral_director but trying to login through director form
    if (!in_array('funeral_director', $roles) && $is_funeral_director_form) {
        return new WP_Error(
            'restricted_login',
            __('This login form is only for Funeral Directors. Please use the regular login form.', 'your-text-domain')
        );
    }

    // If user is funeral_director but trying to login through regular form
    if (in_array('funeral_director', $roles) && !$is_funeral_director_form) {
        return new WP_Error(
            'restricted_login',
            __('Funeral Directors must log in using the special login link.', 'your-text-domain')
        );
    }

    return $user;
}
add_filter('wp_authenticate_user', 'atrest_restrict_funeral_director_login', 10, 2);

/**
 * Redirect Funeral Director After Reset
 */
function atrest_redirect_funeral_director_after_reset($user, $new_password) {
    // Check if user is funeral_director
    $roles = (array) $user->roles;
    
    if (in_array('funeral_director', $roles)) {
        // Redirect to director form
        wp_redirect(home_url('/log-in/?role=funeral_director'));
        exit;
    }
}
add_action('password_reset', 'atrest_redirect_funeral_director_after_reset', 10, 2);

/**
 * Check for Disallowed Words
 */
function atrest_contains_disallowed_words($text) {
    $disallowed_keys = get_option('disallowed_keys');
    if (!$disallowed_keys) {
        return false;
    }

    $keys = array_filter(array_map('trim', explode("\n", $disallowed_keys)));

    foreach ($keys as $key) {
        if ($key === '') continue;
        $pattern = '/\b' . preg_quote($key, '/') . '\b/i';
        if (preg_match($pattern, $text)) {
            return true;
        }
    }

    return false;
}

/**
 * Redirect Empty Search Query
 */
function atrest_redirect_empty_search_query() {
    if (strpos($_SERVER['REQUEST_URI'], '/practical-information/result/') !== false) {
        if (isset($_GET['query']) && trim($_GET['query']) === '') {
            wp_redirect(home_url('/practical-information/'), 301);
            exit;
        }
    }
}
add_action('template_redirect', 'atrest_redirect_empty_search_query');

/**
 * Email Validation for Ultimate Member
 */
add_action('um_submit_form_errors_hook_', function($submitted_data, $form_data) {
    $form_id = $form_data['form_id'];
    $mode = $form_data['mode'];
    $fields = maybe_unserialize($form_data['custom_fields']);
    
    foreach ($fields as $key => $array) {
        $array = apply_filters('um_get_custom_field_array', $array, $fields);
        if (empty($array['validate'])) {
            continue;
        }
        
        switch ($array['validate']) {
            case 'unique_username_or_email':
                if ($submitted_data[$key] == '') {
                    UM()->form()->add_error($key, __('You must provide a username or email', 'ultimate-member'));
                } elseif ($mode == 'register' && username_exists(sanitize_user($submitted_data[$key]))) {
                    UM()->form()->add_error($key, __('The username you entered is incorrect', 'ultimate-member'));
                } elseif ($mode == 'register' && email_exists($submitted_data[$key])) {
                    UM()->form()->add_error($key, __('The email you entered is already used.', 'ultimate-member'));
                } elseif (!UM()->validation()->safe_username($submitted_data[$key])) {
                    UM()->form()->add_error($key, __('Your username contains invalid characters', 'ultimate-member'));
                }
                break;
                
            case 'unique_email':
                $submitted_data[$key] = trim($submitted_data[$key]);
                
                if (in_array($key, array('user_email'))) {
                    if (!isset($submitted_data['user_id'])) {
                        $submitted_data['user_id'] = um_get_requested_user();
                    }
                    
                    $email_exists = email_exists($submitted_data[$key]);
                    
                    if ($submitted_data[$key] == '' && in_array($key, array('user_email'))) {
                        UM()->form()->add_error($key, __('You must provide your email', 'ultimate-member'));
                    } elseif (in_array($mode, array('register')) && $email_exists) {
                        UM()->form()->add_error($key, __('This email has already been used.', 'ultimate-member'));
                    } elseif (in_array($mode, array('profile')) && $email_exists && $email_exists != $submitted_data['user_id']) {
                        UM()->form()->add_error($key, __('This email has already been used.', 'ultimate-member'));
                    } elseif (!is_email($submitted_data[$key])) {
                        UM()->form()->add_error($key, __('The email you entered is incorrect', 'ultimate-member'));
                    } elseif (!UM()->validation()->safe_username($submitted_data[$key])) {
                        UM()->form()->add_error($key, __('Your email contains invalid characters', 'ultimate-member'));
                    }
                } else {
                    if ($submitted_data[$key] != '' && !is_email($submitted_data[$key])) {
                        UM()->form()->add_error($key, __('The email you entered is incorrect', 'ultimate-member'));
                    } elseif ($submitted_data[$key] != '' && email_exists($submitted_data[$key])) {
                        UM()->form()->add_error($key, __('This email has already been used.', 'ultimate-member'));
                    } elseif ($submitted_data[$key] != '') {
                        $users = get_users('meta_value=' . $submitted_data[$key]);
                        
                        foreach ($users as $user) {
                            if ($user->ID != $submitted_data['user_id']) {
                                UM()->form()->add_error($key, __('The email you entered is incorrect', 'ultimate-member'));
                            }
                        }
                    }
                }
                break;
        }
    }
}, 9, 2);

/**
 * Set Email Content Type to HTML
 */
add_filter('wp_mail_content_type', function() {
    return 'text/html';
});

/**
 * Disable Default Email Change Email
 */
add_filter('send_email_change_email', '__return_false'); 