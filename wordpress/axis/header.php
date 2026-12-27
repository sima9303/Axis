<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text" href="#axis-main">本文へ</a>
<header class="axis-header">
    <div class="axis-shell axis-masthead">
        <?php if (has_custom_logo()) { the_custom_logo(); } else { ?>
            <a class="axis-brand" href="<?php echo esc_url(home_url('/')); ?>">
                <?php if (get_bloginfo('name') === 'Gadget Fun') { ?>
                    <img src="<?php echo esc_url(get_theme_file_uri('assets/logo.svg')); ?>" width="260" height="42" alt="Gadget Fun">
                <?php } else { bloginfo('name'); } ?>
            </a>
        <?php } ?>
        <nav aria-label="メインナビゲーション">
            <?php wp_nav_menu(array('theme_location' => 'primary', 'container' => false, 'fallback_cb' => false)); ?>
            <?php if (!has_nav_menu('primary')) { ?>
                <a href="<?php echo esc_url(home_url('/')); ?>">ホーム</a>
                <?php if (get_option('page_for_posts')) { ?>
                    <a href="<?php echo esc_url(get_permalink(get_option('page_for_posts'))); ?>">記事一覧</a>
                <?php } ?>
            <?php } ?>
        </nav>
    </div>
</header>
<main id="axis-main" class="axis-main axis-shell">
