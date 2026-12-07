<footer class="foot">
    <?php echo saggar_picture('albion-works-kilns', 'Bottle kilns at the Albion Works, Longton', ['class' => 'foot__photo', 'sizes' => '100vw']); ?>
    <div class="foot__top">
        <nav class="foot__links" aria-label="Footer">
            <?php foreach (saggar_nav_links() as [$label, $url]) : ?>
                <a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
            <a href="<?php echo esc_url(get_privacy_policy_url() ?: home_url('/privacy-policy/')); ?>">Privacy</a>
            <a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">Your account</a>
        </nav>
        <address class="foot__contact">
            <a href="mailto:studio@saggar.test">studio@saggar.test</a><br>
            Unit 4, Uttoxeter Road<br>
            Longton, Stoke-on-Trent ST3 1PH
        </address>
    </div>
    <div class="foot__base">
        <p class="foot__mark" aria-hidden="true">Saggar</p>
        <p class="foot__legal">Saggar is a demo store built as a portfolio project; no real orders are taken. Photograph above: bottle kilns at the Albion Works, Longton.</p>
        <p class="foot__credits"><?php echo wp_kses_post(saggar_credits_html(is_front_page())); ?></p>
    </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
