<?php

defined('ABSPATH') || exit;

$tracking = saggar_tracking_number($order);
$posted_on = $order->get_date_completed() ?: new WC_DateTime();
$service = wp_strip_all_tags($order->get_shipping_method());

do_action('woocommerce_email_header', $email_heading, $email);
?>
<div class="email-introduction">
    <p><?php echo esc_html($order->get_billing_first_name() ? sprintf(__('Hi %s,', 'saggar'), $order->get_billing_first_name()) : __('Hello,', 'saggar')); ?></p>
    <p><?php echo esc_html($service !== ''
        ? sprintf(__('Your parcel went in the post on %1$s, by %2$s.', 'saggar'), wc_format_datetime($posted_on, 'l j F'), $service)
        : sprintf(__('Your parcel went in the post on %s.', 'saggar'), wc_format_datetime($posted_on, 'l j F'))); ?></p>
</div>
<?php if ($tracking !== '') : ?>
    <?php echo saggar_email_details([__('Tracking number', 'saggar') => esc_html($tracking)], false, __('Follow your parcel', 'saggar')); ?>
    <?php echo saggar_email_button(saggar_tracking_url($tracking), __('Track it with Royal Mail', 'saggar')); ?>
<?php endif; ?>
<p><?php esc_html_e('Each piece is wrapped in paper and corrugated card. If anything arrives broken, send a photograph of the piece and the box within 7 days and I replace it from the same firing if one is left, or refund it in full.', 'saggar'); ?></p>
<?php
do_action('woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email);
do_action('woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email);
do_action('woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email);

if ($additional_content) {
    echo '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="email-additional-content">' . wp_kses_post(wpautop(wptexturize($additional_content))) . '</td></tr></table>';
}

do_action('woocommerce_email_footer', $email);
