<?php

$store_options = [
    'woocommerce_store_address'        => 'Unit 4, Uttoxeter Road',
    'woocommerce_store_city'           => 'Longton, Stoke-on-Trent',
    'woocommerce_store_postcode'       => 'ST3 1PH',
    'woocommerce_default_country'      => 'GB',
    'woocommerce_currency'             => 'GBP',
    'woocommerce_price_num_decimals'   => '2',
    'woocommerce_weight_unit'          => 'kg',
    'woocommerce_dimension_unit'       => 'cm',
    'woocommerce_calc_taxes'           => 'yes',
    'woocommerce_prices_include_tax'   => 'yes',
    'woocommerce_tax_display_shop'     => 'incl',
    'woocommerce_tax_display_cart'     => 'incl',
    'woocommerce_tax_based_on'         => 'shipping',
    'woocommerce_enable_coupons'       => 'yes',
    'woocommerce_enable_reviews'       => 'no',
    'woocommerce_manage_stock'         => 'yes',
    'woocommerce_ship_to_countries'    => '',
    'woocommerce_allowed_countries'    => 'all',
    'woocommerce_onboarding_profile'   => ['completed' => true, 'skipped' => true],
    'woocommerce_task_list_hidden'     => 'yes',
    'woocommerce_coming_soon'          => 'no',
    'woocommerce_store_pages_only'     => 'no',
    'woocommerce_show_marketplace_suggestions' => 'no',
    'woocommerce_allow_tracking'       => 'no',
    'woocommerce_cart_redirect_after_add' => 'yes',
    'woocommerce_enable_ajax_add_to_cart' => 'no',
];
foreach ($store_options as $key => $value) {
    update_option($key, $value);
}

WC_Install::create_pages();

function saggar_ensure_attribute(string $name, string $label): int
{
    $id = wc_attribute_taxonomy_id_by_name($name);
    if (!$id) {
        $id = wc_create_attribute(['name' => $label, 'slug' => $name, 'type' => 'select', 'order_by' => 'menu_order']);
    }
    $taxonomy = wc_attribute_taxonomy_name($name);
    if (!taxonomy_exists($taxonomy)) {
        register_taxonomy($taxonomy, ['product'], ['hierarchical' => false]);
    }
    return (int) $id;
}

function saggar_ensure_term(string $taxonomy, string $name, string $slug, array $args = []): int
{
    $term = get_term_by('slug', $slug, $taxonomy);
    if ($term) {
        return (int) $term->term_id;
    }
    $made = wp_insert_term($name, $taxonomy, array_merge(['slug' => $slug], $args));
    return (int) $made['term_id'];
}

saggar_ensure_attribute('glaze', 'Glaze');
saggar_ensure_attribute('size', 'Size');

$glazes = [
    'celadon' => ['Celadon', 'A pale grey-green, pooling darker where the glaze runs thick.'],
    'tenmoku' => ['Tenmoku', 'Black-brown iron glaze that breaks to rust on the rims.'],
    'shino'   => ['Shino', 'Cream white with orange flashing where the flame touched.'],
    'ash'     => ['Ash', 'Wood ash from the studio stove, runny and green-gold.'],
    'iron'    => ['Iron', 'A matt rust red, dry to the touch.'],
];
foreach ($glazes as $slug => [$name, $about]) {
    saggar_ensure_term('pa_glaze', $name, $slug, ['description' => $about]);
}

$parent = saggar_ensure_term('product_cat', 'Firing 31', 'firing-31', ['description' => 'Opened Saturday 5 December 2026. Cone 10, 1,280°C, fourteen hours up and two days to cool.']);
$categories = [
    'plates'  => saggar_ensure_term('product_cat', 'Plates', 'plates', ['parent' => $parent]),
    'bowls'   => saggar_ensure_term('product_cat', 'Bowls', 'bowls', ['parent' => $parent]),
    'cups'    => saggar_ensure_term('product_cat', 'Cups', 'cups', ['parent' => $parent]),
    'serving' => saggar_ensure_term('product_cat', 'Serving', 'serving', ['parent' => $parent]),
];

$body = 'Thrown in Etruria Marl, the red clay under Stoke, and fired to cone 10 (1,280°C) in a single reduction firing.';

$catalog = [
    'dinner-plate' => ['Dinner plate', 'plates', ['24cm' => 38, '27cm' => 46], 'A wide, low-rimmed plate for everyday meals. ' . $body . ' From Firing 31. Dishwasher safe; the unglazed foot is left raw.', 1.1],
    'side-plate' => ['Side plate', 'plates', ['20cm' => 28], 'For bread, cake or a small lunch. ' . $body . ' From Firing 31. Dishwasher safe.', 0.6],
    'breakfast-bowl' => ['Breakfast bowl', 'bowls', ['14cm' => 26, '16cm' => 32], 'A deep, steady bowl for porridge, cereal or soup. ' . $body . ' From Firing 31. Dishwasher and microwave safe.', 0.5],
    'pasta-bowl' => ['Pasta bowl', 'bowls', ['22cm' => 42], 'Shallow and broad, with a rim to push against. ' . $body . ' From Firing 31. Dishwasher safe.', 0.9],
    'mug' => ['Mug', 'cups', ['300ml' => 30, '400ml' => 34], 'A pulled handle with room for three fingers. ' . $body . ' From Firing 31. Dishwasher and microwave safe.', 0.4],
    'yunomi' => ['Yunomi', 'cups', ['180ml' => 24], 'A handleless tea cup, thrown thin at the lip. ' . $body . ' From Firing 31.', 0.25],
    'serving-platter' => ['Serving platter', 'serving', ['34cm' => 96], 'An oval platter for a roast or a whole fish. ' . $body . ' From Firing 31. Hand wash recommended.', 2.2],
    'pouring-jug' => ['Pouring jug', 'serving', ['600ml' => 58], 'For milk, gravy or flowers; it pours without dripping. ' . $body . ' From Firing 31.', 0.8],
];

mt_srand(31);
$lines = ["# Saggar catalog, Firing 31", "", "Demo store. Prices in GBP including UK VAT. Every glaze × size variation is in stock.", ""];

foreach ($catalog as $slug => [$title, $cat, $sizes, $short, $weight]) {
    foreach (array_keys($sizes) as $size) {
        saggar_ensure_term('pa_size', $size, sanitize_title($size));
    }

    $existing = get_page_by_path($slug, OBJECT, 'product');
    $product = $existing ? new WC_Product_Variable($existing->ID) : new WC_Product_Variable();
    $product->set_name($title);
    $product->set_slug($slug);
    $product->set_status('publish');
    $product->set_short_description($short);
    $product->set_description($short . "\n\nEvery piece from a firing is a little different: glaze thickness, flashing and the colour of the clay change with where it sat in the kiln. The piece you receive will be from the same firing and glaze as the one you choose, not the one drawn here.");
    $product->set_category_ids([$parent, $categories[$cat]]);
    $product->set_reviews_allowed(false);
    $product->set_menu_order(array_search($slug, array_keys($catalog), true));
    $product->set_weight((string) $weight);

    $glaze_attr = new WC_Product_Attribute();
    $glaze_attr->set_id(wc_attribute_taxonomy_id_by_name('glaze'));
    $glaze_attr->set_name('pa_glaze');
    $glaze_attr->set_options(array_map(fn($g) => get_term_by('slug', $g, 'pa_glaze')->term_id, array_keys($glazes)));
    $glaze_attr->set_visible(true);
    $glaze_attr->set_variation(true);
    $glaze_attr->set_position(0);

    $size_attr = new WC_Product_Attribute();
    $size_attr->set_id(wc_attribute_taxonomy_id_by_name('size'));
    $size_attr->set_name('pa_size');
    $size_attr->set_options(array_map(fn($s) => get_term_by('slug', sanitize_title($s), 'pa_size')->term_id, array_keys($sizes)));
    $size_attr->set_visible(true);
    $size_attr->set_variation(true);
    $size_attr->set_position(1);

    $product->set_attributes([$glaze_attr, $size_attr]);
    $product->set_default_attributes(['pa_glaze' => 'celadon', 'pa_size' => sanitize_title(array_key_first($sizes))]);
    $product_id = $product->save();
    update_post_meta($product_id, '_saggar_firing', '31');

    $existing_variations = [];
    foreach ($product->get_children() as $child_id) {
        $child = wc_get_product($child_id);
        $existing_variations[$child->get_sku()] = $child_id;
    }

    $lines[] = "## {$title} (`{$slug}`, {$cat})";
    $lines[] = "";
    $lines[] = $short;
    $lines[] = "";
    $lines[] = "| SKU | Glaze | Size | Price | Stock |";
    $lines[] = "| --- | --- | --- | --- | --- |";

    foreach (array_keys($glazes) as $glaze) {
        foreach ($sizes as $size => $price) {
            $size_slug = sanitize_title($size);
            $sku = strtoupper("F31-{$slug}-{$glaze}-{$size_slug}");
            $variation = isset($existing_variations[$sku]) ? new WC_Product_Variation($existing_variations[$sku]) : new WC_Product_Variation();
            $variation->set_parent_id($product_id);
            $variation->set_attributes(['pa_glaze' => $glaze, 'pa_size' => $size_slug]);
            $variation->set_sku($sku);
            $variation->set_regular_price((string) $price);
            $variation->set_manage_stock(true);
            $stock = mt_rand(1, 3);
            $variation->set_stock_quantity($stock);
            $variation->set_stock_status('instock');
            $variation->set_status('publish');
            $variation->save();
            $lines[] = "| {$sku} | {$glazes[$glaze][0]} | {$size} | £{$price} | {$stock} |";
        }
    }
    WC_Product_Variable::sync($product_id);
    $lines[] = "";
}

file_put_contents('/scripts/catalog.md', implode("\n", $lines) . "\n");

$coupon_id = wc_get_coupon_id_by_code('firstsaturday');
$coupon = new WC_Coupon($coupon_id ?: 0);
$coupon->set_code('firstsaturday');
$coupon->set_discount_type('percent');
$coupon->set_amount('10');
$coupon->set_minimum_amount('60');
$coupon->set_description('Kiln opening day, first Saturday of the month. Demo coupon.');
$coupon->save();

global $wpdb;
$wpdb->query("DELETE FROM {$wpdb->prefix}woocommerce_tax_rates WHERE tax_rate_country = 'GB'");
WC_Tax::_insert_tax_rate([
    'tax_rate_country'  => 'GB',
    'tax_rate'          => '20.0000',
    'tax_rate_name'     => 'VAT',
    'tax_rate_priority' => 1,
    'tax_rate_compound' => 0,
    'tax_rate_shipping' => 1,
    'tax_rate_order'    => 0,
    'tax_rate_class'    => '',
]);

foreach (WC_Shipping_Zones::get_zones() as $zone_data) {
    WC_Shipping_Zones::delete_zone($zone_data['id']);
}

function saggar_add_flat(WC_Shipping_Zone $zone, string $title, string $cost): void
{
    $instance_id = $zone->add_shipping_method('flat_rate');
    update_option("woocommerce_flat_rate_{$instance_id}_settings", [
        'title'      => $title,
        'tax_status' => 'taxable',
        'cost'       => $cost,
    ]);
}

$uk = new WC_Shipping_Zone();
$uk->set_zone_name('United Kingdom');
$uk->set_zone_order(1);
$uk->add_location('GB', 'country');
$uk->save();
$free_id = $uk->add_shipping_method('free_shipping');
update_option("woocommerce_free_shipping_{$free_id}_settings", [
    'title'            => 'Free UK delivery over £120',
    'requires'         => 'min_amount',
    'min_amount'       => '120',
    'ignore_discounts' => 'no',
]);
saggar_add_flat($uk, 'Royal Mail Tracked 48', '5.416667');

$eu_countries = ['AT','BE','BG','HR','CY','CZ','DK','EE','FI','FR','DE','GR','HU','IE','IT','LV','LT','LU','MT','NL','PL','PT','RO','SK','SI','ES','SE','NO','CH','IS'];
$eu = new WC_Shipping_Zone();
$eu->set_zone_name('Europe');
$eu->set_zone_order(2);
foreach ($eu_countries as $code) {
    $eu->add_location($code, 'country');
}
$eu->save();
saggar_add_flat($eu, 'Tracked to Europe', '18.00');

$rest = new WC_Shipping_Zone(0);
foreach ($rest->get_shipping_methods() as $method) {
    $rest->delete_shipping_method($method->instance_id);
}
saggar_add_flat($rest, 'Tracked worldwide', '32.00');

update_option('woocommerce_cheque_settings', [
    'enabled'      => 'yes',
    'title'        => 'Test payment (cheque)',
    'description'  => 'Demo store: places the order without taking money.',
    'instructions' => 'This is a demo order. Nothing will be charged or posted.',
]);
update_option('woocommerce_bacs_settings', array_merge((array) get_option('woocommerce_bacs_settings', []), [
    'enabled'     => 'yes',
    'title'       => 'Direct bank transfer',
    'description' => 'Pay by bank transfer. Your order ships when the money clears. Demo store.',
]));

$shipping_page = get_page_by_path('shipping-returns');
wp_insert_post([
    'ID'           => $shipping_page ? $shipping_page->ID : 0,
    'post_type'    => 'page',
    'post_status'  => 'publish',
    'post_title'   => 'Shipping & returns',
    'post_name'    => 'shipping-returns',
    'post_content' => implode("\n\n", [
        '<!-- wp:paragraph --><p><em>Demo store: Saggar is a portfolio project and these terms are sample text.</em></p><!-- /wp:paragraph -->',
        '<!-- wp:heading --><h2>When your order leaves</h2><!-- /wp:heading -->',
        '<!-- wp:paragraph --><p>We pack on Mondays and Thursdays. Each piece is wrapped in recycled paper and boxed in corrugated card with no plastic fill. Orders placed on kiln opening day may take up to a week to leave the studio.</p><!-- /wp:paragraph -->',
        '<!-- wp:heading --><h2>Delivery costs</h2><!-- /wp:heading -->',
        '<!-- wp:list --><ul><li>United Kingdom: £6.50 by Royal Mail Tracked 48, free over £120.</li><li>Europe: £18, tracked, 4 to 8 working days. Import duties may be charged on arrival.</li><li>Rest of the world: £32, tracked, 7 to 15 working days.</li></ul><!-- /wp:list -->',
        '<!-- wp:heading --><h2>Breakages</h2><!-- /wp:heading -->',
        '<!-- wp:paragraph --><p>If something arrives broken, send a photograph of the piece and the box within 7 days of delivery and we will replace it from the same firing if one is left, or refund it in full.</p><!-- /wp:paragraph -->',
        '<!-- wp:heading --><h2>Returns</h2><!-- /wp:heading -->',
        '<!-- wp:paragraph --><p>You can return unused pieces within 30 days. Post them back to the studio at your own cost and we refund the price of the pieces within 5 working days of receiving them. Seconds sold at the kiln opening are not returnable.</p><!-- /wp:paragraph -->',
    ]),
]);

$privacy_id = (int) get_option('wp_page_for_privacy_policy');
if ($privacy_id) {
    wp_update_post(['ID' => $privacy_id, 'post_status' => 'publish', 'post_title' => 'Privacy']);
}

wp_delete_post(1, true);
$sample_page = get_page_by_path('sample-page');
if ($sample_page) {
    wp_delete_post($sample_page->ID, true);
}

global $wp_rewrite;
$wp_rewrite->set_permalink_structure('/%postname%/');
WC()->query->init_query_vars();
WC()->query->add_endpoints();
flush_rewrite_rules();
require __DIR__ . '/setup-copy.php';
echo "Store set up\n";
