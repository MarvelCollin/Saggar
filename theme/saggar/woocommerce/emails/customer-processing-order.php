<?php

defined('ABSPATH') || exit;

do_action('woocommerce_email_header', $email_heading, $email);
?>
<div class="email-introduction">
    <p><?php echo esc_html($order->get_billing_first_name() ? sprintf(__('Hi %s,', 'saggar'), $order->get_billing_first_name()) : __('Hello,', 'saggar')); ?></p>
    <p><?php echo esc_html(sprintf(__('Your payment of %1$s has arrived, thank you. %2$s next in line to be wrapped for the post.', 'saggar'), saggar_plain_money((float) $order->get_total(), $order), saggar_order_pots_are($order))); ?></p>
</div>
<?php
do_action('woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email);
do_action('woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email);
do_action('woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email);

if ($additional_content) {
    echo '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="email-additional-content">' . wp_kses_post(wpautop(wptexturize($additional_content))) . '</td></tr></table>';
}

do_action('woocommerce_email_footer', $email);
