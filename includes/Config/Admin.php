<?php

namespace Curato\Config;

use Curato\Helpers;

/**
 * Admin config hooks
 *
 * @package WordPress
 * @subpackage Curato
 */
class Admin
{
    /**
     * Used to register custom hooks
     *
     * @return void
     */
    function __construct()
    {
        add_action('admin_notices', [$this, 'display_admin_notices']);
        add_action('admin_init', [$this, 'add_resource_permalink_setting']);
        add_action('admin_init', [$this, 'add_collection_permalink_setting']);
        add_action('admin_init', [$this, 'add_tag_permalink_setting']);
    }

    /**
     * Displays admin notices if there are any
     *
     * @return void
     */
    public static function display_admin_notices()
    {
        $notices = apply_filters('curato_admin_notices', Helpers::check_requirements());

        foreach ($notices as $notice) { ?>
            <div class="notice notice-<?php echo esc_attr($notice['type'] ?? 'error'); ?>">
                <p><?php echo $notice['message']; ?></p>
            </div>
<?php }
    }

    /**
     * Add extra option to Permalinks settings page
     *
     * @return void
     */
    public static function add_resource_permalink_setting()
    {
        if (isset($_POST['curato_resource_cpt_base']) && current_user_can('manage_options') && check_admin_referer('update-permalink')) {
            update_option('curato_resource_cpt_base', sanitize_title(wp_unslash($_POST['curato_resource_cpt_base'])));
        }

        add_settings_field(
            'curato_resource_cpt_base',
            __('Resource base', 'curato'),
            [self::class, 'add_resource_permalink_setting_callback'],
            'permalink',
            'optional'
        );
    }

    public static function add_resource_permalink_setting_callback()
    {
        $value = get_option('curato_resource_cpt_base');
        echo '<input type="text" value="' . esc_attr($value) . '" name="curato_resource_cpt_base" id="curato_resource_cpt_base" class="regular-text code" />';
    }

    /**
     * Add extra option to Permalinks settings page
     *
     * @return void
     */
    public static function add_collection_permalink_setting()
    {
        if (isset($_POST['curato_collection_cpt_base']) && current_user_can('manage_options') && check_admin_referer('update-permalink')) {
            update_option('curato_collection_cpt_base', sanitize_title(wp_unslash($_POST['curato_collection_cpt_base'])));
        }

        add_settings_field(
            'curato_collection_cpt_base',
            __('Collection base', 'curato'),
            [self::class, 'add_collection_permalink_setting_callback'],
            'permalink',
            'optional'
        );
    }

    public static function add_collection_permalink_setting_callback()
    {
        $value = get_option('curato_collection_cpt_base');
        echo '<input type="text" value="' . esc_attr($value) . '" name="curato_collection_cpt_base" id="curato_collection_cpt_base" class="regular-text code" />';
    }

    /**
     * Add extra option to Permalinks settings page
     *
     * @return void
     */
    public static function add_tag_permalink_setting()
    {
        if (isset($_POST['curato_tag_cpt_base']) && current_user_can('manage_options') && check_admin_referer('update-permalink')) {
            update_option('curato_tag_cpt_base', sanitize_title(wp_unslash($_POST['curato_tag_cpt_base'])));
        }

        add_settings_field(
            'curato_tag_cpt_base',
            __('Resource tag base', 'curato'),
            [self::class, 'add_tag_permalink_setting_callback'],
            'permalink',
            'optional'
        );
    }

    public static function add_tag_permalink_setting_callback()
    {
        $value = get_option('curato_tag_cpt_base');
        echo '<input type="text" value="' . esc_attr($value) . '" name="curato_tag_cpt_base" id="curato_tag_cpt_base" class="regular-text code" />';
    }
}
