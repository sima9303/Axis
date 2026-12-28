<?php
if (!defined('ABSPATH')) {
    exit;
}

add_action('init', function () {
    register_post_type('axis_change', array('public' => false, 'show_ui' => false));
});

function axis_record_change($operation, $target) {
    wp_insert_post(array(
        'post_type' => 'axis_change',
        'post_status' => 'private',
        'post_author' => get_current_user_id(),
        'post_title' => $target,
        'post_content' => $operation,
    ));
}

function axis_record_studio_change($before, $after) {
    foreach (array('sections' => 'トップページの構成', 'featured' => '特集記事') as $key => $label) {
        if (($before['blueprint']['home'][$key] ?? null) !== ($after['blueprint']['home'][$key] ?? null)) {
            axis_record_change('保存', 'Axis Studio / ' . $label);
        }
    }
    foreach (array('h1', 'h2', 'p') as $tag) {
        if (($before['blueprint']['typography'][$tag] ?? null) !== ($after['blueprint']['typography'][$tag] ?? null)) {
            axis_record_change('保存', 'Axis Studio / フォント / ' . strtoupper($tag));
        }
    }
    foreach (array_unique(array_merge(array_keys($before['pages'] ?? array()), array_keys($after['pages'] ?? array()))) as $section) {
        if (($before['pages'][$section] ?? null) !== ($after['pages'][$section] ?? null)) {
            axis_record_change('保存', 'Axis Studio / 固定ページの割り当て / ' . $section);
        }
    }
}

add_action('update_option_axis_studio_state', 'axis_record_studio_change', 10, 2);
add_action('add_option_axis_studio_state', function ($option, $state) {
    axis_record_studio_change(array('blueprint' => axis_defaults(), 'pages' => array()), $state);
}, 10, 2);

function axis_editor_change_target($post) {
    $labels = array(
        'wp_template' => 'テンプレート',
        'wp_template_part' => 'テンプレートパーツ',
        'wp_navigation' => 'ナビゲーション',
        'wp_global_styles' => 'スタイル',
    );
    if (!isset($labels[$post->post_type])) {
        return '';
    }
    $title = $post->post_title ?: $post->post_name;
    return 'サイトエディター / ' . $labels[$post->post_type] . ($title ? ' / ' . $title : '');
}

add_action('wp_after_insert_post', function ($id, $post, $update, $before) {
    $target = axis_editor_change_target($post);
    if (!$target || in_array($post->post_status, array('auto-draft', 'trash'), true)) {
        return;
    }
    if (!$before || $post->post_content !== $before->post_content || $post->post_title !== $before->post_title ||
        $post->post_status !== $before->post_status) {
        axis_record_change('保存', $target);
    }
}, 10, 4);

add_action('deleted_post', function ($id, $post) {
    $target = axis_editor_change_target($post);
    if ($target && !in_array($post->post_status, array('trash', 'auto-draft'), true)) {
        axis_record_change('削除・リセット', $target);
    }
}, 10, 2);

add_action('trashed_post', function ($id) {
    $post = get_post($id);
    $target = $post ? axis_editor_change_target($post) : '';
    if ($target) {
        axis_record_change('削除・リセット', $target);
    }
});

function axis_show_history() {
    $changes = get_posts(array(
        'post_type' => 'axis_change',
        'post_status' => 'private',
        'numberposts' => 30,
        'orderby' => 'ID',
        'order' => 'DESC',
    ));
    ?>
    <h2>変更履歴</h2>
    <p>このバージョン以降に保存された変更を、新しい順に30件表示します。</p>
    <?php if (!$changes) { ?>
        <p>変更履歴はまだありません。</p>
    <?php } else { ?>
        <table class="widefat striped">
            <thead><tr><th scope="col">日時</th><th scope="col">変更者</th><th scope="col">対象</th><th scope="col">操作</th></tr></thead>
            <tbody>
            <?php foreach ($changes as $change) {
                $author = get_userdata($change->post_author);
                $actor = $author ? $author->display_name : 'ユーザー不明';
                if ($change->post_author) {
                    $actor .= ' (#' . $change->post_author . ')';
                } else {
                    $actor = 'システム';
                }
                ?>
                <tr>
                    <td><?php echo esc_html(get_post_time('Y/m/d H:i:s', false, $change)); ?></td>
                    <td><?php echo esc_html($actor); ?></td>
                    <td><?php echo esc_html($change->post_title); ?></td>
                    <td><?php echo esc_html($change->post_content); ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    <?php }
}

add_action('wp_update_nav_menu', function ($id) {
    $menu = wp_get_nav_menu_object($id);
    if ($menu) {
        axis_record_change('保存', 'メニュー / ' . $menu->name);
    }
});

add_action('update_option_theme_mods_axis', function ($before, $after) {
    foreach (array('custom_logo' => 'サイトロゴ', 'nav_menu_locations' => 'メニューの表示位置') as $key => $label) {
        if (($before[$key] ?? null) !== ($after[$key] ?? null)) {
            axis_record_change('保存', '外観 / ' . $label);
        }
    }
}, 10, 2);
