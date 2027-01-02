<?php

namespace Curato;

use Curato\Customizer;
use Curato\Settings\Addons;

/**
 * Theme specific helpers.
 *
 * @package WordPress
 * @subpackage Curato
 */
class Helpers
{
    /**
     * Get theme option alias
     *
     * @param string $name    Option name
     * @param mixed  $default Default value
     */
    public static function get_theme_option($name, $default = false)
    {
        return Customizer::get_theme_option($name, $default);
    }

    /**
     * Check if Curato addon is enabled
     * (All addons are now freely available)
     *
     * @param string $addon   Addon slug
     *
     * @return bool
     */
    public static function is_addon_enabled($addon)
    {
        $option_name = Addons::get_instance()->get_option_name();
        $option = get_option($option_name);

        // All addons are now available, just check if enabled in settings
        return !empty($option[$addon]);
    }

    /**
     * Check if the API response is valid
     *
     * @param object $response Remote API response object
     *
     * @return boolean
     */
    public static function is_valid_response($response)
    {
        return
            !is_wp_error($response)
            && 200 == wp_remote_retrieve_response_code($response)
            && !empty(wp_remote_retrieve_body($response));
    }

    /**
     * Get the configured directory item post type slug (default: 'resource')
     *
     * Can be set via CURATO_RESOURCE_POST_TYPE constant, the 'curato_resource_post_type'
     * option, or the 'curato_resource_post_type' filter.
     *
     * @return string
     */
    public static function get_resource_post_type()
    {
        $post_type = defined('CURATO_RESOURCE_POST_TYPE')
            ? CURATO_RESOURCE_POST_TYPE
            : get_option('curato_resource_post_type', 'resource');

        $post_type = sanitize_key($post_type ?: 'resource');

        return apply_filters('curato_resource_post_type', $post_type ?: 'resource');
    }

    /**
     * Get the configured hierarchical collection/category taxonomy slug (default: 'resource-collection')
     *
     * @return string
     */
    public static function get_collection_taxonomy()
    {
        $taxonomy = defined('CURATO_COLLECTION_TAXONOMY')
            ? CURATO_COLLECTION_TAXONOMY
            : get_option('curato_collection_taxonomy', 'resource-collection');

        $taxonomy = sanitize_key($taxonomy ?: 'resource-collection');

        return apply_filters('curato_collection_taxonomy', $taxonomy ?: 'resource-collection');
    }

    /**
     * Get the configured flat tag taxonomy slug (default: 'resource-tag')
     *
     * @return string
     */
    public static function get_tag_taxonomy()
    {
        $taxonomy = defined('CURATO_TAG_TAXONOMY')
            ? CURATO_TAG_TAXONOMY
            : get_option('curato_tag_taxonomy', 'resource-tag');

        $taxonomy = sanitize_key($taxonomy ?: 'resource-tag');

        return apply_filters('curato_tag_taxonomy', $taxonomy ?: 'resource-tag');
    }

    /**
     * Determine whether Curato should register the directory post type and taxonomies.
     * Disable this when another plugin (e.g., JetEngine or CPT UI) already registers them.
     *
     * @return bool
     */
    public static function should_register_directory_types()
    {
        $register = defined('CURATO_REGISTER_DIRECTORY_TYPES')
            ? (bool) CURATO_REGISTER_DIRECTORY_TYPES
            : !get_option('curato_external_directory_types', false);

        return (bool) apply_filters('curato_register_directory_types', $register);
    }

    /**
     * Resolve the dedicated submission page URL (never opens a popup).
     *
     * Checks Customizer submit_page option, then any published page using
     * page-submit.php or containing [curato-submit] / wp:curato/submit,
     * falling back to /submit/.
     *
     * @return string
     */
    public static function get_submit_page_url()
    {
        $assigned_id = (int) self::get_theme_option('submit_page', 0);
        if ($assigned_id > 0 && get_post_status($assigned_id) === 'publish') {
            $url = get_permalink($assigned_id);
            if ($url) {
                return $url;
            }
        }

        // Check pages using the dedicated page-submit.php template
        if (function_exists('get_pages')) {
            $template_pages = get_pages([
                'meta_key'   => '_wp_page_template',
                'meta_value' => 'page-submit.php',
                'number'     => 1,
            ]);
            if (!empty($template_pages[0]->ID)) {
                return get_permalink($template_pages[0]->ID);
            }
        }

        // Check common slug fallback
        if (function_exists('get_page_by_path')) {
            $by_slug = get_page_by_path('submit');
            if ($by_slug && $by_slug->post_status === 'publish') {
                return get_permalink($by_slug->ID);
            }
        }

        return apply_filters('curato_submit_page_url', home_url('/submit/'));
    }

    /**
     * Check whether the current user can edit a given directory listing from the frontend.
     *
     * @param int $post_id Listing post ID.
     * @return bool
     */
    public static function can_user_edit_listing($post_id)
    {
        $post_id = absint($post_id);
        if (!$post_id || !is_user_logged_in()) {
            return false;
        }

        $post = get_post($post_id);
        if (!$post || $post->post_type !== self::get_resource_post_type() || $post->post_status === 'trash') {
            return false;
        }

        $is_owner = ((int) $post->post_author === (int) get_current_user_id());
        $can_edit = $is_owner || current_user_can('edit_post', $post->ID);

        return (bool) apply_filters('curato_can_user_edit_listing', $can_edit, $post->ID, get_current_user_id());
    }

    /**
     * Get the frontend edit URL for a directory listing if the current user can edit it.
     *
     * @param int $post_id Listing post ID.
     * @return string
     */
    public static function get_edit_listing_url($post_id)
    {
        $post_id = absint($post_id);
        if (!self::can_user_edit_listing($post_id)) {
            return '';
        }

        return apply_filters('curato_edit_listing_url', add_query_arg('edit', $post_id, self::get_submit_page_url()), $post_id);
    }

    /**
     * Get the SVG badge URL for a directory listing.
     *
     * @param int $post_id Listing post ID.
     * @return string
     */
    public static function get_embed_badge_svg_url($post_id)
    {
        return add_query_arg('curato_badge', absint($post_id), home_url('/'));
    }

    /**
     * Build the HTML embed snippet for a directory listing badge.
     *
     * @param int $post_id Listing post ID.
     * @return string
     */
    public static function get_embed_badge_html($post_id)
    {
        $post_id   = absint($post_id);
        $site_name = get_bloginfo('name');
        $title     = get_the_title($post_id);
        $link      = get_permalink($post_id) ?: home_url('/');
        $svg_url   = self::get_embed_badge_svg_url($post_id);
        $alt       = sprintf(__('%1$s on %2$s', 'curato'), $title, $site_name);

        return '<a href="' . esc_url($link) . '" target="_blank" rel="noopener"><img src="' . esc_url($svg_url) . '" alt="' . esc_attr($alt) . '" width="230" height="54" /></a>';
    }

    /**
     * Available built-in homepage layouts
     *
     * @return array
     */
    public static function get_homepage_layouts()
    {
        return apply_filters('curato_homepage_layouts', [
            'launch' => [
                'title'       => __('Launch Board', 'curato'),
                'subtitle'    => __('Product Hunt-style feed', 'curato'),
                'description' => __('Compact hero + 2-column tabbed upvote leaderboard with a sticky categories & submit sidebar.', 'curato'),
            ],
            'directory' => [
                'title'       => __('Directory Hub', 'curato'),
                'subtitle'    => __('Search-first SaaS directory', 'curato'),
                'description' => __('Big search hero with category quick pills, featured/latest card grid, categories showcase, and blog.', 'curato'),
            ],
            'editorial' => [
                'title'       => __('Editorial Showcase', 'curato'),
                'subtitle'    => __('Spotlight & curated picks', 'curato'),
                'description' => __('Full-width #1 featured product spotlight, compact Top 5 picks list, category cards, and latest articles.', 'curato'),
            ],
        ]);
    }

    /**
     * Get the currently selected homepage layout slug
     *
     * @return string launch|directory|editorial
     */
    public static function get_active_homepage_layout()
    {
        $layouts = self::get_homepage_layouts();
        $selected = (string) self::get_theme_option('homepage_layout', 'launch');

        return isset($layouts[$selected]) ? $selected : 'launch';
    }

    /**
     * Map the configured directory post type slug to the theme's 'resource' template slug
     *
     * @param string|null $post_type
     * @return string
     */
    public static function get_template_slug($post_type = null)
    {
        $post_type = $post_type ?: get_post_type();

        return ($post_type === self::get_resource_post_type()) ? 'resource' : $post_type;
    }

    /**
     * Check if feature is enabled in customizer
     */
    public static function is_feature_enabled($feature, $post_type, $check_type = true)
    {
        $resource_type = self::get_resource_post_type();
        $option_type   = ($post_type === $resource_type) ? 'resource' : $post_type;
        $target_type   = ($post_type === 'resource') ? $resource_type : $post_type;

        return !self::get_theme_option("disable_{$option_type}_{$feature}") && ($check_type ? get_post_type() == $target_type : true);
    }

    /**
     * Renders the contents of the given template and return or outputs it
     *
     * @param string $template 	The name of the template to render (without .php)
     * @param array  $params    The PHP variables for the template
     * @param bool   $output    Whether the result should be returned or outputted
     *
     * @return string           The contents of the template.
     */
    public static function get_template_part($template, $params = [], $output = true)
    {
        if (!$output) {
            ob_start();
        }

        if (is_array($template)) {
            $template = implode('-', $template);
        }

        if (empty($params)) {
            get_template_part(THEME_TEMPLATES_PATH . $template);
        } elseif ($template_file = locate_template(THEME_TEMPLATES_PATH . "{$template}.php", false, false)) {
            extract($params, EXTR_SKIP);
            require($template_file);
        }

        if (!$output) {
            return ob_get_clean();
        }
    }

    /**
     * Checks if the technical requirements are met.
     */
    public static function check_requirements()
    {
        global $wp_version;

        $php_version = phpversion();
        $php_min_version = '7.4.0';
        $wp_min_version = '5.0';
        $notices = [];

        if (version_compare($php_min_version, $php_version, '>')) {
            $notices[] = [
                'type' => 'error',
                'message' => sprintf(
                    __('Curato requires PHP %1$s or greater. You have %2$s.', 'curato'),
                    $php_min_version,
                    $php_version
                ),
            ];
        }

        if (version_compare($wp_min_version, $wp_version, '>')) {
            $notices[] = [
                'type' => 'error',
                'message' => sprintf(
                    __('Curato requires WordPress %1$s or greater. You have %2$s.', 'curato'),
                    $wp_min_version,
                    $wp_version
                ),
            ];
        }

        return $notices;
    }

    /**
     * Builds class string based on name and modifiers
     *
     * @param  string $name 			Base class name
     * @param  string[] $modifiers,... 	Class name modifiers
     *
     * @return string
     */
    public static function class_name($name = '', $modifiers = null)
    {
        if (!is_string($name) || empty($name)) {
            return '';
        }

        $modifiers = array_slice(func_get_args(), 1);
        $classes   = [$name];

        foreach ($modifiers as $modifier) {
            if (!empty($modifier)) {
                if (is_array($modifier)) {
                    foreach ($modifier as $modifier) {
                        if (!empty($modifier)) {
                            $classes[] = $name . '--' . $modifier;
                        }
                    }
                } elseif (is_string($modifier)) {
                    $classes[] = $name . '--' . $modifier;
                }
            }
        }

        return implode(' ', $classes);
    }

    /**
     * Get active CAPTCHA configuration (Cloudflare Turnstile or Google reCAPTCHA).
     *
     * @return array
     */
    public static function get_captcha_config()
    {
        $provider = get_option('curato_captcha_provider', '');

        // Backwards compatibility with legacy Customizer reCAPTCHA setting
        if ($provider === '' && self::get_theme_option('recaptcha_enabled')) {
            $provider = 'recaptcha';
        }

        // Auto-detect existing Cloudflare Turnstile plugin keys if Curato's provider hasn't been configured yet
        if ($provider === '' && get_option('cfturnstile_key', '') !== '' && get_option('cfturnstile_secret', '') !== '') {
            $provider = 'turnstile';
        }

        if ($provider === 'turnstile') {
            $site_key   = (string) get_option('curato_turnstile_site_key', '');
            $secret_key = (string) get_option('curato_turnstile_secret_key', '');
            if ($site_key === '' && $secret_key === '') {
                $site_key   = (string) get_option('cfturnstile_key', '');
                $secret_key = (string) get_option('cfturnstile_secret', '');
            }

            return [
                'provider'    => 'turnstile',
                'site_key'    => $site_key,
                'secret_key'  => $secret_key,
                'theme'       => (string) get_option('curato_turnstile_theme', 'auto'),
                'on_register' => (bool) get_option('curato_captcha_on_register', true),
                'on_login'    => (bool) get_option('curato_captcha_on_login', false),
                'on_submit'   => (bool) get_option('curato_captcha_on_submit', true),
            ];
        }

        if ($provider === 'recaptcha') {
            return [
                'provider'    => 'recaptcha',
                'site_key'    => (string) self::get_theme_option('recaptcha_site_key'),
                'secret_key'  => (string) self::get_theme_option('recaptcha_secret_key'),
                'theme'       => 'light',
                'on_register' => (bool) get_option('curato_captcha_on_register', true),
                'on_login'    => (bool) get_option('curato_captcha_on_login', false),
                'on_submit'   => (bool) get_option('curato_captcha_on_submit', true),
            ];
        }

        return [
            'provider'    => 'none',
            'site_key'    => '',
            'secret_key'  => '',
            'theme'       => 'auto',
            'on_register' => false,
            'on_login'    => false,
            'on_submit'   => false,
        ];
    }

    /**
     * Check whether CAPTCHA is configured and enabled for a specific form context.
     *
     * @param string $context One of 'register', 'login', 'submit'.
     * @return bool
     */
    public static function is_captcha_enabled_for($context = 'register')
    {
        $config = self::get_captcha_config();

        if ($config['provider'] === 'none' || empty($config['site_key'])) {
            return false;
        }

        $key = 'on_' . $context;

        return !empty($config[$key]);
    }

    /**
     * Output the CAPTCHA widget markup for the active provider.
     *
     * @param string $element_id Element ID for reCAPTCHA explicit rendering.
     * @return void
     */
    public static function render_captcha_widget($element_id = 'curato-captcha')
    {
        $config = self::get_captcha_config();

        if ($config['provider'] === 'none' || empty($config['site_key'])) {
            return;
        }

        if ($config['provider'] === 'turnstile') {
            printf(
                '<div class="cf-turnstile" data-sitekey="%s" data-theme="%s"></div>',
                esc_attr($config['site_key']),
                esc_attr($config['theme'])
            );
            return;
        }

        printf('<div class="g-recaptcha" id="%s"></div>', esc_attr($element_id));
    }

    /**
     * Verify CAPTCHA response token for Cloudflare Turnstile or Google reCAPTCHA.
     *
     * @param string|null $response Token from form submission.
     * @param string      $context  Form context ('register', 'login', 'submit').
     * @return bool
     */
    public static function verify_captcha($response = null, $context = 'register')
    {
        $config = self::get_captcha_config();

        if (!self::is_captcha_enabled_for($context)) {
            return true;
        }

        if ($config['provider'] === 'turnstile') {
            $token = $response !== null ? $response : (isset($_POST['cf-turnstile-response']) ? wp_unslash($_POST['cf-turnstile-response']) : '');
            $token = trim((string) $token);

            if ($token === '') {
                return false;
            }

            if (empty($config['secret_key'])) {
                return true;
            }

            $body = [
                'secret'   => $config['secret_key'],
                'response' => $token,
            ];

            if (!empty($_SERVER['REMOTE_ADDR'])) {
                $body['remoteip'] = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']));
            }

            $remote_response = wp_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'timeout' => 10,
                'body'    => $body,
            ]);

            if (is_wp_error($remote_response) || wp_remote_retrieve_response_code($remote_response) !== 200) {
                return false;
            }

            $decoded = json_decode(wp_remote_retrieve_body($remote_response));

            return !empty($decoded->success);
        }

        // Google reCAPTCHA
        $token = $response !== null ? $response : (isset($_POST['g-recaptcha-response']) ? wp_unslash($_POST['g-recaptcha-response']) : '');
        $token = trim((string) $token);

        if ($token === '') {
            return false;
        }

        if (empty($config['secret_key'])) {
            return true;
        }

        $remote_response = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', [
            'timeout' => 10,
            'body'    => [
                'secret'   => $config['secret_key'],
                'response' => $token,
            ],
        ]);

        if (is_wp_error($remote_response) || wp_remote_retrieve_response_code($remote_response) !== 200) {
            return false;
        }

        $decoded = json_decode(wp_remote_retrieve_body($remote_response));

        return !empty($decoded->success);
    }

    /**
     * Backwards-compatible wrapper for reCAPTCHA verification.
     *
     * @return bool True if the CAPTCHA is OK, otherwise false.
     */
    public static function verify_recaptcha($response)
    {
        return self::verify_captcha($response, 'submit');
    }

    /**
     * Get socials
     */
    public static function get_socials()
    {
        $socials = [];

        foreach (Customizer::get_socials() as $social) {
            $value = self::get_theme_option(strtolower($social));

            if ($value) {
                $socials[$social] = $value;
            }
        }

        return $socials;
    }

    /**
     * Get post counter
     */
    public static function get_post_count($post_type, $post_status)
    {
        $counter = wp_count_posts($post_type);

        return $counter->$post_status;
    }

    /**
     * Create title for post and pages OG tags
     */
    public static function get_og_title()
    {
        if (!self::get_theme_option('disable_og_branding')) {
            $title = sprintf(esc_html__('%s on %s', 'curato'), get_the_title(), get_bloginfo('name'));
        } else {
            $title = get_the_title();
        }

        return $title;
    }

    /**
     * Create meta description for post and pages
     */
    public static function get_meta_description()
    {
        global $post;

        if (is_front_page()) {
            $description = get_bloginfo('description');
        } elseif (is_single() || is_page()) {
            $description = self::get_custom_excerpt($post->post_content, $post->post_excerpt);
            $description = strip_tags($description);
            $description = str_replace('"', '\'', $description);
        }

        return isset($description) ? $description : '';
    }

    /**
     * Custom excerpt function
     */
    public static function get_custom_excerpt($text, $excerpt)
    {
        if ($excerpt) return $excerpt;

        $text = strip_shortcodes($text);
        $text = apply_filters('the_content', $text);
        $text = str_replace(']]>', ']]&gt;', $text);
        $text = strip_tags($text);

        $excerpt_length = apply_filters('excerpt_length', 55);
        $excerpt_more = apply_filters('excerpt_more', ' ' . '[...]');
        $words = preg_split("/[\n
			]+/", $text, $excerpt_length + 1, PREG_SPLIT_NO_EMPTY);

        if (count($words) > $excerpt_length) {
            array_pop($words);
            $text = implode(' ', $words);
            $text = $text . $excerpt_more;
        } else {
            $text = implode(' ', $words);
        }

        $text = str_replace('"', '\'', strip_tags($text));

        return apply_filters('wp_trim_excerpt', $text);
    }

    /**
     * Get menu items
     */
    public static function get_menu_items($location)
    {
        if (($locations = get_nav_menu_locations()) && isset($locations[$location])) {
            $menu = wp_get_nav_menu_object($locations[$location]);

            if ($menu) {
                return wp_get_nav_menu_items($menu->term_id);
            }
        }

        return false;
    }

    /**
     * Recursively get taxonomy and its children
     */
    public static function get_taxonomy_hierarchy($taxonomy, $args = [], $parent = 0)
    {
        $children = [];
        $taxonomy = is_array($taxonomy) ? array_shift($taxonomy) : $taxonomy;

        $terms = get_terms($taxonomy, wp_parse_args($args, ['parent' => $parent]));

        if (!empty($terms) && !is_wp_error($terms)) {
            foreach ($terms as $term) {
                $term->children = self::get_taxonomy_hierarchy($taxonomy, $args, $term->term_id);

                $children[$term->term_id] = $term;
            }

            return $children;
        }

        return null;
    }

    /**
     * Recursively display taxonomy and its children
     */
    public static function display_terms($terms, $level = 0)
    {
        foreach ($terms as $term) {
            echo '<option value="' . $term->term_id . '">' . str_repeat('&horbar;', $level) . ($level ? '&nbsp;' : '') . $term->name . '</option>';

            if ($term->children) {
                self::display_terms($term->children, $level + 1);
            }
        }
    }

    /**
     * Conditionally display post terms
     */
    public static function display_term_list($terms, $args = [])
    {
        $args = array_merge([
            'type'     => 'link',
            'quantity' => -1,
        ], $args);

        $output = '';
        $count = count($terms);

        // Max length of post term (set 0 to display full term)
        $term_max_length = apply_filters('curato_term_max_length', 25);

        if ($args['quantity'] > 0 && $args['quantity'] < $count && apply_filters('curato_shuffle_terms', false)) {
            shuffle($terms);
        }

        foreach ($terms as $key => $term) {
            if ($args['quantity'] < 0 || $args['quantity'] > $key) {
                if ($args['type'] == 'link') {
                    $output .= '<a href="' . esc_url(get_term_link($term->term_id)) . '">' . esc_html(self::truncate_string($term->name, $term_max_length)) . '</a>';
                }

                if ($args['type'] == 'text') {
                    $output .= '<span>' . esc_html(self::truncate_string($term->name, $term_max_length)) . '</span>';
                }
            }
        }

        return $output;
    }

    /**
     * Get primary resource website link
     */
    public static function get_resource_website($resource_id)
    {
        $key_prefix = '_' . THEME_SLUG . '_resource_';

        $website = get_post_meta($resource_id, $key_prefix . 'website', true);
        $links = function_exists('get_field') ? \get_field($key_prefix . 'links', $resource_id) : [];

        if (empty($website)) {
            $custom_meta_key = defined('CURATO_WEBSITE_META_KEY')
                ? CURATO_WEBSITE_META_KEY
                : get_option('curato_website_meta_key', '');

            if (!empty($custom_meta_key)) {
                $website = get_post_meta($resource_id, sanitize_key($custom_meta_key), true);
            }
        }

        if (empty($website) && !empty($links[0]['link']['url'])) {
            $website = $links[0]['link']['url'];
        }

        $website = apply_filters('curato_resource_website_url', $website, $resource_id);

        return !empty($website) ? esc_url($website) : false;
    }

    /**
     * Create external links
     */
    public static function render_external_link($url, $affiliated = false)
    {
        // If affiliate ID is set
        if ($affiliated && !empty(self::get_theme_option('affiliate_id'))) {
            return self::get_external_link($url, [
                'aff' => self::get_theme_option('affiliate_id')
            ]);
        }

        // If referral is not disabled
        if (!self::get_theme_option('disable_ref')) {
            return self::get_external_link($url, [
                'ref' => str_replace('-', '', sanitize_title(get_bloginfo('name')))
            ]);
        }

        // Return original URL
        return self::get_external_link($url);
    }

    /**
     * Get external links
     */
    public static function get_external_link($url, $data = [])
    {
        // Check if URL contains any query parameters
        $prefix = preg_match('(\&|\?)', $url) === 1 ? '&' : '?';

        // Build query string
        $query = http_build_query($data);

        // Return original URL
        return esc_url($url . (!empty($query) ? $prefix . $query : ''));
    }

    /**
     * Template for comments, without pingbacks or trackbacks
     */
    public static function comment_template($comment, $args, $depth)
    {
        if ($comment->comment_type == 'pingback' || $comment->comment_type == 'trackback') {
            return;
        }

        $tag = ('div' === $args['style']) ? 'div' : 'li';
        $is_maker = !self::get_theme_option('disable_maker_badge') && \Curato\Extensions\Launches::is_comment_by_maker($comment, (int) $comment->comment_post_ID);
        $comment_class = $is_maker ? 'c-comment c-comment--maker' : 'c-comment';
?>
        <<?php echo $tag; ?> <?php comment_class($comment_class); ?> id="comment-<?php comment_ID(); ?>">
            <article class="c-comment__body">
                <?php if ($args['avatar_size'] != 0) : ?>
                    <figure class="c-comment__image">
                        <?php echo get_avatar($comment, $args['avatar_size']); ?>
                    </figure>
                <?php endif; ?>

                <div class="c-comment__info">
                    <h4 class="c-comment__title c-heading c-heading--h5"><?php echo get_comment_author_link(); ?></h4>
                    <?php if ($is_maker) : ?>
                        <span class="c-badge c-badge--maker" title="<?php esc_attr_e('Product maker', 'curato'); ?>">
                            <?php echo self::get_template_part('partials/icon', ['icon' => 'badge-check'], false); ?>
                            <?php esc_html_e('Maker', 'curato'); ?>
                        </span>
                    <?php endif; ?>
                    <a href="<?php echo get_comment_link(); ?>">
                        <time class="c-comment__date" datetime="<?php comment_time('c'); ?>" title="<?php comment_time('Y-m-d H:i'); ?>">
                            <?php echo get_comment_time(get_option('date_format'), false, true); ?>
                        </time>
                    </a>

                    <div class="c-comment__content c-content c-content--type">
                        <?php comment_text(); ?>
                    </div>

                    <div class="c-comment__reply">
                        <?php comment_reply_link(array_merge($args, ['reply_text' => self::get_template_part('partials/icon', ['icon' => 'reply'], false) . esc_html__('Reply', 'curato'), 'depth' => $depth, 'max_depth' => $args['max_depth']])); ?>
                    </div>

                    <?php if (!$comment->comment_approved) : ?>
                        <p class="c-comment__note"><?php esc_html_e('Your comment is awaiting moderation.', 'curato'); ?></p>
                    <?php endif; ?>
                </div>
            </article>
    <?php
    }

    /**
     * Add post meta from the array
     */
    public static function add_post_meta($post_ID, $meta_values, $allowed_types, $unique = true)
    {
        if (!in_array(get_post_type($post_ID), $allowed_types)) {
            return $post_ID;
        }

        foreach ($meta_values as $meta => $value) {
            add_post_meta($post_ID, $meta, $value, $unique);
        }

        return $post_ID;
    }

    /**
     * Get current page attribute
     */
    public static function get_current_page()
    {
        if (get_query_var('paged')) {
            return get_query_var('paged');
        } elseif (get_query_var('page')) {
            return get_query_var('page');
        } else {
            return 1;
        }
    }

    /**
     * Truncate long strings
     */
    public static function truncate_string($str, $chars, $to_space = true, $replacement = '&hellip;')
    {
        $str = strip_tags($str);

        if ($chars == 0 || $chars > strlen($str)) {
            return $str;
        }

        $str = substr($str, 0, $chars);
        $space_pos = strrpos($str, ' ');

        if ($to_space && $space_pos >= 0) {
            $str = substr($str, 0, strrpos($str, ' '));
        }

        return ($str . $replacement);
    }

    /**
     * Get popular fonts from Google Fonts API
     */
    public static function get_google_fonts($api_key, $sort = 'popularity')
    {
        $ch = curl_init("https://www.googleapis.com/webfonts/v1/webfonts?key=$api_key&sort=$sort");
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $fonts = json_decode($response, true);

        if ($http_code == 200 && !empty($fonts)) {
            return $fonts['items'];
        }

        return null;
    }

    /**
     * Parse Google Fonts url
     */
    public static function get_google_fonts_url($fonts = [])
    {
        $font_families = [];

        foreach ($fonts as $font) {
            if (!array_key_exists($font, $font_families)) {
                $font_families[$font] = "{$font}:400,700";
            }
        }

        $query_args = [
            'family' => urlencode(implode('|', array_values($font_families))),
            'subset' => urlencode('latin,latin-ext'),
        ];

        return esc_url(add_query_arg($query_args, '//fonts.googleapis.com/css'));
    }

    /**
     * Get file extension by content mime type
     */
    public static function get_extension_by_mime($mime)
    {
        $extensions = [
            'image/jpeg'     => '.jpeg',
            'image/jpg'     => '.jpg',
            'image/png'     => '.png',
            'image/gif'     => '.gif',
            'image/bmp'     => '.bmp',
            'image/webp'     => '.webp',
            'image/svg+xml' => '.svg',
        ];

        return $extensions[$mime];
    }

    /**
     * Pulls the image content into the svg markup
     */
    public static function get_svg_content($path)
    {
        if (!empty($path) && $svg_file = @file_get_contents($path)) {
            $position = strpos($svg_file, '<svg');
            return substr($svg_file, $position);
        }

        return "<img src='$path' alt='' />";
    }

    /**
     * Converts svg content to base64 encoded
     */
    public static function svg_to_base64($path)
    {
        if (!empty($path) && $svg_file = @file_get_contents($path)) {
            return 'data:image/svg+xml;base64,' . base64_encode($svg_file);
        }
    }

    /**
     * Geneterates random string
     */
    public static function get_salt($length = 5)
    {
        return substr(md5(rand()), 0, $length);
    }

    /**
     * Utility to find if key/value pair exists in array
     */
    public static function find_key_value($array, $key, $val)
    {
        foreach ($array as $item) {
            if (is_array($item) && self::find_key_value($item, $key, $val)) {
                return $item;
            }

            if (isset($item[$key]) && $item[$key] == $val) {
                return $item;
            }
        }

        return false;
    }

    /**
     * Utility to retrieve IP address
     */
    public static function get_ip()
    {
        if (isset($_SERVER['HTTP_CLIENT_IP']) && !empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR']) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = (isset($_SERVER['REMOTE_ADDR'])) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
        }

        $ip = filter_var($ip, FILTER_VALIDATE_IP);
        $ip = ($ip === false) ? '0.0.0.0' : $ip;
        return $ip;
    }

    /**
     * Utility function to format the numbers,
     * appending "K" if one thousand or greater,
     * "M" if one million or greater,
     * and "B" if one billion or greater (unlikely).
     *
     * @param Number $precision - how many decimal points to display (1.25K)
     */
    public static function format_number($number, $precision = 1)
    {
        if ($number >= 1000 && $number < 1000000) {
            $formatted = number_format($number / 1000, (float) $precision) . 'K';
        } elseif ($number >= 1000000 && $number < 1000000000) {
            $formatted = number_format($number / 1000000, (float) $precision) . 'M';
        } elseif ($number >= 1000000000) {
            $formatted = number_format($number / 1000000000, (float) $precision) . 'B';
        } else {
            $formatted = $number; // Number is less than 1000
        }

        $formatted = preg_replace('/\.[0]+([KMB]?)$/i', '$1', $formatted);
        return $formatted;
    }

    /**
     * Utility function to convert hex colors to RGB arrays
     *
     * @param String $color - Hex color value
     * @param Boolean $implode - Return color as a string
     */
    public static function hex_to_rgb($color, $implode = false)
    {
        $color = str_replace('#', '', $color);

        if (strlen($color) == 6) {
            list($r, $g, $b) = array_map('hexdec', str_split($color, 2));

            return $implode ? implode(', ', [$r, $g, $b]) : [$r, $g, $b];
        }

        return false;
    }

    /**
     * Fetch Open Graph / Twitter preview image URL from a website using wp_remote_get.
     *
     * @param string $url
     * @return string|false
     */
    public static function fetch_og_image($url)
    {
        $url = esc_url_raw(trim((string) $url));
        if ($url === '' || !wp_http_validate_url($url)) {
            return false;
        }

        $response = wp_remote_get($url, [
            'timeout'     => 10,
            'redirection' => 5,
            'user-agent'  => 'Mozilla/5.0 (compatible; CuratoDirectory/1.0; +' . home_url('/') . ')',
        ]);

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) >= 400) {
            return false;
        }

        $html = wp_remote_retrieve_body($response);
        if (!is_string($html) || $html === '') {
            return false;
        }

        // Only scan <head> for speed
        $head_end = stripos($html, '</head>');
        $snippet  = $head_end !== false ? substr($html, 0, $head_end + 7) : substr($html, 0, 32768);

        $image_url = '';
        if (preg_match_all('/<meta\s+[^>]*>/i', $snippet, $tags)) {
            $candidates = [];
            foreach ($tags[0] as $tag) {
                $key = '';
                $val = '';
                if (preg_match('/(?:property|name)\s*=\s*["\']([^"\']+)["\']/i', $tag, $km)) {
                    $key = strtolower(trim($km[1]));
                }
                if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $tag, $vm)) {
                    $val = trim(html_entity_decode($vm[1], ENT_QUOTES, 'UTF-8'));
                }
                if ($key !== '' && $val !== '') {
                    $candidates[$key] = $val;
                }
            }

            foreach (['og:image:secure_url', 'og:image', 'twitter:image:src', 'twitter:image'] as $meta_key) {
                if (!empty($candidates[$meta_key])) {
                    $image_url = $candidates[$meta_key];
                    break;
                }
            }
        }

        if ($image_url === '') {
            return false;
        }

        // Resolve relative or protocol-relative URLs
        $parsed = wp_parse_url($url);
        $scheme = $parsed['scheme'] ?? 'https';
        $host   = $parsed['host'] ?? '';

        if (strpos($image_url, '//') === 0) {
            $image_url = $scheme . ':' . $image_url;
        } elseif (strpos($image_url, '/') === 0 && $host !== '') {
            $port      = !empty($parsed['port']) ? ':' . $parsed['port'] : '';
            $image_url = $scheme . '://' . $host . $port . $image_url;
        } elseif (!preg_match('#^https?://#i', $image_url) && $host !== '') {
            $base_path = isset($parsed['path']) ? rtrim(dirname($parsed['path']), '/') . '/' : '/';
            $image_url = $scheme . '://' . $host . $base_path . ltrim($image_url, './');
        }

        $image_url = esc_url_raw($image_url);

        return wp_http_validate_url($image_url) ? $image_url : false;
    }

    /**
     * Detect whether a major WordPress SEO plugin is active (Rank Math, Yoast, AIOSEO, SEOPress, TSF).
     *
     * @return bool
     */
    public static function has_seo_plugin()
    {
        return defined('RANK_MATH_VERSION')
            || defined('WPSEO_VERSION')
            || defined('AIOSEO_VERSION')
            || defined('SEOPRESS_VERSION')
            || defined('THE_SEO_FRAMEWORK_VERSION');
    }

    /**
     * Whether Curato should output its own JSON-LD schema markup.
     * Automatically yields to active SEO plugins unless overridden via filter.
     *
     * @return bool
     */
    public static function should_output_schema()
    {
        return (bool) apply_filters('curato_output_schema', !self::has_seo_plugin());
    }

    /**
     * Fetch title, description, and Open Graph image from a URL in a single HTTP request.
     *
     * @param string $url
     * @return array{title:string,description:string,image:string}
     */
    public static function fetch_og_metadata($url)
    {
        $result = [
            'title'       => '',
            'description' => '',
            'image'       => '',
        ];

        $url = esc_url_raw(trim((string) $url));
        if ($url === '' || !wp_http_validate_url($url)) {
            return $result;
        }

        $response = wp_remote_get($url, [
            'timeout'     => 10,
            'redirection' => 5,
            'user-agent'  => 'Mozilla/5.0 (compatible; CuratoDirectory/1.0; +' . home_url('/') . ')',
        ]);

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) >= 400) {
            return $result;
        }

        $html = wp_remote_retrieve_body($response);
        if (!is_string($html) || $html === '') {
            return $result;
        }

        $head_end = stripos($html, '</head>');
        $snippet  = $head_end !== false ? substr($html, 0, $head_end + 7) : substr($html, 0, 32768);

        $candidates = [];
        if (preg_match_all('/<meta\s+[^>]*>/i', $snippet, $tags)) {
            foreach ($tags[0] as $tag) {
                $key = '';
                $val = '';
                if (preg_match('/(?:property|name)\s*=\s*["\']([^"\']+)["\']/i', $tag, $km)) {
                    $key = strtolower(trim($km[1]));
                }
                if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $tag, $vm)) {
                    $val = trim(html_entity_decode($vm[1], ENT_QUOTES, 'UTF-8'));
                }
                if ($key !== '' && $val !== '') {
                    $candidates[$key] = $val;
                }
            }
        }

        foreach (['og:title', 'twitter:title'] as $k) {
            if (!empty($candidates[$k])) {
                $result['title'] = $candidates[$k];
                break;
            }
        }
        if ($result['title'] === '' && preg_match('/<title[^>]*>(.*?)<\/title>/is', $snippet, $tm)) {
            $result['title'] = trim(html_entity_decode(wp_strip_all_tags($tm[1]), ENT_QUOTES, 'UTF-8'));
        }

        foreach (['og:description', 'twitter:description', 'description'] as $k) {
            if (!empty($candidates[$k])) {
                $result['description'] = $candidates[$k];
                break;
            }
        }

        $image_url = '';
        foreach (['og:image:secure_url', 'og:image', 'twitter:image:src', 'twitter:image'] as $k) {
            if (!empty($candidates[$k])) {
                $image_url = $candidates[$k];
                break;
            }
        }

        if ($image_url !== '') {
            $parsed = wp_parse_url($url);
            $scheme = $parsed['scheme'] ?? 'https';
            $host   = $parsed['host'] ?? '';

            if (strpos($image_url, '//') === 0) {
                $image_url = $scheme . ':' . $image_url;
            } elseif (strpos($image_url, '/') === 0 && $host !== '') {
                $port      = !empty($parsed['port']) ? ':' . $parsed['port'] : '';
                $image_url = $scheme . '://' . $host . $port . $image_url;
            } elseif (!preg_match('#^https?://#i', $image_url) && $host !== '') {
                $base_path = isset($parsed['path']) ? rtrim(dirname($parsed['path']), '/') . '/' : '/';
                $image_url = $scheme . '://' . $host . $base_path . ltrim($image_url, './');
            }

            $image_url = esc_url_raw($image_url);
            if (wp_http_validate_url($image_url)) {
                $result['image'] = $image_url;
            }
        }

        return $result;
    }
}
