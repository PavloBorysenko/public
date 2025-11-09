<?php
/**
 * Comments and Bookmarks Functions
 * 
 * This file contains all comment-related functions, bookmark functionality,
 * and user interaction features.
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enqueue Custom Comment Script
 */
function atrest_enqueue_custom_comment_script() {
    if (is_singular('death-notices')) {
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function ($) {
            $("#nextStep > button").click(function (e) {
                e.preventDefault();
                if (!$(this).prop("disabled")) {
                    let author = $("#author").val();
                    let comment = $("#comment-text").val();

                    $("#commentName").text(author);
                    $("#commentText").text(comment);

                    $("#comment-step-1").hide();
                    $("#comment-step-2").show();
                }
            });

            $("#goBack > button").click(function (e) {
                e.preventDefault();
                $("#comment-step-1").show();
                $("#comment-step-2").hide();
            });

            $("#goFirst > a").click(function () {
                $("#comment-step-1").show();
                $("#comment-step-2, #comment-step-3").hide();

                $("#author").val("");
                $("#comment-text").val("");
            });

            $("#sendComment > button").click(function (e) {
                e.preventDefault();
                let author = $("#author").val();
                let comment = $("#comment-text").val();

                // Show preloader before sending AJAX request
                $(".is--preloader").addClass("visible");

                $.ajax({
                    url: ajaxurl,
                    type: "POST",
                    data: {
                        action: "submit_comment",
                        author: author,
                        comment: comment,
                        post_id: post_id
                    },
                    success: function (response) {
                        // Hide preloader after response
                        $(".is--preloader").removeClass("visible");
                        if (response.success) {
                            $("#comment-step-2").hide();
                            $("#comment-step-3").css("display", "flex");
                        } else {
                            alert("Error: " + response.data.message);
                        }
                    },
                    error: function (xhr, status, error) {
                        // Hide preloader on error
                        $(".is--preloader").removeClass("visible");
                        alert("An error occurred while submitting your comment. Please try again.");
                    }
                });
            });
        });
        </script>
        <?php
    }
}
add_action('wp_footer', 'atrest_enqueue_custom_comment_script');

/**
 * Add AJAX URL and Post ID to JavaScript
 */
function atrest_add_ajaxurl_and_post_id_to_js() {
    if (is_single()) {
        global $post;
        $post_id = $post->ID;
        ?>
        <script type="text/javascript">
            var ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
            var post_id = <?php echo $post_id; ?>;
        </script>
        <?php
    }
}
add_action('wp_head', 'atrest_add_ajaxurl_and_post_id_to_js');

/**
 * Check for disallowed words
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
 * Handle Comment Submission
 */
function atrest_handle_comment_submission() {
    if (isset($_POST['author']) && isset($_POST['comment']) && isset($_POST['post_id'])) {
        $author = sanitize_text_field($_POST['author']);
        $comment = sanitize_textarea_field($_POST['comment']);
        $post_id = intval($_POST['post_id']);


        if (empty($author) || empty($comment) || empty($post_id)) {
            wp_send_json_error(array('message' => 'All fields are required.'));
        }

        $has_disallowed = atrest_contains_disallowed_words($author) || atrest_contains_disallowed_words($comment);

        $comment_data = array(
            'comment_post_ID' => $post_id,
            'comment_author' => $author,
            'comment_content' => $comment,
            'comment_approved' => $has_disallowed ? 0 : 1,
        );

        // If user is logged in, set user_id
        if (is_user_logged_in()) {
            $current_user = wp_get_current_user();
            $comment_data['user_id'] = $current_user->ID;
            $comment_data['comment_author_email'] = $current_user->user_email;
            $comment_data['comment_author_url'] = $current_user->user_url;
        }

        $comment_id = wp_insert_comment($comment_data);

        if ($comment_id) {
            // Add meta to track disallowed words
            if ($has_disallowed) {
                add_comment_meta($comment_id, 'contains_disallowed_words', true, true);
            }

            // If comment is auto-approved, send published email immediately
            if (!$has_disallowed) {
                // For logged-in users we have their email/name
                if (is_user_logged_in()) {
                    $current_user = wp_get_current_user();
                    if ($current_user && !empty($current_user->user_email) && function_exists('notify_user_condolence_status')) {
                        notify_user_condolence_status(
                            $current_user->user_email,
                            $current_user->display_name ? $current_user->display_name : $current_user->user_login,
                            $comment_id,
                            $post_id,
                            true
                        );
                    }
                } else {
                    // For guests, try to use provided fields if present
                    $guest_email = isset($comment_data['comment_author_email']) ? $comment_data['comment_author_email'] : '';
                    $guest_name  = isset($comment_data['comment_author']) ? $comment_data['comment_author'] : '';
                    if (!empty($guest_email) && function_exists('notify_user_condolence_status')) {
                        notify_user_condolence_status(
                            sanitize_email($guest_email),
                            sanitize_text_field($guest_name ?: 'User'),
                            $comment_id,
                            $post_id,
                            true
                        );
                    }
                }
            }

            wp_send_json_success(array('message' => 'Comment submitted successfully.'));
        } else {
            wp_send_json_error(array('message' => 'Failed to submit comment.'));
        }
    } else {
        wp_send_json_error(array('message' => 'Invalid request.'));
    }
}
add_action('wp_ajax_submit_comment', 'atrest_handle_comment_submission');
add_action('wp_ajax_nopriv_submit_comment', 'atrest_handle_comment_submission');

/**
 * Bookmark Button Shortcode
 */
function atrest_bookmark_button_shortcode($atts) {
    if (is_user_logged_in()) {
        $user_id = get_current_user_id();
        $death_notice_id = get_the_ID();
        $bookmarks = get_user_meta($user_id, 'death_notices_bookmarks', true);
        $is_bookmarked = in_array($death_notice_id, (array)$bookmarks);
        $button_class = $is_bookmarked ? 'remove-from-bookmarks' : 'add-to-bookmarks';
        
        return '<button class="bookmark-button ' . $button_class . '" data-id="' . $death_notice_id . '" data-user-id="' . $user_id . '"></button>';
    }
}
add_shortcode('bookmark_button', 'atrest_bookmark_button_shortcode');

/**
 * Subscribe User to Post
 */
function atrest_subscribe_user_to_post($email, $post_id) {
    if (empty($email) || empty($post_id)) return;

    error_log('[AUTO SUBSCRIBE] Adding subscription: ' . $email . ' to post_id: ' . $post_id);
    error_log('[AUTO SUBSCRIBE] Called from: ' . wp_debug_backtrace_summary());

    $subscriptions = get_option('post_update_subscriptions', []);
    if (!isset($subscriptions[$post_id])) {
        $subscriptions[$post_id] = [];
    }

    $subscriptions[$post_id][$email] = true;
    update_option('post_update_subscriptions', $subscriptions);
    
    error_log('[AUTO SUBSCRIBE] Updated subscriptions for post ' . $post_id . ': ' . print_r($subscriptions[$post_id], true));
}

/**
 * Unsubscribe User from Post
 */
function atrest_unsubscribe_user_from_post($email, $post_id) {
    if (empty($email) || empty($post_id)) return;

    $subscriptions = get_option('post_update_subscriptions', []);
    if (isset($subscriptions[$post_id][$email])) {
        unset($subscriptions[$post_id][$email]);

        if (empty($subscriptions[$post_id])) {
            unset($subscriptions[$post_id]);
        }

        update_option('post_update_subscriptions', $subscriptions);
    }
}

/**
 * Add to Bookmarks AJAX
 */
function atrest_add_to_bookmarks_ajax() {
    if (isset($_POST['user_id'], $_POST['death_notice_id'])) {
        $user_id = intval($_POST['user_id']);
        $death_notice_id = intval($_POST['death_notice_id']);
        
        error_log('[BOOKMARK] Adding to bookmarks: user_id=' . $user_id . ', post_id=' . $death_notice_id);
        
        $bookmarks = get_user_meta($user_id, 'death_notices_bookmarks', true);

        if (!is_array($bookmarks)) {
            $bookmarks = [];
        }

        if (!in_array($death_notice_id, $bookmarks)) {
            $bookmarks[] = $death_notice_id;
            update_user_meta($user_id, 'death_notices_bookmarks', $bookmarks);

            // Subscribe to updates
            $user = get_user_by('id', $user_id);
            if ($user && !empty($user->user_email)) {
                error_log('[BOOKMARK] Auto-subscribing user email: ' . $user->user_email . ' to post_id: ' . $death_notice_id);
                atrest_subscribe_user_to_post($user->user_email, $death_notice_id);
            } else {
                error_log('[BOOKMARK] ERROR: Could not get user or user email for user_id: ' . $user_id);
            }

            wp_send_json_success(['message' => 'Added to bookmarks']);
        }

        error_log('[BOOKMARK] Post already in bookmarks');
        wp_send_json_error(['message' => 'Already in bookmarks']);
    }

    error_log('[BOOKMARK] ERROR: Invalid request data');
    wp_send_json_error(['message' => 'Invalid request']);
}
add_action('wp_ajax_add_to_bookmarks', 'atrest_add_to_bookmarks_ajax');

/**
 * Remove from Bookmarks AJAX
 */
function atrest_remove_from_bookmarks_ajax() {
    if (isset($_POST['user_id'], $_POST['death_notice_id'])) {
        $user_id = intval($_POST['user_id']);
        $death_notice_id = intval($_POST['death_notice_id']);
        $bookmarks = get_user_meta($user_id, 'death_notices_bookmarks', true);

        if (!is_array($bookmarks)) {
            $bookmarks = [];
        }

        if (in_array($death_notice_id, $bookmarks)) {
            $bookmarks = array_diff($bookmarks, [$death_notice_id]);
            update_user_meta($user_id, 'death_notices_bookmarks', $bookmarks);

            // Unsubscribe from updates
            $user = get_user_by('id', $user_id);
            if ($user && !empty($user->user_email)) {
                atrest_unsubscribe_user_from_post($user->user_email, $death_notice_id);
            }

            wp_send_json_success(['message' => 'Removed from bookmarks']);
        }

        wp_send_json_error(['message' => 'Not found in bookmarks']);
    }

    wp_send_json_error(['message' => 'Invalid request']);
}
add_action('wp_ajax_remove_from_bookmarks', 'atrest_remove_from_bookmarks_ajax');

/**
 * Check Bookmark Status
 */
function atrest_check_bookmark_status() {
    $user_id = intval($_POST['user_id']);
    $post_id = intval($_POST['death_notice_id']);

    $bookmarks = get_user_meta($user_id, 'death_notices_bookmarks', true);
    $is_bookmarked = is_array($bookmarks) && in_array($post_id, $bookmarks);

    wp_send_json_success(['is_bookmarked' => $is_bookmarked]);
}
add_action('wp_ajax_check_bookmark_status', 'atrest_check_bookmark_status');

// Display User Bookmarks (non-FacetWP, client-side pagination via filter.js)
function atrest_display_user_bookmarks($atts) {
    $user_id = get_current_user_id();
    $bookmarks = get_user_meta($user_id, 'death_notices_bookmarks', true);

    ob_start();
    ?>
    <div class="bookmarks__wrap">
        <?php if (!empty($bookmarks) && is_array($bookmarks)) : ?>
            <h3>Search saved death notices</h3>

            <?php 
            $counties_data = [];

            $counties_query = new WP_Query([
                'post_type'      => 'database',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'orderby'        => 'title',
                'order'          => 'ASC',
            ]);

            if ($counties_query->have_posts()) {
                while ($counties_query->have_posts()) {
                    $counties_query->the_post();
                    $county_name = get_the_title();
                    $towns = [];

                    if (have_rows('towns')) {
                        while (have_rows('towns')) {
                            the_row();
                            $town_name = get_sub_field('towns-name');
                            if ($town_name) {
                                $towns[] = $town_name;
                            }
                        }
                    }

                    $counties_data[] = [
                        'county' => $county_name,
                        'towns'  => $towns,
                    ];
                }
                wp_reset_postdata();
            }

            ?>
              
            <script>
            window.databaseCounties = <?php echo wp_json_encode($counties_data); ?>;
            </script>

            <div class="form">
                <form class="filters__form">
                   <div class="form-user__field">
                        <input type="text" id="filter-fullname" placeholder="Type to search" class="form-user__input">
                        <button type="button" class="form-user__reset-btn" id="reset_fullname" style="display: none;">×</button>
                  </div>
                  <div class="form-user__field" style="display:none !important;">
                    <input type="text" id="filter-firstname" placeholder="Type to search" class="form-user__input">
                    <button type="button" class="form-user__reset-btn" id="reset_firstname" style="display: none;">×</button>
                  </div>

                  <div class="form-user__field" style="display:none !important;">
                    <input type="text" id="filter-surname" placeholder="Surname" class="form-user__input">
                    <button type="button" class="form-user__reset-btn" id="reset_surname" style="display: none;">×</button>
                  </div>

                  <div class="form-user__field" style="display:none !important;">
                    <input type="text" id="filter-nee" placeholder="Née" class="form-user__input">
                    <button type="button" class="form-user__reset-btn" id="reset_nee" style="display: none;">×</button>
                  </div>

                  <div class="form-user__field" style="display:none !important;">
                    <select id="filter-county" class="form-user__select">
                      <option value="" disabled selected>County</option>
                    </select>
                  </div>

                  <div class="form-user__field" style="display:none !important;">
                    <select id="filter-town" disabled class="form-user__select">
                      <option value="" disabled selected>Town</option>
                    </select>
                  </div>

                  <div class="form-user__field no-default-date" style="display:none !important;">
                    <input type="text" id="filter-date-from" placeholder="From" class="form-user__input is--date">
                  </div>

                  <div class="form-user__field no-default-date" style="display:none !important;">
                    <input type="text" id="filter-date-to" placeholder="To" class="form-user__input is--date">
                  </div>
                </form>
                  
                <div class="filters__control">
                    <button type="button" id="search-button"><span class="icon"></span> Search</button>
                    <button type="button" id="clear-button" class="opacity-hover" style="display:none;"><span class="icon"></span> Clear All</button>
                </div>
            </div>

            <?php
            $args = array(
                'post_type'      => 'death-notices',
                'post__in'       => $bookmarks,
                'posts_per_page' => -1,
                'orderby'        => 'post_date',
                'order'          => 'DESC'
            );
            $custom_query = new WP_Query($args);
            ?>
            <?php if ($custom_query->have_posts()) : ?>
                <div class="funeral-homes-table facetwp-facet facetwp-facet-sort_table facetwp-type-sort">
                    <div class="funeral-homes-table__header facetwp-sort-radio">
                        <div class="funeral-homes-table__cell"></div>
                        <div class="funeral-homes-table__cell">
                            <button class="sort-button" data-sort="name" data-state="default">Name</button>
                        </div>
                        <div class="funeral-homes-table__cell">
                            <button class="sort-button" data-sort="county" data-state="default">County</button>
                        </div>
                        <div class="funeral-homes-table__cell">
                            <button class="sort-button" data-sort="town" data-state="default">Town</button>
                        </div>
                        <div class="funeral-homes-table__cell">
                            <button class="sort-button" data-sort="publish" data-state="default">Published</button>
                        </div>
                    </div>
                    <div class="funeral-homes-table__body">
                        <?php while ($custom_query->have_posts()) : $custom_query->the_post();
                            $image = get_field('image');
                            
                            // Handle county - check for arrays
                            $county_raw = get_field('select-county');
                            if (is_array($county_raw)) {
                                $county_name = esc_html(implode(', ', array_map(function($item) { return ucwords(str_replace('-', ' ', $item)); }, $county_raw)));
                            } else {
                                $county_name = $county_raw ? format_category_display($county_raw) : '';
                            }
                            
                            // Handle town - check for arrays
                            $town_raw = get_field('select-town');
                            if (is_array($town_raw)) {
                                $town_name = esc_html(implode(', ', array_map(function($item) { return ucwords(str_replace('-', ' ', $item)); }, $town_raw)));
                            } else {
                                $town_name = $town_raw ? format_category_display($town_raw) : '';
                            }
                            
                            $date = get_the_date('d.m.Y');
                        ?>
                            <div class="funeral-homes-table__row">
                                <div class="funeral-homes-table__cell">
                                    <button class="bookmark__remove" data-post-id="<?php the_ID(); ?>"></button>
                                </div>
                                <a href="<?php the_permalink(); ?>" class="funeral-homes-table__cell death-notice__link">
                                    <div class="death-notice__name">
                                        <?php if ($image): ?>
                                            <img src="<?php echo esc_url($image['sizes']['thumbnail']); ?>" alt="<?php echo esc_attr(get_the_title()); ?>" class="death-notice__image">
                                        <?php else: ?>
                                            <div class="death-notice__placeholder"></div>
                                        <?php endif; ?>
                                        <span><?php the_title(); ?></span>
                                    </div>
                                </a>
                                <div class="funeral-homes-table__cell"><?php echo $county_name; ?></div>
                                <div class="funeral-homes-table__cell"><?php echo $town_name; ?></div>
                                <div class="funeral-homes-table__cell"><?php echo esc_html($date); ?></div>
                            </div>
                        <?php endwhile; wp_reset_postdata(); ?>
                    </div>
                </div>
                <div class="facetwp-pagination-controls">
                    <div class="custom-per-page is--per-page">
                        <select id="per-page-select">
                            <option value="6">6</option>
                            <option value="12">12</option>
                            <option value="18">18</option>
                            <option value="24">24</option>
                            <option value="30">30</option>
                        </select>
                    </div>
                    <div class="custom-pagination is--pagination"></div>
                </div>
                <div class="is--empty-state" style="display:none;">
                     <?php echo do_shortcode('[breakdance_block blockId=4755]'); ?>
                </div>
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    var buttons = document.querySelectorAll('.bookmark__remove');
                    buttons.forEach(function(btn) {
                        btn.addEventListener('click', function() {
                            var postId = this.getAttribute('data-post-id');
                            var userId = <?php echo (int) $user_id; ?>;
                            fetch(ajaxurl, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: new URLSearchParams({
                                    action: 'remove_from_bookmarks',
                                    user_id: userId,
                                    death_notice_id: postId
                                })
                            })
                            .then(function(resp) { return resp.json(); })
                            .then(function(data) {
                                if (data && data.success) {
                                    window.location.reload();
                                } else {
                                    alert('Error removing bookmark');
                                }
                            })
                            .catch(function() { alert('Request failed'); });
                        });
                    });
                });
                </script>
            <?php else : ?>
                <div class="bookmarks__empty">No bookmarks found.</div>
            <?php endif; ?>
        <?php else : ?>
            <div class="bookmarks__empty">No bookmarks found.</div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('user_bookmarks', 'atrest_display_user_bookmarks');

/**
 * Enqueue Custom Scripts for Bookmarks
 */
function atrest_enqueue_custom_scripts() {
    wp_enqueue_script('custom-bookmark-js', get_site_url() . '/wp-content/js/custom.js', array('jquery'), null, true);

    wp_localize_script('custom-bookmark-js', 'ajax_object', [
        'ajaxurl' => admin_url('admin-ajax.php'),
        'user_id' => get_current_user_id(),
        'nonce'   => wp_create_nonce('bookmark_nonce'),
    ]);
}
add_action('wp_enqueue_scripts', 'atrest_enqueue_custom_scripts');

/**
 * Add JavaScript for saving death notice ID when user clicks "Sign up for updates"
 */
function atrest_add_bookmark_pending_script() {
    if (!is_user_logged_in()) {
        $current_post_id = get_the_ID();
        if (!$current_post_id) {
            $current_post_id = isset($_GET['id']) ? intval($_GET['id']) : null;
        }
        if (!$current_post_id && get_query_var('p')) {
            $current_post_id = get_query_var('p');
        }
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Listen for clicks on "Sign up for updates" buttons for non-logged-in users
            document.addEventListener('click', function(e) {
                const signupLink = e.target.closest('.is--bookmark-add a');
                if (signupLink) {
                    // Save the current death notice ID to localStorage
                    const postId = <?php echo $current_post_id ?: 'null'; ?>;
                    if (postId) {
                        localStorage.setItem('pending_bookmark_death_notice', postId);
                    }
                }
            });
        });
        </script>
        <?php
    }
}
add_action('wp_footer', 'atrest_add_bookmark_pending_script');

/**
 * Handle pending bookmark for logged-in users (universal approach)
 */
function atrest_handle_pending_bookmark_for_logged_users() {
    if (is_user_logged_in()) {
        $user_id = get_current_user_id();
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const pendingBookmark = localStorage.getItem('pending_bookmark_death_notice');
            if (pendingBookmark) {
                // Add the death notice to bookmarks
                fetch('/wp-admin/admin-ajax.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'add_to_bookmarks',
                        user_id: <?php echo intval($user_id); ?>,
                        death_notice_id: pendingBookmark
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Show success message
                        if (typeof showGlobalAlert === 'function') {
                            showGlobalAlert('Death notice added to your saved list!');
                        } else {
                            alert('Death notice added to your saved list!');
                        }
                    }
                    // Clear the pending bookmark
                    localStorage.removeItem('pending_bookmark_death_notice');
                })
                .catch(error => {
                    localStorage.removeItem('pending_bookmark_death_notice');
                });
            }
        });
        </script>
        <?php
    }
}
add_action('wp_footer', 'atrest_handle_pending_bookmark_for_logged_users');



 