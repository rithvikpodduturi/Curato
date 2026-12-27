<?php

/**
 * Curato: Footer
 *
 * Remember to always include the wp_footer() call before the </body> tag
 *
 * @package WordPress
 * @subpackage Curato
 */
?>

<?php Curato\Helpers::get_template_part('partials/promo'); ?>

<?php if (!is_front_page() || Curato\Helpers::get_theme_option('disable_homepage_listings')) : ?>
    <?php Curato\Helpers::get_template_part('partials/toolbox'); ?>
<?php endif; ?>

<?php Curato\Helpers::get_template_part('partials/newsletter'); ?>
<?php Curato\Helpers::get_template_part('partials/page-bottom'); ?>
<?php Curato\Helpers::get_template_part('partials/page-foot'); ?>

<?php wp_footer(); ?>

<!-- Curato Theme: Version <?php echo wp_get_theme()->get('Version'); ?> -->
</body>

</html>
