<div class="c-filter__group">
    <?php if (Curato\Helpers::is_feature_enabled('filters', 'resource', false) && !is_tax()) : ?>
        <?php
        $tags = get_terms([
            'taxonomy'    => Curato\Helpers::get_tag_taxonomy(),
            'orderby'     => 'name',
            'hide_empty'  => true,
        ]);
        ?>

        <?php if (!empty($tags) && !is_wp_error($tags)) : ?>
            <?php Curato\Helpers::get_template_part('partials/filter', [
                'filter' => 'tag',
                'title' => __('Filter by', 'curato'),
                'placeholder' => __('Choose topic', 'curato'),
                'options' => array_map(function ($tag) {
                    return [
                        'value' => $tag->slug,
                        'title' => ucfirst($tag->name),
                        'selected' => isset($_GET['tag']) && $_GET['tag'] == $tag->slug,
                    ];
                }, $tags),
            ]); ?>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (Curato\Helpers::is_feature_enabled('sorting', 'resource', false)) : ?>
        <?php
        $default_orderby = Curato\Helpers::get_theme_option('default_sort_by');
        $default_order = Curato\Helpers::get_theme_option('default_sort_order');

        $options = [
            [
                'value' => 'date-desc',
                'title' => __('Date', 'curato') . ' &uarr;',
                'selected' => (isset($_GET['sort']) && $_GET['sort'] == 'date-desc') || (!isset($_GET['sort']) && $default_orderby == 'date' && $default_order == 'desc'),
            ],
            [
                'value' => 'date-asc',
                'title' => __('Date', 'curato') . ' &darr;',
                'selected' => (isset($_GET['sort']) && $_GET['sort'] == 'date-asc') || (!isset($_GET['sort']) && $default_orderby == 'date' && $default_order == 'asc'),
            ],
            [
                'value' => 'name-desc',
                'title' => __('Name', 'curato') . ' &uarr;',
                'selected' => (isset($_GET['sort']) && $_GET['sort'] == 'name-desc') || (!isset($_GET['sort']) && $default_orderby == 'name' && $default_order == 'desc'),
            ],
            [
                'value' => 'name-asc',
                'title' => __('Name', 'curato') . ' &darr;',
                'selected' => (isset($_GET['sort']) && $_GET['sort'] == 'name-asc') || (!isset($_GET['sort']) && $default_orderby == 'name' && $default_order == 'asc'),
            ],
        ];

        if (Curato\Helpers::is_feature_enabled('views', 'resource', false)) {
            $options[] = [
                'value' => 'views-desc',
                'title' => __('Views', 'curato'),
                'selected' => (isset($_GET['sort']) && $_GET['sort'] == 'views-desc') || (!isset($_GET['sort']) && $default_orderby == 'views'),
            ];
        }

        if (Curato\Helpers::is_feature_enabled('upvotes', 'resource', false)) {
            $options[] = [
                'value' => 'upvotes-desc',
                'title' => __('Upvotes', 'curato'),
                'selected' => (isset($_GET['sort']) && $_GET['sort'] == 'upvotes-desc') || (!isset($_GET['sort']) && $default_orderby == 'upvotes'),
            ];
        }

        if (Curato\Helpers::is_addon_enabled('ratings')) {
            $options[] = [
                'value' => 'ratings-desc',
                'title' => __('Ratings', 'curato'),
                'selected' => (isset($_GET['sort']) && $_GET['sort'] == 'ratings-desc') || (!isset($_GET['sort']) && $default_orderby == 'ratings'),
            ];
        }
        ?>

        <?php Curato\Helpers::get_template_part('partials/filter', [
            'filter' => 'sort',
            'title' => __('Sort by', 'curato'),
            'options' => $options,
        ]); ?>
    <?php endif; ?>
</div>
