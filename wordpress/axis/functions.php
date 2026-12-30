<?php
if (!defined('ABSPATH')) {
    exit;
}

require get_template_directory() . '/blueprint.php';
require get_template_directory() . '/review.php';
require get_template_directory() . '/studio.php';
require get_template_directory() . '/updates.php';
require get_template_directory() . '/article.php';
require get_template_directory() . '/blocks.php';
require get_template_directory() . '/history.php';
require get_template_directory() . '/seo.php';

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('responsive-embeds');
    add_theme_support('editor-styles');
    add_editor_style('assets/editor.css');
    add_theme_support('custom-logo');
    add_theme_support('automatic-feed-links');
    add_theme_support('html5', array('search-form', 'gallery', 'caption', 'style', 'script'));
    register_nav_menu('primary', 'メインナビゲーション');
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_script('axis-navigation', get_theme_file_uri('assets/navigation.js'), array(), wp_get_theme()->get('Version'), true);
    wp_enqueue_style('axis', get_stylesheet_uri(), array(), wp_get_theme()->get('Version'));
    $settings = axis_front_settings();
    $rules = array();
    foreach ($settings['typography'] as $tag => $stack) {
        $rules[] = '.axis-main ' . $tag . '{font-family:' . axis_font_css($stack) . '}';
    }
    wp_add_inline_style('axis', implode("\n", $rules));
});

function axis_story_image($size, $lead = false) {
    if (has_post_thumbnail()) {
        the_post_thumbnail($size, $lead ? array('fetchpriority' => 'high', 'loading' => 'eager') : array('loading' => 'lazy'));
    }
}

function axis_post_row($show_placeholder = false) {
    ?>
    <article <?php post_class('axis-row'); ?>>
        <time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_date()); ?></time>
        <h3><a href="<?php the_permalink(); ?>"><?php echo esc_html(get_the_title() ?: 'タイトルなし'); ?></a></h3>
        <?php if ($show_placeholder || has_post_thumbnail()) { ?>
            <a class="axis-row-image" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1"><?php axis_story_image('medium'); ?></a>
        <?php } ?>
    </article>
    <?php
}
