<?php

function saggar_stock_grid(): array
{
    $grid = [];
    foreach (wc_get_products(['limit' => -1, 'status' => 'publish', 'type' => 'variable']) as $product) {
        $rows = [];
        foreach ($product->get_children() as $child_id) {
            $variation = wc_get_product($child_id);
            if (!$variation instanceof WC_Product_Variation) {
                continue;
            }
            $attributes = $variation->get_attributes();
            $glaze = $attributes['pa_glaze'] ?? '';
            $size = $attributes['pa_size'] ?? '';
            if ($glaze === '' || $size === '') {
                continue;
            }
            $term = get_term_by('slug', $size, 'pa_size');
            $rows[$size]['label'] = $term ? $term->name : $size;
            $rows[$size]['cells'][$glaze] = ['id' => $child_id, 'stock' => (int) $variation->get_stock_quantity()];
        }
        uksort($rows, fn($a, $b) => (int) $a <=> (int) $b);
        $grid[$product->get_slug()] = ['name' => $product->get_name(), 'id' => $product->get_id(), 'rows' => $rows];
    }
    uksort($grid, fn($a, $b) => array_search($a, SAGGAR_SHAPES, true) <=> array_search($b, SAGGAR_SHAPES, true));
    return $grid;
}

add_action('admin_menu', function () {
    add_submenu_page('saggar-studio', __('Studio settings', 'saggar'), __('Settings', 'saggar'), 'edit_theme_options', 'saggar-studio', 'saggar_settings_page');
    add_submenu_page('saggar-studio', __('Firing stock', 'saggar'), __('Firing stock', 'saggar'), 'manage_woocommerce', 'saggar-stock', 'saggar_stock_page');
}, 20);

add_action('admin_post_saggar_stock', function () {
    if (!current_user_can('manage_woocommerce')) {
        wp_die(esc_html__('You cannot change stock.', 'saggar'), 403);
    }
    check_admin_referer('saggar_stock');
    $changed = 0;
    foreach ((array) ($_POST['stock'] ?? []) as $id => $value) {
        $variation = wc_get_product(absint($id));
        if (!$variation instanceof WC_Product_Variation || !is_numeric($value)) {
            continue;
        }
        $quantity = max(0, min(999, (int) $value));
        if ($quantity === (int) $variation->get_stock_quantity()) {
            continue;
        }
        if (!$variation->get_manage_stock()) {
            $variation->set_manage_stock(true);
            $variation->save();
        }
        wc_update_product_stock($variation, $quantity, 'set');
        $changed++;
    }
    wp_safe_redirect(add_query_arg(['page' => 'saggar-stock', 'changed' => $changed], admin_url('admin.php')));
    exit;
});

function saggar_stock_page(): void
{
    if (!current_user_can('manage_woocommerce')) {
        return;
    }
    $grid = saggar_stock_grid();
    $firing = saggar_firing();
    $left = 0;
    foreach ($grid as $shape) {
        foreach ($shape['rows'] as $row) {
            $left += array_sum(array_column($row['cells'], 'stock'));
        }
    }
    ?>
    <div class="wrap saggar-stock">
        <h1><?php echo esc_html(sprintf(__('Firing %d stock', 'saggar'), $firing['number'])); ?></h1>
        <?php if (isset($_GET['changed'])) : ?>
            <div class="notice notice-success is-dismissible"><p><?php echo esc_html(sprintf(_n('%d count saved.', '%d counts saved.', absint($_GET['changed']), 'saggar'), absint($_GET['changed']))); ?></p></div>
        <?php endif; ?>
        <p><?php echo esc_html(sprintf(__('%1$d of %2$d pieces left on the shelf. After unpacking a firing, type what came out of the kiln for each shape, size and glaze, then save once. A zero shows as sold out in the shop.', 'saggar'), $left, $firing['pieces'])); ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="saggar_stock">
            <?php wp_nonce_field('saggar_stock'); ?>
            <table class="widefat striped saggar-stock__grid">
                <thead>
                    <tr>
                        <th scope="col"><?php esc_html_e('Piece', 'saggar'); ?></th>
                        <?php foreach (SAGGAR_GLAZES as $glaze) : ?>
                            <th scope="col"><?php echo esc_html($glaze['name']); ?></th>
                        <?php endforeach; ?>
                        <th scope="col"><?php esc_html_e('Left', 'saggar'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($grid as $shape) :
                        foreach ($shape['rows'] as $row) :
                            $label = sprintf('%s, %s', $shape['name'], $row['label']); ?>
                            <tr>
                                <th scope="row"><a href="<?php echo esc_url(get_edit_post_link($shape['id'])); ?>"><?php echo esc_html($shape['name']); ?></a> <span class="saggar-stock__size"><?php echo esc_html($row['label']); ?></span></th>
                                <?php foreach (SAGGAR_GLAZES as $slug => $glaze) :
                                    $cell = $row['cells'][$slug] ?? null; ?>
                                    <td>
                                        <?php if ($cell) : ?>
                                            <input type="number" min="0" max="999" step="1" class="small-text<?php echo $cell['stock'] < 1 ? ' is-out' : ''; ?>" name="stock[<?php echo (int) $cell['id']; ?>]" value="<?php echo (int) $cell['stock']; ?>" aria-label="<?php echo esc_attr(sprintf(__('%1$s in %2$s', 'saggar'), $label, $glaze['name'])); ?>">
                                        <?php else : ?>
                                            <span aria-hidden="true">&middot;</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                                <td><?php echo (int) array_sum(array_column($row['cells'], 'stock')); ?></td>
                            </tr>
                        <?php endforeach;
                    endforeach; ?>
                </tbody>
            </table>
            <?php submit_button(__('Save counts', 'saggar')); ?>
        </form>
    </div>
    <style>
        .saggar-stock__grid input.is-out { border-color: #b32d2e; color: #b32d2e; }
        .saggar-stock__grid th[scope="row"] { white-space: nowrap; }
        .saggar-stock__size { color: #646970; margin-left: 4px; }
    </style>
    <?php
}
