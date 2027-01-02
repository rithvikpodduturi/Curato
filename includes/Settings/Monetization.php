<?php

namespace Curato\Settings;

use Curato\Extensions\Ads;
use Curato\Settings;

/**
 * Monetization Settings (Claim Listing + Ad & Affiliate Slots with Tracking)
 *
 * @package WordPress
 * @subpackage Curato
 */
class Monetization extends Settings
{
    /**
     * Singleton instances
     *
     * @var array
     */
    private static $instances = [];

    /**
     * Option group
     *
     * @var string
     */
    private $option_group = 'curato_monetization_settings';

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
        add_action('admin_init', [$this, 'handle_reset_stats']);
        add_filter('curato_settings_tabs', [$this, 'add_settings_tab'], 16);
    }

    /**
     * Register Monetization options
     */
    public function register_options()
    {
        register_setting($this->option_group, 'curato_enable_claim_listing', [
            'type'              => 'boolean',
            'sanitize_callback' => 'rest_sanitize_boolean',
            'default'           => true,
        ]);

        register_setting($this->option_group, Ads::OPTION_SLOTS, [
            'type'              => 'array',
            'sanitize_callback' => [$this, 'sanitize_slots'],
            'default'           => [],
        ]);
    }

    /**
     * Sanitize ad slot settings
     */
    public function sanitize_slots($input)
    {
        if (!is_array($input)) {
            return [];
        }

        $clean = [];
        foreach (array_keys(Ads::get_slot_definitions()) as $slot) {
            $row = isset($input[$slot]) && is_array($input[$slot]) ? $input[$slot] : [];
            $clean[$slot] = [
                'enabled'       => !empty($row['enabled']),
                'badge'         => isset($row['badge']) ? sanitize_text_field($row['badge']) : __('Sponsored', 'curato'),
                'title'         => isset($row['title']) ? sanitize_text_field($row['title']) : '',
                'description'   => isset($row['description']) ? sanitize_textarea_field($row['description']) : '',
                'cta'           => isset($row['cta']) ? sanitize_text_field($row['cta']) : __('Learn more →', 'curato'),
                'url'           => isset($row['url']) ? esc_url_raw($row['url']) : '',
                'image'         => isset($row['image']) ? esc_url_raw($row['image']) : '',
                'html'          => isset($row['html']) ? wp_kses_post($row['html']) : '',
                'feed_position' => isset($row['feed_position']) ? max(1, min(20, absint($row['feed_position']))) : 3,
            ];
        }

        return $clean;
    }

    /**
     * Handle Reset Stats button
     */
    public function handle_reset_stats()
    {
        if (empty($_POST['curato_reset_ad_stats']) || !current_user_can('edit_theme_options')) {
            return;
        }

        if (empty($_POST['curato_reset_ad_stats_nonce']) || !wp_verify_nonce(wp_unslash($_POST['curato_reset_ad_stats_nonce']), 'curato_reset_ad_stats')) {
            return;
        }

        delete_option(Ads::OPTION_STATS);
        wp_safe_redirect(admin_url('admin.php?page=curato&tab=monetization&stats_reset=1'));
        exit;
    }

    /**
     * Add Monetization tab to WP Admin -> Curato
     */
    public function add_settings_tab($tabs)
    {
        $tabs[] = [
            'name'    => esc_html__('Monetization', 'curato'),
            'slug'    => 'monetization',
            'content' => $this->render_tab(),
        ];

        return $tabs;
    }

    /**
     * Render Monetization tab HTML
     */
    private function render_tab()
    {
        $claim_enabled = (bool) get_option('curato_enable_claim_listing', true);
        $slots         = Ads::get_slots();
        $definitions   = Ads::get_slot_definitions();
        $stats         = Ads::get_stats();

        ob_start();
        ?>
        <div class="curato__section">
            <?php if (!empty($_GET['stats_reset'])) : ?>
                <div class="notice notice-success inline" style="margin-bottom:16px;">
                    <p><?php esc_html_e('Ad & affiliate stats have been reset.', 'curato'); ?></p>
                </div>
            <?php endif; ?>

            <h2><?php esc_html_e('Claim Listing Workflow', 'curato'); ?></h2>
            <p class="description">
                <?php esc_html_e('Allow founders to claim unclaimed listings on your directory by verifying ownership via Domain Email, HTML Meta Tag, or DNS TXT record. Once verified, they become the verified Maker and can edit their listing.', 'curato'); ?>
            </p>

            <form method="post" action="options.php">
                <?php settings_fields($this->option_group); ?>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php esc_html_e('Enable Claim Listing', 'curato'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="curato_enable_claim_listing" value="1" <?php checked($claim_enabled); ?>>
                                <?php esc_html_e('Show "Claim this listing" button on unclaimed tool pages', 'curato'); ?>
                            </label>
                        </td>
                    </tr>
                </table>

                <hr style="margin: 24px 0;">

                <h2><?php esc_html_e('Ad & Affiliate Slots (With Impression & Click Tracking)', 'curato'); ?></h2>
                <p class="description" style="margin-bottom:16px;">
                    <?php esc_html_e('Configure native sponsor cards or custom ad HTML for each placement. Clicks route through an uncached tracker so CTR is measured accurately (admin views/clicks are excluded).', 'curato'); ?>
                </p>

                <?php foreach ($definitions as $key => $meta) :
                    $cfg  = $slots[$key];
                    $stat = $stats[$key];
                    ?>
                    <div class="curato__card" style="margin-bottom:20px;padding:16px 20px;border:1px solid #dcdcde;border-radius:8px;background:#fff;">
                        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;">
                            <div>
                                <h3 style="margin:0 0 4px;"><?php echo esc_html($meta['label']); ?></h3>
                                <p class="description" style="margin:0;"><?php echo esc_html($meta['description']); ?></p>
                            </div>
                            <div style="display:flex;gap:16px;font-size:13px;background:#f6f7f7;padding:8px 14px;border-radius:6px;">
                                <span><strong><?php echo number_format_i18n($stat['impressions']); ?></strong> <?php esc_html_e('Impressions', 'curato'); ?></span>
                                <span><strong><?php echo number_format_i18n($stat['clicks']); ?></strong> <?php esc_html_e('Clicks', 'curato'); ?></span>
                                <span><strong><?php echo esc_html($stat['ctr']); ?>%</strong> <?php esc_html_e('CTR', 'curato'); ?></span>
                            </div>
                        </div>

                        <table class="form-table" role="presentation" style="margin-top:0;">
                            <tr>
                                <th scope="row"><?php esc_html_e('Enable Slot', 'curato'); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="<?php echo esc_attr(Ads::OPTION_SLOTS . "[$key][enabled]"); ?>" value="1" <?php checked(!empty($cfg['enabled'])); ?>>
                                        <?php esc_html_e('Active', 'curato'); ?>
                                    </label>
                                </td>
                            </tr>
                            <?php if ($key === 'feed') : ?>
                                <tr>
                                    <th scope="row"><label><?php esc_html_e('Insert After Row #', 'curato'); ?></label></th>
                                    <td>
                                        <input type="number" min="1" max="20" class="small-text" name="<?php echo esc_attr(Ads::OPTION_SLOTS . "[$key][feed_position]"); ?>" value="<?php echo (int) $cfg['feed_position']; ?>">
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <tr>
                                <th scope="row"><label><?php esc_html_e('Badge & Title', 'curato'); ?></label></th>
                                <td>
                                    <div style="display:grid;grid-template-columns:140px 1fr;gap:8px;max-width:560px;">
                                        <input type="text" name="<?php echo esc_attr(Ads::OPTION_SLOTS . "[$key][badge]"); ?>" value="<?php echo esc_attr($cfg['badge']); ?>" placeholder="Sponsored">
                                        <input type="text" name="<?php echo esc_attr(Ads::OPTION_SLOTS . "[$key][title]"); ?>" value="<?php echo esc_attr($cfg['title']); ?>" placeholder="<?php esc_attr_e('Sponsor or Affiliate Title', 'curato'); ?>">
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label><?php esc_html_e('Description', 'curato'); ?></label></th>
                                <td>
                                    <input type="text" class="large-text" style="max-width:560px;" name="<?php echo esc_attr(Ads::OPTION_SLOTS . "[$key][description]"); ?>" value="<?php echo esc_attr($cfg['description']); ?>" placeholder="<?php esc_attr_e('Short one-line pitch...', 'curato'); ?>">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label><?php esc_html_e('Destination URL & CTA', 'curato'); ?></label></th>
                                <td>
                                    <div style="display:grid;grid-template-columns:1fr 160px;gap:8px;max-width:560px;">
                                        <input type="url" name="<?php echo esc_attr(Ads::OPTION_SLOTS . "[$key][url]"); ?>" value="<?php echo esc_attr($cfg['url']); ?>" placeholder="https://partner.com/?ref=notabletools">
                                        <input type="text" name="<?php echo esc_attr(Ads::OPTION_SLOTS . "[$key][cta]"); ?>" value="<?php echo esc_attr($cfg['cta']); ?>" placeholder="Learn more →">
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label><?php esc_html_e('Logo / Image URL (Optional)', 'curato'); ?></label></th>
                                <td>
                                    <input type="url" class="regular-text" style="max-width:560px;" name="<?php echo esc_attr(Ads::OPTION_SLOTS . "[$key][image]"); ?>" value="<?php echo esc_attr($cfg['image']); ?>" placeholder="https://...">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label><?php esc_html_e('Custom HTML / Ad Code (Optional)', 'curato'); ?></label></th>
                                <td>
                                    <textarea rows="2" class="large-text code" style="max-width:560px;" name="<?php echo esc_attr(Ads::OPTION_SLOTS . "[$key][html]"); ?>" placeholder="<?php esc_attr_e('Used instead of the native card if filled...', 'curato'); ?>"><?php echo esc_textarea($cfg['html']); ?></textarea>
                                </td>
                            </tr>
                        </table>
                    </div>
                <?php endforeach; ?>

                <?php submit_button(__('Save Monetization Settings', 'curato')); ?>
            </form>

            <form method="post" action="" style="margin-top:12px;">
                <?php wp_nonce_field('curato_reset_ad_stats', 'curato_reset_ad_stats_nonce'); ?>
                <button type="submit" name="curato_reset_ad_stats" value="1" class="button button-secondary" onclick="return confirm('Reset all impression and click counters?');">
                    <?php esc_html_e('Reset Ad & Affiliate Stats', 'curato'); ?>
                </button>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }
}
