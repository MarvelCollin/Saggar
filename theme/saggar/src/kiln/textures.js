const SIZE = 1024;
const BRICKS_ACROSS = 8;
const COURSES = 24;

function rng(seed) {
  let s = seed >>> 0;
  return () => {
    s = (s + 0x6d2b79f5) >>> 0;
    let t = s;
    t = Math.imul(t ^ (t >>> 15), t | 1);
    t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
}

function periodicNoise(cell, random) {
  const g = SIZE / cell;
  const grid = new Float32Array(g * g).map(() => random());
  const out = new Float32Array(SIZE * SIZE);
  for (let y = 0; y < SIZE; y++) {
    const gy = y / cell;
    const y0 = Math.floor(gy);
    const fy = gy - y0;
    const sy = fy * fy * (3 - 2 * fy);
    const r0 = (y0 % g) * g;
    const r1 = ((y0 + 1) % g) * g;
    for (let x = 0; x < SIZE; x++) {
      const gx = x / cell;
      const x0 = Math.floor(gx);
      const fx = gx - x0;
      const sx = fx * fx * (3 - 2 * fx);
      const c0 = x0 % g;
      const c1 = (x0 + 1) % g;
      const top = grid[r0 + c0] + (grid[r0 + c1] - grid[r0 + c0]) * sx;
      const bottom = grid[r1 + c0] + (grid[r1 + c1] - grid[r1 + c0]) * sx;
      out[y * SIZE + x] = top + (bottom - top) * sy;
    }
  }
  return out;
}

const PALETTE = [
  [128, 66, 46],
  [118, 60, 42],
  [136, 74, 52],
  [112, 56, 40],
  [142, 80, 58],
  [122, 66, 48],
  [104, 52, 38],
  [132, 72, 54],
];

const BURNT = [
  [70, 46, 40],
  [84, 54, 44],
];

export function brickMaps(seed = 31, palette = PALETTE, burntPalette = BURNT) {
  const random = rng(seed);
  const brickW = SIZE / BRICKS_ACROSS;
  const courseH = SIZE / COURSES;
  const joint = 6;
  const fine = periodicNoise(4, random);
  const mid = periodicNoise(32, random);
  const coarse = periodicNoise(128, random);

  const height = new Float32Array(SIZE * SIZE);
  const albedo = new Uint8ClampedArray(SIZE * SIZE * 4);
  const rough = new Uint8ClampedArray(SIZE * SIZE * 4);

  const bricks = [];
  for (let row = 0; row < COURSES; row++) {
    const list = [];
    for (let i = 0; i <= BRICKS_ACROSS; i++) {
      const burnt = random() < 0.05;
      const base = burnt ? burntPalette[Math.floor(random() * burntPalette.length)] : palette[Math.floor(random() * palette.length)];
      const tint = 0.9 + random() * 0.18;
      list.push({ base, tint, tilt: (random() - 0.5) * 0.25, chip: random() });
    }
    bricks.push(list);
  }

  for (let y = 0; y < SIZE; y++) {
    const row = Math.floor(y / courseH);
    const inRowY = y - row * courseH;
    const offset = row % 2 ? brickW / 2 : 0;
    for (let x = 0; x < SIZE; x++) {
      const sx = (x + offset) % SIZE;
      const col = Math.floor(sx / brickW);
      const inColX = sx - col * brickW;
      const brick = bricks[row][col];
      const dx = Math.min(inColX, brickW - inColX) - joint / 2;
      const dy = Math.min(inRowY, courseH - inRowY) - joint / 2;
      const edge = Math.min(dx, dy);
      const i = y * SIZE + x;
      const n = fine[i];
      const m = mid[i];
      const chipped = edge < 2 + brick.chip * 3 * m;
      let h;
      let r;
      let g;
      let b;
      let roughness;
      if (edge <= 0 || (chipped && n > 0.62)) {
        h = 0.3 + n * 0.12;
        const grime = 0.48 + m * 0.22;
        r = 132 * grime;
        g = 118 * grime;
        b = 104 * grime;
        roughness = 0.97;
      } else {
        const bevel = Math.min(1, edge / 3);
        h = 0.62 + bevel * 0.32 + (n - 0.5) * 0.08 + (m - 0.5) * 0.06 + brick.tilt * (inColX / brickW - 0.5) * 0.2;
        const speck = n > 0.9 ? 0.86 : n < 0.06 ? 1.08 : 1;
        const flash = 1 - 0.18 * Math.max(0, (inColX / brickW - 0.55) * 2) * brick.chip;
        const mottle = 0.86 + m * 0.22 + (coarse[i] - 0.5) * 0.16;
        const k = brick.tint * mottle * speck * flash * (0.88 + bevel * 0.12);
        [r, g, b] = brick.base.map((c) => c * k);
        roughness = 0.78 + n * 0.14;
      }
      height[i] = h;
      albedo[i * 4] = r;
      albedo[i * 4 + 1] = g;
      albedo[i * 4 + 2] = b;
      albedo[i * 4 + 3] = 255;
      rough[i * 4] = 255;
      rough[i * 4 + 1] = roughness * 255;
      rough[i * 4 + 2] = 0;
      rough[i * 4 + 3] = 255;
    }
  }

  const normal = new Uint8ClampedArray(SIZE * SIZE * 4);
  const strength = 3.6;
  const at = (x, y) => height[((y + SIZE) % SIZE) * SIZE + ((x + SIZE) % SIZE)];
  for (let y = 0; y < SIZE; y++) {
    for (let x = 0; x < SIZE; x++) {
      const gx = (at(x + 1, y - 1) + 2 * at(x + 1, y) + at(x + 1, y + 1)) - (at(x - 1, y - 1) + 2 * at(x - 1, y) + at(x - 1, y + 1));
      const gy = (at(x - 1, y + 1) + 2 * at(x, y + 1) + at(x + 1, y + 1)) - (at(x - 1, y - 1) + 2 * at(x, y - 1) + at(x + 1, y - 1));
      let nx = -gx * strength;
      let ny = gy * strength;
      let nz = 1;
      const len = Math.hypot(nx, ny, nz);
      nx /= len;
      ny /= len;
      nz /= len;
      const i = (y * SIZE + x) * 4;
      normal[i] = (nx * 0.5 + 0.5) * 255;
      normal[i + 1] = (ny * 0.5 + 0.5) * 255;
      normal[i + 2] = (nz * 0.5 + 0.5) * 255;
      normal[i + 3] = 255;
    }
  }

  return { size: SIZE, tile: 1.8, albedo, normal, rough };
}

export function toCanvas(data, size) {
  const canvas = document.createElement('canvas');
  canvas.width = size;
  canvas.height = size;
  canvas.getContext('2d').putImageData(new ImageData(data, size, size), 0, 0);
  return canvas;
}
