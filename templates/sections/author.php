<?php
$user = get_query_var('author_name')
    ? get_user_by('slug', get_query_var('author_name'))
    : get_userdata((int) get_query_var('author'));
?>

<?php if (!empty($user)) : ?>
    <?php do_action('curato_author_before', $user->ID); ?>

    <?php
    $user_meta = array_map(function ($a) {
        return $a[0];
    }, get_user_meta($user->ID));
    $user_socials  = wp_get_user_contact_methods();
    $bio           = trim((string) ($user_meta['description'] ?? ''));
    $registered    = strtotime($user->user_registered);
    $is_own        = is_user_logged_in() && get_current_user_id() === (int) $user->ID;
    $edit_url      = Curato\Helpers::is_addon_enabled('members') ? Curato\Addons\Members\Helpers::get_page_permalink('profile') : get_edit_profile_url($user->ID);
    $socials_empty = true;

    foreach ($user_socials as $social_key => $social_value) {
        if (!empty($user_meta[$social_key])) {
            $socials_empty = false;
            break;
        }
    }
    ?>

    <section class="c-ds-section c-ds-section--first" id="author-profile">
        <div class="l-container">
            <div class="c-profile-card">
                <div class="c-profile">
                    <div class="c-profile__avatar">
                        <?php echo get_avatar($user->ID, 128); ?>
                    </div>

                    <div class="c-profile__content">
                        <div class="c-profile__head">
                            <h1 class="c-profile__name">
                                <?php echo esc_html(apply_filters('curato_author_title', $user->display_name)); ?>
                            </h1>

                            <?php if ($is_own && !empty($edit_url)) : ?>
                                <a href="<?php echo esc_url($edit_url); ?>" class="c-ds-btn c-ds-btn--outline c-ds-btn--always">
                                    <?php esc_html_e('Edit Profile', 'curato'); ?>
                                </a>
                            <?php endif; ?>
                        </div>

                        <?php if ($bio !== '' || !empty($user->user_url)) : ?>
                            <div class="c-profile__description">
                                <?php if ($bio !== '') : ?>
                                    <p><?php echo wp_kses_post($bio); ?></p>
                                <?php endif; ?>
                                <?php if (!empty($user->user_url)) : ?>
                                    <p class="c-profile__website">
                                        <a href="<?php echo esc_url($user->user_url); ?>" target="_blank" rel="nofollow noopener">
                                            <?php echo esc_html(preg_replace('#^https?://#', '', untrailingslashit($user->user_url))); ?> ↗
                                        </a>
                                    </p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="c-profile__meta">
                            <?php if (!$socials_empty) : ?>
                                <nav class="c-profile__socials c-menu-socials">
                                    <ul class="c-menu-socials__list">
                                        <?php foreach ($user_socials as $social_key => $social_value) : ?>
                                            <?php if (!empty($user_meta[$social_key])) : ?>
                                                <li class="c-menu-socials__item">
                                                    <a href="<?php echo esc_url($user_meta[$social_key]); ?>" class="c-menu-socials__link" title="<?php echo esc_attr($social_value); ?>" target="_blank" rel="nofollow noopener">
                                                        <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'social-' . $social_key]); ?>
                                                        <span class="u-hidden-visually"><?php echo esc_html($social_value); ?></span>
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </ul>
                                </nav>
                            <?php endif; ?>

                            <ul class="c-profile__stats c-stats">
                                <?php do_action('curato_user_profile_stats_before', $user->ID); ?>

                                <li class="c-stats__item">
                                    <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'clock']); ?>
                                    <time datetime="<?php echo esc_attr(date('c', $registered)); ?>">
                                        <?php printf(esc_html__('Joined %s', 'curato'), esc_html(date_i18n(get_option('date_format'), $registered))); ?>
                                    </time>
                                </li>

                                <?php do_action('curato_user_profile_stats_after', $user->ID); ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php do_action('curato_author_after', $user->ID); ?>
<?php endif; ?>
