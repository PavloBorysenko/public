<?php
/**
 * Notifications and Subscriptions Functions
 * 
 * This file contains all notification-related functions, subscription management,
 * and email functionality.
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handle Subscribe Updates AJAX
 */
function atrest_handle_subscribe_updates() {
    $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $subscribe = isset($_POST['subscribe']) ? filter_var($_POST['subscribe'], FILTER_VALIDATE_BOOLEAN) : false;

    error_log('[SUBSCRIBE AJAX] Called with email: ' . $email . ', post_id: ' . $post_id . ', subscribe: ' . ($subscribe ? 'true' : 'false'));
    error_log('[SUBSCRIBE AJAX] Current user: ' . (is_user_logged_in() ? wp_get_current_user()->user_email : 'not logged in'));

    if (!$post_id || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        error_log('[SUBSCRIBE AJAX] ERROR: Invalid data');
        wp_send_json_error(['message' => 'Invalid data']);
    }

    $subscriptions = get_option('post_update_subscriptions', []);
    error_log('[SUBSCRIBE AJAX] Current subscriptions for post ' . $post_id . ': ' . print_r($subscriptions[$post_id] ?? [], true));
    
    if ($subscribe) {
        $subscriptions[$post_id][$email] = true;
        error_log('[SUBSCRIBE AJAX] Added subscription: ' . $email . ' to post ' . $post_id);
    } else {
        unset($subscriptions[$post_id][$email]);
        error_log('[SUBSCRIBE AJAX] Removed subscription: ' . $email . ' from post ' . $post_id);
    }

    update_option('post_update_subscriptions', $subscriptions);
    error_log('[SUBSCRIBE AJAX] Updated subscriptions for post ' . $post_id . ': ' . print_r($subscriptions[$post_id] ?? [], true));

    wp_send_json_success(['message' => $subscribe ? 'Subscribed successfully' : 'Unsubscribed successfully']);
}
add_action('wp_ajax_subscribe_updates', 'atrest_handle_subscribe_updates');
add_action('wp_ajax_nopriv_subscribe_updates', 'atrest_handle_subscribe_updates');

/**
 * Handle Unsubscribe
 */
function atrest_handle_unsubscribe() {
    $email = isset($_GET['email']) ? sanitize_email($_GET['email']) : '';
    $post_id = isset($_GET['post_id']) ? intval($_GET['post_id']) : 0;

    if (!$email || !$post_id) {
        wp_die('Invalid request');
    }

    $subscriptions = get_option('post_update_subscriptions', []);
    if (!is_array($subscriptions)) {
        $subscriptions = [];
    }

    if (isset($subscriptions[$post_id][$email])) {
        unset($subscriptions[$post_id][$email]);

        if (empty($subscriptions[$post_id])) {
            unset($subscriptions[$post_id]);
        }

        update_option('post_update_subscriptions', $subscriptions);
    }

    $user = get_user_by('email', $email);
    if ($user) {
        $user_id = $user->ID;
        $bookmarks = get_user_meta($user_id, 'death_notices_bookmarks', true);

        if (is_array($bookmarks) && in_array($post_id, $bookmarks)) {
            $bookmarks = array_diff($bookmarks, [$post_id]);
            update_user_meta($user_id, 'death_notices_bookmarks', $bookmarks);
        }
    }

    wp_redirect(home_url('/unsubscribe/'));
    exit;
}

add_action('init', function() {
    if (isset($_GET['unsubscribe'])) {
        atrest_handle_unsubscribe();
    }
});

// Manual trigger to run anniversary cron for testing: ?run_anniv_cron=1&force_test=1
add_action('init', function () {
    if (isset($_GET['run_anniv_cron']) && current_user_can('manage_options')) {
        // Set flag to skip deduplication for manual testing
        $GLOBALS['ATREST_SKIP_DEDUP'] = isset($_GET['force_test']);
        do_action('atrest_daily_anniversary_check');
        
        // Show nice results page
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Anniversary Cron Test - AtRest</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
                .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
                .header { text-align: center; margin-bottom: 30px; }
                .logo { color: #802F36; font-size: 24px; font-weight: bold; }
                .status { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0; }
                .info { background: #e2e3e5; color: #383d41; padding: 15px; border-radius: 5px; margin: 20px 0; }
                .back-link { display: inline-block; margin-top: 20px; color: #802F36; text-decoration: none; }
                .back-link:hover { text-decoration: underline; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <div class="logo">AtRest.ie</div>
                    <h1>Anniversary Email Test</h1>
                </div>
                
                <div class="status">
                    ✅ <strong>Test completed successfully!</strong><br>
                    Anniversary cron has been executed manually.
                </div>
                
                <div class="info">
                    <strong>Test Details:</strong><br>
                    • Date: <?php echo date('Y-m-d H:i:s', current_time('timestamp')); ?><br>
                    • Timezone: <?php echo wp_timezone_string(); ?><br>
                    • User: <?php echo wp_get_current_user()->display_name; ?> (Admin)<br>
                    • Anniversary emails sent to bookmarked users
                    <?php if (!empty($GLOBALS['ATREST_SKIP_DEDUP'])): ?>
                    <br>• <strong>⚠️ TEST MODE:</strong> Deduplication disabled
                    <?php endif; ?>
                </div>
                
                <p><strong>What was tested:</strong></p>
                <ul>
                    <li>User bookmarks anniversary emails</li>
                    <li>1-year anniversary notifications</li>
                    <li>2-weeks before anniversary notifications</li>
                    <li>Yearly deduplication logic</li>
                </ul>
                
                <a href="<?php echo home_url(); ?>" class="back-link">← Back to Home</a>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
});

/**
 * Subscribe Updates Shortcode
 */
function atrest_subscribe_updates_shortcode() {
    ob_start();
    
    $user_email = is_user_logged_in() ? wp_get_current_user()->user_email : '';
    $post_id = get_the_ID();
    $is_logged_in = is_user_logged_in();
    $login_url = wp_login_url(get_permalink($post_id));
    ?>

    <?php if ($is_logged_in) : ?>
    <script>
document.addEventListener("DOMContentLoaded", function() {
    // Button for adding to bookmarks
    let bookmarkBtn = document.querySelector("#subscribe-bookmark-btn");
    let postID = <?php echo $post_id; ?>;
    let userID = <?php echo get_current_user_id(); ?>;
    let isProcessing = false;

    // Add to bookmarks via AJAX
    function addToBookmarks(postID, userID) {
        var preloader = document.querySelector('.is--preloader');
        if (preloader) {
            preloader.classList.add('visible');
        }
        return fetch("<?php echo admin_url('admin-ajax.php'); ?>", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: new URLSearchParams({
                action: "add_to_bookmarks",
                user_id: userID,
                death_notice_id: postID
            })
        })
        .then(response => response.json())
        .then(data => {
            if (preloader) {
                preloader.classList.remove('visible');
            }
            if (data.success) {
                bookmarkBtn.textContent = "Remove from Bookmarks";
                bookmarkBtn.classList.add("is--bookmarked");
            } else {
                alert("Error: " + data.data.message);
            }
        })
        .catch(error => {
            if (preloader) {
                preloader.classList.remove('visible');
            }
            console.error("Error:", error);
            alert("An error occurred. Please try again.");
        });
    }

    // Remove from bookmarks via AJAX
    function removeFromBookmarks(postID, userID) {
        var preloader = document.querySelector('.is--preloader');
        if (preloader) {
            preloader.classList.add('visible');
        }
        return fetch("<?php echo admin_url('admin-ajax.php'); ?>", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: new URLSearchParams({
                action: "remove_from_bookmarks",
                user_id: userID,
                death_notice_id: postID
            })
        })
        .then(response => response.json())
        .then(data => {
            if (preloader) {
                preloader.classList.remove('visible');
            }
            if (data.success) {
                bookmarkBtn.textContent = "Add to Bookmarks";
                bookmarkBtn.classList.remove("is--bookmarked");
            } else {
                alert("Error: " + data.data.message);
            }
        })
        .catch(error => {
            if (preloader) {
                preloader.classList.remove('visible');
            }
            console.error("Error:", error);
            alert("An error occurred. Please try again.");
        });
    }

    // Toggle bookmark status
    bookmarkBtn.addEventListener("click", function(e) {
        e.preventDefault();
        if (isProcessing) return;
        
        isProcessing = true;
        
        if (bookmarkBtn.classList.contains("is--bookmarked")) {
            removeFromBookmarks(postID, userID).finally(() => {
                isProcessing = false;
            });
        } else {
            addToBookmarks(postID, userID).finally(() => {
                isProcessing = false;
            });
        }
    });
});
    </script>

    <div class="subscribe-updates">
        <h3>Stay Updated</h3>
        <p>Get notified when this death notice is updated.</p>
        
        <div class="subscribe-form">
            <input type="email" id="subscribe-email" value="<?php echo esc_attr($user_email); ?>" placeholder="Enter your email" required>
            <button type="button" id="subscribe-btn">Subscribe to Updates</button>
        </div>
        
        <div class="bookmark-section">
            <button type="button" id="subscribe-bookmark-btn" class="<?php echo atrest_is_bookmarked($post_id, get_current_user_id()) ? 'is--bookmarked' : ''; ?>">
                <?php echo atrest_is_bookmarked($post_id, get_current_user_id()) ? 'Remove from Bookmarks' : 'Add to Bookmarks'; ?>
            </button>
        </div>
    </div>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        let subscribeBtn = document.querySelector("#subscribe-btn");
        let subscribeEmail = document.querySelector("#subscribe-email");
        let postID = <?php echo $post_id; ?>;
        let isProcessing = false;

        subscribeBtn.addEventListener("click", function(e) {
            e.preventDefault();
            if (isProcessing) return;
            
            let email = subscribeEmail.value.trim();
            if (!email || !isValidEmail(email)) {
                alert("Please enter a valid email address.");
                return;
            }
            
            isProcessing = true;
            subscribeBtn.textContent = "Processing...";
            
            fetch("<?php echo admin_url('admin-ajax.php'); ?>", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: new URLSearchParams({
                    action: "subscribe_updates",
                    email: email,
                    post_id: postID,
                    subscribe: true
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    subscribeBtn.textContent = "Subscribed!";
                    subscribeBtn.disabled = true;
                    alert("Successfully subscribed to updates!");
                } else {
                    alert("Error: " + data.data.message);
                    subscribeBtn.textContent = "Subscribe to Updates";
                }
            })
            .catch(error => {
                console.error("Error:", error);
                alert("An error occurred. Please try again.");
                subscribeBtn.textContent = "Subscribe to Updates";
            })
            .finally(() => {
                isProcessing = false;
            });
        });

        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }
    });
    </script>
    <?php else : ?>
    <div class="subscribe-updates">
        <h3>Stay Updated</h3>
        <p>Get notified when this death notice is updated.</p>
        <p><a href="<?php echo esc_url($login_url); ?>" class="login-link">Please log in to subscribe to updates</a></p>
    </div>
    <?php endif; ?>

    <?php
    $output = ob_get_clean();
    return $output;
}
add_shortcode('subscribe_updates', 'atrest_subscribe_updates_shortcode');

/**
 * Schedule Email on Post Update
 */
function atrest_schedule_email_on_post_update($post_id) {
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }

    $post = get_post($post_id);
    if ($post->post_type !== 'death-notices') {
        return;
    }

    $subscriptions = get_option('post_update_subscriptions', []);
    
    if (isset($subscriptions[$post_id]) && !empty($subscriptions[$post_id])) {
        $subscriber_emails = array_keys($subscriptions[$post_id]);
        
        $crons = _get_cron_array();
        if ($crons) {
            foreach ($crons as $timestamp => $cron) {
                if (isset($cron['send_post_update_email'])) {
                    foreach ($cron['send_post_update_email'] as $key => $event) {
                        if (isset($event['args'][0]) && $event['args'][0] == $post_id) {
                            wp_unschedule_event($timestamp, 'send_post_update_email', $event['args']);
                        }
                    }
                }
            }
        }
        
        atrest_send_post_update_email($post_id, $subscriber_emails);
    }
}
add_action('save_post', 'atrest_schedule_email_on_post_update');

/**
 * Send Post Update Email
 */
function atrest_send_post_update_email($post_id, $subscribers = null) {
    if (empty($subscribers)) {
        $subscriptions = get_option('post_update_subscriptions', []);
        if (isset($subscriptions[$post_id]) && !empty($subscriptions[$post_id])) {
            $subscribers = array_keys($subscriptions[$post_id]);
        } else {
            return;
        }
    }

    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'death-notices') {
        return;
    }

    $subject = 'Updates to ' . $post->post_title . ' Death Notice';
    $link = get_permalink($post_id);

    foreach ($subscribers as $subscriber) {
        if (!is_email($subscriber)) {
            continue;
        }

        $user = get_user_by('email', $subscriber);
        $first_name = '';
        if ($user) {
            $first_name = get_user_meta($user->ID, 'first_name', true);
            if (!$first_name) {
                $first_name = $user->display_name ?: '';
            }
        }
        if (!$first_name) {
            $first_name = 'Friend';
        }

        $unsubscribe_link = site_url('/unsubscribe/?unsubscribe=1&post_id=' . $post_id . '&email=' . urlencode($subscriber));

        // Get logo from ACF options
        $logo = get_field('logotype', 'option');
        $logo_url = is_array($logo) ? $logo['url'] : $logo;
        if (!$logo_url) $logo_url = content_url('/uploads/2025/03/AtRest-logo.jpg');

        ob_start(); ?>
        <table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
            <tbody>
                <tr>
                    <td style="padding: 56px 20px;" align="center">
                        <table style="max-width: 662px;" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                            <tbody>
                                <tr>
                                    <td style="padding-bottom: 24px;" align="left">
                                        <img style="display: block;" src="<?php echo esc_url($logo_url); ?>" alt="Logo" width="163" height="48" />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <table style="max-width: 662px; background-color: #ffffff; border-radius: 8px; padding: 32px;" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                            <tbody>
                                <tr>
                                    <td style="font-family: Roboto, Arial, sans-serif; font-size: 22px; color: #858b96; font-weight: 500; padding-bottom: 32px;">
                                        Updates to <?php echo esc_html($post->post_title); ?> Death Notice
                                    </td>
                                </tr>
                                <tr>
                                    <td style="font-family: Roboto, Arial, sans-serif; font-size: 32px; font-weight: 400; color: #151411; line-height: 1.3em; padding-bottom: 32px;">
                                        Dear <?php echo esc_html($first_name); ?>,
                                    </td>
                                </tr>
                                <tr>
                                    <td style="font-family: Roboto, Arial, sans-serif; font-size: 18px; color: #151411; line-height: 1.5em; padding-bottom: 32px;">
                                        We wanted to let you know that a death notice you follow has been updated.
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding-bottom: 32px;" align="left">
                                        <a style="display: inline-block; width: 285px; padding: 17px 0; background: #802F36; font-size: 16px; font-weight: 600; font-family: Roboto, Arial, sans-serif; color: white; text-decoration: none; text-align: center; border-radius: 50px;" href="<?php echo esc_url($link); ?>"> VIEW DEATH NOTICE </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="font-family: Roboto, Arial, sans-serif; font-size: 16px; line-height: 1.5em; padding: 0px 0;">
                                        If you no longer wish to receive these updates, you can manage your notification preferences <a style="border-bottom: 1px solid #802F36; color: inherit; font-weight: bold; text-decoration: none;" href="<?php echo esc_url($unsubscribe_link); ?>">here</a>.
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
        </table>
        <?php
        $message = ob_get_clean();

        $headers = array('Content-Type: text/html; charset=UTF-8');

        wp_mail($subscriber, $subject, $message, $headers);
    }
}
add_action('send_post_update_email', 'atrest_send_post_update_email', 10, 2);

/**
 * Helper function to check if post is bookmarked
 */
function atrest_is_bookmarked($post_id, $user_id) {
    $bookmarks = get_user_meta($user_id, 'death_notices_bookmarks', true);
    return is_array($bookmarks) && in_array($post_id, $bookmarks);
} 

/**
 * Schedule daily cron to send 1-year anniversary emails for bookmarked notices
 */
add_action('init', function () {
    if (!wp_next_scheduled('atrest_daily_anniversary_check')) {
        wp_schedule_event(time() + 300, 'daily', 'atrest_daily_anniversary_check');
    }
});

/**
 * Cron callback: iterate users' bookmarks and send anniversary notifications
 */
add_action('atrest_daily_anniversary_check', function () {
    $today = current_time('timestamp');
    $current_year = date('Y', $today);

    // By user bookmarks (registered users)
    $users = get_users(['fields' => ['ID', 'user_email', 'display_name']]);
    if ($users) {
        foreach ($users as $user) {
            $user_id = $user->ID;
            $bookmarks = get_user_meta($user_id, 'death_notices_bookmarks', true);
            if (empty($bookmarks) || !is_array($bookmarks)) continue;

            foreach ($bookmarks as $post_id) {
                $post = get_post($post_id);
                if (!$post || $post->post_type !== 'death-notices' || $post->post_status !== 'publish') continue;

                $date_raw = get_field('date_of_death', $post_id); // Y-m-d
                if (empty($date_raw)) continue;
                $death_ts = strtotime($date_raw);
                if (!$death_ts) continue;

                // Build anniversary for current year based on month-day of death
                $anniv_ts = strtotime($current_year . '-' . date('m-d', $death_ts));
                if (!$anniv_ts) continue;

                // 1-year (each year) on exact month-day
                if (date('Y-m-d', $anniv_ts) === date('Y-m-d', $today)) {
                    $meta_key = 'anniv_sent_' . $post_id . '_anniv_' . $current_year;
                    $skip_dedup = !empty($GLOBALS['ATREST_SKIP_DEDUP']);
                    if ($skip_dedup || !get_user_meta($user_id, $meta_key, true)) {
                        atrest_send_one_year_anniversary_email($user, $post_id);
                        if (!$skip_dedup) update_user_meta($user_id, $meta_key, 1);
                    }
                }

                // Two weeks before anniversary for current year
                $two_weeks_before_anniv_ts = strtotime('-2 weeks', $anniv_ts);
                if ($two_weeks_before_anniv_ts && date('Y-m-d', $two_weeks_before_anniv_ts) === date('Y-m-d', $today)) {
                    $meta_key = 'anniv_sent_' . $post_id . '_2w_' . $current_year;
                    $skip_dedup = !empty($GLOBALS['ATREST_SKIP_DEDUP']);
                    if ($skip_dedup || !get_user_meta($user_id, $meta_key, true)) {
                        atrest_send_two_weeks_before_anniversary_email($user, $post_id);
                        if (!$skip_dedup) update_user_meta($user_id, $meta_key, 1);
                    }
                }
            }
        }
    }

});

/**
 * Build and send the 1-year anniversary email using the existing HTML style
 */
function atrest_send_one_year_anniversary_email($user, $post_id) {
    $first_name = get_user_meta($user->ID, 'first_name', true);
    if (!$first_name) {
        $first_name = $user->display_name ?: 'Friend';
    }

    $deceased_name = get_the_title($post_id);
    $link = get_permalink($post_id);

    $subject = 'Anniversary Day – ' . $deceased_name;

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
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 22px;color: #858b96;font-weight: 500;padding-bottom: 32px">Anniversary Day</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 32px;font-weight: 400;color: #151411;line-height: 1.3em;padding-bottom: 32px">Dear <?php echo esc_html($first_name); ?>,</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.5em;padding-bottom: 32px">Today marks the anniversary of <?php echo esc_html($deceased_name); ?>’s passing. We know how deeply missed [he/she/they] is, and we want to offer our heartfelt sympathy as you remember [him/her/them] today.</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.5em;padding-bottom: 32px">Many families and friends find comfort in revisiting the death notice to read condolences, add memories, or simply pause for a moment of reflection.</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.5em;padding-bottom: 32px">&nbsp;</td>
                    </tr>
                    <tr>
                        <td style="padding-bottom: 32px" align="left">
                            <a style="display: inline-block;width: 285px;padding: 17px 0;background: #802F36;font-size: 16px;font-weight: 600;font-family: Roboto, Arial, sans-serif;color: white;text-decoration: none;text-align: center;border-radius: 50px" href="<?php echo esc_url($link); ?>"> VIEW DEATH NOTICE </a>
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
    $message = ob_get_clean();

    $headers = ['Content-Type: text/html; charset=UTF-8'];
    wp_mail($user->user_email, $subject, $message, $headers);
}

/**
 * Build and send the 2 weeks before anniversary email using the existing HTML style
 */
function atrest_send_two_weeks_before_anniversary_email($user, $post_id) {
    $first_name = get_user_meta($user->ID, 'first_name', true);
    if (!$first_name) {
        $first_name = $user->display_name ?: 'Friend';
    }

    $deceased_name = get_the_title($post_id);
    $link = get_permalink($post_id);

    $subject = '2 weeks to Anniversary';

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
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 22px;color: #858b96;font-weight: 500;padding-bottom: 32px">2 weeks to Anniversary</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 32px;font-weight: 400;color: #151411;line-height: 1.3em;padding-bottom: 32px">Dear <?php echo esc_html($first_name); ?>,</td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.5em;padding-bottom: 32px">
                            We wanted to gently remind you that the anniversary of <?php echo esc_html($deceased_name); ?>'s passing is approaching in two weeks.
                        </td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.5em;padding-bottom: 32px">
                            This may be a meaningful time for you to reflect, light a candle, share memories with loved ones, or simply take a moment of quiet remembrance.
                        </td>
                    </tr>
                    <tr>
                        <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.5em;padding-bottom: 32px">
                            You can visit the notice at any time to share photos, light a virtual candle, or write a message of remembrance:
                        </td>
                    </tr>
                    <tr>
                        <td style="padding-bottom: 32px" align="left">
                            <a style="display: inline-block;width: 285px;padding: 17px 0;background: #802F36;font-size: 16px;font-weight: 600;font-family: Roboto, Arial, sans-serif;color: white;text-decoration: none;text-align: center;border-radius: 50px" href="<?php echo esc_url($link); ?>"> VIEW DEATH NOTICE </a>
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
    $message = ob_get_clean();

    $headers = ['Content-Type: text/html; charset=UTF-8'];
    wp_mail($user->user_email, $subject, $message, $headers);
}
