<?php
get_header();

$catalog = saggar_catalog();
$glaze = 'celadon';
$firing = saggar_firing();
$left = saggar_pieces_left();
$shop_url = wc_get_page_permalink('shop');
$tiles_for = [
    'celadon' => ['left' => '6%', 'top' => '4%', 'size' => 'm'],
    'tenmoku' => ['left' => '84%', 'top' => '8%', 'size' => 's'],
    'shino'   => ['left' => '26%', 'top' => '36%', 'size' => 'l'],
    'ash'     => ['left' => '84%', 'top' => '50%', 'size' => 's'],
    'iron'    => ['left' => '6%', 'top' => '72%', 'size' => 's'],
];
?>
<main id="main">
    <section class="hero" aria-labelledby="hero-title">
        <h1 id="hero-title" class="hero__title">
            <span class="hero__mark">saggar</span>
            <span class="hero__left"><?php esc_html_e('Stoneware', 'saggar'); ?></span>
            <span class="hero__right"><?php esc_html_e('by the firing', 'saggar'); ?></span>
        </h1>
        <div class="hero__offer">
            <p class="hero__lede"><?php echo esc_html(sprintf(__('%1$d of %2$d pieces from Firing %3$d are still on the shelf.', 'saggar'), $left, $firing['pieces'], $firing['number']) . ' ' . saggar_eta_line()); ?></p>
            <a class="pill hero__cta" href="<?php echo esc_url($shop_url); ?>"><?php echo esc_html(sprintf(__('Shop Firing %d', 'saggar'), $firing['number'])); ?> <span aria-hidden="true">↗</span></a>
        </div>
        <p class="hero__firing" aria-hidden="true"><?php echo esc_html(sprintf(__('Firing %d', 'saggar'), $firing['number'])); ?></p>
        <div class="hero__pot" aria-hidden="true" data-float><?php echo saggar_hero_pot(); ?></div>
        <span class="rule rule--hero" aria-hidden="true"></span>
        <figure class="hero__photo">
            <?php echo saggar_picture('albion-works-kilns', __('Bottle kilns at the Albion Works, Longton', 'saggar'), ['sizes' => '100vw', 'eager' => true]); ?>
        </figure>
    </section>

    <section class="intro" aria-labelledby="intro-title">
        <h2 id="intro-title" class="intro__statement" data-rise><?php esc_html_e('One kiln in Longton, fired thirteen times a year', 'saggar'); ?></h2>
        <p class="intro__text" data-rise><?php echo esc_html(sprintf(__('Saggar is a stoneware studio in Longton, Stoke-on-Trent. Every pot is thrown in Etruria Marl, the red clay under the town, glazed by hand and fired to 1,280°C in one kiln. Firing %1$d opened on %2$s: %3$d pieces, and %4$d are still on the shelf.', 'saggar'), $firing['number'], $firing['opened'], $firing['pieces'], $left)); ?></p>
        <figure class="intro__film" data-rise>
            <video muted loop playsinline preload="none" width="480" height="854" poster="<?php echo esc_url(saggar_media('wheel-pitcher-poster', 720)); ?>" data-autoplay>
                <source src="<?php echo esc_url(get_theme_file_uri('assets/media/wheel-pitcher.webm')); ?>" type="video/webm">
                <source src="<?php echo esc_url(get_theme_file_uri('assets/media/wheel-pitcher.mp4')); ?>" type="video/mp4">
            </video>
            <figcaption><?php esc_html_e('A pitcher being thrown on the wheel.', 'saggar'); ?></figcaption>
        </figure>
        <p class="intro__big" data-rise><?php echo esc_html(sprintf(__('Sold by the firing they came out of, about %d at a time.', 'saggar'), $firing['pieces'])); ?></p>
    </section>

    <section class="split-word" aria-labelledby="make-title">
        <p class="giant giant--split" aria-hidden="true"><span>firing</span><span class="rule rule--giant"></span><span><?php echo (int) $firing['number']; ?></span></p>
        <figure class="kiln3d" data-kiln data-kiln-module="<?php echo esc_url(saggar_asset('assets/js/kiln/kiln.js')); ?>" data-kiln-model="<?php echo esc_url(saggar_asset('assets/models/bottle-oven.glb')); ?>" data-kiln-model-lite="<?php echo esc_url(saggar_asset('assets/models/bottle-oven-lite.glb')); ?>">
            <div class="kiln3d__view">
                <picture class="kiln3d__poster">
                    <source media="(max-width: 899px)" srcset="<?php echo esc_url(saggar_media('kiln-poster-tall', 720)); ?>" width="720" height="900">
                    <img src="<?php echo esc_url(saggar_media('kiln-poster-wide', 1400)); ?>" srcset="<?php echo esc_url(saggar_media('kiln-poster-wide', 720)); ?> 720w, <?php echo esc_url(saggar_media('kiln-poster-wide', 1400)); ?> 1400w" sizes="100vw" width="1400" height="875" alt="<?php echo esc_attr(sprintf(__('A Longton bottle oven cut open to show the saggars stacked inside for Firing %d', 'saggar'), $firing['number'])); ?>" loading="lazy" decoding="async">
                </picture>
                <div class="kiln3d__stage" data-kiln-stage></div>
            </div>
            <figcaption class="kiln3d__caption">
                <span><?php echo esc_html(sprintf(__('(Bottle oven, Firing %d)', 'saggar'), $firing['number'])); ?></span>
                <span><?php esc_html_e('Ware glazed', 'saggar'); ?> <span data-kiln-glaze><?php echo esc_html(strtolower(SAGGAR_GLAZES[$glaze]['name'])); ?></span></span>
                <span class="kiln3d__hint"><?php esc_html_e('Scroll or drag to turn', 'saggar'); ?></span>
            </figcaption>
        </figure>
        <div class="split-word__row">
            <h2 id="make-title" class="label"><?php esc_html_e('(What we make)', 'saggar'); ?></h2>
            <p><?php esc_html_e('Plates, bowls, cups and serving pieces for everyday tables, in five glazes. When a glaze sells out it is gone until the next firing that carries it.', 'saggar'); ?></p>
            <a class="pill" href="<?php echo esc_url($shop_url); ?>"><?php echo esc_html(sprintf(__('Shop Firing %d', 'saggar'), $firing['number'])); ?> <span aria-hidden="true">↗</span></a>
        </div>
    </section>

    <figure class="bleed" data-parallax>
        <?php echo saggar_picture('saggars-stack', __('Fireclay saggars stacked at the Gladstone Pottery Museum, Longton', 'saggar'), ['sizes' => '100vw']); ?>
    </figure>

    <section class="studio" id="studio" aria-labelledby="studio-title">
        <h2 id="studio-title" class="studio__title" data-rise><?php esc_html_e('Named after the kiln boxes', 'saggar'); ?></h2>
        <figure class="studio__photo" data-rise>
            <?php echo saggar_picture('saggar-making', __('Tools and a tub of fireclay in the saggar maker’s shop at the Gladstone works', 'saggar'), ['sizes' => '(min-width: 900px) 45vw, 100vw']); ?>
        </figure>
        <div class="studio__row" data-rise>
            <p class="label"><?php esc_html_e('(The studio)', 'saggar'); ?></p>
            <div class="studio__letter">
                <?php foreach (array_filter(array_map('trim', preg_split('/\n\s*\n/', (string) saggar_setting('letter')))) as $paragraph) : ?>
                    <p><?php echo esc_html(saggar_fill($paragraph)); ?></p>
                <?php endforeach; ?>
                <p class="studio__sign"><?php echo esc_html(saggar_setting('letter_sign')); ?></p>
            </div>
            <a class="pill" href="#kiln"><?php esc_html_e('Read the kiln log', 'saggar'); ?> <span aria-hidden="true">↗</span></a>
        </div>
    </section>

    <section class="kiln" id="kiln" aria-labelledby="kiln-title">
        <h2 id="kiln-title" class="kiln__title" data-rise><?php esc_html_e('Fourteen hours up, two days down', 'saggar'); ?></h2>
        <div class="kiln__log" data-rise>
            <p class="label"><?php echo esc_html(sprintf(__('(Kiln log, Firing %d)', 'saggar'), $firing['number'])); ?></p>
            <?php foreach (saggar_kiln_log() as $day => $rows) : ?>
                <h3 class="kiln__day"><?php echo esc_html($day); ?></h3>
                <ul class="kiln__rows" role="list">
                    <?php foreach ($rows as [$what, $time]) : ?>
                        <li><span><?php echo esc_html($what); ?></span><span><?php echo esc_html($time); ?></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
            <p class="kiln__total"><span><?php echo esc_html(sprintf(__('%d pieces on the shelf', 'saggar'), $firing['pieces'])); ?></span><span><?php echo esc_html(saggar_setting('log_total')); ?></span></p>
        </div>
    </section>

    <section class="glazes" id="glazes" aria-labelledby="glazes-title">
        <div class="glazes__head">
            <p class="glazes__sub"><?php esc_html_e('Celadon, tenmoku, shino, ash and iron', 'saggar'); ?></p>
            <h2 id="glazes-title" class="giant giant--glazes" aria-label="<?php esc_attr_e('Five glazes', 'saggar'); ?>"><span aria-hidden="true">five.glazes</span></h2>
            <p class="glazes__text"><?php esc_html_e('Every glaze is tried on a tile that hangs beside the kiln before it goes on a pot. Two of them are eight hundred years old.', 'saggar'); ?></p>
            <a class="pill" href="#collection"><?php esc_html_e('Pick a glaze', 'saggar'); ?> <span aria-hidden="true">↗</span></a>
        </div>
        <div class="collage">
            <span class="rule rule--collage" aria-hidden="true"></span>
            <?php foreach ($tiles_for as $slug => $spot) : ?>
                <figure class="collage__item collage__item--<?php echo esc_attr($spot['size']); ?>" style="--x:<?php echo esc_attr($spot['left']); ?>;--y:<?php echo esc_attr($spot['top']); ?>" data-rise>
                    <span class="testtile" style="<?php echo esc_attr(saggar_glaze_style($slug)); ?>" aria-hidden="true"><?php
                    $surface = $catalog['mug']['images'][$slug]['detail'] ?? '';
                    if ($surface) {
                        printf(
                            '<img src="%1$s" srcset="%1$s 300w, %2$s 600w" sizes="(min-width: 900px) 21vw, 40vw" width="300" height="300" alt="" loading="lazy" decoding="async">',
                            esc_url(str_replace('-800x800.', '-300x300.', $surface)),
                            esc_url(str_replace('-800x800.', '-600x600.', $surface))
                        );
                    }
                    ?></span>
                    <figcaption><?php echo esc_html(sprintf(__('%s test tile', 'saggar'), SAGGAR_GLAZES[$slug]['name'])); ?></figcaption>
                </figure>
            <?php endforeach; ?>
            <figure class="collage__item collage__item--photo" style="--x:54%;--y:4%" data-rise>
                <?php echo saggar_picture('ming-celadon-bowl', __('A carved celadon bowl from the Ming dynasty', 'saggar'), ['sizes' => '(min-width: 900px) 22vw, 60vw']); ?>
                <figcaption><?php esc_html_e('Celadon bowl, Ming dynasty. Tibet Museum, Lhasa.', 'saggar'); ?></figcaption>
            </figure>
            <figure class="collage__item collage__item--photo" style="--x:56%;--y:58%" data-rise>
                <?php echo saggar_picture('hares-fur-bowl', __('A black hare’s fur tea bowl from the Song dynasty', 'saggar'), ['sizes' => '(min-width: 900px) 22vw, 60vw']); ?>
                <figcaption><?php esc_html_e('Hare’s fur tea bowl, Song dynasty. Musée de Mariemont.', 'saggar'); ?></figcaption>
            </figure>
        </div>
    </section>

    <section class="collection" id="collection" aria-labelledby="collection-title">
        <div class="collection__head">
            <h2 id="collection-title" class="collection__title" data-rise><?php echo esc_html(sprintf(__('Firing %d, while it lasts', 'saggar'), $firing['number'])); ?></h2>
            <a class="pill" href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('Shop all', 'saggar'); ?> <span aria-hidden="true">↗</span></a>
        </div>
        <div class="collection__tools">
            <?php echo saggar_glaze_tiles($glaze, $shop_url, 'filter_glaze'); ?>
            <div class="collection__arrows">
                <button class="arrow" type="button" data-scroll="-1" aria-label="<?php esc_attr_e('Previous pieces', 'saggar'); ?>">←</button>
                <button class="arrow" type="button" data-scroll="1" aria-label="<?php esc_attr_e('Next pieces', 'saggar'); ?>">→</button>
            </div>
        </div>
        <ul class="rail" role="list" data-rail>
            <?php foreach ($catalog as $slug => $item) :
                $rows = $item['glazes'][$glaze] ?? [];
                $stock = array_sum(array_column($rows, 'stock')); ?>
                <li class="card" data-product="<?php echo esc_attr($slug); ?>">
                    <a class="card__link" href="<?php echo esc_url(add_query_arg('attribute_pa_glaze', $glaze, $item['url'])); ?>">
                        <span class="card__field card__field--photo"><?php echo saggar_product_image($item, $glaze, 'large'); ?></span>
                        <span class="card__line"><span class="card__name"><?php echo esc_html($item['name']); ?></span><span class="card__price"><?php echo esc_html(saggar_price_label($item)); ?></span></span>
                        <span class="card__note" data-live="note"><?php echo esc_html(implode(__(' or ', 'saggar'), $item['sizes'])); ?> · <?php echo esc_html(strtr($stock > 0 ? __('{count} left in {glaze}', 'saggar') : __('sold out in {glaze}', 'saggar'), ['{count}' => $stock, '{glaze}' => strtolower(SAGGAR_GLAZES[$glaze]['name'])])); ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <figure class="bleed bleed--short" data-parallax>
        <?php echo saggar_picture('gladstone-bottle-kiln', __('A brick bottle kiln at the Gladstone works in Longton', 'saggar'), ['sizes' => '100vw']); ?>
    </figure>

    <section class="visit" id="visit" aria-labelledby="visit-title">
        <h2 id="visit-title" class="visit__title" data-rise><?php esc_html_e('Visit on first Saturdays', 'saggar'); ?></h2>
        <div class="visit__row">
            <p class="label"><?php esc_html_e('(Before you order)', 'saggar'); ?></p>
            <div class="visit__faq" data-rise>
                <dl class="visit__where">
                    <div><dt><?php esc_html_e('Where', 'saggar'); ?></dt><dd><?php echo esc_html(implode(', ', [saggar_setting('studio_street'), saggar_setting('studio_town'), saggar_setting('studio_postcode')])); ?></dd></div>
                    <div><dt><?php esc_html_e('When', 'saggar'); ?></dt><dd><?php echo esc_html(sprintf(__('First Saturday of the month, %s', 'saggar'), saggar_setting('open_hours'))); ?></dd></div>
                    <div><dt><?php esc_html_e('Next', 'saggar'); ?></dt><dd><?php echo esc_html(saggar_next_open_day()); ?></dd></div>
                </dl>
                <?php foreach ((array) saggar_setting('faq') as ['q' => $q, 'a' => $a]) : ?>
                    <details>
                        <summary><?php echo esc_html($q); ?></summary>
                        <p><?php echo esc_html(saggar_fill($a)); ?></p>
                    </details>
                <?php endforeach; ?>
                <div class="visit__pills">
                    <a class="pill" href="mailto:<?php echo esc_attr(saggar_setting('studio_email')); ?>"><?php esc_html_e('Write to the studio', 'saggar'); ?> <span aria-hidden="true">↗</span></a>
                    <a class="pill pill--quiet" href="<?php echo esc_url(home_url('/shipping-returns/')); ?>"><?php esc_html_e('Shipping and returns', 'saggar'); ?></a>
                </div>
            </div>
        </div>
    </section>
</main>
<?php
get_footer();
