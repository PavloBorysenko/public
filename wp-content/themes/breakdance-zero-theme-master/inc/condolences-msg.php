<?php
// cr-21
add_filter('acf/update_value/name=related_family_notices', function($value, $post_id, $field) {
    // $value — this is the family notice object(s), $post_id — this is the ID of the death notice
    if (empty($value)) {
        return $value;
    }
    $family_notices = is_array($value) ? $value : [$value];
    $users = get_users([
        'meta_key' => 'death_notices_bookmarks',
        'fields' => ['ID', 'user_email', 'first_name']
    ]);
    $notified_users = [];
    foreach ($users as $user) {
        $bookmarks = get_user_meta($user->ID, 'death_notices_bookmarks', true);
        if (is_array($bookmarks) && in_array($post_id, $bookmarks)) {
            foreach ($family_notices as $family_notice_id) {
                $result = send_family_notice_update_email($user, $post_id, $family_notice_id);
                $notified_users[] = $user->user_email . ' (FN: ' . $family_notice_id . ')';
            }
        }
    }
    return $value;
}, 10, 3);
function send_family_notice_update_email($user, $death_notice_id, $family_notice_id) {
    $deceased_name = get_the_title($death_notice_id);
    $first_name = get_user_meta($user->ID, 'first_name', true);
    $user_name = $first_name ?: 'User';
    $family_notice_link = get_permalink($family_notice_id);

    $subject = "Updates to {$deceased_name} Death Notice";

    $unsubscribe_link = site_url('/unsubscribe/?unsubscribe=1&post_id=' . $death_notice_id . '&email=' . urlencode($user->user_email));

    // Get logo from ACF options
    $logo = get_field('logotype', 'option');
    $logo_url = is_array($logo) ? $logo['url'] : $logo;
    if (!$logo_url) $logo_url = content_url('/uploads/2025/03/AtRest-logo.jpg');

    $message = '
    <table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
        <tbody>
            <tr>
                <td style="padding: 56px 20px;" align="center">
                    <table style="max-width: 662px;" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                        <tbody>
                            <tr>
                                <td style="padding-bottom: 24px;" align="left">
                                    <img style="display: block;" src="' . esc_url($logo_url) . '" alt="Logo" width="163" height="48" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <table style="max-width: 662px; background-color: #ffffff; border-radius: 8px; padding: 32px;" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                        <tbody>
                            <tr>
                                <td style="font-family: Roboto, Arial, sans-serif; font-size: 22px; color: #858b96; font-weight: 500; padding-bottom: 32px;">
                                    Updates to ' . esc_html($deceased_name) . ' Death Notice
                                </td>
                            </tr>
                            <tr>
                                <td style="font-family: Roboto, Arial, sans-serif; font-size: 32px; font-weight: 400; color: #151411; line-height: 1.3em; padding-bottom: 32px;">
                                    Dear ' . esc_html($user_name) . ',
                                </td>
                            </tr>
                            <tr>
                                <td style="font-family: Roboto, Arial, sans-serif; font-size: 18px; color: #151411; line-height: 1.5em; padding-bottom: 32px;">
                                    We wanted to let you know that a family notice has been published for ' . esc_html($deceased_name) . ', whom you previously followed.
                                </td>
                            </tr>
                            <tr>
                                <td style="font-family: Roboto, Arial, sans-serif; font-size: 18px; color: #151411; line-height: 1.5em; padding-bottom: 32px;">
                                    You can view the notice by clicking the link below:
                                </td>
                            </tr>
                            <tr>
                                <td style="padding-bottom: 32px;" align="left">
                                    <a style="display: inline-block; width: 285px; padding: 17px 0; background: #802F36; font-size: 16px; font-weight: 600; font-family: Roboto, Arial, sans-serif; color: white; text-decoration: none; text-align: center; border-radius: 50px;" href="' . esc_url($family_notice_link) . '"> VIEW FAMILY NOTICE </a>
                                </td>
                            </tr>
                            <tr>
                                <td style="font-family: Roboto, Arial, sans-serif; font-size: 16px; line-height: 1.5em; padding: 0px 0;">
                                    If you no longer wish to receive these updates, you can manage your notification preferences <a style="border-bottom: 1px solid #802F36; color: inherit; font-weight: bold; text-decoration: none;" href="' . esc_url($unsubscribe_link) . '">here</a>.
                                </td>
                            </tr>
                            <tr>
                                <td style="font-family: Roboto, Arial, sans-serif; font-size: 16px; line-height: 1.5em; padding: 32px 0;">
                                    In case of any questions or issues, reach us via <a style="border-bottom: 1px solid #0059A7; color: #0059A7; text-decoration: none;" href="mailto:support@atrest.ie"> support@atrest.ie </a>
                                </td>
                            </tr>
                            <tr>
                                <td style="font-family: Roboto, Arial, sans-serif; font-size: 18px; line-height: 1.5em; color: #151411;">
                                    Best regards,<br />At Rest
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>';

    $result = wp_mail($user->user_email, $subject, $message, ['Content-Type: text/html; charset=UTF-8']);
    if (!$result) {
        error_log("[send_family_notice_update_email] Failed to send email to {$user->user_email} (death_notice_id: $death_notice_id, family_notice_id: $family_notice_id)");
    }
    return $result;
}


// CR-23 Notify registered users about condolence publication status and log the event
function notify_user_condolence_status($user_email, $user_name, $comment_id, $post_id, $published) {
    // Get first name if possible
    $first_name = $user_name;
    if (strpos($user_name, ' ') !== false) {
        $first_name = explode(' ', $user_name)[0];
    }
    $death_notice_link = get_permalink($post_id);
    $subject = $published
        ? 'Your condolence has been published'
        : 'Your condolence has not been published';
    $heading = $published
        ? 'Your condolence has been published'
        : 'Your condolence has not been published';
    $button_text = 'VIEW DEATH NOTICE';
    $button_url = esc_url($death_notice_link);
    if ($published) {
        $body = '<p>Thank you for submitting your condolence message.</p><p>We’re pleased to let you know that your message has been successfully published and is now visible on the Death Notice page.</p>';
    } else {
        $body = '<p>We appreciate your effort to submit a condolence message.<br />Unfortunately, we were unable to publish it.</p><p>If you believe this is a mistake or need assistance, feel free to contact our support team.</p>';
    }
    $message = '
    <table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
        <tbody>
            <tr>
                <td style="padding: 56px 20px;" align="center">
                    <table style="max-width: 662px;" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                        <tbody>
                            <tr>
                                <td style="padding-bottom: 24px;" align="left">
                                    <img style="display: block;" src="' . esc_url($logo_url) . '" alt="Logo" width="163" height="48" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <table style="max-width: 662px; background-color: #ffffff; border-radius: 8px; padding: 32px;" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                        <tbody>
                            <tr>
                                <td style="font-family: Roboto, Arial, sans-serif; font-size: 22px; color: #858b96; font-weight: 500; padding-bottom: 32px;">' . esc_html($heading) . '</td>
                            </tr>
                            <tr>
                                <td style="font-family: Roboto, Arial, sans-serif; font-size: 32px; font-weight: 400; color: #151411; line-height: 1.3em; padding-bottom: 32px;">Dear ' . esc_html($first_name) . ',</td>
                            </tr>
                            <tr>
                                <td style="font-family: Roboto, Arial, sans-serif; font-size: 18px; color: #151411; line-height: 1.5em; padding-bottom: 32px;">' . $body . '</td>
                            </tr>
                            <tr>
                                <td style="padding-bottom: 32px;" align="left">
                                    <a style="display: inline-block; width: 285px; padding: 17px 0; background: #802F36; font-size: 16px; font-weight: 600; font-family: Roboto, Arial, sans-serif; color: white; text-decoration: none; text-align: center; border-radius: 50px;" href="' . $button_url . '">' . esc_html($button_text) . '</a>
                                </td>
                            </tr>
                            <tr>
                                <td style="font-family: Roboto, Arial, sans-serif; font-size: 16px; line-height: 1.5em; padding: 0px 0;">
                                    In case of any questions or issues, reach us via <a style="border-bottom: 1px solid #0059A7; color: #0059A7; text-decoration: none;" href="mailto:support@atrest.ie">support@atrest.ie</a>
                                </td>
                            </tr>
                            <tr>
                                <td style="font-family: Roboto, Arial, sans-serif; font-size: 18px; line-height: 1.5em; color: #151411; padding-top: 32px;">
                                    Best regards,<br />At Rest
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>';
    $headers = array('Content-Type: text/html; charset=UTF-8');
    wp_mail($user_email, $subject, $message, $headers);
}

// Hook for condolence notification after comment is inserted (covers guests and logged-in users)
function maybe_notify_condolence_user($comment_id, $comment_data, $published) {
    $email = '';
    $name = '';
    if (is_user_logged_in()) {
        $current_user = wp_get_current_user();
        $email = $current_user && !empty($current_user->user_email) ? $current_user->user_email : '';
        $name = $current_user ? ($current_user->display_name ? $current_user->display_name : $current_user->user_login) : '';
    } else {
        // guest commenter data
        $email = !empty($comment_data['comment_author_email']) ? sanitize_email($comment_data['comment_author_email']) : '';
        $name = !empty($comment_data['comment_author']) ? sanitize_text_field($comment_data['comment_author']) : '';
    }
    if (empty($email)) {
        return;
    }
    notify_user_condolence_status(
        $email,
        $name ?: 'User',
        $comment_id,
        isset($comment_data['comment_post_ID']) ? intval($comment_data['comment_post_ID']) : 0,
        $published
    );
}

// Hook into comment status transitions to notify registered users about condolence publication status
add_action('transition_comment_status', function($new_status, $old_status, $comment) {
    // Only notify on publish/unpublish transitions
    if ($new_status === $old_status) {
        return;
    }
    // Only for comments on death-notices
    $post_id = $comment->comment_post_ID;
    $post_type = get_post_type($post_id);
    if ($post_type !== 'death-notices') {
        return;
    }
    // Only for registered users (author is user ID, not just a name)
    $user_id = $comment->user_id;
    if (!$user_id) {
        return;
    }
    $user = get_userdata($user_id);
    if (!$user || empty($user->user_email)) {
        return;
    }
    // Determine if published or not
    $published = ($new_status === 'approved');
    notify_user_condolence_status(
        $user->user_email,
        $user->display_name ? $user->display_name : $user->user_login,
        $comment->comment_ID,
        $post_id,
        $published
    );
}, 10, 3);