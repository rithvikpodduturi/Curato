<?php
/**
 * Homepage Layout 3: Editorial Showcase (Hero Spotlight + 2+3 Ranked Bento Picks + Categories + Guides)
 */
$collection_tax = Curato\Helpers::get_collection_taxonomy();
$resource_cpt   = Curato\Helpers::get_resource_post_type();
$archive_url    = get_post_type_archive_link($resource_cpt) ?: home_url('/');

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

$categories = get_terms([
    'taxonomy'   => $collection_tax,
    'hide_empty' => true,
    'orderby'    => 'count',
    'order'      => 'DESC',
    'number'     => 6,
]);
$categories = is_wp_error($categories) ? [] : $categories;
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
        $vote_label    = $upvotes->get_formatted_count();
        $rating        = Curato\Helpers::is_addon_enabled('ratings') ? Curato\Addons\Ratings\Helpers::get_post_rating($sid) : null;
        ?>
        <section class="c-ed-hero">
            <div class="l-container">
                <article class="c-spotlight">
                    <div class="c-spotlight__content">
                        <span class="c-home-eyebrow"><?php esc_html_e('Editor’s Spotlight', 'curato'); ?></span>

                        <div class="c-spotlight__headline">
                            <h1 class="c-spotlight__title">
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
                            <div class="c-spotlight__maker">
                                <span><?php esc_html_e('Built by', 'curato'); ?></span>
                                <strong><?php echo esc_html($maker['name']); ?></strong>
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

                            <a href="<?php the_permalink(); ?>" class="c-home-btn c-home-btn--primary">
                                <?php esc_html_e('Read Review', 'curato'); ?>
                            </a>

                            <?php if (!empty($website)) : ?>
                                <a href="<?php echo esc_url(Curato\Helpers::render_external_link($website)); ?>" class="c-home-btn c-home-btn--outline" target="_blank" <?php echo Curato\Helpers::get_theme_option('disable_nofollow') ? '' : 'rel="nofollow"'; ?>>
                                    <?php esc_html_e('Visit Website ↗', 'curato'); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (has_post_thumbnail()) : ?>
                        <a href="<?php the_permalink(); ?>" class="c-spotlight__media">
                            <?php the_post_thumbnail('1280x720'); ?>
                            <span class="c-spotlight__float">
                                <span>▲ <?php echo esc_html($vote_label); ?> <?php esc_html_e('upvotes', 'curato'); ?></span>
                                <?php if (!empty($rating)) : ?>
                                    <span>· ★ <?php echo esc_html($rating); ?></span>
                                <?php endif; ?>
                            </span>
                        </a>
                    <?php endif; ?>
                </article>
            </div>
        </section>
    <?php endwhile; wp_reset_postdata(); ?>
<?php endif; ?>

<?php if ($picks_query->have_posts() && !Curato\Helpers::get_theme_option('disable_homepage_listings')) : ?>
    <section class="c-home-section">
        <div class="l-container">
            <div class="c-home-section__head">
                <div>
                    <h2 class="c-home-section__title"><?php esc_html_e('Top Curated Picks', 'curato'); ?></h2>
                    <p class="c-home-section__desc"><?php esc_html_e('Our editors’ highest-rated tools and community favorites.', 'curato'); ?></p>
                </div>
                <a href="<?php echo esc_url($archive_url); ?>" class="c-home-btn c-home-btn--outline">
                    <?php esc_html_e('Browse Full Index →', 'curato'); ?>
                </a>
            </div>

            <div class="c-ed-bento">
                <?php $rank = 1; ?>
                <?php while ($picks_query->have_posts()) : $picks_query->the_post(); ?>
                    <?php
                    $pid           = get_the_ID();
                    $tagline       = Curato\Extensions\Launches::get_tagline($pid, 130);
                    $pricing       = Curato\Helpers::get_theme_option('disable_resource_pricing') ? '' : Curato\Extensions\Launches::get_pricing($pid);
                    $pricing_label = $pricing ? Curato\Extensions\Launches::get_pricing_label($pricing) : '';
                    $terms         = get_the_terms($pid, $collection_tax);
                    $cat_name      = (!empty($terms) && !is_wp_error($terms)) ? $terms[0]->name : '';
                    $vote_label    = (new Curato\Extensions\Upvotes($pid))->get_formatted_count();
                    ?>
                    <a href="<?php the_permalink(); ?>" class="c-ed-card<?php echo $rank <= 2 ? ' c-ed-card--feature' : ''; ?>">
                        <div class="c-ed-card__media">
                            <?php if (has_post_thumbnail()) : ?>
                                <?php the_post_thumbnail('640x480'); ?>
                            <?php endif; ?>
                            <span class="c-ed-card__rank"><?php echo esc_html(str_pad((string) $rank, 2, '0', STR_PAD_LEFT)); ?></span>
                        </div>
                        <div class="c-ed-card__body">
                            <div class="c-ed-card__head">
                                <h3 class="c-ed-card__title"><?php the_title(); ?></h3>
                                <?php if ($pricing_label !== '') : ?>
                                    <span class="c-badge c-badge--pricing c-badge--<?php echo esc_attr($pricing); ?>">
                                        <?php echo esc_html($pricing_label); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <?php if ($tagline !== '') : ?>
                                <p class="c-ed-card__tagline"><?php echo esc_html($tagline); ?></p>
                            <?php endif; ?>
                            <div class="c-ed-card__foot">
                                <span><?php echo esc_html($cat_name ?: __('Featured', 'curato')); ?></span>
                                <span>▲ <?php echo esc_html($vote_label); ?></span>
                            </div>
                        </div>
                    </a>
                    <?php $rank++; ?>
                <?php endwhile; wp_reset_postdata(); ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if (!empty($categories) && !Curato\Helpers::get_theme_option('disable_homepage_collections')) : ?>
    <section class="c-home-section c-home-section--tight">
        <div class="l-container">
            <div class="c-home-section__head">
                <div>
                    <h2 class="c-home-section__title"><?php esc_html_e('Explore Collections', 'curato'); ?></h2>
                    <p class="c-home-section__desc"><?php esc_html_e('Curated shelves grouped by problem and discipline.', 'curato'); ?></p>
                </div>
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
                    <h2 class="c-cta-banner__title"><?php esc_html_e('Think your product belongs here?', 'curato'); ?></h2>
                    <p class="c-cta-banner__desc"><?php esc_html_e('Submit your launch for editorial review and reach builders discovering great software every day.', 'curato'); ?></p>
                </div>
                <a href="<?php echo esc_url(Curato\Helpers::get_submit_page_url()); ?>" class="c-home-btn c-home-btn--white">
                    <?php esc_html_e('Submit Your Product →', 'curato'); ?>
                </a>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if (!Curato\Helpers::get_theme_option('disable_homepage_posts')) : ?>
    <?php Curato\Helpers::get_template_part('home/partials/latest-posts'); ?>
<?php endif; ?>
