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

        // Submissions
        add_action('wp_ajax_curato_submit_resource', [$this, 'submit_resource']);
        add_action('wp_ajax_nopriv_curato_submit_resource', [$this, 'submit_resource']);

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
