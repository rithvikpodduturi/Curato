<?php $resource_post_type = Curato\Helpers::get_resource_post_type(); ?>
<?php if (is_singular($resource_post_type)) : ?>
    <?php $query = Curato\Query::get_related(get_the_ID(), ['posts_per_page' => apply_filters('curato_related_resources_count', 3)]); ?>
<?php elseif (is_author()) : ?>
    <?php
    $author_args = get_query_var('author_name')
        ? ['author_name' => get_query_var('author_name')]
        : ['author' => (int) get_query_var('author')];
    $query = Curato\Query::get_resources($author_args);
    ?>
<?php else : ?>
    <?php $query = Curato\Query::get_resources(); ?>
<?php endif; ?>

<?php if (is_singular('page')) : ?>
    <?php $resources_title = get_the_title(); ?>
<?php elseif (is_post_type_archive($resource_post_type)) : ?>
    <?php $resources_title = post_type_archive_title('', false) ?: __('Resources', 'curato'); ?>
<?php elseif (is_author()) : ?>
    <?php $resources_title = __('Submitted Products', 'curato'); ?>
<?php else : ?>
    <?php $resources_title = __('Resources', 'curato'); ?>
<?php endif; ?>

<?php if ($query->have_posts() || !is_singular($resource_post_type)) : ?>
    <div class="l-section">
        <div class="l-container">
            <div class="l-component l-header">
                <?php if (is_singular($resource_post_type)) : ?>
                    <h2 class="l-section__title c-heading c-heading--h4"><?php esc_html_e('Related', 'curato'); ?></h2>
                <?php else : ?>
                    <<?php echo is_author() ? 'h2' : 'h1'; ?> class="l-section__title c-heading c-heading--h4"><?php echo esc_html($resources_title); ?></<?php echo is_author() ? 'h2' : 'h1'; ?>>

                    <?php if ($query->have_posts()) : ?>
                        <?php Curato\Helpers::get_template_part('partials/filters'); ?>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (!$query->have_posts()) : ?>
                    <p class="l-header__copy">
                        <?php esc_html_e('Sorry, there are no resources to display yet.', 'curato'); ?>
                    </p>
                <?php endif; ?>
            </div>

            <?php
            $sponsored_ids  = (!is_singular($resource_post_type) && !is_author() && max(1, (int) get_query_var('paged')) <= 1)
                ? Curato\Extensions\Launches::get_sponsored_ids()
                : [];
            ?>

            <?php if ($query->have_posts() || !empty($sponsored_ids)) : ?>
                <div class="l-component">
                    <?php if (!empty($sponsored_ids)) : ?>
                        <?php
                        $sponsored_query = new WP_Query([
                            'post_type'      => $resource_post_type,
                            'post_status'    => 'publish',
                            'post__in'       => $sponsored_ids,
                            'orderby'        => 'post__in',
                            'posts_per_page' => count($sponsored_ids),
                            'no_found_rows'  => true,
                        ]);
                        ?>
                        <?php if ($sponsored_query->have_posts()) : ?>
                            <div class="c-sponsored-banner">
                                <?php while ($sponsored_query->have_posts()) : $sponsored_query->the_post(); ?>
                                    <?php Curato\Helpers::get_template_part('sections/tile-launch', ['is_sponsored' => true]); ?>
                                <?php endwhile; ?>
                                <?php wp_reset_postdata(); ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div class="c-tile__list" data-action-element="load_posts">
                        <?php while ($query->have_posts()) : $query->the_post(); ?>
                            <?php if (!empty($sponsored_ids) && in_array(get_the_ID(), $sponsored_ids, true)) {
                                continue;
                            } ?>
                            <?php Curato\Helpers::get_template_part('sections/tile-resource'); ?>

                        <?php endwhile; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php Curato\Helpers::get_template_part('sections/pagination', ['query' => $query]); ?>
        </div>
    </div>
<?php endif; ?>
