<?php
$studio_email = (string) saggar_setting('studio_email');
$firing = saggar_firing();
?>
<footer class="foot">
    <div class="foot__top">
        <p class="foot__mark" aria-hidden="true">saggar</p>
        <a class="pill pill--dark" href="mailto:<?php echo esc_attr($studio_email); ?>"><?php esc_html_e('Write to us', 'saggar'); ?> <span aria-hidden="true">↗</span></a>
        <p class="foot__clock"><?php esc_html_e('Longton', 'saggar'); ?><br><?php $london = new DateTime('now', new DateTimeZone('Europe/London')); ?><span data-clock="<?php echo esc_attr((string) $london->getOffset()); ?>"><?php echo esc_html($london->format('h:i:s A')); ?></span></p>
    </div>
    <div class="foot__cols">
        <div class="foot__col">
            <p class="foot__head"><?php esc_html_e('Studio', 'saggar'); ?></p>
            <address><?php echo esc_html(saggar_setting('studio_street')); ?><br><?php echo esc_html(saggar_setting('studio_town') . ' ' . saggar_setting('studio_postcode')); ?><br><a href="mailto:<?php echo esc_attr($studio_email); ?>"><?php echo esc_html($studio_email); ?></a></address>
        </div>
        <nav class="foot__col foot__nav" aria-label="<?php esc_attr_e('Footer', 'saggar'); ?>">
            <?php echo saggar_menu('footer'); ?>
        </nav>
        <div class="foot__col">
            <p class="foot__head"><?php esc_html_e('Next firing', 'saggar'); ?></p>
            <p><?php echo esc_html(sprintf(__('Firing %1$d opens %2$s, %3$s.', 'saggar'), $firing['next'], $firing['next_on'], saggar_setting('open_hours'))); ?></p>
        </div>
    </div>
    <div class="foot__legal">
        <p>©<?php echo esc_html(gmdate('Y')); ?> <?php esc_html_e('Saggar, a demo store built as a portfolio project; no real orders are taken.', 'saggar'); ?></p>
        <nav aria-label="<?php esc_attr_e('Legal', 'saggar'); ?>">
            <?php echo saggar_menu('legal'); ?>
        </nav>
    </div>
    <p class="foot__credits"><?php echo wp_kses_post(saggar_credits_html(is_front_page())); ?></p>
</footer>
<?php wp_footer(); ?>
</body>
</html>
