import puppeteer from 'puppeteer-core';

const browser = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--use-angle=d3d11', '--enable-gpu'] });
for (const mode of ['no-offscreen', 'worker-fails']) {
  const page = await browser.newPage();
  const errors = [];
  page.on('pageerror', (e) => errors.push(e.message));
  await page.setViewport({ width: 1440, height: 900 });
  if (mode === 'no-offscreen') await page.evaluateOnNewDocument(() => delete HTMLCanvasElement.prototype.transferControlToOffscreen);
  else {
    await page.setRequestInterception(true);
    page.on('request', (r) => (r.url().includes('/kiln/worker.js') ? r.abort() : r.continue()));
  }
  await page.goto('http://localhost:8091/', { waitUntil: 'load' });
  await page.evaluate(() => document.querySelector('[data-kiln]').scrollIntoView({ block: 'center', behavior: 'instant' }));
  await page.waitForFunction(() => document.querySelector('[data-kiln]').classList.contains('is-live'), { timeout: 60000 }).catch(() => null);
  const result = await page.evaluate(() => ({ live: document.querySelector('[data-kiln]').classList.contains('is-live'), canvases: document.querySelectorAll('.kiln3d__canvas').length, width: document.querySelector('.kiln3d__canvas')?.width }));
  console.log(mode, JSON.stringify(result), errors);
  await page.close();
}
await browser.close();
