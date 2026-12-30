<?php
if (!defined('ABSPATH')) {
    exit;
}

function axis_review_changes($before, $after) {
    $labels = array(
        'home' => array('sections' => 'トップページの構成', 'featured' => '特集記事'),
        'typography' => array('h1' => 'H1のフォント', 'h2' => 'H2のフォント', 'p' => '本文のフォント'),
        'pages' => array_intersect_key(axis_sections(), array_flip(axis_page_sections())),
    );
    $changes = array();
    foreach ($labels as $group => $fields) {
        $old = $group === 'pages' ? ($before['pages'] ?? array()) : ($before['blueprint'][$group] ?? array());
        $new = $group === 'pages' ? ($after['pages'] ?? array()) : ($after['blueprint'][$group] ?? array());
        foreach ($fields as $key => $label) {
            $default = $key === 'featured' ? '' : null;
            if (($old[$key] ?? $default) !== ($new[$key] ?? $default)) {
                $changes[] = array('label' => $label, 'group' => $group, 'key' => $key,
                    'before' => $old[$key] ?? $default, 'after' => $new[$key] ?? $default);
            }
        }
    }
    return $changes;
}

function axis_review_value($change, $side) {
    $value = $change[$side];
    if ($change['group'] === 'pages') {
        return $value ? (get_the_title($value) ?: '固定ページ') . ' (#' . $value . ')' : '未設定';
    }
    if ($change['key'] === 'sections') {
        $labels = axis_sections();
        return $value ? implode(' → ', array_map(function ($key) use ($labels) {
            return $labels[$key] ?? $key;
        }, $value)) : '表示なし';
    }
    if ($change['key'] === 'featured' && $value === '') {
        return '最新記事';
    }
    return is_array($value) ? implode(', ', $value) : ($value ?? '未設定');
}

function axis_review_rebase($draft, $current) {
    foreach (axis_review_changes($draft['base'], $draft['state']) as $change) {
        $group = $change['group'];
        $key = $change['key'];
        if ($group === 'pages') {
            if ($change['after'] === null) {
                unset($current['pages'][$key]);
            } else {
                $current['pages'][$key] = $change['after'];
            }
        } else {
            $current['blueprint'][$group][$key] = $change['after'];
        }
    }
    return $current;
}

function axis_review_apply($draft) {
    global $wpdb;
    $lock = 'axis_studio_' . md5(DB_NAME . ':' . $wpdb->options);
    if ((string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 2)', $lock)) !== '1') {
        return new WP_Error('axis_busy', '別の保存処理が進行中です。少し待ってから再度お試しください。');
    }
    try {
        // Refresh WordPress option caches after taking the site-specific lock.
        wp_cache_delete('axis_studio_state', 'options');
        wp_cache_delete('alloptions', 'options');
        wp_cache_delete('notoptions', 'options');
        $current = axis_published_state();
        if ($draft['base'] !== $current) {
            return new WP_Error('axis_conflict', 'プレビュー後に公開設定が更新されました。現在値と要求値を確認してください。', $current);
        }
        $count = count(axis_review_changes($current, $draft['state']));
        if (!$count) {
            return new WP_Error('axis_no_changes', '適用する変更はありません。');
        }
        if (!update_option('axis_studio_state', $draft['state'], false)) {
            return new WP_Error('axis_save_failed', '設定を保存できませんでした。');
        }
        update_option('axis_studio_previous', $current, false);
        return $count;
    } finally {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    }
}
