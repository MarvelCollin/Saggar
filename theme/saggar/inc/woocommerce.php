<?php

function saggar_glaze_tiles(string $active, string $base_url, string $param = 'attribute_pa_glaze'): string
{
    $html = '<div class="tiles" data-tiles aria-label="' . esc_attr__('Glaze', 'saggar') . '">';
    foreach (SAGGAR_GLAZES as $slug => $glaze) {
        $html .= sprintf(
            '<a class="tile%s" href="%s" data-glaze="%s"%s><span class="tile__chip" style="%s" aria-hidden="true"></span><span class="tile__name">%s</span></a>',
            $slug === $active ? ' is-active' : '',
            esc_url(add_query_arg($param, $slug, $base_url)),
            esc_attr($slug),
            $slug === $active ? ' aria-current="true"' : '',
            esc_attr(saggar_glaze_style($slug)),
            esc_html($glaze['name'])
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
    $fragments['span.bar__count'] = '<span class="bar__count">' . esc_html((string) saggar_basket_count()) . '</span>';
    return $fragments;
});

add_action('woocommerce_before_variations_form', function () {
    global $product;
    if (!$product instanceof WC_Product_Variable) {
        return;
    }
    $chosen = saggar_request_glaze('attribute_pa_glaze', $product->get_default_attributes()['pa_glaze'] ?? 'celadon');
    echo '<p class="form__label" id="glaze-label">' . esc_html__('Glaze', 'saggar') . '</p>';
    echo saggar_glaze_tiles($chosen, get_permalink($product->get_id()));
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
        return '<p class="stock is-out">' . esc_html__('Sold out in this firing', 'saggar') . '</p>';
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
