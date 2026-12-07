<?php
defined('ABSPATH') || exit;

get_header();

$glaze = saggar_request_glaze('filter_glaze');
$filtered = isset($_GET['filter_glaze']);
$catalog = saggar_catalog();
$current = get_queried_object();
$current_slug = $current instanceof WP_Term ? $current->slug : '';
$shop_url = wc_get_page_permalink('shop');
$categories = get_terms(['taxonomy' => 'product_cat', 'parent' => (int) get_term_by('slug', 'firing-31', 'product_cat')->term_id, 'hide_empty' => true, 'orderby' => 'term_order']);
$heading = $current instanceof WP_Term && $current_slug !== 'firing-31' ? $current->name . ' from Firing ' . SAGGAR_FIRING['number'] : 'Firing ' . SAGGAR_FIRING['number'] . ', the whole shelf';
$first = null;
?>
<main id="main" class="split split--page">
    <div class="split__read">
        <section class="sheet shop" aria-labelledby="shop-title">
            <div class="shop__head" data-rise>
                <h1 id="shop-title"><?php echo esc_html($heading); ?></h1>
                <p>Opened <?php echo esc_html(SAGGAR_FIRING['opened']); ?>. <?php echo (int) saggar_pieces_left(); ?> of <?php echo (int) SAGGAR_FIRING['pieces']; ?> pieces are left; each shape comes in five glazes until that glaze sells out.</p>
            </div>

            <form class="filters" method="get" action="<?php echo esc_url($current instanceof WP_Term ? get_term_link($current) : $shop_url); ?>" data-rise>
                <nav class="filters__group" aria-label="Shape">
                    <a href="<?php echo esc_url(add_query_arg($filtered ? ['filter_glaze' => $glaze] : [], $shop_url)); ?>"<?php echo $current_slug === '' || $current_slug === 'firing-31' ? ' aria-current="page"' : ''; ?>>All shapes</a>
                    <?php foreach ($categories as $category) : ?>
                        <a href="<?php echo esc_url(add_query_arg($filtered ? ['filter_glaze' => $glaze] : [], get_term_link($category))); ?>"<?php echo $current_slug === $category->slug ? ' aria-current="page"' : ''; ?>><?php echo esc_html($category->name); ?></a>
                    <?php endforeach; ?>
                </nav>
                <p class="form__label">Glaze</p>
                <?php echo saggar_glaze_tiles($filtered ? $glaze : '', $current instanceof WP_Term ? get_term_link($current) : $shop_url, 'filter_glaze'); ?>
                <?php if ($filtered) : ?>
                    <a class="textlink" href="<?php echo esc_url($current instanceof WP_Term ? get_term_link($current) : $shop_url); ?>">Show every glaze</a>
                <?php endif; ?>
                <label class="filters__sort">
                    <span>Sort</span>
                    <?php
                    $orderby = isset($_GET['orderby']) ? wc_clean(wp_unslash($_GET['orderby'])) : 'menu_order';
                    ?>
                    <select name="orderby" onchange="this.form.submit()">
                        <?php foreach (apply_filters('woocommerce_catalog_orderby', []) as $value => $label) : ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($orderby, $value); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($filtered) : ?><input type="hidden" name="filter_glaze" value="<?php echo esc_attr($glaze); ?>"><?php endif; ?>
                    <noscript><button class="button" type="submit">Sort</button></noscript>
                </label>
            </form>

            <?php if (woocommerce_product_loop() && have_posts()) : ?>
                <ul class="menu" role="list">
                    <?php while (have_posts()) :
                        the_post();
                        $slug = get_post_field('post_name');
                        $item = $catalog[$slug] ?? null;
                        if (!$item) {
                            continue;
                        }
                        $first ??= $slug;
                        $in_glaze = $item['glazes'][$glaze] ?? [];
                        $left = $filtered ? array_sum(array_column($in_glaze, 'stock')) : $item['left'];
                        $url = $filtered ? add_query_arg('attribute_pa_glaze', $glaze, $item['url']) : $item['url'];
                        ?>
                        <li class="menu__row" data-rise>
                            <a class="menu__link" href="<?php echo esc_url($url); ?>" data-shape="<?php echo esc_attr($slug); ?>">
                                <span class="menu__pot"><?php echo saggar_product_image($item, $glaze, 'thumb', ['alt' => '']); ?></span>
                                <span class="menu__name"><?php echo esc_html($item['name']); ?></span>
                                <span class="menu__sizes"><?php echo esc_html(implode(' or ', $item['sizes'])); ?></span>
                                <span class="menu__price">from <?php echo esc_html(saggar_money($item['from'])); ?></span>
                                <span class="menu__left"><?php echo $left > 0 ? (int) $left . ' left' : 'sold out'; ?></span>
                            </a>
                        </li>
                    <?php endwhile; ?>
                </ul>
            <?php else : ?>
                <p class="shop__empty">Nothing left in that glaze from this firing. <a class="textlink" href="<?php echo esc_url($shop_url); ?>">See every glaze</a></p>
            <?php endif; ?>
        </section>
    </div>
    <div class="split__stage">
        <div class="stage" data-stage data-glaze="<?php echo esc_attr($glaze); ?>">
            <div class="stage__layer stage__layer--pot is-on" data-layer="pot">
                <?php if ($first && isset($catalog[$first])) {
                    echo saggar_product_image($catalog[$first], $glaze, 'large', ['class' => 'stage__photo', 'eager' => true]);
                } ?>
                <p class="stage__caption" data-live="caption"><?php echo esc_html(($catalog[$first ?? 'dinner-plate']['name'] ?? 'Dinner plate') . ', ' . strtolower(SAGGAR_GLAZES[$glaze]['name']) . ', Firing ' . SAGGAR_FIRING['number']); ?></p>
            </div>
            <p class="stage__bar"><span>Packed Mondays and Thursdays</span><span>Free UK delivery over £120</span></p>
        </div>
    </div>
</main>
<?php
get_footer();
