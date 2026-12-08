<?php
get_header();

$catalog = saggar_catalog();
$glaze = 'celadon';
$firing = SAGGAR_FIRING;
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
            <span class="hero__left">Stoneware</span>
            <span class="hero__right">by the firing</span>
        </h1>
        <p class="hero__firing" aria-hidden="true">Firing <?php echo (int) $firing['number']; ?></p>
        <div class="hero__pot" aria-hidden="true" data-float><?php echo saggar_draw('pouring-jug', 'shino'); ?></div>
        <span class="rule rule--hero" aria-hidden="true"></span>
        <figure class="hero__photo">
            <?php echo saggar_picture('albion-works-kilns', 'Bottle kilns at the Albion Works, Longton', ['sizes' => '100vw', 'eager' => true]); ?>
        </figure>
    </section>

    <section class="intro" aria-labelledby="intro-title">
        <h2 id="intro-title" class="intro__statement" data-rise>One kiln in Longton, fired thirteen times a year</h2>
        <p class="intro__text" data-rise>Saggar is a stoneware studio in Longton, Stoke-on-Trent. Every pot is thrown in Etruria Marl, the red clay under the town, glazed by hand and fired to 1,280°C in one kiln. Firing <?php echo (int) $firing['number']; ?> opened on <?php echo esc_html($firing['opened']); ?>: <?php echo (int) $firing['pieces']; ?> pieces, and <?php echo (int) $left; ?> are still on the shelf.</p>
        <figure class="intro__film" data-rise>
            <video muted loop playsinline preload="none" width="480" height="854" poster="<?php echo esc_url(saggar_media('wheel-pitcher-poster', 720)); ?>" data-autoplay>
                <source src="<?php echo esc_url(get_theme_file_uri('assets/media/wheel-pitcher.webm')); ?>" type="video/webm">
                <source src="<?php echo esc_url(get_theme_file_uri('assets/media/wheel-pitcher.mp4')); ?>" type="video/mp4">
            </video>
            <figcaption>A pitcher being thrown on the wheel.</figcaption>
        </figure>
        <p class="intro__big" data-rise>Sold by the firing they came out of, about 140 at a time.</p>
    </section>

    <section class="split-word" aria-labelledby="make-title">
        <p class="giant giant--split" aria-hidden="true"><span>firing</span><span class="rule rule--giant"></span><span><?php echo (int) $firing['number']; ?></span></p>
        <figure class="kiln3d" data-kiln data-kiln-module="<?php echo esc_url(saggar_asset('assets/js/kiln.js')); ?>" data-kiln-model="<?php echo esc_url(saggar_asset('assets/models/bottle-oven.glb')); ?>">
            <div class="kiln3d__view">
                <picture class="kiln3d__poster">
                    <source media="(max-width: 899px)" srcset="<?php echo esc_url(saggar_media('kiln-poster-tall', 720)); ?>" width="720" height="900">
                    <img src="<?php echo esc_url(saggar_media('kiln-poster-wide', 1400)); ?>" srcset="<?php echo esc_url(saggar_media('kiln-poster-wide', 720)); ?> 720w, <?php echo esc_url(saggar_media('kiln-poster-wide', 1400)); ?> 1400w" sizes="100vw" width="1400" height="875" alt="A Longton bottle oven cut open to show the saggars stacked inside for Firing <?php echo (int) $firing['number']; ?>" loading="lazy" decoding="async">
                </picture>
                <div class="kiln3d__stage" data-kiln-stage></div>
            </div>
            <figcaption class="kiln3d__caption">
                <span>(Bottle oven, Firing <?php echo (int) $firing['number']; ?>)</span>
                <span>Ware glazed <span data-kiln-glaze><?php echo esc_html(strtolower(SAGGAR_GLAZES[$glaze]['name'])); ?></span></span>
                <span class="kiln3d__hint">Scroll or drag to turn</span>
            </figcaption>
        </figure>
        <div class="split-word__row">
            <h2 id="make-title" class="label">(What we make)</h2>
            <p>Plates, bowls, cups and serving pieces for everyday tables, in five glazes. When a glaze sells out it is gone until the next firing that carries it.</p>
            <a class="pill" href="<?php echo esc_url($shop_url); ?>">Shop Firing <?php echo (int) $firing['number']; ?> <span aria-hidden="true">↗</span></a>
        </div>
    </section>

    <figure class="bleed" data-parallax>
        <?php echo saggar_picture('saggars-stack', 'Fireclay saggars stacked at the Gladstone Pottery Museum, Longton', ['sizes' => '100vw']); ?>
    </figure>

    <section class="studio" id="studio" aria-labelledby="studio-title">
        <h2 id="studio-title" class="studio__title" data-rise>Named after the kiln boxes</h2>
        <figure class="studio__photo" data-rise>
            <?php echo saggar_picture('saggar-making', 'Tools and a tub of fireclay in the saggar maker’s shop at the Gladstone works', ['sizes' => '(min-width: 900px) 45vw, 100vw']); ?>
        </figure>
        <div class="studio__row" data-rise>
            <p class="label">(The studio)</p>
            <div class="studio__letter">
                <p>Longton once had nearly fifty bottle ovens. Each was packed with saggars, the fireclay boxes that kept smoke and ash off the ware. The boxes are gone; I named the studio after them because they did the patient part of the work.</p>
                <p>My clay is Etruria Marl, dug under the town. It fires a deep red wherever the glaze stops, which is why every foot on my pots is left bare. The pot you get will not match the drawing exactly. It will match its firing.</p>
                <p class="studio__sign">Ruth Ashby, potter</p>
            </div>
            <a class="pill" href="#kiln">Read the kiln log <span aria-hidden="true">↗</span></a>
        </div>
    </section>

    <section class="kiln" id="kiln" aria-labelledby="kiln-title">
        <h2 id="kiln-title" class="kiln__title" data-rise>Fourteen hours up, two days down</h2>
        <div class="kiln__log" data-rise>
            <p class="label">(Kiln log, Firing <?php echo (int) $firing['number']; ?>)</p>
            <?php
            $log = [
                'Friday' => [['Pack the kiln, 140 pieces', '6 hours'], ['Cones 9, 10 and 11 at the spyhole', '10 min']],
                'Saturday' => [['Light at 5am, candle to 600°C', '5 hours'], ['Body reduction at 1,000°C', '2 hours'], ['Climb to 1,280°C', '7 hours'], ['Cone 10 bends, damper shut', '7pm']],
                'Sunday to Monday' => [['Cool with the door sealed', '48 hours'], ['Unpack and sort the seconds', '4 hours']],
            ];
            foreach ($log as $day => $rows) : ?>
                <h3 class="kiln__day"><?php echo esc_html($day); ?></h3>
                <ul class="kiln__rows" role="list">
                    <?php foreach ($rows as [$what, $time]) : ?>
                        <li><span><?php echo esc_html($what); ?></span><span><?php echo esc_html($time); ?></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
            <p class="kiln__total"><span>140 pieces on the shelf</span><span>5 days</span></p>
        </div>
    </section>

    <section class="glazes" id="glazes" aria-labelledby="glazes-title">
        <div class="glazes__head">
            <p class="glazes__sub">Celadon, tenmoku, shino, ash and iron</p>
            <h2 id="glazes-title" class="giant giant--glazes">five.glazes</h2>
            <p class="glazes__text">Every glaze is tried on a tile that hangs beside the kiln before it goes on a pot. Two of them are eight hundred years old.</p>
            <a class="pill" href="#collection">Pick a glaze <span aria-hidden="true">↗</span></a>
        </div>
        <div class="collage">
            <span class="rule rule--collage" aria-hidden="true"></span>
            <?php foreach ($tiles_for as $slug => $spot) : ?>
                <figure class="collage__item collage__item--<?php echo esc_attr($spot['size']); ?>" style="--x:<?php echo esc_attr($spot['left']); ?>;--y:<?php echo esc_attr($spot['top']); ?>" data-rise>
                    <span class="testtile" style="<?php echo esc_attr(saggar_glaze_style($slug)); ?>" aria-hidden="true"></span>
                    <figcaption><?php echo esc_html(SAGGAR_GLAZES[$slug]['name']); ?> test tile</figcaption>
                </figure>
            <?php endforeach; ?>
            <figure class="collage__item collage__item--photo" style="--x:54%;--y:4%" data-rise>
                <?php echo saggar_picture('ming-celadon-bowl', 'A carved celadon bowl from the Ming dynasty', ['sizes' => '(min-width: 900px) 22vw, 60vw']); ?>
                <figcaption>Celadon bowl, Ming dynasty. Tibet Museum, Lhasa.</figcaption>
            </figure>
            <figure class="collage__item collage__item--photo" style="--x:56%;--y:58%" data-rise>
                <?php echo saggar_picture('hares-fur-bowl', 'A black hare’s fur tea bowl from the Song dynasty', ['sizes' => '(min-width: 900px) 22vw, 60vw']); ?>
                <figcaption>Hare’s fur tea bowl, Song dynasty. Musée de Mariemont.</figcaption>
            </figure>
        </div>
    </section>

    <section class="collection" id="collection" aria-labelledby="collection-title">
        <div class="collection__head">
            <h2 id="collection-title" class="collection__title" data-rise>Firing <?php echo (int) $firing['number']; ?>, while it lasts</h2>
            <a class="pill" href="<?php echo esc_url($shop_url); ?>">Shop all <span aria-hidden="true">↗</span></a>
        </div>
        <div class="collection__tools">
            <?php echo saggar_glaze_tiles($glaze, $shop_url, 'filter_glaze'); ?>
            <div class="collection__arrows">
                <button class="arrow" type="button" data-scroll="-1" aria-label="Previous pieces">←</button>
                <button class="arrow" type="button" data-scroll="1" aria-label="Next pieces">→</button>
            </div>
        </div>
        <ul class="rail" role="list" data-rail>
            <?php foreach ($catalog as $slug => $item) :
                $rows = $item['glazes'][$glaze] ?? [];
                $stock = array_sum(array_column($rows, 'stock')); ?>
                <li class="card" data-product="<?php echo esc_attr($slug); ?>">
                    <a class="card__link" href="<?php echo esc_url(add_query_arg('attribute_pa_glaze', $glaze, $item['url'])); ?>">
                        <span class="card__field"><?php echo saggar_draw($slug, $glaze, ['class' => 'pot--live', 'label' => sprintf('Drawing of the %s in %s', strtolower($item['name']), strtolower(SAGGAR_GLAZES[$glaze]['name']))]); ?></span>
                        <span class="card__line"><span class="card__name"><?php echo esc_html($item['name']); ?></span><span class="card__price">/ <?php echo esc_html(saggar_money($item['from'])); ?></span></span>
                        <span class="card__note" data-live="note"><?php echo esc_html(implode(' or ', $item['sizes'])); ?> · <?php echo $stock > 0 ? (int) $stock . ' left in ' . esc_html(strtolower(SAGGAR_GLAZES[$glaze]['name'])) : 'sold out in ' . esc_html(strtolower(SAGGAR_GLAZES[$glaze]['name'])); ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <figure class="bleed bleed--short" data-parallax>
        <?php echo saggar_picture('gladstone-bottle-kiln', 'A brick bottle kiln at the Gladstone works in Longton', ['sizes' => '100vw']); ?>
    </figure>

    <section class="visit" id="visit" aria-labelledby="visit-title">
        <h2 id="visit-title" class="visit__title" data-rise>Visit on first Saturdays</h2>
        <div class="visit__row">
            <p class="label">(Before you order)</p>
            <div class="visit__faq" data-rise>
                <?php
                $questions = [
                    ['Can it go in the dishwasher?', 'Plates, bowls and mugs, yes. The platter is safer washed by hand because of its size. Everything is microwave safe.'],
                    ['How much is delivery?', '£6.50 in the UK and free over £120. £18 to Europe and £32 to the rest of the world, all tracked.'],
                    ['What if it arrives broken?', 'Send a photograph of the piece and the box within 7 days and I replace it from the same firing if one is left, or refund it in full.'],
                    ['When is the next firing?', sprintf('Firing %d goes in on %s and the door opens on %s, 10am to 4pm, at Unit 4, Uttoxeter Road, Longton.', SAGGAR_FIRING['next'], SAGGAR_FIRING['next_in'], SAGGAR_FIRING['next_on'])],
                    ['Do you make sets for restaurants?', 'Yes, from twenty pieces of one shape. Write with the shape, the glaze and how many you need.'],
                ];
                foreach ($questions as [$q, $a]) : ?>
                    <details>
                        <summary><?php echo esc_html($q); ?></summary>
                        <p><?php echo esc_html($a); ?></p>
                    </details>
                <?php endforeach; ?>
                <div class="visit__pills">
                    <a class="pill" href="mailto:studio@saggar.test">Write to the studio <span aria-hidden="true">↗</span></a>
                    <a class="pill pill--quiet" href="<?php echo esc_url(home_url('/shipping-returns/')); ?>">Shipping and returns</a>
                </div>
            </div>
        </div>
    </section>
</main>
<?php
get_footer();
