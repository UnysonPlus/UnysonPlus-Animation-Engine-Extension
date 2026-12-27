/**
 * Scrollytelling style: Pixel Wipe. When the scene changes, a wave of squares sweeps across the picture until it is
 * covered, the next scene comes in underneath, and the squares clear off it in the same direction. Canvas 2D over the
 * layers. It plays at its own pace (Transition length x 2), not with the scroll.
 *
 * Reads on the section: data-story-pxw-size (px), data-story-pxw-colour ('' = text colour), data-story-pxw-rag (0..100),
 * data-story-dir (the way the wave travels: right = from the left edge, the default), data-story-trans (s).
 */
(function () {
	'use strict';

	var cfg = window.upwStoryCfg || {};
	var mql = window.matchMedia || function () { return { matches: false }; };
	function reduced() { return cfg.reducedMotion !== false && mql('(prefers-reduced-motion: reduce)').matches; }
	function ease(t) { return t < 0 ? 0 : t > 1 ? 1 : t * t * (3 - 2 * t); }

	function run(layer, i, ctx) {
		var sec = ctx.section, box = layer.parentNode;
		if (!sec || !box) { return; }
		var prev = sec.__pxwLast;
		sec.__pxwLast = layer;
		// The first scene shown, the same scene again, or less motion: a plain change.
		if (!prev || prev === layer || reduced() || !window.upwAnimRaf) { return; }
		// Scenes standing in a stack (a Media Panel on phones, or any unpinned stack) all show already: nothing to hide.
		var pos = getComputedStyle(layer).position;
		if (pos !== 'absolute' && pos !== 'fixed') { return; }

		var st = sec.__pxw;
		if (!st) {
			var canvas = document.createElement('canvas');
			canvas.className = 'upw-story-pxw';
			canvas.setAttribute('aria-hidden', 'true');
			if (getComputedStyle(box).position === 'static') { box.style.position = 'relative'; }
			box.appendChild(canvas);
			st = sec.__pxw = { canvas: canvas, c2d: canvas.getContext('2d'), token: 0, held: [] };
			if (!st.c2d) { return; }
		}
		if (!st.c2d) { return; }

		// Stop a wipe that is still running: let go of the scenes it was holding.
		st.held.forEach(function (l) { l.style.removeProperty('opacity'); l.style.removeProperty('visibility'); });
		st.held = [];
		var token = ++st.token;

		var size = Math.max(8, Math.min(120, parseFloat(sec.getAttribute('data-story-pxw-size')) || 32));
		var colour = sec.getAttribute('data-story-pxw-colour') || getComputedStyle(sec).color;
		var rag = Math.max(0, Math.min(100, parseFloat(sec.getAttribute('data-story-pxw-rag'))));
		rag = (isNaN(rag) ? 50 : rag) / 100;
		var dir = sec.getAttribute('data-story-dir') || 'right';
		var dur = Math.max(0.6, Math.min(4, (parseFloat(sec.getAttribute('data-story-trans')) || 0.6) * 2)) * 1000;

		var c = st.canvas, c2d = st.c2d, r = box.getBoundingClientRect(), dpr = Math.min(window.devicePixelRatio || 1, 2);
		var w = Math.max(1, r.width), h = Math.max(1, r.height);
		c.width = Math.round(w * dpr); c.height = Math.round(h * dpr);
		c2d.setTransform(dpr, 0, 0, dpr, 0, 0);
		var cols = Math.ceil(w / size), rows = Math.ceil(h / size), t1 = [], t2 = [];
		var spread = 0.06 + rag * 0.5, soft = 0.1;
		for (var y = 0; y < rows; y++) {
			for (var x = 0; x < cols; x++) {
				var along = dir === 'left' ? 1 - (x + 0.5) / cols : dir === 'up' ? 1 - (y + 0.5) / rows : dir === 'down' ? (y + 0.5) / rows : (x + 0.5) / cols;
				t1.push(along * (1 - spread - soft) + Math.random() * spread);
				t2.push(along * (1 - spread - soft) + Math.random() * spread);
			}
		}
		function draw(list, p, out) {
			c2d.clearRect(0, 0, w, h);
			c2d.fillStyle = colour;
			for (var yy = 0; yy < rows; yy++) {
				for (var xx = 0; xx < cols; xx++) {
					var k = ease((p - list[yy * cols + xx]) / soft);
					if (out) { k = 1 - k; }
					if (k <= 0) { continue; }
					var s = size * k, pad = k >= 1 ? 0.6 : 0;
					c2d.fillRect(xx * size + (size - s) / 2, yy * size + (size - s) / 2, s + pad, s + pad);
				}
			}
		}

		// While the squares cover the picture, the old scene stays and the new one waits.
		prev.style.setProperty('opacity', '1', 'important');
		prev.style.setProperty('visibility', 'visible', 'important');
		layer.style.setProperty('opacity', '0', 'important');
		st.held = [prev, layer];

		var start = 0, half = dur / 2, swapped = false;
		window.upwAnimRaf.add(function (now) {
			if (token !== st.token) { return false; }
			if (!start) { start = now; }
			var t = now - start;
			if (t < half) { draw(t1, t / half, false); return true; }
			if (!swapped) {
				swapped = true;
				st.held.forEach(function (l) { l.style.removeProperty('opacity'); l.style.removeProperty('visibility'); });
				st.held = [];
			}
			if (t < dur) { draw(t2, (t - half) / half, true); return true; }
			c2d.clearRect(0, 0, w, h);
			return false;
		});
	}

	(window.upwStoryFx = window.upwStoryFx || {}).pixel_wipe = { onActivate: run };
})();
