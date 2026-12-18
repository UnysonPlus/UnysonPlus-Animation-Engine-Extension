/**
 * Animation Engine — Scroll Counter. A number or a clock that follows a progress from 0 to 1:
 *   sequence: the Image Sequence in the same section, as far as it shows (its own easing included),
 *   story:    the Scrollytelling Stage it is in (the Stage publishes el.__storyProgress),
 *   section:  its section passing through the screen,
 *   page:     the whole page.
 * Writes --count-progress (0-1) on the element. Rides the shared frame scheduler (window.upwAnimRaf).
 */
(function () {
	'use strict';
	if (typeof window === 'undefined' || typeof document === 'undefined') { return; }
	var editing = /[?&]fw-live-editor(-frame)?=/.test(location.search);
	function clamp(v, a, b) { return v < a ? a : (v > b ? b : v); }
	function smooth(a, b, x) { x = clamp((x - a) / (b - a || 1), 0, 1); return x * x * (3 - 2 * x); }
	function vh() { return window.innerHeight || document.documentElement.clientHeight || 1; }

	function section(el) {
		return el.closest('section, .fw-section, .fw-flexbox.fw-full-bleed') || el.closest('.fw-flexbox') || el.parentNode;
	}
	// The Image Sequence beside it: the nearest one sharing an ancestor with it.
	function film(el) {
		for (var n = el.parentNode; n && n !== document.body; n = n.parentNode) {
			var s = n.querySelector('.sc-seq');
			if (s) { return s; }
		}
		return null;
	}

	function setup(el) {
		if (el.__count) { return; }
		el.__count = true;
		var cfg; try { cfg = JSON.parse(el.getAttribute('data-count')); } catch (e) { return; }
		var num = el.querySelector('.sc-count__num'), pts = cfg.points, shown = null, last = 0;
		var even = el.classList.contains('sc-count--even'), fades = cfg.from > 0 || cfg.to < 1;
		var src = null, seq = null, pos = -1;

		if (cfg.follow === 'sequence') {
			src = film(el);
			if (src) {
				var list = []; try {
					var small = src.getAttribute('data-seq-phone');
					list = JSON.parse((small && window.matchMedia('(max-width: 767px)').matches ? small : src.getAttribute('data-seq-frames')) || '[]');
				} catch (e) {}
				seq = { n: Math.max(2, list.length), pin: src.classList.contains('sc-seq--pin'), smooth: src.getAttribute('data-seq-smooth') === 'yes' };
			}
		} else if (cfg.follow === 'story') {
			for (var n = el.parentNode; n && n !== document.body; n = n.parentNode) { if (n.getAttribute && n.hasAttribute('data-story-progress')) { src = n; break; } }
		} else if (cfg.follow === 'section') {
			src = section(el);
		}

		function progress(dt) {
			if (cfg.follow === 'page') {
				var max = document.documentElement.scrollHeight - vh();
				return max > 0 ? clamp((window.pageYOffset || 0) / max, 0, 1) : 0;
			}
			if (!src) { return 0; }
			if (cfg.follow === 'story') { return typeof src.__storyProgress === 'number' ? src.__storyProgress : 0; }
			if (seq) {
				// As the film does it: the scroll picks a picture, the film glides there and rests on a whole one.
				var p = window.upwScrollProgress(src, seq.pin ? { pin: true, stageH: vh(), align: 'top' } : {});
				var goal = Math.round(p * (seq.n - 1));
				if (pos < 0 || !seq.smooth) { pos = goal; }
				else if (pos !== goal) { pos += (goal - pos) * (1 - Math.exp(-dt / 130)); if (Math.abs(goal - pos) < 0.04) { pos = goal; } }
				return pos / (seq.n - 1);
			}
			return window.upwScrollProgress(src, {});
		}

		function value(t) {
			if (t <= pts[0][0]) { return pts[0][1]; }
			for (var i = 1; i < pts.length; i++) {
				if (t < pts[i][0]) {
					var a = pts[i - 1], b = pts[i];
					if (cfg.step) { return a[1]; }
					var v = a[1] + (b[1] - a[1]) * (t - a[0]) / (b[0] - a[0]);
					var k = Math.pow(10, cfg.time ? 0 : cfg.dec);
					// Count towards the next value: it is reached exactly at its point.
					return b[1] >= a[1] ? Math.floor(v * k + 1e-6) / k : Math.ceil(v * k - 1e-6) / k;
				}
			}
			return pts[pts.length - 1][1];
		}
		function text(v) {
			if (cfg.time) { var m = ((Math.round(v) % 1440) + 1440) % 1440; return ('0' + Math.floor(m / 60)).slice(-2) + ':' + ('0' + m % 60).slice(-2); }
			return v.toFixed(cfg.dec);
		}
		// The box for one digit: the font's widest digit, so the spacing is the font's own.
		function measure() {
			var probe = document.createElement('span'), w = 0, fs = parseFloat(getComputedStyle(num).fontSize) || 16;
			probe.style.cssText = 'position:absolute;visibility:hidden;white-space:nowrap';
			num.appendChild(probe);
			for (var d = 0; d < 10; d++) { probe.textContent = String(d); w = Math.max(w, probe.getBoundingClientRect().width); }
			num.removeChild(probe);
			if (w > 0) { el.style.setProperty('--count-dw', (w / fs).toFixed(3) + 'em'); }
		}
		if (even) {
			measure();
			if (document.fonts && document.fonts.ready) { document.fonts.ready.then(measure); } // once the web font is in
		}
		function write(s) {
			if (!even) { num.textContent = s; return; }
			// One box per character, so only the ones that change are touched.
			if (num.childNodes.length !== num.children.length) { num.textContent = ''; }
			var kids = num.children;
			while (kids.length > s.length) { num.removeChild(kids[kids.length - 1]); }
			for (var i = 0; i < s.length; i++) {
				var c = kids[i];
				if (!c) { c = document.createElement('span'); num.appendChild(c); }
				if (c.textContent !== s[i]) { c.textContent = s[i]; c.className = /\d/.test(s[i]) ? 'sc-count__d' : 'sc-count__c'; }
			}
		}

		var lastT = '', lastO = '';
		window.upwAnimRaf.add(function (now) {
			var dt = Math.min(50, now - last || 16); last = now;
			if (!el.isConnected) { return; }
			var r = (src || el).getBoundingClientRect(); // what it follows (it may itself sit far up a tall pinned section)
			if (cfg.follow !== 'page' && (r.bottom < -vh() || r.top > 2 * vh())) { return; } // far away: nothing to do
			var t = editing ? 0 : progress(dt), s = text(value(t));
			if (s !== shown) { shown = s; write(s); }
			var tp = t.toFixed(4);
			if (tp !== lastT) { lastT = tp; el.style.setProperty('--count-progress', tp); }
			if (fades) {
				var o = editing ? '1' : (smooth(cfg.from - 0.04, cfg.from, t) * (1 - smooth(cfg.to, cfg.to + 0.04, t))).toFixed(3);
				if (o !== lastO) { lastO = o; el.style.opacity = o; }
			}
		});
	}

	function run() { Array.prototype.forEach.call(document.querySelectorAll('.sc-count[data-count]'), setup); }
	function ready(fn) { document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn); }
	ready(run);
	if (editing && window.MutationObserver) {
		ready(function () { var t; new MutationObserver(function () { clearTimeout(t); t = setTimeout(run, 60); }).observe(document.body, { childList: true, subtree: true }); });
	}
	window.fwShortcodeInit = window.fwShortcodeInit || [];
	window.fwShortcodeInit.push(function () { run(); });
})();
