<?php

/**
 * Curato: Archive
 *
 * @package WordPress
 * @subpackage Curato
 */

get_header(); ?>

    <?php Curato\Helpers::get_template_part('sections/author'); ?>
    <?php Curato\Helpers::get_template_part(['sections/loop', 'resource']); ?>

<?php get_footer(); ?>
