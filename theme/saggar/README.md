# Saggar theme

A classic WooCommerce theme for a one-kiln stoneware studio that sells by the numbered firing. Saggar is a fictional studio and this is a portfolio build, so no real orders are taken.

## Requirements

- WordPress 6.5 or later, PHP 8.1 or later
- WooCommerce 9.0 or later, with the Blocks cart and checkout pages

## What the client can edit

- **Appearance → Menus**: the Main, Footer and Legal menus.
- **Studio** (its own admin menu item): firing number and dates, opening hours, studio address and email, the letter and its signature, the kiln log and the FAQ. Dates are stored as ISO and printed with the site's date format in Europe/London time.
- **Products**: short description, long description, glaze and size variations, prices and stock. Each product has five glazes; a sold-out glaze is struck through on its tile.
- Every string in the theme is translatable with the `saggar` text domain (`languages/saggar.pot`).

## Product photos

Product images are path-traced renders, one per glaze and view (hero, from above, glaze close up). The renderer lives in `tools/render/` of the project repo; `scripts/attach-renders.php` sets them as the product image, gallery and variation images. Cards swap the photo instantly when a glaze tile is picked and warm the next glaze in the background.

## Structure

- `inc/store.php`: cached catalog, product images, firing data
- `inc/woocommerce.php`: glaze tiles, Blocks wording, basket count
- `inc/seo.php`: meta description, Open Graph, canonical, Product and Store schema, sitemap rules
- `inc/settings.php`, `inc/menus.php`: the Studio settings page and menu locations
- `assets/js/site.js`: glaze swap, gallery, menu toggle, sticky buy bar, cart notices
- `src/kiln/`: the scroll-driven 3D kiln on the home page

## Licence

GPL-2.0-or-later. Photographs from Wikimedia Commons are credited in the footer under their own licences.
