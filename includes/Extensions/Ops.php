<?php

namespace Curato\Extensions;

use Curato\Helpers;

/**
 * Directory Ops & Automation:
 * - Scheduled Backlink Monitor (WP-Cron)
 * - Dead-Link Checker (WP-Cron + manual scan)
 * - CSV / JSON Bulk Importer (AJAX batches with Auto-OG Fetch)
 *
 * @package WordPress
 * @subpackage Curato
 */
class Ops
{
    const CRON_BACKLINK_HOOK = 'curato_weekly_backlink_monitor';
    const CRON_DEADLINK_HOOK = 'curato_weekly_deadlink_check';
    const OPTION_OPS_LOG     = 'curato_ops_log';
    const META_LINK_STATUS   = '_curato_link_status';
    const META_LINK_CODE     = '_curato_link_code';
    const META_LINK_CHECKED  = '_curato_link_checked_at';

    /**
     * Register WP-Cron hooks and admin AJAX handlers
     */
    public function __construct()
    {
        add_action('init', [$this, 'sync_cron_schedules']);
        add_action(self::CRON_BACKLINK_HOOK, [__CLASS__, 'run_backlink_monitor']);
        add_action(self::CRON_DEADLINK_HOOK, [__CLASS__, 'run_deadlink_check']);

        add_action('wp_ajax_curato_run_backlink_monitor', [$this, 'ajax_run_backlink_monitor']);
        add_action('wp_ajax_curato_run_deadlink_check', [$this, 'ajax_run_deadlink_check']);
        add_action('wp_ajax_curato_import_batch', [$this, 'ajax_import_batch']);
    }

    /**
     * Ensure WP-Cron schedules match current settings
     */
    public function sync_cron_schedules()
    {
        $backlink_enabled = (bool) get_option('curato_enable_backlink_monitor', false);
        $deadlink_enabled = (bool) get_option('curato_enable_deadlink_checker', false);

        if ($backlink_enabled && !wp_next_scheduled(self::CRON_BACKLINK_HOOK)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'weekly', self::CRON_BACKLINK_HOOK);
        } elseif (!$backlink_enabled && wp_next_scheduled(self::CRON_BACKLINK_HOOK)) {
            wp_clear_scheduled_hook(self::CRON_BACKLINK_HOOK);
        }

        if ($deadlink_enabled && !wp_next_scheduled(self::CRON_DEADLINK_HOOK)) {
            wp_schedule_event(time() + (2 * HOUR_IN_SECONDS), 'weekly', self::CRON_DEADLINK_HOOK);
        } elseif (!$deadlink_enabled && wp_next_scheduled(self::CRON_DEADLINK_HOOK)) {
            wp_clear_scheduled_hook(self::CRON_DEADLINK_HOOK);
        }
    }

    /**
     * Append an event to the recent ops log (max 50 entries, autoload = no)
     *
     * @param string $type
     * @param string $message
     * @return void
     */
    public static function log_event($type, $message)
    {
        $log = get_option(self::OPTION_OPS_LOG, []);
        $log = is_array($log) ? $log : [];

        array_unshift($log, [
            'time'    => time(),
            'type'    => sanitize_key($type),
            'message' => sanitize_text_field($message),
        ]);

        $log = array_slice($log, 0, 50);
        update_option(self::OPTION_OPS_LOG, $log, false);
    }

    /**
     * Re-check all verified backlinks, log changes, optionally downgrade, and email admin
     *
     * @return array{checked:int,lost:int,lost_titles:array}
     */
    public static function run_backlink_monitor()
    {
        $post_type = Helpers::get_resource_post_type();
        $ids = get_posts([
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'posts_per_page' => 200,
            'fields'         => 'ids',
            'no_found_rows'  => true,
            'meta_query'     => [
                [
                    'key'   => '_curato_backlink_verified',
                    'value' => '1',
                ],
            ],
        ]);

        $site_host = (string) wp_parse_url(home_url('/'), PHP_URL_HOST);
        $site_host = preg_replace('/^www\./i', '', $site_host);
        $downgrade = get_option('curato_backlink_downgrade_action', 'unverify');

        $checked     = 0;
        $lost_titles = [];

        foreach ($ids as $post_id) {
            $url = (string) get_post_meta($post_id, '_curato_backlink_url', true);
            if ($url === '') {
                $url = Helpers::get_resource_website($post_id);
            }
            if ($url === '' || !wp_http_validate_url($url)) {
                continue;
            }

            $checked++;
            $response = wp_remote_get($url, [
                'timeout'    => 10,
                'user-agent' => 'CuratoBacklinkMonitor/1.0 (+' . home_url('/') . ')',
            ]);

            update_post_meta($post_id, '_curato_backlink_checked_at', time());

            if (is_wp_error($response)) {
                continue;
            }

            $html  = (string) wp_remote_retrieve_body($response);
            $found = false;
            if ($html !== '' && $site_host !== '') {
                $pattern = '#<a\b[^>]*href=["\'][^"\']*' . preg_quote($site_host, '#') . '[^"\']*["\'][^>]*>#i';
                $found   = (bool) preg_match($pattern, $html);
            }

            if (!$found) {
                update_post_meta($post_id, '_curato_backlink_verified', '0');
                $title = get_the_title($post_id);
                $lost_titles[] = $title . ' (' . $url . ')';

                if (in_array($downgrade, ['draft', 'pending'], true)) {
                    wp_update_post([
                        'ID'          => $post_id,
                        'post_status' => $downgrade,
                    ]);
                }

                self::log_event('backlink_lost', sprintf(
                    __('Backlink removed on "%1$s" (%2$s). Action: %3$s.', 'curato'),
                    $title,
                    $url,
                    $downgrade
                ));
            }
        }

        update_option('curato_backlink_monitor_last_run', [
            'time'    => time(),
            'checked' => $checked,
            'lost'    => count($lost_titles),
        ], false);

        if (!empty($lost_titles) && get_option('curato_backlink_alert_email', true)) {
            $admin_email = get_option('admin_email');
            $site_name   = wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);
            if (is_email($admin_email)) {
                $subject = sprintf(__('[%s] Backlink Monitor Alert: %d listing(s) removed badge', 'curato'), $site_name, count($lost_titles));
                $body    = "<p>" . esc_html__('The following listings no longer link back to your directory:', 'curato') . "</p><ul>";
                foreach ($lost_titles as $item) {
                    $body .= '<li>' . esc_html($item) . '</li>';
                }
                $body .= '</ul><p><a href="' . esc_url(admin_url('edit.php?post_type=' . $post_type)) . '">' . esc_html__('Review Listings in WP Admin', 'curato') . '</a></p>';
                wp_mail($admin_email, $subject, $body, ['Content-Type: text/html; charset=UTF-8']);
            }
        }

        return [
            'checked'     => $checked,
            'lost'        => count($lost_titles),
            'lost_titles' => $lost_titles,
        ];
    }

    /**
     * Check tool URLs for 404 / 5xx / offline errors and flag them in WP Admin
     *
     * @param int $batch_size
     * @return array{checked:int,dead:int}
     */
    public static function run_deadlink_check($batch_size = 40)
    {
        $post_type = Helpers::get_resource_post_type();
        $ids = get_posts([
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'posts_per_page' => max(1, (int) $batch_size),
            'orderby'        => 'meta_value_num date',
            'meta_key'       => self::META_LINK_CHECKED,
            'order'          => 'ASC',
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ]);

        // Also include listings that have never been checked yet
        if (count($ids) < $batch_size) {
            $unchecked = get_posts([
                'post_type'      => $post_type,
                'post_status'    => 'publish',
                'posts_per_page' => $batch_size - count($ids),
                'fields'         => 'ids',
                'no_found_rows'  => true,
                'meta_query'     => [
                    [
                        'key'     => self::META_LINK_CHECKED,
                        'compare' => 'NOT EXISTS',
                    ],
                ],
            ]);
            $ids = array_values(array_unique(array_merge($unchecked, $ids)));
        }

        $checked = 0;
        $dead    = 0;

        foreach ($ids as $post_id) {
            $url = Helpers::get_resource_website($post_id);
            if ($url === '' || !wp_http_validate_url($url)) {
                continue;
            }

            $checked++;
            $res = wp_remote_head($url, [
                'timeout'     => 8,
                'redirection' => 5,
                'user-agent'  => 'CuratoLinkChecker/1.0 (+' . home_url('/') . ')',
            ]);

            $code = is_wp_error($res) ? 0 : (int) wp_remote_retrieve_response_code($res);

            // Fallback to GET if server blocks HEAD
            if ($code === 403 || $code === 405 || $code === 501 || $code === 0) {
                $res_get = wp_remote_get($url, [
                    'timeout'     => 10,
                    'redirection' => 5,
                    'user-agent'  => 'Mozilla/5.0 (compatible; CuratoLinkChecker/1.0; +' . home_url('/') . ')',
                ]);
                if (!is_wp_error($res_get)) {
                    $code = (int) wp_remote_retrieve_response_code($res_get);
                }
            }

            $is_dead = ($code === 0 || $code === 404 || $code === 410 || $code >= 500);

            update_post_meta($post_id, self::META_LINK_CHECKED, time());
            update_post_meta($post_id, self::META_LINK_CODE, $code);
            update_post_meta($post_id, self::META_LINK_STATUS, $is_dead ? 'dead' : 'ok');

            if ($is_dead) {
                $dead++;
                self::log_event('dead_link', sprintf(
                    __('Dead/offline URL on "%1$s" (%2$s) — HTTP %3$d', 'curato'),
                    get_the_title($post_id),
                    $url,
                    $code
                ));
            }
        }

        update_option('curato_deadlink_last_run', [
            'time'    => time(),
            'checked' => $checked,
            'dead'    => $dead,
        ], false);

        return [
            'checked' => $checked,
            'dead'    => $dead,
        ];
    }

    /**
     * AJAX: Run Backlink Monitor immediately
     */
    public function ajax_run_backlink_monitor()
    {
        check_ajax_referer('curato_ops_nonce', 'nonce');
        if (!current_user_can('edit_theme_options')) {
            wp_send_json_error(__('Permission denied.', 'curato'));
        }

        $result = self::run_backlink_monitor();
        wp_send_json_success($result);
    }

    /**
     * AJAX: Run Dead-Link Check immediately
     */
    public function ajax_run_deadlink_check()
    {
        check_ajax_referer('curato_ops_nonce', 'nonce');
        if (!current_user_can('edit_theme_options')) {
            wp_send_json_error(__('Permission denied.', 'curato'));
        }

        $result = self::run_deadlink_check(50);
        wp_send_json_success($result);
    }

    /**
     * AJAX: Import a batch of CSV/JSON tools with optional Auto-OG Fetch
     */
    public function ajax_import_batch()
    {
        check_ajax_referer('curato_ops_nonce', 'nonce');
        if (!current_user_can('edit_theme_options')) {
            wp_send_json_error(__('Permission denied.', 'curato'));
        }

        $raw_items       = isset($_POST['items']) ? wp_unslash($_POST['items']) : '[]';
        $items           = json_decode($raw_items, true);
        $auto_og         = !empty($_POST['auto_og']);
        $skip_duplicates = !empty($_POST['skip_duplicates']);
        $status          = isset($_POST['status']) ? sanitize_key(wp_unslash($_POST['status'])) : 'publish';
        if (!in_array($status, ['publish', 'pending', 'draft'], true)) {
            $status = 'publish';
        }

        if (!is_array($items)) {
            wp_send_json_error(__('Invalid batch payload.', 'curato'));
        }

        $post_type      = Helpers::get_resource_post_type();
        $collection_tax = Helpers::get_collection_taxonomy();
        $website_meta   = get_option('curato_website_meta_key', '');

        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $imported = 0;
        $skipped  = 0;
        $errors   = [];

        foreach ($items as $row) {
            if (!is_array($row)) {
                continue;
            }

            $url     = esc_url_raw(trim((string) ($row['url'] ?? ($row['website'] ?? ''))));
            $title   = sanitize_text_field(trim((string) ($row['title'] ?? ($row['name'] ?? ''))));
            $tagline = sanitize_text_field(trim((string) ($row['tagline'] ?? ($row['description'] ?? ''))));
            $content = wp_kses_post(trim((string) ($row['content'] ?? $tagline)));
            $image   = esc_url_raw(trim((string) ($row['image'] ?? ($row['image_url'] ?? ''))));
            $cat_raw = trim((string) ($row['category'] ?? ($row['categories'] ?? '')));
            $pricing = sanitize_key(trim((string) ($row['pricing'] ?? '')));
            $year    = absint($row['launched_year'] ?? ($row['year'] ?? 0));

            if ($url === '' && $title === '') {
                $skipped++;
                continue;
            }

            // Auto-fetch missing Title, Tagline, and OG Image in a single request
            if ($auto_og && $url !== '' && ($title === '' || $tagline === '' || $image === '')) {
                $meta = Helpers::fetch_og_metadata($url);
                if ($title === '' && $meta['title'] !== '') {
                    $title = sanitize_text_field($meta['title']);
                }
                if ($tagline === '' && $meta['description'] !== '') {
                    $tagline = sanitize_text_field($meta['description']);
                }
                if ($content === '' && $tagline !== '') {
                    $content = $tagline;
                }
                if ($image === '' && $meta['image'] !== '') {
                    $image = $meta['image'];
                }
            }

            if ($title === '' && $url !== '') {
                $host  = (string) wp_parse_url($url, PHP_URL_HOST);
                $title = ucfirst(preg_replace('/^www\./i', '', $host));
            }

            if ($skip_duplicates && $title !== '') {
                $existing = get_posts([
                    'post_type'      => $post_type,
                    'post_status'    => ['publish', 'pending', 'draft'],
                    'title'          => $title,
                    'posts_per_page' => 1,
                    'fields'         => 'ids',
                    'no_found_rows'  => true,
                ]);
                if (!empty($existing)) {
                    $skipped++;
                    continue;
                }
            }

            $post_id = wp_insert_post([
                'post_type'    => $post_type,
                'post_status'  => $status,
                'post_title'   => $title,
                'post_excerpt' => $tagline,
                'post_content' => $content,
                'post_author'  => get_current_user_id(),
            ], true);

            if (is_wp_error($post_id)) {
                $errors[] = $title . ': ' . $post_id->get_error_message();
                continue;
            }

            if ($url !== '') {
                update_post_meta($post_id, Launches::META_WEBSITE, $url);
                if ($website_meta !== '') {
                    update_post_meta($post_id, $website_meta, $url);
                }
            }

            if ($tagline !== '') {
                update_post_meta($post_id, Launches::META_TAGLINE, $tagline);
            }

            if ($pricing !== '') {
                update_post_meta($post_id, Launches::META_PRICING, $pricing);
            }

            if ($year > 1990) {
                update_post_meta($post_id, Launches::META_LAUNCH_YEAR, $year);
            }

            if ($cat_raw !== '' && taxonomy_exists($collection_tax)) {
                $cat_names = array_filter(array_map('trim', explode(',', $cat_raw)));
                $term_ids  = [];
                foreach ($cat_names as $cat_name) {
                    $term = term_exists($cat_name, $collection_tax);
                    if (!$term) {
                        $term = wp_insert_term($cat_name, $collection_tax);
                    }
                    if (!is_wp_error($term) && !empty($term['term_id'])) {
                        $term_ids[] = (int) $term['term_id'];
                    }
                }
                if (!empty($term_ids)) {
                    wp_set_object_terms($post_id, $term_ids, $collection_tax);
                }
            }

            if ($image !== '' && wp_http_validate_url($image)) {
                $att_id = media_sideload_image($image, $post_id, $title, 'id');
                if (!is_wp_error($att_id)) {
                    set_post_thumbnail($post_id, $att_id);
                }
            }

            $imported++;
        }

        wp_send_json_success([
            'imported' => $imported,
            'skipped'  => $skipped,
            'errors'   => $errors,
        ]);
    }
}
