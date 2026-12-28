<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Return article HTML plus an optional TOC. Keep the original block output and
 * reuse existing heading anchors so incoming fragment links keep working.
 */
function axis_article_content($html, $enabled) {
    if (!$enabled || !class_exists('WP_HTML_Tag_Processor')) {
        return array($html, array());
    }

    $pattern = '~<(?:script|style|pre|template)\b[^>]*>.*?</(?:script|style|pre|template)\s*>(*SKIP)(*F)|(<h([23])\b[^>]*>)(.*?)</h\2\s*>~is';
    $ids = array();
    $scanner = new WP_HTML_Tag_Processor($html);
    while ($scanner->next_tag()) {
        $id = $scanner->get_attribute('id');
        if (is_string($id) && $id !== '') {
            $ids[$id] = true;
        }
    }

    $items = array();
    $next_id = 1;
    $updated = preg_replace_callback($pattern, function ($match) use (&$items, &$ids, &$next_id) {
        $heading = new WP_HTML_Tag_Processor($match[1]);
        $heading->next_tag();
        $label = trim(html_entity_decode(wp_strip_all_tags($match[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($label === '') {
            return $match[0];
        }
        $id = $heading->get_attribute('id');
        if (!is_string($id) || $id === '') {
            do {
                $id = 'axis-section-' . $next_id++;
            } while (isset($ids[$id]));
            $ids[$id] = true;
            $heading->set_attribute('id', $id);
        }
        $items[] = array('id' => $id, 'text' => $label, 'level' => (int) $match[2]);
        return $heading->get_updated_html() . $match[3] . '</h' . $match[2] . '>';
    }, $html);

    return is_string($updated) && count($items) >= 4 ? array($updated, $items) : array($html, array());
}

add_action('add_meta_boxes_post', function () {
    add_meta_box('axis-article-settings', 'Axis 記事設定', function ($post) {
        wp_nonce_field('axis_article_settings', 'axis_article_nonce');
        ?>
        <label><input type="checkbox" name="axis_hide_toc" value="1" <?php checked(get_post_meta($post->ID, '_axis_hide_toc', true), '1'); ?>>
            この投稿の目次を非表示にする</label>
        <p>見出しが4個以上ある投稿に目次を表示します。</p>
        <?php
    }, 'post', 'side');
});

add_action('save_post_post', function ($id) {
    $nonce = $_POST['axis_article_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'axis_article_settings')
        || wp_is_post_autosave($id) || wp_is_post_revision($id) || !current_user_can('edit_post', $id)) {
        return;
    }
    if (($_POST['axis_hide_toc'] ?? '') === '1') {
        update_post_meta($id, '_axis_hide_toc', '1');
    } else {
        delete_post_meta($id, '_axis_hide_toc');
    }
});

// When a Gutenberg embed returns only a URL, keep the reference usable.
add_filter('render_block_core/embed', function ($html, $block) {
    $source = $block['attrs']['url'] ?? '';
    if (!is_string($source) || !preg_match('~^https?://~i', $source)) {
        return $html;
    }
    $url = esc_url($source, array('http', 'https'));
    if ($url === '') {
        return $html;
    }
    return preg_replace_callback(
        '~(<div\b[^>]*class=["\'][^"\']*\bwp-block-embed__wrapper\b[^"\']*["\'][^>]*>)([^<]+)(</div>)~i',
        function ($match) use ($source, $url) {
            if (trim(html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8')) !== $source) {
                return $match[0];
            }
            return $match[1] . '<a href="' . $url . '">' . esc_html($source) . '</a>' . $match[3];
        },
        $html
    ) ?? $html;
}, 10, 2);
