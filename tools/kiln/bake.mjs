import { build } from 'esbuild';
import puppeteer from 'puppeteer-core';
import { writeFileSync, mkdirSync, statSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const outDir = path.join(root, 'tools/kiln/out');
const modelDir = path.join(root, 'theme/saggar/assets/models');
mkdirSync(outDir, { recursive: true });
mkdirSync(modelDir, { recursive: true });

const bundle = await build({
  entryPoints: [path.join(root, 'tools/kiln/bake-entry.js')],
  bundle: true,
  format: 'iife',
  write: false,
  logLevel: 'warning',
});

const browser = await puppeteer.launch({
  executablePath: process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',
  headless: 'new',
  args: ['--use-angle=d3d11', '--enable-gpu', '--ignore-gpu-blocklist'],
});
const page = await browser.newPage();
page.on('console', (m) => console.log('page:', m.text()));
page.on('pageerror', (e) => console.error('page error:', e.message));
await page.goto('about:blank');
await page.addScriptTag({ content: bundle.outputFiles[0].text });
const started = Date.now();
const result = await page.evaluate(() => window.runBake(), { timeout: 0 });
await browser.close();
console.log(result.log.join('\n'));
console.log(`baked in ${((Date.now() - started) / 1000).toFixed(1)}s`);

for (const [name, url] of Object.entries(result.previews)) writeFileSync(path.join(outDir, `${name}.png`), Buffer.from(url.split(',')[1], 'base64'));
const raw = path.join(outDir, 'bottle-oven.raw.glb');
writeFileSync(raw, Buffer.from(result.glb, 'base64'));
const final = path.join(modelDir, 'bottle-oven.glb');
const cli = path.join(root, 'node_modules/@gltf-transform/cli/bin/cli.js');
execFileSync(process.execPath, [cli, 'optimize', raw, final, '--compress', 'meshopt', '--meshopt-level', 'high', '--texture-compress', 'webp', '--texture-size', '1024', '--simplify', 'false', '--instance', 'false', '--join', 'false', '--flatten', 'false', '--palette', 'false'], { stdio: 'inherit' });
console.log(`raw ${(statSync(raw).size / 1024).toFixed(0)} KB, final ${(statSync(final).size / 1024).toFixed(0)} KB`);
