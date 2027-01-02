<?php

namespace Curato\Settings;

use Curato\Helpers;
use Curato\Settings;

/**
 * Security & Signup Settings (Email Verification + Cloudflare Turnstile / reCAPTCHA)
 *
 * @package WordPress
 * @subpackage Curato
 */
class Security extends Settings
{
    /**
     * Singleton instances
     *
     * @var array
     */
    private static $instances = [];

    /**
     * Option group used on the Security & Signup tab
     *
     * @var string
     */
    private $option_group = 'curato_security_settings';

    /**
     * Protected constructor for singleton
     */
    protected function __construct()
    {
    }

    /**
     * Get singleton instance
     *
     * @return static
     */
    public static function get_instance()
    {
        $cls = static::class;
        if (!isset(self::$instances[$cls])) {
            self::$instances[$cls] = new static();
        }

        return self::$instances[$cls];
    }

    /**
     * Initialize hooks
     */
    public function init()
    {
        add_action('admin_init', [$this, 'register_options']);
        add_filter('curato_settings_tabs', [$this, 'add_settings_tab'], 15);

        // Email verification status column on WP Admin -> Users
        add_filter('manage_users_columns', [$this, 'add_users_verified_column']);
        add_filter('manage_users_custom_column', [$this, 'render_users_verified_column'], 10, 3);
        add_action('admin_footer-users.php', [$this, 'render_users_verified_scripts']);
        add_action('wp_ajax_curato_admin_verify_user', [$this, 'ajax_admin_verify_user']);
    }

    /**
     * Register Security & Signup options
     */
    public function register_options()
    {
        $options = [
            'curato_require_email_verification' => [
                'type'              => 'boolean',
                'sanitize_callback' => 'rest_sanitize_boolean',
                'default'           => false,
            ],
            'curato_verification_email_subject' => [
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default'           => __('Verify your email address', 'curato'),
            ],
            'curato_captcha_provider' => [
                'type'              => 'string',
                'sanitize_callback' => [$this, 'sanitize_provider'],
                'default'           => 'none',
            ],
            'curato_turnstile_site_key' => [
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default'           => '',
            ],
            'curato_turnstile_secret_key' => [
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default'           => '',
            ],
            'curato_turnstile_theme' => [
                'type'              => 'string',
                'sanitize_callback' => [$this, 'sanitize_theme'],
                'default'           => 'auto',
            ],
            'curato_captcha_on_register' => [
                'type'              => 'boolean',
                'sanitize_callback' => 'rest_sanitize_boolean',
                'default'           => true,
            ],
            'curato_captcha_on_login' => [
                'type'              => 'boolean',
                'sanitize_callback' => 'rest_sanitize_boolean',
                'default'           => false,
            ],
            'curato_captcha_on_submit' => [
                'type'              => 'boolean',
                'sanitize_callback' => 'rest_sanitize_boolean',
                'default'           => true,
            ],
        ];

        foreach ($options as $name => $args) {
            register_setting($this->option_group, $name, $args);
        }
    }

    /**
     * Sanitize captcha provider
     */
    public function sanitize_provider($value)
    {
        return in_array($value, ['none', 'turnstile', 'recaptcha'], true) ? $value : 'none';
    }

    /**
     * Sanitize Turnstile widget theme
     */
    public function sanitize_theme($value)
    {
        return in_array($value, ['auto', 'light', 'dark'], true) ? $value : 'auto';
    }

    /**
     * Detect whether Brevo (Sendinblue) WordPress plugin is active
     */
    public static function is_brevo_active()
    {
        if (!function_exists('is_plugin_active')) {
            include_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        return defined('SENDINBLUE_PLUGIN_VERSION')
            || class_exists('SIB_Manager')
            || (function_exists('is_plugin_active') && is_plugin_active('mailin/sendinblue.php'));
    }

    /**
     * Detect if a third-party Cloudflare Turnstile plugin has keys stored
     */
    public static function get_detected_turnstile_keys()
    {
        $site_key   = get_option('cfturnstile_key', '');
        $secret_key = get_option('cfturnstile_secret', '');

        if (!empty($site_key) && !empty($secret_key)) {
            return [
                'site_key'   => $site_key,
                'secret_key' => $secret_key,
            ];
        }

        return null;
    }

    /**
     * Register Security & Signup tab on the theme settings page
     */
    public function add_settings_tab($tabs)
    {
        $tabs[] = [
            'name'    => esc_html__('Security & Signup', 'curato'),
            'slug'    => 'security',
            'content' => $this->render_tab(),
        ];

        return $tabs;
    }

    /**
     * Render Security & Signup tab HTML
     */
    private function render_tab()
    {
        $require_verification = (bool) get_option('curato_require_email_verification', false);
        $email_subject        = get_option('curato_verification_email_subject', __('Verify your email address', 'curato'));

        $captcha_config       = Helpers::get_captcha_config();
        $provider             = $captcha_config['provider'];
        $turnstile_site_key   = get_option('curato_turnstile_site_key', '');
        $turnstile_secret_key = get_option('curato_turnstile_secret_key', '');
        $turnstile_theme      = get_option('curato_turnstile_theme', 'auto');

        $on_register          = (bool) get_option('curato_captcha_on_register', true);
        $on_login             = (bool) get_option('curato_captcha_on_login', false);
        $on_submit            = (bool) get_option('curato_captcha_on_submit', true);

        $brevo_active         = self::is_brevo_active();
        $detected_turnstile   = self::get_detected_turnstile_keys();

        ob_start();
        ?>
        <div class="curato__section">
            <h2><?php esc_html_e('Email Verification on Signup (Brevo / SMTP Ready)', 'curato'); ?></h2>
            <p class="description">
                <?php esc_html_e('Require new users to verify their email address before signing in. Verification emails are sent through WordPress wp_mail(), so your Brevo plugin automatically delivers them.', 'curato'); ?>
            </p>

            <?php if ($brevo_active) : ?>
                <div class="notice notice-success inline" style="margin: 12px 0;">
                    <p><strong><?php esc_html_e('Brevo plugin detected:', 'curato'); ?></strong> <?php esc_html_e('Signup verification emails sent via wp_mail() will be routed through Brevo.', 'curato'); ?></p>
                </div>
            <?php else : ?>
                <div class="notice notice-info inline" style="margin: 12px 0;">
                    <p><?php esc_html_e('Tip: Install and activate the Brevo (Sendinblue) WordPress plugin with transactional SMTP enabled so verification emails are delivered reliably.', 'curato'); ?></p>
                </div>
            <?php endif; ?>

            <form method="post" action="options.php">
                <?php settings_fields($this->option_group); ?>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php esc_html_e('Require Email Verification', 'curato'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="curato_require_email_verification" value="1" <?php checked($require_verification); ?>>
                                <?php esc_html_e('Send a verification link on registration and block login until verified', 'curato'); ?>
                            </label>
                            <p class="description"><?php esc_html_e('Existing accounts are not affected. Only newly registered users must click the email link to activate login.', 'curato'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="curato_verification_email_subject"><?php esc_html_e('Verification Email Subject', 'curato'); ?></label></th>
                        <td>
                            <input type="text" id="curato_verification_email_subject" name="curato_verification_email_subject" value="<?php echo esc_attr($email_subject); ?>" class="regular-text">
                        </td>
                    </tr>
                </table>

                <hr style="margin: 24px 0;">

                <h2><?php esc_html_e('CAPTCHA Protection (Cloudflare Turnstile / reCAPTCHA)', 'curato'); ?></h2>
                <p class="description">
                    <?php esc_html_e('Protect your registration, login, and submission forms from spam bots using Cloudflare Turnstile or Google reCAPTCHA.', 'curato'); ?>
                </p>

                <?php if ($detected_turnstile && empty($turnstile_site_key)) : ?>
                    <div class="notice notice-info inline" style="margin: 12px 0;">
                        <p>
                            <?php esc_html_e('Cloudflare Turnstile keys were detected from an installed Turnstile plugin. You can paste them below or leave them managed here.', 'curato'); ?>
                        </p>
                    </div>
                <?php endif; ?>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="curato_captcha_provider"><?php esc_html_e('CAPTCHA Provider', 'curato'); ?></label></th>
                        <td>
                            <select id="curato_captcha_provider" name="curato_captcha_provider">
                                <option value="none" <?php selected($provider, 'none'); ?>><?php esc_html_e('Disabled', 'curato'); ?></option>
                                <option value="turnstile" <?php selected($provider, 'turnstile'); ?>><?php esc_html_e('Cloudflare Turnstile (Recommended)', 'curato'); ?></option>
                                <option value="recaptcha" <?php selected($provider, 'recaptcha'); ?>><?php esc_html_e('Google reCAPTCHA (configured in Customizer)', 'curato'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="curato_turnstile_site_key"><?php esc_html_e('Cloudflare Turnstile Site Key', 'curato'); ?></label></th>
                        <td>
                            <input type="text" id="curato_turnstile_site_key" name="curato_turnstile_site_key" value="<?php echo esc_attr($turnstile_site_key); ?>" class="regular-text" placeholder="0x4AAAAAAA...">
                            <p class="description">
                                <?php
                                printf(
                                    wp_kses(__('Find your Site Key and Secret Key in the <a href="%s" target="_blank" rel="noopener">Cloudflare Dashboard → Turnstile</a>.', 'curato'), ['a' => ['href' => [], 'target' => [], 'rel' => []]]),
                                    esc_url('https://dash.cloudflare.com/?to=/:account/turnstile')
                                );
                                ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="curato_turnstile_secret_key"><?php esc_html_e('Cloudflare Turnstile Secret Key', 'curato'); ?></label></th>
                        <td>
                            <input type="password" id="curato_turnstile_secret_key" name="curato_turnstile_secret_key" value="<?php echo esc_attr($turnstile_secret_key); ?>" class="regular-text" autocomplete="new-password" placeholder="0x4AAAAAAA...">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="curato_turnstile_theme"><?php esc_html_e('Turnstile Widget Theme', 'curato'); ?></label></th>
                        <td>
                            <select id="curato_turnstile_theme" name="curato_turnstile_theme">
                                <option value="auto" <?php selected($turnstile_theme, 'auto'); ?>><?php esc_html_e('Auto (matches user system/browser)', 'curato'); ?></option>
                                <option value="light" <?php selected($turnstile_theme, 'light'); ?>><?php esc_html_e('Light', 'curato'); ?></option>
                                <option value="dark" <?php selected($turnstile_theme, 'dark'); ?>><?php esc_html_e('Dark', 'curato'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Enable CAPTCHA On', 'curato'); ?></th>
                        <td>
                            <fieldset>
                                <label style="display:block;margin-bottom:6px;">
                                    <input type="checkbox" name="curato_captcha_on_register" value="1" <?php checked($on_register); ?>>
                                    <?php esc_html_e('User Registration Form', 'curato'); ?>
                                </label>
                                <label style="display:block;margin-bottom:6px;">
                                    <input type="checkbox" name="curato_captcha_on_login" value="1" <?php checked($on_login); ?>>
                                    <?php esc_html_e('User Login Form', 'curato'); ?>
                                </label>
                                <label style="display:block;">
                                    <input type="checkbox" name="curato_captcha_on_submit" value="1" <?php checked($on_submit); ?>>
                                    <?php esc_html_e('Tool Submission Form', 'curato'); ?>
                                </label>
                            </fieldset>
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('Save Security & Signup Settings', 'curato')); ?>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Add Email Verified column to WP Admin -> Users table
     */
    public function add_users_verified_column($columns)
    {
        $columns['curato_email_verified'] = esc_html__('Email Verified', 'curato');
        return $columns;
    }

    /**
     * Render Email Verified status badge in WP Admin -> Users table
     */
    public function render_users_verified_column($output, $column_name, $user_id)
    {
        if ($column_name !== 'curato_email_verified') {
            return $output;
        }

        $verified = get_user_meta($user_id, '_curato_email_verified', true);
        $is_admin = user_can($user_id, 'manage_options');
        $nonce    = wp_create_nonce('curato_admin_verify_user');

        $html = '<div class="curato-user-verify" data-user-id="' . (int) $user_id . '" data-nonce="' . esc_attr($nonce) . '">';

        if ($verified === '1') {
            $html .= '<span class="curato-user-verify__badge" style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:600;background:#dcfce7;color:#166534;">&#10003; ' . esc_html__('Verified', 'curato') . '</span>';
        } elseif ($verified === '0') {
            $html .= '<span class="curato-user-verify__badge" style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:600;background:#fee2e2;color:#991b1b;">' . esc_html__('Not Verified', 'curato') . '</span>';
            $html .= '<div style="margin-top:4px;"><button type="button" class="button button-small curato-verify-user-btn">' . esc_html__('Mark Verified', 'curato') . '</button></div>';
        } elseif ($is_admin) {
            $html .= '<span class="curato-user-verify__badge" style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:600;background:#dcfce7;color:#166534;">&#10003; ' . esc_html__('Admin', 'curato') . '</span>';
        } else {
            $html .= '<span class="curato-user-verify__badge" style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:600;background:#f3f4f6;color:#4b5563;">' . esc_html__('Unchecked (Legacy)', 'curato') . '</span>';
            $html .= '<div style="margin-top:4px;"><button type="button" class="button button-small curato-verify-user-btn">' . esc_html__('Mark Verified', 'curato') . '</button></div>';
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * AJAX handler to manually mark a user's email as verified from WP Admin -> Users
     */
    public function ajax_admin_verify_user()
    {
        check_ajax_referer('curato_admin_verify_user', 'nonce');

        if (!current_user_can('edit_users')) {
            wp_send_json_error(__('Permission denied.', 'curato'));
        }

        $user_id = isset($_POST['user_id']) ? absint($_POST['user_id']) : 0;
        if (!$user_id || !get_userdata($user_id)) {
            wp_send_json_error(__('Invalid user.', 'curato'));
        }

        update_user_meta($user_id, '_curato_email_verified', '1');
        delete_user_meta($user_id, '_curato_email_verify_token');

        wp_send_json_success(['verified' => true]);
    }

    /**
     * Inline AJAX script for Mark Verified button on WP Admin -> Users
     */
    public function render_users_verified_scripts()
    {
        ?>
        <script>
            (function () {
                document.addEventListener('click', function (e) {
                    const btn = e.target.closest('.curato-verify-user-btn');
                    if (!btn) return;

                    const wrap = btn.closest('.curato-user-verify');
                    if (!wrap) return;

                    btn.disabled = true;
                    btn.textContent = 'Saving...';

                    const body = new URLSearchParams();
                    body.append('action', 'curato_admin_verify_user');
                    body.append('user_id', wrap.dataset.userId);
                    body.append('nonce', wrap.dataset.nonce);

                    fetch(ajaxurl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: body.toString()
                    })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (res && res.success) {
                            const badge = wrap.querySelector('.curato-user-verify__badge');
                            if (badge) {
                                badge.style.background = '#dcfce7';
                                badge.style.color = '#166534';
                                badge.innerHTML = '&#10003; Verified';
                            }
                            btn.parentElement.remove();
                        } else {
                            btn.disabled = false;
                            btn.textContent = 'Mark Verified';
                        }
                    })
                    .catch(function () {
                        btn.disabled = false;
                        btn.textContent = 'Mark Verified';
                    });
                });
            })();
        </script>
        <?php
    }
}
