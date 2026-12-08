const workerUrl = () => new URL(`./worker.js${new URL(import.meta.url).search}`, import.meta.url);

function scrollClock() {
  let last = 0;
  window.addEventListener('scroll', () => (last = performance.now()), { passive: true });
  const quiet = () => performance.now() - last;
  const pause = () =>
    new Promise((resolve) => {
      const go = () => {
        const wait = 250 - quiet();
        if (wait > 0) setTimeout(go, wait + 10);
        else if ('requestIdleCallback' in window) requestIdleCallback(() => resolve(), { timeout: 400 });
        else setTimeout(resolve, 0);
      };
      go();
    });
  return { quiet, pause };
}

function addCanvas(stage) {
  const canvas = document.createElement('canvas');
  canvas.className = 'kiln3d__canvas';
  canvas.setAttribute('role', 'img');
  canvas.setAttribute('tabindex', '0');
  stage.appendChild(canvas);
  return canvas;
}

function inWorker(canvas, init) {
  return new Promise((resolve, reject) => {
    const worker = new Worker(workerUrl(), { type: 'module' });
    const fail = (reason) => {
      worker.terminate();
      reject(new Error(reason));
    };
    worker.onmessage = ({ data }) => (data.type === 'ready' ? resolve({ send: (message) => worker.postMessage(message) }) : fail(data.reason));
    worker.onerror = () => fail('worker did not start');
    const offscreen = canvas.transferControlToOffscreen();
    worker.postMessage({ type: 'init', canvas: offscreen, ...init }, [offscreen]);
  });
}

async function inPage(canvas, init, clock) {
  const modelData = fetch(init.model)
    .then((response) => (response.ok ? response.arrayBuffer() : null))
    .catch(() => null);
  await clock.pause();
  const { buildKiln, control } = await import('./scene.js');
  const kiln = await buildKiln(canvas, { ...init, modelData, pause: clock.pause });
  return { send: (message) => control(kiln, message), kiln };
}

export async function mountKiln(figure, options) {
  const { glazes, glaze = 'celadon', lite = false, capture = false, onFrame } = options;
  const stage = figure.querySelector('[data-kiln-stage]') || figure;
  const clock = scrollClock();
  const init = {
    model: new URL(options.model, location.href).href,
    glazes,
    glaze,
    lite,
    capture,
    ratio: Math.min(window.devicePixelRatio || 1, lite ? 1 : 1.5),
    width: capture ? stage.clientWidth : 1,
    height: capture ? stage.clientHeight : 1,
  };
  let canvas = addCanvas(stage);
  let link = null;
  if (!capture && !onFrame && 'transferControlToOffscreen' in canvas && typeof Worker === 'function') {
    link = await inWorker(canvas, init).catch(() => null);
    if (!link) {
      canvas.remove();
      canvas = addCanvas(stage);
    }
  }
  if (!link) link = await inPage(canvas, { ...init, onFrame }, clock);
  performance.mark('kiln:built');
  await clock.pause();
  performance.mark('kiln:ready');
  const { send } = link;

  const poster = figure.querySelector('.kiln3d__poster img');
  const subject = poster?.getAttribute('alt') || 'A Longton bottle oven cut open to show the saggars stacked inside';
  let current = glaze;
  const glazeName = (slug) => (glazes?.[slug]?.name || slug).toLowerCase();
  const describe = () => canvas.setAttribute('aria-label', `${subject}, the ware inside glazed ${glazeName(current)}`);
  describe();

  const box = { top: 0, height: 1, view: 1 };
  const measure = () => {
    const rect = figure.getBoundingClientRect();
    box.top = rect.top + window.scrollY;
    box.height = rect.height;
    box.view = window.innerHeight;
    return rect;
  };
  const progress = () => Math.min(1, Math.max(0, (box.view - (box.top - window.scrollY)) / (box.view + box.height)));
  const first = measure();
  let visible = first.bottom > 0 && first.top < box.view;
  let aimed = progress();
  let live = false;
  const showState = () => send({ visible: visible && live, hidden: document.hidden });
  send({ width: stage.clientWidth, height: stage.clientHeight, glaze: current });

  const aim = () => {
    const p = progress();
    if (Math.abs(p - aimed) < 0.0002) return;
    aimed = p;
    send({ aim: p });
  };
  const relayout = () => {
    measure();
    aim();
  };
  window.addEventListener('scroll', aim, { passive: true });
  window.addEventListener('resize', relayout, { passive: true });
  new ResizeObserver(relayout).observe(document.body);
  new ResizeObserver(() => send({ width: stage.clientWidth, height: stage.clientHeight })).observe(stage);
  new IntersectionObserver((entries) => {
    visible = entries.some((entry) => entry.isIntersecting);
    if (visible) relayout();
    showState();
  }).observe(figure);
  document.addEventListener('visibilitychange', showState);

  let dragging = false;
  canvas.addEventListener('pointerdown', (event) => {
    dragging = true;
    canvas.setPointerCapture(event.pointerId);
    send({ pointer: 'down', x: event.clientX });
  });
  canvas.addEventListener('pointermove', (event) => dragging && send({ pointer: 'move', x: event.clientX }));
  const release = () => {
    dragging = false;
    send({ pointer: 'up' });
  };
  canvas.addEventListener('pointerup', release);
  canvas.addEventListener('pointercancel', release);
  canvas.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowLeft') send({ nudge: -0.06 });
    if (event.key === 'ArrowRight') send({ nudge: 0.06 });
  });

  const reveal = () => {
    const wait = visible ? 200 - clock.quiet() : 0;
    if (wait > 0) {
      setTimeout(reveal, wait + 10);
      return;
    }
    measure();
    aimed = progress();
    live = true;
    send({ snap: aimed });
    showState();
    performance.mark('kiln:live');
    figure.classList.add('is-live');
  };
  reveal();

  return {
    setGlaze(slug) {
      if (!glazes?.[slug] || slug === current) return;
      current = slug;
      figure.querySelectorAll('[data-kiln-glaze]').forEach((el) => {
        el.textContent = glazeName(slug);
      });
      describe();
      send({ glaze: slug });
    },
    setProgress: (p) => send({ fixed: p }),
    stats: () => link.kiln?.stats(),
  };
}
