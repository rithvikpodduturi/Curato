<?php
/**
 * Product Hunt-style tabbed upvote leaderboard (Today / This Week / This Month / All Time)
 *
 * Optional params:
 * - $title (string)
 * - $period (string) preferred active tab
 * - $limit (int)
 */
$section_title  = $title ?? __('Top Launches', 'curato');
$limit          = max(1, (int) ($limit ?? Curato\Helpers::get_theme_option('leaderboard_limit', 10)));
$default_period = $period ?? Curato\Helpers::get_theme_option('leaderboard_default_period', 'today');
$periods        = Curato\Extensions\Launches::get_leaderboard_periods();

$results = [];
foreach ($periods as $key => $label) {
    $results[$key] = Curato\Extensions\Launches::get_leaderboard($key, $limit);
}

// Keep tabs that have posts; fall back to 'all' if everything else is empty
$available_periods = array_filter(array_keys($periods), function ($key) use ($results) {
    return $results[$key]->have_posts();
});

if (empty($available_periods)) {
    return;
}

$active_period = in_array($default_period, $available_periods, true)
    ? $default_period
    : reset($available_periods);
$instance_id = 'leaderboard-' . Curato\Helpers::get_salt(4);
$is_embedded = !empty($embedded);
?>

<?php if (!$is_embedded) : ?>
<div class="l-section">
    <div class="l-container">
<?php endif; ?>
        <div class="c-leaderboard" data-tabs role="tablist">
            <div class="c-leaderboard__head">
                <?php if (!empty($section_title)) : ?>
                    <h2 class="c-leaderboard__title"><?php echo esc_html($section_title); ?></h2>
                <?php endif; ?>

                <?php if (count($available_periods) > 1) : ?>
                    <div class="c-leaderboard__tabs c-tabs__title">
                        <?php foreach ($available_periods as $key) : ?>
                            <a href="#<?php echo esc_attr($instance_id . '-' . $key); ?>" class="c-leaderboard__tab c-heading__link<?php echo ($key === $active_period) ? ' is-active' : ''; ?>" data-tabs-toggle role="tab">
                                <?php echo esc_html($periods[$key]); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php $sponsored_ids = Curato\Extensions\Launches::get_sponsored_ids(); ?>
            <?php foreach ($available_periods as $key) : ?>
                <div class="c-tabs__item<?php echo ($key === $active_period) ? ' is-active' : ''; ?>" data-tabs-panel role="tabpanel" id="<?php echo esc_attr($instance_id . '-' . $key); ?>">
                    <div class="c-launch__list">
                        <?php if (!empty($sponsored_ids)) : ?>
                            <?php
                            $sponsored_query = new WP_Query([
                                'post_type'      => Curato\Helpers::get_resource_post_type(),
                                'post_status'    => 'publish',
                                'post__in'       => $sponsored_ids,
                                'orderby'        => 'post__in',
                                'posts_per_page' => count($sponsored_ids),
                                'no_found_rows'  => true,
                            ]);
                            ?>
                            <?php while ($sponsored_query->have_posts()) : $sponsored_query->the_post(); ?>
                                <?php Curato\Helpers::get_template_part('sections/tile-launch', ['is_sponsored' => true]); ?>
                            <?php endwhile; ?>
                            <?php wp_reset_postdata(); ?>
                        <?php endif; ?>

                        <?php
                        $rank = 1;
                        $feed_ad_cfg = Curato\Extensions\Ads::get_active_slot('feed');
                        $feed_ad_pos = $feed_ad_cfg ? max(1, (int) ($feed_ad_cfg['feed_position'] ?? 3)) : 0;
                        $feed_ad_rendered = false;
                        ?>
                        <?php while ($results[$key]->have_posts()) : $results[$key]->the_post(); ?>
                            <?php if (!empty($sponsored_ids) && in_array(get_the_ID(), $sponsored_ids, true)) {
                                continue;
                            } ?>
                            <?php Curato\Helpers::get_template_part('sections/tile-launch', ['rank' => $rank]); ?>
                            <?php if ($feed_ad_cfg && !$feed_ad_rendered && $rank === $feed_ad_pos) :
                                $feed_ad_rendered = true;
                                Curato\Extensions\Ads::render_slot('feed');
                            endif; ?>
                            <?php $rank++; ?>
                        <?php endwhile; ?>
                        <?php if ($feed_ad_cfg && !$feed_ad_rendered) :
                            Curato\Extensions\Ads::render_slot('feed');
                        endif; ?>
                        <?php wp_reset_postdata(); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
<?php if (!$is_embedded) : ?>
    </div>
</div>
<?php endif; ?>
