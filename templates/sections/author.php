<?php
$user = get_query_var('author_name')
    ? get_user_by('slug', get_query_var('author_name'))
    : get_userdata((int) get_query_var('author'));

if (empty($user)) {
    return;
}

do_action('curato_author_before', $user->ID);

$user_meta = array_map(function ($a) {
    return $a[0];
}, get_user_meta($user->ID));
$user_socials  = wp_get_user_contact_methods();
$bio           = trim((string) ($user_meta['description'] ?? ''));
$registered    = strtotime($user->user_registered);
$is_own        = is_user_logged_in() && get_current_user_id() === (int) $user->ID;
$members_on    = Curato\Helpers::is_addon_enabled('members');
$edit_url      = $members_on ? Curato\Addons\Members\Helpers::get_page_permalink('profile') : get_edit_profile_url($user->ID);
$dash_url      = $members_on ? Curato\Addons\Members\Helpers::get_page_permalink('dashboard') : '';
$submit_url    = Curato\Helpers::get_submit_page_url();

// Query submitted products, upvoted products, and approved comments
$submitted_query = Curato\Query::get_resources([
    'post_status'    => 'publish',
    'author'         => $user->ID,
    'posts_per_page' => 24,
    'orderby'        => 'date',
    'order'          => 'DESC',
]);

$upvoted_query = Curato\Query::get_resources([
    'post_status'    => 'publish',
    'posts_per_page' => 24,
    'meta_query'     => [
        [
            'key'     => Curato\Extensions\Upvotes::$db_key,
            'value'   => $user->ID,
            'compare' => '=',
        ],
    ],
]);

$comments_list = get_comments([
    'user_id'     => $user->ID,
    'status'      => 'approve',
    'post_status' => 'publish',
    'number'      => 20,
]);

$submitted_count = (int) $submitted_query->found_posts;
$upvoted_count   = (int) $upvoted_query->found_posts;
$comments_count  = is_array($comments_list) ? count($comments_list) : 0;

$upvotes_received = 0;
if ($submitted_query->have_posts()) {
    foreach ($submitted_query->posts as $sub_post) {
        $upvotes_received += (new Curato\Extensions\Upvotes($sub_post->ID))->get_upvote_count();
    }
}

$is_maker = $submitted_count > 0;
$socials_empty = true;
foreach ($user_socials as $social_key => $social_value) {
    if (!empty($user_meta[$social_key])) {
        $socials_empty = false;
        break;
    }
}

$instance_id = 'profile-' . (int) $user->ID;
$default_tab = ($submitted_count > 0 || $upvoted_count === 0) ? 'submitted' : 'upvoted';
?>

<section class="c-ds-section c-ds-section--first" id="author-profile">
    <div class="l-container">
        <div class="c-ph-profile">
            <div class="c-ph-profile__banner" aria-hidden="true"></div>

            <div class="c-ph-profile__inner">
                <div class="c-ph-profile__top">
                    <div class="c-ph-profile__avatar">
                        <?php echo get_avatar($user->ID, 192); ?>
                    </div>

                    <?php if ($is_own) : ?>
                        <div class="c-ph-profile__actions">
                            <?php if (!empty($dash_url)) : ?>
                                <a href="<?php echo esc_url($dash_url); ?>" class="c-ds-btn c-ds-btn--outline c-ds-btn--always">
                                    <?php esc_html_e('Dashboard', 'curato'); ?>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($edit_url)) : ?>
                                <a href="<?php echo esc_url($edit_url); ?>" class="c-ds-btn c-ds-btn--primary c-ds-btn--always">
                                    <?php esc_html_e('Edit Profile', 'curato'); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="c-ph-profile__identity">
                    <div class="c-ph-profile__name-row">
                        <h1 class="c-ph-profile__name">
                            <?php echo esc_html(apply_filters('curato_author_title', $user->display_name)); ?>
                        </h1>
                        <?php if ($is_maker) : ?>
                            <span class="c-badge c-badge--maker">
                                <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'badge-check']); ?>
                                <?php esc_html_e('Maker', 'curato'); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <span class="c-ph-profile__handle">@<?php echo esc_html($user->user_nicename); ?></span>
                </div>

                <?php if ($bio !== '') : ?>
                    <p class="c-ph-profile__bio"><?php echo wp_kses_post($bio); ?></p>
                <?php endif; ?>

                <div class="c-ph-profile__links">
                    <?php if (!empty($user->user_url)) : ?>
                        <a href="<?php echo esc_url($user->user_url); ?>" class="c-ph-profile__link" target="_blank" rel="nofollow noopener">
                            <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'external-link']); ?>
                            <span><?php echo esc_html(preg_replace('#^https?://#', '', untrailingslashit($user->user_url))); ?></span>
                        </a>
                    <?php endif; ?>

                    <span class="c-ph-profile__joined">
                        <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'clock']); ?>
                        <time datetime="<?php echo esc_attr(date('c', $registered)); ?>">
                            <?php printf(esc_html__('Joined %s', 'curato'), esc_html(date_i18n(get_option('date_format'), $registered))); ?>
                        </time>
                    </span>

                    <?php if (!$socials_empty) : ?>
                        <nav class="c-ph-profile__socials c-menu-socials" aria-label="<?php esc_attr_e('Social links', 'curato'); ?>">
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
                </div>

                <div class="c-ph-profile__stats">
                    <div class="c-ph-stat">
                        <strong><?php echo esc_html(Curato\Helpers::format_number($submitted_count)); ?></strong>
                        <span><?php esc_html_e('Products', 'curato'); ?></span>
                    </div>
                    <div class="c-ph-stat">
                        <strong><?php echo esc_html(Curato\Helpers::format_number($upvotes_received)); ?></strong>
                        <span><?php esc_html_e('Upvotes Received', 'curato'); ?></span>
                    </div>
                    <div class="c-ph-stat">
                        <strong><?php echo esc_html(Curato\Helpers::format_number($upvoted_count)); ?></strong>
                        <span><?php esc_html_e('Upvoted', 'curato'); ?></span>
                    </div>
                    <div class="c-ph-stat">
                        <strong><?php echo esc_html(Curato\Helpers::format_number($comments_count)); ?></strong>
                        <span><?php esc_html_e('Comments', 'curato'); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="c-ph-tabs" data-tabs role="tablist">
            <div class="c-ph-tabs__bar c-tabs__title">
                <a href="#<?php echo esc_attr($instance_id); ?>-submitted" class="c-ph-tabs__tab<?php echo $default_tab === 'submitted' ? ' is-active' : ''; ?>" data-tabs-toggle role="tab">
                    <?php esc_html_e('Products', 'curato'); ?>
                    <span class="c-ph-tabs__count"><?php echo (int) $submitted_count; ?></span>
                </a>
                <a href="#<?php echo esc_attr($instance_id); ?>-upvoted" class="c-ph-tabs__tab<?php echo $default_tab === 'upvoted' ? ' is-active' : ''; ?>" data-tabs-toggle role="tab">
                    <?php esc_html_e('Upvoted', 'curato'); ?>
                    <span class="c-ph-tabs__count"><?php echo (int) $upvoted_count; ?></span>
                </a>
                <a href="#<?php echo esc_attr($instance_id); ?>-activity" class="c-ph-tabs__tab" data-tabs-toggle role="tab">
                    <?php esc_html_e('Activity', 'curato'); ?>
                    <span class="c-ph-tabs__count"><?php echo (int) $comments_count; ?></span>
                </a>
            </div>

            <div class="c-tabs__item<?php echo $default_tab === 'submitted' ? ' is-active' : ''; ?>" data-tabs-panel role="tabpanel" id="<?php echo esc_attr($instance_id); ?>-submitted">
                <?php if ($submitted_query->have_posts()) : ?>
                    <div class="c-launch__list">
                        <?php while ($submitted_query->have_posts()) : $submitted_query->the_post(); ?>
                            <?php Curato\Helpers::get_template_part('sections/tile-launch'); ?>
                        <?php endwhile; wp_reset_postdata(); ?>
                    </div>
                <?php else : ?>
                    <div class="c-ph-empty">
                        <p><?php esc_html_e('No products launched yet.', 'curato'); ?></p>
                        <?php if ($is_own && !Curato\Helpers::get_theme_option('disable_submissions')) : ?>
                            <a href="<?php echo esc_url($submit_url); ?>" class="c-ds-btn c-ds-btn--primary c-ds-btn--always">
                                <?php esc_html_e('Submit Your First Product', 'curato'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="c-tabs__item<?php echo $default_tab === 'upvoted' ? ' is-active' : ''; ?>" data-tabs-panel role="tabpanel" id="<?php echo esc_attr($instance_id); ?>-upvoted">
                <?php if ($upvoted_query->have_posts()) : ?>
                    <div class="c-launch__list">
                        <?php while ($upvoted_query->have_posts()) : $upvoted_query->the_post(); ?>
                            <?php Curato\Helpers::get_template_part('sections/tile-launch'); ?>
                        <?php endwhile; wp_reset_postdata(); ?>
                    </div>
                <?php else : ?>
                    <div class="c-ph-empty">
                        <p><?php esc_html_e('No upvoted products yet.', 'curato'); ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="c-tabs__item" data-tabs-panel role="tabpanel" id="<?php echo esc_attr($instance_id); ?>-activity">
                <?php if (!empty($comments_list)) : ?>
                    <div class="c-ph-activity">
                        <?php foreach ($comments_list as $comment_item) : ?>
                            <?php
                            $c_post_id    = (int) $comment_item->comment_post_ID;
                            $c_post_title = get_the_title($c_post_id);
                            $c_link       = get_comment_link($comment_item);
                            $c_date       = get_comment_date(get_option('date_format'), $comment_item);
                            ?>
                            <a href="<?php echo esc_url($c_link); ?>" class="c-ph-activity__item">
                                <div class="c-ph-activity__meta">
                                    <span><?php esc_html_e('Commented on', 'curato'); ?> <strong><?php echo esc_html($c_post_title); ?></strong></span>
                                    <span><?php echo esc_html($c_date); ?></span>
                                </div>
                                <p class="c-ph-activity__body"><?php echo esc_html(wp_trim_words(wp_strip_all_tags($comment_item->comment_content), 28)); ?></p>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?>
                    <div class="c-ph-empty">
                        <p><?php esc_html_e('No comments or activity yet.', 'curato'); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php do_action('curato_author_after', $user->ID); ?>
