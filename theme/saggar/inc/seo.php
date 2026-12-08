<?php

function saggar_seo_trim(string $text, int $limit = 158): string
{
    $text = preg_replace('#</h[1-6]>#i', '. ', $text);
    $text = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($text)));
    $text = str_replace('.. ', '. ', $text);
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    $cut = mb_substr($text, 0, $limit - 1);
    $space = mb_strrpos($cut, ' ');
    return rtrim($space ? mb_substr($cut, 0, $space) : $cut, ' ,.;:') . '…';
}

function saggar_seo_shelf_term(): ?WP_Term
{
    $term = get_term_by('slug', 'firing-' . saggar_firing()['number'], 'product_cat');
    return $term instanceof WP_Term ? $term : null;
}

function saggar_seo_is_shelf_term($term): bool
{
    $shelf = saggar_seo_shelf_term();
    return $shelf && $term instanceof WP_Term && $term->term_id === $shelf->term_id;
}

function saggar_seo_paged_url(string $url): string
{
    $paged = max(1, (int) get_query_var('paged'));
    return $paged > 1 ? trailingslashit($url) . user_trailingslashit("page/{$paged}", 'paged') : $url;
}

function saggar_seo_context(): ?array
{
    $site = get_bloginfo('name');
    $fallback = get_bloginfo('description');
    $image = saggar_media('albion-works-kilns', 1400);

    if (is_front_page()) {
        return [
            'title'       => wp_get_document_title(),
            'description' => saggar_seo_trim(sprintf(
                __('%s is a stoneware studio in Longton, Stoke-on-Trent. Plates, bowls, mugs and jugs thrown in Etruria Marl, glazed by hand and sold by the firing.', 'saggar'),
                $site
            )),
            'url'         => home_url('/'),
            'type'        => 'website',
            'image'       => $image,
        ];
    }

    if (function_exists('is_product') && is_product()) {
        $product = wc_get_product(get_queried_object_id());
        if (!$product) {
            return null;
        }
        $image_id = $product->get_image_id();
        return [
            'title'       => $product->get_name() . ' · ' . $site,
            'description' => saggar_seo_trim($product->get_short_description() ?: $product->get_description() ?: $fallback),
            'url'         => get_permalink($product->get_id()),
            'type'        => 'product',
            'image'       => $image_id ? (string) wp_get_attachment_image_url($image_id, 'full') : $image,
            'price'       => $product->get_price(),
        ];
    }

    if (function_exists('is_shop') && is_shop()) {
        $shop = wc_get_page_id('shop');
        return [
            'title'       => wp_get_document_title(),
            'description' => saggar_seo_shop_description(),
            'url'         => saggar_seo_paged_url(get_permalink($shop)),
            'type'        => 'website',
            'image'       => $image,
        ];
    }

    if (is_tax() || is_category() || is_tag()) {
        $term = get_queried_object();
        if (!$term instanceof WP_Term) {
            return null;
        }
        if (saggar_seo_is_shelf_term($term) && function_exists('wc_get_page_permalink')) {
            return [
                'title'       => wp_get_document_title(),
                'description' => saggar_seo_shop_description(),
                'url'         => saggar_seo_paged_url(wc_get_page_permalink('shop')),
                'type'        => 'website',
                'image'       => $image,
            ];
        }
        $link = get_term_link($term);
        return [
            'title'       => wp_get_document_title(),
            'description' => saggar_seo_trim($term->description ?: sprintf(__('%1$s at %2$s, a stoneware studio in Longton.', 'saggar'), $term->name, $site)),
            'url'         => is_wp_error($link) ? home_url('/') : saggar_seo_paged_url($link),
            'type'        => 'website',
            'image'       => $image,
        ];
    }

    if (is_singular()) {
        $post = get_queried_object();
        $text = has_excerpt($post) ? get_the_excerpt($post) : saggar_seo_body_text($post->post_content);
        return [
            'title'       => wp_get_document_title(),
            'description' => saggar_seo_trim(strip_shortcodes(excerpt_remove_blocks($text)) ?: $fallback),
            'url'         => get_permalink($post),
            'type'        => 'article',
            'image'       => has_post_thumbnail($post) ? (string) get_the_post_thumbnail_url($post, 'full') : $image,
        ];
    }

    return null;
}

function saggar_seo_body_text(string $content): string
{
    $blocks = array_filter(parse_blocks($content), fn($block) => in_array($block['blockName'], ['core/paragraph', 'core/list'], true) && stripos($block['innerHTML'], 'portfolio project') === false);
    $text = implode(' ', array_map(fn($block) => wp_strip_all_tags(render_block($block)), $blocks));
    return $text !== '' ? $text : $content;
}

function saggar_seo_shop_description(): string
{
    return saggar_seo_trim(get_post_field('post_excerpt', wc_get_page_id('shop')) ?: __('Every piece left from the current firing at Saggar: plates, bowls, mugs, a jug and a platter in five glazes, thrown and fired in Longton.', 'saggar'));
}

function saggar_seo_noindex(): bool
{
    if (is_search() || is_404()) {
        return true;
    }
    return function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page());
}

function saggar_seo_image_size(string $url): ?array
{
    $roots = [get_theme_file_uri() => get_theme_file_path()];
    $uploads = wp_get_upload_dir();
    $roots[$uploads['baseurl']] = $uploads['basedir'];
    foreach ($roots as $base => $dir) {
        if (str_starts_with($url, $base)) {
            $path = $dir . substr($url, strlen($base));
            $size = is_readable($path) ? getimagesize($path) : false;
            return $size ? [$size[0], $size[1], $size['mime']] : null;
        }
    }
    return null;
}

add_filter('language_attributes', fn(string $output): string => str_replace('lang="en-US"', 'lang="en-GB"', $output));

add_action('wp', function () {
    if (saggar_seo_noindex()) {
        remove_action('wp_head', 'rel_canonical');
    }
});

add_action('wp_head', function () {
    if (saggar_seo_noindex()) {
        printf('<meta name="description" content="%s">' . "
", esc_attr(saggar_seo_trim(sprintf(__('%1$s: %2$s', 'saggar'), wp_get_document_title(), get_bloginfo('description')))));
        return;
    }
    $seo = saggar_seo_context();
    if (!$seo) {
        return;
    }
    $tags = [
        ['name', 'description', $seo['description']],
        ['property', 'og:site_name', get_bloginfo('name')],
        ['property', 'og:locale', 'en_GB'],
        ['property', 'og:type', $seo['type']],
        ['property', 'og:title', $seo['title']],
        ['property', 'og:description', $seo['description']],
        ['property', 'og:url', $seo['url']],
        ['property', 'og:image', $seo['image']],
        ...(($size = saggar_seo_image_size($seo['image'])) ? [['property', 'og:image:width', $size[0]], ['property', 'og:image:height', $size[1]], ['property', 'og:image:type', $size[2]]] : []),
        ['name', 'twitter:card', 'summary_large_image'],
        ['name', 'twitter:title', $seo['title']],
        ['name', 'twitter:description', $seo['description']],
        ['name', 'twitter:image', $seo['image']],
    ];
    if (!empty($seo['price'])) {
        $tags[] = ['property', 'product:price:amount', wc_format_decimal($seo['price'], 2)];
        $tags[] = ['property', 'product:price:currency', get_woocommerce_currency()];
    }
    foreach ($tags as [$attr, $key, $value]) {
        if ($value !== '' && $value !== null) {
            printf('<meta %s="%s" content="%s">' . "\n", $attr, esc_attr($key), esc_attr((string) $value));
        }
    }
    if (!is_singular() || is_front_page()) {
        printf('<link rel="canonical" href="%s">' . "\n", esc_url($seo['url']));
    }
}, 2);

add_filter('wp_robots', function (array $robots) {
    if (saggar_seo_noindex()) {
        $robots['noindex'] = true;
        $robots['follow'] = true;
    }
    return $robots;
});

const SAGGAR_SEO_WEEKDAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
const SAGGAR_SEO_RETURN_DAYS = 30;
const SAGGAR_SEO_TRANSIT_ZONED = [4, 8];
const SAGGAR_SEO_TRANSIT_REST = [7, 15];
const SAGGAR_SEO_VARIANT_PROPERTIES = ['pa_glaze' => 'color', 'pa_size' => 'size'];

function saggar_seo_id(string $fragment): string
{
    return home_url('/') . '#' . $fragment;
}

function saggar_seo_ref(string $fragment): array
{
    return ['@id' => saggar_seo_id($fragment)];
}

function saggar_seo_schema_days(): array
{
    return array_map(fn($day) => 'https://schema.org/' . $day, SAGGAR_SEO_WEEKDAYS);
}

function saggar_seo_days(int $min, int $max): array
{
    return ['@type' => 'QuantitativeValue', 'minValue' => $min, 'maxValue' => $max, 'unitCode' => 'DAY'];
}

function saggar_seo_money(float $amount, array $extra = []): array
{
    return array_merge(['@type' => 'MonetaryAmount', 'currency' => get_woocommerce_currency()], $extra, ['value' => round($amount, 2)]);
}

function saggar_seo_regions(array $countries)
{
    $regions = array_map(fn($code) => ['@type' => 'DefinedRegion', 'addressCountry' => $code], array_values($countries));
    return count($regions) === 1 ? $regions[0] : $regions;
}

function saggar_seo_cutoff_time(): string
{
    $zone = new DateTimeZone('Europe/London');
    return sprintf('%02d:00:00%s', (int) saggar_setting('post_cutoff'), (new DateTimeImmutable('now', $zone))->format('P'));
}

function saggar_seo_rate_with_tax(WC_Shipping_Method $method, string $country): ?float
{
    $cost = $method->get_instance_option('cost');
    if (!is_numeric($cost)) {
        return null;
    }
    $cost = (float) $cost;
    if ($method->get_instance_option('tax_status') !== 'taxable' || !wc_tax_enabled()) {
        return round($cost, 2);
    }
    $rates = WC_Tax::find_shipping_rates(['country' => $country, 'state' => '', 'postcode' => '', 'city' => '', 'tax_class' => '']);
    return round($cost + array_sum(WC_Tax::calc_tax($cost, $rates, false)), 2);
}

function saggar_seo_shipping_zones(): array
{
    static $zones = null;
    if ($zones !== null) {
        return $zones;
    }
    $zones = [];
    if (!class_exists('WC_Shipping_Zones')) {
        return $zones;
    }
    $base = WC()->countries->get_base_country();
    $zoned = [];
    $entries = array_map(fn($zone) => new WC_Shipping_Zone($zone['id']), WC_Shipping_Zones::get_zones());
    $entries[] = new WC_Shipping_Zone(0);
    foreach ($entries as $zone) {
        $countries = array_values(array_unique(array_map(
            fn($location) => $location->code,
            array_filter($zone->get_zone_locations(), fn($location) => $location->type === 'country')
        )));
        $rest = $zone->get_id() === 0;
        if ($rest) {
            $countries = array_values(array_diff(array_keys(WC()->countries->get_shipping_countries()), $zoned));
        }
        $zoned = array_merge($zoned, $countries);
        if (!$countries) {
            continue;
        }
        $cost = null;
        $free_from = null;
        foreach ($zone->get_shipping_methods(true) as $method) {
            if ($method->id === 'flat_rate') {
                $cost = saggar_seo_rate_with_tax($method, $countries[0]);
            }
            if ($method->id === 'free_shipping' && $method->get_instance_option('requires') === 'min_amount') {
                $free_from = (float) $method->get_instance_option('min_amount');
            }
        }
        if ($cost === null) {
            continue;
        }
        $domestic = in_array($base, $countries, true);
        $zones[] = [
            'key'       => sanitize_title($domestic ? $base : ($rest ? 'world' : $zone->get_zone_name())),
            'name'      => $rest ? __('Tracked worldwide', 'saggar') : $zone->get_zone_name(),
            'countries' => $countries,
            'rest'      => $rest,
            'domestic'  => $domestic,
            'cost'      => $cost,
            'free_from' => $free_from,
            'transit'   => $domestic ? [1, max(1, (int) saggar_setting('uk_days'))] : ($rest ? SAGGAR_SEO_TRANSIT_REST : SAGGAR_SEO_TRANSIT_ZONED),
        ];
    }
    return $zones;
}

function saggar_seo_shipping_service(): array
{
    $conditions = [];
    foreach (saggar_seo_shipping_zones() as $zone) {
        $base = [
            '@type'       => 'ShippingConditions',
            'transitTime' => ['@type' => 'ServicePeriod', 'duration' => saggar_seo_days(...$zone['transit']), 'businessDays' => saggar_seo_schema_days()],
        ];
        if (!$zone['rest']) {
            $base = array_merge(['@type' => 'ShippingConditions', 'shippingDestination' => saggar_seo_regions($zone['countries'])], $base);
        }
        if ($zone['free_from']) {
            $conditions[] = array_merge($base, [
                'orderValue'   => ['@type' => 'MonetaryAmount', 'currency' => get_woocommerce_currency(), 'maxValue' => round($zone['free_from'] - 0.01, 2)],
                'shippingRate' => saggar_seo_money($zone['cost']),
            ]);
            $conditions[] = array_merge($base, [
                'orderValue'   => ['@type' => 'MonetaryAmount', 'currency' => get_woocommerce_currency(), 'minValue' => $zone['free_from']],
                'shippingRate' => saggar_seo_money(0),
            ]);
            continue;
        }
        $conditions[] = array_merge($base, ['shippingRate' => saggar_seo_money($zone['cost'])]);
    }
    return [
        '@type'              => 'ShippingService',
        '@id'                => saggar_seo_id('shipping'),
        'name'               => __('Tracked post from the studio', 'saggar'),
        'handlingTime'       => [
            '@type'        => 'ServicePeriod',
            'cutoffTime'   => saggar_seo_cutoff_time(),
            'duration'     => saggar_seo_days(0, 1),
            'businessDays' => saggar_seo_schema_days(),
        ],
        'shippingConditions' => $conditions,
    ];
}

function saggar_seo_offer_shipping(float $price): array
{
    static $printed = [];
    $details = [];
    foreach (saggar_seo_shipping_zones() as $zone) {
        $free = $zone['free_from'] && $price >= $zone['free_from'];
        $fragment = 'shipping-' . $zone['key'] . ($free ? '-free' : '');
        if (isset($printed[$fragment])) {
            $details[] = saggar_seo_ref($fragment);
            continue;
        }
        $printed[$fragment] = true;
        $details[] = [
            '@type'               => 'OfferShippingDetails',
            '@id'                 => saggar_seo_id($fragment),
            'shippingDestination' => saggar_seo_regions($zone['countries']),
            'shippingRate'        => saggar_seo_money($free ? 0 : $zone['cost']),
            'deliveryTime'        => [
                '@type'        => 'ShippingDeliveryTime',
                'cutoffTime'   => saggar_seo_cutoff_time(),
                'businessDays' => ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => saggar_seo_schema_days()],
                'handlingTime' => saggar_seo_days(0, 1),
                'transitTime'  => saggar_seo_days(...$zone['transit']),
            ],
        ];
    }
    return $details;
}

function saggar_seo_returns_page_url(): string
{
    $page = get_page_by_path('shipping-returns');
    return $page ? (string) get_permalink($page) : home_url('/');
}

function saggar_seo_return_policy(): array
{
    $countries = [];
    foreach (saggar_seo_shipping_zones() as $zone) {
        if (!$zone['rest']) {
            $countries = array_merge($countries, $zone['countries']);
        }
    }
    return [
        '@type'                => 'MerchantReturnPolicy',
        '@id'                  => saggar_seo_id('return-policy'),
        'applicableCountry'    => array_slice(array_values(array_unique($countries)), 0, 50),
        'returnPolicyCountry'  => WC()->countries->get_base_country(),
        'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
        'merchantReturnDays'   => SAGGAR_SEO_RETURN_DAYS,
        'returnMethod'         => 'https://schema.org/ReturnByMail',
        'returnFees'           => 'https://schema.org/ReturnFeesCustomerResponsibility',
        'merchantReturnLink'   => saggar_seo_returns_page_url(),
    ];
}

function saggar_seo_address(): array
{
    return [
        '@type'           => 'PostalAddress',
        'streetAddress'   => saggar_setting('studio_street'),
        'addressLocality' => saggar_setting('studio_town'),
        'postalCode'      => saggar_setting('studio_postcode'),
        'addressCountry'  => 'GB',
    ];
}

function saggar_seo_logo(): ?array
{
    $icon = (int) get_option('site_icon');
    $source = $icon ? wp_get_attachment_image_src($icon, 'full') : false;
    if (!$source) {
        return null;
    }
    return [
        '@type'      => 'ImageObject',
        '@id'        => saggar_seo_id('logo'),
        'url'        => $source[0],
        'contentUrl' => $source[0],
        'width'      => (int) $source[1],
        'height'     => (int) $source[2],
        'caption'    => get_bloginfo('name'),
    ];
}

function saggar_seo_organization(): array
{
    return array_filter([
        '@type'                   => 'Organization',
        '@id'                     => saggar_seo_id('organization'),
        'name'                    => get_bloginfo('name'),
        'description'             => get_bloginfo('description'),
        'url'                     => home_url('/'),
        'logo'                    => saggar_seo_logo(),
        'image'                   => saggar_media('albion-works-kilns', 1400),
        'email'                   => saggar_setting('studio_email'),
        'address'                 => saggar_seo_address(),
        'hasMerchantReturnPolicy' => function_exists('WC') ? saggar_seo_return_policy() : null,
        'hasShippingService'      => function_exists('WC') ? saggar_seo_shipping_service() : null,
    ]);
}

function saggar_seo_sku(WC_Product $product): string
{
    if ($product->get_sku() !== '') {
        return $product->get_sku();
    }
    if ($product instanceof WC_Product_Variation) {
        $parent = wc_get_product($product->get_parent_id());
        $values = array_map('strtoupper', array_filter($product->get_attributes()));
        return implode('-', array_merge([$parent ? saggar_seo_sku($parent) : 'SAG-' . $product->get_id()], $values));
    }
    return 'SAG-' . strtoupper($product->get_slug());
}

function saggar_seo_gtin(WC_Product $product): array
{
    $data = WC()->structured_data;
    $gtin = $data->prepare_gtin($product->get_global_unique_id());
    return $data->is_valid_gtin($gtin) ? ['gtin' => $gtin] : [];
}

function saggar_seo_availability(WC_Product $product): string
{
    $status = ['instock' => 'InStock', 'onbackorder' => 'BackOrder'];
    return 'https://schema.org/' . ($status[$product->get_stock_status()] ?? 'OutOfStock');
}

function saggar_seo_offer(WC_Product $product, string $url): array
{
    $price = (float) wc_get_price_to_display($product);
    return [
        '@type'                   => 'Offer',
        'url'                     => $url,
        'price'                   => wc_format_decimal($price, wc_get_price_decimals()),
        'priceCurrency'           => get_woocommerce_currency(),
        'availability'            => saggar_seo_availability($product),
        'itemCondition'           => 'https://schema.org/NewCondition',
        'shippingDetails'         => saggar_seo_offer_shipping($price),
        'hasMerchantReturnPolicy' => saggar_seo_ref('return-policy'),
        'seller'                  => saggar_seo_ref('organization'),
    ];
}

function saggar_seo_brand(): array
{
    return ['@type' => 'Brand', 'name' => get_bloginfo('name')];
}

function saggar_seo_variants(WC_Product_Variable $product, string $group_id): array
{
    $variants = [];
    foreach ($product->get_children() as $child_id) {
        $variation = wc_get_product($child_id);
        if (!$variation instanceof WC_Product_Variation || !$variation->variation_is_visible() || $variation->get_price() === '') {
            continue;
        }
        $url = $variation->get_permalink();
        $named = [];
        $properties = [];
        foreach ($variation->get_attributes() as $taxonomy => $slug) {
            $term = taxonomy_exists($taxonomy) ? get_term_by('slug', $slug, $taxonomy) : null;
            $label = $term ? $term->name : $slug;
            $named[] = $label;
            if (isset(SAGGAR_SEO_VARIANT_PROPERTIES[$taxonomy])) {
                $properties[SAGGAR_SEO_VARIANT_PROPERTIES[$taxonomy]] = $label;
            }
        }
        $image = $variation->get_image_id() ?: $product->get_image_id();
        $variants[] = array_merge([
            '@type'                => 'Product',
            '@id'                  => $url . '#product',
            'name'                 => implode(', ', array_merge([wp_strip_all_tags($product->get_name())], $named)),
            'url'                  => $url,
            'sku'                  => saggar_seo_sku($variation),
            'inProductGroupWithID' => $group_id,
            'image'                => $image ? (string) wp_get_attachment_url((int) $image) : saggar_media('albion-works-kilns', 1400),
            'brand'                => saggar_seo_brand(),
        ], $properties, saggar_seo_gtin($variation), [
            'offers' => saggar_seo_offer($variation, $url),
        ]);
    }
    return $variants;
}

function saggar_seo_product(array $markup, WC_Product $product): array
{
    $markup = array_diff_key($markup, array_flip(['review', 'aggregateRating', 'offers', 'sku']));
    $markup['brand'] = saggar_seo_brand();
    $markup['material'] = __('Stoneware', 'saggar');
    if ($product instanceof WC_Product_Variable) {
        $group_id = saggar_seo_sku($product);
        $variants = saggar_seo_variants($product, $group_id);
        if ($variants) {
            $varies = array_values(array_intersect_key(SAGGAR_SEO_VARIANT_PROPERTIES, $product->get_variation_attributes()));
            return array_merge($markup, [
                '@type'          => 'ProductGroup',
                'productGroupID' => $group_id,
                'variesBy'       => array_map(fn($property) => 'https://schema.org/' . $property, $varies),
                'hasVariant'     => $variants,
            ]);
        }
    }
    return array_merge($markup, [
        'sku'    => saggar_seo_sku($product),
        'offers' => saggar_seo_offer($product, (string) get_permalink($product->get_id())),
    ]);
}

add_filter('woocommerce_structured_data_product', 'saggar_seo_product', 10, 2);

add_filter('woocommerce_structured_data_breadcrumblist', function (array $markup) {
    $home = untrailingslashit(home_url());
    $shelf = saggar_seo_shelf_term();
    $shelf_link = $shelf ? get_term_link($shelf) : '';
    foreach ($markup['itemListElement'] ?? [] as $key => $element) {
        $id = $element['item']['@id'] ?? '';
        if ($id === $home) {
            $markup['itemListElement'][$key]['item']['@id'] = home_url('/');
        }
        if ($shelf_link && !is_wp_error($shelf_link) && $id === $shelf_link) {
            $markup['itemListElement'][$key]['item']['@id'] = wc_get_page_permalink('shop');
        }
    }
    return $markup;
});

function saggar_seo_woocommerce_graph(): array
{
    if (!function_exists('WC') || !isset(WC()->structured_data)) {
        return [];
    }
    return array_values(array_filter(WC()->structured_data->get_data(), fn($node) => ($node['@type'] ?? '') !== 'WebSite'));
}

function saggar_seo_shelf_graph(): array
{
    global $wp_query;
    $shop = wc_get_page_permalink('shop');
    $crumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => __('Home', 'saggar'), 'item' => home_url('/')], ['@type' => 'ListItem', 'position' => 2, 'name' => get_the_title(wc_get_page_id('shop')), 'item' => $shop]];
    $term = get_queried_object();
    if ($term instanceof WP_Term && !saggar_seo_is_shelf_term($term)) {
        $crumbs[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $term->name, 'item' => get_term_link($term)];
    }
    $items = [];
    foreach ($wp_query->posts as $index => $post) {
        $items[] = ['@type' => 'ListItem', 'position' => $index + 1, 'url' => get_permalink($post), 'name' => get_the_title($post)];
    }
    return [
        ['@type' => 'BreadcrumbList', 'itemListElement' => $crumbs],
        ['@type' => 'ItemList', 'itemListOrder' => 'https://schema.org/ItemListUnordered', 'numberOfItems' => count($items), 'itemListElement' => $items],
    ];
}

function saggar_seo_page_graph(): array
{
    if (function_exists('is_shop') && (is_shop() || is_product_taxonomy()) && !is_search()) {
        return saggar_seo_shelf_graph();
    }
    if (!is_front_page()) {
        return [];
    }
    return [[
        '@type'      => 'WebSite',
        '@id'        => saggar_seo_id('website'),
        'name'       => get_bloginfo('name'),
        'url'        => home_url('/'),
        'inLanguage' => 'en-GB',
        'publisher'  => saggar_seo_ref('organization'),
        'potentialAction' => [
            '@type'       => 'SearchAction',
            'target'      => ['@type' => 'EntryPoint', 'urlTemplate' => add_query_arg(['post_type' => 'product'], home_url('/')) . '&s={search_term_string}'],
            'query-input' => 'required name=search_term_string',
        ],
    ], [
        '@type'       => 'Store',
        'name'        => get_bloginfo('name'),
        'description' => get_bloginfo('description'),
        'url'         => home_url('/'),
        'image'       => saggar_media('albion-works-kilns', 1400),
        'email'       => saggar_setting('studio_email'),
        'address'     => saggar_seo_address(),
    ]];
}

add_action('wp_footer', function () {
    $graph = array_merge([saggar_seo_organization()], saggar_seo_page_graph(), saggar_seo_woocommerce_graph());
    printf(
        '<script type="application/ld+json">%s</script>' . "\n",
        wp_json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
    );
}, 10);

add_action('init', function () {
    if (function_exists('WC') && isset(WC()->structured_data)) {
        remove_action('woocommerce_review_meta', [WC()->structured_data, 'generate_review_data'], 20);
        remove_action('wp_footer', [WC()->structured_data, 'output_structured_data'], 10);
    }
}, 20);

function saggar_private_pages(): array
{
    if (!function_exists('wc_get_page_id')) {
        return [];
    }
    return array_values(array_filter([wc_get_page_id('cart'), wc_get_page_id('checkout'), wc_get_page_id('myaccount')], fn($id) => $id > 0));
}

add_filter('wp_sitemaps_posts_query_args', function (array $args, string $post_type) {
    if ($post_type === 'page') {
        $args['post__not_in'] = array_merge($args['post__not_in'] ?? [], saggar_private_pages());
    }
    return $args;
}, 10, 2);

add_action('pre_get_posts', function (WP_Query $query) {
    if (!is_admin() && $query->is_main_query() && $query->is_search()) {
        $query->set('post__not_in', array_merge((array) $query->get('post__not_in'), saggar_private_pages()));
    }
});

add_filter('wp_sitemaps_taxonomies_query_args', function (array $args, string $taxonomy) {
    $shelf = $taxonomy === 'product_cat' ? saggar_seo_shelf_term() : null;
    if ($shelf) {
        $args['exclude'] = array_merge((array) ($args['exclude'] ?? []), [$shelf->term_id]);
    }
    return $args;
}, 10, 2);
