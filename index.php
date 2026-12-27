<?php

/**
 * Curato: Index
 *
 * @package WordPress
 * @subpackage Curato
 */

get_header(); ?>

    <?php Curato\Helpers::get_template_part(['sections/loop', 'post']); ?>

<?php get_footer(); ?>
