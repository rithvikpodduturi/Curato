<?php
/**
 * Dedicated 2-column product submission page template
 * (inspired by modern SaaS directory submission flows; no popup modal)
 */
$action          = 'submit_resource';
$required_fields = apply_filters('curato_submission_required_fields', ['name', 'collection', 'website']);
$user            = wp_get_current_user();
$heading         = !empty($title) ? $title : Curato\Helpers::get_theme_option('submit_heading', __('Submit your tool', 'curato'));
$subtitle        = Curato\Helpers::get_theme_option('submit_tagline', __('Submit your product to get dofollow backlinks, website visitors, new customers, and boost visibility across search and AI tools.', 'curato'));
$show_plans      = (bool) Curato\Helpers::get_theme_option('enable_submission_plans', true);
$premium_price   = Curato\Helpers::get_theme_option('submit_plan_premium_price', '$29');
$premium_period  = Curato\Helpers::get_theme_option('submit_plan_premium_period', __('Per Product', 'curato'));
$guest_allowed   = (bool) Curato\Helpers::get_theme_option('allow_guest_submissions', false);
$collection_tax  = Curato\Helpers::get_collection_taxonomy();
$categories      = get_terms([
    'taxonomy'   => $collection_tax,
    'hide_empty' => false,
    'orderby'    => 'name',
]);
$categories = is_wp_error($categories) ? [] : $categories;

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

// Parse premium price into currency symbol + number for display
$premium_currency = '';
$premium_amount   = $premium_price;
if (preg_match('/^([^0-9]+)(.+)$/', trim($premium_price), $m)) {
    $premium_currency = trim($m[1]);
    $premium_amount   = trim($m[2]);
}

$premium_features = [
    __('Live within 12 hours', 'curato'),
    __('Get referral traffic easily', 'curato'),
    __('Permanent dofollow backlinks', 'curato'),
    __('Boost domain rating / DR', 'curato'),
    __('Rank higher on search engines', 'curato'),
    __('Get featured in AI answers', 'curato'),
    __('Verified listing badge', 'curato'),
];

$free_features = [
    ['label' => __('Live within 30 days', 'curato'), 'included' => true],
    ['label' => __('Get referral traffic easily', 'curato'), 'included' => false],
    ['label' => __('Permanent dofollow backlinks', 'curato'), 'included' => false],
    ['label' => __('Boost domain rating / DR', 'curato'), 'included' => false],
    ['label' => __('Rank higher on search engines', 'curato'), 'included' => false],
    ['label' => __('Get featured in AI answers', 'curato'), 'included' => false],
    ['label' => __('Verified listing badge', 'curato'), 'included' => false],
];
?>

<div class="c-submit-page" data-submit-page>
    <div class="c-submit-page__main">
        <header class="c-submit-page__head">
            <h1 class="c-submit-page__title c-heading c-heading--h1"><?php echo esc_html($heading); ?></h1>
            <?php if (!empty($subtitle)) : ?>
                <p class="c-submit-page__subtitle"><?php echo esc_html($subtitle); ?></p>
            <?php endif; ?>
        </header>

        <?php if (!is_user_logged_in() && !$guest_allowed) : ?>
            <?php
            $redirect_url = get_permalink() ?: home_url('/');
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
                <h2 class="c-heading c-heading--h4"><?php esc_html_e('Sign in to submit your product', 'curato'); ?></h2>
                <p><?php esc_html_e('Creating a free account takes seconds and helps keep the directory free of spam.', 'curato'); ?></p>
                <div class="c-submit-page__auth-actions">
                    <a href="<?php echo esc_url($login_url); ?>" class="c-button c-button--primary"><?php esc_html_e('Sign in', 'curato'); ?></a>
                    <?php if (!empty($register_url)) : ?>
                        <a href="<?php echo esc_url($register_url); ?>" class="c-button c-button--primary-outline"><?php esc_html_e('Create account', 'curato'); ?></a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else : ?>
            <form action="#" class="c-submit-form u-loader" novalidate data-validate data-action="<?php echo esc_attr($action); ?>" data-action-event="submit" data-submit-form>
                <div class="c-form__message c-submit-form__message c-content c-content--type" data-action-message="<?php echo esc_attr($action); ?>" style="display:none;"></div>

                <input type="hidden" name="filter" value="">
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
                            <input type="text" id="submit-name" name="name" placeholder="<?php esc_attr_e('PostHog', 'curato'); ?>" class="c-submit-form__input" required>
                        </div>

                        <div class="c-submit-form__field">
                            <label class="c-submit-form__label" for="submit-website"><?php esc_html_e('Website URL', 'curato'); ?></label>
                            <input type="url" id="submit-website" name="website" placeholder="<?php esc_attr_e('https://example.com', 'curato'); ?>" class="c-submit-form__input" required>
                        </div>
                    </div>

                    <!-- Row 2: Tagline -->
                    <div class="c-submit-form__field">
                        <div class="c-submit-form__label-row">
                            <label class="c-submit-form__label" for="submit-tagline"><?php esc_html_e('Tagline', 'curato'); ?></label>
                            <span class="c-submit-form__hint" data-char-count="submit-tagline" data-hint="<?php esc_attr_e('70-80 chars', 'curato'); ?>"><?php esc_html_e('70-80 chars', 'curato'); ?></span>
                        </div>
                        <input type="text" id="submit-tagline" name="tagline" maxlength="100" placeholder="<?php esc_attr_e('The product OS for developers', 'curato'); ?>" class="c-submit-form__input">
                    </div>

                    <!-- Row 3: Short description (excerpt) -->
                    <div class="c-submit-form__field">
                        <div class="c-submit-form__label-row">
                            <label class="c-submit-form__label" for="submit-excerpt"><?php esc_html_e('Description', 'curato'); ?></label>
                            <span class="c-submit-form__hint" data-char-count="submit-excerpt" data-hint="<?php esc_attr_e('140-160 chars', 'curato'); ?>"><?php esc_html_e('140-160 chars', 'curato'); ?></span>
                        </div>
                        <textarea id="submit-excerpt" name="excerpt" rows="2" maxlength="240" placeholder="<?php esc_attr_e('A short summary of what your tool does and who it’s for.', 'curato'); ?>" class="c-submit-form__input c-submit-form__textarea"></textarea>
                    </div>

                    <!-- Row 4: Full Content with lightweight rich-text toolbar -->
                    <div class="c-submit-form__field">
                        <div class="c-submit-form__label-row">
                            <label class="c-submit-form__label" for="submit-content-editor"><?php esc_html_e('Content', 'curato'); ?></label>
                            <span class="c-submit-form__hint" data-word-count="submit-content-editor" data-hint="<?php esc_attr_e('Min. 200 words', 'curato'); ?>"><?php esc_html_e('Min. 200 words', 'curato'); ?></span>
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
                            <div id="submit-content-editor" class="c-rte__editor" contenteditable="true" data-placeholder="<?php esc_attr_e('Describe key features, use cases, integrations, and what makes your tool stand out...', 'curato'); ?>" data-rte-editor></div>
                            <textarea name="content" class="u-hidden-visually" data-rte-input aria-hidden="true"></textarea>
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
                                            <input type="checkbox" name="collections[]" value="<?php echo (int) $cat->term_id; ?>" data-cat-label="<?php echo esc_attr($cat->name); ?>">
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
                            <input type="text" id="submit-total-users" name="total_users" placeholder="<?php esc_attr_e('1000', 'curato'); ?>" class="c-submit-form__input">
                        </div>

                        <div class="c-submit-form__field">
                            <label class="c-submit-form__label" for="submit-founder"><?php esc_html_e('Founder', 'curato'); ?></label>
                            <input type="text" id="submit-founder" name="maker_name" placeholder="<?php esc_attr_e('James Hawkins', 'curato'); ?>" class="c-submit-form__input">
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
                                        <option value="<?php echo esc_attr($pricing_value); ?>"><?php echo esc_html($pricing_label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="c-submit-form__field">
                            <label class="c-submit-form__label" for="submit-launched"><?php esc_html_e('Launched', 'curato'); ?></label>
                            <input type="number" id="submit-launched" name="launched_year" min="1990" max="2035" placeholder="<?php esc_attr_e('2024', 'curato'); ?>" class="c-submit-form__input">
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

                    <!-- Row 8: Choose a plan -->
                    <?php if ($show_plans) : ?>
                        <div class="c-submit-form__field">
                            <span class="c-submit-form__label"><?php esc_html_e('Choose a plan', 'curato'); ?></span>
                            <div class="c-plan-grid" data-plan-grid>
                                <label class="c-plan-card c-plan-card--premium" data-plan-card="premium">
                                    <input type="radio" name="plan" value="premium" class="c-plan-card__radio">
                                    <div class="c-plan-card__head">
                                        <div>
                                            <span class="c-plan-card__name"><?php esc_html_e('Premium', 'curato'); ?></span>
                                            <span class="c-plan-card__desc"><?php esc_html_e('Reach more people around the world.', 'curato'); ?></span>
                                        </div>
                                        <span class="c-plan-card__dot" aria-hidden="true"></span>
                                    </div>
                                    <div class="c-plan-card__price">
                                        <?php if ($premium_currency !== '') : ?>
                                            <span class="c-plan-card__currency"><?php echo esc_html($premium_currency); ?></span>
                                        <?php endif; ?>
                                        <span class="c-plan-card__amount"><?php echo esc_html($premium_amount); ?></span>
                                        <span class="c-plan-card__period"><?php echo esc_html($premium_period); ?></span>
                                    </div>
                                    <ul class="c-plan-card__features">
                                        <?php foreach ($premium_features as $feat) : ?>
                                            <li class="is-included">
                                                <span class="c-plan-card__icon" aria-hidden="true">&#10003;</span>
                                                <?php echo esc_html($feat); ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </label>

                                <label class="c-plan-card c-plan-card--free" data-plan-card="free">
                                    <input type="radio" name="plan" value="free" class="c-plan-card__radio">
                                    <div class="c-plan-card__head">
                                        <div>
                                            <span class="c-plan-card__name"><?php esc_html_e('Free', 'curato'); ?></span>
                                            <span class="c-plan-card__desc"><?php esc_html_e('Get your product listed at no cost.', 'curato'); ?></span>
                                        </div>
                                        <span class="c-plan-card__dot" aria-hidden="true"></span>
                                    </div>
                                    <div class="c-plan-card__price">
                                        <span class="c-plan-card__currency">$</span>
                                        <span class="c-plan-card__amount">0</span>
                                        <span class="c-plan-card__period"><?php esc_html_e('Forever', 'curato'); ?></span>
                                    </div>
                                    <ul class="c-plan-card__features">
                                        <?php foreach ($free_features as $feat) : ?>
                                            <li class="<?php echo $feat['included'] ? 'is-included' : 'is-excluded'; ?>">
                                                <span class="c-plan-card__icon" aria-hidden="true"><?php echo $feat['included'] ? '&#10003;' : '&times;'; ?></span>
                                                <?php echo esc_html($feat['label']); ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </label>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty(Curato\Helpers::get_theme_option('submission_consent'))) : ?>
                        <label class="c-form__field c-form__field--wide c-form__checkbox" data-consent>
                            <input type="checkbox" name="consent" required>
                            <p><?php echo esc_html(Curato\Helpers::get_theme_option('submission_consent')); ?></p>
                        </label>
                    <?php endif; ?>

                    <?php if (!empty(Curato\Helpers::get_theme_option('recaptcha_enabled')) && !is_user_logged_in()) : ?>
                        <div class="c-submit-form__field">
                            <div class="g-recaptcha" id="submit-recaptcha"></div>
                        </div>
                    <?php endif; ?>

                    <div class="c-submit-form__submit">
                        <button type="submit"
                            class="c-submit-form__btn c-button <?php echo $show_plans ? 'is-awaiting-plan' : 'c-button--primary'; ?>"
                            data-submit-btn
                            data-label-default="<?php esc_attr_e('Submit Tool', 'curato'); ?>"
                            data-label-select="<?php esc_attr_e('Select a plan', 'curato'); ?>"
                            data-label-free="<?php esc_attr_e('Submit Free Listing', 'curato'); ?>"
                            data-label-premium="<?php echo esc_attr(sprintf(__('Submit & Continue (%s)', 'curato'), $premium_price)); ?>"
                            <?php echo $show_plans ? 'disabled' : ''; ?>>
                            <?php echo $show_plans ? esc_html__('Select a plan', 'curato') : esc_html__('Submit Tool', 'curato'); ?>
                        </button>
                    </div>
                </div>
            </form>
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
                <?php if ($show_plans) : ?>
                    <li class="c-submit-steps__item">
                        <span class="c-submit-steps__dot" aria-hidden="true"></span>
                        <strong><?php esc_html_e('Pick a plan', 'curato'); ?></strong>
                        <span><?php esc_html_e('Stay free or choose premium for more benefits.', 'curato'); ?></span>
                    </li>
                <?php endif; ?>
                <li class="c-submit-steps__item">
                    <span class="c-submit-steps__dot" aria-hidden="true"></span>
                    <strong><?php esc_html_e('We review it', 'curato'); ?></strong>
                    <span><?php esc_html_e('We manually verify each tool before it goes live.', 'curato'); ?></span>
                </li>
                <li class="c-submit-steps__item">
                    <span class="c-submit-steps__dot" aria-hidden="true"></span>
                    <strong><?php esc_html_e('It goes live', 'curato'); ?></strong>
                    <span><?php esc_html_e('An SEO-friendly page is created for your tool.', 'curato'); ?></span>
                </li>
            </ol>
        </div>
    </aside>
</div>
