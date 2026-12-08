import puppeteer from 'puppeteer-core';

const out = process.env.OUT;
const base = 'http://localhost:8091';
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
const browser = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
const sizes = [[1440, 900, false], [390, 844, true]].filter(([w]) => !process.env.ONLY || String(w) === process.env.ONLY);
for (const [w, h, m] of sizes) {
  const ctx = await browser.createBrowserContext();
  const page = await ctx.newPage();
  page.setDefaultNavigationTimeout(90000);
  const errors = [];
  page.on('pageerror', (e) => errors.push(e.message));
  await page.setViewport({ width: w, height: h, deviceScaleFactor: m ? 2 : 1, isMobile: m, hasTouch: m });
  const result = {};

  await page.goto(`${base}/shop/`, { waitUntil: 'load' });
  result.grid = await page.evaluate(() => {
    const cards = [...document.querySelectorAll('.grid .card')];
    return { overflow: cards.filter((c) => c.scrollWidth > c.clientWidth + 1 || c.getBoundingClientRect().right > innerWidth).map((c) => c.querySelector('.card__name').textContent), page: document.documentElement.scrollWidth > innerWidth };
  });
  await page.screenshot({ path: `${out}/shop-${w}.jpg`, type: 'jpeg', quality: 60 });

  await page.goto(`${base}/?s=zzzz&post_type=product`, { waitUntil: 'load' });
  result.search = await page.evaluate(() => document.querySelector('.shop__empty')?.textContent.trim());

  await page.goto(`${base}/product/mug/?attribute_pa_glaze=ash`, { waitUntil: 'load' });
  await wait(1000);
  result.tiledTab = await page.evaluate(() => document.querySelector('select.is-tiled')?.tabIndex);
  await page.evaluate(() => document.querySelectorAll('.size')[0]?.click());
  await wait(600);
  const [label] = await Promise.all([
    page.evaluate(() => {
      const button = document.querySelector('form.variations_form .single_add_to_cart_button');
      button.click();
      return new Promise((r) => requestAnimationFrame(() => r({ text: button.textContent, busy: button.getAttribute('aria-disabled') })));
    }),
    page.waitForNavigation({ waitUntil: 'load' }),
  ]);
  result.adding = label;

  await page.goto(`${base}/cart/`, { waitUntil: 'load' });
  await page.waitForSelector('.wc-block-components-totals-coupon__button, .wc-block-components-panel__button', { timeout: 60000 });
  await wait(2000);
  await page.evaluate(() => document.querySelector('.wc-block-components-totals-coupon .wc-block-components-panel__button')?.click());
  await page.waitForSelector('#wc-block-components-totals-coupon__input-coupon', { timeout: 15000 });
  await page.type('#wc-block-components-totals-coupon__input-coupon', 'nosuch');
  await page.evaluate(() => document.querySelector('.wc-block-components-totals-coupon__button').click());
  await page.waitForSelector('.wc-block-components-totals-coupon__content .wc-block-components-validation-error, .wc-block-components-totals-coupon .wc-block-components-validation-error', { timeout: 30000 }).catch(() => null);
  result.coupon = await page.evaluate(() => ({ label: document.querySelector('label[for="wc-block-components-totals-coupon__input-coupon"]')?.textContent, error: document.querySelector('.wc-block-components-totals-coupon .wc-block-components-validation-error')?.textContent.trim() }));
  await page.screenshot({ path: `${out}/coupon-${w}.jpg`, type: 'jpeg', quality: 60 });
  await page.waitForSelector('.wc-block-cart-item__remove-link');
  await page.evaluate(() => document.querySelector('.wc-block-cart-item__remove-link').click());
  await wait(4000);
  result.cleared = await page.evaluate(() => fetch('/wp-json/wc/store/v1/cart').then((r) => r.json()).then((c) => c.items_count));

  await page.goto(`${base}/my-account/`, { waitUntil: 'load' });
  result.formWidth = await page.evaluate(() => Math.round(document.querySelector('.woocommerce-form-login').getBoundingClientRect().width));
  await page.type('#username', 'nobody@example.com');
  await page.type('#password', 'wrong-password');
  await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.evaluate(() => document.querySelector('.woocommerce-form-login__submit').click())]);
  result.login = await page.evaluate(() => document.querySelector('.woocommerce-error, .woocommerce-notices-wrapper [role="alert"]')?.textContent.replace(/\s+/g, ' ').trim());
  await page.screenshot({ path: `${out}/login-${w}.jpg`, type: 'jpeg', quality: 60 });

  console.log(w, JSON.stringify({ ...result, errors }));
  await ctx.close();
}
await browser.close();
