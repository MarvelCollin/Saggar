import * as THREE from 'three/webgpu';

const cm = (v) => v / 100;

function rings(points, amount, count) {
  return points.map(([r, y], i) => {
    const s = i / (points.length - 1);
    const swell = 0.55 + 0.45 * Math.sin(s * 23.1 + 1.3) * Math.sin(s * 7.7);
    const wave = Math.sin(s * Math.PI * 2 * count + Math.sin(s * 41) * 0.9) * amount * swell;
    return [r + wave, y];
  });
}

function spline(points, count) {
  const curve = new THREE.CatmullRomCurve3(points.map(([r, y]) => new THREE.Vector3(r, y, 0)), false, 'centripetal', 0.5);
  return curve.getSpacedPoints(count - 1).map((p) => [Math.max(0, p.x), p.y]);
}

function profile(spec) {
  const control = [];
  const marks = {};
  for (const part of spec) {
    if (part.mark) marks[part.mark] = control.length;
    for (const p of part.points) control.push(p.map(cm));
  }
  return { control, marks };
}

const SHAPES = {
  'dinner-plate': {
    size: 27,
    spec: [
      { points: [[0, 0.35], [7.5, 0.35], [8.2, 0]] },
      { mark: 'foot', points: [[9.2, 0], [9.6, 0.45]] },
      { mark: 'glaze', points: [[10.6, 0.7], [12.4, 1.5], [13.35, 2.3]] },
      { mark: 'rim', points: [[13.5, 2.55], [13.2, 2.5]] },
      { points: [[12.3, 1.75], [10.5, 1.05], [9.2, 0.85]] },
      { mark: 'well', points: [[5, 0.82], [0, 0.82]] },
    ],
    throw: 0.0002,
  },
  'side-plate': {
    size: 20,
    spec: [
      { points: [[0, 0.3], [5.4, 0.3], [6, 0]] },
      { mark: 'foot', points: [[6.9, 0], [7.2, 0.4]] },
      { mark: 'glaze', points: [[8, 0.6], [9.2, 1.3], [9.9, 1.95]] },
      { mark: 'rim', points: [[10, 2.15], [9.75, 2.1]] },
      { points: [[9.1, 1.5], [7.8, 0.95], [6.8, 0.78]] },
      { mark: 'well', points: [[3.5, 0.75], [0, 0.75]] },
    ],
    throw: 0.0002,
  },
  'breakfast-bowl': {
    size: 16,
    spec: [
      { points: [[0, 0.4], [2.6, 0.4], [3, 0]] },
      { mark: 'foot', points: [[3.9, 0], [4.1, 0.6]] },
      { mark: 'glaze', points: [[4.6, 1.2], [6.2, 2.9], [7.4, 5.1], [7.95, 7.1]] },
      { mark: 'rim', points: [[8.05, 7.45], [7.75, 7.4]] },
      { points: [[7.2, 5.4], [6, 3.3], [4.2, 1.6]] },
      { mark: 'well', points: [[2, 1.12], [0, 1.08]] },
    ],
    throw: 0.0006,
  },
  'pasta-bowl': {
    size: 22,
    spec: [
      { points: [[0, 0.35], [4.8, 0.35], [5.3, 0]] },
      { mark: 'foot', points: [[6.3, 0], [6.6, 0.5]] },
      { mark: 'glaze', points: [[7.6, 1], [9.3, 2.4], [10.6, 4.2]] },
      { mark: 'rim', points: [[11.05, 4.9], [10.75, 4.85]] },
      { points: [[10, 3.7], [8.6, 2.2], [6.6, 1.25]] },
      { mark: 'well', points: [[3.2, 1.05], [0, 1.05]] },
    ],
    throw: 0.0005,
  },
  mug: {
    size: 9,
    spec: [
      { points: [[0, 0.35], [3.2, 0.35], [3.5, 0]] },
      { mark: 'foot', points: [[4.05, 0], [4.25, 0.35]] },
      { mark: 'glaze', points: [[4.35, 1.4], [4.42, 3.5], [4.4, 6.2], [4.3, 8.6]] },
      { mark: 'rim', points: [[4.3, 9.35], [4.05, 9.4], [3.9, 9.2]] },
      { points: [[3.95, 7], [4.02, 4.5], [3.95, 2], [3.6, 0.95]] },
      { mark: 'well', points: [[2, 0.82], [0, 0.82]] },
    ],
    throw: 0.0005,
    handle: { from: [4.35, 7.9], to: [4.38, 2.6], reach: 3.2, thickness: [0.62, 0.42] },
  },
  yunomi: {
    size: 7.5,
    spec: [
      { points: [[0, 0.45], [2.4, 0.45], [2.6, 0]] },
      { mark: 'foot', points: [[3.15, 0], [3.3, 0.55]] },
      { mark: 'glaze', points: [[3.35, 1.6], [3.5, 4], [3.68, 7], [3.78, 9.4]] },
      { mark: 'rim', points: [[3.8, 10.05], [3.55, 10.05], [3.45, 9.8]] },
      { points: [[3.38, 7], [3.2, 4], [3.02, 1.7], [2.6, 1.15]] },
      { mark: 'well', points: [[1.3, 1.02], [0, 1.02]] },
    ],
    throw: 0.0012,
  },
  'serving-platter': {
    size: 34,
    spec: [
      { points: [[0, 0.4], [10, 0.4], [10.7, 0]] },
      { mark: 'foot', points: [[12, 0], [12.4, 0.55]] },
      { mark: 'glaze', points: [[13.8, 0.95], [15.6, 2], [16.75, 3.1]] },
      { mark: 'rim', points: [[17, 3.45], [16.65, 3.4]] },
      { points: [[15.5, 2.3], [13.6, 1.35], [11.8, 1.02]] },
      { mark: 'well', points: [[6, 0.98], [0, 0.98]] },
    ],
    throw: 0.0003,
  },
  'pouring-jug': {
    size: 11,
    spec: [
      { points: [[0, 0.45], [3.6, 0.45], [3.9, 0]] },
      { mark: 'foot', points: [[4.5, 0], [4.75, 0.5]] },
      { mark: 'glaze', points: [[5.3, 2], [5.6, 4.8], [5.2, 8.6], [4.2, 11.6], [4.05, 13.4], [4.35, 15.2]] },
      { mark: 'rim', points: [[4.45, 15.75], [4.2, 15.8], [4.05, 15.5]] },
      { points: [[3.8, 13.4], [3.95, 11.6], [4.9, 8.6], [5.2, 4.8], [4.8, 2.1], [3.9, 1.1]] },
      { mark: 'well', points: [[2, 0.95], [0, 0.95]] },
    ],
    throw: 0.0006,
    handle: { from: [4.15, 13.6], to: [5.35, 5.2], reach: 3.6, thickness: [0.75, 0.5] },
    spout: { at: 15.8, depth: 5, pull: 2, lift: 0.5 },
  },
};

export const SHAPE_SLUGS = Object.keys(SHAPES);

export function shapeInfo(slug) {
  return SHAPES[slug];
}

export function buildProfile(slug) {
  const shape = SHAPES[slug];
  const { control, marks } = profile(shape.spec);
  const dense = spline(control, 900);
  const lengths = [0];
  for (let i = 1; i < dense.length; i++) lengths.push(lengths[i - 1] + Math.hypot(dense[i][0] - dense[i - 1][0], dense[i][1] - dense[i - 1][1]));
  const total = lengths[lengths.length - 1];
  const markV = {};
  for (const [name, index] of Object.entries(marks)) {
    const target = control[index];
    let best = 0;
    let bestD = Infinity;
    dense.forEach((p, i) => {
      const d = Math.hypot(p[0] - target[0], p[1] - target[1]);
      if (d < bestD) {
        bestD = d;
        best = i;
      }
    });
    markV[name] = lengths[best] / total;
  }
  const points = rings(dense, shape.throw * 0.16, Math.round(total / 0.0065));
  const curvature = dense.map((p, i) => {
    const a = dense[Math.max(0, i - 6)];
    const b = dense[Math.min(dense.length - 1, i + 6)];
    const t1 = Math.atan2(p[1] - a[1], p[0] - a[0]);
    const t2 = Math.atan2(b[1] - p[1], b[0] - p[0]);
    let d = t2 - t1;
    while (d > Math.PI) d -= Math.PI * 2;
    while (d < -Math.PI) d += Math.PI * 2;
    return d;
  });
  const slope = dense.map((p, i) => {
    const a = dense[Math.max(0, i - 1)];
    const b = dense[Math.min(dense.length - 1, i + 1)];
    return Math.atan2(b[1] - a[1], b[0] - a[0]);
  });
  return { points, dense, lengths, total, markV, curvature, slope };
}

export function latheGeometry(prof, segments = 220) {
  const geometry = new THREE.LatheGeometry(prof.points.map(([r, y]) => new THREE.Vector2(r, y)), segments);
  return geometry;
}

export function applySpout(geometry, slug) {
  const spout = SHAPES[slug].spout;
  if (!spout) return;
  const pos = geometry.attributes.position;
  const top = cm(spout.at);
  const start = top - cm(spout.depth);
  const v = new THREE.Vector3();
  for (let i = 0; i < pos.count; i++) {
    v.fromBufferAttribute(pos, i);
    if (v.y < start) continue;
    const phi = Math.atan2(v.x, v.z);
    const away = Math.abs(Math.abs(phi) - Math.PI);
    const t = Math.min(1, (v.y - start) / (top - start));
    const w = t * t * (3 - 2 * t) * Math.exp(-((away / 0.42) ** 2));
    const r = Math.hypot(v.x, v.z);
    const k = (r + cm(spout.pull) * w * w) / Math.max(r, 1e-6);
    v.x *= k;
    v.z *= k;
    v.y += cm(spout.lift) * w * w * w;
    pos.setXYZ(i, v.x, v.y, v.z);
  }
  geometry.computeVertexNormals();
}

export function handleGeometry(slug) {
  const h = SHAPES[slug].handle;
  if (!h) return null;
  const [r0, y0] = h.from.map(cm);
  const [r1, y1] = h.to.map(cm);
  const reach = cm(h.reach);
  const pts = [
    new THREE.Vector3(0, y0, r0 - 0.003),
    new THREE.Vector3(0, y0 + cm(0.5), r0 + reach * 0.45),
    new THREE.Vector3(0, y0 - cm(0.4), r0 + reach * 0.95),
    new THREE.Vector3(0, (y0 + y1) / 2, r0 + reach),
    new THREE.Vector3(0, y1 + cm(1.2), r1 + reach * 0.72),
    new THREE.Vector3(0, y1, r1 - 0.003),
  ];
  const curve = new THREE.CatmullRomCurve3(pts, false, 'centripetal');
  const tube = new THREE.TubeGeometry(curve, 120, 1, 28, false);
  const pos = tube.attributes.position;
  const frames = curve.computeFrenetFrames(120, false);
  const [thickA, thickB] = h.thickness.map(cm);
  const centre = new THREE.Vector3();
  const v = new THREE.Vector3();
  for (let i = 0; i <= 120; i++) {
    const t = i / 120;
    curve.getPointAt(t, centre);
    const thick = thickA + (thickB - thickA) * t;
    for (let j = 0; j <= 28; j++) {
      const index = i * 29 + j;
      v.fromBufferAttribute(pos, index).sub(centre);
      const across = v.dot(frames.binormals[i]);
      const out = v.dot(frames.normals[i]);
      const flat = frames.binormals[i].clone().multiplyScalar(across * thick * 1.35).add(frames.normals[i].clone().multiplyScalar(out * thick * 0.7));
      pos.setXYZ(index, centre.x + flat.x, centre.y + flat.y, centre.z + flat.z);
    }
  }
  tube.computeVertexNormals();
  return tube;
}
