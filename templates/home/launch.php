<?php
/**
 * Homepage Layout 1: Launch Board (Product Hunt-style feed + sticky sidebar)
 */
$headline       = Curato\Helpers::get_theme_option('intro_text') ?: get_bloginfo('description') ?: sprintf(__('Discover the best launches on %s', 'curato'), get_bloginfo('name'));
$collection_tax = Curato\Helpers::get_collection_taxonomy();
$resource_cpt   = Curato\Helpers::get_resource_post_type();
$categories     = get_terms([
    'taxonomy'   => $collection_tax,
    'hide_empty' => true,
    'orderby'    => 'count',
    'order'      => 'DESC',
    'number'     => 8,
]);
$categories = is_wp_error($categories) ? [] : $categories;
$counts     = wp_count_posts($resource_cpt);
$total_live = isset($counts->publish) ? (int) $counts->publish : 0;
$submit_url = Curato\Helpers::get_submit_page_url();
?>

<section class="c-lh-hero">
    <div class="l-container">
        <div class="c-lh-hero__row">
            <div class="c-lh-hero__copy">
                <span class="c-home-eyebrow">
                    <span class="c-home-dot" aria-hidden="true"></span>
                    <?php esc_html_e('Daily Launch Board', 'curato'); ?>
                </span>
                <h1 class="c-lh-hero__title"><?php echo esc_html($headline); ?></h1>
                <p class="c-lh-hero__sub">
                    <?php printf(esc_html__('Upvote standout software, discover fresh tools daily, and join makers across %s curated products.', 'curato'), esc_html(number_format_i18n($total_live))); ?>
                </p>
            </div>

            <div class="c-lh-hero__actions">
                <?php if (!Curato\Helpers::get_theme_option('disable_search')) : ?>
                    <form action="<?php echo esc_url(home_url('/', 'relative')); ?>" method="get" class="c-home-search" role="search">
                        <span class="c-home-search__icon" aria-hidden="true">
                            <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'search']); ?>
                        </span>
                        <input type="text" name="s" class="c-home-search__input" placeholder="<?php esc_attr_e('Search tools…', 'curato'); ?>" value="<?php echo esc_attr(get_search_query()); ?>" />
                    </form>
                <?php endif; ?>

                <?php if (!Curato\Helpers::get_theme_option('disable_submissions')) : ?>
                    <a href="<?php echo esc_url($submit_url); ?>" class="c-home-btn c-home-btn--primary">
                        <?php esc_html_e('+ Submit Product', 'curato'); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="c-home-section c-home-section--tight">
    <div class="l-container">
        <div class="c-lh-board">
            <div class="c-lh-main">
                <?php if (!Curato\Helpers::get_theme_option('disable_homepage_leaderboard')) : ?>
                    <?php Curato\Helpers::get_template_part('sections/leaderboard', ['embedded' => true, 'title' => __('Top Launches', 'curato')]); ?>
                <?php else : ?>
                    <?php Curato\Helpers::get_template_part('sections/tabs'); ?>
                <?php endif; ?>
            </div>

            <aside class="c-lh-aside">
                <?php if (!empty($categories) && !Curato\Helpers::get_theme_option('disable_homepage_collections')) : ?>
                    <div class="c-side-card">
                        <h3 class="c-side-card__title"><?php esc_html_e('Browse Categories', 'curato'); ?></h3>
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
                    <div class="c-side-card__stat-row">
                        <span class="c-side-card__stat"><?php echo esc_html(number_format_i18n($total_live)); ?></span>
                        <span class="c-side-card__stat-label"><?php esc_html_e('curated products listed', 'curato'); ?></span>
                    </div>
                    <h3 class="c-side-card__heading"><?php esc_html_e('Built something worth sharing?', 'curato'); ?></h3>
                    <p class="c-side-card__text">
                        <?php esc_html_e('Submit your product to reach early adopters, collect upvotes, and get honest feedback from builders.', 'curato'); ?>
                    </p>
                    <?php if (!Curato\Helpers::get_theme_option('disable_submissions')) : ?>
                        <a href="<?php echo esc_url($submit_url); ?>" class="c-home-btn c-home-btn--white">
                            <?php esc_html_e('Launch Your Product →', 'curato'); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php if (!Curato\Helpers::get_theme_option('disable_homepage_posts')) : ?>
    <?php Curato\Helpers::get_template_part('home/partials/latest-posts'); ?>
<?php endif; ?>
