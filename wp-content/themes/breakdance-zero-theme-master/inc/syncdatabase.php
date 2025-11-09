<?php
// Sync Database
add_action('admin_enqueue_scripts', function () {
    if (!current_user_can('manage_options')) return;

    wp_add_inline_script('jquery-core', 'var ajaxurl = "' . admin_url('admin-ajax.php') . '";');
});

function get_coordinates_from_google($full_address) {
    $api_key = 'AIzaSyBNGdnqoD67K9PEhSoYz-vSMaPS7kZKa34';
    $address = urlencode($full_address);
    $url = "https://maps.googleapis.com/maps/api/geocode/json?address=$address&key=$api_key";

    $response = wp_remote_get($url);
    if (is_wp_error($response)) return false;

    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (empty($data['results'][0]) || !is_array($data['results'][0])) return false;

    $result = $data['results'][0];

    if (!isset($result['geometry']['location'])) return false;
    $geometry = $result['geometry']['location'];

    if (!isset($result['address_components']) || !is_array($result['address_components'])) return false;

    $components = $result['address_components'];
    $town = '-';
    $eircode = '-';

    $priority_order = [
        'locality',
        'postal_town',
        'sublocality',
        'neighborhood',
        'administrative_area_level_2',
        'route',
    ];

    foreach ($priority_order as $type) {
        foreach ($components as $c) {
            if (isset($c['types']) && in_array($type, $c['types'])) {
                $town = $c['long_name'] ?? '-';
                break 2;
            }
        }
    }

    foreach ($components as $c) {
        if (isset($c['types']) && in_array('postal_code', $c['types'])) {
            $eircode = $c['long_name'] ?? '-';
        }
    }

    return [
        'town'    => $town,
        'address' => $result['formatted_address'] ?? '-',
        'eircode' => $eircode,
        'lat'     => $geometry['lat'],
        'lng'     => $geometry['lng'],
    ];
}

function get_best_geocode($church, $county, $category) {
    $api_key = 'AIzaSyBNGdnqoD67K9PEhSoYz-vSMaPS7kZKa34';
    $variants = [
        "{$church}, {$county}, Ireland",
        "{$church}, {$category}, {$county}, Ireland",
    ];
    foreach ($variants as $address) {
        $url = "https://maps.googleapis.com/maps/api/geocode/json?address=" . urlencode($address) . "&key=$api_key";
        $response = wp_remote_get($url);
        if (is_wp_error($response)) continue;
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if (!empty($data['results'][0]['geometry']['location'])) {
            $result = $data['results'][0];
            $geometry = $result['geometry']['location'];
            $components = $result['address_components'] ?? [];
            $town = '-';
            $eircode = '-';
            $priority_order = [
                'locality', 'postal_town', 'sublocality', 'neighborhood', 'administrative_area_level_2', 'route',
            ];
            foreach ($priority_order as $type) {
                foreach ($components as $c) {
                    if (isset($c['types']) && in_array($type, $c['types'])) {
                        $town = $c['long_name'] ?? '-';
                        break 2;
                    }
                }
            }
            foreach ($components as $c) {
                if (isset($c['types']) && in_array('postal_code', $c['types'])) {
                    $eircode = $c['long_name'] ?? '-';
                }
            }
            return [
                'town'    => $town,
                'address' => $result['formatted_address'] ?? '-',
                'eircode' => $eircode,
                'lat'     => $geometry['lat'],
                'lng'     => $geometry['lng'],
            ];
        }
    }
    return false;
}

add_action('admin_menu', function () {
    add_management_page('Sync Churches to Map', 'Sync Churches to Map', 'manage_options', 'sync-churches-map', 'render_sync_churches_page');
});

function render_sync_churches_page() {
    $total_db_items = atrest_get_total_database_items();
    $last_sync = atrest_get_last_sync_time();
    ?>
    <div class="wrap">
        <h1>Sync Churches to Map</h1>
        <div class="metabox-holder columns-1" id="atrest-sync-metaboxes">
            <div class="postbox">
                <div class="postbox-header"><h2 class="hndle">Sync Progress</h2></div>
                <div class="inside">
                    <div id="atrest-status-bar" style="display:flex; align-items:center; gap:12px; margin-bottom:16px;">
                        <span id="atrest-status-icon" style="font-size:22px;">🟡</span>
                        <span id="atrest-status-text" style="font-weight:600;">Waiting to start...</span>
                        <span id="atrest-last-sync" style="margin-left:auto; color:#888; font-size:13px;">
                            Last sync: <span id="atrest-last-sync-value"><?php echo esc_html($last_sync ? date('d M Y, H:i', strtotime($last_sync)) : 'Never'); ?></span>
                        </span>
                    </div>
                    <div style="margin-bottom: 16px;">
                        <button id="start-sync" class="button button-primary">Start Sync</button>
                    </div>
                    <div id="sync-status" style="margin-bottom: 16px;">
                        <div id="sync-progress-bar-container">
                            <div id="sync-progress-bar"></div>
                        </div>
                        <div style="display:flex; align-items:center; gap:16px;">
                            <p id="sync-counter" style="margin: 0px 0 0 0; font-weight: bold;">0 / 0</p>
                            <span id="sync-success-count" style="color:#46b450; font-size:13px;"></span>
                            <span id="sync-error-count" style="color:#dc3232; font-size:13px;"></span>
                            <span id="sync-db-total" style="margin-left:auto; color:#0073aa; font-size:13px;">Total in database: <b><?php echo esc_html($total_db_items); ?></b></span>
                        </div>
                        <ul id="sync-log"></ul>
                        <button id="copy-logs" class="button" style="margin-top:8px; display:none;">Copy logs</button>
                    </div>
                </div>
            </div>
            <div class="postbox">
                <div class="postbox-header"><h2 class="hndle">What is the Sync Tool?</h2></div>
                <div class="inside">
                    <p><strong>Sync Churches to Map</strong> is a powerful tool designed to help you <strong>automatically synchronize</strong> all churches and cemeteries from your <a href="<?php echo admin_url('edit.php?post_type=database'); ?>" target="_blank" class="button-link">main database</a> to your interactive site map. This ensures your map is always up to date and accurate for your visitors.</p>
                    <ul>
                        <li><strong>Automated Data Transfer:</strong> No need to manually copy or update locations. The sync tool does it for you.</li>
                        <li><strong>Reliable &amp; Fast:</strong> Even large databases are processed efficiently, with real-time progress and logs.</li>
                        <li><strong>Safe &amp; Reversible:</strong> You can reset the sync at any time if you need to start over or fix an error.</li>
                    </ul>
                    <p><em>Keep your map fresh and your users happy with just a few clicks!</em></p>
                </div>
            </div>
            <div class="postbox">
                <div class="postbox-header"><h2 class="hndle">How to Use the Sync Tool</h2></div>
                <div class="inside">
                    <p><strong>Follow these steps to synchronize your data:</strong></p>
                    <ol>
                        <li><strong>Start the Sync:</strong> Click the <b>Start Sync</b> button above. The process will begin immediately.</li>
                        <li><strong>Do Not Close the Page:</strong> Please keep this page open until the sync is complete. You will see a progress bar and detailed logs as the process runs.</li>
                        <li><strong>Review the Results:</strong> Once finished, check the logs for any errors or important messages. All new locations will be visible on your map.</li>
                    </ol>
                    <p>If you encounter any issues, you can always reset the sync and try again.</p>
                </div>
            </div>
            <div class="postbox">
                <div class="postbox-header"><h2 class="hndle">FAQ &amp; Help</h2></div>
                <div class="inside">
                    <p><strong>What if I see an error?</strong> Check the log for details. Most errors are related to missing data or network issues. Try resetting and running the sync again.</p>
                    <p><strong>Why is my sync slow?</strong> Large databases or slow internet connections can affect speed. The tool is optimized for reliability and will finish as soon as possible.</p>
                    <p><strong>Can I use the site while syncing?</strong> Yes, but do not close or reload this page until the sync is complete.</p>
                    <p><strong>Where can I edit my database?</strong> <a href="<?php echo admin_url('edit.php?post_type=database'); ?>" target="_blank" class="button-link">Open Database Admin</a></p>
                </div>
            </div>
            <div class="postbox">
                <div class="postbox-header"><h2 class="hndle">Reset Sync State</h2></div>
                <div class="inside">
                    <p><strong>Need to start over?</strong> If something went wrong or you want to restart the process, simply click the button below. <b>This will clear all progress and logs</b>, allowing you to begin a fresh sync.</p>
                    <ul>
                        <li><strong>Common reasons to reset:</strong></li>
                        <li>Sync was interrupted or failed</li>
                        <li>You updated your database and want to re-sync</li>
                        <li>You want to clear previous results and start clean</li>
                    </ul>
                    <button id="reset-sync" class="button button-secondary" style="margin-top:10px;">Reset Sync State</button>
                </div>
            </div>
        </div>
        <style>
            #atrest-sync-metaboxes .inside { padding: 16px 12px; }
            #atrest-sync-metaboxes p { margin-top: 0; margin-bottom: 0; }
            #sync-progress-bar-container {
                background: #f3f4f5;
                border-radius: 6px;
                height: 28px;
                width: 100%;
                box-shadow: 0 1px 2px rgba(0,0,0,0.03);
                overflow: hidden;
                margin-bottom: 8px;
            }
            #sync-progress-bar {
                height: 100%;
                width: 0;
                background: linear-gradient(90deg, #0073aa 0%, #229fd8 100%);
                transition: width 0.4s;
                display: flex;
                align-items: center;
                justify-content: flex-end;
                color: #fff;
                font-weight: bold;
                font-size: 15px;
                padding-right: 12px;
            }
            #sync-log {
                max-height: 300px;
                overflow-y: scroll;
                border: 1px solid #ccd0d4;
                padding: 10px;
                background: #fff;
                border-radius: 4px;
                margin-top: 10px;
                font-size: 14px;
            }
            .log-success { color: #46b450; }
            .log-error { color: #dc3232; }
            .log-info { color: #0073aa; }
            @keyframes spin { 100% { transform: rotate(360deg); } }
            #atrest-sync-metaboxes ul ul { list-style-type: disc; margin-left: 24px; }
        </style>
        <script>
        document.addEventListener('DOMContentLoaded', () => {
            const startBtn = document.getElementById('start-sync');
            const bar = document.getElementById('sync-progress-bar');
            const barContainer = document.getElementById('sync-progress-bar-container');
            const counter = document.getElementById('sync-counter');
            const log = document.getElementById('sync-log');
            const preloader = document.getElementById('atrest-sync-preloader');
            const statusBar = document.getElementById('atrest-status-bar');
            const statusIcon = document.getElementById('atrest-status-icon');
            const statusText = document.getElementById('atrest-status-text');
            const lastSync = document.getElementById('atrest-last-sync-value');
            const successCount = document.getElementById('sync-success-count');
            const errorCount = document.getElementById('sync-error-count');
            const dbTotal = document.getElementById('sync-db-total');
            const copyLogsBtn = document.getElementById('copy-logs');
            let syncActive = false;
            let lastLogLength = 0;
            let syncAttempted = false;

            function showPreloader(show) {
                // No-op: preloader removed
            }

            function updateProgress() {
                return fetch(ajaxurl + '?action=sync_churches_progress')
                    .then(res => res.json())
                    .then(data => {
                        const percent = (data.total > 0 ? data.done / data.total : 0) * 100;
                        bar.style.width = percent + '%';
                        bar.textContent = percent > 7 ? `${Math.round(percent)}%` : '';
                        if (percent < 1) {
                            bar.style.paddingRight = '0';
                        } else {
                            bar.style.paddingRight = '12px';
                        }
                        // Show/hide counter and log
                        if (data.in_progress || data.done > 0) {
                            counter.style.display = '';
                            log.style.display = '';
                            copyLogsBtn.style.display = log.children.length > 0 ? '' : 'none';
                            if (data.in_progress) {
                                startBtn.style.display = 'none';
                            } else {
                                startBtn.style.display = '';
                            }
                        } else {
                            counter.style.display = 'none';
                            log.style.display = 'none';
                            copyLogsBtn.style.display = 'none';
                            startBtn.style.display = '';
                        }
                        counter.textContent = `Completed ${data.done} of ${data.total}`;
                        // Count successes and errors
                        let success = 0, error = 0;
                        (data.log || []).forEach(m => {
                            if (m && m.includes('✅')) success++;
                            if (m && (m.includes('❌') || m.toLowerCase().includes('error'))) error++;
                        });
                        successCount.textContent = success ? `Success: ${success}` : '';
                        errorCount.textContent = error ? `Errors: ${error}` : '';
                        // Log rendering
                        log.innerHTML = (data.log || [])
                            .filter(m => m && m !== 'false')
                            .map(m => {
                                let type = 'info';
                                if (m.includes('✅')) type = 'success';
                                if (m.includes('❌') || m.toLowerCase().includes('error')) type = 'error';
                                return `<li class="log-${type}">${m}</li>`;
                            }).join('');
                        // Auto-scroll log to bottom if new logs
                        if (log.children.length > lastLogLength) {
                            log.scrollTop = log.scrollHeight;
                        }
                        lastLogLength = log.children.length;
                        // Status bar
                        if (data.in_progress) {
                            statusIcon.textContent = '🔄';
                            statusText.textContent = 'Sync in progress...';
                        } else if (data.done >= data.total && data.total > 0) {
                            statusIcon.textContent = '✅';
                            statusText.textContent = 'Sync completed!';
                        } else if (data.total === 0 && syncAttempted) {
                            statusIcon.textContent = '⚠️';
                            statusText.textContent = 'No data to sync. Please check your database.';
                        } else {
                            statusIcon.textContent = '🟡';
                            statusText.textContent = 'Waiting to start...';
                        }
                        // Last sync time
                        fetch(window.location.href, {method:'HEAD'}) // dummy fetch to trigger PHP
                        .then(() => {
                            // Optionally, could update lastSync here if needed
                        });
                    });
            }

            // Warn user before leaving if sync is active
            window.addEventListener('beforeunload', function(e) {
                if (syncActive) {
                    e.preventDefault();
                    e.returnValue = 'Sync is still in progress. Are you sure you want to leave?';
                    return 'Sync is still in progress. Are you sure you want to leave?';
                }
            });

            startBtn.addEventListener('click', () => {
                syncAttempted = true;
                fetch(ajaxurl + '?action=sync_churches_progress')
                    .then(res => res.json())
                    .then(data => {
                        if (data.in_progress && data.done < data.total) {
                            alert('Sync is already in progress. Please wait until it finishes.');
                            return;
                        }

                        alert('Sync started! Please do not close this page.');
                        showPreloader(true);
                        fetch(ajaxurl + '?action=sync_churches_trigger')
                            .then(() => {
                                updateProgress();
                                const interval = setInterval(() => {
                                    updateProgress().then(data => {
                                        if (data.done >= data.total) {
                                            clearInterval(interval);
                                            showPreloader(false);
                                        }
                                    });
                                }, 1000);
                            });
                    });
            });

            // Hide counter and log by default
            counter.style.display = 'none';
            log.style.display = 'none';

            updateProgress(); // run immediately

            // Add reset sync button logic
            const resetBtn = document.getElementById('reset-sync');
            resetBtn.addEventListener('click', () => {
                if (!confirm('Are you sure you want to reset the sync state?')) return;
                fetch(ajaxurl + '?action=sync_churches_reset')
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Failed to reset sync state.');
                        }
                    })
                    .catch(() => alert('Error resetting sync state.'));
            });

            // Copy logs to clipboard
            copyLogsBtn.addEventListener('click', () => {
                const text = Array.from(log.children).map(li => li.textContent).join('\n');
                navigator.clipboard.writeText(text).then(() => {
                    copyLogsBtn.textContent = 'Copied!';
                    setTimeout(() => { copyLogsBtn.textContent = 'Copy logs'; }, 1200);
                });
            });
        });
        </script>
    </div>
    <?php
}

add_action('wp_ajax_sync_churches_trigger', function () {
    if (!current_user_can('manage_options')) wp_die();

    if (get_transient('map_sync_in_progress')) {
        wp_send_json_error('Sync already in progress.');
    }

    $old = new WP_Query([
        'post_type' => 'map-location',
        'meta_key' => '_auto_created',
        'meta_value' => '1',
        'posts_per_page' => -1,
        'fields' => 'ids',
    ]);
    foreach ($old->posts as $id) {
        wp_delete_post($id, true);
    }

    $queue = [];

    $query = new WP_Query([
        'post_type' => 'database',
        'posts_per_page' => -1,
        'post_status' => 'publish',
    ]);

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $county = get_the_title();

            if (have_rows('denomination')) {
                while (have_rows('denomination')) {
                    the_row();
                    $category = get_sub_field('denomination-name');
                    if (!$category || !have_rows('church')) continue;

                    while (have_rows('church')) {
                        the_row();
                        $church = get_sub_field('church-name');
                        if (!$church) continue;

                        $key = md5($church . '|' . $county . '|' . $category);
                        $queue[] = compact('church', 'county', 'category', 'key');
                    }
                }
            }
        }
        wp_reset_postdata();
    }

    $total = count($queue); // Count total before limiting

    set_transient('map_sync_log', [], HOUR_IN_SECONDS);
    set_transient('map_sync_total', $total, HOUR_IN_SECONDS);
    set_transient('map_sync_done', 0, HOUR_IN_SECONDS);
    set_transient('map_sync_in_progress', true, HOUR_IN_SECONDS);

    foreach ($queue as $item) {
        as_enqueue_async_action('map_sync_create_post', [ $item ]);
    }

    wp_die();
});

function log_sync_debug($message) {
    $log = get_transient('map_sync_log') ?: [];
    $log[] = '🛠 ' . $message;
    set_transient('map_sync_log', $log, HOUR_IN_SECONDS);
}

add_action('map_sync_create_post', function ($args) {
    if (!is_array($args)) return;

    $church = $args['church'] ?? null;
    $county = $args['county'] ?? null;
    $category = $args['category'] ?? null;

    if (!$church || !$county || !$category) return;

    $geo = get_best_geocode($church, $county, $category);
    if (!is_array($geo)) return;

    $post_id = wp_insert_post([
        'post_title'  => $church,
        'post_type'   => 'map-location',
        'post_status' => 'publish',
        'post_author' => get_current_user_id() ?: 1,
    ]);

    if (is_wp_error($post_id)) return;

    update_field('county', sanitize_title($county), $post_id);
    update_field('category', sanitize_title($category), $post_id);
    update_field('town', $geo['town'], $post_id);
    update_field('address', $geo['address'], $post_id);
    update_field('eircode', $geo['eircode'], $post_id);
    update_field('latitude', $geo['lat'], $post_id);
    update_field('longitude', $geo['lng'], $post_id);
    update_post_meta($post_id, '_auto_created', '1');

    log_sync_debug('✅ Created: ' . $church);

    $done = (int) get_transient('map_sync_done') + 1;
    $total = (int) get_transient('map_sync_total');
    set_transient('map_sync_done', $done, HOUR_IN_SECONDS);

    if ($done >= $total) {
        delete_transient('map_sync_in_progress');
        atrest_set_last_sync_time();
    }
});

add_action('wp_ajax_sync_churches_progress', function () {
    if (!current_user_can('manage_options')) wp_die();

    wp_send_json([
        'done' => (int) get_transient('map_sync_done'),
        'total' => (int) get_transient('map_sync_total'),
        'log' => (array) get_transient('map_sync_log'),
        'in_progress' => (bool) get_transient('map_sync_in_progress'),
    ]);
});

add_action('admin_bar_menu', function($admin_bar) {
    if (!current_user_can('administrator')) return;

    $admin_bar->add_node([
        'id'    => 'sync_churches_to_map',
        'title' => '🔄 Sync Database',
        'href'  => admin_url('tools.php?page=sync-churches-map'),
        'meta'  => [
            'title' => 'Sync Churches to Map Locations'
        ],
    ]);
}, 100);

add_action('init', function () {
    if (defined('DOING_AJAX') && DOING_AJAX && !class_exists('ActionScheduler')) {
        include_once WP_PLUGIN_DIR . '/action-scheduler/action-scheduler.php';
    }
});

function reset_map_sync_state() {
    delete_transient('map_sync_log');
    delete_transient('map_sync_total');
    delete_transient('map_sync_done');
    delete_transient('map_sync_in_progress');
    if (function_exists('as_unschedule_all_actions')) {
        as_unschedule_all_actions('map_sync_create_post');
    }
}

add_action('wp_ajax_sync_churches_reset', function () {
    if (!current_user_can('manage_options')) wp_die();
    reset_map_sync_state();
    wp_send_json_success('Sync state reset.');
});


// preload from database
add_action('admin_enqueue_scripts', function($hook) {
    global $post_type, $post;

    if (($hook === 'post-new.php' || $hook === 'post.php') && $post_type === 'map-location') {
        $database_posts = get_posts([
            'post_type'      => 'database',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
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

        // Selected ACF values (main fields)
        $selected_county = get_field('county', $post->ID);
        $selected_town = get_field('town', $post->ID);
        $selected_category = get_field('category', $post->ID);

        wp_enqueue_script(
            'map-location-admin',
            site_url('/wp-content/js/map-location-admin.js'), // adjust the JS file name as needed
            ['jquery'],
            null,
            true
        );

        wp_localize_script('map-location-admin', 'mapLocationData', [
            'counties' => $counties,
            'churchMap' => $church_data,
            'selectedCounty' => $selected_county ?: '',
            'selectedTown' => $selected_town ?: '',
            'selectedCategory' => $selected_category ?: '',
        ]);
    }
});

// Helper: get total items in database
function atrest_get_total_database_items() {
    $query = new WP_Query([
        'post_type' => 'database',
        'posts_per_page' => -1,
        'post_status' => 'publish',
    ]);
    $total = 0;
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            if (have_rows('denomination')) {
                while (have_rows('denomination')) {
                    the_row();
                    if (!have_rows('church')) continue;
                    while (have_rows('church')) {
                        the_row();
                        $church = get_sub_field('church-name');
                        if ($church) $total++;
                    }
                }
            }
        }
        wp_reset_postdata();
    }
    return $total;
}
// Helper: get last sync time
function atrest_get_last_sync_time() {
    return get_option('atrest_last_sync_time');
}
// Helper: set last sync time
function atrest_set_last_sync_time() {
    update_option('atrest_last_sync_time', current_time('mysql'));
}