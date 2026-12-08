<?php

function saggar_day(string $iso, bool $with_year = false): string
{
    $zone = new DateTimeZone('Europe/London');
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $iso, $zone);
    if (!$date) {
        return $iso;
    }
    return wp_date($with_year ? 'l j F Y' : 'l j F', $date->setTime(12, 0)->getTimestamp(), $zone);
}

function saggar_eta(?int $now = null): array
{
    $zone = new DateTimeZone('Europe/London');
    $at = (new DateTimeImmutable('@' . ($now ?? time())))->setTimezone($zone);
    $working = fn(DateTimeImmutable $d): bool => (int) $d->format('N') < 6 && !in_array($d->format('m-d'), ['12-25', '12-26', '01-01'], true);
    $posted = $at;
    if (!$working($posted) || (int) $posted->format('G') >= (int) saggar_setting('post_cutoff')) {
        do {
            $posted = $posted->modify('+1 day');
        } while (!$working($posted));
    }
    $arrives = $posted;
    for ($i = 0; $i < max(1, (int) saggar_setting('uk_days')); $i++) {
        do {
            $arrives = $arrives->modify('+1 day');
        } while (!$working($arrives));
    }
    $label = fn(DateTimeImmutable $d): string => wp_date('l j F', $d->setTime(12, 0)->getTimestamp(), $zone);
    return [
        'today'   => $posted->format('Y-m-d') === $at->format('Y-m-d'),
        'cutoff'  => gmdate('ga', (int) saggar_setting('post_cutoff') * HOUR_IN_SECONDS),
        'posted'  => $label($posted),
        'arrives' => $label($arrives),
    ];
}

function saggar_eta_line(): string
{
    $eta = saggar_eta();
    return $eta['today']
        ? sprintf(__('Order before %1$s and it is posted today, with you by %2$s in the UK.', 'saggar'), $eta['cutoff'], $eta['arrives'])
        : sprintf(__('Posted on %1$s, with you by %2$s in the UK.', 'saggar'), $eta['posted'], $eta['arrives']);
}

function saggar_firing(): array
{
    $s = saggar_settings();
    return [
        'number'     => (int) $s['firing_number'],
        'pieces'     => (int) $s['firing_pieces'],
        'opened_iso' => $s['firing_opened'],
        'opened'     => saggar_day($s['firing_opened'], true),
        'next'       => (int) $s['next_number'],
        'next_in'    => saggar_day($s['next_in']),
        'next_on'    => saggar_day($s['next_on']),
    ];
}

function saggar_catalog(): array
{
    static $catalog = null;
    if ($catalog !== null) {
        return $catalog;
    }
    if (!function_exists('wc_get_products')) {
        return $catalog = [];
    }
    $cached = get_transient('saggar_catalog');
    if (is_array($cached)) {
        return $catalog = $cached;
    }

    $products = wc_get_products(['limit' => -1, 'status' => 'publish', 'type' => 'variable']);
    $catalog = [];
    foreach ($products as $product) {
        $catalog[$product->get_slug()] = saggar_product_entry($product);
    }
    uksort($catalog, fn($a, $b) => array_search($a, SAGGAR_SHAPES, true) <=> array_search($b, SAGGAR_SHAPES, true));
    set_transient('saggar_catalog', $catalog, DAY_IN_SECONDS);
    return $catalog;
}

function saggar_forget_catalog(): void
{
    delete_transient('saggar_catalog');
}

foreach ([
    'woocommerce_update_product',
    'woocommerce_new_product',
    'woocommerce_update_product_variation',
    'woocommerce_new_product_variation',
    'woocommerce_delete_product',
    'woocommerce_trash_product',
    'woocommerce_product_set_stock',
    'woocommerce_variation_set_stock',
    'woocommerce_product_set_stock_status',
    'woocommerce_variation_set_stock_status',
    'woocommerce_reduce_order_stock',
    'woocommerce_restore_order_stock',
    'edited_pa_glaze',
    'edited_pa_size',
] as $hook) {
    add_action($hook, 'saggar_forget_catalog');
}

function saggar_product_entry(WC_Product_Variable $product): array
{
    $sizes = [];
    $glazes = [];
    $images = [];
    $from = null;
    $left = 0;

    foreach ($product->get_children() as $child_id) {
        $variation = wc_get_product($child_id);
        if (!$variation || !$variation->is_purchasable()) {
            continue;
        }
        $attributes = $variation->get_attributes();
        $glaze = $attributes['pa_glaze'] ?? '';
        $size = $attributes['pa_size'] ?? '';
        if ($glaze === '' || $size === '') {
            continue;
        }
        $size_term = get_term_by('slug', $size, 'pa_size');
        $sizes[$size] = $size_term ? $size_term->name : $size;
        $price = (float) $variation->get_price();
        $stock = $variation->is_in_stock() ? (int) $variation->get_stock_quantity() : 0;
        $from = $from === null ? $price : min($from, $price);
        $left += $stock;
        if (!isset($images[$glaze]) && $variation->get_image_id()) {
            $images[$glaze] = [
                'large' => (string) wp_get_attachment_image_url($variation->get_image_id(), 'woocommerce_single'),
                'thumb' => (string) wp_get_attachment_image_url($variation->get_image_id(), 'woocommerce_gallery_thumbnail'),
            ];
        }
        $glazes[$glaze][$size] = [
            'price' => $price,
            'stock' => $stock,
            'add'   => add_query_arg([
                'add-to-cart'        => $product->get_id(),
                'variation_id'       => $child_id,
                'attribute_pa_glaze' => $glaze,
                'attribute_pa_size'  => $size,
            ], wc_get_cart_url()),
        ];
    }

    uksort($sizes, fn($a, $b) => (int) $a <=> (int) $b);

    $views = get_post_meta($product->get_id(), '_saggar_views', true);
    if (is_array($views)) {
        foreach ($views as $glaze => $ids) {
            foreach (SAGGAR_VIEWS as $view) {
                if (empty($ids[$view])) {
                    continue;
                }
                $key = $view === 'hero' ? 'large' : $view;
                $images[$glaze][$key] = (string) wp_get_attachment_image_url($ids[$view], 'woocommerce_single');
                if ($view === 'hero') {
                    $images[$glaze]['large_srcset'] = (string) wp_get_attachment_image_srcset($ids[$view], 'full');
                }
                $images[$glaze][$view === 'hero' ? 'thumb' : "{$view}_thumb"] = (string) wp_get_attachment_image_url($ids[$view], 'woocommerce_gallery_thumbnail');
            }
        }
    }

    return [
        'id'     => $product->get_id(),
        'slug'   => $product->get_slug(),
        'name'   => $product->get_name(),
        'url'    => get_permalink($product->get_id()),
        'short'  => wp_strip_all_tags($product->get_short_description()),
        'sizes'  => $sizes,
        'glazes' => $glazes,
        'images' => $images,
        'from'   => (float) $from,
        'left'   => $left,
    ];
}

const SAGGAR_VIEWS = ['hero', 'top', 'detail'];

function saggar_view_label(string $view): string
{
    return match ($view) {
        'top'    => __('From above', 'saggar'),
        'detail' => __('Glaze close up', 'saggar'),
        default  => __('Whole piece', 'saggar'),
    };
}

function saggar_view_alt(array $item, string $glaze, string $view): string
{
    $name = strtolower($item['name']);
    $colour = strtolower(SAGGAR_GLAZES[$glaze]['name']);
    $pattern = match ($view) {
        'top'    => __('The {name} in {glaze}, seen from above', 'saggar'),
        'detail' => __('Close up of the {glaze} glaze on the {name}', 'saggar'),
        default  => __('The {name} in {glaze}', 'saggar'),
    };
    return strtr($pattern, ['{name}' => $name, '{glaze}' => $colour]);
}

function saggar_views_html(array $item, string $glaze): string
{
    if (empty($item['images'][$glaze]['top'])) {
        return '';
    }
    $buttons = '';
    foreach (SAGGAR_VIEWS as $view) {
        $key = $view === 'hero' ? 'large' : $view;
        $thumb = $view === 'hero' ? 'thumb' : "{$view}_thumb";
        if (empty($item['images'][$glaze][$key])) {
            continue;
        }
        $buttons .= sprintf(
            "<button type='button' class='views__pick' data-view='%s' aria-pressed='%s'><img src='%s' width='100' height='100' alt='' loading='lazy' decoding='async' data-live-img='%s' data-slug='%s'><span class='screen-reader-text'>%s</span></button>",
            esc_attr($key),
            $view === 'hero' ? 'true' : 'false',
            esc_url($item['images'][$glaze][$thumb]),
            esc_attr($thumb),
            esc_attr($item['slug']),
            esc_html(saggar_view_label($view))
        );
    }
    return sprintf("<div class='views' role='group' aria-label='%s'>%s</div>", esc_attr__('Photographs of this piece', 'saggar'), $buttons);
}

function saggar_pieces_left(): int
{
    return array_sum(array_column(saggar_catalog(), 'left'));
}

function saggar_glaze_about(string $glaze): string
{
    $term = get_term_by('slug', $glaze, 'pa_glaze');
    return $term ? $term->description : '';
}

function saggar_price_label(array $item): string
{
    $prices = [];
    foreach ($item['glazes'] as $rows) {
        foreach ($rows as $row) {
            $prices[] = $row['price'];
        }
    }
    $money = saggar_money($item['from']);
    return $prices && max($prices) > min($prices) ? sprintf(__('from %s', 'saggar'), $money) : $money;
}

function saggar_related(WC_Product $product, int $count = 3): array
{
    $catalog = saggar_catalog();
    $items = [];
    $terms = get_the_terms($product->get_id(), 'product_cat');
    $leaves = is_array($terms) ? wp_list_pluck(array_filter($terms, fn($term) => $term->parent > 0), 'slug') : [];
    $siblings = $leaves ? wc_get_products(['category' => $leaves, 'exclude' => [$product->get_id()], 'limit' => $count, 'return' => 'ids']) : [];
    foreach (array_merge($siblings, wc_get_related_products($product->get_id(), $count * 2)) as $id) {
        $slug = get_post_field('post_name', $id);
        if (isset($catalog[$slug])) {
            $items[$slug] = $catalog[$slug];
        }
    }
    foreach ($catalog as $slug => $item) {
        if (count($items) >= $count) {
            break;
        }
        if ($slug !== $product->get_slug() && !isset($items[$slug])) {
            $items[$slug] = $item;
        }
    }
    return array_slice($items, 0, $count, true);
}

function saggar_money(float $amount): string
{
    $whole = floor($amount) == $amount;
    return '£' . number_format($amount, $whole ? 0 : 2);
}

function saggar_live_data(): array
{
    $glazes = [];
    foreach (SAGGAR_GLAZES as $slug => $glaze) {
        $glazes[$slug] = [
            'name'  => $glaze['name'],
            'about' => saggar_glaze_about($slug),
            'style' => saggar_glaze_style($slug),
        ];
    }
    return [
        'glazes'   => $glazes,
        'products' => saggar_catalog(),
        'firing'   => saggar_firing()['number'],
        'text'     => [
            'caption'   => __('{name}, {glaze}, Firing {number}', 'saggar'),
            'left'      => __('{count} left in {glaze}', 'saggar'),
            'soldOut'   => __('sold out in {glaze}', 'saggar'),
            'or'        => __(' or ', 'saggar'),
            'alt'       => __('The {name} in {glaze}', 'saggar'),
            'altTop'    => __('The {name} in {glaze}, seen from above', 'saggar'),
            'altDetail' => __('Close up of the {glaze} glaze on the {name}', 'saggar'),
            'drawing'   => __('Drawing of the {name} in {glaze}', 'saggar'),
            'tileSold'  => __('(sold out)', 'saggar'),
            'adding'    => __('Adding to basket…', 'saggar'),
        ],
    ];
}

function saggar_asset(string $path): string
{
    $file = get_theme_file_path($path);
    return add_query_arg('ver', file_exists($file) ? filemtime($file) : SAGGAR_VERSION, get_theme_file_uri($path));
}

function saggar_media(string $name, int $width = 1400): string
{
    return get_theme_file_uri("assets/media/{$name}-{$width}.webp");
}

function saggar_picture(string $name, string $alt, array $args = []): string
{
    $sizes = $args['sizes'] ?? '(min-width: 900px) 50vw, 100vw';
    $class = $args['class'] ?? '';
    $loading = $args['eager'] ?? false ? 'eager' : 'lazy';
    $priority = $args['eager'] ?? false ? " fetchpriority='high'" : '';
    $path = get_theme_file_path("assets/media/{$name}-1400.webp");
    [$w, $h] = file_exists($path) ? getimagesize($path) : [1400, 1400];
    $widths = file_exists(get_theme_file_path("assets/media/{$name}-1080.webp")) ? [720, 1080] : [720];
    $srcset = array_map(fn($width) => esc_url(saggar_media($name, $width)) . " {$width}w", $widths);
    $srcset[] = esc_url(saggar_media($name, 1400)) . " {$w}w";
    return sprintf(
        "<img class='%s' src='%s' srcset='%s' sizes='%s' width='%d' height='%d' alt='%s' loading='%s' decoding='async'%s>",
        esc_attr($class),
        esc_url(saggar_media($name, 1400)),
        implode(', ', $srcset),
        esc_attr($sizes),
        $w,
        $h,
        esc_attr($alt),
        $loading,
        $priority
    );
}

const SAGGAR_CARD_SIZES = '(max-width: 639px) 72vw, (max-width: 1199px) 36vw, 25vw';
const SAGGAR_STAGE_SIZES = '(max-width: 899px) 100vw, 50vw';

function saggar_product_image(array $item, string $glaze, string $size, array $args = []): string
{
    $src = $item['images'][$glaze][$size] ?? '';
    if ($src === '') {
        return saggar_draw($item['slug'], $glaze, ['class' => 'pot--live']);
    }
    $dimension = str_ends_with($size, 'thumb') ? 100 : 800;
    $srcset = $item['images'][$glaze]["{$size}_srcset"] ?? '';
    $responsive = $srcset === '' ? '' : sprintf(" srcset='%s' sizes='%s'", esc_attr($srcset), esc_attr($args['sizes'] ?? SAGGAR_CARD_SIZES));
    return sprintf(
        "<img class='%s' src='%s'%s width='%d' height='%d' alt='%s' loading='%s' decoding='async'%s%s>",
        esc_attr($args['class'] ?? ''),
        esc_url($src),
        $responsive,
        $dimension,
        $dimension,
        esc_attr($args['alt'] ?? saggar_view_alt($item, $glaze, $size === 'top' || $size === 'detail' ? $size : 'hero')),
        ($args['eager'] ?? false) ? 'eager' : 'lazy',
        ($args['eager'] ?? false) ? " fetchpriority='high'" : '',
        ($args['live'] ?? true) ? sprintf(" data-live-img='%s' data-slug='%s'", esc_attr($size), esc_attr($item['slug'])) : ''
    );
}

function saggar_hero_pot(): string
{
    $file = 'assets/media/hero-jug-640.webp';
    if (!file_exists(get_theme_file_path($file))) {
        return saggar_draw('pouring-jug', 'shino');
    }
    [$width, $height] = getimagesize(get_theme_file_path($file));
    return sprintf(
        "<img src='%s' srcset='%s 360w, %s 640w' sizes='(min-width: 640px) 22vw, 140px' width='%d' height='%d' alt='' decoding='async' fetchpriority='low' onload='this.parentNode.classList.add(\"is-loaded\")'>",
        esc_url(get_theme_file_uri($file)),
        esc_url(get_theme_file_uri('assets/media/hero-jug-360.webp')),
        esc_url(get_theme_file_uri($file)),
        $width,
        $height
    );
}

function saggar_credits_html(bool $all = true): string
{
    $file = get_theme_file_path('assets/media/credits.json');
    if (!file_exists($file)) {
        return '';
    }
    $credits = json_decode((string) file_get_contents($file), true) ?: [];
    $items = [];
    foreach ($credits as $credit) {
        $file = (string) $credit['file'];
        if (!$all && !(is_product() && (str_contains($file, 'gladstone') || str_contains($file, 'saggars-stack')))) {
            continue;
        }
        $creator = preg_replace('/^Photograph by\s+/i', '', (string) ($credit['creator'] ?? ''));
        $creator = trim(preg_replace('/\s*\(.*$/', '', $creator), " .,");
        $items[] = sprintf(
            '<a href="%s">%s</a>%s, <a href="%s">%s</a>',
            esc_url($credit['page']),
            esc_html(preg_replace('/\s+-\s+geograph\.org\.uk.*$/', '', (string) $credit['title'])),
            $creator !== '' ? ' by ' . esc_html($creator) : '',
            esc_url($credit['licenseUrl']),
            esc_html($credit['license'])
        );
    }
    return $items ? sprintf(__('Pictures via Wikimedia Commons: %s.', 'saggar'), implode('; ', $items)) : '';
}
