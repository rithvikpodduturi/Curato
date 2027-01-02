<?php

namespace Curato\Addons\Members;

use Curato\Addons\Members\Helpers;

/**
 * AJAX action callbacks
 *
 * @package WordPress
 * @subpackage Curato
 */
class Actions
{
    /**
     * Class constructor
     *
     * @return void
     */
    public function __construct()
    {
        // Handlers for form posting actions
        add_action('login_form_register', [$this, 'do_register_user']);
        add_action('login_form_lostpassword', [$this, 'do_lost_password']);
        add_action('login_form_rp', [$this, 'do_reset_password']);
        add_action('login_form_resetpass', [$this, 'do_reset_password']);

        // Login CAPTCHA & Email Verification gates
        add_filter('authenticate', [$this, 'verify_login_security'], 30, 3);
        add_action('init', [$this, 'handle_email_verification']);
        add_action('admin_post_curato_verify_email', [$this, 'handle_email_verification']);
        add_action('admin_post_nopriv_curato_verify_email', [$this, 'handle_email_verification']);

        // Custom user account handles
        add_action('wp_loaded', [$this, 'do_update_user']);
    }

    /**
     * Handles the registration of a new user.
     *
     * Used through the action hook "login_form_register" activated on wp-login.php
     * when accessed through the registration action.
     */
    public function do_register_user()
    {
        if ('POST' == $_SERVER['REQUEST_METHOD']) {
            $redirect_url = Helpers::get_page_permalink('register');

            if (!get_option('users_can_register')) {
                // Registration closed, display error
                $redirect_url = add_query_arg('errors', 'closed', $redirect_url);
            } elseif (!empty($_POST['curato_website_hp'])) {
                // Honeypot triggered by bot
                $redirect_url = add_query_arg('errors', 'captcha', $redirect_url);
            } elseif (!$this->verify_recaptcha()) {
                // Captcha check failed, display error
                $redirect_url = add_query_arg('errors', 'captcha', $redirect_url);
            } else {
                $username = isset($_POST['username']) ? sanitize_user(wp_unslash($_POST['username'])) : '';
                $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';

                $password = isset($_POST['password']) ? wp_unslash($_POST['password']) : '';
                $password2 = isset($_POST['password2']) ? wp_unslash($_POST['password2']) : '';

                if (empty($password) || ($password !== $password2)) {
                    // Password empty or don't match confirmation
                    $redirect_url = add_query_arg('errors', 'password_mismatch', $redirect_url);
                } else {
                    $result = $this->register_user($username, $email, $password);

                    if (is_wp_error($result)) {
                        // Parse errors into a string and append as parameter to redirect
                        $errors = join(',', $result->get_error_codes());
                        $redirect_url = add_query_arg('errors', $errors, $redirect_url);
                    } else {
                        // Success, redirect to login page.
                        $redirect_url = Helpers::get_page_permalink('login');
                        if (get_option('curato_require_email_verification')) {
                            $redirect_url = add_query_arg('verification_sent', '1', $redirect_url);
                        } else {
                            $redirect_url = add_query_arg('registered', true, $redirect_url);
                        }

                        // Rewrite rules
                        flush_rewrite_rules();
                    }
                }
            }

            wp_safe_redirect($redirect_url);
            exit;
        }
    }

    /**
     * Initiates password reset.
     */
    public function do_lost_password()
    {
        if ('POST' == $_SERVER['REQUEST_METHOD']) {
            $result = retrieve_password();

            if (is_wp_error($result)) {
                // Errors found
                $errors = join(',', $result->get_error_codes());
                $redirect_url = Helpers::get_page_permalink('lost_password');
                $redirect_url = add_query_arg('errors', $errors, $redirect_url);
            } else {
                // Email sent
                $redirect_url = Helpers::get_page_permalink('login');
                $redirect_url = add_query_arg('lost_password_sent', true, $redirect_url);
            }

            wp_safe_redirect($redirect_url);
            exit;
        }
    }

    /**
     * Resets the user's password if the password reset form was submitted.
     */
    public function do_reset_password()
    {
        if ('POST' == $_SERVER['REQUEST_METHOD']) {
            $rp_key = $_REQUEST['rp_key'];
            $rp_login = $_REQUEST['rp_login'];

            $user = check_password_reset_key($rp_key, $rp_login);

            if (!$user || is_wp_error($user)) {
                $redirect_url = Helpers::get_page_permalink('login');
                $redirect_url = add_query_arg('errors', $user->get_error_code(), $redirect_url);

                wp_safe_redirect($redirect_url);
                exit;
            }

            if (isset($_POST['pass1'])) {
                if ($_POST['pass1'] != $_POST['pass2']) {
                    // Passwords don't match
                    $redirect_url = Helpers::get_page_permalink('reset_password');

                    $redirect_url = add_query_arg('key', $rp_key, $redirect_url);
                    $redirect_url = add_query_arg('login', $rp_login, $redirect_url);
                    $redirect_url = add_query_arg('errors', 'reset_password_mismatch', $redirect_url);

                    wp_safe_redirect($redirect_url);
                    exit;
                }

                if (empty($_POST['pass1'])) {
                    // Password is empty
                    $redirect_url = Helpers::get_page_permalink('reset_password');

                    $redirect_url = add_query_arg('key', $rp_key, $redirect_url);
                    $redirect_url = add_query_arg('login', $rp_login, $redirect_url);
                    $redirect_url = add_query_arg('errors', 'reset_password_empty', $redirect_url);

                    wp_safe_redirect($redirect_url);
                    exit;
                }

                // Parameter checks OK, reset password
                reset_password($user, $_POST['pass1']);

                $redirect_url = Helpers::get_page_permalink('login');
                $redirect_url = add_query_arg('password_changed', true, $redirect_url);

                wp_safe_redirect($redirect_url);
                exit;
            }

            exit(__('Invalid request.', 'curato'));
        }
    }

    /**
     * Updates user data & meta values
     */
    public function do_update_user()
    {
        if ('POST' == $_SERVER['REQUEST_METHOD'] && isset($_POST['action']) && $_POST['action'] == 'curato_update_user') {
            if (!is_user_logged_in()) {
                wp_die(esc_html__('You must be signed in to update your profile.', 'curato'), 403);
            }

            if (empty($_POST['curato_update_user_nonce']) || !wp_verify_nonce(wp_unslash($_POST['curato_update_user_nonce']), 'curato_update_user')) {
                wp_die(esc_html__('Security check failed. Please refresh and try again.', 'curato'), 403);
            }

            $user_id = isset($_POST['user_id']) ? absint($_POST['user_id']) : get_current_user_id();
            if (!$user_id || ($user_id !== get_current_user_id() && !current_user_can('edit_user', $user_id))) {
                wp_die(esc_html__('You are not allowed to edit this profile.', 'curato'), 403);
            }

            $redirect_url = Helpers::get_page_permalink('profile');
            $user_socials = wp_get_user_contact_methods();

            $email       = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
            $first_name  = isset($_POST['first_name']) ? sanitize_text_field(wp_unslash($_POST['first_name'])) : '';
            $last_name   = isset($_POST['last_name']) ? sanitize_text_field(wp_unslash($_POST['last_name'])) : '';
            $url         = isset($_POST['url']) ? esc_url_raw(wp_unslash($_POST['url'])) : '';
            $description = isset($_POST['description']) ? sanitize_textarea_field(wp_unslash($_POST['description'])) : '';

            $result = $this->update_user($user_id, $email, $first_name, $last_name, $url, $description);

            if (is_wp_error($result)) {
                $errors = join(',', $result->get_error_codes());
                $redirect_url = add_query_arg('errors', $errors, $redirect_url);
            } else {
                foreach ($user_socials as $social_key => $social_value) {
                    if (isset($_POST[$social_key])) {
                        update_user_meta($user_id, $social_key, sanitize_text_field(wp_unslash($_POST[$social_key])));
                    }
                }

                $redirect_url = add_query_arg('profile_updated', true, $redirect_url);
            }

            wp_safe_redirect($redirect_url);
            exit;
        }
    }

    /**
     * Validates and then completes the new user signup process if all went well.
     *
     * @param string $username      The new user's name
     * @param string $email         The new user's email address
     * @param string $password      The new user's password
     *
     * @return int|WP_Error         The id of the user that was created, or error if failed.
     */
    private function register_user($username, $email, $password)
    {
        $errors = new \WP_Error();

        // Email address is used as both username and email. It is also the only
        // parameter we need to validate
        if (!is_email($email)) {
            $errors->add('email', Helpers::get_error_message('email'));
            return $errors;
        }

        if (email_exists($email)) {
            $errors->add('existing_user_email', Helpers::get_error_message('existing_user_email'));
            return $errors;
        }

        if (username_exists($username)) {
            $errors->add('existing_user_login', Helpers::get_error_message('existing_user_login'));
            return $errors;
        }

        do_action('register_post', $username, $email, $errors);
        $errors = apply_filters('registration_errors', $errors, $username, $email);

        if ($errors->has_errors()) {
            return $errors;
        }

        if (get_option('curato_require_email_verification')) {
            $token = wp_generate_password(32, false, false);
            $pending_key = 'curato_pending_' . substr(hash('sha256', $token), 0, 32);

            update_option($pending_key, [
                'username'      => $username,
                'email'         => $email,
                'password_hash' => wp_hash_password($password),
                'created_at'    => time(),
            ], false);

            $this->send_pending_verification_email($username, $email, $token);

            return true;
        }

        $user_data = [
            'user_email'    => $email,
            'user_login'    => $username,
            'user_pass'     => $password,
        ];

        $user_id = wp_insert_user($user_data);

        return $user_id;
    }

    /**
     * Send email verification link to a pending signup via wp_mail() (Brevo/SMTP compatible).
     *
     * @param string $username
     * @param string $email
     * @param string $token
     * @return bool
     */
    private function send_pending_verification_email($username, $email, $token)
    {
        if (empty($email)) {
            return false;
        }

        $verify_url = add_query_arg([
            'action' => 'curato_verify_email',
            'token'  => $token,
        ], admin_url('admin-post.php'));

        $site_name = wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);
        $subject   = get_option('curato_verification_email_subject', '');
        if (empty($subject)) {
            $subject = sprintf(__('Verify your email address on %s', 'curato'), $site_name);
        }

        $message = sprintf(
            "<p>%s</p><p>%s</p><p><a href=\"%s\" style=\"display:inline-block;padding:12px 22px;background:#ff6154;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600;\">%s</a></p><p>%s<br><a href=\"%s\">%s</a></p>",
            sprintf(esc_html__('Hi %s,', 'curato'), esc_html($username)),
            sprintf(esc_html__('Thanks for signing up on %s! Please confirm your email address to activate your account:', 'curato'), esc_html($site_name)),
            esc_url($verify_url),
            esc_html__('Verify Email Address', 'curato'),
            esc_html__('If the button above does not work, copy and paste this link into your browser:', 'curato'),
            esc_url($verify_url),
            esc_html($verify_url)
        );

        $headers = ['Content-Type: text/html; charset=UTF-8'];

        return wp_mail($email, $subject, $message, $headers);
    }

    /**
     * Handle email verification link clicks.
     */
    public function handle_email_verification()
    {
        $is_verify_request = !empty($_GET['curato_verify_email'])
            || (isset($_REQUEST['action']) && $_REQUEST['action'] === 'curato_verify_email');

        if (!$is_verify_request) {
            return;
        }

        // Do not let email security/link-prefetch HEAD requests consume the verification token
        if (!empty($_SERVER['REQUEST_METHOD']) && strtoupper($_SERVER['REQUEST_METHOD']) === 'HEAD') {
            return;
        }

        nocache_headers();

        $user_id   = isset($_GET['user']) ? absint($_GET['user']) : 0;
        $token     = isset($_GET['token']) ? sanitize_text_field(wp_unslash($_GET['token'])) : '';
        $login_url = Helpers::get_page_id('login') ? Helpers::get_page_permalink('login') : wp_login_url();

        if ($token === '') {
            wp_safe_redirect(add_query_arg(['errors' => 'invalid_verification_link', 'nc' => time()], $login_url));
            exit;
        }

        // New pending-signup flow: create the WordPress user only after email verification
        if ($user_id === 0) {
            $pending_key = 'curato_pending_' . substr(hash('sha256', $token), 0, 32);
            $pending     = get_option($pending_key, null);

            // Backwards-compatible fallback if stored as transient in v2.15.4
            $legacy_transient_key = 'curato_pending_signup_' . hash('sha256', $token);
            if (!is_array($pending)) {
                $pending = get_transient($legacy_transient_key);
            }

            if (!is_array($pending) || empty($pending['username']) || empty($pending['email']) || empty($pending['password_hash'])) {
                wp_safe_redirect(add_query_arg(['errors' => 'invalid_verification_link', 'nc' => time()], $login_url));
                exit;
            }

            // Expire links older than 24 hours
            if (!empty($pending['created_at']) && (time() - (int) $pending['created_at']) > DAY_IN_SECONDS) {
                delete_option($pending_key);
                delete_transient($legacy_transient_key);
                wp_safe_redirect(add_query_arg(['errors' => 'invalid_verification_link', 'nc' => time()], $login_url));
                exit;
            }

            if (email_exists($pending['email']) || username_exists($pending['username'])) {
                delete_option($pending_key);
                delete_transient($legacy_transient_key);
                wp_safe_redirect(add_query_arg(['email_verified' => '1', 'nc' => time()], $login_url));
                exit;
            }

            $created_user_id = wp_insert_user([
                'user_login' => $pending['username'],
                'user_email' => $pending['email'],
                'user_pass'  => wp_generate_password(24, true, true),
            ]);

            if (is_wp_error($created_user_id)) {
                wp_safe_redirect(add_query_arg(['errors' => 'invalid_verification_link', 'nc' => time()], $login_url));
                exit;
            }

            global $wpdb;
            $wpdb->update(
                $wpdb->users,
                ['user_pass' => $pending['password_hash']],
                ['ID' => $created_user_id]
            );
            clean_user_cache($created_user_id);

            update_user_meta($created_user_id, '_curato_email_verified', '1');
            delete_option($pending_key);
            delete_transient($legacy_transient_key);

            do_action('curato_user_email_verified', $created_user_id);

            wp_safe_redirect(add_query_arg(['email_verified' => '1', 'nc' => time()], $login_url));
            exit;
        }

        // Legacy flow for existing unverified user accounts
        $stored_hash = get_user_meta($user_id, '_curato_email_verify_token', true);
        if (empty($stored_hash) || !wp_check_password($token, $stored_hash, $user_id)) {
            wp_safe_redirect(add_query_arg(['errors' => 'invalid_verification_link', 'nc' => time()], $login_url));
            exit;
        }

        update_user_meta($user_id, '_curato_email_verified', '1');
        delete_user_meta($user_id, '_curato_email_verify_token');

        do_action('curato_user_email_verified', $user_id);

        wp_safe_redirect(add_query_arg(['email_verified' => '1', 'nc' => time()], $login_url));
        exit;
    }

    /**
     * Enforce CAPTCHA on frontend login form and block unverified accounts.
     *
     * @param \WP_User|\WP_Error|null $user
     * @param string                  $username
     * @param string                  $password
     * @return \WP_User|\WP_Error|null
     */
    public function verify_login_security($user, $username, $password)
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['curato_login_form'])) {
            if (!\Curato\Helpers::verify_captcha(null, 'login')) {
                return new \WP_Error('captcha', Helpers::get_error_message('captcha'));
            }
        }

        if ($user instanceof \WP_User && get_option('curato_require_email_verification')) {
            $verified = get_user_meta($user->ID, '_curato_email_verified', true);
            if ($verified === '0') {
                return new \WP_Error('email_not_verified', Helpers::get_error_message('email_not_verified'));
            }
        }

        return $user;
    }

    /**
     * Validates and then completes the user account data
     *
     * @param string $user_id       The user's ID
     * @param string $email         The user's new email address
     * @param string $first_name    The user's new first name
     * @param string $last_name     The user's new last name
     * @param string $url           The user's website URL
     * @param string $description   The user's description
     *
     * @return int|WP_Error         The id of the user that was created, or error if failed.
     */
    private function update_user($user_id, $email, $first_name, $last_name, $url, $description)
    {
        $errors = new \WP_Error();

        // Email address is used as both username and email. It is also the only
        // parameter we need to validate
        if (!is_email($email)) {
            $errors->add('email', Helpers::get_error_message('email'));
            return $errors;
        }

        if (!empty($first_name) || !empty($last_name)) {
            $display_name = join(' ', array_filter([$first_name, $last_name]));
        }

        $user_data = [
            'ID'            => $user_id,
            'user_email'    => $email,
            'first_name'    => $first_name,
            'last_name'     => $last_name,
            'display_name'  => $display_name,
            'nickname'      => $first_name,
            'user_url'      => $url,
            'description'   => $description,
        ];

        return wp_update_user($user_data);
    }

    /**
     * Checks that the CAPTCHA parameter sent with the registration
     * request is valid.
     *
     * @return bool True if the CAPTCHA is OK, otherwise false.
     */
    private function verify_recaptcha()
    {
        return \Curato\Helpers::verify_captcha(null, 'register');
    }
}
