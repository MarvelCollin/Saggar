<?php
get_header();

$catalog = saggar_catalog();
$plate = $catalog['dinner-plate'] ?? null;
$glaze = 'celadon';
$firing = SAGGAR_FIRING;
$left = saggar_pieces_left();
$shop_url = wc_get_page_permalink('shop');
?>
<main id="main">
    <div class="split">
        <div class="split__read">
            <header class="sheet hero" data-scene="kiln">
                <div class="hero__top">
                    <a href="#kiln">The kiln</a>
                    <a class="hero__mark" href="<?php echo esc_url(home_url('/')); ?>">Saggar</a>
                    <a href="<?php echo esc_url(wc_get_cart_url()); ?>">Basket <?php echo esc_html((string) saggar_basket_count()); ?></a>
                </div>
                <div class="hero__body" data-rise>
                    <h1>Stoneware, sold by the firing</h1>
                    <p class="hero__lead">One kiln in Longton, thirteen firings a year. Firing <?php echo (int) $firing['number']; ?> opened on <?php echo esc_html($firing['opened']); ?>: <?php echo (int) $firing['pieces']; ?> pieces in celadon, tenmoku, shino, ash and iron, and <?php echo (int) $left; ?> are still on the shelf.</p>
                    <a class="button" href="#pick">Shop Firing <?php echo (int) $firing['number']; ?></a>
                </div>
            </header>

            <section class="sheet pick" id="pick" data-scene="pot" aria-labelledby="pick-title">
                <div class="pick__head" data-rise>
                    <h2 id="pick-title">Pick a glaze</h2>
                    <p>Every glaze is tried on a tile that hangs beside the kiln before it goes on a pot. Choose one and the plate on the stand takes it.</p>
                </div>
                <?php echo saggar_glaze_tiles($glaze, $plate ? $plate['url'] : $shop_url); ?>
                <div class="pick__plate" aria-hidden="true">
                    <?php echo saggar_draw('dinner-plate', $glaze, ['class' => 'pot--live']); ?>
                </div>
                <?php if ($plate) : ?>
                    <div class="pick__item" data-rise>
                        <h3 class="pick__title" data-live="title">Dinner plate in <?php echo esc_html(SAGGAR_GLAZES[$glaze]['name']); ?></h3>
                        <p class="pick__about" data-live="about"><?php echo esc_html(saggar_glaze_about($glaze)); ?> <?php echo esc_html($plate['short']); ?></p>
                    </div>
                    <div class="cells" data-live="cells">
                        <?php foreach ($plate['sizes'] as $size_slug => $size_label) :
                            $row = $plate['glazes'][$glaze][$size_slug] ?? null;
                            if (!$row) {
                                continue;
                            } ?>
                            <a class="cell" href="<?php echo esc_url($row['add']); ?>" data-size="<?php echo esc_attr($size_slug); ?>">
                                <span class="cell__main"><?php echo esc_html($size_label); ?>, <?php echo esc_html(saggar_money($row['price'])); ?></span>
                                <span class="cell__note"><?php echo (int) $row['stock']; ?> left · add to basket</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="sheet firing" id="firing" data-scene="pot" aria-labelledby="firing-title">
                <div class="firing__head" data-rise>
                    <h2 id="firing-title">Everything from Firing <?php echo (int) $firing['number']; ?></h2>
                    <p>Eight shapes in five glazes. When a glaze sells out it is gone until the next firing that carries it.</p>
                </div>
                <ul class="menu" role="list">
                    <?php foreach ($catalog as $slug => $item) : ?>
                        <li class="menu__row" data-rise>
                            <a class="menu__link" href="<?php echo esc_url($item['url']); ?>" data-shape="<?php echo esc_attr($slug); ?>">
                                <span class="menu__pot"><?php echo saggar_draw($slug, $glaze, ['class' => 'pot--live']); ?></span>
                                <span class="menu__name"><?php echo esc_html($item['name']); ?></span>
                                <span class="menu__sizes"><?php echo esc_html(implode(' or ', $item['sizes'])); ?></span>
                                <span class="menu__price">from <?php echo esc_html(saggar_money($item['from'])); ?></span>
                                <span class="menu__left"><?php echo (int) $item['left']; ?> left</span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a class="button" href="<?php echo esc_url($shop_url); ?>">See the whole firing in the shop</a>
            </section>
        </div>

        <div class="split__stage">
            <div class="stage" data-stage data-glaze="<?php echo esc_attr($glaze); ?>">
                <div class="stage__layer stage__layer--photo is-on" data-layer="kiln">
                    <?php echo saggar_picture('gladstone-bottle-kiln', 'A brick bottle kiln at the Gladstone works in Longton', ['class' => 'stage__img is-on', 'eager' => true]); ?>
                    <?php echo saggar_picture('saggars-stack', 'Fireclay saggars stacked at the Gladstone Pottery Museum', ['class' => 'stage__img']); ?>
                    <?php echo saggar_picture('enson-works-kilns', 'Bottle kilns over Short Street, Longton', ['class' => 'stage__img']); ?>
                </div>
                <div class="stage__layer stage__layer--pot" data-layer="pot">
                    <?php echo saggar_draw('dinner-plate', $glaze, ['class' => 'pot--stage pot--live', 'label' => 'Drawing of the dinner plate in celadon']); ?>
                    <p class="stage__caption" data-live="caption">Dinner plate, celadon, Firing <?php echo (int) $firing['number']; ?></p>
                </div>
                <p class="stage__bar"><span>Kiln opens first Saturday, 10am</span><span>Uttoxeter Road, Longton ST3</span></p>
            </div>
        </div>
    </div>

    <section class="log" id="kiln" aria-labelledby="kiln-title">
        <div class="log__text" data-rise>
            <h2 id="kiln-title">Fourteen hours up, two days down</h2>
            <p>Every firing is logged by hand on one sheet. This is the log of Firing <?php echo (int) $firing['number']; ?>, kept by the spyhole from five in the morning.</p>
            <figure class="log__film">
                <video muted loop playsinline preload="none" width="480" height="854" poster="<?php echo esc_url(saggar_media('wheel-pitcher-poster', 720)); ?>" data-autoplay>
                    <source src="<?php echo esc_url(get_theme_file_uri('assets/media/wheel-pitcher.webm')); ?>" type="video/webm">
                    <source src="<?php echo esc_url(get_theme_file_uri('assets/media/wheel-pitcher.mp4')); ?>" type="video/mp4">
                </video>
                <figcaption>A pitcher being thrown on the wheel.</figcaption>
            </figure>
        </div>
        <div class="slip" data-rise>
            <p class="slip__title">Kiln log, Firing <?php echo (int) $firing['number']; ?></p>
            <?php
            $log = [
                'Friday' => [['Pack the kiln, 140 pieces', '6 hours'], ['Cones 9, 10 and 11 at the spyhole', '10 min']],
                'Saturday' => [['Light at 5am, candle to 600°C', '5 hours'], ['Body reduction at 1,000°C', '2 hours'], ['Climb to 1,280°C', '7 hours'], ['Cone 10 bends, damper shut', '7pm']],
                'Sunday to Monday' => [['Cool with the door sealed', '48 hours'], ['Unpack and sort the seconds', '4 hours']],
            ];
            foreach ($log as $day => $rows) : ?>
                <h3 class="slip__day"><?php echo esc_html($day); ?></h3>
                <ul class="slip__rows" role="list">
                    <?php foreach ($rows as [$what, $time]) : ?>
                        <li><span><?php echo esc_html($what); ?></span><span class="slip__dots" aria-hidden="true"></span><span><?php echo esc_html($time); ?></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
            <p class="slip__total"><span>140 pieces on the shelf</span><span>5 days</span></p>
        </div>
    </section>

    <section class="letter" id="letter" aria-labelledby="letter-title">
        <div class="letter__col">
            <div class="letter__head" data-rise>
                <span class="letter__cone" aria-hidden="true"><svg viewBox="0 0 44 44"><circle cx="22" cy="22" r="22"/><path d="M15 34 L22 9 L29 34 Z"/></svg></span>
                <h2 id="letter-title">Why I sell by the firing</h2>
            </div>
            <div class="letter__body" data-rise>
                <p>I fire one kiln, and it holds about a hundred and forty pieces. That is the whole studio, so that is how I sell: by the firing.</p>
                <p>Longton once had nearly fifty bottle ovens. Each was packed with saggars, the fireclay boxes that kept smoke and ash off the ware. The boxes are gone; I named the studio after them because they did the patient part of the work.</p>
                <p>My clay is Etruria Marl, dug under the town. It fires a deep red wherever the glaze stops, which is why every foot on my pots is left bare.</p>
                <p>The glazes are old ones. Celadon and the black tenmoku were fired in China eight hundred years ago, and they still move in the kiln the same way: shino near the flame flashes orange, and ash runs greener at the top. <mark>The pot you get will not match the drawing exactly. It will match its firing.</mark></p>
            </div>
            <div class="letter__pair" data-rise>
                <figure>
                    <?php echo saggar_picture('ming-celadon-bowl', 'A carved celadon bowl from the Ming dynasty', ['sizes' => '(min-width: 900px) 260px, 50vw']); ?>
                    <figcaption>Celadon bowl, Ming dynasty. Tibet Museum, Lhasa.</figcaption>
                </figure>
                <figure>
                    <?php echo saggar_picture('hares-fur-bowl', 'A black hare’s fur tea bowl from the Song dynasty', ['sizes' => '(min-width: 900px) 260px, 50vw']); ?>
                    <figcaption>Hare’s fur tea bowl, Song dynasty. Musée de Mariemont.</figcaption>
                </figure>
            </div>
            <div class="letter__body" data-rise>
                <p>The door opens on the first Saturday of the month. Come and see it if you can.</p>
                <p class="letter__sign">Ruth Ashby<span>Potter, Saggar</span></p>
            </div>
        </div>
    </section>

    <section class="faq" id="faq" aria-labelledby="faq-title">
        <div class="faq__text">
            <h2 id="faq-title" data-rise>Before you order</h2>
            <ul class="faq__facts" role="list" data-rise>
                <li>Studio: Unit 4, Uttoxeter Road, Longton ST3 1PH</li>
                <li>Open day: first Saturday of the month, 10am to 4pm</li>
                <li>Orders are packed on Mondays and Thursdays</li>
            </ul>
            <div class="faq__list" data-rise>
                <?php
                $questions = [
                    ['Can it go in the dishwasher?', 'Plates, bowls and mugs, yes. The platter is safer washed by hand because of its size. Everything is microwave safe.'],
                    ['How much is delivery?', '£6.50 in the UK and free over £120. £18 to Europe and £32 to the rest of the world, all tracked.'],
                    ['What if it arrives broken?', 'Send a photograph of the piece and the box within 7 days and I replace it from the same firing if one is left, or refund it in full.'],
                    ['Will mine look like the drawing?', 'Close, not identical. Glaze moves in the kiln, so each piece is drawn in its glaze, not as itself.'],
                    ['When is the next firing?', sprintf('Firing %d goes in on %s and the door opens on %s.', SAGGAR_FIRING['next'], SAGGAR_FIRING['next_in'], SAGGAR_FIRING['next_on'])],
                    ['Do you make sets for restaurants?', 'Yes, from twenty pieces of one shape. Write with the shape, the glaze and how many you need.'],
                ];
                foreach ($questions as [$q, $a]) : ?>
                    <details>
                        <summary><?php echo esc_html($q); ?></summary>
                        <p><?php echo esc_html($a); ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
            <div class="faq__actions" data-rise>
                <a class="button" href="<?php echo esc_url($shop_url); ?>">Shop Firing <?php echo (int) $firing['number']; ?></a>
                <a class="textlink" href="<?php echo esc_url(home_url('/shipping-returns/')); ?>">Shipping and returns</a>
            </div>
        </div>
        <div class="faq__photos" data-rise>
            <?php echo saggar_picture('saggar-making', 'Tools and a tub of fireclay in the saggar maker’s shop at the Gladstone works', ['class' => 'faq__tall', 'sizes' => '(min-width: 900px) 45vw, 100vw']); ?>
            <?php echo saggar_picture('british-museum-saggar', 'A stoneware saggar from a kiln, in the British Museum', ['class' => 'faq__square', 'sizes' => '(min-width: 900px) 15vw, 38vw']); ?>
        </div>
    </section>

    <section class="contact" id="contact" aria-labelledby="contact-title">
        <p class="contact__statement" data-rise>Commissions, restaurant sets and open days: write, and I reply within two days.</p>
        <?php echo saggar_picture('enson-works-kilns', 'Bottle kilns at the Enson works, Short Street, Longton', ['class' => 'contact__photo', 'sizes' => '170px']); ?>
        <div class="contact__links" data-rise>
            <h2 id="contact-title" class="contact__q">Coming to the next opening?</h2>
            <a href="mailto:studio@saggar.test">studio@saggar.test</a>
            <a href="https://www.instagram.com/">Instagram</a>
            <p class="contact__note">Longton, Stoke-on-Trent. Replies within two working days.</p>
        </div>
    </section>
</main>
<?php
get_footer();
