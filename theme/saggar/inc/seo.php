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
        $text = has_excerpt($post) ? get_the_excerpt($post) : $post->post_content;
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

add_action('wp_head', function () {
    if (saggar_seo_noindex()) {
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

add_action('wp_footer', function () {
    if (!is_front_page()) {
        return;
    }
    $data = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Store',
        'name'        => get_bloginfo('name'),
        'description' => get_bloginfo('description'),
        'url'         => home_url('/'),
        'image'       => saggar_media('albion-works-kilns', 1400),
        'email'       => saggar_setting('studio_email'),
        'address'     => [
            '@type'           => 'PostalAddress',
            'streetAddress'   => saggar_setting('studio_street'),
            'addressLocality' => saggar_setting('studio_town'),
            'postalCode'      => saggar_setting('studio_postcode'),
            'addressCountry'  => 'GB',
        ],
    ];
    printf('<script type="application/ld+json">%s</script>' . "\n", wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
});

add_filter('woocommerce_structured_data_product', function (array $markup) {
    unset($markup['review'], $markup['aggregateRating']);
    return $markup;
});

add_action('init', function () {
    if (function_exists('WC') && isset(WC()->structured_data)) {
        remove_action('woocommerce_review_meta', [WC()->structured_data, 'generate_review_data'], 20);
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
