<?php

// === Create parent menu: Advertisement ===
add_action('admin_menu', function () {
  add_menu_page(
    'Advertisement Dashboard',
    'Advertisement',
    'manage_options',
    'advertisement-dashboard',
    'render_advertisement_dashboard',
    'dashicons-megaphone',
    25
  );
});

// === Dashboard with navigation buttons ===
function render_advertisement_dashboard() {
  // Get unpaid invoices
  $unpaid_invoices = get_posts([
    'post_type'     => 'invoice',
    'posts_per_page'=> -1,
    'post_status'   => 'publish',
    'meta_query'    => [
      [
        'key'     => 'status',
        'value'   => 'Unpaid',
        'compare' => '='
      ]
    ]
  ]);

  $unpaid_count = count($unpaid_invoices);

  // Sort upcoming unpaid by custom field "month" (assumes format like "July 2025")
  usort($unpaid_invoices, function($a, $b) {
    $month_a = strtotime(get_field('month', $a->ID));
    $month_b = strtotime(get_field('month', $b->ID));
    return $month_a - $month_b;
  });

  ?>
  <div class="wrap">
    <h1 style="margin-bottom: 0.3em;">Advertisement Management</h1>
    <p style="font-size: 14px; color: #555; max-width: 700px;">
      Manage all advertising operations: create advertisers, assign advertisements, and issue invoices.
    </p>

    <!-- Unpaid Summary -->
    <div style="background: #fff3f3; border: 1px solid #d63638; padding: 20px; margin: 20px 0; max-width: 900px;">
      <h2 style="margin-top: 0;">🔔 Unpaid Invoices: <?php echo $unpaid_count; ?></h2>
      <?php if ($unpaid_count > 0): ?>
        <ul style="padding-left: 20px; font-size: 14px;">
          <?php foreach (array_slice($unpaid_invoices, 0, 3) as $invoice): 
            $title = get_the_title($invoice);
            $due = get_field('month', $invoice->ID);
            $link = get_edit_post_link($invoice->ID);
          ?>
            <li>
              <a href="<?php echo esc_url($link); ?>"><?php echo esc_html($title); ?></a>
              <?php if ($due): ?> – due <strong><?php echo esc_html($due); ?></strong><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p style="font-size: 14px;">No unpaid invoices at the moment.</p>
      <?php endif; ?>
    </div>

    <!-- Action buttons -->
    <p style="margin-bottom: 2em;">
      <a href="<?php echo admin_url('edit.php?post_type=advertiser'); ?>" class="button button-primary">Manage Advertisers</a>
      <a href="<?php echo admin_url('edit.php?post_type=advertisement'); ?>" class="button button-primary">Manage Advertisements</a>
      <a href="<?php echo admin_url('edit.php?post_type=invoice'); ?>" class="button button-primary">Manage Invoices</a>
    </p>

    <div style="background: #fff; border: 1px solid #ccd0d4; padding: 20px; margin-bottom: 30px; max-width: 900px;">
      <h2 style="margin-top: 0;">📋 How to Issue an Invoice</h2>
      <ol style="font-size: 14px; line-height: 1.7; padding-left: 20px;">
        <li>Go to the <strong>Invoices</strong> section and click <strong>Add New</strong>.</li>
        <li>Enter a title like <code>Invoice – Zen Dental (July 2025)</code>.</li>
        <li>Select the related <strong>Advertisement</strong>.</li>
        <li>
          After selection, the following fields will be auto-filled:
          <ul style="margin-top: 0.5em; list-style: circle; padding-left: 20px;">
            <li>Rate per Click</li>
            <li>Rate per View</li>
            <li>Click Count</li>
            <li>View Count</li>
            <li>Total Amount (auto-calculated)</li>
          </ul>
        </li>
        <li>You may adjust these values manually before saving.</li>
        <li>Select the invoice status: <strong>Unpaid / Paid / Overdue</strong>.</li>
        <li>Add optional notes (e.g., “Due by August 5”).</li>
        <li>After saving, a PDF will be auto-generated (coming soon).</li>
        <li>Download the PDF and email it manually to the advertiser.</li>
      </ol>
    </div>

    <div style="display: flex; flex-wrap: wrap; gap: 20px; max-width: 900px;">
      <div style="flex: 1 1 48%; background: #fff; border: 1px solid #ccd0d4; padding: 20px;">
        <h2 style="margin-top: 0;">👥 Advertisers</h2>
        <p style="font-size: 14px;">
          Store frequent clients in the <strong>Advertisers</strong> section. When adding a new advertisement, select the relevant advertiser from the list.
        </p>
      </div>

      <div style="flex: 1 1 48%; background: #fff; border: 1px solid #ccd0d4; padding: 20px;">
        <h2 style="margin-top: 0;">📢 Advertisements</h2>
        <p style="font-size: 14px;">
          Each advertisement represents a banner on your site. You can assign:
        </p>
        <ul style="font-size: 14px; padding-left: 20px; list-style: disc;">
          <li>Linked Advertiser</li>
          <li>Ad type/position</li>
          <li>Click and view rates</li>
          <li>Status: active/inactive</li>
          <li>Stats: click & view counters</li>
        </ul>
      </div>
    </div>
  </div>
  <?php
}

// === Register CPTs ===
add_action('init', function () {
  register_post_type('advertiser', [
    'labels' => ['name' => 'Advertisers', 'singular_name' => 'Advertiser'],
    'public' => false,
    'show_ui' => true,
    'show_in_menu' => false,
    'supports' => ['title'],
  ]);

  register_post_type('advertisement', [
    'labels' => ['name' => 'Advertisements', 'singular_name' => 'Advertisement'],
    'public' => false,
    'show_ui' => true,
    'show_in_menu' => false,
    'supports' => ['title'],
  ]);

  register_post_type('invoice', [
    'labels' => ['name' => 'Invoices', 'singular_name' => 'Invoice'],
    'public' => false,
    'show_ui' => true,
    'show_in_menu' => false,
    'supports' => ['title'],
  ]);
});


// === AJAX to get rates from selected Advertisement ===
add_action('wp_ajax_get_ad_rates', function () {
  $ad_id = intval($_POST['ad_id'] ?? 0);
  if (!$ad_id) wp_send_json_error(['msg' => 'Missing ad_id']);

  wp_send_json_success([
    'rate_per_click' => get_field('rate_per_click', $ad_id) ?: 0,
    'rate_per_view'  => get_field('rate_per_view', $ad_id) ?: 0,
    'clicks_total'   => get_field('clicks', $ad_id) ?: 0,
    'views_total'    => get_field('views', $ad_id) ?: 0,
  ]);
});


// === JS: populate rate fields dynamically on advertisement select ===
add_action('acf/input/admin_footer', function () {
  ?>
  <script>
    (function($){
      acf.addAction('ready', function(){
        const adField = acf.getFields({ name: 'advertisement' })[0];
        if (!adField) return;

        adField.on('change', function () {
          const adId = adField.val();
          if (!adId) return;

          $.post(ajaxurl, {
            action: 'get_ad_rates',
            ad_id: adId
          }, function(response) {
            if (response.success) {
              const data = response.data;

              setFieldValue('rate_per_click', data.rate_per_click);
              setFieldValue('rate_per_view', data.rate_per_view);
              setFieldValue('clicks_total', data.clicks_total);
              setFieldValue('views_total', data.views_total);

              const total =
                (parseFloat(data.rate_per_click || 0) * parseFloat(data.clicks_total || 0)) +
                (parseFloat(data.rate_per_view  || 0) * parseFloat(data.views_total  || 0)) +
                (parseFloat($('.acf-field[data-name="one_time_charge"] input').val() || 0));
              setFieldValue('amount_total', total.toFixed(2));
            }
          });
        });

        function setFieldValue(fieldName, value) {
          const field = $('.acf-field[data-name="' + fieldName + '"] input');
          if (field.length) {
            field.val(value).trigger('input');
          }
        }

        // Add event listener for one-time charge field
        const oneTimeChargeField = $('.acf-field[data-name="one_time_charge"] input');
        if (oneTimeChargeField.length) {
          oneTimeChargeField.on('input', function() {
            const rateClick = parseFloat($('.acf-field[data-name="rate_per_click"] input').val() || 0);
            const rateView = parseFloat($('.acf-field[data-name="rate_per_view"] input').val() || 0);
            const clicksTotal = parseFloat($('.acf-field[data-name="clicks_total"] input').val() || 0);
            const viewsTotal = parseFloat($('.acf-field[data-name="views_total"] input').val() || 0);
            const oneTimeCharge = parseFloat($(this).val() || 0);
            
            const total = (rateClick * clicksTotal) + (rateView * viewsTotal) + oneTimeCharge;
            setFieldValue('amount_total', total.toFixed(2));
          });
        }

      });
    })(jQuery);
  </script>
  <?php
});

add_shortcode('ad_banner', function ($atts) {
  $atts = shortcode_atts([
    'type' => '',
  ], $atts, 'ad_banner');

  $ad_type = $atts['type'];

  $ads = get_posts([
    'post_type'      => 'advertisement',
    'posts_per_page' => 1,
    'post_status'    => 'publish',
	'orderby'        => 'rand',
	'cache_results'  => false,
	'ads_query'      => uniqid(),
	'suppress_filters' => true,
    'meta_query'     => [
      [
        'key'     => 'is_active',
        'value'   => '1',
        'compare' => '='
      ],
      [
        'key'     => 'ad_type',
        'value'   => $ad_type,
        'compare' => '='
      ]
    ]
  ]);

  if (empty($ads)) return '';
  //shuffle($ads);
  $ad = $ads[0];
  
  ob_start();

    $id = $ad->ID;

    // Update views
    $views = (int) get_field('views', $id);
    update_field('views', $views + 1, $id);

    $img_data = get_field('banner_image', $id);
    $img_url  = is_array($img_data) ? $img_data['url'] : '';
    $link     = esc_url(get_field('banner_link', $id));

    if ($img_url){
		?>
		<div class="ad-banner  ad-type-<?php echo esc_attr(sanitize_key($ad_type)) ?>" data-ad-id="<?php echo esc_attr($id); ?>">
		  <a href="<?php echo $link; ?>" target="_blank" class="ad-click-link">
			<img src="<?php echo esc_url($img_url); ?>" alt="Advertisement" style="max-width:100%;">
		  </a>
		</div>
		<?php
	}

  return ob_get_clean();
});

add_action('wp_footer', function () {
  ?>
  <script>
    document.addEventListener('click', function(e) {
      const link = e.target.closest('.ad-click-link');
      if (!link) return;

      const wrapper = link.closest('.ad-banner');
      const adId = wrapper?.dataset?.adId;

      if (adId) {
        fetch('<?php echo admin_url('admin-ajax.php'); ?>?action=ad_click&id=' + adId);
      }
    });
  </script>
  <?php
});

add_action('wp_ajax_nopriv_ad_click', 'track_ad_click');
add_action('wp_ajax_ad_click', 'track_ad_click');

function track_ad_click() {
  $id = intval($_GET['id'] ?? 0);
  if (!$id) wp_send_json_error('Missing ID');

  $clicks = (int)get_field('clicks', $id);
  update_field('clicks', $clicks + 1, $id);

  wp_send_json_success(['new_clicks' => $clicks + 1]);
}

// === Add "Generate PDF & Send" button with sent log to Invoice admin ===
add_action('edit_form_after_title', function () {
  global $post;
  if ($post->post_type !== 'invoice') return;

  $send_url = wp_nonce_url(
    admin_url('admin-ajax.php?action=generate_invoice_email&post_id=' . $post->ID),
    'generate_invoice_' . $post->ID
  );

  $sent = get_post_meta($post->ID, 'sent_timestamp', true);
  $log_text = $sent
    ? 'Last sent: <strong>' . date('F j, Y H:i', intval($sent)) . '</strong>'
    : '<em>Not sent yet</em>';

  echo '<div style="margin:20px 0; display: flex; align-items: center; gap: 20px;">';
  echo '<a href="' . esc_url($send_url) . '" class="button button-primary">📄 Generate PDF & Send</a>';
  echo '<div style="font-size: 13px; color: #666;">' . $log_text . '</div>';
  echo '</div>';
});

add_action('wp_ajax_generate_invoice_email', function () {
  $post_id = intval($_GET['post_id'] ?? 0);
  if (!$post_id || get_post_type($post_id) !== 'invoice') {
    wp_die('Invalid invoice ID.');
  }

  if (!wp_verify_nonce($_GET['_wpnonce'] ?? '', 'generate_invoice_' . $post_id)) {
    wp_die('Security check failed.');
  }

  // === Load DomPDF ===
  require_once get_template_directory() . '/lib/dompdf/autoload.inc.php';
  $options = new \Dompdf\Options();
  $options->set('defaultFont', 'DejaVu Sans');
  $options->setIsRemoteEnabled(true); // ← вдруг пригодится

  $dompdf = new \Dompdf\Dompdf($options);

  // === Get fields ===
  $advertisement = get_field('advertisement', $post_id);
  if (!$advertisement) wp_die('No advertisement selected.');

  $advertiser = get_field('advertiser', $advertisement);
  if (!$advertiser) wp_die('No advertiser linked.');

  $email = get_field('email', $advertiser);
  if (!$email || !is_email($email)) wp_die('Invalid advertiser email.');

  $month      = get_field('month', $post_id) ?: 'this month';
  $clicks     = get_field('clicks_total', $post_id) ?: 0;
  $views      = get_field('views_total', $post_id) ?: 0;
  $one_time_charge = get_field('one_time_charge', $post_id) ?: 0;
  $rate_click = get_field('rate_per_click', $post_id) ?: 0;
  $rate_view  = get_field('rate_per_view', $post_id) ?: 0;
  $amount     = get_field('amount_total', $post_id) ?: 0;

  // === Convert logo to base64 ===
  // Get logo from ACF options
  $logo = get_field('logotype', 'option');
  $logo_url = is_array($logo) ? $logo['url'] : $logo;
  if (!$logo_url) $logo_url = content_url('/uploads/2025/03/cropped-AtRest-logo.jpg');
  $logo_data = @file_get_contents($logo_url);
  $logo_base64 = $logo_data ? base64_encode($logo_data) : '';
  $logo_src = $logo_base64 ? 'data:image/jpeg;base64,' . $logo_base64 : '';

  // === PDF HTML ===
  $pdf_html = '
  <html>
    <head><style>
      body { font-family: DejaVu Sans, sans-serif; font-size: 14px; }
      h1 { color: #802F36; }
      table { width: 100%; border-collapse: collapse; margin-top: 20px; }
      td, th { padding: 8px; border: 1px solid #ccc; }
    </style></head>
    <body>
      ' . ($logo_src ? '<img src="' . $logo_src . '" width="150" style="margin-bottom: 20px;" />' : '') . '
      <h1>Invoice</h1>
      <p><strong>Billing Period:</strong> ' . esc_html($month) . '</p>
      <p><strong>Advertiser:</strong> ' . get_the_title($advertiser) . '</p>
      <table>
        <tr><th>Description</th><th>Rate</th><th>Quantity</th><th>Total</th></tr>';
  
  // Show clicks row (even if zero)
  $pdf_html .= '<tr><td>Clicks</td><td>€' . number_format($rate_click, 2) . '</td><td>' . $clicks . '</td><td>€' . number_format($clicks * $rate_click, 2) . '</td></tr>';
  
  // Show views row (even if zero)
  $pdf_html .= '<tr><td>Views</td><td>€' . number_format($rate_view, 2) . '</td><td>' . $views . '</td><td>€' . number_format($views * $rate_view, 2) . '</td></tr>';
  
  // Show one-time charge row (even if zero)
  $pdf_html .= '<tr><td>One-time Charge</td><td>€' . number_format($one_time_charge, 2) . '</td><td>1</td><td>€' . number_format($one_time_charge, 2) . '</td></tr>';
  
  $pdf_html .= '<tr><th colspan="3" style="text-align:right">Total:</th><th>€' . number_format($amount, 2) . '</th></tr>
      </table>
      <p style="margin-top: 40px;">If you have any questions, contact <a href="mailto:support@atrest.ie">support@atrest.ie</a></p>
    </body>
  </html>';

  // === Generate PDF ===
  $dompdf->loadHtml($pdf_html);
  $dompdf->setPaper('A4', 'portrait');
  $dompdf->render();
  $pdf_output = $dompdf->output();
  $pdf_path = tempnam(sys_get_temp_dir(), 'invoice_') . '.pdf';
  file_put_contents($pdf_path, $pdf_output);

  // === Email ===
  // Get logo from ACF options for email
  $logo = get_field('logotype', 'option');
  $logo_url_email = is_array($logo) ? $logo['url'] : $logo;
  if (!$logo_url_email) $logo_url_email = content_url('/uploads/2025/03/AtRest-logo.jpg');
  
  $message = sprintf('
  <table role="presentation" border="0" width="100%%" cellspacing="0" cellpadding="0" bgcolor="#FAFAFA">
    <tbody>
      <tr>
        <td style="padding: 56px 20px" align="center">
          <table style="max-width: 662px" width="100%%" cellspacing="0" cellpadding="0">
            <tr>
              <td align="left" style="padding-bottom: 24px">
                <img src="%s" alt="At Rest" width="163" height="48">
              </td>
            </tr>
          </table>
          <table style="max-width: 662px;background:#fff;border-radius:8px;padding:32px" width="100%%" cellspacing="0" cellpadding="0">
            <tr>
              <td style="font-family:Roboto,Arial;font-size:22px;color:#858b96;font-weight:500;padding-bottom:24px">
                Your monthly invoice from At Rest
              </td>
            </tr>
            <tr>
              <td style="font-family:Roboto,Arial;font-size:18px;color:#151411;line-height:1.5em;padding-bottom:24px">
                Please find attached the invoice for your advertisement for the period: <strong>%s</strong>.
              </td>
            </tr>
            <tr>
              <td style="font-family:Roboto,Arial;font-size:16px;line-height:1.5em;padding:24px 0">
                If you have any questions, contact us at
                <a style="border-bottom:1px solid #802F36;color:#802f36;text-decoration:none" href="mailto:support@atrest.ie">support@atrest.ie</a>
              </td>
            </tr>
            <tr>
              <td style="font-family:Roboto,Arial;font-size:18px;line-height:1.5em;color:#151411">
                Best regards,<br/>At Rest
              </td>
            </tr>
          </table>
        </td>
      </tr>
    </tbody>
  </table>', esc_url($logo_url_email), esc_html($month));

  $headers = [
    'Content-Type: text/html; charset=UTF-8',
    'From: At Rest <noreply@' . $_SERVER['HTTP_HOST'] . '>',
  ];

  $success = wp_mail($email, 'Invoice from At Rest', $message, $headers, [$pdf_path]);

  if ($success) {
    update_post_meta($post_id, 'sent_timestamp', time());
    unlink($pdf_path);
    wp_redirect(admin_url('edit.php?post_type=invoice&sent=1'));
    exit;
  } else {
    unlink($pdf_path);
    wp_die('Failed to send invoice email.');
  }
});

// === Show success notice after sending invoice email ===
add_action('admin_notices', function () {
  if (isset($_GET['sent']) && $_GET['sent'] == 1) {
    echo '<div class="notice notice-success is-dismissible"><p>✅ Invoice email sent successfully.</p></div>';
  }
});