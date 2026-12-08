<?php
defined('ABSPATH') || exit;

get_header();

$glaze = saggar_request_glaze('filter_glaze');
$filtered = isset($_GET['filter_glaze']);
$catalog = saggar_catalog();
$current = get_queried_object();
$current_slug = $current instanceof WP_Term ? $current->slug : '';
$shop_url = wc_get_page_permalink('shop');
$firing_slug = 'firing-' . saggar_firing()['number'];
$firing_term = get_term_by('slug', $firing_slug, 'product_cat');
$categories = $firing_term ? get_terms(['taxonomy' => 'product_cat', 'parent' => (int) $firing_term->term_id, 'hide_empty' => true, 'orderby' => 'term_order']) : [];
$categories = is_wp_error($categories) ? [] : $categories;
$heading = is_search() ? sprintf(__('Searching the shelf for “%s”', 'saggar'), get_search_query(false)) : ($current instanceof WP_Term && $current_slug !== $firing_slug ? sprintf(__('%1$s from Firing %2$d', 'saggar'), $current->name, saggar_firing()['number']) : sprintf(__('Firing %d, the whole shelf', 'saggar'), saggar_firing()['number']));
?>
<main id="main" class="shelf">
    <section class="shelf__head" aria-labelledby="shop-title">
        <p class="shelf__giant giant" aria-hidden="true"><span>shelf</span><span class="rule rule--giant"></span><span><?php echo (int) saggar_firing()['number']; ?></span></p>
        <div class="shelf__row">
            <h1 id="shop-title" class="shelf__title"><?php echo esc_html($heading); ?></h1>
            <p class="shelf__intro"><?php echo esc_html(sprintf(__('Opened %1$s. %2$d of %3$d pieces are left; each shape comes in five glazes until that glaze sells out.', 'saggar'), saggar_firing()['opened'], saggar_pieces_left(), saggar_firing()['pieces'])); ?></p>
        </div>
    </section>

    <form class="filters" method="get" action="<?php echo esc_url($current instanceof WP_Term ? get_term_link($current) : $shop_url); ?>">
        <nav class="filters__group" aria-label="<?php esc_attr_e('Shape', 'saggar'); ?>">
            <a href="<?php echo esc_url(add_query_arg($filtered ? ['filter_glaze' => $glaze] : [], $shop_url)); ?>"<?php echo $current_slug === '' || $current_slug === $firing_slug ? ' aria-current="page"' : ''; ?>><?php esc_html_e('All shapes', 'saggar'); ?></a>
            <?php foreach ($categories as $category) : ?>
                <a href="<?php echo esc_url(add_query_arg($filtered ? ['filter_glaze' => $glaze] : [], get_term_link($category))); ?>"<?php echo $current_slug === $category->slug ? ' aria-current="page"' : ''; ?>><?php echo esc_html($category->name); ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="filters__glaze">
            <?php echo saggar_glaze_tiles($filtered ? $glaze : '', $current instanceof WP_Term ? get_term_link($current) : $shop_url, 'filter_glaze'); ?>
            <?php if ($filtered) : ?>
                <a class="textlink" href="<?php echo esc_url($current instanceof WP_Term ? get_term_link($current) : $shop_url); ?>"><?php esc_html_e('Show every glaze', 'saggar'); ?></a>
            <?php endif; ?>
        </div>
        <label class="filters__sort">
            <span><?php esc_html_e('Sort', 'saggar'); ?></span>
            <?php
            $orderby = isset($_GET['orderby']) ? wc_clean(wp_unslash($_GET['orderby'])) : 'menu_order';
            ?>
            <select name="orderby" onchange="this.form.submit()">
                <?php foreach (apply_filters('woocommerce_catalog_orderby', []) as $value => $label) : ?>
                    <option value="<?php echo esc_attr($value); ?>" <?php selected($orderby, $value); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($filtered) : ?><input type="hidden" name="filter_glaze" value="<?php echo esc_attr($glaze); ?>"><?php endif; ?>
            <noscript><button class="button" type="submit"><?php esc_html_e('Sort', 'saggar'); ?></button></noscript>
        </label>
    </form>

    <?php if (woocommerce_product_loop() && have_posts()) : ?>
        <ul class="grid" role="list">
            <?php $index = 0;
            while (have_posts()) :
                the_post();
                $slug = get_post_field('post_name');
                $item = $catalog[$slug] ?? null;
                if (!$item) {
                    $simple = wc_get_product(get_the_ID());
                    if (!$simple || ($filtered && $simple->is_type('variable'))) {
                        continue;
                    }
                    ?>
                    <li class="card" data-rise>
                        <a class="card__link" href="<?php the_permalink(); ?>">
                            <span class="card__field card__field--photo"><?php echo $simple->get_image('woocommerce_single', ['loading' => $index++ < 4 ? 'eager' : 'lazy']); ?></span>
                            <span class="card__line"><span class="card__name"><?php the_title(); ?></span><span class="card__price"><?php echo wp_kses_post($simple->get_price_html()); ?></span></span>
                            <span class="card__note"><?php echo $simple->is_in_stock() ? esc_html__('In stock', 'saggar') : esc_html__('sold out', 'saggar'); ?></span>
                        </a>
                    </li>
                    <?php
                    continue;
                }
                $in_glaze = $item['glazes'][$glaze] ?? [];
                $left = $filtered ? array_sum(array_column($in_glaze, 'stock')) : $item['left'];
                $url = $filtered ? add_query_arg('attribute_pa_glaze', $glaze, $item['url']) : $item['url'];
                ?>
                <li class="card" data-rise>
                    <a class="card__link" href="<?php echo esc_url($url); ?>">
                        <span class="card__field card__field--photo"><?php echo saggar_product_image($item, $glaze, 'large', ['eager' => $index++ < 4]); ?></span>
                        <span class="card__line"><span class="card__name"><?php echo esc_html($item['name']); ?></span><span class="card__price"><?php echo esc_html(saggar_price_label($item)); ?></span></span>
                        <span class="card__note"><?php echo esc_html(implode(__(' or ', 'saggar'), $item['sizes'])); ?> · <?php echo esc_html($left > 0 ? sprintf(__('%d left', 'saggar'), $left) : __('sold out', 'saggar')); ?></span>
                    </a>
                </li>
            <?php endwhile; ?>
        </ul>
        <?php
        the_posts_pagination([
            'mid_size'           => 1,
            'prev_text'          => __('Previous', 'saggar'),
            'next_text'          => __('Next', 'saggar'),
            'screen_reader_text' => __('More pieces', 'saggar'),
            'class'              => 'pager',
        ]);
        ?>
    <?php else : ?>
        <?php if (is_search()) : ?>
            <p class="shop__empty"><?php echo esc_html(sprintf(__('Nothing on the shelf matches “%s”. Try a shape, like mug or bowl.', 'saggar'), get_search_query(false))); ?> <a class="textlink" href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('See the whole shelf', 'saggar'); ?></a></p>
        <?php else : ?>
            <p class="shop__empty"><?php esc_html_e('Nothing left in that glaze from this firing.', 'saggar'); ?> <a class="textlink" href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('See every glaze', 'saggar'); ?></a></p>
        <?php endif; ?>
    <?php endif; ?>
</main>
<?php
get_footer();
