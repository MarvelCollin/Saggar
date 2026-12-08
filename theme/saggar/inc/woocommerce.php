<?php

function saggar_glaze_tiles(string $active, string $base_url, string $param = 'attribute_pa_glaze', array $sold = []): string
{
    $html = '<div class="tiles" data-tiles aria-label="' . esc_attr__('Glaze', 'saggar') . '">';
    foreach (SAGGAR_GLAZES as $slug => $glaze) {
        $is_sold = in_array($slug, $sold, true);
        $html .= sprintf(
            '<a class="tile%s%s" href="%s" data-glaze="%s"%s><span class="tile__chip" style="%s" aria-hidden="true"></span><span class="tile__name">%s</span><span class="tile__sold screen-reader-text">%s</span></a>',
            $slug === $active ? ' is-active' : '',
            $is_sold ? ' is-sold' : '',
            esc_url(add_query_arg($param, $slug, $base_url)),
            esc_attr($slug),
            $slug === $active ? ' aria-current="true"' : '',
            esc_attr(saggar_glaze_style($slug)),
            esc_html($glaze['name']),
            $is_sold ? esc_html__('(sold out)', 'saggar') : ''
        );
    }
    return $html . '</div>';
}

function saggar_request_glaze(string $key, string $fallback = 'celadon'): string
{
    $glaze = isset($_GET[$key]) ? sanitize_key(wp_unslash($_GET[$key])) : '';
    return isset(SAGGAR_GLAZES[$glaze]) ? $glaze : $fallback;
}

add_filter('woocommerce_enqueue_styles', function (array $styles) {
    unset($styles['woocommerce-layout'], $styles['woocommerce-smallscreen'], $styles['woocommerce-general']);
    return $styles;
});

add_action('wp_enqueue_scripts', function () {
    wp_dequeue_style('woocommerce-inline');
}, 99);

add_filter('woocommerce_add_to_cart_fragments', function (array $fragments) {
    $fragments['span.bar__count'] = sprintf('<span class="bar__count" data-count-url="%s">(%d)</span>', esc_url(rest_url('wc/store/v1/cart')), saggar_basket_count());
    return $fragments;
});

add_action('woocommerce_before_variations_form', function () {
    global $product;
    if (!$product instanceof WC_Product_Variable) {
        return;
    }
    $chosen = saggar_request_glaze('attribute_pa_glaze', $product->get_default_attributes()['pa_glaze'] ?? 'celadon');
    echo '<p class="form__label" id="glaze-label">' . esc_html__('Glaze', 'saggar') . '</p>';
    $item = saggar_catalog()[$product->get_slug()] ?? null;
    $sold = $item ? array_keys(array_filter($item['glazes'], fn($rows) => array_sum(array_column($rows, 'stock')) < 1)) : [];
    echo saggar_glaze_tiles($chosen, get_permalink($product->get_id()), 'attribute_pa_glaze', $sold);
});

add_filter('woocommerce_dropdown_variation_attribute_options_args', function (array $args) {
    if (($args['attribute'] ?? '') === 'pa_glaze') {
        $args['class'] = trim(($args['class'] ?? '') . ' is-tiled');
    }
    $args['show_option_none'] = ($args['attribute'] ?? '') === 'pa_glaze' ? __('Choose a glaze', 'saggar') : __('Choose a size', 'saggar');
    return $args;
});

add_filter('woocommerce_reset_variations_link', fn() => '');

add_filter('woocommerce_get_stock_html', function (string $html, WC_Product $product) {
    if (!$product->is_in_stock()) {
        $firing = saggar_firing();
        $subject = sprintf(__('%1$s from Firing %2$d', 'saggar'), wp_strip_all_tags($product->get_name()), $firing['next']);
        $ask = sprintf('mailto:%s?subject=%s', sanitize_email((string) saggar_setting('studio_email')), rawurlencode($subject));
        return sprintf(
            '<p class="stock is-out">%1$s <a href="%2$s">%3$s</a></p>',
            esc_html__('Sold out in this firing.', 'saggar'),
            esc_url($ask, ['mailto']),
            esc_html(sprintf(__('Ask for one from Firing %1$d, out %2$s', 'saggar'), $firing['next'], $firing['next_on']))
        );
    }
    $quantity = $product->get_stock_quantity();
    if ($quantity === null) {
        return $html;
    }
    return sprintf('<p class="stock">%s</p>', esc_html(sprintf(__('%1$d left from Firing %2$d', 'saggar'), $quantity, saggar_firing()['number'])));
}, 10, 2);

add_filter('woocommerce_breadcrumb_defaults', fn($defaults) => array_merge($defaults, ['delimiter' => ' / ', 'wrap_before' => '<nav class="crumbs" aria-label="' . esc_attr__('Breadcrumb', 'saggar') . '">', 'wrap_after' => '</nav>']));

add_filter('loop_shop_per_page', fn() => 24);

add_filter('woocommerce_catalog_orderby', function (array $options) {
    return [
        'menu_order' => __('In kiln order', 'saggar'),
        'price'      => __('Price, low to high', 'saggar'),
        'price-desc' => __('Price, high to low', 'saggar'),
    ];
});

add_filter('woocommerce_default_catalog_orderby', fn() => 'menu_order');

add_filter('woocommerce_product_tabs', fn() => []);

add_filter('woocommerce_output_related_products_args', fn($args) => array_merge($args, ['posts_per_page' => 0]));
remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20);
remove_action('woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15);

add_filter('woocommerce_product_single_add_to_cart_text', fn() => __('Add to basket', 'saggar'));

add_filter('gettext', function (string $translation, string $text, string $domain) {
    if ($domain !== 'woocommerce') {
        return $translation;
    }
    $british = [
        'View cart'            => 'View basket',
        'Cart'                 => 'Basket',
        'Return to cart'       => 'Return to basket',
        'Your cart is currently empty.' => 'Your basket is empty.',
    ];
    return $british[$text] ?? $translation;
}, 10, 3);

function saggar_blocks_wording(): array
{
    return [
        'Cart'                    => __('Basket', 'saggar'),
        'Your cart'               => __('Your basket', 'saggar'),
        'Your Cart'               => __('Your basket', 'saggar'),
        'Cart totals'             => __('Basket total', 'saggar'),
        'Proceed to Checkout'     => __('Go to checkout', 'saggar'),
        'Return to Cart'          => __('Back to basket', 'saggar'),
        'Place Order'             => __('Place order', 'saggar'),
        'Your cart is empty'      => __('Your basket is empty', 'saggar'),
        'Products in cart'        => __('Pieces in your basket', 'saggar'),
        'Remove %s from cart'     => __('Remove %s from basket', 'saggar'),
        'Quantity of %s in your cart.' => __('Quantity of %s in your basket.', 'saggar'),
        '%s has been removed from your cart.' => __('%s has been removed from your basket.', 'saggar'),
        'Estimated total'         => __('Total', 'saggar'),
        'Add coupons'             => __('Add a gift code', 'saggar'),
        'Enter code'              => __('Gift code', 'saggar'),
        'Coupon code'             => __('Gift code', 'saggar'),
        'Order summary'           => __('Your order', 'saggar'),
    ];
}

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_cart') || !(is_cart() || is_checkout())) {
        return;
    }
    $data = ['' => ['domain' => 'woocommerce']];
    foreach (saggar_blocks_wording() as $source => $target) {
        $data[$source] = [$target];
    }
    wp_add_inline_script('wp-i18n', sprintf('wp.i18n.setLocaleData(%s, "woocommerce");', wp_json_encode($data)), 'after');
}, 5);

add_action('template_redirect', function () {
    if (!function_exists('WC') || !WC()->session || !(is_cart() || is_checkout())) {
        return;
    }
    $notices = WC()->session->get('wc_notices', []);
    if (!empty($notices['success'])) {
        unset($notices['success']);
        WC()->session->set('wc_notices', $notices);
    }
});

add_filter('gettext', function (string $translation, string $text, string $domain) {
    if ($domain !== 'woocommerce') {
        return $translation;
    }
    return saggar_blocks_wording()[$text] ?? $translation;
}, 20, 3);

function saggar_eta_banner(string $html): string
{
    if (is_wc_endpoint_url('order-received') || is_wc_endpoint_url('order-pay')) {
        return $html;
    }
    return '<p class="eta-banner">' . esc_html(saggar_eta_line()) . '</p>' . $html;
}

add_filter('render_block_woocommerce/cart', 'saggar_eta_banner');
add_filter('render_block_woocommerce/checkout', 'saggar_eta_banner');

function saggar_order_post_note(WC_Order $order): string
{
    $uk = $order->get_shipping_country() === 'GB' || ($order->get_shipping_country() === '' && $order->get_billing_country() === 'GB');
    if ($order->has_status('on-hold')) {
        $clears = $order->get_payment_method() === 'bacs' ? __('your bank transfer clears', 'saggar') : __('your payment clears', 'saggar');
        return $uk
            ? sprintf(__('Your pot is posted the working day %1$s, by Royal Mail Tracked 48, and is with you %2$d working days later. The tracking number comes by email.', 'saggar'), $clears, (int) saggar_setting('uk_days'))
            : sprintf(__('Your pot is posted the working day %s, tracked all the way. The tracking number comes by email.', 'saggar'), $clears);
    }
    $created = $order->get_date_created();
    $eta = saggar_eta($created ? $created->getTimestamp() : null);
    return $uk
        ? sprintf(__('Your pot is posted on %1$s by Royal Mail Tracked 48 and should be with you by %2$s. The tracking number comes by email.', 'saggar'), $eta['posted'], $eta['arrives'])
        : sprintf(__('Your pot is posted on %s, tracked all the way. The tracking number comes by email.', 'saggar'), $eta['posted']);
}

add_action('woocommerce_thankyou', function ($order_id) {
    $order = wc_get_order($order_id);
    if ($order) {
        printf('<p class="eta-banner eta-banner--order">%s</p>', esc_html(saggar_order_post_note($order)));
    }
}, 5);

add_action('woocommerce_email_before_order_table', function ($order, $sent_to_admin, $plain_text, $email = null) {
    if ($sent_to_admin || !$order instanceof WC_Order || !$email || !in_array($email->id, ['customer_on_hold_order', 'customer_processing_order'], true)) {
        return;
    }
    $note = saggar_order_post_note($order);
    echo $plain_text ? esc_html($note) . "\n\n" : '<p style="margin:0 0 16px">' . esc_html($note) . '</p>';
}, 5, 4);

function saggar_selected_variation(WC_Product_Variable $product): ?WC_Product_Variation
{
    $attributes = [];
    foreach (array_keys($product->get_variation_attributes()) as $name) {
        $key = 'attribute_' . sanitize_title($name);
        $value = isset($_REQUEST[$key]) ? wc_clean(wp_unslash($_REQUEST[$key])) : $product->get_variation_default_attribute($name);
        if ($value === '') {
            return null;
        }
        $attributes[$key] = $value;
    }
    $id = WC_Data_Store::load('product')->find_matching_product_variation($product, $attributes);
    $variation = $id ? wc_get_product($id) : null;
    return $variation instanceof WC_Product_Variation ? $variation : null;
}

remove_action('woocommerce_single_variation', 'woocommerce_single_variation', 10);
add_action('woocommerce_single_variation', function () {
    global $product;
    $html = '';
    $variation = $product instanceof WC_Product_Variable ? saggar_selected_variation($product) : null;
    if ($variation) {
        $data = $product->get_available_variation($variation);
        if (is_array($data) && $data['variation_is_visible']) {
            $html = sprintf(
                '<div class="woocommerce-variation-description">%s</div><div class="woocommerce-variation-price">%s</div><div class="woocommerce-variation-availability">%s</div>',
                wp_kses_post($data['variation_description']),
                wp_kses_post($data['price_html']),
                wp_kses_post($data['availability_html'])
            );
        }
    }
    printf('<div class="woocommerce-variation single_variation" role="alert" aria-relevant="additions">%s</div>', $html);
}, 10);

add_action('wp_enqueue_scripts', function () {
    if (is_front_page() && function_exists('is_store_notice_showing') && !is_store_notice_showing()) {
        wp_dequeue_script('woocommerce');
    }
}, 20);

add_filter('script_loader_tag', function (string $tag, string $handle): string {
    if (is_checkout() || !in_array($handle, ['sourcebuster-js', 'wc-order-attribution'], true)) {
        return $tag;
    }
    $script = new WP_HTML_Tag_Processor($tag);
    while ($script->next_tag('script')) {
        if ($script->get_attribute('id') !== $handle . '-js' || !$script->get_attribute('src')) {
            continue;
        }
        $script->set_attribute('data-idle-src', $script->get_attribute('src'));
        $script->set_attribute('type', 'text/plain');
        $script->remove_attribute('src');
    }
    return $script->get_updated_html();
}, 10, 2);

function saggar_whole_basket_vat(WC_Cart $cart, int $rate_id): float
{
    $taxes = $cart->get_taxes();
    return wc_round_tax_total($taxes[$rate_id] ?? 0);
}

add_filter('woocommerce_cart_tax_totals', function (array $totals, WC_Cart $cart): array {
    foreach ($totals as $total) {
        $total->amount = saggar_whole_basket_vat($cart, (int) $total->tax_rate_id);
        $total->formatted_amount = wc_price($total->amount);
    }
    return $totals;
}, 10, 2);

add_action('woocommerce_after_calculate_totals', function (WC_Cart $cart) {
    $cart->set_total_tax(wc_round_tax_total(array_sum($cart->get_taxes())));
});

function saggar_empty_basket_message(): string
{
    $firing = saggar_firing();
    $left = saggar_pieces_left();
    $shelf = $left > 0
        ? sprintf(_n('%1$d piece from Firing %2$d is still on the shelf.', '%1$d pieces from Firing %2$d are still on the shelf.', $left, 'saggar'), $left, $firing['number'])
        : sprintf(__('Firing %d has sold out.', 'saggar'), $firing['number']);
    return $shelf . ' ' . sprintf(__('Firing %1$d opens on %2$s.', 'saggar'), $firing['next'], $firing['next_on']);
}

function saggar_empty_basket(): string
{
    ob_start();
    ?>
    <section class="basket-empty" aria-labelledby="basket-empty-title">
        <h2 id="basket-empty-title" class="basket-empty__title"><?php esc_html_e('Nothing in your basket yet', 'saggar'); ?></h2>
        <p class="basket-empty__text"><?php echo esc_html(saggar_empty_basket_message()); ?></p>
        <a class="pill" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>"><?php esc_html_e('See the shelf', 'saggar'); ?> <span aria-hidden="true">↗</span></a>
    </section>
    <?php
    return (string) ob_get_clean();
}

add_filter('pre_render_block', function ($pre, array $block) {
    if ($pre !== null || is_admin() || ($block['blockName'] ?? '') !== 'woocommerce/cart' || !function_exists('WC') || !WC()->cart || !WC()->cart->is_empty()) {
        return $pre;
    }
    return saggar_empty_basket();
}, 10, 2);

add_filter('render_block_woocommerce/empty-cart-block', function (string $html): string {
    if (!preg_match('/^\s*(<div\s[^>]*>)/', $html, $open)) {
        return $html;
    }
    return $open[1] . saggar_empty_basket() . '</div>';
});

add_action('wp_enqueue_scripts', function () {
    if (is_cart() && WC()->cart && WC()->cart->is_empty()) {
        foreach (['wc-cart', 'selectWoo', 'wc-country-select', 'wc-address-i18n'] as $handle) {
            wp_dequeue_script($handle);
        }
    }
}, 30);

add_action('wp_default_scripts', function (WP_Scripts $scripts) {
    if (is_admin() || !isset($scripts->registered['jquery'])) {
        return;
    }
    $scripts->registered['jquery']->deps = ['jquery-core'];
    foreach (['jquery', 'jquery-core'] as $handle) {
        $scripts->add_data($handle, 'group', 1);
    }
});

add_action('wp_enqueue_scripts', function () {
    foreach (['wc-jquery-blockui', 'jquery-blockui', 'wc-js-cookie', 'js-cookie', 'woocommerce', 'wc-single-product', 'wc-add-to-cart'] as $handle) {
        wp_script_add_data($handle, 'group', 1);
    }
}, 40);

add_filter('woocommerce_coupon_error', function (string $message, int $code, $coupon): string {
    $name = $coupon instanceof WC_Coupon ? strtoupper($coupon->get_code()) : '';
    $wording = [
        WC_Coupon::E_WC_COUPON_NOT_EXIST              => sprintf(__('We do not have a gift code called %s. Check the spelling, or write to the studio.', 'saggar'), $name),
        WC_Coupon::E_WC_COUPON_EXPIRED                => sprintf(__('The gift code %s has run out.', 'saggar'), $name),
        WC_Coupon::E_WC_COUPON_USAGE_LIMIT_REACHED    => sprintf(__('The gift code %s has already been used.', 'saggar'), $name),
        WC_Coupon::E_WC_COUPON_ALREADY_APPLIED        => sprintf(__('The gift code %s is already on this order.', 'saggar'), $name),
        WC_Coupon::E_WC_COUPON_PLEASE_ENTER           => __('Type a gift code first.', 'saggar'),
    ];
    return $wording[$code] ?? $message;
}, 10, 3);

add_filter('authenticate', function ($user) {
    if (!is_wp_error($user) || !array_intersect($user->get_error_codes(), ['invalid_username', 'invalid_email', 'incorrect_password'])) {
        return $user;
    }
    return new WP_Error('saggar_login', __('That email and password do not match an account here. Try again, or reset your password.', 'saggar'));
}, 99);
