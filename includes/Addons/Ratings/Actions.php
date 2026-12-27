<?php

namespace Curato\Addons\Ratings;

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
    public function __construct()
    {
        // Handlers for ajax actions
        add_action('wp_ajax_curato_submit_rating', [$this, 'submit_rating']);
        add_action('wp_ajax_nopriv_curato_submit_rating', [$this, 'submit_rating']);
    }

    /**
     * Process rating submission callback
     */
    public function submit_rating()
    {
        $ratings = new Ratings($_REQUEST['actionPostId'], $_REQUEST['actionRating']);
        $ratings->process();
    }
}
