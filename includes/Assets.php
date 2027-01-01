<?php

namespace Curato;

/**
 * Enqueue Curato assets
 *
 * @package WordPress
 * @subpackage Curato
 */
class Assets
{
    /**
     * Stored manifest JSON file
     *
     * @var array
     */
    public static $manifest = [];

    /**
     * Used to register custom hooks
     *
     * @return void
     */
    function __construct()
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_custom_assets']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_inline_styles']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_google_fonts']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_external_scripts']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_scripts']);
        add_filter('script_loader_tag', [$this, 'add_async_attribute'], 10, 3);
    }

    /**
     * Enqueue front end styles and scripts
     *
     * @return void
     */
    public static function enqueue_custom_assets()
    {
        // Load Curato main stylesheet
        if (self::has_file('theme.css')) {
            wp_enqueue_style('curato-styles', self::revisioned_path('theme.css'), [], self::asset_version('theme.css'));
        }

        // Load Curato main script
        if (self::has_file('theme.js')) {
            wp_enqueue_script('curato-scripts', self::revisioned_path('theme.js'), [], self::asset_version('theme.js'));
        }
    }

    /**
     * Enqueue custom CSS styles
     *
     * @return void
     */
    public static function enqueue_inline_styles()
    {
        $primary_font      = Helpers::get_theme_option('primary_font');
        $heading_font      = Helpers::get_theme_option('heading_font');

        $primary_color     = Helpers::get_theme_option('primary_color');
        $link_color        = Helpers::get_theme_option('link_color');
        $background_color  = Helpers::get_theme_option('background_color');
        $section_color     = Helpers::get_theme_option('section_color');
        $content_size      = Helpers::get_theme_option('content_size');
        $custom_css        = Helpers::get_theme_option('custom_css');

        $logo_height       = Helpers::get_theme_option('logo_height');

        $custom_style      = !empty($custom_css) ? $custom_css : '';
        $primary_font      = (!empty($primary_font) && $primary_font != 'System') ? str_replace('+', ' ', $primary_font) : '';
        $heading_font      = (!empty($heading_font) && $heading_font != 'System') ? str_replace('+', ' ', $heading_font) : '';

        $disable_borders   = Helpers::get_theme_option('disable_section_borders');

        if (is_page()) {
            switch (get_page_template_slug()) {
                case 'page-full-width.php':
                    $content_width = 12;
                    break;
                case 'page-wide-width.php':
                    $content_width = 10;
                    break;
                case 'page-normal-width.php':
                    $content_width = 8;
                    break;
                case 'page-narrow-width.php':
                    $content_width = 6;
                    break;
                default:
                    $content_width = Helpers::get_theme_option('content_width');
            }
        } else {
            $content_width = Helpers::get_theme_option('content_width');
        }

        $legacy_defaults = [
            'primary'    => ['#5b5c89', '#4f46e5'],
            'link'       => ['#5b5c89', '#4f46e5'],
            'background' => ['#f3f3f3', '#ededed', '#f6f7fb'],
            'section'    => ['#fafafa', '#ffffff'],
        ];

        $color_vars = '';
        if (!empty($primary_color) && !in_array(strtolower($primary_color), $legacy_defaults['primary'], true)) {
            $color_vars .= "--curato--color--primary: $primary_color;\n";
        }
        if (!empty($link_color) && !in_array(strtolower($link_color), $legacy_defaults['link'], true)) {
            $color_vars .= "--curato--color--link: $link_color;\n";
        }
        if (!empty($background_color) && !in_array(strtolower($background_color), $legacy_defaults['background'], true)) {
            $color_vars .= "--curato--color--background: $background_color;\n";
        }
        if (!empty($section_color) && !in_array(strtolower($section_color), $legacy_defaults['section'], true)) {
            $color_vars .= "--curato--color--section: $section_color;\n";
        }

        $custom_style .= "
			body {
				" . (!empty($primary_font) ? "--curato--typography--font-family: '$primary_font';" : "") . "
				" . (!empty($heading_font) ? "--curato--typography--heading-font-family: '$heading_font';" : "") . "
				$color_vars
				--curato--typography--content-size: $content_size;
				--curato--layout--content-width: $content_width;
				--curato--border-opacity: " . (empty($disable_borders) ? "0.1" : "0") . ";
				--curato--logo-height: " . $logo_height / 10 . "rem;
			}
		";

        wp_add_inline_style('curato-styles', $custom_style);
    }

    /**
     * Enqueue Google Fonts styles
     *
     * @return void
     */
    public static function enqueue_google_fonts()
    {
        $fonts = [];

        $primary_font = Helpers::get_theme_option('primary_font');
        $heading_font = Helpers::get_theme_option('heading_font');

        if (!empty($primary_font) && $primary_font != 'System') {
            $fonts[] = $primary_font;
        }

        if (!empty($heading_font) && $heading_font != 'System') {
            $fonts[] = $heading_font;
        }

        if (!empty($fonts)) {
            wp_enqueue_style('curato-fonts', Helpers::get_google_fonts_url($fonts));
        } elseif ($primary_font !== 'System' && $heading_font !== 'System') {
            wp_enqueue_style(
                'curato-fonts',
                'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap',
                [],
                null
            );
        }
    }

    /**
     * Enqueue external scripts
     *
     * @return void
     */
    public static function enqueue_external_scripts()
    {
        $captcha = Helpers::get_captcha_config();

        if ($captcha['provider'] === 'turnstile' && !empty($captcha['site_key'])) {
            wp_enqueue_script('curato-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', [], null, true);
        } elseif ($captcha['provider'] === 'recaptcha' && !empty($captcha['site_key'])) {
            $site_key = esc_js($captcha['site_key']);
            wp_enqueue_script('curato-recaptcha', '//google.com/recaptcha/api.js?onload=CaptchaCallback&render=explicit', false, null, true);

            wp_add_inline_script('curato-recaptcha', "
				var CaptchaCallback = function() {
					if (document.getElementById('submit-recaptcha')) {
						grecaptcha.render('submit-recaptcha', {'sitekey' : '$site_key'});
					}

					if (document.getElementById('register-recaptcha')) {
						grecaptcha.render('register-recaptcha', {'sitekey' : '$site_key'});
					}

					if (document.getElementById('login-captcha')) {
						grecaptcha.render('login-captcha', {'sitekey' : '$site_key'});
					}
				};
			");
        }
    }

    /**
     * Deregisters theme Gutenberg Block assets.
     *
     * @return void
     */
    public static function deregister_block_styles()
    {
        wp_dequeue_style('wp-block-library');
    }

    /**
     * Enqueue admin end styles and scripts
     *
     * @return void
     */
    public static function enqueue_admin_scripts()
    {
        if (self::has_file('admin.css')) {
            wp_enqueue_style('curato-admin-styles', self::revisioned_path('admin.css'), [], self::asset_version('admin.css'));
        }
    }

    /**
     * Add async attribute to WordPress scripts
     *
     * @return string
     */
    public static function add_async_attribute($tag, $handle, $src)
    {
        // add script handles to the array below
        $scripts = [
            'defer' => ['curato-scripts', 'curato-turnstile'],
            'async' => ['curato-recaptcha', 'curato-turnstile'],
        ];

        if (in_array($handle, $scripts['defer'])) {
            return str_replace(' src=', ' defer src=', $tag);
        }

        if (in_array($handle, $scripts['async'])) {
            return str_replace(' src=', ' async src=', $tag);
        }

        return $tag;
    }

    /**
     * Get parsed manifest file content
     *
     * @return array
     */
    private static function get_manifest()
    {
        if (empty(self::$manifest)) {
            self::init_manifest();
        }

        return self::$manifest;
    }

    /**
     * Returns the real path of the revisioned file.
     * based on the manifest file content.
     *
     * @param $asset
     *
     * @return string
     */
    public static function revisioned_path($asset)
    {
        $manifest = self::get_manifest();

        if (!array_key_exists($asset, $manifest)) {
            return 'FILE-NOT-REVISIONED';
        }

        return sprintf(
            '%s/%s%s',
            THEME_TEMPLATE_URI,
            THEME_DIST_PATH,
            $manifest[$asset]
        );
    }

    /**
     * Returns a cache-busting version string combining theme version and file mtime.
     *
     * @param string $asset
     *
     * @return string
     */
    public static function asset_version($asset)
    {
        $theme_version = wp_get_theme(get_template())->get('Version') ?: '1.0.0';
        $manifest = self::get_manifest();

        if (!array_key_exists($asset, $manifest)) {
            return $theme_version;
        }

        $file = THEME_TEMPLATE_DIR . '/' . THEME_DIST_PATH . $manifest[$asset];
        $mtime = file_exists($file) ? (string) filemtime($file) : '';

        return $mtime ? $theme_version . '.' . $mtime : $theme_version;
    }

    /**
     * Returns the real path of the asset file.
     *
     * @param $asset
     *
     * @return string
     */
    public static function asset_path($asset)
    {
        return self::revisioned_path(THEME_ASSETS_PATH . $asset);
    }

    /**
     * Verifies existence of the given file in manifest
     *
     * @return bool
     */
    public static function has_file($asset)
    {
        $manifest = self::get_manifest();

        return array_key_exists($asset, $manifest);
    }

    /**
     * Returns the real path of the dist directory.
     *
     * @return string
     */
    public static function get_dist_path()
    {
        return sprintf('%s/%s', THEME_TEMPLATE_URI, THEME_DIST_PATH);
    }

    /**
     * Loads data from manifest file.
     */
    private static function init_manifest()
    {
        if (file_exists(THEME_TEMPLATE_DIR . "/" . THEME_MANIFEST_PATH)) {
            self::$manifest = json_decode(
                file_get_contents(THEME_TEMPLATE_DIR . "/" . THEME_MANIFEST_PATH),
                true
            );
        }
    }
}
