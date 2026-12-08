import puppeteer from 'puppeteer-core';

const base = process.env.SITE_URL || 'http://localhost:8091/';
const runs = Number(process.env.RUNS || 3);
const throttle = Number(process.env.CPU || 4);
const only = process.env.ONLY;
const devices = [
  { name: 'desktop', width: 1440, height: 900, scale: 1, mobile: false, source: 'mouse' },
  { name: 'phone', width: 390, height: 844, scale: 3, mobile: true, source: 'touch' },
].filter((d) => !only || d.name === only);

const probe = () => {
  window.__probe = { loaf: [], frames: [], scrollStart: 0, scrollEnd: 0, marks: [] };
  const p = window.__probe;
  try {
    new PerformanceObserver((list) => {
      for (const e of list.getEntries()) {
        p.loaf.push({
          start: e.startTime,
          duration: e.duration,
          blocking: e.blockingDuration,
          render: e.renderStart ? Math.round(e.startTime + e.duration - e.renderStart) : 0,
          layout: e.styleAndLayoutStart ? Math.round(e.startTime + e.duration - e.styleAndLayoutStart) : 0,
          scripts: (e.scripts || []).map((s) => ({ src: (s.sourceURL || '').split('/').pop().split('?')[0], fn: s.sourceFunctionName, invoker: s.invoker, duration: Math.round(s.duration) })),
        });
      }
    }).observe({ type: 'long-animation-frame', buffered: true });
  } catch {}
  document.fonts.addEventListener('loadingdone', (e) => p.marks.push(['fonts ' + e.fontfaces.map((f) => f.family).join('+'), Math.round(performance.now())]));
  new PerformanceObserver((list) => list.getEntries().forEach((e) => p.marks.push(['lcp ' + (e.url || '').split('/').pop(), Math.round(e.startTime)]))).observe({ type: 'largest-contentful-paint', buffered: true });
  let last = 0;
  const tick = (now) => {
    if (last) p.frames.push([now, now - last]);
    last = now;
    requestAnimationFrame(tick);
  };
  requestAnimationFrame(tick);
};

const browser = await puppeteer.launch({
  executablePath: process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',
  headless: 'new',
  args: ['--use-angle=d3d11', '--enable-gpu', '--ignore-gpu-blocklist', '--enable-features=LongAnimationFrameTiming'],
});

const results = [];
for (const device of devices) {
  for (let run = 1; run <= runs; run++) {
    const context = await browser.createBrowserContext();
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', (e) => errors.push(e.message));
    page.on('console', (m) => m.type() === 'error' && errors.push(m.text()));
    const workers = [];
    page.on('workercreated', (w) => workers.push(w.url().split('/').pop().split('?')[0]));
    await page.setViewport({ width: device.width, height: device.height, deviceScaleFactor: device.scale, isMobile: device.mobile, hasTouch: device.mobile });
    const cdp = await page.createCDPSession();
    await cdp.send('Network.enable');
    await cdp.send('Network.setCacheDisabled', { cacheDisabled: true });
    await cdp.send('Emulation.setCPUThrottlingRate', { rate: throttle });
    await page.evaluateOnNewDocument(probe);
    if (process.env.NOKILN) {
      await page.setRequestInterception(true);
      page.on('request', (req) => (req.url().includes('/assets/js/kiln/') ? req.abort() : req.continue()));
    }
    const navigated = page.goto(base, { waitUntil: 'load', timeout: 120000 });
    await page.waitForFunction(() => performance.getEntriesByType('paint').some((e) => e.name === 'first-contentful-paint'), { polling: 'raf', timeout: 60000 });
    const geometry = await page.evaluate(() => {
      window.__probe.scrollStart = performance.now();
      const kiln = document.querySelector('[data-kiln]').getBoundingClientRect();
      return { kilnBottom: kiln.bottom + scrollY, view: innerHeight };
    });
    const down = Math.round(geometry.kilnBottom);
    const swing = Math.round(geometry.view * 1.6);
    const gesture = (distance, speed) =>
      cdp.send('Input.synthesizeScrollGesture', {
        x: Math.round(device.width / 2),
        y: Math.round(device.height * 0.6),
        yDistance: -distance,
        speed,
        gestureSourceType: device.source,
        preventFling: true,
      });
    const started = Date.now();
    await gesture(down, Math.max(700, Math.round(down / 5)));
    while (Date.now() - started < 14000) {
      await gesture(-swing, 900);
      await gesture(swing, 900);
    }
    await page.evaluate(() => (window.__probe.scrollEnd = performance.now()));
    await navigated.catch(() => null);
    await new Promise((r) => setTimeout(r, 2500));
    const data = await page.evaluate(() => {
      const p = window.__probe;
      const inWindow = (t) => t >= p.scrollStart && t <= p.scrollEnd;
      const loaf = p.loaf.filter((e) => inWindow(e.start) || inWindow(e.start + e.duration));
      const frames = p.frames.filter(([t]) => inWindow(t)).map(([, d]) => d);
      const sorted = [...frames].sort((a, b) => a - b);
      const marks = p.marks.concat(performance.getEntriesByType('mark').filter((m) => m.name.startsWith('kiln')).map((m) => [m.name, Math.round(m.startTime)]));
      return {
        windowMs: Math.round(p.scrollEnd - p.scrollStart),
        scrollStart: Math.round(p.scrollStart),
        frames: frames.length,
        over50: frames.filter((d) => d > 50).length,
        over34: frames.filter((d) => d > 34).length,
        p95: Math.round(sorted[Math.floor(sorted.length * 0.95)] || 0),
        max: Math.round(sorted[sorted.length - 1] || 0),
        loaf: loaf.map((e) => ({ start: Math.round(e.start), duration: Math.round(e.duration), blocking: Math.round(e.blocking), render: e.render, layout: e.layout, scripts: e.scripts.slice(0, 3) })),
        live: document.querySelector('[data-kiln]').classList.contains('is-live'),
        marks,
      };
    });
    results.push({ device: device.name, run, ...data, workers, errors });
    console.log(JSON.stringify({ device: device.name, run, ...data, workers, errors }));
    await context.close();
  }
}
await browser.close();
