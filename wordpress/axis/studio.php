<?php
if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_menu', function () {
    $screen = add_menu_page('Axis Studio', 'Axis Studio', 'edit_theme_options', 'axis-studio', 'axis_studio', 'dashicons-admin-customizer', 61);
    if (!$screen) {
        return;
    }
    add_action('admin_print_styles-' . $screen, function () {
        wp_enqueue_style('axis-cuemark-tokens', get_theme_file_uri('assets/tokens.css'), array(), '00.0.133');
        wp_enqueue_style('axis-studio-cuemark', get_theme_file_uri('assets/studio-cuemark.css'),
            array('axis-cuemark-tokens'), wp_get_theme()->get('Version'));
    });
    add_action('admin_print_scripts-' . $screen, function () {
        wp_enqueue_script('axis-studio', get_theme_file_uri('assets/studio.js'), array(), wp_get_theme()->get('Version'), true);
    });
});

function axis_draft_key($token) {
    return 'axis_draft_' . get_current_user_id() . '_' . $token;
}

function axis_get_draft($token) {
    return is_string($token) && preg_match('/^[a-f0-9-]{36}$/D', $token) ?
        get_transient(axis_draft_key($token)) : false;
}

function axis_request_state() {
    static $state;
    if (isset($state)) {
        return $state;
    }
    $state = axis_published_state();
    if (isset($_GET['axis_draft']) && is_string($_GET['axis_draft']) && current_user_can('edit_theme_options')) {
        $draft = axis_get_draft(wp_unslash($_GET['axis_draft']));
        if ($draft) {
            $state = $draft['state'];
        }
    }
    return $state;
}

add_action('template_redirect', function () {
    if (!isset($_GET['axis_draft'])) {
        return;
    }
    nocache_headers();
    show_admin_bar(false);
    header('X-Robots-Tag: noindex, nofollow');
    if (!current_user_can('edit_theme_options') || !is_string($_GET['axis_draft']) || !axis_get_draft(wp_unslash($_GET['axis_draft']))) {
        wp_die('プレビューの有効期限が切れています。', '', array('response' => 404));
    }
});

function axis_front_settings() {
    return axis_request_state()['blueprint'];
}

function axis_studio_preview($post, $current) {
    $mode = $post['axis_action'] ?? '';
    if ($mode === 'preview_json') {
        $json = $post['blueprint'] ?? '';
        return is_string($json) ? axis_validate_blueprint($json, $current['blueprint']) : new WP_Error('axis_json', 'JSONを入力してください。');
    }
    $order = $post['order'] ?? '';
    $enabled = $post['sections'] ?? array();
    if (!is_string($order) || !is_array($enabled)) {
        return new WP_Error('axis_form', 'セクションを確認してください。');
    }
    $sections = array();
    foreach (explode(',', $order) as $section) {
        if (in_array($section, $enabled, true)) {
            $sections[] = $section;
        }
    }
    $typography = array();
    foreach (array('h1', 'h2', 'p') as $tag) {
        $raw = $post['font'][$tag] ?? '';
        if (!is_string($raw)) {
            return new WP_Error('axis_font', 'フォント名を入力してください。');
        }
        $typography[$tag] = preg_split('/\r\n|\n|\r/', trim($raw), -1, PREG_SPLIT_NO_EMPTY);
    }
    $featured = $post['featured'] ?? '';
    return axis_validate_blueprint(wp_json_encode(array('schemaVersion' => 1,
        'home' => array('sections' => $sections, 'featured' => $featured), 'typography' => $typography)), $current['blueprint']);
}

function axis_studio() {
    if (!current_user_can('edit_theme_options')) {
        wp_die('この設定を変更する権限がありません。');
    }
    $current = axis_published_state();
    $shown = $current;
    $notice = '';
    $error = '';
    $draft_token = '';
    $submitted_json = null;
    $conflict = false;
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        check_admin_referer('axis_studio');
        $post = wp_unslash($_POST);
        $action = $post['axis_action'] ?? '';
        if (in_array($action, array('apply', 'review_again', 'restore'), true)) {
            $token = $post['draft_token'] ?? '';
            $draft = $action === 'restore' ? array('base' => $current, 'state' => get_option('axis_studio_previous')) : axis_get_draft($token);
            if (!$draft || !is_array($draft['state'])) {
                $error = 'レビューの有効期限が切れたか、復元できる設定がありません。';
            } else {
                $submitted_json = $draft['json'] ?? null;
                if ($action === 'apply') {
                    $result = axis_review_apply($draft);
                    if (is_wp_error($result)) {
                        $error = $result->get_error_message();
                        if ($result->get_error_code() === 'axis_conflict') {
                            $current = $result->get_error_data();
                        }
                        $shown = axis_review_rebase($draft, $current);
                        $draft_token = $token;
                        $conflict = $draft['base'] !== $current;
                    } else {
                        delete_transient(axis_draft_key($token));
                        $shown = $current = $draft['state'];
                        $notice = sprintf('%d件を適用しました。', $result);
                    }
                } else {
                    $shown = axis_review_rebase($draft, $current);
                    $new_token = wp_generate_uuid4();
                    if (set_transient(axis_draft_key($new_token), array('base' => $current, 'state' => $shown,
                        'json' => $submitted_json), HOUR_IN_SECONDS)) {
                        $draft_token = $new_token;
                    } else {
                        $error = 'レビューを保存できませんでした。';
                    }
                }
            }
        } elseif ($action === 'preview_form' || $action === 'preview_json') {
            if ($action === 'preview_json' && isset($post['blueprint']) && is_string($post['blueprint'])) {
                $submitted_json = $post['blueprint'];
            }
            $blueprint = axis_studio_preview($post, $current);
            if (is_wp_error($blueprint)) {
                $error = $blueprint->get_error_message();
            } else {
                if (isset($blueprint['home']['pages'])) {
                    foreach ($blueprint['home']['pages'] as $section => $path) {
                        if ($path === '') {
                            unset($shown['pages'][$section]);
                        } else {
                            $page = axis_resolve_blueprint_content($path, 'page');
                            if ($page) {
                                $shown['pages'][$section] = (int) $page->ID;
                            }
                        }
                    }
                    unset($blueprint['home']['pages']);
                }
                $shown['blueprint'] = $blueprint;
                if ($action === 'preview_form') {
                    foreach (axis_page_sections() as $section) {
                        $input = $post['pages'][$section] ?? 0;
                        $id = is_scalar($input) ? absint($input) : 0;
                        $page = $id ? get_post($id) : null;
                        if ($page && $page->post_type === 'page' && $page->post_status === 'publish' && !$page->post_password) {
                            $shown['pages'][$section] = $id;
                        } else {
                            unset($shown['pages'][$section]);
                        }
                    }
                }
                $token = wp_generate_uuid4();
                if (set_transient(axis_draft_key($token), array('base' => $current, 'state' => $shown, 'json' => $submitted_json), HOUR_IN_SECONDS)) {
                    $draft_token = $token;
                } else {
                    $error = 'プレビューを保存できませんでした。';
                }
            }
        }
    }
    $changes = axis_review_changes($current, $shown);
    $labels = axis_sections();
    $active = $shown['blueprint']['home']['sections'];
    $order = array_merge($active, array_diff(array_keys($labels), $active));
    $fonts = $shown['blueprint']['typography'];
    $export_data = $current['blueprint'];
    $export_data['home']['featured'] = $export_data['home']['featured'] ?? '';
    $export_data['home']['pages'] = array();
    foreach (axis_page_sections() as $section) {
        $id = $current['pages'][$section] ?? 0;
        $export_data['home']['pages'][$section] = $id ? (get_page_uri($id) ?: '') : '';
    }
    $export = wp_json_encode($export_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    ?>
    <div class="wrap axis-studio" data-cm-style="business" data-cm-profile="standard">
        <h1>Axis Studio</h1>
        <p><a class="button" href="<?php echo esc_url(add_query_arg('path', '/patterns', admin_url('site-editor.php'))); ?>">サイトエディターでヘッダー・フッターを編集</a></p>
        <p>標準に戻すには、サイトエディターの「パターン」から対象のテンプレートパーツを選び、メニューの「カスタマイズをクリア」を使います。</p>
        <details>
            <summary>変更履歴を見る</summary>
            <?php axis_show_history(); ?>
        </details>
        <?php if ($notice) { ?><div class="notice notice-success"><p><?php echo esc_html($notice); ?></p></div><?php } ?>
        <?php if ($error && $submitted_json === null) { ?><div class="notice notice-error"><p><?php echo esc_html($error); ?></p></div><?php } ?>
        <?php if ($draft_token) { ?>
            <section class="axis-review" aria-labelledby="axis-review-title">
                <h2 id="axis-review-title">公開設定への変更を確認</h2>
                <p role="status"><?php echo esc_html($changes ? sprintf('%d件の変更・未適用', count($changes)) : '変更なし'); ?></p>
                <?php if ($conflict) { ?><p role="alert"><?php echo esc_html($error); ?></p><?php } ?>
                <dl>
                    <?php foreach ($changes as $change) { ?>
                        <dt><strong><?php echo esc_html($change['label']); ?></strong></dt>
                        <dd>現在：<?php echo esc_html(axis_review_value($change, 'before')); ?><br>
                            <?php echo $conflict ? '要求値' : '適用後'; ?>：<?php echo esc_html(axis_review_value($change, 'after')); ?></dd>
                    <?php } ?>
                </dl>
                <?php if ($conflict) { ?>
                    <form method="post">
                        <?php wp_nonce_field('axis_studio'); ?>
                        <input type="hidden" name="draft_token" value="<?php echo esc_attr($draft_token); ?>">
                        <button class="button button-primary" name="axis_action" value="review_again">最新の設定で再レビュー</button>
                    </form>
                <?php } ?>
            </section>
            <?php if (!$conflict && $changes) { ?>

            <h2>変更のプレビュー</h2>
            <ul>
                <?php if ($active !== $current['blueprint']['home']['sections']) { ?>
                    <li>トップの表示順　
                    <?php echo esc_html($active ? implode(' → ', array_map(function ($id) use ($labels) { return $labels[$id]; }, $active)) : 'セクションなし'); ?></li>
                <?php } ?>
                <?php if (($shown['blueprint']['home']['featured'] ?? '') !== ($current['blueprint']['home']['featured'] ?? '')) { ?>
                    <li>特集記事　<?php
                        $selected_feature = axis_resolve_blueprint_content($shown['blueprint']['home']['featured'] ?? '', 'post');
                        echo esc_html($selected_feature ? get_the_title($selected_feature) : '最新記事');
                    ?></li>
                <?php } ?>
                <?php foreach ($fonts as $tag => $stack) {
                    if ($stack !== $current['blueprint']['typography'][$tag]) { ?>
                        <li><?php echo esc_html(strtoupper($tag) . ' のフォント　' . implode('、', $stack)); ?></li>
                    <?php }
                } ?>
                <?php foreach (axis_page_sections() as $section) {
                    if (($shown['pages'][$section] ?? 0) !== ($current['pages'][$section] ?? 0)) { ?>
                        <li><?php echo esc_html($labels[$section] . ' の固定ページ　' .
                            (isset($shown['pages'][$section]) ? get_the_title($shown['pages'][$section]) : '未選択')); ?></li>
                    <?php }
                } ?>
                <?php if ($shown === $current) { ?><li>変更はありません。</li><?php } ?>
            </ul>
            <style>
                .axis-preview-panel iframe { display:block; width:100%; max-width:100%; height:540px; border:1px solid #aaa; margin-top:12px; }
                .axis-preview-panel:has(#axis-width-tablet:checked) iframe { width:768px; }
                .axis-preview-panel:has(#axis-width-phone:checked) iframe { width:390px; }
                .axis-preview-panel fieldset { display:flex; flex-wrap:wrap; gap:14px; margin-top:12px; }
                .axis-preview-panel summary { cursor:pointer; }
            </style>
            <div class="axis-preview-panel">
                <details>
                    <summary>プレビューするページを選ぶ</summary>
                    <ul>
                        <li><a target="axis-preview" href="<?php echo esc_url(add_query_arg('axis_draft', $draft_token, home_url('/'))); ?>">トップページ</a></li>
                        <?php foreach (get_posts(array('numberposts' => 10, 'has_password' => false)) as $preview_post) { ?>
                            <li><a target="axis-preview" href="<?php echo esc_url(add_query_arg('axis_draft', $draft_token, get_permalink($preview_post))); ?>">
                                <?php echo esc_html('記事：' . get_the_title($preview_post)); ?>
                            </a></li>
                        <?php } ?>
                        <?php foreach (get_categories(array('number' => 20)) as $preview_category) { ?>
                            <li><a target="axis-preview" href="<?php echo esc_url(add_query_arg('axis_draft', $draft_token, get_category_link($preview_category))); ?>">
                                <?php echo esc_html('カテゴリ：' . $preview_category->name); ?>
                            </a></li>
                        <?php } ?>
                    </ul>
                </details>
                <fieldset>
                    <legend>プレビューの画面幅</legend>
                    <label><input id="axis-width-desktop" name="axis-preview-width" type="radio" checked> PC幅</label>
                    <label><input id="axis-width-tablet" name="axis-preview-width" type="radio"> タブレット幅</label>
                    <label><input id="axis-width-phone" name="axis-preview-width" type="radio"> スマホ幅</label>
                </fieldset>
                <iframe id="axis-preview" name="axis-preview" title="未適用の設定でプレビュー"
                    src="<?php echo esc_url(add_query_arg('axis_draft', $draft_token, home_url('/'))); ?>"></iframe>
            </div>
            <form method="post">
                <?php wp_nonce_field('axis_studio'); ?>
                <input type="hidden" name="draft_token" value="<?php echo esc_attr($draft_token); ?>">
                <p><button class="button button-primary" name="axis_action" value="apply"><?php echo esc_html(sprintf('%d件を適用', count($changes))); ?></button>
                    <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=axis-studio')); ?>">レビューを閉じる</a></p>
            </form>
            <?php } ?>
        <?php } ?>
        <h2>トップページ</h2>
        <form method="post">
            <?php wp_nonce_field('axis_studio'); ?>
            <p><label for="axis-preset">テンプレート</label>
                <select id="axis-preset" data-presets="<?php echo esc_attr(wp_json_encode(axis_presets())); ?>">
                    <option value="blog">ブログ・メディア</option>
                    <option value="business">個人事業</option>
                    <option value="portfolio">ポートフォリオ</option>
                </select>
                <button class="button" type="button" id="axis-load-preset">テンプレートの構成を読み込む</button></p>
            <p>表示する項目を選び、順番を変更できます。固定ページを使う項目は、先にページを公開してから選択してください。</p>
            <input type="hidden" id="axis-order" name="order" value="<?php echo esc_attr(implode(',', $order)); ?>">
            <ol id="axis-sections">
                <?php foreach ($order as $section) { ?>
                    <li data-section="<?php echo esc_attr($section); ?>" style="margin-bottom:12px">
                        <label><input type="checkbox" name="sections[]" value="<?php echo esc_attr($section); ?>"
                            <?php checked(in_array($section, $active, true)); ?>> <?php echo esc_html($labels[$section]); ?></label>
                        <button type="button" class="button button-small" data-move="-1" aria-label="<?php echo esc_attr($labels[$section] . 'を上へ'); ?>">↑</button>
                        <button type="button" class="button button-small" data-move="1" aria-label="<?php echo esc_attr($labels[$section] . 'を下へ'); ?>">↓</button>
                        <?php if (in_array($section, axis_page_sections(), true)) {
                            wp_dropdown_pages(array('name' => 'pages[' . $section . ']', 'id' => 'axis-page-' . $section,
                                'selected' => $shown['pages'][$section] ?? 0, 'show_option_none' => '固定ページを選ぶ',
                                'option_none_value' => 0, 'post_status' => 'publish'));
                        } ?>
                    </li>
                <?php } ?>
            </ol>
            <p><label for="axis-featured-post">特集記事</label>
                <?php
                $featured_slug = $shown['blueprint']['home']['featured'] ?? '';
                $feature_choices = get_posts(array('numberposts' => 50, 'has_password' => false));
                $selected_feature = axis_resolve_blueprint_content($featured_slug, 'post');
                if ($selected_feature && !in_array($selected_feature->ID, wp_list_pluck($feature_choices, 'ID'), true)) {
                    $feature_choices[] = $selected_feature;
                }
                ?>
                <select id="axis-featured-post" name="featured">
                    <option value="">最新記事</option>
                    <?php foreach ($feature_choices as $choice) { ?>
                        <option value="<?php echo esc_attr($choice->post_name); ?>" <?php selected($choice->post_name, $featured_slug); ?>>
                            <?php echo esc_html(get_the_title($choice)); ?>
                        </option>
                    <?php } ?>
                </select>
            </p>
            <h2>フォント</h2>
            <p>優先順に1行ずつフォント名を入力してください。端末やサイトで利用できるフォントが使われます。</p>
            <?php foreach ($fonts as $tag => $stack) { ?>
                <p><label for="axis-font-<?php echo esc_attr($tag); ?>"><?php echo esc_html(array('h1' => 'ページ見出し（H1）', 'h2' => '節見出し（H2）', 'p' => '本文（P）')[$tag]); ?></label><br>
                <textarea rows="3" class="regular-text" id="axis-font-<?php echo esc_attr($tag); ?>" name="font[<?php echo esc_attr($tag); ?>]"><?php echo esc_textarea(implode("\n", $stack)); ?></textarea></p>
            <?php } ?>
            <p><button class="button button-primary" name="axis_action" value="preview_form">変更をプレビュー</button></p>
        </form>
        <h2>Blueprint</h2>
        <details><summary>現在の設定を表示・コピー</summary>
            <textarea class="large-text code" rows="10" readonly aria-label="公開中のBlueprint"><?php echo esc_textarea($export); ?></textarea>
        </details>
        <form method="post">
            <?php wp_nonce_field('axis_studio'); ?>
            <p><label for="axis-blueprint">変更するJSONを貼り付ける</label></p>
            <?php if ($error && $submitted_json !== null) { ?>
                <p id="axis-blueprint-error" class="notice notice-error" role="alert"><?php echo esc_html($error); ?></p>
            <?php } ?>
            <textarea class="large-text code" id="axis-blueprint" name="blueprint" rows="8" <?php if ($error && $submitted_json !== null) { ?>aria-invalid="true" aria-describedby="axis-blueprint-error"<?php } ?> required><?php echo esc_textarea($submitted_json ?? ''); ?></textarea>
            <p><button class="button" name="axis_action" value="preview_json">JSONを検証してプレビュー</button></p>
        </form>
        <?php if (get_option('axis_studio_previous')) { ?>
            <form method="post">
                <?php wp_nonce_field('axis_studio'); ?>
                <p><button class="button" name="axis_action" value="restore">前回の設定を復元する前に確認</button></p>
            </form>
        <?php } ?>
    </div>
    <?php
}
