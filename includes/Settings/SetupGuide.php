<?php

namespace Curato\Settings;

use Curato\Helpers;
use Curato\Settings;

/**
 * Friendly Quick Setup dashboard with live checklist, 1-click page creation, and shortcode copier
 *
 * @package WordPress
 * @subpackage Curato
 */
class SetupGuide extends Settings
{
    /**
     * Singleton instances
     */
    private static $instances = [];

    /**
     * Tab label
     *
     * @var string
     */
    private $name = 'Quick Setup';

    /**
     * Tab slug
     *
     * @var string
     */
    private $slug = 'setup';

    /**
     * Protected constructor
     */
    protected function __construct()
    {
    }

    /**
     * Initialize hooks
     */
    public function init()
    {
        add_action('admin_init', [$this, 'handle_setup_actions']);
        add_filter('curato_settings_tabs', [$this, 'add_settings_tab'], 5);
    }

    /**
     * Recommended pages that Curato can create in 1 click
     *
     * @return array
     */
    public static function get_recommended_pages()
    {
        return [
            'submit' => [
                'title'       => __('Submit a Tool', 'curato'),
                'slug'        => 'submit',
                'description' => __('Dedicated 2-column product submission page (login-only by default). Automatically linked to all Submit buttons.', 'curato'),
                'content'     => '',
                'template'    => 'page-submit.php',
                'match_text'  => 'curato-submit',
                'match_block' => 'wp:curato/submit',
                'setting_key' => 'submit_page',
            ],
            'leaderboard' => [
                'title'       => __('Top Launches', 'curato'),
                'slug'        => 'top-launches',
                'description' => __('Dedicated Product Hunt-style leaderboard with Today / This Week / This Month / All Time tabs.', 'curato'),
                'content'     => '<!-- wp:curato/leaderboard {"title":"Top Launches","period":"today","limit":10} /-->',
                'match_text'  => 'curato-leaderboard',
                'match_block' => 'wp:curato/leaderboard',
            ],
            'resources' => [
                'title'       => __('Browse All', 'curato'),
                'slug'        => 'browse',
                'description' => __('Full searchable, filterable directory listing page.', 'curato'),
                'content'     => '',
                'template'    => 'page-resources.php',
            ],
            'collections' => [
                'title'       => __('Categories', 'curato'),
                'slug'        => 'categories',
                'description' => __('Overview page showing all directory categories.', 'curato'),
                'content'     => '',
                'template'    => 'page-collections.php',
            ],
            'blog' => [
                'title'       => __('Blog', 'curato'),
                'slug'        => 'blog',
                'description' => __('Blog archive for articles, guides, and comparisons.', 'curato'),
                'content'     => '',
                'template'    => 'page-blog.php',
            ],
        ];
    }

    /**
     * Find an existing page matching a recommended page definition
     *
     * @param array $def
     * @return int Page ID or 0
     */
    private static function find_existing_page($def)
    {
        // 1. Check Customizer option assignment (e.g., submit_page)
        if (!empty($def['setting_key'])) {
            $assigned_id = (int) Helpers::get_theme_option($def['setting_key'], 0);
            if ($assigned_id > 0 && get_post_status($assigned_id) === 'publish') {
                return $assigned_id;
            }
        }

        // 2. Check assigned page template
        if (!empty($def['template'])) {
            $pages = get_pages([
                'meta_key'   => '_wp_page_template',
                'meta_value' => $def['template'],
                'number'     => 1,
            ]);
            if (!empty($pages[0]->ID)) {
                return (int) $pages[0]->ID;
            }
        }

        // 3. Check page content for matching block or shortcode
        if (!empty($def['match_text']) || !empty($def['match_block'])) {
            $all_pages = get_pages(['post_status' => ['publish', 'draft', 'private']]);
            foreach ($all_pages as $p) {
                if (!empty($def['match_block']) && strpos($p->post_content, $def['match_block']) !== false) {
                    return (int) $p->ID;
                }
                if (!empty($def['match_text']) && strpos($p->post_content, $def['match_text']) !== false) {
                    return (int) $p->ID;
                }
            }
        }

        // 4. Check by slug fallback
        $by_slug = get_page_by_path($def['slug']);
        if ($by_slug && $by_slug->post_status !== 'trash') {
            return (int) $by_slug->ID;
        }

        return 0;
    }

    /**
     * Create a recommended page if missing and wire Customizer setting if applicable
     *
     * @param string $key
     * @return int|false Created/existing page ID
     */
    public static function ensure_page($key)
    {
        $defs = self::get_recommended_pages();
        if (!isset($defs[$key])) {
            return false;
        }

        $def = $defs[$key];
        $page_id = self::find_existing_page($def);

        if (!$page_id) {
            $page_id = wp_insert_post([
                'post_type'    => 'page',
                'post_status'  => 'publish',
                'post_title'   => $def['title'],
                'post_name'    => $def['slug'],
                'post_content' => $def['content'],
            ]);

            if (is_wp_error($page_id) || !$page_id) {
                return false;
            }

            if (!empty($def['template'])) {
                update_post_meta($page_id, '_wp_page_template', $def['template']);
            }
        }

        // Assign Customizer option (stored in curato_settings option array)
        if (!empty($def['setting_key'])) {
            $settings = get_option('curato_settings', []);
            if (!is_array($settings)) {
                $settings = [];
            }
            $settings[$def['setting_key']] = (int) $page_id;
            update_option('curato_settings', $settings);
        }

        return (int) $page_id;
    }

    /**
     * Handle 1-click page creation buttons and quick preset switch
     */
    public function handle_setup_actions()
    {
        if (!empty($_POST['curato_quick_action']) && current_user_can('edit_theme_options')) {
            if (!isset($_POST['curato_setup_nonce']) || !wp_verify_nonce(wp_unslash($_POST['curato_setup_nonce']), 'curato_setup_action')) {
                return;
            }

            $action = sanitize_key(wp_unslash($_POST['curato_quick_action']));
            $created = 0;

            if ($action === 'create_all_pages') {
                foreach (array_keys(self::get_recommended_pages()) as $key) {
                    if (self::ensure_page($key)) {
                        $created++;
                    }
                }
            } elseif (strpos($action, 'create_page_') === 0) {
                $key = substr($action, strlen('create_page_'));
                if (self::ensure_page($key)) {
                    $created = 1;
                }
            } elseif ($action === 'enable_launch_layout') {
                $settings = get_option('curato_settings', []);
                if (!is_array($settings)) {
                    $settings = [];
                }
                $settings['display_resource_as'] = 'launch';
                $settings['disable_homepage_leaderboard'] = false;
                update_option('curato_settings', $settings);
                $created = 1;
            } elseif (strpos($action, 'set_homepage_') === 0) {
                $layout_key = substr($action, strlen('set_homepage_'));
                $layouts = Helpers::get_homepage_layouts();
                if (isset($layouts[$layout_key])) {
                    $settings = get_option('curato_settings', []);
                    if (!is_array($settings)) {
                        $settings = [];
                    }
                    $settings['homepage_layout'] = $layout_key;
                    update_option('curato_settings', $settings);
                    $created = 1;
                }
            }

            $redirect = add_query_arg([
                'page'       => THEME_SLUG,
                'tab'        => $this->slug,
                'setup_done' => $created,
            ], admin_url('admin.php'));

            wp_safe_redirect($redirect);
            exit;
        }
    }

    /**
     * Register Quick Setup tab
     */
    public function add_settings_tab($tabs)
    {
        $tabs[] = [
            'name'    => $this->name,
            'slug'    => $this->slug,
            'content' => $this->get_content(),
        ];

        return $tabs;
    }

    /**
     * Render Quick Setup tab markup
     */
    private function get_content()
    {
        $current_cpt = Helpers::get_resource_post_type();
        $current_tax = Helpers::get_collection_taxonomy();
        $external    = !Helpers::should_register_directory_types();
        $detected    = Directory::get_detected_post_types();
        $pages_def   = self::get_recommended_pages();
        $display_as  = Helpers::get_theme_option('display_resource_as', 'card');
        $members_on  = Helpers::is_addon_enabled('members');
        $ratings_on  = Helpers::is_addon_enabled('ratings');

        $missing_count = 0;
        $page_states = [];
        foreach ($pages_def as $key => $def) {
            $id = self::find_existing_page($def);
            $page_states[$key] = $id;
            if (!$id) {
                $missing_count++;
            }
        }

        $shortcodes = [
            [
                'title' => __('Top Launches Leaderboard', 'curato'),
                'desc'  => __('Tabbed Today / This Week / This Month / All Time upvote leaderboard.', 'curato'),
                'code'  => '[curato-leaderboard title="Top Launches" period="today" limit="10"]',
            ],
            [
                'title' => __('Submit Form', 'curato'),
                'desc'  => __('Frontend product submission form (requires login by default).', 'curato'),
                'code'  => '[curato-submit title="Submit a Product"]',
            ],
            [
                'title' => __('Directory Counter', 'curato'),
                'desc'  => __('Shows total number of published items in your directory.', 'curato'),
                'code'  => '[curato-counter]',
            ],
        ];

        ob_start();
?>
        <div class="curato__setup-grid">
            <?php if (isset($_GET['setup_done'])) : ?>
                <div class="notice notice-success inline"><p><?php esc_html_e('Setup updated successfully!', 'curato'); ?></p></div>
            <?php elseif (!empty($_GET['demo_status']) && $_GET['demo_status'] === 'installed') : ?>
                <div class="notice notice-success inline">
                    <p>
                        <?php
                        printf(
                            esc_html__('Demo data ready! Created %1$d new listing(s) and %2$d blog post(s).', 'curato'),
                            isset($_GET['demo_listings']) ? (int) $_GET['demo_listings'] : 0,
                            isset($_GET['demo_posts']) ? (int) $_GET['demo_posts'] : 0
                        );
                        ?>
                        <a href="<?php echo esc_url(home_url('/')); ?>" target="_blank" style="margin-left:8px;"><strong><?php esc_html_e('View Site →', 'curato'); ?></strong></a>
                    </p>
                </div>
            <?php elseif (!empty($_GET['demo_status']) && $_GET['demo_status'] === 'removed') : ?>
                <div class="notice notice-info inline">
                    <p>
                        <?php
                        printf(
                            esc_html__('Removed %d demo item(s). Your real content was untouched.', 'curato'),
                            isset($_GET['demo_removed']) ? (int) $_GET['demo_removed'] : 0
                        );
                        ?>
                    </p>
                </div>
            <?php endif; ?>

            <?php $demo_counts = DemoData::get_installed_counts(); ?>
            <div class="curato__demo-banner">
                <div>
                    <h3><?php esc_html_e('Want to see Curato filled with sample products?', 'curato'); ?></h3>
                    <p>
                        <?php if ($demo_counts['total'] > 0) : ?>
                            <?php
                            printf(
                                esc_html__('%1$d demo listing(s), %2$d categories, and %3$d blog post(s) are currently loaded.', 'curato'),
                                (int) $demo_counts['listings'],
                                (int) $demo_counts['categories'],
                                (int) $demo_counts['posts']
                            );
                            ?>
                        <?php else : ?>
                            <?php esc_html_e('Import 12 sample products, 6 categories, upvotes, comments, ratings, and 3 blog posts in one click — safely removable anytime.', 'curato'); ?>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="curato__demo-actions">
                    <?php if ($demo_counts['total'] === 0) : ?>
                        <form method="post" action="">
                            <?php wp_nonce_field(DemoData::NONCE_ACTION, DemoData::NONCE_NAME); ?>
                            <input type="hidden" name="curato_demo_action" value="install" />
                            <input type="hidden" name="curato_demo_return_tab" value="setup" />
                            <button type="submit" class="button button-primary"><?php esc_html_e('Load Demo Data', 'curato'); ?></button>
                        </form>
                    <?php endif; ?>
                    <a href="?page=<?php echo esc_attr(THEME_SLUG); ?>&tab=demo" class="button">
                        <?php echo $demo_counts['total'] > 0 ? esc_html__('Manage Demo Data', 'curato') : esc_html__('Options', 'curato'); ?>
                    </a>
                </div>
            </div>

            <div class="curato__box curato__box--wide">
                <div class="curato__box-head">
                    <div>
                        <h2><?php esc_html_e('Choose Your Homepage Design', 'curato'); ?></h2>
                        <p class="curato__lead"><?php esc_html_e('Switch between 3 ready-made homepage layouts in one click (or preview live inside Customizer).', 'curato'); ?></p>
                    </div>
                    <a href="<?php echo esc_url(admin_url('customize.php?autofocus[section]=homepage_section')); ?>" class="button">
                        <?php esc_html_e('Live Preview in Customizer', 'curato'); ?>
                    </a>
                </div>

                <?php $active_home = Helpers::get_active_homepage_layout(); ?>
                <?php $home_layouts = Helpers::get_homepage_layouts(); ?>
                <div class="curato__home-picker">
                    <?php foreach ($home_layouts as $layout_slug => $layout_meta) : ?>
                        <?php $is_active_home = ($active_home === $layout_slug); ?>
                        <div class="curato__home-card<?php echo $is_active_home ? ' is-active' : ''; ?>">
                            <div class="curato__home-preview curato__home-preview--<?php echo esc_attr($layout_slug); ?>" aria-hidden="true">
                                <?php if ($layout_slug === 'launch') : ?>
                                    <div class="wf-bar"></div>
                                    <div class="wf-split">
                                        <div class="wf-col"><span></span><span></span><span></span></div>
                                        <div class="wf-side"><span></span><span></span></div>
                                    </div>
                                <?php elseif ($layout_slug === 'directory') : ?>
                                    <div class="wf-search-hero"><span></span><i></i></div>
                                    <div class="wf-grid3"><span></span><span></span><span></span></div>
                                    <div class="wf-grid3 wf-grid3--sm"><span></span><span></span><span></span></div>
                                <?php else : ?>
                                    <div class="wf-spotlight"><div></div><div></div></div>
                                    <div class="wf-list"><span></span><span></span></div>
                                <?php endif; ?>
                            </div>

                            <div class="curato__home-body">
                                <div class="curato__home-title-row">
                                    <strong><?php echo esc_html($layout_meta['title']); ?></strong>
                                    <?php if ($is_active_home) : ?>
                                        <span class="curato__active-pill"><?php esc_html_e('Active', 'curato'); ?></span>
                                    <?php endif; ?>
                                </div>
                                <span class="curato__home-sub"><?php echo esc_html($layout_meta['subtitle']); ?></span>
                                <p><?php echo esc_html($layout_meta['description']); ?></p>
                            </div>

                            <div class="curato__home-actions">
                                <?php if ($is_active_home) : ?>
                                    <a href="<?php echo esc_url(home_url('/')); ?>" class="button" target="_blank"><?php esc_html_e('View Homepage', 'curato'); ?></a>
                                <?php else : ?>
                                    <form method="post" action="">
                                        <?php wp_nonce_field('curato_setup_action', 'curato_setup_nonce'); ?>
                                        <input type="hidden" name="curato_quick_action" value="<?php echo esc_attr('set_homepage_' . $layout_slug); ?>" />
                                        <button type="submit" class="button button-primary"><?php esc_html_e('Use This Layout', 'curato'); ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="curato__box curato__box--wide">
                <h2><?php esc_html_e('1. Directory & Site Status', 'curato'); ?></h2>
                <p class="curato__lead"><?php esc_html_e('Curato works out of the box with zero coding. Use the checklist below to finish setting up your site in minutes.', 'curato'); ?></p>

                <ul class="curato__checklist">
                    <li class="curato__check-item is-done">
                        <span class="curato__check-icon" aria-hidden="true">✓</span>
                        <div class="curato__check-body">
                            <strong><?php esc_html_e('Listings Source', 'curato'); ?></strong>
                            <span>
                                <?php
                                if ($external) {
                                    printf(esc_html__('Connected to existing "%1$s" listings (category: "%2$s").', 'curato'), $current_cpt, $current_tax);
                                } else {
                                    printf(esc_html__('Using built-in "%1$s" listings (category: "%2$s").', 'curato'), $current_cpt, $current_tax);
                                }
                                ?>
                                <?php if (!$external && !empty($detected)) : ?>
                                    <br><em><?php printf(esc_html__('Tip: We detected %d existing plugin post type(s) on your site.', 'curato'), count($detected)); ?></em>
                                <?php endif; ?>
                            </span>
                        </div>
                        <a href="?page=<?php echo esc_attr(THEME_SLUG); ?>&tab=directory" class="button"><?php esc_html_e('Change', 'curato'); ?></a>
                    </li>

                    <li class="curato__check-item <?php echo $display_as === 'launch' ? 'is-done' : ''; ?>">
                        <span class="curato__check-icon" aria-hidden="true"><?php echo $display_as === 'launch' ? '✓' : '2'; ?></span>
                        <div class="curato__check-body">
                            <strong><?php esc_html_e('Product Hunt-style Launch Layout', 'curato'); ?></strong>
                            <span>
                                <?php if ($display_as === 'launch') : ?>
                                    <?php esc_html_e('Enabled! Listings show rank, logo, pricing badge, tagline, comment count, and vertical upvote button.', 'curato'); ?>
                                <?php else : ?>
                                    <?php esc_html_e('Currently using card/grid layout. Switch in one click or customize anytime.', 'curato'); ?>
                                <?php endif; ?>
                            </span>
                        </div>
                        <?php if ($display_as !== 'launch') : ?>
                            <form method="post" action="">
                                <?php wp_nonce_field('curato_setup_action', 'curato_setup_nonce'); ?>
                                <input type="hidden" name="curato_quick_action" value="enable_launch_layout" />
                                <button type="submit" class="button button-primary"><?php esc_html_e('Enable Launch View', 'curato'); ?></button>
                            </form>
                        <?php else : ?>
                            <a href="<?php echo esc_url(admin_url('customize.php?autofocus[section]=resources_section')); ?>" class="button"><?php esc_html_e('Customize', 'curato'); ?></a>
                        <?php endif; ?>
                    </li>

                    <li class="curato__check-item is-done">
                        <span class="curato__check-icon" aria-hidden="true">✓</span>
                        <div class="curato__check-body">
                            <strong><?php esc_html_e('Spam Protection Active', 'curato'); ?></strong>
                            <span><?php esc_html_e('Submissions, upvotes, comments, and bookmarks all require signing in by default.', 'curato'); ?></span>
                        </div>
                        <a href="<?php echo esc_url(admin_url('customize.php?autofocus[section]=submissions_section')); ?>" class="button"><?php esc_html_e('Settings', 'curato'); ?></a>
                    </li>

                    <li class="curato__check-item <?php echo ($members_on && $ratings_on) ? 'is-done' : ''; ?>">
                        <span class="curato__check-icon" aria-hidden="true"><?php echo ($members_on && $ratings_on) ? '✓' : '+'; ?></span>
                        <div class="curato__check-body">
                            <strong><?php esc_html_e('Optional Addons (Members & 5-Star Ratings)', 'curato'); ?></strong>
                            <span>
                                <?php
                                printf(
                                    esc_html__('Members: %1$s · Ratings: %2$s', 'curato'),
                                    $members_on ? __('On', 'curato') : __('Off', 'curato'),
                                    $ratings_on ? __('On', 'curato') : __('Off', 'curato')
                                );
                                ?>
                            </span>
                        </div>
                        <a href="?page=<?php echo esc_attr(THEME_SLUG); ?>&tab=addons" class="button"><?php esc_html_e('Manage Addons', 'curato'); ?></a>
                    </li>
                </ul>
            </div>

            <div class="curato__box curato__box--wide">
                <div class="curato__box-head">
                    <div>
                        <h2><?php esc_html_e('2. Create Essential Pages in One Click', 'curato'); ?></h2>
                        <p class="curato__lead"><?php esc_html_e('Curato creates pages with the right blocks or templates and assigns them automatically — no shortcodes to paste.', 'curato'); ?></p>
                    </div>
                    <?php if ($missing_count > 0) : ?>
                        <form method="post" action="">
                            <?php wp_nonce_field('curato_setup_action', 'curato_setup_nonce'); ?>
                            <input type="hidden" name="curato_quick_action" value="create_all_pages" />
                            <button type="submit" class="button button-primary button-hero">
                                <?php printf(esc_html__('Create %d Missing Page(s)', 'curato'), $missing_count); ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <ul class="curato__checklist">
                    <?php foreach ($pages_def as $key => $def) : ?>
                        <?php $page_id = $page_states[$key]; ?>
                        <li class="curato__check-item <?php echo $page_id ? 'is-done' : ''; ?>">
                            <span class="curato__check-icon" aria-hidden="true"><?php echo $page_id ? '✓' : '○'; ?></span>
                            <div class="curato__check-body">
                                <strong><?php echo esc_html($def['title']); ?></strong>
                                <span><?php echo esc_html($def['description']); ?></span>
                            </div>
                            <div class="curato__check-actions">
                                <?php if ($page_id) : ?>
                                    <a href="<?php echo esc_url(get_permalink($page_id)); ?>" class="button" target="_blank"><?php esc_html_e('View', 'curato'); ?></a>
                                    <a href="<?php echo esc_url(get_edit_post_link($page_id)); ?>" class="button"><?php esc_html_e('Edit', 'curato'); ?></a>
                                <?php else : ?>
                                    <form method="post" action="">
                                        <?php wp_nonce_field('curato_setup_action', 'curato_setup_nonce'); ?>
                                        <input type="hidden" name="curato_quick_action" value="<?php echo esc_attr('create_page_' . $key); ?>" />
                                        <button type="submit" class="button button-primary"><?php esc_html_e('Create Page', 'curato'); ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="curato__box curato__box--wide">
                <h2><?php esc_html_e('3. Add Sections to Any Page (Blocks or Shortcodes)', 'curato'); ?></h2>
                <p class="curato__lead">
                    <?php esc_html_e('In the WordPress Block Editor, click "+" and search for "Curato" to add Leaderboards, Submit Forms, or Counters visually. Using Elementor or Classic Editor? Copy a shortcode below:', 'curato'); ?>
                </p>

                <div class="curato__shortcode-list">
                    <?php foreach ($shortcodes as $sc) : ?>
                        <div class="curato__shortcode-card">
                            <strong><?php echo esc_html($sc['title']); ?></strong>
                            <p><?php echo esc_html($sc['desc']); ?></p>
                            <div class="curato__copy-row">
                                <code><?php echo esc_html($sc['code']); ?></code>
                                <button type="button" class="button" data-curato-copy="<?php echo esc_attr($sc['code']); ?>">
                                    <?php esc_html_e('Copy', 'curato'); ?>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <script>
            (function() {
                document.querySelectorAll('[data-curato-copy]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const text = btn.dataset.curatoCopy;
                        const orig = btn.textContent;
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(text).then(() => {
                                btn.textContent = 'Copied!';
                                setTimeout(() => { btn.textContent = orig; }, 1600);
                            });
                        } else {
                            const input = document.createElement('input');
                            input.value = text;
                            document.body.appendChild(input);
                            input.select();
                            document.execCommand('copy');
                            document.body.removeChild(input);
                            btn.textContent = 'Copied!';
                            setTimeout(() => { btn.textContent = orig; }, 1600);
                        }
                    });
                });
            })();
        </script>
<?php
        return ob_get_clean();
    }

    /**
     * Get singleton instance
     */
    public static function get_instance(): SetupGuide
    {
        $cls = static::class;

        if (!isset(self::$instances[$cls])) {
            self::$instances[$cls] = new static();
        }

        return self::$instances[$cls];
    }
}
