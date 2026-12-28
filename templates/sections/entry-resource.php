<?php
$content_separated = (strlen(strip_tags(get_the_content())) > 500 || Curato\Helpers::get_theme_option('display_resource_content_separated'));
$primary_website = Curato\Helpers::get_resource_website(get_the_ID());
$website = get_post_meta(get_the_ID(), '_' . THEME_SLUG . '_resource_website', true);
$description = '';
$excerpt = Curato\Helpers::truncate_string(get_the_excerpt(), 120);
$ratings_enabled = false;
$collection_taxonomy = Curato\Helpers::get_collection_taxonomy();
$tag_taxonomy = Curato\Helpers::get_tag_taxonomy();
$tagline = Curato\Extensions\Launches::get_tagline(get_the_ID(), 160);
$pricing = Curato\Helpers::get_theme_option('disable_resource_pricing') ? '' : Curato\Extensions\Launches::get_pricing(get_the_ID());
$pricing_label = $pricing ? Curato\Extensions\Launches::get_pricing_label($pricing) : '';
$maker = Curato\Extensions\Launches::get_maker(get_the_ID());
$launch_upvotes = new Curato\Extensions\Upvotes(get_the_ID());
?>

<?php if (Curato\Helpers::is_feature_enabled('ratings', get_post_type()) && Curato\Helpers::is_addon_enabled('ratings')) : ?>
    <?php $addon = new Curato\Addons\Ratings\Ratings(get_the_ID()); ?>
    <?php $ratings = $addon->get_ratings(); ?>
    <?php $ratings_enabled = $ratings['count'] > 0; ?>
<?php endif; ?>

<?php if (is_search()) : ?>
    <?php $description = $excerpt; ?>
<?php elseif ($content_separated || empty(get_the_content())) : ?>
    <?php if (has_excerpt() && (get_the_content() != get_the_excerpt())) : ?>
        <?php $description = $excerpt; ?>
    <?php endif; ?>
<?php else : ?>
    <?php $description = get_the_content(); ?>
<?php endif; ?>

<div class="l-section<?php echo (!$wp_query->current_post || $wp_query->current_post % 2 == 0) ? ' l-section--theme-light' : ''; ?>">
    <div class="l-container">
        <article class="c-resource">
            <div class="c-resource__content<?php echo esc_attr((!has_post_thumbnail() || !Curato\Helpers::is_feature_enabled('single_thumbs', 'resource')) ? ' c-resource__content--full' : ''); ?>">
                <?php do_action('curato_before_resource_info'); ?>

                <div class="c-resource__info">
                    <div class="c-resource__headline">
                        <?php if (is_single()) : ?>
                            <h1 class="c-resource__title c-heading c-heading--h2">
                                <?php the_title(); ?>
                            </h1>
                        <?php else : ?>
                            <h2 class="c-resource__title c-heading c-heading--h3">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h2>
                        <?php endif; ?>

                        <?php if ($pricing_label !== '') : ?>
                            <span class="c-badge c-badge--pricing c-badge--<?php echo esc_attr($pricing); ?>">
                                <?php echo esc_html($pricing_label); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if (is_single() && $tagline !== '') : ?>
                        <p class="c-resource__tagline"><?php echo esc_html($tagline); ?></p>
                    <?php endif; ?>

                    <?php if (!is_search() && $maker) : ?>
                        <div class="c-resource__maker">
                            <span class="c-resource__maker-label"><?php echo !empty($maker['is_author']) ? esc_html__('Posted by', 'curato') : esc_html__('Built by', 'curato'); ?></span>
                            <?php if (!empty($maker['url'])) : ?>
                                <a href="<?php echo esc_url($maker['url']); ?>" class="c-resource__maker-name" <?php echo $maker['user_id'] ? '' : 'target="_blank" rel="nofollow"'; ?>>
                                    <?php echo esc_html($maker['name']); ?>
                                </a>
                            <?php else : ?>
                                <span class="c-resource__maker-name"><?php echo esc_html($maker['name']); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($maker['verified'])) : ?>
                                <span class="c-badge c-badge--maker" title="<?php esc_attr_e('Verified maker', 'curato'); ?>">
                                    <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'badge-check']); ?>
                                    <?php esc_html_e('Maker', 'curato'); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($description) && (!is_single() || wp_strip_all_tags($description) !== $tagline)) : ?>
                        <div class="c-resource__description c-content c-content--type">
                            <?php echo apply_filters('the_content', $description); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!is_search()) : ?>
                        <?php Curato\Helpers::get_template_part('partials/stats', [
                            'class' => 'c-resource__tags',
                            'stats' => [
                                'terms' => [
                                    'term_args' => [
                                        'taxonomy' => $tag_taxonomy,
                                    ],
                                ],
                            ],
                        ]); ?>
                    <?php endif; ?>
                </div>

                <?php do_action('curato_after_resource_info'); ?>

                <?php if (!is_search()) : ?>
                    <div class="c-resource__extras"><?php do_action('curato_resource_extras'); ?></div>
                <?php endif; ?>

                <?php do_action('curato_before_resource_actions'); ?>

                <div class="c-resource__actions">
                    <?php if (!is_search()) : ?>
                        <?php if (is_single() && Curato\Helpers::is_feature_enabled('upvotes', 'resource')) : ?>
                            <?php echo $launch_upvotes->get_launch_button('toggle_upvote', 'c-upvote c-upvote--horizontal'); ?>
                        <?php endif; ?>

                        <?php $has_acf_links = function_exists('have_rows') && have_rows('_' . THEME_SLUG . '_resource_links'); ?>
                        <?php if (!empty($website) || (!$has_acf_links && !empty($primary_website))) : ?>
                            <a href="<?php echo esc_url(Curato\Helpers::render_external_link(!empty($website) ? $website : $primary_website)); ?>" class="c-resource__button c-button c-button--primary-outline" target="_blank" <?php echo Curato\Helpers::get_theme_option('disable_nofollow') ? '' : ' rel="nofollow"'; ?>><?php esc_html_e('Visit website', 'curato'); ?></a>
                        <?php endif; ?>

                        <?php if ($has_acf_links) : ?>
                            <?php while (have_rows('_' . THEME_SLUG . '_resource_links')) : the_row(); ?>

                                <?php if (!empty(get_sub_field('link'))) : ?>
                                    <?php Curato\Helpers::get_template_part('partials/button', ['link' => get_sub_field('link'), 'class' => 'resource__button c-button c-button--primary-outline']); ?>
                                <?php endif; ?>

                            <?php endwhile; ?>
                        <?php endif; ?>

                        <?php $edit_url = is_single() ? Curato\Helpers::get_edit_listing_url(get_the_ID()) : ''; ?>
                        <?php if (!empty($edit_url)) : ?>
                            <a href="<?php echo esc_url($edit_url); ?>" class="c-resource__button c-button c-button--primary-outline"><?php esc_html_e('Edit Listing', 'curato'); ?></a>
                        <?php endif; ?>
                    <?php else : ?>
                        <a href="<?php the_permalink(); ?>" class="c-button c-button--primary-outline"><?php esc_html_e('Read more', 'curato'); ?></a>
                    <?php endif; ?>
                </div>

                <?php do_action('curato_after_resource_actions'); ?>
            </div>

            <?php if (has_post_thumbnail() && Curato\Helpers::is_feature_enabled('single_thumbs', 'resource')) : ?>
                <?php $media_class = Curato\Helpers::class_name('c-media', Curato\Helpers::get_theme_option('resource_image_aspect_ratio')); ?>
                <?php $media_class = "c-resource__media $media_class"; ?>

                <?php if (!is_single()) : ?>
                    <a href="<?php the_permalink(); ?>" class="<?php echo esc_attr($media_class); ?>"><?php the_post_thumbnail('1280x960'); ?></a>
                <?php elseif (!empty($primary_website)) : ?>
                    <a href="<?php echo Curato\Helpers::render_external_link($primary_website); ?>" class="<?php echo esc_attr($media_class); ?>" target="_blank" <?php echo Curato\Helpers::get_theme_option('disable_nofollow') ? '' : ' rel="nofollow"'; ?>><?php the_post_thumbnail('1280x960'); ?></a>
                <?php else : ?>
                    <div class="<?php echo esc_attr($media_class); ?>"><?php the_post_thumbnail('1280x960'); ?></div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (!is_search()) : ?>
                <div class="c-resource__head">
                    <?php do_action('curato_before_resource_head'); ?>

                    <?php Curato\Helpers::get_template_part('partials/stats', [
                        'class' => 'c-resource__stats',
                        'stats' => [
                            'upvotes' => [],
                            'bookmarks' => [],
                            'author' => [
                                'show_link' => true,
                            ],
                            'terms' => [
                                'term_args' => [
                                    'taxonomy' => $collection_taxonomy,
                                    'quantity' => 1,
                                ],
                            ],
                            'date' => [],
                            'views' => [],
                        ],
                    ]); ?>

                    <?php if (Curato\Helpers::is_feature_enabled('sharing', 'resource')) : ?>
                        <div class="c-resource__share">
                            <?php Curato\Helpers::get_template_part('partials/share-box'); ?>
                        </div>
                    <?php endif; ?>

                    <?php do_action('curato_after_resource_head'); ?>
                </div>
            <?php endif; ?>
        </article>
    </div>
</div>

<?php if (!is_search()) : ?>
    <?php if (!empty(get_the_content()) && $content_separated) : ?>
        <div class="l-section">
            <div class="l-container">
                <div class="l-wrapper">
                    <div class="c-entry__content c-content c-content--type">
                        <?php the_content(); ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<script type="application/ld+json">
{
    "@context": "http://schema.org/",
    "@type": "<?php echo $ratings_enabled ? 'Product' : 'WebPage'; ?>",
    "name": "<?php echo esc_attr(strip_tags(get_the_title())); ?>",
    "description": "<?php echo esc_attr(strip_tags(get_the_excerpt())); ?>",
    "image": {
        "@type": "ImageObject",
        "url": "<?php the_post_thumbnail_url('thumbnail'); ?>",
        "width": <?php echo get_option('thumbnail_size_w'); ?>,
        "height": <?php echo get_option('thumbnail_size_h'); ?>
    },
    "mainEntityOfPage": "<?php the_permalink(); ?>"

    <?php if ($ratings_enabled) : ?>
        , "aggregateRating": {
            "@type": "AggregateRating",
            "ratingValue": "<?php echo $ratings['average']; ?>",
            "reviewCount": "<?php echo $ratings['count']; ?>",
            "bestRating": "<?php echo Curato\Addons\Ratings\Ratings::$max_rating; ?>"
        }
    <?php endif; ?>
}
</script>
