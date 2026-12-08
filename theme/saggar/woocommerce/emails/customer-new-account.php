<?php

defined('ABSPATH') || exit;

$needs_password = $password_generated && $set_password_url;

do_action('woocommerce_email_header', $email_heading, $email);
?>
<div class="email-introduction">
    <p><?php echo esc_html(sprintf(__('Hi %s,', 'saggar'), $user_display_name)); ?></p>
    <p><?php echo wp_kses(sprintf(__('Your Saggar account is ready. Your username is <b>%s</b>.', 'saggar'), esc_html($user_login)), ['b' => []]); ?></p>
    <?php if ($needs_password) : ?>
        <p><?php esc_html_e('Choose a password to sign in for the first time.', 'saggar'); ?></p>
        <?php echo saggar_email_button($set_password_url, __('Choose a password', 'saggar')); ?>
    <?php else : ?>
        <?php echo saggar_email_button(wc_get_page_permalink('myaccount'), __('Go to your account', 'saggar')); ?>
    <?php endif; ?>
    <p><?php esc_html_e('Your account keeps your past orders and your delivery address, so the next firing is quicker to order from.', 'saggar'); ?></p>
</div>
<?php
if ($additional_content) {
    echo '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="email-additional-content email-additional-content-aligned">' . wp_kses_post(wpautop(wptexturize($additional_content))) . '</td></tr></table>';
}

do_action('woocommerce_email_footer', $email);
