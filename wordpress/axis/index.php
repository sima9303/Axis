<?php get_header(); ?>
<header class="axis-intro">
    <h1><?php
        if (is_archive()) { the_archive_title(); }
        elseif (is_search()) { echo esc_html('検索結果「' . get_search_query(false) . '」'); }
        elseif (is_404()) { echo 'ページが見つかりません'; }
        else { echo '記事一覧'; }
    ?></h1>
</header>
<?php if (have_posts()) { ?>
    <section class="axis-shelf" aria-label="記事一覧">
        <?php while (have_posts()) { the_post(); axis_post_row(); } ?>
    </section>
    <?php the_posts_pagination();
} else { ?>
    <p>表示できる記事がありません。</p>
    <?php get_search_form();
}
get_footer();
