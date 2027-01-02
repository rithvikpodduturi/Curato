<?php

namespace Curato\Settings;

use Curato\Extensions\Ops;
use Curato\Helpers;
use Curato\Settings;

/**
 * Automation & Bulk Import Settings Tab:
 * - Scheduled Backlink Monitor (WP-Cron)
 * - Dead-Link Checker
 * - CSV / JSON Bulk Importer (with Auto-OG Fetch)
 *
 * @package WordPress
 * @subpackage Curato
 */
class Automation extends Settings
{
    private static $instances = [];
    private $option_group = 'curato_automation_settings';

    protected function __construct()
    {
    }

    public static function get_instance()
    {
        $cls = static::class;
        if (!isset(self::$instances[$cls])) {
            self::$instances[$cls] = new static();
        }
        return self::$instances[$cls];
    }

    public function init()
    {
        add_action('admin_init', [$this, 'register_options']);
        add_filter('curato_settings_tabs', [$this, 'add_settings_tab'], 17);
    }

    public function register_options()
    {
        register_setting($this->option_group, 'curato_enable_backlink_monitor', [
            'type'              => 'boolean',
            'sanitize_callback' => 'rest_sanitize_boolean',
            'default'           => false,
        ]);

        register_setting($this->option_group, 'curato_backlink_alert_email', [
            'type'              => 'boolean',
            'sanitize_callback' => 'rest_sanitize_boolean',
            'default'           => true,
        ]);

        register_setting($this->option_group, 'curato_backlink_downgrade_action', [
            'type'              => 'string',
            'sanitize_callback' => [$this, 'sanitize_downgrade'],
            'default'           => 'unverify',
        ]);

        register_setting($this->option_group, 'curato_enable_deadlink_checker', [
            'type'              => 'boolean',
            'sanitize_callback' => 'rest_sanitize_boolean',
            'default'           => false,
        ]);
    }

    public function sanitize_downgrade($val)
    {
        return in_array($val, ['unverify', 'draft', 'pending'], true) ? $val : 'unverify';
    }

    public function add_settings_tab($tabs)
    {
        $tabs[] = [
            'name'    => esc_html__('Automation & Import', 'curato'),
            'slug'    => 'automation',
            'content' => $this->render_tab(),
        ];

        return $tabs;
    }

    private function render_tab()
    {
        $backlink_monitor = (bool) get_option('curato_enable_backlink_monitor', false);
        $backlink_alert   = (bool) get_option('curato_backlink_alert_email', true);
        $downgrade_action = get_option('curato_backlink_downgrade_action', 'unverify');
        $deadlink_checker = (bool) get_option('curato_enable_deadlink_checker', false);

        $last_bl   = get_option('curato_backlink_monitor_last_run', null);
        $last_dl   = get_option('curato_deadlink_last_run', null);
        $ops_log   = get_option(Ops::OPTION_OPS_LOG, []);
        $ops_nonce = wp_create_nonce('curato_ops_nonce');
        $post_type = Helpers::get_resource_post_type();

        $dead_count = count(get_posts([
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'posts_per_page' => 200,
            'fields'         => 'ids',
            'no_found_rows'  => true,
            'meta_query'     => [
                [
                    'key'   => Ops::META_LINK_STATUS,
                    'value' => 'dead',
                ],
            ],
        ]));

        ob_start();
        ?>
        <div class="curato__section">
            <form method="post" action="options.php">
                <?php settings_fields($this->option_group); ?>

                <h2><?php esc_html_e('1. Scheduled Backlink Monitor (WP-Cron)', 'curato'); ?></h2>
                <p class="description">
                    <?php esc_html_e('Automatically re-checks verified backlinks every week, logs status changes, alerts the site admin, and optionally downgrades listings if a founder removes the badge.', 'curato'); ?>
                </p>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php esc_html_e('Weekly Backlink Monitor', 'curato'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="curato_enable_backlink_monitor" value="1" <?php checked($backlink_monitor); ?>>
                                <?php esc_html_e('Enable weekly WP-Cron check on all verified backlinks', 'curato'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Admin Email Alerts', 'curato'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="curato_backlink_alert_email" value="1" <?php checked($backlink_alert); ?>>
                                <?php esc_html_e('Email admin when a verified backlink is removed', 'curato'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="curato_backlink_downgrade_action"><?php esc_html_e('If Backlink Is Removed', 'curato'); ?></label></th>
                        <td>
                            <select id="curato_backlink_downgrade_action" name="curato_backlink_downgrade_action">
                                <option value="unverify" <?php selected($downgrade_action, 'unverify'); ?>><?php esc_html_e('Unverify backlink badge only (keep published)', 'curato'); ?></option>
                                <option value="pending" <?php selected($downgrade_action, 'pending'); ?>><?php esc_html_e('Unverify badge & move listing to Pending Review', 'curato'); ?></option>
                                <option value="draft" <?php selected($downgrade_action, 'draft'); ?>><?php esc_html_e('Unverify badge & move listing to Draft', 'curato'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Manual Run', 'curato'); ?></th>
                        <td>
                            <button type="button" class="button button-secondary" id="curato-run-bl-monitor"><?php esc_html_e('Run Backlink Check Now', 'curato'); ?></button>
                            <span id="curato-bl-monitor-status" style="margin-left:10px;font-size:13px;">
                                <?php if (is_array($last_bl) && !empty($last_bl['time'])) : ?>
                                    <?php printf(esc_html__('Last run %1$s ago: checked %2$d, lost %3$d.', 'curato'), human_time_diff((int) $last_bl['time'], time()), (int) $last_bl['checked'], (int) $last_bl['lost']); ?>
                                <?php endif; ?>
                            </span>
                        </td>
                    </tr>
                </table>

                <hr style="margin:24px 0;">

                <h2><?php esc_html_e('2. Dead-Link Checker', 'curato'); ?></h2>
                <p class="description">
                    <?php esc_html_e('Periodically checks tool website URLs and flags 404/5xx/offline links directly in WP Admin → Resources.', 'curato'); ?>
                </p>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php esc_html_e('Weekly Dead-Link Scan', 'curato'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="curato_enable_deadlink_checker" value="1" <?php checked($deadlink_checker); ?>>
                                <?php esc_html_e('Enable weekly WP-Cron dead-link scan (checks 40 tools per run)', 'curato'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Flagged Dead Links', 'curato'); ?></th>
                        <td>
                            <a href="<?php echo esc_url(admin_url('edit.php?post_type=' . $post_type . '&curato_backlink_status=dead_links')); ?>" class="button button-secondary">
                                <?php printf(esc_html__('View Dead / Offline Tools (%d)', 'curato'), (int) $dead_count); ?>
                            </a>
                            <button type="button" class="button button-secondary" id="curato-run-dl-check" style="margin-left:8px;"><?php esc_html_e('Scan 50 Tools Now', 'curato'); ?></button>
                            <span id="curato-dl-status" style="margin-left:10px;font-size:13px;">
                                <?php if (is_array($last_dl) && !empty($last_dl['time'])) : ?>
                                    <?php printf(esc_html__('Last scan %1$s ago: checked %2$d, dead %3$d.', 'curato'), human_time_diff((int) $last_dl['time'], time()), (int) $last_dl['checked'], (int) $last_dl['dead']); ?>
                                <?php endif; ?>
                            </span>
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('Save Automation Settings', 'curato')); ?>
            </form>

            <hr style="margin:24px 0;">

            <h2><?php esc_html_e('3. CSV / JSON Bulk Importer (with Auto-OG Fetch)', 'curato'); ?></h2>
            <p class="description">
                <?php esc_html_e('Import hundreds of tools from a .csv or .json file in safe batches. Missing titles, taglines, and preview images are automatically fetched from each tool\'s website.', 'curato'); ?>
            </p>

            <div style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:18px 20px;margin-top:12px;max-width:760px;">
                <p style="margin-top:0;font-size:13px;">
                    <strong><?php esc_html_e('Supported columns / JSON keys:', 'curato'); ?></strong>
                    <code>url</code> (or <code>website</code>), <code>title</code>, <code>tagline</code> (or <code>description</code>), <code>category</code> (comma-separated), <code>pricing</code> (free/freemium/paid), <code>launched_year</code>, <code>image_url</code>.
                    <button type="button" class="button-link" id="curato-download-sample-csv" style="margin-left:8px;"><?php esc_html_e('Download sample CSV', 'curato'); ?></button>
                </p>

                <table class="form-table" role="presentation" style="margin-top:0;">
                    <tr>
                        <th scope="row"><label for="curato-import-file"><?php esc_html_e('CSV or JSON File', 'curato'); ?></label></th>
                        <td>
                            <input type="file" id="curato-import-file" accept=".csv,.json,text/csv,application/json">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="curato-import-status"><?php esc_html_e('Imported Status', 'curato'); ?></label></th>
                        <td>
                            <select id="curato-import-status">
                                <option value="publish"><?php esc_html_e('Published', 'curato'); ?></option>
                                <option value="pending"><?php esc_html_e('Pending Review', 'curato'); ?></option>
                                <option value="draft"><?php esc_html_e('Draft', 'curato'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Import Options', 'curato'); ?></th>
                        <td>
                            <label style="display:block;margin-bottom:6px;">
                                <input type="checkbox" id="curato-import-auto-og" checked>
                                <?php esc_html_e('Auto-fetch missing Title, Tagline & OG Preview Image from website URL', 'curato'); ?>
                            </label>
                            <label style="display:block;">
                                <input type="checkbox" id="curato-import-skip-dupes" checked>
                                <?php esc_html_e('Skip duplicate tools (matching existing title)', 'curato'); ?>
                            </label>
                        </td>
                    </tr>
                </table>

                <button type="button" class="button button-primary" id="curato-start-import" disabled><?php esc_html_e('Start Bulk Import', 'curato'); ?></button>
                <span id="curato-import-summary" style="margin-left:12px;font-size:13px;"></span>

                <div id="curato-import-progress-wrap" style="display:none;margin-top:14px;">
                    <div style="height:10px;background:#e5e7eb;border-radius:999px;overflow:hidden;">
                        <div id="curato-import-progress-bar" style="height:100%;width:0%;background:#2271b1;transition:width 0.2s ease;"></div>
                    </div>
                    <p id="curato-import-progress-text" style="font-size:12px;color:#50575e;margin:6px 0 0;"></p>
                </div>
            </div>

            <?php if (!empty($ops_log) && is_array($ops_log)) : ?>
                <hr style="margin:24px 0;">
                <h2><?php esc_html_e('Recent Ops Activity Log', 'curato'); ?></h2>
                <ul style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:14px 20px;max-width:760px;max-height:240px;overflow:auto;margin-top:10px;">
                    <?php foreach ($ops_log as $entry) : ?>
                        <li style="font-size:13px;margin-bottom:6px;">
                            <span style="color:#646970;">[<?php echo esc_html(human_time_diff((int) ($entry['time'] ?? time()), time())); ?> <?php esc_html_e('ago', 'curato'); ?>]</span>
                            <?php echo esc_html($entry['message'] ?? ''); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <script>
        (function () {
            const nonce = '<?php echo esc_js($ops_nonce); ?>';

            // 1. Manual Backlink Monitor
            const blBtn = document.getElementById('curato-run-bl-monitor');
            const blStatus = document.getElementById('curato-bl-monitor-status');
            if (blBtn) {
                blBtn.addEventListener('click', async () => {
                    blBtn.disabled = true;
                    blStatus.textContent = 'Running backlink check...';
                    try {
                        const body = new URLSearchParams({ action: 'curato_run_backlink_monitor', nonce });
                        const res = await fetch(ajaxurl, { method: 'POST', credentials: 'same-origin', body });
                        const json = await res.json();
                        if (json && json.success) {
                            blStatus.textContent = `Checked ${json.data.checked} verified tools, ${json.data.lost} lost backlink.`;
                        } else {
                            blStatus.textContent = 'Check failed.';
                        }
                    } catch (_e) {
                        blStatus.textContent = 'Request failed.';
                    } finally {
                        blBtn.disabled = false;
                    }
                });
            }

            // 2. Manual Dead-Link Scan
            const dlBtn = document.getElementById('curato-run-dl-check');
            const dlStatus = document.getElementById('curato-dl-status');
            if (dlBtn) {
                dlBtn.addEventListener('click', async () => {
                    dlBtn.disabled = true;
                    dlStatus.textContent = 'Scanning tool URLs...';
                    try {
                        const body = new URLSearchParams({ action: 'curato_run_deadlink_check', nonce });
                        const res = await fetch(ajaxurl, { method: 'POST', credentials: 'same-origin', body });
                        const json = await res.json();
                        if (json && json.success) {
                            dlStatus.textContent = `Scanned ${json.data.checked} tools, flagged ${json.data.dead} dead/offline.`;
                        } else {
                            dlStatus.textContent = 'Scan failed.';
                        }
                    } catch (_e) {
                        dlStatus.textContent = 'Request failed.';
                    } finally {
                        dlBtn.disabled = false;
                    }
                });
            }

            // 3. Sample CSV download
            const sampleBtn = document.getElementById('curato-download-sample-csv');
            if (sampleBtn) {
                sampleBtn.addEventListener('click', () => {
                    const csv = 'title,url,tagline,category,pricing,launched_year\n'
                        + 'Raycast,https://raycast.com,"Blazingly fast, totally extendable launcher",Productivity Tools,freemium,2020\n'
                        + 'Linear,https://linear.app,"Purpose-built tool for modern product development",Project Management,freemium,2019\n';
                    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = 'curato-sample-tools.csv';
                    a.click();
                });
            }

            // 4. CSV / JSON Bulk Importer
            const fileInput = document.getElementById('curato-import-file');
            const startBtn  = document.getElementById('curato-start-import');
            const summary   = document.getElementById('curato-import-summary');
            const progWrap  = document.getElementById('curato-import-progress-wrap');
            const progBar   = document.getElementById('curato-import-progress-bar');
            const progText  = document.getElementById('curato-import-progress-text');
            let parsedRows  = [];

            function parseCSV(text) {
                const rows = [];
                let row = [], cell = '', inQuotes = false;
                for (let i = 0; i < text.length; i++) {
                    const ch = text[i], next = text[i + 1];
                    if (ch === '"' && inQuotes && next === '"') { cell += '"'; i++; continue; }
                    if (ch === '"') { inQuotes = !inQuotes; continue; }
                    if (ch === ',' && !inQuotes) { row.push(cell.trim()); cell = ''; continue; }
                    if ((ch === '\n' || ch === '\r') && !inQuotes) {
                        if (ch === '\r' && next === '\n') i++;
                        row.push(cell.trim());
                        if (row.some((v) => v !== '')) rows.push(row);
                        row = []; cell = '';
                        continue;
                    }
                    cell += ch;
                }
                if (cell.length || row.length) {
                    row.push(cell.trim());
                    if (row.some((v) => v !== '')) rows.push(row);
                }
                if (rows.length < 2) return [];
                const headers = rows[0].map((h) => h.toLowerCase().trim());
                return rows.slice(1).map((cols) => {
                    const obj = {};
                    headers.forEach((h, idx) => { obj[h] = cols[idx] || ''; });
                    return obj;
                });
            }

            if (fileInput) {
                fileInput.addEventListener('change', async () => {
                    const file = fileInput.files && fileInput.files[0];
                    if (!file) { parsedRows = []; startBtn.disabled = true; return; }
                    const text = await file.text();
                    try {
                        if (file.name.toLowerCase().endsWith('.json')) {
                            const data = JSON.parse(text);
                            parsedRows = Array.isArray(data) ? data : (Array.isArray(data.items) ? data.items : []);
                        } else {
                            parsedRows = parseCSV(text);
                        }
                        summary.textContent = parsedRows.length
                            ? `Ready to import ${parsedRows.length} tools.`
                            : 'No valid rows found in file.';
                        startBtn.disabled = parsedRows.length === 0;
                    } catch (_err) {
                        parsedRows = [];
                        summary.textContent = 'Could not parse file.';
                        startBtn.disabled = true;
                    }
                });
            }

            if (startBtn) {
                startBtn.addEventListener('click', async () => {
                    if (!parsedRows.length) return;
                    startBtn.disabled = true;
                    fileInput.disabled = true;
                    progWrap.style.display = 'block';

                    const batchSize = 5;
                    const autoOg    = document.getElementById('curato-import-auto-og').checked ? '1' : '';
                    const skipDupes = document.getElementById('curato-import-skip-dupes').checked ? '1' : '';
                    const status    = document.getElementById('curato-import-status').value;

                    let totalImported = 0, totalSkipped = 0, processed = 0;

                    for (let i = 0; i < parsedRows.length; i += batchSize) {
                        const batch = parsedRows.slice(i, i + batchSize);
                        const body = new URLSearchParams({
                            action: 'curato_import_batch',
                            nonce,
                            items: JSON.stringify(batch),
                            auto_og: autoOg,
                            skip_duplicates: skipDupes,
                            status,
                        });

                        try {
                            const res = await fetch(ajaxurl, { method: 'POST', credentials: 'same-origin', body });
                            const json = await res.json();
                            if (json && json.success) {
                                totalImported += json.data.imported || 0;
                                totalSkipped  += json.data.skipped || 0;
                            }
                        } catch (_e) {}

                        processed += batch.length;
                        const pct = Math.min(100, Math.round((processed / parsedRows.length) * 100));
                        progBar.style.width = pct + '%';
                        progText.textContent = `${processed} / ${parsedRows.length} processed (${totalImported} imported, ${totalSkipped} skipped)`;
                    }

                    summary.textContent = `Import complete: ${totalImported} imported, ${totalSkipped} skipped.`;
                    fileInput.disabled = false;
                    startBtn.disabled = false;
                });
            }
        })();
        </script>
        <?php
        return ob_get_clean();
    }
}
