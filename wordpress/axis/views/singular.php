<?php while (have_posts()) {
    the_post();
    $content = str_replace(']]>', ']]&gt;', apply_filters('the_content', get_the_content()));
    list($content, $toc) = axis_article_content($content, is_singular('post') && !post_password_required()
        && get_post_meta(get_the_ID(), '_axis_hide_toc', true) !== '1');
    ?>
    <article <?php post_class('axis-article'); ?>>
        <header class="axis-intro">

            <h1><?php the_title(); ?></h1>
            <?php if (is_singular('post') && !post_password_required()) { ?>
                <p class="axis-article-meta">
                    <span>著者 <?php the_author_posts_link(); ?></span>
                    <span>公開 <time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_date()); ?></time></span>
                    <?php if (get_the_modified_date('Y-m-d') !== get_the_date('Y-m-d')) { ?>
                        <span>更新 <time datetime="<?php echo esc_attr(get_the_modified_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_modified_date()); ?></time></span>
                    <?php } ?>
                </p>
            <?php } ?>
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
        <?php if (is_singular('post') && !post_password_required()) {
            $category_ids = wp_get_post_categories(get_the_ID());
            $related = $category_ids ? get_posts(array('posts_per_page' => 3, 'post__not_in' => array(get_the_ID()),
                'category__in' => $category_ids, 'has_password' => false, 'post_status' => 'publish')) : array();
            if ($related) { ?>
                <nav class="axis-related" aria-label="次に読む">
                    <h2>次に読む</h2><ul>
                    <?php foreach ($related as $item) { ?>
                        <li><a href="<?php echo esc_url(get_permalink($item)); ?>"><?php echo esc_html(get_the_title($item) ?: 'タイトルなし'); ?></a></li>
                    <?php } ?>
                    </ul>
                </nav>
            <?php }
        } ?>
    </article>
    <?php if (comments_open() || get_comments_number()) { comments_template(); } ?>
<?php } ?>
