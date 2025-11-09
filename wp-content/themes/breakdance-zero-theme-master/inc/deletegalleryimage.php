<?php
// CR-24 AJAX handler for deleting gallery image
add_action('wp_ajax_atrest_delete_gallery_image_unique', 'atrest_delete_gallery_image_unique');
add_action('wp_ajax_nopriv_atrest_delete_gallery_image_unique', 'atrest_delete_gallery_image_unique');
function atrest_delete_gallery_image_unique() {
    // Check nonce
    if (!isset($_POST['_ajax_nonce']) || !wp_verify_nonce($_POST['_ajax_nonce'], 'delete_gallery_image')) {
        wp_send_json_error(['message' => 'Security check failed (nonce).']);
    }
    // Check user is logged in
    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => 'You must be logged in to delete images.']);
    }
    $image_id = isset($_POST['image_id']) ? intval($_POST['image_id']) : 0;
    if (!$image_id) {
        wp_send_json_error(['message' => 'Missing image ID.']);
    }
    // Check if user is the author of the image
    $author_id = get_post_field('post_author', $image_id);
    if ((int)$author_id !== get_current_user_id()) {
        wp_send_json_error(['message' => 'You can only delete your own images.']);
    }
    // Try to delete the attachment
    $deleted = wp_delete_attachment($image_id, true);
    if ($deleted) {
        wp_send_json_success();
    } else {
        wp_send_json_error(['message' => 'Failed to delete image.']);
    }
}