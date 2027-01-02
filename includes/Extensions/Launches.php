<?php

namespace Curato\Extensions;

use Curato\Helpers;
use Curato\Query;

/**
 * Product Hunt-style launch metadata, native meta box, maker attribution, and leaderboards
 *
 * @package WordPress
 * @subpackage Curato
 */
class Launches
{
    /**
     * Meta keys (stored natively without requiring ACF)
     */
    const META_TAGLINE        = '_' . THEME_SLUG . '_resource_tagline';
    const META_PRICING        = '_' . THEME_SLUG . '_resource_pricing';
    const META_WEBSITE        = '_' . THEME_SLUG . '_resource_website';
    const META_MAKER_USER_ID  = '_' . THEME_SLUG . '_resource_maker_user_id';
    const META_MAKER_NAME     = '_' . THEME_SLUG . '_resource_maker_name';
    const META_MAKER_URL      = '_' . THEME_SLUG . '_resource_maker_url';
    const META_MAKER_VERIFIED = '_' . THEME_SLUG . '_resource_verified_maker';
    const META_TOTAL_USERS    = '_' . THEME_SLUG . '_resource_total_users';
    const META_LAUNCHED_YEAR  = '_' . THEME_SLUG . '_resource_launched_year';
    const META_SUBMISSION_PLAN = '_' . THEME_SLUG . '_resource_submission_plan';
    const META_IS_FEATURED    = '_' . THEME_SLUG . '_resource_is_featured';
    const META_IS_SPONSORED   = '_' . THEME_SLUG . '_resource_is_sponsored';

    /**
     * Nonce action/field names
     */
    const NONCE_ACTION = 'curato_launch_meta_save';
    const NONCE_NAME   = 'curato_launch_meta_nonce';

    /**
     * Register admin hooks
     */
    public function __construct()
    {
        add_action('add_meta_boxes', [$this, 'register_meta_box']);
        add_action('save_post', [$this, 'save_meta']);
    }

    /**
     * Supported pricing model slugs and labels
     *
     * @return array
     */
    public static function get_pricing_choices()
    {
        return apply_filters('curato_pricing_choices', [
            ''            => __('None', 'curato'),
            'free'        => __('Free', 'curato'),
            'freemium'    => __('Freemium', 'curato'),
            'paid'        => __('Paid', 'curato'),
            'one-time'    => __('One-time', 'curato'),
            'open-source' => __('Open Source', 'curato'),
        ]);
    }

    /**
     * Get human-readable pricing label
     *
     * @param string $slug
     * @return string
     */
    public static function get_pricing_label($slug)
    {
        $choices = self::get_pricing_choices();

        return !empty($slug) && isset($choices[$slug]) ? $choices[$slug] : '';
    }

    /**
     * Get launch pricing slug for a post
     *
     * @param int $post_id
     * @return string
     */
    public static function get_pricing($post_id)
    {
        $pricing = (string) get_post_meta($post_id, self::META_PRICING, true);
        $choices = self::get_pricing_choices();

        return ($pricing !== '' && isset($choices[$pricing])) ? $pricing : '';
    }

    /**
     * Get one-line tagline (falls back to truncated excerpt)
     *
     * @param int $post_id
     * @param int $max_length
     * @return string
     */
    public static function get_tagline($post_id, $max_length = 120)
    {
        $tagline = trim((string) get_post_meta($post_id, self::META_TAGLINE, true));

        if ($tagline !== '') {
            return $tagline;
        }

        $excerpt = get_the_excerpt($post_id);

        if (!empty($excerpt)) {
            return Helpers::truncate_string(wp_strip_all_tags($excerpt), $max_length);
        }

        return '';
    }

    /**
     * Get Maker attribution details for a listing
     *
     * @param int $post_id
     * @return array|null
     */
    public static function get_maker($post_id)
    {
        $user_id  = (int) get_post_meta($post_id, self::META_MAKER_USER_ID, true);
        $name     = trim((string) get_post_meta($post_id, self::META_MAKER_NAME, true));
        $url      = trim((string) get_post_meta($post_id, self::META_MAKER_URL, true));
        $verified = (bool) get_post_meta($post_id, self::META_MAKER_VERIFIED, true);

        // Ignore legacy demo placeholder URLs so linked users route to their real profile
        if ($url !== '' && preg_match('#^https?://(www\.)?example\.com(/|$)#i', $url)) {
            $url = '';
        }

        $post      = get_post($post_id);
        $author_id = ($post && !empty($post->post_author)) ? (int) $post->post_author : 0;

        if ($user_id > 0 && $user = get_userdata($user_id)) {
            return [
                'user_id'   => $user_id,
                'name'      => $name !== '' ? $name : $user->display_name,
                'url'       => $url !== '' ? $url : get_author_posts_url($user_id),
                'verified'  => $verified,
                'is_author' => false,
            ];
        }

        if ($name !== '') {
            $resolved_user_id = $author_id;
            $resolved_url     = $url !== '' ? $url : ($resolved_user_id > 0 ? get_author_posts_url($resolved_user_id) : '');

            return [
                'user_id'   => $resolved_user_id,
                'name'      => $name,
                'url'       => $resolved_url,
                'verified'  => $verified,
                'is_author' => false,
            ];
        }

        if ($author_id > 0 && $author = get_userdata($author_id)) {
            return [
                'user_id'   => $author_id,
                'name'      => $author->display_name,
                'url'       => get_author_posts_url($author_id),
                'verified'  => $verified,
                'is_author' => true,
            ];
        }

        return null;
    }

    /**
     * Determine whether a comment was posted by the item's maker or author
     *
     * @param object $comment WP_Comment
     * @param int    $post_id
     * @return bool
     */
    public static function is_comment_by_maker($comment, $post_id)
    {
        if (empty($comment->user_id)) {
            return false;
        }

        $comment_user_id = (int) $comment->user_id;
        $maker_user_id   = (int) get_post_meta($post_id, self::META_MAKER_USER_ID, true);

        if ($maker_user_id > 0 && $comment_user_id === $maker_user_id) {
            return true;
        }

        $post = get_post($post_id);

        if ($post && (int) $post->post_author === $comment_user_id && get_post_type($post_id) === Helpers::get_resource_post_type()) {
            return true;
        }

        return false;
    }

    /**
     * Supported leaderboard time windows
     *
     * @return array
     */
    public static function get_leaderboard_periods()
    {
        $legacy_all = (bool) get_option('curato_disable_leaderboard_periods') || (bool) \Curato\Helpers::get_theme_option('disable_leaderboard_periods');

        $periods = [
            'today' => __('Today', 'curato'),
            'week'  => __('This Week', 'curato'),
            'month' => __('This Month', 'curato'),
            'all'   => __('All Time', 'curato'),
        ];

        if ($legacy_all || get_option('curato_hide_leaderboard_today') || \Curato\Helpers::get_theme_option('hide_leaderboard_today')) {
            unset($periods['today']);
        }
        if ($legacy_all || get_option('curato_hide_leaderboard_week') || \Curato\Helpers::get_theme_option('hide_leaderboard_week')) {
            unset($periods['week']);
        }
        if ($legacy_all || get_option('curato_hide_leaderboard_month') || \Curato\Helpers::get_theme_option('hide_leaderboard_month')) {
            unset($periods['month']);
        }

        return apply_filters('curato_leaderboard_periods', $periods);
    }

    /**
     * Count upvotes recorded within a period using the timestamped vote log
     *
     * @param int    $post_id
     * @param string $period today|week|month|all
     * @return int
     */
    public static function get_period_upvote_count($post_id, $period = 'all')
    {
        if ($period === 'all') {
            return (new Upvotes($post_id))->get_upvote_count();
        }

        $log = get_post_meta($post_id, Upvotes::$db_key_log, true);

        if (!is_array($log) || empty($log)) {
            return 0;
        }

        $cutoffs = [
            'today' => time() - DAY_IN_SECONDS,
            'week'  => time() - WEEK_IN_SECONDS,
            'month' => time() - (30 * DAY_IN_SECONDS),
        ];

        $since = $cutoffs[$period] ?? 0;
        $count = 0;

        foreach ($log as $timestamp) {
            if ((int) $timestamp >= $since) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Query Product Hunt-style leaderboard for a given time window
     *
     * Uses a LEFT-style meta_query (EXISTS OR NOT EXISTS) so items without
     * an upvote meta row yet still appear ranked cleanly.
     *
     * @param string $period today|week|month|all
     * @param int    $limit
     * @return \WP_Query
     */
    public static function get_leaderboard($period = 'all', $limit = 10)
    {
        $args = [
            'posts_per_page' => max(1, (int) $limit),
            'paged'          => 1,
            'no_found_rows'  => true,
            'meta_query'     => [
                'relation' => 'OR',
                'has_upvotes' => [
                    'key'     => Upvotes::$db_key_count,
                    'compare' => 'EXISTS',
                    'type'    => 'NUMERIC',
                ],
                'no_upvotes' => [
                    'key'     => Upvotes::$db_key_count,
                    'compare' => 'NOT EXISTS',
                ],
            ],
            'orderby' => [
                'has_upvotes' => 'DESC',
                'date'        => 'DESC',
            ],
        ];

        $date_queries = [
            'today' => [['after' => '24 hours ago', 'inclusive' => true]],
            'week'  => [['after' => '7 days ago', 'inclusive' => true]],
            'month' => [['after' => '30 days ago', 'inclusive' => true]],
        ];

        if (isset($date_queries[$period])) {
            $args['date_query'] = $date_queries[$period];
        }

        return Query::get_resources($args);
    }

    /**
     * Get all active sponsored listing post IDs (from Directory setting + per-post Sponsored checkbox).
     *
     * @return int[]
     */
    public static function get_sponsored_ids()
    {
        $ids         = [];
        $resource_pt = Helpers::get_resource_post_type();

        $option_id = absint(get_option('curato_sponsored_listing_id', 0));
        if ($option_id && get_post_type($option_id) === $resource_pt && get_post_status($option_id) === 'publish') {
            $ids[] = $option_id;
        }

        $meta_ids = get_posts([
            'post_type'      => $resource_pt,
            'post_status'    => 'publish',
            'posts_per_page' => 10,
            'fields'         => 'ids',
            'no_found_rows'  => true,
            'meta_query'     => [
                [
                    'key'     => self::META_IS_SPONSORED,
                    'value'   => ['1', 'on'],
                    'compare' => 'IN',
                ],
            ],
        ]);

        if (is_array($meta_ids)) {
            foreach ($meta_ids as $mid) {
                $mid = absint($mid);
                if ($mid && !in_array($mid, $ids, true)) {
                    $ids[] = $mid;
                }
            }
        }

        return apply_filters('curato_sponsored_listing_ids', $ids);
    }

    /**
     * Check whether a listing is currently marked as Sponsored.
     *
     * @param int $post_id
     * @return bool
     */
    public static function is_sponsored($post_id)
    {
        return in_array(absint($post_id), self::get_sponsored_ids(), true);
    }

    /**
     * Register native Launch Details meta box (works with or without ACF)
     */
    public function register_meta_box()
    {
        add_meta_box(
            'curato_launch_details',
            __('Launch Details', 'curato'),
            [$this, 'render_meta_box'],
            Helpers::get_resource_post_type(),
            'normal',
            'high'
        );
    }

    /**
     * Render Launch Details meta box fields
     *
     * @param \WP_Post $post
     */
    public function render_meta_box($post)
    {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

        $tagline        = get_post_meta($post->ID, self::META_TAGLINE, true);
        $pricing        = get_post_meta($post->ID, self::META_PRICING, true);
        $website        = get_post_meta($post->ID, self::META_WEBSITE, true);
        $maker_user_id  = (int) get_post_meta($post->ID, self::META_MAKER_USER_ID, true);
        $maker_name     = get_post_meta($post->ID, self::META_MAKER_NAME, true);
        $maker_url      = get_post_meta($post->ID, self::META_MAKER_URL, true);
        $maker_verified = (bool) get_post_meta($post->ID, self::META_MAKER_VERIFIED, true);
        $pricing_choices = self::get_pricing_choices();
        $users = get_users(['fields' => ['ID', 'display_name'], 'number' => 200]);
?>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="curato_tagline"><?php esc_html_e('One-line tagline', 'curato'); ?></label></th>
                <td>
                    <input type="text" id="curato_tagline" name="curato_tagline" value="<?php echo esc_attr($tagline); ?>" class="large-text" maxlength="160" placeholder="<?php esc_attr_e('e.g., AI session replay and debugging for dev teams', 'curato'); ?>" />
                    <p class="description"><?php esc_html_e('Shown in launch feed rows and below the title on single pages. Falls back to the excerpt if empty.', 'curato'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="curato_pricing"><?php esc_html_e('Pricing model', 'curato'); ?></label></th>
                <td>
                    <select id="curato_pricing" name="curato_pricing">
                        <?php foreach ($pricing_choices as $value => $label) : ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($pricing, $value); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="curato_website"><?php esc_html_e('Website URL', 'curato'); ?></label></th>
                <td>
                    <input type="url" id="curato_website" name="curato_website" value="<?php echo esc_attr($website); ?>" class="large-text code" placeholder="https://example.com" />
                    <p class="description"><?php esc_html_e('Primary launch URL used when no ACF links repeater or external meta key is set.', 'curato'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="curato_maker_user_id"><?php esc_html_e('Maker account', 'curato'); ?></label></th>
                <td>
                    <select id="curato_maker_user_id" name="curato_maker_user_id">
                        <option value="0"><?php esc_html_e('— None (use post author or custom name) —', 'curato'); ?></option>
                        <?php foreach ($users as $user) : ?>
                            <option value="<?php echo (int) $user->ID; ?>" <?php selected($maker_user_id, (int) $user->ID); ?>><?php echo esc_html($user->display_name); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description"><?php esc_html_e('Replies from this user (or the post author) display a Maker badge in comments.', 'curato'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="curato_maker_name"><?php esc_html_e('Maker name (optional)', 'curato'); ?></label></th>
                <td>
                    <input type="text" id="curato_maker_name" name="curato_maker_name" value="<?php echo esc_attr($maker_name); ?>" class="regular-text" placeholder="<?php esc_attr_e('Overrides linked account name or works standalone', 'curato'); ?>" />
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="curato_maker_url"><?php esc_html_e('Maker URL (optional)', 'curato'); ?></label></th>
                <td>
                    <input type="url" id="curato_maker_url" name="curato_maker_url" value="<?php echo esc_attr($maker_url); ?>" class="regular-text code" placeholder="https://x.com/maker" />
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Verified maker', 'curato'); ?></th>
                <td>
                    <label for="curato_maker_verified">
                        <input type="checkbox" id="curato_maker_verified" name="curato_maker_verified" value="1" <?php checked(true, $maker_verified); ?> />
                        <?php esc_html_e('Show verified badge next to Maker attribution', 'curato'); ?>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="curato_total_users"><?php esc_html_e('Total users (optional)', 'curato'); ?></label></th>
                <td>
                    <input type="text" id="curato_total_users" name="curato_total_users" value="<?php echo esc_attr(get_post_meta($post->ID, self::META_TOTAL_USERS, true)); ?>" class="regular-text" placeholder="1000" />
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="curato_launched_year"><?php esc_html_e('Launched year (optional)', 'curato'); ?></label></th>
                <td>
                    <input type="number" id="curato_launched_year" name="curato_launched_year" min="1990" max="2035" value="<?php echo esc_attr(get_post_meta($post->ID, self::META_LAUNCHED_YEAR, true)); ?>" class="small-text" placeholder="2024" />
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="curato_submission_plan"><?php esc_html_e('Submission plan', 'curato'); ?></label></th>
                <td>
                    <?php $sub_plan = get_post_meta($post->ID, self::META_SUBMISSION_PLAN, true); ?>
                    <select id="curato_submission_plan" name="curato_submission_plan">
                        <option value=""><?php esc_html_e('— Not set —', 'curato'); ?></option>
                        <option value="free" <?php selected($sub_plan, 'free'); ?>><?php esc_html_e('Free', 'curato'); ?></option>
                        <option value="premium" <?php selected($sub_plan, 'premium'); ?>><?php esc_html_e('Premium', 'curato'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Featured on homepage', 'curato'); ?></th>
                <td>
                    <?php $is_featured = in_array((string) get_post_meta($post->ID, self::META_IS_FEATURED, true), ['1', 'on'], true); ?>
                    <label for="curato_is_featured">
                        <input type="checkbox" id="curato_is_featured" name="curato_is_featured" value="1" <?php checked(true, $is_featured); ?> />
                        <?php esc_html_e('Highlight this listing in Featured & Spotlight sections', 'curato'); ?>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Sponsored listing', 'curato'); ?></th>
                <td>
                    <?php $is_sponsored = in_array((string) get_post_meta($post->ID, self::META_IS_SPONSORED, true), ['1', 'on'], true); ?>
                    <label for="curato_is_sponsored">
                        <input type="checkbox" id="curato_is_sponsored" name="curato_is_sponsored" value="1" <?php checked(true, $is_sponsored); ?> />
                        <?php esc_html_e('Pin this listing at the very top of all listings with a Sponsored badge', 'curato'); ?>
                    </label>
                </td>
            </tr>
        </table>
<?php
    }

    /**
     * Save Launch Details meta box values
     *
     * @param int $post_id
     */
    public function save_meta($post_id)
    {
        if (!isset($_POST[self::NONCE_NAME]) || !wp_verify_nonce($_POST[self::NONCE_NAME], self::NONCE_ACTION)) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (get_post_type($post_id) !== Helpers::get_resource_post_type()) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        if (isset($_POST['curato_tagline'])) {
            update_post_meta($post_id, self::META_TAGLINE, sanitize_text_field(wp_unslash($_POST['curato_tagline'])));
        }

        if (isset($_POST['curato_pricing'])) {
            $pricing = sanitize_key(wp_unslash($_POST['curato_pricing']));
            $choices = self::get_pricing_choices();
            update_post_meta($post_id, self::META_PRICING, isset($choices[$pricing]) ? $pricing : '');
        }

        if (isset($_POST['curato_website'])) {
            $website = esc_url_raw(wp_unslash($_POST['curato_website']));
            update_post_meta($post_id, self::META_WEBSITE, $website);
        }

        if (isset($_POST['curato_maker_user_id'])) {
            update_post_meta($post_id, self::META_MAKER_USER_ID, absint($_POST['curato_maker_user_id']));
        }

        if (isset($_POST['curato_maker_name'])) {
            update_post_meta($post_id, self::META_MAKER_NAME, sanitize_text_field(wp_unslash($_POST['curato_maker_name'])));
        }

        if (isset($_POST['curato_maker_url'])) {
            update_post_meta($post_id, self::META_MAKER_URL, esc_url_raw(wp_unslash($_POST['curato_maker_url'])));
        }

        if (isset($_POST['curato_total_users'])) {
            update_post_meta($post_id, self::META_TOTAL_USERS, sanitize_text_field(wp_unslash($_POST['curato_total_users'])));
        }

        if (isset($_POST['curato_launched_year'])) {
            $year = absint($_POST['curato_launched_year']);
            update_post_meta($post_id, self::META_LAUNCHED_YEAR, ($year >= 1990 && $year <= 2035) ? (string) $year : '');
        }

        if (isset($_POST['curato_submission_plan'])) {
            $plan = sanitize_key(wp_unslash($_POST['curato_submission_plan']));
            update_post_meta($post_id, self::META_SUBMISSION_PLAN, in_array($plan, ['free', 'premium'], true) ? $plan : '');
        }

        update_post_meta($post_id, self::META_MAKER_VERIFIED, !empty($_POST['curato_maker_verified']) ? '1' : '');
        update_post_meta($post_id, self::META_IS_FEATURED, !empty($_POST['curato_is_featured']) ? '1' : '0');
        update_post_meta($post_id, self::META_IS_SPONSORED, !empty($_POST['curato_is_sponsored']) ? '1' : '0');
    }
}
