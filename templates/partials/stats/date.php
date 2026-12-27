<?php if (Curato\Helpers::is_feature_enabled('date', get_post_type())) : ?>
    <li class="c-stats__item c-stats__item--date" title="<?php esc_attr_e('Published', 'curato'); ?>: <?php the_time('Y-m-d H:i'); ?>">
        <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'clock']); ?>

        <time datetime="<?php the_time('c'); ?>">
            <?php the_time(get_option('date_format')); ?>
        </time>
    </li>
<?php endif; ?>
