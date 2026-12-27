<?php

/**
 * Template Name: Submit a Product
 * Curato: Dedicated product submission page
 *
 * @package WordPress
 * @subpackage Curato
 */

get_header(); ?>

<div class="l-section l-section--theme-light">
    <div class="l-container">
        <?php Curato\Helpers::get_template_part('sections/submit', [
            'title'       => Curato\Helpers::get_theme_option('submit_heading') ?: get_the_title(),
            'standalone'  => true,
        ]); ?>
    </div>
</div>

<?php get_footer(); ?>
