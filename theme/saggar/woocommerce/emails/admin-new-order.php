<?php

defined('ABSPATH') || exit;

$pieces = saggar_order_piece_count($order);

do_action('woocommerce_email_header', $email_heading, $email);
?>
<div class="email-introduction">
    <p><?php echo esc_html(sprintf(_n('%1$s ordered %2$d piece, %3$s in all.', '%1$s ordered %2$d pieces, %3$s in all.', $pieces, 'saggar'), $order->get_formatted_billing_full_name(), $pieces, saggar_plain_money((float) $order->get_total(), $order))); ?></p>
</div>
<?php
echo saggar_email_details([
    __('Payment', 'saggar') => esc_html(saggar_admin_payment_line($order)),
    __('Post by', 'saggar') => esc_html(wp_strip_all_tags($order->get_shipping_method())),
    __('Goes to', 'saggar') => esc_html(saggar_shipping_line($order)),
    __('Their note', 'saggar') => esc_html($order->get_customer_note()),
]);

do_action('woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email);
do_action('woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email);
do_action('woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email);

echo saggar_email_button($order->get_edit_order_url(), sprintf(__('Open order #%s', 'saggar'), $order->get_order_number()));

if ($additional_content) {
    echo '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="email-additional-content">' . wp_kses_post(wpautop(wptexturize($additional_content))) . '</td></tr></table>';
}

do_action('woocommerce_email_footer', $email);
