<?php

use Automattic\WooCommerce\Utilities\OrderUtil;

const SAGGAR_HIDDEN_MENUS = ['edit.php', 'edit-comments.php', 'woocommerce-marketing'];

const SAGGAR_HIDDEN_MENU_PREFIXES = ['admin.php?page=wc-settings&tab=checkout', 'wc-admin&path=/payments', 'wc-admin&path=/marketing'];

const SAGGAR_HIDDEN_SUBMENUS = [
    'woocommerce' => ['wc-addons', 'wc-admin&tab=extensions', 'wc-admin&path=/extensions'],
    'edit.php?post_type=product' => ['edit-tags.php?taxonomy=product_brand&amp;post_type=product', 'edit-tags.php?taxonomy=product_brand&post_type=product'],
];

const SAGGAR_HIDDEN_WOO_FEATURES = [
    'marketing',
    'remote-inbox-notifications',
    'remote-free-extensions',
    'payment-gateway-suggestions',
    'wc-pay-promotion',
    'wc-pay-welcome-page',
    'mobile-app-banner',
    'woo-mobile-welcome',
    'shipping-label-banner',
];

const SAGGAR_HIDDEN_DASHBOARD_WIDGETS = [
    'normal' => ['dashboard_right_now', 'dashboard_activity', 'dashboard_site_health', 'wc_admin_dashboard_setup', 'jetpack_summary_widget'],
    'side'   => ['dashboard_quick_press', 'dashboard_primary', 'dashboard_secondary'],
];

add_filter('woocommerce_admin_features', fn(array $features) => array_values(array_diff($features, SAGGAR_HIDDEN_WOO_FEATURES)), 99);
add_filter('woocommerce_allow_marketplace_suggestions', '__return_false');
add_filter('woocommerce_show_admin_mobile_app_banner', '__return_false');
add_filter('woocommerce_status_widget_low_in_stock_count_pre_query', fn($count) => (int) get_option('woocommerce_notify_low_stock_amount') < 1 ? 0 : $count);

add_action('admin_menu', function () {
    global $menu, $submenu;
    foreach ((array) $menu as $item) {
        $slug = (string) ($item[2] ?? '');
        $prefixed = array_filter(SAGGAR_HIDDEN_MENU_PREFIXES, fn($prefix) => str_starts_with($slug, $prefix));
        if (in_array($slug, SAGGAR_HIDDEN_MENUS, true) || $prefixed) {
            remove_menu_page($slug);
        }
    }
    foreach (SAGGAR_HIDDEN_SUBMENUS as $parent => $slugs) {
        foreach ((array) ($submenu[$parent] ?? []) as $item) {
            $slug = (string) ($item[2] ?? '');
            if (in_array($slug, $slugs, true) || str_contains($slug, 'product_brand')) {
                remove_submenu_page($parent, $slug);
            }
        }
    }
    saggar_tuck_away_woo_home();
}, 999);

function saggar_tuck_away_woo_home(): void
{
    global $submenu;
    foreach ((array) ($submenu['woocommerce'] ?? []) as $index => $item) {
        if (($item[2] ?? '') === 'wc-admin') {
            unset($submenu['woocommerce'][$index]);
            $item[4] = trim(($item[4] ?? '') . ' hidden');
            $submenu['woocommerce'][] = $item;
            $submenu['woocommerce'] = array_values($submenu['woocommerce']);
            return;
        }
    }
}

add_action('admin_menu', function () {
    global $pagenow;
    if (wp_doing_ajax() || $pagenow !== 'admin.php' || ($_GET['page'] ?? '') !== 'wc-admin') {
        return;
    }
    $path = (string) ($_GET['path'] ?? '');
    if ($path === '' || $path === '/') {
        wp_safe_redirect(admin_url());
        exit;
    }
});

add_action('admin_bar_menu', function (WP_Admin_Bar $bar) {
    foreach (['wp-logo', 'comments', 'new-post'] as $node) {
        $bar->remove_node($node);
    }
}, 999);

add_action('wp_dashboard_setup', function () {
    remove_action('welcome_panel', 'wp_welcome_panel');
    foreach (SAGGAR_HIDDEN_DASHBOARD_WIDGETS as $context => $ids) {
        foreach ($ids as $id) {
            remove_meta_box($id, 'dashboard', $context);
        }
    }
    saggar_move_dashboard_widgets_aside(['woocommerce_dashboard_status', 'woocommerce_dashboard_recent_reviews']);
    if (current_user_can('manage_woocommerce')) {
        wp_add_dashboard_widget('saggar_today', __('Today at the studio', 'saggar'), 'saggar_today_widget', null, null, 'normal', 'high');
    }
}, 999);

function saggar_move_dashboard_widgets_aside(array $ids): void
{
    global $wp_meta_boxes;
    foreach ($ids as $id) {
        foreach ((array) ($wp_meta_boxes['dashboard']['normal'] ?? []) as $priority => $boxes) {
            if (isset($boxes[$id])) {
                $wp_meta_boxes['dashboard']['side'][$priority][$id] = $boxes[$id];
                unset($wp_meta_boxes['dashboard']['normal'][$priority][$id]);
            }
        }
    }
}

function saggar_orders_url(string $status = ''): string
{
    $hpos = class_exists(OrderUtil::class) && OrderUtil::custom_orders_table_usage_is_enabled();
    $base = $hpos ? admin_url('admin.php?page=wc-orders') : admin_url('edit.php?post_type=shop_order');
    return $status === '' ? $base : add_query_arg($hpos ? 'status' : 'post_status', 'wc-' . $status, $base);
}

function saggar_posting_line(): string
{
    $eta = saggar_eta();
    return $eta['today']
        ? sprintf(__('Orders in before %s are posted today.', 'saggar'), $eta['cutoff'])
        : sprintf(__('Today\'s post has gone. Orders placed now are posted on %s.', 'saggar'), $eta['posted']);
}

function saggar_today_widget(): void
{
    $firing = saggar_firing();
    $to_post = wc_orders_count('processing');
    $awaiting = wc_orders_count('on-hold');
    $rows = [
        [
            'label' => __('To post', 'saggar'),
            'value' => sprintf(_n('%d paid order waiting to be packed and posted', '%d paid orders waiting to be packed and posted', $to_post, 'saggar'), $to_post),
            'url'   => saggar_orders_url('processing'),
            'busy'  => $to_post > 0,
        ],
        [
            'label' => __('Awaiting payment', 'saggar'),
            'value' => sprintf(_n('%d order on hold until the bank transfer arrives', '%d orders on hold until the bank transfers arrive', $awaiting, 'saggar'), $awaiting),
            'url'   => saggar_orders_url('on-hold'),
            'busy'  => $awaiting > 0,
        ],
        [
            'label' => __('On the shelf', 'saggar'),
            'value' => sprintf(__('%1$d of %2$d pieces left from Firing %3$d', 'saggar'), saggar_pieces_left(), $firing['pieces'], $firing['number']),
            'url'   => admin_url('admin.php?page=saggar-stock'),
            'busy'  => false,
        ],
        [
            'label' => __('Post cut-off', 'saggar'),
            'value' => saggar_posting_line(),
            'url'   => '',
            'busy'  => false,
        ],
    ];
    ?>
    <dl class="saggar-today">
        <?php foreach ($rows as $row) : ?>
            <div class="saggar-today__row<?php echo $row['busy'] ? ' is-busy' : ''; ?>">
                <dt><?php echo esc_html($row['label']); ?></dt>
                <dd><?php if ($row['url'] !== '') : ?><a href="<?php echo esc_url($row['url']); ?>"><?php echo esc_html($row['value']); ?></a><?php else : ?><?php echo esc_html($row['value']); ?><?php endif; ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
    <p class="saggar-today__links">
        <a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=saggar-stock')); ?>"><?php esc_html_e('Firing stock', 'saggar'); ?></a>
        <a class="button" href="<?php echo esc_url(saggar_orders_url()); ?>"><?php esc_html_e('Orders', 'saggar'); ?></a>
        <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=saggar-studio')); ?>"><?php esc_html_e('Studio settings', 'saggar'); ?></a>
    </p>
    <?php
}

add_action('admin_enqueue_scripts', function (string $hook) {
    $page = (string) ($_GET['page'] ?? '');
    if ($hook !== 'index.php' && !in_array($page, ['saggar-studio', 'saggar-stock'], true)) {
        return;
    }
    $css = get_theme_file_path('assets/admin/admin.css');
    $js = get_theme_file_path('assets/admin/admin.js');
    wp_enqueue_style('saggar-admin', get_theme_file_uri('assets/admin/admin.css'), [], SAGGAR_VERSION . '.' . filemtime($css));
    if ($page === 'saggar-studio') {
        wp_enqueue_script('saggar-admin', get_theme_file_uri('assets/admin/admin.js'), [], SAGGAR_VERSION . '.' . filemtime($js), ['strategy' => 'defer', 'in_footer' => true]);
    }
});
