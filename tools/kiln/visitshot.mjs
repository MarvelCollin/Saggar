import puppeteer from 'puppeteer-core';

const browser = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
for (const [w, h, m] of [[1440, 900, false], [390, 844, true]]) {
  const page = await browser.newPage();
  page.setDefaultNavigationTimeout(90000);
  await page.setViewport({ width: w, height: h, deviceScaleFactor: 1, isMobile: m, hasTouch: m });
  await page.emulateMediaFeatures([{ name: 'prefers-reduced-motion', value: 'reduce' }]);
  await page.goto('http://localhost:8091/#visit', { waitUntil: 'load' });
  await new Promise((r) => setTimeout(r, 1500));
  const box = await page.evaluate(() => {
    const el = document.querySelector('.visit');
    el.scrollIntoView();
    const r = document.querySelector('.visit__where').getBoundingClientRect();
    return { right: Math.round(r.right), width: innerWidth, overflow: document.documentElement.scrollWidth > innerWidth };
  });
  await new Promise((r) => setTimeout(r, 500));
  await page.screenshot({ path: `${process.env.OUT}/visit-${w}.jpg`, type: 'jpeg', quality: 60 });
  console.log(w, JSON.stringify(box));
  await page.close();
}
await browser.close();
