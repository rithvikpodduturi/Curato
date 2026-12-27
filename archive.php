<?php

/**
 * Curato: Generic archive template
 *
 * Routes the configured directory post type archive (e.g., /tools/)
 * to the resource loop template and all other archives to the post loop.
 *
 * @package WordPress
 * @subpackage Chipmunk
 */

get_header(); ?>

    <?php if (is_post_type_archive(Chipmunk\Helpers::get_resource_post_type())) : ?>
        <?php Chipmunk\Helpers::get_template_part(['sections/loop', 'resource']); ?>
    <?php else : ?>
        <?php Chipmunk\Helpers::get_template_part(['sections/loop', 'post']); ?>
    <?php endif; ?>

<?php get_footer(); ?>
