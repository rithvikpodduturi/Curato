<?php
/**
 * Homepage Layout 1: Launch Board (Product Hunt-style feed + sticky sidebar)
 */
$headline       = Curato\Helpers::get_theme_option('intro_text') ?: get_bloginfo('description') ?: get_bloginfo('name');
$collection_tax = Curato\Helpers::get_collection_taxonomy();
$resource_cpt   = Curato\Helpers::get_resource_post_type();
$categories     = get_terms([
    'taxonomy'   => $collection_tax,
    'hide_empty' => true,
    'orderby'    => 'count',
    'order'      => 'DESC',
    'number'     => 10,
]);
$categories = is_wp_error($categories) ? [] : $categories;
$counts     = wp_count_posts($resource_cpt);
$total_live = isset($counts->publish) ? (int) $counts->publish : 0;
$submit_url = Curato\Helpers::get_submit_page_url();
?>

<section class="c-home-hero c-home-hero--compact l-section l-section--theme-light">
    <div class="l-container">
        <div class="c-home-hero__row">
            <div class="c-home-hero__copy">
                <span class="c-home-hero__eyebrow"><?php esc_html_e('Daily Launch Board', 'curato'); ?></span>
                <h1 class="c-home-hero__title c-heading c-heading--h2"><?php echo esc_html($headline); ?></h1>
            </div>

            <div class="c-home-hero__actions">
                <?php if (!Curato\Helpers::get_theme_option('disable_search')) : ?>
                    <div class="c-home-hero__search">
                        <?php Curato\Helpers::get_template_part('partials/search-form'); ?>
                    </div>
                <?php endif; ?>

                <?php if (!Curato\Helpers::get_theme_option('disable_submissions')) : ?>
                    <a href="<?php echo esc_url($submit_url); ?>" class="c-button c-button--primary">
                        <?php esc_html_e('Submit a Product', 'curato'); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="l-section">
    <div class="l-container">
        <div class="c-home-board">
            <div class="c-home-board__main">
                <?php if (!Curato\Helpers::get_theme_option('disable_homepage_leaderboard')) : ?>
                    <?php Curato\Helpers::get_template_part('sections/leaderboard', ['embedded' => true]); ?>
                <?php else : ?>
                    <?php Curato\Helpers::get_template_part('sections/tabs'); ?>
                <?php endif; ?>
            </div>

            <aside class="c-home-board__aside">
                <?php if (!empty($categories) && !Curato\Helpers::get_theme_option('disable_homepage_collections')) : ?>
                    <div class="c-side-card">
                        <h3 class="c-side-card__title"><?php esc_html_e('Top Categories', 'curato'); ?></h3>
                        <ul class="c-side-cats">
                            <?php foreach ($categories as $cat) : ?>
                                <li>
                                    <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="c-side-cats__link">
                                        <span><?php echo esc_html($cat->name); ?></span>
                                        <span class="c-side-cats__count"><?php echo (int) $cat->count; ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="c-side-card c-side-card--cta">
                    <span class="c-side-card__stat"><?php echo esc_html(number_format_i18n($total_live)); ?></span>
                    <p class="c-side-card__text">
                        <?php esc_html_e('curated tools listed and growing. Built something worth sharing?', 'curato'); ?>
                    </p>
                    <?php if (!Curato\Helpers::get_theme_option('disable_submissions')) : ?>
                        <a href="<?php echo esc_url($submit_url); ?>" class="c-button c-button--primary c-side-card__btn">
                            <?php esc_html_e('Launch Your Product', 'curato'); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php if (!Curato\Helpers::get_theme_option('disable_homepage_posts')) : ?>
    <?php Curato\Helpers::get_template_part(['sections/loop', 'post']); ?>
<?php endif; ?>
