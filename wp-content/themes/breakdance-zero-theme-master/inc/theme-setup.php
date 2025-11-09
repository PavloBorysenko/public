<?php
/**
 * Theme Setup and Core Functions
 * 
 * This file contains all theme setup functions, core initializations,
 * and basic WordPress customizations.
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Theme setup function
 */
if (!function_exists('atrest_theme_setup')) {
    function atrest_theme_setup()
    {
        add_theme_support('title-tag');
        add_theme_support('post-thumbnails');
    }
}
add_action('after_setup_theme', 'atrest_theme_setup');

/**
 * Warn if Breakdance is disabled
 */
add_action('admin_notices', 'atrest_warn_if_breakdance_is_disabled');

function atrest_warn_if_breakdance_is_disabled() {
    if (defined('__BREAKDANCE_DIR__')){
        return;
    }

    ?>
    <div class="notice notice-error is-dismissible">
        <p>You're using Breakdance's Zero Theme but Breakdance is not enabled. This isn't supported.</p>
    </div>
    <?php
}

/**
 * Load DomPDF library
 */
if (file_exists(__DIR__ . '/../lib/dompdf/autoload.inc.php')) {
    require_once __DIR__ . '/../lib/dompdf/autoload.inc.php';
}

// Declare use globally — MUST be outside any function
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Auto logout functionality
 */
add_action('init', function () {
    if (!session_id() && !headers_sent()) {
        session_start();
    }
}, 1);

// Auto logout after inactivity
add_action('init', function () {
    if (!is_user_logged_in()) {
        return;
    }

    $user = wp_get_current_user();
    if (in_array('administrator', $user->roles)) {
        return;
    }

    $timeout_minutes = 35;
    $timeout_seconds = $timeout_minutes * 60;

    $last_activity = isset($_SESSION['last_activity']) ? $_SESSION['last_activity'] : 0;
    $current_time = time();

    if ($last_activity && ($current_time - $last_activity) > $timeout_seconds) {
        wp_logout();
        wp_redirect(home_url());
        exit;
    }

    $_SESSION['last_activity'] = $current_time;
	
    // Close session to prevent blocking REST API and loopback requests
    session_write_close();
}, 10);

/**
 * Add AJAX URL script
 */
function atrest_add_ajax_url_script() {
    ?>
    <script>
        var wpApiSettings = {
            ajax_url: "<?php echo admin_url('admin-ajax.php'); ?>"
        };
    </script>
    <?php
}
add_action('wp_head', 'atrest_add_ajax_url_script');

/**
 * Post title generating for death-notices
 */
add_action('admin_head', function () {
    global $post;
    if (!is_admin() || !$post || $post->post_type !== 'death-notices') {
        return;
    }
    ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const titleField = document.getElementById('title');
            if (!titleField) return;

            // Styles and lock
            titleField.readOnly = true;
            titleField.style.background = '#f5f5f5';
            titleField.style.cursor = 'default';
            titleField.placeholder = 'Please fill the fields below';

            // Remove default WP text
            const promptText = document.getElementById('title-prompt-text');
            if (promptText) {
                promptText.remove();
            }

            function getFieldValue(name) {
                const input = document.querySelector(`.acf-field[data-name="${name}"] input`);
                return input ? input.value.trim() : '';
            }

            function updateTitle() {
                const name = getFieldValue('name');
                const surname = getFieldValue('surname');
                const nee = getFieldValue('nee');

                let surnameBlock = surname;
                if (nee) {
                    surnameBlock += ' (née ' + nee + ')';
                }

                let title = surnameBlock;
                if (name) {
                    title += ', ' + name;
                }

                titleField.value = title.trim();
            }

            // Initialize
            updateTitle();

            // Listeners
            ['name', 'surname', 'nee'].forEach(field => {
                const input = document.querySelector(`.acf-field[data-name="${field}"] input`);
                if (input) {
                    input.addEventListener('input', updateTitle);
                }
            });
        });
    </script>
    <?php
});

/**
 * Disable default emails
 */
add_filter('send_email_change_email', '__return_false');
add_filter('send_password_change_email', '__return_false');
remove_action('register_new_user', 'wp_send_new_user_notifications');
remove_action('edit_user_created_user', 'wp_send_new_user_notifications');
remove_action('user_register', 'wp_send_new_user_notifications');

/**
 * Disable plugin updates
 */
function atrest_disable_plugin_updates($value) {
    if (isset($value) && is_object($value)) {
        if (isset($value->response['advanced-custom-fields-pro/acf.php'])) {
            unset($value->response['advanced-custom-fields-pro/acf.php']);
        }
    }
    return $value;
}
add_filter('site_transient_update_plugins', 'atrest_disable_plugin_updates');

function atrest_disable_plugin_updates_perfmatters($value) {
    if (isset($value) && is_object($value)) {
        if (isset($value->response['perfmatters/perfmatters.php'])) {
            unset($value->response['perfmatters/perfmatters.php']);
        }
    }
    return $value;
}
add_filter('site_transient_update_plugins', 'atrest_disable_plugin_updates_perfmatters');

function atrest_disable_plugin_updates_facetwp($value) {
    if (isset($value) && is_object($value)) {
        if (isset($value->response['facetwp/index.php'])) {
            unset($value->response['facetwp/index.php']);
        }
    }
    return $value;
}
add_filter('site_transient_update_plugins', 'atrest_disable_plugin_updates_facetwp');

/**
 * Disable SVG stripes
 */
remove_action('wp_enqueue_scripts', 'wp_enqueue_global_styles');
remove_action('wp_body_open', 'wp_global_styles_render_svg_filters');

/**
 * Rename posts to news
 */
add_filter('register_post_type_args', 'atrest_rename_posts_to_news', 10, 2);
function atrest_rename_posts_to_news($args, $post_type) {
    if ($post_type === 'post') {
        $args['labels'] = array(
            'name'                  => 'Resources',
            'singular_name'         => 'Resources',
            'add_new'               => 'Add Post',
            'add_new_item'          => 'Add New Post',
            'edit_item'             => 'Edit Post',
            'new_item'              => 'New Post',
            'view_item'             => 'View Post',
            'search_items'          => 'Search Posts',
            'not_found'             => 'No Posts found',
            'not_found_in_trash'    => 'No Posts found in Trash',
            'all_items'             => 'All Posts',
            'menu_name'             => 'Resources',
            'name_admin_bar'        => 'Resources',
        );
        $args['menu_icon'] = 'dashicons-playlist-video';
    }
    return $args;
}

/**
 * Disable image threshold
 */
add_filter('big_image_size_threshold', '__return_false');

/**
 * Hide admin bar for non-administrators
 */
add_action('after_setup_theme', function () {
    if (is_user_logged_in() && !current_user_can('administrator')) {
        show_admin_bar(false);
    }
});

/**
 * Disable autocomplete for registration
 */
function atrest_um_custom_registration_autocomplete() {
    if (is_page('register')) {
        ?>
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', function() {
                var form = document.querySelector('.um-register form');
                if (form) {
                    form.setAttribute('autocomplete', 'off');
                    var inputs = form.querySelectorAll('input');
                    inputs.forEach(function(input) {
                        input.setAttribute('autocomplete', 'off');
                    });
                }
            });
        </script>
        <?php
    }
}
add_action('wp_footer', 'atrest_um_custom_registration_autocomplete');

/**
 * Custom error message for login
 */
add_action('wp_footer', 'atrest_custom_um_change_error_message');
function atrest_custom_um_change_error_message() {
    if (um_is_core_page('login')) {
        ?>
        <script type="text/javascript">
            jQuery(document).ready(function($) {
                $('.um-field-error').each(function() {
                    if ($(this).text().trim() === 'Password is incorrect. Please try again.') {
                        $(this).text('Invalid Credentials. Please try again.');
                        $("#user_password-379").removeClass('um-error');
                    }
                });
            });
        </script>
        <?php
    }
}

/**
 * Add symbols to password
 */
add_filter('um_change_password_strong_regex', function($regex) {
    return "/^[a-zA-Z0-9!\"#$%&'()*+,\-./:;<=>?@\[\\\]^_`{|}~§€]+$/";
});

/**
 * Registration email validation
 */
add_action('um_custom_field_validation_user_email_details', 'atrest_um_custom_validate_user_email_details', 999, 3);
function atrest_um_custom_validate_user_email_details($key, $array, $args) {
    if ($key == 'user_email' && isset($args['user_email'])) {
        if (isset(UM()->form()->errors['user_email'])) {
            unset(UM()->form()->errors['user_email']);
        }
        if (empty($args['user_email'])) {
            UM()->form()->add_error('user_email', __('E-mail Address is required', 'ultimate-member'));
        } elseif (!is_email($args['user_email'])) {
            UM()->form()->add_error('user_email', __('The email you entered is invalid', 'ultimate-member'));
        } elseif (email_exists($args['user_email'])) {
            UM()->form()->add_error('user_email', __('The email you entered is already registered', 'ultimate-member'));
        }
    }
}

/**
 * Email validation for Ultimate Member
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
 * Reset password 24 hours
 */
add_filter('um_reset_password_link_expiration', function() {
    return 86400;
});

/**
 * Password reset expiration
 */
add_filter('password_reset_expiration', function($expiration) {
    return 86400;
});

/**
 * Password reset redirect
 */
add_action('template_redirect', function() {
    if (is_page('password-reset') && isset($_GET['updated']) && $_GET['updated'] === 'expiredkey') {
        wp_redirect(home_url('/password-reset-link-expired/'));
        exit;
    }
});

/**
 * Custom login session expiration
 */
function atrest_custom_login_session_expiration($expiration, $user_id, $remember) {
    return 86400; // 24 hours
}
add_filter('auth_cookie_expiration', 'atrest_custom_login_session_expiration', 10, 3);

/**
 * Disable admin email notification on user creation
 */
add_filter('wp_new_user_notification_email_admin', '__return_false');

/**
 * Move comments meta box
 */
function atrest_move_comments_meta_box() {
    remove_meta_box('commentsdiv', 'post', 'normal');
    add_meta_box('commentsdiv', __('Comments'), 'post_comment_meta_box', 'post', 'normal', 'low');
}
add_action('add_meta_boxes', 'atrest_move_comments_meta_box');

/**
 * Force post title globally
 */
function atrest_force_post_title_globally() {
    global $post;
    
    if (!$post) return;
    
    $post_types = ['death-notices', 'family-notices', 'funeral-homes'];
    
    if (in_array($post->post_type, $post_types)) {
        ?>
        <script type="text/javascript">
            jQuery(document).ready(function($) {
                var titleField = $('#title');
                if (titleField.length && titleField.val().trim() === '') {
                    titleField.attr('required', 'required');
                    titleField.css('border-color', '#dc3232');
                    
                    $('form#post').on('submit', function(e) {
                        if (titleField.val().trim() === '') {
                            e.preventDefault();
                            alert('Please enter a title for this post.');
                            titleField.focus();
                            return false;
                        }
                    });
                }
            });
        </script>
        <?php
    }
}
add_action('admin_footer', 'atrest_force_post_title_globally');

/**
 * Future date fix on death date
 */
add_action('acf/input/admin_footer', function () {
    ?>
    <script type="text/javascript">
        (function($) {
            acf.add_filter('date_picker_args', function(args, $field) {
                args['maxDate'] = 0;
                return args;
            });
        })(jQuery);
    </script>
    <?php
});

/**
 * Post title min/max length validation for custom post types
 */
function atrest_validate_post_title_length($data, $postarr) {
    $post_type = $data['post_type'];
    
    $restrictions = [
        'death-notices' => ['min' => 3, 'max' => 50],
        'family-notices' => ['min' => 3, 'max' => 50],
        'funeral-homes' => ['min' => 3, 'max' => 50],
    ];
    
    if (isset($restrictions[$post_type])) {
        $min_length = $restrictions[$post_type]['min'];
        $max_length = $restrictions[$post_type]['max'];
        $title_length = mb_strlen($data['post_title']);
        
        if ($title_length > $max_length) {
            $data['post_title'] = mb_substr($data['post_title'], 0, $max_length);
        }
    }
    
    return $data;
}
add_filter('wp_insert_post_data', 'atrest_validate_post_title_length', 10, 2);

/**
 * Add min/max length restrictions for title fields in admin
 */
add_action('admin_head', function () {
    global $post;
    if (!is_admin() || !$post) {
        return;
    }
    
    $restrictions = [
        'death-notices' => ['min' => 3, 'max' => 50, 'label' => 'Title'],
        'family-notices' => ['min' => 3, 'max' => 50, 'label' => 'Title'],
        'funeral-homes' => ['min' => 3, 'max' => 50, 'label' => 'Funeral home name'],
    ];
    
    if (!isset($restrictions[$post->post_type])) {
        return;
    }
    
    $config = $restrictions[$post->post_type];
    ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const titleField = document.getElementById('title');
            if (!titleField) return;

            titleField.setAttribute('minlength', '<?php echo $config['min']; ?>');
            titleField.setAttribute('maxlength', '<?php echo $config['max']; ?>');

            const form = document.getElementById('post');
            if (form) {
                form.addEventListener('submit', function (e) {
                    const titleValue = titleField.value.trim();
                    
                    if (titleValue.length < <?php echo $config['min']; ?>) {
                        e.preventDefault();
                        alert('<?php echo $config['label']; ?> must be at least <?php echo $config['min']; ?> characters.');
                        titleField.focus();
                        return false;
                    }
                    
                    if (titleValue.length > <?php echo $config['max']; ?>) {
                        e.preventDefault();
                        alert('<?php echo $config['label']; ?> must not exceed <?php echo $config['max']; ?> characters.');
                        titleField.focus();
                        return false;
                    }
                });
            }
        });
    </script>
    <?php
});

/**
 * Show correct counts for non-administrators
 */
add_filter('wp_count_posts', function($counts, $type, $perm) {
    global $pagenow;

    // Only in admin, only on edit.php
    if (is_admin() && $pagenow === 'edit.php') {
        $current_user = wp_get_current_user();

        // If not admin
        if (!in_array('administrator', $current_user->roles)) {
            // Create new counter by statuses
            $new_counts = (object) array(
                'publish' => 0,
                'pending' => 0,
                'draft' => 0,
                'future' => 0,
                'private' => 0,
                'trash' => 0,
                'auto-draft' => 0,
                'inherit' => 0,
                'request-pending' => 0,
                'request-confirmed' => 0,
                'request-failed' => 0,
                'request-completed' => 0,
            );

            // Get all posts of current user and type
            $args = array(
                'post_type'      => $type,
                'author'         => $current_user->ID,
                'post_status'    => array_keys(get_post_stati()),
                'posts_per_page' => -1,
                'fields'         => 'post_status',
            );
            $user_posts = get_posts($args);

            // Count how many of each status
            if (!empty($user_posts)) {
                foreach ($user_posts as $post_status) {
                    if (isset($new_counts->{$post_status->post_status})) {
                        $new_counts->{$post_status->post_status}++;
                    }
                }
            }

            return $new_counts;
        }
    }

    return $counts;
}, 10, 3);

/**
 * Always sort by date
 */
add_filter('facetwp_query_args', function($args) {
    $args['orderby'] = 'date';
    $args['order'] = 'ASC';
    return $args;
});

/**
 * Show only posts related to current user
 */
add_action('pre_get_posts', function ($query) {
    if (
        is_admin() &&
        $query->is_main_query() &&
        !current_user_can('administrator')
    ) {
        $post_type = $query->get('post_type');
        if (empty($post_type)) {
            $post_type = 'post';
        }
        $post_types = get_post_types(['public' => true], 'names');
        if (in_array($post_type, $post_types)) {
            $query->set('author', get_current_user_id());
        }
    }
});

/**
 * Related notices only for admins
 */
add_filter('acf/prepare_field/name=show-featured-notices', function ($field) {
    if (!current_user_can('administrator')) {
        return false;
    }
    return $field;
});

/**
 * Only related funeral homes
 */
add_filter('acf/fields/post_object/query/name=funeral-homes', function ($args, $field, $post) {
    if (!current_user_can('administrator')) {
        $args['author'] = get_current_user_id();
    }
    return $args;
}, 10, 3);

/**
 * ACF update value filter
 */
add_filter('acf/update_value', function ($value, $post_id, $field) {
    if (!is_admin()) {
        remove_filter('content_save_pre', 'wp_filter_post_kses');
    }
    return $value;
}, 10, 3);

/**
 * Allow iframe in content
 */
add_filter('wp_kses_allowed_html', function ($tags, $context) {
    if ($context === 'post') {
        $tags['iframe'] = [
            'src' => true,
            'width' => true,
            'height' => true,
            'frameborder' => true,
            'allowfullscreen' => true,
            'allow' => true
        ];
    }
    return $tags;
}, 10, 2); 

/**
 * Shortcode: Custom password change form (UM-free)
 * Usage: [atrest_password_change]
 */
add_shortcode('atrest_password_change', function () {
    if (!is_user_logged_in()) {
        return '';
    }

    $messages = [];
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_atrest_pw_nonce']) && wp_verify_nonce((string) wp_unslash($_POST['_atrest_pw_nonce']), 'atrest_pw_change')) {
        $current = isset($_POST['current_user_password']) ? (string) wp_unslash($_POST['current_user_password']) : '';
        $pass1 = isset($_POST['user_password']) ? (string) wp_unslash($_POST['user_password']) : '';
        $pass2 = isset($_POST['confirm_user_password']) ? (string) wp_unslash($_POST['confirm_user_password']) : '';

        $uid = get_current_user_id();
        $user = get_user_by('id', $uid);

        if (!$user instanceof WP_User) {
            $errors[] = 'User not found.';
        }
        if ($current === '' || !wp_check_password($current, $user->user_pass, $user->ID)) {
            $errors[] = 'Current password is incorrect.';
        }
        if ($pass1 === '' || $pass2 === '') {
            $errors[] = 'Please enter and confirm your new password.';
        } elseif ($pass1 !== $pass2) {
            $errors[] = 'Passwords do not match.';
        } elseif (strlen($pass1) < 8) {
            $errors[] = 'Use 8 or more characters.';
        }

        if (empty($errors)) {
            // Get user roles before logout
            $roles = (array) $user->roles;
            
            // Change password first
            add_filter('send_password_change_email', '__return_false', 99);
            wp_set_password($pass1, $user->ID);
            
            // Logout user
            wp_logout();
            
            // Redirect to appropriate login page based on role
            if (in_array('funeral_director', $roles)) {
                wp_redirect(home_url('/log-in/?role=funeral_director&password_changed=1'));
            } else {
                wp_redirect(home_url('/log-in/?password_changed=1'));
            }
            exit;
        }
    }

    ob_start();
    if (!empty($errors)) {
        echo '<div class="um-field-error" style="margin-bottom:12px">' . esc_html(implode(' ', $errors)) . '</div>';
    }
    if (!empty($messages)) {
        echo '<div class="um-field-success" style="margin-bottom:12px">' . esc_html(implode(' ', $messages)) . '</div>';
    }
    ?>
    <div class="bde-shortcode-325-135 bde-shortcode is--um-form is--um-profile">
        <div class="um um-custom-shortcode-tab uimob800" style="opacity: 1;">
            <div class="um-form">
                <form method="post" action="">
                    <?php wp_nonce_field('atrest_pw_change', '_atrest_pw_nonce'); ?>

                    <div id="um_field_0_current_user_password" class="um-field um-field-password  um-field-user_password um-field-password um-field-type_password" data-key="current_user_password">
                        <div class="um-field-label"><label for="current_user_password">Current Password</label><div class="um-clear"></div></div>
                        <div class="um-field-area"><div class="um-field-area-password">
                            <input class="um-form-field valid" type="password" name="current_user_password" id="current_user_password" value="" placeholder="Current password" data-validate="" data-key="current_user_password" aria-invalid="false">
                            <span class="um-toggle-password"><i class="um-icon-eye"></i></span>
                        </div></div>
                    </div>

                    <div id="um_field_0_user_password" class="um-field um-field-password  um-field-user_password um-field-password um-field-type_password" data-key="user_password">
                        <div class="um-field-label"><label for="user_password">Password</label><div class="um-clear"></div></div>
                        <div class="um-field-area"><div class="um-field-area-password">
                            <input class="um-form-field valid" type="password" name="user_password" id="user_password" value="" placeholder="New password" data-validate="" data-key="user_password" aria-invalid="false">
                            <span class="um-toggle-password"><i class="um-icon-eye"></i></span>
                        </div></div>
                    </div>

                    <div id="um_field_0_confirm_user_password" class="um-field um-field-password  um-field-user_password um-field-password um-field-type_password" data-key="confirm_user_password">
                        <div class="um-field-label"><label for="confirm_user_password">Confirm Password</label><div class="um-clear"></div></div>
                        <div class="um-field-area"><div class="um-field-area-password">
                            <input class="um-form-field valid" type="password" name="confirm_user_password" id="confirm_user_password" value="" placeholder="Confirm Password" data-validate="" data-key="confirm_user_password" aria-invalid="false">
                            <span class="um-toggle-password"><i class="um-icon-eye"></i></span>
                        </div></div>
                    </div>

                    

                    <div class="um-col-alt um-col-alt-b">
                        <div class="um-left">
                            <input type="submit" name="um_account_submit" id="um_account_submit_password" class="um-button" value="Submit new password">
                        </div>
                        <div class="um-clear"></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
});

/**
 * Shortcode: Custom password reset request form
 * Usage: [atrest_password_reset_request]
 */
add_shortcode('atrest_password_reset_request', function () {
    $messages = [];
    $errors = [];

    // Check if this is a password reset form (with key and login)
    $is_custom_reset = isset($_GET['funeral_director_reset']) && $_GET['funeral_director_reset'] == 1;
    $key = isset($_GET['key']) ? sanitize_text_field($_GET['key']) : '';
    $login = isset($_GET['login']) ? sanitize_user($_GET['login']) : '';

    if ($is_custom_reset && !empty($key) && !empty($login)) {
        // PASSWORD RESET FORM
        $user = check_password_reset_key($key, $login);
        
        if (is_wp_error($user)) {
            wp_redirect(home_url('/password-reset-link-expired/'));
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_password'], $_POST['confirm_user_password'])) {
            $pass1 = isset($_POST['user_password']) ? (string) wp_unslash($_POST['user_password']) : '';
            $pass2 = isset($_POST['confirm_user_password']) ? (string) wp_unslash($_POST['confirm_user_password']) : '';
            
            if ($pass1 === $pass2 && strlen($pass1) >= 8) {
                wp_set_password($pass1, $user->ID);
                
                // Send FD "All set" email if applicable (only for FD users from registration funnel)
                $roles = (array) $user->roles;
                if (function_exists('atrest_fd_send_all_set_email') && in_array('funeral_director', $roles, true) && !get_user_meta($user->ID, 'fd_all_set_email_sent', true)) {
                    // Mark that this password reset came from FD registration funnel
                    update_user_meta($user->ID, 'fd_password_reset_from_funnel', 1);
                    atrest_fd_send_all_set_email($user);
                    update_user_meta($user->ID, 'fd_all_set_email_sent', 1);
                }
                
                // Make sure UM status is approved
                if (function_exists('UM')) {
                    try { UM()->common()->users()->set_status($user->ID, 'approved'); } catch (Throwable $e) { }
                }
                
                // Redirect based on user role
                $roles = (array) $user->roles;
                if (in_array('funeral_director', $roles, true)) {
                    wp_redirect(home_url('/log-in/?role=funeral_director&password_changed=1'));
                } else {
                    wp_redirect(home_url('/log-in/?password_changed=1'));
                }
                exit;
            } else {
                $errors[] = 'Passwords do not match or are too short (minimum 8 characters).';
            }
        }

        // Show password reset form
        ob_start();
        ?>
        <div class="um um-password um-um_password_id uimob500" style="opacity: 1;">
            <div class="um-form">
                <form method="post" action="">
                    <div id="fd_field_0_user_password" class="um-field um-field-password um-field-user_password um-field-password um-field-type_password" data-key="user_password">
                        <div class="um-field-label">
                            <label for="fd_user_password">New Password</label>
                            <div class="um-clear"></div>
                        </div>
                        <div class="um-field-area">
                            <div class="um-field-area-password">
                                <input class="um-form-field valid" type="password" name="user_password" id="fd_user_password" value="" placeholder="Enter new password" data-validate="" data-key="user_password">
                                <span class="um-toggle-password"><i class="um-icon-eye"></i></span>
                            </div>
                        </div>
                    </div>

                    <div id="fd_field_0_confirm_user_password" class="um-field um-field-password um-field-user_password um-field-password um-field-type_password" data-key="confirm_user_password">
                        <div class="um-field-label">
                            <label for="fd_confirm_user_password">Confirm Password</label>
                            <div class="um-clear"></div>
                        </div>
                        <div class="um-field-area">
                            <div class="um-field-area-password">
                                <input class="um-form-field valid" type="password" name="confirm_user_password" id="fd_confirm_user_password" value="" placeholder="Confirm Password" data-validate="" data-key="confirm_user_password">
                                <span class="um-toggle-password"><i class="um-icon-eye"></i></span>
                            </div>
                        </div>
                    </div>

                    <div class="um-col-alt um-col-alt-b">
                        <div class="um-center">
                            <input type="submit" value="Create password" class="um-button" id="fd-um-submit-btn" disabled="">
                        </div>
                        <div class="um-clear"></div>
                    </div>
                </form>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    // EMAIL REQUEST FORM
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_atrest_reset_nonce']) && wp_verify_nonce((string) wp_unslash($_POST['_atrest_reset_nonce']), 'atrest_reset_request')) {
        $email = isset($_POST['user_email']) ? sanitize_email((string) wp_unslash($_POST['user_email'])) : '';

        if (empty($email) || !is_email($email)) {
            $errors[] = 'Please enter a valid email address.';
        } else {
            $user = get_user_by('email', $email);
            if (!$user) {
                // Don't reveal if email exists or not for security
                $messages[] = 'If an account with that email exists, we have sent a password reset link.';
            } else {
                // Generate reset key and send email
                $key = get_password_reset_key($user);
                if (!is_wp_error($key)) {
                    $reset_url = home_url("/password-reset/?funeral_director_reset=1&key=$key&login=" . rawurlencode($user->user_login));
                    
                    // Send custom email using HTML template
                    $subject = 'Reset your password';
                    $user_first_name = get_user_meta($user->ID, 'first_name', true) ?: $user->display_name;
                    
                    $message = '<table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
<tbody>
<tr>
<td style="padding: 56px 20px" align="center">
<table style="max-width: 662px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
<tbody>
<tr>
<td style="padding-bottom: 24px" align="left"><img style="display: block" src="' . home_url('/wp-content/uploads/2025/03/AtRest-logo.jpg') . '" alt="Logo" width="163" height="48" /></td>
</tr>
</tbody>
</table>
<table style="max-width: 662px;background-color: #ffffff;border-radius: 8px;padding: 32px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
<tbody>
<tr>
<td style="font-family: \'Roboto\', Arial, sans-serif;font-size: 22px;color: #858b96;font-weight: 500;padding-bottom: 32px">Reset your password</td>
</tr>
<tr>
<td style="font-family: \'Roboto\', Arial, sans-serif;font-size: 32px;font-weight: 400;color: #151411;line-height: 1.3em;padding-bottom: 32px">Dear, ' . esc_html($user_first_name) . '!</td>
</tr>
<tr>
<td style="font-family: \'Roboto\', Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.5em;padding-bottom: 32px">Someone has requested a password reset for your At Rest account. If this was a mistake, ignore this email and nothing will happen. Click the link below to reset your password:</td>
</tr>
<tr>
<td style="padding-bottom: 32px" align="left"><a style="display: inline-block;width: 285px;padding: 17px 0;background: #802F36;font-size: 16px;font-weight: 600;font-family: \'Roboto\', Arial, sans-serif;color: white;text-decoration: none;text-align: center;border-radius: 50px" href="' . esc_url($reset_url) . '"> RESET YOUR PASSWORD</a></td>
</tr>
<tr>
<td style="padding: 20px;background: #FAFAFA;border-radius: 20px">
<table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
<tbody>
<tr>
<td align="left" valign="top" width="40"><img style="display: block" src="' . home_url('/wp-content/uploads/2025/05/24.png') . '" width="24" height="26" /></td>
<td style="font-family: \'Roboto\', Arial, sans-serif;font-size: 16px;line-height: 1.5em;color: #151411">This link is valid for 24 hours. If you don\'t reset your password within this time, you\'ll need to request a new link.</td>
</tr>
</tbody>
</table>
</td>
</tr>
<tr>
<td style="font-family: \'Roboto\', Arial, sans-serif;font-size: 16px;line-height: 1.5em;padding: 32px 0">In case of any questions or issues, reach us via <a style="border-bottom: 1px solid #802F36;color: #802f36;text-decoration: none" href="mailto:support@atrest.ie"> support@atrest.ie </a></td>
</tr>
<tr>
<td style="font-family: \'Roboto\', Arial, sans-serif;font-size: 18px;line-height: 1.5em;color: #151411">Best regards,<br />At Rest</td>
</tr>
</tbody>
</table>
</td>
</tr>
</tbody>
</table>';
                    
                    $headers = array('Content-Type: text/html; charset=UTF-8');
                    
                    $sent = wp_mail($email, $subject, $message, $headers);
                    if ($sent) {
                        // Redirect to password reset page with success parameter
                        wp_redirect(add_query_arg('updated', 'checkemail', home_url('/password-reset/')));
                        exit;
                    } else {
                        $errors[] = 'Unable to send reset email. Please try again.';
                    }
                } else {
                    $errors[] = 'Unable to generate reset key. Please try again.';
                }
            }
        }
    }

    ob_start();
    ?>
    <div class="um um-account">
        <div class="um-form">
            <?php if (!empty($messages)): ?>
                <div class="um-message um-message-success">
                    <?php foreach ($messages as $message): ?>
                        <p><?php echo esc_html($message); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="um-message um-message-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo esc_html($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" class="um-form">
                <?php wp_nonce_field('atrest_reset_request', '_atrest_reset_nonce'); ?>
                
                <div id="um_field_0_user_email" class="um-field um-field-text um-field-user_email um-field-type_text" data-key="user_email">
                    <div class="um-field-label">
                        <label for="user_email">Email Address</label>
                        <div class="um-clear"></div>
                    </div>
                    <div class="um-field-area">
                        <input class="um-form-field valid" type="email" name="user_email" id="user_email" value="<?php echo esc_attr(isset($_POST['user_email']) ? $_POST['user_email'] : ''); ?>" placeholder="Email" data-validate="" data-key="user_email" aria-invalid="false">
                    </div>
                </div>

                <div class="um-col-alt um-col-alt-b">
                    <div class="um-left">
                        <input type="submit" name="atrest_reset_submit" id="atrest_reset_submit" class="um-button" value="Send Link" disabled>
                    </div>
                    <div class="um-clear"></div>
                </div>
            </form>
        </div>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const emailInput = document.getElementById('user_email');
        const submitBtn = document.getElementById('atrest_reset_submit');
        
        function validateEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }
        
        function toggleSubmitButton() {
            const email = emailInput.value.trim();
            if (email.length > 0 && validateEmail(email)) {
                submitBtn.disabled = false;
            } else {
                submitBtn.disabled = true;
            }
        }
        
        emailInput.addEventListener('input', toggleSubmitButton);
        emailInput.addEventListener('blur', toggleSubmitButton);
        emailInput.addEventListener('keyup', toggleSubmitButton);
        
        // Force initial state - always disabled on load
        submitBtn.disabled = true;
    });
    </script>
    <?php
    return ob_get_clean();
});

// Redirect funeral directors to their dashboard (post ID 4317) when visiting non-dashboard frontend URLs
add_action('template_redirect', function() {
    if (!is_user_logged_in()) {
        return;
    }

    if (is_admin()) {
        return;
    }

    // Avoid redirects during AJAX/REST/CRON and login requests
    if (defined('DOING_AJAX') && DOING_AJAX) {
        return;
    }
    if (defined('REST_REQUEST') && REST_REQUEST) {
        return;
    }
    if (defined('DOING_CRON') && DOING_CRON) {
        return;
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
    
    // Skip redirect for table view pages explicitly marked with ?table=true
    if (isset($_GET['table']) && $_GET['table'] === 'true') {
        return;
    }
    if (strpos($request_uri, 'wp-login.php') !== false) {
        return;
    }

    // Skip redirect for explicit logout page
    if (strpos($request_uri, '/log-out/') !== false) {
        return;
    }

    // Skip redirect for checkout pages
    if (strpos($request_uri, '/checkout/') !== false) {
        return;
    }

    // Skip redirect for payment cart pages
    if (isset($_GET['pay_cart']) && $_GET['pay_cart'] == '1') {
        return;
    }

    // Skip redirect for death notice preview pages
    if (isset($_GET['preview_slug']) && isset($_GET['preview']) && $_GET['preview'] == 'true') {
        return;
    }

    // Skip redirect for death notice post pages
    if (isset($_GET['post_type']) && $_GET['post_type'] == 'death-notices' && isset($_GET['p'])) {
        return;
    }

    // Skip redirect for specific post IDs 5900, 4347, 37, 39, and 2248
    $current_post_id = get_the_ID();
    if (in_array($current_post_id, [5900, 4347, 37, 39, 2248], true)) {
        return;
    }

    // Skip redirect if viewing own single post
    if (is_singular()) {
        $own_post_id = get_queried_object_id();
        if ($own_post_id) {
            $author_id = (int) get_post_field('post_author', $own_post_id);
            if ($author_id === (int) get_current_user_id()) {
                return;
            }
        }
    }

    $current_user = wp_get_current_user();
    
    if (!$current_user || empty($current_user->roles) || !in_array('funeral_director', (array) $current_user->roles, true)) {
        return;
    }

    // Target dashboard URL (post ID 4317)
    $dashboard_url = get_permalink(4317);
    if (!$dashboard_url) {
        return;
    }

    // If already on a funeral director URL or exactly on the dashboard, do nothing
    if (strpos($request_uri, '/funeral-director/') !== false) {
        return;
    }

    // Prevent redirect loops
    $current_url = (is_ssl() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $request_uri;
    if (trailingslashit($current_url) === trailingslashit($dashboard_url)) {
        return;
    }

    wp_safe_redirect($dashboard_url, 302);
    exit;
});

/**
 * Make first_name and last_name required when creating users in WordPress admin
 */
add_action('user_new_form', function($type) {
    if ($type === 'add-new-user') {
        ?>
        <script>
        jQuery(document).ready(function($) {
            // Add required attribute to first_name and last_name fields
            $('#first_name, #last_name').attr('required', 'required');
            
            // Add form-required class to the table rows (like WordPress does for required fields)
            $('#first_name, #last_name').closest('tr').addClass('form-required');
            
            // Add visual indicator with WordPress style
            $('#first_name, #last_name').closest('tr').find('label').append(' <span class="description">(required)</span>');
            
            // Add validation on form submit
            $('form#adduser, form#createuser').on('submit', function(e) {
                var firstName = $('#first_name').val().trim();
                var lastName = $('#last_name').val().trim();
                
                // Clear previous validation states
                $('#first_name, #last_name').closest('tr').removeClass('form-invalid');
                $('#first_name, #last_name').css('border-color', '');
                
                if (!firstName || !lastName) {
                    e.preventDefault();
                    
                    if (!firstName) {
                        $('#first_name').closest('tr').addClass('form-invalid');
                        $('#first_name').focus().css('border-color', '#d63638');
                    }
                    
                    if (!lastName) {
                        $('#last_name').closest('tr').addClass('form-invalid');
                        $('#last_name').focus().css('border-color', '#d63638');
                    }
                    
                    return false;
                }
            });
        });
        </script>
        <?php
    }
});

add_filter('woocommerce_email_order_items_args', fn($a) => array_merge($a, ['show_image' => false]));
add_filter('woocommerce_placeholder_img_src', '__return_empty_string');


add_action('wp_head', function () {
    // Check if URL contains ?return_provider=google&ref=4
    if (
        isset($_GET['return_provider']) &&
        $_GET['return_provider'] === 'google' &&
        isset($_GET['ref']) &&
        $_GET['ref'] === '4'
    ) {
        // Add inline CSS to hide the social login buttons
        echo '<style>
            .um-social-login-btns {
                display: none !important;
            }
        </style>';
    }
});