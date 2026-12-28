<?php
if (!defined('ABSPATH')) {
    exit;
}

function axis_has_seo_provider() {
    $provider = defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION')
        || defined('SEOPRESS_VERSION') || defined('THE_SEO_FRAMEWORK_VERSION') || defined('SLIM_SEO_VER');
    return (bool) apply_filters('axis_has_seo_provider', $provider);
}

function axis_seo_summary($post) {
    $source = $post->post_excerpt ?: $post->post_content;
    $text = html_entity_decode(wp_strip_all_tags(strip_shortcodes($source), true), ENT_QUOTES, 'UTF-8');
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    return wp_html_excerpt($text, 155, '…');
}

function axis_seo_fields($post) {
    return array(
        'title' => get_the_title($post) ?: get_bloginfo('name'),
        'description' => axis_seo_summary($post),
        'url' => wp_get_canonical_url($post),
        'image' => get_the_post_thumbnail_url($post, 'large'),
    );
}

add_action('wp_head', function () {
    if (axis_has_seo_provider() || !is_singular(array('post', 'page')) || is_preview()) {
        return;
    }
    $post = get_queried_object();
    if (!$post instanceof WP_Post || $post->post_status !== 'publish' || $post->post_password) {
        return;
    }
    $fields = axis_seo_fields($post);
    if ($fields['description'] !== '') {
        printf("<meta name=\"description\" content=\"%s\">\n", esc_attr($fields['description']));
    }
    $tags = array(
        'og:type' => $post->post_type === 'post' ? 'article' : 'website',
        'og:title' => $fields['title'],
        'og:description' => $fields['description'],
        'og:url' => $fields['url'],
        'og:image' => $fields['image'],
    );
    if ($post->post_type === 'post') {
        $tags['article:published_time'] = get_post_time(DATE_W3C, true, $post);
        $tags['article:modified_time'] = get_post_modified_time(DATE_W3C, true, $post);
    }
    foreach ($tags as $property => $value) {
        if ($value) {
            printf("<meta property=\"%s\" content=\"%s\">\n", esc_attr($property), esc_attr($value));
        }
    }
    printf("<meta name=\"twitter:card\" content=\"%s\">\n", $fields['image'] ? 'summary_large_image' : 'summary');
}, 20);

add_action('add_meta_boxes', function () {
    add_meta_box('axis-search-preview', '検索・共有の確認', 'axis_render_search_preview', array('post', 'page'), 'side');
});

function axis_render_search_preview($post) {
    if (axis_has_seo_provider()) {
        echo '<p>SEOプラグインの設定画面で、検索表示と共有画像を確認できます。</p>';
        return;
    }
    if ($post->post_password || in_array($post->post_status, array('private', 'trash'), true)) {
        echo '<p>この投稿はAxisの共有メタデータ出力の対象外です。</p>';
        return;
    }
    $fields = axis_seo_fields($post);
    echo '<p>保存済みの内容から生成したプレビューです。説明文は抜粋、共有画像はアイキャッチで調整できます。</p>';
    echo '<p><strong>' . esc_html($fields['title']) . '</strong></p>';
    if ($fields['description'] !== '') {
        echo '<p>' . esc_html($fields['description']) . '</p>';
    }
    if ($fields['image']) {
        echo get_the_post_thumbnail($post, 'medium', array('style' => 'max-width:100%;height:auto'));
    } else {
        echo '<p>共有画像を出すにはアイキャッチ画像を設定してください。</p>';
    }
    if (!get_option('blog_public')) {
        echo '<p>サイト全体で検索エンジンによるインデックスを抑止する設定が有効です。</p>';
    }
}
