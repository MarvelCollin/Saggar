<?php

$options = [
    'woocommerce_notify_low_stock_amount'      => 0,
    'woocommerce_notify_no_stock_amount'       => 0,
    'woocommerce_notify_no_stock'              => 'yes',
    'woocommerce_show_marketplace_suggestions' => 'no',
];
foreach ($options as $name => $value) {
    update_option($name, $value);
    WP_CLI::log(sprintf('%s = %s', $name, get_option($name)));
}

delete_transient('wc_low_stock_count');
delete_transient('wc_outofstock_count');
