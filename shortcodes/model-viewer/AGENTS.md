# `[model_viewer]` shortcode

An interactive 3D model element (glTF / GLB) built on Google's **`<model-viewer>`** web
component. Lives under *Media Elements* in the page builder, beside `[webgl_object]`.

## Why `<model-viewer>` (not the vendored Three.js)

The engine vendors Three.js **r0.149 UMD** for `[webgl_object]`, but r0.149's `examples/js/`
(the UMD `THREE.GLTFLoader` / `THREE.OrbitControls` globals) was **removed upstream at r148** —
only the ESM `examples/jsm/` remains, which needs an import map. Rather than mix an ESM loader
with the UMD `THREE` global, this element vendors the self-contained **`<model-viewer>` UMD
bundle** (`static/js/vendor/model-viewer-umd.min.js`, pinned **3.5.0**). It bundles its own
Three.js internally and owns the render loop, camera/orbit, IBL lighting, ground shadow, poster,
lazy-load, off-screen pausing, embedded-clip playback and AR — so our code stays thin.

## Files (mirrors the `webgl-object` shortcode shape)

- `config.php` — page-builder title/description/tab (`Media Elements`) + `title_template`.
- `options.php` — tabs: **Model** (URL / media pick / alt / poster / height + material-variant
  switcher), **Camera** (orbit, zoom, auto-rotate + speed/delay, starting angle, FOV, pan +
  zoom/orbit limits), **Lighting** (environment IBL, skybox, tone mapping, exposure, ground
  shadow + softness), **Playback & AR** (embedded clips, interaction hint, AR + scale),
  **Hotspots** (an `addable-popup` repeater — per hotspot: label / detail / link / position /
  normal), **Styling** (background + spacing), **Animations** (`sc_get_animation_fields()`),
  **Advanced** (`sc_get_advanced_tab()`).

## Variants & hotspots

- **Material variants** (`variants_show`): the glTF's built-in `KHR_materials_variants` names
  aren't known at build time, so the JS reads `mv.availableVariants` on `load` and renders the
  swatch row (`.fw-model__variants`); clicking sets `mv.variantName`. `variant_default` maps to
  the `variant-name` attribute.
- **Hotspots**: rendered as slotted `<button slot="hotspot-N" data-position data-normal>`
  children of `<model-viewer>` (it positions them). Each needs a 3D **position** (from the
  model-viewer editor). "Fade behind the model" sets `min-hotspot-opacity="0"` (only affects
  hotspots that carry a `data-normal`).
- `static.php` — enqueues the vendored `<model-viewer>` bundle (`google-model-viewer`
  handle), the element CSS and the thin harness JS. mtime cache-busting like `webgl-object`.
  Loads **only on pages that use the shortcode** (opt-in), so the ~900 KB bundle never ships
  to pages without a model.
- `views/view.php` — `sc_model_viewer_render()`: media pick wins over the pasted URL; maps
  options → `<model-viewer>` attributes (booleans = bare presence); wrapper via
  `sc_build_wrapper_attr` (Advanced id/class + animations); height/solid-bg as CSS vars;
  background color resolved with `sc_color_to_css(..., true)` (hex).
- `static/js/model-viewer.js` — thin harness: strips `auto-rotate` under
  `prefers-reduced-motion`, drives the load-progress bar (`progress` event), and flips to the
  poster fallback on `error` / unsupported custom elements.
- `static/css/model-viewer.css` — sizes the element (`--model-h`), solid bg (`--model-bg`),
  progress bar, and the `.is-unsupported` poster fallback.

## Parts (12h): exploded view + glass

- `options.php` tab **Parts**: `explode_mode` (off · scroll · button · open), `explode_scroll` (apart · peak),
  `explode_style` (stack · spread), `explode_axis` (up · side · front), `explode_distance` (10–400 %),
  `explode_parts` (addable-popup rows `{names, level}`), `explode_label` (`before|after`), `explode_fit`,
  `parts_debug`; group glass: `glass_parts`, `glass_tint`, `glass_frost`.
- `view.php` passes them as one `data-parts` JSON on the wrapper (`mode, scroll, style, axis, dist, rows[{n,l}],
  fit, open, close, glass[], tint, frost, debug`). `debug` only for signed-in users.
- JS `initParts()` runs on `load`. `<model-viewer>` has no public node API, so it reaches the three.js scene through
  the element's own `Symbol(scene)` property (`ModelScene`; `._model` is the glTF root) — tied to the pinned 3.5.x
  bundle, re-check when the vendor file is updated. A **part** is a direct child of the model root after skipping
  single wrapper nodes. Offsets are in that node's space; `sc.queueRender()` redraws, `sc.updateShadow()` refreshes
  the ground shadow (throttled). `explode_fit` applies the fully-apart pose, awaits `mv.updateFraming()`, then starts.
- Name matching ignores case, spaces and `_ . - : / [ ]` (the glTF loader rewrites some), accepts a Blender `.001`
  suffix, and a trailing `*` is a prefix match.
- Glass is always see-through + reflections (`transparent`, low opacity, `depthWrite:false`, `transmission = 0`):
  the bundled renderer draws glTF transmission as an opaque white disc.

## Gotchas

- **`.glb` uploads**: WordPress blocks the `model/gltf-binary` mime by default, so the **Model
  URL** text field is the primary source; the media picker is the fallback for sites that
  allow the mime.
- **Source precedence**: `model_file` (media) wins over `model_url` (text); no `src` → renders
  nothing (empty string).
- The tag is auto-derived from the folder name: `model-viewer` → **`[model_viewer]`**.

## Draco models (12i, 1.5.86)

`static.php` adds an inline script right after the vendored `<model-viewer>` bundle that sets
`ModelViewerElement.dracoDecoderLocation` to `static/js/vendor/draco/` (draco_wasm_wrapper.js + draco_decoder.wasm, the
glTF build from three.js, Apache-2.0). The decoder is fetched only when a model is Draco-compressed, and never from
Google's CDN (model-viewer's default). Filter `fw_shortcode_model_viewer_draco_location` (a folder URL ending in `/`;
empty string = leave model-viewer's default). It must run before any model loads, hence `wp_add_inline_script( …,
'after' )` on the bundle's handle, not code in `model-viewer.js`. Meshopt and KTX2 still use the bundle's default CDN
locations (nothing we export uses them). The AI Dev Kit's `blender glb` writes Draco + WebP GLBs that keep every
object's name for the Parts tab.

