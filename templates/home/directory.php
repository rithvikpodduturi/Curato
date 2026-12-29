<?php
/**
 * Homepage Layout 2: Directory Hub (Dirstarter-inspired Featured Screenshots + Compact All Tools + Bento Makers CTA)
 */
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
    'number'     => 7,
]);
$categories = is_wp_error($categories) ? [] : $categories;
$cat_total  = wp_count_terms(['taxonomy' => $collection_tax, 'hide_empty' => true]);
$cat_total  = is_wp_error($cat_total) ? count($categories) : (int) $cat_total;

$sponsored_ids = Curato\Extensions\Launches::get_sponsored_ids();

$featured_query = Curato\Query::get_resources([
    'posts_per_page' => 3,
    'post__not_in'   => $sponsored_ids,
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

$featured_ids = $featured_query->have_posts() ? wp_list_pluck($featured_query->posts, 'ID') : [];
$exclude_ids  = array_values(array_unique(array_merge($sponsored_ids, $featured_ids)));

$all_query = Curato\Query::get_resources([
    'posts_per_page' => 5,
    'post__not_in'   => $exclude_ids,
    'orderby'        => 'date',
    'order'          => 'DESC',
]);

if (!$all_query->have_posts() && !empty($exclude_ids)) {
    $all_query = Curato\Query::get_resources([
        'posts_per_page' => 5,
        'post__not_in'   => $sponsored_ids,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ]);
}

$verified_svg = '<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M12 2l2.4 2.1 3.1-.3.8 3 2.7 1.6-1.1 2.9 1.1 2.9-2.7 1.6-.8 3-3.1-.3L12 22l-2.4-2.1-3.1.3-.8-3L3 15.6l1.1-2.9L3 9.8l2.7-1.6.8-3 3.1.3L12 2zm-1.1 12.6l5-5-1.1-1.1-3.9 3.9-1.8-1.8-1.1 1.1 2.9 2.9z"/></svg>';
$now_ts = current_time('timestamp');
?>

<?php if ((!empty($sponsored_ids) || $featured_query->have_posts()) && !Curato\Helpers::get_theme_option('disable_homepage_listings')) : ?>
    <section class="c-ds-section c-ds-section--first">
        <div class="l-container">
            <?php if (!empty($sponsored_ids)) : ?>
                <?php
                $sponsored_query = new WP_Query([
                    'post_type'      => $resource_cpt,
                    'post_status'    => 'publish',
                    'post__in'       => $sponsored_ids,
                    'orderby'        => 'post__in',
                    'posts_per_page' => count($sponsored_ids),
                    'no_found_rows'  => true,
                ]);
                ?>
                <?php if ($sponsored_query->have_posts()) : ?>
                    <div class="c-sponsored-banner">
                        <?php while ($sponsored_query->have_posts()) : $sponsored_query->the_post(); ?>
                            <?php Curato\Helpers::get_template_part('sections/tile-launch', ['is_sponsored' => true]); ?>
                        <?php endwhile; ?>
                        <?php wp_reset_postdata(); ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($featured_query->have_posts()) : ?>
                <div class="c-ds-grid">
                    <?php while ($featured_query->have_posts()) : $featured_query->the_post(); ?>
                        <?php
                        $pid       = get_the_ID();
                        $tagline   = Curato\Extensions\Launches::get_tagline($pid, 110);
                        $terms     = get_the_terms($pid, $collection_tax);
                        $cat_names = (!empty($terms) && !is_wp_error($terms))
                            ? strtoupper(implode(' · ', array_map(function ($t) { return html_entity_decode($t->name, ENT_QUOTES, 'UTF-8'); }, array_slice($terms, 0, 2))))
                            : __('FEATURED', 'curato');
                        $maker     = Curato\Extensions\Launches::get_maker($pid);
                        $verified  = !empty($maker['verified']);
                        $initial   = strtoupper(mb_substr(get_the_title(), 0, 1));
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
                                        <span class="c-ds-card__icon<?php echo has_post_thumbnail() ? '' : ' c-ds-card__icon--fallback'; ?>">
                                            <?php if (has_post_thumbnail()) : ?>
                                                <?php the_post_thumbnail('thumbnail'); ?>
                                            <?php else : ?>
                                                <?php echo esc_html($initial); ?>
                                            <?php endif; ?>
                                        </span>
                                        <h2 class="c-ds-card__title"><?php the_title(); ?></h2>
                                        <?php if ($verified) : ?>
                                            <span class="c-ds-card__verified" title="<?php esc_attr_e('Verified', 'curato'); ?>"><?php echo $verified_svg; ?></span>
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
                <?php endwhile; wp_reset_postdata(); ?>
            </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php
$latest_table_query = Curato\Query::get_resources([
    'posts_per_page' => 5,
    'post__not_in'   => $sponsored_ids,
    'orderby'        => 'date',
    'order'          => 'DESC',
]);

$all_cats = get_terms([
    'taxonomy'   => $collection_tax,
    'hide_empty' => true,
    'orderby'    => 'count',
    'order'      => 'DESC',
    'number'     => 16,
]);
$all_cats = is_wp_error($all_cats) ? [] : $all_cats;
$best_cats = array_slice($all_cats, 0, 6);

$explore_per_page = 9;
$explore_query    = Curato\Query::get_resources([
    'posts_per_page' => $explore_per_page,
    'paged'          => 1,
    'no_found_rows'  => false,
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
$explore_total = (int) $explore_query->found_posts;
$explore_pages = max(1, (int) $explore_query->max_num_pages);
?>

<?php if ($latest_table_query->have_posts() && !Curato\Helpers::get_theme_option('disable_homepage_listings')) : ?>
    <section class="c-ds-section c-ds-section--tight">
        <div class="l-container">
            <div class="c-ds-head">
                <h2 class="c-ds-head__title"><?php esc_html_e('Latest Tools', 'curato'); ?></h2>
                <a href="<?php echo esc_url($archive_url); ?>" class="c-ds-head__link">
                    <?php esc_html_e('Latest apps', 'curato'); ?> →
                </a>
            </div>

            <div class="c-compare-wrap">
                <table class="c-compare-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Tool', 'curato'); ?></th>
                            <th><?php esc_html_e('Overview', 'curato'); ?></th>
                            <th><?php esc_html_e('Pricing', 'curato'); ?></th>
                            <th class="is-right"><?php esc_html_e('Score', 'curato'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($latest_table_query->have_posts()) : $latest_table_query->the_post();
                            $tid           = get_the_ID();
                            $ttagline      = Curato\Extensions\Launches::get_tagline($tid, 95);
                            $tpricing      = Curato\Helpers::get_theme_option('disable_resource_pricing') ? '' : Curato\Extensions\Launches::get_pricing($tid);
                            $tpricing_lbl  = $tpricing ? Curato\Extensions\Launches::get_pricing_label($tpricing) : __('—', 'curato');
                            $tinitial      = strtoupper(mb_substr(get_the_title($tid), 0, 1));
                            $tupvotes      = (new Curato\Extensions\Upvotes($tid))->get_upvote_count();
                            $trating       = (Curato\Helpers::is_feature_enabled('ratings', 'resource') && Curato\Helpers::is_addon_enabled('ratings'))
                                ? Curato\Addons\Ratings\Helpers::get_post_rating($tid)
                                : null;
                            ?>
                            <tr>
                                <td class="c-compare-table__tool">
                                    <a href="<?php the_permalink(); ?>" class="c-compare-table__link">
                                        <span class="c-ds-card__icon<?php echo has_post_thumbnail() ? '' : ' c-ds-card__icon--fallback'; ?>">
                                            <?php if (has_post_thumbnail()) : ?>
                                                <?php the_post_thumbnail('thumbnail'); ?>
                                            <?php else : ?>
                                                <?php echo esc_html($tinitial); ?>
                                            <?php endif; ?>
                                        </span>
                                        <span class="c-compare-table__name"><?php the_title(); ?></span>
                                    </a>
                                </td>
                                <td class="c-compare-table__desc"><?php echo esc_html($ttagline); ?></td>
                                <td class="c-compare-table__pricing">
                                    <?php if ($tpricing !== '') : ?>
                                        <span class="c-badge c-badge--pricing c-badge--<?php echo esc_attr($tpricing); ?>"><?php echo esc_html($tpricing_lbl); ?></span>
                                    <?php else : ?>
                                        <span class="c-compare-table__muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="c-compare-table__score is-right">
                                    <?php if (!empty($trating['average'])) : ?>
                                        <span class="c-explore-rating"><span aria-hidden="true">★</span><strong><?php echo esc_html(number_format((float) $trating['average'], 1)); ?></strong></span>
                                    <?php else : ?>
                                        <span class="c-compare-table__votes">▲ <?php echo (int) $tupvotes; ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; wp_reset_postdata(); ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if (!empty($all_cats) && !Curato\Helpers::get_theme_option('disable_homepage_collections')) : ?>
    <section class="c-ds-section c-ds-section--tight">
        <div class="l-container">
            <div class="c-ds-head">
                <h2 class="c-ds-head__title"><?php esc_html_e('Browse by Category', 'curato'); ?></h2>
                <a href="<?php echo esc_url($archive_url); ?>" class="c-ds-head__link">
                    <?php esc_html_e('All categories', 'curato'); ?> →
                </a>
            </div>

            <div class="c-cat-grid">
                <?php foreach ($all_cats as $cat) : ?>
                    <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="c-cat-pill">
                        <span class="c-cat-pill__name"><?php echo esc_html($cat->name); ?></span>
                        <span class="c-cat-pill__count"><?php echo (int) $cat->count; ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if (!empty($best_cats) && !Curato\Helpers::get_theme_option('disable_homepage_listings')) : ?>
    <section class="c-ds-section c-ds-section--tight">
        <div class="l-container">
            <div class="c-ds-head">
                <h2 class="c-ds-head__title"><?php esc_html_e('Best by Category', 'curato'); ?></h2>
                <a href="<?php echo esc_url($archive_url); ?>" class="c-ds-head__link">
                    <?php esc_html_e('All rankings', 'curato'); ?> →
                </a>
            </div>

            <div class="c-best-grid">
                <?php foreach ($best_cats as $bcat) :
                    $cat_tools = Curato\Query::get_resources([
                        'posts_per_page' => 3,
                        'tax_query'      => [
                            [
                                'taxonomy' => $collection_tax,
                                'field'    => 'term_id',
                                'terms'    => $bcat->term_id,
                            ],
                        ],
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
                    if (!$cat_tools->have_posts()) {
                        continue;
                    }
                    ?>
                    <div class="c-best-card">
                        <div class="c-best-card__head">
                            <h3 class="c-best-card__title">
                                <?php printf(esc_html__('Best %s', 'curato'), esc_html($bcat->name)); ?>
                            </h3>
                            <a href="<?php echo esc_url(get_term_link($bcat)); ?>" class="c-best-card__all" aria-label="<?php echo esc_attr($bcat->name); ?>">→</a>
                        </div>
                        <ol class="c-best-card__list">
                            <?php $r = 1; while ($cat_tools->have_posts()) : $cat_tools->the_post();
                                $btid = get_the_ID();
                                $binit = strtoupper(mb_substr(get_the_title($btid), 0, 1));
                                ?>
                                <li>
                                    <a href="<?php the_permalink(); ?>" class="c-best-card__row">
                                        <span class="c-best-card__rank"><?php echo (int) $r; ?></span>
                                        <span class="c-best-card__icon<?php echo has_post_thumbnail() ? '' : ' c-ds-card__icon--fallback'; ?>">
                                            <?php if (has_post_thumbnail()) : ?>
                                                <?php the_post_thumbnail('thumbnail'); ?>
                                            <?php else : ?>
                                                <?php echo esc_html($binit); ?>
                                            <?php endif; ?>
                                        </span>
                                        <span class="c-best-card__name"><?php the_title(); ?></span>
                                        <span class="c-best-card__arrow" aria-hidden="true">→</span>
                                    </a>
                                </li>
                            <?php $r++; endwhile; wp_reset_postdata(); ?>
                        </ol>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if (!Curato\Helpers::get_theme_option('disable_homepage_posts')) : ?>
    <?php Curato\Helpers::get_template_part('home/partials/latest-posts'); ?>
<?php endif; ?>

<?php if ($explore_query->have_posts() && !Curato\Helpers::get_theme_option('disable_homepage_listings')) : ?>
    <section class="c-ds-section c-ds-section--tight" id="explore-directory" data-explore-root data-per-page="<?php echo (int) $explore_per_page; ?>">
        <div class="l-container">
            <div class="c-ds-head">
                <h2 class="c-ds-head__title"><?php esc_html_e('Explore the Directory', 'curato'); ?></h2>
                <a href="<?php echo esc_url($archive_url); ?>" class="c-ds-head__link">
                    <?php esc_html_e('All tools', 'curato'); ?> →
                </a>
            </div>

            <div class="c-explore-bar">
                <div class="c-explore-bar__search">
                    <svg class="c-explore-bar__icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input type="search" class="c-explore-bar__input" placeholder="<?php esc_attr_e('Search tools...', 'curato'); ?>" data-explore-search aria-label="<?php esc_attr_e('Search tools', 'curato'); ?>" />
                </div>

                <div class="c-explore-bar__controls">
                    <select class="c-explore-bar__select" data-explore-category aria-label="<?php esc_attr_e('Filter by category', 'curato'); ?>">
                        <option value="all"><?php esc_html_e('All categories', 'curato'); ?></option>
                        <?php foreach ($all_cats as $ecat) : ?>
                            <option value="<?php echo esc_attr($ecat->slug); ?>">
                                <?php echo esc_html($ecat->name); ?> (<?php echo (int) $ecat->count; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select class="c-explore-bar__select" data-explore-sort aria-label="<?php esc_attr_e('Sort tools', 'curato'); ?>">
                        <option value="upvoted"><?php esc_html_e('Most Upvoted', 'curato'); ?></option>
                        <?php if (Curato\Helpers::is_addon_enabled('ratings')) : ?>
                            <option value="rated"><?php esc_html_e('Top Rated', 'curato'); ?></option>
                        <?php endif; ?>
                        <option value="featured"><?php esc_html_e('Featured', 'curato'); ?></option>
                        <option value="newest"><?php esc_html_e('Newest', 'curato'); ?></option>
                    </select>

                    <span class="c-explore-bar__count" data-explore-summary>
                        <?php printf(esc_html__('%1$d–%2$d of %3$d tools', 'curato'), 1, min($explore_per_page, $explore_total), $explore_total); ?>
                    </span>
                </div>
            </div>

            <div class="c-ds-grid c-explore-grid" data-explore-grid>
                <?php while ($explore_query->have_posts()) : $explore_query->the_post(); ?>
                    <?php Curato\Helpers::get_template_part('home/partials/explore-card'); ?>
                <?php endwhile; wp_reset_postdata(); ?>
            </div>

            <div data-explore-pagination>
                <?php echo Curato\Actions::render_explore_pagination(1, $explore_pages); ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if (!Curato\Helpers::get_theme_option('disable_submissions')) : ?>
    <section class="c-ds-section c-ds-section--tight">
        <div class="l-container">
            <div class="c-cta-banner">
                <div class="c-cta-banner__left">
                    <span class="c-cta-banner__icon" aria-hidden="true">✦</span>
                    <div>
                        <h2 class="c-cta-banner__title"><?php esc_html_e('Built a tool?', 'curato'); ?></h2>
                        <p class="c-cta-banner__desc"><?php esc_html_e('Get a dedicated page for your product with screenshots, pricing, and a link to your site.', 'curato'); ?></p>
                    </div>
                </div>
                <a href="<?php echo esc_url($submit_url); ?>" class="c-ds-btn c-ds-btn--primary c-ds-btn--always">
                    <?php esc_html_e('+ Submit Tool', 'curato'); ?>
                </a>
            </div>
        </div>
    </section>
<?php endif; ?>
