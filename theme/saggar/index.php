<?php
get_header();
?>
<main id="main" class="page">
    <article class="page__sheet">
        <h1 class="page__title"><?php echo esc_html(is_404() ? __('Nothing in the kiln here', 'saggar') : wp_get_document_title()); ?></h1>
        <div class="page__content">
            <?php if (have_posts() && !is_404()) : ?>
                <?php while (have_posts()) : the_post(); ?>
                    <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                    <?php the_excerpt(); ?>
                <?php endwhile; ?>
            <?php else : ?>
                <p><?php esc_html_e('That page does not exist.', 'saggar'); ?> <a class="textlink" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>"><?php echo esc_html(sprintf(__('See what is left from Firing %d', 'saggar'), saggar_firing()['number'])); ?></a></p>
            <?php endif; ?>
        </div>
    </article>
</main>
<?php
get_footer();
