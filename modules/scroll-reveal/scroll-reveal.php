<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Animation Engine — Scroll Reveal module (entry).
 *
 * Un-masks any element as it scrolls into view: an animated clip-path wipe (left / right / up /
 * down), an iris (circle), a diagonal — or "Pixelate In", a Canvas 2D pixel-resolve for images
 * (blocks → sharp, the Codrops "image pixel loading" look). Per-element (attaches from the
 * Animations tab). Clip wipes are pure CSS + one IntersectionObserver; Pixelate is a small
 * Canvas 2D partial. Assets load only on pages that use it. Global on/off: Theme Settings →
 * Site-wide UX → Animation Engine … Effects.
 *
 * 1.5.81 (roadmap 12f) made it the engine's one reveal system: edge reveals (scan / cloud / soft: a
 * moving edge texture drawn with two CSS mask layers by the shared runtime, any direction), a
 * pointer reveal (a circle around the pointer), and "Follow the scroll" (Play = scroll) for the
 * clip wipes and edge reveals. All of it lives in static/js/scroll-reveal.js.
 *
 * Saved value shape (multi-picker, picker id `mode`):
 *   clip:     [ 'mode' => 'left', 'left' => [ 'duration', 'delay', 'easing', 'replay' ] ]
 *   pixelate: [ 'mode' => 'pixelate', 'pixelate' => [ 'coarseness', 'steps', 'speed', 'replay' ] ]
 *   edge:     [ 'mode' => 'scan', 'scan' => [ 'direction', 'play', 'duration', 'delay', 'easing', 'replay', 'band', 'pixel', 'line' ] ]
 *             (cloud / soft carry 'edge' instead of band / pixel / line)
 *   pointer:  [ 'mode' => 'pointer', 'pointer' => [ 'radius', 'soft', 'follow', 'leave', 'touch' ] ]
 *   clip wipes also carry 'play' => 'view' | 'scroll' (not blinds / bars)
 *
 * This file is a thin loader — the module is split into includes/ for maintainability
 * (see modules/AGENTS.md, "Splitting a large module"):
 *   - includes/scroll-reveal-helpers.php   — the enable switch + the per-request used-flag
 *   - includes/scroll-reveal-settings.php  — the per-element Scroll Reveal multi-picker
 *   - includes/scroll-reveal-render.php    — the wrapper emit + the on-demand asset registration
 *
 * UPW_SCROLL_REVEAL_DIR is the module root; the render part uses it (not __DIR__) to resolve
 * static asset paths for filemtime cache-busting, since it lives in includes/.
 */

if ( ! defined( 'UPW_SCROLL_REVEAL_DIR' ) ) {
	define( 'UPW_SCROLL_REVEAL_DIR', __DIR__ );
}

require_once __DIR__ . '/includes/scroll-reveal-helpers.php';   // must load first (settings + render use it)
require_once __DIR__ . '/includes/scroll-reveal-settings.php';
require_once __DIR__ . '/includes/scroll-reveal-render.php';
