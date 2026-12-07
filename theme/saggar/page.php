<?php
get_header();
$is_store_page = function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page());
?>
<main id="main" class="page<?php echo $is_store_page ? ' page--store' : ''; ?>">
    <?php while (have_posts()) : the_post(); ?>
        <article class="page__sheet">
            <h1 class="page__title"><?php the_title(); ?></h1>
            <div class="page__content">
                <?php the_content(); ?>
            </div>
        </article>
    <?php endwhile; ?>
</main>
<?php
get_footer();
