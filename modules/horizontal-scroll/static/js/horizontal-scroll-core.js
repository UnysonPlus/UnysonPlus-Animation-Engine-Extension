/**
 * UnysonPlus Animation Engine — Horizontal Scroll Section core.
 *
 * Pins a .upw-hscroll section and translates its panel row across on scroll. The track-level
 * styles (standard/reverse/snap/wall/skew) and the drag-through mode live here; the per-PANEL
 * styles (coverflow/rotate3d/parallax/fade/blur/arc/wave/zigzag/grow) each ship as their own
 * partial that registers window.upwHsFx[<style>] — only the used style's partial is enqueued.
 * One passive scroll listener, no library.
 */
(function () {
	'use strict';
	if (typeof window === 'undefined' || typeof document === 'undefined') return;
	var cfg = window.upwHScrollCfg || {};

	function reducedMotion() { return cfg.reducedMotion && (window.upwReduceMotion ? window.upwReduceMotion() : (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)); }
	function isMobile() { return cfg.disableMobile && (window.upwIsMobile ? window.upwIsMobile() : (window.matchMedia && window.matchMedia('(max-width: 767px)').matches)); }
	function clamp(v, a, b) { return v < a ? a : (v > b ? b : v); }
	function num(el, attr, d) { var v = parseFloat(el.getAttribute(attr)); return isNaN(v) ? d : v; }

	function trackOf(sec) {
		var row = sec.querySelector('.fw-row') || sec.querySelector('.upw-row');
		if (row && row.children.length >= 2) return row;
		var kids = sec.children;
		for (var i = 0; i < kids.length; i++) { if (kids[i].children && kids[i].children.length >= 2) return kids[i]; }
		return null;
	}

	// A Flexbox's items are the panels. They sit in the host itself (or in the one Flexbox it wraps), so the track is
	// made around them when needed. Returns { track, panels }; the styles it needs to keep the items' widths, gap and
	// the content's side margins are carried over to the track.
	function flexTrack(sec, found) {
		var box = found.box, panels = found.items, cs = getComputedStyle(box), hs = getComputedStyle(sec), track = box;
		var gap = cs.columnGap, grid = cs.display === 'grid' ? cs.gridTemplateColumns.split(' ').length : 0;
		var cap = cs.maxWidth !== 'none' ? cs.maxWidth : hs.maxWidth, padL = cs.paddingLeft, padR = cs.paddingRight;
		var bleed = sec.classList.contains('fw-full-bleed');
		if (box === sec) {
			track = document.createElement('div');
			// Carry the gap and alignment classes (per-device) over to the new row.
			track.className = 'fw-flex ' + (sec.getAttribute('class') || '').split(/\s+/).filter(function (c) { return /^(fw-gap-|sc-cgap-|fw-items-)/.test(c); }).join(' ');
			sec.insertBefore(track, panels[0]);
			panels.forEach(function (p) { track.appendChild(p); });
		}
		track.classList.add('upw-hs-track--flex');
		if (bleed) { track.classList.add('fw-full-bleed'); }
		else if (cap !== 'none') { track.style.setProperty('--hs-cap', cap); track.classList.add('upw-hs-track--capped'); }
		else { track.style.paddingLeft = padL; track.style.paddingRight = padR; }
		if (grid > 1) {
			track.classList.add('upw-hs-track--grid');
			track.style.setProperty('--hs-cell', 'calc((100% - ' + (grid - 1) + ' * ' + (gap === 'normal' ? '0px' : gap) + ') / ' + grid + ')');
		}
		sec.classList.add('upw-hs-on');
		return { track: track, panels: panels };
	}

	function initSection(sec) {
		if (sec._upwHs) { return; }
		var found = window.upwHostItems ? window.upwHostItems(sec) : null, flex = null;
		if (found) {
			if (found.items.length < 2) return;
			flex = flexTrack(sec, found);
		}
		var track = flex ? flex.track : trackOf(sec);
		if (!track) return;
		var panels = flex ? flex.panels : Array.prototype.slice.call(track.children);
		if (panels.length < 2) return;
		sec._upwHs = true;

		var style = sec.getAttribute('data-hs-style') || 'standard';
		var intensity = clamp(num(sec, 'data-hs-intensity', 0.5), 0, 1);

		// Pin wrapper: move the track into a sticky 100vh box (drag mode un-pins it below). The row usually sits inside
		// the section's container (section > .fw-container > .fw-row), so the box wraps the section's direct child that
		// holds the track: the box stays a direct child of the section (sticky needs that) and the container keeps its width.
		var pin = document.createElement('div');
		pin.className = 'upw-hs-pin';
		var top = track;
		while (top.parentNode && top.parentNode !== sec) { top = top.parentNode; }
		sec.insertBefore(pin, top);
		pin.appendChild(top);
		track.classList.add('upw-hs-track');
		panels.forEach(function (p) { p.classList.add('upw-hs-panel'); });

		// Panels as wide as the screen run edge to edge: a Flexbox's side margins would push them all sideways.
		function edges() { if (flex) { track.classList.toggle('upw-hs-track--edge', panels[0].offsetWidth >= pin.clientWidth); } }

		if (style === 'drag') { initDrag(sec, pin, track, edges); return; }

		var padTop = 0; // a Flexbox's own top spacing scrolls past before the pin holds
		// How far an element sits from the pin's left edge, whatever transforms are on it.
		function offset(el) { var x = 0; while (el && el !== pin) { x += el.offsetLeft; el = el.offsetParent; } return x; }
		// The side margin to leave after the last panel: none when the panel is as wide as the screen.
		function endGap(side) { return clamp(pin.clientWidth - panels[panels.length - 1].offsetWidth, 0, Math.max(0, side)); }
		function distance() {
			edges();
			if (flex) {
				// From the first panel's edge to the last one's, plus the track's side margins, less what is in view.
				var ts = getComputedStyle(track), ss = getComputedStyle(sec), last = panels[panels.length - 1];
				var run = parseFloat(ts.paddingLeft) + last.offsetLeft + last.offsetWidth - panels[0].offsetLeft + endGap(parseFloat(ts.paddingRight));
				var far = Math.max(0, run - pin.clientWidth);
				padTop = parseFloat(ss.paddingTop) || 0;
				sec.style.height = (window.innerHeight + far + padTop + (parseFloat(ss.paddingBottom) || 0)) + 'px';
				return far;
			}
			// The strip starts where the row starts (inside the container), and ends with the same margin on the right.
			var left = offset(panels[0]), end = panels[panels.length - 1];
			var d = left + end.offsetLeft - panels[0].offsetLeft + end.offsetWidth + endGap(left) - pin.clientWidth;
			sec.style.height = (window.innerHeight + Math.max(0, d)) + 'px';
			return Math.max(0, d);
		}
		var dist = distance();
		if (style === 'snap') { track.style.transition = 'transform .5s cubic-bezier(.22,1,.36,1)'; }

		var lastScrolled = 0, vel = 0;
		function scrolledNow() {
			var top = sec.getBoundingClientRect().top;
			var s = clamp(-top - padTop, 0, dist);
			vel = s - lastScrolled; lastScrolled = s;
			return s;
		}

		// Snap glides on after the scroll has stopped, so it names the panel it is heading for (nearest the middle
		// there): Scroll Color Shift reads that instead of where the panels are halfway.
		var headed = null;
		function heading(x) {
			if (x === headed) { return; }
			headed = x;
			var mid = pin.clientWidth / 2 - x, best = 0, near = Infinity;
			panels.forEach(function (p, i) { var d = Math.abs(offset(p) + p.offsetWidth / 2 - mid); if (d < near) { near = d; best = i; } });
			panels.forEach(function (p, i) { p.classList.toggle('upw-hs-at', i === best); });
		}

		function paintTrack(scrolled, skewDeg) {
			var baseX;
			if (style === 'reverse') { baseX = -(dist - scrolled); }
			else if (style === 'snap') { var step = panels[0].getBoundingClientRect().width || 1; baseX = clamp(-Math.round(scrolled / step) * step, -dist, 0); heading(baseX); }
			else { baseX = -scrolled; }
			var t = 'translate3d(' + baseX + 'px,0,0)';
			if (skewDeg) { t += ' skewX(' + skewDeg.toFixed(2) + 'deg)'; }
			// Perspective Wall tilts the whole strip in 3D so panels recede toward one side.
			if (style === 'wall') { t = 'perspective(1400px) rotateY(' + (-intensity * 22).toFixed(1) + 'deg) ' + t; }
			track.style.transform = t;
		}

		// Per-PANEL styles come from the on-demand registry (only the used one is loaded).
		function paintPanels() {
			var fx = window.upwHsFx && window.upwHsFx[style];
			if (!fx) return;
			var vw = window.innerWidth, cx = vw / 2, i;
			// READ phase — gather every panel's centre-distance first (no interleaved reflow).
			var ds = [];
			for (i = 0; i < panels.length; i++) {
				var r = panels[i].getBoundingClientRect();
				ds[i] = ((r.left + r.width / 2) - cx) / vw; // 0 at viewport centre
			}
			// WRITE phase.
			for (i = 0; i < panels.length; i++) {
				var panel = panels[i];
				panel.style.transformOrigin = 'center center';
				var out = fx(ds[i], i, intensity, lastScrolled, clamp) || {};
				panel.style.transform = out.tf || '';
				panel.style.opacity = (out.op !== undefined && out.op !== '') ? out.op : '';
				panel.style.filter = out.fil || '';
			}
		}

		if (style === 'skew') {
			// Continuous loop so the skew eases back to 0 when scrolling stops. Driven by the
			// shared frame scheduler (window.upwAnimRaf) — pauses while the tab is hidden.
			var curSkew = 0;
			if (window.upwAnimRaf) {
				window.upwAnimRaf.add(function () {
					if (!document.documentElement.contains(sec)) { return false; } // self-clean on builder re-render
					var r = sec.getBoundingClientRect();
					var vh = window.innerHeight || document.documentElement.clientHeight || 0;
					if (r.bottom < 0 || r.top > vh) { curSkew = 0; vel = 0; return; } // off-screen: nothing to skew
					var s = scrolledNow();
					var target = clamp(vel * intensity * 3, -16, 16);
					vel *= 0.8;
					curSkew += (target - curSkew) * 0.15;
					if (Math.abs(curSkew) < 0.02) curSkew = 0;
					paintTrack(s, curSkew);
				});
			}
		} else {
			// Standard / reverse / snap / wall (+ per-panel styles): ride the shared frame scheduler.
			// Recompute only when the scroll position changed; the loop pauses when the tab is hidden;
			// returning false unsubscribes when a builder re-render removes the section.
			function tick() { var s = scrolledNow(); paintTrack(s, 0); paintPanels(); }
			var lastY = -1;
			function frame() {
				if (!document.documentElement.contains(sec)) { return false; }
				var y = window.upwAnimRaf.scrollY; // read once per frame by the shared scheduler
				if (y === lastY) { return; }
				lastY = y;
				tick();
			}
			function recompute() { if (!document.documentElement.contains(sec)) { window.removeEventListener('resize', recompute); window.removeEventListener('load', recompute); return; } dist = distance(); lastY = -1; headed = null; tick(); }
			window.addEventListener('resize', recompute, { passive: true });
			window.addEventListener('load', recompute);
			window.upwAnimRaf.add(frame); // the shared frame scheduler (upw-raf.js, this script's dependency)
			tick();
		}
	}

	// Free horizontal drag-through: not pinned, panel-height strip; pointer/touch drag + inertia.
	function initDrag(sec, pin, track, edges) {
		pin.classList.add('upw-hs-drag');
		var x = 0, min = 0, startX = 0, startPos = 0, dragging = false, vx = 0, last = 0, raf = null;
		function bounds() { edges(); min = Math.min(0, pin.clientWidth - track.scrollWidth); }
		function apply() { x = clamp(x, min, 0); track.style.transform = 'translate3d(' + x + 'px,0,0)'; }
		function px(e) { return e.touches ? e.touches[0].clientX : e.clientX; }
		// Window mouse listeners are added only WHILE dragging (on mousedown) and removed on mouseup,
		// so a builder rescan doesn't accumulate a leaked global mousemove/mouseup per drag section.
		function down(e) { dragging = true; track.classList.add('is-grabbing'); startX = px(e); startPos = x; vx = 0; last = startX; if (raf) { window.upwAnimRaf.remove(raf); raf = null; } window.addEventListener('mousemove', move); window.addEventListener('mouseup', up); }
		function move(e) { if (!dragging) return; var cx = px(e); x = startPos + (cx - startX); vx = cx - last; last = cx; apply(); if (e.cancelable && Math.abs(cx - startX) > 4) e.preventDefault(); }
		function up() { if (!dragging) return; dragging = false; track.classList.remove('is-grabbing'); inertia(); window.removeEventListener('mousemove', move); window.removeEventListener('mouseup', up); }
		// The throw after a drag glides on the shared frame scheduler until it slows below 0.4px a frame.
		function glide() { if (Math.abs(vx) < 0.4) { raf = null; return false; } x += vx; vx *= 0.94; apply(); }
		function inertia() { if (raf) { window.upwAnimRaf.remove(raf); raf = null; } if (glide() !== false) { raf = window.upwAnimRaf.add(glide); } }
		track.addEventListener('mousedown', down);
		track.addEventListener('touchstart', down, { passive: true });
		track.addEventListener('touchmove', move, { passive: false });
		track.addEventListener('touchend', up);
		function onDragResize() { if (!document.documentElement.contains(sec)) { window.removeEventListener('resize', onDragResize); window.removeEventListener('load', onDragResize); return; } bounds(); apply(); }
		window.addEventListener('resize', onDragResize);
		window.addEventListener('load', onDragResize);
		bounds(); apply();
	}

	function init() {
		if (reducedMotion() || isMobile()) return;
		var els = document.querySelectorAll('.upw-hscroll');
		Array.prototype.forEach.call(els, initSection);
	}

	// Defer so the per-panel-style partial (which loads after this core) registers first.
	if (document.readyState !== 'loading') { setTimeout(init, 0); } else { document.addEventListener('DOMContentLoaded', init); }
	window.upwHsRescan = init;
})();
