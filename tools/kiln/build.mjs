import { build } from 'esbuild';
import { fileURLToPath } from 'node:url';
import path from 'node:path';
import { readdirSync, rmSync, statSync, mkdirSync } from 'node:fs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const outdir = path.join(root, 'theme/saggar/assets/js/kiln');
rmSync(outdir, { recursive: true, force: true });
mkdirSync(outdir, { recursive: true });
rmSync(path.join(root, 'theme/saggar/assets/js/kiln.js'), { force: true });
await build({
  entryPoints: ['kiln.js', 'worker.js'].map((file) => path.join(root, 'theme/saggar/src/kiln', file)),
  bundle: true,
  splitting: true,
  format: 'esm',
  minify: true,
  target: 'es2020',
  legalComments: 'none',
  outdir,
  chunkNames: '[name]-[hash]',
  logLevel: 'warning',
});
for (const file of readdirSync(outdir)) console.log(`${file} ${(statSync(path.join(outdir, file)).size / 1024).toFixed(0)} KB`);
