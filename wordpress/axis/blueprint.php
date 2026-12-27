<?php
if (!defined('ABSPATH')) {
    exit;
}

function axis_sections() {
    return array(
        'featured' => '特集', 'recent' => '新着記事', 'topics' => 'カテゴリ',
        'services' => 'サービス', 'work' => '代表作品', 'results' => '実績・作品一覧',
        'profile' => 'プロフィール', 'contact' => '問い合わせ',
    );
}

function axis_page_sections() {
    return array('services', 'work', 'results', 'profile', 'contact');
}

function axis_presets() {
    return array(
        'blog' => array('featured', 'recent', 'topics'),
        'business' => array('services', 'results', 'profile', 'contact'),
        'portfolio' => array('work', 'results', 'profile', 'contact'),
    );
}

function axis_defaults() {
    return array('schemaVersion' => 1, 'home' => array('sections' => axis_presets()['blog']),
        'typography' => array('h1' => array('system-ui', 'sans-serif'), 'h2' => array('system-ui', 'sans-serif'), 'p' => array('system-ui', 'sans-serif')));
}

function axis_published_state() {
    return get_option('axis_studio_state', array('blueprint' => axis_defaults(), 'pages' => array()));
}

function axis_validate_blueprint($json, $base) {
    if (strlen($json) > 32768) {
        return new WP_Error('axis_json_size', 'JSONが大きすぎます。');
    }
    $patch = json_decode($json, false, 12);
    if (!is_object($patch) || ($patch->schemaVersion ?? null) !== 1) {
        return new WP_Error('axis_schema', 'schemaVersion が 1 のJSONオブジェクトを入力してください。');
    }
    foreach (get_object_vars($patch) as $key => $value) {
        if ($key === 'schemaVersion') {
            continue;
        }
        if ($key === 'home' && is_object($value) && !array_diff(array_keys(get_object_vars($value)), array('sections'))) {
            if (!property_exists($value, 'sections')) {
                continue;
            }
            $sections = $value->sections;
            if (!is_array($sections)) {
                return new WP_Error('axis_sections', 'home.sections はセクションIDの配列にしてください。');
            }
            $seen = array();
            foreach ($sections as $section) {
                if (!is_string($section) || !isset(axis_sections()[$section]) || isset($seen[$section])) {
                    return new WP_Error('axis_sections', 'home.sections に未対応または重複したセクションがあります。');
                }
                $seen[$section] = true;
            }
            $base['home']['sections'] = $sections;
            continue;
        }
        if ($key === 'typography' && is_object($value)) {
            foreach (get_object_vars($value) as $tag => $stack) {
                if (!in_array($tag, array('h1', 'h2', 'p'), true) || !is_array($stack) || !$stack || count($stack) > 12) {
                    return new WP_Error('axis_fonts', 'typography には h1、h2、p のフォント名を配列で指定してください。');
                }
                foreach ($stack as $family) {
                    if (!is_string($family) || trim($family) === '' || strlen($family) > 200 || preg_match('/[[:cntrl:]]/', $family)) {
                        return new WP_Error('axis_font_name', 'フォント名が無効です。');
                    }
                }
                $base['typography'][$tag] = $stack;
            }
            continue;
        }
        return new WP_Error('axis_key', '未対応の項目があります。使用できるのは schemaVersion、home.sections、typography です。');
    }
    return $base;
}

function axis_font_css($stack) {
    $generic = array('serif', 'sans-serif', 'monospace', 'cursive', 'fantasy', 'system-ui',
        'ui-serif', 'ui-sans-serif', 'ui-monospace', 'ui-rounded', 'math', 'fangsong', 'emoji');
    $css = array();
    foreach ($stack as $family) {
        // Serialize names as CSS strings. Escaping angle brackets also protects the containing style element.
        $css[] = in_array(strtolower($family), $generic, true) ? strtolower($family)
            : '"' . strtr($family, array('\\' => '\\5c ', '"' => '\\22 ', '<' => '\\3c ', '>' => '\\3e ')) . '"';
    }
    return implode(',', $css);
}
