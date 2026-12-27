<?php

namespace Curato\Addons\Ratings;

/**
 * Initializes the plugin renderers.
 *
 * @package WordPress
 * @subpackage Curato
 */
class Renderers
{
    /**
     * Class constructor
     *
     * @return void
     */
    public function __construct()
    {
        add_action('curato_resource_extras', [$this, 'render_rating_form']);
        add_action('curato_post_extras', [$this, 'render_rating_form']);
    }

    /**
     * A function for rendering the rating form.
     *
     * @return string  The template output
     */
    public function render_rating_form()
    {
        $ratings = new Ratings(get_the_ID());

        // Render form template
        \Curato\Helpers::get_template_part('addons/ratings/rating-form', [
            'ratings'    => $ratings->get_ratings(),
            'summary'    => $ratings->get_ratings_summary(),
            'max_rating' => $ratings->get_max_rating(),
        ], true);
    }
}
