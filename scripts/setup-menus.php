<?php

foreach (['primary' => 'Main', 'footer' => 'Footer', 'legal' => 'Legal'] as $location => $name) {
    $menu = wp_get_nav_menu_object($name);
    $menu_id = $menu ? $menu->term_id : wp_create_nav_menu($name);
    if (!$menu) {
        foreach (saggar_default_links($location) as $position => [$title, $url]) {
            wp_update_nav_menu_item($menu_id, 0, [
                'menu-item-title'    => $title,
                'menu-item-url'      => $url,
                'menu-item-type'     => 'custom',
                'menu-item-status'   => 'publish',
                'menu-item-position' => $position + 1,
            ]);
        }
    }
    $locations = get_theme_mod('nav_menu_locations', []);
    $locations[$location] = $menu_id;
    set_theme_mod('nav_menu_locations', $locations);
    WP_CLI::log("{$name} menu on {$location}");
}
