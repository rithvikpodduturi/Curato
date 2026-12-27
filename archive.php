<?php

/**
 * Curato: Generic archive template
 *
 * Routes the configured directory post type archive (e.g., /tools/)
 * to the resource loop template and all other archives to the post loop.
 *
 * @package WordPress
 * @subpackage Curato
 */

get_header(); ?>

    <?php if (is_post_type_archive(Curato\Helpers::get_resource_post_type())) : ?>
        <?php Curato\Helpers::get_template_part(['sections/loop', 'resource']); ?>
    <?php else : ?>
        <?php Curato\Helpers::get_template_part(['sections/loop', 'post']); ?>
    <?php endif; ?>

<?php get_footer(); ?>
