import puppeteer from 'puppeteer-core';

const out = process.env.OUT;
const browser = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--use-angle=d3d11', '--enable-gpu'] });
const sizes = [[1440, 900, false], [390, 844, true]].filter(([w]) => !process.env.ONLY || String(w) === process.env.ONLY);
for (const [w, h, m] of sizes) {
  const ctx = await browser.createBrowserContext();
  const page = await ctx.newPage();
  page.setDefaultNavigationTimeout(90000);
  const errors = [];
  const reqs = [];
  page.on('response', (r) => r.url().includes('remove-item') && reqs.push(r.status()));
  page.on('pageerror', (e) => errors.push(e.message));
  page.on('console', (c) => c.type() === 'error' && errors.push(c.text()));
  await page.setViewport({ width: w, height: h, deviceScaleFactor: m ? 3 : 1, isMobile: m, hasTouch: m });
  await page.goto('http://localhost:8091/cart/', { waitUntil: 'load' });
  const emptyServer = await page.evaluate(() => document.querySelector('.basket-empty__title')?.textContent);
  await page.screenshot({ path: `${out}/cart-empty-${w}.jpg`, type: 'jpeg', quality: 60 });
  await page.goto('http://localhost:8091/product/mug/?attribute_pa_glaze=ash', { waitUntil: 'load' });
  await page.evaluate(() => document.querySelectorAll('.size')[1]?.click());
  await new Promise((r) => setTimeout(r, 800));
  const variation = await page.evaluate(() => ({ price: document.querySelector('.woocommerce-variation-price')?.textContent.trim(), id: document.querySelector('input.variation_id')?.value, jquery: !!window.jQuery }));
  await Promise.all([page.waitForNavigation(), page.evaluate(() => document.querySelector('form.variations_form .single_add_to_cart_button').click())]);
  await page.waitForSelector('.wc-block-cart-items__row', { timeout: 30000 });
  await new Promise((r) => setTimeout(r, 3000));
  const cart = await page.evaluate(() => document.querySelector('.wc-block-components-totals-wrapper:last-child, .wc-block-components-totals-footer-item')?.innerText.replace(/\s+/g, ' ').trim());
  await page.goto('http://localhost:8091/checkout/', { waitUntil: 'load' });
  await page.waitForSelector('input[name="radio-control-wc-payment-method-options"]', { timeout: 30000 });
  await new Promise((r) => setTimeout(r, 6000));
  const checkout = await page.evaluate(() => ({
    pay: [...document.querySelectorAll('input[name="radio-control-wc-payment-method-options"]')].map((i) => i.closest('label, .wc-block-components-radio-control__option')?.textContent.trim()),
    attribution: { cookie: document.cookie.includes('sbjs_current'), data: !!window.wp?.data?.select('wc/store/checkout')?.getExtensionData?.()?.['woocommerce/order-attribution'] },
  }));
  await page.screenshot({ path: `${out}/checkout-${w}.jpg`, type: 'jpeg', quality: 60 });
  await page.goto('http://localhost:8091/cart/', { waitUntil: 'load' });
  await page.waitForSelector('.wc-block-cart-item__remove-link', { timeout: 30000 });
  await new Promise((r) => setTimeout(r, 2000));
  await page.evaluate(() => document.querySelector('.wc-block-cart-item__remove-link').click());
  await page.waitForSelector('.wp-block-woocommerce-empty-cart-block .basket-empty__title', { timeout: 30000 }).catch(() => null);
  await new Promise((r) => setTimeout(r, 2500));
  const server = await page.evaluate(() => fetch('/wp-json/wc/store/v1/cart', { credentials: 'same-origin' }).then((r) => r.json()).then((c) => c.items_count));
  console.log('server count', server, JSON.stringify(reqs));
  const emptyClient = await page.evaluate(() => ({ settling: document.querySelector('.wp-block-woocommerce-cart')?.className, store: !!window.wc?.wcBlocksData?.CART_STORE_KEY, items: window.wp?.data?.select('wc/store/cart')?.getCartData()?.itemsCount, resolved: window.wp?.data?.select('wc/store/cart')?.hasFinishedResolution('getCartData'), title: document.querySelector('.basket-empty__title')?.textContent, grid: !!document.querySelector('.wc-block-grid__products'), count: document.querySelector('.bar__count')?.textContent }));
  await page.screenshot({ path: `${out}/cart-emptied-${w}.jpg`, type: 'jpeg', quality: 60 });
  console.log(w, JSON.stringify({ emptyServer, variation, cart, checkout, emptyClient, errors }));
  await ctx.close();
}
await browser.close();
