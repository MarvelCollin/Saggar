<?php

const SAGGAR_TRACKING_META = '_saggar_tracking_number';
const SAGGAR_OFFLINE_GATEWAYS = ['bacs', 'cheque'];

function saggar_email_colours(): array
{
    return [
        'base' => (string) get_option('woocommerce_email_base_color', '#5a2519'),
        'body' => (string) get_option('woocommerce_email_body_background_color', '#fbf6ef'),
        'text' => (string) get_option('woocommerce_email_text_color', '#2e0f06'),
        'muted' => (string) get_option('woocommerce_email_footer_text_color', '#7a4a3a'),
    ];
}

function saggar_email_button(string $url, string $label): string
{
    $colours = saggar_email_colours();
    return sprintf(
        '<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="margin:8px 0 24px;border-collapse:separate"><tr><td style="padding:0;background-color:%1$s;border-radius:3px"><a href="%2$s" style="display:inline-block;padding:14px 26px;font-family:Georgia,serif;font-size:16px;line-height:20px;font-weight:bold;color:%3$s;text-decoration:none;border-radius:3px">%4$s</a></td></tr></table>',
        esc_attr($colours['base']),
        esc_url($url),
        esc_attr($colours['body']),
        esc_html($label)
    );
}

function saggar_email_details(array $rows, bool $plain_text = false, string $heading = ''): string
{
    $rows = array_filter($rows, fn($value) => $value !== '' && $value !== null);
    if ($plain_text) {
        $lines = $heading !== '' ? [mb_strtoupper($heading)] : [];
        foreach ($rows as $label => $value) {
            $lines[] = $label . ': ' . html_entity_decode(wp_strip_all_tags(str_replace('<br>', ', ', $value)), ENT_QUOTES, 'UTF-8');
        }
        return implode("\n", $lines) . "\n\n";
    }
    $colours = saggar_email_colours();
    $cells = '';
    foreach ($rows as $label => $value) {
        $cells .= sprintf(
            '<tr><th scope="row" style="padding:6px 12px 6px 0;width:38%%;text-align:left;vertical-align:top;font-weight:normal;color:%1$s">%2$s</th><td style="padding:6px 0;text-align:left;vertical-align:top;font-weight:bold">%3$s</td></tr>',
            esc_attr($colours['muted']),
            esc_html($label),
            wp_kses($value, ['br' => []])
        );
    }
    $title = $heading !== '' ? sprintf('<p style="margin:0 0 8px;font-weight:bold;font-size:17px">%s</p>', esc_html($heading)) : '';
    return sprintf(
        '<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%%" style="margin:0 0 24px;border-collapse:separate"><tr><td style="padding:16px 20px;border:1px solid %1$s;border-radius:3px;text-align:left">%2$s<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%%">%3$s</table></td></tr></table>',
        esc_attr(wc_hex_lighter($colours['muted'], 55)),
        $title,
        $cells
    );
}

function saggar_bank_account(): array
{
    $accounts = get_option('woocommerce_bacs_accounts', []);
    $account = is_array($accounts) && isset($accounts[0]) && is_array($accounts[0]) ? $accounts[0] : [];
    return array_merge(['account_name' => '', 'sort_code' => '', 'account_number' => '', 'bank_name' => ''], $account);
}

function saggar_studio_postal_lines(): array
{
    $countries = WC()->countries;
    return array_values(array_filter([
        get_bloginfo('name'),
        $countries->get_base_address(),
        $countries->get_base_address_2(),
        $countries->get_base_city(),
        $countries->get_base_postcode(),
    ]));
}

function saggar_payment_reference(WC_Order $order): string
{
    return 'SAGGAR ' . $order->get_order_number();
}

function saggar_plain_money(float $amount, WC_Order $order): string
{
    return html_entity_decode(wp_strip_all_tags(wc_price($amount, ['currency' => $order->get_currency()])), ENT_QUOTES, 'UTF-8');
}

function saggar_order_piece_count(WC_Order $order): int
{
    return (int) $order->get_item_count();
}

function saggar_order_pots_are(WC_Order $order): string
{
    return saggar_order_piece_count($order) === 1 ? __('Your pot is', 'saggar') : __('Your pots are', 'saggar');
}

function saggar_awaits_offline_payment(WC_Order $order): bool
{
    return $order->has_status('on-hold') && in_array($order->get_payment_method(), SAGGAR_OFFLINE_GATEWAYS, true);
}

function saggar_payment_instructions(WC_Order $order, bool $plain_text = false): string
{
    $total = saggar_plain_money((float) $order->get_total(), $order);
    $account = saggar_bank_account();
    if ($order->get_payment_method() === 'bacs') {
        $rows = [
            __('Amount', 'saggar')         => $total,
            __('Account name', 'saggar')   => esc_html($account['account_name']),
            __('Sort code', 'saggar')      => esc_html($account['sort_code']),
            __('Account number', 'saggar') => esc_html($account['account_number']),
            __('Reference', 'saggar')      => esc_html(saggar_payment_reference($order)),
        ];
        $after = __('Please use the reference exactly as it is written, so the payment finds your order.', 'saggar');
        $heading = __('Paying by bank transfer', 'saggar');
    } else {
        $rows = [
            __('Amount', 'saggar')      => $total,
            __('Payable to', 'saggar')  => esc_html($account['account_name']),
            __('Post it to', 'saggar')  => implode('<br>', array_map('esc_html', saggar_studio_postal_lines())),
            __('On the back', 'saggar') => esc_html(sprintf(__('Order %s', 'saggar'), $order->get_order_number())),
        ];
        $after = __('A cheque takes a few working days to clear once it reaches the studio.', 'saggar');
        $heading = __('Paying by cheque', 'saggar');
    }
    if ($plain_text) {
        return saggar_email_details($rows, true, $heading) . $after . "\n\n";
    }
    return saggar_email_details($rows, false, $heading) . sprintf('<p style="margin:-8px 0 16px">%s</p>', esc_html($after));
}

function saggar_tracking_number(WC_Order $order): string
{
    return (string) $order->get_meta(SAGGAR_TRACKING_META);
}

function saggar_tracking_url(string $number): string
{
    return 'https://www.royalmail.com/track-your-item#/tracking-results/' . rawurlencode($number);
}

function saggar_clean_tracking_number(string $raw): string
{
    return substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($raw)), 0, 30);
}

function saggar_shipping_line(WC_Order $order): string
{
    $parts = array_filter([$order->get_shipping_city(), $order->get_shipping_postcode()]);
    $country = $order->get_shipping_country();
    if ($country !== '' && $country !== WC()->countries->get_base_country()) {
        $parts[] = WC()->countries->get_countries()[$country] ?? $country;
    }
    return implode(', ', $parts);
}

function saggar_admin_payment_line(WC_Order $order): string
{
    if ($order->has_status('on-hold') && $order->get_payment_method() === 'bacs') {
        return sprintf(__('Bank transfer, not in yet. Pack once %1$s arrives with the reference %2$s.', 'saggar'), saggar_plain_money((float) $order->get_total(), $order), saggar_payment_reference($order));
    }
    if ($order->has_status('on-hold') && $order->get_payment_method() === 'cheque') {
        return sprintf(__('Cheque by post, not in yet. Pack once the cheque for %s clears.', 'saggar'), saggar_plain_money((float) $order->get_total(), $order));
    }
    return sprintf(__('%s, paid.', 'saggar'), wp_strip_all_tags($order->get_payment_method_title()));
}

add_filter('woocommerce_email_body_display_section_divider', '__return_false');

add_filter('woocommerce_bacs_email_instructions_order_status', fn() => 'saggar-own-instructions');
add_filter('woocommerce_cheque_email_instructions_order_status', fn() => 'saggar-own-instructions');

add_action('woocommerce_email_before_order_table', function ($order, $sent_to_admin, $plain_text = false) {
    if ($sent_to_admin || !$order instanceof WC_Order || !saggar_awaits_offline_payment($order)) {
        return;
    }
    echo saggar_payment_instructions($order, (bool) $plain_text);
}, 4, 3);

add_filter('woocommerce_email_order_details_heading', function ($heading, $order, $email) {
    return $email instanceof WC_Email && !$email->is_customer_email() ? __('To pack', 'saggar') : $heading;
}, 10, 3);

add_filter('woocommerce_email_format_string', function (string $text, $email) {
    $order = $email instanceof WC_Email ? $email->object : null;
    if (!$order instanceof WC_Order) {
        return $text;
    }
    return strtr($text, [
        '{customer_name}' => $order->get_formatted_billing_full_name(),
        '{order_total}'   => saggar_plain_money((float) $order->get_total(), $order),
    ]);
}, 10, 2);

add_filter('woocommerce_email_styles', function (string $css) {
    return $css . "\n.email-additional-content p,.email-additional-content-aligned p{text-align:left;}\n#body_content table td td.email-additional-content{padding-top:8px;}\n";
});

function saggar_stock_subject_name(WC_Product $product): string
{
    return html_entity_decode(str_replace(' - ', ', ', wp_strip_all_tags($product->get_name())), ENT_QUOTES, 'UTF-8');
}

add_filter('woocommerce_email_subject_low_stock', function ($subject, $product) {
    if (!$product instanceof WC_Product) {
        return $subject;
    }
    return sprintf(__('Low stock: %1$s, %2$d left', 'saggar'), saggar_stock_subject_name($product), (int) $product->get_stock_quantity());
}, 10, 2);

add_filter('woocommerce_email_subject_no_stock', function ($subject, $product) {
    return $product instanceof WC_Product ? sprintf(__('Sold out: %s', 'saggar'), saggar_stock_subject_name($product)) : $subject;
}, 10, 2);

add_action('woocommerce_admin_order_data_after_shipping_address', function ($order) {
    if (!$order instanceof WC_Order) {
        return;
    }
    wp_nonce_field('saggar_tracking', 'saggar_tracking_nonce');
    printf(
        '<p class="form-field form-field-wide"><label for="saggar-tracking">%1$s</label><input type="text" id="saggar-tracking" name="saggar_tracking_number" value="%2$s" placeholder="%3$s" autocomplete="off" spellcheck="false" style="width:100%%"><span class="description">%4$s</span></p>',
        esc_html__('Royal Mail tracking number', 'saggar'),
        esc_attr(saggar_tracking_number($order)),
        esc_attr__('For example AB123456789GB', 'saggar'),
        esc_html__('Fill this in before you mark the order Completed. The customer gets it in the dispatch email with a tracking link.', 'saggar')
    );
});

add_action('woocommerce_process_shop_order_meta', function ($order_id) {
    if (!isset($_POST['saggar_tracking_nonce'], $_POST['saggar_tracking_number'])) {
        return;
    }
    if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['saggar_tracking_nonce'])), 'saggar_tracking') || !current_user_can('edit_shop_orders')) {
        return;
    }
    $order = wc_get_order($order_id);
    if (!$order instanceof WC_Order) {
        return;
    }
    $number = saggar_clean_tracking_number((string) wp_unslash($_POST['saggar_tracking_number']));
    if ($number === saggar_tracking_number($order)) {
        return;
    }
    $number === '' ? $order->delete_meta_data(SAGGAR_TRACKING_META) : $order->update_meta_data(SAGGAR_TRACKING_META, $number);
    $order->save();
}, 20);
