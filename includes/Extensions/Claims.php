<?php

namespace Curato\Extensions;

use Curato\Helpers;

/**
 * Claim Listing Workflow (Domain Email, HTML Meta Tag, and DNS TXT verification)
 *
 * @package WordPress
 * @subpackage Curato
 */
class Claims
{
    const META_CLAIMED_BY = '_curato_claimed_by';
    const META_CLAIMED_AT = '_curato_claimed_at';

    /**
     * Register AJAX hooks
     */
    public function __construct()
    {
        add_action('wp_ajax_curato_claim_send_code', [$this, 'ajax_send_code']);
        add_action('wp_ajax_curato_claim_verify', [$this, 'ajax_verify']);
    }

    /**
     * Whether Claim Listing is enabled
     *
     * @return bool
     */
    public static function is_enabled()
    {
        return (bool) get_option('curato_enable_claim_listing', true);
    }

    /**
     * Extract normalized host domain (without www.) from a listing's website URL
     *
     * @param int $post_id
     * @return string
     */
    public static function get_domain($post_id)
    {
        $website = Helpers::get_resource_website($post_id);
        if (empty($website)) {
            return '';
        }

        $host = (string) wp_parse_url($website, PHP_URL_HOST);
        $host = strtolower(preg_replace('/^www\./i', '', trim($host)));

        return $host;
    }

    /**
     * Determine whether a listing can be claimed by the current visitor
     *
     * @param int $post_id
     * @return bool
     */
    public static function is_claimable($post_id)
    {
        if (!self::is_enabled()) {
            return false;
        }

        $post = get_post($post_id);
        if (!$post || $post->post_status !== 'publish' || $post->post_type !== Helpers::get_resource_post_type()) {
            return false;
        }

        if (self::get_domain($post_id) === '') {
            return false;
        }

        if (get_post_meta($post_id, self::META_CLAIMED_BY, true)) {
            return false;
        }

        if (get_post_meta($post_id, Launches::META_MAKER_VERIFIED, true) === '1') {
            return false;
        }

        if (is_user_logged_in() && Helpers::can_user_edit_listing($post_id)) {
            return false;
        }

        return (bool) apply_filters('curato_is_listing_claimable', true, $post_id);
    }

    /**
     * Deterministic verification token for HTML meta tag & DNS TXT checks
     *
     * @param int $post_id
     * @param int $user_id
     * @return string
     */
    public static function get_verification_token($post_id, $user_id)
    {
        return substr(hash_hmac('sha256', $post_id . ':' . $user_id, wp_salt('auth')), 0, 24);
    }

    /**
     * Check if an email address belongs to the listing's domain (or subdomain)
     *
     * @param string $email
     * @param string $domain
     * @return bool
     */
    private static function email_matches_domain($email, $domain)
    {
        if (!is_email($email) || $domain === '') {
            return false;
        }

        $parts = explode('@', strtolower($email));
        $email_domain = $parts[1] ?? '';

        if ($email_domain === $domain) {
            return true;
        }

        return substr($email_domain, - (strlen($domain) + 1)) === '.' . $domain;
    }

    /**
     * AJAX: Send 6-digit verification code to a domain email address
     */
    public function ajax_send_code()
    {
        if (!is_user_logged_in()) {
            wp_send_json_error(__('Please sign in to claim this listing.', 'curato'));
        }

        check_ajax_referer('curato_claim_listing', 'nonce');

        $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
        $email   = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        $user_id = get_current_user_id();

        if (!self::is_claimable($post_id)) {
            wp_send_json_error(__('This listing is no longer available to claim.', 'curato'));
        }

        $domain = self::get_domain($post_id);
        if (!self::email_matches_domain($email, $domain)) {
            wp_send_json_error(sprintf(
                __('Please enter a valid email address ending in @%s.', 'curato'),
                $domain
            ));
        }

        $code = (string) wp_rand(100000, 999999);
        $transient_key = "curato_claim_code_{$post_id}_{$user_id}";
        set_transient($transient_key, [
            'code'  => wp_hash_password($code),
            'email' => $email,
        ], 15 * MINUTE_IN_SECONDS);

        $site_name = wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);
        $tool_name = get_the_title($post_id);
        $subject   = sprintf(__('[%1$s] Claim verification code for %2$s', 'curato'), $site_name, $tool_name);
        $message   = sprintf(
            "<p>%s</p><p style=\"font-size:24px;font-weight:700;letter-spacing:4px;margin:16px 0;\">%s</p><p>%s</p>",
            sprintf(esc_html__('Use this 6-digit verification code to claim %s:', 'curato'), esc_html($tool_name)),
            esc_html($code),
            esc_html__('This code expires in 15 minutes.', 'curato')
        );

        $sent = wp_mail($email, $subject, $message, ['Content-Type: text/html; charset=UTF-8']);
        if (!$sent) {
            wp_send_json_error(__('Could not send the verification email. Please try HTML Meta Tag or DNS TXT verification instead.', 'curato'));
        }

        wp_send_json_success([
            'message' => sprintf(__('Verification code sent to %s. Check your inbox and enter it below.', 'curato'), $email),
        ]);
    }

    /**
     * AJAX: Verify ownership via Email Code, HTML Meta Tag, or DNS TXT record
     */
    public function ajax_verify()
    {
        if (!is_user_logged_in()) {
            wp_send_json_error(__('Please sign in to claim this listing.', 'curato'));
        }

        check_ajax_referer('curato_claim_listing', 'nonce');

        $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
        $method  = isset($_POST['method']) ? sanitize_key(wp_unslash($_POST['method'])) : 'email';
        $user_id = get_current_user_id();

        if (!self::is_claimable($post_id)) {
            wp_send_json_error(__('This listing is no longer available to claim.', 'curato'));
        }

        $domain   = self::get_domain($post_id);
        $website  = Helpers::get_resource_website($post_id);
        $token    = self::get_verification_token($post_id, $user_id);
        $verified = false;

        if ($method === 'email') {
            $code = isset($_POST['code']) ? preg_replace('/\D+/', '', wp_unslash($_POST['code'])) : '';
            $transient_key = "curato_claim_code_{$post_id}_{$user_id}";
            $stored = get_transient($transient_key);

            if (is_array($stored) && !empty($stored['code']) && $code !== '' && wp_check_password($code, $stored['code'])) {
                $verified = true;
                delete_transient($transient_key);
            } else {
                wp_send_json_error(__('Invalid or expired verification code. Please request a new code.', 'curato'));
            }
        } elseif ($method === 'meta') {
            $response = wp_remote_get($website, [
                'timeout'    => 10,
                'user-agent' => 'CuratoClaimVerifier/1.0 (+' . home_url('/') . ')',
            ]);

            if (is_wp_error($response)) {
                wp_send_json_error(__('Could not reach your website right now. Please try again.', 'curato'));
            }

            $html = (string) wp_remote_retrieve_body($response);
            $q    = preg_quote($token, '#');
            $p1   = '#<meta\b[^>]*name=["\']curato-verify["\'][^>]*content=["\']' . $q . '["\'][^>]*>#i';
            $p2   = '#<meta\b[^>]*content=["\']' . $q . '["\'][^>]*name=["\']curato-verify["\'][^>]*>#i';

            if ($html !== '' && (preg_match($p1, $html) || preg_match($p2, $html))) {
                $verified = true;
            } else {
                wp_send_json_error(sprintf(
                    __('Meta tag with content="%s" was not found on %s.', 'curato'),
                    $token,
                    $domain
                ));
            }
        } elseif ($method === 'dns') {
            if (!function_exists('dns_get_record')) {
                wp_send_json_error(__('DNS lookup is not available on this server. Please use Domain Email or HTML Meta Tag verification.', 'curato'));
            }

            $records = @dns_get_record($domain, DNS_TXT);
            $needle  = 'curato-verify=' . $token;

            if (is_array($records)) {
                foreach ($records as $record) {
                    if (!empty($record['txt']) && strpos($record['txt'], $needle) !== false) {
                        $verified = true;
                        break;
                    }
                }
            }

            if (!$verified) {
                wp_send_json_error(sprintf(
                    __('TXT record "%s" was not found on %s yet. DNS changes can take a few minutes to propagate.', 'curato'),
                    $needle,
                    $domain
                ));
            }
        } else {
            wp_send_json_error(__('Invalid verification method.', 'curato'));
        }

        if ($verified) {
            self::grant_ownership($post_id, $user_id);

            wp_send_json_success([
                'message'  => __('Listing claimed! You are now the verified Maker and can edit this listing.', 'curato'),
                'edit_url' => Helpers::get_edit_listing_url($post_id),
            ]);
        }
    }

    /**
     * Transfer listing ownership and mark Maker as verified
     *
     * @param int $post_id
     * @param int $user_id
     * @return void
     */
    private static function grant_ownership($post_id, $user_id)
    {
        wp_update_post([
            'ID'          => $post_id,
            'post_author' => $user_id,
        ]);

        update_post_meta($post_id, Launches::META_MAKER_USER_ID, $user_id);
        update_post_meta($post_id, Launches::META_MAKER_VERIFIED, '1');
        update_post_meta($post_id, self::META_CLAIMED_BY, $user_id);
        update_post_meta($post_id, self::META_CLAIMED_AT, time());

        $user = get_userdata($user_id);
        if ($user && empty(get_post_meta($post_id, Launches::META_MAKER_NAME, true))) {
            update_post_meta($post_id, Launches::META_MAKER_NAME, $user->display_name);
        }

        do_action('curato_listing_claimed', $post_id, $user_id);
    }
}
