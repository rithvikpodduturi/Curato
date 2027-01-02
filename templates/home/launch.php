<?php
/**
 * Homepage Layout 1: Launch Board (TGFind-style Category Rail + Monochrome Product Hunt Leaderboard)
 */
$headline       = Curato\Helpers::get_theme_option('intro_text') ?: get_bloginfo('description') ?: sprintf(__('Discover standout launches on %s', 'curato'), get_bloginfo('name'));
$collection_tax = Curato\Helpers::get_collection_taxonomy();
$resource_cpt   = Curato\Helpers::get_resource_post_type();
$archive_url    = get_post_type_archive_link($resource_cpt) ?: home_url('/');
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

<section class="c-ds-section c-ds-section--first">
    <div class="l-container">
        <div class="c-lr-head">
            <div>
                <div class="c-lr-kicker">
                    <span class="c-lr-dot" aria-hidden="true"></span>
                    <?php esc_html_e('Daily Launch Board', 'curato'); ?>
                </div>
                <h1 class="c-lr-title"><?php echo esc_html($headline); ?></h1>
            </div>

            <?php if (!Curato\Helpers::get_theme_option('disable_submissions')) : ?>
                <a href="<?php echo esc_url($submit_url); ?>" class="c-ds-btn c-ds-btn--primary c-ds-btn--always">
                    <?php esc_html_e('+ Submit Product', 'curato'); ?>
                </a>
            <?php endif; ?>
        </div>

        <div class="c-lr-layout">
            <?php if (!empty($categories) && !Curato\Helpers::get_theme_option('disable_homepage_collections')) : ?>
                <aside class="c-lr-rail">
                    <span class="c-lr-rail__title"><?php esc_html_e('Categories', 'curato'); ?></span>
                    <a href="<?php echo esc_url($archive_url); ?>" class="c-lr-rail__link is-active">
                        <span><?php esc_html_e('All Launches', 'curato'); ?></span>
                        <span class="c-lr-rail__count"><?php echo (int) $total_live; ?></span>
                    </a>
                    <?php foreach ($categories as $cat) : ?>
                        <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="c-lr-rail__link">
                            <span><?php echo esc_html($cat->name); ?></span>
                            <span class="c-lr-rail__count"><?php echo (int) $cat->count; ?></span>
                        </a>
                    <?php endforeach; ?>
                    <?php Curato\Extensions\Ads::render_slot('sidebar'); ?>
                </aside>
            <?php endif; ?>

            <div>
                <?php if (!Curato\Helpers::get_theme_option('disable_homepage_leaderboard')) : ?>
                    <?php Curato\Helpers::get_template_part('sections/leaderboard', ['embedded' => true, 'title' => __('Top Launches', 'curato')]); ?>
                <?php else : ?>
                    <?php Curato\Helpers::get_template_part('sections/tabs'); ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php if (!Curato\Helpers::get_theme_option('disable_homepage_posts')) : ?>
    <?php Curato\Helpers::get_template_part('home/partials/latest-posts'); ?>
<?php endif; ?>
