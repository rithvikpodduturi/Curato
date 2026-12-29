<?php
// Cache resource customizer options
$options = [
    'display_as'             => Curato\Helpers::get_theme_option('display_resource_as'),
    'disable_thumbs'         => !Curato\Helpers::is_feature_enabled('thumbs', 'resource', false),
    'disable_website_button' => !Curato\Helpers::is_feature_enabled('website_button', 'resource', false),
    'disable_desc'           => !Curato\Helpers::is_feature_enabled('desc', 'resource', false),
];

$is_sponsored = !empty($is_sponsored) || Curato\Extensions\Launches::is_sponsored(get_the_ID());

if ($options['display_as'] === 'launch') {
    Curato\Helpers::get_template_part('sections/tile-launch', [
        'display_status' => $display_status ?? false,
        'is_sponsored'   => $is_sponsored,
    ]);
    return;
}

// Resource website - custom post meta
$website = Curato\Helpers::get_resource_website(get_the_ID());

// Resource tile classes
$tile_classes = [
    ''           => ['card'],
    'tile'       => ['tile'],
    'card'       => ['card'],
    'card_blank' => ['blank'],
    'card_wide'  => ['wide'],
];

$tile_class = Curato\Helpers::class_name('c-tile', $tile_classes[$options['display_as']]);
if ($is_sponsored) {
    $tile_class .= ' c-tile--sponsored';
}
?>

<div class="<?php echo esc_attr($tile_class); ?>">
    <<?php echo get_post_status() == 'publish' ? 'a href="' . get_the_permalink() . '"' : 'div'; ?> class="c-tile__inner">
        <?php if (!$options['disable_thumbs'] || $options['display_as'] == 'tile') : ?>
            <?php $media_class = Curato\Helpers::class_name('c-media', Curato\Helpers::get_theme_option('resource_image_aspect_ratio')); ?>

            <div class="c-tile__image <?php echo esc_attr($media_class); ?>">
                <?php if (!$options['disable_thumbs'] && has_post_thumbnail()) : ?>
                    <?php the_post_thumbnail('medium_large'); ?>
                <?php endif; ?>

                <?php if ($is_sponsored) : ?>
                    <span class="c-badge c-badge--sponsored c-tile__sponsored-badge">
                        <?php esc_html_e('Sponsored', 'curato'); ?>
                    </span>
                <?php endif; ?>

                <?php if (!empty($display_status) && $options['display_as'] != 'tile') : ?>
                    <span class="c-tile__status c-tile__status--<?php echo esc_attr(get_post_status()); ?>">
                        <?php echo esc_html(ucfirst(get_post_status())); ?>
                    </span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="c-tile__content<?php echo ($options['display_as'] == 'tile' ? ($options['disable_thumbs'] || !has_post_thumbnail() ? ' c-tile__content--primary' : ' c-tile__content--dimmed') : ''); ?>">
            <div class="c-tile__head">
                <<?php echo (is_front_page() || is_single()) ? 'h3' : 'h2'; ?> class="c-tile__title c-heading c-heading--h5">
                    <?php the_title(); ?>

                    <?php if ($is_sponsored && ($options['disable_thumbs'] && $options['display_as'] !== 'tile')) : ?>
                        <span class="c-badge c-badge--sponsored"><?php esc_html_e('Sponsored', 'curato'); ?></span>
                    <?php endif; ?>

                    <?php if (!empty($display_status) && $options['display_as'] == 'tile') : ?>
                        (<?php echo esc_html(ucfirst(get_post_status())); ?>)
                    <?php endif; ?>
                </<?php echo (is_front_page() || is_single()) ? 'h3' : 'h2'; ?>>

                <?php if (!$options['disable_website_button'] && !empty($website)) : ?>
                    <script>
                        function openURL(ev, url) {
                            ev.stopPropagation();
                            ev.preventDefault();

                            var win = window.open(url, '_blank');
                            win.focus();
                        }
                    </script>

                    <div onclick="openURL(event, '<?php echo Curato\Helpers::render_external_link($website); ?>');" class="c-tile__icon" title="<?php esc_attr_e('Visit website', 'curato'); ?>"><?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'external-link']); ?></div>
                <?php endif; ?>

                <?php if (!$options['disable_desc'] && !empty(get_the_excerpt())) : ?>
                    <p class="c-tile__copy"><?php echo esc_html(get_the_excerpt()); ?></p>
                <?php endif; ?>
            </div>

            <?php Curato\Helpers::get_template_part('partials/stats', [
                'class' => 'c-tile__stats',
                'stats' => [
                    'upvotes' => [],
                    'terms' => $options['display_as'] != 'card_wide' ? null : [
                        'term_args' => [
                            'taxonomy'     => Curato\Helpers::get_collection_taxonomy(),
                            'type'         => 'text',
                            'quantity'     => 1,
                            'desktop_only' => true,
                        ],
                    ],
                    'date' => [],
                    'comments' => [],
                    'views' => [],
                    'ratings' => [],
                ],
            ]); ?>
        </div>
    </<?php echo get_post_status() == 'publish' ? 'a' : 'div'; ?>>
</div>
