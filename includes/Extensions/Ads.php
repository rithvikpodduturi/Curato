<?php

namespace Curato\Extensions;

use Curato\Helpers;

/**
 * Built-in Ad & Affiliate Slots (Feed, Category Sidebar, Single Tool Page)
 * with server-side impression and uncached click tracking.
 *
 * @package WordPress
 * @subpackage Curato
 */
class Ads
{
    const OPTION_SLOTS = 'curato_ad_slots';
    const OPTION_STATS = 'curato_ad_stats';

    /**
     * Supported slot keys and labels
     */
    public static function get_slot_definitions()
    {
        return [
            'feed' => [
                'label'       => __('Between Launch Rows (Feed)', 'curato'),
                'description' => __('Appears inside the Top Launches leaderboard and Directory grid after row #3.', 'curato'),
            ],
            'sidebar' => [
                'label'       => __('Category / Launch Sidebar', 'curato'),
                'description' => __('Appears in the left category rail on the Launch Board homepage.', 'curato'),
            ],
            'single' => [
                'label'       => __('Single Tool Page', 'curato'),
                'description' => __('Appears below the tool description on individual product pages.', 'curato'),
            ],
        ];
    }

    /**
     * Register click tracking endpoint
     */
    public function __construct()
    {
        add_action('admin_post_curato_ad_click', [$this, 'handle_ad_click']);
        add_action('admin_post_nopriv_curato_ad_click', [$this, 'handle_ad_click']);
    }

    /**
     * Get all configured ad slots
     *
     * @return array
     */
    public static function get_slots()
    {
        $saved = get_option(self::OPTION_SLOTS, []);
        $saved = is_array($saved) ? $saved : [];

        $defaults = [
            'enabled'       => false,
            'badge'         => __('Sponsored', 'curato'),
            'title'         => '',
            'description'   => '',
            'cta'           => __('Learn more →', 'curato'),
            'url'           => '',
            'image'         => '',
            'html'          => '',
            'feed_position' => 3,
        ];

        $out = [];
        foreach (array_keys(self::get_slot_definitions()) as $slot) {
            $out[$slot] = wp_parse_args($saved[$slot] ?? [], $defaults);
        }

        return $out;
    }

    /**
     * Get a single slot configuration if enabled and non-empty
     *
     * @param string $slot
     * @return array|null
     */
    public static function get_active_slot($slot)
    {
        $slots = self::get_slots();
        if (empty($slots[$slot]) || empty($slots[$slot]['enabled'])) {
            return null;
        }

        $cfg = $slots[$slot];
        $has_card = !empty($cfg['title']) && !empty($cfg['url']);
        $has_html = !empty(trim((string) $cfg['html']));

        if (!$has_card && !$has_html) {
            return null;
        }

        return $cfg;
    }

    /**
     * Get impression & click stats for all slots
     *
     * @return array
     */
    public static function get_stats()
    {
        $saved = get_option(self::OPTION_STATS, []);
        $saved = is_array($saved) ? $saved : [];

        $out = [];
        foreach (array_keys(self::get_slot_definitions()) as $slot) {
            $impressions = isset($saved[$slot]['impressions']) ? (int) $saved[$slot]['impressions'] : 0;
            $clicks      = isset($saved[$slot]['clicks']) ? (int) $saved[$slot]['clicks'] : 0;
            $ctr         = $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0;

            $out[$slot] = [
                'impressions' => $impressions,
                'clicks'      => $clicks,
                'ctr'         => $ctr,
            ];
        }

        return $out;
    }

    /**
     * Detect automated bots/crawlers so stats stay clean
     *
     * @return bool
     */
    private static function is_bot()
    {
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? strtolower((string) $_SERVER['HTTP_USER_AGENT']) : '';
        if ($ua === '') {
            return true;
        }

        return (bool) preg_match('/bot|crawl|spider|slurp|mediapartners|facebookexternalhit|bingpreview|lighthouse|headless/i', $ua);
    }

    /**
     * Increment impression counter for a slot (excludes admins and bots)
     *
     * @param string $slot
     * @return void
     */
    public static function record_impression($slot)
    {
        if (is_admin() || current_user_can('manage_options') || self::is_bot()) {
            return;
        }

        $stats = get_option(self::OPTION_STATS, []);
        $stats = is_array($stats) ? $stats : [];

        if (!isset($stats[$slot]) || !is_array($stats[$slot])) {
            $stats[$slot] = ['impressions' => 0, 'clicks' => 0];
        }

        $stats[$slot]['impressions'] = (int) ($stats[$slot]['impressions'] ?? 0) + 1;
        update_option(self::OPTION_STATS, $stats, false);
    }

    /**
     * Build tracked redirect URL for an ad/affiliate slot
     *
     * @param string $slot
     * @return string
     */
    public static function get_click_url($slot)
    {
        return add_query_arg([
            'action' => 'curato_ad_click',
            'slot'   => $slot,
        ], admin_url('admin-post.php'));
    }

    /**
     * Handle ad/affiliate click tracking and 302 redirect
     */
    public function handle_ad_click()
    {
        nocache_headers();

        $slot = isset($_GET['slot']) ? sanitize_key(wp_unslash($_GET['slot'])) : '';
        $cfg  = $slot !== '' ? self::get_active_slot($slot) : null;

        if (!$cfg || empty($cfg['url'])) {
            wp_safe_redirect(home_url('/'));
            exit;
        }

        if (!current_user_can('manage_options') && !self::is_bot()) {
            $stats = get_option(self::OPTION_STATS, []);
            $stats = is_array($stats) ? $stats : [];

            if (!isset($stats[$slot]) || !is_array($stats[$slot])) {
                $stats[$slot] = ['impressions' => 0, 'clicks' => 0];
            }

            $stats[$slot]['clicks'] = (int) ($stats[$slot]['clicks'] ?? 0) + 1;
            update_option(self::OPTION_STATS, $stats, false);
        }

        wp_redirect(esc_url_raw($cfg['url']), 302);
        exit;
    }

    /**
     * Render a slot template and record its impression
     *
     * @param string $slot
     * @return void
     */
    public static function render_slot($slot)
    {
        $cfg = self::get_active_slot($slot);
        if (!$cfg) {
            return;
        }

        self::record_impression($slot);

        Helpers::get_template_part('partials/ad-slot', [
            'slot'   => $slot,
            'config' => $cfg,
        ]);
    }
}
