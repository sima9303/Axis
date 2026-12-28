<?php
define('ABSPATH', __DIR__);
function add_filter($name, $callback) {
    $GLOBALS['filters'][$name] = $callback;
}

require __DIR__ . '/../axis/updates.php';

function release_with_asset($version, $flags = array(), $host = AXIS_UPDATE_URI) {
    $filename = 'axis-wordpress-' . $version . '.zip';
    return $flags + array(
        'tag_name' => 'axis-' . $version,
        'assets' => array(array('name' => $filename, 'browser_download_url' => $host . '/releases/download/axis-' . $version . '/' . $filename)),
    );
}

function expect_version($expected, $releases, $installed) {
    $actual = axis_update_find_release($releases, $installed)['version'] ?? null;
    if ($actual !== $expected) {
        throw new RuntimeException('Unexpected update: ' . var_export($actual, true));
    }
}

$releases = array(
    release_with_asset('00.0.024'),
    release_with_asset('00.0.025', array('prerelease' => true)),
    release_with_asset('00.0.026', array('draft' => true)),
    release_with_asset('00.0.027', array(), 'https://example.invalid'),
    release_with_asset('00.0.124'),
);
expect_version('00.0.124', $releases, '00.0.024');
expect_version('00.0.025', array_slice($releases, 0, 4), '00.0.024');
expect_version(null, $releases, '00.0.124');
expect_version(null, array(release_with_asset('01.0.001')), '00.0.124');
echo "Axis update selection passed.\n";
