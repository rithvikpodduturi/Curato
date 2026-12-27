<?php
/**
 * Homepage Layout 2: Directory Hub (Search-first SaaS & tools directory)
 */
$headline       = Curato\Helpers::get_theme_option('intro_text') ?: sprintf(__('Find the right tool for your next big idea', 'curato'));
$subtitle       = get_bloginfo('description') ?: __('Explore hand-picked software, compare pricing models, and bookmark your favorites in one fast directory.', 'curato');
$collection_tax = Curato\Helpers::get_collection_taxonomy();
$resource_cpt   = Curato\Helpers::get_resource_post_type();
$counts         = wp_count_posts($resource_cpt);
$total_live     = isset($counts->publish) ? (int) $counts->publish : 0;
$submit_url     = Curato\Helpers::get_submit_page_url();
$archive_url    = get_post_type_archive_link($resource_cpt) ?: home_url('/');

$categories = get_terms([
    'taxonomy'   => $collection_tax,
    'hide_empty' => true,
    'orderby'    => 'count',
    'order'      => 'DESC',
    'number'     => 6,
]);
$categories = is_wp_error($categories) ? [] : $categories;

$featured_query = Curato\Query::get_resources([
    'posts_per_page' => 6,
    'meta_query'     => [
        [
            'key'     => '_' . THEME_SLUG . '_resource_is_featured',
            'value'   => ['1', 'on'],
            'compare' => 'IN',
        ],
    ],
    'orderby' => 'date',
    'order'   => 'DESC',
]);

$latest_query = Curato\Query::get_resources([
    'posts_per_page' => 6,
    'orderby'        => 'date',
    'order'          => 'DESC',
]);

$popular_query = Curato\Extensions\Launches::get_leaderboard('all', 6);
$grid_tabs = [];
if ($featured_query->have_posts()) {
    $grid_tabs['featured'] = ['label' => __('Featured', 'curato'), 'query' => $featured_query];
}
if ($popular_query->have_posts()) {
    $grid_tabs['popular'] = ['label' => __('Most Upvoted', 'curato'), 'query' => $popular_query];
}
if ($latest_query->have_posts()) {
    $grid_tabs['latest'] = ['label' => __('Latest', 'curato'), 'query' => $latest_query];
}
$first_tab = array_key_first($grid_tabs);
?>

<section class="c-dh-hero">
    <div class="l-container">
        <div class="c-dh-hero__center">
            <span class="c-home-eyebrow">
                <?php printf(esc_html__('%s Curated Tools & Growing', 'curato'), esc_html(number_format_i18n($total_live))); ?>
            </span>

            <h1 class="c-dh-hero__title"><?php echo esc_html($headline); ?></h1>
            <p class="c-dh-hero__subtitle"><?php echo esc_html($subtitle); ?></p>

            <?php if (!Curato\Helpers::get_theme_option('disable_search')) : ?>
                <form action="<?php echo esc_url(home_url('/', 'relative')); ?>" method="get" class="c-home-search c-home-search--lg" role="search">
                    <span class="c-home-search__icon" aria-hidden="true">
                        <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'search']); ?>
                    </span>
                    <input type="text" name="s" class="c-home-search__input" placeholder="<?php esc_attr_e('Search software, categories, or workflows…', 'curato'); ?>" value="<?php echo esc_attr(get_search_query()); ?>" />
                    <button type="submit" class="c-home-search__btn"><?php esc_html_e('Search', 'curato'); ?></button>
                </form>
            <?php endif; ?>

            <?php if (!empty($categories)) : ?>
                <div class="c-dh-hero__pills">
                    <?php foreach ($categories as $cat) : ?>
                        <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="c-dh-pill">
                            <span><?php echo esc_html($cat->name); ?></span>
                            <span class="c-dh-pill__count"><?php echo (int) $cat->count; ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if (!empty($grid_tabs) && !Curato\Helpers::get_theme_option('disable_homepage_listings')) : ?>
    <section class="c-home-section">
        <div class="l-container" data-tabs role="tablist">
            <div class="c-home-section__head">
                <div>
                    <h2 class="c-home-section__title"><?php esc_html_e('Explore Tools', 'curato'); ?></h2>
                    <p class="c-home-section__desc"><?php esc_html_e('Hand-picked software across every team workflow.', 'curato'); ?></p>
                </div>

                <?php if (count($grid_tabs) > 1) : ?>
                    <div class="c-dh-tabs c-tabs__title">
                        <?php foreach ($grid_tabs as $t_key => $t_data) : ?>
                            <a href="#dir-tab-<?php echo esc_attr($t_key); ?>" class="c-dh-tab<?php echo $t_key === $first_tab ? ' is-active' : ''; ?>" data-tabs-toggle role="tab">
                                <?php echo esc_html($t_data['label']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php foreach ($grid_tabs as $t_key => $t_data) : ?>
                <div class="c-tabs__item<?php echo $t_key === $first_tab ? ' is-active' : ''; ?>" data-tabs-panel role="tabpanel" id="dir-tab-<?php echo esc_attr($t_key); ?>">
                    <div class="c-dir-grid">
                        <?php while ($t_data['query']->have_posts()) : $t_data['query']->the_post(); ?>
                            <?php
                            $pid           = get_the_ID();
                            $tagline       = Curato\Extensions\Launches::get_tagline($pid, 110);
                            $pricing       = Curato\Helpers::get_theme_option('disable_resource_pricing') ? '' : Curato\Extensions\Launches::get_pricing($pid);
                            $pricing_label = $pricing ? Curato\Extensions\Launches::get_pricing_label($pricing) : '';
                            $terms         = get_the_terms($pid, $collection_tax);
                            $cat_name      = (!empty($terms) && !is_wp_error($terms)) ? $terms[0]->name : '';
                            $vote_count    = (new Curato\Extensions\Upvotes($pid))->get_formatted_count();
                            ?>
                            <a href="<?php the_permalink(); ?>" class="c-dir-card">
                                <div class="c-dir-card__media">
                                    <?php if (has_post_thumbnail()) : ?>
                                        <?php the_post_thumbnail('640x480'); ?>
                                    <?php endif; ?>
                                    <?php if ($pricing_label !== '') : ?>
                                        <span class="c-dir-card__badge c-badge c-badge--pricing c-badge--<?php echo esc_attr($pricing); ?>">
                                            <?php echo esc_html($pricing_label); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="c-dir-card__body">
                                    <h3 class="c-dir-card__title"><?php the_title(); ?></h3>
                                    <?php if ($tagline !== '') : ?>
                                        <p class="c-dir-card__copy"><?php echo esc_html($tagline); ?></p>
                                    <?php endif; ?>
                                    <div class="c-dir-card__foot">
                                        <?php if ($cat_name !== '') : ?>
                                            <span class="c-launch__chip"><?php echo esc_html($cat_name); ?></span>
                                        <?php else : ?>
                                            <span></span>
                                        <?php endif; ?>
                                        <span class="c-dir-card__votes">
                                            <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'caret-up']); ?>
                                            <?php echo esc_html($vote_count); ?>
                                        </span>
                                    </div>
                                </div>
                            </a>
                        <?php endwhile; wp_reset_postdata(); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if (!empty($categories) && !Curato\Helpers::get_theme_option('disable_homepage_collections')) : ?>
    <section class="c-home-section c-home-section--tight">
        <div class="l-container">
            <div class="c-home-section__head">
                <div>
                    <h2 class="c-home-section__title"><?php esc_html_e('Browse by Category', 'curato'); ?></h2>
                    <p class="c-home-section__desc"><?php esc_html_e('Jump straight into the tools built for your stack.', 'curato'); ?></p>
                </div>
                <a href="<?php echo esc_url($archive_url); ?>" class="c-home-btn c-home-btn--outline">
                    <?php esc_html_e('View All Tools →', 'curato'); ?>
                </a>
            </div>

            <div class="c-cat-grid">
                <?php foreach ($categories as $cat) : ?>
                    <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="c-cat-card">
                        <div class="c-cat-card__top">
                            <h3 class="c-cat-card__name"><?php echo esc_html($cat->name); ?></h3>
                            <span class="c-cat-card__count"><?php printf(esc_html__('%d tools', 'curato'), (int) $cat->count); ?></span>
                        </div>
                        <?php if (!empty($cat->description)) : ?>
                            <p class="c-cat-card__desc"><?php echo esc_html($cat->description); ?></p>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if (!Curato\Helpers::get_theme_option('disable_submissions')) : ?>
    <section class="c-home-section c-home-section--tight">
        <div class="l-container">
            <div class="c-cta-banner">
                <div>
                    <h2 class="c-cta-banner__title"><?php esc_html_e('Have a great product to share?', 'curato'); ?></h2>
                    <p class="c-cta-banner__desc"><?php esc_html_e('Get listed in front of founders, designers, and developers actively looking for their next tool.', 'curato'); ?></p>
                </div>
                <a href="<?php echo esc_url($submit_url); ?>" class="c-home-btn c-home-btn--white">
                    <?php esc_html_e('Submit Your Product →', 'curato'); ?>
                </a>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if (!Curato\Helpers::get_theme_option('disable_homepage_posts')) : ?>
    <?php Curato\Helpers::get_template_part('home/partials/latest-posts'); ?>
<?php endif; ?>
