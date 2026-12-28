<?php
/**
 * Product Hunt-style horizontal launch row
 *
 * Optional params:
 * - $rank (int|null)
 */
$post_id             = get_the_ID();
$tagline             = Curato\Extensions\Launches::get_tagline($post_id);
$pricing             = Curato\Helpers::get_theme_option('disable_resource_pricing') ? '' : Curato\Extensions\Launches::get_pricing($post_id);
$pricing_label       = $pricing ? Curato\Extensions\Launches::get_pricing_label($pricing) : '';
$website             = Curato\Helpers::get_resource_website($post_id);
$disable_website_btn = Curato\Helpers::get_theme_option('disable_resource_website_button');
$disable_upvotes     = Curato\Helpers::get_theme_option('disable_resource_upvotes');
$disable_comments    = Curato\Helpers::get_theme_option('disable_resource_comments_count');
$collection_tax      = Curato\Helpers::get_collection_taxonomy();
$terms               = get_the_terms($post_id, $collection_tax);
$primary_term        = (!empty($terms) && !is_wp_error($terms)) ? $terms[0] : null;
$comment_count       = (int) get_comments_number($post_id);
$rating              = Curato\Helpers::is_addon_enabled('ratings') ? Curato\Addons\Ratings\Helpers::get_post_rating($post_id) : null;
$upvotes             = new Curato\Extensions\Upvotes($post_id);
$is_published        = get_post_status($post_id) === 'publish';
$is_sponsored        = !empty($is_sponsored) || (empty($rank) && Curato\Extensions\Launches::is_sponsored($post_id));
?>

<article class="c-launch<?php echo !empty($rank) ? ' c-launch--rank-' . (int) $rank : ''; ?><?php echo $is_sponsored ? ' c-launch--sponsored' : ''; ?>">
    <a href="<?php echo esc_url($is_published ? get_permalink($post_id) : '#'); ?>" class="c-launch__main">
        <?php if ($is_sponsored && empty($rank)) : ?>
            <span class="c-launch__rank c-launch__rank--sponsored" title="<?php esc_attr_e('Sponsored', 'curato'); ?>" aria-label="<?php esc_attr_e('Sponsored', 'curato'); ?>">★</span>
        <?php elseif (!empty($rank)) : ?>
            <span class="c-launch__rank" aria-label="<?php printf(esc_attr__('Rank %d', 'curato'), (int) $rank); ?>"><?php echo (int) $rank; ?></span>
        <?php endif; ?>

        <div class="c-launch__media">
            <?php if (has_post_thumbnail($post_id)) : ?>
                <?php echo get_the_post_thumbnail($post_id, 'thumbnail', ['class' => 'c-launch__logo']); ?>
            <?php else : ?>
                <span class="c-launch__logo c-launch__logo--placeholder" aria-hidden="true">
                    <?php echo esc_html(strtoupper(mb_substr(get_the_title($post_id), 0, 1))); ?>
                </span>
            <?php endif; ?>
        </div>

        <div class="c-launch__body">
            <div class="c-launch__headline">
                <<?php echo (is_front_page() || is_single()) ? 'h3' : 'h2'; ?> class="c-launch__title c-heading c-heading--h5">
                    <?php the_title(); ?>
                </<?php echo (is_front_page() || is_single()) ? 'h3' : 'h2'; ?>>

                <?php if ($is_sponsored) : ?>
                    <span class="c-badge c-badge--sponsored">
                        <?php esc_html_e('Sponsored', 'curato'); ?>
                    </span>
                <?php endif; ?>

                <?php if ($pricing_label !== '') : ?>
                    <span class="c-badge c-badge--pricing c-badge--<?php echo esc_attr($pricing); ?>">
                        <?php echo esc_html($pricing_label); ?>
                    </span>
                <?php endif; ?>

                <?php if (!empty($display_status) && !$is_published) : ?>
                    <span class="c-badge c-badge--status">
                        <?php echo esc_html(ucfirst(get_post_status($post_id))); ?>
                    </span>
                <?php endif; ?>
            </div>

            <?php if ($tagline !== '') : ?>
                <p class="c-launch__tagline"><?php echo esc_html($tagline); ?></p>
            <?php endif; ?>

            <div class="c-launch__meta">
                <?php if ($primary_term) : ?>
                    <span class="c-launch__chip"><?php echo esc_html($primary_term->name); ?></span>
                <?php endif; ?>

                <?php if (!$disable_comments && post_type_supports(get_post_type($post_id), 'comments')) : ?>
                    <span class="c-launch__stat" title="<?php esc_attr_e('Comments', 'curato'); ?>">
                        <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'message']); ?>
                        <?php echo esc_html(Curato\Helpers::format_number($comment_count)); ?>
                    </span>
                <?php endif; ?>

                <?php if (!empty($rating)) : ?>
                    <span class="c-launch__stat" title="<?php esc_attr_e('Rating', 'curato'); ?>">
                        <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'star']); ?>
                        <?php echo esc_html($rating); ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </a>

    <div class="c-launch__aside">
        <?php $edit_url = (is_author() || !empty($show_edit)) ? Curato\Helpers::get_edit_listing_url($post_id) : ''; ?>
        <?php if (!empty($edit_url)) : ?>
            <a href="<?php echo esc_url($edit_url); ?>" class="c-launch__edit" title="<?php esc_attr_e('Edit listing', 'curato'); ?>">
                <?php esc_html_e('Edit', 'curato'); ?>
            </a>
        <?php endif; ?>

        <?php if (!$disable_website_btn && !empty($website)) : ?>
            <a href="<?php echo esc_url(Curato\Helpers::render_external_link($website)); ?>" class="c-launch__visit" target="_blank" <?php echo Curato\Helpers::get_theme_option('disable_nofollow') ? '' : 'rel="nofollow"'; ?> title="<?php esc_attr_e('Visit website', 'curato'); ?>" aria-label="<?php esc_attr_e('Visit website', 'curato'); ?>">
                <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'external-link']); ?>
            </a>
        <?php endif; ?>

        <?php if (!$disable_upvotes) : ?>
            <?php echo $upvotes->get_launch_button('toggle_upvote', 'c-upvote'); ?>
        <?php endif; ?>
    </div>
</article>
