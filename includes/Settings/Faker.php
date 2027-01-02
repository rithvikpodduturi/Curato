<?php

namespace Curato\Settings;

use \Curato\Settings;

/**
 * A Faker settings class
 *
 * @package WordPress
 * @subpackage Curato
 */
class Faker extends Settings
{
    /**
     * The Singleton's instance is stored in a static field.
     */
    private static $instances = [];

    /**
     * Setting name
     *
     * @var string
     */
    private $name = 'Faker';

    /**
     * Setting slug
     *
     * @var string
     */
    private $slug = 'faker';

    /**
     * The Addons's constructor should always be private to prevent direct
     * construction calls with the `new` operator.
     */
    protected function __construct()
    {
    }

    /**
     * Initialize the class
     */
    public function init()
    {
        add_action('admin_init', [$this, 'action']);

        // Output settings content
        add_filter('curato_settings_tabs', [$this, 'add_settings_tab']);
    }

    /**
     * Checks if a generator action was submitted.
     */
    public function action()
    {
        if (!isset($_POST[THEME_SLUG . '_generator_upvote']) && !isset($_POST[THEME_SLUG . '_generator_view'])) {
            return;
        }

        if (!current_user_can('edit_theme_options')) {
            return;
        }

        if (empty($_POST['curato_faker_nonce']) || !wp_verify_nonce(wp_unslash($_POST['curato_faker_nonce']), 'curato_faker_action')) {
            return;
        }

        if (isset($_POST[THEME_SLUG . '_generator_upvote'])) {
            self::generate('upvote', absint($_POST[THEME_SLUG . '_generator_upvote_start'] ?? 0), absint($_POST[THEME_SLUG . '_generator_upvote_end'] ?? 0), [\Curato\Helpers::get_resource_post_type()]);
        }

        if (isset($_POST[THEME_SLUG . '_generator_view'])) {
            self::generate('post_view', absint($_POST[THEME_SLUG . '_generator_view_start'] ?? 0), absint($_POST[THEME_SLUG . '_generator_view_end'] ?? 0), ['post', \Curato\Helpers::get_resource_post_type()]);
        }
    }

    /**
     * Generate fake values for upvote and view counters
     */
    private function generate($type, $start, $end, $post_types)
    {
        if (empty($start) && empty($end)) {
            $this->add_settings_error($this->slug, __('You need to provide both values for the range!', 'curato'));
            return;
        }

        $db_key = '_' . THEME_SLUG . '_' . $type . '_count';

        $posts = get_posts([
            'post_type'         => $post_types,
            'post_status'       => 'any',
            'posts_per_page'    => -1,
        ]);

        foreach ($posts as $post) {
            $count = (int) get_post_meta($post->ID, $db_key, true);

            if (isset($count) && is_numeric($count)) {
                update_post_meta($post->ID, $db_key, $count + rand($start, ($start > $end ? $start : $end)));
            }
        }

        $this->add_settings_error($this->slug, __('Fake counters successfully generated!', 'curato'), 'success');
    }

    /**
     * Adds settings tab to the list
     */
    public function add_settings_tab($tabs)
    {
        $tabs[] = [
            'name'      => $this->name,
            'slug'      => $this->slug,
            'content'   => $this->get_settings_content(),
        ];

        return $tabs;
    }

    /**
     * Returns the settings markup for upvote faker
     */
    private function get_settings_content()
    {
        ob_start();
?>
        <h2><?php esc_html_e('Fake counter generators', 'curato'); ?></h2>

        <p class="description">
            <?php esc_html_e('Adds fake values for your upvote or view counters.', 'curato'); ?>
        </p>

        <table class="form-table">
            <tbody>
                <tr>
                    <th><?php esc_html_e('Upvotes', 'curato'); ?></th>

                    <td>
                        <form method="post" action="">
                            <?php wp_nonce_field('curato_faker_action', 'curato_faker_nonce'); ?>
                            <input type="number" class="small-text" name="<?php echo esc_attr(THEME_SLUG . '_generator_upvote_start'); ?>" value="" min="0" placeholder="<?php esc_attr_e('Start', 'curato'); ?>" />
                            <input type="number" class="small-text" name="<?php echo esc_attr(THEME_SLUG . '_generator_upvote_end'); ?>" value="" min="0" placeholder="<?php esc_attr_e('End', 'curato'); ?>" />
                            <button type="submit" class="button-primary" name="<?php echo esc_attr(THEME_SLUG . '_generator_upvote'); ?>"><?php esc_html_e('Generate', 'curato'); ?></button>
                        </form>

                        <p class="description">
                            <?php printf(esc_html__('Pick a range to generate %1$s from.', 'curato'), esc_html__('upvotes', 'curato')); ?>
                        </p>
                    </td>
                </tr>

                <tr>
                    <th><?php esc_html_e('Views', 'curato'); ?></th>

                    <td>
                        <form method="post" action="">
                            <?php wp_nonce_field('curato_faker_action', 'curato_faker_nonce'); ?>
                            <input type="number" class="small-text" name="<?php echo esc_attr(THEME_SLUG . '_generator_view_start'); ?>" value="" min="0" placeholder="<?php esc_attr_e('Start', 'curato'); ?>" />
                            <input type="number" class="small-text" name="<?php echo esc_attr(THEME_SLUG . '_generator_view_end'); ?>" value="" min="0" placeholder="<?php esc_attr_e('End', 'curato'); ?>" />
                            <button type="submit" class="button-primary" name="<?php echo esc_attr(THEME_SLUG . '_generator_view'); ?>"><?php esc_html_e('Generate', 'curato'); ?></button>
                        </form>

                        <p class="description">
                            <?php printf(esc_html__('Pick a range to generate %1$s from.', 'curato'), esc_html__('views', 'curato')); ?>
                        </p>
                    </td>
                </tr>
            </tbody>
        </table>

<?php
        return ob_get_clean();
    }

    /**
     * This is the static method that controls the access to the singleton
     * instance. On the first run, it creates a singleton object and places it
     * into the static field. On subsequent runs, it returns the client existing
     * object stored in the static field.
     *
     * This implementation lets you subclass the Singleton class while keeping
     * just one instance of each subclass around.
     */
    public static function get_instance(): Faker
    {
        $cls = static::class;

        if (!isset(self::$instances[$cls])) {
            self::$instances[$cls] = new static();
        }

        return self::$instances[$cls];
    }
}
