<?php

namespace Curato\Config;

use Curato\Helpers;

/**
 * Miscellaneous config hooks
 *
 * @package WordPress
 * @subpackage Curato
 */
class Misc
{
    /**
     * Used to register custom hooks
     *
     * @return void
     */
    function __construct()
    {
        add_action('wp_insert_post', [$this, 'add_default_meta']);
        add_action('wp_head', [$this, 'add_og_tags']);
        add_action('after_setup_theme', [$this, 'setup_comments']);
        add_filter('pre_option_comment_registration', [$this, 'require_login_for_comments']);
        add_filter('preprocess_comment', [$this, 'block_guest_comments']);
        add_filter('the_content', [$this, 'normalize_content_whitespace'], 10, 1);
        add_filter('deprecated_constructor_trigger_error', '__return_false');
        add_filter('deprecated_function_trigger_error', '__return_false');
        add_filter('deprecated_file_trigger_error', '__return_false');
        add_filter('deprecated_argument_trigger_error', '__return_false');
        add_filter('deprecated_hook_trigger_error', '__return_false');
    }

    /**
     * Set default meta values for likes, upvotes and ratings
     *
     * @return mixed
     */
    public static function add_default_meta($post_ID)
    {
        $defaut_values = [
            '_' . THEME_SLUG . '_post_view_count'   => 0,
            '_' . THEME_SLUG . '_upvote_count'      => 0,
        ];

        if (Helpers::is_addon_enabled('ratings')) {
            $defaut_values = array_merge($defaut_values, [
                '_' . THEME_SLUG . '_rating_count'   => 0,
                '_' . THEME_SLUG . '_rating_average' => 0,
                '_' . THEME_SLUG . '_rating_rank'    => 0,
            ]);
        }

        return Helpers::add_post_meta($post_ID, $defaut_values, ['post', Helpers::get_resource_post_type()]);
    }

    /**
     * Add Open Graph tags
     *
     * @return void
     */
    public static function add_og_tags()
    {
        if (Helpers::get_theme_option('disable_og') || Helpers::has_seo_plugin()) {
            return;
        }

        $site_image = Helpers::get_theme_option('og_image');

        if (is_front_page()) {
?>

            <!-- / Twitter Card -->
            <meta name="twitter:card" content="summary">

            <!-- / FB Open Graph -->
            <meta property="og:type" content="website">
            <meta property="og:site_name" content="<?php echo esc_attr(get_bloginfo('name')); ?>">
            <meta property="og:url" content="<?php echo esc_url(home_url('/')); ?>">
            <meta property="og:title" content="<?php echo esc_attr(get_bloginfo('name')); ?>">
            <meta property="og:description" content="<?php echo esc_attr(get_bloginfo('description')); ?>">
            <?php if (!empty($site_image)) : ?>
                <meta property="og:image" content="<?php echo esc_url($site_image); ?>">
                <meta property="og:image:width" content="1200">
                <meta property="og:image:height" content="630">
            <?php endif; ?>

        <?php
        } elseif (is_single() || is_page()) {
            global $post;

            if (get_the_post_thumbnail($post->ID, 'xl')) {
                $thumbnail_id     = get_post_thumbnail_id($post->ID);
                $thumbnail_object = wp_get_attachment_image_src($thumbnail_id, 'xl');
                $image            = $thumbnail_object[0];
            }
        ?>

            <!-- / Twitter Card -->
            <meta name="twitter:card" content="<?php echo isset($image) ? 'summary_large_image' : 'summary'; ?>">

            <!-- / FB Open Graph -->
            <meta property="og:type" content="article">
            <meta property="og:url" content="<?php echo esc_url(get_permalink()); ?>">
            <meta property="og:title" content="<?php echo esc_attr(Helpers::get_og_title()); ?>">
            <meta property="og:description" content="<?php echo esc_attr(Helpers::get_meta_description()); ?>">
            <meta property="og:image" content="<?php echo esc_url(isset($image) ? $image : $site_image); ?>">
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
            <meta property="og:site_name" content="<?php echo esc_attr(get_bloginfo('name')); ?>">

<?php
        }
    }

    /**
     * Theme configuration setup
     * Load comment reply link in case of page and post pages
     * if threaded comments are enabled
     *
     * @hook after_setup_theme
     */
    public static function setup_comments()
    {
        // add threaded comments
        if (!is_admin()) {
            if (is_singular() && get_option('thread_comments')) {
                wp_enqueue_script('comment-reply');
            }
        }
    }

    /**
     * Require registration/login for comments unless allow_guest_comments is enabled.
     *
     * @param mixed $value
     * @return mixed
     */
    public static function require_login_for_comments($value)
    {
        if (!Helpers::get_theme_option('allow_guest_comments', false)) {
            return '1';
        }

        return $value;
    }

    /**
     * Reject direct comment POSTs from logged-out users unless allow_guest_comments is enabled.
     *
     * @param array $commentdata
     * @return array
     */
    public static function block_guest_comments($commentdata)
    {
        $type = $commentdata['comment_type'] ?? '';
        $is_regular_comment = ($type === '' || $type === 'comment');

        if ($is_regular_comment && !is_user_logged_in() && !Helpers::get_theme_option('allow_guest_comments', false)) {
            wp_die(
                esc_html__('Please sign in to post a comment.', 'curato'),
                esc_html__('Sign in required', 'curato'),
                ['response' => 403, 'back_link' => true]
            );
        }

        return $commentdata;
    }

    /**
     * Normalize EOL characters and strip duplicate whitespace.
     *
     * @return string
     */
    public static function normalize_content_whitespace($content)
    {
        return normalize_whitespace($content);
    }
}
