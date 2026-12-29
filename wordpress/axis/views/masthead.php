    <div class="axis-shell axis-masthead">
        <div class="axis-masthead-top">
        <?php if (has_custom_logo()) { the_custom_logo(); } else { ?>
            <a class="axis-brand" href="<?php echo esc_url(home_url('/')); ?>">
                <?php if (get_bloginfo('name') === 'Gadget Fun') { ?>
                    <img src="<?php echo esc_url(get_theme_file_uri('assets/logo.svg')); ?>" width="260" height="42" alt="Gadget Fun">
                <?php } else { bloginfo('name'); } ?>
            </a>
        <?php } ?>
            <details class="axis-header-search">
                <summary>検索</summary>
                <?php get_search_form(); ?>
            </details>
            <button class="axis-menu-toggle" type="button" aria-expanded="false" aria-controls="axis-primary-nav" hidden>メニュー</button>
        </div>
        <nav id="axis-primary-nav" aria-label="メインナビゲーション">
            <?php wp_nav_menu(array('theme_location' => 'primary', 'container' => false, 'fallback_cb' => false)); ?>
            <?php if (!has_nav_menu('primary')) { ?>
                <a href="<?php echo esc_url(home_url('/')); ?>">ホーム</a>
                <?php if (get_option('page_for_posts')) { ?>
                    <a href="<?php echo esc_url(get_permalink(get_option('page_for_posts'))); ?>">記事一覧</a>
                <?php } ?>
            <?php } ?>
        </nav>
    </div>
