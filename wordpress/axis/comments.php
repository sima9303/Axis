<?php
if (post_password_required()) {
    return;
}
?>
<section class="axis-article axis-shelf" aria-label="コメント">
    <?php if (have_comments()) { ?>
        <ol><?php wp_list_comments(array('style' => 'ol')); ?></ol>
        <?php the_comments_pagination();
    } ?>
    <?php comment_form(); ?>
</section>
