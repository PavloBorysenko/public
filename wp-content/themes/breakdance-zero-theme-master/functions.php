<?php
// test git
// Theme setup and core functions
require_once get_template_directory() . '/inc/theme-setup.php';

require_once get_template_directory() . '/inc/advertisements.php';
require_once get_template_directory() . '/inc/syncdatabase.php';
require_once get_template_directory() . '/inc/deletegalleryimage.php';
require_once get_template_directory() . '/inc/condolences-msg.php';
// Family-notices (must be loaded before invoice-system to register post statuses)
require_once get_template_directory() . '/inc/family-notices.php';

// Include the invoice system
require_once get_template_directory() . '/inc/invoice-system.php';
// Comments & bookmarks
require_once get_template_directory() . '/inc/comments-bookmarks.php';
// Notifications
require_once get_template_directory() . '/inc/notifications.php';

// User Subscriptions
require_once get_template_directory() . '/inc/user-subscriptions.php';

// Funeral Director registration feature
require_once get_template_directory() . '/inc/fd-registration.php';

// Services Directory functionality
require_once get_template_directory() . '/inc/services-directory.php';



add_action('um_on_login_before_redirect', function($user_id) {
    set_transient('atrest_ga4_login_' . $user_id, true, 60);
}, 10, 1);

add_filter('um_after_email_confirmation_redirect', function($redirect, $user_id, $login) {
    $token = wp_generate_password(12, false);
    set_transient('atrest_signup_' . $token, true, 300);
    return add_query_arg('atrest_s', $token, $redirect);
}, 10, 3);

add_action('wp_footer', function() {
    
    $events = [];
    
    $user_id = get_current_user_id();
    if ($user_id && get_transient('atrest_ga4_login_' . $user_id)) {
        $events[] = 'atrest-login';
        delete_transient('atrest_ga4_login_' . $user_id);
    }
    
    if (isset($_GET['atrest_s']) && get_transient('atrest_signup_' . sanitize_key($_GET['atrest_s']))) {
        $events[] = 'atrest-sign_up';
        delete_transient('atrest_signup_' . sanitize_key($_GET['atrest_s']));
    }
    
    if ($events) {
        echo '<script>';
        foreach ($events as $event) {
            echo 'dataLayer.push({event:"' . esc_js($event) . '"});';
        }
        echo '</script>';
    }
}, 999);

// Enqueue filter.js globally on all pages
add_action('wp_enqueue_scripts', function() {
    $filter_js_path = get_template_directory() . '/js/filter.js';
    $version = file_exists($filter_js_path) ? filemtime($filter_js_path) : '1';
    wp_enqueue_script('filter-js', get_template_directory_uri() . '/js/filter.js', ['jquery'], $version, true);
});


add_filter('redirect_canonical', '__return_false');
// disable image threshold
add_filter( 'big_image_size_threshold', '__return_false' );

// search query
function custom_search_results_with_ajax() {
    ob_start();

    $query = isset($_GET['query']) ? sanitize_text_field($_GET['query']) : '';
    $post_type = (strpos($_SERVER['REQUEST_URI'], '/funeral-director/guidelines-search/') !== false) ? 'guidelines' : 'post';
	
	if (empty($query)) {
		echo '<div class="resources__notfound">
			<div class="resources__notfound--heading">Please enter a search term</div>
			<div class="resources__notfound--descr">Use the field above to search for content.</div>
		</div>';
		return;
	}
	
    $args = array(
        'post_type' => $post_type,
        's' => $query,
        'posts_per_page' => 50,
        'paged' => 1,
    );

    $ajax_query = new WP_Query($args);

    echo '<div id="ajax-posts" data-query="' . esc_attr($query) . '" data-posttype="' . esc_attr($post_type) . '" data-page="1">';
			$total_results = $ajax_query->found_posts;
			echo "<div class='resources__total'>{$total_results} results for &quot;" . esc_html($query) . "&quot;</div>";
    if ($ajax_query->have_posts()) {
        while ($ajax_query->have_posts()) {
			
            $ajax_query->the_post();
            echo custom_search_result_item($query, $post_type);
        }
    } else {
        echo '<div class="resources__notfound"><div class="resources__notfound--heading">No results found</div><div class="resources__notfound--descr">Please check spelling and search again</div></div>';
    }
    echo '</div>';

    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        let loading = false;
        window.addEventListener('scroll', function() {
            const ajaxContainer = document.getElementById('ajax-posts');
            if (!ajaxContainer || loading) return;
            const scrollPosition = window.scrollY + window.innerHeight;
            const threshold = document.body.offsetHeight - 200;
            if (scrollPosition >= threshold) {
                loading = true;
                let page = parseInt(ajaxContainer.getAttribute('data-page')) + 1;
                let query = ajaxContainer.getAttribute('data-query');
                let post_type = ajaxContainer.getAttribute('data-posttype');
                let data = new FormData();
                data.append('action', 'load_more_search');
                data.append('page', page);
                data.append('query', query);
                data.append('post_type', post_type);
                fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: data
                })
                .then(response => response.text())
                .then(html => {
                    if (html.trim() !== '') {
                        ajaxContainer.insertAdjacentHTML('beforeend', html);
                        ajaxContainer.setAttribute('data-page', page);
                        loading = false;
                    }
                })
                .catch(() => {
                    loading = false;
                });
            }
        });
    });
    </script>
    <?php

    wp_reset_postdata();
    return ob_get_clean();
}
add_shortcode('custom_search_ajax', 'custom_search_results_with_ajax');

function custom_search_result_item($query, $post_type) {
    $title = get_the_title();
    $excerpt = get_the_excerpt();
    $highlighted_query = '<mark>' . esc_html($query) . '</mark>';
    $title = str_ireplace($query, $highlighted_query, $title);
    $excerpt = str_ireplace($query, $highlighted_query, $excerpt);

    ob_start();
    ?>
    <div class="resources__result">
        <div class="resources__result-label"><?php echo ($post_type === 'guidelines') ? 'Guideline' : 'Useful information'; ?></div>
        <h2 class="resources__result-title"><?php echo $title; ?></h2>
        <?php if (!empty($excerpt)) : ?>
            <div class="resources__result-excerpt"><?php echo $excerpt; ?></div>
        <?php endif; ?>
        <div class="resources__result-btn btn-icon after arrow-right">
            <a class="button-atom button-atom--secondary bde-button__button" href="<?php the_permalink(); ?>">
                <span class="button-atom__text">Read more</span>
            </a>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

add_action('wp_ajax_load_more_search', 'custom_ajax_load_more_search');
add_action('wp_ajax_nopriv_load_more_search', 'custom_ajax_load_more_search');

function custom_ajax_load_more_search() {
    $paged = isset($_POST['page']) ? intval($_POST['page']) : 1;
    $query = isset($_POST['query']) ? sanitize_text_field($_POST['query']) : '';
    $post_type = isset($_POST['post_type']) ? sanitize_text_field($_POST['post_type']) : 'post';

    $args = array(
        'post_type' => $post_type,
        's' => $query,
        'posts_per_page' => 50,
        'paged' => $paged,
    );

    $ajax_query = new WP_Query($args);

    if ($ajax_query->have_posts()) {
        while ($ajax_query->have_posts()) {
            $ajax_query->the_post();
            echo custom_search_result_item($query, $post_type);
        }
    }

    wp_die();
}

// facetwp per page as fselect
add_action( 'wp_footer', function() {
  ?>
  <link href="/wp-content/plugins/facetwp/assets/vendor/fSelect/fSelect.css" rel="stylesheet" type="text/css">
  <script src="/wp-content/plugins/facetwp/assets/vendor/fSelect/fSelect.js"></script>
  <script>
    document.addEventListener('facetwp-loaded', function() {
      const selectElements = document.querySelectorAll('.facetwp-per-page-select');
      selectElements.forEach(function(select) {
        fUtil(select).fSelect({showSearch: false});
      });
		
      fUtil('.facetwp-hierarchy_select:not(.fs-hidden').fSelect();
    });
  </script>
  <?php
}, 100 );



// проверка запрещённых слов
/* function contains_disallowed_words($text) {
    $disallowed_keys = get_option('disallowed_keys');
    if (!$disallowed_keys) {
        return false;
    }

    $keys = array_filter(array_map('trim', explode("\n", $disallowed_keys)));

    foreach ($keys as $key) {
        if (stripos($text, $key) !== false) {
            return true;
        }
    }

    return false;
} */

// ajax
function contains_disallowed_words($text) {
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



// add symbols to password
add_filter('um_change_password_strong_regex', function($regex) {
    return "/^[a-zA-Z0-9!\"#$%&'()*+,\-./:;<=>?@\[\\\]^_`{|}~§€]+$/";
});


// date range
add_filter( 'gettext', function( $translated_text, $text, $domain ) {
  if ( 'fwp-front' == $domain ) {
    
    // Date(s) placeholder texts
    if ( 'Date' == $translated_text ) {
      $translated_text = 'Date published';
    } elseif ( 'Start date' == $translated_text ) {
      $translated_text = 'Start date published';
    } elseif ( 'End date' == $translated_text ) {
      $translated_text = 'End date published';
   
    // No dates placeholder texts
    } elseif ( 'No dates' == $translated_text ) {
      $translated_text = 'No date publishes';
    } elseif ( 'No start dates' == $translated_text ) {
      $translated_text = 'No start date publishes';
    } elseif ( 'No end dates' == $translated_text ) {
      $translated_text = 'No end date publishes';
    }
  }
 
  return $translated_text;
}, 10, 3 );

// sort
add_filter( 'facetwp_facet_html', function( $output, $params ) {
 
  if ( 'sort_table' == $params['facet']['name'] ) {
    $output .= '<div class="facetwp-sort-radio">';
    foreach ( $params['facet']['sort_options'] as $key => $atts ) {
      $output .= '<div class="facetwp-radio sort-radio" data-value="' . $atts['name'] . '" data-type="sort">' . facetwp_i18n($atts['label']) . '</div>';
    }
    $output .= '</div>';
  }
 
  return $output;
}, 10, 2 );
 
add_action( 'wp_footer', function() {
  ?>
  <script>
    (function($) {
  var sortfacet = 'sort_table';

  $(document).on('click', '.sort-radio', function() {
    var $this = $(this);
    var val = $this.attr('data-value');

    if ($this.hasClass('checked')) {
      FWP.facets[sortfacet] = [];
      $('.sort-radio').removeClass('checked');
    } else {
      FWP.facets[sortfacet] = [val];
      $('.sort-radio').removeClass('checked');
      $this.addClass('checked');
    }

    FWP.toggleOverlay('on');
    FWP.fetchData();
    FWP.setHash();
  });

  $(document).on('facetwp-loaded', function() {
    if ('undefined' !== typeof FWP.facets[sortfacet] && FWP.facets[sortfacet].length) {
      $('.sort-radio').removeClass('checked')
        .filter('[data-value="' + FWP.facets[sortfacet][0] + '"]').addClass('checked');
    } else {
      $('.sort-radio').removeClass('checked');
    }
  });

})(jQuery);
  </script>
  <?php
}, 100 );

// redirect pure query services
function redirect_empty_search_query() {
    if (strpos($_SERVER['REQUEST_URI'], '/practical-information/result/') !== false) {
        if (isset($_GET['query']) && trim($_GET['query']) === '') {
            wp_redirect(home_url('/practical-information/'), 301);
            exit;
        }
    }
}
add_action('template_redirect', 'redirect_empty_search_query');

// funeral director access
function restrict_funeral_director_access() {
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
add_action('admin_menu', 'restrict_funeral_director_access', 999);
add_action('admin_init', 'restrict_funeral_director_access');

function filter_funeral_director_comments($query) {
    if (is_admin() && current_user_can('funeral_director') && $query->query_vars['post_type'] === 'comment') {
        $query->query_vars['post__in'] = get_posts([
            'author' => get_current_user_id(),
            'fields' => 'ids',
            'post_type' => 'any',
            'posts_per_page' => -1
        ]);
    }
}
add_action('pre_get_comments', 'filter_funeral_director_comments');

// email validation
add_action( 'um_submit_form_errors_hook_', function( $submitted_data, $form_data ){
    $form_id = $form_data['form_id'];
	$mode    = $form_data['mode'];
    $fields = maybe_unserialize( $form_data['custom_fields'] );
    foreach ( $fields as $key => $array ) {
        $array = apply_filters( 'um_get_custom_field_array', $array, $fields );
        if ( empty( $array['validate'] ) ) {
			continue;
		}
        switch ( $array['validate'] ) {
            

			case 'unique_username_or_email':

				if ( $submitted_data[ $key ] == '' ) {
					UM()->form()->add_error( $key, __( 'You must provide a username or email', 'ultimate-member' ) );
				} elseif ( $mode == 'register' && username_exists( sanitize_user( $submitted_data[ $key ] ) ) ) {
					UM()->form()->add_error( $key, __( 'The username you entered is incorrect', 'ultimate-member' ) );
				} elseif ( $mode == 'register' && email_exists( $submitted_data[ $key ] ) ) {
					UM()->form()->add_error( $key, __( 'The email you entered is already used.', 'ultimate-member' ) );
				} elseif ( ! UM()->validation()->safe_username( $submitted_data[ $key ] ) ) {
					UM()->form()->add_error( $key, __( 'Your username contains invalid characters', 'ultimate-member' ) );
				}

				break;
            
            case 'unique_email':

				$submitted_data[ $key ] = trim( $submitted_data[ $key ] );

				if ( in_array( $key, array( 'user_email' ) ) ) {

					if ( ! isset( $submitted_data['user_id'] ) ){
						$submitted_data['user_id'] = um_get_requested_user();
					}

					$email_exists = email_exists( $submitted_data[ $key ] );

					if ( $submitted_data[ $key ] == '' && in_array( $key, array( 'user_email' ) ) ) {
						UM()->form()->add_error( $key, __( 'You must provide your email', 'ultimate-member' ) );
					} elseif ( in_array( $mode, array( 'register' ) ) && $email_exists  ) {
						UM()->form()->add_error( $key, __( 'This email has already been used.', 'ultimate-member' ) );
					} elseif ( in_array( $mode, array( 'profile' ) ) && $email_exists && $email_exists != $submitted_data['user_id']  ) {
						UM()->form()->add_error( $key, __( 'This email has already been used.', 'ultimate-member' ) );
					} elseif ( ! is_email( $submitted_data[ $key ] ) ) {
						UM()->form()->add_error( $key, __( 'The email you entered is incorrect', 'ultimate-member') );
					} elseif ( ! UM()->validation()->safe_username( $submitted_data[ $key ] ) ) {
						UM()->form()->add_error( $key,  __( 'Your email contains invalid characters', 'ultimate-member' ) );
					}

				} else {

					if ( $submitted_data[ $key ] != '' && ! is_email( $submitted_data[ $key ] ) ) {
						UM()->form()->add_error( $key, __( 'The email you entered is incorrect', 'ultimate-member' ) );
					} elseif ( $submitted_data[ $key ] != '' && email_exists( $submitted_data[ $key ] ) ) {
						UM()->form()->add_error( $key, __( 'This email has already been used.', 'ultimate-member' ) );
					} elseif ( $submitted_data[ $key ] != '' ) {

						$users = get_users( 'meta_value=' . $submitted_data[ $key ] );

						foreach ( $users as $user ) {
							if ( $user->ID != $submitted_data['user_id'] ) {
								UM()->form()->add_error( $key, __( 'The email you entered is incorrect', 'ultimate-member' ) );
							}
						}

					}

				}

				break;
    }
        
    }
}, 9, 2 );

// delete account
function delete_user_account() {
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

add_action('wp_ajax_delete_user_account', 'delete_user_account');

// disable autocomplete


// bookmarks moved to inc/comments-bookmarks.php

function subscribe_user_to_post($email, $post_id) {
    if (empty($email) || empty($post_id)) return;

    $subscriptions = get_option('post_update_subscriptions', []);
    if (!isset($subscriptions[$post_id])) {
        $subscriptions[$post_id] = [];
    }

    $subscriptions[$post_id][$email] = true;
    update_option('post_update_subscriptions', $subscriptions);
}

function unsubscribe_user_from_post($email, $post_id) {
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

// bookmark AJAX handlers moved to inc/comments-bookmarks.php



// check_bookmark_status moved to inc/comments-bookmarks.php


// custom.js enqueue moved to inc/comments-bookmarks.php

add_filter( 'facetwp_facet_html', function( $output, $params ) {
    if ( 'loop_pagination' == $params['facet']['name'] ) {
        $page = FWP()->facet->pager_args['page'];
        $total = FWP()->facet->pager_args['total_pages'];

        if ( $total > 1 ) {
            $start_label = 'Start';
            $start_class = 'facetwp-page start';
            $start_data = ' data-page="1"';
            if ( 1 == $page ) {
                $start_class .= ' disabled';
            }
            $start_html = '<a class="' . $start_class . '"' . $start_data . '>' . $start_label . '</a>';

            $end_label = 'End';
            $end_class = 'facetwp-page end';
            $end_data = ' data-page="' . $total .'"';
            if ( $page == $total ) {
                $end_class .= ' disabled';
            }
            $end_html = '<a class="' . $end_class . '"' . $end_data . '>' . $end_label . '</a>';

            $output = preg_replace( '/<div class="facetwp-pager">/', '<div class="facetwp-pager">' . $start_html, $output, 1 );
            $output = preg_replace( '/<\/div>/', $end_html . '</div>', $output, 1 );
        }
    }
    return $output;
}, 10, 2 );

// hide counts in all fselect
add_filter( 'facetwp_facet_dropdown_show_counts', '__return_false' );

// death notices title max length

// reset password 24 hours
add_filter('um_reset_password_link_expiration', function() {
    return 86400;
});

// reset btn
add_action( 'wp_head', function() { ?>
  <script>
    (function($) {
      function checkUrlParams() {
        var urlParams = new URLSearchParams(window.location.search);

        if (urlParams.toString()) {
          $('.facetwp-reset').css('display', 'block');
        } else {
          $('.facetwp-reset').css('display', 'none');
        }
      }

      $(document).on('facetwp-loaded', function() {
        checkUrlParams();
      });

      window.onpopstate = checkUrlParams;
      $(window).on('pushState', checkUrlParams);
      $(window).on('replaceState', checkUrlParams);
    })(jQuery);
  </script>
<?php } );

// FacetWP bookmarks scripts removed (not used for bookmarks now)

// acf county_field & city_field
function load_county_town_data() {
    $upload_dir = wp_upload_dir();
    $json_file = $upload_dir['basedir'] . '/atrest-country-town.json'; 
    $json_data = file_get_contents($json_file);
    return json_decode($json_data, true);
}

function populate_county_field( $field ) {
    $data = load_county_town_data();
    $counties = $data['CountiesAndTownsData'];
    
    foreach ($counties as $county) {
        $field['choices'][$county['county']] = $county['county'];
    }

    return $field;
}

add_filter('acf/load_field/name=county_field', 'populate_county_field');

function load_city_field_js() {
    global $post;
    if (!$post) return;

    ?>
    <script type="text/javascript">
        var countyData = <?php echo json_encode(load_county_town_data()); ?>;

        (function($) {
            $(document).ready(function() {

                function updateCityField($countyField) {
                    var $row = $countyField.closest('.acf-row'); 
                    var $cityField = $row.length ? $row.find('[data-name="city_field"] select') : $('#acf-field_67c6128886fd6');

                    if ($cityField.length === 0) return;

                    var selectedCounty = $countyField.val();
                    var cities = [];

                    countyData.CountiesAndTownsData.forEach(function(county) {
                        if (county.county === selectedCounty) {
                            cities = county.towns;
                        }
                    });

                    $cityField.empty();
                    cities.forEach(function(city) {
                        $cityField.append($('<option>').val(city).text(city));
                    });

                    $cityField.trigger('change');
                }

                function initCountyCityFields() {
                    $('#acf-field_67c6122f86fd5, [data-name="county_field"] select').each(function() {
                        updateCityField($(this));
                    });
                }

                $(document).on('change', '#acf-field_67c6122f86fd5, [data-name="county_field"] select', function() {
                    updateCityField($(this));
                });

                $(document).on('acf/append', function(event, $el) {
                    initCountyCityFields();
                });

                initCountyCityFields();
            });
        })(jQuery);
    </script>
    <?php
}

add_action('acf/input/admin_footer', 'load_city_field_js');

// sort on table
add_filter( 'facetwp_sort_options', function( $options, $params ) {
	$today_key = 'views_' . date('Ymd');

    $options['total_asc'] = [
    'label' => 'Total views (lowest)',
    'query_args' => [
        'meta_key'     => 'total_views',
        'orderby'      => 'meta_value_num',
        'order'        => 'ASC',
        'meta_compare' => 'EXISTS',
    ]
];
$options['total_desc'] = [
    'label' => 'Total views (highest)',
    'query_args' => [
        'meta_key'     => 'total_views',
        'orderby'      => 'meta_value_num',
        'order'        => 'DESC',
        'meta_compare' => 'EXISTS',
    ]
];

$options['today_asc'] = [
    'label' => 'Today views (lowest)',
    'query_args' => [
        'meta_key'     => $today_key,
        'orderby'      => 'meta_value_num',
        'order'        => 'ASC',
        'meta_compare' => 'EXISTS',
    ]
];
$options['today_desc'] = [
    'label' => 'Today views (highest)',
    'query_args' => [
        'meta_key'     => $today_key,
        'orderby'      => 'meta_value_num',
        'order'        => 'DESC',
        'meta_compare' => 'EXISTS',
    ]
];
	
	
    $options['default'] = [
        'label' => 'Default',
        'query_args' => [
            'orderby' => 'none'
        ]
    ];
    $options['name_asc'] = [
        'label' => 'Name (A-Z)',
        'query_args' => [
            'orderby' => 'title',
            'order' => 'ASC'
        ]
    ];
    $options['name_desc'] = [
        'label' => 'Name (Z-A)',
        'query_args' => [
            'orderby' => 'title',
            'order' => 'DESC'
        ]
    ];
    $options['county_asc'] = [
    'label' => 'County (A-Z)',
    'query_args' => [
        'meta_key' => '_yoast_wpseo_primary_death-notice-county',
        'orderby'  => 'meta_value',
        'order'    => 'ASC',
    ]
];

$options['county_desc'] = [
    'label' => 'County (Z-A)',
    'query_args' => [
        'meta_key' => '_yoast_wpseo_primary_death-notice-county',
        'orderby'  => 'meta_value',
        'order'    => 'DESC',
    ]
];

$options['town_asc'] = [
    'label' => 'Town (A-Z)',
    'query_args' => [
        'meta_key' => '_yoast_wpseo_primary_death-notice-town',
        'orderby'  => 'meta_value',
        'order'    => 'ASC',
    ]
];

$options['town_desc'] = [
    'label' => 'Town (Z-A)',
    'query_args' => [
        'meta_key' => '_yoast_wpseo_primary_death-notice-town',
        'orderby'  => 'meta_value',
        'order'    => 'DESC',
    ]
];
    $options['publish_desc'] = [
    'label' => 'Publish (Newest)',
    'query_args' => [
        'orderby' => 'post_date',
        'order' => 'ASC'
    ]
];
$options['publish_asc'] = [
    'label' => 'Publish (Oldest)',
    'query_args' => [
        'orderby' => 'post_date',
        'order' => 'DESC'
    ]
];
	
	$options['map_asc'] = [
    'label' => 'Map (with map first)',
    'query_args' => [
        'meta_key'     => 'locations', // ACF repeater
        'orderby'      => 'meta_value',
        'order'        => 'DESC', // записи с map будут выше
    ]
];

$options['map_desc'] = [
    'label' => 'Map (without map first)',
    'query_args' => [
        'meta_key'     => 'locations',
        'orderby'      => 'meta_value',
        'order'        => 'ASC', // записи без карты выше
    ]
];

$options['status_custom_asc'] = [
        'label' => 'Status (custom A-Z)',
        'query_args' => [
            'orderby' => 'status_custom',
        ]
    ];

    $options['status_custom_desc'] = [
        'label' => 'Status (custom Z-A)',
        'query_args' => [
            'orderby' => 'status_custom_desc',
        ]
    ];

    return $options;
}, 10, 2 );

add_filter( 'posts_clauses', function( $clauses, $query ) {
    if ( ! isset( $query->query_vars['orderby'] ) ) return $clauses;

    global $wpdb;

    if ( 'status_custom' === $query->query_vars['orderby'] ) {
        $clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS statusmeta ON {$wpdb->posts}.ID = statusmeta.post_id AND statusmeta.meta_key = 'status'";

        // порядок: draft → no status → arrangement → time
        $clauses['orderby'] = "FIELD({$wpdb->posts}.post_status, 'draft', 'publish') ASC, 
                               FIELD(statusmeta.meta_value, '', 'arrangement', 'time') ASC";
    }

    if ( 'status_custom_desc' === $query->query_vars['orderby'] ) {
        $clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS statusmeta ON {$wpdb->posts}.ID = statusmeta.post_id AND statusmeta.meta_key = 'status'";

        $clauses['orderby'] = "FIELD({$wpdb->posts}.post_status, 'publish', 'draft') ASC, 
                               FIELD(statusmeta.meta_value, 'time', 'arrangement', '') ASC";
    }

    return $clauses;
}, 10, 2 );


// Disable admin email notification on user creation
add_filter('wp_new_user_notification_email_admin', '__return_false');

// Send custom email for funeral directors
add_filter('wp_new_user_notification_email', function ($email, $user, $blogname) {
    $roles = (array) $user->roles;

    // Skip subscribers — only for funeral directors or custom roles
    if (in_array('subscriber', $roles)) {
        return $email;
    }

    $first_name = get_user_meta($user->ID, 'first_name', true);
    $email_address = $user->user_email;
    $reset_key = get_password_reset_key($user);
    $login = $user->user_login;
    $reset_link = home_url("/password-reset/?funeral_director_reset=1&key={$reset_key}&login={$login}");

    // Get logo from ACF options
    $logo = get_field('logotype', 'option');
    $logo_url = is_array($logo) ? $logo['url'] : $logo;
    if (!$logo_url) $logo_url = content_url('/uploads/2025/03/AtRest-logo.jpg');
    $logo_html = '<img style="display: block" src="' . esc_url($logo_url) . '" alt="Logo" width="163" height="48" />';

    // HTML email template
    $email['subject'] = 'Welcome to ' . $blogname . '! Set your password';
    $email['headers'] = ['Content-Type: text/html; charset=UTF-8'];
    $email['message'] = '
    <table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
    <tbody>
    <tr>
    <td style="padding: 56px 20px" align="center">
        <table style="max-width: 662px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
            <tbody>
            <tr>
                <td style="padding-bottom: 24px" align="left">
                    ' . $logo_html . '
                </td>
            </tr>
            </tbody>
        </table>

        <table style="max-width: 662px;background-color: #ffffff;border-radius: 8px;padding: 32px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
            <tbody>
            <tr>
                <td style="font-family: Roboto, Arial, sans-serif;font-size: 22px;color: #858b96;font-weight: 500;padding-bottom: 32px">Login details</td>
            </tr>
            <tr>
                <td style="font-family: Roboto, Arial, sans-serif;font-size: 32px;font-weight: 400;color: #151411;line-height: 1.3em;padding-bottom: 32px">Welcome to At Rest, ' . esc_html($first_name) . '!</td>
            </tr>
            <tr>
                <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.5em;padding-bottom: 32px">Your account has been successfully created.<br/> Your username: ' . esc_html($email_address) . '</td>
            </tr>
            <tr>
                <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.5em;padding-bottom: 32px">Click the link below to set your password and access your account:</td>
            </tr>
            <tr>
                <td style="padding-bottom: 32px" align="left">
                    <a style="display: inline-block;width: 285px;padding: 17px 0;background: #802F36;font-size: 16px;font-weight: 600;font-family: Roboto, Arial, sans-serif;color: white;text-decoration: none;text-align: center;border-radius: 50px" href="' . esc_url($reset_link) . '"> SET YOUR PASSWORD </a>
                </td>
            </tr>
            <tr>
                <td style="padding: 20px;background: #FAFAFA;border-radius: 20px">
                    <table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                        <tbody>
                        <tr>
                            <td align="left" valign="top" width="40"><img style="display: block" src="' . esc_url(content_url('/uploads/2025/05/24.png')) . '" width="24" height="26" /></td>
                            <td style="font-family: Roboto, Arial, sans-serif;font-size: 16px;line-height: 1.5em;color: #151411">This link is valid for 24 hours. If you don’t set your password within this time, you’ll need to request a new link.</td>
                        </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
            <tr>
                <td style="font-family: Roboto, Arial, sans-serif;font-size: 16px;line-height: 1.5em;padding: 32px 0">In case of any questions or issues, reach us via <a style="border-bottom: 1px solid #802F36;color: #802f36;text-decoration: none" href="mailto:support@atrest.ie"> support@atrest.ie </a></td>
            </tr>
            <tr>
                <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;line-height: 1.5em;color: #151411">Best regards,<br />At Rest</td>
            </tr>
            </tbody>
        </table>
    </td>
    </tr>
    </tbody>
    </table>';

    return $email;
}, 10, 3);

// Send the notification manually after user registration
add_action('user_register', function ($user_id) {
    if (!empty($GLOBALS['ATREST_SUPPRESS_NEW_USER_EMAIL'])) {
        return; // Skip sending notification in flows that explicitly suppress it
    }
    $user = get_userdata($user_id);
    $roles = (array) $user->roles;

    if (!in_array('subscriber', $roles)) {
        wp_new_user_notification($user_id, null, 'user');
    }
});

// Register shortcode to handle password reset via custom form
add_shortcode('funeral_director_password_reset', function () {
    ob_start();

    // Check if this is a password reset form (with key and login)
    $is_custom_reset = isset($_GET['funeral_director_reset']) && $_GET['funeral_director_reset'] == 1;
    $key = isset($_GET['key']) ? sanitize_text_field($_GET['key']) : '';
    $login = isset($_GET['login']) ? sanitize_user($_GET['login']) : '';

        if ($is_custom_reset && !empty($key) && !empty($login)) {
            
        $user = check_password_reset_key($key, $login);
        
        if (is_wp_error($user)) {
            
            wp_redirect(home_url('/password-reset-link-expired/'));
            exit;
        }
            

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_password'], $_POST['confirm_user_password'])) {
            
            $pass1 = isset($_POST['user_password']) ? (string) wp_unslash($_POST['user_password']) : '';
            $pass2 = isset($_POST['confirm_user_password']) ? (string) wp_unslash($_POST['confirm_user_password']) : '';
            

            if ($pass1 === $pass2 && strlen($pass1) >= 8) {
                // Force set password directly to avoid conflicts
                $user_id_checked = isset($user->ID) ? (int)$user->ID : 0;
                if ($user_id_checked) {
                    
                    wp_set_password($pass1, $user_id_checked);
                }
                // Verify
                $refetched = $user_id_checked ? get_user_by('id', $user_id_checked) : false;
                $ok = ($refetched instanceof WP_User) ? wp_check_password($pass1, $refetched->user_pass, $refetched->ID) : false;
                $old_ok = ($refetched instanceof WP_User) ? wp_check_password($pass2, $refetched->user_pass, $refetched->ID) : false;
                

                
                // Send FD "All set" email after successful password set (once)
                $user_obj = $refetched instanceof WP_User ? $refetched : get_user_by('id', $user_id_checked);
                if ($user_obj instanceof WP_User) {
                    $roles = (array) $user_obj->roles;
                    if (function_exists('atrest_fd_send_all_set_email') && in_array('funeral_director', $roles, true) && !get_user_meta($user_obj->ID, 'fd_all_set_email_sent', true)) {
                        atrest_fd_send_all_set_email($user_obj);
                        update_user_meta($user_obj->ID, 'fd_all_set_email_sent', 1);
                        
                    }
                } else {
                    $ok = false;
                }
                if ($ok) {
                    // Make sure UM status is approved for login
                    if (function_exists('UM')) {
                        try { UM()->common()->users()->set_status($user_id_checked, 'approved'); } catch (Throwable $e) { }
                    }
                    wp_redirect(home_url('/log-in/?role=funeral_director&password_changed=1'));
                    
                    exit;
                } else {
                    // Stay on page
                }
            }
            
        }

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
                            <input type="submit" value="Reset password" class="um-button" id="fd-um-submit-btn" disabled="">
                        </div>
                        <div class="um-clear"></div>
                    </div>

                </form>
            </div>
        </div>
        <?php
    }

    return ob_get_clean();
});


// Diagnostics for password reset flow
add_action('retrieve_password', function($login){
    
}, 10, 1);

add_filter('allow_password_reset', function($allow, $user_id){
    
    return $allow;
}, 10, 2);

add_action('validate_password_reset', function($errors, $user){
    $code = ($errors instanceof WP_Error) ? $errors->get_error_code() : '';
    
}, 10, 2);

add_action('password_reset', function($user, $new_pass){
    
}, 9, 2);

add_action('profile_update', function($user_id, $old_user_data){
    
}, 10, 2);

// Ultimate Member: account password tab diagnostics
add_action('um_change_password_errors_hook', function($post){
    $uid = get_current_user_id();
    $has_pass = isset($post['user_password']) && $post['user_password'] !== '';
    $has_confirm = isset($post['confirm_user_password']) && $post['confirm_user_password'] !== '';
    $len1 = isset($post['user_password']) ? strlen((string)$post['user_password']) : 0;
    $len2 = isset($post['confirm_user_password']) ? strlen((string)$post['confirm_user_password']) : 0;
    $sig1 = $has_pass ? substr(md5((string)$post['user_password']), 0, 8) : '';
    $sig2 = $has_confirm ? substr(md5((string)$post['confirm_user_password']), 0, 8) : '';
    

    // Enforce current password validation
    if ($uid) {
        $current = '';
        foreach ($post as $k => $v) {
            $ks = (string)$k;
            if ($current === '' && (
                $ks === 'current_user_password' ||
                $ks === 'current_password' ||
                $ks === 'single_user_password' ||
                strpos($ks, 'current_user_password-') === 0 ||
                strpos($ks, 'current_password-') === 0 ||
                strpos($ks, 'single_user_password-') === 0
            )) {
                $current = (string)$v;
            }
        }
        if ($current === '') {
            if (function_exists('UM')) { UM()->form()->add_error('user_password', __('You must enter your current password', 'ultimate-member')); }
            
            return;
        }
        $user = get_user_by('id', $uid);
        $ok_current = ($user instanceof WP_User) ? wp_check_password($current, $user->user_pass, $user->ID) : false;
        if (!$ok_current) {
            if (function_exists('UM')) { UM()->form()->add_error('user_password', __('Current password is incorrect', 'ultimate-member')); }
            
            return;
        }
        
    }
}, 10, 1);

add_action('um_change_password_process_hook', function($post){
    $uid = get_current_user_id();
    $len1 = isset($post['user_password']) ? strlen((string)$post['user_password']) : 0;
    $len2 = isset($post['confirm_user_password']) ? strlen((string)$post['confirm_user_password']) : 0;
    
}, 10, 1);

add_action('um_before_signon_after_account_changes', function($args){
    $uid = isset($args['user_id']) ? (int)$args['user_id'] : get_current_user_id();
    
}, 10, 1);

// Ultimate Member: force password set if UM core path doesn't execute wp_set_password
add_action('um_change_password_process_hook', function($post){
    $user_id = get_current_user_id();
    $pass1 = isset($post['user_password']) ? (string) $post['user_password'] : '';
    $pass2 = isset($post['confirm_user_password']) ? (string) $post['confirm_user_password'] : '';
    $sig1 = $pass1 !== '' ? substr(md5($pass1), 0, 8) : '';
    $sig2 = $pass2 !== '' ? substr(md5($pass2), 0, 8) : '';
    // verify current password again (names can vary)
    $current = '';
    foreach ($post as $k => $v) {
        $ks = (string)$k;
        if ($current === '' && (
            $ks === 'current_user_password' ||
            $ks === 'current_password' ||
            $ks === 'single_user_password' ||
            strpos($ks, 'current_user_password-') === 0 ||
            strpos($ks, 'current_password-') === 0 ||
            strpos($ks, 'single_user_password-') === 0
        )) {
            $current = (string)$v;
        }
    }
    if ($user_id && $current !== '') {
        $u = get_user_by('id', $user_id);
        if (!($u instanceof WP_User) || !wp_check_password($current, $u->user_pass, $u->ID)) {
    
            return;
        }
    }
    if (!$user_id || $pass1 === '' || $pass2 === '' || $pass1 !== $pass2) {
        
        return;
    }
    // Suppress password change email like UM does
    add_filter('send_password_change_email', '__return_false', 99);
    
    wp_set_password($pass1, $user_id);
    $refetched = get_user_by('id', $user_id);
    $ok_new = ($refetched instanceof WP_User) ? wp_check_password($pass1, $refetched->user_pass, $refetched->ID) : false;
    $ok_old = false;
    if ($current !== '' && ($refetched instanceof WP_User)) {
        $ok_old = wp_check_password($current, $refetched->user_pass, $refetched->ID);
    }
    $hash_sig = ($refetched instanceof WP_User) ? substr(md5($refetched->user_pass), 0, 8) : '';
    // Immediately sign the user back in to avoid logout after password change
    if ($refetched instanceof WP_User && $ok_new) {
        $creds = array(
            'user_login'    => $refetched->user_login,
            'user_password' => $pass1,
            'remember'      => true,
        );
        $sign = wp_signon($creds, false);
        if ($sign instanceof WP_User) {
            wp_set_current_user($sign->ID);
            wp_set_auth_cookie($sign->ID, true);
            
        } else {
            
        }
    } else {
        
    }
}, 99, 1);

// Ultimate Member: late fallback on template_redirect for Account password tab
add_action('template_redirect', function(){
    // Skip all fallback handling when custom shortcode form is used
    if (isset($_POST['_atrest_pw_nonce'])) {
        return;
    }
    if (!empty($_POST)) {
        $keys = implode(',', array_keys($_POST));
        $tab = isset($_POST['_um_account_tab']) ? (string) $_POST['_um_account_tab'] : '';
        
    }
    // Handle both standard and suffixed UM field names
    $tab = isset($_POST['_um_account_tab']) ? sanitize_key(wp_unslash($_POST['_um_account_tab'])) : '';
    $is_password_tab = ($tab === 'password');
    // Fallback detection if UM doesn't send _um_account_* in POST (some themes/JS)
    $pass1 = '';
    $pass2 = '';
    foreach ($_POST as $k => $v) {
        if ($pass1 === '' && (strpos($k, 'user_password') === 0) && strpos($k, 'confirm_') === false) {
            $pass1 = (string) wp_unslash($v);
        }
        if ($pass2 === '' && (strpos($k, 'confirm_user_password') === 0)) {
            $pass2 = (string) wp_unslash($v);
        }
    }
    if (!$is_password_tab && ($pass1 === '' || $pass2 === '')) {
        return;
    }
    $user_id = get_current_user_id();
    if (!$user_id || $pass1 === '' || $pass2 === '' || $pass1 !== $pass2) {
        return;
    }
    // Additional guard: only act if UM didn't already set it in this request
    static $acted = false;
    if ($acted) { return; }
    $acted = true;
    add_filter('send_password_change_email', '__return_false', 99);
    
    wp_set_password($pass1, $user_id);
    $refetched = get_user_by('id', $user_id);
    $ok_new = ($refetched instanceof WP_User) ? wp_check_password($pass1, $refetched->user_pass, $refetched->ID) : false;
    $ok_old = false;
    if (isset($_POST['current_user_password'])) {
        $curr = (string) wp_unslash($_POST['current_user_password']);
        if ($refetched instanceof WP_User && $curr !== '') {
            $ok_old = wp_check_password($curr, $refetched->user_pass, $refetched->ID);
        }
    }
    $hash_sig = ($refetched instanceof WP_User) ? substr(md5($refetched->user_pass), 0, 8) : '';
    // Re-login to avoid logout
    if ($refetched instanceof WP_User && $ok_new) {
        $creds = array(
            'user_login'    => $refetched->user_login,
            'user_password' => $pass1,
            'remember'      => true,
        );
        $sign = wp_signon($creds, false);
        if ($sign instanceof WP_User) {
            wp_set_current_user($sign->ID);
            wp_set_auth_cookie($sign->ID, true);
            
        } else {
            
        }
    } else {
        
    }
}, 10050);

// Authenticate diagnostics: log result of provided password vs stored hash
add_filter('authenticate', function($user, $username, $password){
    if ($username === '' || $password === '') { return $user; }
    $u = get_user_by('login', $username);
    if (!$u && is_email($username)) { $u = get_user_by('email', $username); }
    if ($u instanceof WP_User) {
        $match = wp_check_password($password, $u->user_pass, $u->ID) ? '1' : '0';
        $hash_sig = substr(md5($u->user_pass), 0, 8);
        
    } else {
        
    }
    return $user;
}, 20, 3);

// UM finalization hook: enforce password after UM updates profile
add_action('um_after_user_account_updated', function($user_id, $changes){
    if (!isset($changes['user_pass']) || $changes['user_pass'] === '' || !$user_id) {
        return;
    }
    add_filter('send_password_change_email', '__return_false', 99);
    $new_pass = (string)$changes['user_pass'];
    
    wp_set_password($new_pass, $user_id);
    $refetched = get_user_by('id', $user_id);
    $ok_new = ($refetched instanceof WP_User) ? wp_check_password($new_pass, $refetched->user_pass, $refetched->ID) : false;
    $hash_sig = ($refetched instanceof WP_User) ? substr(md5($refetched->user_pass), 0, 8) : '';
    if ($refetched instanceof WP_User && $ok_new) {
        $creds = array(
            'user_login'    => $refetched->user_login,
            'user_password' => $new_pass,
            'remember'      => true,
        );
        $sign = wp_signon($creds, false);
        if ($sign instanceof WP_User) {
            wp_set_current_user($sign->ID);
            wp_set_auth_cookie($sign->ID, true);
            
        } else {
            
        }
    } else {
        
    }
}, 9999, 2);

// UM submit handler: enforce right after successful account submit (final safety net)
add_action('um_submit_account_details', function($submitted){
    $tab = isset($submitted['_um_account_tab']) ? sanitize_key($submitted['_um_account_tab']) : '';
    if ($tab !== 'password') { return; }
    $pass1 = isset($submitted['user_password']) ? (string)$submitted['user_password'] : '';
    $pass2 = isset($submitted['confirm_user_password']) ? (string)$submitted['confirm_user_password'] : '';
    $user_id = get_current_user_id();
    if (!$user_id || $pass1 === '' || $pass2 === '' || $pass1 !== $pass2) { return; }
    add_filter('send_password_change_email', '__return_false', 99);
    
    wp_set_password($pass1, $user_id);
    $refetched = get_user_by('id', $user_id);
    $ok_new = ($refetched instanceof WP_User) ? wp_check_password($pass1, $refetched->user_pass, $refetched->ID) : false;
    $hash_sig = ($refetched instanceof WP_User) ? substr(md5($refetched->user_pass), 0, 8) : '';
    if ($refetched instanceof WP_User && $ok_new) {
        $creds = array(
            'user_login'    => $refetched->user_login,
            'user_password' => $pass1,
            'remember'      => true,
        );
        $sign = wp_signon($creds, false);
        if ($sign instanceof WP_User) {
            wp_set_current_user($sign->ID);
            wp_set_auth_cookie($sign->ID, true);
            
        } else {
            
        }
    } else {
        
    }
}, 9999, 1);

// UM: log account submit validation step
add_action('um_submit_account_errors_hook', function($submitted){
    $tab = isset($submitted['_um_account_tab']) ? sanitize_key($submitted['_um_account_tab']) : '';
    $keys = implode(',', array_keys((array)$submitted));
    $has_errors = (function_exists('UM') && isset(UM()->form()->errors)) ? '1' : '0';
    
}, 1, 1);

// Global safety net: if UM account password POST detected anywhere, set password and relogin
add_action('init', function(){
    // Skip when our custom shortcode handles the request
    if (isset($_REQUEST['_atrest_pw_nonce'])) { return; }
    if (!is_user_logged_in()) { return; }
    if (empty($_REQUEST)) { return; }
    $keys = implode(',', array_keys($_REQUEST));
    $has_um_marker = isset($_REQUEST['_um_account']) || isset($_REQUEST['um_account_nonce_password']) || (isset($_REQUEST['um_request']) && $_REQUEST['um_request'] !== '');
    $pass1 = '';
    $pass2 = '';
    $current = '';
    foreach ($_REQUEST as $k => $v) {
        $ks = (string)$k;
        if ($pass1 === '' && (strpos($ks, 'user_password') === 0) && strpos($ks, 'confirm_') === false) { $pass1 = (string)$v; }
        if ($pass2 === '' && (strpos($ks, 'confirm_user_password') === 0)) { $pass2 = (string)$v; }
        if ($current === '' && ($ks === 'current_user_password' || $ks === 'current_password' || $ks === 'single_user_password' || strpos($ks, 'current_user_password-') === 0 || strpos($ks, 'current_password-') === 0 || strpos($ks, 'single_user_password-') === 0)) { $current = (string)$v; }
    }
    if (!$has_um_marker || $pass1 === '' || $pass2 === '') { return; }
    $uid = get_current_user_id();
    $u = get_user_by('id', $uid);
    $ok_current = ($u instanceof WP_User && $current !== '') ? wp_check_password($current, $u->user_pass, $u->ID) : false;
    
    if (!$u instanceof WP_User || $pass1 !== $pass2) { return; }
    add_filter('send_password_change_email', '__return_false', 99);
    wp_set_password($pass1, $uid);
    $refetched = get_user_by('id', $uid);
    $ok_new = ($refetched instanceof WP_User) ? wp_check_password($pass1, $refetched->user_pass, $refetched->ID) : false;
    $hash_sig = ($refetched instanceof WP_User) ? substr(md5($refetched->user_pass), 0, 8) : '';
    if ($ok_new) {
        $creds = array('user_login' => $refetched->user_login, 'user_password' => $pass1, 'remember' => true);
        $sign = wp_signon($creds, false);
        if ($sign instanceof WP_User) {
            wp_set_current_user($sign->ID);
            wp_set_auth_cookie($sign->ID, true);
            
        } else {
            
        }
    } else {
        
    }
}, 5);

// Log rendering of UM account shortcode and tab context
add_filter('shortcode_atts_ultimatemember_account', function($out){
    $tab = isset($out['tab']) ? (string)$out['tab'] : '';
    
    return $out;
}, 10, 1);

add_action('um_account_page_hidden_fields', function($args){
    $tab = isset($args['tab']) ? (string)$args['tab'] : '';
    
}, 10, 1);

// Broad GET context for UM account page
add_action('init', function(){
    if (isset($_GET['um_tab'])) {
        
    }
}, 20);

// subscribe condolence

// ajax
function handle_subscribe_updates() {
    $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $subscribe = isset($_POST['subscribe']) ? filter_var($_POST['subscribe'], FILTER_VALIDATE_BOOLEAN) : false;

    if (!$post_id || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        wp_send_json_error(['message' => 'Invalid data']);
    }

    $subscriptions = get_option('post_update_subscriptions', []);
    
    if ($subscribe) {
        $subscriptions[$post_id][$email] = true;
    } else {
        unset($subscriptions[$post_id][$email]);
    }

    update_option('post_update_subscriptions', $subscriptions);

    wp_send_json_success(['message' => $subscribe ? 'Subscribed successfully' : 'Unsubscribed successfully']);
}
add_action('wp_ajax_subscribe_updates', 'handle_subscribe_updates');
add_action('wp_ajax_nopriv_subscribe_updates', 'handle_subscribe_updates');

// unsubscribe
function handle_unsubscribe() {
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
        handle_unsubscribe();
    }
});

// shortcode
function subscribe_updates_shortcode() {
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
            body: "action=add_to_bookmarks&user_id=" + encodeURIComponent(userID) + "&death_notice_id=" + encodeURIComponent(postID)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                bookmarkBtn.textContent = 'Added to bookmarks';
                bookmarkBtn.disabled = true;
            }
            return data;
        })
        .finally(() => {
            if (preloader) {
                preloader.classList.remove('visible');
            }
        });
    }

    if (bookmarkBtn) {
        bookmarkBtn.addEventListener("click", function(event) {
            if (isProcessing) return;
            isProcessing = true;
            addToBookmarks(postID, userID)
                .finally(() => { isProcessing = false; });
        });
    }
});
</script>
    <?php endif; ?>
    <?php
    return ob_get_clean();
}
add_shortcode('subscribe_updates', 'subscribe_updates_shortcode');

// cron
function schedule_email_on_post_update($post_id) {
    // Пропускаем автосохранения и ревизии
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }

    // Only process death-notices post type
    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'death-notices') {
        return;
    }

    // Только если пост уже опубликован
    if ($post->post_date === $post->post_modified) {
        // Новый пост, еще нет изменений — ничего не делаем
        return;
    }

    $subscriptions = get_option('post_update_subscriptions', []);
    if (empty($subscriptions[$post_id])) {
        return;
    }

    // Отправляем письма только по этому посту
    send_post_update_email($post_id, $subscriptions[$post_id]);
}
add_action('save_post', 'schedule_email_on_post_update');

function send_post_update_email($post_id, $subscribers) {
    $post = get_post($post_id);
    if (!$post) {
        return;
    }

    $post_title = get_the_title($post_id);
    $post_link = get_permalink($post_id);
    $subject = "Updates to {$post_title} Death Notice";

    foreach ($subscribers as $email => $status) {
        if (!$status) continue; // вдруг статус false (подписка снята)

        $user = get_user_by('email', $email);
        $first_name = $user && !empty($user->first_name) ? $user->first_name : '';
        $unsubscribe_link = site_url('/unsubscribe/?unsubscribe=1&post_id=' . $post_id . '&email=' . urlencode($email));

        $greeting_name = $first_name ? $first_name : 'User';

		$user_greeting = '<tr>
    		<td style="font-family: \'Roboto\', Arial, sans-serif; font-size: 32px; font-weight: 400; color: #151411; line-height: 1.3em; padding-bottom: 32px;">
        		Dear ' . esc_html($greeting_name) . ',
    		</td>
		</tr>';

        // Get logo from ACF options
        $logo = get_field('logotype', 'option');
        $logo_url = is_array($logo) ? $logo['url'] : $logo;
        if (!$logo_url) $logo_url = content_url('/uploads/2025/03/AtRest-logo.jpg');
        $logo_html = '<img style="display: block;" src="' . esc_url($logo_url) . '" alt="Logo" width="163" height="48" />';

        $email_template = '
            <table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
                <tbody>
                    <tr>
                        <td style="padding: 56px 20px;" align="center">
                            <table style="max-width: 662px;" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                                <tbody>
                                    <tr>
                                        <td style="padding-bottom: 24px;" align="left">
                                            ' . $logo_html . '
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <table style="max-width: 662px; background-color: #ffffff; border-radius: 8px; padding: 32px;" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                                <tbody>
                                    <tr>
                                        <td style="font-family: \'Roboto\', Arial, sans-serif; font-size: 22px; color: #858b96; font-weight: 500; padding-bottom: 32px;">
                                            Updates to ' . $post_title . ' Death Notice
                                        </td>
                                    </tr>
                                    ' . $user_greeting . '
                                    <tr>
                                        <td style="font-family: \'Roboto\', Arial, sans-serif; font-size: 18px; color: #151411; line-height: 1.5em; padding-bottom: 32px;">
                                            We wanted to inform you that there have been updates to the death notice for ' . $post_title . ', which you previously followed.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="font-family: \'Roboto\', Arial, sans-serif; font-size: 18px; color: #151411; line-height: 1.5em; padding-bottom: 32px;">
                                            You can view the updated notice and leave additional messages by clicking the link below:
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding-bottom: 32px;" align="left">
                                            <a style="display: inline-block; width: 285px; padding: 17px 0; background: #802F36; font-size: 16px; font-weight: 600; font-family: \'Roboto\', Arial, sans-serif; color: white; text-decoration: none; text-align: center; border-radius: 50px;" href="' . $post_link . '"> VIEW DEATH NOTICE</a>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="font-family: \'Roboto\', Arial, sans-serif; font-size: 16px; line-height: 1.5em; padding: 0px 0;">
                                            If you no longer wish to receive these updates, you can manage your notification preferences <a style="border-bottom: 1px solid #802F36; color: inherit; font-weight: bold; text-decoration: none;" href="' . $unsubscribe_link . '">[here]</a>.
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="font-family: \'Roboto\', Arial, sans-serif; font-size: 16px; line-height: 1.5em; padding: 32px 0;">
                                            In case of any questions or issues, reach us via <a style="border-bottom: 1px solid #0059A7; color: #0059A7; text-decoration: none;" href="mailto:support@atrest.ie"> support@atrest.ie </a>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="font-family: \'Roboto\', Arial, sans-serif; font-size: 18px; line-height: 1.5em; color: #151411;">
                                            Best regards,<br />At Rest
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>';

        wp_mail($email, $subject, $email_template, ['Content-Type: text/html']);
    }
}

// autofill 
function enqueue_acf_autofill_script() {
    global $post;
    if (!$post || !in_array(get_post_type($post), ['death-notices', 'family-notices'])) {
        return;
    }

    wp_enqueue_script('acf-autofill', content_url('/js/acf-funeralhome-autofill.js'), ['jquery'], null, true);
    wp_localize_script('acf-autofill', 'acfAutofillAjax', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('acf_autofill_nonce')
    ]);
}
add_action('admin_enqueue_scripts', 'enqueue_acf_autofill_script');

function acf_autofill_data() {
    check_ajax_referer('acf_autofill_nonce', 'nonce');

    $post_id = intval($_POST['post_id']);
    
    // Block uploads for family/death notices older than 42 days
    $post_type = get_post_type($post_id);
    if ($post_type && in_array($post_type, ['family-notices', 'death-notices'], true)) {
        $created_ts = get_post_time('U', true, $post_id);
        $now_ts = current_time('timestamp', true);
        if ($created_ts && ($now_ts - $created_ts) > 42 * DAY_IN_SECONDS) {
            wp_send_json_error(['message' => 'Adding photos is disabled after 42 days.'], 403);
        }
    }
    
    if (!$post_id) {
        wp_send_json_error(['message' => 'Invalid post ID']);
    }

    $image_data = get_field('funeral-logotype', $post_id);
    $image_id = is_array($image_data) && isset($image_data['ID']) ? $image_data['ID'] : '';
    $image_url = is_array($image_data) && isset($image_data['url']) ? $image_data['url'] : '';

    $fields = [
        'funeral-logotype'      => $image_id,
        'funeral-logotype-url'  => $image_url,
        'funeral-name'          => get_the_title($post_id),
        'funeral_location'      => get_field('field_680157591269f', $post_id),
        'website'               => get_field('website', $post_id),
        'e-mail'                => get_field('e-mail', $post_id),
        'phone_number'          => get_field('phone_number', $post_id),
        'eircode'               => get_field('eircode', $post_id),
        'address'               => get_field('address', $post_id),
    ];

    wp_send_json_success($fields);
}
add_action('wp_ajax_acf_autofill_data', 'acf_autofill_data');

// pagination & per page
add_action('wp_footer', function() {
?>
<script>
document.addEventListener('facetwp-refresh', function() {
    if (FWP.soft_refresh && (window.location.search.includes('_per_page=') || window.location.search.includes('_paged='))) {
        FWP.setHash();
    }
});
</script>
<?php
}, 100);

// moderation gallery

// Helper: determine if gallery adding is locked for a notice (default after 42 days)
function is_notice_gallery_locked($post_id) {
    $post_type = get_post_type($post_id);
    if (!$post_type || !in_array($post_type, ['family-notices', 'death-notices'], true)) {
        return false;
    }
    $days_limit = (int) apply_filters('atrest_gallery_lock_days', 42);
    if ($days_limit <= 0) {
        return false;
    }
    $created_ts = get_post_time('U', true, $post_id);
    $now_ts = current_time('timestamp', true);
    return $created_ts && ($now_ts - $created_ts) > $days_limit * DAY_IN_SECONDS;
}

function acf_handle_image_upload() {
    if (empty($_POST['post_id'])) {
        wp_send_json_error(['message' => 'Missing post ID'], 400);
    }

    $post_id = intval($_POST['post_id']);
    
    // Block uploads for family/death notices older than configured days
    if (is_notice_gallery_locked($post_id)) {
        $days_limit = (int) apply_filters('atrest_gallery_lock_days', 42);
        wp_send_json_error(['message' => sprintf('Adding photos is disabled after %d days.', $days_limit)], 403);
    }
    
    $uploaded_files = [];

    foreach ($_FILES as $file) {
        if (empty($file['tmp_name'])) {
            continue;
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $upload = wp_handle_upload($file, ['test_form' => false]);

        if (isset($upload['error'])) {
            wp_send_json_error(['message' => 'File upload failed: ' . $upload['error']], 400);
        }

        $attachment = [
            'post_mime_type' => $upload['type'],
            'post_title'     => sanitize_file_name($file['name']),
            'post_content'   => '',
            'post_status'    => 'inherit',
            'post_parent'    => $post_id,
        ];

        $attachment_id = wp_insert_attachment($attachment, $upload['file'], $post_id);
        $attach_data = wp_generate_attachment_metadata($attachment_id, $upload['file']);
        wp_update_attachment_metadata($attachment_id, $attach_data);

        $uploaded_files[] = $attachment_id;
    }

    if (empty($uploaded_files)) {
        wp_send_json_error(['message' => 'No valid files uploaded'], 400);
    }

    // Сохраняем в основное ACF-поле "gallery"
    $gallery = get_field('gallery', $post_id, false);
    if (!is_array($gallery)) {
        $gallery = [];
    }

    $gallery = array_merge($gallery, $uploaded_files);
    update_field('gallery', $gallery, $post_id);

    wp_send_json_success(['message' => 'Images uploaded successfully!']);
}

add_action('wp_ajax_nopriv_acf_upload_image', 'acf_handle_image_upload');
add_action('wp_ajax_acf_upload_image', 'acf_handle_image_upload');
// hide if zero
add_action('wp_ajax_acf_upload_image', 'acf_handle_image_upload');
function hide_pending_gallery_if_empty($field) {
    global $post;

    if (!$post) {
        return $field;
    }

    $pending_gallery = get_field('pending_gallery', $post->ID, false);
    
    if (!$pending_gallery || empty($pending_gallery)) {
        return false;
    }

    return $field;
}
add_filter('acf/prepare_field/name=pending_gallery', 'hide_pending_gallery_if_empty');
// alert you have approve
function show_pending_gallery_notification() {
    $screen = get_current_screen();
    if (!$screen || !$screen->post_type) {
        return;
    }

    $post_id = get_the_ID();
    if (!$post_id) {
        return;
    }

    $pending_gallery = get_field('pending_gallery', $post_id, false);
    $pending_count = $pending_gallery ? count($pending_gallery) : 0;

    if ($pending_count > 0) {
        echo '<div class="notice notice-warning"><p>You have ' . $pending_count . ' images to approve.</p></div>';
    }
}
add_action('admin_notices', 'show_pending_gallery_notification');
// button approve
function add_approve_gallery_button($field) {
    global $post;

    if (!$post) return $field;

    $pending_gallery = get_field('pending_gallery', $post->ID, false);
    if (!$pending_gallery || empty($pending_gallery)) return $field;

    echo '<button type="button" class="button button-primary" id="approve-gallery-button" data-post-id="' . $post->ID . '" style="margin-top:20px;width:100%;">Approve</button>';

    return $field;
}
add_action('acf/render_field/name=pending_gallery', 'add_approve_gallery_button');
function approve_pending_gallery() {
    if (empty($_POST['post_id'])) {
        wp_send_json_error(['message' => 'Missing post ID'], 400);
    }

    $post_id = intval($_POST['post_id']);
    $pending_gallery = get_field('pending_gallery', $post_id, false);

    if (!$pending_gallery || empty($pending_gallery)) {
        wp_send_json_error(['message' => 'No images to approve'], 400);
    }

    $gallery = get_field('gallery', $post_id, false);
    if (!$gallery) {
        $gallery = [];
    }

    $gallery = array_merge($gallery, $pending_gallery);

    update_field('gallery', $gallery, $post_id);
    update_field('pending_gallery', [], $post_id);

    wp_update_post([
        'ID' => $post_id,
        'post_modified' => current_time('mysql'),
    ]);

    wp_send_json_success(['message' => 'Images approved successfully!']);
}

add_action('wp_ajax_approve_pending_gallery', 'approve_pending_gallery');
function enqueue_admin_approve_script() {
    wp_enqueue_script(
        'approve-gallery-script',
        WP_CONTENT_URL . '/js/approve-gallery.js',
        ['jquery'],
        filemtime(WP_CONTENT_DIR . '/js/approve-gallery.js'),
        true
    );
    wp_localize_script('approve-gallery-script', 'ajaxData', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'approve_text' => 'Approve',
        'approving_text' => 'Approving...',
        'success_message' => 'Images approved successfully!',
        'error_message' => 'Error processing request.'
    ]);
}
add_action('admin_enqueue_scripts', 'enqueue_admin_approve_script');

// gallery filepod
function enqueue_filepond() {
    wp_enqueue_style('filepond-css', 'https://unpkg.com/filepond@4.32.7/dist/filepond.css');
    wp_enqueue_script('filepond-js', 'https://unpkg.com/filepond@4.32.7/dist/filepond.js', [], null, true);
}
add_action('wp_enqueue_scripts', 'enqueue_filepond');
// only related funeral homes
add_filter('acf/fields/post_object/query/name=funeral-homes', function ($args, $field, $post) {
    if (!current_user_can('administrator')) {
        $args['author'] = get_current_user_id();
    }
    return $args;
}, 10, 3);



// move comments

/* county & towns
function add_custom_script_to_admin() {
    if (is_admin()) {
        ?>
       <script type="text/javascript">
    document.addEventListener('DOMContentLoaded', function () {
        const jsonUrl = '<?php echo content_url('/uploads/atrest-country-town.json'); ?>';

        let countiesToTowns = {};

        fetch(jsonUrl)
            .then(response => response.json())
            .then(data => {
                data.CountiesAndTownsData.forEach(entry => {
                    countiesToTowns[entry.county] = entry.towns;
                });
                setTimeout(function() {
                    watchClassChanges();
                }, 1000);
            })
            .catch(error => console.error('Ошибка при загрузке JSON:', error));

        function filterTowns() {
            const primaryCountyElements = document.querySelectorAll('.wpseo-primary-term');
            const selectedCounties = [];

            primaryCountyElements.forEach(function (countyElement) {
                const countyLabel = countyElement.querySelector('label');
                if (countyLabel) {
                    let countyName = countyLabel.textContent.replace(/\s+/g, ' ').trim();
                    countyName = countyName.replace(/\(Primary County\)/, '').trim();
                    selectedCounties.push(countyName);
                }
            });

            const townItems = document.querySelectorAll('#death-notice-townchecklist li');

            const allCheckboxes = document.querySelectorAll('#death-notice-townchecklist input[type="checkbox"]');
            allCheckboxes.forEach(input => {
                input.checked = false;
            });

            townItems.forEach(function (townItem) {
                const townLabel = townItem.querySelector('label');
                if (townLabel) {
                    const townName = townLabel.textContent.trim();

                    let isVisible = false;

                    selectedCounties.forEach(function (county) {
                        if (countiesToTowns[county] && countiesToTowns[county].includes(townName)) {
                            isVisible = true;
                        }
                    });

                    townItem.style.display = isVisible ? 'block' : 'none';
                }
            });
        }

        function watchClassChanges() {
            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    if (mutation.type === 'attributes' && mutation.target.classList.contains('wpseo-primary-term')) {
                        if (!mutation.target.classList.contains('checked')) {
                            mutation.target.classList.add('checked');
                            const countyLabel = mutation.target.querySelector('label');
                            if (countyLabel) {
                                let countyName = countyLabel.textContent.replace(/\s+/g, ' ').trim();
                                countyName = countyName.replace(/\(Primary County\)/, '').trim();
                                setTimeout(function() {
                                    filterTowns();
                                }, 1000);
                            }
                        }
                    }
                });
            });

            const config = { attributes: true, attributeFilter: ['class'] };
            document.querySelectorAll('.popular-category').forEach(function(item) {
                observer.observe(item, config);
            });
        }
    });
</script>
        <?php
    }
}
add_action('admin_footer', 'add_custom_script_to_admin'); */

function handle_custom_ajax_request() {
    // Проверка nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'my_custom_nonce_action')) {
        wp_send_json_error(['message' => 'Ошибка проверки безопасности.']);
    }

    // Ваш код для обработки запроса
    if (isset($_POST['data'])) {
        $data = sanitize_text_field($_POST['data']);
        // Делайте что-то с $data
        wp_send_json_success(['message' => 'Данные обработаны успешно.']);
    } else {
        wp_send_json_error(['message' => 'Отсутствуют данные.']);
    }
}

// Регистрируем хук для обработки AJAX запроса
add_action('wp_ajax_my_custom_action', 'handle_custom_ajax_request'); // для админки
add_action('wp_ajax_nopriv_my_custom_action', 'handle_custom_ajax_request'); // для публичных страниц

add_filter('acf/update_value', function ($value, $post_id, $field) {
    if (!is_admin()) {
        remove_filter('content_save_pre', 'wp_filter_post_kses'); // Отключает очистку HTML
    }
    return $value;
}, 10, 3);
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
// show only posts related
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





// related notices only for admins
add_filter('acf/prepare_field/name=show-featured-notices', function ($field) {
    if (!current_user_can('administrator')) {
        return false;
    }
    return $field;
});
// future date fix on death date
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

// password reset
add_filter('password_reset_expiration', function($expiration) {
    return 86400;
});

add_action('template_redirect', function() {
    if (is_page('password-reset') && isset($_GET['updated']) && $_GET['updated'] === 'expiredkey') {
        wp_redirect(home_url('/password-reset-link-expired/'));
        exit;
    }
});

// show correct counts
// Фильтруем счетчик записей в админке для всех типов записей
add_filter('wp_count_posts', function($counts, $type, $perm) {
    global $pagenow;

    // Только в админке, только на edit.php
    if (is_admin() && $pagenow === 'edit.php') {

        // Получаем пользователя
        $current_user = wp_get_current_user();

        // Если это не админ
        if (!in_array('administrator', $current_user->roles)) {

            // Создаем новый счетчик по статусам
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

            // Получаем все посты текущего юзера и типа
            $args = array(
                'post_type'      => $type,
                'author'         => $current_user->ID,
                'post_status'    => array_keys(get_post_stati()),
                'posts_per_page' => -1,
                'fields'         => 'post_status',
            );
            $user_posts = get_posts($args);

            // Считаем сколько каких статусов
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

// always by date
add_filter( 'facetwp_query_args', function( $args ) {
    $args['orderby'] = 'date';
    $args['order'] = 'ASC';
    return $args;
});

// awaiting_admin_review 
add_action('admin_notices', function() {
    $pending_users_manual = get_users([
        'meta_key' => 'account_status',
        'meta_value' => 'awaiting_admin_review',
        'fields' => 'ID',
    ]);

    $pending_users_email = get_users([
        'meta_key' => 'account_status',
        'meta_value' => 'awaiting_email_confirmation',
        'fields' => 'ID',
    ]);

    $pending_users_deletion = get_users([
        'meta_key' => 'request_account_deletion',
        'meta_value' => '1',
        'fields' => 'ID',
    ]);

    $count_manual = count($pending_users_manual);
    $count_email = count($pending_users_email);
    $count_deletion = count($pending_users_deletion);

    if ($count_manual || $count_email || $count_deletion) {
        $users_page = admin_url('users.php');
        echo '<div class="notice notice-warning is-dismissible"><p><strong>';

        if ($count_manual || $count_email) {
            $total_pending = count(array_unique(array_merge($pending_users_manual, $pending_users_email)));
            echo $total_pending . ' user(s) awaiting admin review or email confirmation. ';
        }

        if ($count_deletion) {
            echo $count_deletion . ' user(s) requested account deletion. ';
        }

        echo '<br/><a href="' . esc_url($users_page) . '">Review Users</a></strong></p></div>';
    }
});

add_filter('user_row_classes', function($classes, $user) {
    $status = get_user_meta($user->ID, 'account_status', true);

    // Проверяем, если статус пользователя "awaiting_admin_review" или "awaiting_email_confirmation"
    if ($status === 'awaiting_admin_review' || $status === 'awaiting_email_confirmation') {
        $classes[] = 'pending-user';
    }

    return $classes;
}, 10, 2);

// Красим строки юзеров в списке
add_action('admin_footer-users.php', function() {
    $pending_users_manual = get_users([
        'meta_key' => 'account_status',
        'meta_value' => 'awaiting_admin_review',
        'fields' => 'ID',
    ]);

    $pending_users_email = get_users([
        'meta_key' => 'account_status',
        'meta_value' => 'awaiting_email_confirmation',
        'fields' => 'ID',
    ]);

    $pending_users = array_unique(array_merge($pending_users_manual, $pending_users_email));

    if (!empty($pending_users)) {
        echo '<script>
        jQuery(function($) {';
        foreach ($pending_users as $user_id) {
            echo '$("tr#user-' . esc_js($user_id) . '").css("background-color", "#fff3cd");';
        }
        echo '});
        </script>';
    }
});

// custom alerts
add_action('wp_footer', 'custom_global_alert_markup');
function custom_global_alert_markup() {
    ?>
    <div id="custom-global-alert" style="display: none;" class="custom-alert">
        <div class="custom-alert__content">
            <span id="custom-alert-message">This is an alert message.</span>
            <button type="button" id="custom-alert-cancel">CANCEL</button>
            <button type="button" id="custom-alert-close" class="custom-alert__close">&times;</button>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const alertBox = document.getElementById('custom-global-alert');
            const alertMessage = document.getElementById('custom-alert-message');
            const alertClose = document.getElementById('custom-alert-close');
            const cancelButton = document.getElementById('custom-alert-cancel');

            alertClose.addEventListener('click', () => {
                alertBox.style.display = 'none';
            });

            window.showGlobalAlert = function(message, showCancel = false) {
  const alertBox = document.getElementById('custom-global-alert');
  const alertMessage = document.getElementById('custom-alert-message');
  const cancelButton = document.getElementById('custom-alert-cancel');

  if (!alertBox || !alertMessage || !cancelButton) return;

  alertMessage.textContent = message;
  alertBox.style.display = 'block';

  alertBox.classList.toggle('show-cancel', showCancel);
};
        });
    </script>
    <?php
}
// hide admin-bar
add_action('after_setup_theme', function () {
    if (is_user_logged_in() && !current_user_can('administrator')) {
        show_admin_bar(false);
    }
});

// FUNERAL DIRECTOR 

// Tooltips
add_action('wp_enqueue_scripts', function () {
    if (is_page([4448, 4321, 4323, 4317, 4337, 4744, 6044, 6046, 4343, 6222, 17, 6338, 70220, 76422])) {
        wp_enqueue_script('popper-js', 'https://unpkg.com/@popperjs/core@2', [], null, true);
        wp_enqueue_script('tippy-js', 'https://unpkg.com/tippy.js@6', ['popper-js'], null, true);
        wp_enqueue_style('tippy-css', 'https://unpkg.com/tippy.js@6/dist/tippy.css');

        add_action('wp_head', function () {
            echo '<style>
                .tippy-box[data-theme~="custom-dark"] {
                    background-color: #353945 !important;
                    color: #ffffff !important;
                    font-size: 16px !important;
                    line-height: 1.55 !important;
                    padding: 0px !important;
					font-weight:400;
                    text-align: center !important;
                    border-radius: 4px !important;
                }
                .tippy-box[data-theme~="custom-dark"] > .tippy-content {
                    text-align: center !important;
                }
                .tippy-box[data-theme~="custom-dark"][data-placement^="top"] > .tippy-arrow::before {
                    border-top-color: #353945 !important;
                }
                .tippy-box[data-theme~="custom-dark"][data-placement^="bottom"] > .tippy-arrow::before {
                    border-bottom-color: #353945 !important;
                }
                .tippy-box[data-theme~="custom-dark"][data-placement^="left"] > .tippy-arrow::before {
                    border-left-color: #353945 !important;
                }
                .tippy-box[data-theme~="custom-dark"][data-placement^="right"] > .tippy-arrow::before {
                    border-right-color: #353945 !important;
                }
            </style>';
        });

        wp_add_inline_script('tippy-js', "
    document.addEventListener('DOMContentLoaded', function () {
        tippy('[data-tippy-content]', {
            arrow: true,
            theme: 'custom-dark'
        });
    });
");
    }
});

// Filepond
add_action('wp_enqueue_scripts', function () {
    if (is_page([4448, 4744, 70220, 76422])) {
        wp_enqueue_style('filepond-css', 'https://unpkg.com/filepond@^4/dist/filepond.min.css');
        wp_enqueue_style('filepond-plugin-image-preview-css', 'https://unpkg.com/filepond-plugin-image-preview/dist/filepond-plugin-image-preview.min.css');
        wp_enqueue_script('filepond-js', 'https://unpkg.com/filepond@^4/dist/filepond.min.js', [], null, true);
        wp_enqueue_script('filepond-plugin-preview', 'https://unpkg.com/filepond-plugin-image-preview/dist/filepond-plugin-image-preview.min.js', ['filepond-js'], null, true);
    }
});

// Add custom user fields to admin profile
add_action('show_user_profile', 'custom_user_extra_fields');
add_action('edit_user_profile', 'custom_user_extra_fields');
function custom_user_extra_fields($user) {
    ?>
    <h3>Additional Profile Information</h3>
    <table class="form-table">
        <tr>
            <th><label for="phone_number">Phone Number</label></th>
            <td>
                <input type="text" name="phone_number" id="phone_number" value="<?php echo esc_attr(get_user_meta($user->ID, 'phone_number', true)); ?>" class="regular-text" />
            </td>
        </tr>
        <tr>
            <th><label for="vat_number">VAT Number</label></th>
            <td>
                <input type="text" name="vat_number" id="vat_number" value="<?php echo esc_attr(get_user_meta($user->ID, 'vat_number', true)); ?>" class="regular-text" />
            </td>
        </tr>
        <tr>
            <th><label for="company_name">Company Name</label></th>
            <td>
                <input type="text" name="company_name" id="company_name" value="<?php echo esc_attr(get_user_meta($user->ID, 'company_name', true)); ?>" class="regular-text" />
            </td>
        </tr>
    </table>
    <?php
}
add_action('personal_options_update', 'save_custom_user_extra_fields');
add_action('edit_user_profile_update', 'save_custom_user_extra_fields');
function save_custom_user_extra_fields($user_id) {
    if (current_user_can('edit_user', $user_id)) {
        update_user_meta($user_id, 'phone_number', sanitize_text_field($_POST['phone_number']));
        update_user_meta($user_id, 'vat_number', sanitize_text_field($_POST['vat_number']));
        if (isset($_POST['company_name'])) {
            update_user_meta($user_id, 'company_name', sanitize_text_field($_POST['company_name']));
        }
    }
}
add_action('wp_ajax_update_user_profile', 'handle_update_user_profile');

// Add front-end editing
add_action('wp_ajax_update_profile', 'handle_profile_update');
function handle_profile_update() {
    $user_id = get_current_user_id();
    if (!$user_id) {
        wp_send_json_error(['error' => 'unauthorized']);
    }

    $first_name = sanitize_text_field($_POST['first_name']);
    $last_name = sanitize_text_field($_POST['last_name']);
    $user_email = sanitize_email($_POST['user_email']);
    $phone_number = sanitize_text_field($_POST['phone_number']);
    $vat_number = sanitize_text_field($_POST['vat_number']);

    $current_user = get_userdata($user_id);
    $current_email = $current_user->user_email;

    $user_with_email = get_user_by('email', $user_email);
    if ($user_with_email && $user_with_email->ID !== $user_id) {
        wp_send_json_error(['error' => 'email_exists']);
    }

    wp_update_user([
        'ID' => $user_id,
        'first_name' => $first_name,
        'last_name' => $last_name
    ]);

    update_user_meta($user_id, 'phone_number', $phone_number);
    update_user_meta($user_id, 'vat_number', $vat_number);

    if ($user_email !== $current_email) {
    update_user_meta($user_id, '_new_email', $user_email);

    $token = wp_generate_password(20, false);
    update_user_meta($user_id, '_email_verification_token', $token);

    $verification_url = add_query_arg([
        'action' => 'confirm_email',
        'key' => $token,
        'user' => $user_id,
        'email' => urlencode($user_email),
    ], home_url('/funeral-director/'));

    $subject = 'Verify your new email address';
    $headers = ['Content-Type: text/html; charset=UTF-8'];

    ob_start(); ?>
    <table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
    <tr>
        <td style="padding: 56px 20px" align="center">
            <table style="max-width: 662px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                <tr>
                    <td style="padding-bottom: 24px" align="left">
                        <?php
                        $logo = get_field('logotype', 'option');
                        $logo_url = is_array($logo) ? $logo['url'] : $logo;
                        if (!$logo_url) $logo_url = content_url('/uploads/2025/03/AtRest-logo.jpg');
                        ?>
                        <img style="display: block" src="<?php echo esc_url($logo_url); ?>" alt="Logo" width="163" height="48" />
                    </td>
                </tr>
            </table>

            <table style="max-width: 662px;background-color: #ffffff;border-radius: 8px;padding: 32px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                <tr>
                    <td style="font-family: Roboto, Arial, sans-serif;font-size: 22px;color: #858b96;font-weight: 500;padding-bottom: 32px">Verification</td>
                </tr>
                <tr>
                    <td style="font-family: Roboto, Arial, sans-serif;font-size: 32px;font-weight: 400;color: #151411;line-height: 1.3em;padding-bottom: 32px">Verify your new email address</td>
                </tr>
                <tr>
                    <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.5em;padding-bottom: 32px">
                        We noticed that you’ve recently updated your email address.<br />
                        To complete the process, please verify your new email by clicking the button below:
                    </td>
                </tr>
                <tr>
                    <td style="padding-bottom: 32px" align="left">
                        <a style="display: inline-block;width: 285px;padding: 17px 0;background: #802F36;font-size: 16px;font-weight: 600;font-family: Roboto, Arial, sans-serif;color: white;text-decoration: none;text-align: center;border-radius: 50px" href="<?php echo esc_url($verification_url); ?>"> VERIFY EMAIL </a>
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
                                    If you don’t see the button, please copy the link below and paste it into your browser:<br/>
                                    <a href="<?php echo esc_url($verification_url); ?>" style="color: #802F36; word-break: break-all;"><?php echo esc_html($verification_url); ?></a>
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
    $message = ob_get_clean();

    wp_mail($user_email, $subject, $message, $headers);

    wp_send_json_success([
        'email_changed' => true,
        'redirect_url' => home_url('/funeral-director/verify-email/')
    ]);
}

    wp_send_json_success();
}

add_action('wp_ajax_resend_verification_email', 'ajax_resend_verification_email');
function ajax_resend_verification_email() {
    if (!is_user_logged_in()) {
        wp_send_json_error(['error' => 'unauthorized']);
    }

    $user_id = get_current_user_id();
    $new_email = get_user_meta($user_id, '_new_email', true);
    if (!$new_email) {
        wp_send_json_error(['error' => 'no_pending_email']);
    }

    $token = wp_generate_password(20, false);
    update_user_meta($user_id, '_email_verification_token', $token);

    $verification_url = add_query_arg([
        'action' => 'confirm_email',
        'key' => $token,
        'user' => $user_id,
        'email' => urlencode($new_email),
    ], home_url('/funeral-director/'));

    $subject = 'Verify your new email address';
    $headers = ['Content-Type: text/html; charset=UTF-8'];

    ob_start(); ?>
    <table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
    <tr>
        <td style="padding: 56px 20px" align="center">
            <table style="max-width: 662px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                <tr>
                    <td style="padding-bottom: 24px" align="left">
                        <?php
                        $logo = get_field('logotype', 'option');
                        $logo_url = is_array($logo) ? $logo['url'] : $logo;
                        if (!$logo_url) $logo_url = content_url('/uploads/2025/03/AtRest-logo.jpg');
                        ?>
                        <img style="display: block" src="<?php echo esc_url($logo_url); ?>" alt="Logo" width="163" height="48" />
                    </td>
                </tr>
            </table>

            <table style="max-width: 662px;background-color: #ffffff;border-radius: 8px;padding: 32px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                <tr>
                    <td style="font-family: Roboto, Arial, sans-serif;font-size: 22px;color: #858b96;font-weight: 500;padding-bottom: 32px">Verification</td>
                </tr>
                <tr>
                    <td style="font-family: Roboto, Arial, sans-serif;font-size: 32px;font-weight: 400;color: #151411;line-height: 1.3em;padding-bottom: 32px">Verify your new email address</td>
                </tr>
                <tr>
                    <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.5em;padding-bottom: 32px">
                        We noticed that you’ve recently updated your email address.<br />
                        To complete the process, please verify your new email by clicking the button below:
                    </td>
                </tr>
                <tr>
                    <td style="padding-bottom: 32px" align="left">
                        <a style="display: inline-block;width: 285px;padding: 17px 0;background: #802F36;font-size: 16px;font-weight: 600;font-family: Roboto, Arial, sans-serif;color: white;text-decoration: none;text-align: center;border-radius: 50px" href="<?php echo esc_url($verification_url); ?>"> VERIFY EMAIL </a>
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
                                    If you don’t see the button, please copy the link below and paste it into your browser:<br/>
                                    <a href="<?php echo esc_url($verification_url); ?>" style="color: #802F36; word-break: break-all;"><?php echo esc_html($verification_url); ?></a>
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
    $message = ob_get_clean();

    wp_mail($new_email, $subject, $message, $headers);

    wp_send_json_success();
}

add_action('init', 'handle_confirm_email');
function handle_confirm_email() {
    if (!isset($_GET['action']) || $_GET['action'] !== 'confirm_email') return;

    $user_id = absint($_GET['user']);
    $email = sanitize_email($_GET['email']);
    $token = sanitize_text_field($_GET['key']);

    $saved_email = get_user_meta($user_id, '_new_email', true);
    $saved_token = get_user_meta($user_id, '_email_verification_token', true);

    if ($email === $saved_email && $token === $saved_token) {
        wp_update_user([
            'ID' => $user_id,
            'user_email' => $email
        ]);

        delete_user_meta($user_id, '_new_email');
        delete_user_meta($user_id, '_email_verification_token');

        wp_redirect(home_url('/funeral-director/?email_confirmed=1'));
        exit;
    } else {
        wp_die('Invalid or expired verification link.');
    }
}

// after login funeral director
add_action('template_redirect', function () {
    if (!is_user_logged_in()) return;

    $user = wp_get_current_user();
    $roles = (array) $user->roles;

    $request_uri = untrailingslashit($_SERVER['REQUEST_URI']);
    if (in_array('funeral_director', $roles) && strpos($request_uri, '/my-profile') === 0) {
        wp_redirect(home_url('/funeral-director/'));
        exit;
    }
});

// deleting
add_action('wp_ajax_request_account_deletion', 'handle_account_deletion_request');

function handle_account_deletion_request() {
    if (!is_user_logged_in()) {
        wp_send_json_error(['error' => 'unauthorized']);
    }

    $user_id = get_current_user_id();
    update_user_meta($user_id, 'request_account_deletion', 1);
    update_user_meta($user_id, 'deletion_requested_at', current_time('mysql'));
    wp_send_json_success();
}
add_filter('manage_users_columns', function ($columns) {
    $columns['deletion_status'] = 'Deletion';
    return $columns;
});

add_filter('manage_users_custom_column', function ($value, $column_name, $user_id) {
    if ($column_name === 'deletion_status') {
        if (get_user_meta($user_id, 'request_account_deletion', true)) {
            return '<span style="color: red; font-weight: bold;">Requested</span>';
        } else {
            return '<span style="color: green;">—</span>';
        }
    }
    return $value;
}, 10, 3);
add_action('admin_menu', 'modify_users_menu_label');

function modify_users_menu_label() {
    global $menu;

    // Проверяем, что $menu не null
    if (!is_array($menu)) {
        return;
    }

    $args = [
        'meta_key' => 'request_account_deletion',
        'meta_value' => '1',
        'count_total' => false,
        'fields' => 'ID',
    ];
    $users = get_users($args);
    $count = count($users);

    foreach ($menu as $key => $item) {
        if ($item[2] === 'users.php') {
            $menu[$key][0] .= $count > 0 ? " <span class='update-plugins count-$count'><span class='plugin-count'>$count</span></span>" : '';
            break;
        }
    }
}

// funeral home
add_shortcode('funeral_home', function () {
    if (!is_user_logged_in()) {
        return '<p>Please log in to view your funeral homes.</p>';
    }

    $user_id = get_current_user_id();

    $args = [
        'post_type'      => 'funeral-homes',
        'post_status'    => ['publish', 'draft'],
        'posts_per_page' => -1,
        'author'         => $user_id,
    ];

    $query = new WP_Query($args);

    ob_start();

    if ($query->have_posts()) {
        echo '<div class="funeral-homes-table">';
        
        echo '<div class="funeral-homes-table__header">';
        echo '<div class="funeral-homes-table__cell">Name</div>';
        echo '<div class="funeral-homes-table__cell">County</div>';
        echo '<div class="funeral-homes-table__cell">Status</div>';
        echo '<div class="funeral-homes-table__cell"></div>';
        echo '</div>';

        while ($query->have_posts()) {
            $query->the_post();
            $post_id = get_the_ID();
            $title = get_the_title();
            $county = get_field('select-county', $post_id);
            $status = get_post_status($post_id);

            $is_draft = $status === 'draft';
            $status_label = $is_draft ? 'Draft' : 'Saved';

            echo '<div class="funeral-homes-table__row' . ($is_draft ? ' is-draft' : '') . '">';
            echo '<div class="funeral-homes-table__cell">' . esc_html($title) . '</div>';
            echo '<div class="funeral-homes-table__cell">' . esc_html($county) . '</div>';
            echo '<div class="funeral-homes-table__cell"><div class="funeral-homes-table__status">' . esc_html($status_label) . '</div></div>';
            echo '<div class="funeral-homes-table__cell">';
            $edit_url = '/funeral-director/homes/create/?id=' . $post_id;
			if ($is_draft) {
    			$edit_url .= '&status=draft';
			}
			echo '<a class="funeral-homes__edit" href="' . esc_url($edit_url) . '" data-tippy-content="Edit" >Edit</a> ';
            echo '<button class="funeral-homes__delete" data-id="' . esc_attr($post_id) . '" data-tippy-content="Delete">Delete</button>';
            echo '</div>';
            echo '</div>';
        }

        echo '</div>';
    } else {
        echo do_shortcode('[breakdance_block blockId=4453]');
    }

    wp_reset_postdata();
    return ob_get_clean();
});
// deleting funeral home
add_action('wp_ajax_delete_funeral_home', function () {
    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => 'Unauthorized']);
    }

    $user_id = get_current_user_id();
    $post_id = absint($_POST['post_id'] ?? 0);

    if (!$post_id) {
        wp_send_json_error(['message' => 'Invalid ID']);
    }

    $post = get_post($post_id);

    if (!$post || $post->post_type !== 'funeral-homes' || (int)$post->post_author !== $user_id) {
        wp_send_json_error(['message' => 'Access denied']);
    }

    wp_trash_post($post_id);
    wp_send_json_success();
});
// adding/editing funeral home
add_action('admin_post_create_funeral_home', 'handle_create_funeral_home');
add_action('admin_post_nopriv_create_funeral_home', 'handle_create_funeral_home');

function handle_create_funeral_home() {
    if (!is_user_logged_in()) {
        wp_redirect(home_url());
        exit;
    }

    if (!isset($_POST['security']) || !wp_verify_nonce($_POST['security'], 'create_funeral_home_nonce')) {
        wp_die('Invalid request');
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $user_id = get_current_user_id();
    $title = sanitize_text_field($_POST['home_name']);
    $status = $_POST['save_mode'] === 'publish' ? 'publish' : 'draft';

    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;

    if ($post_id && get_post_type($post_id) === 'funeral-homes') {
        wp_update_post([
            'ID'          => $post_id,
            'post_title'  => $title,
            'post_status' => $status
        ]);
    } else {
        $post_id = wp_insert_post([
            'post_title'  => $title,
            'post_status' => $status,
            'post_type'   => 'funeral-homes',
            'post_author' => $user_id
        ]);
    }

    if ($post_id) {
        update_field('select-county', sanitize_text_field($_POST['county']), $post_id);
        update_field('select-town', sanitize_text_field($_POST['town']), $post_id);
        update_field('address', sanitize_text_field($_POST['address']), $post_id);
        update_field('eircode', sanitize_text_field($_POST['eircode']), $post_id);
        update_field('phone_number', sanitize_text_field($_POST['phone']), $post_id);
        update_field('e-mail', sanitize_email($_POST['email']), $post_id);
        update_field('website', esc_url_raw($_POST['website']), $post_id);
        update_field('fax', sanitize_text_field($_POST['fax']), $post_id);
        update_field('google_map', esc_url_raw($_POST['google_map_url']), $post_id);

        if (!empty($_FILES['logo']['name'])) {
    $attachment_id = media_handle_upload('logo', $post_id);

    if (!is_wp_error($attachment_id)) {
        update_post_meta($post_id, 'funeral-logotype', $attachment_id);
    } else {
    }
} else {
    if ($post_id && get_post_meta($post_id, 'funeral-logotype', true)) {
        delete_post_meta($post_id, 'funeral-logotype');
    }
}
    }

    $status_flag = $status === 'publish' ? 'funeral_home_saved' : 'funeral_home_draft';
    wp_redirect(home_url('/funeral-director/homes/') . '?saved=' . $status_flag);
    exit;
}

// favorites
add_shortcode('favorite_churches', function () {
    if (!is_user_logged_in()) {
        return '<p>Please log in to view your favorite churches.</p>';
    }

    $user_id = get_current_user_id();
    $favorites = get_user_meta($user_id, 'favorite_map_locations', true);
    if (!is_array($favorites)) $favorites = [];

    // Get all posts that were ever favorited (not checking is_favorite status)
    $favorite_post_ids = array_keys($favorites);
    if (empty($favorite_post_ids)) {
        return do_shortcode('[breakdance_block blockId=4611]');
    }

    $query = new WP_Query([
        'post_type'      => 'map-location',
        'post_status'    => ['publish', 'draft'],
        'post__in'       => $favorite_post_ids,
        'orderby'        => 'post_date',
        'order'          => 'DESC',
        'posts_per_page' => -1,
    ]);

    ob_start();

    if ($query->have_posts()) {
        echo '<div class="funeral-homes-table">';
        echo '<div class="funeral-homes-table__header">';
        echo '<div class="funeral-homes-table__cell"></div>';
        echo '<div class="funeral-homes-table__cell">Category</div>';
        echo '<div class="funeral-homes-table__cell">Name</div>';
        echo '<div class="funeral-homes-table__cell">County</div>';
        echo '<div class="funeral-homes-table__cell">Town</div>';
        echo '<div class="funeral-homes-table__cell"></div>';
        echo '</div>';

        while ($query->have_posts()) {
            $query->the_post();
            $post_id = get_the_ID();
            $title = get_the_title();

            $county = get_field('county', $post_id) ?: '-';
            $town = get_field('town', $post_id) ?: '-';
            $category = get_field('category', $post_id) ?: '-';
            $is_favorite = !empty($favorites[$post_id]['is_favorite']);

            echo '<div class="funeral-homes-table__row' . ($is_favorite ? ' is-favorite' : '') . '" data-post-id="' . esc_attr($post_id) . '" data-fav="' . ($is_favorite ? '1' : '0') . '">';
            echo '<div class="funeral-homes-table__cell">';
            echo '<div class="favorite-toggle' . ($is_favorite ? ' is-active' : '') . '" data-type="map-location" data-post-id="' . esc_attr($post_id) . '" role="button" aria-label="Toggle favorite"></div>';
            echo '</div>';
            echo '<div class="funeral-homes-table__cell capitalize">' . esc_html(format_category_display($category)) . '</div>';
            echo '<div class="funeral-homes-table__cell">' . esc_html($title) . '</div>';
            echo '<div class="funeral-homes-table__cell capitalize">' . esc_html(is_string($county) ? ucwords(str_replace('-', ' ', $county)) : $county) . '</div>';
            echo '<div class="funeral-homes-table__cell capitalize">' . esc_html(is_string($town) ? ucwords(str_replace('-', ' ', $town)) : $town) . '</div>';
            echo '<div class="funeral-homes-table__cell">';
            echo '<button type="button" class="favorite-delete" data-post-id="' . esc_attr($post_id) . '" data-type="map-location" data-tippy-content="Delete">Delete</button>';
            echo '</div>';
            echo '</div>';
        }

        echo '</div>';
    } else {
        echo do_shortcode('[breakdance_block blockId=4611]');
    }

    wp_reset_postdata();

    // Add JavaScript for delete functionality
    ?>
    <script>
    // Function to perform actual deletion for churches
    function performActualDeletion(deletionInfo) {
        if (deletionInfo.type === 'church') {
            fetch('/wp-admin/admin-ajax.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: 'remove_from_favorites',
                    post_id: deletionInfo.postId
                })
            }).then(response => response.text())
            .then(responseText => {
                try {
                    const jsonResponse = JSON.parse(responseText);
                    if (jsonResponse.success) {
                        // Update star in the main list if it exists
                        const mainListRow = document.querySelector(`.funeral-homes-table__row[data-post-id="${deletionInfo.postId}"]`);
                        if (mainListRow) {
                            const star = mainListRow.querySelector('.favorite-toggle');
                            if (star) {
                                star.classList.remove('is-active');
                            }
                            mainListRow.classList.remove('is-favorite');
                            mainListRow.setAttribute('data-fav', '0');
                        }
                    }
                } catch (e) {
                    // Response is not JSON
                }
            }).catch(err => {
                // Error handling
            });
        }
    }

    // Handler for toggling favorites
    document.querySelectorAll('.favorite-toggle[data-type="map-location"]').forEach(el => {
        el.addEventListener('click', function() {
            const postId = this.dataset.postId;
            const row = this.closest('.funeral-homes-table__row');

            fetch('/wp-admin/admin-ajax.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: 'toggle_favorite_map_location',
                    post_id: postId
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const isFav = data.data.is_favorite;
                    this.classList.toggle('is-active', isFav);

                    if (row) {
                        row.classList.toggle('is-favorite', isFav);
                        row.setAttribute('data-fav', isFav ? '1' : '0');
                    }
                    
                    // Add global alert
                    if (window.showGlobalAlert) {
                        if (isFav) {
                            showGlobalAlert('Church is successfully added to favorites', false);
                        } else {
                            showGlobalAlert('Church is successfully removed from favorites', false);
                        }
                        
                        // Auto-hide alert after 3 seconds
                        setTimeout(() => {
                            const alertBox = document.getElementById('custom-global-alert');
                            if (alertBox) {
                                alertBox.style.display = 'none';
                            }
                        }, 3000);
                    }
                }
            });
        });
    });

    // Handler for delete button with cancel option
    function handleChurchDeleteClick(button) {
        const row = button.closest('.funeral-homes-table__row');
        const postId = button.dataset.postId;
        
        if (!row || !postId) return;

        // Save row data before hiding
        const rowData = {
            html: row.outerHTML,
            postId: postId
        };

        // Hide the row immediately
        row.style.display = 'none';
        showGlobalAlert('The church has been removed from favourites', true);

        // Save deletion info to localStorage for recovery
        const deletionInfo = {
            type: 'church',
            postId: postId,
            rowData: rowData,
            timestamp: Date.now()
        };
        localStorage.setItem('pendingDeletion', JSON.stringify(deletionInfo));

        // Immediately delete from server
        performActualDeletion(deletionInfo);

        window.lastDeleted = {
            row: row,
            rowData: rowData,
            postId: postId,
            timeoutId: setTimeout(() => {
                // Clear the alert visually and localStorage
                const alertBox = document.getElementById('custom-global-alert');
                if (alertBox) {
                    alertBox.style.display = 'none';
                }
                window.lastDeleted = {};
                localStorage.removeItem('pendingDeletion');
            }, 10000) // 10 seconds
        };
    }

    document.querySelectorAll('.favorite-delete[data-type="map-location"]').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            // Use the global function from favorites.js
            if (typeof handleChurchDeleteClick === 'function') {
                handleChurchDeleteClick(this);
            }
        });
    });
    </script>
    <?php

    return ob_get_clean();
});


add_shortcode('favorite_links', function () {
    if (!is_user_logged_in()) {
        return '<p>Please log in to view your favorite links.</p>';
    }

    $user_id = get_current_user_id();
    $links = get_user_meta($user_id, 'favorite_links', true);

    ob_start();

    if (!empty($links) && is_array($links)) {
        echo '<div class="funeral-homes-table">';

        echo '<div class="funeral-homes-table__header">';
        echo '<div class="funeral-homes-table__cell"></div>';
        echo '<div class="funeral-homes-table__cell">Name</div>';
        echo '<div class="funeral-homes-table__cell">Link</div>';
        echo '<div class="funeral-homes-table__cell"></div>';
        echo '</div>';

        foreach ($links as $index => $link) {
            $is_fav = !isset($link['is_favorite']) || $link['is_favorite'];
            $row_class = $is_fav ? ' is-favorite' : '';

            echo '<div class="funeral-homes-table__row' . $row_class . '" data-index="' . $index . '">';
            echo '<div class="funeral-homes-table__cell">';
            echo '<div class="favorite-toggle ' . ($is_fav ? 'is-active' : '') . '" data-type="link" data-index="' . $index . '" role="button" aria-label="Toggle favorite"></div>';
            echo '</div>';
            echo '<div class="funeral-homes-table__cell">' . esc_html($link['name']) . '</div>';
            echo '<div class="funeral-homes-table__cell" style="overflow-x: auto; max-width: 100%; white-space: nowrap;">' . esc_html($link['url']) . '</div>';
            echo '<div class="funeral-homes-table__cell">';
            echo '<a href="#" class="favorite-edit" data-index="' . $index . '" data-tippy-content="Edit" aria-describedby="">Edit</a> ';
            echo '<button type="button" class="favorite-delete" data-index="' . $index . '" data-tippy-content="Delete" data-type="link">Delete</button>';
            echo '</div>';
            echo '</div>';
        }

        echo '</div>';
    } else {
        echo do_shortcode('[breakdance_block blockId=4614]');
    }

    return ob_get_clean();
});

add_action('wp_ajax_toggle_favorite_church', function () {
    if (!is_user_logged_in()) {
        wp_send_json_error('Not logged in');
    }

    $user_id = get_current_user_id();
    $index = isset($_POST['index']) ? intval($_POST['index']) : -1;

    $churches = get_user_meta($user_id, 'favorite_churches', true);
    if (!is_array($churches) || !isset($churches[$index])) {
        wp_send_json_error('Invalid index');
    }

    $churches[$index]['is_favorite'] = empty($churches[$index]['is_favorite']);
    update_user_meta($user_id, 'favorite_churches', $churches);

    wp_send_json_success(['is_favorite' => $churches[$index]['is_favorite']]);
});

add_action('wp_ajax_toggle_favorite_link', function () {
    if (!is_user_logged_in()) {
        wp_send_json_error('Not logged in');
    }

    $user_id = get_current_user_id();
    $index = isset($_POST['index']) ? intval($_POST['index']) : -1;

    $links = get_user_meta($user_id, 'favorite_links', true);
    if (!is_array($links) || !isset($links[$index])) {
        wp_send_json_error('Invalid index');
    }

    $links[$index]['is_favorite'] = empty($links[$index]['is_favorite']);
    update_user_meta($user_id, 'favorite_links', $links);

    wp_send_json_success(['is_favorite' => $links[$index]['is_favorite']]);
});


// favorite churches
add_action('wp_ajax_add_favorite_church', function () {
    if (!is_user_logged_in() || !check_ajax_referer('add_fav_church_nonce', 'security', false)) {
        wp_send_json_error('Access denied');
    }

    $user_id = get_current_user_id();
    $county = sanitize_text_field($_POST['county'] ?? '');
    $category = sanitize_text_field($_POST['map_category'] ?? '');
    $church = sanitize_text_field($_POST['church'] ?? '');

    if (!$county || !$category || !$church) {
        wp_send_json_error('Missing fields');
    }

    // Search for existing map-location post by church name only
    $args = array(
        'post_type' => 'map-location',
        'post_status' => 'publish',
        'posts_per_page' => 1,
        'title' => $church
    );

    $existing_posts = get_posts($args);

    if (empty($existing_posts)) {
        $debug_message = "Church location not found!\n\n";
        $debug_message .= "Searched for:\n";
        $debug_message .= "- County: '$county'\n";
        $debug_message .= "- Category: '$category'\n";
        $debug_message .= "- Church: '$church'\n\n";
        $debug_message .= "Raw POST data:\n";
        $debug_message .= "- County (raw): '" . ($_POST['county'] ?? '') . "'\n";
        $debug_message .= "- Category (raw): '" . ($_POST['map_category'] ?? '') . "'\n";
        $debug_message .= "- Church (raw): '" . ($_POST['church'] ?? '') . "'";
        
        wp_send_json_error($debug_message);
    }

    $post_id = $existing_posts[0]->ID;

    // Add to user's favorites
    $locations = get_user_meta($user_id, 'favorite_map_locations', true);
    if (!is_array($locations)) $locations = [];
    $locations[$post_id] = ['is_favorite' => true];
    update_user_meta($user_id, 'favorite_map_locations', $locations);

    wp_send_json_success(['post_id' => $post_id]);
});

// favorite links
add_action('wp_ajax_add_favorite_link', function () {
  if (!is_user_logged_in() || !check_ajax_referer('add_fav_link_nonce', 'security', false)) {
    wp_send_json_error('Access denied');
  }

  $user_id = get_current_user_id();
  $name = sanitize_text_field($_POST['link_name'] ?? '');
  $url = esc_url_raw($_POST['link_url'] ?? '');
  $original_index = isset($_POST['original_index']) ? intval($_POST['original_index']) : -1;

  if (!$name || !$url) {
    wp_send_json_error('Missing fields');
  }

  $links = get_user_meta($user_id, 'favorite_links', true);
  if (!is_array($links)) $links = [];

  // If we have an original index, insert at that position
  if ($original_index >= 0 && $original_index <= count($links)) {
    // Insert at the original position
    array_splice($links, $original_index, 0, [[
      'name' => $name,
      'url' => $url,
      'is_favorite' => true
    ]]);
  } else {
    // Add to the end if no original index or invalid
    $links[] = [
      'name' => $name,
      'url' => $url,
      'is_favorite' => true
    ];
  }

  update_user_meta($user_id, 'favorite_links', $links);

  wp_send_json_success();
});

// deleting church
add_action('wp_ajax_delete_favorite_church', function () {
    if (!is_user_logged_in()) {
        wp_send_json_error('Not logged in');
    }

    $user_id = get_current_user_id();
    $index = isset($_POST['index']) ? intval($_POST['index']) : -1;

    $churches = get_user_meta($user_id, 'favorite_churches', true);
    if (!is_array($churches) || !isset($churches[$index])) {
        wp_send_json_error('Invalid index');
    }

    unset($churches[$index]);
    $churches = array_values($churches);
    update_user_meta($user_id, 'favorite_churches', $churches);

    wp_send_json_success();
});

// deleting link
add_action('wp_ajax_delete_favorite_link', function () {
    if (!is_user_logged_in()) {
        wp_send_json_error('Not logged in');
    }

    $user_id = get_current_user_id();
    $index = isset($_POST['index']) ? intval($_POST['index']) : -1;

    $links = get_user_meta($user_id, 'favorite_links', true);
    if (!is_array($links) || !isset($links[$index])) {
        wp_send_json_error('Invalid index');
    }

    unset($links[$index]);
    $links = array_values($links);
    update_user_meta($user_id, 'favorite_links', $links);

    wp_send_json_success();
});

add_action('wp_ajax_edit_favorite_link', function () {
    if (!is_user_logged_in()) {
        wp_send_json_error('Not logged in');
    }

    $user_id = get_current_user_id();
    $index = isset($_POST['index']) ? intval($_POST['index']) : -1;
    $name = sanitize_text_field($_POST['link_name'] ?? '');
    $url = esc_url_raw($_POST['link_url'] ?? '');

    if (!$name || !$url) {
        wp_send_json_error('Missing fields');
    }

    $links = get_user_meta($user_id, 'favorite_links', true);
    if (!is_array($links) || !isset($links[$index])) {
        wp_send_json_error('Invalid index');
    }

    $links[$index]['name'] = $name;
    $links[$index]['url'] = $url;

    update_user_meta($user_id, 'favorite_links', $links);

    wp_send_json_success();
});

// toggle favorite for links
add_action('wp_ajax_toggle_favorite_link', function () {
    if (!is_user_logged_in()) {
        wp_send_json_error('Not logged in');
    }

    $user_id = get_current_user_id();
    $index = isset($_POST['index']) ? intval($_POST['index']) : -1;
    $set_favorite = isset($_POST['is_favorite']) ? boolval($_POST['is_favorite']) : false;

    $links = get_user_meta($user_id, 'favorite_links', true);
    if (!is_array($links) || !isset($links[$index])) {
        wp_send_json_error('Invalid index');
    }

    $links[$index]['is_favorite'] = $set_favorite;
    update_user_meta($user_id, 'favorite_links', $links);

    wp_send_json_success(['is_favorite' => $set_favorite]);
});

// maps & locations
function format_category_display($category) {
    if (!$category || $category === '-') {
        return '-';
    }
    
    // Проверяем, что category - строка
    if (!is_string($category)) {
        return '-';
    }
    
    // Специальный случай для Cemetery & Crematoria
    if (strtolower($category) === 'cemetery-crematoria') {
        return 'Cemetery & Crematoria';
    }
    
    // Заменяем дефисы на пробелы
    $formatted = str_replace('-', ' ', $category);
    
    // НЕ заменяем & на пробелы, оставляем как есть
    // $formatted = str_replace('&', ' & ', $formatted);
    
    // Убираем лишние пробелы
    $formatted = preg_replace('/\s+/', ' ', $formatted);
    
    // Делаем первую букву заглавной
    return ucwords(trim($formatted));
}

function maps_locations_shortcode() {
    if (!is_user_logged_in()) return 'Please log in.';

    $user_id = get_current_user_id();
$args = [
    'post_type'      => 'map-location',
    'post_status'    => ['publish', 'draft'],
    'orderby'        => 'post_date',
    'order'          => 'DESC',
    'posts_per_page' => -1,
    'meta_query'     => [
        'relation' => 'OR',
        [
            'key'     => '_auto_created',
            'value'   => '1',
            'compare' => '=',
        ],
        [
            'key'     => '_auto_created',
            'compare' => 'NOT EXISTS',
        ],
    ],
];

    $query = new WP_Query($args);
    ob_start();

    if ($query->have_posts()) : ?>

        <div class="funeral-homes-table facetwp-facet facetwp-facet-sort_table facetwp-type-sort">
            <div class="funeral-homes-table__header facetwp-sort-radio">
                <div class="funeral-homes-table__cell"></div>
                <div class="funeral-homes-table__cell">
                    <button class="sort-button" data-sort="category" data-state="default">Category</button>
                </div>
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
                    <button class="sort-button" data-sort="status" data-state="default">Status</button>
                </div>
                <div class="funeral-homes-table__cell"></div>
            </div>

            <div class="facetwp-template">
                <div class="funeral-homes-table__body">
                    <?php $index = 0;
while ($query->have_posts()) :
    $query->the_post();

    $post_id   = get_the_ID();
    $is_author = get_post_field('post_author', $post_id) == $user_id;
    $is_auto   = get_post_meta($post_id, '_auto_created', true) == '1';
    $show_for_all = get_field('show_for_all', $post_id);
    $status    = get_post_status($post_id);

    // ❗ Фильтруем: показываем для всех если show_for_all включен, иначе только свои или чужие draft автоимпортные
    if (!$show_for_all && !$is_author && !$is_auto) continue;

    // теперь уже получаем остальные поля
    $title    = get_the_title();
    $county   = get_field('county', $post_id) ?: '-';
    $town     = get_field('town', $post_id) ?: '-';
    $category = get_field('category', $post_id) ?: '-';

    $locations = get_user_meta($user_id, 'favorite_map_locations', true);
    if (!is_array($locations)) $locations = [];

    $is_favorite = !empty($locations[$post_id]['is_favorite']);
    $fav_class   = $is_favorite ? 'is-active' : '';
?>

<div class="funeral-homes-table__row"
     data-post-id="<?php echo esc_attr($post_id); ?>"
     data-status="<?php echo esc_attr($status); ?>"
     data-fav="<?php echo $is_favorite ? '1' : '0'; ?>"
     data-author-id="<?php echo esc_attr(get_post_field('post_author', $post_id)); ?>"
     data-auto="<?php echo $is_auto ? '1' : '0'; ?>">
    <div class="funeral-homes-table__cell">
        <?php if (!($is_author && !$is_auto)) : ?>
            <div class="favorite-toggle <?php echo $fav_class; ?>"
                 data-type="map-location"
                 data-post-id="<?php echo esc_attr($post_id); ?>"
                 role="button"
                 aria-label="Toggle favorite"></div>
        <?php endif; ?>
    </div>
                            <div class="funeral-homes-table__cell">
  <?php echo $category && $category !== '-' ? esc_html(format_category_display($category)) : '-'; ?>
</div>
<div class="funeral-homes-table__cell">
  <div class="death-notice__name">
    <span><?php echo esc_html($title); ?></span>
  </div>
</div>
<div class="funeral-homes-table__cell">
  <?php echo format_category_display($county); ?>
</div>
<div class="funeral-homes-table__cell">
  <?php echo format_category_display($town); ?>
</div>
                           <div class="funeral-homes-table__cell">
    <?php if ($status === 'draft') : ?>
        <span class="death-notice__status status--draft">Draft</span>
    <?php else : ?>
        Published
    <?php endif; ?>
</div>
<div class="funeral-homes-table__cell">
    <a href="<?php echo esc_url(add_query_arg(['id' => $post_id, 'view' => 1], site_url('/funeral-director/maps/create/'))); ?>" class="is--btn bordered">View</a>

    <?php if ($is_author && !$is_auto)  : ?>
    <a href="<?php echo esc_url(add_query_arg('id', $post_id, site_url('/funeral-director/maps/create/'))); ?>"
       class="favorite-edit"
       data-index="<?php echo esc_attr($index); ?>"
       data-tippy-content="Edit">Edit</a>
    <button type="button"
            class="favorite-delete"
            data-id="<?php echo esc_attr($post_id); ?>"
            data-tippy-content="Delete"
            data-type="link">Delete</button>
<?php endif; ?>
</div>
                        </div>

                    <?php $index++; endwhile; wp_reset_postdata(); ?>

                </div>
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
        // Handler for toggling favorites
        document.querySelectorAll('.favorite-toggle[data-type="map-location"]').forEach(el => {
            el.addEventListener('click', function() {
                const postId = this.dataset.postId;
                const row = this.closest('.funeral-homes-table__row');

                fetch('/wp-admin/admin-ajax.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        action: 'toggle_favorite_map_location',
                        post_id: postId
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const isFav = data.data.is_favorite;
                        this.classList.toggle('is-active', isFav);

                        if (row) {
                            row.classList.toggle('is-favorite', isFav);
                            row.setAttribute('data-fav', isFav ? '1' : '0');
                        }

                        if (typeof showGlobalAlert === 'function') {
                            showGlobalAlert(isFav ? 'Added to favorites' : 'Removed from favorites');
                        }
                    }
                });
            });
        });
        </script>

    <?php else : ?>
        <div class="is--empty-state">
            <?php echo do_shortcode('[breakdance_block blockId=4755]'); ?>
        </div>
    <?php endif; ?>

    <?php return ob_get_clean();
}
add_shortcode('maps-locations', 'maps_locations_shortcode');

add_action('wp_ajax_toggle_favorite_map_location', function () {
    if (!is_user_logged_in()) {
        wp_send_json_error('Not logged in');
    }

    $user_id = get_current_user_id();
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    if (!$post_id) {
        wp_send_json_error('Invalid post ID');
    }

    $locations = get_user_meta($user_id, 'favorite_map_locations', true);
    if (!is_array($locations)) $locations = [];

    $current = !empty($locations[$post_id]['is_favorite']);
    $locations[$post_id]['is_favorite'] = !$current;

    update_user_meta($user_id, 'favorite_map_locations', $locations);

    wp_send_json_success(['is_favorite' => !$current]);
});
add_action('wp_ajax_delete_map_location', function () {
    if (!is_user_logged_in()) {
        wp_send_json_error('Not logged in');
    }

    $user_id = get_current_user_id();
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

    if (!$post_id || get_post_field('post_author', $post_id) != $user_id) {
        wp_send_json_error('Invalid or unauthorized post');
    }

    wp_delete_post($post_id, true);
    wp_send_json_success();
});

// Add handler for removing from favorites
add_action('wp_ajax_remove_from_favorites', function () {
    if (!is_user_logged_in()) {
        wp_send_json_error('Not logged in');
    }

    $user_id = get_current_user_id();
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

    if (!$post_id) {
        wp_send_json_error('Invalid post ID');
    }

    $locations = get_user_meta($user_id, 'favorite_map_locations', true);
    if (!is_array($locations)) $locations = [];

    // Remove from favorites
    unset($locations[$post_id]);
    update_user_meta($user_id, 'favorite_map_locations', $locations);

    wp_send_json_success();
});




// statistic
// total views
function track_death_notice_views() {
    if (is_singular('death-notices')) {
        global $post;

        $post_id = $post->ID;
        $today_key = 'views_' . date('Ymd');

        $total = (int) get_post_meta($post_id, 'total_views', true);
        update_post_meta($post_id, 'total_views', $total + 1);
		
        $today_views = (int) get_post_meta($post_id, $today_key, true);
        update_post_meta($post_id, $today_key, $today_views + 1);
    }
}
add_action('wp', 'track_death_notice_views');

add_action('save_post_death-notices', 'initialize_death_notice_views', 10, 3);
function initialize_death_notice_views($post_id, $post, $update) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (wp_is_post_revision($post_id)) return;

    if (!metadata_exists('post', $post_id, 'total_views')) {
        update_post_meta($post_id, 'total_views', 0);
    }

    $today_key = 'views_' . date('Ymd');
    if (!metadata_exists('post', $post_id, $today_key)) {
        update_post_meta($post_id, $today_key, 0);
    }
}
// shortcode
function death_notice_statistic_shortcode() {
    if (!is_user_logged_in()) return 'Please log in.';

    $user_id = get_current_user_id();
    $search_query = isset($_GET['_statistic_search']) ? sanitize_text_field($_GET['_statistic_search']) : '';

    $args = [
        'post_type'      => 'death-notices',
        'post_status'    => ['publish', 'draft'],
        'orderby'        => 'post_date',
        'order'          => 'DESC',
        'facetwp'        => true,
        'author'         => $user_id,
		'posts_per_page' => -1
    ];

    $query = new WP_Query($args);
    ob_start();

    if (!empty($search_query)) {
    	$total_results = isset(FWP()->facet->pager_args['total_rows']) ? (int) FWP()->facet->pager_args['total_rows'] : 0;
    	$result_word = ($total_results === 1) ? 'result' : 'results';

    	echo '<style>.btn-icon.add{display:none;}</style>';
    	echo '<h2 class="facetwp-search-title">' . $total_results . ' ' . $result_word . ' for "<span class="facetwp-search-query">' . esc_html($search_query) . '</span>"</h2>';
	}

    if ($query->have_posts()) {
        ?>
        <div class="funeral-homes-table facetwp-facet facetwp-facet-sort_table facetwp-type-sort">
            <div class="funeral-homes-table__header facetwp-sort-radio">
    			<div class="funeral-homes-table__cell">
        			<button class="sort-button" data-sort="name" data-state="default">Name</button>
    			</div>
    			<div class="funeral-homes-table__cell">
        			<button class="sort-button" data-sort="publish" data-state="default">Published</button>
    			</div>
    			<div class="funeral-homes-table__cell">
        			<button class="sort-button" data-sort="total" data-state="default">Total views</button>
    			</div>
    			<div class="funeral-homes-table__cell">
        			<button class="sort-button" data-sort="today" data-state="default">Today views</button>
    			</div>
			</div>
            
            <div class="facetwp-template funeral-homes-table__body">
            <?php
            $today_key = 'views_' . date('Ymd');
            while ($query->have_posts()) {
                $query->the_post();
                $total_views = (int) get_post_meta(get_the_ID(), 'total_views', true);
                $today_views = (int) get_post_meta(get_the_ID(), $today_key, true);
                ?>
                <div class="funeral-homes-table__row">
                    <div class="funeral-homes-table__cell"><?php the_title(); ?></div>
                    <div class="funeral-homes-table__cell"><?php echo date('d/m/Y H:i:s', strtotime(get_the_date('c'))); ?></div>
                    <div class="funeral-homes-table__cell"><?php echo $total_views; ?></div>
                    <div class="funeral-homes-table__cell"><?php echo $today_views; ?></div>
                </div>
                <?php
            }
            wp_reset_postdata();
            ?>
            </div>
        </div>

		<script>
		document.addEventListener('DOMContentLoaded', function() {
  const sortButtons = document.querySelectorAll('.sort-button');
  const container = document.querySelector('.facetwp-template');
  const rows = Array.from(container.querySelectorAll('.funeral-homes-table__row'));

  const isEmpty = val => !val || val === '—';

  sortButtons.forEach(button => {
    button.addEventListener('click', () => {
      const sortKey = button.getAttribute('data-sort');
      const currentState = button.dataset.state;

      // Сброс других кнопок
      sortButtons.forEach(btn => {
        if (btn !== button) btn.dataset.state = 'default';
      });

      // Определение следующего состояния
let nextState;
if (sortKey === 'publish') {
    nextState = currentState === 'default' ? 'desc' : currentState === 'desc' ? 'asc' : 'desc';
} else {
    nextState = currentState === 'default' ? 'asc' : currentState === 'asc' ? 'desc' : 'asc';
}
button.dataset.state = nextState;

      if (nextState === 'default') {
        // Если "default" — вернём порядок как был (без сортировки)
        rows.forEach(row => container.appendChild(row));
        return;
      }

      // Сортировка
      const sortedRows = [...rows].sort((a, b) => {
        const aCell = a.querySelector(`.funeral-homes-table__cell:nth-child(${button.cellIndex + 1})`);
        const bCell = b.querySelector(`.funeral-homes-table__cell:nth-child(${button.cellIndex + 1})`);

        let aText = aCell?.textContent.trim() || '';
        let bText = bCell?.textContent.trim() || '';

        if (sortKey === 'publish') {
          // Сортировка по дате публикации
          const parseDate = str => {
            const [d, m, yHms] = str.split('/');
            const [y, time] = yHms.split(' ');
            return new Date(`${y}-${m}-${d}T${time || '00:00:00'}`);
          };
          const aDate = parseDate(aText);
          const bDate = parseDate(bText);
          return nextState === 'asc' ? bDate - aDate : aDate - bDate;
        }

		 if (sortKey === 'total') {
  // Total: сортируем от меньшего к большему при asc
  const aNum = parseInt(aText.replace(/\D/g, ''), 10) || 0;
  const bNum = parseInt(bText.replace(/\D/g, ''), 10) || 0;
  return nextState === 'asc' ? aNum - bNum : bNum - aNum;
}

if (sortKey === 'today') {
  // Today: сортируем от меньшего к большему при asc (как total)
  const aNum = parseInt(aText.replace(/\D/g, ''), 10) || 0;
  const bNum = parseInt(bText.replace(/\D/g, ''), 10) || 0;
  return nextState === 'asc' ? aNum - bNum : bNum - aNum;
}

if (sortKey === 'category') {
  // Category: сортируем по алфавиту
  aText = aText.toLowerCase();
  bText = bText.toLowerCase();
  
  if (isEmpty(aText) && !isEmpty(bText)) return nextState === 'asc' ? 1 : -1;
  if (!isEmpty(aText) && isEmpty(bText)) return nextState === 'asc' ? -1 : 1;
  if (isEmpty(aText) && isEmpty(bText)) return 0;
  
  return nextState === 'asc' ? aText.localeCompare(bText) : bText.localeCompare(aText);
}

        // Сортировка по имени (text)
        aText = aText.toLowerCase();
        bText = bText.toLowerCase();

        if (isEmpty(aText) && !isEmpty(bText)) return nextState === 'asc' ? 1 : -1;
        if (!isEmpty(aText) && isEmpty(bText)) return nextState === 'asc' ? -1 : 1;
        if (isEmpty(aText) && isEmpty(bText)) return 0;

        return nextState === 'asc'
          ? aText.localeCompare(bText)
          : bText.localeCompare(aText);
      });

      container.innerHTML = '';
      sortedRows.forEach(row => container.appendChild(row));
    });

    // Устанавливаем cellIndex для кнопок (нужно для правильного выбора колонки)
    button.cellIndex = Array.from(button.parentElement.parentElement.children).indexOf(button.parentElement);
  });
});
		</script>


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

<script>
document.addEventListener('DOMContentLoaded', function () {
	
	function updateEmptyState() {
        const table = document.querySelector('.funeral-homes-table');
        const pagination = document.querySelector('.facetwp-pagination-controls');
        const sortControls = document.querySelector('.is--table-sort');
        const emptyState = document.querySelector('.is--empty-state');

        if (rows.length === 0) {
            if (table) table.style.display = 'none';
            if (pagination) pagination.style.display = 'none';
            if (sortControls) sortControls.style.display = 'none';
            if (emptyState) emptyState.style.display = '';
        } else {
            if (table) table.style.display = '';
            if (pagination) pagination.style.display = '';
            if (sortControls) sortControls.style.display = '';
            if (emptyState) emptyState.style.display = 'none';
        }
    }
	
    const perPageSelect = document.getElementById('per-page-select');
    const container = document.querySelector('.funeral-homes-table__body');
    const paginationWrapper = document.querySelector('.custom-pagination');

    let allRows = Array.from(container.querySelectorAll('.funeral-homes-table__row'));
    let rows = allRows;
    let currentPage = parseInt(localStorage.getItem('dn_current_page') || '1', 10);

    const choicesPerPage = new Choices(perPageSelect, {
        shouldSort: false,
        searchEnabled: false,
        itemSelectText: '',
    });

    function renderPagination(totalPages) {
        paginationWrapper.innerHTML = '';

        const createBtn = (label, page, disabled = false, isActive = false, type = '') => {
            const btn = document.createElement('button');
            btn.textContent = label;
            if (isActive) btn.classList.add('active');
            if (type) {
                btn.classList.add('arrow');
                btn.dataset.type = type;
                btn.disabled = disabled;
            }
            btn.addEventListener('click', () => {
                if (!btn.disabled) {
                    currentPage = page;
                    localStorage.setItem('dn_current_page', page);
                    updateVisibleRows();
                    updateEmptyState();
                }
            });
            return btn;
        };

        const perPage = parseInt(choicesPerPage.getValue(true), 10);
        const total = Math.ceil(rows.length / perPage);
        const isSinglePage = total <= 1;

        paginationWrapper.appendChild(createBtn('««', 1, currentPage === 1 || isSinglePage, false, 'first'));
        paginationWrapper.appendChild(createBtn('‹', Math.max(currentPage - 1, 1), currentPage === 1 || isSinglePage, false, 'prev'));

        if (total <= 5) {
            for (let i = 1; i <= total; i++) {
                paginationWrapper.appendChild(createBtn(i, i, false, currentPage === i));
            }
        } else {
            if (currentPage <= 2) {
                for (let i = 1; i <= 3; i++) {
                    paginationWrapper.appendChild(createBtn(i, i, false, currentPage === i));
                }
                paginationWrapper.appendChild(document.createTextNode(' ... '));
                paginationWrapper.appendChild(createBtn(total, total, false, currentPage === total));
            } else if (currentPage >= total - 1) {
                paginationWrapper.appendChild(createBtn(1, 1, false, currentPage === 1));
                paginationWrapper.appendChild(document.createTextNode(' ... '));
                for (let i = total - 2; i <= total; i++) {
                    paginationWrapper.appendChild(createBtn(i, i, false, currentPage === i));
                }
            } else {
                paginationWrapper.appendChild(createBtn(1, 1, false, currentPage === 1));
                paginationWrapper.appendChild(document.createTextNode(' ... '));
                for (let i = currentPage - 1; i <= currentPage + 1; i++) {
                    paginationWrapper.appendChild(createBtn(i, i, false, currentPage === i));
                }
                paginationWrapper.appendChild(document.createTextNode(' ... '));
                paginationWrapper.appendChild(createBtn(total, total, false, currentPage === total));
            }
        }

        paginationWrapper.appendChild(createBtn('›', Math.min(currentPage + 1, total), currentPage === total || isSinglePage, false, 'next'));
        paginationWrapper.appendChild(createBtn('»»', total, currentPage === total || isSinglePage, false, 'last'));
    }

    function updateVisibleRows() {
        const perPage = parseInt(choicesPerPage.getValue(true), 10);
        const totalPages = Math.max(Math.ceil(rows.length / perPage), 1);

        const clampedPage = Math.min(currentPage, totalPages);
        if (currentPage !== clampedPage) {
            currentPage = clampedPage;
            localStorage.setItem('dn_current_page', clampedPage);
        }

        allRows.forEach(row => {
            row.style.display = 'none';
        });

        const start = (currentPage - 1) * perPage;
        const end = start + perPage;

        rows.forEach((row, i) => {
            if (i >= start && i < end) {
                row.style.display = '';
            }
        });

        renderPagination(totalPages);
        updateEmptyState();
    }

    const stored = localStorage.getItem('dn_per_page');
    if (stored) {
        choicesPerPage.setChoiceByValue(stored);
    }

    updateVisibleRows();

    choicesPerPage.passedElement.element.addEventListener('change', () => {
        localStorage.setItem('dn_per_page', choicesPerPage.getValue(true));
        currentPage = 1;
        localStorage.setItem('dn_current_page', 1);
        updateVisibleRows();
    });
});
</script>

        <?php
    } else {
        if (!empty($search_query)) {
            echo do_shortcode('[breakdance_block blockId=4755]');
        } else {
            echo do_shortcode('[breakdance_block blockId=4751]');
        }
    }

    return ob_get_clean();
}
add_shortcode('death_notice_statistic', 'death_notice_statistic_shortcode');

// death notice
function death_notice_create_shortcode() {
    if (!is_user_logged_in()) return 'Please log in.';

    $user_id = get_current_user_id();
    $search_query = isset($_GET['_statistic_search']) ? sanitize_text_field($_GET['_statistic_search']) : '';

    $args = [
        'post_type'      => 'death-notices',
        'post_status'    => ['publish', 'draft'],
        'orderby'        => 'post_date',
        'order'          => 'DESC',
        'facetwp'        => true,
        'author'         => $user_id,
		'posts_per_page' => -1
    ];

    $query = new WP_Query($args);
    ob_start();

    if ($query->have_posts()) {
        ?>
		<div class="bulk-actions" style="display: none; margin-bottom: 1.875rem;">
    		<button type="button" class="bulk-delete-btn">Delete selected</button>
    		<select class="bulk-status-select">
    			<option value="" disabled selected>Set status</option>
    			<option value="__none__">No status</option>
    			<option value="time">Changed</option>
    			<option value="arrangement">Updated</option>
			</select>
		</div>
        <div class="funeral-homes-table facetwp-facet facetwp-facet-sort_table facetwp-type-sort ">
            <div class="funeral-homes-table__header facetwp-sort-radio">
    <div class="funeral-homes-table__cell">
        <label class="checkbox-custom">
            <input type="checkbox" id="bulk-select-all">
            <span class="checkbox-custom__box"></span>
        </label>
    </div>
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
        <button class="sort-button" data-sort="map" data-state="default">Map</button>
    </div>
    <div class="funeral-homes-table__cell">
        <button class="sort-button" data-sort="status" data-state="default">Status</button>
    </div>
    <div class="funeral-homes-table__cell">
        <button class="sort-button" data-sort="publish" data-state="default">Date</button>
    </div>
    <div class="funeral-homes-table__cell"></div>
</div>

            <div class="facetwp-template">
				<div class="funeral-homes-table__body">
                <?php
                $index = 0;
                while ($query->have_posts()) {
                    $query->the_post();
                    $post_id = get_the_ID();
                    $index++;

                    // ACF: image
                    $image = get_field('image', $post_id);
                    $has_image = !empty($image);
                    $img_html = $has_image
                        ? '<img src="' . esc_url($image['sizes']['thumbnail']) . '" alt="' . esc_attr(get_the_title()) . '" class="death-notice__image">'
                        : '<div class="death-notice__placeholder"></div>';

                    $county = get_field('select-county', $post_id);
$town = get_field('select-town', $post_id);

$county = ($county && $county !== 'Select County' && is_string($county)) ? esc_html(ucwords(str_replace('-', ' ', $county))) : '—';
$town = ($town && $town !== 'Select Town' && is_string($town)) ? esc_html(ucwords(str_replace('-', ' ', $town))) : '—';

                    // ACF: Map (repeater)
                    $church_county = get_field('select_church_county', $post_id);
					$map_html = $church_county ? '<span class="death-notice__map-icon"></span>' : '—';

                    // Статус
                    $post_status = get_post_status($post_id);
                    $acf_status = get_field('status', $post_id);
                    $status_class = '';

                    if ($post_status === 'draft') {
                        $status_class = 'status--draft';
                    } elseif ($acf_status === 'time') {
                        $status_class = 'status--time';
                    } elseif ($acf_status === 'arrangement') {
                        $status_class = 'status--arrangement';
                    } else {
                        $status_class = 'status--empty';
                    }

                    $formatted_date = get_the_date('d.m.Y', $post_id);
					
				$additional = get_field('additional_address', $post_id);
				$all_counties = [$county];
				$all_towns = [$town];

				if ($additional && is_array($additional)) {
					foreach ($additional as $row) {
						if (!empty($row['additional_address_county'])) {
							$all_counties[] = esc_attr(is_string($row['additional_address_county']) ? ucwords(str_replace('-', ' ', $row['additional_address_county'])) : $row['additional_address_county']);
						}
				if (!empty($row['additional_address_town'])) {
					$all_towns[] = esc_attr(is_string($row['additional_address_town']) ? ucwords(str_replace('-', ' ', $row['additional_address_town'])) : $row['additional_address_town']);
				}
				}
				}

			$data_counties = implode(',', array_unique(array_filter($all_counties)));
			$data_towns = implode(',', array_unique(array_filter($all_towns)));

                    // Check if there are additional addresses
                    $has_additional_addresses = $additional && is_array($additional) && count($additional) > 0;
                    
                    if ($has_additional_addresses) {
                        ?>
                        <div class="funeral-homes-table__row has-extra-addresses" 
                             data-status="<?php echo esc_attr($acf_status ?: 'none'); ?>"
                             data-pub="<?php echo esc_attr($post_status); ?>"
                             data-all-counties="<?php echo esc_attr($data_counties); ?>"
                             data-all-towns="<?php echo esc_attr($data_towns); ?>">
                            <div class="funeral-homes-table__row--inner main-address-row">
                                <div class="funeral-homes-table__cell">
                                    <label class="checkbox-custom">
                                        <input type="checkbox" name="bulk_select[]" value="<?php echo esc_attr($post_id); ?>">
                                        <span class="checkbox-custom__box"></span>
                                    </label>
                                </div>
                                <?php 
                                $preview_url = add_query_arg( 'table', 'true', get_permalink( $post_id ) );
                                ?>
                                <a href="<?php echo esc_url( $preview_url ); ?>" target="_blank" class="funeral-homes-table__cell death-notice__link">
                                    <div class="death-notice__name">
                                        <?php echo $img_html; ?>
                                        <span><?php the_title(); ?></span>
                                    </div>
                                </a>
                                <div class="funeral-homes-table__cell"><?php echo is_array($county) ? implode(', ', $county) : $county; ?></div>
                                <div class="funeral-homes-table__cell"><?php echo is_array($town) ? implode(', ', $town) : $town; ?></div>
                                <div class="funeral-homes-table__cell"><?php echo $map_html; ?></div>
                                <div class="funeral-homes-table__cell">
                                    <?php if ($post_status === 'draft') : ?>
                                        <span class="death-notice__status status--draft">Draft</span>
                                    <?php else : ?>
                                        <select class="death-notice__status facetwp-ignore <?php echo esc_attr($status_class); ?>" data-post-id="<?php echo esc_attr($post_id); ?>">
                                            <option value="" <?php selected($acf_status === '', true); ?>>No status</option>
                                            <option value="time" <?php selected($acf_status, 'time'); ?>>Changed</option>
                                            <option value="arrangement" <?php selected($acf_status, 'arrangement'); ?>>Updated</option>
                                        </select>
                                    <?php endif; ?>
                                </div>
                                <div class="funeral-homes-table__cell"><?php echo $formatted_date; ?></div>
                                <div class="funeral-homes-table__cell">
                                    <a href="<?php echo esc_url( add_query_arg( 'id', $post_id, site_url( '/funeral-director/death-notices/create/' ) ) ); ?>"
                                       class="favorite-edit"
                                       data-index="<?php echo esc_attr($index); ?>"
                                       data-tippy-content="Edit">
                                       Edit
                                    </a>
                                    <button type="button" class="favorite-delete" data-id="<?php echo esc_attr($post_id); ?>" data-tippy-content="Delete" data-type="link">Delete</button>
                                    <button class="funeral-homes-table__toggle-extra" data-id="extra-<?php echo $post_id; ?>" aria-label="Show additional addresses" type="button">&#9660;</button>
                                </div>
                            </div>
                            <?php
                            foreach ($additional as $i => $addr) {
                                $extra_county = !empty($addr['additional_address_county']) && is_string($addr['additional_address_county']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_county']))) : '';
                                $extra_town = !empty($addr['additional_address_town']) && is_string($addr['additional_address_town']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_town']))) : '';
                                if ($extra_county || $extra_town) {
                                    ?>
                                    <div class="funeral-homes-table__row--inner extra-address-row" style="display:none;" id="extra-<?php echo $post_id . '-' . $i; ?>">
                                        <div class="funeral-homes-table__cell"></div>
                                        <div class="funeral-homes-table__cell"></div>
                                        <div class="funeral-homes-table__cell"><?php echo $extra_county; ?></div>
                                        <div class="funeral-homes-table__cell"><?php echo $extra_town ? $extra_town : '—'; ?></div>
                                        <div class="funeral-homes-table__cell"></div>
                                        <div class="funeral-homes-table__cell"></div>
                                        <div class="funeral-homes-table__cell"></div>
                                        <div class="funeral-homes-table__cell"></div>
                                    </div>
                                    <?php
                                }
                            }
                            ?>
                        </div>
                        <?php
                    } else {
                        ?>
                        <div class="funeral-homes-table__row"
                             data-status="<?php echo esc_attr($acf_status ?: 'none'); ?>"
                             data-pub="<?php echo esc_attr($post_status); ?>"
                             data-all-counties="<?php echo esc_attr($data_counties); ?>"
                             data-all-towns="<?php echo esc_attr($data_towns); ?>">
                            <div class="funeral-homes-table__cell">
                                <label class="checkbox-custom">
                                    <input type="checkbox" name="bulk_select[]" value="<?php echo esc_attr($post_id); ?>">
                                    <span class="checkbox-custom__box"></span>
                                </label>
                            </div>
                            <?php 
                            $preview_url = add_query_arg( 'table', 'true', get_permalink( $post_id ) );
                            ?>
                            <a href="<?php echo esc_url( $preview_url ); ?>" target="_blank" class="funeral-homes-table__cell death-notice__link">
                                <div class="death-notice__name">
                                    <?php echo $img_html; ?>
                                    <span><?php the_title(); ?></span>
                                </div>
                            </a>
                            <div class="funeral-homes-table__cell"><?php echo is_array($county) ? implode(', ', $county) : $county; ?></div>
                            <div class="funeral-homes-table__cell"><?php echo is_array($town) ? implode(', ', $town) : $town; ?></div>
                            <div class="funeral-homes-table__cell"><?php echo $map_html; ?></div>
                            <div class="funeral-homes-table__cell">
                                <?php if ($post_status === 'draft') : ?>
                                    <span class="death-notice__status status--draft">Draft</span>
                                <?php else : ?>
                                    <select class="death-notice__status facetwp-ignore <?php echo esc_attr($status_class); ?>" data-post-id="<?php echo esc_attr($post_id); ?>">
                                        <option value="" <?php selected($acf_status === '', true); ?>>No status</option>
                                        <option value="time" <?php selected($acf_status, 'time'); ?>>Changed</option>
                                        <option value="arrangement" <?php selected($acf_status, 'arrangement'); ?>>Updated</option>
                                    </select>
                                <?php endif; ?>
                            </div>
                            <div class="funeral-homes-table__cell"><?php echo $formatted_date; ?></div>
                            <div class="funeral-homes-table__cell">
                                <a href="<?php echo esc_url( add_query_arg( 'id', $post_id, site_url( '/funeral-director/death-notices/create/' ) ) ); ?>"
                                   class="favorite-edit"
                                   data-index="<?php echo esc_attr($index); ?>"
                                   data-tippy-content="Edit">
                                   Edit
                                </a>
                                <button type="button" class="favorite-delete" data-id="<?php echo esc_attr($post_id); ?>" data-tippy-content="Delete" data-type="link">Delete</button>
                            </div>
                        </div>
                        <?php
                    }
                    ?>
                    <?php
                }
                wp_reset_postdata();
                ?>	
				</div>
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
    document.querySelectorAll('.funeral-homes-table__toggle-extra').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            var postId = btn.getAttribute('data-id').replace('extra-', '');
            var container = btn.closest('.has-extra-addresses');
            if (!container) return;
            var rows = container.querySelectorAll('.extra-address-row');
            var anyHidden = Array.from(rows).some(function(row) { return row.style.display === 'none'; });
            rows.forEach(function(row) {
                row.style.display = anyHidden ? '' : 'none';
            });
            btn.innerHTML = anyHidden ? '&#9650;' : '&#9660;';
            if (anyHidden) {
                btn.classList.add('is-open');
            } else {
                btn.classList.remove('is-open');
            }
        });
    });
});
</script>

        <?php
    } else {
        echo !empty($search_query)
            ? do_shortcode('[breakdance_block blockId=4755]')
            : do_shortcode('[breakdance_block blockId=4751]');
    }
	
	echo '
';

    return ob_get_clean();
}
function death_notice_create_shortcode_v2() {
    if (!is_user_logged_in()) return 'Please log in.';

    $user_id = get_current_user_id();
    $search_query = isset($_GET['_statistic_search']) ? sanitize_text_field($_GET['_statistic_search']) : '';

    $args = [
        'post_type'      => 'death-notices',
        'post_status'    => ['publish', 'draft'],
        'orderby'        => 'post_date',
        'order'          => 'DESC',
        'facetwp'        => true,
        'author'         => $user_id,
        'posts_per_page' => -1
    ];

    $query = new WP_Query($args);
    ob_start();

    if ($query->have_posts()) {
        ?>
      <div class="bulk-actions" style="display: none; margin-bottom: 1.875rem;">
        <button type="button" class="bulk-delete-btn">Delete selected</button>
        <select class="bulk-status-select">
          <option value="" disabled selected>Set status</option>
          <option value="__none__">No status</option>
          <option value="time">Changed</option>
          <option value="arrangement">Later</option>
        </select>
      </div>
      <div class="funeral-homes-table facetwp-facet facetwp-facet-sort_table facetwp-type-sort ">
        <div class="funeral-homes-table__header facetwp-sort-radio">
          <div class="funeral-homes-table__cell">
            <label class="checkbox-custom">
              <input type="checkbox" id="bulk-select-all">
              <span class="checkbox-custom__box"></span>
            </label>
          </div>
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
            <button class="sort-button" data-sort="map" data-state="default">Map</button>
          </div>
          <div class="funeral-homes-table__cell">
            <button class="sort-button" data-sort="status" data-state="default">Status</button>
          </div>
          <div class="funeral-homes-table__cell">
            <button class="sort-button" data-sort="publish" data-state="default">Date</button>
          </div>
          <div class="funeral-homes-table__cell"></div>
        </div>

        <div class="facetwp-template">
          <div class="funeral-homes-table__body">
              <?php
              $index = 0;
              while ($query->have_posts()) {
                  $query->the_post();
                  $post_id = get_the_ID();
                  $index++;

                  // ACF: image
                  $image = get_field('image', $post_id);
                  $has_image = !empty($image);
                  $img_html = $has_image
                      ? '<img src="' . esc_url($image['sizes']['thumbnail']) . '" alt="' . esc_attr(get_the_title()) . '" class="death-notice__image">'
                      : '<div class="death-notice__placeholder"></div>';

                  $county = get_field('select-county', $post_id);
                  $town = get_field('select-town', $post_id);

                  if (is_array($county)) {
                      $formatted_counties = array_map(function($item) {
                          return ucwords(str_replace('-', ' ', $item));
                      }, $county);
                      $county = esc_html(implode(', ', $formatted_counties));
                  } else {
                      $county = ($county && $county !== 'Select County' && is_string($county)) ? esc_html(ucwords(str_replace('-', ' ', $county))) : '—';
                  }
                  
                  if (is_array($town)) {
                      $formatted_towns = array_map(function($item) {
                          return ucwords(str_replace('-', ' ', $item));
                      }, $town);
                      $town = esc_html(implode(', ', $formatted_towns));
                  } else {
                      $town = ($town && $town !== 'Select Town' && is_string($town)) ? esc_html(ucwords(str_replace('-', ' ', $town))) : '—';
                  }

                  // ACF: Map (repeater)
                  $church_county = get_field('select_church_county', $post_id);
                  $map_html = $church_county ? '<span class="death-notice__map-icon"></span>' : '—';

                  // Статус
                  $post_status = get_post_status($post_id);
                  $acf_status = get_field('status', $post_id);
                  $status_class = '';

                  if ($post_status === 'draft') {
                      $status_class = 'status--draft';
                  } elseif ($acf_status === 'time') {
                      $status_class = 'status--time';
                  } elseif ($acf_status === 'arrangement') {
                      $status_class = 'status--arrangement';
                  } else {
                      $status_class = 'status--empty';
                  }

                  $formatted_date = get_the_date('d.m.Y', $post_id);

                  $additional = get_field('additional_address', $post_id);

                  if (!$additional || !is_array($additional)) {
                      $additional = [];
                  }

                  $all_counties = [$county];
                  $all_towns = [$town];

                  if ($additional && is_array($additional)) {
                      foreach ($additional as $row) {
                          if (!empty($row['additional_address_county'])) {
                              $all_counties[] = esc_attr(is_string($row['additional_address_county']) ? ucwords(str_replace('-', ' ', $row['additional_address_county'])) : $row['additional_address_county']);
                          }
                          if (!empty($row['additional_address_town'])) {
                              $all_towns[] = esc_attr(is_string($row['additional_address_town']) ? ucwords(str_replace('-', ' ', $row['additional_address_town'])) : $row['additional_address_town']);
                          }
                      }
                  }

                  $data_counties = implode(',', array_unique(array_filter($all_counties)));
                  $data_towns = implode(',', array_unique(array_filter($all_towns)));
                  $preview_url = add_query_arg( 'table', 'true', get_permalink( $post_id ) );

                  // Check if there are additional addresses
                  $has_additional_addresses = count($additional) > 0;

                  ?>
                    <div class="funeral-homes-table__row<?php echo $has_additional_addresses ? ' has-addresses' : ''; ?>"
                         data-status="<?php echo esc_attr($acf_status ?: 'none'); ?>"
                         data-pub="<?php echo esc_attr($post_status); ?>"
                         data-all-counties="<?php echo esc_attr($data_counties); ?>"
                         data-all-towns="<?php echo esc_attr($data_towns); ?>">
                      <div class="funeral-homes-table__cell">
                        <label class="checkbox-custom">
                          <input type="checkbox" name="bulk_select[]" value="<?php echo esc_attr($post_id); ?>">
                          <span class="checkbox-custom__box"></span>
                        </label>
                      </div>
                      <a href="<?php echo esc_url( $preview_url ); ?>" target="_blank" class="funeral-homes-table__cell death-notice__link">
                        <div class="death-notice__name">
                            <?php echo $img_html; ?>
                          <span><?php the_title(); ?></span>
                        </div>
                      </a>
                      <div class="funeral-homes-table__cell">
                        <div class="list-item"><?php echo is_array($county) ? implode(', ', $county) : $county; ?></div>
                          <?php foreach ($additional as $addr) {
                              $extra_county = !empty($addr['additional_address_county']) && is_string($addr['additional_address_county']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_county']))) : '';
                              ?>
                            <div class="list-item"><?php echo $extra_county; ?></div>
                          <?php } ?>
                      </div>
                      <div class="funeral-homes-table__cell">
                        <div class="list-item"><?php echo is_array($town) ? implode(', ', $town) : $town; ?></div>
                          <?php foreach ($additional as $addr) {
                              $extra_town = !empty($addr['additional_address_town']) && is_string($addr['additional_address_town']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_town']))) : null;
                              ?>
                            <div class="list-item"><?php echo $extra_town ?? '—'; ?></div>
                          <?php } ?>
                      </div>
                      <div class="funeral-homes-table__cell"><?php echo $map_html; ?></div>
                      <div class="funeral-homes-table__cell">
                          <?php if ($post_status === 'draft') : ?>
                            <span class="death-notice__status status--draft">Draft</span>
                          <?php else : ?>
                            <select class="death-notice__status facetwp-ignore <?php echo esc_attr($status_class); ?>" data-post-id="<?php echo esc_attr($post_id); ?>">
                              <option value="" <?php selected($acf_status === '', true); ?>>No status</option>
                              <option value="time" <?php selected($acf_status, 'time'); ?>>Changed</option>
                              <option value="arrangement" <?php selected($acf_status, 'arrangement'); ?>>Later</option>
                            </select>
                          <?php endif; ?>
                      </div>
                      <div class="funeral-homes-table__cell"><?php echo $formatted_date; ?></div>
                      <div class="funeral-homes-table__cell actions">
                        <a href="<?php echo esc_url( add_query_arg( 'id', $post_id, site_url( '/funeral-director/death-notices/create/' ) ) ); ?>"
                           class="favorite-edit"
                           data-index="<?php echo esc_attr($index); ?>"
                           data-tippy-content="Edit">
                          Edit
                        </a>
                        <button type="button" class="favorite-delete" data-id="<?php echo esc_attr($post_id); ?>" data-tippy-content="Delete" data-type="link">Delete</button>
                      </div>
                    </div>
                  <?php
              }
              wp_reset_postdata();
              ?>
          </div>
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
          document.querySelectorAll('.funeral-homes-table__toggle-extra').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
              e.stopPropagation();
              var postId = btn.getAttribute('data-id').replace('extra-', '');
              var container = btn.closest('.has-extra-addresses');
              if (!container) return;
              var rows = container.querySelectorAll('.extra-address-row');
              var anyHidden = Array.from(rows).some(function(row) { return row.style.display === 'none'; });
              rows.forEach(function(row) {
                row.style.display = anyHidden ? '' : 'none';
              });
              btn.innerHTML = anyHidden ? '&#9650;' : '&#9660;';
              if (anyHidden) {
                btn.classList.add('is-open');
              } else {
                btn.classList.remove('is-open');
              }
            });
          });
        });
      </script>

        <?php
    } else {
        echo !empty($search_query)
            ? do_shortcode('[breakdance_block blockId=4755]')
            : do_shortcode('[breakdance_block blockId=4751]');
    }

    echo '
';

    return ob_get_clean();
}
add_shortcode('death_notice_create', 'death_notice_create_shortcode_v2');


// change status
add_action('wp_ajax_update_death_notice_status', 'update_death_notice_status_callback');

function update_death_notice_status_callback() {
    if (!is_user_logged_in()) {
        wp_send_json_error('Not logged in');
    }

    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    $new_status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';

    if (!$post_id) {
        wp_send_json_error('Invalid post ID');
    }

    $user_id = get_current_user_id();
    if ((int) get_post_field('post_author', $post_id) !== $user_id) {
        wp_send_json_error('Permission denied');
    }

    if (get_post_status($post_id) === 'draft') {
        wp_update_post([
            'ID' => $post_id,
            'post_status' => 'publish',
        ]);
    }

    if ($new_status === '__none__') {
        delete_post_meta($post_id, 'status');
    } else {
        update_field('status', $new_status, $post_id);
    }

    if (function_exists('atrest_schedule_email_on_post_update')) {
        atrest_schedule_email_on_post_update($post_id);
    }

    wp_send_json_success('Status updated');
}


add_action('wp_ajax_bulk_update_death_notice_status', 'bulk_update_death_notice_status_callback');
function bulk_update_death_notice_status_callback() {
    if (!is_user_logged_in()) {
        wp_send_json_error('Not logged in');
    }

    $post_ids = isset($_POST['post_ids']) ? (array) $_POST['post_ids'] : [];
    $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';

    if (empty($post_ids) || $status === '') {
        wp_send_json_error('Invalid data');
    }

    $user_id = get_current_user_id();

    foreach ($post_ids as $post_id) {
        $post_id = absint($post_id);
        if (get_post_field('post_author', $post_id) == $user_id) {
            if ($status === '__none__') {
                delete_post_meta($post_id, 'status');
            } else {
                update_field('status', $status, $post_id);
            }
            
            if (function_exists('atrest_schedule_email_on_post_update')) {
                atrest_schedule_email_on_post_update($post_id);
            }
        }
    }

    wp_send_json_success('Bulk status updated');
}


// delete
add_action('wp_ajax_bulk_delete_death_notices', 'bulk_delete_death_notices_callback');

function bulk_delete_death_notices_callback() {
    if (!is_user_logged_in()) {
        wp_send_json_error('Not logged in');
    }

    $post_ids = isset($_POST['post_ids']) ? (array) $_POST['post_ids'] : [];
    if (empty($post_ids)) {
        wp_send_json_error('No posts selected');
    }

    $user_id = get_current_user_id();

    foreach ($post_ids as $post_id) {
        $post_id = absint($post_id);
        if (get_post_field('post_author', $post_id) == $user_id) {
            wp_trash_post($post_id);
        }
    }

    wp_send_json_success('Posts deleted');
}


// death notice residence location & churches
add_filter('acf/load_field/name=select-county', function($field) {
    $field['choices'] = [];

    $database_posts = get_posts([
        'post_type' => 'database',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC',
    ]);

    foreach ($database_posts as $post) {
        $field['choices'][$post->post_title] = $post->post_title;
    }

    return $field;
});
add_filter('acf/load_field/name=select_church_county', function($field) {
    $field['choices'] = [];

    $database_posts = get_posts([
        'post_type' => 'database',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC',
    ]);

    foreach ($database_posts as $post) {
        $field['choices'][$post->post_title] = $post->post_title;
    }

    return $field;
});

add_filter('acf/load_field/name=select-town', function($field) {
    $field['choices'] = ['' => 'Select Town'];
    return $field;
});

add_action('admin_enqueue_scripts', function($hook) {
    global $post_type, $post;

    if (
    ($hook === 'post-new.php' || $hook === 'post.php') &&
    in_array($post_type, ['death-notices', 'family-notices', 'funeral-homes', 'map-location'])
) {

        $post_id = $post->ID ?? null;
        
        $database_posts = get_posts([
            'post_type' => 'database',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
        ]);

        $counties = [];
        $church_data = [];

        foreach ($database_posts as $db_post) {
            $county = $db_post->post_title;

            // Towns
            $towns = get_field('towns', $db_post->ID);
            $town_list = [];

            if ($towns) {
                foreach ($towns as $town) {
                    if (!empty($town['towns-name'])) {
                        $town_list[] = $town['towns-name'];
                    }
                }
            }

            $counties[$county] = $town_list;

            // Denominations / Churches
            $denominations = get_field('denomination', $db_post->ID);
            if ($denominations) {
                foreach ($denominations as $denom) {
                    $category = $denom['denomination-name'] ?? '';
                    $churches = [];

                    if (!empty($denom['church'])) {
                        foreach ($denom['church'] as $church_entry) {
                            if (!empty($church_entry['church-name'])) {
                                $churches[] = $church_entry['church-name'];
                            }
                        }
                    }

                    if ($category && $churches) {
                        $church_data[$county][$category] = $churches;
                    }
                }
            }
        }

        // Главные значения с fallback
        $selected_county = get_field('select-county', $post->ID);
        if (empty($selected_county)) {
            $selected_county = get_field('county', $post->ID);
        }
        
        $selected_town = get_field('select-town', $post->ID);
        if (empty($selected_town)) {
            $selected_town = get_field('town', $post->ID);
        }

        // Repeater (адреса)
        $additional_addresses = get_field('additional_address', $post->ID) ?: [];
        $repeater_data = [];

        foreach ($additional_addresses as $index => $row) {
            $repeater_data[$index] = [
                'county' => $row['additional_address_county'] ?? '',
                'town' => $row['additional_address_town'] ?? '',
            ];
        }

        // Церковные данные (основные) с fallback
        $selected_church_county = get_field('select_church_county', $post->ID);
        if (empty($selected_church_county)) {
            $selected_church_county = get_field('county', $post->ID);
        }
        
        $selected_church_category = get_field('select_church_category', $post->ID);
        if (empty($selected_church_category)) {
            $selected_church_category = get_field('category', $post->ID);
        }
        
        $selected_church = get_field('select_church', $post->ID);
		
		// Additional churches
		$additional_churches = get_field('additional_churches', $post->ID) ?: [];
$repeater_churches = [];

foreach ($additional_churches as $index => $row) {
    $repeater_churches[$index] = [
        'county' => $row['additional_select_church_county'] ?? '',
        'category' => $row['additional_select_church_category'] ?? '',
        'church' => $row['additional_select_church'] ?? '',
    ];
};

        $death_notice_data = [
            'counties' => $counties,
            'selectedCounty' => $selected_county ?: '',
            'selectedTown' => $selected_town ?: '',
            'additionalAddresses' => $repeater_data,
            'churchMap' => $church_data,
            'selectedChurchCounty' => $selected_church_county ?: '',
            'selectedChurchCategory' => $selected_church_category ?: '',
            'selectedChurch' => $selected_church ?: '',
			'additionalChurches' => $repeater_churches ?: '',
			
        ];

        wp_enqueue_script(
            'death-notice-admin',
            site_url('/wp-content/js/death-notice-admin.js'),
            ['jquery'],
            null,
            true
        );

        wp_localize_script('death-notice-admin', 'deathNoticeData', $death_notice_data);
    }
});


// Добавляем поддержку для обычных пользователей
add_action('wp_enqueue_scripts', function() {
    // Skip in admin to prevent memory issues
    if (is_admin()) {
        return;
    }
    
    if (is_page()) {
        
        $database_posts = get_posts([
            'post_type' => 'database',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
        ]);

        $counties = [];
        $church_data = [];

        foreach ($database_posts as $db_post) {
            $county = $db_post->post_title;

            // Towns
            $towns = get_field('towns', $db_post->ID);
            $town_list = [];

            if ($towns) {
                foreach ($towns as $town) {
                    if (!empty($town['towns-name'])) {
                        $town_list[] = $town['towns-name'];
                    }
                }
            }

            $counties[$county] = $town_list;

            // Denominations / Churches
            $denominations = get_field('denomination', $db_post->ID);
            if ($denominations) {
                foreach ($denominations as $denom) {
                    $category = $denom['denomination-name'] ?? '';
                    $churches = [];

                    if (!empty($denom['church'])) {
                        foreach ($denom['church'] as $church_entry) {
                            if (!empty($church_entry['church-name'])) {
                                $churches[] = $church_entry['church-name'];
                            }
                        }
                    }

                    if ($category && $churches) {
                        $church_data[$county][$category] = $churches;
                    }
                }
            }
        }

        $death_notice_data = [
            'counties' => $counties,
            'selectedCounty' => '',
            'selectedTown' => '',
            'additionalAddresses' => [],
            'churchMap' => $church_data,
            'selectedChurchCounty' => '',
            'selectedChurchCategory' => '',
            'selectedChurch' => '',
            'additionalChurches' => [],
        ];

        wp_enqueue_script(
            'death-notice-admin',
            site_url('/wp-content/js/death-notice-admin.js'),
            ['jquery'],
            null,
            true
        );

        wp_localize_script('death-notice-admin', 'deathNoticeData', $death_notice_data);
    }
});


// autofill residenc location
add_action('admin_head', function () {
    global $post;
    if (!is_admin() || !$post || $post->post_type !== 'death-notices') {
        return;
    }
    ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const fieldSelectors = {
                county: '[data-name="select-county"] select',
                town: '[data-name="select-town"] select',
                address: '[data-name="address"] input',
                eircode: '[data-name="eircode"] input',
                target: '[data-name="residence_location"] input',
            };

            const countyEl = document.querySelector(fieldSelectors.county);
            const townEl = document.querySelector(fieldSelectors.town);
            const addressEl = document.querySelector(fieldSelectors.address);
            const eircodeEl = document.querySelector(fieldSelectors.eircode);
            const targetEl = document.querySelector(fieldSelectors.target);

            if (!targetEl) return;

            targetEl.readOnly = true;
            targetEl.style.background = '#f5f5f5';
            targetEl.style.cursor = 'default';
            targetEl.placeholder = 'Will be auto-filled';

            function updateResidence() {
    const county = countyEl?.value?.trim() || '';
    const town = townEl?.value?.trim() || '';
    const address = addressEl?.value?.trim() || '';
    const eircode = eircodeEl?.value?.trim() || '';
    const parts = [address, eircode, town, county].filter(Boolean);
    targetEl.value = parts.join(', ');
}

            [countyEl, addressEl, eircodeEl].forEach(el => {
                if (el) {
                    el.addEventListener('change', updateResidence);
                    el.addEventListener('input', updateResidence);
                }
            });

            if (townEl) {
                townEl.addEventListener('change', updateResidence);
            }

            const observer = new MutationObserver(() => {
                if (townEl && townEl.value) {
                    updateResidence();
                    observer.disconnect();
                }
            });

            if (townEl) {
                observer.observe(townEl, { childList: true, subtree: true });
            }

            updateResidence();
        });
    </script>
    <?php
});

// get status
// === AJAX: Get death notice fields for edit form ===
add_action('wp_ajax_get_death_notice_fields', function () {
    $post_id = absint($_POST['post_id'] ?? 0);

    if (!$post_id || get_post_type($post_id) !== 'death-notices') {
        wp_send_json_error('Invalid post ID');
    }

    $date_raw = get_field('date_of_death', $post_id);
    $date_formatted = '';
    if (!empty($date_raw)) {
        $timestamp = strtotime($date_raw);
        if ($timestamp) {
            $date_formatted = date('j F Y', $timestamp);
        }
    }

    $additional = get_field('additional_address', $post_id);
    $additional_churches = get_field('additional_churches', $post_id);

    $response = [
        'status' => get_field('status', $post_id),
        'post_status' => get_post_status($post_id),
        'name' => get_field('name', $post_id),
        'surname' => get_field('surname', $post_id),
        'nee' => get_field('nee', $post_id),
        'select-county' => get_field('select-county', $post_id),
        'select-town' => get_field('select-town', $post_id),
        'date_of_death' => $date_formatted,
        'address' => get_field('address', $post_id),
        'eircode' => get_field('eircode', $post_id),
        'gallery_code' => get_field('gallery_code', $post_id),
        'content' => get_field('content', $post_id),
        'allow_condolences' => (bool) get_field('allow_condolences', $post_id),
        'funeral_service_webcam' => get_field('funeral_service_webcam', $post_id),
        'cremation_webcam' => get_field('cremation_webcam', $post_id),
        'additional_address' => [],
        'additional_churches' => [],
    ];

    $gallery = get_field('gallery', $post_id);
    $response['gallery'] = [];

    if (!empty($gallery) && is_array($gallery)) {
        foreach ($gallery as $image_id) {
            $url = wp_get_attachment_url($image_id);
            if ($url) {
                $response['gallery'][] = [
                    'ID' => $image_id,
                    'id' => $image_id,
                    'url' => $url,
                    'name' => basename($url)
                ];
            }
        }
    }

    if (!empty($additional) && is_array($additional)) {
        foreach ($additional as $row) {
            $response['additional_address'][] = [
                'county' => $row['additional_address_county'] ?? '',
                'town'   => $row['additional_address_town'] ?? '',
            ];
        }
    }

    if (!empty($additional_churches) && is_array($additional_churches)) {
        foreach ($additional_churches as $row) {
            $response['additional_churches'][] = [
                'county'   => $row['additional_select_church_county'] ?? '',
                'category' => $row['additional_select_church_category'] ?? '',
                'church'   => $row['additional_select_church'] ?? '',
            ];
        }
    }

    // === Charities (related_donations)
    $charities = get_field('related_donations', $post_id);
    $response['related_donations'] = [];

    if (!empty($charities) && is_array($charities)) {
        foreach ($charities as $donation) {
            $logotype = get_field('logotype', $donation->ID);
            $image_url = '';

            if (is_array($logotype)) {
                $image_url = $logotype['sizes']['medium'] ?? $logotype['url'] ?? '';
            }

            $response['related_donations'][] = [
                'ID' => $donation->ID,
                'title' => get_the_title($donation),
                'location' => get_field('location', $donation->ID),
                'url' => get_field('url_for_donate', $donation->ID),
                'image' => $image_url
            ];
        }
    }

    wp_send_json_success($response);
});


// === AJAX: Get funeral home assigned to post ===
add_action('wp_ajax_get_user_funeral_homes', function () {
    if (!is_user_logged_in()) {
        wp_send_json_error('Unauthorized');
    }

    $user_id = get_current_user_id();
    $post_id = absint($_POST['post_id'] ?? 0);

    $selected_home = null;

    if ($post_id && get_post_type($post_id) === 'death-notices') {
        $selected_home = get_field('field_67d2e3a3fd85f', $post_id);
        if ($selected_home instanceof WP_Post) {
            $selected_home = $selected_home->ID;
        } elseif (!is_numeric($selected_home)) {
            $selected_home = null;
        }
    }

    $homes = get_posts([
        'post_type'   => 'funeral-homes',
        'author'      => $user_id,
        'post_status' => ['publish'],
        'numberposts' => -1
    ]);

    $results = [];
    foreach ($homes as $home) {
        $results[] = [
            'value'    => $home->ID,
            'label'    => $home->post_title,
            'selected' => ($home->ID == $selected_home)
        ];
    }

    wp_send_json_success($results);
});

// === Handle form submit (create/update death notice) ===
add_action('pre_get_posts', function ($query) {
    if (is_admin() || !$query->is_main_query()) return;

    if (is_singular('death-notices') && current_user_can('funeral_director')) {
        $query->set('post_status', ['publish', 'draft']);
    }
    
    // Allow users to view their own family-notices drafts
    if (is_singular('family-notices') && is_user_logged_in()) {
        $post = get_queried_object();
        if ($post && $post->post_author == get_current_user_id()) {
            $query->set('post_status', ['publish', 'draft', 'pending', 'payment', 'overdue']);
        }
    }
    
    // Handle ?post_type=family-notices&p=ID URLs for drafts
    if (isset($_GET['post_type']) && $_GET['post_type'] === 'family-notices' && isset($_GET['p']) && is_user_logged_in()) {
        $post_id = intval($_GET['p']);
        $post = get_post($post_id);
        if ($post && $post->post_type === 'family-notices' && $post->post_author == get_current_user_id()) {
            $query->set('post_status', ['publish', 'draft', 'pending', 'payment', 'overdue']);
        }
    }
});

add_action('admin_post_create_death_notice', 'handle_create_death_notice');
add_action('admin_post_nopriv_create_death_notice', 'handle_create_death_notice');

add_action('admin_post_toggle_death_notice_status', 'handle_toggle_death_notice_status');
add_action('admin_post_nopriv_toggle_death_notice_status', 'handle_toggle_death_notice_status');

function handle_create_death_notice() {
    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => 'Unauthorized'], 403);
    }

    if (!isset($_POST['security']) || !wp_verify_nonce($_POST['security'], 'create_death_notice_nonce')) {
        wp_send_json_error(['message' => 'Invalid nonce'], 403);
    }

    $is_ajax = defined('DOING_AJAX') && DOING_AJAX || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    $surname = sanitize_text_field($_POST['surname']);
    $nee = sanitize_text_field($_POST['nee']);
    $name = sanitize_text_field($_POST['first_name']);

    $title = $surname;
    if (!empty($nee)) $title .= " (née $nee)";
    if (!empty($name)) $title .= ", $name";

    // Preview mode always saves as draft, other modes use their respective status
    $status = $_POST['save_mode'] === 'preview' ? 'draft' : ($_POST['save_mode'] === 'publish' ? 'publish' : 'draft');
    $user_id = get_current_user_id();

    if ($post_id && get_post_type($post_id) === 'death-notices') {
        $post_id = wp_update_post([
            'ID' => $post_id,
            'post_title' => $title,
            'post_status' => $status,
            'post_author' => $user_id,
        ]);
    } else {
        $post_id = wp_insert_post([
            'post_type' => 'death-notices',
            'post_title' => $title,
            'post_status' => $status,
            'post_author' => $user_id,
        ]);
    }

    if (!$post_id || is_wp_error($post_id)) {
        $error_message = is_wp_error($post_id) ? $post_id->get_error_message() : 'Error saving post.';
        if ($is_ajax) {
            wp_send_json_error(['message' => $error_message], 500);
        } else {
            wp_die($error_message);
        }
    }

$county = sanitize_text_field($_POST['select-county'] ?? '');
$town   = sanitize_text_field($_POST['select-town'] ?? '');
$addr   = sanitize_text_field($_POST['address'] ?? '');
$eircode = sanitize_text_field($_POST['eircode'] ?? '');

$formatted_county = is_string($county) ? ucwords(str_replace('-', ' ', $county)) : $county;
$formatted_town   = is_string($town) ? ucwords(str_replace('-', ' ', $town)) : $town;

$location_parts = array_filter([$addr, $eircode, $formatted_town, $formatted_county]);
$residence_location = implode(', ', $location_parts);

$acf_fields = [
    'status'                 => sanitize_text_field($_POST['status'] ?? ''),
    'name'                   => $name,
    'surname'                => $surname,
    'nee'                    => $nee,
    'date_of_death'          => sanitize_text_field($_POST['date_of_death'] ?? ''),
    'address'                => $addr,
    'eircode'                => $eircode,
    'residence_location'     => $residence_location,
    'gallery_code'           => intval($_POST['gallery_code'] ?? 0),
    'content'                => wp_kses_post($_POST['content'] ?? ''),
    'select-county'          => $county,
    'select-town'            => $town,
    'allow_condolences'      => isset($_POST['allow_condolences']) && $_POST['allow_condolences'] === '1',
    'funeral_service_webcam' => esc_url_raw($_POST['funeral_service_webcam'] ?? ''),
    'cremation_webcam'       => esc_url_raw($_POST['cremation_webcam'] ?? ''),
    'select_church_county'   => sanitize_text_field($_POST['select_church_county'] ?? ''),
    'select_church_category' => sanitize_text_field($_POST['select_church_category'] ?? ''),
    'select_church'          => sanitize_text_field($_POST['select_church'] ?? ''),
];

    foreach ($acf_fields as $key => $value) {
        update_field($key, $value, $post_id);
    }

    // === Funeral Home
if (!empty($_POST['funeral-home'])) {
    $funeral_home_id = absint($_POST['funeral-home']);
    update_field('field_67d2e3a3fd85f', $funeral_home_id, $post_id);

    $funeral_home_post = get_post($funeral_home_id);
    if ($funeral_home_post) {
        $funeral_title = $funeral_home_post->post_title;
        update_field('field_67b4c223e2c62', $funeral_title, $post_id);
    }

    $map_fields = [
        'field_67d407fa7bb32' => 'field_67b4c258e2c64',
        'field_67d407fa7bb67' => 'field_67b4c25fe2c65',
        'field_67d407fa7bb9c' => 'field_67b4c26ce2c66',
        'field_680157591269f' => 'field_67b4c24be2c63',
        'field_67d72295cefa3' => 'field_67e3ef37972d6',
    ];

    foreach ($map_fields as $source_key => $target_key) {
        $value = get_field($source_key, $funeral_home_id);
        if (!empty($value)) {
            update_field($target_key, $value, $post_id);
        }
    }
}
	
	// === Main photo upload (Return format: Image Array)
	
	// Проверяем, изменилось ли главное фото
	$main_photo_unchanged = isset($_POST['main_photo_unchanged']) && $_POST['main_photo_unchanged'] === '1';
	
	if ($main_photo_unchanged) {
		// Игнорируем $_FILES['main_photo'] даже если он есть
	} elseif (!empty($_FILES['main_photo']['name'])) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// Skip upload if an attachment with same basename in path exists for current author
		$skip_main_upload = false;
		$uploaded_name = $_FILES['main_photo']['name'] ?? '';
		
		// Check if this is one of the library images that should be assigned directly
		$library_image_ids = [6765, 6748, 87965, 87964, 87962, 87961, 87960];
		$library_image_urls = [];
		foreach ($library_image_ids as $lib_id) {
			$url = wp_get_attachment_url($lib_id);
			if ($url) {
				$library_image_urls[$lib_id] = $url;
			}
		}
		
		// Check if uploaded file matches any library image by comparing file names
		if ($uploaded_name) {
			$uploaded_basename = pathinfo($uploaded_name, PATHINFO_FILENAME);
			foreach ($library_image_urls as $lib_id => $library_url) {
				$library_basename = pathinfo($library_url, PATHINFO_FILENAME);
				if ($uploaded_basename === $library_basename) {
					// Assign the library image directly to ACF field
					update_field('image', [
						'ID' => $lib_id,
						'url' => $library_url,
					], $post_id);
					$skip_main_upload = true;
					break;
				}
			}
		}
		
		// Original duplicate check logic
		if (!$skip_main_upload && $uploaded_name) {
			$basename = wp_basename($uploaded_name);
			$existing = get_posts([
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'author'         => get_current_user_id(),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => [[
					'key'     => '_wp_attached_file',
					'value'   => $basename,
					'compare' => 'LIKE',
				]],
			]);
			if (!empty($existing)) {
				$skip_main_upload = true;
			}
		}

		if (!$skip_main_upload) {
			$attachment_id = media_handle_upload('main_photo', $post_id);

			if (!is_wp_error($attachment_id)) {
				update_field('image', [
					'ID' => $attachment_id,
					'url' => wp_get_attachment_url($attachment_id),
				], $post_id);
			}
		}
	} elseif (!empty($_POST['main_photo_library_id'])) {
		$attachment_id = absint($_POST['main_photo_library_id']);
		if (get_post_type($attachment_id) === 'attachment') {
			update_field('image', [
				'ID' => $attachment_id,
				'url' => wp_get_attachment_url($attachment_id),
			], $post_id);
		}
	}
	
	require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

// === Gallery upload ===
$gallery_ids = [];

// Получаем существующие файлы галереи
$existing_gallery = get_field('gallery', $post_id);
$existing_attachment_ids = [];

if (is_array($existing_gallery)) {
    $existing_attachment_ids = $existing_gallery;
}

// Получаем список префилл файлов, которые остались в FilePond
$remaining_prefill_ids = [];
if (!empty($_POST['gallery_library_ids'])) {
    $remaining_prefill_ids = array_map('intval', explode(',', $_POST['gallery_library_ids']));
}

if (!empty($_FILES['gallery_photos']['name'][0])) {
    foreach ($_FILES['gallery_photos']['name'] as $i => $name) {
        if (empty($_FILES['gallery_photos']['tmp_name'][$i])) {
            continue;
        }

        // Проверяем, является ли файл дубликатом по содержимому
        $tmp_file_path = $_FILES['gallery_photos']['tmp_name'][$i];
        $file_hash = md5_file($tmp_file_path);
        $file_size = $_FILES['gallery_photos']['size'][$i];
        
        $is_duplicate = false;
        foreach ($existing_attachment_ids as $existing_id) {
            $existing_file_path = get_attached_file($existing_id);
            if ($existing_file_path && file_exists($existing_file_path)) {
                $existing_hash = md5_file($existing_file_path);
                
                if ($file_hash === $existing_hash) {
                    $is_duplicate = true;
                    break;
                }
            }
        }
        
        if ($is_duplicate) {
            continue;
        }

        $file = [
            'name'     => $_FILES['gallery_photos']['name'][$i],
            'type'     => $_FILES['gallery_photos']['type'][$i],
            'tmp_name' => $_FILES['gallery_photos']['tmp_name'][$i],
            'error'    => $_FILES['gallery_photos']['error'][$i],
            'size'     => $_FILES['gallery_photos']['size'][$i],
        ];

        $_FILES['single_gallery_photo'] = $file;

        // Проверка на дубликаты по имени, размеру и времени загрузки (за последние 5 минут)
        $basename = wp_basename($_FILES['gallery_photos']['name'][$i]);
        $should_skip_upload = false;
        
        if ($basename) {
            $time_threshold = current_time('timestamp') - (5 * MINUTE_IN_SECONDS);
            
            $existing = get_posts([
                'post_type'      => 'attachment',
                'post_status'    => 'inherit',
                'author'         => get_current_user_id(),
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'date_query'     => [
                    [
                        'after' => date('Y-m-d H:i:s', $time_threshold),
                        'inclusive' => true,
                    ],
                ],
                'meta_query'     => [
                    'relation' => 'AND',
                    [
                        'key'     => '_wp_attached_file',
                        'value'   => $basename,
                        'compare' => 'LIKE',
                    ],
                ],
            ]);
            
            if (!empty($existing)) {
                // Дополнительно проверяем размер файла
                $existing_id = $existing[0];
                $existing_file_path = get_attached_file($existing_id);
                if ($existing_file_path && file_exists($existing_file_path)) {
                    $existing_size = filesize($existing_file_path);
                    if ($existing_size === $file_size) {
                        $should_skip_upload = true;
                    }
                }
            }
        }

        if (!$should_skip_upload) {
            $attachment_id = media_handle_upload('single_gallery_photo', $post_id);

            if (!is_wp_error($attachment_id)) {
                $gallery_ids[] = $attachment_id;
            }
        }
    }
}

// Формируем финальный список ID галереи
$final_gallery_ids = [];

// Добавляем оставшиеся префилл файлы
if (!empty($remaining_prefill_ids)) {
    foreach ($remaining_prefill_ids as $prefill_id) {
        if (in_array($prefill_id, $existing_attachment_ids)) {
            $final_gallery_ids[] = $prefill_id;
        }
    }
} else {
    // Fallback: если нет списка префилл ID, но есть существующие файлы и нет новых файлов,
    // сохраняем все существующие файлы
    if (empty($gallery_ids) && !empty($existing_attachment_ids)) {
        $final_gallery_ids = $existing_attachment_ids;
    }
}

// Добавляем новые загруженные файлы
$final_gallery_ids = array_merge($final_gallery_ids, $gallery_ids);

// Обновляем поле галереи
update_field('gallery', $final_gallery_ids, $post_id);

    // === Related donations
    $charity_ids = [];
    if (!empty($_POST['selected_charities'])) {
        $raw_ids = explode(',', sanitize_text_field($_POST['selected_charities']));
        foreach ($raw_ids as $id) {
            $id = absint($id);
            if ($id > 0) $charity_ids[] = $id;
        }
    }
    update_field('related_donations', $charity_ids, $post_id);

    // === Additional address repeater
update_field('additional_address', [], $post_id);

if (isset($_POST['additional_address']) && is_array($_POST['additional_address'])) {
    foreach ($_POST['additional_address'] as $row) {
        $county = sanitize_text_field($row['county'] ?? '');
        $town   = sanitize_text_field($row['town'] ?? '');

        if (empty($county) && empty($town)) {
            continue;
        }

        add_row('additional_address', [
            'additional_address_county' => $county,
            'additional_address_town'   => $town,
        ], $post_id);
    }
}
	
	    // === Additional churches repeater
    update_field('additional_churches', [], $post_id);

    if (isset($_POST['additional_churches']) && is_array($_POST['additional_churches'])) {
        foreach ($_POST['additional_churches'] as $row) {
            $county   = sanitize_text_field($row['county'] ?? '');
            $category = sanitize_text_field($row['category'] ?? '');
            $church   = sanitize_text_field($row['church'] ?? '');

            if (empty($county) && empty($category) && empty($church)) {
                continue;
            }

            add_row('additional_churches', [
                'additional_select_church_county'   => $county,
                'additional_select_church_category' => $category,
                'additional_select_church'          => $church,
            ], $post_id);
        }
    }

    // === Output
    if ($is_ajax) {
        wp_send_json_success(['post_id' => $post_id]);
    } else {
        if ($_POST['save_mode'] === 'preview') {
    $post = get_post($post_id);

    if (empty($post->post_name)) {
        $slug = sanitize_title($post->post_title);
        wp_update_post([
            'ID' => $post_id,
            'post_name' => $slug,
        ]);
    } else {
        $slug = $post->post_name;
    }

    wp_redirect(home_url("/funeral-director/death-notices/?preview_slug={$slug}&preview=true"));
    exit;
} else {
    // Send email notifications after all ACF fields are saved
    if (function_exists('send_death_notice_email_on_creation')) {
        send_death_notice_email_on_creation($post_id);
    }
    
    wp_redirect(home_url("/funeral-director/death-notices/?{$status}=1"));
}
        exit;
    }
}

function handle_toggle_death_notice_status() {
    if (!is_user_logged_in()) {
        wp_redirect(home_url());
        exit;
    }

    if (!isset($_POST['security']) || !wp_verify_nonce($_POST['security'], 'toggle_death_notice_nonce')) {
        wp_die('Invalid request');
    }

    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    $save_mode = isset($_POST['save_mode']) ? sanitize_text_field($_POST['save_mode']) : '';

    if (!$post_id || get_post_type($post_id) !== 'death-notices') {
        wp_die('Invalid post ID');
    }

    $user_id = get_current_user_id();
    if ((int) get_post_field('post_author', $post_id) !== $user_id) {
        wp_die('Permission denied');
    }

    // Update post status based on save_mode
    $new_status = 'draft';
    if ($save_mode === 'publish') {
        $new_status = 'publish';
    }

    wp_update_post([
        'ID' => $post_id,
        'post_status' => $new_status,
    ]);

    // Redirect back to death notices list
    wp_redirect(home_url("/funeral-director/death-notices/?updated=1"));
    exit;
}


add_action('wp_enqueue_scripts', function () {
    if (!is_page([4744, 6338, 70220, 76422])) return;

    // Собираем данные из базы
    $database_posts = get_posts([
        'post_type' => 'database',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC',
    ]);

    $church_data = [];
    foreach ($database_posts as $db_post) {
        $county = $db_post->post_title;
        $denominations = get_field('denomination', $db_post->ID);
        if ($denominations) {
            foreach ($denominations as $denom) {
                $category = $denom['denomination-name'] ?? '';
                $churches = [];
                if (!empty($denom['church'])) {
                    foreach ($denom['church'] as $church_entry) {
                        if (!empty($church_entry['church-name'])) {
                            $churches[] = $church_entry['church-name'];
                        }
                    }
                }
                if ($category && $churches) {
                    $church_data[$county][$category] = $churches;
                }
            }
        }
    }
	
	$map_locations = get_posts([
    'post_type' => 'map-location',
    'posts_per_page' => -1,
    'post_status' => 'publish',
]);

foreach ($map_locations as $loc) {
    $county = get_field('county', $loc->ID);
    $category = get_field('category', $loc->ID);
    $church_name = get_the_title($loc);

    if ($county && $category && $church_name) {
        if (!isset($church_data[$county][$category])) {
            $church_data[$county][$category] = [];
        }

        if (!in_array($church_name, $church_data[$county][$category])) {
            $church_data[$county][$category][] = $church_name;
        }
    }
}

    // Получаем пост (если в режиме редактирования)
    $editing_post_id = isset($_GET['id']) ? absint($_GET['id']) : 0;

    wp_enqueue_script(
        'death-notice-admin',
        home_url('/wp-content/js/death-notice-admin.js'),
        ['jquery'],
        null,
        true
    );

    wp_localize_script('death-notice-admin', 'deathNoticeData', [
        'churchMap' => $church_data,
        'selectedChurchCounty'   => $editing_post_id ? get_field('select_church_county', $editing_post_id) : '',
        'selectedChurchCategory' => $editing_post_id ? get_field('select_church_category', $editing_post_id) : '',
        'selectedChurch'         => $editing_post_id ? get_field('select_church', $editing_post_id) : '',
    ]);
});

// add from favorites
add_action('wp_ajax_get_favorite_churches', function () {
    if (!is_user_logged_in()) {
        wp_send_json_error('Access denied');
    }

    $user_id = get_current_user_id();
    $favorites = get_user_meta($user_id, 'favorite_map_locations', true);

    if (!is_array($favorites)) $favorites = [];

    $favorite_post_ids = array_keys(array_filter($favorites, fn($f) => !empty($f['is_favorite'])));

    if (empty($favorite_post_ids)) {
        wp_send_json_success([]); // вернём пустой массив
    }

    $query = new WP_Query([
        'post_type'      => 'map-location',
        'post_status'    => 'publish',
        'post__in'       => $favorite_post_ids,
        'posts_per_page' => -1,
        'orderby'        => 'post__in',
    ]);

    $results = [];

    while ($query->have_posts()) {
        $query->the_post();
        $post_id = get_the_ID();

        $results[] = [
    'id'           => $post_id,
    'church'       => get_the_title(), // title (label)
    'church_slug'  => sanitize_title(get_the_title()), // slug (value in <select>)
    'county'       => get_field('county', $post_id),
    'map_category' => get_field('category', $post_id),
    'town'         => get_field('town', $post_id),
];
    }

    wp_reset_postdata();

    wp_send_json_success($results);
});



add_action('wp_ajax_get_favorite_links', function () {
  if (!is_user_logged_in()) wp_send_json_error('Access denied');

  $all = get_user_meta(get_current_user_id(), 'favorite_links', true);
  if (!is_array($all)) $all = [];

  $favorites = array_filter($all, function ($item) {
    return !empty($item['is_favorite']) && !empty($item['url']);
  });

  wp_send_json_success(array_values($favorites));
});

// death notice condelnces & photos
function death_notice_photos_condolences_shortcode() {
    if (!is_user_logged_in()) return 'Please log in.';

    $user_id = get_current_user_id();
    $args = [
        'post_type'      => 'death-notices',
        'post_status'    => ['publish', 'draft'],
        'orderby'        => 'post_date',
        'order'          => 'DESC',
        'author'         => $user_id,
        'posts_per_page' => -1,
    ];

    $query = new WP_Query($args);
    ob_start();

    if ($query->have_posts()) : ?>

        <div class="funeral-homes-table facetwp-facet facetwp-facet-sort_table facetwp-type-sort">
            <div class="funeral-homes-table__header facetwp-sort-radio">
    			<div class="funeral-homes-table__cell">
        			<button class="sort-button" data-sort="name" data-state="default">Name</button>
    			</div>
    			<div class="funeral-homes-table__cell">
        			<button class="sort-button" data-sort="publish" data-state="default">Date</button>
    			</div>
    			<div class="funeral-homes-table__cell">
        			<button class="sort-button" data-sort="condolences" data-state="default">Condolences On/Off</button>
    			</div>
    			<div class="funeral-homes-table__cell">Condolence list</div>
    			<div class="funeral-homes-table__cell">Photo list</div>
    			<div class="funeral-homes-table__cell"></div>
			</div>

            <div class="facetwp-template">
                <div class="funeral-homes-table__body">
                    <?php while ($query->have_posts()) :
                        $query->the_post();
                        $post_id = get_the_ID();
                        $title = get_the_title();
                        $date = get_the_date('d.m.Y');

                        $allow_condolences = !!get_field('allow_condolences', $post_id);
                        $comments_count = $allow_condolences ? get_comments(['post_id' => $post_id, 'count' => true, 'status' => 'approve']) : 0;

                        $gallery = get_field('gallery', $post_id);
                        $pending_gallery = get_field('pending_gallery', $post_id);
                        $gallery_count = (is_array($gallery) ? count($gallery) : 0) + (is_array($pending_gallery) ? count($pending_gallery) : 0);

                        $display_comments = min(99, (int) $comments_count);
                        $display_gallery = min(99, (int) $gallery_count);

                        $image = get_field('image', $post_id);
                        $has_image = !empty($image);
                        $img_html = $has_image
                            ? '<img src="' . esc_url($image['sizes']['thumbnail']) . '" alt="' . esc_attr($title) . '" class="death-notice__image">'
                            : '<div class="death-notice__placeholder"></div>';
                        ?>

                        <div class="funeral-homes-table__row" data-post-id="<?php echo esc_attr($post_id); ?>">
                            <a href="<?php echo esc_url( add_query_arg([
    'table' => 'true',
    'photo-condolences' => 'true'
], get_permalink($post_id)) ); ?>" 
target="_blank" 
class="funeral-homes-table__cell death-notice__link">
    <div class="death-notice__name">
        <?php echo $img_html; ?>
        <span><?php echo esc_html($title); ?></span>
    </div>
</a>
                            <div class="funeral-homes-table__cell"><?php echo esc_html($date); ?></div>
                            <div class="funeral-homes-table__cell">
                                <div class="toggler__wrap">
                                    <input type="checkbox" class="is--toggler" <?php checked($allow_condolences); ?>>
                                    <div class="toggler__icon"><span></span></div>
                                </div>
                            </div>
                            <div class="funeral-homes-table__cell">
                                <?php if ($comments_count > 0) : ?>
                                    <a href="/funeral-director/photo-and-condolence/condolences/?post_id=<?php echo $post_id; ?>" class="is--show-btn">+<?php echo $display_comments; ?></a>
                                <?php else : ?>
                                    <div class="is--show-btn">0</div>
                                <?php endif; ?>
                            </div>
                            <div class="funeral-homes-table__cell">
                                <?php if ($gallery_count > 0) : ?>
                                    <a href="/funeral-director/photo-and-condolence/gallery/?post_id=<?php echo $post_id; ?>" class="is--show-btn">+<?php echo $display_gallery; ?></a>
                                <?php else : ?>
                                    <div class="is--show-btn">0</div>
                                <?php endif; ?>
                            </div>
                            <div class="funeral-homes-table__cell">
                                <a href="<?php echo esc_url( add_query_arg([
    'table' => 'true',
    'photo-condolences' => 'true'
], get_permalink($post_id)) ); ?>" target="_blank" class="is--btn bordered">Go to Death Notice</a>
                            </div>
                        </div>
                    <?php endwhile; wp_reset_postdata(); ?>
                </div>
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
        document.querySelectorAll('.is--toggler').forEach(input => {
            input.addEventListener('change', function () {
                const row = this.closest('.funeral-homes-table__row');
                const postId = row.dataset.postId;
                const allow = this.checked ? 1 : 0;

                fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        action: 'toggle_condolences',
                        post_id: postId,
                        allow: allow
                    })
                }).then(() => {
                    const message = allow ? 'Condolences are on' : 'Condolences are off';
                    if (typeof showGlobalAlert === 'function') {
                        showGlobalAlert(message);
                    }

                    const commentsCell = row.querySelector('.funeral-homes-table__cell:nth-child(4)');
                    if (!allow) {
                        if (commentsCell) {
                            commentsCell.innerHTML = `<div class=\"is--show-btn\">0</div>`;
                        }
                        return;
                    }

                    fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: new URLSearchParams({
                            action: 'get_comment_count',
                            post_id: postId
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        let count = data.success ? parseInt(data.data) : 0;
                        count = Math.min(count, 99);
                        if (commentsCell) {
                            commentsCell.innerHTML = count > 0
                                ? `<a href=\"/funeral-director/photo-and-condolence/condolences/?post_id=${postId}\" class=\"is--show-btn\">+${count}</a>`
                                : `<div class=\"is--show-btn\">0</div>`;
                        }
                    });
                });
            });
        });
        </script>

    <?php else : ?>
        <div class="is--empty-state">
            <?php echo do_shortcode('[breakdance_block blockId=4755]'); ?>
        </div>
    <?php endif;

    return ob_get_clean();
}
add_shortcode('death_notice_photos_condolences', 'death_notice_photos_condolences_shortcode');

add_action('wp_ajax_toggle_condolences', function () {
    if (!current_user_can('edit_posts')) wp_send_json_error();

    $post_id = intval($_POST['post_id']);
    $allow = boolval($_POST['allow']);

    update_field('allow_condolences', $allow, $post_id);

    wp_send_json_success();
});

add_action('wp_ajax_get_comment_count', function () {
    if (!current_user_can('edit_posts')) wp_send_json_error();

    $post_id = intval($_POST['post_id']);
    $count = get_comments(['post_id' => $post_id, 'count' => true, 'status' => 'approve']);

    wp_send_json_success($count);
});


// condolences moderation
add_filter('pre_comment_approved', function ($approved, $commentdata) {
    if (!isset($commentdata['comment_post_ID'])) return $approved;

    $post_id = intval($commentdata['comment_post_ID']);
    $post_type = get_post_type($post_id);

    if ($post_type === 'death-notices') {
        return 1;
    }

    return $approved;
}, 99, 2);
function highlight_disallowed_words($text) {
    $disallowed_keys = get_option('disallowed_keys');
    if (!$disallowed_keys) return esc_html($text);

    $words = array_filter(array_map('trim', explode("\n", $disallowed_keys)));

    foreach ($words as $word) {
        if ($word === '') continue;
        $pattern = '/\b' . preg_quote($word, '/') . '\b/i';
        $replacement = '<mark style="background-color: rgba(222, 47, 33, 0.2);">$0</mark>';
        $text = preg_replace($pattern, $replacement, $text);
    }

    return wp_kses_post($text);
}
add_shortcode('death_notice_condolences', function () {
    if (!is_user_logged_in()) return 'Please log in.';

   $post_id = isset($_GET['post_id']) ? intval($_GET['post_id']) : 0;

	if (!$post_id) {
    	wp_safe_redirect('/funeral-director/photo-and-condolence/');
    	exit;
	}

    $comments = get_comments([
        'post_id' => $post_id,
        'status'  => 'approve',
        'orderby' => 'comment_date',
        'order'   => 'DESC',
    ]);

    ob_start();
    ?>

    <div class="bulk-actions" style="display: none; margin-bottom: 1.875rem;">
        <button type="button" class="bulk-delete-btn">Delete selected</button>
    </div>

    <div class="funeral-homes-table facetwp-facet facetwp-facet-sort_table facetwp-type-sort">
        <div class="funeral-homes-table__header facetwp-sort-radio">
            <div class="funeral-homes-table__cell">
                <label class="checkbox-custom">
                    <input type="checkbox" id="bulk-select-all">
                    <span class="checkbox-custom__box"></span>
                </label>
            </div>
            <div class="funeral-homes-table__cell">
                <button class="sort-button" data-sort="name" data-state="default">Name</button>
            </div>
            <div class="funeral-homes-table__cell">Comment</div>
            <div class="funeral-homes-table__cell">
                <button class="sort-button" data-sort="date" data-state="default">Date</button>
            </div>
            <div class="funeral-homes-table__cell"></div>
        </div>

        <div class="facetwp-template">
            <div class="funeral-homes-table__body">
                <?php if (!empty($comments)) :
                    foreach ($comments as $comment) : ?>
                        <div class="funeral-homes-table__row" data-author="<?php echo esc_attr(strtolower($comment->comment_author)); ?>" data-date="<?php echo esc_attr(get_comment_date('Y-m-d H:i:s', $comment)); ?>">
                            <div class="funeral-homes-table__cell">
                                <label class="checkbox-custom">
                                    <input type="checkbox" name="bulk_select[]" value="<?php echo esc_attr($comment->comment_ID); ?>">
                                    <span class="checkbox-custom__box"></span>
                                </label>
                            </div>
                            <div class="funeral-homes-table__cell"><?php echo esc_html($comment->comment_author); ?></div>
                            <div class="funeral-homes-table__cell"><?php echo highlight_disallowed_words($comment->comment_content); ?></div>
                            <div class="funeral-homes-table__cell"><?php echo get_comment_date('d.m.Y', $comment); ?></div>
                            <div class="funeral-homes-table__cell">
                                <a href="#" class="favorite-edit approve-comment" data-id="<?php echo esc_attr($comment->comment_ID); ?>" data-tippy-content="Edit">
                                    Edit
                                </a>
                                <button type="button" class="favorite-delete delete-comment" data-id="<?php echo esc_attr($comment->comment_ID); ?>" data-tippy-content="Delete" data-type="comment">
                                    Delete
                                </button>
                            </div>
                        </div>
                    <?php endforeach;
                endif; ?>
            </div>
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

    <div class="is--empty-state" style="display: none;">
        <?php echo do_shortcode('[breakdance_block blockId=4755]'); ?>
    </div>


    <?php
    return ob_get_clean();
});
add_action('wp_ajax_delete_comment', function () {
    if (!isset($_POST['comment_id'])) {
        wp_send_json_error('Access denied');
    }

    $comment_id = intval($_POST['comment_id']);
    $comment = get_comment($comment_id);
    if (!$comment) {
        wp_send_json_error('Comment not found');
    }

    $post_id = intval($comment->comment_post_ID);

    if (wp_trash_comment($comment_id)) {
        wp_send_json_success(['post_id' => $post_id]);
    } else {
        wp_send_json_error('Failed to trash');
    }
});
add_action('wp_ajax_update_comment', function () {
    $comment_id = isset($_POST['comment_id']) ? intval($_POST['comment_id']) : 0;
    $author = isset($_POST['author']) ? sanitize_text_field($_POST['author']) : '';
    $content = isset($_POST['content']) ? sanitize_textarea_field($_POST['content']) : '';

    if (!$comment_id || !$author || !$content) {
        wp_send_json_error('Missing data');
    }

    $comment = get_comment($comment_id);
    if (!$comment) {
        wp_send_json_error('Comment not found');
    }

    if ($comment->comment_author === $author && $comment->comment_content === $content) {
        wp_send_json_success(['message' => 'No changes made']);
    }

    $result = wp_update_comment([
        'comment_ID' => $comment_id,
        'comment_post_ID' => $comment->comment_post_ID,
        'comment_author' => $author,
        'comment_content' => $content,
        'comment_approved' => 1,
    ]);

    if ($result) {
        wp_send_json_success();
    } else {
        wp_send_json_error('Failed to update');
    }
});
add_action('wp_ajax_bulk_delete_comments', function () {
    if (!current_user_can('edit_posts')) {
        wp_send_json_error('Access denied');
    }

    if (empty($_POST['comment_ids']) || !is_array($_POST['comment_ids'])) {
        wp_send_json_error('No comment IDs');
    }

    $trashed = 0;
    $post_id = 0;

    foreach ($_POST['comment_ids'] as $id) {
        $comment_id = intval($id);
        $comment = get_comment($comment_id);
        if ($comment && wp_trash_comment($comment_id)) {
            $trashed++;
            $post_id = intval($comment->comment_post_ID);
        }
    }

    if ($trashed > 0) {
        wp_send_json_success([
            'deleted'  => $trashed,
            'post_id'  => $post_id
        ]);
    } else {
        wp_send_json_error('Nothing trashed');
    }
});

add_action('wp_ajax_restore_comment', function () {
    if (!current_user_can('edit_posts')) {
        wp_send_json_error('Access denied');
    }

    $comment_id = isset($_POST['comment_id']) ? intval($_POST['comment_id']) : 0;

    if (!$comment_id) {
        wp_send_json_error('Missing comment ID');
    }

    $comment = get_comment($comment_id);
    if (!$comment) {
        wp_send_json_error('Comment not found');
    }

    if (wp_untrash_comment($comment_id)) {
        wp_send_json_success(['comment_id' => $comment_id]);
    } else {
        wp_send_json_error('Failed to restore comment');
    }
});

// moderate gallery
add_shortcode('death_notice_gallery', function () {
    if (!is_user_logged_in()) return 'Please log in.';

    $post_id = isset($_GET['post_id']) ? intval($_GET['post_id']) : 0;
    
    if (!$post_id) {
    	wp_safe_redirect('/funeral-director/photo-and-condolence/');
    	exit;
	}


    $gallery = get_field('gallery', $post_id);
    $pending_gallery = get_field('pending_gallery', $post_id);
    if (empty($gallery)) $gallery = [];
    if (empty($pending_gallery)) $pending_gallery = [];
    
    // Combine both galleries
    $all_gallery = array_merge($gallery, $pending_gallery);

    ob_start();
    ?>

    <div class="bulk-actions" style="display: none; margin-bottom: 1.875rem;">
        <button type="button" class="bulk-delete-btn" data-type="gallery">Delete selected</button>
    </div>

    <div class="funeral-homes-table facetwp-facet facetwp-facet-sort_table facetwp-type-sort">

        <div class="funeral-homes-table__header facetwp-sort-radio">
            <div class="funeral-homes-table__cell">
                <label class="checkbox-custom">
                    <input type="checkbox" id="bulk-select-all">
                    <span class="checkbox-custom__box"></span>
                </label>
            </div>
            <div class="funeral-homes-table__cell">
                <button class="sort-button" data-sort="name" data-state="default">Name</button>
            </div>
            <div class="funeral-homes-table__cell">
                <button class="sort-button" data-sort="surname" data-state="default">Surname</button>
            </div>
            <div class="funeral-homes-table__cell">
                <button class="sort-button" data-sort="email" data-state="default">Email</button>
            </div>
            <div class="funeral-homes-table__cell">Photo</div>
            <div class="funeral-homes-table__cell">
                <button class="sort-button" data-sort="date" data-state="default">Date</button>
            </div>
            <div class="funeral-homes-table__cell">
                
            </div>
        </div>

        <div class="facetwp-template">
            <div class="funeral-homes-table__body">
                <?php foreach ($all_gallery as $index => $image_id): 
                    $image_url = wp_get_attachment_url($image_id);
                    $attachment_post = get_post($image_id);
                    $date = $attachment_post ? get_the_date('d.m.Y', $attachment_post) : '—';
                    $user_id = $attachment_post ? $attachment_post->post_author : 0;
                    $user = $user_id ? get_userdata($user_id) : null;
                    $first_name = $user && !empty($user->first_name) ? $user->first_name : '—';
                    $last_name = $user && !empty($user->last_name) ? $user->last_name : '—';
                    $user_email = $user && !empty($user->user_email) ? $user->user_email : '—';
                ?>
                    <div class="funeral-homes-table__row"
                         data-name="<?php echo esc_attr($first_name); ?>"
                         data-surname="<?php echo esc_attr($last_name); ?>"
                         data-email="<?php echo esc_attr($user_email); ?>"
                         data-date="<?php echo esc_attr(get_the_date('Y-m-d', $attachment_post)); ?>">
                        <div class="funeral-homes-table__cell">
                            <label class="checkbox-custom">
                                <input type="checkbox" name="bulk_select[]" value="<?php echo esc_attr($image_id); ?>">
                                <span class="checkbox-custom__box"></span>
                            </label>
                        </div>
                        <div class="funeral-homes-table__cell"><?php echo esc_html($first_name); ?></div>
                        <div class="funeral-homes-table__cell"><?php echo esc_html($last_name); ?></div>
                        <div class="funeral-homes-table__cell"><?php echo esc_html($user_email); ?></div>
                        <div class="funeral-homes-table__cell">
                            <a href="<?php echo esc_url($image_url); ?>"
   data-fancybox
   class="is--btn bordered preview-image">
   Preview
</a>
                        </div>
                        <div class="funeral-homes-table__cell"><?php echo esc_html($date); ?></div>
                        <div class="funeral-homes-table__cell">
                            <button type="button"
        class="favorite-delete delete-gallery"
        data-attachment="<?php echo esc_attr($image_id); ?>"
        data-type="gallery"
        data-tippy-content="Delete">
    Delete
</button>
</div>
                    </div>
                <?php endforeach; ?>
            </div>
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

    <div class="is--empty-state" style="display: <?php echo empty($all_gallery) ? 'block' : 'none'; ?>;">
        <?php echo do_shortcode('[breakdance_block blockId=4755]'); ?>
    </div>

	
    <?php
    return ob_get_clean();
});
add_action('wp_ajax_delete_gallery_image', 'delete_gallery_image');

add_action('wp_ajax_restore_gallery_image', function () {
    if (!is_user_logged_in()) {
        wp_send_json_error('Unauthorized');
    }

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $attachment_id = isset($_POST['attachment_id']) ? intval($_POST['attachment_id']) : 0;

    if (!$post_id || !$attachment_id) {
        wp_send_json_error('Missing data');
    }

    // Check if attachment exists
    $attachment = get_post($attachment_id);
    if (!$attachment || $attachment->post_type !== 'attachment') {
        wp_send_json_error('Attachment not found');
    }

    // Add back to gallery
    $gallery = get_field('gallery', $post_id, false);
    if (!is_array($gallery)) $gallery = [];
    
    // Check if already in gallery
    if (!in_array($attachment_id, $gallery)) {
        $gallery[] = $attachment_id;
        update_field('gallery', $gallery, $post_id);
    }

    wp_send_json_success(['attachment_id' => $attachment_id]);
});

function delete_gallery_image() {
    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => 'Unauthorized'], 403);
    }

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $attachment_id = isset($_POST['attachment_id']) ? intval($_POST['attachment_id']) : 0;
    $bulk = isset($_POST['bulk']) ? $_POST['bulk'] : null;

    if (!$post_id) {
        wp_send_json_error(['message' => 'Missing post ID'], 400);
    }

    $gallery = get_field('gallery', $post_id, false);
    $pending_gallery = get_field('pending_gallery', $post_id, false);
    if (!is_array($gallery)) $gallery = [];
    if (!is_array($pending_gallery)) $pending_gallery = [];

    $detached = [];

    if ($bulk && is_array($bulk)) {
        foreach ($bulk as $att_id) {
            $att_id = intval($att_id);
            if (in_array($att_id, $gallery)) {
                // Remove from gallery array
                $gallery = array_values(array_diff($gallery, [$att_id]));
                $detached[] = $att_id;
            }
            if (in_array($att_id, $pending_gallery)) {
                // Remove from pending gallery array
                $pending_gallery = array_values(array_diff($pending_gallery, [$att_id]));
                $detached[] = $att_id;
            }
        }
    } elseif ($attachment_id) {
        $detached_from_gallery = false;
        $detached_from_pending = false;
        
        if (in_array($attachment_id, $gallery)) {
            // Remove from gallery array
            $gallery = array_values(array_diff($gallery, [$attachment_id]));
            $detached_from_gallery = true;
        }
        if (in_array($attachment_id, $pending_gallery)) {
            // Remove from pending gallery array
            $pending_gallery = array_values(array_diff($pending_gallery, [$attachment_id]));
            $detached_from_pending = true;
        }
        
        if ($detached_from_gallery || $detached_from_pending) {
            $detached[] = $attachment_id;
        } else {
            wp_send_json_error(['message' => 'Invalid attachment ID'], 400);
        }
    } else {
        wp_send_json_error(['message' => 'Invalid attachment ID'], 400);
    }
    
    update_field('gallery', $gallery, $post_id);
    update_field('pending_gallery', $pending_gallery, $post_id);

    wp_send_json_success(['message' => 'Detached from gallery', 'detached' => $detached]);
}


// add/edit map locations
add_action('wp_ajax_get_map_location_fields', function () {
    $post_id = absint($_POST['post_id'] ?? 0);

    if (!$post_id || get_post_type($post_id) !== 'map-location') {
        wp_send_json_error('Invalid post ID');
    }

    $response = [
        'name'     => get_the_title($post_id),
        'category' => get_field('category', $post_id),
        'county'   => get_field('county', $post_id),
        'town'     => get_field('town', $post_id),
        'address'  => get_field('address', $post_id),
        'eircode'  => get_field('eircode', $post_id),
        'latitude' => get_field('latitude', $post_id),
        'longitude'=> get_field('longitude', $post_id),
    ];

    wp_send_json_success($response);
});
add_action('admin_post_create_map_location', 'handle_create_map_location');
add_action('admin_post_nopriv_create_map_location', 'handle_create_map_location');

function handle_create_map_location() {
    if (!is_user_logged_in()) {
        wp_redirect(home_url());
        exit;
    }

    if (!isset($_POST['security']) || !wp_verify_nonce($_POST['security'], 'create_death_notice_nonce')) {
        wp_die('Invalid request');
    }

    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    $name = sanitize_text_field($_POST['post_title_display']);
    $status = $_POST['save_mode'] === 'publish' ? 'publish' : 'draft';
    $user_id = get_current_user_id();

    if ($post_id && get_post_type($post_id) === 'map-location') {
        wp_update_post([
            'ID'          => $post_id,
            'post_title'  => $name,
            'post_status' => $status,
            'post_author' => $user_id,
        ]);
    } else {
        $post_id = wp_insert_post([
            'post_title'  => $name,
            'post_type'   => 'map-location',
            'post_status' => $status,
            'post_author' => $user_id,
        ]);
    }

    if (!$post_id || is_wp_error($post_id)) {
        wp_die('Error saving post.');
    }
	
	update_field('category', sanitize_text_field($_POST['category']), $post_id);
    update_field('county', sanitize_text_field($_POST['select-county']), $post_id);
    update_field('town', sanitize_text_field($_POST['select-town']), $post_id);
    update_field('address', sanitize_text_field($_POST['address']), $post_id);
    update_field('eircode', sanitize_text_field($_POST['eircode']), $post_id);
    update_field('latitude', sanitize_text_field($_POST['latitude']), $post_id);
    update_field('longitude', sanitize_text_field($_POST['longitude']), $post_id);

    wp_redirect(home_url("/funeral-director/maps/?{$status}=1"));
    exit;
}

// make post title required

// letter when changing email
add_filter('user_request_action_email_subject', function ($subject, $email_data) {
    if ($email_data['action_name'] === 'confirm_email') {
        return 'Verify your new email address';
    }
    return $subject;
}, 10, 2);

add_filter('user_request_action_email_content', function ($content, $email_data) {
    if ($email_data['action_name'] !== 'confirm_email') {
        return $content;
    }

    $user = get_userdata($email_data['user_id']);
    $first_name = get_user_meta($user->ID, 'first_name', true);
    $confirm_url = esc_url($email_data['confirm_url']);

    ob_start(); ?>
    <table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
    <tr>
        <td style="padding: 56px 20px" align="center">
            <table style="max-width: 662px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                <tr>
                    <td style="padding-bottom: 24px" align="left">
                        <?php
                        $logo = get_field('logotype', 'option');
                        $logo_url = is_array($logo) ? $logo['url'] : $logo;
                        if (!$logo_url) $logo_url = content_url('/uploads/2025/03/AtRest-logo.jpg');
                        ?>
                        <img style="display: block" src="<?php echo esc_url($logo_url); ?>" alt="Logo" width="163" height="48" />
                    </td>
                </tr>
            </table>

            <table style="max-width: 662px;background-color: #ffffff;border-radius: 8px;padding: 32px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                <tr>
                    <td style="font-family: Roboto, Arial, sans-serif;font-size: 22px;color: #858b96;font-weight: 500;padding-bottom: 32px">Verification</td>
                </tr>
                <tr>
                    <td style="font-family: Roboto, Arial, sans-serif;font-size: 32px;font-weight: 400;color: #151411;line-height: 1.3em;padding-bottom: 32px">Verify your new email address</td>
                </tr>
                <tr>
                    <td style="font-family: Roboto, Arial, sans-serif;font-size: 18px;color: #151411;line-height: 1.5em;padding-bottom: 32px">
                        We noticed that you’ve recently updated your email address.<br />
                        To complete the process, please verify your new email by clicking the button below:
                    </td>
                </tr>
                <tr>
                    <td style="padding-bottom: 32px" align="left">
                        <a style="display: inline-block;width: 285px;padding: 17px 0;background: #802F36;font-size: 16px;font-weight: 600;font-family: Roboto, Arial, sans-serif;color: white;text-decoration: none;text-align: center;border-radius: 50px" href="<?php echo $confirm_url; ?>"> VERIFY EMAIL </a>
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
                                    If you don’t see the button, please copy the link below and paste it into your browser:<br/>
                                    <a href="<?php echo $confirm_url; ?>" style="color: #802F36; word-break: break-all;"><?php echo $confirm_url; ?></a>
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
}, 10, 2);
add_action('template_redirect', function () {
    if (isset($_GET['email_confirmed']) && $_GET['email_confirmed'] === '1') {
        wp_safe_redirect(site_url('/funeral-director/email-confirmed/'));
    	exit;
	}
});
add_action('template_redirect', function () {
    if (is_page('funeral-director/death-notices') && isset($_GET['preview_slug'])) {
        $slug = sanitize_title($_GET['preview_slug']);
        if ($slug) {
            $post = get_page_by_path($slug, OBJECT, 'death-notices');
            if ($post) {
                $url = get_permalink($post->ID);
                wp_redirect($url, 302);
                exit;
            }
        }
    }
});

add_filter('acf/prepare_field', function ($field) {
  if (isset($field['_name']) && in_array($field['_name'], [
    'additional_select_church_category',
    'additional_select_church',
  ])) {
    if (!empty($field['value'])) {
      // Добавляем data-selected
      $field['wrapper']['data-selected'] = esc_attr($field['value']);
    }
  }
  return $field;
});


// death notice listing
function death_notice_listing_shortcode() {
    $search_query = isset($_GET['_statistic_search']) ? sanitize_text_field($_GET['_statistic_search']) : '';

    $args = [
        'post_type'      => 'death-notices',
        'post_status'    => ['publish'],
        'orderby'        => 'post_date',
        'order'          => 'DESC',
        'facetwp'        => true,
        'posts_per_page' => -1
    ];

    $query = new WP_Query($args);
    ob_start();

    if ($query->have_posts()) {
    ?>
    <div class="funeral-homes-table facetwp-facet facetwp-facet-sort_table facetwp-type-sort">
        <div class="funeral-homes-table__header facetwp-sort-radio">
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

            <div class="facetwp-template">
                <div class="funeral-homes-table__body">
                <?php
                while ($query->have_posts()) {
                    $query->the_post();
                    $post_id = get_the_ID();

                    $county = get_field('select-county', $post_id);
                    $town = get_field('select-town', $post_id);
                if (is_array($county)) {
                    $county = esc_html(implode(', ', array_map(function($item) { return ucwords(str_replace('-', ' ', $item)); }, $county)));
                } else {
                    $county = ($county && $county !== 'Select County' && is_string($county)) ? esc_html(ucwords(str_replace('-', ' ', $county))) : '—';
                }
                if (is_array($town)) {
                    $town = esc_html(implode(', ', array_map(function($item) { return ucwords(str_replace('-', ' ', $item)); }, $town)));
                } else {
                    $town = ($town && $town !== 'Select Town' && is_string($town)) ? esc_html(ucwords(str_replace('-', ' ', $town))) : '—';
                }
                    
                    // Get additional addresses
                    $additional_addresses = get_field('additional_address', $post_id);
                    $all_counties = [$county];
                    $all_towns = [$town];
                    
                    if ($additional_addresses && is_array($additional_addresses)) {
                        foreach ($additional_addresses as $addr) {
                            if (!empty($addr['additional_address_county'])) {
                                $all_counties[] = esc_html(is_string($addr['additional_address_county']) ? ucwords(str_replace('-', ' ', $addr['additional_address_county'])) : $addr['additional_address_county']);
                            }
                            if (!empty($addr['additional_address_town'])) {
                                $all_towns[] = esc_html(is_string($addr['additional_address_town']) ? ucwords(str_replace('-', ' ', $addr['additional_address_town'])) : $addr['additional_address_town']);
                            }
                        }
                    }
                    
                    // Remove duplicates and '—'
                    $all_counties = array_unique(array_filter($all_counties, function($v) { return $v !== '—'; }));
                    $all_towns = array_unique(array_filter($all_towns, function($v) { return $v !== '—'; }));
                    
                    $residence = get_field('residence_location', $post_id);
                    $date_grid = get_the_date('j F Y', $post_id);
                    $date_list = get_the_date('d.m.Y', $post_id);
                    ?>
                    <?php
                    $status = get_field('status', $post_id);
                    $has_icon = in_array($status, ['time', 'arrangement']);
                    $icon_html = '';

                    if ($status === 'arrangement') {
                        $tooltip = get_field('time_badge', 'option');
                        $icon_html = '<span class="death-notice__icon is--time" data-tippy-content="' . esc_attr($tooltip ?: 'Funeral arrangements later') . '"></span>';
                    } elseif ($status === 'time') {
                        $tooltip = get_field('warning_badge', 'option');
                        $icon_html = '<span class="death-notice__icon is--arrange" data-tippy-content="' . esc_attr($tooltip ?: 'Funeral arrangements have changed') . '"></span>';
                    }
                    ?>

                    <?php
                    if ($additional_addresses && is_array($additional_addresses) && count($additional_addresses) > 0) {
                        ?>
                        <div class="funeral-homes-table__row has-extra-addresses" data-all-counties="<?php echo esc_attr(implode(',', $all_counties)); ?>" data-all-towns="<?php echo esc_attr(implode(',', $all_towns)); ?>">
                            <div class="funeral-homes-table__row--inner main-address-row">
                                <a href="<?php echo esc_url(get_permalink($post_id)); ?>" class="funeral-homes-table__cell death-notice__link<?php echo $has_icon ? ' with-icon' : ''; ?>">
                                    <div class="death-notice__name">
                                        <?php
                                        $image = get_field('image', $post_id);
                                        if (!empty($image)) {
                                            echo '<img src="' . esc_url($image['sizes']['thumbnail']) . '" alt="' . esc_attr(get_the_title()) . '" class="death-notice__image">';
                                        } else {
                                            echo '<div class="death-notice__placeholder"></div>';
                                        }
                                        ?>
                                        <span><?php the_title(); ?></span>
            </div>
                                    <?php echo $icon_html; ?>
                                </a>
                                <div class="funeral-homes-table__cell"><?php echo is_array($county) ? implode(', ', $county) : $county; ?></div>
                                <div class="funeral-homes-table__cell"><?php echo is_array($town) ? implode(', ', $town) : $town; ?></div>
                                <div class="funeral-homes-table__cell is--date">
                                    <span class="date--list"><?php echo get_the_date('d.m.Y', $post_id); ?></span>
                                    <span class="date--grid"><?php echo get_the_date('j F Y', $post_id); ?></span>
                                </div>
                                <div class="funeral-homes-table__cell is--residence">
                                    <?php if ($additional_addresses && is_array($additional_addresses) && count($additional_addresses) > 0): ?>
                                        <div class="residence-dropdown">
                                            <div class="residence-dropdown__selected" tabindex="0">
                                                <?php if ($town && $town !== '—') { echo esc_html($town) . ', '; } echo esc_html($county); ?>
                                            </div>
                                            <div class="residence-dropdown__list">
                                                <?php foreach ($additional_addresses as $addr) {
                                                    $extra_county = !empty($addr['additional_address_county']) && is_string($addr['additional_address_county']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_county']))) : '';
                                                    $extra_town = !empty($addr['additional_address_town']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_town']))) : '';
                                                    if ($extra_county || $extra_town) {
                                                        echo '<div class="residence-dropdown__item">';
                                                        if ($extra_town && $extra_town !== '—') echo $extra_town . ', ';
                                                        echo $extra_county;
                                                        echo '</div>';
                                                    }
                                                } ?>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <?php if ($town && $town !== '—') { echo esc_html($town) . ', '; } echo esc_html($county); ?>
                                    <?php endif; ?>
                                </div>
                                <button class="funeral-homes-table__toggle-extra" data-id="extra-<?php echo $post_id; ?>" aria-label="Show additional addresses" type="button">&#9660;</button>
                            </div>
                            <?php
                            foreach ($additional_addresses as $i => $addr) {
                                $extra_county = !empty($addr['additional_address_county']) && is_string($addr['additional_address_county']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_county']))) : '';
                                $extra_town = !empty($addr['additional_address_town']) && is_string($addr['additional_address_town']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_town']))) : '';
                                if ($extra_county || $extra_town) {
                                    ?>
                                    <div class="funeral-homes-table__row--inner extra-address-row" style="display:none;" id="extra-<?php echo $post_id . '-' . $i; ?>">
                                        <div class="funeral-homes-table__cell"></div>
                                        <div class="funeral-homes-table__cell"><?php echo $extra_county; ?></div>
                                        <div class="funeral-homes-table__cell"><?php echo $extra_town ? $extra_town : '—'; ?></div>
                                        <div class="funeral-homes-table__cell"></div>
                                    </div>
                                    <?php
                                }
                            }
                            ?>
                        </div>
                        <?php
                    } else {
                        ?>
                        <div class="funeral-homes-table__row">
                            <a href="<?php echo esc_url(get_permalink($post_id)); ?>" class="funeral-homes-table__cell death-notice__link<?php echo $has_icon ? ' with-icon' : ''; ?>">
                                <div class="death-notice__name">
                                    <?php
                                    $image = get_field('image', $post_id);
                                    if (!empty($image)) {
                                        echo '<img src="' . esc_url($image['sizes']['thumbnail']) . '" alt="' . esc_attr(get_the_title()) . '" class="death-notice__image">';
                                    } else {
                                        echo '<div class="death-notice__placeholder"></div>';
                                    }
                                    ?>
                                    <span><?php the_title(); ?></span>
                                </div>
                                <?php echo $icon_html; ?>
                            </a>
                            <div class="funeral-homes-table__cell"><?php echo is_array($county) ? implode(', ', $county) : $county; ?></div>
                            <div class="funeral-homes-table__cell"><?php echo is_array($town) ? implode(', ', $town) : $town; ?></div>
                            <div class="funeral-homes-table__cell is--date">
                                <span class="date--list"><?php echo get_the_date('d.m.Y', $post_id); ?></span>
                                <span class="date--grid"><?php echo get_the_date('j F Y', $post_id); ?></span>
                            </div>
                            <div class="funeral-homes-table__cell is--residence">
                                <?php if ($town && $town !== '—') { echo esc_html($town) . ', '; } echo esc_html($county); ?>
                            </div>
                        </div>
                        <?php
                    }
                    ?>
                    <?php
                }
                wp_reset_postdata();
                ?>
                </div>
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
    document.querySelectorAll('.funeral-homes-table__toggle-extra').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            var postId = btn.getAttribute('data-id').replace('extra-', '');
            var container = btn.closest('.has-extra-addresses');
            if (!container) return;
            var rows = container.querySelectorAll('.extra-address-row');
            var anyHidden = Array.from(rows).some(function(row) { return row.style.display === 'none'; });
            rows.forEach(function(row) {
                row.style.display = anyHidden ? '' : 'none';
            });
            btn.innerHTML = anyHidden ? '&#9650;' : '&#9660;';
            if (anyHidden) {
                btn.classList.add('is-open');
            } else {
                btn.classList.remove('is-open');
            }
        });
    });

    // Dropdown for residence (card view)
    document.querySelectorAll('.residence-dropdown').forEach(function(drop) {
        var selected = drop.querySelector('.residence-dropdown__selected');
        var list = drop.querySelector('.residence-dropdown__list');
        if (!selected || !list) return;
        selected.addEventListener('click', function(e) {
            e.stopPropagation();
            var isOpen = list.classList.contains('residence-dropdown__list--open');
            document.querySelectorAll('.residence-dropdown__list').forEach(function(l) { l.classList.remove('residence-dropdown__list--open'); });
            document.querySelectorAll('.residence-dropdown__selected').forEach(function(s) { s.classList.remove('residence-dropdown__selected--open'); });
            if (!isOpen) {
                list.classList.add('residence-dropdown__list--open');
                selected.classList.add('residence-dropdown__selected--open');
            }
        });
    });
    document.addEventListener('click', function(e) {
        document.querySelectorAll('.residence-dropdown__list').forEach(function(list) {
            list.classList.remove('residence-dropdown__list--open');
        });
        document.querySelectorAll('.residence-dropdown__selected').forEach(function(s) { s.classList.remove('residence-dropdown__selected--open'); });
    });
});
</script>
        <?php
    } else {
        echo !empty($search_query)
            ? do_shortcode('[breakdance_block blockId=4755]')
            : do_shortcode('[breakdance_block blockId=4751]');
    }

    return ob_get_clean();
}
function death_notice_listing_shortcode_v2()
{
    $search_query = isset($_GET['_statistic_search']) ? sanitize_text_field($_GET['_statistic_search']) : '';

    $args = [
        'post_type' => 'death-notices',
        'post_status' => ['publish'],
        'orderby' => 'post_date',
        'order' => 'DESC',
        'facetwp' => true,
        'posts_per_page' => -1,
    ];

    $query = new WP_Query($args);
    ob_start();

    if ($query->have_posts()) { ?>
      <div class="funeral-homes-table facetwp-facet facetwp-facet-sort_table facetwp-type-sort">
        <div class="funeral-homes-table__header facetwp-sort-radio">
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

        <div class="facetwp-template">
          <div class="funeral-homes-table__body">
              <?php while ($query->have_posts()) {
                  $query->the_post();
                  $post_id = get_the_ID();

                $county = get_field('select-county', $post_id);
                $town = get_field('select-town', $post_id);
                
                if (is_array($county)) {
                    $county = esc_html(implode(', ', array_map(function($item) { return ucwords(str_replace('-', ' ', $item)); }, $county)));
                } else {
                    $county = ($county && $county !== 'Select County' && is_string($county)) ? esc_html(ucwords(str_replace('-', ' ', $county))) : '—';
                }
                if (is_array($town)) {
                    $town = esc_html(implode(', ', array_map(function($item) { return ucwords(str_replace('-', ' ', $item)); }, $town)));
                } else {
                    $town = ($town && $town !== 'Select Town' && is_string($town)) ? esc_html(ucwords(str_replace('-', ' ', $town))) : '—';
                }

                  // Get additional addresses
                  $additional_addresses = get_field('additional_address', $post_id);

                  if (!$additional_addresses || !is_array($additional_addresses)) {
                      $additional_addresses = [];
                  }

                  $all_counties = [$county];
                  $all_towns = [$town];

                  foreach ($additional_addresses as $row) {
                      if (!empty($row['additional_address_county'])) {
                          $all_counties[] = esc_attr(is_string($row['additional_address_county']) ? ucwords(str_replace('-', ' ', $row['additional_address_county'])) : $row['additional_address_county']);
                      }
                      if (!empty($row['additional_address_town'])) {
                          $all_towns[] = esc_attr(is_string($row['additional_address_town']) ? ucwords(str_replace('-', ' ', $row['additional_address_town'])) : $row['additional_address_town']);
                      }
                  }

                  $data_counties = implode(',', array_unique(array_filter($all_counties)));
                  $data_towns = implode(',', array_unique(array_filter($all_towns)));

                  $status = get_field('status', $post_id);
                  $has_icon = in_array($status, ['arrangement', 'time']);
                  $icon_html = '';

                  if ($status === 'arrangement') {
                      $tooltip = get_field('warning_badge', 'option');
                      $icon_html = '<span class="death-notice__icon is--time" data-tippy-content="' . esc_attr($tooltip ?: 'Time has changed') . '"></span>';
                  } elseif ($status === 'time') {
                      $tooltip = get_field('time_badge', 'option');
                      $icon_html = '<span class="death-notice__icon is--arrange" data-tippy-content="' . esc_attr($tooltip ?: 'Arrangements have changed') . '"></span>';
                  }

                  $image = get_field('image', $post_id); ?>
                <div
                    class="funeral-homes-table__row <?php if (count($additional_addresses) > 0) { echo 'has-addresses';} ?>"
                    data-all_counties="<?php echo esc_attr($data_counties); ?>"
                    data-all_towns="<?php echo esc_attr($data_towns); ?>"
                >
                  <a href="<?php echo esc_url(get_permalink($post_id)); ?>"
                     class="funeral-homes-table__cell death-notice__link<?php echo $has_icon ? ' with-icon' : ''; ?>">
                    <div class="death-notice__name">
                        <?php
                        if (!empty($image)) {
                            echo '<img src="' . esc_url($image['sizes']['thumbnail']) . '" alt="' . esc_attr(get_the_title()) . '" class="death-notice__image">';
                        } else {
                            echo '<div class="death-notice__placeholder"></div>';
                        }
                        ?>
                      <span><?php the_title(); ?></span>
                    </div>
                      <?php echo $icon_html; ?>
                  </a>
                  <div class="funeral-homes-table__cell">
                    <div class="list-item"><?php echo $county; ?></div>
                      <?php foreach ($additional_addresses as $addr) {
                          $extra_county = !empty($addr['additional_address_county']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_county']))) : '';
                          ?>
                        <div class="list-item"><?php echo $extra_county; ?></div>
                      <?php } ?>
                  </div>
                  <div class="funeral-homes-table__cell">
                    <div class="list-item"><?php echo $town; ?></div>
                      <?php foreach ($additional_addresses as $addr) {
                          $extra_town = !empty($addr['additional_address_town']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_town']))) : null;
                          ?>
                        <div class="list-item"><?php echo $extra_town ?? '—'; ?></div>
                      <?php } ?>
                  </div>
                  <div class="funeral-homes-table__cell is--date">
                    <span class="date--list"><?php echo get_the_date('d.m.Y', $post_id); ?></span>
                    <span class="date--grid"><?php echo get_the_date('j F Y', $post_id); ?></span>
                  </div>
                  <div class="funeral-homes-table__cell is--residence">
                    <ul>
                      <li>
                          <?php if ($town && $town !== '—') {
                              echo esc_html($town) . ', ';
                          }
                          echo esc_html($county); ?>
                      </li>
                        <?php foreach ($additional_addresses as $addr) {
                                                    $extra_county = !empty($addr['additional_address_county']) && is_string($addr['additional_address_county']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_county']))) : '';
                                                    $extra_town = !empty($addr['additional_address_town']) && is_string($addr['additional_address_town']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_town']))) : '';
                            if ($extra_county || $extra_town) {
                                echo '<li>';
                                if ($extra_town && $extra_town !== '—') echo $extra_town . ', ';
                                echo $extra_county;
                                echo '</li>';
                            }
                        } ?>
                    </ul>
                  </div>
                </div>
                  <?php
              }
              wp_reset_postdata();
              ?>
          </div>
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
        document.addEventListener('DOMContentLoaded', function () {
          document.querySelectorAll('.funeral-homes-table__toggle-extra').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
              e.stopPropagation();
              var postId = btn.getAttribute('data-id').replace('extra-', '');
              var container = btn.closest('.has-extra-addresses');
              if (!container) return;
              var rows = container.querySelectorAll('.extra-address-row');
              var anyHidden = Array.from(rows).some(function (row) {
                return row.style.display === 'none';
              });
              rows.forEach(function (row) {
                row.style.display = anyHidden ? '' : 'none';
              });
              btn.innerHTML = anyHidden ? '&#9650;' : '&#9660;';
              if (anyHidden) {
                btn.classList.add('is-open');
              } else {
                btn.classList.remove('is-open');
              }
            });
          });

          // Dropdown for residence (card view)
          document.querySelectorAll('.residence-dropdown').forEach(function (drop) {
            var selected = drop.querySelector('.residence-dropdown__selected');
            var list = drop.querySelector('.residence-dropdown__list');
            if (!selected || !list) return;
            selected.addEventListener('click', function (e) {
              e.stopPropagation();
              var isOpen = list.classList.contains('residence-dropdown__list--open');
              document.querySelectorAll('.residence-dropdown__list').forEach(function (l) {
                l.classList.remove('residence-dropdown__list--open');
              });
              document.querySelectorAll('.residence-dropdown__selected').forEach(function (s) {
                s.classList.remove('residence-dropdown__selected--open');
              });
              if (!isOpen) {
                list.classList.add('residence-dropdown__list--open');
                selected.classList.add('residence-dropdown__selected--open');
              }
            });
          });
          document.addEventListener('click', function (e) {
            document.querySelectorAll('.residence-dropdown__list').forEach(function (list) {
              list.classList.remove('residence-dropdown__list--open');
            });
            document.querySelectorAll('.residence-dropdown__selected').forEach(function (s) {
              s.classList.remove('residence-dropdown__selected--open');
            });
          });
        });
      </script>
        <?php
    } else {
        echo !empty($search_query)
            ? do_shortcode('[breakdance_block blockId=4755]')
            : do_shortcode('[breakdance_block blockId=4751]');
    }

    return ob_get_clean();
}
add_shortcode('death_notice_listing', 'death_notice_listing_shortcode_v2');

// Ensure the family_notice_listing shortcode points to the v2 renderer
add_action('init', function () {
    if (shortcode_exists('family_notice_listing')) {
        remove_shortcode('family_notice_listing');
    }
    add_shortcode('family_notice_listing', 'family_notice_listing_shortcode_v2');
}, 1000);

function family_notice_listing_shortcode_v2() {
    $search_query = isset($_GET['_statistic_search']) ? sanitize_text_field($_GET['_statistic_search']) : '';

    $args = [
        'post_type'      => 'family-notices',
        'post_status'    => ['publish'],
        'orderby'        => 'post_date',
        'order'          => 'DESC',
        'facetwp'        => true,
        'posts_per_page' => -1
    ];

    $query = new WP_Query($args);
    ob_start();

    if ($query->have_posts()) {
        ?>
      <div class="funeral-homes-table facetwp-facet facetwp-facet-sort_table facetwp-type-sort family-notices-table">
        <div class="funeral-homes-table__header facetwp-sort-radio">
          <div class="funeral-homes-table__cell" style="display: none; width: 0;"></div>
          <div class="funeral-homes-table__cell column-name">
            <button class="sort-button" data-sort="name" data-state="default">Name</button>
          </div>
          <div class="funeral-homes-table__cell column-county">
            <button class="sort-button" data-sort="county" data-state="default">County</button>
          </div>
          <div class="funeral-homes-table__cell column-town">
            <button class="sort-button" data-sort="town" data-state="default">Town</button>
          </div>
          <div class="funeral-homes-table__cell column-type">
            <button class="sort-button" data-sort="type" data-state="default">Type</button>
          </div>
          <div class="funeral-homes-table__cell column-date">
            <button class="sort-button" data-sort="publish" data-state="default">Published</button>
          </div>
        </div>

        <div class="facetwp-template">
          <div class="funeral-homes-table__body">
              <?php while ($query->have_posts()) {
                  $query->the_post();
                  $post_id = get_the_ID();

                  $county = get_field('select-county', $post_id);
                  $town = get_field('select-town', $post_id);
                  
                  if (is_array($county)) {
                      $county = esc_html(implode(', ', array_map(function($item) { return ucwords(str_replace('-', ' ', $item)); }, $county)));
                  } else {
                      $county = ($county && $county !== 'Select County' && is_string($county)) ? esc_html(ucwords(str_replace('-', ' ', $county))) : '—';
                  }
                  if (is_array($town)) {
                      $town = esc_html(implode(', ', array_map(function($item) { return ucwords(str_replace('-', ' ', $item)); }, $town)));
                  } else {
                      $town = ($town && $town !== 'Select Town' && is_string($town)) ? esc_html(ucwords(str_replace('-', ' ', $town))) : '—';
                  }

                  // Get additional addresses
                  $additional_addresses = get_field('additional_address', $post_id);

                  if (!$additional_addresses || !is_array($additional_addresses)) {
                      $additional_addresses = [];
                  }

                  $all_counties = [$county];
                  $all_towns = [$town];

                  foreach ($additional_addresses as $row) {
                      if (!empty($row['additional_address_county'])) {
                          $all_counties[] = esc_attr(is_string($row['additional_address_county']) ? ucwords(str_replace('-', ' ', $row['additional_address_county'])) : $row['additional_address_county']);
                      }
                      if (!empty($row['additional_address_town'])) {
                          $all_towns[] = esc_attr(is_string($row['additional_address_town']) ? ucwords(str_replace('-', ' ', $row['additional_address_town'])) : $row['additional_address_town']);
                      }
                  }

                  $data_counties = implode(',', array_unique(array_filter($all_counties)));
                  $data_towns = implode(',', array_unique(array_filter($all_towns)));

                  $status = get_field('status', $post_id);
                  $has_icon = in_array($status, ['time', 'arrangement']);
                  $icon_html = '';

                  if ($status === 'time') {
                      $tooltip = get_field('time_badge', 'option');
                      $icon_html = '<span class="death-notice__icon is--time" data-tippy-content="' . esc_attr($tooltip ?: 'Time has changed') . '"></span>';
                  } elseif ($status === 'arrangement') {
                      $tooltip = get_field('warning_badge', 'option');
                      $icon_html = '<span class="death-notice__icon is--arrange" data-tippy-content="' . esc_attr($tooltip ?: 'Arrangements have changed') . '"></span>';
                  }

                  $image = get_field('image', $post_id);
                  $postStatus = "Published";
                  $notice_type = get_field('notice_type', $post_id);
                  $type_display = $notice_type ? esc_html($notice_type) : '—';

                  $data_type = '';
                  if ($notice_type) {
                      // Map display names to filter values
                      $type_mapping = [
                          "Memorial Mass" => 'memorial-mass',
                          "Memorial Service" => 'memorial-service',
                          "Birthday Memorial" => 'birthday-memorial',
                          "Anniversary" => 'anniversary',
                          "Acknowledgement" => 'acknowledgement',
                          "Month’s Mind" => 'months-mind'
                      ];
                      $data_type = $type_mapping[$notice_type] ?? strtolower(str_replace([' ', '\''], ['-', ''], $notice_type));
                  }
                  $data_date = get_the_date('d.m.Y', $post_id);
                  $title = get_the_title();
                  ?>
                <div
                    class="funeral-homes-table__row <?php if (count($additional_addresses) > 0) { echo 'has-addresses';} ?>"
                    data-name="<?php echo esc_attr($title); ?>"
                    data-county="<?php echo esc_attr($county); ?>"
                    data-town="<?php echo esc_attr($town); ?>"
                    data-type="<?php echo esc_attr($data_type); ?>"
                    data-date="<?php echo esc_attr($data_date); ?>"
                    data-all_counties="<?php echo esc_attr($data_counties); ?>"
                    data-all_towns="<?php echo esc_attr($data_towns); ?>"
                >
                  <a href="<?php echo esc_url(get_permalink($post_id)); ?>"
                     class="funeral-homes-table__cell column-name death-notice__link<?php echo $has_icon ? ' with-icon' : ''; ?>">
                    <div class="death-notice__name">
                        <?php
                        if (!empty($image)) {
                            echo '<img src="' . esc_url($image['sizes']['thumbnail']) . '" alt="' . esc_attr(get_the_title()) . '" class="death-notice__image">';
                        } else {
                            echo '<div class="death-notice__placeholder"></div>';
                        }
                        ?>
                      <span class="status"><?php echo $postStatus; ?></span>
                      <span><?php echo $title; ?></span>
                    </div>
                      <?php echo $icon_html; ?>
                  </a>
                  <div class="funeral-homes-table__cell column-county">
                    <div class="list-item"><?php echo is_array($county) ? implode(', ', $county) : $county; ?></div>
                      <?php foreach ($additional_addresses as $addr) {
                          $extra_county = !empty($addr['additional_address_county']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_county']))) : '';
                          ?>
                        <div class="list-item"><?php echo $extra_county; ?></div>
                      <?php } ?>
                  </div>
                  <div class="funeral-homes-table__cell column-town">
                    <div class="list-item"><?php echo is_array($town) ? implode(', ', $town) : $town; ?></div>
                      <?php foreach ($additional_addresses as $addr) {
                          $extra_town = !empty($addr['additional_address_town']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_town']))) : null;
                          ?>
                        <div class="list-item"><?php echo $extra_town ?? '—'; ?></div>
                      <?php } ?>
                  </div>
                  <div class="funeral-homes-table__cell column-type">
                    <span><?php echo $type_display; ?></span>
                  </div>
                  <div class="funeral-homes-table__cell column-date is--date">
                    <span class="date--list"><?php echo $data_date; ?></span>
                    <span class="date--grid"><?php echo get_the_date('j F Y', $post_id); ?></span>
                  </div>
                  <div class="funeral-homes-table__cell column-residence is--residence">
                    <ul>
                      <li>
                          <?php if ($town && $town !== '—') {
                              echo esc_html($town) . ', ';
                          }
                          echo esc_html($county); ?>
                      </li>
                        <?php foreach ($additional_addresses as $addr) {
                                                    $extra_county = !empty($addr['additional_address_county']) && is_string($addr['additional_address_county']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_county']))) : '';
                                                    $extra_town = !empty($addr['additional_address_town']) && is_string($addr['additional_address_town']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_town']))) : '';
                            if ($extra_county || $extra_town) {
                                echo '<li>';
                                if ($extra_town && $extra_town !== '—') echo $extra_town . ', ';
                                echo $extra_county;
                                echo '</li>';
                            }
                        } ?>
                    </ul>
                  </div>
                </div>
                  <?php
              }
              wp_reset_postdata();
              ?>
          </div>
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
          document.querySelectorAll('.funeral-homes-table__toggle-extra').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
              e.stopPropagation();
              var postId = btn.getAttribute('data-id').replace('extra-', '');
              var container = btn.closest('.has-extra-addresses');
              if (!container) return;
              var rows = container.querySelectorAll('.extra-address-row');
              var anyHidden = Array.from(rows).some(function(row) { return row.style.display === 'none'; });
              rows.forEach(function(row) {
                row.style.display = anyHidden ? '' : 'none';
              });
              btn.innerHTML = anyHidden ? '&#9650;' : '&#9660;';
              if (anyHidden) {
                btn.classList.add('is-open');
              } else {
                btn.classList.remove('is-open');
              }
            });
          });

          // Dropdown for residence (card view)
          document.querySelectorAll('.residence-dropdown').forEach(function(drop) {
            var selected = drop.querySelector('.residence-dropdown__selected');
            var list = drop.querySelector('.residence-dropdown__list');
            if (!selected || !list) return;
            selected.addEventListener('click', function(e) {
              e.stopPropagation();
              var isOpen = list.classList.contains('residence-dropdown__list--open');
              document.querySelectorAll('.residence-dropdown__list').forEach(function(l) { l.classList.remove('residence-dropdown__list--open'); });
              document.querySelectorAll('.residence-dropdown__selected').forEach(function(s) { s.classList.remove('residence-dropdown__selected--open'); });
              if (!isOpen) {
                list.classList.add('residence-dropdown__list--open');
                selected.classList.add('residence-dropdown__selected--open');
              }
            });
          });
          document.addEventListener('click', function(e) {
            document.querySelectorAll('.residence-dropdown__list').forEach(function(list) {
              list.classList.remove('residence-dropdown__list--open');
            });
            document.querySelectorAll('.residence-dropdown__selected').forEach(function(s) { s.classList.remove('residence-dropdown__selected--open'); });
          });
        });
      </script>
    <?php
    } else {
        echo !empty($search_query)
            ? do_shortcode('[breakdance_block blockId=4755]')
            : do_shortcode('[breakdance_block blockId=4751]');
    }

    return ob_get_clean();
}
add_shortcode('family_notice_listing', 'family_notice_listing_shortcode_v2');


// columns wp-admin
// yoast seo columns
function remove_yoast_columns_from_admin($columns) {
    unset($columns['wpseo-score']);
    unset($columns['wpseo-score-readability']);
    unset($columns['wpseo-title']);
    unset($columns['wpseo-metadesc']);
    unset($columns['wpseo-focuskw']);
    unset($columns['wpseo-links']);
    unset($columns['wpseo-linked']);
    return $columns;
}
function disable_yoast_columns_globally() {
    $post_types = get_post_types(['public' => true], 'names');
    foreach ($post_types as $post_type) {
        add_filter("manage_edit-{$post_type}_columns", 'remove_yoast_columns_from_admin', 20);
    }
}
add_action('admin_init', 'disable_yoast_columns_globally');
function remove_yoast_seo_filters() {
    global $wpseo_meta_columns;
    if (!is_object($wpseo_meta_columns)) {
        return;
    }

    remove_action('restrict_manage_posts', [$wpseo_meta_columns, 'posts_filter_dropdown']);
}
add_action('admin_init', 'remove_yoast_seo_filters', 20);
// county/town/maps column
add_filter( 'manage_death-notices_posts_columns', 'custom_notice_columns_order', 20 );
add_filter( 'manage_family-notices_posts_columns', 'custom_notice_columns_order', 20 );

function custom_notice_columns_order( $columns ) {
    $new_columns = [];

    foreach ( $columns as $key => $value ) {
        $new_columns[ $key ] = $value;

        if ( $key === 'title' ) {
            $new_columns['death_notice_county'] = 'County';
            $new_columns['death_notice_town'] = 'Town';
            $new_columns['has_map'] = 'Maps';
        }
    }

    return $new_columns;
}

add_action( 'manage_death-notices_posts_custom_column', 'fill_notice_taxonomy_columns', 10, 2 );
add_action( 'manage_family-notices_posts_custom_column', 'fill_notice_taxonomy_columns', 10, 2 );
function fill_notice_taxonomy_columns( $column, $post_id ) {
    if ( $column === 'death_notice_county' ) {
        $value = get_field('select-county', $post_id);
        if (is_array($value)) {
            $formatted_values = array_map(function($item) {
                return ucwords(str_replace('-', ' ', $item));
            }, $value);
            echo implode(', ', $formatted_values);
        } else {
            echo ($value && is_string($value)) ? ucwords(str_replace('-', ' ', $value)) : '—';
        }
    }

    if ( $column === 'death_notice_town' ) {
        $value = get_field('select-town', $post_id);
        if (is_array($value)) {
            $formatted_values = array_map(function($item) {
                return ucwords(str_replace('-', ' ', $item));
            }, $value);
            echo implode(', ', $formatted_values);
        } else {
            echo ($value && is_string($value)) ? ucwords(str_replace('-', ' ', $value)) : '—';
        }
    }

    if ( $column === 'has_map' ) {
        $value = get_field('select_church_county', $post_id);
        echo $value ? '✅' : '—';
    }
}
add_action( 'restrict_manage_posts', 'add_taxonomy_and_author_filters_to_admin' );
function add_taxonomy_and_author_filters_to_admin() {
    global $typenow;

    $post_types = [ 'death-notices', 'family-notices' ];

    if ( in_array( $typenow, $post_types ) ) {
        $taxonomies = [
            'death-notice-county' => 'County',
            'death-notice-town'   => 'Town',
        ];

        foreach ( $taxonomies as $tax => $label ) {
            $selected = isset($_GET[$tax]) ? esc_attr($_GET[$tax]) : '';
            $terms = get_terms([
                'taxonomy' => $tax,
                'hide_empty' => true,
            ]);

            if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                echo '<select name="' . esc_attr($tax) . '"><option value="">All ' . esc_html($label) . '</option>';
                foreach ( $terms as $term ) {
                    echo '<option value="' . esc_attr( $term->slug ) . '" ' . selected( $selected, $term->slug, false ) . '>' . esc_html( $term->name ) . '</option>';
                }
                echo '</select>';
            }
        }

        if ( current_user_can('administrator') ) {
            $authors = get_users([ 'capability' => 'edit_posts' ]);
            $current_author = isset($_GET['author']) ? $_GET['author'] : '';
            echo '<select name="author"><option value="">All Authors</option>';
            foreach ( $authors as $author ) {
                echo '<option value="' . esc_attr( $author->ID ) . '" ' . selected( $current_author, $author->ID, false ) . '>' . esc_html( $author->display_name ) . '</option>';
            }
            echo '</select>';
        }
    }
}
add_filter( 'manage_edit-death-notices_sortable_columns', 'make_notice_columns_sortable' );
add_filter( 'manage_edit-family-notices_sortable_columns', 'make_notice_columns_sortable' );
function make_notice_columns_sortable( $columns ) {
    $columns['death_notice_county'] = 'death_notice_county';
    $columns['death_notice_town'] = 'death_notice_town';
    $columns['has_map'] = 'has_map';
    $columns['author'] = 'author';
    return $columns;
}
add_action( 'pre_get_posts', 'sort_notice_columns_by_custom_fields' );
function sort_notice_columns_by_custom_fields( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() ) return;

    $orderby = $query->get( 'orderby' );

    if ( $orderby === 'death_notice_county' || $orderby === 'death_notice_town' ) {
        $query->set( 'orderby', 'title' );
    }

    if ( $orderby === 'has_map' ) {
        $query->set( 'meta_key', 'locations' );
        $query->set( 'orderby', 'meta_value' );
    }

    if ( $orderby === 'author' ) {
        $query->set( 'orderby', 'author' );
    }
}



// login after funeral director
add_filter('login_redirect', 'redirect_funeral_director_after_login', 10, 3);
function redirect_funeral_director_after_login($redirect_to, $request, $user) {
    if (isset($user->roles) && is_array($user->roles)) {
        if (in_array('funeral_director', $user->roles)) {
            return home_url('/funeral-director/');
        }
    }
    return $redirect_to;
}
add_filter('wp_mail_content_type', function() {
    return 'text/html';
});

add_filter('retrieve_password_message', 'custom_password_reset_email', 10, 4);

function custom_password_reset_email($message, $key, $user_login, $user_data) {
    $reset_url = home_url("/password-reset/?funeral_director_reset=1&key=$key&login=" . rawurlencode($user_login));

    ob_start(); ?>
    <table role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
        <tr>
            <td style="padding: 56px 20px" align="center">
                <table style="max-width: 662px" role="presentation" border="0" width="100%" cellspacing="0" cellpadding="0">
                    <tr>
                        <td style="padding-bottom: 24px" align="left">
                            <?php
                        $logo = get_field('logotype', 'option');
                        $logo_url = is_array($logo) ? $logo['url'] : $logo;
                        if (!$logo_url) $logo_url = content_url('/uploads/2025/03/AtRest-logo.jpg');
                        ?>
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
                            If you didn’t request it, simply ignore this email.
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
                                        If you don’t see the button, copy and paste this link into your browser:<br/>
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

add_filter('wp_mail_content_type', function() {
    return 'text/html';
});
add_filter('send_email_change_email', '__return_false'); // Отключаем дефолтное письмо

add_action('profile_update', 'send_custom_email_change_notification', 10, 2);

function send_custom_email_change_notification($user_id, $old_user_data) {
    $user = get_userdata($user_id);

    // Проверяем, был ли изменён email
    if ($user->user_email !== $old_user_data->user_email) {
        $new_email = $user->user_email;

        $confirm_key = md5($user->user_login . time()); // Генерируем ключ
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
                        <?php
                        $logo = get_field('logotype', 'option');
                        $logo_url = is_array($logo) ? $logo['url'] : $logo;
                        if (!$logo_url) $logo_url = content_url('/uploads/2025/03/AtRest-logo.jpg');
                        ?>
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
                        If you didn’t request this, you can safely ignore this email.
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

add_filter('wp_authenticate_user', 'restrict_funeral_director_login', 10, 2);
function restrict_funeral_director_login($user, $password) {
    // Проверим, задан ли параметр ?role=funeral_director
    $is_funeral_director_form = isset($_GET['role']) && $_GET['role'] === 'funeral_director';

    // Если предыдущие фильтры вернули ошибку или это не объект пользователя — просто возвращаем как есть
    if (is_wp_error($user) || !$user instanceof WP_User) {
        return $user;
    }

    // Получаем роли пользователя
    $roles = (array) $user->roles;

    // Если пользователь НЕ funeral_director, но пытается войти через форму директора
    if (!in_array('funeral_director', $roles, true) && $is_funeral_director_form) {
        return new WP_Error(
            'restricted_login',
            __('This login form is only for Funeral Directors. Please use the regular login form.', 'your-text-domain')
        );
    }

    // Если пользователь — funeral_director, но пытается войти через обычную форму
    if (in_array('funeral_director', $roles, true) && !$is_funeral_director_form) {
        return new WP_Error(
            'restricted_login',
            __('Funeral Directors must log in using the special login link.', 'your-text-domain')
        );
    }

    return $user;
}

// Хук для редиректа funeral directors после сброса пароля
add_action('password_reset', 'redirect_funeral_director_after_reset', 10, 2);
function redirect_funeral_director_after_reset($user, $new_password) {
    // Проверяем, является ли пользователь funeral_director
    $roles = (array) $user->roles;
    
    if (in_array('funeral_director', $roles)) {
        // Редиректим на форму директора на текущем домене
        wp_redirect(home_url('/log-in/?role=funeral_director'));
        exit;
    }
}

add_shortcode('login_heading_by_role', function () {
    if (isset($_GET['role']) && $_GET['role'] === 'funeral_director') {
        return '<h1 class="bde-heading-33-116 bde-heading">Funeral director log in</h1><style>.bde-div-33-123,.um-social-login-btns{display:none !important;}</style>';
    } else {
        return '<h1 class="bde-heading-33-116 bde-heading">Log in</h1>';
    }
});





// author select for map/locations in backend
add_action('restrict_manage_posts', function () {
    global $typenow, $wp_query;

    if ($typenow !== 'map-location') return;

    wp_dropdown_users([
        'show_option_all' => 'All authors',
        'name' => 'author',
        'capability' => 'edit_posts',
        'selected' => isset($_GET['author']) ? (int) $_GET['author'] : 0
    ]);
});
// auto create select for map/locations in backend
add_action('restrict_manage_posts', function () {
    global $typenow;

    if ($typenow !== 'map-location') return;

    $selected = $_GET['auto_created_filter'] ?? '';
    ?>
    <select name="auto_created_filter">
        <option value="">All types</option>
        <option value="1" <?php selected($selected, '1'); ?>>Auto-created</option>
        <option value="0" <?php selected($selected, '0'); ?>>Manually created</option>
    </select>
    <?php
});

// Apply filtering logic based on _auto_created meta field
add_action('pre_get_posts', function ($query) {
    if (!is_admin() || !$query->is_main_query()) return;

    global $pagenow;
    if ($pagenow === 'edit.php' && ($_GET['post_type'] ?? '') === 'map-location') {
        if (isset($_GET['auto_created_filter'])) {
            $filter = $_GET['auto_created_filter'];

            if ($filter === '1') {
                // Only auto-created posts
                $query->set('meta_key', '_auto_created');
                $query->set('meta_value', '1');
            } elseif ($filter === '0') {
                // Only manually created posts
                $meta_query = [
                    'relation' => 'OR',
                    [
                        'key'     => '_auto_created',
                        'compare' => 'NOT EXISTS',
                    ],
                    [
                        'key'     => '_auto_created',
                        'value'   => '1',
                        'compare' => '!=',
                    ],
                ];
                $query->set('meta_query', $meta_query);
            }
        }
    }
});

// get my locations for death notice
add_action('wp_ajax_get_my_map_locations', function () {
    if (!is_user_logged_in()) {
        wp_send_json_error('Not logged in');
    }

    $user_id = get_current_user_id();
    $args = [
        'post_type'      => 'map-location',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'author'         => $user_id,
        'meta_query'     => [
            [
                'key'     => '_auto_created',
                'compare' => 'NOT EXISTS',
            ],
        ],
    ];

    $query = new WP_Query($args);
    $results = [];

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $results[] = [
                'id'       => get_the_ID(),
                'county'   => get_field('county') ?: '',
                'category' => get_field('category') ?: '',
                'town'     => get_field('town') ?: '',
                'title'    => get_the_title(),
            ];
        }
        wp_reset_postdata();
    }

    wp_send_json_success($results);
});




// alerts
function subscription_form_shortcode() {
    ob_start(); ?>
    
    <div id="subscription-form">
        <div class="tab-buttons">
            <button class="tab active" data-tab="surname">By Surname / County / Town</button>
            <button class="tab" data-tab="church">By Church</button>
        </div>

        <div id="tab-surname" class="tab-content active">
            <input type="text" id="surname" class="filters__input" placeholder="Enter surname">
            <select id="county" disabled>
                <option value="">County</option>
            </select>
            <select id="town" disabled>
                <option value="">Town</option>
            </select>
        </div>

        <div id="tab-church" class="tab-content" style="display: none;">
            <select id="church-county" disabled>
                <option value="">County</option>
            </select>
            <select id="church-category" disabled>
                <option value="">Denomination</option>
            </select>
			<select id="church-name" disabled>
                <option value="">Church</option>
            </select>
        </div>
        
        <p id="subscription-error" style="display: none;">Please fill in all fields</p>
    </div>
    
    <script>
		document.addEventListener("DOMContentLoaded", function () {
    // Custom alert function
    window.showGlobalAlert = function (message) {
				const alertBox = document.getElementById('custom-global-alert');
        const alertMessage = document.getElementById('custom-alert-message');
        
        if (alertBox && alertMessage) {
            alertMessage.textContent = message;
            alertBox.style.display = 'block';
            
        }
    };
    
    // Close alert button
    document.getElementById('custom-alert-close')?.addEventListener('click', () => {
        document.getElementById('custom-global-alert').style.display = 'none';
    });
    
    // Initialize Choices.js for county/town selects
    let countySelect = document.getElementById("county");
    let townSelect = document.getElementById("town");

    let countyChoices = new Choices(countySelect, {
        removeItemButton: true,
        searchEnabled: true,
        placeholderValue: "County",
        searchPlaceholderValue: "Search",
        noResultsText: "No results",
        position: "top",
        fuseOptions: {
            threshold: 0,
            keys: ['label', 'value'],
        },
        searchFields: ['label', 'value']
    });

    let townChoices = new Choices(townSelect, {
        removeItemButton: true,
        searchEnabled: true,
        allowHTML: false,
        shouldSort: false,
        placeholder: true,
        placeholderValue: "Town",
        searchPlaceholderValue: "Search",
        noResultsText: "No results",
        position: "top",
        fuseOptions: {
            threshold: 0,
            keys: ['label', 'value'],
        },
        searchFields: ['label', 'value']
    });

    // Load county/town data
    fetch('<?php echo content_url('/uploads/atrest-country-town.json'); ?>')
        .then(response => response.json())
        .then(data => {
            countyChoices.setChoices(
                data.CountiesAndTownsData.map(entry => ({
                    value: entry.county,
                    label: entry.county
                })),
                'value',
                'label',
                true
            );
            countyChoices.enable();
        });

    countySelect.addEventListener("change", function () {
        let selectedCounty = countySelect.value;
        
        if (!selectedCounty) {
            // County was cleared, reset town
            townChoices.clearStore();
            townChoices.disable();
            return;
        }
        
        fetch('<?php echo content_url('/uploads/atrest-country-town.json'); ?>')
            .then(response => response.json())
            .then(data => {
                let countyData = data.CountiesAndTownsData.find(entry => entry.county === selectedCounty);
                if (countyData) {
                    townChoices.clearStore();
                    townChoices.setChoices(
                        countyData.towns.map(town => ({
                            value: town,
                            label: town
                        })),
                        'value',
                        'label',
                        true
                    );
                    townChoices.enable();
                }
            });
    });

    // Initialize Choices.js for church selects
    let churchCountySelect = document.getElementById("church-county");
    let churchCategorySelect = document.getElementById("church-category");
    let churchNameSelect = document.getElementById("church-name");

    let churchCountyChoices = new Choices(churchCountySelect, {
        removeItemButton: true,
        searchEnabled: true,
        placeholderValue: "County",
        searchPlaceholderValue: "Search",
        noResultsText: "No results",
        position: "top",
        fuseOptions: {
            threshold: 0,
            keys: ['label', 'value'],
        },
        searchFields: ['label', 'value']
    });

    let churchCategoryChoices = new Choices(churchCategorySelect, {
        removeItemButton: true,
        searchEnabled: true,
        placeholderValue: "Denomination",
        searchPlaceholderValue: "Search",
        noResultsText: "No results",
        position: "top",
        fuseOptions: {
            threshold: 0,
            keys: ['label', 'value'],
        },
        searchFields: ['label', 'value']
    });

    let churchNameChoices = new Choices(churchNameSelect, {
        removeItemButton: true,
        searchEnabled: true,
        placeholderValue: "Church",
        searchPlaceholderValue: "Search",
        noResultsText: "No results",
        position: "top",
        fuseOptions: {
            threshold: 0,
            keys: ['label', 'value'],
        },
        searchFields: ['label', 'value']
    });

    let churchData = [];

    // Load church data
    fetch('<?php echo content_url('/uploads/atrest-churches.json'); ?>')
        .then(response => response.json())
        .then(data => {
            churchData = data.dataForMaps;
            churchCountyChoices.setChoices(
                churchData.map(entry => ({
                    value: entry.county,
                    label: entry.county
                })),
                'value',
                'label',
                true
            );
            churchCountyChoices.enable();
        });

    churchCountySelect.addEventListener("change", function () {
        let selectedCounty = churchCountySelect.value;

        // Reset category and church selects when county changes
        churchCategoryChoices.clearStore();
        churchCategoryChoices.disable();
        
        churchNameChoices.clearStore();
        churchNameChoices.disable();

        if (!selectedCounty) {
            // County was cleared, keep category and church disabled
            return;
        }

        let countyData = churchData.find(entry => entry.county === selectedCounty);
        if (countyData) {
            // Populate the category dropdown based on selected county
            let categories = [...new Set(countyData.data.map(church => church.locationCategory))];
            churchCategoryChoices.setChoices(
                categories.map(category => ({
                    value: category,
                    label: category
                })),
                'value',
                'label',
                true
            );
            churchCategoryChoices.enable();
        }
    });

    churchCategorySelect.addEventListener("change", function () {
        let selectedCounty = churchCountySelect.value;
        let selectedCategory = churchCategorySelect.value;

        // Reset church select when category changes
        churchNameChoices.clearStore();
        churchNameChoices.disable();

        if (!selectedCategory) {
            // Category was cleared, keep church disabled
            return;
        }

        let countyData = churchData.find(entry => entry.county === selectedCounty);
        if (countyData) {
            // Filter churches by selected category within the selected county
            let categoryData = countyData.data.find(category => category.locationCategory === selectedCategory);

            if (categoryData) {
                // Populate church name dropdown based on the selected category
                churchNameChoices.setChoices(
                    categoryData.data.map(church => ({
                        value: church.name,
                        label: church.name
                    })),
                    'value',
                    'label',
                    true
                );
                churchNameChoices.enable();
				}
			}
		});

    // Tabs switching
    document.querySelectorAll(".tab").forEach(button => {
        button.addEventListener("click", function () {
            document.querySelectorAll(".tab").forEach(btn => btn.classList.remove("active"));
            document.querySelectorAll(".tab-content").forEach(tab => tab.style.display = "none");
            document.getElementById("subscription-error").style.display = "none";
            
            this.classList.add("active");
            document.getElementById("tab-" + this.dataset.tab).style.display = "flex";
            
            // Toggle text visibility
            if (this.dataset.tab === "surname") {
                document.querySelector(".bde-text.one-required").style.display = "block";
                document.querySelector(".bde-text.all-fields").style.display = "none";
            } else {
                document.querySelector(".bde-text.one-required").style.display = "none";
                document.querySelector(".bde-text.all-fields").style.display = "block";
            }
        });
    });
    
    // Ensure the default active tab is recognized on load
    let defaultTab = document.querySelector(".tab.active").dataset.tab;
    document.getElementById("tab-" + defaultTab).style.display = "flex";
    
    // Set initial text visibility
    if (defaultTab === "surname") {
        document.querySelector(".bde-text.one-required").style.display = "block";
        document.querySelector(".bde-text.all-fields").style.display = "none";
    } else {
        document.querySelector(".bde-text.one-required").style.display = "none";
        document.querySelector(".bde-text.all-fields").style.display = "block";
    }
    
    // Track user interactions with Choices.js selects (only in first tab)
    let interactedFields = { county: false, town: false };
    
    // Track user interactions with church fields
    let churchInteractedFields = { county: false, category: false, church: false };
    
    function markInteracted(id) {
        if (interactedFields.hasOwnProperty(id)) {
            interactedFields[id] = true;
        }
    }
    
    function markChurchInteracted(id) {
        if (churchInteractedFields.hasOwnProperty(id)) {
            churchInteractedFields[id] = true;
        }
    }
    
    document.getElementById("county").addEventListener("change", () => markInteracted("county"));
    document.getElementById("town").addEventListener("change", () => markInteracted("town"));
    
    // Track church field interactions
    document.getElementById("church-county").addEventListener("change", () => markChurchInteracted("county"));
    document.getElementById("church-category").addEventListener("change", () => markChurchInteracted("category"));
    document.getElementById("church-name").addEventListener("change", () => markChurchInteracted("church"));
    
    // Clear error message on input change
    document.querySelectorAll("input, select").forEach(field => {
        field.addEventListener("input", function () {
            document.getElementById("subscription-error").style.display = "none";
        });
    });
    
    // Function to get selected value from Choices.js select (only if interacted with it)
    function getSelectValue(id) {
    let select = document.getElementById(id);
    if (!select) return "";

    // Проверка на взаимодействие
    if (interactedFields.hasOwnProperty(id) && !interactedFields[id]) {
        return "";
    }

    if (select.choices) {
        return select.choices.getValue(true);
    }
    return select.value;
}

    // Function to clear the form completely
    function clearForm() {
        
        // Clear input fields
        document.getElementById("surname").value = "";
        
        // Reset Choices.js selects using direct references
        if (countyChoices) {
            try {
                countyChoices.removeActiveItems();
                countyChoices.setValue([]);
            } catch (e) {
                console.error("Error clearing countyChoices:", e);
            }
        }
        
        if (townChoices) {
            try {
                townChoices.removeActiveItems();
                townChoices.setValue([]);
            } catch (e) {
                console.error("Error clearing townChoices:", e);
            }
        }
        
        if (churchCountyChoices) {
            try {
                churchCountyChoices.removeActiveItems();
                churchCountyChoices.setValue([]);
            } catch (e) {
                console.error("Error clearing churchCountyChoices:", e);
            }
        }
        
        if (churchCategoryChoices) {
            try {
                churchCategoryChoices.removeActiveItems();
                churchCategoryChoices.setValue([]);
            } catch (e) {
                console.error("Error clearing churchCategoryChoices:", e);
            }
        }
        
        if (churchNameChoices) {
            try {
                churchNameChoices.removeActiveItems();
                churchNameChoices.setValue([]);
            } catch (e) {
                console.error("Error clearing churchNameChoices:", e);
            }
        }
        
        // Reset interaction tracking
        interactedFields = { county: false, town: false };
        
        // Reset church interaction tracking
        churchInteractedFields = { county: false, category: false, church: false };
        
        // Clear error message
        document.getElementById("subscription-error").style.display = "none";
        
        // Reset to first tab
        document.querySelectorAll(".tab").forEach(btn => btn.classList.remove("active"));
        document.querySelectorAll(".tab-content").forEach(tab => tab.style.display = "none");
        
        const firstTab = document.querySelector(".tab[data-tab='surname']");
        if (firstTab) {
            firstTab.classList.add("active");
            document.getElementById("tab-surname").style.display = "flex";
        }
        
        // Reset text visibility
        const oneRequiredText = document.querySelector(".bde-text.one-required");
        const allFieldsText = document.querySelector(".bde-text.all-fields");
        if (oneRequiredText) oneRequiredText.style.display = "block";
        if (allFieldsText) allFieldsText.style.display = "none";
    }
    
    // Monitor popup for class changes
    function monitorPopup() {
        const popup = document.querySelector(".bde-popup-2761-100");
        if (!popup) return;
        
        // Create a MutationObserver to watch for class changes
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
                    const hasOpenClass = popup.classList.contains('breakdance-popup-open');
                    
                    // If the popup was open and now is closed, clear the form
                    if (!hasOpenClass) {
                        clearForm();
                    }
                }
            });
        });
        
        // Start observing
        observer.observe(popup, {
            attributes: true,
            attributeFilter: ['class']
        });
    }
    
    // Initialize popup monitoring
    monitorPopup();
    
    // Also check periodically in case the popup is added dynamically
    setInterval(function() {
        const popup = document.querySelector(".bde-popup-2761-100");
        if (popup && !popup.hasAttribute('data-monitored')) {
            popup.setAttribute('data-monitored', 'true');
            monitorPopup();
        }
    }, 1000);
    
    // Show custom alert after page reload if alert was created or updated
    const savedMessage = sessionStorage.getItem('show_alert');
    
    if (savedMessage) {
        // Use the existing showGlobalAlert function from custom-global-alert.php
        if (typeof window.showGlobalAlert === 'function') {
            window.showGlobalAlert(savedMessage);
        }
        sessionStorage.removeItem('show_alert');
    }
    
    // AJAX Submission with Validation
    // AJAX Submission with Validation
document.querySelector("#add-alert > button").addEventListener("click", function (event) {
    event.preventDefault();
    let activeTab = document.querySelector(".tab.active").dataset.tab;
    let errorText = document.getElementById("subscription-error");
    let data = new FormData();

    if (activeTab === "surname") {
        let surname = document.getElementById("surname").value.trim();
        let county = getSelectValue("county");
        let town = getSelectValue("town");
        let interacted = interactedFields["county"] || interactedFields["town"] || surname !== "";

        if (!interacted) {
            errorText.textContent = "Please fill in at least 1 field";
            errorText.style.display = "block";
			return;
		}

        data.append("surname", surname);
        data.append("county", county);
        data.append("town", town);
    } else if (activeTab === "church") {
        let county = document.getElementById("church-county").value;
        let category = document.getElementById("church-category").value;
        let church = document.getElementById("church-name").value;

        // Check if user actually selected values (not auto-selected by Choices.js)
        const countySelect = document.getElementById("church-county");
        const categorySelect = document.getElementById("church-category");
        const churchSelect = document.getElementById("church-name");
        
        // Get actual selected values from Choices.js instances
        let actualCounty = "";
        let actualCategory = "";
        let actualChurch = "";
        
        if (countySelect && countySelect.choices) {
            const countyValue = countySelect.choices.getValue(true);
            actualCounty = Array.isArray(countyValue) ? countyValue[0] : countyValue;
        }
        
        if (categorySelect && categorySelect.choices) {
            const categoryValue = categorySelect.choices.getValue(true);
            actualCategory = Array.isArray(categoryValue) ? categoryValue[0] : categoryValue;
        }
        
        if (churchSelect && churchSelect.choices) {
            const churchValue = churchSelect.choices.getValue(true);
            actualChurch = Array.isArray(churchValue) ? churchValue[0] : churchValue;
        }

        // Use actual values from Choices.js if available, otherwise fallback to .value
        county = actualCounty || county;
        category = actualCategory || category;
        church = actualChurch || church;

        // Check if user actually interacted with all required fields
        const userInteracted = churchInteractedFields.county && churchInteractedFields.category && churchInteractedFields.church;
        
        if (!county || !category || !church || !userInteracted) {
            errorText.textContent = "Please fill in all fields";
            errorText.style.display = "block";
			return;
		}

        data.append("county", county);
        data.append("category", category);
        data.append("church", church);
    } else {
        errorText.textContent = "Invalid tab";
        errorText.style.display = "block";
        return;
    }

    // Remove validation error message before sending the request
    errorText.style.display = "none";
    data.append("action", "save_subscription");
    data.append("type", activeTab);

    // Show preloader
    const preloader = document.querySelector('.is--preloader');
    if (preloader) {
        preloader.classList.add('visible');
    }

    fetch(window.wpApiSettings.ajax_url, {
        method: "POST",
        body: data
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            sessionStorage.setItem("show_alert", "New alert created!");
            location.reload();
        } else {
            errorText.textContent = result.message || "Subscription failed, please try again.";
            errorText.style.display = "block";
        }
    })
    .catch(error => {
        errorText.textContent = "An error occurred, please try again later.";
        errorText.style.display = "block";
    })
    .finally(() => {
        // Hide preloader
        if (preloader) {
            preloader.classList.remove('visible');
        }
    });
});
			
});
    </script>
    
    
    <?php return ob_get_clean();
}
add_shortcode('subscription_form', 'subscription_form_shortcode');








// Remove the old weekly schedule
$timestamp = wp_next_scheduled('send_weekly_death_notice_email');
if ($timestamp) {
    wp_unschedule_event($timestamp, 'send_weekly_death_notice_email');
    wp_clear_scheduled_hook('send_weekly_death_notice_email');
}

// Remove the old action hook
remove_action('send_weekly_death_notice_email', 'send_weekly_death_notice_email');




add_action('wp_ajax_create_order_from_cart', 'create_order_from_cart');
add_action('wp_ajax_nopriv_create_order_from_cart', 'create_order_from_cart');

function create_order_from_cart() {
    if (WC()->cart->is_empty()) {
        wp_send_json_error('Network Error, reload page');
    }

    $order = wc_create_order();

    foreach (WC()->cart->get_cart() as $cart_item) {
        $order->add_product($cart_item['data'], $cart_item['quantity']);
    }

    $order->calculate_totals();
    $order->set_customer_id(get_current_user_id());
    
    $family_notice_id = intval($_POST['family_notice_id'] ?? 0);
    error_log("DEBUG: Family notice ID from POST: " . $family_notice_id);
    
    if ($family_notice_id) {
        $order->update_meta_data('_family_notice_id', $family_notice_id);
    } else {
        error_log("DEBUG: No family notice ID provided");
    }
    
    $order->save();

    WC()->cart->empty_cart();

    $payment_url = $order->get_checkout_payment_url();

    wp_send_json_success(['payment_url' => $payment_url]);
}


add_action('init', function () {
    if (isset($_GET['wc-ajax']) && $_GET['wc-ajax'] === 'reset_cart') {
        if (WC()->cart) {
            WC()->cart->empty_cart();
        }
        exit;
    }
});

add_action('wp_ajax_clear_cart', 'clear_cart');
add_action('wp_ajax_nopriv_clear_cart', 'clear_cart');

function clear_cart() {
    if (!WC()->cart) {
        wp_send_json_error('WC()->cart is not available');
    }

    WC()->cart->empty_cart();

    wp_send_json_success('Cart cleared successfully');
}



// Remove product link from order details (thank you page, emails, etc.)
add_filter('woocommerce_order_item_name', 'remove_product_link_in_order_table', 10, 3);

function remove_product_link_in_order_table($item_name, $item, $is_visible) {
    return $item->get_name(); // Return plain product name without link
}






function custom_login_session_expiration($expiration, $user_id, $remember) {
    return 86400; // 1 day
}
add_filter('auth_cookie_expiration', 'custom_login_session_expiration', 99, 3);

// [donations] shortcode: displays 'donations' posts in a grid with pagination
function donations_shortcode() {
    $search_query = isset($_GET['_statistic_search']) ? sanitize_text_field($_GET['_statistic_search']) : '';
    $args = [
        'post_type'      => 'donations',
        'post_status'    => ['publish'],
        'orderby'        => 'post_date',
        'order'          => 'DESC',
        'facetwp'        => true,
        'posts_per_page' => -1
    ];
    $query = new WP_Query($args);
    ob_start();
    if ($query->have_posts()) {
        ?>
        <div class="funeral-homes-table facetwp-facet facetwp-facet-sort_table facetwp-type-sort donations-table">
            <div class="facetwp-template">
                <div class="funeral-homes-table__body donations-table__body">
                    <?php while ($query->have_posts()) {
                        $query->the_post();
                        $post_id = get_the_ID();
                        $logotype = get_field('logotype', $post_id); // ACF image field
                        $url_for_donate = get_field('url_for_donate', $post_id); // ACF url field
                        ?>
                        <div class="funeral-homes-table__row donations-table__row">
                            <div class="funeral-homes-table__cell donations-table__cell donations-table__cell--logo">
                                <?php if ($logotype && isset($logotype['url'])) { ?>
                                    <img src="<?php echo esc_url($logotype['url']); ?>" alt="<?php echo esc_attr(get_the_title()); ?>" class="donations-table__logotype">
                                <?php } else { ?>
                                    <div class="donations-table__logotype-placeholder"></div>
                                <?php } ?>
                            </div>
                            <div class="funeral-homes-table__cell donations-table__cell donations-table__cell--title">
                                <span class="donations-table__title"><?php the_title(); ?></span>
                            </div>
                            <div class="funeral-homes-table__cell donations-table__cell donations-table__cell--link">
                                <?php if ($url_for_donate) { ?>
                                    <a href="<?php echo esc_url($url_for_donate); ?>" class="donations-table__donate-link" target="_blank" rel="noopener">Donate</a>
                                <?php } ?>
                            </div>
                        </div>
                    <?php } wp_reset_postdata(); ?>
                </div>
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
        <?php
    } else {
        echo !empty($search_query)
            ? do_shortcode('[breakdance_block blockId=4755]')
            : do_shortcode('[breakdance_block blockId=4751]');
    }
    return ob_get_clean();
}
add_shortcode('donations', 'donations_shortcode');

add_action( 'um_change_password_process_hook', 'redirect_after_password_change', 10, 1 );
function redirect_after_password_change( $post ) {
	if ( isset( $post['user_password'] ) && ! empty( $post['user_password'] ) && is_user_logged_in() ) {

		$current_user = wp_get_current_user();
		$roles = (array) $current_user->roles;

		wp_logout();

		// Проверка роли
		if ( in_array( 'funeral_director', $roles ) ) {
			wp_redirect( site_url( '/log-in/?role=funeral_director' ) );
		} else {
			wp_redirect( site_url( '/log-in' ) );
		}

		exit;
	}
}

add_action('template_redirect', function() {
    if (is_cart()) {
        wp_redirect(home_url('/'), 301);
        exit;
    }
});

add_action('admin_enqueue_scripts', 'customize_admin_buttons');

function customize_admin_buttons($hook) {
    $screen = get_current_screen();
    if (!$screen || !isset($screen->post_type)) return;

    $post_type = $screen->post_type;

    $labels = [
        'invoice'       => 'Invoice',
        'advertisement' => 'Advertisement',
        'advertiser'    => 'Advertiser',
        'ad'            => 'Ad',
    ];

    $back_button_post_types = ['invoice', 'advertiser', 'ad', 'advertisement'];

    if (in_array($hook, ['edit.php', 'post-new.php', 'post.php'])) {

        add_action('admin_footer', function () use ($screen, $labels, $back_button_post_types, $post_type) {

            $label = isset($labels[$post_type]) ? esc_js($labels[$post_type]) : '';
            $back_url = admin_url('edit.php?post_type=' . $post_type);
            $back_to_ads_url = admin_url('admin.php?page=advertisement-dashboard');
            ?>
            <script>
            document.addEventListener('DOMContentLoaded', function () {

                const addNewButton = document.querySelector('.wrap .page-title-action');
                if (addNewButton && '<?php echo $label; ?>') {
                    const text = addNewButton.textContent.trim();
                    if (
                        text === 'Add New' ||
                        text === 'Add New Post' ||
                        text === 'Add a New Post'
                    ) {
                        addNewButton.textContent = 'Add New <?php echo $label; ?>';
                    }
                }

                setTimeout(function() {
                    const h1 = document.querySelector('h1.wp-heading-inline');
                    if (h1 && '<?php echo $label; ?>') {
                        const headingText = h1.textContent.trim();

                        if (
                            headingText === 'Add New Post' || 
                            headingText === 'Add New' || 
                            headingText === 'Add a New Post'
                        ) {
                            h1.textContent = 'Add New <?php echo $label; ?>';
                        }

                        if (
                            headingText === 'Edit Post' || 
                            headingText.startsWith('Edit ')
                        ) {
                            h1.textContent = 'Edit <?php echo $label; ?>';
                        }
                    }

                    <?php if (in_array($screen->post_type, $back_button_post_types) && in_array($screen->base, ['post', 'post-new'])): ?>
                    if (h1 && !document.querySelector('.custom-back-button')) {
                        const backButton = document.createElement('a');
                        backButton.href = '<?php echo esc_url($back_url); ?>';
                        backButton.className = 'page-title-action custom-back-button';
                        backButton.style.marginRight = '10px';
                        backButton.textContent = '← Back';
                        h1.after(backButton);
                    }
                    <?php endif; ?>

                }, 50);

                <?php if ($screen->base === 'edit' && in_array($screen->post_type, ['invoice', 'advertiser', 'advertisement'])): ?>
                const titleEl = document.querySelector('.wrap h1.wp-heading-inline');
                if (titleEl && !document.querySelector('.back-to-ads-button')) {
                    const backBtn = document.createElement('a');
                    backBtn.href = '<?php echo esc_url($back_to_ads_url); ?>';
                    backBtn.className = 'page-title-action back-to-ads-button';
                    backBtn.style.marginRight = '10px';
                    backBtn.textContent = '← Back to Advertisement Management';
                    titleEl.after(backBtn);
                }
                <?php endif; ?>
            });
            </script>
            <?php
        });
    }
}

// add_filter('woocommerce_currency_symbol', function($currency_symbol, $currency) {
//     if ($currency === 'GBP') { // если валюта фунты
//         $currency_symbol = '€';
//     }
//     return $currency_symbol;
// }, 10, 2);

add_action('init', function() {
    // Проверяем, что это запрос именно на генерацию PDF Invoice через admin-ajax
    if (
        is_admin() &&
        isset($_GET['action']) &&
        $_GET['action'] === 'generate_wpo_wcpdf' &&
        isset($_GET['document_type']) &&
        $_GET['document_type'] === 'invoice'
    ) {
        // Отключаем стандартное письмо "Customer Invoice"
        remove_action(
            'woocommerce_email', 
            array(WC()->mailer()->emails['WC_Email_Customer_Invoice'], 'trigger')
        );

        // Отключаем автоматическую отправку любых писем по смене статуса заказа
        remove_all_actions('woocommerce_order_status_pending_to_processing_notification');
        remove_all_actions('woocommerce_order_status_pending_to_completed_notification');
        remove_all_actions('woocommerce_order_status_failed_to_processing_notification');
        remove_all_actions('woocommerce_order_status_failed_to_completed_notification');
    }
});


function shortcode_product_price($atts) {
    $atts = shortcode_atts( array(
        'id' => 0,
    ), $atts, 'product_price' );

    $product_id = intval($atts['id']);
    if (!$product_id) return '';

    $product = wc_get_product($product_id);
    if (!$product) return '';

    return $product->get_price_html(); 
}
add_shortcode('product_price', 'shortcode_product_price');

add_action('wp_ajax_wc_get_product', 'ajax_wc_get_product');
add_action('wp_ajax_nopriv_wc_get_product', 'ajax_wc_get_product');
function ajax_wc_get_product() {
    $productId = isset($_GET['product_id']) ? (int) $_GET['product_id'] : null;

    $product = wc_get_product( $productId );

    if (empty($product)) {
      echo '{}';
    }

    $data = [
        'title' => $product->get_title(),
        'price' => $product->get_price(),
        'price_html' => $product->get_price_html(),
    ];

    echo json_encode($data);

    wp_die();
}

// (Removed temporary taxonomy debug logger)

// Disable Woo PTK patterns to stop "Pattern content must be a string" notices.
add_filter( 'woocommerce_allow_tracking', '__return_false' );
add_filter( 'woocommerce_admin_features', function ( $features ) {
    if ( is_array( $features ) ) {
        $features = array_diff( $features, array( 'pattern-toolkit-full-composability' ) );
    }
    return $features;
} );

// Suppress only this specific noisy notice so Breakdance/Whoops doesn't surface it.
add_filter( 'doing_it_wrong_trigger_error', function( $trigger, $function_name, $message, $version ) {
    if ( $function_name === 'WP_Block_Patterns_Registry::register' || strpos( (string) $message, 'Pattern content must be a string' ) !== false ) {
        return false;
    }
    return $trigger;
}, 10, 4 );

// (Removed temporary doing_it_wrong tracers)






