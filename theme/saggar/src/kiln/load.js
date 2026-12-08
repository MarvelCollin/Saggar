import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { MeshoptDecoder } from 'three/examples/jsm/libs/meshopt_decoder.module.js';

export async function loadModel(url, data) {
  const loader = new GLTFLoader();
  if (typeof document !== 'undefined' && MeshoptDecoder.useWorkers) MeshoptDecoder.useWorkers(2);
  loader.setMeshoptDecoder(MeshoptDecoder);
  const buffer = data ? await data : null;
  if (!buffer) return loader.loadAsync(url);
  const base = url.slice(0, url.lastIndexOf('/') + 1);
  return loader.parseAsync(buffer, base);
}
