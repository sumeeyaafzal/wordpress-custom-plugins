<?php
/**
 * Plugin Name: Booster Demo Result Checker
 * Description: Manage demo result records and look them up using randomly generated access codes.
 * Version: 1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPL-2.0-only
 * Text Domain: booster-demo-results
 */
if (!defined('ABSPATH')) { exit; }

add_action('init', function () {
    register_post_type('bw_demo_result', array(
        'labels' => array('name' => 'Demo Results', 'singular_name' => 'Demo Result'),
        'public' => false, 'show_ui' => true, 'show_in_menu' => true,
        'show_in_rest' => false, 'supports' => array('title'),
        'menu_icon' => 'dashicons-clipboard', 'capability_type' => 'post',
    ));
});
add_action('add_meta_boxes_bw_demo_result', function ($post) {
    add_meta_box('bw_demo_result_data', 'Result details', function ($post) {
        wp_nonce_field('bw_demo_result_save', 'bw_demo_result_nonce');
        $score = get_post_meta($post->ID, '_bw_demo_score', true);
        $code = get_post_meta($post->ID, '_bw_demo_code', true);
        echo '<p><label for="bw_demo_score">Result (demo data only)</label></p><input id="bw_demo_score" name="bw_demo_score" type="text" maxlength="120" class="widefat" value="' . esc_attr($score) . '">';
        echo '<p>Access code: <code>' . esc_html($code ?: 'Generated on save') . '</code></p>';
        echo '<p>Publish the record to allow lookup. Do not enter personal or sensitive information.</p>';
    }, 'bw_demo_result', 'normal', 'high');
});
add_action('save_post_bw_demo_result', function ($id) {
    if (wp_is_post_autosave($id) || wp_is_post_revision($id) || !current_user_can('edit_post', $id)) { return; }
    if (!isset($_POST['bw_demo_result_nonce']) || !is_string($_POST['bw_demo_result_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bw_demo_result_nonce'])), 'bw_demo_result_save')) { return; }
    if (isset($_POST['bw_demo_score']) && is_string($_POST['bw_demo_score'])) {
        update_post_meta($id, '_bw_demo_score', sanitize_text_field(wp_unslash($_POST['bw_demo_score'])));
    }
    if (!get_post_meta($id, '_bw_demo_code', true)) {
        update_post_meta($id, '_bw_demo_code', bin2hex(random_bytes(16)));
    }
});
add_shortcode('bw_result_checker', function () {
    $message = '';
    if (isset($_POST['bw_demo_lookup'])) {
        $nonce = isset($_POST['bw_demo_lookup_nonce']) && is_string($_POST['bw_demo_lookup_nonce']) ? sanitize_text_field(wp_unslash($_POST['bw_demo_lookup_nonce'])) : '';
        $code = isset($_POST['bw_demo_access']) && is_string($_POST['bw_demo_access']) ? strtolower(trim(wp_unslash($_POST['bw_demo_access']))) : '';
        if (wp_verify_nonce($nonce, 'bw_demo_lookup') && preg_match('/^[a-f0-9]{32}$/D', $code)) {
            $ids = get_posts(array('post_type' => 'bw_demo_result', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_bw_demo_code', 'meta_value' => $code, 'no_found_rows' => true));
            if ($ids) { $message = 'Result: ' . get_post_meta($ids[0], '_bw_demo_score', true); }
        }
        if (!$message) { $message = 'No result found. Check your access code or reload the page.'; }
    }
    $field_id = wp_unique_id('bw-demo-access-');
    ob_start(); ?>
    <form method="post" class="bw-result-checker">
        <?php wp_nonce_field('bw_demo_lookup', 'bw_demo_lookup_nonce', false); ?>
        <p><label for="<?php echo esc_attr($field_id); ?>">Result access code</label><br>
        <input id="<?php echo esc_attr($field_id); ?>" name="bw_demo_access" type="text" maxlength="32" minlength="32" required autocomplete="off"></p>
        <p><button type="submit" name="bw_demo_lookup" value="1">Check result</button></p>
    </form>
    <?php if ($message) : ?><p role="status"><?php echo esc_html($message); ?></p><?php endif; ?>
    <?php return ob_get_clean();
});
