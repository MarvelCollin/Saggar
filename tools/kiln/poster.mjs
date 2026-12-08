import puppeteer from 'puppeteer-core';
import { writeFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const outDir = path.join(root, 'tools/kiln/out');
const media = path.join(root, 'theme/saggar/assets/media');
const base = process.env.LAB_URL || 'http://127.0.0.1:8093/tools/kiln/lab.html';
const shots = [
  { name: 'kiln-poster-wide', w: 1400, h: 875, p: 0.6, sizes: [1400, 720] },
  { name: 'kiln-poster-tall', w: 720, h: 900, p: 0.6, sizes: [720] },
];

const browser = await puppeteer.launch({
  executablePath: process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',
  headless: 'new',
  args: ['--use-angle=d3d11', '--enable-gpu', '--ignore-gpu-blocklist'],
});
for (const shot of shots) {
  const page = await browser.newPage();
  await page.setViewport({ width: shot.w + 40, height: shot.h + 40, deviceScaleFactor: 1.5 });
  page.on('pageerror', (e) => console.error('page error:', e.message));
  await page.goto(`${base}?poster&p=${shot.p}&w=${shot.w}&h=${shot.h}`, { waitUntil: 'networkidle0' });
  await page.waitForFunction(() => window.kilnReady === true, { timeout: 60000 });
  await page.evaluate(() => document.getElementById('kiln').scrollIntoView());
  await new Promise((r) => setTimeout(r, 2500));
  const url = await page.evaluate((p) => {
    window.kiln.setProgress(p);
    return document.querySelector('#kiln canvas').toDataURL('image/png');
  }, shot.p);
  const png = path.join(outDir, `${shot.name}.png`);
  writeFileSync(png, Buffer.from(url.split(',')[1], 'base64'));
  execFileSync('python', [path.join(root, 'tools/kiln/webp.py'), png, path.join(media, shot.name), ...shot.sizes.map(String)], { stdio: 'inherit' });
  await page.close();
}
await browser.close();
