<?php
if (!defined('ABSPATH')) {
    exit;
}

// Enhance only standalone URLs in the article. External origins are never fetched.
add_filter('render_block_core/paragraph', function ($html, $block) {
    if (!is_singular('post') || !in_the_loop() || post_password_required() || !empty($block['attrs']) ||
        !preg_match('~^<p(?: class="wp-block-paragraph")?>(.*?)</p>\s*$~s', trim($html), $match)) {
        return $html;
    }
    $label = html_entity_decode(trim(wp_strip_all_tags($match[1])), ENT_QUOTES, 'UTF-8');
    if (!preg_match('~^https?://[^\s<>]+$~iD', $label)) {
        return $html;
    }
    $inner = trim($match[1]);
    if (strip_tags($inner) !== $inner && !preg_match('~^<a\b[^>]*>[^<>]+</a>$~isD', $inner)) {
        return $html;
    }
    $tag = new WP_HTML_Tag_Processor($html);
    if ($tag->next_tag('a')) {
        $href = $tag->get_attribute('href');
        if ($href !== $label || $tag->get_attribute('target') || $tag->get_attribute('rel') ||
            $tag->get_attribute('download') !== null) {
            return $html;
        }
    }
    $host = wp_parse_url($label, PHP_URL_HOST);
    if (!$host || wp_parse_url($label, PHP_URL_USER) !== null || wp_parse_url($label, PHP_URL_PASS) !== null) {
        return $html;
    }

    $url = esc_url($label, array('http', 'https'));
    if (!$url) {
        return $html;
    }
    $title = $label;
    $image = '';
    if (strcasecmp($host, (string) wp_parse_url(home_url('/'), PHP_URL_HOST)) === 0) {
        $linked_id = url_to_postid($label);
        $linked = $linked_id ? get_post($linked_id) : null;
        if ($linked && $linked->ID !== get_the_ID() && $linked->post_status === 'publish' && !$linked->post_password) {
            $title = get_the_title($linked) ?: $label;
            $image = get_the_post_thumbnail($linked, 'thumbnail', array('alt' => '', 'loading' => 'lazy'));
        }
    }
    return '<div class="axis-link-preview"><a class="axis-link-card" href="' . $url .
        '"><span><span class="axis-link-host">' . esc_html($host) .
        '</span><strong>' . esc_html($title) . '</strong></span>' . $image .
        '<span aria-hidden="true">↗</span></a></div>';
}, 10, 2);
