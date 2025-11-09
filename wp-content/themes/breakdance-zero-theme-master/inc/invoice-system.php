<?php
/**
 * Invoice System for AtRest.ie
 * 
 * This file handles the monthly invoice generation and payment processing
 * for funeral directors based on their posted notices.
 */

// // Function to generate PDF invoice for specific user OLD
// function generate_atrest_pdf_invoice($user_email, $user_data, $products, $total_sum) {
//     // Check if WooCommerce PDF Invoices plugin is active
//     if (!class_exists('WPO_WCPDF')) {
//         return false;
//     }
    
//     // Get user by email
//     $user = get_user_by('email', $user_email);
//     if (!$user) {
//         return false;
//     }
    
//     // Create temporary order for PDF generation
//     $order = wc_create_order();
    
//     // Add products to order
//     foreach ($products as $product_id => $quantity) {
//         $product = wc_get_product($product_id);
//         if ($product) {
//             $order->add_product($product, $quantity);
//         }
//     }
    
//     // Set order details
//     $order->set_billing_email($user_email);
//     $order->set_billing_first_name($user_data['user_name']);
//     $order->set_billing_last_name('');
//     $order->set_billing_company('AtRest.ie');
//     $order->set_billing_address_1('Funeral Director Services');
//     $order->set_billing_city('Ireland');
//     $order->set_billing_country('IE');
    
//     // Set order status to processing to generate invoice
//     $order->set_status('processing');
//     $order->save();
    
//     // Generate PDF using WooCommerce PDF Invoices plugin
//     $invoice = wcpdf_get_invoice($order);
//     if ($invoice) {
//         $pdf_content = $invoice->get_pdf();
        
//         // Clean up temporary order
//         $order->delete(true);
        
//         return $pdf_content;
//     }
    
//     // Clean up if PDF generation failed
//     $order->delete(true);
//     return false;
// }


// Function to get product price by notice type
function get_product_price_by_notice_type($notice_type) {
    // Normalize apostrophes to plain '
    // Handles: ’ ‘ ʼ ´ ` and straight '
    $notice_type = str_replace(["’","‘","ʼ","´","`","'"], "'", $notice_type);
    $notice_type = trim($notice_type);
    
    // Mapping notice types to WooCommerce product IDs
    $product_mapping = [
        'Acknowledgement' => 66441,
        'Anniversary' => 66442,
        "Month's Mind" => 66371,
        'Birthday Memorial' => 66443,
        'Memorial Service' => 66444,
        'Memorial Mass' => 66445,
    ];
    
    if (isset($product_mapping[$notice_type])) {
        $product = wc_get_product($product_mapping[$notice_type]);
        if ($product) {
            return (float) $product->get_price();
        }
    }
    
    return 0;
}

// Function to get product ID by notice type
function get_product_id_by_notice_type($notice_type) {
    // Normalize apostrophes to plain '
    // Handles: ’ ‘ ʼ ´ ` and straight '
    $notice_type = str_replace(["’","‘","ʼ","´","`","'"], "'", $notice_type);
    $notice_type = trim($notice_type);
    
    // Mapping notice types to WooCommerce product IDs
    $product_mapping = [
        'Acknowledgement' => 66441,
        'Anniversary' => 66442,
        "Month's Mind" => 66371,
        'Birthday Memorial' => 66443,
        'Memorial Service' => 66444,
        'Memorial Mass' => 66445,
    ];
    
    return isset($product_mapping[$notice_type]) ? $product_mapping[$notice_type] : 0;
}

function generate_atrest_pdf_invoice($user_email, $user_data, $products, $total_sum) {
    if (!class_exists('WPO_WCPDF')) {
        return false;
    }
    
    $user = get_user_by('email', $user_email);
    if (!$user) return false;

    $order = wc_create_order();

    foreach ($products as $product_id => $quantity) {
        $product = wc_get_product($product_id);
        if ($product) {
            $order->add_product($product, $quantity);
        }
    }

    $order->set_billing_email($user_email);
    $order->set_billing_first_name($user_data['user_name']);
    $order->set_billing_last_name('');
    $order->set_billing_company('AtRest.ie');
    $order->set_billing_address_1('Funeral Director Services');
    $order->set_billing_city('Ireland');
    $order->set_billing_country('IE');

    // Add custom meta data with user's specific posts
    $order->add_meta_data('_invoice_user_id', $user->ID);
    $order->add_meta_data('_invoice_user_email', $user_email);
    $order->add_meta_data('_invoice_user_name', $user_data['user_name']);
    $order->add_meta_data('_invoice_death_notices', $user_data['death_notices']);
    $order->add_meta_data('_invoice_family_notices', $user_data['family_notices']);
    $order->add_meta_data('_invoice_month', date('F Y'));

    // Add metadata for tracking manually sent invoices
    $order->add_meta_data('_invoice_sent_manually', true);
    $order->add_meta_data('_invoice_sent_date', current_time('mysql'));
    $order->add_meta_data('_skip_payment_timeout', true); // IMPORTANT: exclude from auto-cancellation

    $order->set_status('pending-payment'); // Change status to show it's awaiting payment
    $order->calculate_totals();
    $order->save();

    // Generate PDF
    $invoice = wcpdf_get_invoice($order);
    if ($invoice) {
        return $invoice->get_pdf(); 
    }

    return false;
}






// Register cron when theme/plugin is activated
register_activation_hook(__FILE__, 'setup_daily_invoice_cron');
function setup_daily_invoice_cron() {
    if (!wp_next_scheduled('check_last_day_and_send_invoice')) {
        wp_schedule_event(time(), 'daily', 'check_last_day_and_send_invoice');
        error_log('INVOICE LOG: Cron job registered for daily invoice check');
    }
}

// Ensure cron is set up when theme loads
add_action('after_setup_theme', 'ensure_invoice_cron_setup');
function ensure_invoice_cron_setup() {
    if (!wp_next_scheduled('check_last_day_and_send_invoice')) {
        wp_schedule_event(time(), 'daily', 'check_last_day_and_send_invoice');
        error_log('INVOICE LOG: Cron job set up via after_setup_theme');
    }
}

// Remove cron when deactivated
register_deactivation_hook(__FILE__, 'remove_daily_invoice_cron');
function remove_daily_invoice_cron() {
    wp_clear_scheduled_hook('check_last_day_and_send_invoice');
}

// Check if it's the last day of the month
add_action('check_last_day_and_send_invoice', 'send_invoice_if_last_day');
function send_invoice_if_last_day() {
    $today = date('Y-m-d');
    $last_day = date('Y-m-t');

    if ($today === $last_day) {
        send_monthly_invoice_emails(true);
    }
}

// Manual launch via link ?send_invoice_real=1
// Manual launch for specific user: ?send_invoice_real=1&user_id=123
add_action('init', 'check_manual_invoice_trigger');

// Check for manual trigger only when needed
function check_manual_invoice_trigger() {
    // Only check if the specific parameter is set
    if (isset($_GET['send_invoice_real']) && $_GET['send_invoice_real'] == 1) {
        send_monthly_invoice_emails(false);
    }
    
    // Reset payment status for testing (remove in production)
    if (isset($_GET['reset_payment']) && $_GET['reset_payment'] == 1 && isset($_GET['user_id'])) {
        $user_id = intval($_GET['user_id']);
        $user = get_user_by('ID', $user_id);
        if ($user) {
            $email_hash = md5(strtolower(trim($user->user_email)));
            delete_transient('payment_paid_' . $email_hash);
            error_log('INVOICE LOG: Payment status reset for user ' . $user_id . ' (email: ' . $user->user_email . ')');
            wp_die('Payment status reset for user ' . $user_id);
        }
    }
}

function send_monthly_invoice_emails($cron_call = false) {
    // Clear all caches to ensure fresh data
    wp_cache_flush();
    
    // For manual calls, check permissions
    if (!$cron_call) {
        if (!is_admin() && !current_user_can('manage_options')) {
            return;
        }
    }

    // Check if specific user ID is provided
    $specific_user_id = null;
    if (!$cron_call && isset($_GET['user_id']) && is_numeric($_GET['user_id'])) {
        $specific_user_id = intval($_GET['user_id']);
        
        $user = get_user_by('ID', $specific_user_id);
        if (!$user) {
            set_transient('invoice_admin_notice', [
                'type' => 'error',
                'message' => 'User with ID ' . esc_html($specific_user_id) . ' not found.'
            ], 60);
            wp_redirect(admin_url());
            exit;
        }
    }

    $start_date = date('Y-m-01 00:00:00');
    $end_date   = date('Y-m-t 23:59:59');

    // Get all users who created posts this month
    $users_data = [];

    // Count death notices for each user
    $death_notices_args = [
        'post_type' => 'death-notices',
        'post_status' => 'publish',
        // Removed date_query here as filtering is now manual based on post_date
        'posts_per_page' => -1,
        'fields' => 'ids',
    ];

    // If specific user, filter by author
    if ($specific_user_id) {
        $death_notices_args['author'] = $specific_user_id;
    }

    $death_notices = get_posts($death_notices_args);
    
    // Count family notices for each user (all statuses)
    $family_notices_args = [
        'post_type' => 'family-notices',
        'post_status' => ['publish', 'pending', 'overdue', 'payment'],
        'posts_per_page' => -1,
        'fields' => 'ids',
    ];

    // If specific user, filter by author
    if ($specific_user_id) {
        $family_notices_args['author'] = $specific_user_id;
    }

    $family_notices = get_posts($family_notices_args);
    
    // Prepare current period values for post_date filtering
    $currentMonth = (int) date('n');
    $currentYear  = (int) date('Y');
    
    foreach ($death_notices as $post_id) {
        // Filter by post_date (same logic as invoice.php)
        $post_date = get_post_field('post_date', $post_id);
        $postMonth = (int) date('n', strtotime($post_date));
        $postYear  = (int) date('Y', strtotime($post_date));
        $include_in_current_month = ($postMonth === $currentMonth) && ($postYear === $currentYear);
        
        if (!$include_in_current_month) {
            continue;
        }
        
        $author_id = get_post_field('post_author', $post_id);
        $user = get_user_by('ID', $author_id);
        
        if ($user && $user->user_email) {
            // Check if user has admin or funeral_director role
            $user_roles = $user->roles;
            $allowed_roles = ['administrator', 'funeral_director'];
            $has_allowed_role = false;
            
            foreach ($user_roles as $role) {
                if (in_array($role, $allowed_roles)) {
                    $has_allowed_role = true;
                    break;
                }
            }
            
            if (!$has_allowed_role) {
                continue; // Skip users without allowed roles
            }
            
            $email = strtolower(trim($user->user_email));
            if (!isset($users_data[$email])) {
                $users_data[$email] = [
                    'death_notices' => 0,
                    'family_notices' => 0,
                    'family_notices_by_type' => [],
                    'user_name' => $user->display_name ?: $user->user_email
                ];
            }
            $users_data[$email]['death_notices']++;
        }
    }

    // Process family notices with ACF publication_from filtering
    foreach ($family_notices as $post_id) {
        $publication_from = get_field('publication_from', $post_id);
        if ($publication_from) {
            // Convert ACF date (d.m.Y format) to month/year for comparison
            $pub_date = DateTime::createFromFormat('d.m.Y', $publication_from);
            if ($pub_date) {
                $pub_month = (int) $pub_date->format('n');
                $pub_year = (int) $pub_date->format('Y');
                $include_in_current_month = ($pub_month === $currentMonth) && ($pub_year === $currentYear);
                
                if (!$include_in_current_month) {
                    continue;
                }
                
                $author_id = get_post_field('post_author', $post_id);
                $user = get_user_by('ID', $author_id);
                
                if ($user && $user->user_email) {
                    // Check if user has admin or funeral_director role
                    $user_roles = $user->roles;
                    $allowed_roles = ['administrator', 'funeral_director'];
                    $has_allowed_role = false;
                    
                    foreach ($user_roles as $role) {
                        if (in_array($role, $allowed_roles)) {
                            $has_allowed_role = true;
                            break;
                        }
                    }
                    
                    if (!$has_allowed_role) {
                        continue; // Skip users without allowed roles
                    }
                    
                    $email = strtolower(trim($user->user_email));
                    if (!isset($users_data[$email])) {
                        $users_data[$email] = [
                            'death_notices' => 0,
                            'family_notices' => 0,
                            'family_notices_by_type' => [],
                            'user_name' => $user->display_name ?: $user->user_email
                        ];
                    }
                    
                    // Get notice type and count by type
                    $notice_type = get_field('notice_type', $post_id);
                    if ($notice_type) {
                        if (!isset($users_data[$email]['family_notices_by_type'][$notice_type])) {
                            $users_data[$email]['family_notices_by_type'][$notice_type] = 0;
                        }
                        $users_data[$email]['family_notices_by_type'][$notice_type]++;
                        $users_data[$email]['family_notices']++;

                        // Log included Family Notice details
                        $post_title = get_the_title($post_id);
                        $log_pub = $publication_from ?: '';
                        $post_status = get_post_status($post_id);
                        error_log('INVOICE FN: include post_id=' . $post_id . ' title="' . $post_title . '" type="' . $notice_type . '" status=' . $post_status . ' pub_from=' . $log_pub . ' author_email=' . $email);
                    }
                }
            }
        }
    }

    // Family notices will be handled by the PDF template

    if (empty($users_data)) {
        if ($specific_user_id) {
            set_transient('invoice_admin_notice', [
                'type' => 'warning',
                'message' => 'No posts found for user ID ' . esc_html($specific_user_id) . ' in the current month.'
            ], 60);
        } else {
            set_transient('invoice_admin_notice', [
                'type' => 'warning',
                'message' => 'No posts found for the current month.'
            ], 60);
        }
        if (!$cron_call) {
            wp_redirect(admin_url());
            exit;
        }
        return;
    }

    $sent_count = 0;
    foreach ($users_data as $target_email => $user_data) {
        // Skip if no notices created
        if ($user_data['death_notices'] == 0 && $user_data['family_notices'] == 0) {
            continue;
        }

        $email_hash = md5(strtolower(trim($target_email)));
        
        // Check if already paid
        if (get_transient('payment_paid_' . $email_hash)) {
            continue;
        }

        // Prepare products for cart
        $products = [];
        $total_sum = 0;
        $total_quantity = 0;

        // Add death notices product (ID: 76064)
        if ($user_data['death_notices'] > 0) {
            $products[76064] = $user_data['death_notices'];
            $total_quantity += $user_data['death_notices'];
            // Get product price for death notices
            $death_product = wc_get_product(76064);
            if ($death_product) {
                $total_sum += $death_product->get_price() * $user_data['death_notices'];
            }
        }

        // Add family notices by type
        if ($user_data['family_notices'] > 0 && isset($user_data['family_notices_by_type'])) {
            // Log summary per user before adding products
            foreach ($user_data['family_notices_by_type'] as $notice_type => $count) {
                error_log('INVOICE FN: user_email=' . $target_email . ' type_summary "' . $notice_type . '" count=' . intval($count));
            }
            foreach ($user_data['family_notices_by_type'] as $notice_type => $count) {
                $product_id = get_product_id_by_notice_type($notice_type);
                if ($product_id) {
                    $products[$product_id] = $count;
                    $total_quantity += $count;
                    // Get product price for this notice type
                    $product = wc_get_product($product_id);
                    if ($product) {
                        $total_sum += $product->get_price() * $count;
                    }
                }
            }
        }

        if ($total_sum == 0) continue;


        $transient_key = 'payment_data_' . $email_hash;
        $data = [
            'products' => $products,
            'amount' => $total_sum,
            'email' => $target_email,
        ];

        // Save for 35 days
        set_transient($transient_key, $data, 35 * DAY_IN_SECONDS);
        $word = ( intval($total_quantity) === 1 ) ? 'Notice' : 'Notices';
        $payment_url = site_url('/?pay_cart=1&email_hash=' . $email_hash);

        $subject = 'Link to pay invoice (AtRest.ie)';
        
        // Get logo from ACF options
        $logo = get_field('logotype', 'option');
        $logo_url = is_array($logo) ? $logo['url'] : $logo;
        if (!$logo_url) $logo_url = content_url('/uploads/2025/06/AtRest-logo-1-_1_.png');
        
        $message = '
<table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
    <tbody>
        <tr>
            <td style="padding: 56px 20px;" align="center">
                <table style="max-width: 662px;" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                    <tbody>
                        <tr>
                            <td style="padding-bottom: 24px;" align="left">
                                <img style="display: block; max-width: 250px; height: auto;" src="' . esc_url($logo_url) . '" alt="AtRest Logo" />
                            </td>
                        </tr>
                    </tbody>
                </table>
                <table style="max-width: 662px; background-color: #ffffff; border-radius: 8px; padding: 32px;" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                    <tbody>
                        <tr>
                            <td style="font-family: Roboto, Arial, sans-serif; font-size: 22px; color: #858b96; font-weight: 500; padding-bottom: 32px;">
                                Hello, ' . esc_html($user_data['user_name']) . '!
                            </td>
                        </tr>
                        <tr>
                            <td style="font-family: Roboto, Arial, sans-serif; font-size: 18px; color: #151411; line-height: 1.5em; padding-bottom: 24px;">
                                You have successfully posted ' . intval($total_quantity) . ' ' . ( intval($total_quantity) === 1 ? 'Notice' : 'Notices' ) . ' in ' . date('F') . '. Here is the invoice generated for your diligent work.
                            </td>
                        </tr>
                        <tr>
                            <td style="font-family: Roboto, Arial, sans-serif; font-size: 18px; color: #151411; line-height: 1.5em; padding-bottom: 32px;">
                                Click the link below to pay for these ' . ( intval($total_quantity) === 1 ? 'Notice' : 'Notices' ) . ' on AtRest:
                            </td>
                        </tr>
                        <tr>
                            <td style="padding-bottom: 32px;" align="left">
                                <a href="' . esc_url($payment_url) . '" target="_blank" style="display: inline-block; width: 285px; padding: 17px 0; background: #802F36; font-size: 16px; font-weight: 600; font-family: Roboto, Arial, sans-serif; color: #fff; text-decoration: none; text-align: center; border-radius: 50px;">Pay Invoice</a>
                            </td>
                        </tr>
                        <tr>
                            <td style="font-family: Roboto, Arial, sans-serif; font-size: 16px; line-height: 1.5em; padding-bottom: 24px;">
                                This link is valid for 35 working days. If you do not pay within this time, you will receive a warning notification from our team.
                            </td>
                        </tr>
                        <tr>
                            <td style="font-family: Roboto, Arial, sans-serif; font-size: 16px; line-height: 1.5em; padding-bottom: 24px;">
                                If you have any questions, reach us via <a href="mailto:support@atrest.ie" style="border-bottom: 1px solid #0059A7; color: #0059A7; text-decoration: none;">support@atrest.ie</a>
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

        // Generate PDF invoice if plugin is active
        $pdf_content = false;
        if (class_exists('WPO_WCPDF')) {
            $pdf_content = generate_atrest_pdf_invoice($target_email, $user_data, $products, $total_sum);
        }
        
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: AtRest.ie <no-reply@atrest.ie>',
        ];

        $email_sent = false;

        // If PDF was generated successfully, attach it to email
        if ($pdf_content) {
            // Create temporary file for PDF
            $upload_dir = wp_upload_dir();
            $pdf_filename = 'invoice-' . date('Y-m-d') . '-' . $email_hash . '.pdf';
            $pdf_path = $upload_dir['path'] . '/' . $pdf_filename;
            
            // Save PDF to temporary file
            file_put_contents($pdf_path, $pdf_content);
            
            // Attach PDF to email
            $attachments = [$pdf_path];
            $email_sent = wp_mail($target_email, $subject, $message, $headers, $attachments);
            
            // Clean up temporary file
            unlink($pdf_path);
        } else {
            // Send email without attachment if PDF generation failed
            $email_sent = wp_mail($target_email, $subject, $message, $headers);
        }
        
        if ($email_sent) {
        $sent_count++;
        }
    }

    // Show success notice
    if ($specific_user_id) {
        if ($sent_count > 0) {
            set_transient('invoice_admin_notice', [
                'type' => 'success',
                'message' => 'Invoice has been sent to user ID ' . esc_html($specific_user_id) . '. (' . $sent_count . ' email sent)'
            ], 60);
        } else {
            set_transient('invoice_admin_notice', [
                'type' => 'warning',
                'message' => 'No invoice sent to user ID ' . esc_html($specific_user_id) . ' - user has already paid or no posts found.'
            ], 60);
        }
    } else {
        if ($sent_count > 0) {
            set_transient('invoice_admin_notice', [
                'type' => 'success',
                'message' => 'Invoices have been successfully sent to ' . $sent_count . ' email addresses from current month\'s posts.'
            ], 60);
        } else {
            set_transient('invoice_admin_notice', [
                'type' => 'warning',
                'message' => 'No invoices sent - all users have already paid or no posts found.'
            ], 60);
        }
    }

    // Redirect to admin dashboard to show notices
    if (!$cron_call) {
        wp_redirect(admin_url());
        exit;
    }
}

// Handle payment cart redirect
add_action('template_redirect', 'handle_pay_cart_redirect_with_email');
function handle_pay_cart_redirect_with_email() {
    if (!isset($_GET['pay_cart']) || !isset($_GET['email_hash'])) return;

    // Check authorization
    if (!is_user_logged_in()) {
        $current_url = home_url(add_query_arg(null, null)); // current URL with parameters
        $login_url = add_query_arg('redirect_to', urlencode($current_url), home_url('/log-in/?role=funeral_director'));
        
        wp_redirect($login_url);
        exit;
    }

    $email_hash = sanitize_text_field($_GET['email_hash']);
    $transient_key = 'payment_data_' . $email_hash;

    // If already paid
    if (get_transient('payment_paid_' . $email_hash)) {
        wp_die('This order has already been paid.');
    }

    $data = get_transient($transient_key);

    if (!$data || !is_array($data)) {
        wp_die('Payment data is missing or has expired.');
    }

    WC()->cart->empty_cart();

    foreach ($data['products'] as $pid => $qty) {
        WC()->cart->add_to_cart($pid, $qty);
    }

    $checkout_url = wc_get_checkout_url();
    $redirect_url = add_query_arg('amount', $data['amount'], $checkout_url);

    wp_redirect($redirect_url);
    exit;
}

// Mark payment as complete
add_action('woocommerce_payment_complete', 'mark_transient_payment_complete');
function mark_transient_payment_complete($order_id) {
    $order = wc_get_order($order_id);
    $billing_email = $order->get_billing_email();
    $email_hash = md5(strtolower(trim($billing_email)));

    // Mark as paid
    set_transient('payment_paid_' . $email_hash, true, MONTH_IN_SECONDS);

    // Delete data
    delete_transient('payment_data_' . $email_hash);
}

// Auto-complete orders for family notices (from functions-full.php)
add_action('woocommerce_payment_complete', function($order_id) {
    $order = wc_get_order($order_id);
    $notice_id = $order->get_meta('_family_notice_id');
    
    if ($notice_id && get_post_type($notice_id) === 'family-notices') {
        $order->update_status('completed', 'Auto-completed for family notice');
    }
});

// Also try to auto-complete on processing status
add_action('woocommerce_order_status_processing', function($order_id) {
    $order = wc_get_order($order_id);
    $notice_id = $order->get_meta('_family_notice_id');
    
    if ($notice_id && get_post_type($notice_id) === 'family-notices') {
        
        // Check if payment is complete
        if ($order->is_paid()) {
            $order->update_status('completed', 'Auto-completed for family notice (from processing)');
        }
    }
});

// Additional hook for payment gateway completion
add_action('woocommerce_order_status_changed', function($order_id, $old_status, $new_status, $order) {
    $notice_id = $order->get_meta('_family_notice_id');
    
    if ($notice_id && get_post_type($notice_id) === 'family-notices' && $new_status === 'processing') {
        
        // Wait a bit and then try to complete
        wp_schedule_single_event(time() + 5, 'auto_complete_family_notice_order', array($order_id));
    }
}, 10, 4);

// Scheduled action to auto-complete orders
add_action('auto_complete_family_notice_order', function($order_id) {
    $order = wc_get_order($order_id);
    $notice_id = $order->get_meta('_family_notice_id');
    
    if ($notice_id && get_post_type($notice_id) === 'family-notices' && $order->is_paid()) {
        $order->update_status('completed', 'Auto-completed for family notice (scheduled)');
    }
});

// Auto-complete orders with virtual products (family notices)
add_action('woocommerce_order_status_processing', function($order_id) {
    $order = wc_get_order($order_id);
    
    // Check if order contains only virtual products
    $all_virtual = true;
    foreach ($order->get_items() as $item) {
        $product = $item->get_product();
        if ($product && !$product->is_virtual()) {
            $all_virtual = false;
            break;
        }
    }
    
    if ($all_virtual && $order->is_paid()) {
        $order->update_status('completed', 'Auto-completed: virtual products only');
    }
});

// Add User ID column to users list
add_filter('manage_users_columns', 'add_user_id_column');
function add_user_id_column($columns) {
    $columns['user_id'] = 'User ID';
    return $columns;
}

// Display User ID in the column
add_action('manage_users_custom_column', 'display_user_id_column', 10, 3);
function display_user_id_column($value, $column_name, $user_id) {
    if ($column_name === 'user_id') {
        return '<strong>' . $user_id . '</strong>';
    }
    return $value;
}

// Make User ID column sortable
add_filter('manage_users_sortable_columns', 'make_user_id_sortable');
function make_user_id_sortable($columns) {
    $columns['user_id'] = 'ID';
    return $columns;
}

// Display admin notices for invoice system
add_action('admin_notices', 'display_invoice_admin_notices');
function display_invoice_admin_notices() {
    $notice = get_transient('invoice_admin_notice');
    if ($notice) {
        $type = $notice['type'];
        $message = $notice['message'];
        echo '<div class="notice notice-' . esc_attr($type) . ' is-dismissible"><p>' . esc_html($message) . '</p></div>';
        delete_transient('invoice_admin_notice');
    }
} 

/**
 * Admin order action: Resend PDF again
 * - Replaces default email actions dropdown with a single custom action
 * - Generates fresh PDF via WCPDF and emails customer with payment link
 */
add_filter('woocommerce_order_actions', function($actions, $order){
	// Replace default actions with our custom one
	$actions = array(
		'atrest_resend_invoice_pdf' => __('Resend PDF again', 'atrest')
	);
	return $actions;
}, 20, 2);

add_action('woocommerce_order_action_atrest_resend_invoice_pdf', function($order){
	if (!$order instanceof WC_Order) return;

	$billing_email = $order->get_billing_email();
	if (empty($billing_email)) return;

	// Build payment link (works for pending/unpaid orders)
	$payment_url = $order->get_checkout_payment_url();

	// Generate fresh PDF using WCPDF if available
	$attachments = array();
	if (class_exists('WPO_WCPDF')) {
		$document = wcpdf_get_invoice($order);
		if ($document) {
			error_log('INV PDF GEN: start order_id=' . $order->get_id());
			$pdf = $document->get_pdf();
			atrest_log_pdf_generation($order, $pdf);
			if ($pdf) {
				$upload_dir = wp_upload_dir();
				$filename = 'invoice-' . $order->get_order_number() . '-' . time() . '.pdf';
				$pdf_path = trailingslashit($upload_dir['path']) . $filename;
				file_put_contents($pdf_path, $pdf);
				$attachments[] = $pdf_path;
			}
		}
	}

	$customer_name = trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());
	if ($customer_name === '') $customer_name = $billing_email;

	$subject = __('Link to pay invoice (AtRest.ie)', 'atrest');
	$message = '<table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA"><tbody><tr><td style="padding: 40px 20px;" align="center"><table style="max-width: 662px; background-color: #ffffff; border-radius: 8px; padding: 32px;" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0"><tbody><tr><td style="font-family: Roboto, Arial, sans-serif; font-size: 20px; color: #151411; font-weight: 500; padding-bottom: 16px;">Hello, ' . esc_html($customer_name) . '!</td></tr><tr><td style="font-family: Roboto, Arial, sans-serif; font-size: 16px; color: #151411; line-height: 1.6; padding-bottom: 24px;">Here is your invoice from AtRest. Click the button below to pay securely.</td></tr><tr><td style="padding-bottom: 24px;" align="left"><a href="' . esc_url($payment_url) . '" target="_blank" style="display: inline-block; padding: 14px 24px; background: #802F36; color: #fff; text-decoration: none; border-radius: 6px; font-weight: 600;">Pay Invoice</a></td></tr><tr><td style="font-family: Roboto, Arial, sans-serif; font-size: 14px; color: #666; line-height: 1.6;">If you have any questions, contact us at <a href="mailto:support@atrest.ie" style="color:#0059A7; text-decoration:none; border-bottom:1px solid #0059A7;">support@atrest.ie</a></td></tr></tbody></table></td></tr></tbody></table>';

	$headers = array('Content-Type: text/html; charset=UTF-8', 'From: AtRest.ie <no-reply@atrest.ie>');
	wp_mail($billing_email, $subject, $message, $headers, $attachments);

	// Cleanup temp file if created
	if (!empty($attachments)) {
		foreach ($attachments as $path) {
			if (file_exists($path)) @unlink($path);
		}
	}
});

/**
 * Order sidebar: Invoice email (resend PDF)
 */
// Register meta box reliably on the order edit screen
add_action('add_meta_boxes', function($post_type){
    // Classic orders use post type shop_order
    if ($post_type === 'shop_order') {
        add_meta_box(
            'atrest_invoice_email_box',
            __('Invoice email', 'atrest'),
            function($post){
                $order = wc_get_order($post->ID);
                if (!$order) return;
                $last_sent_ts = (int) $order->get_meta('_atrest_last_invoice_resend');
                if (!$last_sent_ts) {
                    $sent_date = $order->get_meta('_invoice_sent_date'); // stored as mysql datetime
                    if (!empty($sent_date)) {
                        $last_sent_ts = strtotime($sent_date);
                    }
                }
                if (!$last_sent_ts) {
                    $created = $order->get_date_created();
                    if ($created) $last_sent_ts = $created->getTimestamp();
                }
                $last_sent = $last_sent_ts ? date_i18n('d M Y H:i', $last_sent_ts) : __('—', 'atrest');
                $nonce = wp_create_nonce('atrest_resend_invoice_pdf_' . $order->get_id());
                $action_url = add_query_arg(array('action'=>'atrest_resend_invoice_pdf','order_id'=>$order->get_id(),'_wpnonce'=>$nonce), admin_url('admin-post.php'));
                echo '<div style="font-size:13px; line-height:1.5; color:#2c3338;">';
                echo '<p style="margin:0 0 8px; color:#50575e;"><strong>' . esc_html__('Last sent', 'atrest') . ':</strong> ' . esc_html($last_sent) . '</p>';
                echo '<p><a href="' . esc_url($action_url) . '" class="button button-primary">' . esc_html__('Send invoice email with PDF', 'atrest') . '</a></p>';
                echo '<div class="atrest-pdf-preview" style="margin-top:10px;">';
                echo '<span style="display:block; margin-bottom:6px; color:#50575e;">' . esc_html__('Preview PDF', 'atrest') . ':</span>';
                echo '<span class="atrest-pdf-preview-target"></span>';
                echo '</div>';
                echo '<p style="margin-top:10px; font-size:12px; color:#646970;">' . esc_html__('Sends the latest invoice PDF and a payment link to the billing email.', 'atrest') . '</p>';
                echo '</div>';
            },
            'shop_order',
            'side',
            'default'
        );
        return;
    }

    // HPOS screens may not pass shop_order post type; add by screen id as fallback
    $screen = get_current_screen();
    if ($screen && $screen->id === wc_get_page_screen_id('shop-order')) {
        add_meta_box(
            'atrest_invoice_email_box',
            __('Invoice email', 'atrest'),
            function(){
                $order = wc_get_order(get_the_ID());
                if (!$order) return;
                $last_sent_ts = (int) $order->get_meta('_atrest_last_invoice_resend');
                if (!$last_sent_ts) {
                    $sent_date = $order->get_meta('_invoice_sent_date');
                    if (!empty($sent_date)) $last_sent_ts = strtotime($sent_date);
                }
                if (!$last_sent_ts) {
                    $created = $order->get_date_created();
                    if ($created) $last_sent_ts = $created->getTimestamp();
                }
                $last_sent = $last_sent_ts ? date_i18n('d M Y H:i', $last_sent_ts) : __('—', 'atrest');
                $nonce = wp_create_nonce('atrest_resend_invoice_pdf_' . $order->get_id());
                $action_url = add_query_arg(array('action'=>'atrest_resend_invoice_pdf','order_id'=>$order->get_id(),'_wpnonce'=>$nonce), admin_url('admin-post.php'));
                echo '<div style="font-size:13px; line-height:1.5; color:#2c3338;">';
                echo '<p style="margin:0 0 8px; color:#50575e;"><strong>' . esc_html__('Last sent', 'atrest') . ':</strong> ' . esc_html($last_sent) . '</p>';
                echo '<p><a href="' . esc_url($action_url) . '" class="button button-primary">' . esc_html__('Send invoice email with PDF', 'atrest') . '</a></p>';
                echo '<div class="atrest-pdf-preview" style="margin-top:10px;">';
                echo '<span style="display:block; margin-bottom:6px; color:#50575e;">' . esc_html__('Preview PDF', 'atrest') . ':</span>';
                echo '<span class="atrest-pdf-preview-target"></span>';
                echo '</div>';
                echo '<p style="margin-top:10px; font-size:12px; color:#646970;">' . esc_html__('Sends the latest invoice PDF and a payment link to the billing email.', 'atrest') . '</p>';
                echo '</div>';
            },
            $screen->id,
            'side',
            'default'
        );
    }
});

// Move WCPDF 'PDF Invoice' button into our metabox and hide original box
add_action('admin_footer', function(){
    $screen = get_current_screen();
    if (!$screen) return;
    if ($screen->id !== 'shop_order' && $screen->id !== wc_get_page_screen_id('shop-order')) return;
    ?>
    <script>
    (function(){
        try {
            var srcBtn = document.querySelector('#wpo_wcpdf-box .wpo_wcpdf-actions a.button.invoice');
            var target = document.querySelector('#atrest_invoice_email_box .atrest-pdf-preview-target');
            if (srcBtn && target) {
                var clone = srcBtn.cloneNode(true);
                clone.classList.remove('exists');
                clone.classList.add('button-secondary');
                target.appendChild(clone);
                var box = document.getElementById('wpo_wcpdf-box');
                if (box) { box.style.display = 'none'; }
            }
        } catch(e) { /* no-op */ }
    })();
    </script>
    <style>
        #atrest_invoice_email_box .atrest-pdf-preview a.button { margin-top: 2px; }
    </style>
    <?php
});

/**
 * Handle resend action from sidebar button
 */
add_action('admin_post_atrest_resend_invoice_pdf', function() {
    if (!current_user_can('manage_woocommerce')) wp_die(__('Access denied', 'atrest'));

    $order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
    $nonce    = isset($_GET['_wpnonce']) ? sanitize_text_field($_GET['_wpnonce']) : '';
    if (!$order_id || !wp_verify_nonce($nonce, 'atrest_resend_invoice_pdf_' . $order_id)) wp_die(__('Invalid request', 'atrest'));

    $order = wc_get_order($order_id);
    if (!$order) wp_die(__('Order not found', 'atrest'));

    $billing_email = $order->get_billing_email();
    if (empty($billing_email)) wp_die(__('Billing email is empty', 'atrest'));

    $payment_url = $order->get_checkout_payment_url();

    // Generate fresh PDF with WCPDF
    $attachments = array();
    if (class_exists('WPO_WCPDF')) {
        $document = wcpdf_get_invoice($order);
        if ($document) {
            error_log('INV PDF GEN: start order_id=' . $order->get_id());
            $pdf = $document->get_pdf();
            atrest_log_pdf_generation($order, $pdf);
            if ($pdf) {
                $upload_dir = wp_upload_dir();
                $filename = 'invoice-' . $order->get_order_number() . '-' . time() . '.pdf';
                $pdf_path = trailingslashit($upload_dir['path']) . $filename;
                file_put_contents($pdf_path, $pdf);
                $attachments[] = $pdf_path;
            }
        }
    }

    $customer_name = trim(($order->get_billing_first_name() ?: '') . ' ' . ($order->get_billing_last_name() ?: ''));
    if ($customer_name === '') $customer_name = $billing_email;

    // Use the same branded email template as in monthly invoice sending
    $subject = 'Link to pay invoice (AtRest.ie)';
    $message = '
<table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
    <tbody>
        <tr>
            <td style="padding: 56px 20px;" align="center">
                <table style="max-width: 662px;" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                    <tbody>
                        <tr>
                            <td style="padding-bottom: 24px;" align="left">
                                <img style="display: block; max-width: 250px; height: auto;" src="' . esc_url($logo_url) . '" alt="AtRest Logo" />
                            </td>
                        </tr>
                    </tbody>
                </table>
                <table style="max-width: 662px; background-color: #ffffff; border-radius: 8px; padding: 32px;" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                    <tbody>
                        <tr>
                            <td style="font-family: Roboto, Arial, sans-serif; font-size: 22px; color: #858b96; font-weight: 500; padding-bottom: 32px;">
                                Hello, ' . esc_html($customer_name) . '!
                            </td>
                        </tr>
                        <tr>
                            <td style="font-family: Roboto, Arial, sans-serif; font-size: 18px; color: #151411; line-height: 1.5em; padding-bottom: 24px;">
                                You have successfully posted notices this month. Here is the invoice generated for your diligent work.
                            </td>
                        </tr>
                        <tr>
                            <td style="font-family: Roboto, Arial, sans-serif; font-size: 18px; color: #151411; line-height: 1.5em; padding-bottom: 32px;">
                                Click the link below to pay this invoice on AtRest:
                            </td>
                        </tr>
                        <tr>
                            <td style="padding-bottom: 32px;" align="left">
                                <a href="' . esc_url($payment_url) . '" target="_blank" style="display: inline-block; width: 285px; padding: 17px 0; background: #802F36; font-size: 16px; font-weight: 600; font-family: Roboto, Arial, sans-serif; color: #fff; text-decoration: none; text-align: center; border-radius: 50px;">Pay Invoice</a>
                            </td>
                        </tr>
                        <tr>
                            <td style="font-family: Roboto, Arial, sans-serif; font-size: 16px; line-height: 1.5em; padding-bottom: 24px;">
                                This link is valid for 35 working days. If you do not pay within this time, you will receive a warning notification from our team.
                            </td>
                        </tr>
                        <tr>
                            <td style="font-family: Roboto, Arial, sans-serif; font-size: 16px; line-height: 1.5em; padding-bottom: 24px;">
                                If you have any questions, reach us via <a href="mailto:support@atrest.ie" style="border-bottom: 1px solid #0059A7; color: #0059A7; text-decoration: none;">support@atrest.ie</a>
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

    $headers = array('Content-Type: text/html; charset=UTF-8', 'From: AtRest.ie <no-reply@atrest.ie>');
    $sent = wp_mail($billing_email, $subject, $message, $headers, $attachments);

    foreach ($attachments as $path) { if (file_exists($path)) @unlink($path); }

    if ($sent) {
        $order->update_meta_data('_atrest_last_invoice_resend', time());
        $order->add_order_note(__('Invoice email with PDF resent to customer.', 'atrest'));
        $order->save();
        $notice = 'success';
        $msg = urlencode(__('Invoice email resent successfully.', 'atrest'));
    } else {
        $notice = 'error';
        $msg = urlencode(__('Failed to send invoice email.', 'atrest'));
    }

    wp_safe_redirect(add_query_arg(array('atrest_resend_notice' => $notice, 'atrest_msg' => $msg), admin_url('post.php?post=' . $order_id . '&action=edit')));
    exit;
});

add_action('admin_notices', function(){
    if (!isset($_GET['atrest_resend_notice'])) return;
    $class = $_GET['atrest_resend_notice'] === 'success' ? 'notice-success' : 'notice-error';
    $msg = isset($_GET['atrest_msg']) ? sanitize_text_field($_GET['atrest_msg']) : '';
    echo '<div class="notice ' . esc_attr($class) . ' is-dismissible"><p>' . esc_html($msg) . '</p></div>';
});

// Removed Archived Invoices feature (custom post type, hooks, and handlers)
// Previously: create_archived_invoices_post_type, archive_invoice_before_regenerate,
// manage_archived_invoice_posts_columns, populate_archived_invoice_columns,
// handle_archived_invoice_download 


// In monthly invoice sending, log PDF generation
// (find generate_atrest_pdf_invoice() call and add logging inside that function if available)
if (!function_exists('atrest_log_pdf_generation')) {
    function atrest_log_pdf_generation($order, $pdf_content) {
        if (!$order) return;
        $bytes = is_string($pdf_content) ? strlen($pdf_content) : 0;
        error_log('INV PDF GEN: order_id=' . $order->get_id() . ' bytes=' . $bytes);
    }
}

// Enhance generate_atrest_pdf_invoice to log generated bytes
if (!function_exists('generate_atrest_pdf_invoice_logged')) {
    function generate_atrest_pdf_invoice_logged($order) {
        if (!class_exists('WPO_WCPDF')) return '';
        $invoice = wcpdf_get_invoice($order);
        if ($invoice) {
            error_log('INV PDF GEN: start order_id=' . $order->get_id());
            $pdf = $invoice->get_pdf();
            atrest_log_pdf_generation($order, $pdf);
            return $pdf;
        }
        return '';
    }
} 

