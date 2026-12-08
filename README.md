# Saggar

**Stoneware by the firing, from one kiln in Longton.**

[![A 12 second loop of the Saggar shop: glaze tiles recolour every product and the carousel moves on](docs/demo/saggar-demo.gif)](docs/demo/saggar-demo.mp4)

[Watch the full walkthrough (MP4, about two minutes)](docs/demo/saggar-demo.mp4)

Saggar is a WooCommerce shop for a one-kiln stoneware studio in Stoke-on-Trent that sells its pots by the numbered firing. It is a custom classic theme, not a page builder: a scroll-driven three.js bottle kiln that renders off the main thread, glaze tiles that recolour every product on the page, path-traced product photos for each glaze and view, UK VAT and shipping zones set up properly, and an owner admin with a one-screen firing stock grid and a "Today at the studio" dashboard. It shows how I build a shop that feels designed, stays fast on a phone and is easy for the owner to run.

> Saggar is a fictional studio made for this portfolio. No real orders are taken and the products do not exist.

## Features

### Storefront and UX
- Editorial home page with a split hero, intro, studio story, kiln log, glaze collage, product carousel and a visit section with address, hours and the next open day.
- Glaze tiles on the home page, shop and product page swap the photo, the stock note and the link of every card at once, and warm the next glaze in the background so the swap is instant.
- Product page with glaze tiles, size pills (a keyboard-friendly radio group), sold-out sizes marked in text, a request link for the next firing, a gallery with three views per glaze and a sticky buy bar on phones.
- A posting date on the product, basket, checkout, thank-you page and email ("Order before 2pm and it is posted today, with you by ...") that skips weekends and UK bank holidays.
- Branded empty basket, 404 page, login and account pages, all in the studio voice.

### 3D and motion
- A bottle oven built in three.js that turns as you scroll, with a cutaway of the stacked saggars and a glowing firebox. It follows the chosen glaze.
- The scene is built and drawn in a module worker on an OffscreenCanvas, so scrolling stays smooth; it falls back to an in-page renderer, and to a still poster with reduced motion, Save-Data or no WebGL.
- One GLB in two weights (Meshopt geometry and AVIF textures): 1.2 MB for desktop, 0.5 MB for phones. Details in [docs/kiln.md](docs/kiln.md).
- Hero, reveals and parallax start at first paint and run on CSS scroll timelines, so nothing flashes in late.
- Product photos are path-traced renders of each shape in each glaze, made with `three-gpu-pathtracer` in `tools/render/`.

### WooCommerce
- Variable products (glaze by size) with per-variation stock, SKUs and prices, built by a setup script from one catalogue.
- UK VAT at 20 percent with prices including tax, rounded once over the basket so the basket and the receipt agree to the penny.
- Shipping zones: Royal Mail Tracked 48 in the UK with free delivery over £120, Tracked to Europe and Tracked worldwide.
- Block basket and checkout restyled to the theme, with bank transfer and cheque as offline payments. A `FIRSTSATURDAY` coupon gives 10 percent over £60.
- Order, account and password emails rewritten and branded, with a matching header image.

### Owner admin
- **Firing stock**: one grid of every shape and size by glaze. After a firing the owner types the counts and saves once, instead of opening every variation.
- **Today at the studio**: a dashboard widget with orders to post, orders awaiting payment, pieces left on the shelf and today's post cut-off.
- **Studio settings**: firing number and dates, opening hours, address, the letter, the kiln log, the FAQ, the posting cut-off and UK bank holidays, with token chips for the copy and a "Start the next firing" action.
- Menus trimmed to what a small studio uses. Every string is translatable (`saggar` text domain).

### Performance and SEO
- No page builder and no jQuery in the head. Theme assets are gzipped with a year of cache, fonts are preloaded with metric-matched fallbacks, and phones get 1080 px photos.
- Layout shift is 0 on every page in the review runs. Lighthouse results are below.
- Product schema as a `ProductGroup` with a `Product` per variant (SKU, price, stock, shipping and returns), plus `Organization`, `Store`, `WebSite`, `BreadcrumbList` and `ItemList`.
- Titles, meta descriptions, canonical links, Open Graph and Twitter cards on every page, an XML sitemap, `en-GB` language tags and `noindex` on basket, checkout and account.

Lighthouse 13.7 on the local Docker build, run on 8 December 2026. Scores are Performance, Accessibility, Best Practices and SEO. Mobile uses the default slow 4G and 4x CPU throttling.

| Page | Mobile | Desktop | Mobile LCP, TBT, CLS |
| --- | --- | --- | --- |
| Home | 92, 100, 100, 100 | 100, 100, 100, 100 | 2.1 s, 270 ms, 0 |
| Shop | 99, 100, 100, 100 | 100, 100, 100, 100 | 1.7 s, 70 ms, 0 |
| Product (mug) | 100, 100, 100, 100 | 99, 100, 100, 100 | 1.2 s, 30 ms, 0 |

Home on mobile was measured in a Chrome window instead of headless Chrome, because the headless trace failed twice on that page.

### Security
- Security headers on every storefront, login and admin response: `X-Content-Type-Options`, `X-Frame-Options`, a `frame-ancestors`, `base-uri` and `object-src` policy, `Referrer-Policy`, `Permissions-Policy` and `Cross-Origin-Opener-Policy`, plus HSTS when served over HTTPS.
- Every admin form checks a nonce and a capability (`manage_woocommerce` for stock and the firing action, `edit_theme_options` for settings). A logged-out POST to the stock grid or the firing action gets a 400, and settings are cleaned by a sanitize callback before they are saved.
- Output goes through WordPress escaping functions, `X-Powered-By` and `X-Pingback` are removed, XML-RPC logins are off, and secrets live in `.env`, which is never committed.

## Screenshots

| | |
| --- | --- |
| ![Home hero at 1440 px](docs/demo/shots/01-home-hero-1440.webp) | ![Glaze tiles recolour every product, celadon then iron](docs/demo/shots/02-glaze-tiles-recolour-1440.webp) |
| Home hero | Glaze tiles recolour the carousel |
| ![The 3D bottle kiln](docs/demo/shots/03-kiln-3d-1440.webp) | ![Product page for the mug](docs/demo/shots/04-product-1440.webp) |
| The 3D bottle kiln | Product page |
| ![Basket with two pieces](docs/demo/shots/05-basket-1440.webp) | ![Checkout with UK delivery](docs/demo/shots/06-checkout-1440.webp) |
| Basket | Checkout |
| ![Branded empty basket](docs/demo/shots/07-empty-basket-1440.webp) | ![Branded 404 page](docs/demo/shots/08-not-found-404-1440.webp) |
| Empty basket | 404 page |
| ![Four phone views at 390 px](docs/demo/shots/09-phone-views-390.webp) | ![Lighthouse scores](docs/demo/shots/10-lighthouse-scores.webp) |
| Phone at 390 px: home, carousel, product and basket | Lighthouse, mobile and desktop |
| ![Product JSON-LD and schema validator result](docs/demo/shots/11-product-schema.webp) | ![Search metadata and sitemap](docs/demo/shots/12-seo-meta-sitemap.webp) |
| Product schema | Search metadata and sitemap |
| ![Today at the studio dashboard](docs/demo/shots/13-admin-today-dashboard.webp) | ![Firing stock grid](docs/demo/shots/14-admin-firing-stock.webp) |
| Owner dashboard | Firing stock grid |
| ![Security headers](docs/demo/shots/15-security-headers.webp) | ![Branded order email](docs/demo/shots/16-email-order-received.webp) |
| Security headers | Branded order email |

## Stack

- WordPress 7.1 and WooCommerce 11.3 on PHP 8.3, MariaDB 11, Apache, all in Docker Compose. Mailpit catches outgoing mail.
- A custom classic theme in plain PHP, CSS and JavaScript, with WooCommerce Blocks for the basket and checkout.
- three.js r187 for the kiln, bundled with esbuild, models compressed with glTF Transform (Meshopt and AVIF).
- `three-gpu-pathtracer` for the product renders, Python with OpenCV for cut-outs and WebP output.
- Puppeteer scripts in `tools/kiln/` that check the flows, the kiln fallbacks, scroll smoothness and layout.

## Run it locally

You need Docker and a POSIX shell (Git Bash works on Windows).

```sh
git clone https://github.com/MarvelCollin/Saggar.git
cd Saggar
cp .env.example .env
sh scripts/setup.sh
```

`setup.sh` starts the containers, installs WordPress and WooCommerce, activates the theme and runs the setup scripts for the catalogue, pages, menus, shipping, tax, emails and admin. Then open:

- Shop: http://localhost:8091
- Admin: http://localhost:8091/wp-admin (the user and password from your `.env`)
- Mailpit: http://localhost:8092

Product photos are not in the repo. To render and attach them (needs a GPU and Chrome):

```sh
npm install
node tools/render/build.mjs
npx http-server -p 8093 .
node tools/render/render.mjs
python tools/render/finish.py tools/render/out/png scripts/out/render
sh scripts/setup.sh
```

To rebuild the kiln bundle and models, see [docs/kiln.md](docs/kiln.md).

## Project structure

```
docker-compose.yml     WordPress, MariaDB, Mailpit and a wp-cli service
docker/php.ini         PHP limits, expose_php off
mu-plugins/            SMTP to Mailpit and the studio sender address
scripts/               setup.sh and the wp-cli setup scripts (catalogue, pages, menus, emails, admin)
theme/saggar/          the theme
  inc/                 store data, WooCommerce changes, stock grid, settings, SEO, emails, admin, security
  woocommerce/         template overrides for the shop, product page and emails
  assets/              CSS, site.js, the built kiln bundle, GLB models, fonts and photos
  src/kiln/            kiln source: scene, loader, worker and textures
tools/kiln/            kiln bake, compress and build scripts, plus browser checks
tools/render/          the path-traced product renderer
tools/brand, email/    site icon and email header generators
media-src/             original photographs before resizing
docs/                  reviews, kiln notes, the demo video and screenshots
catalog.md             the Firing 31 catalogue with every SKU, price and stock count
```

## Credits

Photographs from Wikimedia Commons, used under their licences and credited in the site footer:

- Bottle Kiln, Gladstone Pottery, Longton, by Brian Deegan, [CC BY-SA 2.0](https://commons.wikimedia.org/wiki/File:Bottle_Kiln,_Gladstone_Pottery,_Longton_-_geograph.org.uk_-_5436513.jpg)
- Bottle Kilns at the Albion Works, Longton, by Brian Deegan, [CC BY-SA 2.0](https://commons.wikimedia.org/wiki/File:Bottle_Kilns_at_the_Albion_Works,_Longton_-_geograph.org.uk_-_5110794.jpg)
- Saggars, by NotFromUtrecht, [CC BY-SA 3.0](https://commons.wikimedia.org/wiki/File:Saggars.jpg)
- Gladstone saggar making, by Clem Rutter, [CC BY-SA 3.0](https://commons.wikimedia.org/wiki/File:Gladstone_saggar_making_mows_3774.JPG)
- Ming celadon bowl, Tibet, by Gary Todd, [CC0](https://commons.wikimedia.org/wiki/File:Ming_Celadon_Bowl,_Tibet.jpg)
- Hare's fur tea bowl, Song dynasty, Musée de Mariemont, by Vassil, [CC0](https://commons.wikimedia.org/wiki/File:Hare%27s_fur_Tea_bowl_Song_Dynasty_Mus%C3%A9e_Mariemont_08112015_1.jpg)
- Potter's wheel video, by Lili Arsova, [CC0](https://commons.wikimedia.org/wiki/File:%D0%93%D1%80%D0%BD%D1%87%D0%B0%D1%80%D1%81%D0%BA%D0%BE_%D0%BA%D0%BE%D0%BB%D1%86%D0%B5.webm)

The product photos, the kiln model and the glaze tiles are made for this project. Fonts: Gloock and Inter, both under the SIL Open Font License.

## Note

Saggar, its studio, its potter and its address are fictional. The brand, copy and catalogue were written for this portfolio piece, and any likeness to a real business is a coincidence.

## Licence

The theme is GPL-2.0-or-later, as WordPress themes are.
