<?php
defined('ABSPATH') || exit;

// Register federated_peer role on plugin activation
add_action('init', function() {
    $federated_caps = array(
            'read' => true,
            'edit_posts' => false,
            'delete_posts' => false,
            'publish_posts' => false,
            'upload_files' => false,
            'edit_pages' => false,
            'edit_others_posts' => false,
            'edit_others_pages' => false,
            'delete_pages' => false,
            'delete_others_posts' => false,
            'delete_others_pages' => false,
            'manage_categories' => false,
            'moderate_comments' => false,
            'manage_links' => false,
            'import' => false,
            'unfiltered_html' => false,
            'edit_dashboard' => false,
            'update_plugins' => false,
            'delete_plugins' => false,
            'install_plugins' => false,
            'update_themes' => false,
            'install_themes' => false,
            'update_core' => false,
            'list_users' => false,
            'remove_users' => false,
            'add_users' => false,
            'promote_users' => false,
            'edit_theme_options' => false,
            'delete_themes' => false,
            'export' => false,
            'manage_network' => false,
            'manage_sites' => false,
            'manage_network_users' => false,
            'manage_network_themes' => false,
            'manage_network_options' => false,
            'upgrade_network' => false,
            'setup_network' => false,
            'activate_plugins' => false,
            'deactivate_plugins' => false,
            'edit_plugins' => false,
            'edit_themes' => false,
            'edit_files' => false,
            'edit_users' => false,
            'create_users' => false,
            'delete_users' => false,
            'unfiltered_upload' => false,
            'edit_private_posts' => false,
            'read_private_posts' => false,
            'edit_private_pages' => false,
            'read_private_pages' => false,
            'edit_published_posts' => false,
            'delete_published_posts' => false,
            'edit_published_pages' => false,
            'publish_pages' => false,
            'delete_published_pages' => false,
            'delete_private_pages' => false,
            'delete_private_posts' => false,
    );

    $role = get_role('federated_peer');
    if (!$role) {
        add_role('federated_peer', __('Federated Peer', 'peace-protocol'), $federated_caps);
        $role = get_role('federated_peer');
    }

    if ($role) {
        foreach ($federated_caps as $cap => $grant) {
            if ($grant) {
                $role->add_cap($cap);
            } else {
                $role->remove_cap($cap);
            }
        }
    }
});

// Block admin access for federated users
add_action('admin_init', function() {
    if (wp_doing_ajax()) {
        return;
    }
    if (is_user_logged_in() && current_user_can('federated_peer') && !current_user_can('manage_options')) {
        wp_die(esc_html__('Access denied. Federated users cannot access the admin area.', 'peace-protocol'), 403);
    }
});

// Block admin bar for federated users
add_action('after_setup_theme', function() {
    if (is_user_logged_in() && current_user_can('federated_peer') && !current_user_can('manage_options')) {
        show_admin_bar(false);
    }
});

// Create or get federated user for a site
function peaceprotocol_get_or_create_federated_user($site_url) {
    return peaceprotocol_get_or_create_site_user($site_url);
}

// Log in federated user
function peaceprotocol_login_federated_user($site_url) {
    $user = peaceprotocol_get_or_create_federated_user($site_url);
    if (!$user || !peaceprotocol_is_federated_account($user, get_user_meta($user->ID, 'federated_site', true))) {
        return false;
    }

    return $user;
}

// Handle federated authorization code return
function peaceprotocol_handle_federated_auth_return($auth_code, $federated_site, $state) {
    return false;
}

function peaceprotocol_handle_federated_auth_return_legacy($auth_code, $federated_site, $state) {
    // error_log('Peace Protocol: Handling federated auth return - code: ' . $auth_code . ', site: ' . $federated_site . ', state: ' . $state);
    
    // Get all authorizations
    $authorizations = get_option('peaceprotocol_authorizations', array());
    // error_log('Peace Protocol: All authorizations: ' . print_r($authorizations, true));
    
    // Check if authorization code exists
    if (!isset($authorizations[$auth_code])) {
        // error_log('Peace Protocol: Invalid authorization code: ' . $auth_code);
        // error_log('Peace Protocol: Available codes: ' . implode(', ', array_keys($authorizations)));
        return false;
    }
    
    $auth_data = $authorizations[$auth_code];
    // error_log('Peace Protocol: Authorization data: ' . print_r($auth_data, true));
    
    // Check if authorization code is expired
    if ($auth_data['expires'] < time()) {
        // error_log('Peace Protocol: Authorization code expired: ' . $auth_code . ' (expires: ' . $auth_data['expires'] . ', current time: ' . time() . ')');
        // Remove expired authorization
        unset($authorizations[$auth_code]);
        update_option('peaceprotocol_authorizations', $authorizations);
        return false;
    }
    
    // Check if authorization code has already been used
    if ($auth_data['used']) {
        // error_log('Peace Protocol: Authorization code already used: ' . $auth_code);
        return false;
    }
    
    // Mark authorization code as used
    $authorizations[$auth_code]['used'] = true;
    update_option('peaceprotocol_authorizations', $authorizations);
    // error_log('Peace Protocol: Authorization code is valid, marking as used');
    
    // Get the federated site URL from the authorization data
    $federated_site = $auth_data['site_url'];
    
    // Create and log in federated user
    $user = peaceprotocol_login_federated_user($federated_site);
    
    if ($user) {
        // error_log('Peace Protocol: Creating federated user representing site: ' . $federated_site);
        
        // Set session flag to show peace modal
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $_SESSION['peace_show_modal_after_login'] = true;
        $_SESSION['peace_federated_site'] = $federated_site;
        
        // error_log('Peace Protocol: Successfully logged in federated user for site: ' . $federated_site);
        return true;
    } else {
        // error_log('Peace Protocol: Failed to log in federated user for site: ' . $federated_site);
        return false;
    }
}

// Add federated user info to comment form
add_filter('comment_form_defaults', function($defaults) {
    if (is_user_logged_in() && current_user_can('federated_peer') && !current_user_can('manage_options')) {
        $current_user = wp_get_current_user();
        // translators: %s is the display name of the currently logged-in user.
        $defaults['title_reply'] = sprintf(__('Logged in as %s', 'peace-protocol'), $current_user->display_name);
    }
    return $defaults;
});

// Modify comment author for federated users
add_filter('get_comment_author', function($author, $comment_id, $comment) {
    if ($comment && $comment->user_id) {
        $user = get_user_by('id', $comment->user_id);
        if ($user && $user->has_cap('federated_peer') && !$user->has_cap('manage_options')) {
            $federated_site = get_user_meta($user->ID, 'federated_site', true);
            if ($federated_site) {
                return $user->display_name . ' (' . $federated_site . ')';
            } else {
                return $user->display_name . ' (Federated)';
            }
        }
    }
    return $author;
}, 10, 3); 