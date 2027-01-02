<?php
/**
 * Ad & Affiliate Slot Card
 *
 * Params:
 * - $slot (string) feed|sidebar|single
 * - $config (array)
 */
if (empty($config) || empty($slot)) {
    return;
}

$custom_html = trim((string) ($config['html'] ?? ''));
$click_url   = Curato\Extensions\Ads::get_click_url($slot);
$badge       = trim((string) ($config['badge'] ?? ''));
$title       = trim((string) ($config['title'] ?? ''));
$desc        = trim((string) ($config['description'] ?? ''));
$cta         = trim((string) ($config['cta'] ?? __('Learn more →', 'curato')));
$image       = trim((string) ($config['image'] ?? ''));
?>

<aside class="c-ad-slot c-ad-slot--<?php echo esc_attr($slot); ?>" aria-label="<?php echo esc_attr($badge ?: __('Sponsored', 'curato')); ?>">
    <?php if ($custom_html !== '') : ?>
        <div class="c-ad-slot__custom">
            <?php echo $custom_html; ?>
        </div>
    <?php else : ?>
        <a href="<?php echo esc_url($click_url); ?>" class="c-ad-slot__link" target="_blank" rel="sponsored noopener">
            <?php if ($image !== '') : ?>
                <span class="c-ad-slot__media">
                    <img src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($title); ?>" loading="lazy" />
                </span>
            <?php endif; ?>

            <span class="c-ad-slot__body">
                <span class="c-ad-slot__top">
                    <?php if ($badge !== '') : ?>
                        <span class="c-badge c-badge--sponsored"><?php echo esc_html($badge); ?></span>
                    <?php endif; ?>
                    <strong class="c-ad-slot__title"><?php echo esc_html($title); ?></strong>
                </span>
                <?php if ($desc !== '') : ?>
                    <span class="c-ad-slot__desc"><?php echo esc_html($desc); ?></span>
                <?php endif; ?>
            </span>

            <?php if ($cta !== '') : ?>
                <span class="c-ad-slot__cta"><?php echo esc_html($cta); ?></span>
            <?php endif; ?>
        </a>
    <?php endif; ?>
</aside>
