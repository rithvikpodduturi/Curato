<?php
/**
 * Homepage Layout 3: Editorial Showcase (Featured #1 Spotlight + Top 5 Picks + Categories + Blog)
 */
// Pick the first featured item if available; otherwise fall back to the top upvoted listing
$spotlight_query = Curato\Query::get_resources([
    'posts_per_page' => 1,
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

if (!$spotlight_query->have_posts()) {
    $spotlight_query = Curato\Extensions\Launches::get_leaderboard('all', 1);
}

$spotlight_id = $spotlight_query->have_posts() ? $spotlight_query->posts[0]->ID : 0;

$picks_query = Curato\Query::get_resources([
    'posts_per_page' => 5,
    'post__not_in'   => $spotlight_id ? [$spotlight_id] : [],
    'meta_query'     => [
        'relation' => 'OR',
        'has_upvotes' => [
            'key'     => Curato\Extensions\Upvotes::$db_key_count,
            'compare' => 'EXISTS',
            'type'    => 'NUMERIC',
        ],
        'no_upvotes' => [
            'key'     => Curato\Extensions\Upvotes::$db_key_count,
            'compare' => 'NOT EXISTS',
        ],
    ],
    'orderby' => [
        'has_upvotes' => 'DESC',
        'date'        => 'DESC',
    ],
]);
?>

<?php if ($spotlight_query->have_posts()) : ?>
    <?php while ($spotlight_query->have_posts()) : $spotlight_query->the_post(); ?>
        <?php
        $sid           = get_the_ID();
        $tagline       = Curato\Extensions\Launches::get_tagline($sid, 180);
        $pricing       = Curato\Helpers::get_theme_option('disable_resource_pricing') ? '' : Curato\Extensions\Launches::get_pricing($sid);
        $pricing_label = $pricing ? Curato\Extensions\Launches::get_pricing_label($pricing) : '';
        $website       = Curato\Helpers::get_resource_website($sid);
        $maker         = Curato\Extensions\Launches::get_maker($sid);
        $upvotes       = new Curato\Extensions\Upvotes($sid);
        ?>
        <section class="c-spotlight-wrap l-section l-section--theme-light">
            <div class="l-container">
                <article class="c-spotlight">
                    <div class="c-spotlight__content">
                        <span class="c-home-hero__eyebrow"><?php esc_html_e('Editor’s Spotlight', 'curato'); ?></span>
                        <div class="c-spotlight__headline">
                            <h1 class="c-spotlight__title c-heading c-heading--h1">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h1>
                            <?php if ($pricing_label !== '') : ?>
                                <span class="c-badge c-badge--pricing c-badge--<?php echo esc_attr($pricing); ?>">
                                    <?php echo esc_html($pricing_label); ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <?php if ($tagline !== '') : ?>
                            <p class="c-spotlight__tagline"><?php echo esc_html($tagline); ?></p>
                        <?php endif; ?>

                        <?php if ($maker) : ?>
                            <div class="c-resource__maker">
                                <span class="c-resource__maker-label"><?php esc_html_e('Built by', 'curato'); ?></span>
                                <span class="c-resource__maker-name"><?php echo esc_html($maker['name']); ?></span>
                                <?php if (!empty($maker['verified'])) : ?>
                                    <span class="c-badge c-badge--maker">
                                        <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'badge-check']); ?>
                                        <?php esc_html_e('Maker', 'curato'); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="c-spotlight__actions">
                            <?php if (Curato\Helpers::is_feature_enabled('upvotes', 'resource')) : ?>
                                <?php echo $upvotes->get_launch_button('toggle_upvote', 'c-upvote c-upvote--horizontal'); ?>
                            <?php endif; ?>

                            <a href="<?php the_permalink(); ?>" class="c-button c-button--primary">
                                <?php esc_html_e('Read Review', 'curato'); ?>
                            </a>

                            <?php if (!empty($website)) : ?>
                                <a href="<?php echo esc_url(Curato\Helpers::render_external_link($website)); ?>" class="c-button c-button--primary-outline" target="_blank" <?php echo Curato\Helpers::get_theme_option('disable_nofollow') ? '' : 'rel="nofollow"'; ?>>
                                    <?php esc_html_e('Visit Website', 'curato'); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (has_post_thumbnail()) : ?>
                        <a href="<?php the_permalink(); ?>" class="c-spotlight__media">
                            <?php the_post_thumbnail('1280x720'); ?>
                        </a>
                    <?php endif; ?>
                </article>
            </div>
        </section>
    <?php endwhile; wp_reset_postdata(); ?>
<?php endif; ?>

<?php if ($picks_query->have_posts() && !Curato\Helpers::get_theme_option('disable_homepage_listings')) : ?>
    <section class="l-section">
        <div class="l-container">
            <div class="l-component l-header">
                <h2 class="c-heading c-heading--h4"><?php esc_html_e('Top Curated Picks', 'curato'); ?></h2>
                <a href="<?php echo esc_url(get_post_type_archive_link(Curato\Helpers::get_resource_post_type()) ?: home_url('/')); ?>" class="c-button c-button--primary-outline">
                    <?php esc_html_e('View All', 'curato'); ?>
                </a>
            </div>

            <div class="c-launch__list">
                <?php $rank = 1; ?>
                <?php while ($picks_query->have_posts()) : $picks_query->the_post(); ?>
                    <?php Curato\Helpers::get_template_part('sections/tile-launch', ['rank' => $rank]); ?>
                    <?php $rank++; ?>
                <?php endwhile; wp_reset_postdata(); ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if (!Curato\Helpers::get_theme_option('disable_homepage_collections')) : ?>
    <?php Curato\Helpers::get_template_part('sections/collections'); ?>
<?php endif; ?>

<?php if (!Curato\Helpers::get_theme_option('disable_homepage_posts')) : ?>
    <?php Curato\Helpers::get_template_part(['sections/loop', 'post']); ?>
<?php endif; ?>
