<?php
defined('ABSPATH') || exit;

function peaceprotocol_disable_page_cache() {
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    if (!defined('DONOTCACHEOBJECT')) {
        define('DONOTCACHEOBJECT', true);
    }
    if (!defined('DONOTCACHEDB')) {
        define('DONOTCACHEDB', true);
    }

    if (!headers_sent()) {
        nocache_headers();
        header('X-LiteSpeed-Cache-Control: no-cache');
        header('Cache-Control: no-cache, must-revalidate, max-age=0, no-store, private');
    }

    do_action('litespeed_control_set_nocache', 'peace protocol auth');
}

function peaceprotocol_request_is_auth_flow() {
    $uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '';
    if ($uri === '') {
        return false;
    }

    foreach (array('peace_get_token', 'peace_protocol_authorize', 'peace_indieauth_authorization', 'peace_indieauth_callback', 'peace_indieauth_token', 'peace_indieauth_metadata', 'peace_indieauth_auth', 'peace_authorization_code') as $flag) {
        if (isset($_GET[$flag])) {
            return true;
        }
    }

    return (bool) preg_match('#/(peace-protocol-authorize|peace-indieauth-authorization|peace-indieauth-callback|peace-indieauth-token|peace-indieauth-metadata)/?#', $uri);
}

if (peaceprotocol_request_is_auth_flow()) {
    peaceprotocol_disable_page_cache();
}

function peaceprotocol_normalize_url($url) {
    $url = esc_url_raw(trim((string) $url));
    if (!$url) {
        return '';
    }

    $parts = wp_parse_url($url);
    if (empty($parts['scheme']) || empty($parts['host'])) {
        return '';
    }

    $scheme = strtolower($parts['scheme']);
    if ($scheme !== 'http' && $scheme !== 'https') {
        return '';
    }

    $host = strtolower($parts['host']);
    $port = '';
    if (isset($parts['port'])) {
        $port_number = (int) $parts['port'];
        if (!(($scheme === 'http' && $port_number === 80) || ($scheme === 'https' && $port_number === 443))) {
            $port = ':' . $port_number;
        }
    }
    $path = isset($parts['path']) ? untrailingslashit($parts['path']) : '';

    return $scheme . '://' . $host . $port . $path;
}

function peaceprotocol_absolutize_url($url, $base) {
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $url)) {
        return $url;
    }
    if (strpos($url, '//') === 0) {
        $scheme = wp_parse_url($base, PHP_URL_SCHEME);
        return ($scheme ? $scheme : 'https') . ':' . $url;
    }

    $parts = wp_parse_url($base);
    if (empty($parts['scheme']) || empty($parts['host'])) {
        return '';
    }

    $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . (int) $parts['port'] : '');
    if (isset($url[0]) && $url[0] === '/') {
        return $origin . $url;
    }

    $path = isset($parts['path']) ? $parts['path'] : '/';
    $dir = preg_replace('#/[^/]*$#', '/', $path);
    return $origin . $dir . $url;
}

function peaceprotocol_html_link_href($html, $rel) {
    $rel = preg_quote($rel, '/');
    if (preg_match('/<link[^>]*rel=["\'][^"\']*' . $rel . '[^"\']*["\'][^>]*href=["\']([^"\']+)["\']/i', $html, $matches)) {
        return $matches[1];
    }
    if (preg_match('/<link[^>]*href=["\']([^"\']+)["\'][^>]*rel=["\'][^"\']*' . $rel . '[^"\']*["\']/i', $html, $matches)) {
        return $matches[1];
    }
    return '';
}

function peaceprotocol_site_is_local() {
    $host = peaceprotocol_url_host(home_url());
    return in_array($host, array('localhost', '127.0.0.1', '::1'), true) || substr($host, -6) === '.local' || peaceprotocol_is_private_host($host);
}

function peaceprotocol_urls_match($left, $right) {
    $a = peaceprotocol_normalize_url($left);
    $b = peaceprotocol_normalize_url($right);
    return $a && $b && strlen($a) === strlen($b) && hash_equals($a, $b);
}

function peaceprotocol_normalize_profile_url($url) {
    $url = esc_url_raw(trim((string) $url));
    $base = peaceprotocol_normalize_url($url);
    if (!$base) {
        return '';
    }

    $query = wp_parse_url($url, PHP_URL_QUERY);
    if (!is_string($query) || $query === '') {
        return $base;
    }

    parse_str($query, $vars);
    if (isset($vars['author']) && ctype_digit((string) $vars['author']) && count($vars) === 1) {
        return $base . '?author=' . (int) $vars['author'];
    }

    $query = preg_replace('/[\x00-\x1F\x7F]/', '', $query);
    return $query === '' ? $base : $base . '?' . $query;
}

function peaceprotocol_profile_urls_match($left, $right) {
    $a = peaceprotocol_normalize_profile_url($left);
    $b = peaceprotocol_normalize_profile_url($right);
    return $a && $b && strlen($a) === strlen($b) && hash_equals($a, $b);
}

function peaceprotocol_url_host($url) {
    $host = wp_parse_url($url, PHP_URL_HOST);
    return $host ? strtolower($host) : '';
}

function peaceprotocol_url_origin($url) {
    $parts = wp_parse_url($url);
    if (empty($parts['scheme']) || empty($parts['host'])) {
        return '';
    }

    $scheme = strtolower($parts['scheme']);
    $origin = $scheme . '://' . strtolower($parts['host']);
    if (!empty($parts['port'])) {
        $port = (int) $parts['port'];
        if (!(($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443))) {
            $origin .= ':' . $port;
        }
    }

    return $origin;
}

function peaceprotocol_plugin_endpoint($path, $query_flag) {
    if (get_option('permalink_structure')) {
        return home_url('/' . $path . '/');
    }

    return add_query_arg($query_flag, '1', home_url('/'));
}

function peaceprotocol_site_token_matches($token) {
    $tokens = get_option('peaceprotocol_tokens', array());
    if (!is_array($tokens) || empty($tokens[0]) || $token === '') {
        return false;
    }

    $active = (string) $tokens[0];
    $token = (string) $token;
    return strlen($active) === strlen($token) && hash_equals($active, $token);
}

function peaceprotocol_is_private_host($host) {
    $host = strtolower(trim($host, '[]'));
    if ($host === '' || $host === 'localhost' || substr($host, -6) === '.local') {
        return true;
    }

    $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return true;
    }

    return !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
}

function peaceprotocol_is_safe_remote_url($url) {
    $url = peaceprotocol_normalize_url($url);
    if (!$url) {
        return false;
    }

    $host = peaceprotocol_url_host($url);
    if (!$host) {
        return false;
    }

    if (peaceprotocol_url_origin($url) && peaceprotocol_url_origin($url) === peaceprotocol_url_origin(home_url('/'))) {
        return true;
    }

    $local_hosts = array('localhost', '127.0.0.1', '::1');
    if (peaceprotocol_site_is_local() && (in_array($host, $local_hosts, true) || substr($host, -6) === '.local' || peaceprotocol_is_private_host($host))) {
        return true;
    }

    return !peaceprotocol_is_private_host($host);
}

function peaceprotocol_is_local_remote_url($url) {
    if (!peaceprotocol_site_is_local()) {
        return false;
    }

    $host = peaceprotocol_url_host($url);
    return in_array($host, array('localhost', '127.0.0.1', '::1'), true) || substr($host, -6) === '.local' || peaceprotocol_url_origin($url) === peaceprotocol_url_origin(home_url('/'));
}

function peaceprotocol_safe_remote_get($url, $args = array()) {
    if (!peaceprotocol_is_safe_remote_url($url)) {
        return new WP_Error('unsafe_url', 'Unsafe URL');
    }

    $args = wp_parse_args($args, array(
        'timeout' => 15,
        'redirection' => 2,
        'reject_unsafe_urls' => true,
    ));

    if (peaceprotocol_is_local_remote_url($url)) {
        $args['reject_unsafe_urls'] = false;
        return wp_remote_get($url, $args);
    }

    return wp_safe_remote_get($url, $args);
}

function peaceprotocol_safe_remote_post($url, $args = array()) {
    if (!peaceprotocol_is_safe_remote_url($url)) {
        return new WP_Error('unsafe_url', 'Unsafe URL');
    }

    $args = wp_parse_args($args, array(
        'timeout' => 15,
        'redirection' => 2,
        'reject_unsafe_urls' => true,
    ));

    if (peaceprotocol_is_local_remote_url($url)) {
        $args['reject_unsafe_urls'] = false;
        return wp_remote_post($url, $args);
    }

    return wp_safe_remote_post($url, $args);
}

function peaceprotocol_random_token($bytes = 32) {
    return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
}

function peaceprotocol_pkce_challenge($verifier) {
    return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
}

function peaceprotocol_transient_key($prefix, $state) {
    return 'pp_' . $prefix . '_' . hash('sha256', $state);
}

function peaceprotocol_set_login_cookie($state) {
    $secure = is_ssl();
    setcookie('peaceprotocol_login', $state, array(
        'expires' => time() + 600,
        'path' => COOKIEPATH ? COOKIEPATH : '/',
        'domain' => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ));
    $_COOKIE['peaceprotocol_login'] = $state;
}

function peaceprotocol_clear_login_cookie() {
    setcookie('peaceprotocol_login', '', array(
        'expires' => time() - 3600,
        'path' => COOKIEPATH ? COOKIEPATH : '/',
        'domain' => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
        'secure' => is_ssl(),
        'httponly' => true,
        'samesite' => 'Lax',
    ));
    unset($_COOKIE['peaceprotocol_login']);
}

function peaceprotocol_pending_state_matches($state) {
    $cookie = isset($_COOKIE['peaceprotocol_login']) ? sanitize_text_field(wp_unslash($_COOKIE['peaceprotocol_login'])) : '';
    return $cookie && $state && strlen($cookie) === strlen($state) && hash_equals($cookie, $state);
}

function peaceprotocol_auth_fail($message) {
    peaceprotocol_clear_login_cookie();
    wp_die(esc_html($message), esc_html__('Authentication failed', 'peace-protocol'), array('response' => 400));
}

function peaceprotocol_is_federated_account($user, $site_url) {
    if (!$user instanceof WP_User) {
        return false;
    }
    if (user_can($user, 'manage_options') || !in_array('federated_peer', (array) $user->roles, true)) {
        return false;
    }

    $stored = get_user_meta($user->ID, 'federated_site', true);
    return $stored && peaceprotocol_profile_urls_match($stored, $site_url);
}

function peaceprotocol_unique_federated_username($site_url) {
    $host = peaceprotocol_url_host($site_url);
    $base = 'federated_' . preg_replace('/[^a-z0-9]+/', '_', strtolower($host));
    $base = trim($base, '_');
    if ($base === 'federated' || $base === '') {
        $base = 'federated_site';
    }

    $username = $base;
    $i = 2;
    while (username_exists($username)) {
        $username = $base . '_' . $i;
        $i++;
    }

    return $username;
}

function peaceprotocol_get_or_create_site_user($site_url, $display_name = '') {
    $site_url = peaceprotocol_normalize_profile_url($site_url);
    if (!$site_url) {
        return false;
    }

    $existing = get_users(array(
        'meta_key' => 'federated_site',
        'number' => -1,
    ));

    foreach ($existing as $candidate) {
        $stored = get_user_meta($candidate->ID, 'federated_site', true);
        if ($stored && peaceprotocol_profile_urls_match($stored, $site_url) && peaceprotocol_is_federated_account($candidate, $site_url)) {
            return $candidate;
        }
    }

    $username = peaceprotocol_unique_federated_username($site_url);
    $host = peaceprotocol_url_host($site_url);
    $email_host = strtolower(preg_replace('/[^a-z0-9.-]/', '', $host));
    if ($email_host === '' || strpos($email_host, '.') === false) {
        $email_host = 'federated.invalid';
    }
    $user_id = wp_create_user($username, wp_generate_password(64, true, true), $username . '@' . $email_host);
    if (is_wp_error($user_id)) {
        return false;
    }

    $user = new WP_User($user_id);
    $user->set_role('federated_peer');
    update_user_meta($user_id, 'federated_site', $site_url);
    if ($display_name) {
        wp_update_user(array(
            'ID' => $user_id,
            'display_name' => $display_name,
        ));
    } else {
        wp_update_user(array(
            'ID' => $user_id,
            'display_name' => sprintf(
                /* translators: %s: federated site hostname */
                __('Federated User from %s', 'peace-protocol'),
                $host
            ),
        ));
    }

    return new WP_User($user_id);
}

function peaceprotocol_login_site_user($user) {
    if (!$user instanceof WP_User || user_can($user, 'manage_options')) {
        return false;
    }
    if (!in_array('federated_peer', (array) $user->roles, true)) {
        return false;
    }
    if (function_exists('peaceprotocol_is_user_id_banned') && peaceprotocol_is_user_id_banned($user->ID)) {
        return false;
    }

    wp_set_current_user($user->ID);
    wp_set_auth_cookie($user->ID, true);
    update_user_meta($user->ID, 'peaceprotocol_show_modal', '1');
    peaceprotocol_clear_login_cookie();

    return true;
}

function peaceprotocol_finish_login_redirect() {
    wp_safe_redirect(add_query_arg('peace_show_modal', '1', home_url('/')));
    exit;
}

function peaceprotocol_should_show_post_login_modal() {
    if (!is_user_logged_in()) {
        return false;
    }

    if (isset($_GET['peace_show_modal']) && $_GET['peace_show_modal'] === '1') {
        return true;
    }

    return get_user_meta(get_current_user_id(), 'peaceprotocol_show_modal', true) === '1';
}

function peaceprotocol_indieauth_callback_url() {
    return peaceprotocol_plugin_endpoint('peace-indieauth-callback', 'peace_indieauth_callback');
}

function peaceprotocol_indieauth_authorization_url() {
    return peaceprotocol_plugin_endpoint('peace-indieauth-authorization', 'peace_indieauth_authorization');
}

function peaceprotocol_indieauth_token_url() {
    return peaceprotocol_plugin_endpoint('peace-indieauth-token', 'peace_indieauth_token');
}

function peaceprotocol_indieauth_metadata_url() {
    return peaceprotocol_plugin_endpoint('peace-indieauth-metadata', 'peace_indieauth_metadata');
}

function peaceprotocol_peace_authorize_url() {
    return peaceprotocol_plugin_endpoint('peace-protocol-authorize', 'peace_protocol_authorize');
}

function peaceprotocol_current_peace_authorize_url() {
    if (isset($_GET['peace_get_token']) && $_GET['peace_get_token'] === '1' && peaceprotocol_request_path() !== '/peace-protocol-authorize') {
        return home_url('/');
    }

    return peaceprotocol_peace_authorize_url();
}

function peaceprotocol_remote_peace_authorize_url($remote_site) {
    $remote_site = peaceprotocol_normalize_url($remote_site);
    if (!$remote_site) {
        return '';
    }

    return trailingslashit($remote_site) . 'peace-protocol-authorize/';
}

function peaceprotocol_current_profile_url() {
    return peaceprotocol_normalize_url(home_url('/'));
}

function peaceprotocol_current_user_can_authorize_indieauth() {
    return is_user_logged_in() && current_user_can('publish_posts');
}

function peaceprotocol_author_profile_url($user_id = 0) {
    $user_id = $user_id ? (int) $user_id : get_current_user_id();
    if (!$user_id) {
        return '';
    }

    return peaceprotocol_normalize_profile_url(get_author_posts_url($user_id));
}

function peaceprotocol_indieauth_claimed_profile($requested_me = '') {
    if (!peaceprotocol_current_user_can_authorize_indieauth()) {
        return '';
    }

    $user_id = get_current_user_id();
    $author_url = peaceprotocol_author_profile_url($user_id);
    $site_url = peaceprotocol_current_profile_url();
    $requested = $requested_me ? peaceprotocol_normalize_profile_url($requested_me) : '';

    if ($requested && $author_url && peaceprotocol_profile_urls_match($requested, $author_url)) {
        return $author_url;
    }

    $requested_query = $requested ? wp_parse_url($requested, PHP_URL_QUERY) : '';
    if (is_string($requested_query) && $requested_query !== '') {
        parse_str($requested_query, $requested_vars);
        if (isset($requested_vars['author']) && (int) $requested_vars['author'] === (int) $user_id) {
            return $author_url ? $author_url : $requested;
        }
    }

    $requested_is_site = !$requested
        || peaceprotocol_profile_urls_match($requested, $site_url)
        || peaceprotocol_profile_urls_match($requested, site_url('/'));

    if ($requested && !$requested_is_site) {
        return '';
    }

    if (current_user_can('manage_options')) {
        return $site_url;
    }

    return $author_url;
}

add_action('send_headers', function () {
    if (is_admin()) {
        return;
    }
    header('Link: <' . esc_url_raw(peaceprotocol_indieauth_metadata_url()) . '>; rel="indieauth-metadata"', false);
    header('Link: <' . esc_url_raw(peaceprotocol_indieauth_authorization_url()) . '>; rel="authorization_endpoint"', false);
    header('Link: <' . esc_url_raw(peaceprotocol_indieauth_token_url()) . '>; rel="token_endpoint"', false);
});

add_action('wp_head', function () {
    echo '<link rel="indieauth-metadata" href="' . esc_url(peaceprotocol_indieauth_metadata_url()) . '" />' . "\n";
    echo '<link rel="authorization_endpoint" href="' . esc_url(peaceprotocol_indieauth_authorization_url()) . '" />' . "\n";
    echo '<link rel="token_endpoint" href="' . esc_url(peaceprotocol_indieauth_token_url()) . '" />' . "\n";
});

function peaceprotocol_discover_indieauth_metadata($url) {
    $response = peaceprotocol_safe_remote_get($url, array(
        'headers' => array('Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'),
    ));

    $status = is_wp_error($response) ? 0 : (int) wp_remote_retrieve_response_code($response);
    if ($status !== 200 && $status !== 404) {
        return false;
    }

    $link_header = wp_remote_retrieve_header($response, 'link');
    if (is_array($link_header)) {
        $link_header = implode(', ', $link_header);
    }

    $metadata_url = '';
    $authorization_endpoint = '';
    $token_endpoint = '';

    if ($link_header) {
        foreach (explode(',', $link_header) as $link) {
            $parts = array_map('trim', explode(';', $link));
            $link_url = trim($parts[0], ' <>');
            $rel = '';
            foreach ($parts as $part) {
                if (stripos($part, 'rel=') === 0) {
                    $rel = trim(substr($part, 4), " \t\"'");
                }
            }
            $link_url = peaceprotocol_absolutize_url($link_url, $url);
            if ($rel === 'indieauth-metadata') {
                $metadata_url = $link_url;
            } elseif ($rel === 'authorization_endpoint') {
                $authorization_endpoint = $link_url;
            } elseif ($rel === 'token_endpoint') {
                $token_endpoint = $link_url;
            }
        }
    }

    $html = wp_remote_retrieve_body($response);
    if (!$metadata_url) {
        $metadata_url = peaceprotocol_absolutize_url(peaceprotocol_html_link_href($html, 'indieauth-metadata'), $url);
    }
    if (!$authorization_endpoint) {
        $authorization_endpoint = peaceprotocol_absolutize_url(peaceprotocol_html_link_href($html, 'authorization_endpoint'), $url);
    }
    if (!$token_endpoint) {
        $token_endpoint = peaceprotocol_absolutize_url(peaceprotocol_html_link_href($html, 'token_endpoint'), $url);
    }

    if ($metadata_url) {
        $metadata_url = peaceprotocol_absolutize_url($metadata_url, $url);
        $metadata_response = peaceprotocol_safe_remote_get($metadata_url, array(
            'headers' => array('Accept' => 'application/json'),
        ));
        if (!is_wp_error($metadata_response) && (int) wp_remote_retrieve_response_code($metadata_response) === 200) {
            $metadata = json_decode(wp_remote_retrieve_body($metadata_response), true);
            if (is_array($metadata) && !empty($metadata['authorization_endpoint'])) {
                $metadata['authorization_endpoint'] = peaceprotocol_absolutize_url($metadata['authorization_endpoint'], $metadata_url);
                if (!empty($metadata['token_endpoint'])) {
                    $metadata['token_endpoint'] = peaceprotocol_absolutize_url($metadata['token_endpoint'], $metadata_url);
                }
                if (!empty($metadata['issuer'])) {
                    $metadata['issuer'] = peaceprotocol_absolutize_url($metadata['issuer'], $url);
                }
                return $metadata;
            }
        }
    }

    if ($authorization_endpoint) {
        return array(
            'authorization_endpoint' => $authorization_endpoint,
            'token_endpoint' => $token_endpoint ? $token_endpoint : null,
        );
    }

    return false;
}

function peaceprotocol_client_redirect_allowed($client_id, $redirect_uri) {
    $client_id = peaceprotocol_normalize_url($client_id);
    $redirect_uri = esc_url_raw($redirect_uri);
    if (!$client_id || !$redirect_uri || !peaceprotocol_is_safe_remote_url($client_id) || !peaceprotocol_is_safe_remote_url($redirect_uri)) {
        return false;
    }

    if (!peaceprotocol_url_origin($client_id) || peaceprotocol_url_origin($client_id) !== peaceprotocol_url_origin($redirect_uri)) {
        return false;
    }

    $response = peaceprotocol_safe_remote_get($client_id);
    $status = is_wp_error($response) ? 0 : (int) wp_remote_retrieve_response_code($response);
    return $status >= 200 && $status < 400;
}

function peaceprotocol_remote_rest_index($site_url) {
    $site_url = peaceprotocol_normalize_url($site_url);
    if (!$site_url || !peaceprotocol_is_safe_remote_url($site_url)) {
        return false;
    }

    $candidates = array(
        trailingslashit($site_url) . 'wp-json/',
        add_query_arg('rest_route', '/', trailingslashit($site_url)),
    );

    foreach ($candidates as $candidate) {
        $response = peaceprotocol_safe_remote_get($candidate, array(
            'headers' => array('Accept' => 'application/json'),
        ));
        if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
            continue;
        }
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if (is_array($data) && (!empty($data['namespaces']) || !empty($data['name']))) {
            return $data;
        }
    }

    return false;
}

function peaceprotocol_wordpress_rest_available($site_url) {
    return (bool) peaceprotocol_remote_rest_index($site_url);
}

function peaceprotocol_peace_protocol_available($site_url) {
    $data = peaceprotocol_remote_rest_index($site_url);
    return is_array($data) && !empty($data['namespaces']) && in_array('peace-protocol/v1', (array) $data['namespaces'], true);
}

function peaceprotocol_peace_site_candidates($url) {
    $url = peaceprotocol_normalize_url($url);
    if (!$url) {
        return array();
    }

    $candidates = array($url);
    $origin = peaceprotocol_url_origin($url);
    $path = (string) wp_parse_url($url, PHP_URL_PATH);
    $segments = $path !== '' ? array_values(array_filter(explode('/', trim($path, '/')))) : array();
    while ($segments) {
        array_pop($segments);
        $candidates[] = $origin . ($segments ? '/' . implode('/', $segments) : '');
    }
    if ($origin) {
        $candidates[] = $origin;
    }

    $normalized = array();
    foreach ($candidates as $candidate) {
        $candidate = peaceprotocol_normalize_url($candidate);
        if ($candidate && !in_array($candidate, $normalized, true)) {
            $normalized[] = $candidate;
        }
    }

    return $normalized;
}

function peaceprotocol_resolve_peace_remote_site($url) {
    $candidates = peaceprotocol_peace_site_candidates($url);
    if (!$candidates) {
        return '';
    }

    foreach ($candidates as $candidate) {
        $data = peaceprotocol_remote_rest_index($candidate);
        if (is_array($data) && !empty($data['namespaces']) && in_array('peace-protocol/v1', (array) $data['namespaces'], true)) {
            return $candidate;
        }
    }

    foreach ($candidates as $candidate) {
        if (peaceprotocol_wordpress_rest_available($candidate)) {
            return $candidate;
        }
    }

    return $candidates[0];
}

function peaceprotocol_render_auth_page($title, $body_html) {
    peaceprotocol_disable_page_cache();
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . esc_html($title) . '</title>';
    echo '<style>body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;max-width:600px;margin:50px auto;padding:20px;line-height:1.6}';
    echo '.container{background:#f9f9f9;border-radius:8px;padding:30px} .button{display:inline-block;background:#0073aa;color:#fff;padding:10px 18px;text-decoration:none;border:0;border-radius:4px;cursor:pointer;margin-right:8px}';
    echo '.button-secondary{background:#666} @media (prefers-color-scheme:dark){body{background:#1a1a1a;color:#eee}.container{background:#222}}</style></head><body><div class="container">';
    echo $body_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped pieces
    echo '</div></body></html>';
    exit;
}

function peaceprotocol_start_indieauth_login() {
    $issuer = isset($_POST['issuer']) ? peaceprotocol_normalize_profile_url(wp_unslash($_POST['issuer'])) : '';
    if (!$issuer || !peaceprotocol_is_safe_remote_url($issuer)) {
        wp_send_json_error(__('Invalid site URL.', 'peace-protocol'), 400);
    }

    $metadata = peaceprotocol_discover_indieauth_metadata($issuer);
    if (!$metadata || empty($metadata['authorization_endpoint']) || empty($metadata['token_endpoint'])) {
        wp_send_json_error(__('Could not discover IndieAuth endpoints.', 'peace-protocol'), 400);
    }
    if (!peaceprotocol_is_safe_remote_url($metadata['authorization_endpoint']) || !peaceprotocol_is_safe_remote_url($metadata['token_endpoint'])) {
        wp_send_json_error(__('IndieAuth endpoints are not allowed.', 'peace-protocol'), 400);
    }

    $state = peaceprotocol_random_token(24);
    $verifier = peaceprotocol_random_token(32);
    $redirect_uri = peaceprotocol_indieauth_callback_url();
    $client_id = peaceprotocol_current_profile_url();

    set_transient(peaceprotocol_transient_key('ia', $state), array(
        'issuer' => $issuer,
        'metadata_issuer' => !empty($metadata['issuer']) ? peaceprotocol_normalize_profile_url($metadata['issuer']) : '',
        'authorization_endpoint' => $metadata['authorization_endpoint'],
        'token_endpoint' => $metadata['token_endpoint'],
        'code_verifier' => $verifier,
        'redirect_uri' => $redirect_uri,
        'client_id' => $client_id,
        'expires' => time() + 600,
    ), 600);

    peaceprotocol_set_login_cookie($state);

    $auth_url = add_query_arg(array(
        'response_type' => 'code',
        'client_id' => $client_id,
        'redirect_uri' => $redirect_uri,
        'state' => $state,
        'code_challenge' => peaceprotocol_pkce_challenge($verifier),
        'code_challenge_method' => 'S256',
        'scope' => 'profile',
        'me' => $issuer,
    ), $metadata['authorization_endpoint']);

    wp_send_json_success(array('redirect' => $auth_url));
}

function peaceprotocol_me_belongs_to_issuer($me, $issuer, $token_endpoint) {
    $me_url = $me;
    $me = peaceprotocol_normalize_profile_url($me);
    $issuer = peaceprotocol_normalize_profile_url($issuer);
    if (!$me || !$issuer) {
        return false;
    }
    if (peaceprotocol_profile_urls_match($me, $issuer)) {
        return true;
    }

    $metadata = peaceprotocol_discover_indieauth_metadata($me_url);
    if ($metadata && !empty($metadata['token_endpoint']) && peaceprotocol_urls_match($metadata['token_endpoint'], $token_endpoint)) {
        return true;
    }

    return false;
}

function peaceprotocol_complete_indieauth_login($code, $state, $iss = '') {
    $code = sanitize_text_field($code);
    $state = sanitize_text_field($state);
    if (!$code || !$state || !peaceprotocol_pending_state_matches($state)) {
        peaceprotocol_auth_fail(__('Invalid or expired login state.', 'peace-protocol'));
    }

    $pending = get_transient(peaceprotocol_transient_key('ia', $state));
    delete_transient(peaceprotocol_transient_key('ia', $state));

    if (!is_array($pending) || empty($pending['expires']) || $pending['expires'] < time()) {
        peaceprotocol_auth_fail(__('Invalid or expired login state.', 'peace-protocol'));
    }

    if ($iss) {
        $iss_ok = peaceprotocol_urls_match($iss, $pending['issuer']);
        if (!$iss_ok && !empty($pending['metadata_issuer'])) {
            $iss_ok = peaceprotocol_urls_match($iss, $pending['metadata_issuer']);
        }
        if (!$iss_ok && peaceprotocol_url_origin($iss) && peaceprotocol_url_origin($iss) === peaceprotocol_url_origin($pending['issuer'])) {
            $iss_ok = true;
        }
        if (!$iss_ok) {
            peaceprotocol_auth_fail(__('Authorization server mismatch.', 'peace-protocol'));
        }
    }

    $response = peaceprotocol_safe_remote_post($pending['token_endpoint'], array(
        'body' => array(
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => $pending['client_id'],
            'redirect_uri' => $pending['redirect_uri'],
            'code_verifier' => $pending['code_verifier'],
        ),
    ));

    if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
        peaceprotocol_auth_fail(__('Could not verify IndieAuth login.', 'peace-protocol'));
    }

    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($data) || empty($data['me']) || !empty($data['error'])) {
        peaceprotocol_auth_fail(__('Could not verify IndieAuth login.', 'peace-protocol'));
    }

    if (!peaceprotocol_me_belongs_to_issuer($data['me'], $pending['issuer'], $pending['token_endpoint'])) {
        peaceprotocol_auth_fail(__('IndieAuth profile does not match the requested site.', 'peace-protocol'));
    }

    $profile_url = peaceprotocol_normalize_profile_url($data['me']);
    $display = '';
    if (!empty($data['profile']['name'])) {
        $display = sanitize_text_field($data['profile']['name']);
    }

    $user = peaceprotocol_get_or_create_site_user($profile_url, $display);
    if (!$user || !peaceprotocol_login_site_user($user)) {
        peaceprotocol_auth_fail(__('Could not create a federated account.', 'peace-protocol'));
    }

    peaceprotocol_finish_login_redirect();
}

function peaceprotocol_start_peace_login() {
    $remote = isset($_POST['remote_site']) ? peaceprotocol_resolve_peace_remote_site(wp_unslash($_POST['remote_site'])) : '';
    if (!$remote || !peaceprotocol_is_safe_remote_url($remote)) {
        wp_send_json_error(__('Invalid site URL.', 'peace-protocol'), 400);
    }

    $state = peaceprotocol_random_token(24);
    set_transient(peaceprotocol_transient_key('pp', $state), array(
        'remote_site' => $remote,
        'return_site' => peaceprotocol_current_profile_url(),
        'expires' => time() + 600,
    ), 600);
    peaceprotocol_set_login_cookie($state);

    $redirect = add_query_arg(array(
        'return_site' => peaceprotocol_current_profile_url(),
        'state' => $state,
    ), peaceprotocol_remote_peace_authorize_url($remote));

    wp_send_json_success(array('redirect' => $redirect));
}

function peaceprotocol_complete_peace_login($code, $site, $state) {
    $code = sanitize_text_field($code);
    $site = peaceprotocol_normalize_url($site);
    $state = sanitize_text_field($state);

    if (!$code || !$site || !$state || !peaceprotocol_pending_state_matches($state)) {
        peaceprotocol_auth_fail(__('Invalid or expired login state.', 'peace-protocol'));
    }

    $pending = get_transient(peaceprotocol_transient_key('pp', $state));
    delete_transient(peaceprotocol_transient_key('pp', $state));

    if (!is_array($pending) || empty($pending['expires']) || $pending['expires'] < time()) {
        peaceprotocol_auth_fail(__('Invalid or expired login state.', 'peace-protocol'));
    }
    if (!peaceprotocol_urls_match($site, $pending['remote_site'])) {
        peaceprotocol_auth_fail(__('Federated site mismatch.', 'peace-protocol'));
    }

    $site = peaceprotocol_current_profile_url();
    $exchange_body = array(
        'code' => $code,
        'site' => $site,
    );
    $response = peaceprotocol_safe_remote_post(trailingslashit($pending['remote_site']) . 'wp-json/peace-protocol/v1/federated-exchange', array(
        'body' => $exchange_body,
    ));

    if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
        $response = peaceprotocol_safe_remote_post(add_query_arg('rest_route', '/peace-protocol/v1/federated-exchange', trailingslashit($pending['remote_site'])), array(
            'body' => $exchange_body,
        ));
    }

    if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
        $ajax_url = trailingslashit($pending['remote_site']) . 'wp-admin/admin-ajax.php';
        $response = peaceprotocol_safe_remote_post($ajax_url, array(
            'body' => array(
                'action' => 'peaceprotocol_federated_exchange',
                'code' => $code,
                'site' => $site,
            ),
        ));
    }

    if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
        peaceprotocol_auth_fail(__('Could not verify Peace Protocol login.', 'peace-protocol'));
    }

    $data = json_decode(wp_remote_retrieve_body($response), true);
    $token = '';
    if (is_array($data) && !empty($data['token'])) {
        $token = sanitize_text_field($data['token']);
    } elseif (is_array($data) && !empty($data['data']['token'])) {
        $token = sanitize_text_field($data['data']['token']);
    }
    if (!$token) {
        peaceprotocol_auth_fail(__('Could not verify Peace Protocol login.', 'peace-protocol'));
    }

    $user = peaceprotocol_get_or_create_site_user($pending['remote_site']);
    if (!$user || !peaceprotocol_login_site_user($user)) {
        peaceprotocol_auth_fail(__('Could not create a federated account.', 'peace-protocol'));
    }

    update_user_meta($user->ID, 'federated_token', $token);
    peaceprotocol_finish_login_redirect();
}

function peaceprotocol_store_authorization_code($return_site, $state) {
    $code = peaceprotocol_generate_secure_token(32);
    set_transient(peaceprotocol_transient_key('code', $code), array(
        'site_url' => peaceprotocol_current_profile_url(),
        'return_site' => peaceprotocol_normalize_url($return_site),
        'state' => $state,
        'expires' => time() + 300,
        'used' => false,
    ), 300);

    $authorizations = get_option('peaceprotocol_authorizations', array());
    $authorizations[$code] = array(
        'site_url' => get_site_url(),
        'return_site' => $return_site,
        'expires' => time() + 300,
        'used' => false,
    );
    update_option('peaceprotocol_authorizations', $authorizations, false);

    return $code;
}

function peaceprotocol_consume_authorization_code($code, $site) {
    $code = sanitize_text_field($code);
    $site = peaceprotocol_normalize_url($site);
    $stored = get_transient(peaceprotocol_transient_key('code', $code));

    if (!is_array($stored)) {
        $authorizations = get_option('peaceprotocol_authorizations', array());
        if (!isset($authorizations[$code])) {
            return false;
        }
        $stored = $authorizations[$code];
        unset($authorizations[$code]);
        update_option('peaceprotocol_authorizations', $authorizations, false);
    } else {
        delete_transient(peaceprotocol_transient_key('code', $code));
        $authorizations = get_option('peaceprotocol_authorizations', array());
        if (isset($authorizations[$code])) {
            unset($authorizations[$code]);
            update_option('peaceprotocol_authorizations', $authorizations, false);
        }
    }

    if (!empty($stored['used']) || empty($stored['expires']) || $stored['expires'] < time()) {
        return false;
    }
    if (empty($stored['return_site']) || !peaceprotocol_urls_match($stored['return_site'], $site)) {
        return false;
    }

    return $stored;
}

function peaceprotocol_issue_federated_token($site_url) {
    $token = peaceprotocol_generate_secure_token(64);
    $identities = get_option('peaceprotocol_federated_identities', array());
    if (!is_array($identities)) {
        $identities = array();
    }

    $now = time();
    $identities = array_values(array_filter($identities, function ($identity) use ($now) {
        return !empty($identity['expires']) && (int) $identity['expires'] >= $now;
    }));
    $identities[] = array(
        'site_url' => peaceprotocol_normalize_url($site_url),
        'token' => $token,
        'expires' => $now + DAY_IN_SECONDS,
    );
    update_option('peaceprotocol_federated_identities', $identities, false);
    return $token;
}

function peaceprotocol_feed_response_is_valid($response) {
    if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
        return false;
    }

    $body = ltrim((string) wp_remote_retrieve_body($response));
    return (bool) preg_match('/<(rss|feed|rdf:RDF)\b/i', $body);
}

function peaceprotocol_html_feed_href($html) {
    if (!preg_match_all('/<link\b[^>]*>/i', (string) $html, $tags)) {
        return '';
    }

    foreach ($tags[0] as $tag) {
        if (!preg_match('/type=["\']application\/(?:rss|atom)\+xml["\']/i', $tag)) {
            continue;
        }
        if (!preg_match('/href=["\']([^"\']+)["\']/i', $tag, $matches)) {
            continue;
        }
        if (stripos($matches[1], 'comments/feed') !== false || stripos($tag, 'comment') !== false) {
            continue;
        }
        return $matches[1];
    }

    return '';
}

function peaceprotocol_resolve_site_feed_url($site_url) {
    $site_url = peaceprotocol_normalize_url($site_url);
    if (!$site_url || !peaceprotocol_is_safe_remote_url($site_url)) {
        return '';
    }

    $candidates = array();
    $home = peaceprotocol_safe_remote_get($site_url, array(
        'headers' => array('Accept' => 'text/html,application/xhtml+xml,application/rss+xml,application/atom+xml;q=0.9,*/*;q=0.8'),
    ));
    if (!is_wp_error($home) && (int) wp_remote_retrieve_response_code($home) === 200) {
        if (peaceprotocol_feed_response_is_valid($home)) {
            return $site_url;
        }
        $discovered = peaceprotocol_html_feed_href(wp_remote_retrieve_body($home));
        if ($discovered) {
            $candidates[] = peaceprotocol_absolutize_url($discovered, $site_url);
        }
    }

    $candidates[] = trailingslashit($site_url) . 'feed/';
    $candidates[] = add_query_arg('feed', 'rss2', trailingslashit($site_url));

    $seen = array();
    foreach ($candidates as $candidate) {
        $candidate = esc_url_raw(trim((string) $candidate));
        if (!$candidate || isset($seen[$candidate]) || !peaceprotocol_is_safe_remote_url($candidate)) {
            continue;
        }
        $seen[$candidate] = true;
        $feed = peaceprotocol_safe_remote_get($candidate, array(
            'headers' => array('Accept' => 'application/rss+xml, application/atom+xml, application/xml, text/xml;q=0.9,*/*;q=0.8'),
        ));
        if (peaceprotocol_feed_response_is_valid($feed)) {
            return $candidate;
        }
    }

    return '';
}

function peaceprotocol_subscribe_return_site_feed($return_site) {
    $feed_url = peaceprotocol_resolve_site_feed_url($return_site);
    if (!$feed_url || !function_exists('peaceprotocol_subscribe_to_feed')) {
        return false;
    }

    return peaceprotocol_subscribe_to_feed($feed_url);
}

function peaceprotocol_handle_peace_get_token() {
    $return_site = isset($_REQUEST['return_site']) ? peaceprotocol_normalize_url(wp_unslash($_REQUEST['return_site'])) : '';
    $state = isset($_REQUEST['state']) ? sanitize_text_field(wp_unslash($_REQUEST['state'])) : '';

    if (!$return_site || !$state || !peaceprotocol_is_safe_remote_url($return_site)) {
        peaceprotocol_auth_fail(__('Invalid return site.', 'peace-protocol'));
    }

    if (!current_user_can('manage_options')) {
        $login = wp_login_url(add_query_arg(array(
            'return_site' => $return_site,
            'state' => $state,
        ), peaceprotocol_current_peace_authorize_url()));
        peaceprotocol_render_auth_page(
            __('Peace Protocol login', 'peace-protocol'),
            '<h2>' . esc_html__('Peace Protocol login', 'peace-protocol') . '</h2>' .
            '<p>' . esc_html__('Log in as an administrator to authorize this site.', 'peace-protocol') . '</p>' .
            '<p><a class="button" href="' . esc_url($login) . '">' . esc_html__('Log in as Admin', 'peace-protocol') . '</a></p>'
        );
    }

    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $nonce = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';
        if (!wp_verify_nonce($nonce, 'peaceprotocol_peace_consent')) {
            peaceprotocol_auth_fail(__('Security check failed.', 'peace-protocol'));
        }
        $GLOBALS['peaceprotocol_redirect_host'] = peaceprotocol_url_host($return_site);
        if (!empty($_POST['peaceprotocol_deny'])) {
            wp_safe_redirect($return_site);
            exit;
        }

        $code = peaceprotocol_store_authorization_code($return_site, $state);
        peaceprotocol_subscribe_return_site_feed($return_site);
        $redirect = add_query_arg(array(
            'peace_authorization_code' => $code,
            'peace_federated_site' => peaceprotocol_current_profile_url(),
            'peace_federated_state' => $state,
        ), $return_site);
        wp_safe_redirect($redirect);
        exit;
    }

    $action = esc_url(add_query_arg(array(
        'return_site' => $return_site,
        'state' => $state,
    ), peaceprotocol_current_peace_authorize_url()));

    peaceprotocol_render_auth_page(
        __('Authorize Peace Protocol', 'peace-protocol'),
        '<h2>' . esc_html__('Authorize Peace Protocol', 'peace-protocol') . '</h2>' .
        '<p>' . sprintf(
            /* translators: %s: return site URL */
            esc_html__('Allow %s to sign in as this site?', 'peace-protocol'),
            '<strong>' . esc_html($return_site) . '</strong>'
        ) . '</p>' .
        '<form method="post" action="' . $action . '">' .
        wp_nonce_field('peaceprotocol_peace_consent', '_wpnonce', true, false) .
        '<p><button class="button" type="submit" name="peaceprotocol_approve" value="1">' . esc_html__('Approve', 'peace-protocol') . '</button> ' .
        '<button class="button button-secondary" type="submit" name="peaceprotocol_deny" value="1">' . esc_html__('Deny', 'peace-protocol') . '</button></p>' .
        '</form>'
    );
}

function peaceprotocol_handle_indieauth_authorization() {
    $params = array();
    foreach (array('response_type', 'client_id', 'redirect_uri', 'state', 'code_challenge', 'code_challenge_method', 'scope', 'me', 'peace_indieauth_authorization', 'peace_indieauth_auth') as $key) {
        if (!isset($_GET[$key])) {
            continue;
        }
        $value = wp_unslash($_GET[$key]);
        $params[$key] = in_array($key, array('client_id', 'redirect_uri', 'me'), true) ? esc_url_raw($value) : sanitize_text_field($value);
    }

    if (!is_user_logged_in()) {
        $login = wp_login_url(add_query_arg($params, peaceprotocol_indieauth_authorization_url()));
        peaceprotocol_render_auth_page(
            __('IndieAuth login', 'peace-protocol'),
            '<h2>' . esc_html__('IndieAuth login', 'peace-protocol') . '</h2>' .
            '<p>' . esc_html__('Log in as an author to authorize this application.', 'peace-protocol') . '</p>' .
            '<p><a class="button" href="' . esc_url($login) . '">' . esc_html__('Log in', 'peace-protocol') . '</a></p>'
        );
    }

    if (!peaceprotocol_current_user_can_authorize_indieauth()) {
        peaceprotocol_auth_fail(__('Only authors can authorize IndieAuth login.', 'peace-protocol'));
    }

    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $nonce = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';
        $state = isset($_POST['state']) ? sanitize_text_field(wp_unslash($_POST['state'])) : '';
        if (!wp_verify_nonce($nonce, 'peaceprotocol_indieauth_consent') || !$state) {
            peaceprotocol_auth_fail(__('Security check failed.', 'peace-protocol'));
        }

        $request = get_transient(peaceprotocol_transient_key('iar', $state));
        if (!is_array($request) || empty($request['expires']) || $request['expires'] < time()) {
            peaceprotocol_auth_fail(__('Invalid or expired authorization request.', 'peace-protocol'));
        }
        if (empty($request['user_id']) || (int) $request['user_id'] !== get_current_user_id()) {
            peaceprotocol_auth_fail(__('Invalid or expired authorization request.', 'peace-protocol'));
        }

        $GLOBALS['peaceprotocol_redirect_host'] = peaceprotocol_url_host($request['redirect_uri']);
        if (!empty($_POST['peaceprotocol_deny'])) {
            delete_transient(peaceprotocol_transient_key('iar', $state));
            wp_safe_redirect(add_query_arg(array(
                'error' => 'access_denied',
                'state' => $state,
            ), $request['redirect_uri']));
            exit;
        }

        $profile = peaceprotocol_indieauth_claimed_profile(!empty($request['me']) ? $request['me'] : '');
        if (!$profile) {
            peaceprotocol_auth_fail(__('This account cannot authorize that profile URL.', 'peace-protocol'));
        }

        $GLOBALS['peaceprotocol_redirect_host'] = peaceprotocol_url_host($request['redirect_uri']);
        $code = peaceprotocol_generate_secure_token(32);
        set_transient(peaceprotocol_transient_key('iac', $code), array(
            'client_id' => $request['client_id'],
            'redirect_uri' => $request['redirect_uri'],
            'state' => $state,
            'code_challenge' => $request['code_challenge'],
            'code_challenge_method' => 'S256',
            'scope' => $request['scope'],
            'me' => $profile,
            'user_id' => get_current_user_id(),
            'expires' => time() + 600,
        ), 600);
        delete_transient(peaceprotocol_transient_key('iar', $state));

        wp_safe_redirect(add_query_arg(array(
            'code' => $code,
            'state' => $state,
            'iss' => peaceprotocol_current_profile_url(),
        ), $request['redirect_uri']));
        exit;
    }

    $response_type = isset($_GET['response_type']) ? sanitize_text_field(wp_unslash($_GET['response_type'])) : '';
    $client_id = isset($_GET['client_id']) ? peaceprotocol_normalize_url(wp_unslash($_GET['client_id'])) : '';
    $redirect_uri = isset($_GET['redirect_uri']) ? esc_url_raw(wp_unslash($_GET['redirect_uri'])) : '';
    $state = isset($_GET['state']) ? sanitize_text_field(wp_unslash($_GET['state'])) : '';
    $code_challenge = isset($_GET['code_challenge']) ? sanitize_text_field(wp_unslash($_GET['code_challenge'])) : '';
    $code_challenge_method = isset($_GET['code_challenge_method']) ? sanitize_text_field(wp_unslash($_GET['code_challenge_method'])) : '';
    $scope = isset($_GET['scope']) ? sanitize_text_field(wp_unslash($_GET['scope'])) : 'profile';
    $me = isset($_GET['me']) ? peaceprotocol_normalize_profile_url(wp_unslash($_GET['me'])) : '';

    if ($response_type !== 'code' || !$client_id || !$redirect_uri || !$state || !$code_challenge || $code_challenge_method !== 'S256') {
        peaceprotocol_auth_fail(__('Invalid authorization request.', 'peace-protocol'));
    }
    if ($me) {
        $profile = peaceprotocol_current_profile_url();
        $site = peaceprotocol_normalize_url(site_url('/'));
        $me_ok = peaceprotocol_profile_urls_match($me, $profile) || ($site && peaceprotocol_profile_urls_match($me, $site));
        if (!$me_ok && peaceprotocol_url_host($me) === peaceprotocol_url_host($profile)) {
            $me_ok = true;
        }
        if (!$me_ok) {
            peaceprotocol_auth_fail(__('Profile URL does not match this site.', 'peace-protocol'));
        }
    }
    if (!peaceprotocol_client_redirect_allowed($client_id, $redirect_uri)) {
        peaceprotocol_auth_fail(__('Redirect URI is not allowed for this client.', 'peace-protocol'));
    }

    $claimed = peaceprotocol_indieauth_claimed_profile($me);
    if (!$claimed) {
        peaceprotocol_auth_fail(__('This account cannot authorize that profile URL.', 'peace-protocol'));
    }

    set_transient(peaceprotocol_transient_key('iar', $state), array(
        'client_id' => $client_id,
        'redirect_uri' => $redirect_uri,
        'state' => $state,
        'code_challenge' => $code_challenge,
        'scope' => $scope,
        'me' => $me,
        'user_id' => get_current_user_id(),
        'expires' => time() + 600,
    ), 600);

    peaceprotocol_render_auth_page(
        __('IndieAuth authorization', 'peace-protocol'),
        '<h2>' . esc_html__('IndieAuth authorization', 'peace-protocol') . '</h2>' .
        '<p>' . sprintf(
            /* translators: %s: profile URL that will be shared */
            esc_html__('An application is requesting authorization to sign in as %s.', 'peace-protocol'),
            '<strong>' . esc_html($claimed) . '</strong>'
        ) . '</p>' .
        '<p><strong>' . esc_html__('Client ID:', 'peace-protocol') . '</strong> ' . esc_html($client_id) . '</p>' .
        '<p><strong>' . esc_html__('Redirect URI:', 'peace-protocol') . '</strong> ' . esc_html($redirect_uri) . '</p>' .
        '<form method="post" action="' . esc_url(peaceprotocol_indieauth_authorization_url()) . '">' .
        wp_nonce_field('peaceprotocol_indieauth_consent', '_wpnonce', true, false) .
        '<input type="hidden" name="state" value="' . esc_attr($state) . '" />' .
        '<p><button class="button" type="submit" name="peaceprotocol_approve" value="1">' . esc_html__('Approve', 'peace-protocol') . '</button> ' .
        '<button class="button button-secondary" type="submit" name="peaceprotocol_deny" value="1">' . esc_html__('Deny', 'peace-protocol') . '</button></p>' .
        '</form>'
    );
}

function peaceprotocol_handle_indieauth_token_request() {
    if (strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? ''))) !== 'POST') {
        status_header(405);
        exit;
    }

    $grant_type = isset($_POST['grant_type']) ? sanitize_text_field(wp_unslash($_POST['grant_type'])) : '';
    $code = isset($_POST['code']) ? sanitize_text_field(wp_unslash($_POST['code'])) : '';
    $client_id = isset($_POST['client_id']) ? peaceprotocol_normalize_url(wp_unslash($_POST['client_id'])) : '';
    $redirect_uri = isset($_POST['redirect_uri']) ? esc_url_raw(wp_unslash($_POST['redirect_uri'])) : '';
    $code_verifier = isset($_POST['code_verifier']) ? sanitize_text_field(wp_unslash($_POST['code_verifier'])) : '';

    header('Content-Type: application/json; charset=utf-8');

    if ($grant_type !== 'authorization_code' || !$code || !$client_id || !$redirect_uri || !$code_verifier) {
        status_header(400);
        echo wp_json_encode(array('error' => 'invalid_request'));
        exit;
    }

    $stored = get_transient(peaceprotocol_transient_key('iac', $code));
    delete_transient(peaceprotocol_transient_key('iac', $code));

    if (!is_array($stored) || empty($stored['expires']) || $stored['expires'] < time()) {
        status_header(400);
        echo wp_json_encode(array('error' => 'invalid_grant'));
        exit;
    }
    if (!peaceprotocol_urls_match($stored['client_id'], $client_id) || (untrailingslashit(esc_url_raw($stored['redirect_uri'])) !== untrailingslashit($redirect_uri) && esc_url_raw($stored['redirect_uri']) !== $redirect_uri)) {
        status_header(400);
        echo wp_json_encode(array('error' => 'invalid_grant'));
        exit;
    }
    $expected_challenge = peaceprotocol_pkce_challenge($code_verifier);
    if (empty($stored['code_challenge']) || strlen($stored['code_challenge']) !== strlen($expected_challenge) || !hash_equals($stored['code_challenge'], $expected_challenge)) {
        status_header(400);
        echo wp_json_encode(array('error' => 'invalid_grant'));
        exit;
    }

    $token_response = array(
        'me' => $stored['me'],
        'token_type' => 'Bearer',
        'scope' => $stored['scope'],
    );
    if (!empty($stored['user_id'])) {
        $profile_user = get_userdata((int) $stored['user_id']);
        if ($profile_user) {
            $token_response['profile'] = array(
                'name' => $profile_user->display_name,
                'url' => $stored['me'],
            );
        }
    }

    echo wp_json_encode($token_response);
    exit;
}

function peaceprotocol_handle_indieauth_metadata() {
    header('Content-Type: application/json; charset=utf-8');
    echo wp_json_encode(array(
        'issuer' => peaceprotocol_current_profile_url(),
        'authorization_endpoint' => peaceprotocol_indieauth_authorization_url(),
        'token_endpoint' => peaceprotocol_indieauth_token_url(),
        'code_challenge_methods_supported' => array('S256'),
    ));
    exit;
}

function peaceprotocol_request_path() {
    $path = isset($_SERVER['REQUEST_URI']) ? (string) wp_parse_url(wp_unslash($_SERVER['REQUEST_URI']), PHP_URL_PATH) : '';
    $home_path = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
    if ($home_path && $home_path !== '/' && strpos($path, untrailingslashit($home_path)) === 0) {
        $path = substr($path, strlen(untrailingslashit($home_path)));
    }
    return untrailingslashit($path);
}

add_action('init', function () {
    add_rewrite_rule('^peace-indieauth-callback/?$', 'index.php?peace_indieauth_callback=1', 'top');
    add_rewrite_rule('^peace-indieauth-authorization/?$', 'index.php?peace_indieauth_authorization=1', 'top');
    add_rewrite_rule('^peace-indieauth-token/?$', 'index.php?peace_indieauth_token=1', 'top');
    add_rewrite_rule('^peace-indieauth-metadata/?$', 'index.php?peace_indieauth_metadata=1', 'top');
    add_rewrite_rule('^peace-protocol-authorize/?$', 'index.php?peace_protocol_authorize=1', 'top');
    add_rewrite_tag('%peace_indieauth_callback%', '1');
    add_rewrite_tag('%peace_indieauth_authorization%', '1');
    add_rewrite_tag('%peace_indieauth_token%', '1');
    add_rewrite_tag('%peace_indieauth_metadata%', '1');
    add_rewrite_tag('%peace_protocol_authorize%', '1');
});

add_action('init', function () {
    $rules = get_option('rewrite_rules');
    if (get_option('permalink_structure') && (!is_array($rules) || !isset($rules['^peace-protocol-authorize/?$']))) {
        flush_rewrite_rules(false);
    }
}, 20);

add_action('template_redirect', function () {
    $path = peaceprotocol_request_path();

    if ($path === '/peace-indieauth-metadata' || isset($_GET['peace_indieauth_metadata'])) {
        peaceprotocol_handle_indieauth_metadata();
    }

    if ($path === '/peace-indieauth-token' || isset($_GET['peace_indieauth_token'])) {
        peaceprotocol_handle_indieauth_token_request();
    }

    if ($path === '/peace-indieauth-authorization' || isset($_GET['peace_indieauth_authorization'])) {
        peaceprotocol_handle_indieauth_authorization();
    }

    if ($path === '/peace-protocol-authorize' || isset($_GET['peace_protocol_authorize']) || (isset($_GET['peace_get_token']) && $_GET['peace_get_token'] === '1')) {
        peaceprotocol_handle_peace_get_token();
    }

    $is_indieauth_callback = ($path === '/peace-indieauth-callback')
        || (isset($_GET['peace_indieauth_callback']) && $_GET['peace_indieauth_callback'] === '1');

    if (isset($_GET['peace_indieauth_auth']) && $_GET['peace_indieauth_auth'] === '1') {
        peaceprotocol_handle_indieauth_authorization();
    }

    if ($is_indieauth_callback) {
        if (!empty($_GET['error'])) {
            peaceprotocol_auth_fail(__('IndieAuth authorization was denied.', 'peace-protocol'));
        }
        $code = isset($_GET['code']) ? sanitize_text_field(wp_unslash($_GET['code'])) : '';
        $state = isset($_GET['state']) ? sanitize_text_field(wp_unslash($_GET['state'])) : '';
        $iss = isset($_GET['iss']) ? peaceprotocol_normalize_url(wp_unslash($_GET['iss'])) : '';
        peaceprotocol_complete_indieauth_login($code, $state, $iss);
    }

    if (isset($_GET['peace_authorization_code'], $_GET['peace_federated_site'], $_GET['peace_federated_state'])) {
        peaceprotocol_complete_peace_login(
            sanitize_text_field(wp_unslash($_GET['peace_authorization_code'])),
            wp_unslash($_GET['peace_federated_site']),
            sanitize_text_field(wp_unslash($_GET['peace_federated_state']))
        );
    }
}, 0);

add_action('wp_ajax_peaceprotocol_indieauth_start', 'peaceprotocol_ajax_indieauth_start');
add_action('wp_ajax_nopriv_peaceprotocol_indieauth_start', 'peaceprotocol_ajax_indieauth_start');
function peaceprotocol_ajax_indieauth_start() {
    $nonce = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';
    if (!wp_verify_nonce($nonce, 'peaceprotocol_indieauth')) {
        wp_send_json_error(__('Security check failed.', 'peace-protocol'), 403);
    }
    peaceprotocol_start_indieauth_login();
}

add_action('wp_ajax_peaceprotocol_peace_start', 'peaceprotocol_ajax_peace_start');
add_action('wp_ajax_nopriv_peaceprotocol_peace_start', 'peaceprotocol_ajax_peace_start');
function peaceprotocol_ajax_peace_start() {
    $nonce = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';
    if (!wp_verify_nonce($nonce, 'peaceprotocol_indieauth')) {
        wp_send_json_error(__('Security check failed.', 'peace-protocol'), 403);
    }
    peaceprotocol_start_peace_login();
}

add_action('wp_ajax_peaceprotocol_modal_shown', 'peaceprotocol_ajax_modal_shown');
function peaceprotocol_ajax_modal_shown() {
    if (!is_user_logged_in()) {
        wp_send_json_error('Authentication required', 403);
    }

    $nonce = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';
    if (!wp_verify_nonce($nonce, 'peaceprotocol_send_peace') && !wp_verify_nonce($nonce, 'wp_rest')) {
        wp_send_json_error('Security check failed', 403);
    }

    delete_user_meta(get_current_user_id(), 'peaceprotocol_show_modal');
    wp_send_json_success();
}

add_action('wp_footer', function () {
    if (!peaceprotocol_should_show_post_login_modal()) {
        return;
    }

    $user_id = get_current_user_id();
    $site = get_user_meta($user_id, 'federated_site', true);
    if (!$site && current_user_can('manage_options')) {
        $site = peaceprotocol_current_profile_url();
    }
    if (!$site) {
        return;
    }
    ?>
    <script>
    (function() {
        var site = <?php echo wp_json_encode($site); ?>;
        try {
            var identities = JSON.parse(localStorage.getItem('peace-protocol-identities') || '[]');
            if (!Array.isArray(identities)) identities = [];
            identities = identities.filter(function(id) { return id.site !== site; });
            identities.push({ site: site, token: 'session' });
            localStorage.setItem('peace-protocol-identities', JSON.stringify(identities));
            localStorage.setItem('peace-protocol-authorizations', JSON.stringify([{ site: site, code: 'session', timestamp: Date.now() }]));
        } catch (e) {}
    })();
    </script>
    <?php
}, 20);

add_filter('allowed_redirect_hosts', function ($hosts) {
    if (!empty($GLOBALS['peaceprotocol_redirect_host'])) {
        $hosts[] = $GLOBALS['peaceprotocol_redirect_host'];
    }
    return array_unique($hosts);
});
