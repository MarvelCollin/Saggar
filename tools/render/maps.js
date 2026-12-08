import * as THREE from 'three/webgpu';
import { noise, fbm, cells, rand, smooth, lerp } from './noise.js';

const hex = (h) => [parseInt(h.slice(1, 3), 16), parseInt(h.slice(3, 5), 16), parseInt(h.slice(5, 7), 16)];

export const GLAZES = {
  celadon: { base: '#a3bfa4', pool: '#55826b', thin: '#d4ddca', gloss: 0.06, clear: 1, peel: 0.6, drips: 3, run: 0.35, speckle: 0.12 },
  tenmoku: { base: '#2a1810', pool: '#0f0805', thin: '#8a4520', gloss: 0.05, clear: 1, peel: 0.5, drips: 5, run: 0.3, speckle: 0 },
  shino: { base: '#ebdcc8', pool: '#d9c3a6', thin: '#dd8a55', gloss: 0.42, clear: 0.15, peel: 2.2, drips: 0, run: 0.1, speckle: 0.2 },
  ash: { base: '#9a9140', pool: '#46602c', thin: '#cdb862', gloss: 0.16, clear: 0.7, peel: 1, drips: 9, run: 1.3, speckle: 0.15 },
  iron: { base: '#6e2a18', pool: '#3a1209', thin: '#b4663f', gloss: 0.3, clear: 0.45, peel: 1.2, drips: 2, run: 0.4, speckle: 0.7 },
};

export const GLAZE_SLUGS = Object.keys(GLAZES);

const CLAY = hex('#a2563b');
const CLAY_DARK = hex('#7a3a24');
const SPOT = hex('#2b160d');

function mixInto(out, a, b, t) {
  out[0] = a[0] + (b[0] - a[0]) * t;
  out[1] = a[1] + (b[1] - a[1]) * t;
  out[2] = a[2] + (b[2] - a[2]) * t;
}

function blend(out, b, t) {
  out[0] += (b[0] - out[0]) * t;
  out[1] += (b[1] - out[1]) * t;
  out[2] += (b[2] - out[2]) * t;
}

function texture(data, w, h, srgb) {
  const t = new THREE.DataTexture(data, w, h, THREE.RGBAFormat, THREE.UnsignedByteType);
  t.wrapS = THREE.RepeatWrapping;
  t.wrapT = THREE.ClampToEdgeWrapping;
  t.colorSpace = srgb ? THREE.SRGBColorSpace : THREE.NoColorSpace;
  t.anisotropy = 8;
  t.generateMipmaps = true;
  t.minFilter = THREE.LinearMipmapLinearFilter;
  t.magFilter = THREE.LinearFilter;
  t.needsUpdate = true;
  return t;
}

function heightToNormal(height, w, h, du, dv, strength) {
  const out = new Uint8Array(w * h * 4);
  for (let j = 0; j < h; j++) {
    const jm = Math.max(0, j - 1);
    const jp = Math.min(h - 1, j + 1);
    const sx = Math.max(du[j], 1e-5);
    for (let i = 0; i < w; i++) {
      const im = (i - 1 + w) % w;
      const ip = (i + 1) % w;
      const dx = ((height[j * w + ip] - height[j * w + im]) / (2 * sx)) * strength;
      const dy = ((height[jp * w + i] - height[jm * w + i]) / ((jp - jm) * dv)) * strength;
      const len = Math.hypot(dx, dy, 1);
      const o = (j * w + i) * 4;
      out[o] = (-dx / len) * 127.5 + 127.5;
      out[o + 1] = (-dy / len) * 127.5 + 127.5;
      out[o + 2] = (1 / len) * 127.5 + 127.5;
      out[o + 3] = 255;
    }
  }
  return out;
}

export function paintPot(prof, glazeSlug, shapeSlug, size = { w: 2048, h: 1024 }) {
  const g = GLAZES[glazeSlug];
  const base = hex(g.base);
  const pool = hex(g.pool);
  const thin = hex(g.thin);
  const { w, h } = size;
  const n = prof.dense.length;
  const total = prof.total;
  const Lfoot = prof.markV.foot * total;
  const Lglaze = prof.markV.glaze * total;
  const Lrim = prof.markV.rim * total;
  const Lwell = prof.markV.well * total;
  let innerMin = Infinity;
  let innerMax = -Infinity;
  for (let i = 0; i < n; i++) {
    if (prof.lengths[i] > Lrim) {
      innerMin = Math.min(innerMin, prof.dense[i][1]);
      innerMax = Math.max(innerMax, prof.dense[i][1]);
    }
  }
  const seed = [...(shapeSlug + glazeSlug)].reduce((a, c) => a * 31 + c.charCodeAt(0), 7);
  const r = rand(seed);
  const drips = Array.from({ length: g.drips }, () => ({ phi: r() * Math.PI * 2, len: 0.004 + r() * r() * 0.016 * (g.run + 0.3), width: 0.0025 + r() * 0.004 }));
  const ringCount = Math.round(total / 0.0065);
  const colour = new Uint8Array(w * h * 4);
  const orm = new Uint8Array(w * h * 4);
  const height = new Float32Array(w * h);
  const du = new Float32Array(h);
  const dv = total / (h - 1);
  const c = [0, 0, 0];
  const glazeC = [0, 0, 0];
  for (let j = 0; j < h; j++) {
    const s = j / (h - 1);
    const fi = s * (n - 1);
    const i0 = Math.floor(fi);
    const i1 = Math.min(n - 1, i0 + 1);
    const f = fi - i0;
    const rad = lerp(prof.dense[i0][0], prof.dense[i1][0], f);
    const y = lerp(prof.dense[i0][1], prof.dense[i1][1], f);
    const L = s * total;
    const slope = prof.slope[i0];
    const vertical = Math.abs(Math.sin(slope));
    const inside = L > Lrim;
    const outsideWall = L > Lfoot && !inside;
    const ring = Math.sin(s * Math.PI * 2 * ringCount + Math.sin(s * 41) * 0.9) * (0.55 + 0.45 * Math.sin(s * 23.1 + 1.3) * Math.sin(s * 7.7));
    du[j] = (2 * Math.PI * Math.max(rad, 0.0005)) / w;
    const yo = inside ? y + 3.1 : y;
    for (let i = 0; i < w; i++) {
      const phi = (i / w) * Math.PI * 2;
      const x = Math.sin(phi) * rad;
      const z = Math.cos(phi) * rad;
      let line = Lglaze + (fbm(x * 60, 0.3, z * 60, 3) - 0.5) * 0.006 + (noise(x * 400, 1.7, z * 400) - 0.5) * 0.0012;
      for (const d of drips) {
        let a = Math.abs(phi - d.phi);
        if (a > Math.PI) a = Math.PI * 2 - a;
        const across = (a * rad) / d.width;
        line -= d.len * Math.exp(-across * across * 2.5) * (0.75 + 0.25 * noise(x * 90, 4.2, z * 90));
      }
      const glazed = L <= Lfoot ? 0 : smooth(line - 0.0004, line + 0.0004, L);
      const o = (j * w + i) * 4;
      const p = j * w + i;
      let hgt = 0;
      const grog = noise(x * 1400, yo * 1400, z * 1400);
      const clayVar = fbm(x * 30, yo * 30, z * 30, 3);
      mixInto(c, CLAY, CLAY_DARK, smooth(0.35, 0.75, clayVar) * 0.7 + (grog > 0.86 ? 0.5 : 0));
      if (L < Lfoot * 0.92) blend(c, CLAY_DARK, 0.18);
      if (glazeSlug === 'shino' || glazeSlug === 'iron') blend(c, hex('#c26a3e'), 0.45 * Math.exp(-(((L - line) / 0.006) ** 2)));
      hgt += (grog - 0.5) * 0.00005 + (noise(x * 600, yo * 600, z * 600) - 0.5) * 0.00004;
      let rough = 0.78 + (grog - 0.5) * 0.2;
      let coat = 0;
      if (glazed > 0) {
        let t = 0.5;
        if (inside) {
          const depth = 1 - (y - innerMin) / Math.max(innerMax - innerMin, 1e-4);
          t += 0.32 * smooth(0.35, 1, depth) + (L > Lwell ? 0.08 : 0);
        } else {
          t += 0.35 * Math.exp(-(((L - line) / 0.005) ** 2)) * vertical;
          t -= 0.1 * (1 - vertical);
        }
        t -= 0.42 * Math.exp(-(((L - Lrim) / 0.0035) ** 2));
        t -= 0.05 * ring * (vertical * 0.7 + 0.3);
        const streak = fbm(x * 95, yo * 5, z * 95, 3);
        t += (streak - 0.5) * g.run * 0.9 * vertical;
        t += (fbm(x * 14, yo * 14, z * 14, 3) - 0.5) * 0.25;
        t = Math.min(1, Math.max(0, t));
        if (t < 0.5) mixInto(glazeC, thin, base, smooth(0.05, 0.5, t));
        else mixInto(glazeC, base, pool, smooth(0.5, 1, t));
        let gRough = g.gloss * (1 + (noise(x * 200, yo * 200, z * 200) - 0.5) * 0.5) * lerp(1.2, 0.8, t);
        let gHeight = (fbm(x * 500, yo * 500, z * 500, 2) - 0.5) * 0.00005 * g.peel + 0.00025;
        if (g.speckle > 0) {
          const sp = noise(x * 1100 + 9, yo * 1100, z * 1100);
          if (sp > 0.9) blend(glazeC, SPOT, g.speckle * smooth(0.9, 0.96, sp) * (1 - t * 0.5));
        }
        if (glazeSlug === 'celadon') {
          const crack = 1 - smooth(0, 0.035, cells(x * 170, yo * 170, z * 170));
          blend(glazeC, hex('#4e6a58'), crack * 0.22);
          gHeight -= crack * 0.00002;
        }
        if (glazeSlug === 'tenmoku') {
          const fur = fbm(x * 1400, yo * 60, z * 1400, 3);
          const upper = inside ? 0.35 : smooth(Lglaze, Lrim, L);
          const amt = smooth(0.52, 0.7, fur) * vertical * smooth(0.95, 0.4, t) * (0.3 + upper * 0.7);
          blend(glazeC, hex('#5e3218'), amt * 0.4);
          blend(glazeC, hex('#a35a26'), Math.exp(-(((L - Lrim) / 0.0028) ** 2)) * 0.75);
        }
        if (glazeSlug === 'shino') {
          const flash = fbm(x * 9, yo * 9, z * 9, 4);
          blend(glazeC, hex('#e0915c'), smooth(0.42, 0.72, flash) * 0.6 * smooth(0.95, 0.3, t));
          const carbon = fbm(x * 30 + 5, yo * 30, z * 30, 5);
          blend(glazeC, hex('#8a7b6e'), smooth(0.7, 0.82, carbon) * 0.3);
          const pin = noise(x * 1300, yo * 1300, z * 1300);
          if (pin > 0.9) {
            const k = smooth(0.9, 0.97, pin);
            blend(glazeC, hex('#b07a55'), k * 0.8);
            gHeight -= k * 0.00012;
            gRough += k * 0.3;
          }
        }
        if (glazeSlug === 'ash') {
          const riv = fbm(x * 260 + fbm(x * 40, yo * 40, z * 40, 2) * 3, yo * 9, z * 260, 4);
          const glass = inside ? smooth(0.35, 0.85, t) * 0.85 : smooth(0.5, 0.72, riv) * vertical * (0.4 + 0.6 * smooth(0.3, 0.8, t));
          blend(glazeC, hex('#4a6330'), glass * 0.6);
          blend(glazeC, hex('#d2bd67'), (1 - glass) * smooth(0.6, 0.2, t) * 0.5);
          gRough = lerp(0.48, 0.06, Math.max(glass, smooth(0.6, 0.9, t)));
          gHeight += glass * 0.00012;
        }
        if (glazeSlug === 'iron') {
          const mottle = fbm(x * 40, yo * 40, z * 40, 4);
          blend(glazeC, hex('#8c3a1e'), smooth(0.45, 0.75, mottle) * 0.45);
        }
        if (glazeSlug === 'shino') gHeight += (fbm(x * 160, yo * 160, z * 160, 2) - 0.5) * 0.00008;
        blend(c, glazeC, glazed);
        rough = lerp(rough, Math.min(0.9, Math.max(0.03, gRough)), glazed);
        coat = g.clear * glazed * (glazeSlug === 'ash' ? smooth(0.15, 0.4, 0.48 - gRough) : 1);
        hgt = lerp(hgt, gHeight, glazed);
      }
      colour[o] = c[0];
      colour[o + 1] = c[1];
      colour[o + 2] = c[2];
      colour[o + 3] = 255;
      orm[o] = coat * 255;
      orm[o + 1] = rough * 255;
      orm[o + 2] = 0;
      orm[o + 3] = 255;
      height[p] = hgt;
    }
  }
  const normal = heightToNormal(height, w, h, du, dv, 1);
  return {
    map: texture(colour, w, h, true),
    roughnessMap: texture(orm, w, h, false),
    normalMap: texture(normal, w, h, false),
    gloss: g.gloss,
    clear: g.clear,
    glazeColour: base,
  };
}

export function paintHandle(glazeSlug, size = 512) {
  const g = GLAZES[glazeSlug];
  const base = hex(g.base);
  const pool = hex(g.pool);
  const thin = hex(g.thin);
  const colour = new Uint8Array(size * size * 4);
  const orm = new Uint8Array(size * size * 4);
  const c = [0, 0, 0];
  for (let j = 0; j < size; j++)
    for (let i = 0; i < size; i++) {
      const u = i / size;
      const v = j / size;
      const edge = Math.abs(Math.sin(v * Math.PI * 2));
      let t = 0.55 + (fbm(u * 40, v * 6, 2.5, 3) - 0.5) * g.run * 0.6 - edge * 0.25;
      t = Math.min(1, Math.max(0, t));
      if (t < 0.5) mixInto(c, thin, base, smooth(0.05, 0.5, t));
      else mixInto(c, base, pool, smooth(0.5, 1, t));
      if (glazeSlug === 'shino') blend(c, hex('#e38a4f'), smooth(0.5, 0.75, fbm(u * 6, v * 3, 8.1, 3)) * 0.6);
      if (glazeSlug === 'tenmoku') blend(c, hex('#8a4520'), edge * 0.45);
      const o = (j * size + i) * 4;
      colour[o] = c[0];
      colour[o + 1] = c[1];
      colour[o + 2] = c[2];
      colour[o + 3] = 255;
      orm[o] = (glazeSlug === 'ash' ? 0.6 : 1) * g.clear * 255;
      orm[o + 1] = (glazeSlug === 'ash' ? 0.2 : g.gloss) * 255;
      orm[o + 3] = 255;
    }
  return { map: texture(colour, size, size, true), roughnessMap: texture(orm, size, size, false) };
}
