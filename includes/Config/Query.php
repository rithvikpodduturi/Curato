<?php

namespace Chipmunk\Config;

use Chipmunk\Helpers;

/**
 * Query config hooks
 *
 * @package WordPress
 * @subpackage Chipmunk
 */
class Query
{
    /**
     * Used to register custom hooks
     *
     * @return void
     */
    function __construct()
    {
        add_filter('pre_get_posts', [$this, 'update_main_query']);
        add_filter('pre_get_posts', [$this, 'update_search_query']);
        add_filter('pre_get_posts', [$this, 'exclude_tax_children']);
    }

    /**
     * Update main query
     *
     * @return object
     */
    public static function update_main_query($query)
    {
        if (!is_admin() && $query->is_tax && is_tax()) {
            $query->set('posts_per_page', Helpers::get_theme_option('posts_per_page'));
        }

        return $query;
    }

    /**
     * Update search query
     *
     * @return object
     */
    public static function update_search_query($query)
    {
        if (!is_admin() && $query->is_search) {
            // Use custom value for posts per page
            $query->set('posts_per_page', Helpers::get_theme_option('results_per_page'));

            // Include resources
            $query->set('post_type', ['post', Helpers::get_resource_post_type()]);

            // Include only published posts
            $query->set('post_status', ['publish']);
        }

        return $query;
    }

    /**
     * Exclude children from taxonomy listing
     *
     * @return void
     */
    public static function exclude_tax_children($query)
    {
        $collection_taxonomy = Helpers::get_collection_taxonomy();

        if (!is_admin() && isset($query->query_vars[$collection_taxonomy])) {
            $query->set('tax_query', [[
                'taxonomy'          => $collection_taxonomy,
                'field'             => 'slug',
                'terms'             => $query->query_vars[$collection_taxonomy],
                'include_children'  => false,
            ]]);
        }
    }
}
