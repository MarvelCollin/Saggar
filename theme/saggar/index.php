<?php
get_header();
?>
<main id="main" class="page">
    <article class="page__sheet">
        <h1 class="page__title"><?php echo esc_html(is_404() ? 'Nothing in the kiln here' : wp_get_document_title()); ?></h1>
        <div class="page__content">
            <?php if (have_posts() && !is_404()) : ?>
                <?php while (have_posts()) : the_post(); ?>
                    <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                    <?php the_excerpt(); ?>
                <?php endwhile; ?>
            <?php else : ?>
                <p>That page does not exist. <a class="textlink" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">See what is left from Firing <?php echo (int) saggar_firing()['number']; ?></a></p>
            <?php endif; ?>
        </div>
    </article>
</main>
<?php
get_footer();
