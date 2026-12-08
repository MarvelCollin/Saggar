<footer class="foot">
    <div class="foot__top">
        <p class="foot__mark" aria-hidden="true">saggar</p>
        <a class="pill pill--dark" href="mailto:studio@saggar.test">Write to us <span aria-hidden="true">↗</span></a>
        <p class="foot__clock">Longton<br><span data-clock="Europe/London">Unit 4, Uttoxeter Road</span></p>
    </div>
    <div class="foot__cols">
        <div class="foot__col">
            <p class="foot__head">Studio</p>
            <address>Unit 4, Uttoxeter Road<br>Longton, Stoke-on-Trent ST3 1PH<br><a href="mailto:studio@saggar.test">studio@saggar.test</a></address>
        </div>
        <nav class="foot__col foot__nav" aria-label="Footer">
            <a href="<?php echo esc_url(home_url('/')); ?>">Home</a>
            <a href="<?php echo esc_url(home_url('/#studio')); ?>">Studio</a>
            <a href="<?php echo esc_url(home_url('/#kiln')); ?>">The kiln</a>
            <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Shop</a>
            <a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">Your account</a>
        </nav>
        <div class="foot__col">
            <p class="foot__head">Next firing</p>
            <p>Firing <?php echo (int) saggar_firing()['next']; ?> opens <?php echo esc_html(saggar_firing()['next_on']); ?>, 10am to 4pm.</p>
        </div>
    </div>
    <div class="foot__legal">
        <p>©<?php echo esc_html(gmdate('Y')); ?> Saggar, a demo store built as a portfolio project; no real orders are taken.</p>
        <nav aria-label="Legal">
            <a href="<?php echo esc_url(home_url('/shipping-returns/')); ?>">Shipping &amp; returns</a>
            <a href="<?php echo esc_url(get_privacy_policy_url() ?: home_url('/privacy-policy/')); ?>">Privacy</a>
        </nav>
    </div>
    <p class="foot__credits"><?php echo wp_kses_post(saggar_credits_html(is_front_page())); ?></p>
</footer>
<?php wp_footer(); ?>
</body>
</html>
