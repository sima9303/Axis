<?php

$state = axis_request_state();
$sections = $state['blueprint']['home']['sections'];
$lead = null;
if (in_array('featured', $sections, true)) {
    $lead_args = array('posts_per_page' => 1, 'no_found_rows' => true, 'ignore_sticky_posts' => true, 'has_password' => false);
    $selected = axis_resolve_blueprint_content($state['blueprint']['home']['featured'] ?? '', 'post');
    if ($selected) {
        $lead_args['p'] = $selected->ID;
    }
    $lead = new WP_Query($lead_args);
}
$featured_id = $lead && $lead->have_posts() ? (int) $lead->posts[0]->ID : 0;
if (is_page() && have_posts()) {
    the_post();
    ?>
    <header class="axis-intro"><h1><?php the_title(); ?></h1></header>
    <div class="axis-prose"><?php the_content(); ?></div>
    <?php
} else {
    ?><h1 class="screen-reader-text"><?php bloginfo('name'); ?></h1><?php
}
foreach ($sections as $section) {
    if ($section === 'featured') {
        if ($lead->have_posts()) {
            $lead->the_post();
            ?>
            <section class="axis-home-feature" aria-label="特集">
                <p class="axis-feature-label">特集記事</p>
                <article class="axis-feature">
                <div class="axis-feature-copy">
                    <time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_date()); ?></time>
                    <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                    <a class="axis-action" href="<?php the_permalink(); ?>">記事を読む →</a>
                </div>
                <div class="axis-feature-media">
                    <?php axis_story_image('large', true); ?>
                </div>
                </article>
            </section>
            <?php
        }
        wp_reset_postdata();
    } elseif ($section === 'recent') {
        $recent = new WP_Query(array('posts_per_page' => 8, 'no_found_rows' => true,
            'ignore_sticky_posts' => true, 'post__not_in' => $featured_id ? array($featured_id) : array()));
        if ($recent->have_posts()) {
            ?><section class="axis-shelf axis-home-recent"><h2>RECENT POSTS</h2><div class="axis-home-grid"><?php
            while ($recent->have_posts()) { $recent->the_post(); axis_post_row(true); }
            ?></div></section><?php
        }
        wp_reset_postdata();
    } elseif ($section === 'topics') {
        $categories = get_categories();
        if ($categories) {
            ?><section class="axis-shelf"><h2>カテゴリ</h2><ul class="axis-topics"><?php
            foreach ($categories as $category) {
                ?><li><a href="<?php echo esc_url(get_category_link($category)); ?>"><?php echo esc_html($category->name); ?></a></li><?php
            }
            ?></ul></section><?php
        }
    } else {
        $page_id = $state['pages'][$section] ?? 0;
        $page = $page_id ? get_post($page_id) : null;
        if (!$page || $page->post_type !== 'page' || $page->post_status !== 'publish' || $page->post_password || (int) $page->ID === get_queried_object_id()) {
            continue;
        }
        ?>
        <section class="axis-shelf<?php echo $section === 'work' ? ' axis-work' : ''; ?>">
            <h2><a href="<?php echo esc_url(get_permalink($page)); ?>"><?php echo esc_html(get_the_title($page)); ?></a></h2>
            <?php if ($section === 'work') { echo get_the_post_thumbnail($page, 'large', array('loading' => 'lazy')); } ?>
            <p><?php echo esc_html(get_the_excerpt($page)); ?></p>
        </section>
        <?php
    }
}

