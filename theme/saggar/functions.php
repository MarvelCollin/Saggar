<?php

require_once __DIR__ . '/inc/drawings.php';
require_once __DIR__ . '/inc/settings.php';
require_once __DIR__ . '/inc/menus.php';
require_once __DIR__ . '/inc/store.php';
require_once __DIR__ . '/inc/woocommerce.php';
require_once __DIR__ . '/inc/stock.php';
require_once __DIR__ . '/inc/seo.php';
require_once __DIR__ . '/inc/emails.php';
require_once __DIR__ . '/inc/admin.php';
require_once __DIR__ . '/inc/security.php';

const SAGGAR_VERSION = '1.0.0';

add_action('after_setup_theme', function () {
    load_theme_textdomain('saggar', get_theme_file_path('languages'));
    add_theme_support('title-tag');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets']);
    add_theme_support('woocommerce', [
        'thumbnail_image_width' => 600,
        'single_image_width'    => 800,
    ]);
    add_theme_support('responsive-embeds');
});

add_action('wp_enqueue_scripts', function () {
    $css = get_theme_file_path('assets/css/site.css');
    $js = get_theme_file_path('assets/js/site.js');
    wp_enqueue_style('saggar', get_theme_file_uri('assets/css/site.css'), [], SAGGAR_VERSION . '.' . filemtime($css));
    wp_enqueue_script('saggar', get_theme_file_uri('assets/js/site.js'), [], SAGGAR_VERSION . '.' . filemtime($js), ['strategy' => 'defer', 'in_footer' => true]);

    if (is_front_page() || is_product() || is_shop() || is_product_taxonomy()) {
        wp_add_inline_script('saggar', 'window.SAGGAR=' . wp_json_encode(saggar_live_data()) . ';', 'before');
    }

    if (is_cart()) {
        wp_add_inline_script('saggar', 'window.SAGGAR_LOADING=' . wp_json_encode(__('Opening your basket', 'saggar')) . ';', 'before');
        wp_add_inline_script('saggar', 'window.SAGGAR_CLAMP=' . wp_json_encode(__('Only {count} {name} left in this firing, so your basket holds {count}.', 'saggar')) . ';', 'before');
    }

    if (is_cart() || is_checkout()) {
        wp_add_inline_script('saggar', 'window.SAGGAR_VAT=' . wp_json_encode(__('UK VAT is removed for delivery outside the UK, so the total is lower than the shelf price. Import charges may be due on arrival.', 'saggar')) . ';', 'before');
    }

    if (saggar_blockless_view()) {
        wp_dequeue_style('wp-block-library');
        wp_dequeue_style('classic-theme-styles');
        wp_dequeue_style('global-styles');
        wp_dequeue_style('wc-blocks-style');
    }
}, 20);

function saggar_blockless_view(): bool
{
    return is_front_page() || (function_exists('is_product') && (is_product() || is_shop() || is_product_taxonomy()));
}

add_action('wp_footer', function () {
    if (saggar_blockless_view()) {
        remove_action('wp_footer', 'wp_enqueue_global_styles', 1);
        remove_action('wp_print_footer_scripts', 'wp_enqueue_stored_styles', 1);
    }
}, 0);

add_action('wp_head', function () {
    printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url(get_theme_file_uri('assets/fonts/gloock.woff2')));
    printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url(get_theme_file_uri('assets/fonts/inter.woff2')));
    echo '<meta name="theme-color" content="#2e0f06">' . "\n";
    echo '<script>(function(d){d.classList.add("js");if(!matchMedia("(prefers-reduced-motion: reduce)").matches&&"IntersectionObserver" in window){d.classList.add("rise-ready");setTimeout(function(){if(!window.SAGGAR_READY)d.classList.remove("rise-ready")},4000)}})(document.documentElement)</script>' . "\n";
}, 1);

add_filter('document_title_separator', fn() => '·');

remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wlwmanifest_link');

add_filter('wp_resource_hints', function (array $urls, string $relation) {
    return $relation === 'dns-prefetch' ? array_filter($urls, fn($u) => !str_contains((string) (is_array($u) ? ($u['href'] ?? '') : $u), 's.w.org')) : $urls;
}, 10, 2);

function saggar_basket_count(): int
{
    return function_exists('WC') && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
}
