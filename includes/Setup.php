<?php

namespace Curato;

/**
 * Main theme setup class
 *
 * @package WordPress
 * @subpackage Curato
 */
class Setup
{
    /**
     * Class constructor
     *
     * @return void
     */
    function __construct()
    {
        add_action('after_setup_theme', [$this, 'setup_support']);
        add_action('after_setup_theme', [$this, 'setup_theme']);
    }

    /**
     * Sets up theme defaults and registers support for various WordPress features.
     *
     * Note that this function is hooked into the after_setup_theme hook, which
     * runs before the init hook. The init hook is too late for some features, such
     * as indicating support for post thumbnails.
     *
     * @return void
     */
    public static function setup_support()
    {
        /*
		 * Makes theme available for translation.
		 * Translations can be filed in the /languages/ directory.
		 */
        load_theme_textdomain(THEME_SLUG, THEME_TEMPLATE_DIR . '/languages');

        // Theme Support
        add_theme_support('title-tag');
        add_theme_support('automatic-feed-links');
        add_theme_support('html5', [
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
        ]);
        add_theme_support('comments');
        add_theme_support('threaded-comments');

        // Gutenberg
        add_theme_support('align-wide');
        add_theme_support('responsive-embeds');

        /**
         * Adds support for editor color palette.
         *
         * @see https://developer.wordpress.org/reference/functions/add_theme_support/#editor-color-palette
         */
        add_theme_support('editor-color-palette', [
            [
                'name'  => __('Black', 'curato'),
                'slug'  => 'black',
                'color'    => '#000000',
            ],
            [
                'name'  => __('Gray', 'curato'),
                'slug'  => 'gray',
                'color' => '#666',
            ],
            [
                'name'  => __('White', 'curato'),
                'slug'  => 'white',
                'color' => '#FFF',
            ],
        ]);

        /**
         * Adds support for editor font sizes.
         *
         * @see https://developer.wordpress.org/reference/functions/add_theme_support/#editor-color-palette
         */
        add_theme_support('editor-font-sizes', [
            [
                'name'      => __('Small', 'curato'),
                'size'      => 16,
                'slug'      => 'small'
            ],
            [
                'name'      => __('Normal', 'curato'),
                'size'      => 21,
                'slug'      => 'normal'
            ],
            [
                'name'      => __('Medium', 'curato'),
                'size'      => 24,
                'slug'      => 'medium'
            ],
            [
                'name'      => __('Large', 'curato'),
                'size'      => 36,
                'slug'      => 'large'
            ],
            [
                'name'      => __('Huge', 'curato'),
                'size'      => 48,
                'slug'      => 'huge'
            ]
        ]);

        if (Helpers::should_register_directory_types()) {
            $resource_post_type  = Helpers::get_resource_post_type();
            $collection_taxonomy = Helpers::get_collection_taxonomy();
            $tag_taxonomy        = Helpers::get_tag_taxonomy();

            $resource_slug   = get_option('curato_resource_cpt_base') ?: ($resource_post_type !== 'resource' ? $resource_post_type : lcfirst(esc_html__('Resource', 'curato')));
            $collection_slug = get_option('curato_collection_cpt_base') ?: ($collection_taxonomy !== 'resource-collection' ? $collection_taxonomy : sanitize_title(esc_html__('Collection', 'curato')));
            $tag_slug        = get_option('curato_tag_cpt_base') ?: ($tag_taxonomy !== 'resource-tag' ? $tag_taxonomy : sanitize_title(esc_html__('Resource Tag', 'curato')));

            add_theme_support('posts', [
                $resource_post_type => [
                    'singular'              => esc_html__('Resource', 'curato'),
                    'plural'                => esc_html__('Resources', 'curato'),
                    'rewrite'               => ['slug' => $resource_slug, 'with_front' => false],
                    'supports'              => ['title', 'editor', 'excerpt', 'author', 'thumbnail', 'comments', 'publicize'],
                    'menu_icon'             => 'dashicons-screenoptions',
                    'menu_position'         => 20,
                    'show_in_rest'          => true,
                    'rest_base'             => $resource_post_type === 'resource' ? 'resources' : $resource_post_type,
                    'rest_controller_class' => 'WP_REST_Posts_Controller',
                    'labels'                => [
                        'add_new_item'        => esc_html__('Add New Resource', 'curato'),
                        'edit_item'           => esc_html__('Edit Resource', 'curato'),
                        'new_item'            => esc_html__('New Resource', 'curato'),
                        'view_item'           => esc_html__('View Resource', 'curato'),
                        'all_items'           => esc_html__('All Resources', 'curato'),
                        'search_items'        => esc_html__('Search Resources', 'curato'),
                        'not_found'           => esc_html__('No Resources found.', 'curato'),
                        'not_found_in_trash'  => esc_html__('No Resources found in trash.', 'curato'),
                    ],
                ],
            ]);

            add_theme_support('taxonomies', [
                $collection_taxonomy => [
                    'singular'              => esc_html__('Collection', 'curato'),
                    'plural'                => esc_html__('Collections', 'curato'),
                    'posts'                 => [$resource_post_type],
                    'rewrite'               => ['slug' => $collection_slug, 'with_front' => false, 'hierarchical' => true],
                    'rest_base'             => $collection_taxonomy === 'resource-collection' ? 'collections' : $collection_taxonomy,
                    'rest_controller_class' => 'WP_REST_Terms_Controller',
                    'labels'                => [
                        'add_new_item'        => esc_html__('Add Collection', 'curato'),
                        'new_item_name'       => esc_html__('New Collection Name', 'curato'),
                        'edit_item'           => esc_html__('Edit Collection', 'curato'),
                        'update_item'         => esc_html__('Update Collection', 'curato'),
                        'parent_item'         => esc_html__('Parent Collection', 'curato'),
                        'parent_item_colon'   => esc_html__('Parent Collection:', 'curato'),
                        'all_items'           => esc_html__('All Collections', 'curato'),
                        'search_items'        => esc_html__('Search Collections', 'curato'),
                    ],
                ],

                $tag_taxonomy => [
                    'singular'              => esc_html__('Tag', 'curato'),
                    'plural'                => esc_html__('Tags', 'curato'),
                    'posts'                 => [$resource_post_type],
                    'rewrite'               => ['slug' => $tag_slug, 'with_front' => false, 'hierarchical' => true],
                    'hierarchical'          => false,
                    'labels'                => [
                        'add_new_item'        => esc_html__('Add Tag', 'curato'),
                        'new_item_name'       => esc_html__('New Tag Name', 'curato'),
                        'edit_item'           => esc_html__('Edit Tag', 'curato'),
                        'update_item'         => esc_html__('Update Tag', 'curato'),
                        'parent_item'         => esc_html__('Parent Tag', 'curato'),
                        'parent_item_colon'   => esc_html__('Parent Tag:', 'curato'),
                        'all_items'           => esc_html__('All Tags', 'curato'),
                        'search_items'        => esc_html__('Search Tags', 'curato'),
                    ],
                ],
            ]);
        }

        add_theme_support('images', [
            '1920x1080' => [
                'width'   => 1920,
                'height'  => 1080,
                'crop'    => false,
            ],
            '1280x960' => [
                'width'   => 1280,
                'height'  => 960,
                'crop'    => false,
            ],
            '1280x720' => [
                'width'   => 1280,
                'height'  => 720,
                'crop'    => false,
            ],
            '640x480' => [
                'width'   => 640,
                'height'  => 480,
                'crop'    => false,
            ],
        ]);

        add_theme_support('menus', [
            'nav-primary'   => 'Header nav',
            'nav-secondary' => 'Footer nav'
        ]);
    }

    /**
     * Setup main components and features of the theme
     *
     * @return void
     */
    public static function setup_theme()
    {
        global $customizer;

        new Actions();
        new Assets();
        new Features();
        new Settings();
        new Shortcodes();
        new Blocks();
        new Extensions\Launches();
        new Extensions\Claims();
        new Extensions\Ads();
        new Extensions\Ops();

        new Config\Admin();
        new Config\Assets();
        new Config\Nav();
        new Config\Query();
        new Config\Misc();

        // Addons
        new Addons\Members([
            'name'      => 'Members',
            'slug'      => 'members',
            'excerpt'   => 'Makes it a breeze for users to sign-up and become members of your website.',
        ]);

        new Addons\Ratings([
            'name'      => 'Ratings',
            'slug'      => 'ratings',
            'excerpt'   => 'Adds 5-star rating system to your website and increases user engagement.',
        ]);

        // Customizer
        Customizer::register_sections();

        // Allow /category/<term>/ to resolve directory categories when Category URL Slug is set to "category"
        add_filter('request', [__CLASS__, 'resolve_category_slug_conflict']);
    }

    /**
     * Resolve /category/<slug>/ requests to the directory collection taxonomy when
     * the admin sets Category URL Slug to "category" (which otherwise collides with
     * WordPress's built-in blog category rewrite rule).
     *
     * @param array $query_vars
     * @return array
     */
    public static function resolve_category_slug_conflict($query_vars)
    {
        if (empty($query_vars['category_name'])) {
            return $query_vars;
        }

        $collection_tax  = Helpers::get_collection_taxonomy();
        $collection_base = (string) get_option('curato_collection_cpt_base', '');

        if ($collection_base !== 'category' && $collection_tax !== 'category') {
            return $query_vars;
        }

        $term_slug = sanitize_title(basename(trim((string) $query_vars['category_name'], '/')));
        if ($term_slug === '') {
            return $query_vars;
        }

        if (term_exists($term_slug, $collection_tax)) {
            unset($query_vars['category_name']);
            $query_vars[$collection_tax] = $term_slug;
        }

        return $query_vars;
    }
}
