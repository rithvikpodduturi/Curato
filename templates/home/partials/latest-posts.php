<?php
/**
 * Shared modern blog cards row for all 3 homepage layouts
 */
$posts_query = Curato\Query::get_posts([
    'posts_per_page' => apply_filters('curato_latest_posts_count', 3),
]);

if (!$posts_query->have_posts()) {
    return;
}

$blog_page = get_option('page_for_posts') ? get_permalink(get_option('page_for_posts')) : '';
if (!$blog_page) {
    $pages = get_pages(['meta_key' => '_wp_page_template', 'meta_value' => 'page-blog.php', 'number' => 1]);
    $blog_page = !empty($pages[0]->ID) ? get_permalink($pages[0]->ID) : '';
}
?>
<section class="c-home-section c-home-section--tight">
    <div class="l-container">
        <div class="c-home-section__head">
            <div>
                <h2 class="c-home-section__title"><?php esc_html_e('Latest Guides & Insights', 'curato'); ?></h2>
                <p class="c-home-section__desc"><?php esc_html_e('Stories, launch playbooks, and tips from the community.', 'curato'); ?></p>
            </div>
            <?php if ($blog_page) : ?>
                <a href="<?php echo esc_url($blog_page); ?>" class="c-home-btn c-home-btn--outline">
                    <?php esc_html_e('Read All Posts →', 'curato'); ?>
                </a>
            <?php endif; ?>
        </div>

        <div class="c-blog-grid">
            <?php while ($posts_query->have_posts()) : $posts_query->the_post(); ?>
                <?php
                $cats = get_the_category();
                $cat_name = !empty($cats[0]->name) ? $cats[0]->name : '';
                ?>
                <a href="<?php the_permalink(); ?>" class="c-blog-card">
                    <?php if (has_post_thumbnail()) : ?>
                        <div class="c-blog-card__media">
                            <?php the_post_thumbnail('640x480'); ?>
                        </div>
                    <?php endif; ?>
                    <div class="c-blog-card__body">
                        <div class="c-blog-card__meta">
                            <?php if ($cat_name) : ?>
                                <span><?php echo esc_html($cat_name); ?></span>
                                <span>·</span>
                            <?php endif; ?>
                            <span><?php echo esc_html(get_the_date()); ?></span>
                        </div>
                        <h3 class="c-blog-card__title"><?php the_title(); ?></h3>
                        <?php if (get_the_excerpt()) : ?>
                            <p class="c-blog-card__excerpt"><?php echo esc_html(get_the_excerpt()); ?></p>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endwhile; wp_reset_postdata(); ?>
        </div>
    </div>
</section>
