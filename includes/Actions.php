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

        // Explore directory live filter + pagination
        add_action('wp_ajax_curato_explore_directory', [$this, 'explore_directory']);
        add_action('wp_ajax_nopriv_curato_explore_directory', [$this, 'explore_directory']);

        // Embed SVG badge & backlink verifier
        add_action('template_redirect', [$this, 'maybe_render_embed_badge']);
        add_action('wp_ajax_curato_verify_backlink', [$this, 'verify_backlink']);
        add_action('wp_ajax_nopriv_curato_verify_backlink', [$this, 'verify_backlink']);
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

    /**
     * Live filter, search, sort, and paginate directory listings for Explore Directory section
     */
    public static function explore_directory()
    {
        $search   = isset($_REQUEST['search']) ? sanitize_text_field(wp_unslash($_REQUEST['search'])) : '';
        $category = isset($_REQUEST['category']) ? sanitize_title(wp_unslash($_REQUEST['category'])) : '';
        $sort     = isset($_REQUEST['sort']) ? sanitize_key(wp_unslash($_REQUEST['sort'])) : 'upvoted';
        $paged    = isset($_REQUEST['paged']) ? max(1, absint($_REQUEST['paged'])) : 1;
        $per_page = isset($_REQUEST['per_page']) ? min(24, max(3, absint($_REQUEST['per_page']))) : 9;

        $args = [
            'posts_per_page' => $per_page,
            'paged'          => $paged,
            'no_found_rows'  => false,
        ];

        if ($search !== '') {
            $args['s'] = $search;
        }

        if ($category !== '' && $category !== 'all') {
            $args['tax_query'] = [
                [
                    'taxonomy' => Helpers::get_collection_taxonomy(),
                    'field'    => 'slug',
                    'terms'    => $category,
                ],
            ];
        }

        if ($sort === 'featured') {
            $args['meta_query'] = [
                [
                    'key'     => Extensions\Launches::META_IS_FEATURED,
                    'value'   => ['1', 'on'],
                    'compare' => 'IN',
                ],
            ];
            $args['orderby'] = 'date';
            $args['order']   = 'DESC';
        } elseif ($sort === 'rated' && class_exists('Curato\\Addons\\Ratings\\Ratings')) {
            $args['meta_query'] = [
                'relation' => 'OR',
                'has_rating' => [
                    'key'     => \Curato\Addons\Ratings\Ratings::$db_key_average,
                    'compare' => 'EXISTS',
                    'type'    => 'DECIMAL(4,2)',
                ],
                'no_rating' => [
                    'key'     => \Curato\Addons\Ratings\Ratings::$db_key_average,
                    'compare' => 'NOT EXISTS',
                ],
            ];
            $args['orderby'] = [
                'has_rating' => 'DESC',
                'date'       => 'DESC',
            ];
        } elseif ($sort === 'newest') {
            $args['orderby'] = 'date';
            $args['order']   = 'DESC';
        } else {
            $args['meta_query'] = [
                'relation' => 'OR',
                'has_upvotes' => [
                    'key'     => Extensions\Upvotes::$db_key_count,
                    'compare' => 'EXISTS',
                    'type'    => 'NUMERIC',
                ],
                'no_upvotes' => [
                    'key'     => Extensions\Upvotes::$db_key_count,
                    'compare' => 'NOT EXISTS',
                ],
            ];
            $args['orderby'] = [
                'has_upvotes' => 'DESC',
                'date'        => 'DESC',
            ];
        }

        $query = Query::get_resources($args);

        $html = '';
        if ($query->have_posts()) {
            while ($query->have_posts()) : $query->the_post();
                $html .= Helpers::get_template_part('home/partials/explore-card', [], false);
            endwhile;
            wp_reset_postdata();
        } else {
            $html = '<div class="c-explore-empty"><p>' . esc_html__('No tools matched your filters. Try clearing your search or switching categories.', 'curato') . '</p></div>';
        }

        $total       = (int) $query->found_posts;
        $total_pages = max(1, (int) $query->max_num_pages);
        $start       = $total > 0 ? (($paged - 1) * $per_page) + 1 : 0;
        $end         = $total > 0 ? min($total, $paged * $per_page) : 0;
        $summary     = $total > 0
            ? sprintf(__('%1$d–%2$d of %3$d tools', 'curato'), $start, $end, $total)
            : __('0 tools', 'curato');

        wp_send_json_success([
            'html'       => $html,
            'pagination' => self::render_explore_pagination($paged, $total_pages),
            'summary'    => $summary,
            'total'      => $total,
        ]);
    }

    /**
     * Render compact pagination buttons for Explore Directory
     *
     * @param int $current
     * @param int $total_pages
     * @return string
     */
    public static function render_explore_pagination($current, $total_pages)
    {
        if ($total_pages <= 1) {
            return '';
        }

        $out = '<div class="c-explore-pagination">';
        $out .= '<button type="button" class="c-explore-page" data-explore-page="' . max(1, $current - 1) . '"' . ($current <= 1 ? ' disabled' : '') . '>' . esc_html__('Prev', 'curato') . '</button>';

        $pages = [];
        for ($i = 1; $i <= $total_pages; $i++) {
            if ($i === 1 || $i === $total_pages || abs($i - $current) <= 1) {
                $pages[] = $i;
            }
        }

        $prev_p = 0;
        foreach ($pages as $p) {
            if ($prev_p && $p - $prev_p > 1) {
                $out .= '<span class="c-explore-ellipsis">…</span>';
            }
            $active = ($p === $current) ? ' is-active' : '';
            $out .= '<button type="button" class="c-explore-page' . $active . '" data-explore-page="' . (int) $p . '">' . (int) $p . '</button>';
            $prev_p = $p;
        }

        $out .= '<button type="button" class="c-explore-page" data-explore-page="' . min($total_pages, $current + 1) . '"' . ($current >= $total_pages ? ' disabled' : '') . '>' . esc_html__('Next', 'curato') . '</button>';
        $out .= '</div>';

        return $out;
    }

    /**
     * Serve a crisp SVG embed badge when ?curato_badge=<post_id> is requested
     */
    public static function maybe_render_embed_badge()
    {
        if (!isset($_GET['curato_badge'])) {
            return;
        }

        $post_id   = absint($_GET['curato_badge']);
        $site_name = wp_strip_all_tags(get_bloginfo('name'));
        $label     = mb_strimwidth($site_name, 0, 22, '…');
        $subtitle  = sprintf(__('Featured on %s', 'curato'), $label);

        status_header(200);
        header('Content-Type: image/svg+xml; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        header('X-Content-Type-Options: nosniff');

        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo '<svg xmlns="http://www.w3.org/2000/svg" width="230" height="54" viewBox="0 0 230 54" role="img" aria-label="' . esc_attr($subtitle) . '">';
        echo '<rect x="0.5" y="0.5" width="229" height="53" rx="10" fill="#ffffff" stroke="#e4e4e7"/>';
        echo '<rect x="10" y="10" width="34" height="34" rx="8" fill="#09090b"/>';
        echo '<path d="M27 18.5l2.2 4.5 5 .7-3.6 3.5.9 5-4.5-2.4-4.5 2.4.9-5-3.6-3.5 5-.7z" fill="#facc15"/>';
        echo '<text x="54" y="23" font-family="-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif" font-size="9" font-weight="700" letter-spacing="0.06em" fill="#71717a">LISTED ON</text>';
        echo '<text x="54" y="38" font-family="-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif" font-size="12.5" font-weight="700" fill="#09090b">' . esc_html($subtitle) . '</text>';
        echo '</svg>';
        exit;
    }

    /**
     * Verify whether a submitted tool's website contains an active backlink to this site
     */
    public static function verify_backlink()
    {
        check_ajax_referer('curato_verify_backlink', 'nonce');

        $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
        $url     = isset($_POST['url']) ? esc_url_raw(wp_unslash($_POST['url'])) : '';

        if (!$post_id || get_post_type($post_id) !== Helpers::get_resource_post_type()) {
            wp_send_json_error(__('Invalid listing ID.', 'curato'));
        }

        if ($url === '') {
            $url = Helpers::get_resource_website($post_id);
        }

        if ($url === '' || !wp_http_validate_url($url)) {
            wp_send_json_error(__('Please enter a valid website URL to verify.', 'curato'));
        }

        $response = wp_remote_get($url, [
            'timeout'    => 10,
            'user-agent' => 'CuratoBacklinkVerifier/1.0 (+' . home_url('/') . ')',
        ]);

        if (is_wp_error($response)) {
            wp_send_json_error(__('Could not reach that URL right now. Please check the URL and try again.', 'curato'));
        }

        $html      = (string) wp_remote_retrieve_body($response);
        $site_host = (string) wp_parse_url(home_url('/'), PHP_URL_HOST);
        $site_host = preg_replace('/^www\./i', '', $site_host);
        $found     = false;

        if ($html !== '' && $site_host !== '') {
            $pattern = '#<a\b[^>]*href=["\'][^"\']*' . preg_quote($site_host, '#') . '[^"\']*["\'][^>]*>#i';
            $found   = (bool) preg_match($pattern, $html);
        }

        update_post_meta($post_id, '_curato_backlink_checked_at', time());

        if ($found) {
            update_post_meta($post_id, '_curato_backlink_verified', '1');
            update_post_meta($post_id, '_curato_backlink_url', $url);
            wp_send_json_success([
                'verified' => true,
                'message'  => __('Backlink verified! Thank you for linking back.', 'curato'),
            ]);
        }

        update_post_meta($post_id, '_curato_backlink_verified', '0');

        wp_send_json_error(sprintf(
            __('Backlink to %s was not found on that page yet. Make sure you pasted the embed HTML and try again.', 'curato'),
            $site_host
        ));
    }
}
