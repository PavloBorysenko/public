<?php

/**

 * Family Notices Management System

 *

 * This file handles functionality related to family notices:

 * - Creating and managing family notice posts

 * - Shortcodes for forms and listings

 * - AJAX handlers (create, update, delete)

 * - Integration with death notices and payments

 * - Status management and publication scheduling

 * - User interface for managing notices

 */



// family notice create



function family_notice_create_shortcode_v2() {

    if (!is_user_logged_in()) return 'Please log in.';



    $user_id = get_current_user_id();

    $search_query = isset($_GET['_statistic_search']) ? sanitize_text_field($_GET['_statistic_search']) : '';



    $args = [

        'post_type'      => 'family-notices',

        'orderby'        => 'post_date',

        'order'          => 'DESC',

        'facetwp'        => true,

        'author'         => $user_id,

        'posts_per_page' => -1,

        'post_status' => ['draft','payment','pending','publish','overdue'],

    ];



    $query = new WP_Query($args);

    ob_start();



    if ($query->have_posts()) {

        ?>

      <div class="bulk-actions" style="display: none; margin-bottom: 1.875rem;">

        <button type="button" class="bulk-delete-btn">Delete selected</button>

      </div>

      <div class="funeral-homes-table facetwp-facet facetwp-facet-sort_table facetwp-type-sort family-notices-table">

        <div class="funeral-homes-table__header facetwp-sort-radio">

          <div class="funeral-homes-table__cell">

            <label class="checkbox-custom">

              <input type="checkbox" id="bulk-select-all">

              <span class="checkbox-custom__box"></span>

            </label>

          </div>

          <div class="funeral-homes-table__cell column-name">

            <button class="sort-button" data-sort="name" data-state="default">Name</button>

          </div>

          <div class="funeral-homes-table__cell column-county">

            <button class="sort-button" data-sort="county" data-state="default">County</button>

          </div>

          <div class="funeral-homes-table__cell column-town">

            <button class="sort-button" data-sort="town" data-state="default">Town</button>

          </div>

          <div class="funeral-homes-table__cell column-map">

            <button class="sort-button" data-sort="map" data-state="default">Map</button>

          </div>

          <div class="funeral-homes-table__cell column-status">

            <button class="sort-button" data-sort="status" data-state="default">Status</button>

          </div>

          <div class="funeral-homes-table__cell column-type">

            <button class="sort-button" data-sort="type" data-state="default">Type</button>

          </div>

          <div class="funeral-homes-table__cell column-date">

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



                  // Publication status (use only post_status)

                  $post_status = get_post_status($post_id);

                  $acf_status = null;

                  $status_html = '';

                  $data_pub_status = $post_status;

                  if ($post_status === 'draft') {

                      $status_html = '<span class="death-notice__status status--draft">Draft</span>';

                  } elseif ($post_status === 'pending') {

                      $status_html = '<span class="death-notice__status status--pending">Pending</span>';

                  } elseif ($post_status === 'overdue') {

                      $status_html = '<span class="death-notice__status status--overdue">Overdue</span>';

                  } elseif ($post_status === 'publish') {

                      $status_html = '<span class="death-notice__status status--publish">Published</span>';

                  } elseif ($post_status === 'payment') {

                      $status_html = '<span class="death-notice__status status--payment">Payment</span>';

                  } else {

                      $status_html = '<span class="death-notice__status">' . esc_html(ucfirst($post_status)) . '</span>';

                  }



                  $formatted_date = get_the_date('d.m.Y', $post_id);



                  // ACF: notice_type

                  $notice_type = get_field('notice_type', $post_id);

                  $type_display = $notice_type ? esc_html($notice_type) : '—';



                  // Normalize type values for data-type attribute

                  $data_type = '';

                  if ($notice_type) {

                      // Map display names to filter values

                      $type_mapping = [

                          'Memorial Mass' => 'memorial-mass',

                          'Memorial Service' => 'memorial-service',

                          'Birthday Memorial' => 'birthday-memorial',

                          'Anniversary' => 'anniversary',

                          'Acknowledgement' => 'acknowledgement',

                          'Month\'s Mind' => 'months-mind'

                      ];

                      $data_type = isset($type_mapping[$notice_type]) ? $type_mapping[$notice_type] : strtolower(str_replace([' ', '\''], ['-', ''], $notice_type));

                  }



                  $additional = get_field('additional_address', $post_id);



                  if (!$additional || !is_array($additional)) {

                      $additional = [];

                  }



                  $all_counties = [$county];

                  $all_towns = [$town];



                  foreach ($additional as $row) {

                      if (!empty($row['additional_address_county'])) {

                          $all_counties[] = esc_attr(is_string($row['additional_address_county']) ? ucwords(str_replace('-', ' ', $row['additional_address_county'])) : $row['additional_address_county']);

                      }

                      if (!empty($row['additional_address_town'])) {

                          $all_towns[] = esc_attr(is_string($row['additional_address_town']) ? ucwords(str_replace('-', ' ', $row['additional_address_town'])) : $row['additional_address_town']);

                      }

                  }



                  $data_counties = implode(',', array_unique(array_filter($all_counties)));

                  $data_towns = implode(',', array_unique(array_filter($all_towns)));

                  $data_date = get_the_date('d.m.Y', $post_id);

                  // Check if there are additional addresses

                  $has_additional_addresses = count($additional) > 0;

                  ?>

                <div class="funeral-homes-table__row<?php echo $has_additional_addresses ? ' has-addresses' : ''; ?>"

                     data-status="<?php echo esc_attr($acf_status ?: 'none'); ?>"

                     data-pub="<?php echo esc_attr($data_pub_status); ?>"

                     data-type="<?php echo esc_attr($data_type); ?>"

                     data-all-counties="<?php echo esc_attr($data_counties); ?>"

                     data-all-towns="<?php echo esc_attr($data_towns); ?>">

                  <div class="funeral-homes-table__cell column-checkbox">

                    <label class="checkbox-custom">

                      <input type="checkbox" name="bulk_select[]" value="<?php echo esc_attr($post_id); ?>">

                      <span class="checkbox-custom__box"></span>

                    </label>

                  </div>

                    <?php

                    $post_url = get_permalink( $post_id );

                    ?>

                  <a href="<?php echo esc_url( $post_url ); ?>" target="_blank" class="funeral-homes-table__cell column-name death-notice__link">

                    <div class="death-notice__name">

                        <?php echo $img_html; ?>

                      <span class="status"><?php echo $status_html; ?></span>

                      <span><?php the_title(); ?></span>

                    </div>

                  </a>

                  <div class="funeral-homes-table__cell column-county">

                    <div class="list-item"><?php echo is_array($county) ? implode(', ', $county) : $county; ?></div>

                      <?php foreach ($additional as $addr) {

                          $extra_county = !empty($addr['additional_address_county']) && is_string($addr['additional_address_county']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_county']))) : '';

                          ?>

                        <div class="list-item"><?php echo $extra_county; ?></div>

                      <?php } ?>

                  </div>

                  <div class="funeral-homes-table__cell column-town">

                    <div class="list-item"><?php echo is_array($town) ? implode(', ', $town) : $town; ?></div>

                      <?php foreach ($additional as $addr) {

                          $extra_town = !empty($addr['additional_address_town']) && is_string($addr['additional_address_town']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_town']))) : null;

                          ?>

                        <div class="list-item"><?php echo $extra_town ?? '—'; ?></div>

                      <?php } ?>

                  </div>

                  <div class="funeral-homes-table__cell column-map"><?php echo $map_html; ?></div>

                  <div class="funeral-homes-table__cell column-status">

                      <?php echo $status_html; ?>

                  </div>

                  <div class="funeral-homes-table__cell column-type"><?php echo $type_display; ?></div>

                  <div class="funeral-homes-table__cell column-date is--date">
                    <span class="date--list"><?php echo $data_date; ?></span>
                    <span class="date--grid"><?php echo get_the_date('j F Y', $post_id); ?></span>
                  </div>

                  <div class="funeral-homes-table__cell actions">

                      <?php

                      // Check if user is regular registered user and set appropriate edit URL

                      $user = wp_get_current_user();

                      $edit_url = '';



                      if (is_user_logged_in() && !in_array('administrator', $user->roles) && !in_array('editor', $user->roles) && !in_array('author', $user->roles) && !in_array('funeral_director', $user->roles)) {

                          // Regular registered user - use profile URL

                          $edit_url = add_query_arg('id', $post_id, site_url('/profile-family-notices/edit'));

                      } else {

                          // Admin/Editor/Author or non-registered - use funeral director URL

                          $edit_url = add_query_arg('id', $post_id, site_url('/funeral-director/family-notices/edit/'));

                      }

                      ?>

                    <a href="<?php echo esc_url($edit_url); ?>"

                       class="favorite-edit"

                       data-index="<?php echo esc_attr($index); ?>"

                       data-tippy-content="Edit">

                      Edit

                    </a>

                    <button type="button" class="favorite-delete" data-id="<?php echo esc_attr($post_id); ?>" data-tippy-content="Delete" data-type="link">Delete</button>

                  </div>

                  <div class="funeral-homes-table__cell column-residence is--residence">

                    <ul>

                      <li>

                          <?php if ($town && $town !== '—') {

                              echo esc_html($town) . ', ';

                          }

                          echo esc_html($county); ?>

                      </li>

                        <?php foreach ($additional as $addr) {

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

        });

      </script>



        <?php

    } else {

        echo !empty($search_query)

            ? do_shortcode('[breakdance_block blockId=4755]')

            : do_shortcode('[breakdance_block blockId=4751]');

    }



   
    ?>
    <script>

    document.addEventListener('DOMContentLoaded', function() {

        localStorage.removeItem('dn_current_page');
        localStorage.removeItem('dn_per_page');
        
        const originalGetItem = localStorage.getItem;
        const originalSetItem = localStorage.setItem;
        
        localStorage.getItem = function(key) {
            if (key === 'dn_current_page' || key === 'dn_per_page') {
                return null; 
            }
            return originalGetItem.call(this, key);
        };
        
        localStorage.setItem = function(key, value) {
            if (key === 'dn_current_page' || key === 'dn_per_page') {
                return;
            }
            return originalSetItem.call(this, key, value);
        };
    });
    </script>
    <?php



    return ob_get_clean();

}

add_shortcode('family_notice_create', 'family_notice_create_shortcode_v2');



// delete

add_action('wp_ajax_bulk_delete_family_notices', 'bulk_delete_family_notices_callback');



function bulk_delete_family_notices_callback() {

    $post_ids = isset($_POST['post_ids']) ? (array) $_POST['post_ids'] : [];

    if (empty($post_ids)) {

        wp_send_json_error('No posts selected');

    }



    $current_user_id = get_current_user_id();

    $user_hash = isset($_COOKIE['user_hash']) ? sanitize_text_field($_COOKIE['user_hash']) : '';

    $is_admin = $current_user_id && (current_user_can('administrator') || current_user_can('funeral_director'));

    foreach ($post_ids as $post_id) {

        $post_id = absint($post_id);

        $post = get_post($post_id);

        

        if (!$post || $post->post_type !== 'family-notices') {

            continue;

        }
        
        if ($is_admin) {

            wp_delete_post($post_id, true);

            continue;

        }



        $post_user_id = get_post_meta($post_id, '_user_id', true);

        $post_user_hash = get_post_meta($post_id, '_user_hash', true);



        if (($current_user_id && $post_user_id && $current_user_id === (int)$post_user_id) ||

            ($user_hash && $post_user_hash && $user_hash === $post_user_hash)) {

            wp_delete_post($post_id, true);

        }

    }



    wp_send_json_success('Posts deleted');

}







// === AJAX: Get family notice fields for edit form ===

add_action('wp_ajax_get_family_notice_fields', function () {

    $post_id = absint($_POST['post_id'] ?? 0);



    if (!$post_id || get_post_type($post_id) !== 'family-notices') {

        wp_send_json_error('Invalid post ID');

    }



    $post = get_post($post_id);

    $date_raw = $post ? date('j F Y', strtotime($post->post_date)) : '';

    $date_formatted = '';

    if ($timestamp = strtotime($date_raw)) {

        $date_formatted = date('j F Y', $timestamp);

    }



    $additional         = get_field('additional_address', $post_id);

    $additional_churches = get_field('additional_churches', $post_id);

    $gallery            = get_field('gallery', $post_id);



    $response = [

        'deceasedFirstName' => get_field('name', $post_id),

        'deceasedSurname'   => get_field('surname', $post_id),

        'deceasedNee'       => get_field('nee', $post_id),

        'select_town'       => get_field('select-town', $post_id),

        

        'select_church_county'   => get_field('select_church_county',   $post_id),

        'select_church_category' => get_field('select_church_category', $post_id),

        'select_church'          => get_field('select_church',          $post_id),

        

        'date_of_death'     => $date_formatted,

        'gallery_code'      => get_field('gallery_code', $post_id),

        'content'           => get_field('content', $post_id),

        'notice_type'       => get_field('notice_type', $post_id),
        
        'selected_notice_type_id' => get_field('selected_notice_type_id', $post_id),

        'publication_from'  => get_field('publication_from', $post_id) ? date('d.m.Y', strtotime(get_field('publication_from', $post_id))) : '',

        'publication_to'    => get_field('publication_to', $post_id) ? date('d.m.Y', strtotime(get_field('publication_to', $post_id))) : '',

        'notice_title'      => get_the_title($post_id),

        'gallery'           => [],

        'additional_address'   => [],

        'additional_churches'  => [],

    ];



    if (is_array($gallery)) {

        foreach ($gallery as $image_id) {

            if ($url = wp_get_attachment_url($image_id)) {

                $response['gallery'][] = [

                    'ID'   => $image_id,

                    'id'   => $image_id,

                    'url'  => $url,

                    'name' => basename($url),

                ];

            }

        }

    }



    if (is_array($additional)) {

        foreach ($additional as $row) {

            $response['additional_address'][] = [

                'county' => $row['additional_address_county'] ?? '',

                'town'   => $row['additional_address_town']  ?? '',

            ];

        }

    }



    if (is_array($additional_churches)) {

        foreach ($additional_churches as $row) {

            $response['additional_churches'][] = [

                'county'   => $row['additional_select_church_county']   ?? '',

                'category' => $row['additional_select_church_category'] ?? '',

                'church'   => $row['additional_select_church']          ?? '',

            ];

        }

    }



    wp_send_json_success($response);

});



add_action('admin_post_update_family_notice', function () {

    $post_id = absint($_POST['post_id'] ?? 0);

    if (!$post_id || get_post_type($post_id) !== 'family-notices') return;



    $status = get_post_status($post_id);

    $user   = wp_get_current_user();

    $role   = $user && !empty($user->roles) ? $user->roles[0] : 'guest';



    // Разрешаем редактирование publish только администратору

    if ($status === 'publish' && !in_array($role, ['administrator'], true)) {

        wp_die(__('Editing is not permitted for published notices.', 'your-textdomain'), '', ['response' => 403]);

    }

}, 0);



// Привязываем к AJAX и к admin-post.php (для залогиненных и гостей)

add_action('wp_ajax_update_family_notice',        'my_update_family_notice_handler');

add_action('wp_ajax_nopriv_update_family_notice', 'my_update_family_notice_handler');

add_action('admin_post_update_family_notice',     'my_update_family_notice_handler');

add_action('admin_post_nopriv_update_family_notice', 'my_update_family_notice_handler');



function my_update_family_notice_handler() {

    // 1) Безопасность

    if (

        empty($_POST['family_notice_edit_nonce']) ||

        !wp_verify_nonce($_POST['family_notice_edit_nonce'], 'family_notice_edit_action')

    ) {

        

        wp_die('Unauthorized', '', ['response' => 403]);

    }



    // 2) Идентификатор поста и права

    $post_id = absint($_POST['post_id'] ?? 0);



    if ($post_id) {

        $post = get_post($post_id);

        if (!$post || get_post_type($post_id) !== 'family-notices') {

            wp_die('Invalid post ID', '', ['response' => 400]);

        }

        $current_user_id = get_current_user_id();

        $post_author_id  = (int) $post->post_author;



        if (!current_user_can('edit_posts') && $current_user_id !== $post_author_id) {

            wp_die('Unauthorized', '', ['response' => 403]);

        }



        // Запрет редактирования для pending/publish/payment (кроме админа)

        $current_status = get_post_status($post_id);

        if (in_array($current_status, ['pending','publish'], true) && ! current_user_can('manage_options')) {

            wp_send_json_error([

                'message' => 'This notice cannot be edited in its current status.',

                'status'  => $current_status,

                'code'    => 'editing_forbidden',

            ], 403);

        }

    } else {

        if (!current_user_can('edit_posts') && !current_user_can('subscriber')) {

            wp_die('Unauthorized', '', ['response' => 403]);

        }

    }



    $mode    = sanitize_text_field($_POST['mode'] ?? 'draft');

    $is_ajax = defined('DOING_AJAX') && DOING_AJAX;

    

    if ($post_id) {

    $current_status = get_post_status($post_id);

    if ($mode === 'publish' && in_array($current_status, ['pending','publish'], true) && ! current_user_can('manage_options')) {

        wp_send_json_error([

            'message' => 'Cannot publish while notice is in payment/pending/publish.',

            'status'  => $current_status,

            'code'    => 'publish_locked',

        ], 409);

    }

}



    $update = [

        'ID'           => $post_id,

        'post_content' => wp_kses_post($_POST['content'] ?? ''),

    ];

    $result = wp_update_post($update, true);

    if (is_wp_error($result)) {

        wp_die($result->get_error_message(), '', ['response' => 500]);

    }



    // 5) Даты публикации (нормализация формата)

    $raw_from = sanitize_text_field($_POST['publication_from'] ?? '');

    $raw_to   = sanitize_text_field($_POST['publication_to']   ?? '');



    if ($dt = DateTime::createFromFormat('d.m.Y', $raw_from)) {

        $publication_from = $dt->format('Y-m-d');

    } else {

        $publication_from = $raw_from;

    }



    if ($dt = DateTime::createFromFormat('d.m.Y', $raw_to)) {

        $publication_to = $dt->format('Y-m-d');

    } else {

        $publication_to = $raw_to;

    }



    // 6) ACF и медиа

    if (function_exists('update_field')) {

        // Поля ACF

        if (!empty($_POST['date_of_death'])) {

            $dt = DateTime::createFromFormat('d.m.Y', sanitize_text_field($_POST['date_of_death']));

            update_field('date_of_death', $dt ? $dt->format('Y-m-d') : sanitize_text_field($_POST['date_of_death']), $post_id);

        }

        if ($publication_from !== '') {

            update_field('publication_from', $publication_from, $post_id);

        }

        if ($publication_to !== '') {

            update_field('publication_to', $publication_to, $post_id);

        }

        update_field('content',      wp_kses_post($_POST['content'] ?? ''), $post_id);

        update_field('gallery_code', sanitize_text_field($_POST['gallery_code'] ?? ''), $post_id);

        if (isset($_POST['selected_notice_type_id']) && !empty($_POST['selected_notice_type_id'])) {
            update_field('selected_notice_type_id', intval($_POST['selected_notice_type_id']), $post_id);
        }

        // Главное изображение

        $main_photo_unchanged = isset($_POST['main_photo_unchanged']) && $_POST['main_photo_unchanged'] === '1';

        if (!$main_photo_unchanged && !empty($_FILES['main_photo']['name'])) {

            require_once ABSPATH . 'wp-admin/includes/file.php';

            require_once ABSPATH . 'wp-admin/includes/media.php';

            require_once ABSPATH . 'wp-admin/includes/image.php';



            // Map standard library images (avoid duplicates like in DN)

            $skip_main_upload = false;

            $uploaded_name = $_FILES['main_photo']['name'] ?? '';

            if ($uploaded_name) {

                $library_image_ids = [6765, 6748, 87857, 87856, 87855, 87854, 87853];

                $library_image_urls = [];

                foreach ($library_image_ids as $lib_id) {

                    $url = wp_get_attachment_url($lib_id);

                    if ($url) {

                        $library_image_urls[$lib_id] = $url;

                    }

                }

                $uploaded_basename = pathinfo($uploaded_name, PATHINFO_FILENAME);

                foreach ($library_image_urls as $lib_id => $library_url) {

                    $library_basename = pathinfo($library_url, PATHINFO_FILENAME);

                    if ($uploaded_basename === $library_basename) {

                        update_field('image', [

                            'ID'  => $lib_id,

                            'url' => $library_url,

                        ], $post_id);

                        $skip_main_upload = true;

                        break;

                    }

                }

            }



            if (!$skip_main_upload) {

                // Try to find an existing attachment by file basename across media library

                $matched_existing = null;

                if ($uploaded_name) {

                    $basename = wp_basename($uploaded_name);

                    $existing = get_posts([

                        'post_type'      => 'attachment',

                        'post_status'    => 'inherit',

                        'posts_per_page' => 1,

                        'fields'         => 'ids',

                        'meta_query'     => [[

                            'key'     => '_wp_attached_file',

                            'value'   => $basename,

                            'compare' => 'LIKE',

                        ]],

                    ]);

                    if (!empty($existing)) {

                        $matched_existing = (int) $existing[0];

                    }

                }



                if ($matched_existing) {

                    update_field('image', [

                        'ID'  => $matched_existing,

                        'url' => wp_get_attachment_url($matched_existing),

                    ], $post_id);

                } else {

                    $attachment_id = media_handle_upload('main_photo', $post_id);

                    if (!is_wp_error($attachment_id)) {

                        update_field('image', [

                            'ID'  => $attachment_id,

                            'url' => wp_get_attachment_url($attachment_id),

                        ], $post_id);

                    }

                }

            }

        } elseif (!empty($_POST['main_photo_library_id'])) {

            $attachment_id = absint($_POST['main_photo_library_id']);

            if (get_post_type($attachment_id) === 'attachment') {

                update_field('image', [

                    'ID'  => $attachment_id,

                    'url' => wp_get_attachment_url($attachment_id),

                ], $post_id);

            }

        }



        // Галерея: либо загрузка файлов, либо выбор из медиатеки

        $gallery_unchanged = isset($_POST['gallery_unchanged']) && $_POST['gallery_unchanged'] === '1';

        if (!$gallery_unchanged && !empty($_FILES['gallery_photos']['name'][0])) {

            require_once ABSPATH . 'wp-admin/includes/file.php';

            require_once ABSPATH . 'wp-admin/includes/media.php';

            require_once ABSPATH . 'wp-admin/includes/image.php';



            // Получаем существующие вложения галереи, чтобы не создавать дубликаты

            $existing_ids = get_field('gallery', $post_id);

            if (!is_array($existing_ids)) {

                $existing_ids = $existing_ids ? [$existing_ids] : [];

            }

            $existing_ids = array_values(array_filter(array_map('absint', $existing_ids)));



            $hash_to_id = [];

            foreach ($existing_ids as $eid) {

                $path = get_attached_file($eid);

                if ($path && file_exists($path)) {

                    $hash = @md5_file($path);

                    if ($hash) $hash_to_id[$hash] = $eid;

                }

            }



            $final_ids = [];

            foreach ($_FILES['gallery_photos']['name'] as $i => $name) {

                if (empty($name)) continue;

                $tmp = $_FILES['gallery_photos']['tmp_name'][$i] ?? '';

                $hash = ($tmp && file_exists($tmp)) ? @md5_file($tmp) : '';



                if ($hash && isset($hash_to_id[$hash])) {

                    // Уже есть такое изображение — переиспользуем его ID, не загружаем заново

                    $final_ids[] = (int) $hash_to_id[$hash];

                    continue;

                }

                $file_array = [

                    'name'     => $_FILES['gallery_photos']['name'][$i],

                    'type'     => $_FILES['gallery_photos']['type'][$i],

                    'tmp_name' => $_FILES['gallery_photos']['tmp_name'][$i],

                    'error'    => $_FILES['gallery_photos']['error'][$i],

                    'size'     => $_FILES['gallery_photos']['size'][$i],

                ];

                $attachment_id = media_handle_sideload($file_array, $post_id);

                if (!is_wp_error($attachment_id)) {

                    $final_ids[] = (int) $attachment_id;

                }

            }

            // Убираем возможные повторы и сохраняем только ID вложений

            $final_ids = array_values(array_unique($final_ids));

            update_field('gallery', $final_ids, $post_id);

        } elseif (isset($_POST['gallery_library_ids'])) {

            // принимаем и CSV-строку, и массив

            $raw = $_POST['gallery_library_ids'];

            $ids = is_array($raw) ? $raw : explode(',', (string)$raw);

            $ids = array_values(array_unique(array_filter(array_map('absint', $ids))));

            if ($ids) {

                update_field('gallery', $ids, $post_id);

            }

        }



        // Save church fields only if explicitly provided to avoid unintended defaults
        if (array_key_exists('select_church_county', $_POST)) {
            update_field('select_church_county', sanitize_text_field($_POST['select_church_county']), $post_id);
        }

        if ( isset($_POST['select_church_category']) && ! empty($_POST['select_church_category']) ) {
            update_field('select_church_category', sanitize_text_field($_POST['select_church_category']), $post_id);
        }

        if ( isset($_POST['select_church']) && ! empty($_POST['select_church']) ) {
            update_field('select_church', sanitize_text_field($_POST['select_church']), $post_id);
        }


        // Повторно создаём rows (чистим и заполняем)

        update_field('additional_churches', [], $post_id);

        if (!empty($_POST['additional_churches']) && is_array($_POST['additional_churches'])) {

            foreach ($_POST['additional_churches'] as $row) {

                $county   = sanitize_text_field($row['county']   ?? '');

                $category = sanitize_text_field($row['category'] ?? '');

                $church   = sanitize_text_field($row['church']   ?? '');

                if ($county || $category || $church) {

                    add_row('additional_churches', [

                        'additional_select_church_county'   => $county,

                        'additional_select_church_category' => $category,

                        'additional_select_church'          => $church,

                    ], $post_id);

                }

            }

        }

    }



    // 7) Валидация диапазона дат

    if ($publication_from && $publication_to) {

        if (strtotime($publication_to) < strtotime($publication_from)) {

            wp_die('Publication end date cannot be earlier than start date.', '', ['response' => 400]);

        }

    }



    // 8) Публикация: СТРОГО после сохранения всех данных

    $is_fd_or_admin = current_user_can('manage_options')

        || current_user_can('funeral_director')

        || in_array('funeral_director', (array) wp_get_current_user()->roles, true);



    if ($mode === 'publish') {

        if ($is_fd_or_admin) {

            $curr = get_post($post_id);

            $expected = sanitize_title($curr->post_title) . '-' . $post_id;

            if ($curr->post_name !== $expected) {

                wp_update_post(['ID' => $post_id, 'post_name' => $expected]);

            }

            

            // Публикация без оплаты

            update_post_meta($post_id, '_is_paid', 'yes');

            

            $new_status = get_family_notice_status_by_dates($publication_from, $publication_to); // publish|pending|overdue



            if (!in_array($new_status, ['publish','pending','overdue'], true)) {

                wp_send_json_error([

                    'message' => 'Invalid or missing publication dates.',

                    'code'    => 'bad_dates',

                ], 400);

            }



            // If republishing an overdue notice, update the post date to current time

            $current_status = get_post_status($post_id);

            $update_data = ['ID' => $post_id, 'post_status' => $new_status];

            

            if ($current_status === 'overdue') {

                $update_data['post_date'] = current_time('mysql');

                $update_data['post_date_gmt'] = current_time('mysql', 1);

            }

            

            wp_update_post($update_data);



            wp_send_json_success([

                'status'   => $new_status,

                'redirect' => (current_user_can('funeral_director') || in_array('funeral_director', (array) wp_get_current_user()->roles, true))

                    ? home_url('/funeral-director/family-notices/?updated=1')

                    : home_url('/profile-family-notices/?updated=1'),

            ]);

            return;

        } else {

            // Пользователь — перевод в PAYMENT + nonce на старт оплаты

            $curr = get_post($post_id);

            $expected = sanitize_title($curr->post_title) . '-' . $post_id;

            if ($curr->post_name !== $expected) {

                wp_update_post(['ID' => $post_id, 'post_name' => $expected]);

            }

            update_post_meta($post_id, '_is_paid', 'no');

            wp_update_post(['ID' => $post_id, 'post_status' => 'payment']);

            

            // Устанавливаем время начала оплаты и TTL

            update_post_meta($post_id, '_payment_started_at', current_time('timestamp'));

            $ttl = apply_filters('family_notice_payment_ttl', 30 * MINUTE_IN_SECONDS);

            update_post_meta($post_id, '_payment_ttl', $ttl);

            
            wp_schedule_single_event(time() + $ttl, 'family_notice_payment_expired', [$post_id]);


            

            wp_send_json_success([

                'status'        => 'payment',

                'payment_nonce' => wp_create_nonce('notice_payment_' . $post_id),

            ]);

            return;

        }

    }



   // 9) Preview

    if ($is_ajax && $mode === 'preview') {

        $post = get_post($post_id);

        

        // For draft posts, use the special URL format with post_type and p parameters

        if ($post->post_status === 'draft') {

            $preview_link = add_query_arg([

                'post_type' => 'family-notices',

                'p' => $post_id,

                'table' => 'true'

            ], home_url());

        } else {

            $slug = $post->post_name ?: sanitize_title($post->post_title);

            $preview_link = home_url("/family-notices/{$slug}/?table=true");

        }

        

        wp_send_json_success(['preview_link' => $preview_link]);

        return;

    }



    if (!$is_ajax && $mode === 'preview') {

        $post = get_post($post_id);

        

        // For draft posts, use the special URL format with post_type and p parameters

        if ($post->post_status === 'draft') {

            $preview_link = add_query_arg([

                'post_type' => 'family-notices',

                'p' => $post_id,

                'table' => 'true'

            ], home_url());

        } else {

            if (empty($post->post_name)) {

                wp_update_post([

                    'ID'        => $post_id,

                    'post_name' => sanitize_title($post->post_title),

                ]);

                $post = get_post($post_id);

            }

            $slug = $post->post_name;

            $preview_link = home_url("/family-notices/{$slug}/?table=true");

        }

        

        wp_redirect($preview_link);

        exit;

    }



    // 10) Завершение для draft (AJAX/обычный сабмит)

    if ($is_ajax) {

        // Если это новый пост и пользователь не funeral director, переводим в draft

        if ($post_id && !$is_fd_or_admin) {

            wp_update_post(['ID' => $post_id, 'post_status' => 'draft']);

        }

        wp_send_json_success(['post_id' => $post_id]);

        return;

    }



    // Определяем правильный URL для перенаправления в зависимости от роли пользователя

    $user_roles = wp_get_current_user()->roles;

    $is_funeral_director = in_array('funeral_director', $user_roles, true);

    $is_administrator = in_array('administrator', $user_roles, true);

    

    if ($is_funeral_director || $is_administrator) {

        $redirect_url = home_url('/funeral-director/family-notices/?updated=1');

    } else {

        $redirect_url = home_url('/profile-family-notices/?updated=1');

    }

    

    // Проверяем, что URL существует и доступен

    if (wp_http_validate_url($redirect_url)) {

        wp_redirect($redirect_url);

        exit;

    } else {

        // Fallback на главную страницу

        wp_redirect(home_url());

        exit;

    }

}







// family notice listing

function family_notice_listing_shortcode() {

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

                <button class="sort-button" data-sort="type" data-state="default">Type</button>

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

                     // ACF: notice_type

                    $notice_type = get_field('notice_type', $post_id);

                    $type_display = $notice_type ? esc_html($notice_type) : '—';

                    

                    // Normalize type values for data-type attribute

                    $data_type = '';

                    if ($notice_type) {

                        // Map display names to filter values

                        $type_mapping = [

                            'Memorial Mass' => 'memorial-mass',

                            'Memorial Service' => 'memorial-service',

                            'Birthday Memorial' => 'birthday-memorial',

                            'Anniversary' => 'anniversary',

                            'Acknowledgement' => 'acknowledgement',

                            'Month\'s Mind' => 'months-mind'

                        ];

                        $data_type = isset($type_mapping[$notice_type]) ? $type_mapping[$notice_type] : strtolower(str_replace([' ', '\''], ['-', ''], $notice_type));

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



                    if ($status === 'time') {

                        $tooltip = get_field('time_badge', 'option');

                        $icon_html = '<span class="death-notice__icon is--time" data-tippy-content="' . esc_attr($tooltip ?: 'Time has changed') . '"></span>';

                    } elseif ($status === 'arrangement') {

                        $tooltip = get_field('warning_badge', 'option');

                        $icon_html = '<span class="death-notice__icon is--arrange" data-tippy-content="' . esc_attr($tooltip ?: 'Arrangements have changed') . '"></span>';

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

                                <div class="funeral-homes-table__cell"><?php echo $type_display; ?></div>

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

                                                    $extra_town = !empty($addr['additional_address_town']) && is_string($addr['additional_address_town']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_town']))) : '';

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

                        <div class="funeral-homes-table__row"    data-type="<?php echo esc_attr($data_type); ?>" data-sort-type="<?php echo esc_attr($data_type); ?>">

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

                            <div class="funeral-homes-table__cell"><?php echo $county; ?></div>

                            <div class="funeral-homes-table__cell"><?php echo $town; ?></div>

                            <div class="funeral-homes-table__cell"><?php echo $type_display; ?></div>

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

add_shortcode('family_notice_listing', 'family_notice_listing_shortcode');





function death_notice_listing_in_family_notice_shortcode() {

    $search_query = isset($_GET['_statistic_search']) ? sanitize_text_field($_GET['_statistic_search']) : '';



    $args = [

        'post_type'      => 'death-notices',

        'post_status'    => ['publish'],

        'orderby'        => 'post_date',

        'order'          => 'DESC',

        'facetwp'        => true,

        'posts_per_page' => -1

    ];



    // If user is funeral_director, show only their own notices

    if (is_user_logged_in() && (current_user_can('funeral_director') || in_array('funeral_director', (array) wp_get_current_user()->roles, true))) {

        $args['author'] = get_current_user_id();

    }



    $query = new WP_Query($args);

    ob_start();



    if ($query->have_posts()) {

        ?>

        <div class="funeral-homes-table facetwp-facet facetwp-facet-sort_table facetwp-type-sort hidden">

            <div class="funeral-homes-table__header facetwp-sort-radio">

                <div class="funeral-homes-table__cell"><button class="sort-button" data-sort="name" data-state="default">Name</button></div>

                <div class="funeral-homes-table__cell"><button class="sort-button" data-sort="county" data-state="default">County</button></div>

                <div class="funeral-homes-table__cell"><button class="sort-button" data-sort="town" data-state="default">Town</button></div>

                <div class="funeral-homes-table__cell"><button class="sort-button" data-sort="publish" data-state="default">Published</button></div>

                <div class="funeral-homes-table__cell"></div>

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

                    $residence = get_field('residence_location', $post_id);

                    $date_grid = get_the_date('j F Y', $post_id);

                    $date_list = get_the_date('d.m.Y', $post_id);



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

                    $all_counties = array_unique(array_filter($all_counties, fn($v) => $v !== '—'));

                    $all_towns = array_unique(array_filter($all_towns, fn($v) => $v !== '—'));



                    if ($additional_addresses && is_array($additional_addresses) && count($additional_addresses) > 0) {

                        ?>

                        <div class="funeral-homes-table__row has-extra-addresses" data-post-id="<?php echo esc_attr($post_id); ?>" data-all-counties="<?php echo esc_attr(implode(',', $all_counties)); ?>" data-all-towns="<?php echo esc_attr(implode(',', $all_towns)); ?>">

                            <div class="funeral-homes-table__row--inner main-address-row">

                                <a href="<?php echo esc_url(get_permalink($post_id)); ?>" class="funeral-homes-table__cell death-notice__link<?php echo $has_icon ? ' with-icon' : ''; ?>">

                                    <div class="death-notice__name">

                                        <?php

                                        $image = get_field('image', $post_id);

                                        if (!empty($image)) {

                                            echo '<img src="' . esc_url($image['sizes']['thumbnail']) . '" alt="' . esc_attr(get_the_title()) . '" class="death-notice__image is--image">';

                                        } else {

                                            echo '<div class="death-notice__placeholder"></div>';

                                        }

                                        ?>

                                        <span class="is--name"><?php the_title(); ?></span>

                                    </div>

                                    <?php echo $icon_html; ?>

                                </a>

                                <div class="funeral-homes-table__cell is--county"><?php echo is_array($county) ? implode(', ', $county) : $county; ?></div>

                                <div class="funeral-homes-table__cell"><?php echo $town; ?></div>

                                <div class="funeral-homes-table__cell is--date">

                                    <span class="date--list"><?php echo $date_list; ?></span>

                                    <span class="date--grid notice__date--full"><?php echo $date_grid; ?></span>

                                </div>

                                <div class="funeral-homes-table__cell is--actions">

                                    <a href="<?php echo esc_url(add_query_arg('table', 'true', get_permalink($post_id))); ?>" target="_blank" class="death-notice__preview-btn breakdance-link button-atom button-atom--secondary bde-button__button is--link" data-id="<?php echo esc_attr($post_id); ?>">Preview</a>

                                    <a type="button" class="death-notice__select-btn breakdance-link button-atom button-atom--primary bde-button__button" data-id="<?php echo esc_attr($post_id); ?>">Select</a>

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

                                        <div class="funeral-homes-table__cell is--county"><?php echo is_array($extra_county) ? implode(', ', $extra_county) : $extra_county; ?></div>

                                        <div class="funeral-homes-table__cell"><?php echo $extra_town ? $extra_town : '—'; ?></div>

                                        <div class="funeral-homes-table__cell is--date"></div>

                                        <div class="funeral-homes-table__cell is--actions"></div>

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

                            data-post-id="<?php echo esc_attr($post_id); ?>"

                            data-all-counties="<?php echo esc_attr(implode(',', $all_counties)); ?>"

                            data-all-towns="<?php echo esc_attr(implode(',', $all_towns)); ?>">

                            <a href="<?php echo esc_url(get_permalink($post_id)); ?>" class="funeral-homes-table__cell death-notice__link<?php echo $has_icon ? ' with-icon' : ''; ?>">

                                <div class="death-notice__name">

                                    <?php

                                    $image = get_field('image', $post_id);

                                    if (!empty($image)) {

                                        echo '<img src="' . esc_url($image['sizes']['thumbnail']) . '" alt="' . esc_attr(get_the_title()) . '" class="death-notice__image is--image">';

                                    } else {

                                        echo '<div class="death-notice__placeholder"></div>';

                                    }

                                    ?>

                                    <span class="is--name"><?php the_title(); ?></span>

                                </div>

                                <?php echo $icon_html; ?>

                            </a>

                            <div class="funeral-homes-table__cell is--county"><?php echo $county; ?></div>

                            <div class="funeral-homes-table__cell"><?php echo $town; ?></div>

                            <div class="funeral-homes-table__cell is--date">

                                <span class="date--list"><?php echo $date_list; ?></span>

                                <span class="date--grid notice__date--full"><?php echo $date_grid; ?></span>

                            </div>

                            <div class="funeral-homes-table__cell is--actions">

                                <a href="<?php echo esc_url(add_query_arg('table', 'true', get_permalink($post_id))); ?>" target="_blank" class="death-notice__preview-btn breakdance-link button-atom button-atom--secondary bde-button__button is--link" data-id="<?php echo esc_attr($post_id); ?>">Preview</a>

                                <a type="button" class="death-notice__select-btn breakdance-link button-atom button-atom--primary bde-button__button" data-id="<?php echo esc_attr($post_id); ?>">Select</a>

                            </div>

                        </div>

                        <?php

                    }

                }

                wp_reset_postdata();

                ?>

            </div>

        </div>

    </div>



        <div class="facetwp-pagination-controls hidden">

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

        localStorage.removeItem('dn_current_page');
        localStorage.removeItem('dn_per_page');
        

        const originalGetItem = localStorage.getItem;
        const originalSetItem = localStorage.setItem;
        
        localStorage.getItem = function(key) {
            if (key === 'dn_current_page' || key === 'dn_per_page') {
                return null;
            }
            return originalGetItem.call(this, key);
        };
        

        localStorage.setItem = function(key, value) {
            if (key === 'dn_current_page' || key === 'dn_per_page') {
                return;
            }
            return originalSetItem.call(this, key, value);
        };
    });
    </script>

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

            btn.innerHTML = anyHidden ? '\u25B2' : '\u25BC';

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



    return ob_get_clean();

}

function death_notice_listing_in_family_notice_shortcode_v2() {

    $search_query = isset($_GET['_statistic_search']) ? sanitize_text_field($_GET['_statistic_search']) : '';



    $args = [

        'post_type'      => 'death-notices',

        'post_status'    => ['publish'],

        'orderby'        => 'post_date',

        'order'          => 'DESC',

        'facetwp'        => true,

        'posts_per_page' => -1

    ];



    // If user is funeral_director, show only their own notices

    if (is_user_logged_in() && (current_user_can('funeral_director') || in_array('funeral_director', (array) wp_get_current_user()->roles, true))) {

        $args['author'] = get_current_user_id();

    }



    $query = new WP_Query($args);

    ob_start();



    if ($query->have_posts()) {

        ?>

      <div class="funeral-homes-table facetwp-facet facetwp-facet-sort_table facetwp-type-sort hidden">

        <div class="funeral-homes-table__header facetwp-sort-radio">

          <div class="funeral-homes-table__cell"><button class="sort-button" data-sort="name" data-state="default">Name</button></div>

          <div class="funeral-homes-table__cell"><button class="sort-button" data-sort="county" data-state="default">County</button></div>

          <div class="funeral-homes-table__cell"><button class="sort-button" data-sort="town" data-state="default">Town</button></div>

          <div class="funeral-homes-table__cell"><button class="sort-button" data-sort="publish" data-state="default">Published</button></div>

          <div class="funeral-homes-table__cell"></div>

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

                  $residence = get_field('residence_location', $post_id);

                  $date_grid = get_the_date('j F Y', $post_id);

                  $date_list = get_the_date('d.m.Y', $post_id);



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



                  $additional_addresses = get_field('additional_address', $post_id);

                  if (!$additional_addresses || !is_array($additional_addresses)) {

                      $additional_addresses = [];

                  }

                  $all_counties = [$county];

                  $all_towns = [$town];



                  foreach ($additional_addresses as $addr) {

                      if (!empty($addr['additional_address_county'])) {

                          $all_counties[] = esc_html(is_string($addr['additional_address_county']) ? ucwords(str_replace('-', ' ', $addr['additional_address_county'])) : $addr['additional_address_county']);

                      }

                      if (!empty($addr['additional_address_town'])) {

                          $all_towns[] = esc_html(is_string($addr['additional_address_town']) ? ucwords(str_replace('-', ' ', $addr['additional_address_town'])) : $addr['additional_address_town']);

                      }

                  }

                  $all_counties = array_unique(array_filter($all_counties, fn($v) => $v !== '—'));

                  $all_towns = array_unique(array_filter($all_towns, fn($v) => $v !== '—'));



                  ?>

                <div class="funeral-homes-table__row <?php if (count($additional_addresses) > 0) { echo 'has-addresses';} ?>"

                     data-post-id="<?php echo esc_attr($post_id); ?>"

                     data-all_counties="<?php echo esc_attr(implode(',', $all_counties)); ?>"

                     data-all_towns="<?php echo esc_attr(implode(',', $all_towns)); ?>">

                  <a href="<?php echo esc_url(get_permalink($post_id)); ?>" class="funeral-homes-table__cell death-notice__link<?php echo $has_icon ? ' with-icon' : ''; ?>">

                    <div class="death-notice__name">

                        <?php

                        $image = get_field('image', $post_id);

                        if (!empty($image)) {

                            echo '<img src="' . esc_url($image['sizes']['thumbnail']) . '" alt="' . esc_attr(get_the_title()) . '" class="death-notice__image is--image">';

                        } else {

                            echo '<div class="death-notice__placeholder"></div>';

                        }

                        ?>

                      <span class="is--name"><?php the_title(); ?></span>

                    </div>

                      <?php echo $icon_html; ?>

                  </a>

                  <div class="funeral-homes-table__cell is--county">

                    <div class="list-item"><?php echo is_array($county) ? implode(', ', $county) : $county; ?></div>

                      <?php foreach ($additional_addresses as $addr) {

                          $extra_county = !empty($addr['additional_address_county']) && is_string($addr['additional_address_county']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_county']))) : '';

                      ?>

                        <div class="list-item"><?php echo $extra_county; ?></div>

                      <?php } ?>

                  </div>

                  <div class="funeral-homes-table__cell">

                    <div class="list-item"><?php echo is_array($town) ? implode(', ', $town) : $town; ?></div>

                      <?php foreach ($additional_addresses as $addr) {

                          $extra_town = !empty($addr['additional_address_town']) && is_string($addr['additional_address_town']) ? esc_html(ucwords(str_replace('-', ' ', $addr['additional_address_town']))) : null;

                          ?>

                        <div class="list-item"><?php echo $extra_town ?? '—'; ?></div>

                      <?php } ?>

                  </div>

                  <div class="funeral-homes-table__cell is--date">

                    <span class="date--list"><?php echo $date_list; ?></span>

                    <span class="date--grid notice__date--full"><?php echo $date_grid; ?></span>

                  </div>

                  <div class="funeral-homes-table__cell is--actions">

                    <a href="<?php echo esc_url(add_query_arg('table', 'true', get_permalink($post_id))); ?>" target="_blank" class="death-notice__preview-btn breakdance-link button-atom button-atom--secondary bde-button__button is--link" data-id="<?php echo esc_attr($post_id); ?>">Preview</a>

                    <a type="button" class="death-notice__select-btn breakdance-link button-atom button-atom--primary bde-button__button" data-id="<?php echo esc_attr($post_id); ?>">Select</a>

                  </div>

                </div>

                  <?php

              }

              wp_reset_postdata();

              ?>

          </div>

        </div>

      </div>



      <div class="facetwp-pagination-controls hidden">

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

          localStorage.removeItem('dn_current_page');
          localStorage.removeItem('dn_per_page');
          

          const originalGetItem = localStorage.getItem;
          const originalSetItem = localStorage.setItem;
          
          localStorage.getItem = function(key) {
              if (key === 'dn_current_page' || key === 'dn_per_page') {
                  return null;
              }
              return originalGetItem.call(this, key);
          };
          
          localStorage.setItem = function(key, value) {
              if (key === 'dn_current_page' || key === 'dn_per_page') {
                  return;
              }
              return originalSetItem.call(this, key, value);
          };
      });
      </script>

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

              btn.innerHTML = anyHidden ? '\u25B2' : '\u25BC';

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



    return ob_get_clean();

}

add_shortcode('death_notice_listing_in_family_notice', 'death_notice_listing_in_family_notice_shortcode_v2');



add_action('wp_ajax_get_death_notice_image', 'get_death_notice_image');

add_action('wp_ajax_nopriv_get_death_notice_image', 'get_death_notice_image');



function get_death_notice_image() {

    $post_id = intval($_POST['post_id'] ?? 0);

    if (!$post_id) {

        wp_send_json_error(['message' => 'Missing post ID']);

    }



    $image = get_field('image', $post_id);

    if (!empty($image) && !empty($image['url'])) {

        wp_send_json_success(['url' => esc_url_raw($image['url'])]);

    } else {

        wp_send_json_error(['message' => 'Image not found']);

    }

}









// Adding family notice

function create_family_notice() {

    

    if (!isset($_POST['title']) || !isset($_POST['content'])) {

        wp_send_json_error(['message' => 'Missing required fields']);

    }



    $title = sanitize_text_field($_POST['title']);

    $content = wp_kses_post($_POST['content']);

    $death_notice_id = isset($_POST['death_notice_id']) ? intval($_POST['death_notice_id']) : 0;
    
     $selected_notice_type_id = isset($_POST['selected_notice_type_id']) ? intval($_POST['selected_notice_type_id']) : 0;

    $notice_type = isset($_POST['notice_type']) ? sanitize_text_field($_POST['notice_type']) : '';

    $publish_from = isset($_POST['publication_from']) ? sanitize_text_field($_POST['publication_from']) : '';

    $publish_to = isset($_POST['publication_to']) ? sanitize_text_field($_POST['publication_to']) : '';

    $force_draft = isset($_POST['force_draft']) ? sanitize_text_field($_POST['force_draft']) : '';



    // Check if user is funeral director

    $is_funeral_director = false;

    if (is_user_logged_in()) {

        $user = wp_get_current_user();

        $roles = (array) $user->roles;

        if (in_array('funeral_director', $roles) || in_array('administrator', $roles)) {

            $is_funeral_director = true;

        }

    }



    // Determine post status

    $post_status = 'draft';

    if ($force_draft === '1') {

        $post_status = 'draft';

    } elseif ($is_funeral_director) {

        $post_status = get_family_notice_status_by_dates($publish_from, $publish_to);

    }

    

    // Clean up title so it contains only name parts (no location)

    if ($death_notice_id > 0) {

        $dn_surname = get_field('surname', $death_notice_id);

        $dn_name    = get_field('name', $death_notice_id);

        $dn_nee     = get_field('nee', $death_notice_id);



        $clean = trim((string)$dn_surname);



        if (!empty($dn_nee)) {

            $clean .= ' (née ' . trim((string)$dn_nee) . ')';

        }



        if (!empty($dn_name)) {

            $clean .= ', ' . trim((string)$dn_name);

        }



        if (!empty($clean)) {

            $title = $clean;

        }

    } else {

        // Fallback: keep only first two comma-separated parts like "Surname, Name"

        $parts = array_map('trim', explode(',', (string)$title));

        if (count($parts) >= 2) {

            $title = $parts[0] . ', ' . $parts[1];

        }

        $title = trim($title, " ,");

    }



    

    

    $post_data = [

        'post_title'    => $title,

        'post_content'  => '',

        'post_status'   => $post_status,

        'post_type'     => 'family-notices',

    ];



    $post_id = wp_insert_post($post_data);



    if ($post_id) {

        $post_slug = sanitize_title($title) . '-' . $post_id;

        wp_update_post(['ID' => $post_id, 'post_name' => $post_slug]);



        // Save content to ACF field

        update_field('content', $content, $post_id);

        

        // Save notice type to ACF

        if (!empty($notice_type)) {

            update_field('notice_type', $notice_type, $post_id);

        }

        if (!empty($selected_notice_type_id)) {

            update_field('selected_notice_type_id', $selected_notice_type_id, $post_id);

        }
        

        // Save publication dates

        if (!empty($publish_from)) {

            update_field('publication_from', $publish_from, $post_id);

        }

        

        if (!empty($publish_to)) {

            update_field('publication_to', $publish_to, $post_id);

        }

        

        if (!empty($_POST['gallery_code'])) {

            $gallery_code = sanitize_text_field($_POST['gallery_code']);

            update_field('gallery_code', $gallery_code, $post_id);

        }



        // Save church fields

        

        if (!empty($_POST['select_church_county']) && $_POST['select_church_county'] !== 'undefined') {

            update_field('select_church_county', sanitize_text_field($_POST['select_church_county']), $post_id);

        }

        

        if (!empty($_POST['select_church_category']) && $_POST['select_church_category'] !== 'undefined') {

            update_field('select_church_category', sanitize_text_field($_POST['select_church_category']), $post_id);

        }

        

        if (!empty($_POST['select_church']) && $_POST['select_church'] !== 'undefined') {

            update_field('select_church', sanitize_text_field($_POST['select_church']), $post_id);

        }



        // Save additional churches repeater

        update_field('additional_churches', [], $post_id);

        if (isset($_POST['additional_churches']) && is_array($_POST['additional_churches'])) {

            foreach ($_POST['additional_churches'] as $index => $row) {

                

                $county   = sanitize_text_field($row['county'] ?? '');

                $category = sanitize_text_field($row['category'] ?? '');

                $church   = sanitize_text_field($row['church'] ?? '');



                

                if ((empty($county) || $county === 'undefined') && 

                    (empty($category) || $category === 'undefined') && 

                    (empty($church) || $church === 'undefined')) {

                    continue;

                }



                add_row('additional_churches', [

                    'additional_select_church_county'   => $county,

                    'additional_select_church_category' => $category,

                    'additional_select_church'          => $church,

                ], $post_id);

            }

        }



        // Get data from selected notice for ACF fields

        if ($death_notice_id > 0) {

            $date_of_death = get_field('date_of_death', $death_notice_id);

    if (!empty($date_of_death)) {

        update_field('date_of_death', $date_of_death, $post_id);

    }

            $death_notice_name = get_field('name', $death_notice_id);

            $death_notice_surname = get_field('surname', $death_notice_id);

            $death_notice_nee = get_field('nee', $death_notice_id);

            $death_notice_residence_location = get_field('residence_location', $death_notice_id);

            $death_notice_select_county = get_field('select-county', $death_notice_id);

            $death_notice_select_town = get_field('select-town', $death_notice_id);

            $death_notice_address = get_field('address', $death_notice_id);

            $death_notice_eircode = get_field('eircode', $death_notice_id);

            $death_notice_additional_address = get_field('additional_address', $death_notice_id);

            

            // Copy data to new post

            if (!empty($death_notice_name)) {

                update_field('name', $death_notice_name, $post_id);

            }

            if (!empty($death_notice_surname)) {

                update_field('surname', $death_notice_surname, $post_id);

            }

            if (!empty($death_notice_nee)) {

                update_field('nee', $death_notice_nee, $post_id);

            }

            if (!empty($death_notice_residence_location)) {

                update_field('residence_location', $death_notice_residence_location, $post_id);

            }

            if (!empty($death_notice_select_county)) {

                update_field('select-county', $death_notice_select_county, $post_id);

            }

            if (!empty($death_notice_select_town)) {

                update_field('select-town', $death_notice_select_town, $post_id);

            }

            if (!empty($death_notice_address)) {

                update_field('address', $death_notice_address, $post_id);

            }

            if (!empty($death_notice_eircode)) {

                update_field('eircode', $death_notice_eircode, $post_id);

            }

            

            // Save additional_address repeater

            if (!empty($death_notice_additional_address) && is_array($death_notice_additional_address)) {

                update_field('additional_address', [], $post_id);

                foreach ($death_notice_additional_address as $row) {

                    $county = $row['additional_address_county'] ?? '';

                    $town = $row['additional_address_town'] ?? '';

                    

                    if (!empty($county) || !empty($town)) {

                        add_row('additional_address', [

                            'additional_address_county' => $county,

                            'additional_address_town' => $town,

                        ], $post_id);

                    }

                }

            }

            

            // Save relationship with selected notice (on family notice)

            // Use direct meta field since ACF field might not be configured correctly

            $existing_related = get_post_meta($post_id, 'related_family_notices', true);

            

            if (!$existing_related) {

                $existing_related = [];

            } elseif (!is_array($existing_related)) {

                $existing_related = [$existing_related];

            }

            // Prevent duplicates

            if (!in_array($death_notice_id, $existing_related)) {

                $existing_related[] = $death_notice_id;

                update_post_meta($post_id, 'related_family_notices', $existing_related);

            }



            // Attach this family notice to the death notice's related_family_notices field

            $existing_related = get_post_meta($death_notice_id, 'related_family_notices', true);

            

            if (!$existing_related) {

                $existing_related = [];

            } elseif (!is_array($existing_related)) {

                $existing_related = [$existing_related];

            }

            // Prevent duplicates

            if (!in_array($post_id, $existing_related)) {

                $existing_related[] = $post_id;

                update_post_meta($death_notice_id, 'related_family_notices', $existing_related);

            }

        }



        // Process image

        if (!empty($_FILES['image']['name'])) {

            require_once ABSPATH . 'wp-admin/includes/image.php';

            require_once ABSPATH . 'wp-admin/includes/file.php';

            require_once ABSPATH . 'wp-admin/includes/media.php';



            // Map standard library images first (avoid duplicates like in DN)

            $uploaded_name = $_FILES['image']['name'] ?? '';

            if ($uploaded_name) {

                $library_image_ids = [6765, 6748, 87857, 87856, 87855, 87854, 87853];

                $library_image_urls = [];

                foreach ($library_image_ids as $lib_id) {

                    $url = wp_get_attachment_url($lib_id);

                    if ($url) {

                        $library_image_urls[$lib_id] = $url;

                    }

                }

                $uploaded_basename = pathinfo($uploaded_name, PATHINFO_FILENAME);

                foreach ($library_image_urls as $lib_id => $library_url) {

                    $library_basename = pathinfo($library_url, PATHINFO_FILENAME);

                    if ($uploaded_basename === $library_basename) {

                        update_field('image', $lib_id, $post_id);

                        // Already mapped to library image; skip further processing

                        $uploaded_name = '';

                        break;

                    }

                }

            }



            if ($uploaded_name !== '') {

            // Check for duplicate by content hash

            $tmp_file_path = $_FILES['image']['tmp_name'];

            $file_hash = md5_file($tmp_file_path);

            

            $is_duplicate = false;

            $existing_image = get_field('image', $post_id);

            if ($existing_image) {

                $existing_file_path = get_attached_file($existing_image);

                if ($existing_file_path && file_exists($existing_file_path)) {

                    $existing_hash = md5_file($existing_file_path);

                    if ($file_hash === $existing_hash) {

                        $is_duplicate = true;

                    }

                }

            }

            

            if (!$is_duplicate) {

                $attachment_id = media_handle_upload('image', $post_id);

                if (!is_wp_error($attachment_id)) {

                    update_field('image', $attachment_id, $post_id);

                }

            }

            }

        }

        

        // Process gallery

        $gallery_ids = [];

        

        // Get existing gallery files

        $existing_gallery = get_field('gallery', $post_id);

        $existing_attachment_ids = [];

        

        if (is_array($existing_gallery)) {

            $existing_attachment_ids = $existing_gallery;

        }

        

        if (!empty($_FILES['gallery_photos']['name'][0])) {

            require_once ABSPATH . 'wp-admin/includes/image.php';

            require_once ABSPATH . 'wp-admin/includes/file.php';

            require_once ABSPATH . 'wp-admin/includes/media.php';

            

            foreach ($_FILES['gallery_photos']['name'] as $i => $name) {

                if (empty($_FILES['gallery_photos']['tmp_name'][$i])) {

                    continue;

                }

                

                // Check for duplicate by content hash

                $tmp_file_path = $_FILES['gallery_photos']['tmp_name'][$i];

                $file_hash = md5_file($tmp_file_path);

                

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

                

                $attachment_id = media_handle_upload('single_gallery_photo', $post_id);

                

                if (!is_wp_error($attachment_id)) {

                    $gallery_ids[] = $attachment_id;

                }

            }

            

            if (!empty($gallery_ids)) {

                update_field('gallery', $gallery_ids, $post_id);

            }

        }



        // Funeral Director: mark as paid and skip order linking

        if ($is_funeral_director && $force_draft !== '1') {

            update_post_meta($post_id, '_is_paid', 'yes');

            // Remove any related order id if exists

            delete_post_meta($post_id, '_related_order_id');

        } else {

            if (is_user_logged_in()) {

                update_post_meta($post_id, '_user_id', get_current_user_id());

            } else {

                $user_hash = isset($_COOKIE['user_hash']) ? sanitize_text_field($_COOKIE['user_hash']) : wp_generate_uuid4();

                setcookie('user_hash', $user_hash, time() + (86400 * 30), "/"); 

                update_post_meta($post_id, '_user_hash', $user_hash);

            }

        }

        

        // Clear any possible output

        if (ob_get_level()) {

            ob_end_clean();

        }

        

        // Администратор и Funeral Director публикуют без оплаты

        if ( $force_draft !== '1' && ( current_user_can('manage_options') || current_user_can('funeral_director') ) ) {

            update_post_meta($post_id, '_is_paid', 'yes');

            update_post_meta($post_id, '_related_order_id', 0);



            if ( function_exists('fn_recalc_family_notice_status') ) {

                fn_recalc_family_notice_status($post_id);

            } else {

                $status = get_family_notice_status_by_dates($publication_from, $publication_to);

                wp_update_post(['ID' => $post_id, 'post_status' => $status === 'publish' ? 'publish' : $status]);

            }

        }

        

        

        // Send JSON response

        $response = [

            'post_id' => $post_id,

            'post_slug' => $post_slug,

            'message' => $is_funeral_director ? 'Family notice created and published for Funeral Director' : 'Family notice created successfully'

        ];

        

        $response['payment_nonce'] = wp_create_nonce('notice_payment_' . $post_id);

        

        if ($is_funeral_director) {

            $response['redirect_url'] = '/funeral-director/family-notices/';

        }

        wp_send_json_success($response);

        

        exit;

    } else {

        

        // Clear any possible output

        if (ob_get_level()) {

            ob_end_clean();

        }

        

        wp_send_json_error(['message' => 'Failed to create post']);

        exit;

    }

}

add_action('wp_ajax_create_family_notice', 'create_family_notice');

add_action('wp_ajax_nopriv_create_family_notice', 'create_family_notice');



function delete_family_notice_meta($post_id) {

    if (get_post_type($post_id) === 'family-notices') {

        delete_post_meta($post_id, '_user_id');

        delete_post_meta($post_id, '_user_hash');

    }

}

add_action('wp_trash_post', 'delete_family_notice_meta');



add_filter('pre_trash_post', function($trash, $post, $previous_status) {
    if (get_post_type($post) === 'family-notices') {
        $deleted = wp_delete_post($post->ID, true);
        if ($deleted) {
            return $deleted;
        }
    }
    return $trash;
}, 10, 3);



// Отключаем корзину для family-notices - они будут удаляться полностью

add_action('init', function() {

    remove_post_type_support('family-notices', 'trash');

});



function delete_family_notice() {

    if (!isset($_POST['post_id'])) {

        wp_send_json_error(['message' => 'Invalid request']);

    }



    $post_id = intval($_POST['post_id']);

    $post = get_post($post_id);



    if (!$post || $post->post_type !== 'family-notices') {

        wp_send_json_error(['message' => 'Post not found']);

    }



    $current_user_id = get_current_user_id();

    $user_hash = isset($_COOKIE['user_hash']) ? sanitize_text_field($_COOKIE['user_hash']) : '';
    
    if ($current_user_id && (current_user_can('administrator') || current_user_can('funeral_director'))) {

        wp_delete_post($post_id, true);

        wp_send_json_success();

        return;

    }



    $post_user_id = get_post_meta($post_id, '_user_id', true);

    $post_user_hash = get_post_meta($post_id, '_user_hash', true);



    if (($current_user_id && $post_user_id && $current_user_id === (int)$post_user_id) ||

        ($user_hash && $post_user_hash && $user_hash === $post_user_hash)) {

        wp_delete_post($post_id, true);

        wp_send_json_success();

    } else {

        wp_send_json_error(['message' => 'You do not have permission to delete this post']);

    }

}

add_action('wp_ajax_delete_family_notice', 'delete_family_notice');

add_action('wp_ajax_nopriv_delete_family_notice', 'delete_family_notice');



function user_family_notices_shortcode() {

    $meta_query = [];



    if (is_user_logged_in()) {

        $user_id = get_current_user_id();

        $meta_query[] = [

            'key'   => '_user_id',

            'value' => $user_id,

        ];

    } elseif (isset($_COOKIE['user_hash'])) {

        $user_hash = sanitize_text_field($_COOKIE['user_hash']);

        $meta_query[] = [

            'key'   => '_user_hash',

            'value' => $user_hash,

        ];

    } else {

        return do_shortcode('[breakdance_block blockId=3099]');

    }



    $args = [

        'post_type'      => 'family-notices',

        'post_status' => ['draft','payment','pending','publish','overdue'],

        'posts_per_page' => -1,

        'meta_query'     => $meta_query,

    ];



    $query = new WP_Query($args);

    

    if (!$query->have_posts()) {

        return do_shortcode('[breakdance_block blockId=3099]');

    }



    ob_start();

    echo '<div class="user-family-notices">';

    while ($query->have_posts()) {

        $query->the_post();

        $post_id = get_the_ID();

        $title = get_the_title();

        $image_id = get_post_meta($post_id, 'image', true);

        $image_url = $image_id ? wp_get_attachment_image_url($image_id, 'thumbnail') : '';

        $location = get_post_meta($post_id, 'residence_location', true);

        $notice_type = get_field('notice_type', $post_id);

        $status = get_post_status($post_id);

        $status_labels = [

        'publish' => 'Published',

        'pending' => 'Pending',

        'draft'   => 'Draft',

        'overdue' => 'Overdue',

        'payment' => 'Payment',

        ];

    $status_label = isset($status_labels[$status]) ? $status_labels[$status] : ucfirst($status);

    $status_class = strtolower($status_label);



        echo '<div class="notice-item" data-id="' . $post_id . '">';

        echo '<div class="notice-card-body">';

        if ($notice_type) {

            echo '<div class="notice-type">' . esc_html($notice_type) . '</div>';

        }

        echo $image_url ? '<img src="' . esc_url($image_url) . '" width="190">' : '';

        

        echo '<div class="notice-status ' . esc_attr($status_class) . '">' . esc_html($status_label) . '</div>';

        

        echo '<h3>' . esc_html($title) . '</h3>';

        echo '<p>' . esc_html($location ? $location : '') . '</p>';

        

        // Publication date

        $pub_date = get_the_date('j F Y', $post_id);

        echo '<div class="notice-date">' . esc_html($pub_date) . '</div>';

        



        // Edit button

        $edit_url = home_url('/profile-family-notices/edit?id=' . $post_id);

        echo '<a class="edit-notice-btn" href="' . esc_url($edit_url) . '"></a>';

        

        echo '<button class="delete-notice-btn" data-id="' . $post_id . '"></button>';

        echo '</div>';

    }

    echo '</div>'; // .notice-card-body

    echo '</div>';



    wp_reset_postdata();

    return ob_get_clean();

}

add_shortcode('user_family_notices', 'user_family_notices_shortcode');







add_action('wp_ajax_add_notice_to_cart', 'add_notice_to_cart');

add_action('wp_ajax_nopriv_add_notice_to_cart', 'add_notice_to_cart');



function add_notice_to_cart() {

    if (!isset($_GET['product_id'])) {

        wp_send_json_error('Product ID missing');

    }



    $notice_type = sanitize_text_field($_GET['product_id']);

    // Normalize apostrophes to plain '

    $notice_type = str_replace(["’","‘","`","´","ʼ"], "'", $notice_type);

    

    // Mapping notice types to WooCommerce product IDs

    $product_mapping = [

        'Acknowledgement' => 66441,

        'Anniversary' => 66442,

        "Month's Mind" => 66371,

        'Birthday Memorial' => 66443,

        'Memorial Service' => 66444,

        'Memorial Mass' => 66445,

    ];

    

    if (!isset($product_mapping[$notice_type])) {

        wp_send_json_error('Invalid notice type: ' . $notice_type);

    }

    

    $product_id = $product_mapping[$notice_type];

    

    if (!$product_id || get_post_type($product_id) !== 'product') {

        wp_send_json_error('Invalid product ID: ' . $product_id);

    }



    if (!WC()->cart) {

        wc_load_cart();

    }



    WC()->cart->add_to_cart($product_id);



    wp_send_json_success();

}



// Handle order completion and automatic publishing

add_action('woocommerce_order_status_completed', function($order_id) {

    $order = wc_get_order($order_id);

    $notice_id = $order->get_meta('_family_notice_id');

    

    

    if ($notice_id && get_post_type($notice_id) === 'family-notices') {

        // Get publication dates

        $publication_from = get_field('publication_from', $notice_id);

        $publication_to = get_field('publication_to', $notice_id);

        $current_date = current_time('Y-m-d');

        

        

        // Update payment status

        update_post_meta($notice_id, '_is_paid', 'yes');

        update_post_meta($notice_id, '_related_order_id', $order_id);

        clean_post_cache($notice_id);

        

        // Check if notice should be published immediately

        if (!empty($publication_from)) {

            $publish_date = date('Y-m-d', strtotime($publication_from));

        } else {

            $publish_date = $current_date;

        }

        

        // If publication date is today or in the past, publish immediately

        if ($publish_date <= $current_date) {

            wp_update_post([

                'ID' => $notice_id,

                'post_status' => 'publish',

                'post_date' => current_time('mysql'),

                'post_date_gmt' => current_time('mysql', 1)

            ]);

            // ensure notifications are sent when publishing via order hooks

            fn_notify_bookmarked_users_about_fn($notice_id);

        } else {

            // Schedule for future publication

            wp_update_post([

                'ID' => $notice_id,

                'post_status' => 'pending'

            ]);

        }

    }

});



// Also handle processing status for immediate publishing

add_action('woocommerce_order_status_processing', function($order_id) {

    $order = wc_get_order($order_id);

    $notice_id = $order->get_meta('_family_notice_id'); 

    



    if ($notice_id && get_post_type($notice_id) === 'family-notices') {

        // Get publication dates

        $publication_from = get_field('publication_from', $notice_id);

        $publication_to = get_field('publication_to', $notice_id);

        $current_date = current_time('Y-m-d');

        

        

        // Update payment status

        update_post_meta($notice_id, '_is_paid', 'yes');

        update_post_meta($notice_id, '_related_order_id', $order_id);

        clean_post_cache($notice_id);

        

        // Check if notice should be published immediately

        if (!empty($publication_from)) {

            $publish_date = date('Y-m-d', strtotime($publication_from));

        } else {

            $publish_date = $current_date;

        }

        

        // If publication date is today or in the past, publish immediately

        if ($publish_date <= $current_date) {

            wp_update_post([

                'ID' => $notice_id,

                'post_status' => 'publish',

                'post_date' => current_time('mysql'),

                'post_date_gmt' => current_time('mysql', 1)

            ]);

            // ensure notifications are sent when publishing via order hooks

            fn_notify_bookmarked_users_about_fn($notice_id);

        } else {

            // Schedule for future publication

            wp_update_post([

                'ID' => $notice_id,

                'post_status' => 'pending'

            ]);

        }



        wp_mail(

            get_option('admin_email'),

            'New notice awaiting moderation',

            'New Family Notice is awaiting review and payment.'

        );

    } else {

        // Try to find notice by session

        $notice_id = WC()->session ? WC()->session->get('family_notice_id') : null;

        

        if ($notice_id && get_post_type($notice_id) === 'family-notices') {

            $order->update_meta_data('_family_notice_id', $notice_id);

            $order->save();

            

            // Get publication dates

            $publication_from = get_field('publication_from', $notice_id);

            $publication_to = get_field('publication_to', $notice_id);

            $current_date = current_time('Y-m-d');

            

            // Update payment status

            update_post_meta($notice_id, '_is_paid', 'yes');

            update_post_meta($notice_id, '_related_order_id', $order_id);

            clean_post_cache($notice_id);



            // Check if notice should be published immediately

            if (!empty($publication_from)) {

                $publish_date = date('Y-m-d', strtotime($publication_from));

            } else {

                $publish_date = $current_date;

            }

            

            // If publication date is today or in the past, publish immediately

            if ($publish_date <= $current_date) {

                wp_update_post([

                    'ID' => $notice_id,

                    'post_status' => 'publish'

                ]);

                // ensure notifications are sent when publishing via order hooks

                fn_notify_bookmarked_users_about_fn($notice_id);

            } else {

                wp_update_post([

                    'ID' => $notice_id,

                    'post_status' => 'pending'

                ]);

            }

        }

    }

});



// // Сбрасываем оплату и статус при провале/отмене заказа

// add_action('woocommerce_order_status_failed',    'fn_handle_failed_notice_payment', 10, 1);

// add_action('woocommerce_order_status_cancelled', 'fn_handle_failed_notice_payment', 10, 1);


// function fn_handle_failed_notice_payment($order_id) {

//     if (is_a($order_id, 'WC_Order')) { $order = $order_id; $order_id = $order->get_id(); }

//     else { $order = wc_get_order($order_id); }

//     if (!$order) return;



//     $notice_id = $order->get_meta('_family_notice_id');

    

//     if ($notice_id && get_post_type($notice_id) === 'family-notices') {

//         // Use centralized cancellation event instead of direct status change

//         do_action('family_notice_payment_cancel', $notice_id, 'order_failed');

//     }

// }



function handle_family_notice_publication() {

    $posts = get_posts([

        'post_type'   => 'family-notices',

        'post_status' => ['draft','payment','pending','publish','overdue'],

        'numberposts' => -1,

        'fields'      => 'ids',

    ]);

    foreach ($posts as $pid) fn_recalc_family_notice_status($pid);

}



// Schedule daily check for publication dates

if (!wp_next_scheduled('family_notice_publication_check')) {

    wp_schedule_event(time(), 'daily', 'family_notice_publication_check');

}

add_action('family_notice_publication_check', 'handle_family_notice_publication');



// Also run on order completion for immediate effect

add_action('woocommerce_order_status_completed', 'handle_family_notice_publication');



// Manual trigger for processing overdue family notices

add_action('init', function() {

    if (isset($_GET['process_overdue_notices']) && $_GET['process_overdue_notices'] === '1') {

        if (current_user_can('manage_options')) {

            handle_family_notice_publication();

            echo '<div style="background: #d4edda; color: #155724; padding: 15px; margin: 20px; border: 1px solid #c3e6cb; border-radius: 4px;">';

            echo '<strong>Success!</strong> Overdue family notices have been processed.';

            echo '<br><br>Processed notices: ' . count(get_posts([

                'post_type' => 'family-notices',

                'post_status' => 'overdue',

                'posts_per_page' => -1

            ]));

            echo '</div>';

            exit;

        } else {

            wp_die('Access denied');

        }

    }

    

    // Test cron job status

    if (isset($_GET['test_cron_status']) && $_GET['test_cron_status'] === '1') {

        if (current_user_can('manage_options')) {

            $next_scheduled = wp_next_scheduled('family_notice_publication_check');

            echo '<div style="background: #e2e3e5; color: #383d41; padding: 15px; margin: 20px; border: 1px solid #d6d8db; border-radius: 4px;">';

            echo '<strong>Cron Job Status:</strong><br>';

            echo 'Next scheduled run: ' . ($next_scheduled ? date('Y-m-d H:i:s', $next_scheduled) : 'Not scheduled');

            echo '<br>Current time: ' . date('Y-m-d H:i:s');

            echo '<br>Hook exists: ' . (has_action('family_notice_publication_check') ? 'Yes' : 'No');

            echo '</div>';

            exit;

        } else {

            wp_die('Access denied');

        }

    }

});



// Make family notice products virtual to auto-complete orders

add_filter('woocommerce_product_get_virtual', function($virtual, $product) {

    // Check if this is a family notice product

    $product_id = $product->get_id();

    $family_notice_product_ids = [66441, 66442, 66371, 66443, 66444, 66445]; // Your product IDs

    

    if (in_array($product_id, $family_notice_product_ids)) {

        return true;

    }

    

    return $virtual;

}, 10, 2);



// Auto-complete orders for family notices (backup method)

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



function fn_normalize_date($val) {

    if (!$val) return '';

    foreach (['Y-m-d','d.m.Y','d/m/Y'] as $fmt) {

        $dt = DateTime::createFromFormat($fmt, $val);

        if ($dt) return $dt->format('Y-m-d');

    }

    $t = strtotime($val);

    return $t ? date('Y-m-d', $t) : '';

}



function fn_recalc_family_notice_status(int $post_id): void {

    if (get_post_type($post_id) !== 'family-notices') return;



    $today   = current_time('Y-m-d');

    $status  = get_post_status($post_id);

    $is_paid = get_post_meta($post_id, '_is_paid', true) === 'yes';



    $from = fn_normalize_date(get_field('publication_from', $post_id));

    $to   = fn_normalize_date(get_field('publication_to',   $post_id));



    if (!$is_paid) {

        if ($status === 'payment') {

            $started = (int) get_post_meta($post_id, '_payment_started_at', true);

            $ttl     = (int) get_post_meta($post_id, '_payment_ttl', true) ?: 30*MINUTE_IN_SECONDS;

            $new = ($started && (current_time('timestamp') > $started + $ttl)) ? 'draft' : 'payment';

        } else {

            $new = 'draft';

        }

    } else {

        // Проверяем, есть ли новые даты публикации (для повторной публикации просроченных)

        $new_from = fn_normalize_date(get_field('publication_from', $post_id));

        $new_to = fn_normalize_date(get_field('publication_to', $post_id));

        

        // Если есть новые даты, используем их (даже если они такие же как старые)

        if (!empty($new_from) && !empty($new_to)) {

            $from = $new_from;

            $to = $new_to;

        }

        

        if (!empty($to) && $to < $today)         $new = 'overdue';

        elseif (!empty($from) && $from > $today) $new = 'pending';

        else                                     $new = 'publish';

    }



    if ($new !== $status) {

        $old_status = $status;

        wp_update_post(['ID' => $post_id, 'post_status' => $new]);

        

        // Send email notifications when status changes to publish

        if ($new === 'publish' && $old_status !== 'publish') {

            

            fn_notify_bookmarked_users_about_fn($post_id);

        }

    }

}



/**

 * Notify users who bookmarked related death notices about published family notice.

 */

function fn_notify_bookmarked_users_about_fn(int $post_id): void {

    if (get_post_type($post_id) !== 'family-notices') return;



    // prevent duplicate notifications

    if (get_post_meta($post_id, '_bookmarked_notice_emails_sent', true)) {

        return;

    }



    $death_notice_ids = get_field('related_family_notices', $post_id);

    if (!is_array($death_notice_ids)) {

        $death_notice_ids = $death_notice_ids ? [$death_notice_ids] : [];

    }



    if (empty($death_notice_ids)) {

        return;

    }



    $users = get_users([

        'meta_key' => 'death_notices_bookmarks',

        'fields' => ['ID', 'user_email']

    ]);



    foreach ($users as $user) {

        $bookmarks = get_user_meta($user->ID, 'death_notices_bookmarks', true);

        if (!is_array($bookmarks) || empty($bookmarks)) continue;



        foreach ($death_notice_ids as $death_notice_id) {

            if (in_array($death_notice_id, $bookmarks)) {

                send_family_notice_update_email($user, $death_notice_id, $post_id);

                break; // only one email per user

            }

        }

    }



    update_post_meta($post_id, '_bookmarked_notice_emails_sent', 1);

}



add_action('woocommerce_checkout_process', function(){

    $notice_id = WC()->session ? WC()->session->get('family_notice_id') : 0;

    if (!$notice_id || get_post_type($notice_id) !== 'family-notices') {

        wc_add_notice(__('Payment session expired. Please start payment again.'), 'error');

    }

});



// Ensure order receives the related family notice ID at creation time

add_action('woocommerce_checkout_create_order', function($order, $data){

    if (!function_exists('WC') || !WC()->session) return;

    $notice_id = WC()->session->get('family_notice_id');

    if ($notice_id && get_post_type($notice_id) === 'family-notices') {

        $order->update_meta_data('_family_notice_id', $notice_id);

    }

}, 10, 2);



// 1) ЕДИНЫЙ пересчёт статуса при любом сохранении family-notices

add_action('save_post_family-notices', function($post_id, $post, $update) {

    // защита от ревизий/автосейва/не того типа

    if (

        wp_is_post_revision($post_id) ||

        (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||

        get_post_type($post_id) !== 'family-notices'

    ) {

        return;

    }



    // reentrancy-guard на случай внутреннего wp_update_post()

    static $in_recalc = [];

    if (!empty($in_recalc[$post_id])) return;

    $in_recalc[$post_id] = true;



    // единый источник истины

    fn_recalc_family_notice_status($post_id);



    unset($in_recalc[$post_id]);

}, 99, 3);



// Пересчёт статуса после того, как ACF сохранил поля

add_action('acf/save_post', function($post_id) {

    if (!is_numeric($post_id)) return;

    $post_id = (int) $post_id;

    if (get_post_type($post_id) !== 'family-notices') return;



    fn_recalc_family_notice_status($post_id);

}, 20);



// 2) Фронтовая служебная логика: удаление дубликатов, WC-сессия, привязка к заказу

add_action('save_post_family-notices', function($post_id, $post, $update) {

    // базовые защиты

    if (

        wp_is_post_revision($post_id) ||

        (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||

        get_post_type($post_id) !== 'family-notices'

    ) {

        return;

    }



    // не исполнять в кронах/woocommerce-хуках и без валидного фронтового nonce

    if (wp_doing_cron()) return;

    if (did_action('woocommerce_order_status_processing') || did_action('woocommerce_order_status_completed')) return;

    if (empty($_POST['family_notice_edit_nonce']) || !wp_verify_nonce($_POST['family_notice_edit_nonce'], 'family_notice_edit_action')) return;

    

    // Не выполнять удаление «дубликатов» во время явной операции дублирования

    if (!empty($_POST['action']) && $_POST['action'] === 'duplicate_family_notice') return;

    

    // Не удалять дубликаты если текущий пост сам является дубликатом

    if (get_post_meta($post_id, '_duplicate_of', true)) return;



    $user_id = get_current_user_id();

    if (!$user_id) return;



    $post_title = get_the_title($post_id);

    $post_time  = get_post_time('U', false, $post_id);



    $args = [

        'post_type'      => 'family-notices',

        'post_status'    => ['draft','payment','pending','publish','overdue'],

        'posts_per_page' => -1,

        'author'         => $user_id,

        'post__not_in'   => [$post_id],

        'title'          => $post_title,

        'date_query'     => [[

            'after'     => date('Y-m-d H:i:s', $post_time - 120),

            'before'    => date('Y-m-d H:i:s', $post_time + 120),

            'inclusive' => true,

        ]],

        'meta_query' => [

            'relation' => 'AND',

            [

                'key'     => '_related_order_id',

                'compare' => 'NOT EXISTS',

            ],

            [

                'key'     => '_duplicate_of',

                'compare' => 'NOT EXISTS',

            ],

        ],

        'fields' => 'ids',

    ];



    $duplicates = get_posts($args);

    if (!empty($duplicates)) {

        foreach ($duplicates as $dup_id) {

            wp_delete_post($dup_id, true);

        }

    }



    // --- WC-сессия: запомнить текущий notice_id

    if (function_exists('WC') && WC()->session instanceof \WC_Session) {

        WC()->session->set('family_notice_id', $post_id);

    }



    if (function_exists('wc_get_orders')) {

        $orders = wc_get_orders([

            'customer_id' => $user_id,

            'limit'       => 1,

            'orderby'     => 'date',

            'order'       => 'DESC',

            'status'      => ['pending','processing','completed'],

        ]);



        if (!empty($orders)) {

            $order = $orders[0];

            if (!$order->get_meta('_family_notice_id')) {

                $order->update_meta_data('_family_notice_id', $post_id);

                $order->save();

                update_post_meta($post_id, '_related_order_id', $order->get_id());

            }

        }

    }



}, 30, 3);







add_action('wp_ajax_set_notice_payment', 'fn_set_notice_payment');

add_action('wp_ajax_nopriv_set_notice_payment', 'fn_set_notice_payment');

function fn_set_notice_payment() {

    $post_id = absint($_POST['post_id'] ?? 0);

    $nonce   = $_POST['nonce'] ?? '';

    if (!$post_id || get_post_type($post_id) !== 'family-notices') wp_send_json_error(['message'=>'Invalid notice'],400);

    if (!wp_verify_nonce($nonce, 'notice_payment_'.$post_id))      wp_send_json_error(['message'=>'Bad nonce'],403);

    

    $roles = (array) wp_get_current_user()->roles;

    $is_admin = current_user_can('manage_options');

    $is_fd    = in_array('funeral_director', $roles, true);

    if ($is_admin || $is_fd) {

        wp_send_json_error(['message' => 'Only end users can initiate payment.'], 403);

    }

    

    $post = get_post($post_id);

    $current_user_id = get_current_user_id();

    $is_author = $post && (int) $post->post_author === $current_user_id;



    if ( ! current_user_can('edit_post', $post_id) && ! $is_author ) {

        wp_send_json_error(['message' => 'Forbidden'], 403);

    }



    update_post_meta($post_id, '_is_paid', 'no');

    wp_update_post(['ID'=>$post_id,'post_status'=>'payment']);

    

    update_post_meta($post_id, '_payment_started_at', current_time('timestamp'));

    $ttl = apply_filters('family_notice_payment_ttl', 30 * MINUTE_IN_SECONDS);

    update_post_meta($post_id, '_payment_ttl', $ttl);

    wp_schedule_single_event(time() + $ttl, 'family_notice_payment_expired', [$post_id]);



    if (function_exists('WC') && WC()->session) {

        WC()->session->set('family_notice_id', $post_id);

    }

    wp_send_json_success(['status'=>'payment']);

}



add_action('family_notice_payment_expired', function($post_id){

    if (get_post_type($post_id) !== 'family-notices') return;

    if (get_post_status($post_id) !== 'payment') return;



    $is_paid = get_post_meta($post_id, '_is_paid', true) === 'yes';

    if ($is_paid) return;



    // Use centralized cancellation event

    do_action('family_notice_payment_cancel', $post_id, 'cron_timeout');

    

    

});



add_action('family_notice_publication_check', function(){

    $ids = get_posts([

        'post_type'   => 'family-notices',

        'post_status' => ['payment'],

        'numberposts' => -1,

        'fields'      => 'ids',

    ]);

    $now = current_time('timestamp');

    foreach ($ids as $pid) {

        $started = (int) get_post_meta($pid, '_payment_started_at', true);

        $ttl     = (int) get_post_meta($pid, '_payment_ttl', true) ?: 30*MINUTE_IN_SECONDS;

        $is_paid = get_post_meta($pid, '_is_paid', true) === 'yes';

        if (!$is_paid && $started && ($now > $started + $ttl)) {

            // Use centralized cancellation event instead of direct status change

            do_action('family_notice_payment_cancel', $pid, 'cron_timeout');

        }

    }

});





add_action('woocommerce_checkout_create_order', function($order, $data) {

    $notice_id = WC()->session->get('family_notice_id');



    if ($notice_id && get_post_type($notice_id) === 'family-notices') {

        $order->update_meta_data('_family_notice_id', $notice_id);

        

        update_post_meta($notice_id, '_related_order_id', $order->get_id()); 

    }

}, 10, 2);



add_action('add_meta_boxes', function() {

    add_meta_box(

        'family_notice_paid_status',

        'Pay Status',

        function($post) {

            $order_id = get_post_meta($post->ID, '_related_order_id', true);

            $is_paid = get_post_meta($post->ID, '_is_paid', true) === 'yes' ? 'yes' : 'no';

            $status = get_post_status($post->ID);

            $notice_type = get_field('notice_type', $post->ID);

            $publish_from = get_field('publication_from', $post->ID);

            $publish_to = get_field('publication_to', $post->ID);



            echo '<div style="display:flex;flex-direction:column;align-items:flex-start;min-width:180px;">';

            echo '<span><strong>Pay:</strong> ' . esc_html($is_paid) . '</span>';

            if ($order_id) {

                $url = admin_url("post.php?post={$order_id}&action=edit");

                echo '<span><strong>Order:</strong> <a href="' . esc_url($url) . '" target="_blank" rel="noopener">#' . esc_html($order_id) . '</a></span>';

            } else {

                echo '<span><strong>Order:</strong> —</span>';

            }

            echo '<div style="margin-top:8px;font-size:90%;color:#666;">';

            echo '<span>Status: <strong>' . esc_html($status) . '</strong></span><br>';

            if ($notice_type) echo '<span>Type: ' . esc_html($notice_type) . '</span><br>';

            if ($publish_from) echo '<span>From: ' . esc_html($publish_from) . '</span><br>';

            if ($publish_to) echo '<span>To: ' . esc_html($publish_to) . '</span>';

            echo '</div>';

            echo '</div>';

        },

        'family-notices',

        'side'

    );

});



add_filter('manage_family-notices_posts_columns', function($columns) {

    // Rename column to Payment

    $columns['order_link'] = 'Payment';

    return $columns;

});



add_action('manage_family-notices_posts_custom_column', function($column, $post_id) {

    if ($column === 'order_link') {

        $order_id = get_post_meta($post_id, '_related_order_id', true);

        $is_paid = get_post_meta($post_id, '_is_paid', true) === 'yes' ? 'yes' : 'no';

        $current_status = get_post_status($post_id);

        $publication_from = get_field('publication_from', $post_id);

        $publication_to = get_field('publication_to', $post_id);

        

        echo '<div style="display:flex;flex-direction:column;align-items:flex-start;min-width:120px;">';

        echo '<span><strong>Pay:</strong> ' . esc_html($is_paid) . '</span>';

        if ($order_id) {

            $url = admin_url("post.php?post={$order_id}&action=edit");

            // Open order link in a new tab

            echo '<span><strong>Order:</strong> <a href="' . esc_url($url) . '" target="_blank" rel="noopener">#' . esc_html($order_id) . '</a></span>';

        } else {

            echo '<span><strong>Order:</strong> —</span>';

        }

        echo '<span><strong>Status:</strong> ' . esc_html($current_status) . '</span>';

        if ($publication_from) {

            echo '<span><strong>From:</strong> ' . esc_html($publication_from) . '</span>';

        }

        if ($publication_to) {

            echo '<span><strong>To:</strong> ' . esc_html($publication_to) . '</span>';

        }

        echo '</div>';

    }

}, 10, 2);





// === Register custom post statuses for family-notices ===

add_action('init', function () {

    // Overdue

    register_post_status('overdue', [

        'label'                     => __('Overdue'),

        'public'                    => true,

        'exclude_from_search'       => false,

        'show_in_admin_all_list'    => true,

        'show_in_admin_status_list' => true,

        'label_count'               => _n_noop(

            'Overdue <span class="count">(%s)</span>',

            'Overdue <span class="count">(%s)</span>'

        ),

    ]);



    // Payment

    register_post_status('payment', [

        'label'                     => __('Payment'),

        'public'                    => true,

        'exclude_from_search'       => false,

        'show_in_admin_all_list'    => true,

        'show_in_admin_status_list' => true,

        'label_count'               => _n_noop(

            'Payment <span class="count">(%s)</span>',

            'Payment <span class="count">(%s)</span>'

        ),

    ]);

});







// === Show post states in WP Admin (list table) ===

add_filter('display_post_states', function ($states, $post) {

    if ($post->post_type !== 'family-notices') {

        return $states;

    }



    $status = get_post_status($post);



    if ($status === 'overdue') {

        $states['overdue'] = __('Overdue');

    }



    if ($status === 'payment') {

        $states['payment'] = __('Payment');

    }



    return $states;

}, 10, 2);



// Add 'overdue' to the list of statuses in the admin status dropdown for family-notices

add_filter('post_status_list', function($post_statuses, $post) {

    if ($post->post_type === 'family-notices') {

        $post_statuses['overdue'] = _x('Overdue', 'post');

    }

    return $post_statuses;

}, 10, 2);



// Alternative method to add overdue status to dropdown

add_action('admin_footer', function() {

    global $post;

    if (!$post || $post->post_type !== 'family-notices') {

        return;

    }

    ?>

    <script>

    jQuery(document).ready(function($) {

        var $statusSelect = $('#post_status');

        if ($statusSelect.length && !$statusSelect.find('option[value="overdue"]').length) {

            $statusSelect.append('<option value="overdue">Overdue</option>');

        }

    });

    </script>

    <?php

});



// Determine post status by publication dates

function get_family_notice_status_by_dates($publication_from, $publication_to) {

    $today = new DateTime( current_time('Y-m-d') );

    // Парсим входные

    $from = $publication_from ? DateTime::createFromFormat('Y-m-d', $publication_from) : null;

    $to   = $publication_to   ? DateTime::createFromFormat('Y-m-d', $publication_to)   : null;



    if ($to && $to < $today) {

        return 'overdue';

    }

    if ($from && $from > $today) {

        return 'pending';

    }

    if ($from && $from <= $today && (! $to || $to >= $today)) {

        return 'publish';

    }

    return 'draft';

}



// === Duplicate Family Notice (AJAX) ===

add_action('wp_ajax_duplicate_family_notice', function () {

    if ( ! is_user_logged_in() ) {

        wp_send_json_error(['message' => 'Unauthorized'], 403);

    }



    $post_id = absint($_POST['post_id'] ?? 0);

    $nonce   = $_POST['family_notice_edit_nonce'] ?? '';



    // Используем уже существующий nonce из формы редактирования

    if ( empty($nonce) || ! wp_verify_nonce($nonce, 'family_notice_edit_action') ) {

        wp_send_json_error(['message' => 'Bad nonce'], 403);

    }



    $post = get_post($post_id);

    if ( ! $post || $post->post_type !== 'family-notices' ) {

        wp_send_json_error(['message' => 'Invalid post ID'], 400);

    }



    $current_user_id = get_current_user_id();

    $allowed = current_user_can('manage_options')

        || current_user_can('funeral_director')     // если это capability

        || in_array('funeral_director', (array) wp_get_current_user()->roles, true) // если это роль

        || ((int) $post->post_author === $current_user_id);



    if ( ! $allowed ) {

        wp_send_json_error(['message' => 'Forbidden'], 403);

    }



    // Создаём новый пост-черновик

    $new_postarr = [

        'post_type'    => 'family-notices',

        'post_status'  => 'draft',

        'post_title'   => $post->post_title,

        'post_content' => $post->post_content,

        'post_author'  => $post->post_author,

    ];

    $new_id = wp_insert_post($new_postarr, true);

    if ( is_wp_error($new_id) ) {

        wp_send_json_error(['message' => $new_id->get_error_message()], 500);

    }

    

    // Проставляем slug с ID, как при создании

    $new_slug = sanitize_title($post->post_title) . '-' . $new_id;

    wp_update_post(['ID' => $new_id, 'post_name' => $new_slug]);

    

    update_post_meta($new_id, '_duplicate_of', $post_id);



    // чтобы корректно работали проверки владельца/удаление

    update_post_meta($new_id, '_user_id',    get_current_user_id());

    if (isset($_COOKIE['user_hash'])) {

        update_post_meta($new_id, '_user_hash', sanitize_text_field($_COOKIE['user_hash']));

    }



    // Копируем мета/поля (ACF, если есть)

    delete_post_meta($new_id, '_is_paid');



    if ( function_exists('get_fields') && function_exists('update_field') ) {

        $fields = get_fields($post_id) ?: [];



        $copy_keys = [

            'content',

            'gallery_code',

            'image',

            'gallery',

            'select_church_county',

            'select_church_category',

            'select_church',

            'additional_churches',

            'date_of_death',

            'notice_type',

            'notice_title',

            'notice_type_product_id',

            'deceasedFirstName',

            'deceasedSurname',

            'deceasedNee',

            'address',

            'eircode',

            'name',

            'surname',

            'nee',

            'residence_location',

            'select-county',

            'select-town',

            'additional_address',

        ];



        foreach ($copy_keys as $key) {

            if ( ! array_key_exists($key, $fields) ) continue;



            if ($key === 'gallery') {

                // Нормализуем к массиву ID

                $ids = [];

                $val = $fields['gallery'];

                if (is_array($val)) {

                    foreach ($val as $item) {

                        if (is_numeric($item)) {

                            $ids[] = (int) $item;

                        } elseif (is_array($item) && isset($item['ID'])) {

                            $ids[] = (int) $item['ID'];

                        } elseif (is_object($item) && isset($item->ID)) {

                            $ids[] = (int) $item->ID;

                        }

                    }

                }

                update_field('gallery', $ids, $new_id);

            } else {

                update_field($key, $fields[$key], $new_id);

            }

        }



        // Даты публикации — очищаем, чтобы задать новые

        update_field('publication_from', '', $new_id);

        update_field('publication_to',   '', $new_id);

        

        // Сбросить привязки к заказам и оплату у дубликата

        delete_post_meta($new_id, '_related_order_id');

        update_post_meta($new_id, '_is_paid', 'no');

    } else {

        // Fallback: копируем обычные мета (кроме служебных и дат публикации)

        $all_meta = get_post_meta($post_id);

        foreach ($all_meta as $meta_key => $values) {

            if (in_array($meta_key, ['_edit_lock','_edit_last','_is_paid','publication_from','publication_to'], true)) continue;

            foreach ($values as $value) {

                add_post_meta($new_id, $meta_key, maybe_unserialize($value));

            }

        }

    }
    
    if (isset($_POST['selected_notice_type_id']) && !empty($_POST['selected_notice_type_id'])) {
        update_post_meta($new_id, 'selected_notice_type_id', sanitize_text_field($_POST['selected_notice_type_id']));
    }

    

    wp_send_json_success(['post_id' => $new_id]);

});









// Main payment timeout functionality class

class FamilyNoticePaymentTimeout {

    

    private $timeout_minutes = 2; // Total payment time

    private $modal_show_minutes = 1; // When to show modal window

    private $modal_auto_close_minutes = 1; // Auto-close modal window after one minute

    

    public function __construct() {

        add_action('woocommerce_checkout_order_processed', array($this, 'schedule_order_timeout'), 10, 1);

        // Hook on payment page load

        add_action('wp_footer', array($this, 'add_payment_timeout_script'));

        

        // Hook for showing modal window

        add_action('payment_timeout_show_modal', array($this, 'show_payment_modal'), 10, 1);

        

        // Hook for order cancellation

        add_action('payment_timeout_cancel_order', array($this, 'cancel_expired_order'), 10, 1);

        

        // AJAX handler for checking order status

        add_action('wp_ajax_check_order_status', array($this, 'check_order_status'));

        add_action('wp_ajax_nopriv_check_order_status', array($this, 'check_order_status'));

        

        // AJAX handler for checking timeout start time

        add_action('wp_ajax_check_payment_timeout_start', array($this, 'check_payment_timeout_start'));

        add_action('wp_ajax_nopriv_check_payment_timeout_start', array($this, 'check_payment_timeout_start'));

        

        // AJAX handlers for timer management

        add_action('wp_ajax_extend_payment_timeout', array($this, 'extend_payment_timeout'));

        add_action('wp_ajax_nopriv_extend_payment_timeout', array($this, 'extend_payment_timeout'));

        

        add_action('wp_ajax_cancel_payment_timeout', array($this, 'cancel_payment_timeout'));

        add_action('wp_ajax_nopriv_cancel_payment_timeout', array($this, 'cancel_payment_timeout'));

    }

    

    /**

     * Планирует таймаут оплаты для заказа

     */

    public function schedule_order_timeout($order_id) {

        $order = wc_get_order($order_id);

        

        if (!$order || !in_array($order->get_status(), ['pending', 'failed'])) {

            return;

        }

        wp_clear_scheduled_hook('payment_timeout_show_modal', array($order_id));
        wp_clear_scheduled_hook('payment_timeout_cancel_order', array($order_id));

        

        $order->update_meta_data('_payment_timeout_start', current_time('timestamp'));

        $order->save();

        

        $modal_timestamp = current_time('timestamp') + ($this->modal_show_minutes * 60);

        wp_schedule_single_event($modal_timestamp, 'payment_timeout_show_modal', array($order_id));

        

        $timeout_timestamp = current_time('timestamp') + ($this->timeout_minutes * 60);

        wp_schedule_single_event($timeout_timestamp, 'payment_timeout_cancel_order', array($order_id));



    }
    

    /**

     * Показывает модальное окно о истечении времени оплаты

     */

    public function show_payment_modal($order_id) {

        $order = wc_get_order($order_id);

        if (!$order || !in_array($order->get_status(), ['pending', 'failed'])) {

            return;

        }

        

        $order->update_meta_data('_payment_modal_should_show', current_time('timestamp'));

        $order->save();

    }

    

    /**

     * Отменяет просроченный заказ

     */

    public function cancel_expired_order($order_id) {

        $order = wc_get_order($order_id);

        

        if (!$order || !in_array($order->get_status(), ['pending', 'failed'])) {

            return;

        }

        

        wc_increase_stock_levels($order_id);

        

        // Trigger centralized payment cancellation event

        $family_notice_id = $order->get_meta('_family_notice_id');

        if ($family_notice_id) {
            
            wp_clear_scheduled_hook('family_notice_payment_expired', array($family_notice_id));

            do_action('family_notice_payment_cancel', $family_notice_id, 'auto_timeout');

            

            // Verify status change was successful

            $notice_post = get_post($family_notice_id);

            if ($notice_post && $notice_post->post_status !== 'draft') {

                // Log error for debugging

                error_log("Failed to change family notice #{$family_notice_id} status to draft after auto timeout");

            }

        }

    }

    

    /**

     * AJAX хендлер для проверки времени начала таймаута

     */

    public function check_payment_timeout_start() {

        if (!wp_verify_nonce($_POST['nonce'], 'check_payment_timeout_start')) {

            wp_die('Security check failed');

        }

        

        $order_id = absint($_POST['order_id']);

        $order = wc_get_order($order_id);

        

        if (!$order) {

            wp_send_json_error('Order not found');

        }

        

        $start_time = $order->get_meta('_payment_timeout_start');

        

        if ($start_time) {

            wp_send_json_success(array('start_time' => $start_time));

        } else {

            wp_send_json_error('Start time not found');

        }

    }

    

    /**

     * AJAX хендлер для продления времени оплаты

     */

    public function extend_payment_timeout() {

        if (!wp_verify_nonce($_POST['nonce'], 'extend_payment_timeout')) {

            wp_die('Security check failed');

        }

        

        $order_id = absint($_POST['order_id']);

        $order = wc_get_order($order_id);

        

        if (!$order || !in_array($order->get_status(), ['pending', 'failed'])) {

            wp_send_json_error('Order not found or not pending');

        }

        

        wp_clear_scheduled_hook('payment_timeout_show_modal', array($order_id));

        wp_clear_scheduled_hook('payment_timeout_cancel_order', array($order_id));

        

        $modal_timestamp = current_time('timestamp') + ($this->modal_show_minutes * 60);

        $timeout_timestamp = current_time('timestamp') + ($this->timeout_minutes * 60);

        

        wp_schedule_single_event($modal_timestamp, 'payment_timeout_show_modal', array($order_id));

        wp_schedule_single_event($timeout_timestamp, 'payment_timeout_cancel_order', array($order_id));

        

        $order->delete_meta_data('_payment_modal_should_show');

        $order->save();

        

        wp_send_json_success(array(

            'message' => 'Payment timeout extended'

        ));

    }

    

    /**

     * AJAX хендлер для отмены заказа

     */

    public function cancel_payment_timeout() {

        if (!wp_verify_nonce($_POST['nonce'], 'cancel_payment_timeout')) {

            wp_die('Security check failed');

        }

        

        $order_id = absint($_POST['order_id']);

        $order = wc_get_order($order_id);

        

        if (!$order) {

            wp_send_json_error('Order not found');

        }

        

        $order->update_status('cancelled', 'Payment timeout - user cancelled');

        

        wc_increase_stock_levels($order_id);

        

        wp_clear_scheduled_hook('payment_timeout_show_modal', array($order_id));

        wp_clear_scheduled_hook('payment_timeout_cancel_order', array($order_id));

        

        // Trigger centralized payment cancellation event

        $family_notice_id = $order->get_meta('_family_notice_id');

        if ($family_notice_id) {
            
            wp_clear_scheduled_hook('family_notice_payment_expired', array($family_notice_id));

            do_action('family_notice_payment_cancel', $family_notice_id, 'user_cancel');

            

            // Clear post cache to ensure fresh data

            clean_post_cache($family_notice_id);

            

            // VERIFY status change was successful

            $final_notice = get_post($family_notice_id);

            if ($final_notice && $final_notice->post_status !== 'draft') {

                // Force status change as last resort

                wp_update_post(['ID' => $family_notice_id, 'post_status' => 'draft']);

                clean_post_cache($family_notice_id);

                

                // Check again

                $final_notice = get_post($family_notice_id);

                if ($final_notice && $final_notice->post_status !== 'draft') {

                    wp_send_json_error('Failed to change notice status to draft');

                    return;

                }

            }

        }

        

        // Always redirect to profile family notices page

        $redirect_url = home_url('/profile-family-notices/');

        

        wp_send_json_success(array(

            'message' => 'Order cancelled',

            'redirect_url' => $redirect_url

        ));

    }

    

    public function add_payment_timeout_script() {

        if (!$this->is_payment_page()) {

            return;

        }

        

        $order_id = $this->get_current_order_id();

        if (!$order_id) {

            return;

        }

        

        $order = wc_get_order($order_id);

        if (!$order || !in_array($order->get_status(), ['pending', 'failed'])) {

            return;

        }

        

        $start_time = $order->get_meta('_payment_timeout_start');

        if (!$start_time) {

            // If no start time, set it now to prevent page reload issues

            $order->update_meta_data('_payment_timeout_start', current_time('timestamp'));

            $order->save();
            

            $start_time = current_time('timestamp');

        }

        

        $elapsed_seconds = current_time('timestamp') - $start_time;

        $remaining_seconds = max(0, ($this->timeout_minutes * 60) - $elapsed_seconds);

        $modal_show_seconds = max(0, ($this->modal_show_minutes * 60) - $elapsed_seconds);

        

        ?>

        <script type="text/javascript">

        jQuery(document).ready(function($) {

            var remainingTime = <?php echo $remaining_seconds; ?>;

            var modalShowTime = <?php echo $modal_show_seconds; ?>;

            var modalAutoCloseTime = <?php echo $this->modal_auto_close_minutes * 60; ?>;

            var orderId = <?php echo $order_id; ?>;

            var modalShown = false;

            var modalTimer = null;

            var popupId = 78512;

            

            function showPaymentExpiredModal() {

                if (modalShown) {

                    return;

                }

                modalShown = true;



                if (typeof BreakdancePopup !== 'undefined' && BreakdancePopup.runAction) {

                    var popupExists = $('[data-breakdance-popup-id="' + popupId + '"]').length > 0;

                    

                    if (!popupExists) {

                        return;

                    }

                    

                    BreakdancePopup.runAction(popupId, 'open');

                    

                    modalTimer = setTimeout(function() {

                        cancelOrder();

                    }, modalAutoCloseTime * 1000);

                }

            }

            

            // Extend payment timeout function

            function extendPayment() {

                $.ajax({

                    url: '<?php echo admin_url("admin-ajax.php"); ?>',

                    type: 'POST',

                    data: {

                        action: 'extend_payment_timeout',

                        order_id: orderId,

                        nonce: '<?php echo wp_create_nonce("extend_payment_timeout"); ?>'

                    },

                    success: function(response) {

                        if (response.success) {

                            // Close modal window

                            closeModal();

                            

                            // Reset modal shown flag

                            modalShown = false;

                            

                            // Schedule new modal display after 1 minute

                            setTimeout(function() {

                                showPaymentExpiredModal();

                            }, <?php echo $this->modal_show_minutes * 60 * 1000; ?>);

                        }

                    }

                });

            }

            

            // Cancel order function

            function cancelOrder() {

                $.ajax({

                    url: '<?php echo admin_url("admin-ajax.php"); ?>',

                    type: 'POST',

                    data: {

                        action: 'cancel_payment_timeout',

                        order_id: orderId,

                        nonce: '<?php echo wp_create_nonce("cancel_payment_timeout"); ?>'

                    },

                    success: function(response) {

                        if (response.success) {

                            // Close modal window

                            closeModal();

                            

                            // Redirect to edit page

                            window.location.replace(response.data.redirect_url);

                        }

                    },

                    error: function(xhr, status, error) {

                        // In case of error, still redirect

                        closeModalAndRedirect();

                    }

                });

            }

            

            // Close modal window function

            function closeModal() {

                // Close Breakdance modal window

                if (typeof breakdanceClosePopup === 'function') {

                    breakdanceClosePopup('payment-expired-popup');

                }

                

                // Clear timer

                if (modalTimer) {

                    clearTimeout(modalTimer);

                    modalTimer = null;

                }

            }

            

            // Close modal window and redirect function

            function closeModalAndRedirect() {

                cancelOrder();

            }

            

            // Timer for showing modal window

            if (modalShowTime > 0) {

                setTimeout(function() {

                    showPaymentExpiredModal();

                }, modalShowTime * 1000);

            } else if (modalShowTime <= 0 && remainingTime > 0) {

                showPaymentExpiredModal();

            }

            

            $(document).on('click', '#cancel-payment-btn', function(e) {

                e.preventDefault();

                cancelOrder();

            });

        });

        </script>

        <?php

    }

    

    /**

     * Проверяет, что мы на странице оплаты

     */

    private function is_payment_page() {

        global $wp;

        

        return (

            is_wc_endpoint_url('order-pay') ||

            (isset($wp->query_vars['order-pay']) && !empty($wp->query_vars['order-pay'])) ||

            (isset($_GET['pay_for_order']) && $_GET['pay_for_order'] === 'true')

        );

    }

    

    /**

     * Получает ID текущего заказа со страницы оплаты

     */

    private function get_current_order_id() {

        global $wp;

        

        if (isset($wp->query_vars['order-pay'])) {

            return absint($wp->query_vars['order-pay']);

        }

        

        // Альтернативный способ

        if (preg_match('/\/checkout\/order-pay\/(\d+)\//', $_SERVER['REQUEST_URI'], $matches)) {

            return absint($matches[1]);

        }

        

        return 0;

    }

    

    /**

     * Получает ID черновика notice для редиректа

     */

    private function get_notice_draft_id($order_id) {

        $order = wc_get_order($order_id);

        if (!$order) {

            return 1;

        }

        

        // Ищем связанный family notice через мета-данные заказа

        $family_notice_id = $order->get_meta('_family_notice_id');

        if ($family_notice_id) {

            return $family_notice_id;

        }

        

        // Если не найдено, ищем последний draft notice

        $notices = get_posts(array(

            'post_type' => 'family-notices',

            'post_status' => 'draft',

            'posts_per_page' => 1,

            'orderby' => 'date',

            'order' => 'DESC'

        ));

        

        return !empty($notices) ? $notices[0]->ID : 1;

    }

    

    /**

     * AJAX обработчик проверки статуса заказа

     */

    public function check_order_status() {

        check_ajax_referer('check_order_status', 'nonce');

        

        $order_id = intval($_POST['order_id']);

        $order = wc_get_order($order_id);

        

        if (!$order) {

            wp_send_json_error('Order not found');

        }

        

        wp_send_json_success(array(

            'status' => $order->get_status(),

            'order_id' => $order_id

        ));

    }

}



global $family_notice_payment_timeout;
$family_notice_payment_timeout = new FamilyNoticePaymentTimeout();



add_action('woocommerce_order_status_changed', function($order_id, $old_status, $new_status) {

    if ($new_status === 'processing' || $new_status === 'completed') {

        wp_clear_scheduled_hook('payment_timeout_cancel_order', array($order_id));
        
        $order = wc_get_order($order_id);
        $family_notice_id = $order ? $order->get_meta('_family_notice_id') : null;
        
        if ($family_notice_id && get_post_type($family_notice_id) === 'family-notices') {
            wp_clear_scheduled_hook('family_notice_payment_expired', array($family_notice_id));
        }

    }
    
    if ($new_status === 'failed' && in_array($old_status, ['pending', 'processing'])) {
        
        $order = wc_get_order($order_id);
        $family_notice_id = $order ? $order->get_meta('_family_notice_id') : null;
        
        if ($family_notice_id && get_post_type($family_notice_id) === 'family-notices') {
            
            $existing_modal = wp_next_scheduled('payment_timeout_show_modal', array($order_id));
            $existing_cancel = wp_next_scheduled('payment_timeout_cancel_order', array($order_id));
            
            if (!$existing_modal && !$existing_cancel) {
                global $family_notice_payment_timeout;
                if ($family_notice_payment_timeout) {
                    $family_notice_payment_timeout->schedule_order_timeout($order_id);
                }
            }
            
        }
    }

}, 10, 3);





// Keep default WooCommerce emails enabled for family notice orders



/**

 * Centralized handler for family notice payment cancellation

 * This ensures consistent behavior regardless of cancellation source

 */

add_action('family_notice_payment_cancel', function($family_notice_id, $reason = 'unknown') {

    if (!$family_notice_id) {

        return;

    }

    

    $notice_post = get_post($family_notice_id);

    if (!$notice_post || $notice_post->post_type !== 'family-notices' || $notice_post->post_status !== 'payment') {

        error_log("Family notice #{$family_notice_id} not found, wrong type, or not in payment status. Current status: " . ($notice_post ? $notice_post->post_status : 'not found'));

        return;

    }

    

    // Cancel any scheduled family_notice_payment_expired event

    wp_clear_scheduled_hook('family_notice_payment_expired', array($family_notice_id));

    

    // Clear payment-related meta data FIRST to prevent status recalculation

    delete_post_meta($family_notice_id, '_payment_status');

    delete_post_meta($family_notice_id, '_payment_start_time');

    delete_post_meta($family_notice_id, '_payment_ttl');

    delete_post_meta($family_notice_id, '_payment_started_at');

    delete_post_meta($family_notice_id, '_related_order_id');

    

    // Temporarily disable status recalculation hook to prevent interference

    remove_action('save_post_family-notices', function($post_id, $post, $update) {

        // защита от ревизий/автосейва/не того типа

        if (

            wp_is_post_revision($post_id) ||

            (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||

            get_post_type($post_id) !== 'family-notices'

        ) {

            return;

        }



        // reentrancy-guard на случай внутреннего wp_update_post()

        static $in_recalc = [];

        if (!empty($in_recalc[$post_id])) return;

        $in_recalc[$post_id] = true;



        // единый источник истины

        fn_recalc_family_notice_status($post_id);



        unset($in_recalc[$post_id]);

    }, 99, 3);

    

    // Change status to draft with error checking

    $result = wp_update_post(['ID' => $family_notice_id, 'post_status' => 'draft'], true);

    

    if (is_wp_error($result)) {

        $errors = $result->get_error_messages();

        foreach ($errors as $error) {

            error_log("Error updating family notice #{$family_notice_id} status: " . $error);

        }

        

        // Try direct database update as fallback

        global $wpdb;

        $db_result = $wpdb->update(

            $wpdb->posts,

            ['post_status' => 'draft'],

            ['ID' => $family_notice_id],

            ['%s'],

            ['%d']

        );

        

        if ($db_result === false) {

            error_log("Database update also failed for family notice #{$family_notice_id}");

            return;

        }

    }

    

    // Aggressive cache clearing

    clean_post_cache($family_notice_id);

    wp_cache_delete($family_notice_id, 'posts');

    wp_cache_delete($family_notice_id, 'post_meta');

    

    // Re-enable status recalculation hook

    add_action('save_post_family-notices', function($post_id, $post, $update) {

        // защита от ревизий/автосейва/не того типа

        if (

            wp_is_post_revision($post_id) ||

            (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||

            get_post_type($post_id) !== 'family-notices'

        ) {

            return;

        }



        // reentrancy-guard на случай внутреннего wp_update_post()

        static $in_recalc = [];

        if (!empty($in_recalc[$post_id])) return;

        $in_recalc[$post_id] = true;



        // единый источник истины

        fn_recalc_family_notice_status($post_id);



        unset($in_recalc[$post_id]);

    }, 99, 3);

    

    // Add cancellation meta data

    update_post_meta($family_notice_id, '_payment_cancelled', current_time('timestamp'));

    update_post_meta($family_notice_id, '_payment_cancellation_reason', $reason);

    

    // Verify the change worked

    $updated_post = get_post($family_notice_id);

    if ($updated_post && $updated_post->post_status === 'draft') {

        error_log("Successfully changed family notice #{$family_notice_id} status to draft");

    } else {

        error_log("Failed to change family notice #{$family_notice_id} status to draft. Current status: " . ($updated_post ? $updated_post->post_status : 'not found'));

    }

    

    // Trigger timeout redirect event if needed

    if (in_array($reason, ['user_cancel', 'auto_timeout'])) {

        do_action('family_notice_timeout_redirect', $family_notice_id, $reason);

    }

}, 10, 2);



/**

 * Handler for timeout redirects - executes after status change is complete

 */

add_action('family_notice_timeout_redirect', function($family_notice_id, $reason) {

    // Only handle redirects for user cancellation (AJAX will handle it)

    // Auto timeout redirects are handled differently (page reload)

    if ($reason === 'user_cancel') {

        // This will be handled by the AJAX response in cancel_payment_timeout

        return;

    }

}, 10, 2);