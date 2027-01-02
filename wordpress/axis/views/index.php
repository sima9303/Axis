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
    <p><?php echo is_404() ? 'ページが移動したか、URLが変更された可能性があります。' : '条件に一致する記事が見つかりませんでした。'; ?></p>
    <p><a href="<?php echo esc_url(home_url('/')); ?>">ホームへ戻る</a></p>
    <?php get_search_form();
}

