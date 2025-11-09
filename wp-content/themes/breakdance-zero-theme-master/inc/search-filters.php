<?php
/**
 * Search and Filter Functions
 * 
 * This file contains all search-related functions, FacetWP integrations,
 * filtering, and sorting functionality.
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Custom Search Results with AJAX
 */
function atrest_custom_search_results_with_ajax() {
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
            echo atrest_custom_search_result_item($query, $post_type);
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
add_shortcode('custom_search_ajax', 'atrest_custom_search_results_with_ajax');

/**
 * Custom Search Result Item
 */
function atrest_custom_search_result_item($query, $post_type) {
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

/**
 * AJAX Load More Search
 */
function atrest_custom_ajax_load_more_search() {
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
            echo atrest_custom_search_result_item($query, $post_type);
        }
    }

    wp_reset_postdata();
    wp_die();
}
add_action('wp_ajax_load_more_search', 'atrest_custom_ajax_load_more_search');
add_action('wp_ajax_nopriv_load_more_search', 'atrest_custom_ajax_load_more_search');

/**
 * FacetWP Sort Options
 */
add_filter('facetwp_sort_options', function($options, $params) {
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

    return $options;
}, 10, 2);

/**
 * FacetWP Facet HTML Customization
 */
add_filter('facetwp_facet_html', function($output, $params) {
    if ($params['facet']['type'] === 'sort') {
        $output .= '<div class="facetwp-sort-radio">';
        foreach ($params['facet']['choices'] as $choice) {
            $output .= '<div class="facetwp-radio sort-radio" data-value="' . $choice['value'] . '" data-type="sort">' . facetwp_i18n($choice['label']) . '</div>';
        }
        $output .= '</div>';
    }
    return $output;
}, 10, 2);

/**
 * FacetWP Dropdown Show Counts
 */
add_filter('facetwp_facet_dropdown_show_counts', '__return_false');

/**
 * FacetWP Scripts
 */
add_action('facetwp_scripts', function() {
    ?>
    <script>
    document.addEventListener('facetwp-loaded', function() {
        const selectElements = document.querySelectorAll('.facetwp-per-page-select');
        selectElements.forEach(function(select) {
            if (!select.classList.contains('fselect-initialized')) {
                fUtil('.facetwp-hierarchy_select:not(.fs-hidden)').fSelect();
                select.classList.add('fselect-initialized');
            }
        });
    });

    $(document).on('facetwp-loaded', function() {
        $('.facetwp-radio').on('click', function() {
            var value = $(this).data('value');
            var type = $(this).data('type');
            
            if (type === 'sort') {
                FWP.helper.set('sort', value);
                FWP.refresh();
            }
        });
    });
    </script>
    <?php
});

/**
 * FacetWP Pager Customization
 */
add_filter('facetwp_facet_html', function($output, $params) {
    if ($params['facet']['type'] === 'pager') {
        $start_html = '<div class="facetwp-pager-start">';
        $start_class = 'facetwp-page start';
        if ($params['facet']['page'] == 1) {
            $start_class .= ' disabled';
        }
        $start_html .= '<a class="' . $start_class . '" data-page="1">First</a>';
        $start_html .= '</div>';

        $end_html = '<div class="facetwp-pager-end">';
        $end_class = 'facetwp-page end';
        if ($params['facet']['page'] == $params['facet']['total_pages']) {
            $end_class .= ' disabled';
        }
        $end_html .= '<a class="' . $end_class . '" data-page="' . $params['facet']['total_pages'] . '">Last</a>';
        $end_html .= '</div>';

        $output = preg_replace('/<div class="facetwp-pager">/', '<div class="facetwp-pager">' . $start_html, $output, 1);
        $output = str_replace('</div>', $end_html . '</div>', $output);
    }
    return $output;
}, 10, 2);

/**
 * Load County and Town Data
 */
function atrest_load_county_town_data() {
    $counties = array(
        'Antrim' => array('Ballymena', 'Ballymoney', 'Carrickfergus', 'Larne', 'Lisburn', 'Newtownabbey'),
        'Armagh' => array('Armagh', 'Craigavon', 'Newry and Mourne'),
        'Carlow' => array('Carlow'),
        'Cavan' => array('Cavan'),
        'Clare' => array('Clare', 'Ennis', 'Kilrush', 'Shannon'),
        'Cork' => array('Cork', 'Bandon', 'Cobh', 'Fermoy', 'Kinsale', 'Mallow', 'Midleton', 'Skibbereen', 'Youghal'),
        'Derry' => array('Coleraine', 'Derry', 'Limavady', 'Magherafelt'),
        'Donegal' => array('Donegal', 'Ballyshannon', 'Buncrana', 'Letterkenny'),
        'Down' => array('Bangor', 'Downpatrick', 'Newcastle', 'Newry'),
        'Dublin' => array('Dublin', 'Dún Laoghaire-Rathdown', 'Fingal', 'South Dublin'),
        'Fermanagh' => array('Enniskillen'),
        'Galway' => array('Galway', 'Ballinasloe', 'Tuam'),
        'Kerry' => array('Kerry', 'Killarney', 'Listowel', 'Tralee'),
        'Kildare' => array('Kildare', 'Athy', 'Celbridge', 'Leixlip', 'Maynooth', 'Naas', 'Newbridge'),
        'Kilkenny' => array('Kilkenny'),
        'Laois' => array('Laois', 'Portlaoise'),
        'Leitrim' => array('Leitrim', 'Carrick-on-Shannon'),
        'Limerick' => array('Limerick', 'Newcastle West'),
        'Longford' => array('Longford'),
        'Louth' => array('Louth', 'Drogheda', 'Dundalk'),
        'Mayo' => array('Mayo', 'Ballina', 'Castlebar', 'Westport'),
        'Meath' => array('Meath', 'Ashbourne', 'Drogheda', 'Dunboyne', 'Kells', 'Navan', 'Trim'),
        'Monaghan' => array('Monaghan'),
        'Offaly' => array('Offaly', 'Birr', 'Edenderry', 'Tullamore'),
        'Roscommon' => array('Roscommon'),
        'Sligo' => array('Sligo'),
        'Tipperary' => array('Tipperary', 'Carrick-on-Suir', 'Cashel', 'Clonmel', 'Nenagh', 'Thurles'),
        'Tyrone' => array('Cookstown', 'Dungannon', 'Omagh', 'Strabane'),
        'Waterford' => array('Waterford', 'Dungarvan'),
        'Westmeath' => array('Westmeath', 'Athlone', 'Mullingar'),
        'Wexford' => array('Wexford', 'Enniscorthy', 'Gorey', 'New Ross'),
        'Wicklow' => array('Wicklow', 'Arklow', 'Bray', 'Greystones')
    );

    wp_localize_script('jquery', 'countyTownData', $counties);
}
add_action('wp_enqueue_scripts', 'atrest_load_county_town_data');

/**
 * Populate County Field
 */
function atrest_populate_county_field($field) {
    if ($field['name'] === 'county') {
        $counties = array(
            'Antrim', 'Armagh', 'Carlow', 'Cavan', 'Clare', 'Cork', 'Derry', 'Donegal', 'Down', 'Dublin',
            'Fermanagh', 'Galway', 'Kerry', 'Kildare', 'Kilkenny', 'Laois', 'Leitrim', 'Limerick', 'Longford',
            'Louth', 'Mayo', 'Meath', 'Monaghan', 'Offaly', 'Roscommon', 'Sligo', 'Tipperary', 'Tyrone',
            'Waterford', 'Westmeath', 'Wexford', 'Wicklow'
        );
        
        $field['choices'] = array();
        foreach ($counties as $county) {
            $field['choices'][$county] = $county;
        }
    }
    return $field;
}
add_filter('acf/load_field', 'atrest_populate_county_field');

/**
 * Load City Field JavaScript
 */
function atrest_load_city_field_js() {
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const countyField = document.querySelector('select[name="county"]');
        const townField = document.querySelector('select[name="town"]');
        
        if (countyField && townField) {
            countyField.addEventListener('change', function() {
                const selectedCounty = this.value;
                const towns = countyTownData[selectedCounty] || [];
                
                townField.innerHTML = '<option value="">Select Town</option>';
                towns.forEach(function(town) {
                    const option = document.createElement('option');
                    option.value = town;
                    option.textContent = town;
                    townField.appendChild(option);
                });
            });
        }
    });
    </script>
    <?php
}
add_action('acf/input/admin_footer', 'atrest_load_city_field_js'); 