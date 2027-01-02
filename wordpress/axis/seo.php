<?php
if (!defined('ABSPATH')) {
    exit;
}

function axis_has_seo_provider() {
    $provider = defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION')
        || defined('JETPACK__VERSION') && class_exists('Jetpack') && Jetpack::is_module_active('seo-tools')
        || defined('SEOPRESS_VERSION') || defined('THE_SEO_FRAMEWORK_VERSION') || defined('SLIM_SEO_VER');
    return (bool) apply_filters('axis_has_seo_provider', $provider);
}

function axis_seo_summary($post) {
    $source = $post->post_excerpt ?: $post->post_content;
    $text = html_entity_decode(wp_strip_all_tags(strip_shortcodes($source), true), ENT_QUOTES, 'UTF-8');
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    return wp_html_excerpt($text, 155, '…');
}

function axis_seo_image($post = null) {
    $image = $post ? get_the_post_thumbnail_url($post, 'large') : false;
    $image = $image ?: get_site_icon_url(512);
    $site = wp_parse_url(home_url('/'));
    $origin = $image ? wp_parse_url($image) : array();
    if (($site['scheme'] ?? '') === 'https' && ($origin['scheme'] ?? '') === 'http' &&
        strcasecmp($site['host'] ?? '', $origin['host'] ?? '') === 0) {
        return set_url_scheme($image, 'https');
    }
    return $image;
}

function axis_seo_fields($post) {
    return array(
        'title' => get_the_title($post) ?: get_bloginfo('name'),
        'description' => axis_seo_summary($post),
        'url' => wp_get_canonical_url($post),
        'image' => axis_seo_image($post),
    );
}

add_action('wp_head', function () {
    if (axis_has_seo_provider() || is_preview() || is_paged()) {
        return;
    }
    $post = is_singular(array('post', 'page')) ? get_queried_object() : null;
    if ($post instanceof WP_Post && $post->post_status === 'publish' && !$post->post_password) {
        $fields = axis_seo_fields($post);
    } elseif (!$post && is_front_page()) {
        $fields = array('title' => get_bloginfo('name'), 'description' => get_bloginfo('description'),
            'url' => home_url('/'), 'image' => axis_seo_image());
        printf("<link rel=\"canonical\" href=\"%s\">\n", esc_url($fields['url']));
    } else {
        return;
    }
    $article = $post && $post->post_type === 'post';
    if ($fields['description'] !== '') {
        printf("<meta name=\"description\" content=\"%s\">\n", esc_attr($fields['description']));
    }
    $tags = array(
        'og:type' => $article ? 'article' : 'website',
        'og:site_name' => get_bloginfo('name'),
        'og:title' => $fields['title'],
        'og:description' => $fields['description'],
        'og:url' => $fields['url'],
        'og:image' => $fields['image'],
    );
    if ($article) {
        $tags['article:published_time'] = get_post_time(DATE_W3C, true, $post);
        $tags['article:modified_time'] = get_post_modified_time(DATE_W3C, true, $post);
    }
    foreach ($tags as $property => $value) {
        if ($value) {
            printf("<meta property=\"%s\" content=\"%s\">\n", esc_attr($property), esc_attr($value));
        }
    }
    printf("<meta name=\"twitter:card\" content=\"%s\">\n", $fields['image'] ? 'summary_large_image' : 'summary');
    if ($article && $fields['url']) {
        $author_id = (int) $post->post_author;
        $schema = array(
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $fields['title'],
            'mainEntityOfPage' => $fields['url'],
            'datePublished' => $tags['article:published_time'],
            'dateModified' => $tags['article:modified_time'],
            'author' => array('@type' => 'Person', 'name' => get_the_author_meta('display_name', $author_id),
                'url' => get_author_posts_url($author_id)),
        );
        if ($fields['description'] !== '') {
            $schema['description'] = $fields['description'];
        }
        $article_image = get_the_post_thumbnail_url($post, 'large');
        if ($article_image && $fields['image']) {
            $schema['image'] = $fields['image'];
        }
        echo '<script type="application/ld+json">' . wp_json_encode($schema,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . "</script>\n";
    }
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
        printf('<img src="%s" alt="" style="max-width:100%%;height:auto">', esc_url($fields['image']));
    } else {
        echo '<p>共有画像を出すにはアイキャッチ画像を設定してください。</p>';
    }
    if (!get_option('blog_public')) {
        echo '<p>サイト全体で検索エンジンによるインデックスを抑止する設定が有効です。</p>';
    }
}
