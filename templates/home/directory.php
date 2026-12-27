<?php
/**
 * Homepage Layout 2: Directory Hub (Search-first SaaS & tools directory)
 */
$headline       = Curato\Helpers::get_theme_option('intro_text') ?: sprintf(esc_html__('Discover the best tools on %s', 'curato'), get_bloginfo('name'));
$subtitle       = get_bloginfo('description');
$collection_tax = Curato\Helpers::get_collection_taxonomy();
$quick_cats     = get_terms([
    'taxonomy'   => $collection_tax,
    'hide_empty' => true,
    'orderby'    => 'count',
    'order'      => 'DESC',
    'number'     => 8,
]);
$quick_cats = is_wp_error($quick_cats) ? [] : $quick_cats;
?>

<section class="c-home-hero c-home-hero--centered l-section l-section--theme-light">
    <div class="l-container">
        <div class="c-home-hero__center">
            <h1 class="c-home-hero__title c-home-hero__title--xl c-heading c-heading--h1">
                <?php echo esc_html($headline); ?>
            </h1>

            <?php if (!empty($subtitle)) : ?>
                <p class="c-home-hero__subtitle"><?php echo esc_html($subtitle); ?></p>
            <?php endif; ?>

            <?php if (!Curato\Helpers::get_theme_option('disable_search')) : ?>
                <div class="c-home-hero__search-wide">
                    <?php Curato\Helpers::get_template_part('partials/search-form', ['narrow' => true]); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($quick_cats)) : ?>
                <div class="c-home-hero__pills">
                    <?php foreach ($quick_cats as $cat) : ?>
                        <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="c-home-pill">
                            <?php echo esc_html($cat->name); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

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
