# Animation Engine — module authoring guide

Read this **before** creating or editing an engine module. It captures the conventions that keep
every module (and its picker swatches) consistent, so we stop re-solving the same issues.

> **Before building anything new, check [`../CATALOG.md`](../CATALOG.md)** — the inventory of every
> module, style/effect, and shortcode that already exists. A new module/effect/shortcode must be
> genuinely **distinct** from what's there; if a request maps onto an existing module, extend that
> module's style list instead of creating a parallel one.

A "module" adds one effect to the per-element **Animations** tab (via the `animation-stack`
"Add Animation" inserter). Reference modules: **`hover`** (per-element, the canonical multi-style
picker) and **`scroll-loop`** / **`sticky-stack`** (Section and Flexbox).

---

## 1. Picker swatch design (the #1 source of drift — get this exact)

Each choice in a module's popover image-picker is an **SVG swatch**. Match the Hover module exactly:

- **`viewBox="0 0 132 96"`** — landscape. (NOT square. NOT 120×120.)
- **No background rect.** The swatch is transparent; the tile provides its own surface. Do **not**
  bake a pale `#f2f7ff`/`#eef2ff` fill behind the motif.
- **Motif in the top ~62px** (roughly `y` 8–66), centered around `(66, 34)`.
- **Bake the label** into the SVG at the bottom — there is no separate HTML caption:
  ```xml
  <text x="66" y="86" text-anchor="middle"
        font-family="-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif"
        font-size="15" font-weight="600" fill="#475569">Label</text>
  ```
- **Escape XML in the label** — a raw `&` (e.g. "Scale & Fade") makes the SVG invalid → a broken-image
  tile. Use `&amp;`, `&lt;`, `&gt;`.
- **Flat blue palette:** primary `#2f74e6`, mid `#7aa9ee`, light `#bcd3f7`, muted/"off" stroke
  `#c3ccd8`, label text `#475569`. Flat shapes, no gradients/shadows.
- **The "off" / "none" swatch** = a muted card outline + a diagonal slash (see any module's `off.svg`).

### Tile config in PHP (heights)
```php
$tile = function ( $file, $label ) use ( $base ) {
    return array(
        'small' => array( 'src' => $base . '/' . $file . '.svg', 'height' => 66 ),
        'large' => array( 'src' => $base . '/' . $file . '.svg', 'height' => 132 ),
        'label' => $label, // still set it — used for the popover trigger summary + a11y
    );
};
```

### Do NOT add a per-module `admin_head` tile-size override
The global multi-picker CSS
(`framework/includes/option-types/multi-picker/static/css/multi-picker.css`) already bumps tiles to
72px in the **large** modal and Theme Settings. A per-module override forcing 96/117px makes tiles
bigger (fewer per row) **and** breaks the baked-label layout. (The old per-module overrides in
`marquee`/`scroll-progress`/`physics` have since been removed — none remain in the engine.) Do not
add one to a new module.

### 5 tiles per row is a MEDIUM `popup_size` thing
The Section/element edit modal is **medium** `popup_size`, where the 66px landscape tiles fall 5 per
row. Larger `popup_size` fits fewer — that is expected, don't fight it.

### Multi-style modules
For a module with several styles (see `sticky-stack`, 11 styles): one **shared options group**
mapped onto every style key, plus a single **"Intensity"** slider (0–1) that the JS maps to each
style's magnitude (scale / dim / blur / tilt° / fan spread / …). One swatch per style; the baked
label is the style name.

---

## 1b. Your module's options are rendered on EVERY element modal ⚠

Each module contributes a card to the Animations tab via `sc_animation_fields`, and that tab is part
of **every** shortcode's options. So a module's option set is rendered every time anyone opens any
element — not just when someone uses your animation.

That made the Animations tab the single most expensive thing in the admin: **6,261 KB and ~840 ms**
per modal, ~95% of it markup for effects nobody had selected.

It is now **1,679 KB / ~60 ms**, because the animation-stack container sets `lazy_choices` on every
card, so a `multi-picker`'s unselected choices ship their schema and render on demand. **You get that
for free** — a normal module card needs no extra work.

What you still owe:

- **Keep per-effect options inside the picker's `choices`**, so they ride the lazy path. Options
  hoisted to the card's top level render eagerly for everyone, whether or not the effect is chosen.
- **Don't inline large data** (long `choices` arrays with base64 previews, big JSON blobs in
  attributes) — that is shipped on every modal open regardless of laziness.
- **Measure after adding a module.** The whole tab should stay near 1,700 KB:

  ```php
  $sc = fw_ext( 'shortcodes' )->get_shortcode( 'accordion' );
  $v  = fw_get_variables_from_file( $sc->locate_path( '/options.php' ), array( 'options' => array() ) );
  $t = microtime( true );
  $html = fw()->backend->render_options( array( 'tab_animation' => $v['options']['tab_animation'] ), array() );
  printf( "%.1f ms  %.1f KB\n", ( microtime( true ) - $t ) * 1000, strlen( $html ) / 1024 );
  ```

  A jump of a few hundred KB from one new module means something is rendering eagerly — check that
  your effect options live under `choices`.

Background and the safety rules (especially **never defer a whole field**) are in
`framework/includes/option-types/AUTHORING.md` → *"Don't render what the save path won't read"*.

## 2. Module PHP structure

```php
// upw_<mod>_enabled(): reads fw_get_db_settings_option('animation_<mod>')['enable'], DEFAULT 'yes'.
// Assets load on demand via the shared loader (see §6) — record each used style with
// upw_anim_use_asset( '<mod>', $style ) in the wrapper filter; do NOT hand-roll a wp_footer enqueue.

// FIELD — a popover multi-picker, picker id `mode`, with anim_meta for the inserter:
$fields['<mod>'] = array(
    'type' => 'multi-picker', 'popover' => true,
    'label' => __( 'Nice Name', 'fw' ), 'desc' => __( '…', 'fw' ), 'help' => __( '…', 'fw' ),
    'show_borders' => false,
    'value' => array( 'mode' => 'off' ),
    'anim_meta' => array( 'category' => __( 'Scroll', 'fw' ) ), // Entrance|Scroll|Pointer|Physics|Motion|Text
    'picker' => array( 'mode' => array( 'type' => 'image-picker', 'label' => false, 'value' => 'off', 'choices' => $tiles ) ),
    'choices' => $reveal_groups,
);
```

- **Per-element module** → append the field on the **`sc_animation_fields`** filter (like `hover`).
- **Section / Flexbox module** → hook **`fw_shortcode_get_options`** (`in_array( $tag, upw_anim_layout_tags(), true )`;
  in JS find the columns or items with `window.upwHostItems( host )`) and inject the
  field **inside the organizer**, not beside it:
  `$options['tab_animation']['options']['animation_stack']['options']` (see `scroll-loop` /
  `sticky-stack`). A fallback appends flat if the container isn't present.
- **Wrapper** — on `sc_build_wrapper_attr`, if the mode is active: add classes + `data-*` attrs and
  call **`upw_anim_use_asset( '<mod>', $style )`** for each style emitted (this is what triggers the
  on-demand enqueue — see §6). Force a wrapper via `sc_needs_wrapper`.
- **Assets** — do **NOT** write a `wp_footer` enqueue. Register the module's per-style asset layout
  once with the shared loader (§6); it enqueues only the used styles' partials.
- **Register** the module in `class-fw-extension-animation-engine.php` `_init()` (`require_once`).

### Inserter tile icon (shortcodes ext)
The inserter tile (not the swatch) uses a flat-blue **line icon** keyed by the field id. Add one to
`FW_Container_Type_Animation_Stack::icon_svg()` in
`shortcodes/includes/container-types/animation-stack/class-fw-container-type-animation-stack.php`
(24×24, `stroke="currentColor"`, no fill). Falls back to a generic glyph if omitted.

### Splitting a large module (REQUIRED once a module `.php` passes ~250 lines)
Keep `<mod>.php` as a **thin entry** the engine still `require_once`s, and move the parts into an
`includes/` subfolder. Reference: **`cursor`** (`cursor.php` = ~30 lines →
`includes/cursor-{helpers,settings,enqueue}.php`).

```php
// modules/<mod>/<mod>.php  (entry)
if ( ! defined( 'FW' ) ) { die( 'Forbidden' ); }
if ( ! defined( 'UPW_<MOD>_DIR' ) ) { define( 'UPW_<MOD>_DIR', __DIR__ ); }
require_once __DIR__ . '/includes/<mod>-helpers.php';    // FIRST — settings + enqueue call it
require_once __DIR__ . '/includes/<mod>-settings.php';   // the upw_anim_engine_module_tabs / sc_animation_fields filter
require_once __DIR__ . '/includes/<mod>-enqueue.php';    // the wp_enqueue_scripts / wp_footer handler
```

Caveats — all real, all bit us or would:
- **`__DIR__` is the trap.** Static-asset paths built with `__DIR__` (e.g. `filemtime( __DIR__ . '/static/...' )`
  for cache-busting) BREAK when the code moves into `includes/` — `__DIR__` now points at `includes/`.
  Use the module-root constant **`UPW_<MOD>_DIR`** (or `dirname( __DIR__ )`) in the moved files. URLs via
  `$ext->get_declared_URI('/modules/<mod>/…')` are absolute and are fine.
- **Load order:** require `helpers` first; the `add_filter`/`add_action` registrations can be in any order
  (they fire later).
- Every sub-file keeps the `if ( ! defined( 'FW' ) ) die;` top guard and the `if ( ! function_exists() ) : … endif;`
  wrappers (partial-upgrade double-load safety).
- It's a **pure move** (no behavior change) — verify after: the sub-tab still registers, and assets still enqueue
  with a real mtime cache-bust (the `__DIR__` fix). Mirror with `cp -r` the whole module folder (new files).

---

## 3. Do NOT add a Theme Settings enable tab

The **"Add Animation" inserter is the control surface**, and every module's assets already load only
on pages that use them — so a global enable/disable UI is redundant. **Do not register an
`upw_anim_engine_module_tabs` tab** for a new module. Keep `upw_<mod>_enabled()` (default `yes`) as a
programmatic choke point only; the runtime never needs a UI to flip it. The removed "Effects" tab
lived in `includes/effects-control.php` — that file now just strips any stray enable-only tabs.
Full-config site-wide tabs (Cursor, Page Transitions, Scroll Progress, Engine) are separate and DO
keep their tabs.

---

## 3b. Multi-instance (stackable) modules — opt in ONLY when the runtime can layer

A module can set **`anim_meta['multi'] => true`** to be added to one element MORE THAN once (its
inserter tile stays available; each Add drops a new card). Mechanically it's free: the container /
`sc_get_animation_fields()` pre-declare N slots per multi module (`<key>`, `<key>__2 … __N`), each
persisting under its own key, and the container groups the slots under one tile.

**But only opt in when the module's front-end can actually apply several instances at once.** That
means the module's `sc_build_wrapper_attr` handler AND its runtime must **loop over every instance**
(base + `<key>__N`) — see **`hover`** (the reference): `upw_hover_instances()` collects them, the
wrapper emits a combined class list + a space-joined `data-hover`, and `hover.js` splits that list
and wires each effect.

Do **NOT** set `multi` on a module whose effects fight over the same property or rebuild the same
DOM — two of them on one element would clobber each other. As of now the ONLY multi-enabled module is
**Hover** (its effects are independent CSS/JS decorations). Everything else is one-per-element by
nature (Entrance/Scroll/Physics/Marquee/Scroll-Reveal/Flip = one transform or clip per element;
Parallax = one depth role; the Section-level modules target the whole section). Text Effect *could*
stack but would need a runtime rewrite (its effects rebuild the text into per-char spans), so it is
deliberately left single. When in doubt: leave it single.

---

## 3c. On-demand, per-style assets (REQUIRED — the anti-bloat contract)

**A style's CSS/JS ships ONLY on a page that actually uses that style — never a per-module bundle.**
With hundreds of styles across modules this is the difference between a clean product and bloatware.
A page that uses one effect must load *one* effect's CSS (and zero JS if that effect is CSS-only).
The shared loader (`includes/asset-loader.php`) makes this automatic — **`hover` is the canonical
reference.** Never enqueue a single `<mod>.css` / `<mod>.js` bundle.

**File layout** (per module):
- `static/css/effects/<style>.css` — one small partial per style (its rules **and** its own
  `@media (prefers-reduced-motion: reduce)` block). Keep each `@keyframes` name unique to that file
  (two partials that ship the same keyframe name on one page collide — this bit the `shine` vs.
  `image_reveal` sweep; the fix was renaming one to `sc-hover-img-shine`).
- `static/js/effects/<style>.js` — **only** for styles that need JS. Each registers itself:
  `(window.upw<Mod>Fx = window.upw<Mod>Fx || {}).<style> = { pointer:bool, reduceSkip:bool, run:function(el,cfg){…} }`.
- `static/js/<mod>-core.js` — the dispatcher: reads `[data-<abbr>]`, looks up each listed style in the
  registry, applies the shared gating (`reduceSkip`→reduced-motion, `pointer`→touch/mobile), calls
  `run`. CSS-only styles have no registry entry and are simply skipped.

**Register once** (at module load, guarded by `function_exists( 'upw_anim_register_assets' )`):
```php
upw_anim_register_assets( '<mod>', array(
    'path'      => __DIR__,
    'uri'       => $ext->get_declared_URI( '/modules/<mod>' ),
    'ver'       => $ext->manifest->get_version(),
    'css_dir'   => 'static/css/effects',
    'js_dir'    => 'static/js/effects',
    'base_js'   => 'static/js/<mod>-core.js',           // '' if the module is CSS-only
    'js_styles' => array( 'magnetic', 'tilt', … ),      // ONLY styles that ship a JS partial
    'js_cfg'    => function () { return 'window.upw<Mod>Cfg=' . wp_json_encode( array(
        'reducedMotion' => …, 'disableMobile' => …,     // upw_anim_engine_setting(...)
    ) ) . ';'; },
) );
```
Then in the wrapper filter call `upw_anim_use_asset( '<mod>', $style )` per emitted style. The loader's
single `wp_footer` pass enqueues `base_css` (if any) + each used `<style>.css`, and — only when a
used style is in `js_styles` — loads that style's JS partial(s) followed by `<mod>-core.js` (which
depends on them, so it inits after they register). **A page using only CSS styles loads no JS.**
Per-style files are independently cacheable; the asset-optimizer extension can concatenate them.

> Migrating an existing bundle module: split its `.css`/`.js` into the layout above, delete the old
> `<mod>.css`/`<mod>.js` bundles (and prune them from the four xampp mirrors — `cp -r` won't remove
> files that no longer exist in source), and replace the `upw_<mod>_flag()`/`wp_footer` enqueue with
> the registration + `upw_anim_use_asset` calls.

---

## 3d. Continuous animation loops — use the shared frame scheduler (REQUIRED)

**Never start your own `requestAnimationFrame` loop for a CONTINUOUS animation.** The engine ships
one shared scheduler — **`window.upwAnimRaf`** (`static/js/upw-raf.js`) — that drives every
subscribed animation from a *single* rAF loop and, crucially, **pauses the whole loop while the tab
is hidden** (`visibilitychange`), so background tabs cost zero CPU. Rolling your own `(function
loop(){ …; requestAnimationFrame(loop); })()` keeps burning CPU in a backgrounded tab and adds
another independent rAF — exactly the waste this removes.

API: `window.upwAnimRaf.add(fn)` / `.remove(fn)` — `fn` receives the rAF timestamp; **return `false`
from `fn` to auto-unsubscribe** (one-shot / self-terminating animations). A callback that throws is
auto-removed (one broken effect can't kill the loop).

Wiring:
- **Loader modules:** set **`'needs_raf' => true`** in `upw_anim_register_assets(...)`. The loader
  then enqueues `upw-anim-raf` as a dependency of your core/partials, so `window.upwAnimRaf` is
  defined before your JS runs. In your core: `var RAF = window.upwAnimRaf; …; RAF.add(fn);`.
- **Site-wide modules** (own `wp_enqueue_scripts`): add the scheduler as a script dep —
  `array( upw_anim_raf_handle() )` (see cursor.php).
- **Scroll-driven modules ALSO ride `upwAnimRaf` (Phase 0 "one scroll clock").** The scroll-scrub
  modules — `scroll-color-shift`, `sticky-stack`, `horizontal-scroll`, `scrollytelling`, and the
  `image-sequence` shortcode — subscribe a per-frame reader to `window.upwAnimRaf` instead of a private
  `scroll`-listener rAF throttle, so they share ONE ordered tick, pause in background tabs, and stay
  frame-synced with the site-wide **Smooth Scroll** (Lenis). Keep them cheap when idle with a
  scroll-changed guard, and self-clean by returning `false` when the section leaves the DOM:
  `var lastY=-1; function frame(){ if(!document.documentElement.contains(sec)){return false;} var y=window.pageYOffset||document.documentElement.scrollTop||0; if(y===lastY){return;} lastY=y; …; }`.
  Pointer/drag interactions (horizontal-scroll `drag`) and continuous easing loops (horizontal-scroll
  `skew`) stay as they are. Reference migrations: `scroll-color-shift` (smallest), `sticky-stack`,
  `scrollytelling`. Continuous loops: physics-core (the model), backgrounds-core `loop()`, cursor's loops.
- **User-facing:** the "pauses in background tabs / never wastes CPU" benefit is surfaced in every
  module's help text via `upw_perf_note()` — keep using it.

---

## 3e. Shared runtime helpers (`window.upw*`) — use them, don't re-roll (REQUIRED)

`static/js/upw-raf.js` also exposes small shared helpers every scroll/animation module should call
instead of re-testing `matchMedia` or re-deriving scroll math. They're available wherever
`window.upwAnimRaf` is (loader modules: `'needs_raf' => true`; site-wide: `upw_anim_raf_handle()` dep),
each defined idempotently and combined with the module's own PHP-injected `cfg` flag:

- **`window.upwReduceMotion()`** → true when the visitor asked to reduce motion. Combine with your
  respect flag: `if (cfg.reducedMotion !== false && window.upwReduceMotion()) return;`.
- **`window.upwIsMobile()`** → true on a small screen (`max-width: 767px`). Combine with the setting:
  `if (cfg.disableMobile && window.upwIsMobile()) return;`.
- **`window.upwScrollProgress(el, opts)`** → one 0..1 scroll-progress formula. `opts.pin === true` →
  progress through a pinned stretch (`opts.stageH` default vh; `opts.align` `'top'` (default) |
  `'center'` | a px offset); default → pass-through (0 as `el` enters from the bottom, 1 as it clears
  the top). Guard `typeof window.upwScrollProgress === 'function'` and keep a local fallback.

The PHP side still injects `reducedMotion` / `disableMobile` into the module `cfg`
(from `upw_anim_engine_setting(...)`) — the JS just reads the *current* media state through the shared
helper rather than each module re-writing the same `matchMedia` query.

---

## 4. JS / CSS conventions

- **No libraries** unless unavoidable (the four scroll/pointer modules are pure CSS + one passive,
  rAF-throttled `scroll` listener). Honour `prefers-reduced-motion` (gated by `cfg.reducedMotion`)
  and skip pointer effects on touch when `cfg.disableMobile`.
- **Continuous rAF loops → `window.upwAnimRaf`, never a bare `requestAnimationFrame` loop** (see §3d).
- **`clip-path` + IntersectionObserver don't mix:** Chromium counts the target's own `clip-path` in
  the intersection ratio, so a fully-clipped element reports ratio 0 and never fires. Use a
  `getBoundingClientRect` scroll check instead (see `scroll-reveal`).
- Namespace classes/attrs `upw-<mod>` / `sc-<mod>` / `data-<abbr>-*`.

---

## 5. Ship checklist

1. Lint PHP (`php -l`) + `node --check` the JS (core + every effect partial).
2. Bump **`animation-engine/manifest.php`** (+ **`shortcodes/manifest.php`** if you touched the
   container `icon_svg`).
3. **Mirror** to the four xampp installs (`root`/`demos`/`sshots`/`testsite`). A **new** module —
   or a new per-style partial — = `cp -r` the whole module folder (a per-file list misses new files);
   if you deleted an old bundle, `rm` it from each mirror too. `diff -rq` per install to confirm.
4. Verify in the builder: the tile appears in the inserter (correct count, 5/row, baked label, no
   bg), adds + reveals its options, no JS/console errors; smoke-test the front-end effect.
5. **Verify on-demand loading:** on a page using ONE style, confirm only that style's `<style>.css`
   is enqueued (and no JS for a CSS-only style) — `curl` the page or inspect `wp_styles()->queue`.
