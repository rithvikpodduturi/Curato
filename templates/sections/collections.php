<?php
$collection_tax = Curato\Helpers::get_collection_taxonomy();
$collections    = get_terms([
    'taxonomy'   => $collection_tax,
    'orderby'    => 'count',
    'order'      => 'DESC',
    'hide_empty' => false,
    'pad_counts' => true,
]);

$collections = !is_wp_error($collections) ? wp_list_filter($collections, ['parent' => 0]) : [];
$page_title  = (!is_front_page() && is_page() && get_the_title()) ? get_the_title() : __('Categories', 'curato');
$cpt_counts  = wp_count_posts(Curato\Helpers::get_resource_post_type());
$total_tools = isset($cpt_counts->publish) ? (int) $cpt_counts->publish : 0;
?>

<section class="c-ds-section c-ds-section--first">
    <div class="l-container">
        <div class="c-cats-page__head">
            <div>
                <<?php echo is_front_page() ? 'h2' : 'h1'; ?> class="c-cats-page__title">
                    <?php echo esc_html($page_title); ?>
                </<?php echo is_front_page() ? 'h2' : 'h1'; ?>>
                <p class="c-cats-page__sub">
                    <?php printf(
                        esc_html__('Browse %1$d categories across %2$d curated tools.', 'curato'),
                        count($collections),
                        $total_tools
                    ); ?>
                </p>
            </div>

            <?php if (!empty($collections)) : ?>
                <div class="c-explore-bar__search c-cats-page__search">
                    <svg class="c-explore-bar__icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input type="search" class="c-explore-bar__input" placeholder="<?php esc_attr_e('Filter categories...', 'curato'); ?>" aria-label="<?php esc_attr_e('Filter categories', 'curato'); ?>" oninput="const q=this.value.trim().toLowerCase();document.querySelectorAll('[data-cat-card]').forEach(el=>{el.style.display=!q||el.dataset.catName.includes(q)?'':'none';});" />
                </div>
            <?php endif; ?>
        </div>

        <?php if (empty($collections)) : ?>
            <div class="c-explore-empty">
                <p><?php esc_html_e('No categories to display yet.', 'curato'); ?></p>
            </div>
        <?php else : ?>
            <div class="c-cats-page__grid">
                <?php foreach ($collections as $collection) : ?>
                    <a href="<?php echo esc_url(get_term_link($collection->term_id)); ?>" class="c-cat-card" data-cat-card data-cat-name="<?php echo esc_attr(mb_strtolower($collection->name)); ?>">
                        <div class="c-cat-card__top">
                            <<?php echo is_front_page() ? 'h3' : 'h2'; ?> class="c-cat-card__title">
                                <?php echo esc_html($collection->name); ?>
                            </<?php echo is_front_page() ? 'h3' : 'h2'; ?>>
                            <span class="c-cat-pill__count"><?php echo (int) $collection->count; ?></span>
                        </div>

                        <?php if (!empty($collection->description)) : ?>
                            <p class="c-cat-card__desc"><?php echo esc_html($collection->description); ?></p>
                        <?php endif; ?>

                        <span class="c-cat-card__more">
                            <?php printf(
                                esc_html(_n('%d tool', '%d tools', (int) $collection->count, 'curato')),
                                (int) $collection->count
                            ); ?> →
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
