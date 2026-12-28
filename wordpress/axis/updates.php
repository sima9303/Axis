<?php
if (!defined('ABSPATH')) {
    exit;
}

const AXIS_UPDATE_URI = 'https://github.com/sima9303/Axis';
const AXIS_RELEASE_API = 'https://api.github.com/repos/sima9303/Axis/releases?per_page=30';

function axis_update_version_is_beta($version) {
    return preg_match('/^\d{2}\.\d\.0\d{2}$/D', $version) === 1;
}

function axis_update_find_release($releases, $installed) {
    $best = null;
    foreach ($releases as $release) {
        if (!is_array($release) || !empty($release['draft'])) {
            continue;
        }
        $tag = $release['tag_name'] ?? '';
        if (!is_string($tag) || !preg_match('/^axis-(\d{2}\.\d\.\d{3})$/D', $tag, $matches)) {
            continue;
        }
        $version = $matches[1];
        if (!axis_update_version_is_beta($installed) && (!empty($release['prerelease']) || axis_update_version_is_beta($version))) {
            continue;
        }
        if (version_compare($version, $best['version'] ?? $installed, '<=')) {
            continue;
        }
        $filename = 'axis-wordpress-' . $version . '.zip';
        $package = AXIS_UPDATE_URI . '/releases/download/' . $tag . '/' . $filename;
        foreach ((array) ($release['assets'] ?? array()) as $asset) {
            if (is_array($asset) && ($asset['name'] ?? '') === $filename && ($asset['browser_download_url'] ?? '') === $package) {
                $best = array(
                    'id' => AXIS_UPDATE_URI,
                    'theme' => 'axis',
                    'version' => $version,
                    'url' => AXIS_UPDATE_URI . '/releases/tag/' . $tag,
                    'package' => $package,
                    'requires' => '6.4',
                    'requires_php' => '7.4',
                );
                break;
            }
        }
    }
    return $best;
}

function axis_update_release_index() {
    $key = 'axis_github_release_index_v1';
    $cached = get_site_transient($key);
    if (is_array($cached)) {
        return $cached;
    }

    $response = wp_safe_remote_get(AXIS_RELEASE_API, array(
        'timeout' => 5,
        'redirection' => 0,
        'limit_response_size' => 524288,
        'headers' => array('Accept' => 'application/vnd.github+json', 'User-Agent' => 'Axis-WordPress-Theme'),
    ));

    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        set_site_transient($key, array(), 5 * MINUTE_IN_SECONDS);
        return array();
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    $releases = is_array($body) ? $body : array();
    set_site_transient($key, $releases, 15 * MINUTE_IN_SECONDS);
    return $releases;
}

add_filter('update_themes_github.com', function ($update, $headers, $stylesheet) {
    if ($stylesheet !== 'axis' || ($headers['UpdateURI'] ?? '') !== AXIS_UPDATE_URI) {
        return $update;
    }
    $installed = $headers['Version'] ?? '';
    if (!is_string($installed) || !preg_match('/^\d{2}\.\d\.\d{3}$/D', $installed)) {
        return $update;
    }
    return axis_update_find_release(axis_update_release_index(), $installed) ?? $update;
}, 10, 3);

add_filter('auto_update_theme', function ($enabled, $item) {
    if (($item->theme ?? '') !== 'axis') {
        return $enabled;
    }
    $url = wp_parse_url(home_url('/'));
    $known_test_site = ($url['scheme'] ?? '') === 'https' && ($url['host'] ?? '') === 'simaenaga.xsrv.jp';
    return ($known_test_site || wp_get_environment_type() === 'staging') ? $enabled : false;
}, 10, 2);
