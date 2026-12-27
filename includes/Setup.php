<?php

namespace Chipmunk;

/**
 * Main theme setup class
 *
 * @package WordPress
 * @subpackage Chipmunk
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
                'name'  => __('Black', 'chipmunk'),
                'slug'  => 'black',
                'color'    => '#000000',
            ],
            [
                'name'  => __('Gray', 'chipmunk'),
                'slug'  => 'gray',
                'color' => '#666',
            ],
            [
                'name'  => __('White', 'chipmunk'),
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
                'name'      => __('Small', 'chipmunk'),
                'size'      => 16,
                'slug'      => 'small'
            ],
            [
                'name'      => __('Normal', 'chipmunk'),
                'size'      => 21,
                'slug'      => 'normal'
            ],
            [
                'name'      => __('Medium', 'chipmunk'),
                'size'      => 24,
                'slug'      => 'medium'
            ],
            [
                'name'      => __('Large', 'chipmunk'),
                'size'      => 36,
                'slug'      => 'large'
            ],
            [
                'name'      => __('Huge', 'chipmunk'),
                'size'      => 48,
                'slug'      => 'huge'
            ]
        ]);

        if (Helpers::should_register_directory_types()) {
            $resource_post_type  = Helpers::get_resource_post_type();
            $collection_taxonomy = Helpers::get_collection_taxonomy();
            $tag_taxonomy        = Helpers::get_tag_taxonomy();

            $resource_slug   = get_option('chipmunk_resource_cpt_base') ?: ($resource_post_type !== 'resource' ? $resource_post_type : lcfirst(esc_html__('Resource', 'chipmunk')));
            $collection_slug = get_option('chipmunk_collection_cpt_base') ?: ($collection_taxonomy !== 'resource-collection' ? $collection_taxonomy : sanitize_title(esc_html__('Collection', 'chipmunk')));
            $tag_slug        = get_option('chipmunk_tag_cpt_base') ?: ($tag_taxonomy !== 'resource-tag' ? $tag_taxonomy : sanitize_title(esc_html__('Resource Tag', 'chipmunk')));

            add_theme_support('posts', [
                $resource_post_type => [
                    'singular'              => esc_html__('Resource', 'chipmunk'),
                    'plural'                => esc_html__('Resources', 'chipmunk'),
                    'rewrite'               => ['slug' => $resource_slug, 'with_front' => false],
                    'supports'              => ['title', 'editor', 'excerpt', 'author', 'thumbnail', 'comments', 'publicize'],
                    'menu_icon'             => 'dashicons-screenoptions',
                    'menu_position'         => 20,
                    'show_in_rest'          => true,
                    'rest_base'             => $resource_post_type === 'resource' ? 'resources' : $resource_post_type,
                    'rest_controller_class' => 'WP_REST_Posts_Controller',
                    'labels'                => [
                        'add_new_item'        => esc_html__('Add New Resource', 'chipmunk'),
                        'edit_item'           => esc_html__('Edit Resource', 'chipmunk'),
                        'new_item'            => esc_html__('New Resource', 'chipmunk'),
                        'view_item'           => esc_html__('View Resource', 'chipmunk'),
                        'all_items'           => esc_html__('All Resources', 'chipmunk'),
                        'search_items'        => esc_html__('Search Resources', 'chipmunk'),
                        'not_found'           => esc_html__('No Resources found.', 'chipmunk'),
                        'not_found_in_trash'  => esc_html__('No Resources found in trash.', 'chipmunk'),
                    ],
                ],
            ]);

            add_theme_support('taxonomies', [
                $collection_taxonomy => [
                    'singular'              => esc_html__('Collection', 'chipmunk'),
                    'plural'                => esc_html__('Collections', 'chipmunk'),
                    'posts'                 => [$resource_post_type],
                    'rewrite'               => ['slug' => $collection_slug, 'with_front' => false, 'hierarchical' => true],
                    'rest_base'             => $collection_taxonomy === 'resource-collection' ? 'collections' : $collection_taxonomy,
                    'rest_controller_class' => 'WP_REST_Terms_Controller',
                    'labels'                => [
                        'add_new_item'        => esc_html__('Add Collection', 'chipmunk'),
                        'new_item_name'       => esc_html__('New Collection Name', 'chipmunk'),
                        'edit_item'           => esc_html__('Edit Collection', 'chipmunk'),
                        'update_item'         => esc_html__('Update Collection', 'chipmunk'),
                        'parent_item'         => esc_html__('Parent Collection', 'chipmunk'),
                        'parent_item_colon'   => esc_html__('Parent Collection:', 'chipmunk'),
                        'all_items'           => esc_html__('All Collections', 'chipmunk'),
                        'search_items'        => esc_html__('Search Collections', 'chipmunk'),
                    ],
                ],

                $tag_taxonomy => [
                    'singular'              => esc_html__('Tag', 'chipmunk'),
                    'plural'                => esc_html__('Tags', 'chipmunk'),
                    'posts'                 => [$resource_post_type],
                    'rewrite'               => ['slug' => $tag_slug, 'with_front' => false, 'hierarchical' => true],
                    'hierarchical'          => false,
                    'labels'                => [
                        'add_new_item'        => esc_html__('Add Tag', 'chipmunk'),
                        'new_item_name'       => esc_html__('New Tag Name', 'chipmunk'),
                        'edit_item'           => esc_html__('Edit Tag', 'chipmunk'),
                        'update_item'         => esc_html__('Update Tag', 'chipmunk'),
                        'parent_item'         => esc_html__('Parent Tag', 'chipmunk'),
                        'parent_item_colon'   => esc_html__('Parent Tag:', 'chipmunk'),
                        'all_items'           => esc_html__('All Tags', 'chipmunk'),
                        'search_items'        => esc_html__('Search Tags', 'chipmunk'),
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

        new Config\Admin();
        new Config\Assets();
        new Config\Nav();
        new Config\Query();
        new Config\Misc();

        new Vendors\ACF();
        new Vendors\Almond();
        if (apply_filters('curato_enable_remote_updater', false)) {
            new Vendors\Updater();
        }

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
    }
}
