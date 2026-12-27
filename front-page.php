<?php

/**
 * Curato: Front page
 *
 * @package WordPress
 * @subpackage Curato
 */

get_header(); ?>
    <?php Curato\Helpers::get_template_part('partials/intro-text'); ?>

    <?php if (!Curato\Helpers::get_theme_option('disable_homepage_leaderboard')) : ?>
       	<?php Curato\Helpers::get_template_part('sections/leaderboard'); ?>
    <?php endif; ?>

    <?php if (!Curato\Helpers::get_theme_option('disable_homepage_listings')) : ?>
       	<?php do_action('curato_before_resources_tabs'); ?>

       	<?php Curato\Helpers::get_template_part('sections/tabs'); ?>

       	<?php do_action('curato_after_resources_tabs'); ?>

       	<?php Curato\Helpers::get_template_part('partials/toolbox'); ?>
    <?php endif; ?>

    <?php if (!Curato\Helpers::get_theme_option('disable_homepage_collections')) : ?>
       	<?php Curato\Helpers::get_template_part('sections/collections'); ?>
    <?php endif; ?>

    <?php if (!Curato\Helpers::get_theme_option('disable_homepage_posts')) : ?>
       	<?php Curato\Helpers::get_template_part(['sections/loop', 'post']); ?>
    <?php endif; ?>

<?php get_footer(); ?>
