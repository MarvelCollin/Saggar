import puppeteer from 'puppeteer-core';
import { writeFileSync, mkdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const here = path.dirname(fileURLToPath(import.meta.url));
const outDir = path.join(here, 'out/png');
mkdirSync(outDir, { recursive: true });
const base = process.env.RENDER_URL || 'http://127.0.0.1:8093/tools/render/render.html';
const arg = (name, fallback) => {
  const hit = process.argv.find((a) => a.startsWith(`--${name}=`));
  return hit ? hit.split('=')[1] : fallback;
};
const size = Number(arg('size', 1200));
const samples = Number(arg('samples', 256));
const views = arg('views', 'hero,top,detail').split(',');

const browser = await puppeteer.launch({
  executablePath: process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',
  headless: 'new',
  protocolTimeout: 1800000,
  args: ['--enable-unsafe-webgpu', '--enable-gpu', '--ignore-gpu-blocklist', '--use-angle=d3d11'],
});
const page = await browser.newPage();
await page.setViewport({ width: size, height: size, deviceScaleFactor: 1 });
page.on('pageerror', (e) => console.error('page error:', e.message));
page.on('console', (m) => (m.type() === 'error' || m.type() === 'warn') && console.error(`console ${m.type()}:`, m.text()));
await page.goto(base, { waitUntil: 'networkidle0' });
await page.waitForFunction(() => window.renderReady === true, { timeout: 60000 });
const info = await page.evaluate(() => ({ shapes: window.renderInfo.shapes, glazes: window.renderInfo.glazes }));
const cutout = arg('cutout', '');
if (cutout) {
  const [shape, glaze] = cutout.split(':');
  const result = await page.evaluate((job) => window.renderCutout(job), { shape, glaze, size, samples });
  for (const key of ['black', 'white']) writeFileSync(path.join(outDir, `${shape}-${glaze}-cutout-${key}.png`), Buffer.from(result[key].split(',')[1], 'base64'));
  console.log('cutout', shape, glaze);
  await browser.close();
  process.exit(0);
}
const shapes = arg('shapes', info.shapes.join(',')).split(',');
const glazes = arg('glazes', info.glazes.join(',')).split(',');
for (const shape of shapes)
  for (const glaze of glazes) {
    const result = await page.evaluate((job) => window.renderPot(job), { shape, glaze, views, size, samples });
    for (const view of views) writeFileSync(path.join(outDir, `${shape}-${glaze}-${view}.png`), Buffer.from(result[view].split(',')[1], 'base64'));
    console.log(shape, glaze, `paint ${result.paintMs}ms`, views.map((v) => `${v} ${result[`${v}Ms`]}ms`).join(' '));
  }
await browser.close();
