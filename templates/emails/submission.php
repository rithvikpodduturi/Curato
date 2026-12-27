<h2><?php echo esc_html($subject); ?></h2>

<p>
    <strong><?php esc_html_e('Title', 'curato'); ?>:</strong><br>
    <?php echo esc_html($post->post_title); ?>
</p>

<?php $plan = get_post_meta($post->ID, Curato\Extensions\Launches::META_SUBMISSION_PLAN, true); ?>
<?php if (!empty($plan)) : ?>
    <p>
        <strong><?php esc_html_e('Selected Plan', 'curato'); ?>:</strong><br>
        <?php echo esc_html(ucfirst($plan)); ?>
    </p>
<?php endif; ?>

<?php $tagline = get_post_meta($post->ID, Curato\Extensions\Launches::META_TAGLINE, true); ?>
<?php if (!empty($tagline)) : ?>
    <p>
        <strong><?php esc_html_e('Tagline', 'curato'); ?>:</strong><br>
        <?php echo esc_html($tagline); ?>
    </p>
<?php endif; ?>

<p>
    <strong><?php esc_html_e('Categories', 'curato'); ?>:</strong><br>
    <?php $terms = get_the_terms($post->ID, Curato\Helpers::get_collection_taxonomy()); ?>
    <?php echo !empty($terms) && !is_wp_error($terms) ? esc_html(implode(', ', array_column($terms, 'name'))) : '—'; ?>
</p>

<p>
    <strong><?php esc_html_e('Website URL', 'curato'); ?>:</strong><br>
    <a href="<?php echo esc_url(Curato\Helpers::render_external_link(Curato\Helpers::get_resource_website($post->ID) ?: '')); ?>" target="_blank"><?php esc_html_e('Visit website', 'curato'); ?></a>
</p>

<?php $maker_name = get_post_meta($post->ID, Curato\Extensions\Launches::META_MAKER_NAME, true); ?>
<?php $pricing = Curato\Extensions\Launches::get_pricing_label(get_post_meta($post->ID, Curato\Extensions\Launches::META_PRICING, true)); ?>
<?php $total_users = get_post_meta($post->ID, Curato\Extensions\Launches::META_TOTAL_USERS, true); ?>
<?php $launched_year = get_post_meta($post->ID, Curato\Extensions\Launches::META_LAUNCHED_YEAR, true); ?>

<?php if ($maker_name || $pricing || $total_users || $launched_year) : ?>
    <p>
        <?php if ($maker_name) : ?><strong><?php esc_html_e('Founder', 'curato'); ?>:</strong> <?php echo esc_html($maker_name); ?><br><?php endif; ?>
        <?php if ($pricing) : ?><strong><?php esc_html_e('Pricing', 'curato'); ?>:</strong> <?php echo esc_html($pricing); ?><br><?php endif; ?>
        <?php if ($total_users) : ?><strong><?php esc_html_e('Total users', 'curato'); ?>:</strong> <?php echo esc_html($total_users); ?><br><?php endif; ?>
        <?php if ($launched_year) : ?><strong><?php esc_html_e('Launched', 'curato'); ?>:</strong> <?php echo esc_html($launched_year); ?><?php endif; ?>
    </p>
<?php endif; ?>

<?php if (!empty($submitter)) : ?>
    <p>
        <strong><?php esc_html_e('Submitter', 'curato'); ?>:</strong><br>
        <?php echo esc_html($submitter); ?>
    </p>
<?php endif; ?>

<?php if (!empty($post->post_excerpt)) : ?>
    <p>
        <strong><?php esc_html_e('Short description', 'curato'); ?>:</strong><br>
        <?php echo esc_html($post->post_excerpt); ?>
    </p>
<?php endif; ?>

<?php if (!empty($post->post_content)) : ?>
    <p>
        <strong><?php esc_html_e('Content', 'curato'); ?>:</strong><br>
        <?php echo wp_kses_post($post->post_content); ?>
    </p>
<?php endif; ?>

<p>
    <a href="<?php echo esc_url(admin_url('post.php?post=' . $post->ID . '&action=edit')); ?>"><strong>&raquo; <?php esc_html_e('Review submission', 'curato'); ?></strong></a>
</p>
