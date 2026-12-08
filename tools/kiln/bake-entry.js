import * as THREE from 'three';
import { GLTFExporter } from 'three/examples/jsm/exporters/GLTFExporter.js';
import { brickMaps, toCanvas } from '../../theme/saggar/src/kiln/textures.js';
import { buildKiln } from '../../theme/saggar/src/kiln/model.js';

const FIREBRICK = [
  [214, 180, 132],
  [200, 164, 118],
  [222, 192, 146],
  [190, 150, 104],
  [206, 172, 128],
  [198, 158, 112],
];
const FLASHED = [
  [150, 110, 80],
  [128, 96, 72],
];

function texture(canvas, color) {
  const t = new THREE.CanvasTexture(canvas);
  t.wrapS = t.wrapT = THREE.RepeatWrapping;
  t.colorSpace = color ? THREE.SRGBColorSpace : THREE.NoColorSpace;
  t.flipY = false;
  return t;
}

const depthMaterial = new THREE.ShaderMaterial({
  side: THREE.DoubleSide,
  uniforms: { near: { value: 0 }, far: { value: 1 } },
  vertexShader: 'varying float vDepth; void main() { vec4 mv = modelViewMatrix * vec4(position, 1.0); vDepth = -mv.z; gl_Position = projectionMatrix * mv; }',
  fragmentShader: 'uniform float near; uniform float far; varying float vDepth; void main() { float d = clamp((vDepth - near) / (far - near), 0.0, 1.0); float hi = floor(d * 255.0); float lo = d * 255.0 - hi; gl_FragColor = vec4(hi / 255.0, lo, 0.0, 1.0); }',
});

function directions(count) {
  const out = [];
  const golden = Math.PI * (3 - Math.sqrt(5));
  for (let i = 0; i < count; i++) {
    const y = 0.03 + 0.97 * (1 - (i + 0.5) / count);
    const r = Math.sqrt(1 - y * y);
    const theta = golden * i;
    out.push(new THREE.Vector3(Math.cos(theta) * r, y, Math.sin(theta) * r));
  }
  return out;
}

async function bake(group, config, report) {
  const renderer = new THREE.WebGLRenderer({ antialias: false });
  const size = 1024;
  const target = new THREE.WebGLRenderTarget(size, size, { type: THREE.UnsignedByteType });
  const scene = new THREE.Scene();
  const occluderGroup = new THREE.Group();
  group.updateMatrixWorld(true);
  for (const name of config.occluders) {
    const mesh = group.getObjectByName(name);
    const clone = new THREE.Mesh(mesh.geometry, depthMaterial);
    clone.matrixAutoUpdate = false;
    clone.matrix.copy(mesh.matrixWorld);
    occluderGroup.add(clone);
  }
  scene.add(occluderGroup);
  const radius = 19;
  const camera = new THREE.OrthographicCamera(-radius, radius, radius, -radius, 0.1, 80);
  const centre = new THREE.Vector3(0, 4, 0);
  depthMaterial.uniforms.near.value = camera.near;
  depthMaterial.uniforms.far.value = camera.far;

  const targets = [];
  group.traverse((mesh) => {
    if (!mesh.isMesh || config.skip.includes(mesh.name)) return;
    const pos = mesh.geometry.attributes.position;
    const nor = mesh.geometry.attributes.normal;
    const world = new Float32Array(pos.count * 3);
    const normal = new Float32Array(pos.count * 3);
    const v = new THREE.Vector3();
    const n = new THREE.Vector3();
    const nm = new THREE.Matrix3().getNormalMatrix(mesh.matrixWorld);
    for (let i = 0; i < pos.count; i++) {
      n.fromBufferAttribute(nor, i).applyMatrix3(nm).normalize();
      v.fromBufferAttribute(pos, i).applyMatrix4(mesh.matrixWorld).addScaledVector(n, 0.035);
      world.set([v.x, v.y, v.z], i * 3);
      normal.set([n.x, n.y, n.z], i * 3);
    }
    targets.push({ mesh, world, normal, hit: new Float32Array(pos.count), total: new Float32Array(pos.count), local: config.local[mesh.name] ?? Infinity });
  });

  const pixels = new Uint8Array(size * size * 4);
  const dirs = directions(96);
  const view = new THREE.Vector3();
  for (let k = 0; k < dirs.length; k++) {
    const d = dirs[k];
    camera.position.copy(centre).addScaledVector(d, 40);
    camera.up.set(Math.abs(d.y) > 0.98 ? 1 : 0, Math.abs(d.y) > 0.98 ? 0 : 1, 0);
    camera.lookAt(centre);
    camera.updateMatrixWorld(true);
    renderer.setRenderTarget(target);
    renderer.setClearColor(0xffffff, 1);
    renderer.clear();
    renderer.render(scene, camera);
    renderer.readRenderTargetPixels(target, 0, 0, size, size, pixels);
    const inv = camera.matrixWorldInverse;
    for (const t of targets) {
      const count = t.hit.length;
      for (let i = 0; i < count; i++) {
        const cos = t.normal[i * 3] * d.x + t.normal[i * 3 + 1] * d.y + t.normal[i * 3 + 2] * d.z;
        if (cos <= 0) continue;
        view.set(t.world[i * 3], t.world[i * 3 + 1], t.world[i * 3 + 2]).applyMatrix4(inv);
        const px = Math.floor(((view.x + radius) / (2 * radius)) * size);
        const py = Math.floor(((view.y + radius) / (2 * radius)) * size);
        t.total[i] += cos;
        if (px < 0 || py < 0 || px >= size || py >= size) {
          t.hit[i] += cos;
          continue;
        }
        const o = (py * size + px) * 4;
        const stored = camera.near + ((pixels[o] + pixels[o + 1] / 255) / 255) * (camera.far - camera.near);
        const depth = -view.z;
        const gap = depth - stored;
        if (gap < 0.06 || gap > t.local) t.hit[i] += cos;
      }
    }
    if (k % 16 === 0) report(`bake ${k}/${dirs.length}`);
    await new Promise((r) => setTimeout(r, 0));
  }
  for (const t of targets) {
    const color = t.mesh.geometry.attributes.color;
    for (let i = 0; i < t.hit.length; i++) {
      const ao = t.total[i] > 0 ? t.hit[i] / t.total[i] : 1;
      const k = 0.14 + 0.86 * Math.pow(ao, 1.25);
      color.setXYZ(i, color.getX(i) * k, color.getY(i) * k, color.getZ(i) * k);
    }
    color.needsUpdate = true;
  }
  renderer.dispose();
}

window.runBake = async () => {
  const log = [];
  const report = (m) => log.push(m);
  const red = brickMaps(31);
  const fire = brickMaps(32, FIREBRICK, FLASHED);
  const maps = {
    brick: texture(toCanvas(red.albedo, red.size), true),
    firebrick: texture(toCanvas(fire.albedo, fire.size), true),
    normal: texture(toCanvas(red.normal, red.size), false),
    rough: texture(toCanvas(red.rough, red.size), false),
  };
  const { group, bake: config } = buildKiln(maps);
  await bake(group, config, report);
  const exporter = new GLTFExporter();
  const glb = await exporter.parseAsync(group, { binary: true, maxTextureSize: 1024 });
  const bytes = new Uint8Array(glb);
  let binary = '';
  for (let i = 0; i < bytes.length; i += 0x8000) binary += String.fromCharCode.apply(null, bytes.subarray(i, i + 0x8000));
  const previews = Object.fromEntries(Object.entries(maps).map(([k, t]) => [k, t.image.toDataURL('image/png')]));
  return { log, glb: btoa(binary), previews };
};
