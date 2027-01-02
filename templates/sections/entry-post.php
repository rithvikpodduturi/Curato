<?php
$categories   = get_the_category();
$primary_cat  = (!empty($categories) && !is_wp_error($categories)) ? $categories[0] : null;
$author_id    = get_the_author_meta('ID');
$author_url   = get_author_posts_url($author_id);
$permalink    = get_permalink();
$encoded_url  = rawurlencode($permalink);
$encoded_title = rawurlencode(wp_strip_all_tags(get_the_title()));
$sharing_on   = Curato\Helpers::is_feature_enabled('sharing', 'post');
?>
<article class="l-section l-section--story">
    <div class="l-container">
        <div class="c-story">
            <header class="c-story__header">
                <?php if ($primary_cat) : ?>
                    <a href="<?php echo esc_url(get_category_link($primary_cat->term_id)); ?>" class="c-story__eyebrow">
                        <?php echo esc_html($primary_cat->name); ?>
                    </a>
                <?php endif; ?>

                <h1 class="c-story__title"><?php the_title(); ?></h1>

                <div class="c-story__meta">
                    <div class="c-story__byline">
                        <a href="<?php echo esc_url($author_url); ?>" class="c-story__avatar">
                            <?php echo get_avatar($author_id, 80); ?>
                        </a>
                        <div class="c-story__author-info">
                            <a href="<?php echo esc_url($author_url); ?>" class="c-story__author-name">
                                <?php echo esc_html(get_the_author()); ?>
                            </a>
                            <time class="c-story__date" datetime="<?php echo esc_attr(get_the_date('c')); ?>">
                                <?php echo esc_html(get_the_date('F jS, Y')); ?>
                            </time>
                        </div>
                    </div>

                    <?php if ($sharing_on) : ?>
                        <div class="c-story__share" aria-label="<?php esc_attr_e('Share this article', 'curato'); ?>">
                            <a href="https://twitter.com/intent/tweet?url=<?php echo $encoded_url; ?>&text=<?php echo $encoded_title; ?>" target="_blank" rel="noopener noreferrer" class="c-story__share-btn" title="<?php esc_attr_e('Share on X', 'curato'); ?>" aria-label="<?php esc_attr_e('Share on X', 'curato'); ?>">
                                <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'social-twitter']); ?>
                            </a>
                            <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo $encoded_url; ?>" target="_blank" rel="noopener noreferrer" class="c-story__share-btn" title="<?php esc_attr_e('Share on LinkedIn', 'curato'); ?>" aria-label="<?php esc_attr_e('Share on LinkedIn', 'curato'); ?>">
                                <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'social-linkedin']); ?>
                            </a>
                            <button type="button" class="c-story__share-btn" data-copy-link="<?php echo esc_url($permalink); ?>" title="<?php esc_attr_e('Copy link', 'curato'); ?>" aria-label="<?php esc_attr_e('Copy link', 'curato'); ?>" onclick="navigator.clipboard&&navigator.clipboard.writeText(this.dataset.copyLink).then(()=>{this.classList.add('is-copied');setTimeout(()=>this.classList.remove('is-copied'),1600);});">
                                <?php Curato\Helpers::get_template_part('partials/icon', ['icon' => 'link']); ?>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </header>

            <?php if (has_post_thumbnail()) : ?>
                <div class="c-story__media">
                    <?php the_post_thumbnail('1280x720'); ?>
                </div>
            <?php endif; ?>

            <?php do_action('curato_before_post_content'); ?>

            <div class="c-story__content c-content c-content--type">
                <?php the_content(); ?>
            </div>

            <?php do_action('curato_after_post_content'); ?>

            <div class="c-entry__extras"><?php do_action('curato_post_extras'); ?></div>

            <?php do_action('curato_before_post_footer'); ?>

            <?php if (Curato\Helpers::is_feature_enabled('tags', 'post')) : ?>
                <?php $post_tags = get_the_tags(); ?>
                <?php if (!empty($post_tags) && !is_wp_error($post_tags)) : ?>
                    <footer class="c-story__footer">
                        <div class="c-story__tags">
                            <?php foreach ($post_tags as $tag) : ?>
                                <a href="<?php echo esc_url(get_tag_link($tag->term_id)); ?>" class="c-story__tag">#<?php echo esc_html($tag->name); ?></a>
                            <?php endforeach; ?>
                        </div>
                    </footer>
                <?php endif; ?>
            <?php endif; ?>

            <?php do_action('curato_after_post_footer'); ?>
        </div>
    </div>
</article>

<?php if (Curato\Helpers::should_output_schema()) :
$schema = [
    '@context' => 'https://schema.org',
    '@type'    => 'BlogPosting',
    'headline' => wp_strip_all_tags(get_the_title()),
    'image'    => [
        '@type'  => 'ImageObject',
        'url'    => get_the_post_thumbnail_url(get_the_ID(), 'thumbnail') ?: '',
        'width'  => (int) get_option('thumbnail_size_w'),
        'height' => (int) get_option('thumbnail_size_h'),
    ],
    'author'   => [
        '@type' => 'Person',
        'name'  => get_the_author(),
        'url'   => get_the_author_meta('url'),
    ],
    'publisher' => [
        '@type' => 'Organization',
        'name'  => get_bloginfo('name'),
        'logo'  => [
            '@type' => 'ImageObject',
            'url'   => (string) Curato\Helpers::get_theme_option('logo'),
        ],
    ],
    'datePublished'    => get_the_time('c'),
    'dateModified'     => get_the_modified_time('c'),
    'mainEntityOfPage' => get_permalink(),
    'articleBody'      => trim(preg_replace('/\s+/', ' ', wp_strip_all_tags(get_post_field('post_content', get_the_ID())))),
];
?>
<script type="application/ld+json"><?php echo wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
<?php endif; ?>
