<?php

namespace Curato;

/**
 * WP Customizer settings.
 *
 * @package WordPress
 * @subpackage Curato
 */
class Customizer
{
    /**
     * An array of Customzer sections
     * @var array
     */
    private static $sections;

    /**
     * Define settings access
     * @var string
     */
    private static $capability = 'edit_theme_options';

    /**
     * Define settings name
     * @var string
     */
    private static $settings_name = 'curato_settings';

    /**
     * An array of available social profiles
     * @var array
     */
    private static $socials = [
        'Facebook',
        'Twitter',
        'Instagram',
        'LinkedIn',
        'Pinterest',
        'YouTube',
        'Vimeo',
        'TikTok',
        'ProductHunt',
        'Twitch',
        'Discord',
        'Email',
    ];

    /**
     * Register the customizer sections
     */
    public static function register_sections()
    {
        self::set_sections();

        if (is_customize_preview()) {
            add_action('customize_register', [self::class, 'remove_sections']);
            add_action('customize_register', [self::class, 'add_sections']);
        }
    }

    /**
     * Set the customizer sections
     */
    public static function set_sections()
    {
        self::$sections = [
            [
                'title'         => esc_html__('Site Identity', 'curato'),
                'slug'          => 'title_tagline',
                'fields'        => [
                    [
                        'name'        => 'logo',
                        'type'        => 'image',
                        'label'       => esc_html__('Site Logo', 'curato'),
                        'description' => esc_html__('Upload a logo for your theme. You can leave it empty to use your site name as a plain text logo.', 'curato'),
                    ],
                ],
            ],

            [
                'title'         => esc_html__('Visuals', 'curato'),
                'slug'          => 'visuals_section',
                'fields'        => [
                    [
                        'name'        => 'color_scheme',
                        'type'        => 'select',
                        'label'       => esc_html__('Default Color Scheme', 'curato'),
                        'default'     => 'dark',
                        'choices'     => [
                            'dark'  => esc_html__('Obsidian Dark (Default)', 'curato'),
                            'light' => esc_html__('Minimal Light', 'curato'),
                        ],
                        'description' => esc_html__('Visitors can also switch between dark and light mode using the header toggle.', 'curato'),
                    ],
                    [
                        'name'        => 'primary_color',
                        'type'        => 'color',
                        'label'       => esc_html__('Primary Color', 'curato'),
                        'default'     => '#4f46e5',
                    ],
                    [
                        'name'        => 'link_color',
                        'type'        => 'color',
                        'label'       => esc_html__('Link Color', 'curato'),
                        'default'     => '#4f46e5',
                    ],
                    [
                        'name'        => 'background_color',
                        'type'        => 'color',
                        'label'       => esc_html__('Background Color', 'curato'),
                        'default'     => '#f6f7fb',
                    ],
                    [
                        'name'        => 'section_color',
                        'type'        => 'color',
                        'label'       => esc_html__('Section Background Color', 'curato'),
                        'default'     => '#ffffff',
                    ],
                    [
                        'name'        => 'section_border_color',
                        'type'        => 'color',
                        'label'       => esc_html__('Section Border Color', 'curato'),
                        'default'     => '#E1E1E1',
                    ],
                    [
                        'name'        => 'primary_font',
                        'type'        => 'select',
                        'label'       => esc_html__('Primary Font', 'curato'),
                        'default'     => '',
                        'choices'     => array_merge(['' => esc_html__('System font', 'curato')], self::get_google_fonts()),
                    ],
                    [
                        'name'        => 'heading_font',
                        'type'        => 'select',
                        'label'       => esc_html__('Heading Font', 'curato'),
                        'default'     => '',
                        'choices'     => array_merge(['' => esc_html__('System font', 'curato')], self::get_google_fonts()),
                    ],
                    [
                        'name'        => 'content_size',
                        'type'        => 'text',
                        'label'       => esc_html__('Content Size', 'curato'),
                        'default'     => '2rem',
                        'description' => esc_html__('You can use any CSS unit here (eg. px, em, rem, vw)', 'curato'),
                    ],
                    [
                        'name'        => 'content_width',
                        'type'        => 'radio',
                        'label'       => esc_html__('Content Width', 'curato'),
                        'default'     => '8',
                        'description' => esc_html__('You can can still overwrite it by setting page templates.', 'curato'),
                        'choices'     => [
                            '6'           => esc_html__('Narrow', 'curato'),
                            '8'           => esc_html__('Normal', 'curato'),
                            '10'          => esc_html__('Wide', 'curato'),
                            '12'          => esc_html__('Full', 'curato'),
                        ],
                    ],
                    [
                        'name'        => 'dropdown_theme',
                        'type'        => 'radio',
                        'label'       => esc_html__('Dropdown Color Theme', 'curato'),
                        'default'     => 'light',
                        'choices'     => [
                            'light'       => esc_html__('Light', 'curato'),
                            'dark'        => esc_html__('Dark', 'curato'),
                        ],
                    ],
                    [
                        'name'        => 'logo_height',
                        'type'        => 'range',
                        'label'       => esc_html__('Logo height', 'curato-lite'),
                        'default'     => 32,
                        'description' => esc_html__('Width will be calculated automatically.', 'curato'),
                        'input_attrs'     => [
                            'min'         => 20,
                            'max'         => 100,
                            'step'        => 1,
                        ],
                    ],
                    [
                        'name'        => 'sticky_header',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Enable sticky header', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_section_borders',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable section borders', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'custom_css',
                        'type'        => 'textarea',
                        'label'       => esc_html__('Custom CSS', 'curato'),
                        'default'     => '',
                        'description' => esc_html__('Quickly add some CSS to your theme by adding it to this block.', 'curato'),
                    ],
                ],
            ],

            [
                'title'         => esc_html__('Open Graph', 'curato'),
                'slug'          => 'og_section',
                'fields'        => [
                    [
                        'name'        => 'disable_og',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable Open Graph', 'curato'),
                    ],
                    [
                        'name'        => 'og_image',
                        'type'        => 'image',
                        'label'       => esc_html__('Open Graph Image', 'curato'),
                        'description' => esc_html__('1200x630 pixels', 'curato'),
                    ],
                    [
                        'name'        => 'disable_og_branding',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Remove \'on [website name]\' text', 'curato'),
                    ],
                ],
            ],

            [
                'title'         => esc_html__('Homepage', 'curato'),
                'slug'          => 'homepage_section',
                'fields'        => [
                    [
                        'name'        => 'homepage_layout',
                        'type'        => 'select',
                        'label'       => esc_html__('Homepage layout', 'curato'),
                        'default'     => 'launch',
                        'description' => esc_html__('Choose from 3 ready-made homepage designs (preview updates live).', 'curato'),
                        'choices'     => [
                            'launch'    => esc_html__('Launch Board (Product Hunt style)', 'curato'),
                            'directory' => esc_html__('Directory Hub (Search-first SaaS)', 'curato'),
                            'editorial' => esc_html__('Editorial Showcase (Spotlight & picks)', 'curato'),
                        ],
                    ],
                    [
                        'name'        => 'intro_text',
                        'type'        => 'text',
                        'label'       => esc_html__('Intro text', 'curato'),
                        'description' => esc_html__('Enter your site\'s tagline to show on homepage under the header. Leave empty to hide.', 'curato'),
                    ],
                    [
                        'name'        => 'resources_count',
                        'type'        => 'number',
                        'label'       => esc_html__('Latest resources count', 'curato'),
                        'default'     => 9,
                        'description' => esc_html__('Enter the max resources number to show on resource sliders.', 'curato'),
                    ],
                    [
                        'name'        => 'disable_homepage_listings',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable resource listings', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_homepage_listings_sliders',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable resource listings sliders', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'infinite_sliders',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Make resource sliders infinite', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_homepage_collections',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable collections', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_homepage_posts',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable latest posts', 'curato'),
                        'default'     => false,
                    ],
                ],
            ],

            [
                'title'         => esc_html__('Resources', 'curato'),
                'slug'          => 'resources_section',
                'fields'        => [
                    [
                        'name'        => 'posts_per_page',
                        'type'        => 'number',
                        'label'       => esc_html__('Number of resources per page', 'curato'),
                        'default'     => 18,
                    ],
                    [
                        'name'        => 'results_per_page',
                        'type'        => 'number',
                        'label'       => esc_html__('Number of search results per page', 'curato'),
                        'default'     => 9,
                    ],
                    [
                        'name'        => 'display_resource_as',
                        'type'        => 'select',
                        'label'       => esc_html__('Display resources as', 'curato'),
                        'default'     => 'card',
                        'choices'     => [
                            'tile'        => esc_html__('Tile', 'curato'),
                            'card'        => esc_html__('Card', 'curato'),
                            'card_blank'  => esc_html__('Card (blank)', 'curato'),
                            'card_wide'   => esc_html__('List', 'curato'),
                            'launch'      => esc_html__('Launch List (Product Hunt style)', 'curato'),
                        ],
                    ],
                    [
                        'name'        => 'resource_image_aspect_ratio',
                        'type'        => 'select',
                        'label'       => esc_html__('Resouce image aspect ratio', 'curato'),
                        'default'     => '4-3',
                        'choices'     => [
                            ''            => esc_html('None - Don\'t crop iamge'),
                            '9-21'        => esc_html('9 / 21'),
                            '9-16'        => esc_html('9 / 16'),
                            '2-3'         => esc_html('2 / 3'),
                            '3-4'         => esc_html('3 / 4'),
                            '1-1'         => esc_html('1 / 1'),
                            '4-3'         => esc_html('4 / 3'),
                            '3-2'         => esc_html('3 / 2'),
                            '16-9'        => esc_html('16 / 9'),
                            '21-9'        => esc_html('21 / 9'),
                        ],
                    ],
                    [
                        'name'        => 'display_resource_content_separated',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Display resource content in a separate section', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_featured',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable featured panel', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_resource_desc',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable description', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_resource_date',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable date', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_resource_tags',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable tags', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_resource_thumbs',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable thumbnails on resource list', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_resource_single_thumbs',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable thumbnails on resource page', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_resource_website_button',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable website button', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_resource_views',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable view count', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_resource_upvotes',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable upvoting', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_resource_sharing',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable sharing', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_resource_author',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable author link', 'curato'),
                        'default'     => true,
                        'restrict'    => 'members',
                    ],
                    [
                        'name'        => 'disable_resource_bookmarks',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable bookmarking', 'curato'),
                        'default'     => false,
                        'restrict'    => 'members',
                    ],
                    [
                        'name'        => 'disable_resource_ratings',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable ratings', 'curato'),
                        'default'     => false,
                        'restrict'    => 'ratings',
                    ],
                    [
                        'name'        => 'disable_resource_sorting',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable sorting', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_resource_filters',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable filters', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_homepage_leaderboard',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable homepage launch leaderboard', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'leaderboard_default_period',
                        'type'        => 'select',
                        'label'       => esc_html__('Default leaderboard period', 'curato'),
                        'default'     => 'today',
                        'choices'     => [
                            'today'       => esc_html__('Today', 'curato'),
                            'week'        => esc_html__('This Week', 'curato'),
                            'month'       => esc_html__('This Month', 'curato'),
                            'all'         => esc_html__('All Time', 'curato'),
                        ],
                    ],
                    [
                        'name'        => 'hide_leaderboard_today',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Hide "Today" leaderboard tab', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'hide_leaderboard_week',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Hide "This Week" leaderboard tab', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'hide_leaderboard_month',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Hide "This Month" leaderboard tab', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'leaderboard_limit',
                        'type'        => 'number',
                        'label'       => esc_html__('Leaderboard items per tab', 'curato'),
                        'default'     => 10,
                    ],
                    [
                        'name'        => 'disable_resource_pricing',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable pricing badge', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_resource_comments_count',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable comment count on listings', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_maker_badge',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable Maker badge in comments', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'allow_guest_upvotes',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Allow guest (logged-out) upvotes', 'curato'),
                        'description' => esc_html__('Disabled by default to prevent spam. Users must sign in to upvote.', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'allow_guest_comments',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Allow guest (logged-out) comments', 'curato'),
                        'description' => esc_html__('Disabled by default to prevent spam. Users must sign in to comment.', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'restrict_guest_upvotes',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Restrict guest upvoting', 'curato'),
                        'default'     => false,
                        'restrict'    => 'members',
                    ],
                    [
                        'name'        => 'default_sort_by',
                        'type'        => 'select',
                        'label'       => esc_html__('Sort by', 'curato'),
                        'default'     => 'date',
                        'choices'     => [
                            'date'        => esc_html__('Date', 'curato'),
                            'name'        => esc_html__('Name', 'curato'),
                            'views'       => esc_html__('Views', 'curato'),
                            'upvotes'     => esc_html__('Upvotes', 'curato'),
                            'ratings'     => Helpers::is_addon_enabled('ratings') ? esc_html__('Ratings', 'curato') : null,
                        ],
                    ],
                    [
                        'name'        => 'default_sort_order',
                        'type'        => 'select',
                        'label'       => esc_html__('Sort order', 'curato'),
                        'default'     => 'desc',
                        'choices'     => [
                            'asc'         => esc_html__('Ascending', 'curato'),
                            'desc'        => esc_html__('Descending', 'curato'),
                        ],
                    ],
                ],
            ],

            [
                'title'         => esc_html__('Collections', 'curato'),
                'slug'          => 'collections_section',
                'fields'        => [
                    [
                        'name'        => 'display_collection_as',
                        'type'        => 'select',
                        'label'       => esc_html__('Display collections as', 'curato'),
                        'default'     => 'tile',
                        'choices'     => [
                            'tile'        => esc_html__('Tile', 'curato'),
                            'card'        => esc_html__('Card', 'curato'),
                            'card_blank'  => esc_html__('Card (blank)', 'curato'),
                        ],
                    ],
                    [
                        'name'        => 'disable_collection_thumbs',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable collection thumbs', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_collection_stats',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable collection stats', 'curato'),
                        'default'     => false,
                    ],
                ],
            ],

            [
                'title'         => esc_html__('Submissions', 'curato'),
                'slug'          => 'submissions_section',
                'fields'        => [
                    [
                        'name'        => 'disable_submissions',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable user submissions', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'allow_guest_submissions',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Allow guest (logged-out) submissions', 'curato'),
                        'description' => esc_html__('Disabled by default to prevent spam. Users must sign in before submitting.', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'inform_about_submissions',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Inform me about new submissions', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_submitter_info',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable asking for submitter info', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_submission_image_fetch',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable image auto-fetching', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'submit_page',
                        'type'        => 'dropdown-pages',
                        'label'       => esc_html__('Submit form page', 'curato'),
                        'description' => esc_html__('All Submit buttons link to this dedicated page (assign the "Submit a Product" template or [curato-submit] shortcode).', 'curato'),
                    ],
                    [
                        'name'        => 'submit_heading',
                        'type'        => 'text',
                        'label'       => esc_html__('Submission page heading', 'curato'),
                        'default'     => esc_html__('Submit your tool', 'curato'),
                    ],
                    [
                        'name'        => 'submit_tagline',
                        'type'        => 'textarea',
                        'label'       => esc_html__('Submission tagline', 'curato'),
                        'default'     => esc_html__('Submit your product to get dofollow backlinks, website visitors, new customers, and boost visibility across search and AI tools.', 'curato'),
                    ],
                    [
                        'name'        => 'enable_submission_plans',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Show Free / Premium plan cards on submit page', 'curato'),
                        'default'     => true,
                    ],
                    [
                        'name'        => 'submit_plan_premium_price',
                        'type'        => 'text',
                        'label'       => esc_html__('Premium plan price', 'curato'),
                        'default'     => '$29',
                    ],
                    [
                        'name'        => 'submit_plan_premium_period',
                        'type'        => 'text',
                        'label'       => esc_html__('Premium plan billing note', 'curato'),
                        'default'     => esc_html__('Per Product', 'curato'),
                    ],
                    [
                        'name'        => 'submit_plan_premium_url',
                        'type'        => 'url',
                        'label'       => esc_html__('Premium plan checkout URL (optional)', 'curato'),
                        'description' => esc_html__('Stripe / LemonSqueezy / Paddle payment link shown after a Premium submission is created.', 'curato'),
                    ],
                    [
                        'name'        => 'submit_stat_1_value',
                        'type'        => 'text',
                        'label'       => esc_html__('Sidebar stat 1 value (optional)', 'curato'),
                        'description' => esc_html__('Leave empty to show your live published listing count.', 'curato'),
                    ],
                    [
                        'name'        => 'submit_stat_1_label',
                        'type'        => 'text',
                        'label'       => esc_html__('Sidebar stat 1 label (optional)', 'curato'),
                    ],
                    [
                        'name'        => 'submit_stat_2_value',
                        'type'        => 'text',
                        'label'       => esc_html__('Sidebar stat 2 value (optional)', 'curato'),
                        'description' => esc_html__('Leave empty to show your live total upvotes count.', 'curato'),
                    ],
                    [
                        'name'        => 'submit_stat_2_label',
                        'type'        => 'text',
                        'label'       => esc_html__('Sidebar stat 2 label (optional)', 'curato'),
                    ],
                    [
                        'name'        => 'submit_stat_source',
                        'type'        => 'text',
                        'label'       => esc_html__('Sidebar stats footnote (optional)', 'curato'),
                        'description' => esc_html__('e.g., Powered by Google Analytics', 'curato'),
                    ],
                    [
                        'name'        => 'submission_consent',
                        'type'        => 'textarea',
                        'label'       => esc_html__('Submission consent', 'curato'),
                    ],
                    [
                        'name'        => 'submission_thanks',
                        'type'        => 'textarea',
                        'label'       => esc_html__('Submission "Thank You" message', 'curato'),
                        'default'     => esc_html__('Thank you for your contribution. Your submission was sent for review and will go live once approved.', 'curato'),
                    ],
                    [
                        'name'        => 'submission_failure',
                        'type'        => 'textarea',
                        'label'       => esc_html__('Submission "Failure" message', 'curato'),
                        'default'     => esc_html__('Your submission could not be processed.', 'curato'),
                    ],
                ],
            ],

            [
                'title'         => esc_html__('Blog', 'curato'),
                'slug'          => 'blog_section',
                'fields'        => [
                    [
                        'name'        => 'blog_layout',
                        'type'        => 'select',
                        'label'       => esc_html__('Blog list layout', 'curato'),
                        'default'     => 'tiles',
                        'choices'     => [
                            'tiles'     => esc_html__('Tiles', 'curato'),
                            'excerpts'  => esc_html__('Excerpts', 'curato'),
                            'mixed'     => esc_html__('Mixed', 'curato'),
                        ],
                    ],
                    [
                        'name'        => 'blog_post_layout',
                        'type'        => 'select',
                        'label'       => esc_html__('Blog post layout', 'curato'),
                        'default'     => 'hero',
                        'choices'     => [
                            'hero'      => esc_html__('Hero', 'curato'),
                            'no_hero'   => esc_html__('No Hero', 'curato'),
                        ],
                    ],
                    [
                        'name'        => 'blog_posts_per_page',
                        'type'        => 'number',
                        'label'       => esc_html__('Number of blog posts per page', 'curato'),
                        'default'     => 12,
                    ],
                    [
                        'name'        => 'post_image_aspect_ratio',
                        'type'        => 'select',
                        'label'       => esc_html__('Blog post image aspect ratio', 'curato'),
                        'default'     => '4-3',
                        'choices'     => [
                            ''            => esc_html('None - Don\'t crop iamge'),
                            '1-1'         => esc_html('1 / 1'),
                            '4-3'         => esc_html('4 / 3'),
                            '3-2'         => esc_html('3 / 2'),
                            '16-9'        => esc_html('16 / 9'),
                            '21-9'        => esc_html('21 / 9'),
                        ],
                    ],
                    [
                        'name'        => 'disable_post_author',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable author', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_post_sharing',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable sharing', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_post_tags',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable tags', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_post_date',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable date', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_post_views',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable view count', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_post_ratings',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable ratings', 'curato'),
                        'default'     => false,
                    ],
                ],
            ],

            [
                'title'         => esc_html__('Pagination', 'curato'),
                'slug'          => 'pagination_section',
                'fields'        => [
                    [
                        'name'        => 'pagination_type',
                        'type'        => 'radio',
                        'label'       => esc_html__('Pagination type', 'curato'),
                        'default'     => 'standard',
                        'choices'     => [
                            'standard'  => esc_html__('Standard', 'curato'),
                            'load_more' => esc_html__('Load More', 'curato'),
                            'infinite'  => esc_html__('Infinite scroll', 'curato'),
                        ],
                    ],
                ],
            ],

            [
                'title'         => esc_html__('Social Profiles', 'curato'),
                'slug'          => 'socials_section',
                'fields'        => self::get_socials_fields(),
            ],

            [
                'title'         => esc_html__('ReCaptcha', 'curato'),
                'slug'          => 'recaptcha',
                'fields'        => [
                    [
                        'name'        => 'recaptcha_enabled',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Enable reCAPTCHA', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'recaptcha_site_key',
                        'type'        => 'text',
                        'label'       => esc_html__('reCAPTCHA Site key', 'curato'),
                        'description' => sprintf(wp_kses(__('Register at <a href="%1$s" target="_blank">reCAPTCHA</a>.', 'curato'), ['a' => ['href' => [], 'target' => []]]), esc_url('https://www.google.com/recaptcha/admin')),
                    ],
                    [
                        'name'        => 'recaptcha_secret_key',
                        'type'        => 'text',
                        'label'       => esc_html__('reCAPTCHA Secret key', 'curato'),
                        'description' => sprintf(wp_kses(__('Register at <a href="%1$s" target="_blank">reCAPTCHA</a>.', 'curato'), ['a' => ['href' => [], 'target' => []]]), esc_url('https://www.google.com/recaptcha/admin')),
                    ],
                ],
            ],

            [
                'title'         => esc_html__('Ads', 'curato'),
                'slug'          => 'ads_section',
                'fields'        => [
                    [
                        'name'        => 'disable_ads',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable ads', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'ads_only_home',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Show ads only on homepage', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'ad_link',
                        'type'        => 'text',
                        'label'       => esc_html__('Ad link URL', 'curato'),
                    ],
                    [
                        'name'        => 'ad_image_lg',
                        'type'        => 'image',
                        'label'       => esc_html__('Ad image (Desktop)', 'curato'),
                        'description' => sprintf(esc_html__('We recommend using a rectangle horizontal image that is at least %1$d pixels wide.', 'curato'), 940),
                    ],
                    [
                        'name'        => 'ad_image_md',
                        'type'        => 'image',
                        'label'       => esc_html__('Ad image (Tablet)', 'curato'),
                        'description' => sprintf(esc_html__('We recommend using a rectangle horizontal image that is at least %1$d pixels wide.', 'curato'), 768),
                    ],
                    [
                        'name'        => 'ad_image_sm',
                        'type'        => 'image',
                        'label'       => esc_html__('Ad image (Mobile)', 'curato'),
                        'description' => sprintf(esc_html__('We recommend using a rectangle vertical image that is at least %1$d pixels wide.', 'curato'), 375),
                    ],
                    [
                        'name'        => 'ad_code',
                        'type'        => 'textarea',
                        'label'       => esc_html__('Ad HTML code', 'curato'),
                        'description' => esc_html__('Insert your Google AdSense (or other) generated HTML code to display ads in designated areas.', 'curato'),
                    ],
                ],
            ],

            [
                'title'         => esc_html__('Newsletter', 'curato'),
                'slug'          => 'newsletter_section',
                'fields'        => [
                    [
                        'name'        => 'disable_newsletter',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable newsletter', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'newsletter_action',
                        'type'        => 'text',
                        'label'       => esc_html__('Form action URL', 'curato'),
                        'description' => esc_html__('Enter the form action URL from your newsletter provider (e.g., Mailchimp, ConvertKit, or AWeber).', 'curato'),
                    ],
                    [
                        'name'        => 'newsletter_tagline',
                        'type'        => 'text',
                        'label'       => esc_html__('Newsletter tagline', 'curato'),
                        'default'     => esc_html__('Never miss a thing! Sign up for our newsletter to stay updated.', 'curato'),
                    ],
                    [
                        'name'        => 'newsletter_consent',
                        'type'        => 'textarea',
                        'label'       => esc_html__('Newsletter consent', 'curato'),
                    ],
                ],
            ],

            [
                'title'         => esc_html__('Theme Options', 'curato'),
                'slug'          => 'theme_section',
                'fields'        => [
                    [
                        'name'        => 'disable_credits',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable theme credits', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_search',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable search', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_ref',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable "ref" attribute', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_nofollow',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable "nofollow" attribute', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'disable_cookies',
                        'type'        => 'checkbox',
                        'label'       => esc_html__('Disable cookies', 'curato'),
                        'default'     => false,
                    ],
                    [
                        'name'        => 'affiliate_id',
                        'type'        => 'text',
                        'label'       => esc_html__('Affiliate ID', 'curato'),
                        'description' => esc_html__('Optional affiliate ID appended to footer credit links as the "aff" query parameter.', 'curato'),
                    ],
                    [
                        'name'        => 'about_copy',
                        'type'        => 'textarea',
                        'label'       => esc_html__('About copy (footer)', 'curato'),
                        'default'     => get_bloginfo('description'),
                        'description' => esc_html__('Enter your site\'s description displayed in the footer section. You can use basic HTML tags here (<p>, <a>, <strong>, <i>).', 'curato'),
                    ],
                    [
                        'name'        => 'copyright_text',
                        'type'        => 'textarea',
                        'label'       => esc_html__('Copyright text', 'curato'),
                        'default'     => sprintf(esc_html__('&copy; %1$s %2$s', 'curato'), get_bloginfo('name'), date_i18n('Y')),
                    ],
                ],
            ],
        ];
    }

    /**
     * Remove unnecessary sections from Customize panel
     */
    public static function remove_sections($customize)
    {
        $customize->remove_section('themes');
        $customize->remove_section('static_front_page');
    }

    /**
     * Add custom sections to Customize panel
     */
    public static function add_sections($customize)
    {
        foreach (self::$sections as $index => $section) {
            $customize->add_section($section['slug'], [
                'capability'  => self::$capability,
                'title'       => $section['title'],
                'priority'    => $index + 100
            ]);

            if (!empty($section['fields'])) {
                foreach ($section['fields'] as $field) {
                    self::register_field($customize, $section, $field);
                }
            }
        }
    }

    /**
     * Get theme option
     */
    public static function get_theme_option($name, $default = false)
    {
        $options = (get_option(self::$settings_name)) ? get_option(self::$settings_name) : null;

        // return the option if it exists
        if (isset($options[$name])) {
            return apply_filters(self::$settings_name . '_$name', $options[$name]);
        }

        // return default if it exists
        if ($default) {
            return apply_filters(self::$settings_name . '_$name', $default);
        }

        // return field default if it exists
        return apply_filters(self::$settings_name . '_$name', self::find_default_by_name($name));
    }

    /**
     * Search for field by given name
     */
    private static function find_default_by_name($name)
    {
        foreach (self::$sections as $section) {
            if (!empty($section['fields'])) {
                foreach ($section['fields'] as $field) {
                    if ($field['name'] === $name && !empty($field['default'])) {
                        return $field['default'];
                    }
                }
            }
        }

        return false;
    }

    /**
     * Get social list
     */
    public static function get_socials()
    {
        return apply_filters('curato_socials', self::$socials);
    }

    /**
     * Get Google fonts list
     */
    private static function get_google_fonts()
    {
        if (!is_customize_preview()) {
            return [];
        }

        if (false === ($google_fonts = unserialize(get_transient(THEME_SLUG . '_google_fonts')))) {
            $google_fonts = Helpers::get_google_fonts('AIzaSyBF71G0SfVTAJVZGC5dilfzC1PunP0qAtE') ?? [];
            $google_fonts = array_column($google_fonts, 'family');

            set_transient(THEME_SLUG . '_google_fonts', serialize($google_fonts), WEEK_IN_SECONDS);
        }

        return array_combine($google_fonts, $google_fonts);
    }

    /**
     * Get social fields list
     */
    private static function get_socials_fields()
    {
        $social_fields = [];

        foreach (self::get_socials() as $social) {
            $slug = strtolower($social);

            $social_fields[] = [
                'name'        => $slug,
                'type'        => 'url',
                'label'       => $social,
            ];
        }

        return $social_fields;
    }

    /**
     * Add setting and control for each field
     */
    private static function register_field($customize, $section, $field)
    {
        // Plugin restricted fields
        if (!empty($field['restrict']) && !Helpers::is_addon_enabled($field['restrict'])) {
            return;
        }

        $setting_args = [
            'capability'  => self::$capability,
            'type'        => 'option',
            'default'     => !empty($field['default']) ? $field['default'] : null,
        ];

        $control_args = [
            'label'       => $field['label'],
            'section'     => $section['slug'],
            'settings'    => self::$settings_name . '[' . $field['name'] . ']',
            'description' => !empty($field['description']) ? $field['description'] : null,
            'choices'     => !empty($field['choices']) ? array_filter($field['choices']) : null,
            'input_attrs' => !empty($field['input_attrs']) ? array_filter($field['input_attrs']) : null,
        ];

        $customize->add_setting(self::$settings_name . '[' . $field['name'] . ']', $setting_args);

        switch ($field['type']) {
            case 'color':
                $customize->add_control(new \WP_Customize_Color_Control($customize, $field['name'], $control_args));
                break;

            case 'image':
                $customize->add_control(new \WP_Customize_Image_Control($customize, $field['name'], $control_args));
                break;

            default:
                $control_args['type'] = $field['type'];
                $customize->add_control($field['name'], $control_args);
        }
    }
}
