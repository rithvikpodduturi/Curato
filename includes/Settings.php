<?php

namespace Curato;

use Curato\Settings\Faker;
use Curato\Settings\Addons;
use Curato\Settings\Directory;
use Curato\Settings\DemoData;
use Curato\Settings\SetupGuide;
use Curato\Settings\Security;
use Curato\Settings\Monetization;
use Curato\Settings\Automation;

/**
 * Custom settings pages for the theme
 *
 * @package WordPress
 * @subpackage Curato
 */
class Settings
{
    /**
     * Used to register custom hooks
     *
     * @return void
     */
    function __construct()
    {
        if (!is_admin()) {
            return;
        }

        add_action('admin_menu', [$this, 'add_menu_page'], 1);
        add_action('curato_settings_nav', [$this, 'add_menu_page'], 1);

        // Initialize other settings (Quick Setup appears first, Demo Data second)
        SetupGuide::get_instance()->init();
        DemoData::get_instance()->init();
        Directory::get_instance()->init();
        Security::get_instance()->init();
        Monetization::get_instance()->init();
        Automation::get_instance()->init();
        Faker::get_instance()->init();
        Addons::get_instance()->init();
    }

    /**
     * Register settings page to the admin_menu action hook
     */
    public function add_menu_page()
    {
        add_menu_page(
            THEME_TITLE,
            THEME_TITLE,
            'edit_theme_options',
            THEME_SLUG,
            [$this, 'admin_settings'],
            Helpers::svg_to_base64(Assets::asset_path('images/logo.svg')),
        );
    }

    /**
     * Outputs the markup used on the theme settings page.
     */
    public function admin_settings()
    {
        $tabs = apply_filters('curato_settings_tabs', []);
?>

        <div class="curato">
            <div class="curato__head curato__wrap">
                <h1 class="curato__title">
                    <?php echo Helpers::get_svg_content(Assets::asset_path('images/logo.svg')); ?>
                    <?php echo THEME_TITLE; ?>
                </h1>

                <div class="wrap">
                    <h2 style="display:none"></h2>
                </div>
            </div>

            <div class="curato__nav curato__wrap">
                <ul>
                    <?php foreach ($tabs as $tab) : ?>
                        <li><a href="?page=curato&tab=<?php echo esc_attr($tab['slug']); ?>" <?php echo $this->is_active_tab($tabs, $tab) ? 'class="active"' : ''; ?>><?php echo esc_html($tab['name']); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="curato__main curato__wrap">
                <?php settings_errors(); ?>

                <?php foreach ($tabs as $index => $tab) : ?>
                    <?php if ($this->is_active_tab($tabs, $tab) && !empty($tab['content'])) : ?>
                        <?php echo $tab['content']; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>

<?php
    }

    /**
     * Checks if the tab is active
     *
     * @param array $tabs Tabs array list
     * @param array $tab Single tab instance
     */
    private function is_active_tab($tabs, $tab)
    {
        return (!empty($_GET['tab']) && $_GET['tab'] == $tab['slug']) || (empty($_GET['tab']) && $tabs[0] == $tab);
    }

    /**
     * Adds setting error using Settings API
     *
     * @param string $message Error message
     * @param string $type Error type
     */
    protected function add_settings_error($setting, $message, $type = 'error')
    {
        $setting = THEME_SLUG . '_' . $setting;
        $errors = get_settings_errors($setting);

        if (!empty($message) && !Helpers::find_key_value($errors, 'code', $setting)) {
            add_settings_error($setting, $setting, $message, $type);
        }
    }

}
