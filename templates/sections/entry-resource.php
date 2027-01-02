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

<?php if (is_single()) : ?>
    <?php
    $terms_cats   = get_the_terms(get_the_ID(), $collection_taxonomy);
    $terms_cats   = (!is_wp_error($terms_cats) && is_array($terms_cats)) ? $terms_cats : [];
    $terms_tags   = get_the_terms(get_the_ID(), $tag_taxonomy);
    $terms_tags   = (!is_wp_error($terms_tags) && is_array($terms_tags)) ? $terms_tags : [];
    $launched_yr  = get_post_meta(get_the_ID(), Curato\Extensions\Launches::META_LAUNCHED_YEAR, true);
    $total_users  = get_post_meta(get_the_ID(), Curato\Extensions\Launches::META_TOTAL_USERS, true);
    $visit_url    = !empty($website) ? $website : $primary_website;
    $visit_domain = !empty($visit_url) ? preg_replace('#^https?://(www\.)?#i', '', rtrim((string) $visit_url, '/')) : '';
    $visit_domain = !empty($visit_domain) ? explode('/', $visit_domain)[0] : '';
    $edit_url     = Curato\Helpers::get_edit_listing_url(get_the_ID());
    $has_acf_links = function_exists('have_rows') && have_rows('_' . THEME_SLUG . '_resource_links');
    $comments_cnt = get_comments_number();
    $show_comments_tab = comments_open() || $comments_cnt > 0;
    ?>
    <div class="l-section l-section--product">
        <div class="l-container">
            <article class="c-product">
                <!-- Left Main Column -->
                <div class="c-product__main">
                    <?php do_action('curato_before_resource_info'); ?>

                    <header class="c-product__header">
                        <div class="c-product__identity">
                            <div class="c-product__icon">
                                <?php if (has_post_thumbnail()) : ?>
                                    <?php the_post_thumbnail('thumbnail'); ?>
                                <?php else : ?>
                                    <span class="c-product__monogram" aria-hidden="true">
                                        <?php echo esc_html(mb_strtoupper(mb_substr(get_the_title(), 0, 1))); ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="c-product__title-wrap">
                                <div class="c-product__title-row">
                                    <h1 class="c-product__title c-heading c-heading--h2"><?php the_title(); ?></h1>
                                    <?php if ($pricing_label !== '') : ?>
                                        <span class="c-badge c-badge--pricing c-badge--<?php echo esc_attr($pricing); ?>">
                                            <?php echo esc_html($pricing_label); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <?php if ($tagline !== '') : ?>
                                    <p class="c-product__tagline"><?php echo esc_html($tagline); ?></p>
                                <?php endif; ?>

                                <?php if ($maker) : ?>
                                    <div class="c-product__maker">
                                        <span class="c-resource__maker-label"><?php echo !empty($maker['is_author']) ? esc_html__('Posted by', 'curato') : esc_html__('Built by', 'curato'); ?></span>
                                        <?php
                                        $maker_avatar = !empty($maker['user_id'])
                                            ? get_avatar((int) $maker['user_id'], 44, '', $maker['name'], ['class' => 'c-resource__maker-avatar'])
                                            : '<span class="c-resource__maker-avatar c-resource__maker-avatar--initial">' . esc_html(mb_strtoupper(mb_substr($maker['name'], 0, 1))) . '</span>';
                                        $is_external_maker_url = !empty($maker['url']) && strpos($maker['url'], home_url('/')) !== 0;
                                        ?>
                                        <?php if (!empty($maker['url'])) : ?>
                                            <a href="<?php echo esc_url($maker['url']); ?>" class="c-resource__maker-name" <?php echo $is_external_maker_url ? 'target="_blank" rel="nofollow"' : ''; ?>>
                                                <?php echo $maker_avatar; ?>
                                                <span><?php echo esc_html($maker['name']); ?></span>
                                            </a>
                                        <?php else : ?>
                                            <span class="c-resource__maker-name">
                                                <?php echo $maker_avatar; ?>
                                                <span><?php echo esc_html($maker['name']); ?></span>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($maker['verified'])) : ?>
                                            <span class="c-badge c-badge--maker" title="<?php esc_attr_e('Verified maker', 'curato'); ?>">
                                                <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'badge-check']); ?>
                                                <?php esc_html_e('Maker', 'curato'); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="c-product__header-actions">
                            <?php if (!empty($visit_url)) : ?>
                                <a href="<?php echo esc_url(Curato\Helpers::render_external_link($visit_url)); ?>" class="c-ds-btn c-ds-btn--outline c-ds-btn--always c-product__visit-btn" target="_blank" <?php echo Curato\Helpers::get_theme_option('disable_nofollow') ? '' : 'rel="nofollow"'; ?>>
                                    <?php esc_html_e('Visit website', 'curato'); ?>
                                </a>
                            <?php endif; ?>

                            <?php if (Curato\Extensions\Claims::is_claimable(get_the_ID())) : ?>
                                <button type="button" class="c-ds-btn c-ds-btn--outline c-ds-btn--always" data-claim-open>
                                    <?php esc_html_e('Claim listing', 'curato'); ?>
                                </button>
                            <?php endif; ?>

                            <?php if ($has_acf_links) : ?>
                                <?php while (have_rows('_' . THEME_SLUG . '_resource_links')) : the_row(); ?>
                                    <?php if (!empty(get_sub_field('link'))) : ?>
                                        <?php Curato\Helpers::get_template_part('partials/button', ['link' => get_sub_field('link'), 'class' => 'c-ds-btn c-ds-btn--outline c-ds-btn--always']); ?>
                                    <?php endif; ?>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </div>
                    </header>

                    <?php if (!empty($terms_cats)) : ?>
                        <div class="c-product__categories">
                            <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'collection']); ?>
                            <ul class="c-product__cat-list">
                                <?php foreach ($terms_cats as $cat) : ?>
                                    <li>
                                        <a href="<?php echo esc_url(get_term_link($cat)); ?>"><?php echo esc_html($cat->name); ?></a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (has_excerpt() && wp_strip_all_tags(get_the_excerpt()) !== $tagline) : ?>
                        <p class="c-product__summary"><?php echo esc_html(wp_strip_all_tags(get_the_excerpt())); ?></p>
                    <?php endif; ?>

                    <nav class="c-product__tabs" aria-label="<?php esc_attr_e('Product sections', 'curato'); ?>">
                        <a href="#overview" class="c-product__tab is-active"><?php esc_html_e('Overview', 'curato'); ?></a>
                        <?php if ($show_comments_tab) : ?>
                            <a href="#comments" class="c-product__tab">
                                <?php esc_html_e('Comments', 'curato'); ?>
                                <?php if ($comments_cnt > 0) : ?>
                                    <span class="c-product__tab-count"><?php echo (int) $comments_cnt; ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endif; ?>
                    </nav>

                    <div id="overview" class="c-product__overview">
                        <?php if (has_post_thumbnail() && Curato\Helpers::is_feature_enabled('single_thumbs', 'resource')) : ?>
                            <?php if (!empty($primary_website)) : ?>
                                <a href="<?php echo esc_url(Curato\Helpers::render_external_link($primary_website)); ?>" class="c-product__preview" target="_blank" <?php echo Curato\Helpers::get_theme_option('disable_nofollow') ? '' : 'rel="nofollow"'; ?>>
                                    <?php the_post_thumbnail('large'); ?>
                                </a>
                            <?php else : ?>
                                <div class="c-product__preview">
                                    <?php the_post_thumbnail('large'); ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (!empty(get_the_content())) : ?>
                            <div class="c-product__body c-content c-content--type">
                                <?php the_content(); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($terms_tags)) : ?>
                            <div class="c-product__tags">
                                <?php foreach ($terms_tags as $tag) : ?>
                                    <a href="<?php echo esc_url(get_term_link($tag)); ?>" class="c-product__tag">#<?php echo esc_html($tag->name); ?></a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="c-resource__extras"><?php do_action('curato_resource_extras'); ?></div>
                    </div>

                    <?php do_action('curato_after_resource_info'); ?>
                </div>

                <!-- Right Sticky Sidebar -->
                <aside class="c-product__sidebar">
                    <?php if (Curato\Helpers::is_feature_enabled('upvotes', 'resource')) : ?>
                        <div class="c-product-card c-product-card--upvote">
                            <span class="c-product-card__eyebrow">
                                <?php echo !empty($launched_yr) ? sprintf(esc_html__('Launched in %s', 'curato'), esc_html($launched_yr)) : esc_html__('Support this product', 'curato'); ?>
                            </span>
                            <?php echo $launch_upvotes->get_launch_button('toggle_upvote', 'c-upvote c-upvote--cta'); ?>
                        </div>
                    <?php endif; ?>

                    <div class="c-product-actions-list">
                        <?php if (Curato\Helpers::is_feature_enabled('bookmarks', 'resource') && Curato\Helpers::is_addon_enabled('bookmarks')) : ?>
                            <div class="c-product-actions-list__item">
                                <?php echo (new Curato\Extensions\Bookmarks(get_the_ID()))->get_button('toggle_bookmark', 'c-product-action-btn'); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($edit_url)) : ?>
                            <a href="<?php echo esc_url($edit_url); ?>" class="c-product-action-btn">
                                <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'tag']); ?>
                                <span><?php esc_html_e('Edit Listing', 'curato'); ?></span>
                            </a>
                        <?php endif; ?>

                        <?php if (Curato\Helpers::is_feature_enabled('sharing', 'resource')) : ?>
                            <div class="c-product-share">
                                <?php Curato\Helpers::get_template_part('partials/share-box'); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="c-product-card c-product-info">
                        <h2 class="c-product-info__heading"><?php esc_html_e('Product Info', 'curato'); ?></h2>
                        <ul class="c-product-info__list">
                            <?php if (!empty($visit_url) && !empty($visit_domain)) : ?>
                                <li class="c-product-info__item">
                                    <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'external-link']); ?>
                                    <a href="<?php echo esc_url(Curato\Helpers::render_external_link($visit_url)); ?>" target="_blank" <?php echo Curato\Helpers::get_theme_option('disable_nofollow') ? '' : 'rel="nofollow"'; ?>>
                                        <?php echo esc_html($visit_domain); ?>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (!empty($launched_yr)) : ?>
                                <li class="c-product-info__item">
                                    <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'clock']); ?>
                                    <span><?php printf(esc_html__('Launched in %s', 'curato'), esc_html($launched_yr)); ?></span>
                                </li>
                            <?php endif; ?>

                            <?php if ($pricing_label !== '') : ?>
                                <li class="c-product-info__item">
                                    <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'tag']); ?>
                                    <span><?php echo esc_html($pricing_label); ?></span>
                                </li>
                            <?php endif; ?>

                            <?php if (!empty($total_users)) : ?>
                                <li class="c-product-info__item">
                                    <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'user']); ?>
                                    <span><?php printf(esc_html__('%s users', 'curato'), esc_html($total_users)); ?></span>
                                </li>
                            <?php endif; ?>

                            <?php if (Curato\Helpers::is_feature_enabled('views', 'resource')) : ?>
                                <?php $views_count = Curato\Extensions\Views::get_views(get_the_ID()); ?>
                                <?php if (!empty($views_count)) : ?>
                                    <li class="c-product-info__item">
                                        <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'eye']); ?>
                                        <span><?php printf(esc_html__('%s views', 'curato'), esc_html(Curato\Helpers::format_number($views_count))); ?></span>
                                    </li>
                                <?php endif; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                </aside>
            </article>
        </div>
    </div>
<?php else : ?>
    <div class="l-section<?php echo (!$wp_query->current_post || $wp_query->current_post % 2 == 0) ? ' l-section--theme-light' : ''; ?>">
        <div class="l-container">
            <article class="c-resource">
                <div class="c-resource__content<?php echo esc_attr((!has_post_thumbnail() || !Curato\Helpers::is_feature_enabled('single_thumbs', 'resource')) ? ' c-resource__content--full' : ''); ?>">
                    <div class="c-resource__info">
                        <div class="c-resource__headline">
                            <h2 class="c-resource__title c-heading c-heading--h3">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h2>
                            <?php if ($pricing_label !== '') : ?>
                                <span class="c-badge c-badge--pricing c-badge--<?php echo esc_attr($pricing); ?>">
                                    <?php echo esc_html($pricing_label); ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($description)) : ?>
                            <div class="c-resource__description c-content c-content--type">
                                <?php echo apply_filters('the_content', $description); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="c-resource__actions">
                        <a href="<?php the_permalink(); ?>" class="c-button c-button--primary-outline"><?php esc_html_e('Read more', 'curato'); ?></a>
                    </div>
                </div>

                <?php if (has_post_thumbnail() && Curato\Helpers::is_feature_enabled('single_thumbs', 'resource')) : ?>
                    <?php $media_class = Curato\Helpers::class_name('c-media', Curato\Helpers::get_theme_option('resource_image_aspect_ratio')); ?>
                    <a href="<?php the_permalink(); ?>" class="<?php echo esc_attr("c-resource__media $media_class"); ?>"><?php the_post_thumbnail('large'); ?></a>
                <?php endif; ?>
            </article>
        </div>
    </div>
<?php endif; ?>

<?php Curato\Extensions\Ads::render_slot('single'); ?>
<?php Curato\Helpers::get_template_part('partials/claim-modal', ['post_id' => get_the_ID()]); ?>

<?php if (Curato\Helpers::should_output_schema()) :
$resource_schema = [
    '@context'         => 'https://schema.org',
    '@type'            => $ratings_enabled ? 'Product' : 'WebPage',
    'name'             => wp_strip_all_tags(get_the_title()),
    'description'      => wp_strip_all_tags(get_the_excerpt()),
    'image'            => [
        '@type'  => 'ImageObject',
        'url'    => get_the_post_thumbnail_url(get_the_ID(), 'thumbnail') ?: '',
        'width'  => (int) get_option('thumbnail_size_w'),
        'height' => (int) get_option('thumbnail_size_h'),
    ],
    'mainEntityOfPage' => get_permalink(),
];
if ($ratings_enabled && !empty($ratings['count']) && (int) $ratings['count'] > 0) {
    $resource_schema['aggregateRating'] = [
        '@type'       => 'AggregateRating',
        'ratingValue' => (float) $ratings['average'],
        'reviewCount' => (int) $ratings['count'],
        'bestRating'  => (int) Curato\Addons\Ratings\Ratings::$max_rating,
    ];
}
?>
<script type="application/ld+json"><?php echo wp_json_encode($resource_schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
<?php endif; ?>
