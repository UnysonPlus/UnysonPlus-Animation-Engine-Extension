/**
 * Animation Engine — Scroll Reveal "Pixel Wipe": squares sweep across the element in a ragged wave until it is covered,
 * the element appears underneath, and the squares clear in the same direction. Canvas 2D over the element.
 *
 * Reads (stamped by scroll-reveal-render.php):
 *   data-pxw-size    8..120   square size in px
 *   data-pxw-colour  css      square colour ('' = the element's text colour)
 *   data-pxw-dir     left|right|up|down   where the wave starts (left = from the left edge)
 *   data-pxw-rag     0..100   how ragged the edge of the wave is
 *   data-pxw-dur     0.3..4   seconds for the whole wipe (cover + clear)
 *   data-pxw-replay  "1"      cover and wipe again each time it comes back into view
 * Less motion: a plain fade. The content is hidden (CSS, once .is-pxw-on is set here) until .is-pxw-shown.
 */
(function () {
	'use strict';

	var cfg = window.upwScrollRevealCfg || {};
	var mql = window.matchMedia || function () { return { matches: false }; };
	var reduce = cfg.reducedMotion !== false && mql('(prefers-reduced-motion: reduce)').matches;

	function ease(t) { return t < 0 ? 0 : t > 1 ? 1 : t * t * (3 - 2 * t); }

	function build(el) {
		if (el.__pxwReady) { return; }
		el.__pxwReady = true;
		el.classList.add('is-pxw-on'); // content is hidden only once the script runs (no script = no hiding)

		if (reduce || !document.createElement('canvas').getContext) {
			el.classList.add('is-pxw-fade');
			window.upwInView(el, function (v) { if (v) { el.classList.add('is-pxw-shown'); } }, { threshold: 0.15, once: true });
			return;
		}

		var size = Math.max(8, Math.min(120, parseFloat(el.getAttribute('data-pxw-size')) || 28));
		var colour = el.getAttribute('data-pxw-colour') || '';
		var dir = el.getAttribute('data-pxw-dir') || 'left';
		var rag = Math.max(0, Math.min(100, parseFloat(el.getAttribute('data-pxw-rag')) || 0)) / 100;
		var dur = Math.max(0.3, Math.min(4, parseFloat(el.getAttribute('data-pxw-dur')) || 1.2)) * 1000;
		var replay = el.getAttribute('data-pxw-replay') === '1';

		if (getComputedStyle(el).position === 'static') { el.style.position = 'relative'; }
		var canvas = document.createElement('canvas');
		canvas.className = 'sc-pxw-canvas';
		canvas.setAttribute('aria-hidden', 'true');
		el.appendChild(canvas);
		var ctx = canvas.getContext('2d');

		var cols = 0, rows = 0, w = 0, h = 0, t1 = [], t2 = [];
		var spread = 0.06 + rag * 0.5; // how far apart in time the squares of one column turn
		var soft = 0.1;                // how long one square takes to grow / shrink (in wave time)

		function layout() {
			var r = el.getBoundingClientRect(), dpr = Math.min(window.devicePixelRatio || 1, 2);
			w = Math.max(1, r.width); h = Math.max(1, r.height);
			canvas.width = Math.round(w * dpr); canvas.height = Math.round(h * dpr);
			ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
			cols = Math.ceil(w / size); rows = Math.ceil(h / size);
			t1 = []; t2 = [];
			for (var y = 0; y < rows; y++) {
				for (var x = 0; x < cols; x++) {
					var along = dir === 'right' ? 1 - (x + 0.5) / cols : dir === 'up' ? 1 - (y + 0.5) / rows : dir === 'down' ? (y + 0.5) / rows : (x + 0.5) / cols;
					// Each square turns when the wave reaches it, give or take a random part (the ragged edge).
					t1.push(along * (1 - spread - soft) + Math.random() * spread);
					t2.push(along * (1 - spread - soft) + Math.random() * spread);
				}
			}
		}
		// phase 1: squares grow (k = 0 → 1 means covered); phase 2: they shrink away.
		function draw(phase, p) {
			ctx.clearRect(0, 0, w, h);
			ctx.fillStyle = colour || getComputedStyle(el).color;
			var list = phase === 1 ? t1 : t2;
			for (var y = 0; y < rows; y++) {
				for (var x = 0; x < cols; x++) {
					var k = ease((p - list[y * cols + x]) / soft);
					if (phase === 2) { k = 1 - k; }
					if (k <= 0) { continue; }
					var s = size * k, cx = x * size + size / 2, cy = y * size + size / 2;
					// +0.6 closes the hairline gaps between whole squares
					ctx.fillRect(cx - s / 2, cy - s / 2, s + (k >= 1 ? 0.6 : 0), s + (k >= 1 ? 0.6 : 0));
				}
			}
		}

		var playing = false;
		function play() {
			if (playing) { return; }
			playing = true;
			layout();
			el.classList.remove('is-pxw-shown');
			var start = 0, half = dur / 2;
			window.upwAnimRaf.add(function (now) {
				if (!el.isConnected) { playing = false; return false; }
				if (!start) { start = now; }
				var t = now - start;
				if (t < half) { draw(1, t / half); return true; }
				el.classList.add('is-pxw-shown');
				if (t < dur) { draw(2, (t - half) / half); return true; }
				ctx.clearRect(0, 0, w, h);
				playing = false;
				return false;
			});
		}
		function reset() { if (!playing) { el.classList.remove('is-pxw-shown'); } }

		window.upwInView(el, function (v) {
			if (v) { play(); } else if (replay) { reset(); }
		}, { threshold: 0.15, once: !replay });
	}

	function init() {
		var els = document.querySelectorAll('.sc-pxw-reveal');
		for (var i = 0; i < els.length; i++) { build(els[i]); }
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
	window.upwScrollRevealPixelWipeRescan = init;
})();
