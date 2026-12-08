import * as THREE from 'three';
import { mergeGeometries } from 'three/examples/jsm/utils/BufferGeometryUtils.js';

import { TILE, SAGGAR, OVEN, FIREMOUTHS, FIREMOUTH_DEPTH } from './constants.js';

export { TILE, SAGGAR, OVEN, FIREMOUTHS };

function smooth(a, b, x) {
  const t = Math.min(1, Math.max(0, (x - a) / (b - a)));
  return t * t * (3 - 2 * t);
}

function streak(phi, seed) {
  return 0.5 + 0.5 * (Math.sin(3 * phi + seed) * 0.45 + Math.sin(7 * phi + seed * 2.3) * 0.3 + Math.sin(19 * phi + seed * 4.1) * 0.25);
}

export function lathe(profile, segments, options = {}) {
  const { uv = 'brick', tint = () => [1, 1, 1] } = options;
  const n = profile.length;
  const lengths = [0];
  for (let i = 1; i < n; i++) {
    lengths.push(lengths[i - 1] + Math.hypot(profile[i][0] - profile[i - 1][0], profile[i][1] - profile[i - 1][1]));
  }
  const positions = [];
  const normals = [];
  const uvs = [];
  const colors = [];
  for (let j = 0; j <= segments; j++) {
    const phi = (j / segments) * Math.PI * 2;
    const s = Math.sin(phi);
    const c = Math.cos(phi);
    for (let i = 0; i < n; i++) {
      const [r, y] = profile[i];
      const prev = profile[Math.max(0, i - 1)];
      const next = profile[Math.min(n - 1, i + 1)];
      let tr = next[0] - prev[0];
      let ty = next[1] - prev[1];
      const tl = Math.hypot(tr, ty) || 1;
      tr /= tl;
      ty /= tl;
      const nr = ty;
      const ny = -tr;
      positions.push(r * s, y, r * c);
      normals.push(nr * s, ny, nr * c);
      if (uv === 'planar') {
        uvs.push((r * s) / TILE, (r * c) / TILE);
      } else {
        uvs.push((phi * Math.max(r, 0.05)) / TILE, lengths[i] / TILE);
      }
      colors.push(...tint(r, y, phi));
    }
  }
  const index = [];
  for (let j = 0; j < segments; j++) {
    for (let i = 0; i < n - 1; i++) {
      const a = j * n + i;
      const b = (j + 1) * n + i;
      const cc = (j + 1) * n + i + 1;
      const d = j * n + i + 1;
      index.push(a, b, d, b, cc, d);
    }
  }
  const geometry = new THREE.BufferGeometry();
  geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
  geometry.setAttribute('normal', new THREE.Float32BufferAttribute(normals, 3));
  geometry.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
  geometry.setAttribute('color', new THREE.Float32BufferAttribute(colors, 3));
  geometry.setIndex(index);
  return geometry;
}

function sample(points, count) {
  const curve = new THREE.CatmullRomCurve3(points.map(([r, y]) => new THREE.Vector3(r, y, 0)), false, 'centripetal');
  return curve.getSpacedPoints(count - 1).map((p) => [p.x, p.y]);
}

function line(a, b, count) {
  const out = [];
  for (let i = 0; i < count; i++) {
    const t = i / (count - 1);
    out.push([a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t]);
  }
  return out;
}

export const HOVEL_PROFILE = [
  [5.05, 0],
  [5.18, 1.2],
  [5.14, 2.6],
  [4.76, 4.2],
  [3.92, 6.0],
  [2.84, 7.8],
  [1.95, 9.4],
  [1.48, 10.8],
  [1.33, 12.0],
  [1.31, 12.8],
  [1.4, 13.05],
  [1.44, 13.3],
];

let hovelSamples = null;

export function hovelRadiusAt(y) {
  hovelSamples ??= sample(HOVEL_PROFILE, 400);
  const pts = hovelSamples;
  let best = pts[0];
  for (const p of pts) {
    if (Math.abs(p[1] - y) < Math.abs(best[1] - y)) best = p;
  }
  return best[0];
}

function hovel() {
  const outer = sample(HOVEL_PROFILE, 120);
  const inner = [];
  for (let i = 0; i < outer.length; i++) {
    const prev = outer[Math.max(0, i - 1)];
    const next = outer[Math.min(outer.length - 1, i + 1)];
    let tr = next[0] - prev[0];
    let ty = next[1] - prev[1];
    const tl = Math.hypot(tr, ty);
    tr /= tl;
    ty /= tl;
    const thickness = 0.5 - 0.22 * smooth(0, 13.3, outer[i][1]);
    inner.push([outer[i][0] - ty * thickness, outer[i][1] + tr * thickness]);
  }
  const top = outer[outer.length - 1];
  const innerTop = [inner[inner.length - 1][0], top[1]];
  inner[inner.length - 1] = innerTop;
  const sootOuter = (r, y, phi) => {
    const blotch = 0.88 + 0.24 * streak(phi * 2.0 + y * 0.9, 3.1) * streak(phi * 3.0 - y * 0.6, 5.3);
    const run = 1 - 0.38 * smooth(0.5, 0.95, streak(phi, 1.7)) * smooth(2.0, 9.5, y);
    const top = 1 - 0.78 * smooth(3.6, 12.4, y);
    const base = 0.8 + 0.2 * smooth(0, 0.8, y);
    const s = blotch * run * top * base;
    return [s, s * (0.97 - 0.06 * smooth(5, 12, y)), s * (0.95 - 0.1 * smooth(5, 12, y))];
  };
  const sootInner = (r, y) => {
    const s = 0.42 - 0.2 * smooth(3, 12, y);
    return [s, s * 0.95, s * 0.92];
  };
  return {
    outer: lathe(outer, 168, { tint: sootOuter }),
    inner: lathe(inner.slice().reverse(), 168, { tint: sootInner }),
    rim: lathe(line(top, innerTop, 6), 168, { tint: () => [0.3, 0.29, 0.28] }),
  };
}

function oven() {
  const outer = [];
  for (let i = 0; i <= 30; i++) outer.push([OVEN.outer, (i / 30) * OVEN.wall]);
  for (let i = 1; i <= 40; i++) {
    const t = (i / 40) * Math.acos(0.45 / OVEN.outer);
    outer.push([OVEN.outer * Math.cos(t), OVEN.wall + 1.7 * Math.sin(t)]);
  }
  const inner = [];
  for (let i = 0; i <= 30; i++) inner.push([OVEN.inner, OVEN.floor + (i / 30) * (OVEN.wall - OVEN.floor)]);
  for (let i = 1; i <= 40; i++) {
    const t = (i / 40) * Math.acos(0.4 / OVEN.inner);
    inner.push([OVEN.inner * Math.cos(t), OVEN.wall + 1.25 * Math.sin(t)]);
  }
  const outerTop = outer[outer.length - 1];
  const innerTop = inner[inner.length - 1];
  const sootOven = (r, y, phi) => {
    const s = 0.62 - 0.22 * smooth(1, 6, y) - 0.12 * smooth(0.6, 0.9, streak(phi, 4.2));
    return [s, s, s];
  };
  const ovenFloor = [];
  for (let i = 0; i <= 14; i++) ovenFloor.push([OVEN.inner * (1 - i / 14), OVEN.floor]);
  return {
    outer: lathe(outer, 128, { tint: sootOven }),
    inner: lathe(inner.slice().reverse(), 128, { tint: (r, y) => [1, 0.97 - 0.1 * smooth(3, 6, y), 0.93 - 0.14 * smooth(3, 6, y)] }),
    rim: lathe(line(outerTop, innerTop, 4), 128, { tint: () => [0.35, 0.34, 0.33] }),
    floor: lathe(ovenFloor, 96, { uv: 'planar', tint: () => [0.82, 0.78, 0.74] }),
  };
}

function hovelFloor() {
  const pts = [];
  const rOut = 4.6;
  for (let i = 0; i <= 24; i++) pts.push([rOut * (1 - i / 24), 0.02]);
  return lathe(pts, 120, { uv: 'planar', tint: (r) => { const s = 0.5 + 0.12 * smooth(1, 4.5, r); return [s, s, s]; } });
}

function triplanarUV(geometry) {
  const pos = geometry.attributes.position;
  const nor = geometry.attributes.normal;
  const uv = new Float32Array(pos.count * 2);
  for (let i = 0; i < pos.count; i++) {
    const ax = Math.abs(nor.getX(i));
    const ay = Math.abs(nor.getY(i));
    const az = Math.abs(nor.getZ(i));
    const x = pos.getX(i);
    const y = pos.getY(i);
    const z = pos.getZ(i);
    if (ay >= ax && ay >= az) {
      uv[i * 2] = x / TILE;
      uv[i * 2 + 1] = z / TILE;
    } else if (ax >= az) {
      uv[i * 2] = z / TILE;
      uv[i * 2 + 1] = y / TILE;
    } else {
      uv[i * 2] = x / TILE;
      uv[i * 2 + 1] = y / TILE;
    }
  }
  geometry.setAttribute('uv', new THREE.BufferAttribute(uv, 2));
}

function withColor(geometry, rgb) {
  const count = geometry.attributes.position.count;
  const arr = new Float32Array(count * 3);
  for (let i = 0; i < count; i++) arr.set(rgb, i * 3);
  geometry.setAttribute('color', new THREE.BufferAttribute(arr, 3));
  return geometry;
}

function archShape(width, height) {
  const shape = new THREE.Shape();
  const half = width / 2;
  const spring = height - half;
  shape.moveTo(-half, 0);
  shape.lineTo(half, 0);
  shape.lineTo(half, spring);
  shape.absarc(0, spring, half, 0, Math.PI, false);
  shape.lineTo(-half, 0);
  return shape;
}

function firemouths() {
  const blocks = [];
  const glows = [];
  for (let k = 0; k < FIREMOUTHS; k++) {
    const phi = (k / FIREMOUTHS) * Math.PI * 2 + Math.PI / FIREMOUTHS;
    const depth = FIREMOUTH_DEPTH;
    const box = new THREE.BoxGeometry(1.0, 1.2, depth, 8, 10, 6);
    box.deleteAttribute('uv');
    const m = new THREE.Matrix4().makeRotationY(phi).multiply(new THREE.Matrix4().makeTranslation(0, 0.6, OVEN.outer + depth / 2 - 0.08));
    box.applyMatrix4(m);
    blocks.push(box);
    const glow = new THREE.ShapeGeometry(archShape(0.5, 0.64), 12);
    glow.deleteAttribute('uv');
    glow.applyMatrix4(new THREE.Matrix4().makeRotationY(phi).multiply(new THREE.Matrix4().makeTranslation(0, 0.14, OVEN.outer + depth - 0.08 + 0.004)));
    glows.push(withColor(glow, [1, 1, 1]));
  }
  const block = mergeGeometries(blocks.map((g) => g.toNonIndexed()));
  triplanarUV(block);
  const soot = [];
  const pos = block.attributes.position;
  for (let i = 0; i < pos.count; i++) {
    const s = 0.55 - 0.18 * smooth(0.3, 1.2, pos.getY(i));
    soot.push(s, s, s);
  }
  block.setAttribute('color', new THREE.Float32BufferAttribute(soot, 3));
  return { block, glow: mergeGeometries(glows) };
}

function wrapToHovel(geometry, phi0, lift) {
  const pos = geometry.attributes.position;
  const nor = [];
  for (let i = 0; i < pos.count; i++) {
    const x = pos.getX(i);
    const y = pos.getY(i);
    const r = hovelRadiusAt(y) + lift;
    const phi = phi0 + x / r;
    pos.setXYZ(i, r * Math.sin(phi), y, r * Math.cos(phi));
    nor.push(Math.sin(phi), 0, Math.cos(phi));
  }
  geometry.setAttribute('normal', new THREE.Float32BufferAttribute(nor, 3));
  return geometry;
}

function archOutline(width, height, count) {
  const half = width / 2;
  const spring = height - half;
  const leg = spring;
  const arc = Math.PI * half;
  const total = leg * 2 + arc;
  const points = [];
  for (let i = 0; i <= count; i++) {
    const d = (i / count) * total;
    if (d <= leg) points.push([-half, d]);
    else if (d <= leg + arc) {
      const a = Math.PI - (d - leg) / half;
      points.push([Math.cos(a) * half, spring + Math.sin(a) * half]);
    } else points.push([half, spring - (d - leg - arc)]);
  }
  return points;
}

function gridGeometry(columns, rows, at) {
  const positions = [];
  const index = [];
  for (let j = 0; j <= rows; j++) {
    for (let i = 0; i <= columns; i++) {
      const [x, y] = at(i / columns, j / rows);
      positions.push(x, y, 0);
    }
  }
  const stride = columns + 1;
  for (let j = 0; j < rows; j++) {
    for (let i = 0; i < columns; i++) {
      const a = j * stride + i;
      index.push(a, a + 1, a + stride + 1, a, a + stride + 1, a + stride);
    }
  }
  const geometry = new THREE.BufferGeometry();
  geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
  geometry.setIndex(index);
  return geometry.toNonIndexed();
}

function doorPanel(width, height) {
  const half = width / 2;
  const spring = height - half;
  return gridGeometry(18, 28, (u, v) => {
    const x = (u - 0.5) * width;
    const top = spring + Math.sqrt(Math.max(0, half * half - x * x));
    return [x, v * top];
  });
}

function doorRing(inner, outer) {
  const count = 72;
  const a = archOutline(inner[0], inner[1], count);
  const b = archOutline(outer[0], outer[1], count);
  return gridGeometry(count, 3, (u, v) => {
    const k = Math.round(u * count);
    return [a[k][0] + (b[k][0] - a[k][0]) * v, a[k][1] + (b[k][1] - a[k][1]) * v];
  });
}

function doors() {
  const darks = [];
  const arches = [];
  for (const phi of [0, Math.PI]) {
    darks.push(withColor(wrapToHovel(doorPanel(1.5, 2.5), phi, 0.02), [1, 1, 1]));
    const wrapped = wrapToHovel(doorRing([1.5, 2.5], [2.0, 2.78]), phi, 0.06);
    const p = wrapped.attributes.position;
    const uvs = [];
    for (let i = 0; i < p.count; i++) uvs.push((Math.atan2(p.getX(i), p.getZ(i)) * 5) / TILE, p.getY(i) / TILE);
    wrapped.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
    arches.push(withColor(wrapped, [0.95, 0.9, 0.86]));
  }
  return { dark: mergeGeometries(darks), arch: mergeGeometries(arches) };
}

function bonts() {
  const rings = [];
  for (const y of [1.1, 2.4, 3.7, 5.0, 6.3, 7.6]) {
    const r = hovelRadiusAt(y) + 0.028;
    const torus = new THREE.TorusGeometry(r, 0.03, 5, 168);
    torus.deleteAttribute('uv');
    torus.applyMatrix4(new THREE.Matrix4().makeScale(1, 1, 2.2));
    torus.applyMatrix4(new THREE.Matrix4().makeRotationX(Math.PI / 2));
    torus.applyMatrix4(new THREE.Matrix4().makeTranslation(0, y, 0));
    rings.push(withColor(torus, [1 - y * 0.04, 1 - y * 0.04, 1 - y * 0.04]));
  }
  return mergeGeometries(rings);
}

function ground() {
  const rings = [];
  for (let i = 0; i <= 48; i++) rings.push([18 - (18 - 0.02) * (i / 48) ** 0.6, 0]);
  return lathe(rings, 120, { uv: 'planar' });
}

export function saggarGeometry() {
  const { radius: R, height: H } = SAGGAR;
  const t = 0.026;
  const parts = [
    [[0, 0], [R, 0]],
    [[R, 0], [R, H]],
    [[R, H], [R - t, H]],
    [[R - t, H], [R - t, 0.035]],
    [[R - t, 0.035], [0, 0.035]],
  ].map((p) => lathe(p, 28, { uv: 'brick' }));
  return mergeGeometries(parts);
}

export function bowlGeometry(segments = 28, outerSamples = 12, innerSamples = 9) {
  const outer = [
    [0.0, 0.016],
    [0.07, 0.016],
    [0.072, 0.0],
    [0.092, 0.0],
    [0.097, 0.018],
    [0.12, 0.04],
    [0.17, 0.085],
    [0.21, 0.13],
    [0.233, 0.163],
    [0.24, 0.175],
  ];
  const rim = [
    [0.24, 0.175],
    [0.234, 0.178],
    [0.228, 0.175],
  ];
  const inner = [
    [0.228, 0.175],
    [0.222, 0.165],
    [0.198, 0.13],
    [0.16, 0.092],
    [0.11, 0.054],
    [0.05, 0.034],
    [0.0, 0.03],
  ];
  return mergeGeometries([lathe(sample(outer, outerSamples), segments), lathe(rim, segments), lathe(sample(inner, innerSamples), segments)]);
}

export function buildKiln(maps) {
  const brick = new THREE.MeshStandardMaterial({ name: 'brick', map: maps.brick, normalMap: maps.normal, roughnessMap: maps.rough, metalnessMap: maps.rough, metalness: 1, roughness: 1, vertexColors: true });
  const firebrick = new THREE.MeshStandardMaterial({ name: 'firebrick', map: maps.firebrick, normalMap: maps.normal, roughnessMap: maps.rough, metalnessMap: maps.rough, metalness: 1, roughness: 1, vertexColors: true });
  const iron = new THREE.MeshStandardMaterial({ name: 'iron', color: 0x5a3a2a, metalness: 0.55, roughness: 0.72, vertexColors: true });
  const dark = new THREE.MeshStandardMaterial({ name: 'doorDark', color: 0x120806, roughness: 1, vertexColors: true });
  const fire = new THREE.MeshStandardMaterial({ name: 'fire', color: 0x000000, emissive: 0xff7a2a, emissiveIntensity: 1, vertexColors: true });
  const groundMat = new THREE.MeshStandardMaterial({ name: 'ground', color: 0x3a1c12, roughness: 1, vertexColors: true });
  const clay = new THREE.MeshStandardMaterial({ name: 'fireclay', color: 0xc8a47c, roughness: 0.92 });
  const glaze = new THREE.MeshStandardMaterial({ name: 'glaze', color: 0x9fb9a1, roughness: 0.2 });

  const group = new THREE.Group();
  group.name = 'bottleOven';
  const add = (name, geometry, material) => {
    const mesh = new THREE.Mesh(geometry, material);
    mesh.name = name;
    group.add(mesh);
    return mesh;
  };
  const h = hovel();
  add('hovelOuter', h.outer, brick);
  add('hovelInner', h.inner, brick);
  add('hovelRim', h.rim, brick);
  const o = oven();
  add('ovenOuter', o.outer, brick);
  add('ovenInner', o.inner, firebrick);
  add('ovenRim', o.rim, firebrick);
  add('ovenFloor', o.floor, firebrick);
  add('hovelFloor', hovelFloor(), brick);
  const f = firemouths();
  add('firemouths', f.block, brick);
  add('fireGlow', f.glow, fire);
  const d = doors();
  add('doorDark', d.dark, dark);
  add('doorArch', d.arch, brick);
  add('bonts', bonts(), iron);
  add('ground', ground(), groundMat);
  add('saggar', withColor(saggarGeometry(), [1, 1, 1]), clay);
  add('bowl', withColor(bowlGeometry(20, 9, 7), [1, 1, 1]), glaze);
  add('bowlLite', withColor(bowlGeometry(14, 6, 5), [1, 1, 1]), glaze);

  return {
    group,
    bake: {
      skip: ['saggar', 'bowl', 'bowlLite', 'fireGlow'],
      local: { hovelInner: 1.4, ovenOuter: 1.6, ovenInner: 1.2, ovenRim: 1.2, ovenFloor: 1.2, hovelFloor: 1.6, firemouths: 1.4 },
      occluders: ['hovelOuter', 'hovelInner', 'hovelRim', 'ovenOuter', 'ovenInner', 'ovenRim', 'ovenFloor', 'hovelFloor', 'firemouths', 'doorArch', 'bonts', 'ground'],
    },
  };
}
