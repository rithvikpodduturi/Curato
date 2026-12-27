<?php

namespace Curato\Vendors;

use Almond as AlmondWizard;

/**
 * Configure MerlinWP plugin
 *
 * @package WordPress
 * @subpackage Curato
 */
class Almond
{
    /**
     * Create a new Merlin Config object
     *
     * @return void
     */
    function __construct()
    {
        new AlmondWizard(
            // Config settings
            [
                'directory'            => 'vendor/curato-theme/almond', // Location / directory where Almond is placed in your theme.
                'child_action_btn_url' => 'https://developer.wordpress.org/themes/advanced-topics/child-themes', // URL for the 'child-action-link'.
                'dev_mode'             => false, // Enable development mode for testing.
            ],

            // Strings
            [
                'admin-menu'               => esc_html__('Theme Setup', 'curato'),

                /* translators: 1: Title Tag 2: Theme Name 3: Closing Title Tag */
                'title%s%s%s%s'            => esc_html__('%1$s%2$s Theme wizard &lsaquo; Theme Setup: %3$s%4$s', 'curato'),
                'return-to-dashboard'      => esc_html__('Return to the dashboard', 'curato'),
                'ignore'                   => esc_html__('Disable this wizard', 'curato'),

                'btn-skip'                 => esc_html__('Skip', 'curato'),
                'btn-next'                 => esc_html__('Next', 'curato'),
                'btn-start'                => esc_html__('Start', 'curato'),
                'btn-no'                   => esc_html__('Cancel', 'curato'),
                'btn-plugins-install'      => esc_html__('Install', 'curato'),
                'btn-child-install'        => esc_html__('Install', 'curato'),
                'btn-content-install'      => esc_html__('Install', 'curato'),
                'btn-import'               => esc_html__('Import', 'curato'),

                /* translators: Theme Name */
                'welcome-header%s'         => esc_html__('Welcome to %s', 'curato'),
                'welcome-header-success%s' => esc_html__('Hi. Welcome back', 'curato'),
                'welcome%s'                => esc_html__('This wizard will set up your theme and import the demo content. It should only take a few minutes.', 'curato'),
                'welcome-success%s'        => esc_html__('You may have already run this theme setup wizard. If you would like to proceed anyway, click on the "Start" button below.', 'curato'),

                'child-header'             => esc_html__('Install Child Theme', 'curato'),
                'child-header-success'     => esc_html__('You\'re good to go!', 'curato'),
                'child'                    => esc_html__('Let\'s build & activate a child theme so you may easily make theme changes.', 'curato'),
                'child-success%s'          => esc_html__('Your child theme has already been installed and is now activated, if it wasn\'t already.', 'curato'),
                'child-action-link'        => esc_html__('Learn about child themes', 'curato'),
                'child-json-success%s'     => esc_html__('Awesome. Your child theme has already been installed and is now activated.', 'curato'),
                'child-json-already%s'     => esc_html__('Awesome. Your child theme has been created and is now activated.', 'curato'),

                'plugins-header'           => esc_html__('Install Plugins', 'curato'),
                'plugins-header-success'   => esc_html__('You\'re up to speed!', 'curato'),
                'plugins'                  => esc_html__('Let\'s install some essential WordPress plugins to get your site up to speed.', 'curato'),
                'plugins-success%s'        => esc_html__('The required WordPress plugins are all installed and up to date. Press "Next" to continue the setup wizard.', 'curato'),
                'plugins-action-link'      => esc_html__('Advanced', 'curato'),

                'import-header'            => esc_html__('Import Content', 'curato'),
                'import'                   => esc_html__('Let\'s import content to your website, to help you get familiar with the theme.', 'curato'),
                'import-action-link'       => esc_html__('Advanced', 'curato'),

                'ready-header'             => esc_html__('All done. Have fun!', 'curato'),

                /* translators: Theme Author */
                'ready%s'                  => esc_html__('Your theme has been all set up. Enjoy your new theme.', 'curato'),
                'ready-action-link'        => esc_html__('Extras', 'curato'),
                'ready-big-button'         => esc_html__('View your website', 'curato'),
            ]
        );

        add_action('admin_head', [$this, 'add_almond_styles']);
        add_filter('almond_import_files', [$this, 'import_almond_files']);
        add_action('almond_after_all_import', [$this, 'after_import_almond_files']);
    }

    /**
     * Set up custom styles for the Merlin wizard
     *
     * @return void
     */
    public static function add_almond_styles()
    {
        echo '<style>
			.almond__body {
                flex-direction: column;
			}

			.almond__button--knockout {
				margin-top: 1em;
				padding-right: 35px;
				background-color: #fafafa;
			}

			.almond__button--knockout:hover {
				background-color: #fafafa;
			}

			.almond__button--knockout .chevron {
				right: 20px;
			}

			.almond__button--external::after {
				opacity: 1;
				margin-left: 10px;
			}

			.almond__button:focus {
				box-shadow: none;
			}

			.almond__content .icon svg {
				width: auto !important;
			}
		</style>';
    }

    /**
     * Import theme files required for the wizard to work
     *
     * @return array
     */
    public static function import_almond_files()
    {
        return apply_filters('curato_demo_import_files', []);
    }

    /**
     * Execute custom code after the whole import has finished.
     *
     * @return void
     */
    public static function after_import_almond_files()
    {
        $header_nav = get_term_by('name', 'Header nav', 'nav_menu');
        $footer_nav = get_term_by('name', 'Footer nav', 'nav_menu');
        $locations = [];

        if ($header_nav && !is_wp_error($header_nav)) {
            $locations['nav-primary'] = $header_nav->term_id;
        }

        if ($footer_nav && !is_wp_error($footer_nav)) {
            $locations['nav-secondary'] = $footer_nav->term_id;
        }

        if (!empty($locations)) {
            set_theme_mod('nav_menu_locations', $locations);
        }
    }
}
