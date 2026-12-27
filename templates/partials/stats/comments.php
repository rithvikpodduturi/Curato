<?php if (!Curato\Helpers::get_theme_option('disable_resource_comments_count') && post_type_supports(get_post_type(), 'comments')) : ?>
    <?php $comment_count = (int) get_comments_number(); ?>
    <li class="c-stats__item c-stats__item--comments" title="<?php esc_attr_e('Comments', 'curato'); ?>">
        <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'message']); ?>
        <?php echo esc_html(Curato\Helpers::format_number($comment_count)); ?>
    </li>
<?php endif; ?>
