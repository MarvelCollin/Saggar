import {
  ACESFilmicToneMapping,
  AdditiveBlending,
  BackSide,
  CanvasTexture,
  Color,
  DirectionalLight,
  DoubleSide,
  Euler,
  Fog,
  HemisphereLight,
  InstancedBufferAttribute,
  InstancedBufferGeometry,
  InstancedMesh,
  MathUtils,
  Matrix4,
  Mesh,
  MeshPhysicalMaterial,
  MeshStandardMaterial,
  Object3D,
  BufferAttribute,
  BufferGeometry,
  PCFShadowMap,
  PlaneGeometry,
  PerspectiveCamera,
  Plane,
  PMREMGenerator,
  PointLight,
  Scene,
  ShaderMaterial,
  SphereGeometry,
  Sprite,
  SpriteMaterial,
  SRGBColorSpace,
  UniformsLib,
  UniformsUtils,
  Vector3,
  WebGLRenderer,
} from 'three';
import { BUNG_RINGS, FIREMOUTHS, FIREMOUTH_DEPTH, OVEN, SAGGAR } from './constants.js';

const PAGE = 0x2e0f06;
const CAPS = { brick: '#6f2f1d', firebrick: '#b98a5e', clay: '#c19a70', bowl: '#a14a33' };
const CLIPPED = ['hovelOuter', 'hovelInner', 'hovelRim', 'ovenOuter', 'ovenInner', 'ovenRim', 'firemouths', 'fireGlow', 'doorDark', 'doorArch', 'bonts'];
const STILL = ['hovelFloor', 'ovenFloor'];

const smooth = (a, b, x) => {
  const t = MathUtils.clamp((x - a) / (b - a), 0, 1);
  return t * t * (3 - 2 * t);
};

function readGlaze(glazes, slug) {
  const style = glazes?.[slug]?.style || '';
  const pick = (name, fallback) => (style.match(new RegExp(`--${name}:\\s*(#[0-9a-f]{6})`, 'i')) || [])[1] || fallback;
  return {
    name: glazes?.[slug]?.name || slug,
    base: new Color(pick('g-base', '#9fb9a1')),
    pool: new Color(pick('g-pool', '#6c917c')),
    break: new Color(pick('g-break', '#cfdcc9')),
  };
}

function realGeometry(mesh) {
  mesh.updateWorldMatrix(true, false);
  const geometry = new BufferGeometry();
  for (const [name, attr] of Object.entries(mesh.geometry.attributes)) {
    const out = new Float32Array(attr.count * attr.itemSize);
    for (let i = 0; i < attr.count; i++) {
      for (let c = 0; c < attr.itemSize; c++) out[i * attr.itemSize + c] = attr.getComponent(i, c);
    }
    geometry.setAttribute(name, new BufferAttribute(out, attr.itemSize));
  }
  if (mesh.geometry.index) geometry.setIndex(mesh.geometry.index.clone());
  geometry.applyMatrix4(mesh.matrixWorld);
  return geometry;
}

function capMaterial(material, cap, planes) {
  material.side = DoubleSide;
  material.clippingPlanes = planes;
  material.clipIntersection = true;
  material.shadowSide = DoubleSide;
  const color = new Color(cap);
  const previous = material.onBeforeCompile;
  material.onBeforeCompile = (shader, renderer) => {
    previous?.call(material, shader, renderer);
    shader.uniforms.uCap = { value: color };
    shader.fragmentShader = shader.fragmentShader
      .replace('void main() {', 'uniform vec3 uCap;\nvoid main() {')
      .replace('#include <dithering_fragment>', '#include <dithering_fragment>\n\tif ( ! gl_FrontFacing ) gl_FragColor = vec4( uCap, 1.0 );');
  };
  material.customProgramCacheKey = () => `cap-${cap}-${material.name}`;
  material.needsUpdate = true;
  return material;
}

function glazeMaterial(glaze) {
  const material = new MeshPhysicalMaterial({ name: 'glaze', roughness: 0.16, clearcoat: 0.7, clearcoatRoughness: 0.18 });
  const uniforms = {
    uBase: { value: glaze.base.clone() },
    uPool: { value: glaze.pool.clone() },
    uBreak: { value: glaze.break.clone() },
    uRaw: { value: new Color('#a14a33') },
  };
  material.onBeforeCompile = (shader) => {
    Object.assign(shader.uniforms, uniforms);
    shader.vertexShader = shader.vertexShader
      .replace('void main() {', 'varying vec3 vLocal;\nvarying vec3 vLocalNormal;\nvoid main() {\n\tvLocal = position;\n\tvLocalNormal = normal;');
    shader.fragmentShader = shader.fragmentShader
      .replace('void main() {', 'uniform vec3 uBase;\nuniform vec3 uPool;\nuniform vec3 uBreak;\nuniform vec3 uRaw;\nvarying vec3 vLocal;\nvarying vec3 vLocalNormal;\nfloat glazeRaw;\nvoid main() {')
      .replace(
        '#include <color_fragment>',
        `#include <color_fragment>
	float rr = length( vLocal.xz );
	bool insideFace = dot( normalize( vLocalNormal.xz ), normalize( vLocal.xz + 1e-4 ) ) < 0.0 || ( vLocalNormal.y > 0.6 && vLocal.y > 0.025 );
	float line = 0.024 + 0.004 * sin( atan( vLocal.z, vLocal.x ) * 7.0 );
	glazeRaw = ( ! insideFace && vLocal.y < line ) ? 1.0 : 0.0;
	float t = insideFace ? 0.12 + 0.7 * smoothstep( 0.035, 0.175, vLocal.y ) : 0.45 + 0.5 * smoothstep( 0.09, 0.176, vLocal.y );
	t = max( t, smoothstep( 0.168, 0.178, vLocal.y ) );
	vec3 glazeColor = t < 0.5 ? mix( uPool, uBase, t * 2.0 ) : mix( uBase, uBreak, ( t - 0.5 ) * 2.0 );
	diffuseColor.rgb *= mix( glazeColor, uRaw, glazeRaw );`
      )
      .replace('#include <roughnessmap_fragment>', '#include <roughnessmap_fragment>\n\troughnessFactor = mix( roughnessFactor, 0.88, glazeRaw );')
      .replace('#include <clearcoat_normal_fragment_begin>', '#include <clearcoat_normal_fragment_begin>')
      .replace('material.clearcoat = clearcoat;', 'material.clearcoat = clearcoat * ( 1.0 - glazeRaw );');
  };
  material.userData.uniforms = uniforms;
  return material;
}

function surface(size) {
  if (typeof OffscreenCanvas !== 'undefined') return new OffscreenCanvas(size, size);
  const canvas = document.createElement('canvas');
  canvas.width = canvas.height = size;
  return canvas;
}

function puffTexture() {
  const size = 128;
  const canvas = surface(size);
  const ctx = canvas.getContext('2d');
  for (let i = 0; i < 14; i++) {
    const x = size / 2 + (Math.random() - 0.5) * size * 0.35;
    const y = size / 2 + (Math.random() - 0.5) * size * 0.35;
    const r = size * (0.16 + Math.random() * 0.22);
    const g = ctx.createRadialGradient(x, y, 0, x, y, r);
    g.addColorStop(0, 'rgba(255,255,255,0.22)');
    g.addColorStop(1, 'rgba(255,255,255,0)');
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, size, size);
  }
  const texture = new CanvasTexture(canvas);
  texture.colorSpace = SRGBColorSpace;
  return texture;
}

function glowTexture() {
  const size = 128;
  const canvas = surface(size);
  const ctx = canvas.getContext('2d');
  const g = ctx.createRadialGradient(size / 2, size / 2, 0, size / 2, size / 2, size / 2);
  g.addColorStop(0, 'rgba(255,190,120,1)');
  g.addColorStop(0.25, 'rgba(255,120,50,0.55)');
  g.addColorStop(1, 'rgba(255,80,20,0)');
  ctx.fillStyle = g;
  ctx.fillRect(0, 0, size, size);
  const texture = new CanvasTexture(canvas);
  texture.colorSpace = SRGBColorSpace;
  return texture;
}

function smokeColumn(count, texture) {
  const plane = new PlaneGeometry(1, 1);
  const geometry = new InstancedBufferGeometry();
  geometry.index = plane.index;
  geometry.setAttribute('position', plane.attributes.position);
  geometry.setAttribute('uv', plane.attributes.uv);
  const seeds = new Float32Array(count * 4);
  for (let i = 0; i < count; i++) {
    seeds.set([i / count, (Math.random() - 0.5) * 0.6, Math.random(), Math.random() * Math.PI * 2], i * 4);
  }
  geometry.setAttribute('aSeed', new InstancedBufferAttribute(seeds, 4));
  geometry.instanceCount = count;
  const material = new ShaderMaterial({
    uniforms: UniformsUtils.merge([UniformsLib.fog, { uTime: { value: 0 }, uMap: { value: null }, uColor: { value: new Color(0x8d817a) } }]),
    vertexShader: `#include <common>
#include <fog_pars_vertex>
uniform float uTime;
attribute vec4 aSeed;
varying vec2 vUv;
varying float vAlpha;
void main() {
	float life = fract( uTime * 0.07 + aSeed.x );
	vec3 center = vec3( life * life * 6.0 + ( aSeed.z - 0.5 ) * 0.6, 13.6 + life * 8.0, -0.35 * life * life * 6.0 );
	float scale = 1.1 + life * 5.5;
	float turn = aSeed.w + aSeed.y * uTime;
	vec2 corner = position.xy * scale;
	corner = vec2( corner.x * cos( turn ) - corner.y * sin( turn ), corner.x * sin( turn ) + corner.y * cos( turn ) );
	vec4 mvPosition = modelViewMatrix * vec4( center, 1.0 );
	mvPosition.xy += corner;
	gl_Position = projectionMatrix * mvPosition;
	vUv = uv;
	vAlpha = 0.34 * sin( PI * min( 1.0, life * 1.15 ) ) * ( 1.0 - life * 0.4 );
	#include <fog_vertex>
}`,
    fragmentShader: `#include <common>
#include <fog_pars_fragment>
uniform sampler2D uMap;
uniform vec3 uColor;
varying vec2 vUv;
varying float vAlpha;
void main() {
	vec4 puff = texture2D( uMap, vUv );
	gl_FragColor = vec4( uColor * puff.rgb, puff.a * vAlpha );
	#include <tonemapping_fragment>
	#include <colorspace_fragment>
	#include <fog_fragment>
}`,
    transparent: true,
    depthWrite: false,
    fog: true,
  });
  material.uniforms.uMap.value = texture;
  const mesh = new Mesh(geometry, material);
  mesh.frustumCulled = false;
  return mesh;
}

function skyEnvironment(renderer) {
  const scene = new Scene();
  const sky = new Mesh(
    new SphereGeometry(10, 32, 16),
    new ShaderMaterial({
      side: BackSide,
      uniforms: {
        top: { value: new Color('#5d6a74') },
        horizon: { value: new Color('#d19a6c') },
        bottom: { value: new Color('#2e0f06') },
      },
      vertexShader: 'varying vec3 vDir; void main() { vDir = normalize(position); gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }',
      fragmentShader: 'uniform vec3 top; uniform vec3 horizon; uniform vec3 bottom; varying vec3 vDir; void main() { float y = vDir.y; vec3 c = y > 0.0 ? mix(horizon, top, pow(y, 0.6)) : mix(horizon, bottom, pow(-y, 0.4)); gl_FragColor = vec4(c, 1.0); }',
    })
  );
  scene.add(sky);
  const pmrem = new PMREMGenerator(renderer);
  const target = pmrem.fromScene(scene, 0.02, 0.1, 100, { size: 64 });
  pmrem.dispose();
  sky.geometry.dispose();
  sky.material.dispose();
  return target.texture;
}

const nextFrame = typeof requestAnimationFrame === 'function' ? requestAnimationFrame.bind(globalThis) : (fn) => setTimeout(() => fn(performance.now()), 16);
const breathe = () => new Promise((resolve) => setTimeout(resolve, 16));

export async function buildKiln(canvas, options) {
  const { model, modelData, glazes, glaze: initialGlaze = 'celadon', lite = false, capture = false, onFrame, pause = breathe } = options;
  let width = options.width || 1;
  let height = options.height || 1;
  await pause();
  const loading = import('./load.js').then(({ loadModel }) => loadModel(model, modelData));
  const renderer = new WebGLRenderer({ canvas, antialias: !lite, alpha: true, powerPreference: 'high-performance', preserveDrawingBuffer: capture });
  const idleStep = lite ? 1 / 12 : 1 / 24;
  const activeStep = lite ? 1 / 30 : 0;
  let ratio = options.ratio || 1;
  renderer.setPixelRatio(ratio);
  renderer.outputColorSpace = SRGBColorSpace;
  renderer.toneMapping = ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.08;
  renderer.localClippingEnabled = true;
  renderer.shadowMap.enabled = !lite;
  renderer.shadowMap.type = PCFShadowMap;
  renderer.setClearColor(0x000000, 0);

  const scene = new Scene();
  scene.fog = new Fog(PAGE, 52, 100);
  scene.environmentIntensity = 0.38;

  const camera = new PerspectiveCamera(30, 1, 0.5, 140);
  const target = new Vector3(0, 5.6, 0);

  const sun = new DirectionalLight(0xffe6cf, 3.4);
  sun.position.set(-16, 17, 11);
  sun.castShadow = !lite;
  sun.shadow.mapSize.set(2048, 2048);
  sun.shadow.camera.left = sun.shadow.camera.bottom = -13;
  sun.shadow.camera.right = sun.shadow.camera.top = 13;
  sun.shadow.camera.near = 5;
  sun.shadow.camera.far = 60;
  sun.shadow.bias = -0.0005;
  sun.shadow.normalBias = 0.04;
  sun.shadow.radius = 4;
  scene.add(sun, sun.target);
  scene.add(new HemisphereLight(0x9aa8b2, PAGE, lite ? 0.62 : 0.22));
  const rim = new DirectionalLight(0xb7cdd6, 1.1);
  rim.position.set(16, 9, -14);
  scene.add(rim);

  const fireLight = new PointLight(0xff7a30, 0, 9, 1.6);
  fireLight.position.set(0, 1.4, 0);
  const mouthLight = new PointLight(0xff8a3a, 0, 7, 1.8);
  mouthLight.position.set(0, 0.8, OVEN.outer + 1.4);
  if (!lite) scene.add(fireLight, mouthLight);

  const planes = [new Plane(new Vector3(1, 0, 0), 0), new Plane(new Vector3(-1, 0, 0), 0)];
  const innerPlanes = [new Plane(new Vector3(1, 0, 0), 0), new Plane(new Vector3(-1, 0, 0), 0)];

  const gltf = await loading;
  await pause();
  const kiln = new Object3D();
  kiln.add(gltf.scene);
  scene.add(kiln);

  const byName = {};
  gltf.scene.traverse((o) => {
    if (o.isMesh) byName[o.name] = o;
  });

  const materials = new Map();
  for (const [name, mesh] of Object.entries(byName)) {
    if (name === 'saggar' || name === 'bowl' || name === 'bowlLite') {
      mesh.visible = false;
      continue;
    }
    if (name === 'ground') {
      const ground = new MeshStandardMaterial({ color: 0x4a2414, roughness: 1, vertexColors: true, transparent: true, depthWrite: false });
      ground.onBeforeCompile = (shader) => {
        shader.vertexShader = shader.vertexShader.replace('void main() {', 'varying vec2 vGround;\nvoid main() {\n\tvGround = ( modelMatrix * vec4( position, 1.0 ) ).xz;');
        shader.fragmentShader = shader.fragmentShader
          .replace('void main() {', 'varying vec2 vGround;\nvoid main() {')
          .replace('#include <dithering_fragment>', '#include <dithering_fragment>\n\tgl_FragColor.a *= 1.0 - smoothstep( 7.0, 16.0, length( vGround ) );');
      };
      mesh.material = ground;
      mesh.receiveShadow = !lite;
      mesh.renderOrder = -1;
      continue;
    }
    const source = mesh.material;
    let material = source.clone();
    if (CLIPPED.includes(name)) {
      const cap = source.name === 'firebrick' ? CAPS.firebrick : CAPS.brick;
      capMaterial(material, cap, planes);
    } else if (!STILL.includes(name)) {
      material = source;
    }
    if (name === 'ovenInner') {
      material.emissive = new Color(0xff6a20);
      material.emissiveIntensity = lite ? 0.22 : 0.05;
    }
    mesh.material = material;
    materials.set(name, material);
    mesh.castShadow = !lite && name !== 'fireGlow';
    mesh.receiveShadow = !lite;
  }
  const glow = materials.get('fireGlow');

  const anisotropy = Math.min(8, renderer.capabilities.getMaxAnisotropy());
  for (const material of materials.values()) {
    for (const key of ['map', 'normalMap', 'roughnessMap']) {
      if (material[key]) material[key].anisotropy = anisotropy;
    }
  }

  await pause();
  const clay = capMaterial(new MeshStandardMaterial({ name: 'fireclay', color: 0xffffff, roughness: 0.92 }), CAPS.clay, innerPlanes);
  const glazeMat = glazeMaterial(readGlaze(glazes, initialGlaze));

  const total = BUNG_RINGS.reduce((n, ring) => n + ring.count, 0) * SAGGAR.rows;
  const saggars = new InstancedMesh(realGeometry(byName.saggar), clay, total);
  const bowls = new InstancedMesh(realGeometry(byName[lite ? 'bowlLite' : 'bowl']), glazeMat, total);
  const m = new Matrix4();
  const tilt = new Matrix4();
  const euler = new Euler();
  const lift = new Matrix4().makeTranslation(0, 0.035, 0);
  const white = new Color();
  const tint = new Color();
  const raw = new Color('#c8a47c');
  const dark = new Color('#9c7a56');
  let seed = 31;
  const rand = () => {
    seed = (seed * 16807) % 2147483647;
    return (seed - 1) / 2147483646;
  };
  let index = 0;
  BUNG_RINGS.forEach((ring, ringIndex) => {
    for (let b = 0; b < ring.count; b++) {
      const angle = (b / ring.count) * Math.PI * 2 + ringIndex * 0.37;
      const bx = Math.cos(angle) * ring.r;
      const bz = Math.sin(angle) * ring.r;
      for (let row = 0; row < SAGGAR.rows; row++) {
        const y = OVEN.floor + row * (SAGGAR.height + SAGGAR.gap);
        tilt.makeRotationFromEuler(euler.set((rand() - 0.5) * 0.02, rand() * Math.PI * 2, (rand() - 0.5) * 0.02));
        m.makeTranslation(bx + (rand() - 0.5) * 0.02, y, bz + (rand() - 0.5) * 0.02).multiply(tilt);
        saggars.setMatrixAt(index, m);
        bowls.setMatrixAt(index, m.clone().multiply(lift));
        const shade = 0.62 + 0.38 * (ringIndex / 3) * (0.75 + 0.25 * smooth(0, SAGGAR.rows, row));
        tint.copy(raw).lerp(dark, rand() * 0.7).multiplyScalar(shade * (0.92 + rand() * 0.12));
        saggars.setColorAt(index, tint);
        bowls.setColorAt(index, white.setScalar(0.9 + rand() * 0.14));
        index++;
      }
    }
  });
  kiln.add(saggars, bowls);
  await pause();

  const sprites = [];
  const glowTex = glowTexture();
  for (let k = 0; k < (lite ? 0 : FIREMOUTHS); k++) {
    const phi = (k / FIREMOUTHS) * Math.PI * 2 + Math.PI / FIREMOUTHS;
    const r = OVEN.outer + FIREMOUTH_DEPTH - 0.08 + 0.25;
    const material = new SpriteMaterial({ map: glowTex, blending: AdditiveBlending, depthWrite: false, transparent: true, clippingPlanes: planes, clipIntersection: true, fog: true });
    const sprite = new Sprite(material);
    sprite.position.set(Math.sin(phi) * r, 0.45, Math.cos(phi) * r);
    sprite.scale.setScalar(1.5);
    kiln.add(sprite);
    sprites.push(sprite);
  }

  const smoke = smokeColumn(lite ? 10 : 22, puffTexture());
  scene.add(smoke);

  const state = { progress: 0, goal: 0, drag: 0, velocity: 0, dragging: false, lastX: 0, visible: true, hidden: false, activeFrames: 0, slow: 0, time: 0 };

  function layout() {
    if (!width || !height) return;
    renderer.setSize(width, height, false);
    camera.aspect = width / height;
    camera.updateProjectionMatrix();
  }
  layout();

  function setGlaze(slug) {
    if (!glazes?.[slug]) return;
    const colors = readGlaze(glazes, slug);
    const u = glazeMat.userData.uniforms;
    u.uBase.value.copy(colors.base);
    u.uPool.value.copy(colors.pool);
    u.uBreak.value.copy(colors.break);
  }

  let fixedProgress = null;

  function frame(now) {
    const t = now / 1000;
    const dt = Math.min(0.05, state.time ? t - state.time : 0.016);
    state.time = t;
    const p = fixedProgress ?? state.goal;
    state.progress += (p - state.progress) * Math.min(1, dt * 6);
    if (!state.dragging) {
      state.drag += state.velocity;
      state.velocity *= Math.pow(0.04, dt);
    }
    const progress = state.progress;
    const cut = smooth(0.22, 0.58, progress) * 0.82;
    kiln.rotation.y = -0.9 + progress * 1.9 + state.drag;

    const fit = camera.aspect < 0.62 ? 0.62 / Math.max(camera.aspect, 0.4) : camera.aspect < 1 ? 0.86 : 1;
    const distance = (47 - 5 * cut) * Math.min(fit, 1.9);
    const elevation = 0.12 + 0.16 * cut;
    target.set(0, 7.6 - 1.4 * cut, 0);
    camera.position.set(0, target.y + Math.sin(elevation) * distance, Math.cos(elevation) * distance);
    camera.lookAt(target);

    const theta = Math.atan2(camera.position.z, camera.position.x) + 0.18;
    planes[0].normal.set(Math.cos(theta + cut + Math.PI / 2), 0, Math.sin(theta + cut + Math.PI / 2));
    planes[1].normal.set(Math.cos(theta - cut - Math.PI / 2), 0, Math.sin(theta - cut - Math.PI / 2));
    const inner = cut * 0.62;
    innerPlanes[0].normal.set(Math.cos(theta + inner + Math.PI / 2), 0, Math.sin(theta + inner + Math.PI / 2));
    innerPlanes[1].normal.set(Math.cos(theta - inner - Math.PI / 2), 0, Math.sin(theta - inner - Math.PI / 2));

    const flicker = 0.75 + 0.15 * Math.sin(t * 9.3) + 0.1 * Math.sin(t * 23.7 + 1.3) + 0.08 * Math.sin(t * 4.1);
    if (glow) glow.emissiveIntensity = 2.4 * flicker;
    fireLight.intensity = (14 + 26 * cut) * flicker;
    mouthLight.intensity = 5 * flicker;
    sprites.forEach((s, i) => {
      s.material.opacity = 0.55 + 0.25 * Math.sin(t * (7 + i) + i);
    });

    smoke.material.uniforms.uTime.value = t;

    renderer.render(scene, camera);
    onFrame?.(dt);

    if (!lite && state.activeFrames > 30) {
      state.slow = state.slow * 0.95 + (dt > 0.024 ? 1 : 0) * 0.05;
      if (state.slow > 0.6 && ratio > 1) {
        ratio = Math.max(1, ratio - 0.25);
        renderer.setPixelRatio(ratio);
        layout();
        state.slow = 0;
      }
    }
  }

  let running = false;
  let lastRender = 0;
  let lastActive = 0;
  const isActive = (now) => {
    const moving = state.dragging || Math.abs(state.velocity) > 0.0004 || Math.abs((fixedProgress ?? state.goal) - state.progress) > 0.0015;
    if (moving) lastActive = now;
    return now - lastActive < 400;
  };
  const loop = (now) => {
    if (!running) return;
    nextFrame(loop);
    if (isActive(now)) {
      if (now - lastRender < activeStep * 1000 - 4) return;
      state.activeFrames++;
    } else {
      state.activeFrames = 0;
      if (now - lastRender < idleStep * 1000) return;
    }
    lastRender = now;
    frame(now);
  };
  let ready = false;
  const start = () => {
    if (!ready || running || state.hidden || !state.visible) return;
    running = true;
    state.time = 0;
    nextFrame(loop);
  };
  const stop = () => {
    running = false;
  };

  await pause();
  if (!lite) scene.environment = skyEnvironment(renderer);
  for (const material of materials.values()) {
    for (const key of ['map', 'normalMap', 'roughnessMap']) {
      if (!material[key] || material[key].userData.uploaded) continue;
      await pause();
      renderer.initTexture(material[key]);
      material[key].userData.uploaded = true;
    }
  }
  await pause();
  const parts = [];
  scene.traverse((o) => {
    if ((o.isMesh || o.isSprite) && o.visible) parts.push(o);
  });
  for (const part of parts) {
    await pause();
    await renderer.compileAsync(part, camera, scene);
  }
  const meshes = [];
  scene.traverse((o) => {
    if (o.isMesh && o.visible) meshes.push(o);
  });
  for (const mesh of meshes) {
    await pause();
    if (mesh.isInstancedMesh) mesh.computeBoundingSphere();
    else if (!mesh.geometry.boundingSphere) mesh.geometry.computeBoundingSphere();
  }
  for (let i = 0; i < meshes.length; i++) {
    await pause();
    meshes.forEach((mesh, j) => {
      mesh.visible = j === i;
    });
    renderer.render(scene, camera);
  }
  meshes.forEach((mesh) => {
    mesh.visible = true;
  });
  await pause();
  ready = true;
  frame(performance.now());

  return {
    renderer,
    scene,
    setGlaze,
    resize(w, h) {
      if (!w || !h || (w === width && h === height)) return;
      width = w;
      height = h;
      layout();
      if (!running) frame(performance.now());
    },
    snap(p) {
      state.goal = state.progress = p;
      frame(performance.now());
    },
    aim(p) {
      state.goal = p;
    },
    setProgress(p) {
      fixedProgress = p;
      state.progress = p ?? state.progress;
      frame(performance.now());
    },
    pointer(kind, x) {
      if (kind === 'down') {
        state.dragging = true;
        state.lastX = x;
      } else if (kind === 'move' && state.dragging) {
        const dx = x - state.lastX;
        state.lastX = x;
        state.drag += dx * 0.009;
        state.velocity = dx * 0.009;
      } else if (kind === 'up') {
        state.dragging = false;
      }
    },
    nudge(dv) {
      state.velocity += dv;
    },
    show(visible, hidden) {
      state.visible = visible;
      state.hidden = hidden;
      if (visible && !hidden) start();
      else stop();
    },
    stats: () => ({ ratio, lite, calls: renderer.info.render.calls, triangles: renderer.info.render.triangles, instances: total }),
  };
}

export function control(kiln, message) {
  if ('width' in message) kiln.resize(message.width, message.height);
  if ('glaze' in message) kiln.setGlaze(message.glaze);
  if ('snap' in message) kiln.snap(message.snap);
  if ('aim' in message) kiln.aim(message.aim);
  if ('fixed' in message) kiln.setProgress(message.fixed);
  if ('pointer' in message) kiln.pointer(message.pointer, message.x);
  if ('nudge' in message) kiln.nudge(message.nudge);
  if ('visible' in message) kiln.show(message.visible, message.hidden);
}
