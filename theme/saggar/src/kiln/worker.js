import { buildKiln, control } from './scene.js';

let kiln = null;

self.onmessage = async ({ data }) => {
  if (data.type !== 'init') {
    if (kiln) control(kiln, data);
    return;
  }
  try {
    const modelData = fetch(data.model)
      .then((response) => (response.ok ? response.arrayBuffer() : null))
      .catch(() => null);
    kiln = await buildKiln(data.canvas, { ...data, modelData });
    self.postMessage({ type: 'ready' });
  } catch (error) {
    self.postMessage({ type: 'failed', reason: String(error?.message || error) });
  }
};
