<?php
$submit_url = Curato\Helpers::get_submit_page_url();
?>
<a href="<?php echo esc_url($submit_url); ?>" class="<?php echo esc_attr(!empty($class) ? $class : ''); ?>">
    <?php esc_html_e('Submit', 'curato'); ?>
</a>
