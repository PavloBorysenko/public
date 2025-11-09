<?php
/**
 * User Subscriptions functionality
 * Handles user subscription management for death notices and church alerts
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Save user subscription
 */
function save_subscription() {
    if (!is_user_logged_in()) {
        wp_send_json(["success" => false, "message" => "User not logged in"]);
    }
    
    $user_id = get_current_user_id();
    $type = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : '';
    $subscriptions = get_user_meta($user_id, 'subscriptions', true) ?: [];

    if ($type === "surname") {
        $surname = isset($_POST['surname']) ? sanitize_text_field($_POST['surname']) : '';
        $county = isset($_POST['county']) ? sanitize_text_field($_POST['county']) : '';
        $town = isset($_POST['town']) ? sanitize_text_field($_POST['town']) : '';

        if (empty($surname) && empty($county) && empty($town)) {
            wp_send_json(["success" => false, "message" => "Please fill in at least one field"]);
        }

        $subscriptions[] = [
            "type" => "surname",
            "surname" => $surname,
            "county" => $county,
            "town" => $town,
            "status" => "active"
        ];
    } elseif ($type === "church") {
        $county = isset($_POST['county']) ? sanitize_text_field($_POST['county']) : '';
        $category = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : '';
        $church = isset($_POST['church']) ? sanitize_text_field($_POST['church']) : '';

        if (empty($county) || empty($category) || empty($church)) {
            wp_send_json(["success" => false, "message" => "Please fill in all fields"]);
        }

        $subscriptions[] = [
            "type" => "church",
            "county" => $county,
            "category" => $category,
            "church" => $church,
            "status" => "active"
        ];
    } else {
        wp_send_json(["success" => false, "message" => "Invalid request"]);
    }

    update_user_meta($user_id, 'subscriptions', $subscriptions);
    wp_send_json(["success" => true, "message" => "Subscription saved"]);
}

// Register AJAX actions for save_subscription
add_action('wp_ajax_save_subscription', 'save_subscription');
add_action('wp_ajax_nopriv_save_subscription', 'save_subscription');

/**
 * Display user subscriptions shortcode
 */
function display_user_subscriptions() {
    if (!is_user_logged_in()) {
        return do_shortcode('[breakdance_block blockId=2780]');
    }

    $user_id = get_current_user_id();
    $subscriptions = get_user_meta($user_id, 'subscriptions', true);

    if (!$subscriptions || !is_array($subscriptions) || empty($subscriptions)) {
        return do_shortcode('[breakdance_block blockId=2780]');
    }

    ob_start(); ?>
    <div id="user-subscriptions">
        <ul class="alert__grid">
            <?php foreach ($subscriptions as $index => $sub) : ?>
                <li class="alert__item">
                    <div class="alert__heading">
    <?php
    if ($sub['type'] === "church") {
        echo 'CHURCH';
    } else {
        echo 'SURNAME / LOCATION';
    }
    ?>
</div>

                    <?php if ($sub['type'] === "surname") : ?>
                        <div class="alert__descr">
                            <?php if (!empty($sub['surname'])) : ?>
                                <span>Surname</span>
                                <span><?php echo esc_html($sub['surname']); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="alert__descr">
                            <?php if (!empty($sub['county'])) : ?>
                                <span>County</span>
                                <span><?php echo esc_html($sub['county']); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="alert__descr">
                            <?php if (!empty($sub['town'])) : ?>
                                <span>Town</span>
                                <span><?php echo esc_html($sub['town']); ?></span>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($sub['type'] === "church") : ?>
					
						<div class="alert__descr">
                            <span>Church</span>
                            <span><?php echo esc_html($sub['church']); ?></span>
                        </div>
                        <div class="alert__descr">
                            <span>County</span>
                            <span><?php echo esc_html($sub['county']); ?></span>
                        </div>
                        <div class="alert__descr">
                            <span>Denomination</span>
                            <span><?php echo esc_html($sub['category']); ?></span>
                        </div>
                        
                    <?php else : ?>
                        <div class="alert__descr">
                            <span>Invalid subscription data</span>
                        </div>
                    <?php endif; ?>

                    <button class="pause-alert <?php echo ($sub['status'] === 'active') ? 'active-pause' : 'paused'; ?>" 
                            data-index="<?php echo esc_attr($index); ?>"
                            data-popup-trigger="pause-popup">
                        <?php echo ($sub['status'] === 'active') ? 'Pause' : 'Resume'; ?>
                    </button>
                    <button class="delete-alert" 
                            data-index="<?php echo esc_attr($index); ?>"
                            data-popup-trigger="delete-popup">
                        Delete
                    </button>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php 
    return ob_get_clean();
}

// Register shortcode
add_shortcode('user_subscriptions', 'display_user_subscriptions');

/**
 * Update subscription status (pause/resume/delete)
 */
function update_subscription_status() {
    if (!is_user_logged_in()) {
        wp_send_json(["success" => false, "message" => "User not logged in"]);
    }

    if (!isset($_POST['index'], $_POST['status_action'], $_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], 'update_subscription_status')) {
        wp_send_json(["success" => false, "message" => "Invalid request"]);
    }

    $user_id = get_current_user_id();
    $subscriptions = get_user_meta($user_id, 'subscriptions', true);
    
    if (!$subscriptions || !is_array($subscriptions)) {
        wp_send_json(["success" => false, "message" => "No subscriptions found"]);
    }

    $index = intval($_POST['index']);
    $action = sanitize_text_field($_POST['status_action']);

    if (!isset($subscriptions[$index])) {
        wp_send_json(["success" => false, "message" => "Invalid subscription"]);
    }

    if ($action === "toggle") {
        $subscriptions[$index]['status'] = ($subscriptions[$index]['status'] === 'active') ? 'paused' : 'active';
        update_user_meta($user_id, 'subscriptions', $subscriptions);
        wp_send_json(["success" => true, "message" => "Subscription updated", "new_status" => $subscriptions[$index]['status']]);
    } elseif ($action === "delete") {
        array_splice($subscriptions, $index, 1);
        update_user_meta($user_id, 'subscriptions', $subscriptions);
        wp_send_json(["success" => true, "message" => "Subscription deleted"]);
    }
}

// Register AJAX action for update_subscription_status
add_action('wp_ajax_update_subscription_status', 'update_subscription_status');

/**
 * Enqueue subscription inline script for frontend functionality
 */
function enqueue_subscription_inline_script() {
    if (!is_user_logged_in()) return;

    $ajax_url = admin_url('admin-ajax.php');
    $nonce = wp_create_nonce('update_subscription_status');

    echo <<<JS
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.body.addEventListener('click', function (event) {
        const pauseButton = event.target.closest('.pause-alert'); 
        const deleteButton = event.target.closest('.delete-alert');

        if (pauseButton) {
            event.preventDefault();
            const index = pauseButton.dataset.index;
            const isPaused = pauseButton.classList.contains('paused');

            if (isPaused) {
                updateSubscriptionStatus(index, 'toggle');
            } else {
                sessionStorage.setItem('subscriptionAction', 'toggle');
                sessionStorage.setItem('subscriptionIndex', index);
                const popupTrigger = pauseButton.dataset.popupTrigger;
                const popup = document.querySelector(`[data-popup-trigger="\${popupTrigger}"]`);
                if (popup) popup.click();
            }
        }

        if (deleteButton) {
            event.preventDefault();
            const index = deleteButton.dataset.index;
            sessionStorage.setItem('subscriptionAction', 'delete');
            sessionStorage.setItem('subscriptionIndex', index);
            const popupTrigger = deleteButton.dataset.popupTrigger;
            const popup = document.querySelector(`[data-popup-trigger="\${popupTrigger}"]`);
            if (popup) popup.click();
        }
    });

    document.body.addEventListener('click', function (event) {
        const popupActionButton = event.target.closest("[data-popup-trigger='pause-popup'] > a, [data-popup-trigger='delete-popup'] > a");

        if (popupActionButton) {
            event.preventDefault();
            const action = sessionStorage.getItem('subscriptionAction');
            const index = sessionStorage.getItem('subscriptionIndex');

            if (!action || index === null) return;

            updateSubscriptionStatus(index, action);
        }
    });

    function updateSubscriptionStatus(index, action) {
        // Show preloader
        const preloader = document.querySelector('.is--preloader');
        if (preloader) {
            preloader.classList.add('visible');
        }

        fetch('{$ajax_url}', {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: new URLSearchParams({
                action: 'update_subscription_status',
                index: index,
                status_action: action,
                _wpnonce: '{$nonce}'
            }),
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Set appropriate message based on action
                let message = '';
                if (action === 'delete') {
                    message = 'Alert deleted successfully!';
                } else if (action === 'toggle') {
                    message = data.new_status === 'active' ? 'Alert resumed successfully!' : 'Alert paused successfully!';
                }
                
                // Save message to sessionStorage for after reload
                sessionStorage.setItem('show_alert', message);
                location.reload();
            } else {
                alert(data.message);
            }

            sessionStorage.removeItem('subscriptionAction');
            sessionStorage.removeItem('subscriptionIndex');
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred, please try again later.');
        })
        .finally(() => {
            // Hide preloader
            if (preloader) {
                preloader.classList.remove('visible');
            }
        });
    }
});
</script>
JS;
}

// Add script to footer
add_action('wp_footer', 'enqueue_subscription_inline_script');

/**
 * Send death notice email notifications when a new death notice is created
 */
function send_death_notice_email_on_creation($post_id) {
    // Only process death-notices post type
    if (get_post_type($post_id) !== 'death-notices') {
        return;
    }
    
    // Only process published posts
    $post = get_post($post_id);
    if (!$post || $post->post_status !== 'publish') {
        return;
    }
    
    // Prevent duplicate processing
    $processed_key = 'death_notice_notifications_sent_' . $post_id;
    if (get_post_meta($post_id, $processed_key, true)) {
        return;
    }
    
    // Skip autosave
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    // Get all users with subscriptions
    $users = get_users(['fields' => ['ID', 'user_email']]);
    
    // Per-user dedup within this run: ensure at most one email per user
    $emailed_user_ids = [];

    $sent_for_post = 0;
    foreach ($users as $user) {
        $subscriptions = get_user_meta($user->ID, 'subscriptions', true);
        
        if (!$subscriptions || !is_array($subscriptions)) {
            continue;
        }
        
        foreach ($subscriptions as $index => $sub) {
            if ($sub['status'] !== 'active') {
                continue;
            }
            
            $should_send_email = false;
            $matching_data = null;
            
            if ($sub['type'] === 'surname') {
                // Check surname/location criteria
                $result = check_surname_criteria($post_id, $sub);
                $should_send_email = $result['matched'];
                $matching_data = $result['matched'] ? $result : null;
            } elseif ($sub['type'] === 'church') {
                // Check church criteria
                $should_send_email = check_church_criteria($post_id, $sub);
            }
            
            if ($should_send_email) {
                if (isset($emailed_user_ids[$user->ID])) {
                    // Already emailed this user for this post in this run; skip duplicates
                    continue;
                }
                send_death_notice_email($user, $sub, $post_id, $matching_data);
                $emailed_user_ids[$user->ID] = true;
                $sent_for_post++;
            }
        }
    }
    
    // Mark as processed to prevent duplicate notifications
    update_post_meta($post_id, $processed_key, 1);
}

// Also trigger notifications when an admin publishes a DN via CMS (draft -> publish)
// Schedule delayed notification on publish to ensure ACF fields are saved
add_action('transition_post_status', function($new_status, $old_status, $post) {
    if ($new_status === 'publish' && $old_status !== 'publish' && $post && $post->post_type === 'death-notices') {
        if (!wp_next_scheduled('atrest_send_dn_notifications_event', [$post->ID])) {
            wp_schedule_single_event(time() + 5, 'atrest_send_dn_notifications_event', [$post->ID]);
        }
    }
}, 10, 3);

add_action('atrest_send_dn_notifications_event', function($post_id) {
    if (function_exists('send_death_notice_email_on_creation')) {
        send_death_notice_email_on_creation($post_id);
    }
});

/**
 * Send alerts when a published death notice is updated
 */
function send_death_notice_email_on_update($post_id) {
    // Only process death-notices post type
    if (get_post_type($post_id) !== 'death-notices') {
        return;
    }
    
    // Only process published posts
    $post = get_post($post_id);
    if (!$post || $post->post_status !== 'publish') {
        return;
    }
    
    // Skip autosave
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    // Check if this is an update (not a new post)
    // Post is considered "new" if created less than 10 seconds ago
    $post_date = strtotime($post->post_date);
    $current_time = time();
    $is_new_post = ($current_time - $post_date) < 10;
    
    // Skip new posts (they are handled by send_death_notice_email_on_creation)
    if ($is_new_post) {
        return;
    }
    
    // This is an update of existing post, check if we should send alerts
    
    // Prevent duplicate alerts within 1 hour
    $last_alert_time = get_post_meta($post_id, 'death_notice_last_alert_sent', true);
    
    if ($last_alert_time && ($current_time - $last_alert_time) < 3600) {
        // Less than 1 hour since last alert, skip
        return;
    }
    
    // Get all users with subscriptions
    $users = get_users(['fields' => ['ID', 'user_email']]);
    
    // Per-user dedup within this run: ensure at most one email per user
    $emailed_user_ids = [];
    $sent_any_email = false;

    foreach ($users as $user) {
        $subscriptions = get_user_meta($user->ID, 'subscriptions', true);
        
        if (!$subscriptions || !is_array($subscriptions)) {
            continue;
        }
        
        foreach ($subscriptions as $index => $sub) {
            if ($sub['status'] !== 'active') {
                continue;
            }
            
            $should_send_email = false;
            $matching_data = null;
            
            if ($sub['type'] === 'surname') {
                // Check surname/location criteria
                $result = check_surname_criteria($post_id, $sub);
                $should_send_email = $result['matched'];
                $matching_data = $result['matched'] ? $result : null;
            } elseif ($sub['type'] === 'church') {
                // Check church criteria
                $should_send_email = check_church_criteria($post_id, $sub);
            }
            
            if ($should_send_email) {
                if (isset($emailed_user_ids[$user->ID])) {
                    // Already emailed this user for this post in this run; skip duplicates
                    continue;
                }
                send_death_notice_email($user, $sub, $post_id, $matching_data);
                $emailed_user_ids[$user->ID] = true;
                $sent_any_email = true;
            }
        }
    }
    
    // Update last alert time if we sent any emails
    if ($sent_any_email) {
        update_post_meta($post_id, 'death_notice_last_alert_sent', $current_time);
    }
}

// Trigger alerts on save_post for already published posts
add_action('save_post', 'send_death_notice_email_on_update', 20, 1);

/**
 * Check if a death notice matches surname/location subscription criteria
 */
function check_surname_criteria($post_id, $subscription) {
    // Get ACF fields from the death notice using exact field names
    $surname = strtolower(get_field('surname', $post_id) ?: '');
    $county = strtolower(get_field('select-county', $post_id) ?: '');
    $town = strtolower(trim(preg_replace('/\s+/', ' ', get_field('select-town', $post_id) ?: '')));

    // Check additional addresses
    $additional_addresses = get_field('additional_address', $post_id);
    if ($additional_addresses && is_array($additional_addresses)) {
        foreach ($additional_addresses as $index => $address) {
            $additional_county = strtolower($address['additional_address_county'] ?: '');
            $additional_town = strtolower(trim(preg_replace('/\s+/', ' ', $address['additional_address_town'] ?: '')));
            
            if (check_location_match($subscription, $surname, $additional_county, $additional_town)) {
                // Return the matching address data
                return [
                    'matched' => true,
                    'surname' => get_field('surname', $post_id),
                    'county' => $address['additional_address_county'],
                    'town' => $address['additional_address_town']
                ];
            }
        }
    }
    
    // Check main address
    if (check_location_match($subscription, $surname, $county, $town)) {
        // Return the main address data
        return [
            'matched' => true,
            'surname' => get_field('surname', $post_id),
            'county' => get_field('select-county', $post_id),
            'town' => get_field('select-town', $post_id)
        ];
    }
    
    return ['matched' => false];
}

/**
 * Check if a death notice matches church subscription criteria
 */
function check_church_criteria($post_id, $subscription) {
    // Get ACF fields from the death notice using exact field names
    $church_county = strtolower(trim(preg_replace('/\s+/', ' ', get_field('select_church_county', $post_id) ?: '')));
    $church_category = strtolower(trim(preg_replace('/\s+/', ' ', get_field('select_church_category', $post_id) ?: '')));
    $church = strtolower(trim(preg_replace('/\s+/', ' ', get_field('select_church', $post_id) ?: '')));
    
    
    // Check additional churches
    $additional_churches = get_field('additional_churches', $post_id);
    if ($additional_churches && is_array($additional_churches)) {
        foreach ($additional_churches as $index => $church_data) {
            $additional_church_county = strtolower(trim(preg_replace('/\s+/', ' ', $church_data['additional_select_church_county'] ?: '')));
            $additional_church_category = strtolower(trim(preg_replace('/\s+/', ' ', $church_data['additional_select_church_category'] ?: '')));
            $additional_church = strtolower(trim(preg_replace('/\s+/', ' ', $church_data['additional_select_church'] ?: '')));
            
            if (check_church_match($subscription, $additional_church_county, $additional_church_category, $additional_church)) {
                return true;
            }
        }
    }
    
    // Check main church
    if (check_church_match($subscription, $church_county, $church_category, $church)) {
        return true;
    }
    
    return false;
}

/**
 * Check if location data matches subscription criteria
 */
function check_location_match($subscription, $surname, $county, $town) {
    $sub_surname = strtolower(trim(preg_replace('/\s+/', ' ', $subscription['surname'] ?: '')));
    $sub_county = strtolower(trim(preg_replace('/\s+/', ' ', $subscription['county'] ?: '')));
    $sub_town = strtolower(trim(preg_replace('/\s+/', ' ', $subscription['town'] ?: '')));
    
    // Check if filled fields match
    // If field is empty in subscription, it's not checked (acts as wildcard)
    // If field is filled in subscription, it MUST match the death notice
    $surname_match = empty($sub_surname) || $surname === $sub_surname;
    $county_match = empty($sub_county) || $county === $sub_county;
    $town_match = empty($sub_town) || $town === $sub_town;
    
    // At least one field must be filled in subscription
    $has_criteria = !empty($sub_surname) || !empty($sub_county) || !empty($sub_town);
    
    // All filled fields must match
    $result = $has_criteria && $surname_match && $county_match && $town_match;
    
    return $result;
}

/**
 * Check if church data matches subscription criteria
 */
function check_church_match($subscription, $county, $category, $church) {
    $sub_county = strtolower(trim(preg_replace('/\s+/', ' ', $subscription['county'] ?: '')));
    $sub_category = strtolower(trim(preg_replace('/\s+/', ' ', $subscription['category'] ?: '')));
    $sub_church = strtolower(trim(preg_replace('/\s+/', ' ', $subscription['church'] ?: '')));
    
    // All church fields must match
    $county_match = $county === $sub_county;
    $category_match = $category === $sub_category;
    $church_match = $church === $sub_church;
    
    
    return $county_match && $category_match && $church_match;
}

/**
 * Send death notice email to user
 */
function send_death_notice_email($user, $subscription, $post_id, $matching_data = null) {
    
    // Link to the specific death notice
    $url = get_permalink($post_id);
    
    // Build search criteria for email text
    if ($subscription['type'] === 'surname') {
        $matching_criteria = [];

        $sub_surname = isset($subscription['surname']) ? trim($subscription['surname']) : '';
        $sub_county  = isset($subscription['county']) ? trim($subscription['county']) : '';
        $sub_town    = isset($subscription['town']) ? trim($subscription['town']) : '';

        // Emphasize location first in criteria
        if ($sub_county !== '') {
            $matching_criteria[] = $sub_county;
        }
        if ($sub_town !== '') {
            $matching_criteria[] = $sub_town;
        }
        if ($sub_surname !== '') {
            $matching_criteria[] = $sub_surname;
        }

        // If county-only alert, make the emphasis explicit
        $is_county_only = ($sub_county !== '' && $sub_surname === '' && $sub_town === '');
        if ($is_county_only) {
            $search_criteria = $sub_county;
        } else {
            $search_criteria = implode(', ', $matching_criteria);
        }
        
    } else {
        // Church subscription
        $search_criteria = $subscription['church'] . ', ' . $subscription['county'];
    }
    
    // Subject: if county-only alert, emphasize county wording
    if (isset($subscription['type']) && $subscription['type'] === 'surname') {
        $sub_surname = isset($subscription['surname']) ? trim($subscription['surname']) : '';
        $sub_county  = isset($subscription['county']) ? trim($subscription['county']) : '';
        $sub_town    = isset($subscription['town']) ? trim($subscription['town']) : '';
        $is_county_only = ($sub_county !== '' && $sub_surname === '' && $sub_town === '');
        if ($is_county_only) {
            $subject = sprintf('New death notice matches your search criteria for county: "%s"', $search_criteria);
        } else {
            // Surname/town or surname-only – generic criteria without county label
            $subject = sprintf('New death notice matches your search criteria for "%s"', $search_criteria);
        }
    } else {
        // Church subscription – show combined criteria without county label
        $subject = sprintf('New death notice matches your search criteria for "%s"', $search_criteria);
    }
    
    // Get logo from ACF options
    $logo = get_field('logotype', 'option');
    $logo_url = is_array($logo) ? $logo['url'] : $logo;
    if (!$logo_url) $logo_url = content_url('/uploads/2025/03/AtRest-logo.jpg');
    
    $message = sprintf(
        '<table role="presentation" border="0" width="100%%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
            <tbody>
            <tr>
            <td style="padding: 56px 20px" align="center">
                <table style="max-width: 662px" role="presentation" border="0" width="100%%" cellspacing="0" cellpadding="0">
                    <tbody>
                    <tr>
                        <td style="padding-bottom: 24px" align="left">
                            <img style="display: block" src="%s" alt="Logo" width="163" height="48" />
                        </td>
                    </tr>
                    </tbody>
                </table>
                <table style="max-width: 662px;background-color: #ffffff;border-radius: 8px;padding: 32px" role="presentation" border="0" width="100%%" cellspacing="0" cellpadding="0">
                    <tbody>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 22px;color: #858b96;font-weight: 500;padding-bottom: 32px">
                            %s
                        </td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.5em;padding-bottom: 32px">
                            To manage your alerts go to My Email Alerts (including deleting, pausing or adding new alerts)
                        </td>
                    </tr>
                    <tr>
                        <td style="padding-bottom: 32px" align="left">
                            <a style="display: inline-block;width: 285px;padding: 17px 0;background: #802F36;font-size: 16px;font-weight: 600;font-family: Roboto, Arial, sans-serif;color: white;text-decoration: none;text-align: center;border-radius: 50px" href="%s"> View Death Notice </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 16px;line-height: 1.5em;padding: 32px 0">
                            If you have any questions, contact us at 
                            <a style="border-bottom: 1px solid #802F36;color: #802f36;text-decoration: none" href="mailto:support@atrest.ie">support@atrest.ie</a>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;line-height: 1.5em;color: #151411">
                            Best regards,<br />At Rest
                        </td>
                    </tr>
                    </tbody>
                </table>
            </td>
            </tr>
            </tbody>
        </table>',
        // Logo URL
        esc_url($logo_url),
        // Heading text: emphasize county-only wording if applicable
        (isset($subscription['type']) && $subscription['type'] === 'surname' && isset($sub_county) && $sub_county !== '' && isset($sub_surname) && $sub_surname === '' && isset($sub_town) && $sub_town === '')
            ? esc_html(sprintf('New death notice matches your search criteria for county: "%s".', $search_criteria))
            : esc_html(sprintf('New death notice matches your search criteria for "%s".', $search_criteria)),
        esc_url($url)
    );
    
    $headers = ['Content-Type: text/html; charset=UTF-8'];
    
    $mail_sent = wp_mail($user->user_email, $subject, $message, $headers);
}

// Function is now called directly from handle_create_death_notice after ACF fields are saved


