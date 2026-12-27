<?php get_header(); ?>
<?php while (have_posts()) { the_post(); ?>
    <article <?php post_class('axis-article'); ?>>
        <header class="axis-intro">
            <?php if (is_single()) { ?><time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_date()); ?></time><?php } ?>
            <h1><?php the_title(); ?></h1>
        </header>
        <?php axis_story_image('large', true); ?>
        <div class="axis-prose"><?php the_content(); wp_link_pages(); ?></div>
    </article>
    <?php if (comments_open() || get_comments_number()) { comments_template(); } ?>
<?php } ?>
<?php get_footer(); ?>
