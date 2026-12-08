# How award-level sites build their 3D

Measured on 8 December 2026 by loading each home page once in Brave and reading the network entries and `window.__THREE__`. No crawling.

| Site | Engine | Geometry | Textures and lighting | Notes |
| --- | --- | --- | --- | --- |
| Igloo Inc, igloo.inc (Awwwards Site of the Year 2024) | Three.js r165 | Draco `.drc` files (igloo 217 KB) | KTX2 via the Basis transcoder; maps named `*_color.ktx2` carry the lighting baked in Blender, plus normal and roughness KTX2 for the hero cubes | One 413 KB app bundle; everything else streams in after first paint |
| Oryzo, oryzo.ai (Lusion, 2025 product showcase) | Three.js r178 "modified by Lusion" | Their own `.buf` binary geometry, 66 to 520 KB per object | WebP and AVIF maps (2.5 MB total), a 475 KB `.sog` gaussian splat, Rive for 2D UI motion | A product page built around one object turned by scroll |
| Lusion, lusion.co | Three.js r158 | Own `.buf` geometry | EXR matcap for lighting, MP4 reel as a video texture | Lighting comes from a matcap, not from live lights |
| Messenger, messenger.abeto.co (Site of the Day) | Three.js r180 | Draco `.drc` (planet 329 KB) | KTX2 noise textures and a KTX2 LUT for colour grading; stylised real-time shading | Basis transcoder WASM 227 KB, loaded on demand |
| Bruno Simon, bruno-simon.com (2025) | Three.js r187 | Draco-compressed GLB | KTX2 textures; the earlier version is the reference case for lighting baked in Blender | Draco and Basis decoders load only when the scene starts |

## What they share

1. Three.js with a custom build, not a scene editor export.
2. Compressed geometry (Draco, Meshopt or their own binary format) and GPU texture compression (KTX2) or WebP and AVIF.
3. Lighting that costs nothing at run time: baked into colour maps, or a matcap, or a LUT grade. Live lights are kept for small effects.
4. A tiny real-time layer on top: glow, particles, noise.
5. The heavy part loads after the page is usable, and the decoders load only when needed.

## What we chose for the Saggar kiln

A modelled GLB with baked lighting, compressed geometry and textures, and a small real-time layer. There is no Blender on this machine, so the model is built in code and baked offline in a headless browser:

- **Model:** the bottle oven is built from lathe profiles. It has a hovel with walls of real thickness, iron hoops, two arched doorways, the inner oven with its crown and eight firemouths, one fireclay saggar and one bowl. A build script exports it to `bottle-oven.glb`.
- **Bake:** ambient occlusion and sky light are baked into vertex colours on the GPU from 96 directions, with soot streaks on top. The bake runs once at build time, never in the visitor's browser.
- **Compression:** gltf-transform applies Meshopt to the geometry and WebP to the procedural brick albedo, normal and roughness maps. KTX2 needs the `toktx` binary, which is not installed. WebP is the fallback Oryzo also uses.
- **Real time:**
  - one warm sun with a soft shadow on desktop and none on phones;
  - flickering firemouth glow and a point light inside the oven;
  - smoke sprites from the chimney;
  - a clipping wedge that opens the cutaway, with solid cut faces;
  - 576 instanced saggars and bowls, with the bowls taking the glaze chosen in the tiles.
- **Loading:** one tree-shaken ES module bundled with esbuild, so Three.js is vendored and no CDN is used. It loads only when the section comes within 800px of the viewport. A WebP poster rendered from the same scene shows first, and also when WebGL is missing or reduced motion is on.
- **Motion:** scroll progress turns the oven and opens the cut. A horizontal drag adds a turn with inertia, and vertical touch still scrolls the page. Like Oryzo, no GSAP or Lenis, since a single scroll value is enough.
