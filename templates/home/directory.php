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
                                        <?php the_post_thumbnail('640x480'); ?>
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

<?php if ($all_query->have_posts() && !Curato\Helpers::get_theme_option('disable_homepage_listings')) : ?>
    <section class="c-ds-section c-ds-section--tight">
        <div class="l-container">
            <div class="c-ds-head">
                <h2 class="c-ds-head__title"><?php esc_html_e('All tools', 'curato'); ?></h2>
                <a href="<?php echo esc_url($archive_url); ?>" class="c-ds-head__link">
                    <?php esc_html_e('Browse categories', 'curato'); ?> →
                </a>
            </div>

            <?php if (!empty($categories)) : ?>
                <div class="c-ds-filters">
                    <a href="<?php echo esc_url($archive_url); ?>" class="c-ds-chip is-active">
                        <span><?php esc_html_e('All', 'curato'); ?></span>
                        <span class="c-ds-chip__count"><?php echo (int) $total_live; ?></span>
                    </a>
                    <?php foreach ($categories as $cat) : ?>
                        <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="c-ds-chip">
                            <span><?php echo esc_html($cat->name); ?></span>
                            <span class="c-ds-chip__count"><?php echo (int) $cat->count; ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="c-ds-grid">
                <?php while ($all_query->have_posts()) : $all_query->the_post(); ?>
                    <?php
                    $pid       = get_the_ID();
                    $tagline   = Curato\Extensions\Launches::get_tagline($pid, 110);
                    $terms     = get_the_terms($pid, $collection_tax);
                    $cat_names = (!empty($terms) && !is_wp_error($terms))
                        ? strtoupper(implode(' · ', array_map(function ($t) { return html_entity_decode($t->name, ENT_QUOTES, 'UTF-8'); }, array_slice($terms, 0, 2))))
                        : __('TOOL', 'curato');
                    $maker     = Curato\Extensions\Launches::get_maker($pid);
                    $verified  = !empty($maker['verified']);
                    $initial   = strtoupper(mb_substr(get_the_title(), 0, 1));
                    $is_new    = ($now_ts - get_the_time('U', $pid)) <= (14 * DAY_IN_SECONDS);
                    $upvotes   = new Curato\Extensions\Upvotes($pid);
                    ?>
                    <article class="c-ds-card">
                        <a href="<?php the_permalink(); ?>" class="c-ds-card__link">
                            <div class="c-ds-card__body">
                                <div class="c-ds-card__row">
                                    <span class="c-ds-card__icon c-ds-card__icon--lg<?php echo has_post_thumbnail() ? '' : ' c-ds-card__icon--fallback'; ?>">
                                        <?php if (has_post_thumbnail()) : ?>
                                            <?php the_post_thumbnail('thumbnail'); ?>
                                        <?php else : ?>
                                            <?php echo esc_html($initial); ?>
                                        <?php endif; ?>
                                    </span>
                                    <h3 class="c-ds-card__title"><?php the_title(); ?></h3>
                                    <?php if ($verified) : ?>
                                        <span class="c-ds-card__verified" title="<?php esc_attr_e('Verified', 'curato'); ?>"><?php echo $verified_svg; ?></span>
                                    <?php endif; ?>
                                    <?php if ($is_new) : ?>
                                        <span class="c-ds-card__new" style="margin-left:auto;"><?php esc_html_e('New', 'curato'); ?></span>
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

                <?php if (!Curato\Helpers::get_theme_option('disable_submissions')) : ?>
                    <a href="<?php echo esc_url($submit_url); ?>" class="c-ds-card c-ds-card--cta">
                        <div class="c-ds-card__body">
                            <div class="c-ds-card__row">
                                <span class="c-ds-card__icon c-ds-card__icon--lg">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 5v14M5 12h14"/></svg>
                                </span>
                                <h3 class="c-ds-card__title"><?php esc_html_e('Your tool here', 'curato'); ?></h3>
                            </div>
                            <p class="c-ds-card__tagline">
                                <?php esc_html_e('Reach an engaged audience of makers, founders, and early adopters.', 'curato'); ?>
                            </p>
                            <span class="c-ds-card__cta-link"><?php esc_html_e('Submit your product →', 'curato'); ?></span>
                        </div>
                        <div class="c-ds-card__foot">
                            <span class="c-ds-card__cats"><?php echo esc_html(strtoupper(get_bloginfo('name'))); ?></span>
                        </div>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if (!Curato\Helpers::get_theme_option('disable_submissions')) : ?>
    <section class="c-ds-section c-ds-section--tight">
        <div class="l-container">
            <div class="c-ds-bento-cta">
                <div class="c-ds-bento-cta__copy">
                    <span class="c-ds-bento-cta__kicker"><?php esc_html_e('For Makers', 'curato'); ?></span>
                    <h2 class="c-ds-bento-cta__title"><?php esc_html_e('Get discovered by builders looking for their next tool.', 'curato'); ?></h2>
                    <p class="c-ds-bento-cta__desc">
                        <?php esc_html_e('List your product in minutes, collect community upvotes, and keep your launch page updated as you ship.', 'curato'); ?>
                    </p>
                    <a href="<?php echo esc_url($submit_url); ?>" class="c-ds-btn c-ds-btn--primary c-ds-btn--always">
                        <?php esc_html_e('Submit a tool', 'curato'); ?>
                    </a>
                </div>
                <div class="c-ds-bento-cta__stats">
                    <div class="c-ds-bento-cta__stat">
                        <strong><?php echo esc_html(number_format_i18n($total_live)); ?></strong>
                        <span><?php esc_html_e('Curated tools', 'curato'); ?></span>
                    </div>
                    <div class="c-ds-bento-cta__stat">
                        <strong><?php echo esc_html(number_format_i18n($cat_total)); ?></strong>
                        <span><?php esc_html_e('Categories', 'curato'); ?></span>
                    </div>
                    <div class="c-ds-bento-cta__stat">
                        <strong>24h</strong>
                        <span><?php esc_html_e('Review turnaround', 'curato'); ?></span>
                    </div>
                    <div class="c-ds-bento-cta__stat">
                        <strong>100%</strong>
                        <span><?php esc_html_e('Spam-protected', 'curato'); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if (!Curato\Helpers::get_theme_option('disable_homepage_posts')) : ?>
    <?php Curato\Helpers::get_template_part('home/partials/latest-posts'); ?>
<?php endif; ?>
