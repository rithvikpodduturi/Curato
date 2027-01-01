<?php
/**
 * Dedicated 2-column product submission & edit page template
 * (inspired by modern SaaS directory submission flows; no popup modal)
 */
$action          = 'submit_resource';
$required_fields = apply_filters('curato_submission_required_fields', ['name', 'collection', 'website']);
$user            = wp_get_current_user();
$heading         = !empty($title) ? $title : Curato\Helpers::get_theme_option('submit_heading', __('Submit your tool', 'curato'));
$subtitle        = Curato\Helpers::get_theme_option('submit_tagline', __('Submit your product to get discovered by builders, collect upvotes, and boost visibility across the directory.', 'curato'));
$guest_allowed   = (bool) Curato\Helpers::get_theme_option('allow_guest_submissions', false);
$collection_tax  = Curato\Helpers::get_collection_taxonomy();
$categories      = get_terms([
    'taxonomy'   => $collection_tax,
    'hide_empty' => false,
    'orderby'    => 'name',
]);
$categories = is_wp_error($categories) ? [] : $categories;

$edit_post_id       = isset($_GET['edit']) ? absint($_GET['edit']) : 0;
$is_edit            = ($edit_post_id > 0);
$edit_denied        = false;
$edit_post          = null;
$val_name           = '';
$val_website        = '';
$val_tagline        = '';
$val_excerpt        = '';
$val_content        = '';
$val_collections    = [];
$val_total_users    = '';
$val_maker_name     = '';
$val_pricing        = '';
$val_launched_year  = '';
$existing_thumb_url = '';

if ($is_edit) {
    if (is_user_logged_in() && Curato\Helpers::can_user_edit_listing($edit_post_id)) {
        $edit_post         = get_post($edit_post_id);
        $val_name          = $edit_post->post_title;
        $val_website       = Curato\Helpers::get_resource_website($edit_post_id);
        $val_tagline       = (string) get_post_meta($edit_post_id, Curato\Extensions\Launches::META_TAGLINE, true);
        $val_excerpt       = (string) $edit_post->post_excerpt;
        $val_content       = (string) $edit_post->post_content;
        $terms             = wp_get_post_terms($edit_post_id, $collection_tax, ['fields' => 'ids']);
        $val_collections   = (!is_wp_error($terms) && is_array($terms)) ? array_map('intval', $terms) : [];
        $val_total_users   = (string) get_post_meta($edit_post_id, Curato\Extensions\Launches::META_TOTAL_USERS, true);
        $val_maker_name    = (string) get_post_meta($edit_post_id, Curato\Extensions\Launches::META_MAKER_NAME, true);
        $val_pricing       = (string) get_post_meta($edit_post_id, Curato\Extensions\Launches::META_PRICING, true);
        $val_launched_year = (string) get_post_meta($edit_post_id, Curato\Extensions\Launches::META_LAUNCHED_YEAR, true);
        $existing_thumb_url = has_post_thumbnail($edit_post_id) ? (string) get_the_post_thumbnail_url($edit_post_id, 'medium_large') : '';
        $heading           = sprintf(__('Edit "%s"', 'curato'), $edit_post->post_title);
        $subtitle          = __('Update your listing details, links, categories, or preview image below.', 'curato');
    } elseif (is_user_logged_in()) {
        $edit_denied = true;
        $heading     = __('Edit listing', 'curato');
        $subtitle    = '';
    }
}

// Sidebar stats: use Customizer overrides if set, otherwise show real live directory counts
$stat_1_value = Curato\Helpers::get_theme_option('submit_stat_1_value', '');
$stat_1_label = Curato\Helpers::get_theme_option('submit_stat_1_label', '');
$stat_2_value = Curato\Helpers::get_theme_option('submit_stat_2_value', '');
$stat_2_label = Curato\Helpers::get_theme_option('submit_stat_2_label', '');
$stat_source  = Curato\Helpers::get_theme_option('submit_stat_source', '');

if ($stat_1_value === '' && $stat_2_value === '') {
    $cpt_counts   = wp_count_posts(Curato\Helpers::get_resource_post_type());
    $pub_count    = isset($cpt_counts->publish) ? (int) $cpt_counts->publish : 0;
    $tax_count    = wp_count_terms(['taxonomy' => $collection_tax, 'hide_empty' => false]);
    $tax_count    = is_wp_error($tax_count) ? 0 : (int) $tax_count;
    $stat_1_value = number_format_i18n($pub_count);
    $stat_1_label = __('Published listings', 'curato');
    $stat_2_value = number_format_i18n($tax_count);
    $stat_2_label = __('Categories', 'curato');
}

$finish_post_id = isset($_GET['finish']) ? absint($_GET['finish']) : 0;
if ($finish_post_id > 0 && get_post_type($finish_post_id) === Curato\Helpers::get_resource_post_type()) :
    $can_view_finish = is_user_logged_in()
        ? Curato\Helpers::can_user_edit_listing($finish_post_id)
        : (bool) Curato\Helpers::get_theme_option('allow_guest_submissions', false);

    if ($can_view_finish) :
        $f_post       = get_post($finish_post_id);
        $f_website    = Curato\Helpers::get_resource_website($finish_post_id);
        $f_domain     = $f_website ? preg_replace('#^https?://(www\.)?#i', '', rtrim((string) $f_website, '/')) : '';
        $f_domain     = $f_domain ? explode('/', $f_domain)[0] : '';
        $f_status     = get_post_status($finish_post_id);
        $f_status_lbl = $f_status === 'publish' ? __('Published', 'curato') : __('Pending Review', 'curato');
        $f_initial    = strtoupper(mb_substr($f_post->post_title, 0, 1));
        $tier_1_url   = trim((string) get_option('curato_tier_1_url', ''));
        $tier_1_title = trim((string) get_option('curato_tier_1_title', '')) ?: __('Featured Launch', 'curato');
        $tier_1_price = trim((string) get_option('curato_tier_1_price', '')) ?: '$149';
        $tier_1_desc  = trim((string) get_option('curato_tier_1_desc', '')) ?: __('Priority editorial review, Featured badge, and homepage spotlight visibility.', 'curato');
        $tier_2_url   = trim((string) get_option('curato_tier_2_url', ''));
        $tier_2_title = trim((string) get_option('curato_tier_2_title', '')) ?: __('In-Depth Review + Blog Feature', 'curato');
        $tier_2_price = trim((string) get_option('curato_tier_2_price', '')) ?: '$349';
        $tier_2_desc  = trim((string) get_option('curato_tier_2_desc', '')) ?: __('Everything in Featured Launch plus a dedicated review article and pinned category placement.', 'curato');
        $has_tiers    = ($tier_1_url !== '' || $tier_2_url !== '');
        ?>
        <div class="c-finish">
            <div class="c-finish__grid<?php echo $has_tiers ? '' : ' c-finish__grid--single'; ?>">
                <div class="c-finish__summary">
                    <div class="c-finish__tool">
                        <span class="c-finish__icon">
                            <?php if (has_post_thumbnail($finish_post_id)) : ?>
                                <?php echo get_the_post_thumbnail($finish_post_id, 'thumbnail'); ?>
                            <?php else : ?>
                                <?php echo esc_html($f_initial); ?>
                            <?php endif; ?>
                        </span>
                        <div>
                            <strong class="c-finish__tool-name"><?php echo esc_html($f_post->post_title); ?></strong>
                            <?php if ($f_domain !== '') : ?>
                                <span class="c-finish__tool-domain"><?php echo esc_html($f_domain); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <h1 class="c-finish__title"><?php esc_html_e('Finish your listing.', 'curato'); ?></h1>
                    <p class="c-finish__lead">
                        <?php esc_html_e('Your tool has been submitted. Grab your embed badge below to verify your backlink or manage your listing anytime.', 'curato'); ?>
                    </p>

                    <div class="c-finish__status-row">
                        <span class="c-finish__status-pill"><?php printf(esc_html__('Status: %s', 'curato'), esc_html($f_status_lbl)); ?></span>
                        <?php if ($f_status === 'publish') : ?>
                            <a href="<?php echo esc_url(get_permalink($finish_post_id)); ?>" class="c-ds-btn c-ds-btn--outline c-ds-btn--always"><?php esc_html_e('View Listing →', 'curato'); ?></a>
                        <?php endif; ?>
                        <?php if (Curato\Helpers::can_user_edit_listing($finish_post_id)) : ?>
                            <a href="<?php echo esc_url(Curato\Helpers::get_edit_listing_url($finish_post_id)); ?>" class="c-ds-btn c-ds-btn--outline c-ds-btn--always"><?php esc_html_e('Edit Listing', 'curato'); ?></a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($has_tiers) : ?>
                    <div class="c-finish__tiers">
                        <?php if ($tier_1_url !== '') : ?>
                            <div class="c-tier-card">
                                <h2 class="c-tier-card__title"><?php echo esc_html($tier_1_title); ?></h2>
                                <div class="c-tier-card__price"><?php echo esc_html($tier_1_price); ?> <span>USD</span></div>
                                <p class="c-tier-card__desc"><?php echo esc_html($tier_1_desc); ?></p>
                                <a href="<?php echo esc_url(add_query_arg('client_reference_id', $finish_post_id, $tier_1_url)); ?>" target="_blank" rel="noopener" class="c-ds-btn c-ds-btn--outline c-ds-btn--always c-tier-card__btn">
                                    <?php printf(esc_html__('Get %s →', 'curato'), esc_html($tier_1_title)); ?>
                                </a>
                            </div>
                        <?php endif; ?>

                        <?php if ($tier_2_url !== '') : ?>
                            <div class="c-tier-card c-tier-card--featured">
                                <h2 class="c-tier-card__title"><?php echo esc_html($tier_2_title); ?></h2>
                                <div class="c-tier-card__price"><?php echo esc_html($tier_2_price); ?> <span>USD</span></div>
                                <p class="c-tier-card__desc"><?php echo esc_html($tier_2_desc); ?></p>
                                <a href="<?php echo esc_url(add_query_arg('client_reference_id', $finish_post_id, $tier_2_url)); ?>" target="_blank" rel="noopener" class="c-ds-btn c-ds-btn--primary c-ds-btn--always c-tier-card__btn">
                                    <?php printf(esc_html__('Get %s →', 'curato'), esc_html($tier_2_title)); ?>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php Curato\Helpers::get_template_part('sections/embed-badge', [
                'post_id'    => $finish_post_id,
                'heading'    => __('Prefer a free listing?', 'curato'),
                'subheading' => sprintf(__('Keep a link to %s on your website and verify your backlink below.', 'curato'), get_bloginfo('name')),
            ]); ?>
        </div>
        <?php
        return;
    endif;
endif;
?>

<div class="c-submit-page" data-submit-page>
    <div class="c-submit-page__main">
        <header class="c-submit-page__head">
            <h1 class="c-submit-page__title c-heading c-heading--h1"><?php echo esc_html($heading); ?></h1>
            <?php if (!empty($subtitle)) : ?>
                <p class="c-submit-page__subtitle"><?php echo esc_html($subtitle); ?></p>
            <?php endif; ?>
        </header>

        <?php if (!is_user_logged_in() && (!$guest_allowed || $is_edit)) : ?>
            <?php
            $redirect_url = $is_edit ? add_query_arg('edit', $edit_post_id, get_permalink() ?: home_url('/')) : (get_permalink() ?: home_url('/'));
            $login_url = Curato\Helpers::is_addon_enabled('members')
                ? Curato\Addons\Members\Helpers::get_page_permalink('login', wp_login_url($redirect_url))
                : wp_login_url($redirect_url);
            $register_url = '';
            if (Curato\Helpers::is_addon_enabled('members') && Curato\Addons\Members\Helpers::get_page_id('register')) {
                $register_url = Curato\Addons\Members\Helpers::get_page_permalink('register');
            } elseif (get_option('users_can_register')) {
                $register_url = wp_registration_url();
            }
            ?>
            <div class="c-submit-page__auth">
                <h2 class="c-heading c-heading--h4"><?php echo $is_edit ? esc_html__('Sign in to edit your listing', 'curato') : esc_html__('Sign in to submit your product', 'curato'); ?></h2>
                <p><?php esc_html_e('Creating a free account takes seconds and helps keep the directory free of spam.', 'curato'); ?></p>
                <div class="c-submit-page__auth-actions">
                    <a href="<?php echo esc_url($login_url); ?>" class="c-button c-button--primary"><?php esc_html_e('Sign in', 'curato'); ?></a>
                    <?php if (!empty($register_url)) : ?>
                        <a href="<?php echo esc_url($register_url); ?>" class="c-button c-button--primary-outline"><?php esc_html_e('Create account', 'curato'); ?></a>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif ($edit_denied) : ?>
            <div class="c-submit-page__auth">
                <h2 class="c-heading c-heading--h4"><?php esc_html_e('Permission required', 'curato'); ?></h2>
                <p><?php esc_html_e('You can only edit listings that you submitted.', 'curato'); ?></p>
                <div class="c-submit-page__auth-actions">
                    <a href="<?php echo esc_url(home_url('/')); ?>" class="c-button c-button--primary"><?php esc_html_e('Back to directory', 'curato'); ?></a>
                </div>
            </div>
        <?php else : ?>
            <form action="#" class="c-submit-form u-loader" novalidate data-validate data-action="<?php echo esc_attr($action); ?>" data-action-event="submit" data-submit-form>
                <div class="c-form__message c-submit-form__message c-content c-content--type" data-action-message="<?php echo esc_attr($action); ?>" style="display:none;"></div>

                <input type="hidden" name="filter" value="">
                <?php if ($is_edit) : ?>
                    <input type="hidden" name="edit_post_id" value="<?php echo (int) $edit_post_id; ?>">
                <?php endif; ?>
                <?php wp_nonce_field($action, 'nonce', false); ?>
                <?php if (is_user_logged_in()) : ?>
                    <input type="hidden" name="submitter_name" value="<?php echo esc_attr($user->display_name); ?>">
                    <input type="hidden" name="submitter_email" value="<?php echo esc_attr($user->user_email); ?>">
                <?php endif; ?>

                <div class="c-submit-form__fields" data-action-element="<?php echo esc_attr($action); ?>">
                    <!-- Row 1: Tool name + Website URL -->
                    <div class="c-submit-form__row">
                        <div class="c-submit-form__field">
                            <label class="c-submit-form__label" for="submit-name"><?php esc_html_e('Tool name', 'curato'); ?></label>
                            <input type="text" id="submit-name" name="name" value="<?php echo esc_attr($val_name); ?>" placeholder="<?php esc_attr_e('PostHog', 'curato'); ?>" class="c-submit-form__input" required>
                        </div>

                        <div class="c-submit-form__field">
                            <label class="c-submit-form__label" for="submit-website"><?php esc_html_e('Website URL', 'curato'); ?></label>
                            <input type="url" id="submit-website" name="website" value="<?php echo esc_attr($val_website); ?>" placeholder="<?php esc_attr_e('https://example.com', 'curato'); ?>" class="c-submit-form__input" required>
                        </div>
                    </div>

                    <!-- Row 2: Tagline -->
                    <div class="c-submit-form__field">
                        <div class="c-submit-form__label-row">
                            <label class="c-submit-form__label" for="submit-tagline"><?php esc_html_e('Tagline', 'curato'); ?></label>
                            <span class="c-submit-form__hint" data-char-count="submit-tagline" data-hint="<?php esc_attr_e('70-80 chars', 'curato'); ?>"><?php esc_html_e('70-80 chars', 'curato'); ?></span>
                        </div>
                        <input type="text" id="submit-tagline" name="tagline" value="<?php echo esc_attr($val_tagline); ?>" maxlength="100" placeholder="<?php esc_attr_e('The product OS for developers', 'curato'); ?>" class="c-submit-form__input">
                    </div>

                    <!-- Row 3: Short description (excerpt) -->
                    <div class="c-submit-form__field">
                        <div class="c-submit-form__label-row">
                            <label class="c-submit-form__label" for="submit-excerpt"><?php esc_html_e('Description', 'curato'); ?></label>
                            <span class="c-submit-form__hint" data-char-count="submit-excerpt" data-hint="<?php esc_attr_e('140-160 chars', 'curato'); ?>"><?php esc_html_e('140-160 chars', 'curato'); ?></span>
                        </div>
                        <textarea id="submit-excerpt" name="excerpt" rows="2" maxlength="240" placeholder="<?php esc_attr_e('A short summary of what your tool does and who it’s for.', 'curato'); ?>" class="c-submit-form__input c-submit-form__textarea"><?php echo esc_textarea($val_excerpt); ?></textarea>
                    </div>

                    <!-- Row 4: Full Content with lightweight rich-text toolbar -->
                    <div class="c-submit-form__field">
                        <div class="c-submit-form__label-row">
                            <label class="c-submit-form__label" for="submit-content-editor"><?php esc_html_e('Content', 'curato'); ?></label>
                            <span class="c-submit-form__hint" data-word-count="submit-content-editor" data-hint="<?php esc_attr_e('Optional', 'curato'); ?>"><?php esc_html_e('Optional', 'curato'); ?></span>
                        </div>
                        <div class="c-rte" data-rte>
                            <div class="c-rte__toolbar" role="toolbar" aria-label="<?php esc_attr_e('Formatting toolbar', 'curato'); ?>">
                                <button type="button" class="c-rte__btn" data-cmd="bold" title="<?php esc_attr_e('Bold', 'curato'); ?>"><strong>B</strong></button>
                                <button type="button" class="c-rte__btn" data-cmd="italic" title="<?php esc_attr_e('Italic', 'curato'); ?>"><em>I</em></button>
                                <button type="button" class="c-rte__btn" data-cmd="strikeThrough" title="<?php esc_attr_e('Strikethrough', 'curato'); ?>"><s>S</s></button>
                                <span class="c-rte__sep"></span>
                                <button type="button" class="c-rte__btn" data-block="H2" title="<?php esc_attr_e('Heading 2', 'curato'); ?>">H2</button>
                                <button type="button" class="c-rte__btn" data-block="H3" title="<?php esc_attr_e('Heading 3', 'curato'); ?>">H3</button>
                                <button type="button" class="c-rte__btn" data-block="H4" title="<?php esc_attr_e('Heading 4', 'curato'); ?>">H4</button>
                                <span class="c-rte__sep"></span>
                                <button type="button" class="c-rte__btn" data-cmd="insertUnorderedList" title="<?php esc_attr_e('Bullet list', 'curato'); ?>">&#8226;&#8801;</button>
                                <button type="button" class="c-rte__btn" data-cmd="insertOrderedList" title="<?php esc_attr_e('Numbered list', 'curato'); ?>">1&#8801;</button>
                                <button type="button" class="c-rte__btn" data-block="BLOCKQUOTE" title="<?php esc_attr_e('Quote', 'curato'); ?>">&ldquo;&rdquo;</button>
                                <button type="button" class="c-rte__btn" data-cmd="createLink" title="<?php esc_attr_e('Insert link', 'curato'); ?>">&#128279;</button>
                                <button type="button" class="c-rte__btn" data-cmd="insertHorizontalRule" title="<?php esc_attr_e('Divider', 'curato'); ?>">&mdash;</button>
                                <span class="c-rte__sep"></span>
                                <button type="button" class="c-rte__btn" data-cmd="undo" title="<?php esc_attr_e('Undo', 'curato'); ?>">&#8630;</button>
                                <button type="button" class="c-rte__btn" data-cmd="redo" title="<?php esc_attr_e('Redo', 'curato'); ?>">&#8631;</button>
                            </div>
                            <div id="submit-content-editor" class="c-rte__editor" contenteditable="true" data-placeholder="<?php esc_attr_e('Describe key features, use cases, integrations, and what makes your tool stand out...', 'curato'); ?>" data-rte-editor><?php echo wp_kses_post($val_content); ?></div>
                            <textarea name="content" class="u-hidden-visually" data-rte-input aria-hidden="true"><?php echo esc_textarea($val_content); ?></textarea>
                        </div>
                    </div>

                    <!-- Row 5: Categories multi-select (Up to 3) -->
                    <div class="c-submit-form__field">
                        <div class="c-submit-form__label-row">
                            <span class="c-submit-form__label"><?php esc_html_e('Categories', 'curato'); ?></span>
                            <span class="c-submit-form__hint"><?php esc_html_e('Up to 3', 'curato'); ?></span>
                        </div>
                        <div class="c-cat-picker" data-cat-picker data-max="3">
                            <div class="c-cat-picker__control" data-cat-toggle tabindex="0" role="combobox" aria-expanded="false">
                                <div class="c-cat-picker__chips" data-cat-chips>
                                    <span class="c-cat-picker__placeholder" data-cat-placeholder><?php esc_html_e('Select', 'curato'); ?></span>
                                </div>
                                <span class="c-cat-picker__count" data-cat-count>0</span>
                            </div>
                            <div class="c-cat-picker__dropdown" data-cat-dropdown hidden>
                                <?php if (!empty($categories)) : ?>
                                    <?php foreach ($categories as $cat) : ?>
                                        <label class="c-cat-picker__option">
                                            <input type="checkbox" name="collections[]" value="<?php echo (int) $cat->term_id; ?>" data-cat-label="<?php echo esc_attr($cat->name); ?>" <?php checked(in_array((int) $cat->term_id, $val_collections, true)); ?>>
                                            <span><?php echo esc_html($cat->name); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <p class="c-cat-picker__empty"><?php esc_html_e('No categories found yet.', 'curato'); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="c-form__error" data-validate-message="collection"></div>
                    </div>

                    <!-- Row 6: Total users + Founder -->
                    <div class="c-submit-form__row">
                        <div class="c-submit-form__field">
                            <label class="c-submit-form__label" for="submit-total-users"><?php esc_html_e('Total users', 'curato'); ?></label>
                            <input type="text" id="submit-total-users" name="total_users" value="<?php echo esc_attr($val_total_users); ?>" placeholder="<?php esc_attr_e('1000', 'curato'); ?>" class="c-submit-form__input">
                        </div>

                        <div class="c-submit-form__field">
                            <label class="c-submit-form__label" for="submit-founder"><?php esc_html_e('Founder', 'curato'); ?></label>
                            <input type="text" id="submit-founder" name="maker_name" value="<?php echo esc_attr($val_maker_name); ?>" placeholder="<?php esc_attr_e('James Hawkins', 'curato'); ?>" class="c-submit-form__input">
                        </div>
                    </div>

                    <!-- Row 7: Pricing + Launched -->
                    <div class="c-submit-form__row">
                        <div class="c-submit-form__field">
                            <label class="c-submit-form__label" for="submit-pricing"><?php esc_html_e('Pricing', 'curato'); ?></label>
                            <div class="c-form__select">
                                <select id="submit-pricing" name="pricing" class="c-submit-form__input">
                                    <option value=""><?php esc_html_e('Select pricing', 'curato'); ?></option>
                                    <?php foreach (Curato\Extensions\Launches::get_pricing_choices() as $pricing_value => $pricing_label) : ?>
                                        <?php if ($pricing_value === '') continue; ?>
                                        <option value="<?php echo esc_attr($pricing_value); ?>" <?php selected($val_pricing, $pricing_value); ?>><?php echo esc_html($pricing_label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="c-submit-form__field">
                            <label class="c-submit-form__label" for="submit-launched"><?php esc_html_e('Launched', 'curato'); ?></label>
                            <input type="number" id="submit-launched" name="launched_year" value="<?php echo esc_attr($val_launched_year); ?>" min="1990" max="2035" placeholder="<?php esc_attr_e('2024', 'curato'); ?>" class="c-submit-form__input">
                        </div>
                    </div>

                    <!-- Guest-only submitter info (when guest submissions are enabled in Customizer) -->
                    <?php if (!is_user_logged_in() && !Curato\Helpers::get_theme_option('disable_submitter_info')) : ?>
                        <div class="c-submit-form__row">
                            <div class="c-submit-form__field">
                                <label class="c-submit-form__label" for="submit-sub-name"><?php esc_html_e('Your name', 'curato'); ?></label>
                                <input type="text" id="submit-sub-name" name="submitter_name" class="c-submit-form__input" required>
                            </div>

                            <div class="c-submit-form__field">
                                <label class="c-submit-form__label" for="submit-sub-email"><?php esc_html_e('Your email', 'curato'); ?></label>
                                <input type="email" id="submit-sub-email" name="submitter_email" class="c-submit-form__input" required>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Row 8: Product Preview Image (Auto-fetch OG or Upload) -->
                    <div class="c-submit-form__field" data-media-picker>
                        <div class="c-submit-form__label-row">
                            <span class="c-submit-form__label"><?php esc_html_e('Product Preview Image', 'curato'); ?></span>
                            <span class="c-submit-form__hint">
                                <?php echo $is_edit ? esc_html__('Leave unchanged to keep your current image', 'curato') : esc_html__('Optional — auto-fetched if left on OG mode', 'curato'); ?>
                            </span>
                        </div>

                        <?php if ($is_edit && !empty($existing_thumb_url)) : ?>
                            <div class="c-media-picker__current">
                                <div class="c-media-picker__preview">
                                    <img src="<?php echo esc_url($existing_thumb_url); ?>" alt="<?php echo esc_attr($val_name); ?>" />
                                </div>
                                <label class="c-media-picker__refresh">
                                    <input type="checkbox" name="refresh_og" value="1">
                                    <span><?php esc_html_e('Re-fetch Open Graph image from Website URL on save', 'curato'); ?></span>
                                </label>
                            </div>
                        <?php endif; ?>

                        <div class="c-media-picker__tabs" role="tablist">
                            <button type="button" class="c-media-picker__tab is-active" data-media-tab="og">
                                <?php esc_html_e('Auto-fetch OG Image', 'curato'); ?>
                            </button>
                            <button type="button" class="c-media-picker__tab" data-media-tab="upload">
                                <?php esc_html_e('Upload Image', 'curato'); ?>
                            </button>
                        </div>

                        <div class="c-media-picker__panel" data-media-panel="og">
                            <div class="c-media-picker__og-row">
                                <p class="c-media-picker__desc">
                                    <?php esc_html_e('We will automatically grab the Open Graph preview image from your Website URL on submit.', 'curato'); ?>
                                </p>
                                <button type="button" class="c-ds-btn c-ds-btn--outline c-ds-btn--always" data-og-fetch>
                                    <?php esc_html_e('Fetch OG Preview', 'curato'); ?>
                                </button>
                            </div>
                            <div class="c-media-picker__status" data-og-status hidden></div>
                            <div class="c-media-picker__preview" data-og-preview hidden>
                                <img src="" alt="<?php esc_attr_e('Open Graph preview', 'curato'); ?>" data-og-img />
                            </div>
                        </div>

                        <div class="c-media-picker__panel" data-media-panel="upload" hidden>
                            <label class="c-media-picker__drop" for="submit-thumbnail">
                                <input type="file" id="submit-thumbnail" name="thumbnail" accept="image/png,image/jpeg,image/webp,image/gif" class="c-media-picker__file" data-file-input />
                                <span class="c-media-picker__drop-title"><?php esc_html_e('Choose an image file', 'curato'); ?></span>
                                <span class="c-media-picker__drop-sub"><?php esc_html_e('PNG, JPG, WebP or GIF up to 5 MB (16:10 or 1200×630 recommended)', 'curato'); ?></span>
                            </label>
                            <div class="c-media-picker__preview" data-file-preview hidden>
                                <img src="" alt="<?php esc_attr_e('Uploaded preview', 'curato'); ?>" data-file-img />
                                <button type="button" class="c-media-picker__clear" data-file-clear><?php esc_html_e('Remove', 'curato'); ?></button>
                            </div>
                        </div>
                    </div>

                    <?php if (!$is_edit && !empty(Curato\Helpers::get_theme_option('submission_consent'))) : ?>
                        <label class="c-form__field c-form__field--wide c-form__checkbox" data-consent>
                            <input type="checkbox" name="consent" required>
                            <p><?php echo esc_html(Curato\Helpers::get_theme_option('submission_consent')); ?></p>
                        </label>
                    <?php endif; ?>

                    <?php if (Curato\Helpers::is_captcha_enabled_for('submit') && !is_user_logged_in()) : ?>
                        <div class="c-submit-form__field">
                            <?php Curato\Helpers::render_captcha_widget('submit-recaptcha'); ?>
                        </div>
                    <?php endif; ?>

                    <div class="c-submit-form__submit">
                        <button type="submit" class="c-submit-form__btn c-ds-btn c-ds-btn--primary c-ds-btn--always" data-submit-btn>
                            <?php echo $is_edit ? esc_html__('Save Changes', 'curato') : esc_html__('Submit Tool', 'curato'); ?>
                        </button>
                        <?php if ($is_edit && $edit_post) : ?>
                            <a href="<?php echo esc_url(get_permalink($edit_post_id)); ?>" class="c-ds-btn c-ds-btn--outline c-ds-btn--always">
                                <?php esc_html_e('View Listing →', 'curato'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
            <?php if ($is_edit && $edit_post) : ?>
                <div class="c-submit-embed-wrap">
                    <?php Curato\Helpers::get_template_part('sections/embed-badge', ['post_id' => $edit_post_id]); ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Right sticky sidebar: Stats + What happens next -->
    <aside class="c-submit-page__sidebar">
        <div class="c-submit-stats">
            <?php if ($stat_1_value !== '') : ?>
                <div class="c-submit-stats__item">
                    <span class="c-submit-stats__label"><?php echo esc_html($stat_1_label); ?></span>
                    <span class="c-submit-stats__value"><?php echo esc_html($stat_1_value); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($stat_2_value !== '') : ?>
                <div class="c-submit-stats__item">
                    <span class="c-submit-stats__label"><?php echo esc_html($stat_2_label); ?></span>
                    <span class="c-submit-stats__value"><?php echo esc_html($stat_2_value); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($stat_source)) : ?>
                <p class="c-submit-stats__source"><?php echo esc_html($stat_source); ?></p>
            <?php endif; ?>
        </div>

        <div class="c-submit-steps">
            <h2 class="c-submit-steps__heading"><?php esc_html_e('What happens next', 'curato'); ?></h2>
            <ol class="c-submit-steps__list">
                <li class="c-submit-steps__item">
                    <span class="c-submit-steps__dot" aria-hidden="true"></span>
                    <strong><?php esc_html_e('Submit your tool', 'curato'); ?></strong>
                    <span><?php esc_html_e('Add your URL and details — we auto-fetch your preview image.', 'curato'); ?></span>
                </li>
                <li class="c-submit-steps__item">
                    <span class="c-submit-steps__dot" aria-hidden="true"></span>
                    <strong><?php esc_html_e('We review it', 'curato'); ?></strong>
                    <span><?php esc_html_e('We verify each submission to keep the directory spam-free.', 'curato'); ?></span>
                </li>
                <li class="c-submit-steps__item">
                    <span class="c-submit-steps__dot" aria-hidden="true"></span>
                    <strong><?php esc_html_e('It goes live', 'curato'); ?></strong>
                    <span><?php esc_html_e('An SEO-friendly launch page is created for your product.', 'curato'); ?></span>
                </li>
            </ol>
        </div>
    </aside>
</div>
