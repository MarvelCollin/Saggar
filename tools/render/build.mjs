import { build } from 'esbuild';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const here = path.dirname(fileURLToPath(import.meta.url));
await build({
  entryPoints: [path.join(here, 'scene.js')],
  bundle: true,
  format: 'esm',
  target: 'es2022',
  outfile: path.join(here, 'out/render.bundle.js'),
  logLevel: 'warning',
});
console.log('render.bundle.js built');
