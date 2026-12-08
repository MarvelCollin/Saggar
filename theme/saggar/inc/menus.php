<?php

add_action('after_setup_theme', function () {
    register_nav_menus([
        'primary' => __('Main menu, top left', 'saggar'),
        'footer'  => __('Footer menu', 'saggar'),
        'legal'   => __('Legal links, footer bottom', 'saggar'),
    ]);
});

function saggar_default_links(string $location): array
{
    $shop = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
    return match ($location) {
        'primary' => [
            [__('Home', 'saggar'), home_url('/')],
            [__('Studio', 'saggar'), home_url('/#studio')],
            [__('The kiln', 'saggar'), home_url('/#kiln')],
            [__('Glazes', 'saggar'), home_url('/#glazes')],
            [__('Visit', 'saggar'), home_url('/#visit')],
        ],
        'footer' => [
            [__('Home', 'saggar'), home_url('/')],
            [__('Studio', 'saggar'), home_url('/#studio')],
            [__('The kiln', 'saggar'), home_url('/#kiln')],
            [__('Shop', 'saggar'), $shop],
            [__('Your account', 'saggar'), function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/my-account/')],
        ],
        'legal' => [
            [__('Shipping & returns', 'saggar'), home_url('/shipping-returns/')],
            [__('Privacy', 'saggar'), get_privacy_policy_url() ?: home_url('/privacy-policy/')],
        ],
        default => [],
    };
}

function saggar_menu_links(string $location): array
{
    $locations = get_nav_menu_locations();
    if (!empty($locations[$location])) {
        $items = wp_get_nav_menu_items($locations[$location]);
        if ($items) {
            return array_map(fn($item) => [$item->title, $item->url], array_filter($items, fn($item) => !$item->menu_item_parent));
        }
    }
    return saggar_default_links($location);
}

function saggar_menu(string $location): string
{
    $here = untrailingslashit(strtok((is_ssl() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? ''), '?'));
    $html = '';
    foreach (saggar_menu_links($location) as [$label, $url]) {
        $is_home = untrailingslashit($url) === untrailingslashit(home_url('/'));
        $current = !str_contains($url, '#') && untrailingslashit($url) === $here && (!$is_home || is_front_page());
        $html .= sprintf('<a href="%s"%s>%s</a>', esc_url($url), $current ? ' aria-current="page"' : '', esc_html($label));
    }
    return $html;
}
