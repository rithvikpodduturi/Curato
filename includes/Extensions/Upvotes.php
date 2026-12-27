<?php

namespace Curato\Extensions;

use Curato\Helpers;
use Curato\Customizer;

/**
 * Upvotes class
 *
 * @package WordPress
 * @subpackage Curato
 */
class Upvotes
{
    /**
     * Current post ID
     *
     * @var int
     */
    private $post_id;

    /**
     * Current user ID
     *
     * @var int
     */
    private $user_id;

    /**
     * Database meta key
     *
     * @var string
     */
    public static $db_key = '_' . THEME_SLUG . '_upvote';
    public static $db_key_count = '_' . THEME_SLUG . '_upvote_count';
    public static $db_key_log = '_' . THEME_SLUG . '_upvote_log';
    public static $db_old_key = '_' . THEME_SLUG . '_post_upvote_count';

    /**
     * Whether logged-out guests are permitted to upvote.
     * Disabled by default to prevent spam.
     *
     * @return bool
     */
    public static function guest_allowed()
    {
        if (Helpers::get_theme_option('restrict_guest_upvotes')) {
            return false;
        }

        return (bool) Helpers::get_theme_option('allow_guest_upvotes', false);
    }

    /**
     * Create a new upvotes object
     *
     * @param  int $post_id
     *
     * @return void
     */
    function __construct($post_id)
    {
        global $current_user;

        $this->post_id = intval(wp_filter_kses($post_id));
        $this->user_id = !empty($current_user->ID) ? $current_user->ID : (self::guest_allowed() ? Helpers::get_ip() : null);
    }

    /**
     * Output the upvote button
     *
     * @param  string $action
     * @param  string $class
     *
     * @return string
     */
    public function get_button($action, $class = '')
    {
        $upvoted = $this->is_upvoted();
        $content = $this->get_content();

        if (!$this->user_id) {
            $title = esc_html__('Sign in to upvote', 'curato');
        } elseif ($upvoted) {
            $class = $class . ' is-active';
            $title = esc_html__('Remove upvote', 'curato');
        } else {
            $title = esc_html__('Upvote', 'curato');
        }

        $button = "<span class='$class' title='$title' data-action='$action' data-action-event='click' data-action-post-id='$this->post_id'>$content</span>";
        return $button;
    }

    /**
     * Output a Product Hunt-style vertical upvote button (triangle + count)
     *
     * @param  string $action
     * @param  string $class
     *
     * @return string
     */
    public function get_launch_button($action = 'toggle_upvote', $class = 'c-upvote')
    {
        $upvoted = $this->is_upvoted();
        $label   = $this->get_formatted_count();

        if (!$this->user_id) {
            $title = esc_attr__('Sign in to upvote', 'curato');
        } elseif ($upvoted) {
            $class .= ' is-active';
            $title = esc_attr__('Remove upvote', 'curato');
        } else {
            $title = esc_attr__('Upvote', 'curato');
        }

        $icon = Helpers::get_template_part('partials/icon', ['icon' => 'caret-up'], false);

        return "<button type='button' class='" . esc_attr($class) . "' title='$title' aria-label='$title' aria-pressed='" . ($upvoted ? 'true' : 'false') . "' data-action='" . esc_attr($action) . "' data-action-event='click' data-action-post-id='$this->post_id' data-variant='launch'>{$icon}<span class='c-upvote__count' data-upvote-count>$label</span></button>";
    }

    /**
     * Retrieves formatted upvote count label
     *
     * @return string|int
     */
    public function get_formatted_count()
    {
        $count = $this->get_upvote_count();

        return (is_numeric($count) && $count > 0) ? Helpers::format_number($count) : 0;
    }

    /**
     * Retrieves proper content template
     *
     * @return string
     */
    public function get_content()
    {
        $icon = Helpers::get_template_part('partials/icon', ['icon' => 'thumbs-up'], false);
        $label = $this->get_formatted_count();

        return "<span>$icon<span data-upvote-count>$label</span></span>";
    }

    /**
     * Check per-voter transient rate limit to reduce vote spam
     *
     * @return bool True if allowed, false if rate-limited
     */
    private function check_rate_limit()
    {
        if (!function_exists('get_transient') || !function_exists('set_transient')) {
            return true;
        }

        $max_requests = (int) apply_filters('curato_upvote_rate_limit', 30);
        $key = 'curato_uv_rl_' . md5((string) $this->user_id);
        $hits = (int) get_transient($key);

        if ($hits >= $max_requests) {
            return false;
        }

        set_transient($key, $hits + 1, MINUTE_IN_SECONDS);

        return true;
    }

    /**
     * Toggles post upvote status and updates timestamped vote log
     *
     * @return array
     */
    private function toggle_upvote()
    {
        $upvoted = $this->is_upvoted();
        $current_counter = (int) get_post_meta($this->post_id, self::$db_key_count, true);
        $log = get_post_meta($this->post_id, self::$db_key_log, true);
        $log = is_array($log) ? $log : [];
        $voter_key = (string) $this->user_id;

        // Remove upvote from the post
        if ($upvoted) {
            delete_post_meta($this->post_id, self::$db_key, $this->user_id);
            update_post_meta($this->post_id, self::$db_key_count, ($current_counter == 0 ? 0 : $current_counter - 1));
            unset($log[$voter_key]);

            $response['status'] = 'remove';
        }

        // Upvote the post
        else {
            add_post_meta($this->post_id, self::$db_key, $this->user_id);
            update_post_meta($this->post_id, self::$db_key_count, ($current_counter + 1));
            $log[$voter_key] = time();

            $response['status'] = 'add';
        }

        update_post_meta($this->post_id, self::$db_key_log, $log);

        // Set proper response params
        $response['post'] = $this->post_id;
        $response['count'] = $this->get_upvote_count();
        $response['count_label'] = $this->get_formatted_count();
        $response['content'] = $this->get_content();

        return $response;
    }

    /**
     * Tests if the post is already upvoted
     *
     * @return boolean
     */
    public function is_upvoted()
    {
        if (!$this->user_id) {
            return false;
        }

        $voters = get_post_meta($this->post_id, self::$db_key);

        if (!is_array($voters) || empty($voters)) {
            return false;
        }

        return in_array((string) $this->user_id, array_map('strval', $voters), true);
    }

    /**
     * Utility retrieves upvote count for post,
     * returns appropriate number
     *
     * @return integer
     */
    public function get_upvote_count()
    {
        $old_count = (int) get_post_meta($this->post_id, self::$db_old_key, true);
        $old_count = (isset($old_count) && is_numeric($old_count)) ? $old_count : 0;

        $count = (int) get_post_meta($this->post_id, self::$db_key_count, true);
        $count = (isset($count) && is_numeric($count)) ? $count : 0;

        return $count + $old_count;
    }

    /**
     * Processes the upvote request
     *
     * @return void
     */
    public function process()
    {
        // Check required attributes
        if (!$this->post_id || !$this->user_id) {
            wp_send_json_error(__('Not permitted.', 'curato'));
        }

        if (!$this->check_rate_limit()) {
            wp_send_json_error(__('Too many requests. Please slow down.', 'curato'));
        }

        // Set proper Post meta values
        $params = $this->toggle_upvote();

        // Return success response
        wp_send_json_success($params);
    }
}
