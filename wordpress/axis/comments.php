<?php
if (post_password_required()) {
    return;
}
?>
<section class="axis-comments" aria-label="コメント">
    <?php if (have_comments()) { ?>
        <h2>コメント</h2>
        <ol class="axis-comment-list"><?php wp_list_comments(array('style' => 'ol')); ?></ol>
        <?php the_comments_pagination();
    } ?>
    <?php comment_form(); ?>
</section>
