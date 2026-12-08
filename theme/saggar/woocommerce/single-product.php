<?php
defined('ABSPATH') || exit;

get_header();

while (have_posts()) :
    the_post();
    global $product;
    $slug = $product->get_slug();
    $glaze = saggar_request_glaze('attribute_pa_glaze', $product instanceof WC_Product_Variable ? ($product->get_default_attributes()['pa_glaze'] ?? 'celadon') : 'celadon');
    $item = saggar_catalog()[$slug] ?? null;
    if (isset(WC()->structured_data)) {
        WC()->structured_data->generate_product_data($product);
    }
    ?>
    <main id="main" class="split split--page">
        <div class="split__read">
            <article class="sheet product" aria-labelledby="product-title">
                <div data-rise><?php woocommerce_breadcrumb(); ?></div>
                <?php wc_print_notices(); ?>
                <div class="product__head" data-rise>
                    <h1 id="product-title"><?php the_title(); ?></h1>
                    <p class="product__price"><?php echo wp_kses_post($product->get_price_html()); ?></p>
                    <p class="product__short"><?php echo esc_html(wp_strip_all_tags($product->get_short_description())); ?></p>
                </div>
                <?php if ($item) : ?>
                    <div class="pick__plate" data-gallery><?php echo saggar_product_image($item, $glaze, 'large', ['class' => 'stage__photo', 'eager' => true, 'sizes' => SAGGAR_STAGE_SIZES]); ?><?php echo saggar_views_html($item, $glaze); ?></div>
                <?php endif; ?>
                <div class="product__buy" data-rise>
                    <?php woocommerce_template_single_add_to_cart(); ?>
                    <?php if ($product->is_in_stock()) : ?>
                        <p class="product__eta"><?php echo esc_html(saggar_eta_line()); ?></p>
                    <?php endif; ?>
                </div>
                <div class="product__notes" data-rise>
                    <h2><?php echo esc_html(sprintf(__('From Firing %d', 'saggar'), saggar_firing()['number'])); ?></h2>
                    <?php echo wp_kses_post(wpautop($product->get_description())); ?>
                    <ul class="product__facts" role="list">
                        <li><span><?php esc_html_e('Clay', 'saggar'); ?></span><span><?php esc_html_e('Etruria Marl, foot left raw', 'saggar'); ?></span></li>
                        <li><span><?php esc_html_e('Fired', 'saggar'); ?></span><span><?php esc_html_e('Cone 10, 1,280°C, reduction', 'saggar'); ?></span></li>
                        <li><span><?php esc_html_e('Firing', 'saggar'); ?></span><span><?php echo esc_html(sprintf(__('%1$d, opened %2$s', 'saggar'), saggar_firing()['number'], saggar_firing()['opened'])); ?></span></li>
                        <li><span><?php esc_html_e('Delivery', 'saggar'); ?></span><span><?php esc_html_e('UK £6.50, free over £120. Europe £18, rest of the world £32, all tracked.', 'saggar'); ?></span></li>
                    </ul>
                    <div class="product__pair">
                        <figure data-rise>
                            <?php echo saggar_picture('gladstone-bottle-kiln', __('A brick bottle kiln at the Gladstone works in Longton', 'saggar'), ['sizes' => '(min-width: 900px) 22vw, 50vw']); ?>
                            <figcaption><?php esc_html_e('A bottle kiln at the Gladstone works, Longton, where the town fired its ware for two centuries.', 'saggar'); ?></figcaption>
                        </figure>
                        <figure data-rise>
                            <?php echo saggar_picture('saggars-stack', __('Fireclay saggars stacked at the Gladstone Pottery Museum', 'saggar'), ['sizes' => '(min-width: 900px) 22vw, 50vw']); ?>
                            <figcaption><?php esc_html_e('Saggars, the fireclay boxes the studio is named after.', 'saggar'); ?></figcaption>
                        </figure>
                    </div>
                </div>
                <?php if ($item) : ?>
                    <div class="product__others" data-rise>
                        <p class="label"><?php esc_html_e('(Same shape, other glazes)', 'saggar'); ?></p>
                        <ul class="others" role="list">
                            <?php foreach (SAGGAR_GLAZES as $other => $info) :
                                if ($other === $glaze || empty($item['images'][$other]['large'])) {
                                    continue;
                                } ?>
                                <li data-rise><a href="<?php echo esc_url(add_query_arg('attribute_pa_glaze', $other, $item['url'])); ?>"><?php echo saggar_product_image($item, $other, 'large', ['alt' => '', 'live' => false, 'sizes' => '(max-width: 639px) 40vw, 12vw']); ?><span><?php echo esc_html($info['name']); ?></span></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <?php $kin = $item ? saggar_related($product) : []; if ($kin) : ?>
                    <section class="product__kin" data-rise aria-labelledby="kin-title">
                        <h2 id="kin-title"><?php esc_html_e('From the same firing', 'saggar'); ?></h2>
                        <ul class="kin" role="list">
                            <?php foreach ($kin as $other) : ?>
                                <li><a href="<?php echo esc_url(add_query_arg('attribute_pa_glaze', $glaze, $other['url'])); ?>"><?php echo saggar_product_image($other, $glaze, 'large', ['alt' => '', 'sizes' => '(max-width: 639px) 30vw, 12vw']); ?><span class="kin__name"><?php echo esc_html($other['name']); ?></span><span class="kin__price"><?php echo esc_html(saggar_price_label($other)); ?></span></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                <?php endif; ?>
                <?php if (comments_open()) : ?>
                    <div class="product__reviews" data-rise>
                        <?php if ($product->get_review_count() > 0) : ?>
                            <p class="product__sample"><?php esc_html_e('Saggar is a demo store, so any review shown here is a sample written for the portfolio, not from a real buyer.', 'saggar'); ?></p>
                            <?php comments_template(); ?>
                        <?php else : ?>
                            <details class="product__write">
                                <summary class="pill"><?php esc_html_e('Write a review', 'saggar'); ?></summary>
                                <?php comments_template(); ?>
                            </details>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </article>
        </div>
        <div class="split__stage">
            <div class="stage" data-stage data-gallery data-glaze="<?php echo esc_attr($glaze); ?>">
                <div class="stage__layer stage__layer--pot is-on" data-layer="pot">
                    <?php
                    if ($item) {
                        echo saggar_product_image($item, $glaze, 'large', ['class' => 'stage__photo', 'eager' => true, 'sizes' => SAGGAR_STAGE_SIZES]);
                    } else {
                        echo woocommerce_get_product_thumbnail('large');
                    }
                    ?>
                    <?php echo $item ? saggar_views_html($item, $glaze) : ''; ?>
                    <p class="stage__caption" data-live="caption"><?php echo esc_html(strtr(__('{name}, {glaze}, Firing {number}', 'saggar'), ['{name}' => $product->get_name(), '{glaze}' => strtolower(SAGGAR_GLAZES[$glaze]['name']), '{number}' => saggar_firing()['number']])); ?></p>
                </div>
                <p class="stage__bar"><span><?php esc_html_e('Each piece differs a little by where it sat in the kiln', 'saggar'); ?></span></p>
            </div>
        </div>
    </main>
    <?php if ($product->is_purchasable() && $product->is_in_stock()) : ?>
        <div class="buybar" data-buybar hidden>
            <p class="buybar__text"><span class="buybar__name"><?php the_title(); ?></span> <span class="buybar__price" data-buybar-price><?php echo wp_kses_post($product->get_price_html()); ?></span></p>
            <button class="buybar__button" type="button" data-buybar-button><?php esc_html_e('Add to basket', 'saggar'); ?></button>
        </div>
    <?php endif; ?>
    <?php
endwhile;

get_footer();
