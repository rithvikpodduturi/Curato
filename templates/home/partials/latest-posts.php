<?php
/**
 * Shared monochrome blog cards row for all 3 homepage layouts
 */
$posts_query = Curato\Query::get_posts([
    'posts_per_page' => apply_filters('curato_latest_posts_count', 5),
]);

if (!$posts_query->have_posts()) {
    return;
}

$blog_page = get_option('page_for_posts') ? get_permalink(get_option('page_for_posts')) : '';
if (!$blog_page) {
    $pages = get_pages(['meta_key' => '_wp_page_template', 'meta_value' => 'page-blog.php', 'number' => 1]);
    $blog_page = !empty($pages[0]->ID) ? get_permalink($pages[0]->ID) : '';
}

$all_posts     = $posts_query->posts;
$lead_post     = array_shift($all_posts);
$side_posts    = array_slice($all_posts, 0, 4);
$estimate_read = function ($content) {
    $words = str_word_count(wp_strip_all_tags((string) $content));
    return max(1, (int) ceil($words / 220));
};
?>
<section class="c-ds-section c-ds-section--tight">
    <div class="l-container">
        <div class="c-ds-head">
            <h2 class="c-ds-head__title"><?php esc_html_e('Guides & Insights', 'curato'); ?></h2>
            <?php if ($blog_page) : ?>
                <a href="<?php echo esc_url($blog_page); ?>" class="c-ds-head__link">
                    <?php esc_html_e('All guides', 'curato'); ?> →
                </a>
            <?php endif; ?>
        </div>

        <div class="c-guides-grid">
            <?php if ($lead_post) :
                $post = $lead_post;
                setup_postdata($post);
                $cats     = get_the_category();
                $cat_name = !empty($cats[0]->name) ? $cats[0]->name : __('Guide', 'curato');
                $mins     = $estimate_read(get_the_content());
                ?>
                <a href="<?php the_permalink(); ?>" class="c-guides-lead">
                    <?php if (has_post_thumbnail()) : ?>
                        <div class="c-guides-lead__media">
                            <?php the_post_thumbnail('1280x720'); ?>
                        </div>
                    <?php endif; ?>
                    <div class="c-guides-lead__body">
                        <span class="c-guides-lead__badge"><?php esc_html_e('Featured Guide', 'curato'); ?></span>
                        <h3 class="c-guides-lead__title"><?php the_title(); ?></h3>
                        <?php if (get_the_excerpt()) : ?>
                            <p class="c-guides-lead__excerpt"><?php echo esc_html(get_the_excerpt()); ?></p>
                        <?php endif; ?>
                        <div class="c-guides-lead__foot">
                            <span class="c-guides-lead__meta">
                                <?php echo esc_html(get_the_date()); ?> · <?php printf(esc_html__('%d min read', 'curato'), $mins); ?>
                            </span>
                            <span class="c-guides-lead__more"><?php esc_html_e('Read guide', 'curato'); ?> →</span>
                        </div>
                    </div>
                </a>
            <?php wp_reset_postdata(); endif; ?>

            <?php if (!empty($side_posts)) : ?>
                <div class="c-guides-list">
                    <?php foreach ($side_posts as $post) : setup_postdata($post);
                        $mins = $estimate_read(get_the_content());
                        ?>
                        <a href="<?php the_permalink(); ?>" class="c-guides-item">
                            <?php if (has_post_thumbnail()) : ?>
                                <div class="c-guides-item__media">
                                    <?php the_post_thumbnail('thumbnail'); ?>
                                </div>
                            <?php endif; ?>
                            <div class="c-guides-item__body">
                                <h3 class="c-guides-item__title"><?php the_title(); ?></h3>
                                <span class="c-guides-item__meta">
                                    <?php echo esc_html(get_the_date()); ?> · <?php printf(esc_html__('%d min read', 'curato'), $mins); ?>
                                </span>
                            </div>
                        </a>
                    <?php endforeach; wp_reset_postdata(); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
