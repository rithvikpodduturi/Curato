<?php if (!empty(Curato\Helpers::get_theme_option('submit_page'))) : ?>
    <a href="<?php echo esc_url(get_permalink(Curato\Helpers::get_theme_option('submit_page'))); ?>" class="<?php echo esc_attr(!empty($class) ? $class : ''); ?>">
        <?php esc_html_e('Submit', 'curato'); ?>
    </a>
<?php else : ?>
    <button type="button" data-popup="#submit" class="<?php echo esc_attr(!empty($class) ? $class : ''); ?>">
        <?php esc_html_e('Submit', 'curato'); ?>
    </button>
<?php endif; ?>
