<?php

namespace Curato;

/**
 * Custom shortcodes
 *
 * @package WordPress
 * @subpackage Curato
 */
class Shortcodes
{
    /**
     * Used to register custom hooks
     *
     * @return void
     */
    function __construct()
    {
        add_shortcode('curato-counter', [$this, 'render_counter']);
        add_shortcode('curato-submit', [$this, 'render_submit']);
        add_shortcode('curato-leaderboard', [$this, 'render_leaderboard']);
    }

    /**
     * Render the total count of resources
     *
     * @return string
     */
    public static function render_counter($atts, $content = null)
    {
        // Parse shortcode attributes
        $attributes = shortcode_atts([
            'type'      => Helpers::get_resource_post_type(),
            'status'    => 'publish',
        ], $atts);

        // Render the login form using an external template
        return self::get_shortcode_template('counter', $attributes);
    }

    /**
     * Render the submit template
     *
     * @return string
     */
    public static function render_submit($atts, $content = null)
    {
        // Parse shortcode attributes
        $attributes = shortcode_atts([
            'title' => '',
        ], $atts);

        // Render the login form using an external template
        return self::get_shortcode_template('submit', $attributes);
    }

    /**
     * Render the Product Hunt-style upvote leaderboard
     *
     * @return string
     */
    public static function render_leaderboard($atts, $content = null)
    {
        $attributes = shortcode_atts([
            'title'  => __('Top Launches', 'curato'),
            'period' => Helpers::get_theme_option('leaderboard_default_period', 'today'),
            'limit'  => (int) Helpers::get_theme_option('leaderboard_limit', 10),
        ], $atts);

        return self::get_shortcode_template('leaderboard', $attributes);
    }

    /**
     * Renders the contents of the given template to a string and returns it.
     *
     * @param string $template_name The name of the template to render (without .php)
     * @param array  $attributes    The PHP variables for the template
     *
     * @return string               The contents of the template.
     */
    private static function get_shortcode_template($template_name, $attributes = null)
    {
        if (!$attributes) {
            $attributes = [];
        }

        ob_start();

        do_action('curato_shortcode_template_before_' . $template_name);

        Helpers::get_template_part('shortcodes/' . $template_name, ['attributes' => $attributes]);

        do_action('curato_shortcode_template_after_' . $template_name);

        return trim(ob_get_clean());
    }
}
