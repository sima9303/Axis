<?php
if (!defined('ABSPATH')) {
    exit;
}

add_action('init', function () {
    wp_register_script('axis-template-blocks', get_theme_file_uri('assets/template-blocks.js'),
        array('wp-blocks', 'wp-element', 'wp-block-editor'), wp_get_theme()->get('Version'), true);

    register_block_type('axis/masthead', array(
        'api_version' => 3,
        'editor_script' => 'axis-template-blocks',
        'render_callback' => function () {
            ob_start();
            require get_theme_file_path('views/masthead.php');
            return ob_get_clean();
        },
    ));
    register_block_type('axis/content', array(
        'api_version' => 3,
        'editor_script' => 'axis-template-blocks',
        'render_callback' => function () {
            static $rendering = false;
            if ($rendering || (defined('REST_REQUEST') && REST_REQUEST)) {
                return '';
            }
            $view = is_front_page() ? 'front-page' : (is_singular() ? 'singular' : 'index');
            // WordPress primes the main loop before rendering block templates.
            rewind_posts();
            $rendering = true;
            ob_start();
            require get_theme_file_path('views/' . $view . '.php');
            $content = ob_get_clean();
            $rendering = false;
            return '<main id="axis-main" class="axis-main axis-shell">' . $content . '</main>';
        },
    ));
});
