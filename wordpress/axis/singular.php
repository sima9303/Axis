<?php get_header(); ?>
<?php while (have_posts()) {
    the_post();
    $content = str_replace(']]>', ']]&gt;', apply_filters('the_content', get_the_content()));
    list($content, $toc) = axis_article_content($content, is_singular('post') && !post_password_required()
        && get_post_meta(get_the_ID(), '_axis_hide_toc', true) !== '1');
    ?>
    <article <?php post_class('axis-article'); ?>>
        <header class="axis-intro">
            <?php if (is_single()) { ?><time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_date()); ?></time><?php } ?>
            <h1><?php the_title(); ?></h1>
        </header>
        <?php axis_story_image('large', true); ?>
        <div class="axis-prose">
            <?php if ($toc) { ?>
                <nav class="axis-toc" aria-label="記事の目次">
                    <p class="axis-toc-title">目次</p>
                    <ol>
                        <?php foreach ($toc as $item) { ?>
                            <li<?php echo $item['level'] === 3 ? ' class="axis-toc-sub"' : ''; ?>>
                                <a href="#<?php echo esc_attr(rawurlencode($item['id'])); ?>"><?php echo esc_html($item['text']); ?></a>
                            </li>
                        <?php } ?>
                    </ol>
                </nav>
            <?php } ?>
            <?php echo $content; wp_link_pages(); ?>
        </div>
    </article>
    <?php if (comments_open() || get_comments_number()) { comments_template(); } ?>
<?php } ?>
<?php get_footer(); ?>
