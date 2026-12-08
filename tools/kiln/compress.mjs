import { execFileSync } from 'node:child_process';
import { statSync } from 'node:fs';
import { gzipSync } from 'node:zlib';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const raw = path.join(root, 'tools/kiln/out/bottle-oven.raw.glb');
const models = path.join(root, 'theme/saggar/assets/models');
const cli = path.join(root, 'node_modules/@gltf-transform/cli/bin/cli.js');
const shared = ['--compress', 'meshopt', '--meshopt-level', 'high', '--texture-compress', 'avif', '--instance', 'false', '--join', 'false', '--flatten', 'false', '--palette', 'false'];

const variants = [
  { file: 'bottle-oven.glb', args: ['--texture-size', '1024', '--simplify', 'false'] },
  { file: 'bottle-oven-lite.glb', args: ['--texture-size', '512', '--simplify', 'true', '--simplify-ratio', '0.3', '--simplify-error', '0.003'] },
];

for (const { file, args } of variants) {
  const out = path.join(models, file);
  execFileSync(process.execPath, [cli, 'optimize', raw, out, ...shared, ...args], { stdio: 'ignore' });
  const kb = (n) => `${(n / 1024).toFixed(0)} KB`;
  console.log(`${file}: ${kb(statSync(out).size)}, gzip ${kb(gzipSync(readFileSync(out), { level: 9 }).length)}`);
}
