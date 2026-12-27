<?php

namespace Chipmunk\Settings;

use Chipmunk\Settings;

/**
 * Directory structure settings (post type, taxonomies, external plugin compatibility)
 *
 * @package WordPress
 * @subpackage Chipmunk
 */
class Directory extends Settings
{
    /**
     * Singleton instances
     */
    private static $instances = [];

    /**
     * Settings group name
     *
     * @var string
     */
    private $option_group = 'curato_directory';

    /**
     * Setting tab name
     *
     * @var string
     */
    private $name = 'Directory';

    /**
     * Setting tab slug
     *
     * @var string
     */
    private $slug = 'directory';

    /**
     * Protected constructor for singleton
     */
    protected function __construct()
    {
    }

    /**
     * Initialize hooks
     */
    public function init()
    {
        add_action('admin_init', [$this, 'register_options']);
        add_filter('chipmunk_settings_tabs', [$this, 'add_settings_tab']);
    }

    /**
     * Register Directory Structure options
     */
    public function register_options()
    {
        register_setting($this->option_group, 'curato_resource_post_type', [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_key',
            'default'           => 'resource',
        ]);

        register_setting($this->option_group, 'curato_collection_taxonomy', [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_key',
            'default'           => 'resource-collection',
        ]);

        register_setting($this->option_group, 'curato_tag_taxonomy', [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_key',
            'default'           => 'resource-tag',
        ]);

        register_setting($this->option_group, 'curato_website_meta_key', [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_key',
            'default'           => '',
        ]);

        register_setting($this->option_group, 'curato_external_directory_types', [
            'type'              => 'boolean',
            'sanitize_callback' => 'rest_sanitize_boolean',
            'default'           => false,
        ]);
    }

    /**
     * Register Directory tab on the theme settings page
     */
    public function add_settings_tab($tabs)
    {
        $tabs[] = [
            'name'    => $this->name,
            'slug'    => $this->slug,
            'content' => $this->get_settings_content(),
        ];

        return $tabs;
    }

    /**
     * Render settings form
     */
    private function get_settings_content()
    {
        $post_type     = get_option('curato_resource_post_type', 'resource');
        $collection    = get_option('curato_collection_taxonomy', 'resource-collection');
        $tag           = get_option('curato_tag_taxonomy', 'resource-tag');
        $website_key   = get_option('curato_website_meta_key', '');
        $external_mode = (bool) get_option('curato_external_directory_types', false);

        ob_start();
?>
        <form action="options.php" method="post" class="chipmunk__box">
            <?php settings_fields($this->option_group); ?>

            <h3><?php esc_html_e('Directory Structure', 'chipmunk'); ?></h3>
            <p class="description">
                <?php esc_html_e('Match an existing site structure (for example, tools / tool-category on sites migrating from JetEngine) without losing URLs or SEO. After saving changes, re-save Settings → Permalinks.', 'chipmunk'); ?>
            </p>

            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="curato_resource_post_type"><?php esc_html_e('Item post type slug', 'chipmunk'); ?></label></th>
                    <td>
                        <input type="text" id="curato_resource_post_type" name="curato_resource_post_type" value="<?php echo esc_attr($post_type); ?>" class="regular-text code" placeholder="resource" />
                        <p class="description"><?php esc_html_e('Default: resource. For Notable Tools, use: tools', 'chipmunk'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="curato_collection_taxonomy"><?php esc_html_e('Category taxonomy slug', 'chipmunk'); ?></label></th>
                    <td>
                        <input type="text" id="curato_collection_taxonomy" name="curato_collection_taxonomy" value="<?php echo esc_attr($collection); ?>" class="regular-text code" placeholder="resource-collection" />
                        <p class="description"><?php esc_html_e('Default: resource-collection. For Notable Tools, use: tool-category', 'chipmunk'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="curato_tag_taxonomy"><?php esc_html_e('Tag taxonomy slug', 'chipmunk'); ?></label></th>
                    <td>
                        <input type="text" id="curato_tag_taxonomy" name="curato_tag_taxonomy" value="<?php echo esc_attr($tag); ?>" class="regular-text code" placeholder="resource-tag" />
                        <p class="description"><?php esc_html_e('Default: resource-tag.', 'chipmunk'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="curato_website_meta_key"><?php esc_html_e('External website meta key', 'chipmunk'); ?></label></th>
                    <td>
                        <input type="text" id="curato_website_meta_key" name="curato_website_meta_key" value="<?php echo esc_attr($website_key); ?>" class="regular-text code" placeholder="tool_url" />
                        <p class="description"><?php esc_html_e('Optional fallback post meta key (e.g., from JetEngine) used if the built-in website/links field is empty.', 'chipmunk'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('External CPT registration', 'chipmunk'); ?></th>
                    <td>
                        <label for="curato_external_directory_types">
                            <input type="checkbox" id="curato_external_directory_types" name="curato_external_directory_types" value="1" <?php checked(true, $external_mode); ?> />
                            <?php esc_html_e('Post type and taxonomies are already registered by another plugin (e.g., JetEngine, CPT UI)', 'chipmunk'); ?>
                        </label>
                    </td>
                </tr>
            </table>

            <?php submit_button(); ?>
        </form>
<?php
        return ob_get_clean();
    }

    /**
     * Get singleton instance
     */
    public static function get_instance(): Directory
    {
        $cls = static::class;

        if (!isset(self::$instances[$cls])) {
            self::$instances[$cls] = new static();
        }

        return self::$instances[$cls];
    }
}
