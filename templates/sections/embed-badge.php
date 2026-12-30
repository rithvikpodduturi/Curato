<?php
/**
 * Reusable Embed Badge + Backlink Verification Card
 *
 * Params:
 * - $post_id (int)
 * - $heading (string, optional)
 * - $subheading (string, optional)
 */
$post_id = isset($post_id) ? absint($post_id) : 0;
if (!$post_id) {
    return;
}

$site_name   = get_bloginfo('name');
$website     = Curato\Helpers::get_resource_website($post_id);
$svg_url     = Curato\Helpers::get_embed_badge_svg_url($post_id);
$embed_html  = Curato\Helpers::get_embed_badge_html($post_id);
$is_verified = get_post_meta($post_id, '_curato_backlink_verified', true) === '1';
$card_title  = !empty($heading) ? $heading : __('Embed your badge', 'curato');
$card_desc   = !empty($subheading)
    ? $subheading
    : sprintf(__('Show visitors your tool is featured on %s and verify your backlink.', 'curato'), $site_name);
?>
<div class="c-embed-card" data-embed-card data-post-id="<?php echo (int) $post_id; ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('curato_verify_backlink')); ?>">
    <div class="c-embed-card__head">
        <div>
            <h2 class="c-embed-card__title">
                <span aria-hidden="true">🔗</span>
                <?php echo esc_html($card_title); ?>
                <?php if ($is_verified) : ?>
                    <span class="c-embed-card__verified" data-verified-pill>✓ <?php esc_html_e('Backlink verified', 'curato'); ?></span>
                <?php endif; ?>
            </h2>
            <p class="c-embed-card__desc"><?php echo esc_html($card_desc); ?></p>
        </div>
    </div>

    <div class="c-embed-card__preview-row">
        <div class="c-embed-card__badge-wrap">
            <img src="<?php echo esc_url($svg_url); ?>" alt="<?php echo esc_attr(sprintf(__('Featured on %s', 'curato'), $site_name)); ?>" width="230" height="54" />
        </div>
        <button type="button" class="c-ds-btn c-ds-btn--outline c-ds-btn--always" data-copy-embed>
            <?php esc_html_e('Copy embed HTML', 'curato'); ?>
        </button>
    </div>

    <pre class="c-embed-card__code"><code data-embed-code><?php echo esc_html($embed_html); ?></code></pre>

    <div class="c-embed-card__verify">
        <input type="url" class="c-submit-form__input" value="<?php echo esc_attr($website); ?>" placeholder="https://yourtool.com" data-verify-url aria-label="<?php esc_attr_e('Website URL to verify backlink', 'curato'); ?>" />
        <button type="button" class="c-ds-btn c-ds-btn--outline c-ds-btn--always" data-verify-backlink>
            <?php esc_html_e('Verify backlink →', 'curato'); ?>
        </button>
    </div>

    <div class="c-embed-card__status" data-verify-status hidden></div>
</div>
