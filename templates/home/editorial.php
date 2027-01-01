<?php
/**
 * Homepage Layout 3: Editorial Showcase (Framed Spotlight + 2 Featured + 3 Compact Cards + Dotted Category Index)
 */
$collection_tax = Curato\Helpers::get_collection_taxonomy();
$resource_cpt   = Curato\Helpers::get_resource_post_type();
$archive_url    = get_post_type_archive_link($resource_cpt) ?: home_url('/');

$sponsored_ids = Curato\Extensions\Launches::get_sponsored_ids();

if (!empty($sponsored_ids)) {
    $spotlight_query = Curato\Query::get_resources([
        'posts_per_page' => 1,
        'post__in'       => $sponsored_ids,
        'orderby'        => 'post__in',
    ]);
} else {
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
}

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
    'number'     => 12,
]);
$categories = is_wp_error($categories) ? [] : $categories;
$verified_svg = '<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M12 2l2.4 2.1 3.1-.3.8 3 2.7 1.6-1.1 2.9 1.1 2.9-2.7 1.6-.8 3-3.1-.3L12 22l-2.4-2.1-3.1.3-.8-3L3 15.6l1.1-2.9L3 9.8l2.7-1.6.8-3 3.1.3L12 2zm-1.1 12.6l5-5-1.1-1.1-3.9 3.9-1.8-1.8-1.1 1.1 2.9 2.9z"/></svg>';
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
        <section class="c-ds-section c-ds-section--first">
            <div class="l-container">
                <article class="c-ed-frame">
                    <div class="c-ed-frame__body">
                        <div class="c-lr-kicker">
                            <span class="c-lr-dot" aria-hidden="true"></span>
                            <?php if (in_array($sid, $sponsored_ids, true)) : ?>
                                <span class="c-badge c-badge--sponsored"><?php esc_html_e('Sponsored', 'curato'); ?></span>
                            <?php else : ?>
                                <?php esc_html_e('Editor’s Spotlight', 'curato'); ?>
                            <?php endif; ?>
                            <?php if ($pricing_label !== '') : ?>
                                <span class="c-badge c-badge--pricing c-badge--<?php echo esc_attr($pricing); ?>">
                                    <?php echo esc_html($pricing_label); ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <h1 class="c-ed-frame__title">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h1>

                        <?php if ($tagline !== '') : ?>
                            <p class="c-ed-frame__tagline"><?php echo esc_html($tagline); ?></p>
                        <?php endif; ?>

                        <?php if ($maker) : ?>
                            <div class="c-resource__maker" style="font-size:1.3rem;">
                                <span class="c-resource__maker-label"><?php echo !empty($maker['is_author']) ? esc_html__('Posted by', 'curato') : esc_html__('Built by', 'curato'); ?></span>
                                <?php
                                $ed_avatar = !empty($maker['user_id'])
                                    ? get_avatar((int) $maker['user_id'], 44, '', $maker['name'], ['class' => 'c-resource__maker-avatar'])
                                    : '<span class="c-resource__maker-avatar c-resource__maker-avatar--initial">' . esc_html(mb_strtoupper(mb_substr($maker['name'], 0, 1))) . '</span>';
                                ?>
                                <?php if (!empty($maker['url'])) : ?>
                                    <a href="<?php echo esc_url($maker['url']); ?>" class="c-resource__maker-name">
                                        <?php echo $ed_avatar; ?>
                                        <span><?php echo esc_html($maker['name']); ?></span>
                                    </a>
                                <?php else : ?>
                                    <span class="c-resource__maker-name">
                                        <?php echo $ed_avatar; ?>
                                        <span><?php echo esc_html($maker['name']); ?></span>
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="c-ed-frame__actions">
                            <?php if (Curato\Helpers::is_feature_enabled('upvotes', 'resource')) : ?>
                                <?php echo $upvotes->get_launch_button('toggle_upvote', 'c-upvote c-upvote--horizontal'); ?>
                            <?php endif; ?>

                            <a href="<?php the_permalink(); ?>" class="c-ds-btn c-ds-btn--primary c-ds-btn--always">
                                <?php esc_html_e('Read Review', 'curato'); ?>
                            </a>

                            <?php if (!empty($website)) : ?>
                                <a href="<?php echo esc_url(Curato\Helpers::render_external_link($website)); ?>" class="c-ds-btn c-ds-btn--outline c-ds-btn--always" target="_blank" <?php echo Curato\Helpers::get_theme_option('disable_nofollow') ? '' : 'rel="nofollow"'; ?>>
                                    <?php esc_html_e('Visit Website ↗', 'curato'); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (has_post_thumbnail()) : ?>
                        <a href="<?php the_permalink(); ?>" class="c-ed-frame__media">
                            <?php the_post_thumbnail('1280x720'); ?>
                        </a>
                    <?php endif; ?>
                </article>
            </div>
        </section>
    <?php endwhile; wp_reset_postdata(); ?>
<?php endif; ?>

<?php if ($picks_query->have_posts() && !Curato\Helpers::get_theme_option('disable_homepage_listings')) : ?>
    <?php
    $picks = $picks_query->posts;
    $top_pair = array_slice($picks, 0, 2);
    $rest_row = array_slice($picks, 2, 3);
    ?>
    <section class="c-ds-section c-ds-section--tight">
        <div class="l-container">
            <div class="c-ds-head">
                <h2 class="c-ds-head__title"><?php esc_html_e('Top curated picks', 'curato'); ?></h2>
                <a href="<?php echo esc_url($archive_url); ?>" class="c-ds-head__link">
                    <?php esc_html_e('Browse all tools', 'curato'); ?> →
                </a>
            </div>

            <?php if (!empty($top_pair)) : ?>
                <div class="c-ed-pair">
                    <?php foreach ($top_pair as $post) : setup_postdata($post); ?>
                        <?php
                        $pid       = get_the_ID();
                        $tagline   = Curato\Extensions\Launches::get_tagline($pid, 100);
                        $terms     = get_the_terms($pid, $collection_tax);
                        $cat_names = (!empty($terms) && !is_wp_error($terms))
                            ? strtoupper(implode(' · ', array_map(function ($t) { return html_entity_decode($t->name, ENT_QUOTES, 'UTF-8'); }, array_slice($terms, 0, 2))))
                            : __('PICK', 'curato');
                        $maker     = Curato\Extensions\Launches::get_maker($pid);
                        $verified  = !empty($maker['verified']);
                        $upvotes   = new Curato\Extensions\Upvotes($pid);
                        ?>
                        <article class="c-ds-card c-ds-card--media">
                            <a href="<?php the_permalink(); ?>" class="c-ds-card__link">
                                <div class="c-ds-card__media">
                                    <?php if (has_post_thumbnail()) : ?>
                                        <?php the_post_thumbnail('medium_large'); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="c-ds-card__body">
                                    <div class="c-ds-card__row">
                                        <span class="c-ds-card__icon">
                                            <?php if (has_post_thumbnail()) : ?>
                                                <?php the_post_thumbnail('thumbnail'); ?>
                                            <?php endif; ?>
                                        </span>
                                        <h3 class="c-ds-card__title"><?php the_title(); ?></h3>
                                        <?php if ($verified) : ?>
                                            <span class="c-ds-card__verified"><?php echo $verified_svg; ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($tagline !== '') : ?>
                                        <p class="c-ds-card__tagline"><?php echo esc_html($tagline); ?></p>
                                    <?php endif; ?>
                                </div>
                            </a>
                            <div class="c-ds-card__foot">
                                <span class="c-ds-card__cats"><?php echo esc_html($cat_names); ?></span>
                                <?php if (Curato\Helpers::is_feature_enabled('upvotes', 'resource')) : ?>
                                    <?php echo $upvotes->get_launch_button('toggle_upvote', 'c-upvote c-upvote--compact'); ?>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; wp_reset_postdata(); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($rest_row)) : ?>
                <div class="c-ds-grid">
                    <?php foreach ($rest_row as $post) : setup_postdata($post); ?>
                        <?php
                        $pid       = get_the_ID();
                        $tagline   = Curato\Extensions\Launches::get_tagline($pid, 100);
                        $terms     = get_the_terms($pid, $collection_tax);
                        $cat_names = (!empty($terms) && !is_wp_error($terms))
                            ? strtoupper(implode(' · ', array_map(function ($t) { return html_entity_decode($t->name, ENT_QUOTES, 'UTF-8'); }, array_slice($terms, 0, 2))))
                            : __('PICK', 'curato');
                        $maker     = Curato\Extensions\Launches::get_maker($pid);
                        $verified  = !empty($maker['verified']);
                        $upvotes   = new Curato\Extensions\Upvotes($pid);
                        ?>
                        <article class="c-ds-card">
                            <a href="<?php the_permalink(); ?>" class="c-ds-card__link">
                                <div class="c-ds-card__body">
                                    <div class="c-ds-card__row">
                                        <span class="c-ds-card__icon c-ds-card__icon--lg">
                                            <?php if (has_post_thumbnail()) : ?>
                                                <?php the_post_thumbnail('thumbnail'); ?>
                                            <?php endif; ?>
                                        </span>
                                        <h3 class="c-ds-card__title"><?php the_title(); ?></h3>
                                        <?php if ($verified) : ?>
                                            <span class="c-ds-card__verified"><?php echo $verified_svg; ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($tagline !== '') : ?>
                                        <p class="c-ds-card__tagline"><?php echo esc_html($tagline); ?></p>
                                    <?php endif; ?>
                                </div>
                            </a>
                            <div class="c-ds-card__foot">
                                <span class="c-ds-card__cats"><?php echo esc_html($cat_names); ?></span>
                                <?php if (Curato\Helpers::is_feature_enabled('upvotes', 'resource')) : ?>
                                    <?php echo $upvotes->get_launch_button('toggle_upvote', 'c-upvote c-upvote--compact'); ?>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; wp_reset_postdata(); ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php if (!empty($categories) && !Curato\Helpers::get_theme_option('disable_homepage_collections')) : ?>
    <section class="c-ds-section c-ds-section--tight">
        <div class="l-container">
            <div class="c-ds-head">
                <h2 class="c-ds-head__title"><?php esc_html_e('Popular categories', 'curato'); ?></h2>
            </div>
            <div class="c-ed-index">
                <?php foreach ($categories as $cat) : ?>
                    <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="c-ed-index__row">
                        <span class="c-ed-index__name"><?php echo esc_html($cat->name); ?></span>
                        <span class="c-ed-index__dots" aria-hidden="true"></span>
                        <span class="c-ed-index__count"><?php echo (int) $cat->count; ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if (!Curato\Helpers::get_theme_option('disable_homepage_posts')) : ?>
    <?php Curato\Helpers::get_template_part('home/partials/latest-posts'); ?>
<?php endif; ?>
