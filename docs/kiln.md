# The kiln: how it loads and what it costs

The bottle oven on the home page is a three.js scene built from one GLB. This note records how it is built, what it weighs and how fast it runs, measured on 8 December 2026.

## Approach

1. **One mesh, two weights.** `tools/kiln/bake.mjs` writes `tools/kiln/out/bottle-oven.raw.glb`, then `tools/kiln/compress.mjs` runs gltf-transform `optimize` twice:
   - `bottle-oven.glb` for desktop: Meshopt geometry (level high), AVIF textures at 1024 px, no simplification.
   - `bottle-oven-lite.glb` for phones and low-end machines: the same, with textures at 512 px and the mesh simplified to 30 percent (error 0.003).
2. **Why Meshopt and AVIF, not Draco and KTX2.** The Meshopt decoder is a small module that runs in two workers. Draco needs a 192 KB wasm plus a 58 KB wrapper, and KTX2 needs the Basis transcoder, a 527 KB wasm plus 57 KB. That is more bytes than the textures it saves on a scene this size. AVIF decodes off the main thread through `createImageBitmap`.
3. **Split bundle.** `tools/kiln/build.mjs` builds with esbuild ESM code splitting into `assets/js/kiln/`:
   - `kiln.js` is the scene.
   - `load-*.js` holds GLTFLoader and the Meshopt decoder.
   - `chunk-*.js` is shared three.js.
   The GLB fetch starts at the same time as the module import, and the loader parses the downloaded buffer with `parseAsync`.
4. **When it mounts.** `site.js` mounts the kiln when it comes within 150 percent of a viewport, or at browser idle 2.5 s after `load`, whichever is first. It never mounts with reduced motion, Save-Data or no WebGL; the poster image stays instead. The fetch starts at once, but the module import and every setup step (scene build, texture upload, one shader compile, one bounding sphere, one warm-up draw per task) wait for a 250 ms pause in scrolling and an idle slot, so setup does not compete with a scrolling page.
5. **Lite mode** (width under 900 px, 4 or fewer cores, or 4 GB or less memory):
   - The lite GLB, and no point lights (a brighter emissive kiln interior stands in for them).
   - No fire glow sprites, and 10 smoke puffs instead of 22.
6. **Smoke** is a single instanced billboard drawn in one call. Each puff's life, position, size, spin and fade are worked out in the vertex shader from one time uniform, so the CPU does no per-puff work each frame.
7. **Caching.** `theme/saggar/assets/.htaccess` gzips GLB, JS, CSS and SVG, and sets one year of cache on versioned GLB, JS, CSS and fonts, and one month on images and video.

## Asset sizes

| File | Before | After | Gzip on the wire |
| --- | --- | --- | --- |
| Kiln script | `kiln.js` 649 KB, one file, no gzip | `kiln.js` 15 KB + `load` 72 KB + `chunk` 566 KB | 6.5 + 21 + 143 KB |
| Desktop model | `bottle-oven.glb` 1,476 KB, no gzip | 1,168 KB | 656 KB |
| Phone model | none, phones got the desktop model | `bottle-oven-lite.glb` 502 KB | 399 KB |

A phone now downloads about 570 KB for the kiln instead of about 2,100 KB.

## Frame rate

Measured with a requestAnimationFrame probe while scrolling past the kiln, in Brave on this machine. The approach phase is the scroll toward the kiln; the live phase is the kiln on screen.

| Run | Before | After |
| --- | --- | --- |
| 390 px phone, 4x CPU throttle, cold cache | 47.7 fps on first run, long tasks 229, 215 and 143 ms while the model loaded | 58 fps approach and 58 fps live, longest task 61 ms |
| 1440 desktop, no throttle, cold cache | 59.8 fps | 59 fps approach, 60 fps live, one 98 ms task at idle mount, worst live frame 18 ms |
| 1440 desktop, warm cache | 59.8 fps | 60 fps, worst frame 17 ms, no long tasks |

One cold desktop run measured 52 fps on the approach. Its trace showed a second Saggar window rendering the kiln at the same time. With that window closed, the repeat run measured 59 fps.

## Lighthouse

Lighthouse 12, headless Chrome, home page: desktop performance 100 before and after; mobile 92 before, 93 after (LCP 3.1 s, TBT 70 ms, CLS 0). Product page runs are in `docs/review-2-2026-12-08.md`.

## 4x CPU traces after the scroll gate

Brave, 8 December 2026, on a machine 40 to 50 percent busy with other work, so wall-clock frame times are not clean. Task cost below is main-thread CPU time multiplied by 4.

- 390 px, page settled, then a full scroll down and up: 0 tasks over 50 ms during the scroll. Kiln setup tasks ran before the scroll started.
- 390 px, scrolling from the first moment of load: every kiln setup task ran after the scroll stopped, but the three.js module evaluation and the GLB parse (100 to 500 ms each) still landed inside the scroll window in 2 of 2 runs.
- 1440, same test: 11 tasks over 50 ms in the window across a cold and a warm pass, most in scroll pauses caused by the busy machine.

## Rebuild

```sh
node tools/kiln/bake.mjs
node tools/kiln/build.mjs
```

`bake.mjs` ends by calling `compress.mjs`. `tools/kiln/lab.html` opens the scene on its own; add `?lite` for the phone model.
