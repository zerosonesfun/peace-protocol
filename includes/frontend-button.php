<?php
defined('ABSPATH') || exit;

// Frontend button rendering is now handled in enqueue-assets.php

add_action('wp_footer', function () {
    // Remove front page check so federated login works on any page
    // if (!is_front_page()) {
    //     return;
    // }
    $hide_auto_button = get_option('peaceprotocol_hide_auto_button', '0');
    $show_after_login = function_exists('peaceprotocol_should_show_post_login_modal') && peaceprotocol_should_show_post_login_modal();
    if ($hide_auto_button === '1' && !$show_after_login) {
        return;
    }

    if (function_exists('peaceprotocol_render_hand_button')) {
        peaceprotocol_render_hand_button();
        if ($hide_auto_button === '1') {
            echo '<style>#peace-protocol-button{display:none!important}</style>';
        }
    }
});

// REST API endpoint for subscribing to a feed after sending peace
add_action('rest_api_init', function () {
    register_rest_route('peace-protocol/v1', '/subscribe', [
        'methods' => 'POST',
        'callback' => function ($request) {
            $feed_url = esc_url_raw(trim((string) $request['feed_url']));
            if (!$feed_url || !peaceprotocol_is_safe_remote_url($feed_url)) {
                return new WP_Error('missing_feed_url', 'Missing feed_url', ['status' => 400]);
            }
            if (!function_exists('peaceprotocol_subscribe_to_feed') || !peaceprotocol_subscribe_to_feed($feed_url)) {
                return new WP_Error('subscribe_failed', 'Could not subscribe to feed', ['status' => 400]);
            }
            return ['success' => true];
        },
        'permission_callback' => function() {
            return current_user_can('manage_options');
        },
    ]);
});

// AJAX handler for subscribing to a feed after sending peace (backup for sites with REST API disabled)
add_action('wp_ajax_peaceprotocol_subscribe_feed', function() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Unauthorized', 403);
    }
    if (!isset($_POST['feed_url']) || !isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'peaceprotocol_subscribe_feed')) {
        wp_send_json_error('Missing feed_url or invalid nonce');
    }
    $feed_url = esc_url_raw(trim((string) wp_unslash($_POST['feed_url'])));
    if (!$feed_url || !peaceprotocol_is_safe_remote_url($feed_url)) {
        wp_send_json_error('Invalid feed_url');
    }
    if (!function_exists('peaceprotocol_subscribe_to_feed') || !peaceprotocol_subscribe_to_feed($feed_url)) {
        wp_send_json_error('Could not subscribe to feed');
    }
    wp_send_json_success();
});

