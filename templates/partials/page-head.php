<header class="c-page-head<?php echo Curato\Helpers::get_theme_option('sticky_header', true) ? ' is-sticky' : ''; ?>">
    <div class="l-container">
        <div class="c-page-head__inner">
            <?php $logo = Curato\Helpers::get_theme_option('logo'); ?>

            <<?php echo is_front_page() ? 'h1' : 'div'; ?> class="c-page-head__logo">
                <a href="<?php echo esc_url(home_url('/', 'relative')); ?>" rel="index" class="c-page-head__brand">
                    <?php if ($logo) : ?>
                        <span class="u-hidden-visually"><?php bloginfo('name'); ?></span>
                        <img src="<?php echo esc_url($logo); ?>" alt="" width="24" height="24" />
                    <?php else : ?>
                        <span class="c-page-head__mark" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none">
                                <rect x="3" y="9" width="3.5" height="9" rx="1.5" fill="currentColor" opacity="0.55"/>
                                <rect x="10" y="5" width="3.5" height="13" rx="1.5" fill="currentColor" opacity="0.8"/>
                                <rect x="17" y="7" width="3.5" height="11" rx="1.5" fill="currentColor"/>
                            </svg>
                        </span>
                        <span class="c-page-head__wordmark"><?php bloginfo('name'); ?></span>
                    <?php endif; ?>
                </a>
            </<?php echo is_front_page() ? 'h1' : 'div'; ?>>

            <?php if (has_nav_menu('nav-primary')) : ?>
                <nav class="c-page-head__menu c-menu-primary u-visible-lg-block">
                    <?php wp_nav_menu([
                        'theme_location' => 'nav-primary',
                        'container'      => '',
                    ]); ?>
                </nav>
            <?php endif; ?>

            <div class="c-page-head__cta">
                <?php if (!Curato\Helpers::get_theme_option('disable_search')) : ?>
                    <form action="<?php echo esc_url(home_url('/', 'relative')); ?>" method="get" class="c-head-search u-visible-lg-flex" role="search">
                        <svg class="c-head-search__icon" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                        </svg>
                        <input type="text" name="s" class="c-head-search__input" placeholder="<?php esc_attr_e('Search...', 'curato'); ?>" value="<?php echo esc_attr(get_search_query()); ?>" data-curato-search-input />
                        <kbd class="c-head-search__kbd" aria-hidden="true">Ctrl K</kbd>
                    </form>

                    <button class="c-page-head__icon u-hidden-lg" data-panel="search" aria-label="<?php esc_attr_e('Search', 'curato'); ?>">
                        <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'search', 'size' => 'lg']); ?>
                    </button>
                <?php endif; ?>

                <?php if (is_user_logged_in() && Curato\Helpers::is_addon_enabled('members') && Curato\Helpers::is_addon_enabled('bookmarks') && !Curato\Helpers::get_theme_option('disable_resource_bookmarks')) : ?>
                    <a href="<?php echo esc_url(add_query_arg('tab', 'bookmarked', Curato\Addons\Members\Helpers::get_page_permalink('dashboard'))); ?>" class="c-head-saved u-visible-lg-inline-flex" title="<?php esc_attr_e('Saved tools', 'curato'); ?>" aria-label="<?php esc_attr_e('Saved tools', 'curato'); ?>">
                        <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'bookmark', 'size' => 'sm']); ?>
                        <span><?php esc_html_e('Saved', 'curato'); ?></span>
                    </a>
                <?php endif; ?>

                <button type="button" class="c-theme-toggle" data-theme-toggle aria-label="<?php esc_attr_e('Toggle light/dark mode', 'curato'); ?>" title="<?php esc_attr_e('Toggle theme', 'curato'); ?>">
                    <svg class="c-theme-toggle__sun" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2m-7.07-14.07 1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2m-15.66 6.66 1.41-1.41m11.32-11.32 1.41-1.41"/>
                    </svg>
                    <svg class="c-theme-toggle__moon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                    </svg>
                </button>

                <?php if (Curato\Helpers::is_addon_enabled('members')) : ?>
                    <?php if (is_user_logged_in()) : ?>
                        <?php $current_user = wp_get_current_user(); ?>

                        <div class="c-menu-toolbox u-dropdown__trigger">
                            <button class="c-menu-toolbox__dropdown" data-dropdown="click">
                                <div class="u-avatar">
                                    <?php echo get_avatar($current_user->ID, 64); ?>
                                </div>

                                <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'chevron-down', 'size' => 'sm']); ?>
                            </button>

                            <ul class="u-dropdown u-dropdown--<?php echo esc_attr(Curato\Helpers::get_theme_option('dropdown_theme')); ?>">
                                <li class="u-dropdown__item"><a href="<?php echo esc_url(Curato\Addons\Members\Helpers::get_page_permalink('dashboard')); ?>" class="u-dropdown__link"><?php esc_html_e('Dashboard', 'curato'); ?></a></li>
                                <?php if (apply_filters('curato_enable_user_profiles', true)) : ?>
                                    <li class="u-dropdown__item"><a href="<?php echo esc_url(get_author_posts_url($current_user->ID)); ?>" class="u-dropdown__link"><?php esc_html_e('Profile', 'curato'); ?></a></li>
                                <?php endif; ?>
                                <li class="u-dropdown__item"><a href="<?php echo esc_url(Curato\Addons\Members\Helpers::get_page_permalink('profile')); ?>" class="u-dropdown__link"><?php esc_html_e('Edit Profile', 'curato'); ?></a></li>
                                <li class="u-dropdown__item"><?php Curato\Helpers::get_template_part('partials/submit-button', ['class' => 'u-dropdown__link']); ?></li>
                                <li class="u-dropdown__item"><a href="<?php echo esc_url(wp_logout_url()); ?>" class="u-dropdown__link"><?php esc_html_e('Logout', 'curato'); ?></a></li>
                            </ul>
                        </div>

                        <?php if (!Curato\Helpers::get_theme_option('disable_submissions')) : ?>
                            <?php Curato\Helpers::get_template_part('partials/submit-button', ['class' => 'c-ds-btn c-ds-btn--primary u-visible-lg-inline-flex']); ?>
                        <?php endif; ?>
                    <?php else : ?>
                        <a href="<?php echo esc_url(Curato\Addons\Members\Helpers::get_page_permalink('login')); ?>" class="c-ds-btn c-ds-btn--outline u-visible-lg-inline-flex">
                            <?php esc_html_e('Sign in', 'curato'); ?>
                        </a>

                        <?php if (!Curato\Helpers::get_theme_option('disable_submissions')) : ?>
                            <?php Curato\Helpers::get_template_part('partials/submit-button', ['class' => 'c-ds-btn c-ds-btn--primary u-visible-lg-inline-flex']); ?>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php else : ?>
                    <?php if (!Curato\Helpers::get_theme_option('disable_submissions')) : ?>
                        <?php Curato\Helpers::get_template_part('partials/submit-button', ['class' => 'c-ds-btn c-ds-btn--primary u-visible-lg-inline-flex']); ?>
                    <?php endif; ?>
                <?php endif; ?>

                <button class="c-page-head__icon u-hamburger u-hidden-lg" data-panel="nav">
                    <span></span>
                </button>
            </div>

            <?php if (!Curato\Helpers::get_theme_option('disable_search')) : ?>
                <div class="c-page-head__search">
                    <button type="button" data-panel="search">
                        <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'close', 'size' => 'lg']); ?>
                        <span class="u-hidden-visually"><?php esc_html_e('Close', 'curato'); ?></span>
                    </button>

                    <?php Curato\Helpers::get_template_part('partials/search-form', ['default' => true]); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php Curato\Helpers::get_template_part('partials/page-overlay'); ?>
</header>
