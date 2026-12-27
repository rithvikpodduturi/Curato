<?php

namespace Curato\Settings;

use Curato\Addons\Ratings\Ratings;
use Curato\Extensions\Launches;
use Curato\Extensions\Upvotes;
use Curato\Helpers;
use Curato\Settings;

/**
 * One-click Demo Data importer & cleaner so users can preview every Curato layout instantly
 *
 * @package WordPress
 * @subpackage Curato
 */
class DemoData extends Settings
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
    private $name = 'Demo Data';

    /**
     * Tab slug
     *
     * @var string
     */
    private $slug = 'demo';

    /**
     * Meta keys marking every demo record for safe, clean removal
     */
    const META_FLAG = '_curato_is_demo_data';
    const META_SLUG = '_curato_demo_slug';

    /**
     * Nonce action/field names
     */
    const NONCE_ACTION = 'curato_demo_data_action';
    const NONCE_NAME   = 'curato_demo_nonce';

    /**
     * Protected constructor
     */
    protected function __construct()
    {
    }

    /**
     * Register hooks
     */
    public function init()
    {
        add_action('admin_init', [$this, 'handle_actions']);
        add_filter('curato_settings_tabs', [$this, 'add_settings_tab'], 8);
    }

    /**
     * Demo categories (collection taxonomy)
     *
     * @return array
     */
    public static function get_demo_categories()
    {
        return [
            'ai-automation' => [
                'name'        => 'AI & Automation',
                'description' => 'Smart assistants, copilots, and workflow automation tools for modern teams.',
            ],
            'developer-tools' => [
                'name'        => 'Developer Tools',
                'description' => 'APIs, CLIs, observability, and shipping infrastructure built for engineers.',
            ],
            'design-creative' => [
                'name'        => 'Design & Creative',
                'description' => 'UI kits, vector editors, motion systems, and visual brand workflows.',
            ],
            'productivity' => [
                'name'        => 'Productivity',
                'description' => 'Fast notes, task runners, calendars, and calm focus companions.',
            ],
            'analytics' => [
                'name'        => 'Analytics',
                'description' => 'Privacy-friendly metrics, session replay, and actionable product insights.',
            ],
            'marketing-growth' => [
                'name'        => 'Marketing & Growth',
                'description' => 'Email campaigns, SEO research, and product launch toolkits.',
            ],
        ];
    }

    /**
     * Demo tags (tag taxonomy)
     *
     * @return array
     */
    public static function get_demo_tags()
    {
        return [
            'saas'        => 'SaaS',
            'open-source' => 'Open Source',
            'no-code'     => 'No-Code',
            'web-app'     => 'Web App',
            'cli'         => 'CLI',
            'mac'         => 'Mac',
        ];
    }

    /**
     * Demo product listings staggered across Today, This Week, This Month, and All Time
     * so every leaderboard window and homepage layout looks richly populated immediately.
     *
     * @return array
     */
    public static function get_demo_listings()
    {
        return [
            // --- TODAY (launched within last 24 hours) ---
            [
                'slug'          => 'pulseboard',
                'title'         => 'Pulseboard',
                'tagline'       => 'Real-time product feedback boards with automatic roadmap clustering',
                'excerpt'       => 'Collect customer ideas, group duplicate requests with smart tagging, and publish a clean public roadmap your users can upvote.',
                'content'       => '<p><strong>Pulseboard</strong> turns scattered Slack threads, support tickets, and emails into a prioritized product roadmap your entire team can rally behind.</p><h2>Why teams love it</h2><ul><li>Automatic duplicate detection groups similar feature requests instantly.</li><li>Embeddable changelog widget notifies voters the moment a feature ships.</li><li>Two-way sync with Linear, Jira, and GitHub Issues.</li></ul><p>Start free with unlimited feedback submissions and upgrade only when your team needs custom domains and SSO.</p>',
                'pricing'       => 'freemium',
                'website'       => 'https://example.com/pulseboard',
                'categories'    => ['productivity', 'analytics'],
                'tags'          => ['saas', 'web-app'],
                'hours_ago'     => 3,
                'upvotes'       => 184,
                'views'         => 2410,
                'featured'      => true,
                'maker_name'    => 'Maya Lin',
                'maker_url'     => 'https://example.com/makers/maya',
                'verified'      => true,
                'link_current'  => true,
                'total_users'   => '14,200+',
                'launched_year' => '2026',
                'plan'          => 'premium',
                'ratings'       => [5, 5, 5, 4, 5],
                'comments'      => [
                    [
                        'author'  => 'Daniel Ortiz',
                        'email'   => 'daniel@example.com',
                        'content' => 'The duplicate clustering saved our PM team hours every single week. Clean UI and super fast setup.',
                        'is_maker'=> false,
                    ],
                    [
                        'author'  => 'Maya Lin',
                        'email'   => 'maya@example.com',
                        'content' => 'Thanks Daniel! We just shipped weekly digest summaries too — let us know what you think once you turn them on.',
                        'is_maker'=> true,
                    ],
                ],
            ],
            [
                'slug'          => 'draftflow',
                'title'         => 'Draftflow',
                'tagline'       => 'Collaborative AI writing canvas built for technical docs and specs',
                'excerpt'       => 'Draft PRDs, release notes, and API guides together with inline suggestions that match your team tone and style guide.',
                'content'       => '<p><strong>Draftflow</strong> brings distraction-free editing together with context-aware writing assistance tailored for product and engineering teams.</p><ul><li>Import existing Markdown docs and pull terminology automatically.</li><li>Comment threads with one-click accept/reject edits.</li><li>Publish directly to static sites or export clean HTML/Markdown.</li></ul>',
                'pricing'       => 'freemium',
                'website'       => 'https://example.com/draftflow',
                'categories'    => ['ai-automation', 'productivity'],
                'tags'          => ['saas', 'web-app'],
                'hours_ago'     => 6,
                'upvotes'       => 142,
                'views'         => 1890,
                'featured'      => true,
                'maker_name'    => 'Arjun Mehta',
                'maker_url'     => 'https://example.com/makers/arjun',
                'verified'      => true,
                'link_current'  => true,
                'total_users'   => '8,900+',
                'launched_year' => '2026',
                'plan'          => 'free',
                'ratings'       => [5, 4, 5, 5, 4],
                'comments'      => [
                    [
                        'author'  => 'Priya Nair',
                        'email'   => 'priya@example.com',
                        'content' => 'Finally a writing assistant that respects Markdown headings and code blocks without breaking formatting.',
                        'is_maker'=> false,
                    ],
                    [
                        'author'  => 'Arjun Mehta',
                        'email'   => 'arjun@example.com',
                        'content' => 'Appreciate the shoutout, Priya! Preserving clean Markdown diffs was our #1 priority from day one.',
                        'is_maker'=> true,
                    ],
                ],
            ],
            [
                'slug'          => 'tracekit',
                'title'         => 'Tracekit',
                'tagline'       => 'Lightweight session replay and error timelines for web apps',
                'excerpt'       => 'Inspect console logs, network waterfalls, and DOM snapshots side by side so bugs get fixed in minutes instead of days.',
                'content'       => '<p><strong>Tracekit</strong> gives developers instant clarity into production issues with an ultra-light 12 KB script and zero sampling guesswork.</p><ul><li>Privacy masking enabled by default for inputs and sensitive fields.</li><li>Instant jump from stack trace to the exact user click.</li><li>Self-hostable open-source core under MIT license.</li></ul>',
                'pricing'       => 'open-source',
                'website'       => 'https://example.com/tracekit',
                'categories'    => ['developer-tools', 'analytics'],
                'tags'          => ['open-source', 'web-app'],
                'hours_ago'     => 10,
                'upvotes'       => 119,
                'views'         => 1640,
                'featured'      => false,
                'maker_name'    => 'Lucas Meyer',
                'maker_url'     => 'https://example.com/makers/lucas',
                'verified'      => true,
                'link_current'  => false,
                'total_users'   => '6,400+',
                'launched_year' => '2026',
                'plan'          => 'free',
                'ratings'       => [5, 5, 4, 4, 5],
                'comments'      => [
                    [
                        'author'  => 'Samira Khan',
                        'email'   => 'samira@example.com',
                        'content' => 'Love how tiny the bundle is. Dropped it into our staging app in under five minutes.',
                        'is_maker'=> false,
                    ],
                ],
            ],
            [
                'slug'          => 'metricfox',
                'title'         => 'Metricfox',
                'tagline'       => 'Cookie-free web analytics with clean funnel and revenue views',
                'excerpt'       => 'Replace bloated dashboards with one crisp screen showing traffic sources, conversions, and campaign ROI without cookie banners.',
                'content'       => '<p><strong>Metricfox</strong> makes understanding your audience effortless. Get live visitor counts, goal conversions, and UTM breakdowns without tracking personal data.</p><ul><li>Sub-1 KB script that never slows down Core Web Vitals.</li><li>Automated weekly email snapshots for founders and clients.</li><li>Public share links for transparent launch metrics.</li></ul>',
                'pricing'       => 'paid',
                'website'       => 'https://example.com/metricfox',
                'categories'    => ['analytics', 'marketing-growth'],
                'tags'          => ['saas', 'web-app'],
                'hours_ago'     => 15,
                'upvotes'       => 87,
                'views'         => 1120,
                'featured'      => false,
                'maker_name'    => 'Elena Brooks',
                'maker_url'     => 'https://example.com/makers/elena',
                'verified'      => false,
                'link_current'  => false,
                'total_users'   => '4,100+',
                'launched_year' => '2025',
                'plan'          => 'free',
                'ratings'       => [4, 5, 4, 5, 4],
                'comments'      => [],
            ],

            // --- THIS WEEK (2–6 days ago) ---
            [
                'slug'          => 'gridnote',
                'title'         => 'Gridnote',
                'tagline'       => 'Local-first markdown notes combined with visual kanban boards',
                'excerpt'       => 'Organize docs, tasks, and daily journals in plain files that sync privately across Mac, web, and mobile.',
                'content'       => '<p><strong>Gridnote</strong> blends the speed of a local note app with lightweight databases and boards you can rearrange in seconds.</p><ul><li>100% offline-capable with instant fuzzy search.</li><li>Switch any folder between list, table, and board views.</li><li>Open Markdown storage — never get locked in.</li></ul>',
                'pricing'       => 'one-time',
                'website'       => 'https://example.com/gridnote',
                'categories'    => ['productivity'],
                'tags'          => ['mac', 'web-app'],
                'days_ago'      => 2,
                'upvotes'       => 268,
                'views'         => 3290,
                'featured'      => true,
                'maker_name'    => 'Kenji Sato',
                'maker_url'     => 'https://example.com/makers/kenji',
                'verified'      => true,
                'link_current'  => true,
                'total_users'   => '21,500+',
                'launched_year' => '2025',
                'plan'          => 'premium',
                'ratings'       => [5, 5, 5, 5, 4],
                'comments'      => [
                    [
                        'author'  => 'Hannah Wu',
                        'email'   => 'hannah@example.com',
                        'content' => 'Switching from Notion to plain files without losing boards is a dream come true.',
                        'is_maker'=> false,
                    ],
                    [
                        'author'  => 'Kenji Sato',
                        'email'   => 'kenji@example.com',
                        'content' => 'Thank you Hannah! Keyboard shortcuts for moving cards across columns are landing next week.',
                        'is_maker'=> true,
                    ],
                ],
            ],
            [
                'slug'          => 'shipmail',
                'title'         => 'Shipmail',
                'tagline'       => 'Transactional and launch emails designed visually in minutes',
                'excerpt'       => 'Build dark-mode-ready onboarding emails, release announcements, and newsletters with reliable SMTP delivery.',
                'content'       => '<p><strong>Shipmail</strong> helps product teams send emails that actually look great across Gmail, Apple Mail, and Outlook without wrestling with nested tables.</p><ul><li>Reusable component blocks synced with your brand palette.</li><li>Instant preview across desktop, mobile, and dark mode.</li><li>Simple REST API and webhook event streams.</li></ul>',
                'pricing'       => 'freemium',
                'website'       => 'https://example.com/shipmail',
                'categories'    => ['marketing-growth', 'developer-tools'],
                'tags'          => ['saas', 'no-code'],
                'days_ago'      => 4,
                'upvotes'       => 203,
                'views'         => 2580,
                'featured'      => true,
                'maker_name'    => 'Sofia Alvarez',
                'maker_url'     => 'https://example.com/makers/sofia',
                'verified'      => true,
                'link_current'  => false,
                'total_users'   => '11,000+',
                'launched_year' => '2025',
                'plan'          => 'free',
                'ratings'       => [5, 4, 5, 4, 5],
                'comments'      => [],
            ],
            [
                'slug'          => 'querylens',
                'title'         => 'Querylens',
                'tagline'       => 'Visual SQL explorer and slow-query profiler for Postgres & MySQL',
                'excerpt'       => 'Spot missing indexes, compare execution plans, and share safe read-only query snapshots with your engineering team.',
                'content'       => '<p><strong>Querylens</strong> removes the guesswork from database performance tuning with clear visual flame charts and plain-English recommendations.</p><ul><li>One-click EXPLAIN ANALYZE comparisons before and after indexing.</li><li>No credentials stored on third-party servers.</li><li>CLI mode for CI performance checks.</li></ul>',
                'pricing'       => 'free',
                'website'       => 'https://example.com/querylens',
                'categories'    => ['developer-tools'],
                'tags'          => ['cli', 'open-source'],
                'days_ago'      => 5,
                'upvotes'       => 165,
                'views'         => 2040,
                'featured'      => false,
                'maker_name'    => 'Noah Patel',
                'maker_url'     => 'https://example.com/makers/noah',
                'verified'      => false,
                'link_current'  => false,
                'total_users'   => '9,300+',
                'launched_year' => '2025',
                'plan'          => 'free',
                'ratings'       => [4, 5, 5, 4, 4],
                'comments'      => [],
            ],

            // --- THIS MONTH (10–22 days ago) ---
            [
                'slug'          => 'pixelcraft',
                'title'         => 'Pixelcraft',
                'tagline'       => 'Design token studio that exports straight to CSS, Tailwind, and iOS',
                'excerpt'       => 'Keep color scales, spacing, and typography perfectly synced between design files and production repositories.',
                'content'       => '<p><strong>Pixelcraft</strong> eliminates manual copy-pasting between designers and engineers with versioned token palettes and automated pull requests.</p><ul><li>Built-in WCAG contrast verification for every foreground/background pair.</li><li>Automatic light and dark mode variable generation.</li><li>Zero-config GitHub integration.</li></ul>',
                'pricing'       => 'freemium',
                'website'       => 'https://example.com/pixelcraft',
                'categories'    => ['design-creative', 'developer-tools'],
                'tags'          => ['saas', 'web-app'],
                'days_ago'      => 12,
                'upvotes'       => 312,
                'views'         => 4120,
                'featured'      => true,
                'maker_name'    => 'Clara Chen',
                'maker_url'     => 'https://example.com/makers/clara',
                'verified'      => true,
                'link_current'  => false,
                'total_users'   => '18,700+',
                'launched_year' => '2024',
                'plan'          => 'premium',
                'ratings'       => [5, 5, 5, 4, 5],
                'comments'      => [],
            ],
            [
                'slug'          => 'cronpilot',
                'title'         => 'Cronpilot',
                'tagline'       => 'Zero-ops scheduled jobs with instant retry alerts and logs',
                'excerpt'       => 'Schedule HTTP webhooks, backups, and billing scripts reliably without maintaining brittle server crontabs.',
                'content'       => '<p><strong>Cronpilot</strong> wraps every background task in smart retries, duration tracking, and instant Slack or email alerts when something drifts.</p><ul><li>Visual cron builder with timezone-aware previews.</li><li>Automatic dead-man switch monitoring for external scripts.</li><li>Audit-ready execution logs retained for 90 days.</li></ul>',
                'pricing'       => 'paid',
                'website'       => 'https://example.com/cronpilot',
                'categories'    => ['developer-tools', 'ai-automation'],
                'tags'          => ['saas', 'cli'],
                'days_ago'      => 16,
                'upvotes'       => 229,
                'views'         => 2950,
                'featured'      => false,
                'maker_name'    => 'Omar Hassan',
                'maker_url'     => 'https://example.com/makers/omar',
                'verified'      => false,
                'link_current'  => false,
                'total_users'   => '7,800+',
                'launched_year' => '2024',
                'plan'          => 'free',
                'ratings'       => [5, 4, 4, 5, 4],
                'comments'      => [],
            ],
            [
                'slug'          => 'voiceclip',
                'title'         => 'Voiceclip',
                'tagline'       => 'Turn quick voice memos into clean summaries and action items',
                'excerpt'       => 'Record meetings or ideas on the go and receive crisp transcripts with tagged follow-ups in seconds.',
                'content'       => '<p><strong>Voiceclip</strong> helps busy founders and creators capture ideas hands-free and turn raw audio into structured notes ready to share.</p><ul><li>Multi-language transcription with speaker labels.</li><li>One-tap templates for standups, interviews, and blog drafts.</li><li>Direct export to email, Slack, and Markdown.</li></ul>',
                'pricing'       => 'freemium',
                'website'       => 'https://example.com/voiceclip',
                'categories'    => ['ai-automation', 'productivity'],
                'tags'          => ['mac', 'saas'],
                'days_ago'      => 21,
                'upvotes'       => 191,
                'views'         => 2330,
                'featured'      => false,
                'maker_name'    => 'Grace Park',
                'maker_url'     => 'https://example.com/makers/grace',
                'verified'      => true,
                'link_current'  => false,
                'total_users'   => '12,400+',
                'launched_year' => '2025',
                'plan'          => 'free',
                'ratings'       => [4, 5, 5, 5, 4],
                'comments'      => [],
            ],

            // --- ALL TIME (45–60 days ago, high lifetime upvotes) ---
            [
                'slug'          => 'snapschema',
                'title'         => 'Snapschema',
                'tagline'       => 'No-code JSON-LD schema builder for richer search results',
                'excerpt'       => 'Generate validated Product, Review, FAQ, and Article markup visually and paste it into any CMS or static site.',
                'content'       => '<p><strong>Snapschema</strong> helps marketers and site owners ship accurate structured data without debugging nested JSON brackets.</p><ul><li>Built-in validator catches missing required fields before publishing.</li><li>Pre-built templates for directories, SaaS products, and guides.</li><li>Instant copy or direct webhook sync.</li></ul>',
                'pricing'       => 'free',
                'website'       => 'https://example.com/snapschema',
                'categories'    => ['marketing-growth'],
                'tags'          => ['no-code', 'web-app'],
                'days_ago'      => 44,
                'upvotes'       => 418,
                'views'         => 5640,
                'featured'      => false,
                'maker_name'    => 'Ravi Rao',
                'maker_url'     => 'https://example.com/makers/ravi',
                'verified'      => true,
                'link_current'  => false,
                'total_users'   => '34,000+',
                'launched_year' => '2024',
                'plan'          => 'free',
                'ratings'       => [5, 5, 5, 4, 5],
                'comments'      => [],
            ],
            [
                'slug'          => 'launchdeck',
                'title'         => 'Launchdeck',
                'tagline'       => 'Minimal landing page & changelog kit for indie product launches',
                'excerpt'       => 'Ship a fast, high-converting launch page, waitlist form, and release timeline in a single afternoon.',
                'content'       => '<p><strong>Launchdeck</strong> pairs opinionated typography with crisp release templates so makers spend time building instead of tweaking margins.</p><ul><li>18 modular sections designed for software and tool launches.</li><li>Built-in Open Graph preview generator.</li><li>Fast static output scoring 100 on Lighthouse.</li></ul>',
                'pricing'       => 'one-time',
                'website'       => 'https://example.com/launchdeck',
                'categories'    => ['design-creative', 'marketing-growth'],
                'tags'          => ['no-code', 'saas'],
                'days_ago'      => 58,
                'upvotes'       => 386,
                'views'         => 4980,
                'featured'      => false,
                'maker_name'    => 'Liam Carter',
                'maker_url'     => 'https://example.com/makers/liam',
                'verified'      => true,
                'link_current'  => false,
                'total_users'   => '26,100+',
                'launched_year' => '2023',
                'plan'          => 'premium',
                'ratings'       => [5, 5, 4, 5, 5],
                'comments'      => [],
            ],
        ];
    }

    /**
     * Demo blog posts so every homepage blog section and /blog/ looks complete
     *
     * @return array
     */
    public static function get_demo_posts()
    {
        return [
            [
                'slug'     => 'blog-launch',
                'title'    => 'How to Prepare a High-Impact Product Launch Week',
                'excerpt'  => 'A practical checklist covering positioning, visual previews, maker comments, and first-day momentum for new software launches.',
                'content'  => '<p>Great launches rarely happen by accident. Teams that stand out spend time crafting a crisp one-line tagline, showing the product clearly in screenshots, and replying thoughtfully to every early comment.</p><h2>1. Lead with a concrete promise</h2><p>Skip vague buzzwords and explain who your tool is for and what outcome it unlocks in under 12 words.</p><h2>2. Engage as the maker</h2><p>Share the backstory behind what you built and respond quickly to feedback — early adopters love seeing the people behind the product.</p><h2>3. Turn launch day into long-term discovery</h2><p>Keep your listing updated with new milestones, pricing clarity, and customer ratings so visitors keep finding it weeks after launch.</p>',
                'category' => 'Guides',
                'days_ago' => 2,
                'views'    => 940,
            ],
            [
                'slug'     => 'blog-metrics',
                'title'    => '7 Metrics That Actually Matter for Curated Directories',
                'excerpt'  => 'Beyond raw pageviews: learn how outbound click-throughs, upvote velocity, and repeat visits reveal real audience trust.',
                'content'  => '<p>Traffic spikes feel great, yet healthy directories grow on repeat usefulness. Track outbound click quality, bookmark rates, and category-level search intent to decide which listings deserve spotlight placement.</p><ul><li><strong>Outbound click rate:</strong> Shows whether listing copy accurately sets expectations.</li><li><strong>Save-to-view ratio:</strong> Strong signal of high-intent tools users want to revisit.</li><li><strong>Maker reply rate:</strong> Active discussions keep single listing pages alive in search.</li></ul>',
                'category' => 'Insights',
                'days_ago' => 8,
                'views'    => 710,
            ],
            [
                'slug'     => 'blog-directory',
                'title'    => 'Designing a Fast, Clutter-Free Discovery Experience',
                'excerpt'  => 'Why clear typography, crisp pricing badges, and focused category filters help visitors find the right tool twice as fast.',
                'content'  => '<p>Users browsing a directory are usually trying to solve one specific problem. Giving every row a predictable structure — icon, name, pricing badge, tagline, and upvote count — lets readers scan dozens of tools in seconds without visual fatigue.</p><p>Pair structured cards with a clean, spam-protected submission workflow so quality stays high as your catalog scales from twenty tools to thousands.</p>',
                'category' => 'Design',
                'days_ago' => 17,
                'views'    => 625,
            ],
        ];
    }

    /**
     * Count currently installed demo items
     *
     * @return array
     */
    public static function get_installed_counts()
    {
        $resource_cpt   = Helpers::get_resource_post_type();
        $collection_tax = Helpers::get_collection_taxonomy();
        $tag_tax        = Helpers::get_tag_taxonomy();

        $listings = get_posts([
            'post_type'      => $resource_cpt,
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_key'       => self::META_FLAG,
            'meta_value'     => '1',
        ]);

        $blog_posts = get_posts([
            'post_type'      => 'post',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_key'       => self::META_FLAG,
            'meta_value'     => '1',
        ]);

        $categories = get_terms([
            'taxonomy'   => $collection_tax,
            'hide_empty' => false,
            'fields'     => 'ids',
            'meta_key'   => self::META_FLAG,
            'meta_value' => '1',
        ]);

        $tags = get_terms([
            'taxonomy'   => $tag_tax,
            'hide_empty' => false,
            'fields'     => 'ids',
            'meta_key'   => self::META_FLAG,
            'meta_value' => '1',
        ]);

        $attachments = get_posts([
            'post_type'      => 'attachment',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_key'       => self::META_FLAG,
            'meta_value'     => '1',
        ]);

        $counts = [
            'listings'    => is_array($listings) ? count($listings) : 0,
            'posts'       => is_array($blog_posts) ? count($blog_posts) : 0,
            'categories'  => is_array($categories) && !is_wp_error($categories) ? count($categories) : 0,
            'tags'        => is_array($tags) && !is_wp_error($tags) ? count($tags) : 0,
            'attachments' => is_array($attachments) ? count($attachments) : 0,
        ];

        $counts['total'] = array_sum($counts);

        return $counts;
    }

    /**
     * Find an existing demo post by demo slug
     *
     * @param string $slug
     * @param string $post_type
     * @return int
     */
    private static function find_demo_post($slug, $post_type)
    {
        $found = get_posts([
            'post_type'      => $post_type,
            'post_status'    => 'any',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => [
                [
                    'key'   => self::META_SLUG,
                    'value' => $slug,
                ],
            ],
        ]);

        return !empty($found[0]) ? (int) $found[0] : 0;
    }

    /**
     * Locate a bundled demo cover image path on disk
     *
     * @param string $slug
     * @return string
     */
    private static function get_demo_image_path($slug)
    {
        $candidates = [
            THEME_TEMPLATE_DIR . '/static/dist/assets/images/demo/' . $slug . '.jpg',
            THEME_TEMPLATE_DIR . '/static/src/assets/images/demo/' . $slug . '.jpg',
        ];

        foreach ($candidates as $path) {
            if (file_exists($path) && is_readable($path)) {
                return $path;
            }
        }

        return '';
    }

    /**
     * Sideload a bundled local demo cover image into the WordPress Media Library (no external requests)
     *
     * @param string $slug
     * @param int    $post_id
     * @param string $title
     * @return int Attachment ID or 0
     */
    private static function attach_demo_image($slug, $post_id, $title)
    {
        $existing = self::find_demo_post('img-' . $slug, 'attachment');
        if ($existing) {
            set_post_thumbnail($post_id, $existing);
            return $existing;
        }

        $src = self::get_demo_image_path($slug);
        if ($src === '') {
            return 0;
        }

        $contents = file_get_contents($src);
        if ($contents === false) {
            return 0;
        }

        $filename = 'curato-demo-' . sanitize_file_name($slug) . '.jpg';
        $upload   = wp_upload_bits($filename, null, $contents);

        if (!empty($upload['error']) || empty($upload['file'])) {
            return 0;
        }

        $attachment_id = wp_insert_attachment([
            'post_mime_type' => 'image/jpeg',
            'post_title'     => sanitize_text_field($title),
            'post_content'   => '',
            'post_status'    => 'inherit',
        ], $upload['file'], $post_id);

        if (is_wp_error($attachment_id) || !$attachment_id) {
            return 0;
        }

        require_once ABSPATH . 'wp-admin/includes/image.php';
        $meta = wp_generate_attachment_metadata($attachment_id, $upload['file']);
        if (!empty($meta) && !is_wp_error($meta)) {
            wp_update_attachment_metadata($attachment_id, $meta);
        }

        update_post_meta($attachment_id, self::META_FLAG, '1');
        update_post_meta($attachment_id, self::META_SLUG, 'img-' . $slug);
        set_post_thumbnail($post_id, $attachment_id);

        return (int) $attachment_id;
    }

    /**
     * Import all demo data cleanly and idempotently
     *
     * @param array $options
     * @return array Summary counts of created items
     */
    public static function install_demo_data($options = [])
    {
        $opts = wp_parse_args($options, [
            'include_posts'    => true,
            'include_comments' => true,
            'create_pages'     => true,
        ]);

        $resource_cpt   = Helpers::get_resource_post_type();
        $collection_tax = Helpers::get_collection_taxonomy();
        $tag_tax        = Helpers::get_tag_taxonomy();
        $author_id      = get_current_user_id() ?: 1;
        $now            = current_time('timestamp');
        $summary        = [
            'categories' => 0,
            'tags'       => 0,
            'listings'   => 0,
            'posts'      => 0,
            'comments'   => 0,
            'pages'      => 0,
        ];

        // 1. Seed categories
        $cat_ids = [];
        if (taxonomy_exists($collection_tax)) {
            foreach (self::get_demo_categories() as $slug => $data) {
                $existing = get_term_by('slug', $slug, $collection_tax);
                if ($existing && !is_wp_error($existing)) {
                    $cat_ids[$slug] = (int) $existing->term_id;
                } else {
                    $inserted = wp_insert_term($data['name'], $collection_tax, [
                        'slug'        => $slug,
                        'description' => $data['description'],
                    ]);
                    if (!is_wp_error($inserted) && !empty($inserted['term_id'])) {
                        $cat_ids[$slug] = (int) $inserted['term_id'];
                        update_term_meta($cat_ids[$slug], self::META_FLAG, '1');
                        update_term_meta($cat_ids[$slug], self::META_SLUG, $slug);
                        $summary['categories']++;
                    }
                }
            }
        }

        // 2. Seed tags
        $tag_ids = [];
        if (taxonomy_exists($tag_tax)) {
            foreach (self::get_demo_tags() as $slug => $name) {
                $existing = get_term_by('slug', $slug, $tag_tax);
                if ($existing && !is_wp_error($existing)) {
                    $tag_ids[$slug] = (int) $existing->term_id;
                } else {
                    $inserted = wp_insert_term($name, $tag_tax, ['slug' => $slug]);
                    if (!is_wp_error($inserted) && !empty($inserted['term_id'])) {
                        $tag_ids[$slug] = (int) $inserted['term_id'];
                        update_term_meta($tag_ids[$slug], self::META_FLAG, '1');
                        update_term_meta($tag_ids[$slug], self::META_SLUG, $slug);
                        $summary['tags']++;
                    }
                }
            }
        }

        // 3. Seed directory listings
        if (post_type_exists($resource_cpt)) {
            foreach (self::get_demo_listings() as $item) {
                if (self::find_demo_post($item['slug'], $resource_cpt)) {
                    continue;
                }

                $offset = !empty($item['hours_ago'])
                    ? ((int) $item['hours_ago'] * HOUR_IN_SECONDS)
                    : ((int) ($item['days_ago'] ?? 1) * DAY_IN_SECONDS);
                $post_ts  = $now - $offset;
                $post_gmt = gmdate('Y-m-d H:i:s', time() - $offset);

                $post_id = wp_insert_post([
                    'post_type'     => $resource_cpt,
                    'post_status'   => 'publish',
                    'post_title'    => $item['title'],
                    'post_name'     => $item['slug'],
                    'post_excerpt'  => $item['excerpt'],
                    'post_content'  => $item['content'],
                    'post_author'   => $author_id,
                    'post_date'     => date('Y-m-d H:i:s', $post_ts),
                    'post_date_gmt' => $post_gmt,
                    'comment_status'=> 'open',
                ]);

                if (is_wp_error($post_id) || !$post_id) {
                    continue;
                }

                update_post_meta($post_id, self::META_FLAG, '1');
                update_post_meta($post_id, self::META_SLUG, $item['slug']);

                // Native Launch Details meta (works with or without ACF)
                update_post_meta($post_id, Launches::META_TAGLINE, $item['tagline']);
                update_post_meta($post_id, Launches::META_PRICING, $item['pricing']);
                update_post_meta($post_id, Launches::META_WEBSITE, $item['website']);
                update_post_meta($post_id, Launches::META_MAKER_NAME, $item['maker_name']);
                update_post_meta($post_id, Launches::META_MAKER_URL, $item['maker_url']);
                update_post_meta($post_id, Launches::META_MAKER_VERIFIED, !empty($item['verified']) ? '1' : '');
                update_post_meta($post_id, Launches::META_MAKER_USER_ID, !empty($item['link_current']) ? $author_id : 0);
                update_post_meta($post_id, Launches::META_TOTAL_USERS, $item['total_users']);
                update_post_meta($post_id, Launches::META_LAUNCHED_YEAR, $item['launched_year']);
                update_post_meta($post_id, Launches::META_SUBMISSION_PLAN, $item['plan']);

                // Featured flag (used by Directory Hub "Featured" tab & Editorial Spotlight)
                update_post_meta($post_id, '_' . THEME_SLUG . '_resource_is_featured', !empty($item['featured']) ? '1' : '0');

                // View & upvote counters + timestamped vote log
                update_post_meta($post_id, '_' . THEME_SLUG . '_post_view_count', (int) $item['views']);
                update_post_meta($post_id, Upvotes::$db_key_count, (int) $item['upvotes']);

                $log = [];
                $log_entries = min(25, (int) $item['upvotes']);
                $post_utc = time() - $offset;
                for ($i = 1; $i <= $log_entries; $i++) {
                    $log['demo_v' . $i] = $post_utc + ($i * 60);
                }
                update_post_meta($post_id, Upvotes::$db_key_log, $log);

                // Seed ratings meta compatible with Ratings addon
                if (!empty($item['ratings']) && is_array($item['ratings'])) {
                    $r_sum = array_sum($item['ratings']);
                    $r_cnt = count($item['ratings']);
                    $r_avg = round($r_sum / $r_cnt, 1);
                    foreach ($item['ratings'] as $idx => $score) {
                        add_post_meta($post_id, Ratings::$db_key, [
                            'rating'  => (int) $score,
                            'user_id' => 'demo_r_' . $item['slug'] . '_' . $idx,
                        ]);
                    }
                    update_post_meta($post_id, Ratings::$db_key_count, $r_cnt);
                    update_post_meta($post_id, Ratings::$db_key_average, $r_avg);
                    // Bayesian-style rank matching Ratings::get_rating_rank() with neutral 4.5 prior
                    $r_rank = ($r_avg * $r_cnt + 4.5 * 5) / ($r_cnt + 5);
                    update_post_meta($post_id, Ratings::$db_key_rank, round($r_rank, 3));
                }

                // Assign categories & tags
                $assigned_cats = [];
                foreach ($item['categories'] as $c_slug) {
                    if (isset($cat_ids[$c_slug])) {
                        $assigned_cats[] = $cat_ids[$c_slug];
                    }
                }
                if (!empty($assigned_cats)) {
                    wp_set_object_terms($post_id, $assigned_cats, $collection_tax);
                }

                $assigned_tags = [];
                foreach ($item['tags'] as $t_slug) {
                    if (isset($tag_ids[$t_slug])) {
                        $assigned_tags[] = $tag_ids[$t_slug];
                    }
                }
                if (!empty($assigned_tags)) {
                    wp_set_object_terms($post_id, $assigned_tags, $tag_tax);
                }

                // Attach local bundled cover image
                self::attach_demo_image($item['slug'], $post_id, $item['title'] . ' preview');

                // Seed comments (including highlighted Maker reply when linked)
                if (!empty($opts['include_comments']) && !empty($item['comments'])) {
                    foreach ($item['comments'] as $c_idx => $comment) {
                        $is_maker_reply = !empty($comment['is_maker']) && !empty($item['link_current']);
                        $comment_id = wp_insert_comment([
                            'comment_post_ID'      => $post_id,
                            'comment_author'       => $comment['author'],
                            'comment_author_email' => $comment['email'],
                            'comment_content'      => $comment['content'],
                            'user_id'              => $is_maker_reply ? $author_id : 0,
                            'comment_approved'     => 1,
                            'comment_date'         => date('Y-m-d H:i:s', min($now, $post_ts + (($c_idx + 1) * 900))),
                        ]);
                        if ($comment_id && !is_wp_error($comment_id)) {
                            add_comment_meta($comment_id, self::META_FLAG, '1');
                            $summary['comments']++;
                        }
                    }
                }

                $summary['listings']++;
            }
        }

        // 4. Seed sample blog posts
        if (!empty($opts['include_posts'])) {
            foreach (self::get_demo_posts() as $post_data) {
                if (self::find_demo_post($post_data['slug'], 'post')) {
                    continue;
                }

                $cat_term = get_term_by('name', $post_data['category'], 'category');
                $post_cats = [];
                if ($cat_term && !is_wp_error($cat_term)) {
                    $post_cats[] = (int) $cat_term->term_id;
                } else {
                    $inserted_cat = wp_insert_term($post_data['category'], 'category');
                    if (!is_wp_error($inserted_cat) && !empty($inserted_cat['term_id'])) {
                        $post_cats[] = (int) $inserted_cat['term_id'];
                        update_term_meta((int) $inserted_cat['term_id'], self::META_FLAG, '1');
                    }
                }

                $offset   = (int) $post_data['days_ago'] * DAY_IN_SECONDS;
                $post_id  = wp_insert_post([
                    'post_type'     => 'post',
                    'post_status'   => 'publish',
                    'post_title'    => $post_data['title'],
                    'post_name'     => sanitize_title($post_data['title']),
                    'post_excerpt'  => $post_data['excerpt'],
                    'post_content'  => $post_data['content'],
                    'post_author'   => $author_id,
                    'post_category' => $post_cats,
                    'post_date'     => date('Y-m-d H:i:s', $now - $offset),
                    'post_date_gmt' => gmdate('Y-m-d H:i:s', time() - $offset),
                ]);

                if (!is_wp_error($post_id) && $post_id) {
                    update_post_meta($post_id, self::META_FLAG, '1');
                    update_post_meta($post_id, self::META_SLUG, $post_data['slug']);
                    update_post_meta($post_id, '_' . THEME_SLUG . '_post_view_count', (int) $post_data['views']);
                    self::attach_demo_image($post_data['slug'], $post_id, $post_data['title']);
                    $summary['posts']++;
                }
            }
        }

        // 5. Ensure recommended pages exist so nav/Submit/Browse links work immediately
        if (!empty($opts['create_pages'])) {
            foreach (array_keys(SetupGuide::get_recommended_pages()) as $page_key) {
                if (SetupGuide::ensure_page($page_key)) {
                    $summary['pages']++;
                }
            }
        }

        flush_rewrite_rules(false);

        return $summary;
    }

    /**
     * Remove every record created by DemoData without touching real site content
     *
     * @return int Total deleted items
     */
    public static function remove_demo_data()
    {
        $deleted = 0;

        // 1. Delete demo comments
        $comments = get_comments([
            'meta_key'   => self::META_FLAG,
            'meta_value' => '1',
            'number'     => 0,
        ]);
        foreach ($comments as $comment) {
            if (wp_delete_comment($comment->comment_ID, true)) {
                $deleted++;
            }
        }

        // 2. Delete demo attachments (removes files from uploads/)
        $attachments = get_posts([
            'post_type'      => 'attachment',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_key'       => self::META_FLAG,
            'meta_value'     => '1',
        ]);
        foreach ($attachments as $att_id) {
            if (wp_delete_attachment($att_id, true)) {
                $deleted++;
            }
        }

        // 3. Delete demo listings and demo blog posts
        $post_types = array_unique([Helpers::get_resource_post_type(), 'post']);
        foreach ($post_types as $pt) {
            $posts = get_posts([
                'post_type'      => $pt,
                'post_status'    => 'any',
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'meta_key'       => self::META_FLAG,
                'meta_value'     => '1',
            ]);
            foreach ($posts as $pid) {
                if (wp_delete_post($pid, true)) {
                    $deleted++;
                }
            }
        }

        // 4. Delete demo categories and tags
        $taxonomies = array_unique([Helpers::get_collection_taxonomy(), Helpers::get_tag_taxonomy(), 'category']);
        foreach ($taxonomies as $tax) {
            if (!taxonomy_exists($tax)) {
                continue;
            }
            $terms = get_terms([
                'taxonomy'   => $tax,
                'hide_empty' => false,
                'fields'     => 'ids',
                'meta_key'   => self::META_FLAG,
                'meta_value' => '1',
            ]);
            if (is_array($terms) && !is_wp_error($terms)) {
                foreach ($terms as $tid) {
                    if (wp_delete_term($tid, $tax)) {
                        $deleted++;
                    }
                }
            }
        }

        flush_rewrite_rules(false);

        return $deleted;
    }

    /**
     * Process install / remove POST requests
     */
    public function handle_actions()
    {
        if (empty($_POST['curato_demo_action']) || !current_user_can('edit_theme_options')) {
            return;
        }

        if (!isset($_POST[self::NONCE_NAME]) || !wp_verify_nonce(wp_unslash($_POST[self::NONCE_NAME]), self::NONCE_ACTION)) {
            return;
        }

        $action = sanitize_key(wp_unslash($_POST['curato_demo_action']));
        $return_tab = !empty($_POST['curato_demo_return_tab']) ? sanitize_key(wp_unslash($_POST['curato_demo_return_tab'])) : $this->slug;
        $query_args = [
            'page' => THEME_SLUG,
            'tab'  => $return_tab,
        ];

        if ($action === 'install') {
            $summary = self::install_demo_data([
                'include_posts'    => !empty($_POST['demo_include_posts']) || empty($_POST['demo_custom_opts']),
                'include_comments' => !empty($_POST['demo_include_comments']) || empty($_POST['demo_custom_opts']),
                'create_pages'     => !empty($_POST['demo_create_pages']) || empty($_POST['demo_custom_opts']),
            ]);
            $query_args['demo_status']   = 'installed';
            $query_args['demo_listings'] = $summary['listings'];
            $query_args['demo_posts']    = $summary['posts'];
        } elseif ($action === 'remove') {
            $removed = self::remove_demo_data();
            $query_args['demo_status']  = 'removed';
            $query_args['demo_removed'] = $removed;
        }

        wp_safe_redirect(add_query_arg($query_args, admin_url('admin.php')));
        exit;
    }

    /**
     * Register Demo Data settings tab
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
     * Render admin Demo Data tab
     */
    private function get_content()
    {
        $counts = self::get_installed_counts();
        $has_demo = $counts['total'] > 0;
        $resource_cpt = Helpers::get_resource_post_type();
        $collection_tax = Helpers::get_collection_taxonomy();
        $tag_tax = Helpers::get_tag_taxonomy();

        ob_start();
?>
        <div class="curato__setup-grid">
            <?php if (!empty($_GET['demo_status']) && $_GET['demo_status'] === 'installed') : ?>
                <div class="notice notice-success inline">
                    <p>
                        <?php
                        printf(
                            esc_html__('Demo data ready! Created %1$d new listing(s) and %2$d blog post(s). Visit your homepage to preview all 3 layouts.', 'curato'),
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
                            esc_html__('Removed %d demo item(s). Your real site content was untouched.', 'curato'),
                            isset($_GET['demo_removed']) ? (int) $_GET['demo_removed'] : 0
                        );
                        ?>
                    </p>
                </div>
            <?php endif; ?>

            <div class="curato__box curato__box--wide">
                <div class="curato__box-head">
                    <div>
                        <h2><?php esc_html_e('One-Click Demo Content', 'curato'); ?></h2>
                        <p class="curato__lead">
                            <?php esc_html_e('Load realistic sample products, categories, upvotes, comments, ratings, and cover artwork so you can test every Curato homepage layout right away. Everything is tagged and can be removed cleanly in one click.', 'curato'); ?>
                        </p>
                    </div>
                    <?php if ($has_demo) : ?>
                        <span class="curato__active-pill"><?php esc_html_e('Demo Installed', 'curato'); ?></span>
                    <?php endif; ?>
                </div>

                <div class="curato__demo-stats">
                    <div class="curato__demo-stat">
                        <strong><?php echo (int) $counts['listings']; ?> / 12</strong>
                        <span><?php printf(esc_html__('Demo Listings (%s)', 'curato'), esc_html($resource_cpt)); ?></span>
                    </div>
                    <div class="curato__demo-stat">
                        <strong><?php echo (int) $counts['categories']; ?> / 6</strong>
                        <span><?php printf(esc_html__('Categories (%s)', 'curato'), esc_html($collection_tax)); ?></span>
                    </div>
                    <div class="curato__demo-stat">
                        <strong><?php echo (int) $counts['tags']; ?> / 6</strong>
                        <span><?php printf(esc_html__('Tags (%s)', 'curato'), esc_html($tag_tax)); ?></span>
                    </div>
                    <div class="curato__demo-stat">
                        <strong><?php echo (int) $counts['posts']; ?> / 3</strong>
                        <span><?php esc_html_e('Blog Posts', 'curato'); ?></span>
                    </div>
                </div>

                <div class="curato__demo-grid">
                    <form method="post" action="" class="curato__demo-card">
                        <?php wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME); ?>
                        <input type="hidden" name="curato_demo_action" value="install" />
                        <input type="hidden" name="curato_demo_return_tab" value="demo" />
                        <input type="hidden" name="demo_custom_opts" value="1" />

                        <h3><?php esc_html_e('What will be imported', 'curato'); ?></h3>
                        <ul class="curato__demo-list">
                            <li><?php esc_html_e('12 curated product listings staggered across Today, This Week, This Month & All Time', 'curato'); ?></li>
                            <li><?php esc_html_e('6 categories & 6 tags matching your active directory configuration', 'curato'); ?></li>
                            <li><?php esc_html_e('Upvotes, view counts, 5-star ratings, pricing badges, taglines & Maker badges', 'curato'); ?></li>
                            <li><?php esc_html_e('15 crisp local cover images (zero external downloads required)', 'curato'); ?></li>
                        </ul>

                        <div class="curato__demo-checks">
                            <label>
                                <input type="checkbox" name="demo_include_posts" value="1" checked />
                                <?php esc_html_e('Include 3 sample blog posts', 'curato'); ?>
                            </label>
                            <label>
                                <input type="checkbox" name="demo_include_comments" value="1" checked />
                                <?php esc_html_e('Include sample comments & Maker replies', 'curato'); ?>
                            </label>
                            <label>
                                <input type="checkbox" name="demo_create_pages" value="1" checked />
                                <?php esc_html_e('Create missing recommended pages (Submit, Top Launches, Browse, Categories, Blog)', 'curato'); ?>
                            </label>
                        </div>

                        <div class="curato__demo-actions">
                            <button type="submit" class="button button-primary button-hero">
                                <?php echo $has_demo ? esc_html__('Restore Missing Demo Items', 'curato') : esc_html__('Load Demo Data', 'curato'); ?>
                            </button>
                            <a href="<?php echo esc_url(home_url('/')); ?>" class="button button-hero" target="_blank">
                                <?php esc_html_e('View Site', 'curato'); ?>
                            </a>
                        </div>
                    </form>

                    <div class="curato__demo-card curato__demo-card--muted">
                        <h3><?php esc_html_e('Safe cleanup', 'curato'); ?></h3>
                        <p class="description">
                            <?php esc_html_e('Every imported listing, blog post, category, tag, comment, and cover image is tagged internally. Removing demo data deletes only Curato sample items and never touches your real content.', 'curato'); ?>
                        </p>

                        <?php if ($has_demo) : ?>
                            <form method="post" action="" onsubmit="return confirm('<?php echo esc_js(__('Remove all Curato demo listings, sample blog posts, demo categories, comments, and demo images? Your real content will not be affected.', 'curato')); ?>');" style="margin-top:1rem;">
                                <?php wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME); ?>
                                <input type="hidden" name="curato_demo_action" value="remove" />
                                <input type="hidden" name="curato_demo_return_tab" value="demo" />
                                <button type="submit" class="button button-link-delete">
                                    <?php esc_html_e('Remove All Demo Data', 'curato'); ?>
                                </button>
                            </form>
                        <?php else : ?>
                            <p class="description" style="margin-top:0.75rem;">
                                <em><?php esc_html_e('No demo content is currently installed.', 'curato'); ?></em>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="curato__box curato__box--wide">
                <h2><?php esc_html_e('Sample Listings Preview', 'curato'); ?></h2>
                <p class="curato__lead"><?php esc_html_e('These products cover all pricing models, categories, and leaderboard tabs.', 'curato'); ?></p>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Product', 'curato'); ?></th>
                            <th><?php esc_html_e('Tagline', 'curato'); ?></th>
                            <th><?php esc_html_e('Pricing', 'curato'); ?></th>
                            <th><?php esc_html_e('Window', 'curato'); ?></th>
                            <th><?php esc_html_e('Upvotes', 'curato'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (self::get_demo_listings() as $item) : ?>
                            <?php
                            if (!empty($item['hours_ago'])) {
                                $window = __('Today', 'curato');
                            } elseif ((int) $item['days_ago'] <= 7) {
                                $window = __('This Week', 'curato');
                            } elseif ((int) $item['days_ago'] <= 30) {
                                $window = __('This Month', 'curato');
                            } else {
                                $window = __('All Time', 'curato');
                            }
                            $pricing_label = Launches::get_pricing_label($item['pricing']);
                            ?>
                            <tr>
                                <td><strong><?php echo esc_html($item['title']); ?></strong><?php echo !empty($item['featured']) ? ' <span class="curato__active-pill" style="margin-left:4px;">Featured</span>' : ''; ?></td>
                                <td><?php echo esc_html($item['tagline']); ?></td>
                                <td><?php echo esc_html($pricing_label); ?></td>
                                <td><?php echo esc_html($window); ?></td>
                                <td><?php echo (int) $item['upvotes']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
<?php
        return ob_get_clean();
    }

    /**
     * Get singleton instance
     */
    public static function get_instance(): DemoData
    {
        $cls = static::class;

        if (!isset(self::$instances[$cls])) {
            self::$instances[$cls] = new static();
        }

        return self::$instances[$cls];
    }
}
