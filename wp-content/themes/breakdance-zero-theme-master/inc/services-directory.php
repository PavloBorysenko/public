<?php
/**
 * Services Directory functionality
 * 
 * Handles all services-directory post type functionality including:
 * - Admin validation for required service categories
 * - AJAX handlers for filtering and category loading
 * - Preloader insertion
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Service directory required taxonomy: category only
add_action('edit_form_top', 'add_custom_validation_notice_container');
function add_custom_validation_notice_container($post) {
    if ($post->post_type !== 'services-directory') return;

    echo '<div id="taxonomy-validation-error" class="notice notice-error is-dismissible" style="display:none;">
        <p><strong>Please select at least one Service Category before saving.</strong></p>
    </div>';
}

add_action('admin_footer-post.php', 'add_taxonomy_validation_script');
add_action('admin_footer-post-new.php', 'add_taxonomy_validation_script');

function add_taxonomy_validation_script() {
    $screen = get_current_screen();
    if ($screen->post_type !== 'services-directory') return;
    ?>
	<script>
    jQuery(document).ready(function($) {
        $('#post').on('submit', function(e) {
            let $category = $('#service-categorychecklist input[type="checkbox"]:checked');

            let valid = true;

            if ($category.length === 0) {
                $('#service-categorychecklist').css('border', '2px solid red');
                valid = false;
            } else {
                $('#service-categorychecklist').css('border', 'none');
            }

            if (!valid) {
                e.preventDefault();

                const $errorBox = $('#taxonomy-validation-error');
                if ($errorBox.length > 0) {
                    $errorBox.slideDown();
                }
            }
        });
    });
    </script>
    <?php
}

// AJAX handler for loading service categories
add_action('wp_ajax_load_service_categories', 'ajax_load_service_categories');
add_action('wp_ajax_nopriv_load_service_categories', 'ajax_load_service_categories');

function ajax_load_service_categories() {
    $category_param = isset($_GET['category']) ? sanitize_text_field(urldecode(html_entity_decode($_GET['category'], ENT_QUOTES, 'UTF-8'))) : false;
    $county_param   = isset($_GET['county']) ? sanitize_text_field($_GET['county']) : false;


    $category_term = $category_param ? get_term_by('name', $category_param, 'service-category') : false;
    $category_slug = $category_term ? $category_term->slug : false;

    // Show all categories (with posts) if nothing selected
    if (!$category_param && !$county_param) {
        $terms = get_terms([
            'taxonomy'   => 'service-category',
            'hide_empty' => true
        ]);

        if (!empty($terms)) {
            echo '<div class="categories-preview">';
            foreach ($terms as $term) {
                $icon = get_field('service-icon', $term);
                $link = home_url('/service-directory/?category=' . rawurlencode(html_entity_decode($term->name, ENT_QUOTES, 'UTF-8')));
                echo '<a href="' . esc_url($link) . '" class="category-preview">';
                if ($icon) {
                    echo '<div class="category-preview__icon">' . $icon . '</div>';
                }
                echo '<h3 class="category-preview__title">' . esc_html($term->name) . '</h3>';
                // Count unique services in this category (including all_counties)
                $count_query = new WP_Query([
                    'post_type' => 'services-directory',
                    'posts_per_page' => -1,
                    'post_status' => 'publish',
                    'tax_query' => [
                        [
                            'taxonomy' => 'service-category',
                            'field'    => 'slug',
                            'terms'    => $term->slug,
                        ],
                    ],
                ]);
                $unique_count = $count_query->found_posts;
                wp_reset_postdata();
                
                echo '<p class="category-preview__count">' . $unique_count . ' ' . _n('option', 'options', $unique_count, 'textdomain') . '</p>';
                echo '</a>';
            }
            echo '</div>';
        } else {
            echo '<p class="no-results__heading">No results found</p>';
            echo '<p class="no-results__descr">Please check spelling and search again</p>';
        }

        wp_die();
    }

    // Show categories filtered by county (only if they contain posts for that county)
    if ($county_param && !$category_param) {
        
        $terms = get_terms([
            'taxonomy'   => 'service-category',
            'hide_empty' => false
        ]);

        $terms = array_filter($terms, function ($term) use ($county_param) {
            $query = new WP_Query([
                'post_type'      => 'services-directory',
                'posts_per_page' => 1,
                'tax_query' => [
                    [
                        'taxonomy' => 'service-category',
                        'field'    => 'slug',
                        'terms'    => $term->slug,
                    ],
                ],
                'meta_query' => [
                    'relation' => 'OR',
                    [
                        'key'     => 'availablecounties',
                        'value'   => '"' . $county_param . '"',
                        'compare' => 'LIKE',
                    ],
                    [
                        'key'     => 'availablecounties',
                        'value'   => 'all_counties',
                        'compare' => 'LIKE',
                    ]
                ],
            ]);

            $has_posts = $query->have_posts();
            wp_reset_postdata();
            return $has_posts;
        });

        if (!empty($terms)) {
            echo '<div class="categories-preview">';
            foreach ($terms as $term) {
                // Get count of unique posts for this term and county
                $query = new WP_Query([
                    'post_type'      => 'services-directory',
                    'posts_per_page' => -1,
                    'tax_query' => [
                        [
                            'taxonomy' => 'service-category',
                            'field'    => 'slug',
                            'terms'    => $term->slug,
                        ],
                    ],
                    'meta_query' => [
                        'relation' => 'OR',
                        [
                            'key'     => 'availablecounties',
                            'value'   => '"' . $county_param . '"',
                            'compare' => 'LIKE',
                        ],
                        [
                            'key'     => 'availablecounties',
                            'value'   => 'all_counties',
                            'compare' => 'LIKE',
                        ]
                    ],
                ]);
                
                $count = $query->found_posts;
                wp_reset_postdata();
                
                $icon = get_field('service-icon', $term);
                $link = home_url('/service-directory/?category=' . rawurlencode(html_entity_decode($term->name, ENT_QUOTES, 'UTF-8')) . '&county=' . rawurlencode($county_param));
                echo '<a href="' . esc_url($link) . '" class="category-preview">';
                if ($icon) echo '<div class="category-preview__icon">' . $icon . '</div>';
                echo '<h3 class="category-preview__title">' . esc_html($term->name) . '</h3>';
                echo '<p class="category-preview__count">' . intval($count) . ' ' . _n('option', 'options', $count, 'textdomain') . '</p>';
                echo '</a>';
            }
            echo '</div>';
        } else {
            echo '<p class="no-results__heading">No results found</p>';
            echo '<p class="no-results__descr">Please check spelling and search again</p>';
        }

        wp_die();
    }

    // Show counties for selected category (only if there are posts)
    if ($category_param && !$county_param && $category_slug) {
        
        global $wpdb;

        // Get all counties that have services in this category
        $all_counties = [
            'antrim', 'armagh', 'carlow', 'cavan', 'clare', 'cork', 'derry', 'donegal', 
            'down', 'dublin', 'fermanagh', 'galway', 'kerry', 'kildare', 'kilkenny', 
            'laois', 'leitrim', 'limerick', 'longford', 'louth', 'mayo', 'meath', 
            'monaghan', 'offaly', 'roscommon', 'sligo', 'tipperary', 'tyrone', 
            'waterford', 'westmeath', 'wexford', 'wicklow'
        ];

        $counties_data = [];

        foreach ($all_counties as $county) {
            $sql = $wpdb->prepare(
                "SELECT COUNT(DISTINCT p.ID) as count
                 FROM {$wpdb->prefix}posts p
                 INNER JOIN {$wpdb->prefix}postmeta pm ON p.ID = pm.post_id
                 INNER JOIN {$wpdb->prefix}term_relationships tr ON p.ID = tr.object_id
                 INNER JOIN {$wpdb->prefix}term_taxonomy tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                 INNER JOIN {$wpdb->prefix}terms t ON tt.term_id = t.term_id
                 WHERE p.post_type = 'services-directory'
                 AND p.post_status = 'publish'
                 AND pm.meta_key = 'availablecounties'
                 AND pm.meta_value != ''
                 AND (pm.meta_value LIKE %s OR pm.meta_value LIKE %s)
                 AND tt.taxonomy = 'service-category'
                 AND t.slug = %s",
                '%"' . $county . '"%',
                '%all_counties%',
                $category_slug
            );

            $result = $wpdb->get_var($sql);
            
            if ($result > 0) {
                $counties_data[] = [
                    'name' => ucfirst($county),
                    'count' => intval($result)
                ];
            }
        }

        if (!empty($counties_data)) {
            echo '<div class="categories-preview">';
            foreach ($counties_data as $county_data) {
                $link = home_url('/service-directory/?category=' . rawurlencode(html_entity_decode($category_param, ENT_QUOTES, 'UTF-8')) . '&county=' . rawurlencode($county_data['name']));
                echo '<a href="' . esc_url($link) . '" class="category-preview">';

                echo '<div class="category-preview__icon">';
                echo '<img src="/wp-content/uploads/2025/06/icon-county.svg">';
                echo '</div>';

                echo '<h3 class="category-preview__title">' . esc_html($county_data['name']) . '</h3>';
                echo '<p class="category-preview__count">' . $county_data['count'] . ' ' . _n('option', 'options', $county_data['count'], 'textdomain') . '</p>';
                echo '</a>';
            }
            echo '</div>';
        } else {
            echo '<p class="no-results__heading">No results found</p>';
            echo '<p class="no-results__descr">Please check spelling and search again</p>';
        }

        wp_die();
    }

    wp_die();
}

// AJAX handler for filtering services directory results
add_action('wp_ajax_services_directory_filter', 'ajax_services_directory_filter');
add_action('wp_ajax_nopriv_services_directory_filter', 'ajax_services_directory_filter');

function ajax_services_directory_filter() {
    $category = isset($_GET['category']) ? sanitize_text_field(urldecode(html_entity_decode($_GET['category'], ENT_QUOTES, 'UTF-8'))) : '';
    $county   = isset($_GET['county']) ? sanitize_text_field($_GET['county']) : '';

    // Debug logging
    error_log("AJAX Filter - Category: " . $category . ", County: " . $county);

    // Check all services-directory posts and their meta
    $all_services = get_posts([
        'post_type' => 'services-directory',
        'posts_per_page' => -1,
        'post_status' => 'publish'
    ]);
    
    foreach ($all_services as $service) {
        $available_counties = get_field('available_counties', $service->ID);
        error_log("Service: " . $service->post_title . " - Available counties: " . print_r($available_counties, true));
    }

    $args = [
        'post_type'      => 'services-directory',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
    ];

    if ($category || $county) {
        $tax_query  = [];
        $meta_query = [];

        if ($category) {
            $term = get_term_by('name', $category, 'service-category');
            if ($term) {
                $tax_query[] = [
                    'taxonomy' => 'service-category',
                    'field'    => 'slug',
                    'terms'    => $term->slug,
                ];
            }
        }

        if ($county) {
            $meta_query[] = [
                'relation' => 'OR',
                [
                    'key'     => 'availablecounties',
                    'value'   => '"' . $county . '"',
                    'compare' => 'LIKE',
                ],
                [
                    'key'     => 'availablecounties',
                    'value'   => 'all_counties',
                    'compare' => 'LIKE',
                ]
            ];
        }

        if ($tax_query) $args['tax_query'] = $tax_query;
        if ($meta_query) $args['meta_query'] = $meta_query;
    }

    $query = new WP_Query($args);

    // Debug logging
    error_log("WP_Query found posts: " . $query->found_posts);
    error_log("Query args: " . print_r($args, true));

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();

            $logo     = get_field('logotype');
            $location = get_field('location');
            $excerpt = get_field('excerpt');
            $link     = get_permalink();
            $title    = get_the_title();

            echo '<div class="service-card">';

            if ($logo) {
                echo '<img class="service-card__image" src="' . esc_url($logo['url']) . '" alt="' . esc_attr($title) . '">';
            }

            echo '<div class="service-card__content">';
            echo '<div class="service-card__title">' . esc_html($title) . '</div>';

            if ($location) {
                echo '<div class="service-card__location">' . esc_html($location) . '</div>';
            }

            if ($excerpt) {
                echo '<div class="service-card__excerpt">' . esc_html($excerpt) . '</div>';
            }

            echo '<div class="service-card__button">';
            echo '<a class="service-card__link" href="' . esc_url($link) . '">More info</a>';
            echo '</div>';

            echo '</div>'; // content
            echo '</div>'; // card
        }
    } else {
        echo '<p class="no-results__heading">No services found</p>';
        echo '<p class="no-results__descr">Try adjusting your filters or check spelling</p>';
    }

    wp_reset_postdata();
    wp_die();
}

// Preloader for services directory
add_action('wp_footer', 'insert_services_directory_preloader');

function insert_services_directory_preloader() {
    ?>
    <div class="is--preloader">
        <svg width="40" height="40" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" class="rotate">
            <g clip-path="url(#paint0_angular_2595_37306_clip_path)" data-figma-skip-parse="true">
                <g transform="matrix(0 0.02 -0.02 0 20 20)">
                    <foreignObject x="-1050" y="-1050" width="2100" height="2100">
                        <div xmlns="http://www.w3.org/1999/xhtml" style="background:conic-gradient(from 90deg,rgba(255, 255, 255, 1) 0deg,rgba(217, 217, 217, 0) 360deg);height:100%;width:100%;opacity:1"></div>
                    </foreignObject>
                </g>
            </g>
            <path d="M40 20C40 31.0457 31.0457 40 20 40C8.9543 40 0 31.0457 0 20C0 8.9543 8.9543 0 20 0C31.0457 0 40 8.9543 40 20ZM3.00804 20C3.00804 29.3844 10.6156 36.992 20 36.992C29.3844 36.992 36.992 29.3844 36.992 20C36.992 10.6156 29.3844 3.00804 20 3.00804C10.6156 3.00804 3.00804 10.6156 3.00804 20Z"/>
            <defs>
                <clipPath id="paint0_angular_2595_37306_clip_path">
                    <path d="M40 20C40 31.0457 31.0457 40 20 40C8.9543 40 0 31.0457 0 20C0 8.9543 8.9543 0 20 0C31.0457 0 40 8.9543 40 20ZM3.00804 20C3.00804 29.3844 10.6156 36.992 20 36.992C29.3844 36.992 36.992 29.3844 36.992 20C36.992 10.6156 29.3844 3.00804 20 3.00804C10.6156 3.00804 3.00804 10.6156 3.00804 20Z"/>
                </clipPath>
            </defs>
        </svg>
    </div>
    <?php
}
