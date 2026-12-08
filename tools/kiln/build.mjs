import { build } from 'esbuild';
import { fileURLToPath } from 'node:url';
import path from 'node:path';
import { statSync } from 'node:fs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const outfile = path.join(root, 'theme/saggar/assets/js/kiln.js');
await build({
  entryPoints: [path.join(root, 'theme/saggar/src/kiln/kiln.js')],
  bundle: true,
  format: 'esm',
  minify: true,
  target: 'es2020',
  legalComments: 'none',
  outfile,
  logLevel: 'warning',
});
console.log(`kiln.js ${(statSync(outfile).size / 1024).toFixed(0)} KB`);
