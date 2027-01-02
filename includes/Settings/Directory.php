<?php

namespace Curato\Settings;

use Curato\Settings;

/**
 * User-friendly Directory Structure settings with auto-detection and automatic permalink flush
 *
 * @package WordPress
 * @subpackage Curato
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
     * Transient flag used to flush rewrite rules automatically after settings change
     */
    const FLUSH_TRANSIENT = 'curato_flush_rewrite_rules';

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
        add_action('admin_init', [$this, 'handle_connect_action']);
        add_action('admin_init', [$this, 'register_admin_backlink_column']);
        add_action('init', [$this, 'maybe_flush_rewrites'], 99);
        add_filter('curato_settings_tabs', [$this, 'add_settings_tab']);
    }

    /**
     * Register Directory Structure options
     */
    public function register_options()
    {
        $options = [
            'curato_resource_post_type' => [
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_key',
                'default'           => 'resource',
            ],
            'curato_collection_taxonomy' => [
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_key',
                'default'           => 'resource-collection',
            ],
            'curato_tag_taxonomy' => [
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_key',
                'default'           => 'resource-tag',
            ],
            'curato_website_meta_key' => [
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_key',
                'default'           => '',
            ],
            'curato_external_directory_types' => [
                'type'              => 'boolean',
                'sanitize_callback' => 'rest_sanitize_boolean',
                'default'           => false,
            ],
            'curato_resource_cpt_base' => [
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_title',
                'default'           => '',
            ],
            'curato_collection_cpt_base' => [
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_title',
                'default'           => '',
            ],
            'curato_tag_cpt_base' => [
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_title',
                'default'           => '',
            ],
        ];

        foreach ($options as $name => $args) {
            register_setting($this->option_group, $name, $args);
            add_action("update_option_{$name}", [$this, 'schedule_rewrite_flush']);
            add_action("add_option_{$name}", [$this, 'schedule_rewrite_flush']);
        }

        register_setting($this->option_group, 'curato_sponsored_listing_id', [
            'type'              => 'integer',
            'sanitize_callback' => 'absint',
            'default'           => 0,
        ]);

        foreach (['curato_disable_leaderboard_periods', 'curato_hide_leaderboard_today', 'curato_hide_leaderboard_week', 'curato_hide_leaderboard_month'] as $tab_opt) {
            register_setting($this->option_group, $tab_opt, [
                'type'              => 'boolean',
                'sanitize_callback' => 'rest_sanitize_boolean',
                'default'           => false,
            ]);
        }
    }

    /**
     * Schedule an automatic rewrite rule flush on the next request
     */
    public function schedule_rewrite_flush()
    {
        set_transient(self::FLUSH_TRANSIENT, 1, 5 * MINUTE_IN_SECONDS);
    }

    /**
     * Flush rewrite rules automatically if Directory settings were recently updated
     */
    public function maybe_flush_rewrites()
    {
        if (get_transient(self::FLUSH_TRANSIENT)) {
            delete_transient(self::FLUSH_TRANSIENT);
            flush_rewrite_rules(false);
        }
    }

    /**
     * Handle friendly form submission (auto-detect mode switcher, dropdowns, and permalink flush)
     */
    public function handle_connect_action()
    {
        if (empty($_POST['curato_directory_save'])) {
            return;
        }

        if (!current_user_can('edit_theme_options')) {
            return;
        }

        if (!isset($_POST['curato_directory_nonce']) || !wp_verify_nonce(wp_unslash($_POST['curato_directory_nonce']), 'curato_directory_save')) {
            return;
        }

        $mode = isset($_POST['curato_directory_mode']) ? sanitize_key(wp_unslash($_POST['curato_directory_mode'])) : 'builtin';

        if ($mode === 'builtin') {
            update_option('curato_resource_post_type', 'resource');
            update_option('curato_collection_taxonomy', 'resource-collection');
            update_option('curato_tag_taxonomy', 'resource-tag');
            update_option('curato_external_directory_types', false);
            if (isset($_POST['curato_website_meta_key'])) {
                update_option('curato_website_meta_key', sanitize_key(wp_unslash($_POST['curato_website_meta_key'])));
            }
        } elseif ($mode === 'external') {
            $post_type = isset($_POST['curato_external_post_type']) ? sanitize_key(wp_unslash($_POST['curato_external_post_type'])) : '';
            if (!empty($post_type)) {
                update_option('curato_resource_post_type', $post_type);
                update_option('curato_external_directory_types', true);

                // Auto-pick taxonomies if user left them empty
                $tax_objects = get_object_taxonomies($post_type, 'objects');
                $selected_col = isset($_POST['curato_external_collection_tax']) ? sanitize_key(wp_unslash($_POST['curato_external_collection_tax'])) : '';
                $selected_tag = isset($_POST['curato_external_tag_tax']) ? sanitize_key(wp_unslash($_POST['curato_external_tag_tax'])) : '';

                if ($selected_col === '' && !empty($tax_objects)) {
                    foreach ($tax_objects as $tax_slug => $tax_obj) {
                        if (!empty($tax_obj->hierarchical)) {
                            $selected_col = $tax_slug;
                            break;
                        }
                    }
                }
                if ($selected_tag === '' && !empty($tax_objects)) {
                    foreach ($tax_objects as $tax_slug => $tax_obj) {
                        if (empty($tax_obj->hierarchical) && $tax_slug !== $selected_col) {
                            $selected_tag = $tax_slug;
                            break;
                        }
                    }
                }

                update_option('curato_collection_taxonomy', $selected_col ?: 'resource-collection');
                update_option('curato_tag_taxonomy', $selected_tag ?: 'resource-tag');

                $meta_key = isset($_POST['curato_external_website_meta']) ? sanitize_key(wp_unslash($_POST['curato_external_website_meta'])) : '';
                update_option('curato_website_meta_key', $meta_key);
            }
        } else {
            // Custom slugs (advanced)
            $post_type = sanitize_key(wp_unslash($_POST['curato_resource_post_type'] ?? 'resource')) ?: 'resource';
            $collection = sanitize_key(wp_unslash($_POST['curato_collection_taxonomy'] ?? 'resource-collection')) ?: 'resource-collection';
            $tag = sanitize_key(wp_unslash($_POST['curato_tag_taxonomy'] ?? 'resource-tag')) ?: 'resource-tag';
            $meta_key = sanitize_key(wp_unslash($_POST['curato_website_meta_key'] ?? ''));
            $external = !empty($_POST['curato_external_directory_types']);

            update_option('curato_resource_post_type', $post_type);
            update_option('curato_collection_taxonomy', $collection);
            update_option('curato_tag_taxonomy', $tag);
            update_option('curato_website_meta_key', $meta_key);
            update_option('curato_external_directory_types', $external);
        }

        if (isset($_POST['curato_resource_cpt_base'])) {
            update_option('curato_resource_cpt_base', sanitize_title(wp_unslash($_POST['curato_resource_cpt_base'])));
        }
        if (isset($_POST['curato_collection_cpt_base'])) {
            update_option('curato_collection_cpt_base', sanitize_title(wp_unslash($_POST['curato_collection_cpt_base'])));
        }
        if (isset($_POST['curato_tag_cpt_base'])) {
            update_option('curato_tag_cpt_base', sanitize_title(wp_unslash($_POST['curato_tag_cpt_base'])));
        }
        if (isset($_POST['curato_sponsored_listing_id'])) {
            update_option('curato_sponsored_listing_id', absint($_POST['curato_sponsored_listing_id']));
        }
        foreach (['1', '2'] as $tier_num) {
            if (isset($_POST["curato_tier_{$tier_num}_title"])) {
                update_option("curato_tier_{$tier_num}_title", sanitize_text_field(wp_unslash($_POST["curato_tier_{$tier_num}_title"])));
            }
            if (isset($_POST["curato_tier_{$tier_num}_price"])) {
                update_option("curato_tier_{$tier_num}_price", sanitize_text_field(wp_unslash($_POST["curato_tier_{$tier_num}_price"])));
            }
            if (isset($_POST["curato_tier_{$tier_num}_desc"])) {
                update_option("curato_tier_{$tier_num}_desc", sanitize_text_field(wp_unslash($_POST["curato_tier_{$tier_num}_desc"])));
            }
            if (isset($_POST["curato_tier_{$tier_num}_url"])) {
                update_option("curato_tier_{$tier_num}_url", esc_url_raw(wp_unslash($_POST["curato_tier_{$tier_num}_url"])));
            }
        }

        // Flush rewrite rules immediately so URLs work right away without visiting Permalinks
        $this->schedule_rewrite_flush();
        flush_rewrite_rules(false);

        $redirect_url = add_query_arg([
            'page'    => THEME_SLUG,
            'tab'     => $this->slug,
            'updated' => '1',
        ], admin_url('admin.php'));

        wp_safe_redirect($redirect_url);
        exit;
    }

    /**
     * Detect public custom post types registered by plugins (JetEngine, CPT UI, etc.)
     *
     * @return array
     */
    public static function get_detected_post_types()
    {
        $all = get_post_types(['public' => true, '_builtin' => false], 'objects');
        $current = get_option('curato_resource_post_type', 'resource');
        $is_external = (bool) get_option('curato_external_directory_types', false);
        $detected = [];

        foreach ($all as $slug => $obj) {
            // Skip Curato's own built-in 'resource' CPT unless another plugin manages it
            if ($slug === 'resource' && !$is_external) {
                continue;
            }
            $counts = wp_count_posts($slug);
            $published = isset($counts->publish) ? (int) $counts->publish : 0;
            $detected[$slug] = [
                'slug'  => $slug,
                'label' => $obj->labels->name ?? ucfirst($slug),
                'count' => $published,
                'active' => ($slug === $current && $is_external),
            ];
        }

        return $detected;
    }

    /**
     * Sample custom post meta keys from an existing post of the given CPT
     *
     * @param string $post_type
     * @return array
     */
    public static function get_sample_meta_keys($post_type)
    {
        if (empty($post_type)) {
            return [];
        }

        $sample_posts = get_posts([
            'post_type'      => $post_type,
            'posts_per_page' => 5,
            'post_status'    => ['publish', 'draft', 'pending'],
            'fields'         => 'ids',
        ]);

        $keys = [];
        $ignore_prefixes = ['_edit_', '_wp_', '_thumbnail', '_elementor', '_jet_', '_oembed', '_rank_math', '_yoast', '_curato_'];

        foreach ($sample_posts as $post_id) {
            $meta = get_post_meta($post_id);
            if (!is_array($meta)) {
                continue;
            }
            foreach ($meta as $key => $values) {
                $skip = false;
                foreach ($ignore_prefixes as $prefix) {
                    if (strpos($key, $prefix) === 0) {
                        $skip = true;
                        break;
                    }
                }
                if (!$skip && !empty($values[0]) && is_string($values[0])) {
                    $keys[$key] = $values[0];
                }
            }
        }

        ksort($keys);
        return $keys;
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
     * Render user-friendly Directory settings form
     */
    private function get_settings_content()
    {
        $post_type     = get_option('curato_resource_post_type', 'resource');
        $collection    = get_option('curato_collection_taxonomy', 'resource-collection');
        $tag           = get_option('curato_tag_taxonomy', 'resource-tag');
        $website_key   = get_option('curato_website_meta_key', '');
        $external_mode = (bool) get_option('curato_external_directory_types', false);

        $detected_cpts = self::get_detected_post_types();
        $locked_by_config = defined('CURATO_RESOURCE_POST_TYPE')
            || defined('CURATO_COLLECTION_TAXONOMY')
            || defined('CURATO_TAG_TAXONOMY')
            || defined('CURATO_REGISTER_DIRECTORY_TYPES');

        if ($external_mode && isset($detected_cpts[$post_type])) {
            $current_mode = 'external';
        } elseif (!$external_mode && $post_type === 'resource' && $collection === 'resource-collection' && $tag === 'resource-tag') {
            $current_mode = 'builtin';
        } else {
            $current_mode = 'custom';
        }

        $selected_external_cpt = isset($detected_cpts[$post_type])
            ? $post_type
            : (empty($detected_cpts) ? '' : array_key_first($detected_cpts));

        $taxonomies = !empty($selected_external_cpt) ? get_object_taxonomies($selected_external_cpt, 'objects') : [];
        $meta_keys  = !empty($selected_external_cpt) ? self::get_sample_meta_keys($selected_external_cpt) : [];

        ob_start();
?>
        <div class="curato__box curato__box--wide">
            <?php if (!empty($_GET['updated'])) : ?>
                <div class="notice notice-success inline"><p><?php esc_html_e('Directory settings saved and URLs refreshed automatically.', 'curato'); ?></p></div>
            <?php endif; ?>

            <?php if ($locked_by_config) : ?>
                <div class="notice notice-warning inline"><p><?php esc_html_e('One or more directory settings are currently overridden by constants in wp-config.php.', 'curato'); ?></p></div>
            <?php endif; ?>

            <h2><?php esc_html_e('Choose Where Your Listings Live', 'curato'); ?></h2>
            <p class="curato__lead">
                <?php esc_html_e('Pick an option below — no code or manual permalink flushing needed. Curato updates your URLs automatically when you save.', 'curato'); ?>
            </p>

            <form action="" method="post" class="curato__dir-form">
                <?php wp_nonce_field('curato_directory_save', 'curato_directory_nonce'); ?>
                <input type="hidden" name="curato_directory_save" value="1" />

                <div class="curato__choice-cards">
                    <label class="curato__choice-card<?php echo $current_mode === 'builtin' ? ' is-selected' : ''; ?>">
                        <input type="radio" name="curato_directory_mode" value="builtin" <?php checked($current_mode, 'builtin'); ?> />
                        <span class="curato__choice-title"><?php esc_html_e('Use Curato’s Built-in Directory', 'curato'); ?></span>
                        <span class="curato__choice-desc"><?php esc_html_e('Best for new sites. Uses simple built-in listings, categories, and tags.', 'curato'); ?></span>
                    </label>

                    <label class="curato__choice-card<?php echo $current_mode === 'external' ? ' is-selected' : ''; ?>">
                        <input type="radio" name="curato_directory_mode" value="external" <?php checked($current_mode, 'external'); ?> <?php disabled(empty($detected_cpts)); ?> />
                        <span class="curato__choice-title"><?php esc_html_e('Connect Existing Listings', 'curato'); ?></span>
                        <span class="curato__choice-desc">
                            <?php if (!empty($detected_cpts)) : ?>
                                <?php printf(esc_html__('Detected %d existing content type(s) on this site (e.g., from JetEngine or CPT UI). Keep all existing URLs & SEO.', 'curato'), count($detected_cpts)); ?>
                            <?php else : ?>
                                <?php esc_html_e('No plugin-created post types detected yet. Activate JetEngine or CPT UI first, or choose Built-in above.', 'curato'); ?>
                            <?php endif; ?>
                        </span>
                    </label>

                    <label class="curato__choice-card<?php echo $current_mode === 'custom' ? ' is-selected' : ''; ?>">
                        <input type="radio" name="curato_directory_mode" value="custom" <?php checked($current_mode, 'custom'); ?> />
                        <span class="curato__choice-title"><?php esc_html_e('Custom Slugs (Advanced)', 'curato'); ?></span>
                        <span class="curato__choice-desc"><?php esc_html_e('Manually set post type, category, and tag slugs (for example, when replacing a plugin while preserving URLs).', 'curato'); ?></span>
                    </label>
                </div>

                <div class="curato__mode-panel" data-curato-mode="external" <?php echo $current_mode === 'external' ? '' : 'style="display:none;"'; ?>>
                    <?php if (!empty($detected_cpts)) : ?>
                        <table class="form-table" role="presentation">
                            <tr>
                                <th scope="row"><label for="curato_external_post_type"><?php esc_html_e('Existing listings type', 'curato'); ?></label></th>
                                <td>
                                    <select id="curato_external_post_type" name="curato_external_post_type" class="regular-text">
                                        <?php foreach ($detected_cpts as $cpt) : ?>
                                            <option value="<?php echo esc_attr($cpt['slug']); ?>" <?php selected($selected_external_cpt, $cpt['slug']); ?>>
                                                <?php printf(esc_html__('%1$s (%2$d items) — %3$s', 'curato'), $cpt['label'], $cpt['count'], $cpt['slug']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="description"><?php esc_html_e('Select the post type created by your plugin (for example, Tools).', 'curato'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="curato_external_collection_tax"><?php esc_html_e('Category taxonomy', 'curato'); ?></label></th>
                                <td>
                                    <select id="curato_external_collection_tax" name="curato_external_collection_tax" class="regular-text">
                                        <option value=""><?php esc_html_e('Auto-detect best match', 'curato'); ?></option>
                                        <?php foreach ($taxonomies as $tax_slug => $tax_obj) : ?>
                                            <option value="<?php echo esc_attr($tax_slug); ?>" <?php selected($collection, $tax_slug); ?>>
                                                <?php echo esc_html(($tax_obj->labels->name ?? $tax_slug) . ' — ' . $tax_slug); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="curato_external_tag_tax"><?php esc_html_e('Tag taxonomy (optional)', 'curato'); ?></label></th>
                                <td>
                                    <select id="curato_external_tag_tax" name="curato_external_tag_tax" class="regular-text">
                                        <option value=""><?php esc_html_e('Auto-detect / None', 'curato'); ?></option>
                                        <?php foreach ($taxonomies as $tax_slug => $tax_obj) : ?>
                                            <option value="<?php echo esc_attr($tax_slug); ?>" <?php selected($tag, $tax_slug); ?>>
                                                <?php echo esc_html(($tax_obj->labels->name ?? $tax_slug) . ' — ' . $tax_slug); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="curato_external_website_meta"><?php esc_html_e('Website URL field (optional)', 'curato'); ?></label></th>
                                <td>
                                    <input type="text" id="curato_external_website_meta" name="curato_external_website_meta" list="curato_detected_meta_keys" value="<?php echo esc_attr($website_key); ?>" class="regular-text code" placeholder="<?php esc_attr_e('Pick from dropdown or type field name', 'curato'); ?>" />
                                    <?php if (!empty($meta_keys)) : ?>
                                        <datalist id="curato_detected_meta_keys">
                                            <?php foreach ($meta_keys as $mk => $sample_val) : ?>
                                                <option value="<?php echo esc_attr($mk); ?>"><?php echo esc_html(wp_html_excerpt($sample_val, 50, '…')); ?></option>
                                            <?php endforeach; ?>
                                        </datalist>
                                        <p class="description"><?php esc_html_e('Click the box to pick from fields detected on your existing listings (e.g., affiliate or website link).', 'curato'); ?></p>
                                    <?php else : ?>
                                        <p class="description"><?php esc_html_e('Optional custom field name storing each item’s website URL.', 'curato'); ?></p>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    <?php endif; ?>
                </div>

                <div class="curato__mode-panel" data-curato-mode="custom" <?php echo $current_mode === 'custom' ? '' : 'style="display:none;"'; ?>>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="curato_resource_post_type"><?php esc_html_e('Item post type slug', 'curato'); ?></label></th>
                            <td>
                                <input type="text" id="curato_resource_post_type" name="curato_resource_post_type" value="<?php echo esc_attr($post_type); ?>" class="regular-text code" placeholder="resource" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="curato_collection_taxonomy"><?php esc_html_e('Category taxonomy slug', 'curato'); ?></label></th>
                            <td>
                                <input type="text" id="curato_collection_taxonomy" name="curato_collection_taxonomy" value="<?php echo esc_attr($collection); ?>" class="regular-text code" placeholder="resource-collection" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="curato_tag_taxonomy"><?php esc_html_e('Tag taxonomy slug', 'curato'); ?></label></th>
                            <td>
                                <input type="text" id="curato_tag_taxonomy" name="curato_tag_taxonomy" value="<?php echo esc_attr($tag); ?>" class="regular-text code" placeholder="resource-tag" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="curato_website_meta_key"><?php esc_html_e('External website meta key', 'curato'); ?></label></th>
                            <td>
                                <input type="text" id="curato_website_meta_key" name="curato_website_meta_key" value="<?php echo esc_attr($website_key); ?>" class="regular-text code" placeholder="tool_url" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e('Managed by another plugin', 'curato'); ?></th>
                            <td>
                                <label for="curato_external_directory_types">
                                    <input type="checkbox" id="curato_external_directory_types" name="curato_external_directory_types" value="1" <?php checked(true, $external_mode); ?> />
                                    <?php esc_html_e('Do not register post type/taxonomies in Curato (another plugin already registers them)', 'curato'); ?>
                                </label>
                            </td>
                        </tr>
                    </table>
                </div>

                <?php
                $resource_base   = (string) get_option('curato_resource_cpt_base', '');
                $collection_base = (string) get_option('curato_collection_cpt_base', '');
                $tag_base        = (string) get_option('curato_tag_cpt_base', '');
                $sample_res_slug = $resource_base !== '' ? $resource_base : ($post_type !== 'resource' ? $post_type : 'resource');
                $sample_col_slug = $collection_base !== '' ? $collection_base : ($collection !== 'resource-collection' ? $collection : 'collection');
                ?>
                <div class="curato__card" style="margin-top:20px;">
                    <h3><?php esc_html_e('URL Slugs (Permalinks)', 'curato'); ?></h3>
                    <p class="description" style="margin-bottom:12px;">
                        <?php esc_html_e('Customize the URL prefix for your listings, categories, and tags without losing any existing posts. Leave blank to use the default slug.', 'curato'); ?>
                    </p>
                    <table class="form-table" role="presentation" style="margin-top:0;">
                        <tr>
                            <th scope="row">
                                <label for="curato_resource_cpt_base"><?php esc_html_e('Listing URL Slug', 'curato'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="curato_resource_cpt_base" name="curato_resource_cpt_base" value="<?php echo esc_attr($resource_base); ?>" class="regular-text code" placeholder="tool" />
                                <p class="description">
                                    <?php printf(esc_html__('Example: %s (use "tool" or "tools" instead of "resource").', 'curato'), '<code>' . esc_html(home_url('/' . $sample_res_slug . '/craft/')) . '</code>'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="curato_collection_cpt_base"><?php esc_html_e('Category URL Slug', 'curato'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="curato_collection_cpt_base" name="curato_collection_cpt_base" value="<?php echo esc_attr($collection_base); ?>" class="regular-text code" placeholder="collection" />
                                <p class="description">
                                    <?php printf(esc_html__('Example: %s', 'curato'), '<code>' . esc_html(home_url('/' . $sample_col_slug . '/productivity/')) . '</code>'); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="curato_tag_cpt_base"><?php esc_html_e('Tag URL Slug', 'curato'); ?></label>
                            </th>
                            <td>
                                <input type="text" id="curato_tag_cpt_base" name="curato_tag_cpt_base" value="<?php echo esc_attr($tag_base); ?>" class="regular-text code" placeholder="resource-tag" />
                            </td>
                        </tr>
                    </table>
                </div>

                <?php
                $sponsored_id  = absint(get_option('curato_sponsored_listing_id', 0));
                $all_listings  = get_posts([
                    'post_type'      => $post_type,
                    'post_status'    => 'publish',
                    'posts_per_page' => 200,
                    'orderby'        => 'title',
                    'order'          => 'ASC',
                    'no_found_rows'  => true,
                ]);
                ?>
                <div class="curato__card" style="margin-top:20px;">
                    <h3><?php esc_html_e('Sponsored Listing', 'curato'); ?></h3>
                    <p class="description" style="margin-bottom:12px;">
                        <?php esc_html_e('Select a listing to pin at the very top of all directory listings and leaderboards with a subtle Sponsored badge. You can also toggle "Sponsored listing" on individual items in their Launch Details box.', 'curato'); ?>
                    </p>
                    <table class="form-table" role="presentation" style="margin-top:0;">
                        <tr>
                            <th scope="row">
                                <label for="curato_sponsored_listing_id"><?php esc_html_e('Pinned Sponsored Tool', 'curato'); ?></label>
                            </th>
                            <td>
                                <select id="curato_sponsored_listing_id" name="curato_sponsored_listing_id" class="regular-text">
                                    <option value="0"><?php esc_html_e('— None —', 'curato'); ?></option>
                                    <?php if (!empty($all_listings)) : ?>
                                        <?php foreach ($all_listings as $listing) : ?>
                                            <option value="<?php echo (int) $listing->ID; ?>" <?php selected($sponsored_id, (int) $listing->ID); ?>>
                                                <?php echo esc_html($listing->post_title); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <?php esc_html_e('Leaderboard Time Tabs', 'curato'); ?>
                            </th>
                            <td>
                                <?php $legacy_hide_all = (bool) get_option('curato_disable_leaderboard_periods', false); ?>
                                <fieldset>
                                    <label style="display:block;margin-bottom:6px;">
                                        <input type="checkbox" name="curato_hide_leaderboard_today" value="1" <?php checked($legacy_hide_all || (bool) get_option('curato_hide_leaderboard_today', false)); ?> />
                                        <?php esc_html_e('Hide "Today" tab', 'curato'); ?>
                                    </label>
                                    <label style="display:block;margin-bottom:6px;">
                                        <input type="checkbox" name="curato_hide_leaderboard_week" value="1" <?php checked($legacy_hide_all || (bool) get_option('curato_hide_leaderboard_week', false)); ?> />
                                        <?php esc_html_e('Hide "This Week" tab', 'curato'); ?>
                                    </label>
                                    <label style="display:block;margin-bottom:6px;">
                                        <input type="checkbox" name="curato_hide_leaderboard_month" value="1" <?php checked($legacy_hide_all || (bool) get_option('curato_hide_leaderboard_month', false)); ?> />
                                        <?php esc_html_e('Hide "This Month" tab', 'curato'); ?>
                                    </label>
                                </fieldset>
                                <p class="description">
                                    <?php esc_html_e('Uncheck any window you want to keep visible. "All Time" remains available so your full launch list always displays.', 'curato'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="curato__card" style="margin-top:20px;">
                    <h3><?php esc_html_e('Paid Launch Upgrades (Optional — No WooCommerce Needed)', 'curato'); ?></h3>
                    <p class="description" style="margin-bottom:12px;">
                        <?php esc_html_e('Optionally paste Stripe Payment Links (or WooCommerce checkout URLs) to show Featured/Review upgrade cards right after a maker submits a tool. Leave Checkout URLs blank to show only the free Embed Badge & Backlink Verifier.', 'curato'); ?>
                    </p>
                    <table class="form-table" role="presentation" style="margin-top:0;">
                        <?php foreach (['1' => __('Tier 1 (e.g. Featured Launch)', 'curato'), '2' => __('Tier 2 (e.g. In-Depth Review)', 'curato')] as $t_num => $t_heading) : ?>
                            <tr>
                                <th scope="row"><?php echo esc_html($t_heading); ?></th>
                                <td>
                                    <div style="display:grid;grid-template-columns:1fr 120px;gap:8px;max-width:520px;margin-bottom:8px;">
                                        <input type="text" name="curato_tier_<?php echo $t_num; ?>_title" value="<?php echo esc_attr(get_option("curato_tier_{$t_num}_title", '')); ?>" class="regular-text" placeholder="<?php echo $t_num === '1' ? 'Featured Launch' : 'In-Depth Review + Blog Feature'; ?>" />
                                        <input type="text" name="curato_tier_<?php echo $t_num; ?>_price" value="<?php echo esc_attr(get_option("curato_tier_{$t_num}_price", '')); ?>" class="regular-text" placeholder="<?php echo $t_num === '1' ? '$149' : '$349'; ?>" />
                                    </div>
                                    <input type="text" name="curato_tier_<?php echo $t_num; ?>_desc" value="<?php echo esc_attr(get_option("curato_tier_{$t_num}_desc", '')); ?>" class="large-text" style="max-width:520px;margin-bottom:8px;display:block;" placeholder="<?php esc_attr_e('Short summary of what is included...', 'curato'); ?>" />
                                    <input type="url" name="curato_tier_<?php echo $t_num; ?>_url" value="<?php echo esc_attr(get_option("curato_tier_{$t_num}_url", '')); ?>" class="large-text code" style="max-width:520px;display:block;" placeholder="https://buy.stripe.com/..." />
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>

                <?php submit_button(__('Save Directory Settings', 'curato')); ?>
            </form>
        </div>

        <script>
            (function() {
                const radios = document.querySelectorAll('input[name="curato_directory_mode"]');
                const panels = document.querySelectorAll('.curato__mode-panel');
                const cards = document.querySelectorAll('.curato__choice-card');

                function sync() {
                    const checked = document.querySelector('input[name="curato_directory_mode"]:checked');
                    const mode = checked ? checked.value : 'builtin';

                    cards.forEach((card) => {
                        const input = card.querySelector('input[type="radio"]');
                        card.classList.toggle('is-selected', Boolean(input && input.checked));
                    });

                    panels.forEach((panel) => {
                        panel.style.display = panel.dataset.curatoMode === mode ? '' : 'none';
                    });
                }

                radios.forEach((radio) => radio.addEventListener('change', sync));
            })();
        </script>
<?php
        return ob_get_clean();
    }

    /**
     * Register Backlink verification status column and filter on the directory post type list table
     */
    public function register_admin_backlink_column()
    {
        $post_type = \Curato\Helpers::get_resource_post_type();
        if (empty($post_type)) {
            return;
        }

        add_filter("manage_{$post_type}_posts_columns", [$this, 'add_backlink_column']);
        add_action("manage_{$post_type}_posts_custom_column", [$this, 'render_backlink_column'], 10, 2);
        add_action('restrict_manage_posts', [$this, 'add_backlink_filter_dropdown']);
        add_action('pre_get_posts', [$this, 'filter_by_backlink_status']);
        add_action('admin_footer-edit.php', [$this, 'render_backlink_admin_scripts']);
    }

    /**
     * Add Backlink column to the Resources admin list table
     */
    public function add_backlink_column($columns)
    {
        $new_columns = [];
        $inserted = false;

        foreach ($columns as $key => $label) {
            $new_columns[$key] = $label;
            if ($key === 'title' || $key === 'author') {
                // Insert right after author (or title if author is absent)
                if ($key === 'author') {
                    $new_columns['curato_backlink'] = esc_html__('Backlink', 'curato');
                    $inserted = true;
                }
            }
        }

        if (!$inserted) {
            $new_columns['curato_backlink'] = esc_html__('Backlink', 'curato');
        }

        return $new_columns;
    }

    /**
     * Render Backlink status cell in the Resources admin list table
     */
    public function render_backlink_column($column, $post_id)
    {
        if ($column !== 'curato_backlink') {
            return;
        }

        $is_verified = get_post_meta($post_id, '_curato_backlink_verified', true) === '1';
        $backlink_url = (string) get_post_meta($post_id, '_curato_backlink_url', true);
        $website      = \Curato\Helpers::get_resource_website($post_id);
        $target_url   = $backlink_url !== '' ? $backlink_url : $website;
        $checked_at   = (int) get_post_meta($post_id, '_curato_backlink_checked_at', true);
        $nonce        = wp_create_nonce('curato_verify_backlink');

        $link_status = (string) get_post_meta($post_id, \Curato\Extensions\Ops::META_LINK_STATUS, true);
        $link_code   = (int) get_post_meta($post_id, \Curato\Extensions\Ops::META_LINK_CODE, true);

        echo '<div class="curato-admin-backlink" data-post-id="' . (int) $post_id . '" data-nonce="' . esc_attr($nonce) . '" data-url="' . esc_attr($target_url) . '">';

        if ($is_verified) {
            echo '<span class="curato-admin-backlink__badge is-verified" style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:600;background:#dcfce7;color:#166534;">&#10003; ' . esc_html__('Verified', 'curato') . '</span>';
        } else {
            echo '<span class="curato-admin-backlink__badge is-unverified" style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:600;background:#fef3c7;color:#92400e;">' . esc_html__('Not Verified', 'curato') . '</span>';
        }

        if ($link_status === 'dead') {
            $dead_label = $link_code > 0
                ? sprintf(__('Dead (%d)', 'curato'), $link_code)
                : __('Offline', 'curato');
            echo ' <span style="display:inline-flex;align-items:center;gap:3px;padding:2px 7px;border-radius:999px;font-size:11px;font-weight:600;background:#fee2e2;color:#991b1b;">&#9888; ' . esc_html($dead_label) . '</span>';
        }

        if ($target_url !== '') {
            $host = (string) wp_parse_url($target_url, PHP_URL_HOST);
            $label = $host !== '' ? preg_replace('/^www\./i', '', $host) : $target_url;
            echo '<div style="margin-top:4px;font-size:12px;">';
            echo '<a href="' . esc_url($target_url) . '" target="_blank" rel="noopener" style="color:#50575e;text-decoration:none;">' . esc_html($label) . ' &#8599;</a>';
            echo '</div>';
            echo '<div style="margin-top:4px;">';
            echo '<button type="button" class="button button-small curato-admin-verify-btn">' . ($is_verified ? esc_html__('Re-check', 'curato') : esc_html__('Check Now', 'curato')) . '</button>';
            echo '</div>';
        } else {
            echo '<div style="margin-top:4px;font-size:11px;color:#8c8f94;">' . esc_html__('No website URL', 'curato') . '</div>';
        }

        if ($checked_at > 0) {
            echo '<div class="curato-admin-backlink__meta" style="margin-top:3px;font-size:11px;color:#8c8f94;">' . sprintf(esc_html__('Checked %s ago', 'curato'), human_time_diff($checked_at, time())) . '</div>';
        }

        echo '</div>';
    }

    /**
     * Add Backlink Status filter dropdown above the Resources list table
     */
    public function add_backlink_filter_dropdown($post_type)
    {
        if ($post_type !== \Curato\Helpers::get_resource_post_type()) {
            return;
        }

        $selected = isset($_GET['curato_backlink_status']) ? sanitize_key(wp_unslash($_GET['curato_backlink_status'])) : '';
        ?>
        <select name="curato_backlink_status" id="curato_backlink_status">
            <option value=""><?php esc_html_e('All Backlinks', 'curato'); ?></option>
            <option value="verified" <?php selected($selected, 'verified'); ?>><?php esc_html_e('Backlink Verified', 'curato'); ?></option>
            <option value="unverified" <?php selected($selected, 'unverified'); ?>><?php esc_html_e('Backlink Not Verified', 'curato'); ?></option>
            <option value="dead_links" <?php selected($selected, 'dead_links'); ?>><?php esc_html_e('Dead / Offline Links', 'curato'); ?></option>
        </select>
        <?php
    }

    /**
     * Filter Resources list table by Backlink status
     */
    public function filter_by_backlink_status($query)
    {
        if (!is_admin() || !$query->is_main_query()) {
            return;
        }

        global $pagenow;
        if ($pagenow !== 'edit.php') {
            return;
        }

        if ($query->get('post_type') !== \Curato\Helpers::get_resource_post_type()) {
            return;
        }

        if (empty($_GET['curato_backlink_status'])) {
            return;
        }

        $status = sanitize_key(wp_unslash($_GET['curato_backlink_status']));
        $meta_query = (array) $query->get('meta_query');

        if ($status === 'verified') {
            $meta_query[] = [
                'key'   => '_curato_backlink_verified',
                'value' => '1',
            ];
            $query->set('meta_query', $meta_query);
        } elseif ($status === 'dead_links') {
            $meta_query[] = [
                'key'   => \Curato\Extensions\Ops::META_LINK_STATUS,
                'value' => 'dead',
            ];
            $query->set('meta_query', $meta_query);
        } elseif ($status === 'unverified') {
            $meta_query[] = [
                'relation' => 'OR',
                [
                    'key'     => '_curato_backlink_verified',
                    'compare' => 'NOT EXISTS',
                ],
                [
                    'key'     => '_curato_backlink_verified',
                    'value'   => '1',
                    'compare' => '!=',
                ],
            ];
            $query->set('meta_query', $meta_query);
        }
    }

    /**
     * Inline AJAX script for one-click Backlink Check Now button in WP Admin
     */
    public function render_backlink_admin_scripts()
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || $screen->post_type !== \Curato\Helpers::get_resource_post_type()) {
            return;
        }
        ?>
        <script>
            (function () {
                document.addEventListener('click', function (e) {
                    const btn = e.target.closest('.curato-admin-verify-btn');
                    if (!btn) return;

                    const wrap = btn.closest('.curato-admin-backlink');
                    if (!wrap) return;

                    const postId = wrap.dataset.postId;
                    const nonce = wrap.dataset.nonce;
                    const url = wrap.dataset.url || '';
                    const badge = wrap.querySelector('.curato-admin-backlink__badge');

                    btn.disabled = true;
                    const originalText = btn.textContent;
                    btn.textContent = 'Checking...';

                    const body = new URLSearchParams();
                    body.append('action', 'curato_verify_backlink');
                    body.append('post_id', postId);
                    body.append('url', url);
                    body.append('nonce', nonce);

                    fetch(ajaxurl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: body.toString()
                    })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (res && res.success) {
                            if (badge) {
                                badge.style.background = '#dcfce7';
                                badge.style.color = '#166534';
                                badge.innerHTML = '&#10003; Verified';
                            }
                            btn.textContent = 'Re-check';
                        } else {
                            if (badge) {
                                badge.style.background = '#fee2e2';
                                badge.style.color = '#991b1b';
                                badge.textContent = 'Not Found';
                            }
                            btn.textContent = 'Check Now';
                        }
                    })
                    .catch(function () {
                        btn.textContent = originalText;
                    })
                    .finally(function () {
                        btn.disabled = false;
                    });
                });
            })();
        </script>
        <?php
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
