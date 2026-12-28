<?php

namespace Curato;

/**
 * AJAX action callbacks
 *
 * @package WordPress
 * @subpackage Curato
 */
class Actions
{
    /**
     * Class constructor
     *
     * @return void
     */
    function __construct()
    {
        // Lazy loading posts
        add_action('wp_ajax_curato_load_posts', [$this, 'load_posts']);
        add_action('wp_ajax_nopriv_curato_load_posts', [$this, 'load_posts']);

        // Submissions & OG preview
        add_action('wp_ajax_curato_submit_resource', [$this, 'submit_resource']);
        add_action('wp_ajax_nopriv_curato_submit_resource', [$this, 'submit_resource']);
        add_action('wp_ajax_curato_fetch_og_preview', [$this, 'fetch_og_preview']);
        add_action('wp_ajax_nopriv_curato_fetch_og_preview', [$this, 'fetch_og_preview']);

        // Bookmarks
        add_action('wp_ajax_curato_toggle_bookmark', [$this, 'toggle_bookmark']);
        add_action('wp_ajax_nopriv_curato_toggle_bookmark', [$this, 'toggle_bookmark']);

        // Upvotes
        add_action('wp_ajax_curato_toggle_upvote', [$this, 'toggle_upvote']);
        add_action('wp_ajax_nopriv_curato_toggle_upvote', [$this, 'toggle_upvote']);
    }

    /**
     * Process lazy loading posts
     */
    public static function load_posts()
    {
        $template = '';

        $query_vars = json_decode(stripslashes($_REQUEST['queryVars']), true);
        $query_vars['paged'] = $_REQUEST['page'];

        $query = new \WP_Query($query_vars);
        $GLOBALS['wp_query'] = $query;

        if ($query->have_posts()) {
            while ($query->have_posts()) : $query->the_post();
                if (isset($query->query['s'])) {
                    $template .= Helpers::get_template_part(['sections/entry', 'resource'], [], false);
                } else {
                    $template .= Helpers::get_template_part('sections/tile-' . Helpers::get_template_slug(get_post_type()), [], false);
                }
            endwhile;
        }

        if (!empty($template)) {
            wp_send_json_success($template);
        }

        wp_send_json_error(__('No more results found.', 'curato'));
    }

    /**
     * Process submission callback
     */
    public static function submit_resource()
    {
        if (!is_user_logged_in() && !Helpers::get_theme_option('allow_guest_submissions')) {
            wp_send_json_error(__('Please sign in to submit a resource.', 'curato'), 403);
        }

        // Validate nonce token.
        check_ajax_referer('submit_resource', 'nonce');

        $submissions = new Extensions\Submissions($_REQUEST);
        $submissions->process();
    }

    /**
     * Fetch Open Graph preview image for a submitted website URL
     */
    public static function fetch_og_preview()
    {
        if (!is_user_logged_in() && !Helpers::get_theme_option('allow_guest_submissions')) {
            wp_send_json_error(__('Please sign in first.', 'curato'), 403);
        }

        check_ajax_referer('submit_resource', 'nonce');

        $url = isset($_REQUEST['url']) ? esc_url_raw(wp_unslash($_REQUEST['url'])) : '';
        if ($url === '' || !wp_http_validate_url($url)) {
            wp_send_json_error(__('Please enter a valid website URL first.', 'curato'));
        }

        $image_url = Helpers::fetch_og_image($url);
        if (!$image_url) {
            wp_send_json_error(__('No Open Graph preview image was found on that URL. You can upload your own image instead.', 'curato'));
        }

        wp_send_json_success(['image_url' => $image_url]);
    }

    /**
     * Process bookmark callback
     */
    public static function toggle_bookmark()
    {
        $bookmarks = new Extensions\Bookmarks($_REQUEST['actionPostId']);
        $bookmarks->process();
    }

    /**
     * Process upvote callback
     */
    public static function toggle_upvote()
    {
        if (!is_user_logged_in() && !Extensions\Upvotes::guest_allowed()) {
            wp_send_json_error(__('Please sign in to upvote.', 'curato'), 403);
        }

        $upvotes = new Extensions\Upvotes($_REQUEST['actionPostId']);
        $upvotes->process();
    }
}
