<?php

namespace Curato\Addons;

use Curato\Helpers;

/**
 * Allows users to sign-up and improve the experience of the theme
 *
 * @package WordPress
 * @subpackage Curato
 */
class Members
{
    /**
     * Config object
     * @var object
     */
    private $config;

    /**
     * Option name
     * @var string
     */
    private $option_name;

    /**
     * Order ID
     * @var int
     */
    private $order_id = 2;

    /**
     * Initializes the addon.
     *
     * To keep the initialization fast, only add filter and action
     * hooks in the constructor.
     *
     * @return void
     */
    public function __construct($config = [])
    {
        // Set config defaults
        $this->config = wp_parse_args($config, [
            'name'         => '',
            'slug'         => '',
            'excerpt'      => '',
        ]);

        $this->option_name = THEME_SLUG . '_' . $this->config['slug'] . '_init';

        // Set hooks
        $this->hooks();
    }

    /**
     * Setup hooks
     *
     * @return  void
     */
    private function hooks()
    {
        add_action('init', [$this, 'setup_addon']);
        add_filter('curato_settings_addons', [$this, 'add_settings_addon']);
    }

    /**
     * Page initialization
     *
     * Creates all WordPress pages needed by the addon.
     */
    private function register_pages()
    {
        $options = Members\Helpers::get_options('pages');
        $options = is_array($options) ? $options : [];

        // Information needed for creating the addon's pages
        $page_definitions = [
            'login' => [
                'title' => __('Login', 'curato'),
                'content' => '[curato-login-form]',
                'template' => 'page-narrow-width.php',
            ],

            'register' => [
                'title' => __('Register', 'curato'),
                'content' => '[curato-register-form]',
                'template' => 'page-narrow-width.php',
            ],

            'lost-password' => [
                'title' => __('Forgot Your Password?', 'curato'),
                'content' => '[curato-lost-password-form]',
                'template' => 'page-narrow-width.php',
            ],

            'reset-password' => [
                'title' => __('Reset Password', 'curato'),
                'content' => '[curato-reset-password-form]',
                'template' => 'page-narrow-width.php',
            ],

            'profile' => [
                'title' => __('Edit Profile', 'curato'),
                'content' => '[curato-profile-form]',
                'template' => 'page-narrow-width.php',
            ],

            'dashboard' => [
                'title' => __('Dashboard', 'curato'),
                'content' => '[curato-dashboard]',
                'template' => 'page-full-width.php',
            ],
        ];

        foreach ($page_definitions as $slug => $page) {
            $normalized_slug = str_replace('-', '_', $slug);
            $option_slug = "curato_{$normalized_slug}_page_id";
            $current_page = $options[$option_slug] ?? 0;

            if (empty($current_page) || !get_post($current_page) || get_post_status($current_page) != 'publish') {
                // Add the page using the data from the array above
                $post_id = wp_insert_post(
                    [
                        'post_content'   => "<!-- wp:shortcode -->{$page['content']}<!-- /wp:shortcode -->",
                        'post_name'      => $slug,
                        'post_title'     => $page['title'],
                        'post_status'    => 'publish',
                        'post_type'      => 'page',
                        'ping_status'    => 'closed',
                        'comment_status' => 'closed',
                        'page_template'  => $page['template'],
                    ]
                );

                $options[$option_slug] = $post_id;
            } elseif (get_post($current_page) && get_post_status($current_page) != 'publish') {
                wp_update_post(
                    [
                        'ID'             => $current_page,
                        'post_status'    => 'publish',
                    ],
                );
            }
        }

        // Remove and recreate rewrite rules
        flush_rewrite_rules();

        // Update page options
        Members\Helpers::set_options('pages', $options);
    }

    /**
     * Setup main components and features of the addon
     *
     * @return void
     */
    public function setup_addon()
    {
        // Check if addon is enabled in settings
        if (!Helpers::is_addon_enabled($this->config['slug'])) {
            return;
        }

        $pages_opts = Members\Helpers::get_options('pages');
        $profile_id = isset($pages_opts['curato_profile_page_id']) ? (int) $pages_opts['curato_profile_page_id'] : 0;
        $dash_id    = isset($pages_opts['curato_dashboard_page_id']) ? (int) $pages_opts['curato_dashboard_page_id'] : 0;

        if (!get_option($this->option_name) || !$profile_id || get_post_status($profile_id) !== 'publish' || !$dash_id || get_post_status($dash_id) !== 'publish') {
            $this->register_pages();
            update_option($this->option_name, true);
        }

        new Members\Actions();
        new Members\Config();
        new Members\Redirects();
        new Members\Renderers();
        new Members\Settings($this->config);
    }

    /**
     * Add settings addon component
     *
     * @return array
     */
    public function add_settings_addon($addons)
    {
        $addons[$this->order_id] = $this->config;

        return $addons;
    }
}
