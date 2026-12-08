<?php

$sign_off = "Tom Ashby\nSaggar, Longton";

$emails = [
    'new_order' => [
        'subject' => 'New order #{order_number}, {customer_name}, {order_total}',
        'heading' => 'New order #{order_number}',
        'additional_content' => '',
    ],
    'cancelled_order' => [
        'subject' => 'Cancelled order #{order_number}, {customer_name}, {order_total}',
        'heading' => 'Order #{order_number} is cancelled',
        'additional_content' => '',
    ],
    'failed_order' => [
        'subject' => 'Failed order #{order_number}, {customer_name}, {order_total}',
        'heading' => 'Order #{order_number} did not go through',
        'additional_content' => '',
    ],
    'customer_on_hold_order' => [
        'subject' => 'Your Saggar order #{order_number}',
        'heading' => 'Your pots are set aside',
        'additional_content' => $sign_off,
    ],
    'customer_processing_order' => [
        'subject' => 'Your Saggar order #{order_number}, payment received',
        'heading' => 'Your payment has arrived',
        'additional_content' => $sign_off,
    ],
    'customer_completed_order' => [
        'subject' => 'Your Saggar order #{order_number} is in the post',
        'heading' => 'Your pots are in the post',
        'additional_content' => $sign_off,
    ],
    'customer_refunded_order' => [
        'subject_full' => 'Your Saggar order #{order_number} is refunded',
        'subject_partial' => 'Part of your Saggar order #{order_number} is refunded',
        'heading_full' => 'Your order is refunded',
        'heading_partial' => 'Part of your order is refunded',
        'additional_content' => $sign_off,
    ],
    'customer_cancelled_order' => [
        'subject' => 'Your Saggar order #{order_number} is cancelled',
        'heading' => 'Your order is cancelled',
        'additional_content' => $sign_off,
    ],
    'customer_failed_order' => [
        'subject' => 'Your Saggar order #{order_number} did not go through',
        'heading' => 'Your order did not go through',
        'additional_content' => $sign_off,
    ],
    'customer_note' => [
        'subject' => 'A note on your Saggar order #{order_number}',
        'heading' => 'A note from the studio',
        'additional_content' => $sign_off,
    ],
    'customer_invoice' => [
        'subject' => 'How to pay for your Saggar order #{order_number}',
        'subject_paid' => 'Your Saggar order #{order_number}',
        'heading' => 'Your order #{order_number}',
        'heading_paid' => 'Your order #{order_number}',
        'additional_content' => $sign_off,
    ],
    'customer_reset_password' => [
        'subject' => 'Choose a new Saggar password',
        'heading' => 'Choose a new password',
        'additional_content' => $sign_off,
    ],
    'customer_new_account' => [
        'subject' => 'Your Saggar account is ready',
        'heading' => 'Your Saggar account',
        'additional_content' => $sign_off,
    ],
];

foreach ($emails as $id => $values) {
    $option = "woocommerce_{$id}_settings";
    $current = get_option($option, []);
    update_option($option, array_merge(is_array($current) ? $current : [], $values));
}

$gateways = [
    'woocommerce_bacs_settings' => [
        'enabled'      => 'yes',
        'title'        => 'Bank transfer',
        'description'  => 'Pay from your bank with the details on the next page. Your pots are posted once the money arrives.',
        'instructions' => 'Pay from your bank to the account below, using SAGGAR and your order number as the reference. The same details are in your order email.',
    ],
    'woocommerce_cheque_settings' => [
        'enabled'      => 'yes',
        'title'        => 'Pay by cheque',
        'description'  => 'Post a cheque to the studio in Longton. Your pots are posted once it clears.',
        'instructions' => 'Make the cheque payable to Saggar Studio Ltd, write your order number on the back and post it to Saggar, Unit 4, Uttoxeter Road, Longton, Stoke-on-Trent ST3 1PH. The same details are in your order email.',
    ],
];

foreach ($gateways as $option => $values) {
    $current = get_option($option, []);
    update_option($option, array_merge(is_array($current) ? $current : [], $values));
}

update_option('woocommerce_bacs_accounts', [[
    'account_name'   => 'Saggar Studio Ltd',
    'account_number' => '31027744',
    'sort_code'      => '30-94-57',
    'bank_name'      => '',
    'iban'           => '',
    'bic'            => '',
]]);

update_option('woocommerce_email_footer_text', 'Saggar, {store_address}<br>A demo store built as a portfolio project. No real orders are taken, and the bank details lead nowhere.');

WP_CLI::log('Emails, subjects and offline gateways set');
