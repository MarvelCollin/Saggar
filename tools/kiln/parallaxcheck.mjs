import puppeteer from 'puppeteer-core';

const browser = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--use-angle=d3d11', '--enable-gpu'] });
for (const [width, height, mobile] of [[1440, 900, false], [390, 844, true]]) {
  const page = await browser.newPage();
  await page.setViewport({ width, height, deviceScaleFactor: mobile ? 3 : 1, isMobile: mobile, hasTouch: mobile });
  await page.goto('http://localhost:8091/', { waitUntil: 'load' });
  const rows = [];
  for (const at of [0.45, 0.25, 0, -0.25, -0.45]) {
    const row = await page.evaluate(async (at) => {
      const img = document.querySelector('.bleed img');
      const fig = img.parentElement;
      const top = fig.getBoundingClientRect().top + scrollY;
      scrollTo({ top: top + fig.offsetHeight / 2 - innerHeight / 2 - at * (innerHeight + fig.offsetHeight), behavior: 'instant' });
      await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
      const box = fig.getBoundingClientRect();
      const progress = (box.top + box.height / 2 - innerHeight / 2) / (innerHeight + box.height);
      const expected = img.offsetHeight * (-0.08 + progress * 0.16);
      return [at, Math.round(new DOMMatrix(getComputedStyle(img).transform).m42), Math.round(expected)];
    }, at);
    rows.push(row);
  }
  const float = await page.evaluate(async () => {
    const el = document.querySelector('[data-float] img, [data-float] svg');
    scrollTo({ top: innerHeight * 0.5, behavior: 'instant' });
    await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
    return [Math.round(new DOMMatrix(getComputedStyle(el).transform).m42), Math.round(innerHeight * 0.5 * 0.18)];
  });
  console.log(width, 'bleed [progress, css, old js]', JSON.stringify(rows), 'float [css, old js]', JSON.stringify(float));
  await page.close();
}
await browser.close();
