<?php

namespace Curato;

/**
 * Native Gutenberg blocks wrapping Curato's leaderboard, submit form, and counter
 * so non-technical users can insert and configure them visually without shortcodes.
 *
 * @package WordPress
 * @subpackage Curato
 */
class Blocks
{
    /**
     * Hook into WordPress init
     */
    public function __construct()
    {
        add_action('init', [$this, 'register_blocks']);
        add_filter('block_categories_all', [$this, 'register_category'], 10, 2);
    }

    /**
     * Register a dedicated "Curato" block category in the inserter
     *
     * @param array $categories
     * @return array
     */
    public function register_category($categories)
    {
        array_unshift($categories, [
            'slug'  => 'curato',
            'title' => __('Curato', 'curato'),
            'icon'  => null,
        ]);

        return $categories;
    }

    /**
     * Register dynamic server-rendered blocks
     */
    public function register_blocks()
    {
        if (!function_exists('register_block_type')) {
            return;
        }

        $script_url = Assets::has_file('assets/js/blocks.js')
            ? Assets::revisioned_path('assets/js/blocks.js')
            : THEME_TEMPLATE_URI . '/static/src/assets/js/blocks.js';

        wp_register_script(
            'curato-editor-blocks',
            $script_url,
            ['wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render'],
            wp_get_theme()->get('Version'),
            true
        );

        register_block_type('curato/leaderboard', [
            'editor_script'   => 'curato-editor-blocks',
            'render_callback' => [self::class, 'render_leaderboard'],
            'attributes'      => [
                'title' => [
                    'type'    => 'string',
                    'default' => 'Top Launches',
                ],
                'period' => [
                    'type'    => 'string',
                    'default' => 'today',
                ],
                'limit' => [
                    'type'    => 'number',
                    'default' => 10,
                ],
            ],
        ]);

        register_block_type('curato/submit', [
            'editor_script'   => 'curato-editor-blocks',
            'render_callback' => [self::class, 'render_submit'],
            'attributes'      => [
                'title' => [
                    'type'    => 'string',
                    'default' => 'Submit a Product',
                ],
            ],
        ]);

        register_block_type('curato/counter', [
            'editor_script'   => 'curato-editor-blocks',
            'render_callback' => [self::class, 'render_counter'],
            'attributes'      => [
                'status' => [
                    'type'    => 'string',
                    'default' => 'publish',
                ],
            ],
        ]);
    }

    /**
     * Render callback for curato/leaderboard
     */
    public static function render_leaderboard($attributes = [])
    {
        return Shortcodes::render_leaderboard([
            'title'  => $attributes['title'] ?? __('Top Launches', 'curato'),
            'period' => $attributes['period'] ?? 'today',
            'limit'  => isset($attributes['limit']) ? (int) $attributes['limit'] : 10,
        ]);
    }

    /**
     * Render callback for curato/submit
     */
    public static function render_submit($attributes = [])
    {
        return Shortcodes::render_submit([
            'title' => $attributes['title'] ?? '',
        ]);
    }

    /**
     * Render callback for curato/counter
     */
    public static function render_counter($attributes = [])
    {
        return Shortcodes::render_counter([
            'type'   => Helpers::get_resource_post_type(),
            'status' => $attributes['status'] ?? 'publish',
        ]);
    }
}
