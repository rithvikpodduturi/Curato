<?php
/**
 * Directory Hub Explore Card (with Bookmark icon, Pricing badge, Rating & Upvote)
 */
$pid            = get_the_ID();
$collection_tax = Curato\Helpers::get_collection_taxonomy();
$tagline        = Curato\Extensions\Launches::get_tagline($pid, 110);
$pricing        = Curato\Helpers::get_theme_option('disable_resource_pricing') ? '' : Curato\Extensions\Launches::get_pricing($pid);
$pricing_label  = $pricing ? Curato\Extensions\Launches::get_pricing_label($pricing) : '';
$terms          = get_the_terms($pid, $collection_tax);
$primary_cat    = (!empty($terms) && !is_wp_error($terms)) ? html_entity_decode($terms[0]->name, ENT_QUOTES, 'UTF-8') : '';
$maker          = Curato\Extensions\Launches::get_maker($pid);
$verified       = !empty($maker['verified']);
$initial        = strtoupper(mb_substr(get_the_title($pid), 0, 1));
$upvotes        = new Curato\Extensions\Upvotes($pid);
$rating         = (Curato\Helpers::is_feature_enabled('ratings', 'resource') && Curato\Helpers::is_addon_enabled('ratings'))
    ? Curato\Addons\Ratings\Helpers::get_post_rating($pid)
    : null;
$bookmarks_on   = Curato\Helpers::is_feature_enabled('bookmarks', 'resource') && Curato\Helpers::is_addon_enabled('bookmarks');
$is_featured    = in_array((string) get_post_meta($pid, Curato\Extensions\Launches::META_IS_FEATURED, true), ['1', 'on'], true);
?>
<article class="c-ds-card c-ds-card--media c-explore-card">
    <div class="c-ds-card__media c-explore-card__media">
        <a href="<?php the_permalink(); ?>" class="c-explore-card__media-link" aria-label="<?php echo esc_attr(get_the_title()); ?>">
            <?php if (has_post_thumbnail()) : ?>
                <?php the_post_thumbnail('medium_large'); ?>
            <?php else : ?>
                <span class="c-explore-card__placeholder" aria-hidden="true"><?php echo esc_html($initial); ?></span>
            <?php endif; ?>
        </a>
        <?php if ($bookmarks_on) : ?>
            <?php echo (new Curato\Extensions\Bookmarks($pid))->get_button('toggle_bookmark', 'c-ds-card__bookmark'); ?>
        <?php endif; ?>
    </div>

    <a href="<?php the_permalink(); ?>" class="c-ds-card__link">
        <div class="c-ds-card__body">
            <div class="c-ds-card__row">
                <span class="c-ds-card__icon<?php echo has_post_thumbnail() ? '' : ' c-ds-card__icon--fallback'; ?>">
                    <?php if (has_post_thumbnail()) : ?>
                        <?php the_post_thumbnail('thumbnail'); ?>
                    <?php else : ?>
                        <?php echo esc_html($initial); ?>
                    <?php endif; ?>
                </span>
                <h3 class="c-ds-card__title"><?php the_title(); ?></h3>
                <?php if ($verified) : ?>
                    <span class="c-ds-card__verified" title="<?php esc_attr_e('Verified', 'curato'); ?>">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M12 2l2.4 2.1 3.1-.3.8 3 2.7 1.6-1.1 2.9 1.1 2.9-2.7 1.6-.8 3-3.1-.3L12 22l-2.4-2.1-3.1.3-.8-3L3 15.6l1.1-2.9L3 9.8l2.7-1.6.8-3 3.1.3L12 2zm-1.1 12.6l5-5-1.1-1.1-3.9 3.9-1.8-1.8-1.1 1.1 2.9 2.9z"/></svg>
                    </span>
                <?php endif; ?>
            </div>
            <?php if ($tagline !== '') : ?>
                <p class="c-ds-card__tagline"><?php echo esc_html($tagline); ?></p>
            <?php endif; ?>
        </div>
    </a>

    <div class="c-ds-card__foot">
        <div class="c-explore-card__badges">
            <?php if ($is_featured) : ?>
                <span class="c-explore-pill"><?php esc_html_e('Featured', 'curato'); ?></span>
            <?php endif; ?>
            <?php if ($pricing_label !== '') : ?>
                <span class="c-badge c-badge--pricing c-badge--<?php echo esc_attr($pricing); ?>"><?php echo esc_html($pricing_label); ?></span>
            <?php elseif ($primary_cat !== '') : ?>
                <span class="c-ds-card__cats"><?php echo esc_html($primary_cat); ?></span>
            <?php endif; ?>
        </div>

        <div class="c-explore-card__metrics">
            <?php if (!empty($rating['average']) && !empty($rating['count'])) : ?>
                <span class="c-explore-rating" title="<?php esc_attr_e('Average rating', 'curato'); ?>">
                    <span aria-hidden="true">★</span>
                    <strong><?php echo esc_html(number_format((float) $rating['average'], 1)); ?></strong>
                    <span>(<?php echo (int) $rating['count']; ?>)</span>
                </span>
            <?php endif; ?>

            <?php if (Curato\Helpers::is_feature_enabled('upvotes', 'resource')) : ?>
                <?php echo $upvotes->get_launch_button('toggle_upvote', 'c-upvote c-upvote--compact'); ?>
            <?php endif; ?>
        </div>
    </div>
</article>
