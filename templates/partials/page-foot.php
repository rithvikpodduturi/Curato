<footer class="c-page-foot l-section l-section--compact">
    <div class="l-container">
        <div class="c-page-foot__inner">
            <p class="c-page-foot__copy">
                <?php echo do_shortcode(wp_kses_post(Curato\Helpers::get_theme_option('copyright_text'))); ?>
            </p>

            <?php if (!Curato\Helpers::get_theme_option('disable_credits')) : ?>
                <a href="<?php echo esc_url(Curato\Helpers::render_external_link('https://github.com/rithvikpodduturi/Curato', true)); ?>" class="c-page-foot__credits" target="_blank" title="<?php esc_attr_e('Curato WordPress Theme', 'curato'); ?>">
                    <?php esc_html_e('Made with Curato', 'curato'); ?>
                    <?php echo Curato\Helpers::get_svg_content(Curato\Assets::asset_path('images/logo.svg')); ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</footer>