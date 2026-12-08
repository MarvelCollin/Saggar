import * as THREE from 'three/webgpu';
import { WebGPUPathTracer } from 'three-gpu-pathtracer/webgpu';
import { PhysicalCamera, GradientEquirectTexture } from 'three-gpu-pathtracer';
import { buildProfile, latheGeometry, applySpout, handleGeometry, shapeInfo, SHAPE_SLUGS } from './pots.js';
import { paintPot, paintHandle, GLAZE_SLUGS } from './maps.js';
import { fbm, noise } from './noise.js';

const TALL = new Set(['mug', 'yunomi', 'pouring-jug']);

function sweepGeometry(width, depth, radius, height) {
  const path = [];
  const flat = 40;
  for (let i = 0; i <= flat; i++) path.push([depth / 2 - (depth * i) / flat, 0]);
  const arc = 32;
  for (let i = 1; i <= arc; i++) {
    const a = (i / arc) * (Math.PI / 2);
    path.push([-depth / 2 - Math.sin(a) * radius, radius - Math.cos(a) * radius]);
  }
  path.push([-depth / 2 - radius, radius + height]);
  const cols = 40;
  const pos = [];
  const uv = [];
  const index = [];
  let along = 0;
  const lens = path.map((p, i) => (i ? (along += Math.hypot(p[0] - path[i - 1][0], p[1] - path[i - 1][1])) : 0));
  for (let j = 0; j < path.length; j++)
    for (let i = 0; i <= cols; i++) {
      const x = -width / 2 + (width * i) / cols;
      pos.push(x, path[j][1], path[j][0]);
      uv.push(x, lens[j]);
    }
  for (let j = 0; j < path.length - 1; j++)
    for (let i = 0; i < cols; i++) {
      const a = j * (cols + 1) + i;
      const b = a + cols + 1;
      index.push(a, a + 1, b, b, a + 1, b + 1);
    }
  const g = new THREE.BufferGeometry();
  g.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  g.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2));
  g.setIndex(index);
  g.computeVertexNormals();
  return g;
}

function plasterTexture() {
  const size = 1024;
  const data = new Uint8Array(size * size * 4);
  for (let j = 0; j < size; j++)
    for (let i = 0; i < size; i++) {
      const u = i / size;
      const v = j / size;
      const a = Math.PI * 2 * u;
      const b = Math.PI * 2 * v;
      const p = [Math.cos(a) * 1.6, Math.sin(a) * 1.6, Math.cos(b) * 1.6, Math.sin(b) * 1.6];
      const n = fbm(p[0] * 2 + p[2], p[1] * 2 + p[3] * 0.7, p[2] * 1.3 - p[3], 5);
      const fine = noise(p[0] * 60 + p[2] * 40, p[1] * 60, p[3] * 60);
      const k = (n - 0.5) * 0.5 + (fine - 0.5) * 0.08;
      const o = (j * size + i) * 4;
      data[o] = Math.max(0, Math.min(255, 104 * (1 + k)));
      data[o + 1] = Math.max(0, Math.min(255, 46 * (1 + k * 1.1)));
      data[o + 2] = Math.max(0, Math.min(255, 33 * (1 + k * 1.2)));
      data[o + 3] = 255;
    }
  const t = new THREE.DataTexture(data, size, size);
  t.colorSpace = THREE.SRGBColorSpace;
  t.wrapS = t.wrapT = THREE.RepeatWrapping;
  t.generateMipmaps = true;
  t.minFilter = THREE.LinearMipmapLinearFilter;
  t.magFilter = THREE.LinearFilter;
  t.needsUpdate = true;
  return t;
}

function potMaterial(maps, glazeSlug) {
  return new THREE.MeshPhysicalMaterial({
    map: maps.map,
    roughnessMap: maps.roughnessMap,
    roughness: 1,
    metalness: 0,
    normalMap: maps.normalMap || null,
    normalScale: new THREE.Vector2(1, 1),
    clearcoat: maps.clear,
    clearcoatMap: maps.roughnessMap,
    clearcoatRoughness: Math.min(0.5, maps.gloss * 0.5),
    ior: 1.52,
    specularIntensity: glazeSlug === 'shino' ? 0.6 : 1,
  });
}

const state = { renderer: null, tracer: null, scene: null, camera: null, plaster: null, pot: null, key: null };

async function setup(width, height) {
  const canvas = document.getElementById('view');
  canvas.width = width;
  canvas.height = height;
  canvas.style.width = `${width}px`;
  canvas.style.height = `${height}px`;
  const renderer = new THREE.WebGPURenderer({ canvas, antialias: false, alpha: false });
  renderer.setPixelRatio(1);
  renderer.setSize(width, height, false);
  renderer.toneMapping = THREE.AgXToneMapping;
  renderer.toneMappingExposure = 1;
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  await renderer.init();
  const tracer = new WebGPUPathTracer(renderer);
  tracer.renderDelay = 0;
  tracer.fadeDuration = 0;
  tracer.minSamples = 0;
  tracer.dynamicLowRes = false;
  tracer.bounces = 8;
  const scene = new THREE.Scene();
  const env = new GradientEquirectTexture(256);
  env.topColor.set('#6b4636');
  env.bottomColor.set('#1a0a05');
  env.exponent = 1.6;
  env.update();
  scene.environment = env;
  scene.background = env;
  scene.environmentIntensity = 0.4;
  scene.backgroundIntensity = 0.55;
  const camera = new PhysicalCamera(24, width / height, 0.005, 50);
  Object.assign(state, { renderer, tracer, scene, camera, plaster: plasterTexture(), width, height });
}

function clearScene() {
  for (const child of [...state.scene.children]) {
    state.scene.remove(child);
    child.traverse?.((o) => {
      if (o.isMesh) {
        o.geometry.dispose();
        for (const key of ['map', 'roughnessMap', 'normalMap']) if (o.material[key] && o.material[key] !== state.plaster) o.material[key].dispose();
        o.material.dispose();
      }
    });
  }
}

function buildPot(shapeSlug, glazeSlug) {
  const prof = buildProfile(shapeSlug);
  const geometry = latheGeometry(prof, 256);
  applySpout(geometry, shapeSlug);
  geometry.computeTangents();
  const maps = paintPot(prof, glazeSlug, shapeSlug);
  const group = new THREE.Group();
  group.add(new THREE.Mesh(geometry, potMaterial(maps, glazeSlug)));
  const hg = handleGeometry(shapeSlug);
  if (hg) {
    const hm = paintHandle(glazeSlug);
    group.add(new THREE.Mesh(hg, potMaterial({ ...hm, gloss: maps.gloss, clear: maps.clear }, glazeSlug)));
  }
  return group;
}

function stage(pot) {
  const box = new THREE.Box3().setFromObject(pot);
  const reach = Math.max(-box.min.x, box.max.x, -box.min.z, box.max.z);
  const sphere = new THREE.Sphere(new THREE.Vector3(0, box.max.y / 2, 0), Math.hypot(reach, box.max.y / 2));
  const s = Math.max(sphere.radius, 0.05);
  const floor = new THREE.Mesh(
    sweepGeometry(s * 40, s * 24, s * 6, s * 30),
    new THREE.MeshStandardMaterial({ map: state.plaster, roughness: 0.92, metalness: 0 }),
  );
  floor.material.map = state.plaster.clone();
  floor.material.map.repeat.set(1 / (s * 6), 1 / (s * 6));
  floor.material.map.needsUpdate = true;
  floor.position.set(0, -0.0002, -s * 2);
  floor.name = 'floor';
  const key = new THREE.RectAreaLight('#fff1e2', 7, s * 6, s * 4.5);
  key.position.set(-s * 4.2, s * 5.2, s * 3.2);
  key.lookAt(0, s * 0.4, 0);
  const rim = new THREE.RectAreaLight('#ffd9bd', 5, s * 3.5, s * 1.2);
  rim.position.set(s * 3.6, s * 3.8, -s * 3.4);
  rim.lookAt(0, s * 0.5, 0);
  const fill = new THREE.RectAreaLight('#f3e4d6', 1.2, s * 6, s * 6);
  fill.position.set(s * 5.5, s * 2.2, s * 4.5);
  fill.lookAt(0, s * 0.3, 0);
  const wash = new THREE.RectAreaLight('#ffe3cc', 1.1, s * 14, s * 6);
  wash.position.set(-s * 2, s * 7, s * 2);
  wash.lookAt(0, s * 2, -s * 10);
  state.scene.add(floor, pot, key, rim, fill, wash);
  const body = new THREE.Box3().setFromObject(pot.children[0]);
  return { box, body, sphere, s, points: framePoints(pot) };
}

function framePoints(pot) {
  const pts = [];
  pot.updateMatrixWorld(true);
  pot.traverse((o) => {
    if (!o.isMesh) return;
    const pos = o.geometry.attributes.position;
    const step = Math.max(1, Math.floor(pos.count / 4000));
    for (let i = 0; i < pos.count; i += step) pts.push(new THREE.Vector3().fromBufferAttribute(pos, i).applyMatrix4(o.matrixWorld));
  });
  return pts;
}

function frame(camera, points, target, dir, fill) {
  let distance = 1;
  const t = target.clone();
  const v = new THREE.Vector3();
  for (let pass = 0; pass < 6; pass++) {
    camera.position.copy(t).addScaledVector(dir, distance);
    camera.lookAt(t);
    camera.updateMatrixWorld(true);
    camera.updateProjectionMatrix();
    let minX = Infinity;
    let maxX = -Infinity;
    let minY = Infinity;
    let maxY = -Infinity;
    for (const p of points) {
      v.copy(p).project(camera);
      minX = Math.min(minX, v.x);
      maxX = Math.max(maxX, v.x);
      minY = Math.min(minY, v.y);
      maxY = Math.max(maxY, v.y);
    }
    const half = Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)) * distance;
    const right = new THREE.Vector3().setFromMatrixColumn(camera.matrixWorld, 0);
    const up = new THREE.Vector3().setFromMatrixColumn(camera.matrixWorld, 1);
    t.addScaledVector(right, ((minX + maxX) / 2) * half).addScaledVector(up, ((minY + maxY) / 2) * half);
    distance *= Math.max(maxX - minX, maxY - minY) / 2 / fill;
  }
  camera.position.copy(t).addScaledVector(dir, distance);
  camera.lookAt(t);
  return { distance, target: t };
}

function aim(view, shapeSlug, fit) {
  const camera = state.camera;
  const { box, body } = fit;
  const tall = TALL.has(shapeSlug);
  let elevation;
  let azimuth = THREE.MathUtils.degToRad(-62);
  camera.fov = view === 'detail' ? 14 : 22;
  camera.aspect = state.width / state.height;
  if (view === 'hero') elevation = tall ? 14 : shapeSlug.includes('bowl') ? 30 : 36;
  if (view === 'top') {
    elevation = tall ? 4 : 89;
    azimuth = THREE.MathUtils.degToRad(tall ? -100 : -62);
  }
  if (view === 'detail') elevation = tall ? 22 : 30;
  const el = THREE.MathUtils.degToRad(elevation);
  const dir = new THREE.Vector3(Math.cos(el) * Math.sin(azimuth), Math.sin(el), Math.cos(el) * Math.cos(azimuth));
  let focus;
  if (view === 'detail') {
    const radius = body.max.x;
    const rimY = body.max.y;
    const near = new THREE.Vector3(Math.sin(azimuth) * radius, rimY, Math.cos(azimuth) * radius);
    const target = near.clone().lerp(new THREE.Vector3(0, rimY * (tall ? 0.55 : 0.3), 0), tall ? 0.15 : 0.35);
    const distance = Math.max(radius, rimY) * (tall ? 4.2 : 3.4);
    camera.position.copy(target).addScaledVector(dir, distance);
    camera.lookAt(target);
    focus = target.distanceTo(camera.position);
  } else {
    const fill = view === 'top' && !tall ? 0.84 : tall ? 0.7 : 0.8;
    const { distance } = frame(camera, fit.points, new THREE.Vector3(0, box.max.y / 2, 0), dir, fill);
    focus = distance;
  }
  camera.near = 0.005;
  camera.far = 50;
  camera.focusDistance = focus;
  camera.fStop = view === 'detail' ? 11 : 22;
  camera.apertureBlades = 7;
  camera.updateProjectionMatrix();
}

function settle(tracer) {
  return new Promise((done) => {
    const tick = () => {
      tracer.renderSample();
      if (tracer.complete) {
        done(document.getElementById('view').toDataURL('image/png'));
        return;
      }
      requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  });
}

window.renderPot = async ({ shape, glaze, views = ['hero', 'top', 'detail'], size = 1200, samples = 256 }) => {
  if (!state.renderer) await setup(size, size);
  const t0 = performance.now();
  clearScene();
  const pot = buildPot(shape, glaze);
  const fit = stage(pot);
  const painted = performance.now() - t0;
  const out = {};
  let first = true;
  for (const view of views) {
    aim(view, shape, fit);
    state.tracer.maxSamples = samples;
    if (first) {
      await state.tracer.setScene(state.scene, state.camera);
      first = false;
    } else {
      state.tracer.updateCamera();
    }
    const v0 = performance.now();
    out[view] = await settle(state.tracer);
    out[`${view}Ms`] = Math.round(performance.now() - v0);
  }
  out.paintMs = Math.round(painted);
  return out;
};

window.renderCutout = async ({ shape, glaze, view = 'hero', size = 1200, samples = 256 }) => {
  if (!state.renderer) await setup(size, size);
  clearScene();
  const pot = buildPot(shape, glaze);
  const fit = stage(pot);
  state.scene.remove(state.scene.getObjectByName('floor'));
  aim(view, shape, fit);
  const backdrop = state.scene.background;
  const out = {};
  let first = true;
  for (const [key, colour] of [['black', '#000000'], ['white', '#ffffff']]) {
    state.scene.background = new THREE.Color(colour);
    state.scene.backgroundIntensity = 1;
    state.tracer.maxSamples = samples;
    if (first) {
      await state.tracer.setScene(state.scene, state.camera);
      first = false;
    } else {
      state.tracer.updateEnvironment();
    }
    out[key] = await settle(state.tracer);
  }
  state.scene.background = backdrop;
  state.scene.backgroundIntensity = 0.55;
  return out;
};

window.renderInfo = { shapes: SHAPE_SLUGS, glazes: GLAZE_SLUGS, shapeInfo };
window.renderReady = true;
