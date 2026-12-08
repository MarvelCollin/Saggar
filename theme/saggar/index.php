<?php
get_header();
if (is_404()) {
    $title = __('Nothing in the kiln here', 'saggar');
} elseif (is_search()) {
    $title = sprintf(__('Search: %s', 'saggar'), get_search_query(false));
} elseif (is_archive()) {
    $title = wp_strip_all_tags(get_the_archive_title());
} else {
    $title = single_post_title('', false) ?: get_bloginfo('name');
}
$shop_link = sprintf(
    '<a class="textlink" href="%s">%s</a>',
    esc_url(wc_get_page_permalink('shop')),
    esc_html(sprintf(__('See what is left from Firing %d', 'saggar'), saggar_firing()['number']))
);
?>
<main id="main" class="page">
    <article class="page__sheet">
        <h1 class="page__title"><?php echo esc_html($title); ?></h1>
        <div class="page__content">
            <?php if (have_posts() && !is_404()) : ?>
                <?php while (have_posts()) : the_post(); ?>
                    <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                    <?php the_excerpt(); ?>
                <?php endwhile; ?>
                <?php the_posts_pagination(['class' => 'pager']); ?>
            <?php elseif (is_search()) : ?>
                <p><?php echo esc_html(sprintf(__('Nothing matched “%s”. Try another word, or browse the shop.', 'saggar'), get_search_query(false))); ?></p>
                <?php get_search_form(); ?>
                <p><?php echo $shop_link; ?></p>
            <?php else : ?>
                <p><?php esc_html_e('That page does not exist.', 'saggar'); ?> <?php echo $shop_link; ?></p>
            <?php endif; ?>
        </div>
    </article>
</main>
<?php
get_footer();
