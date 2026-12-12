/*!
 * Animation Engine — Image Trail runtime (roadmap 12k).
 *
 * Every `spacing` pixels the pointer travels, the next picture of a fixed set of <img>s is put at the pointer and plays
 * one Web Animation (in, stay, out), so nothing runs on the main thread between drops and no element is ever added or
 * removed. A finger leaves the same trail (the page still scrolls), and when nobody is moving the trail can play by
 * itself along a slow loop. Reduced motion: a few still pictures instead.
 */
(function () {
	'use strict';

	var CFG = window.upwImageTrailCfg || {};
	var OUT = 'cubic-bezier(.16,1,.3,1)', IN = 'cubic-bezier(.5,0,.75,0)';

	/** The three stages of one picture: how it comes, how it rests, how it leaves. (dx, dy) is the way the pointer moved. */
	var STYLES = {
		pop: function (at) {
			return [[at(0, 0, 0, 0.35), 0], [at(0, 0, 0, 1), 1], [at(0, 0, 0, 1), 1], [at(0, 0, 0, 0.4), 0]];
		},
		fade: function (at) {
			return [[at(0, 0, 0, 1.06), 0], [at(0, 0, 0, 1), 1], [at(0, 0, 0, 1), 1], [at(0, 0, 0, 1), 0]];
		},
		drift: function (at, dx, dy) {
			return [[at(-dx * 70, -dy * 70, 0, 0.9), 0], [at(0, 0, 0, 1), 1], [at(dx * 35, dy * 35, 0, 1), 1], [at(dx * 130, dy * 130, 0, 0.92), 0]];
		},
		fall: function (at, dx, dy, side, h) {
			return [[at(0, 0, 0, 0.6), 0], [at(0, 0, 0, 1), 1], [at(0, 0, 0, 1), 1], [at(dx * 60, h * 0.75, side * 28, 1), 0]];
		},
		spin: function (at, dx, dy, side) {
			return [[at(0, 0, side * -110, 0.2), 0], [at(0, 0, 0, 1), 1], [at(0, 0, side * 4, 1), 1], [at(0, 0, side * 90, 0.2), 0]];
		},
		wipe: function (at) {
			return [[at(0, 0, 0, 1.08), 1, 'inset(100% 0 0 0)'], [at(0, 0, 0, 1), 1, 'inset(0 0 0 0)'], [at(0, 0, 0, 1), 1, 'inset(0 0 0 0)'], [at(0, 0, 0, 1), 1, 'inset(0 0 100% 0)']];
		}
	};

	function init(el) {
		var layer = el.querySelector('.sc-itrail__layer'), s;
		try { s = JSON.parse(el.getAttribute('data-image-trail') || '{}'); } catch (e) { return; }
		if (!layer || !layer.animate || !window.upwAnimRaf) { return; }

		// The area the pointer is followed over: this element, or the whole Section.
		var host = el;
		if (el.classList.contains('sc-itrail--section')) {
			host = el.closest('section') || el.parentElement || el;
			host.classList.add('sc-itrail-host');
			if (el.parentElement !== host) { host.insertBefore(el, host.firstChild); }
		}

		var still = CFG.reducedMotion !== false && window.upwReduceMotion && window.upwReduceMotion();
		var touch = window.matchMedia && window.matchMedia('(hover: none)').matches;
		var auto = s.auto === 'always' || (s.auto === 'touch' && touch);
		var pics = [], next = 0, z = 0, made = false;

		/** The pictures, created once when the element is near the screen. Enough of them that one is never reused mid-flight. */
		function make() {
			if (made) { return; }
			made = true;
			var n = s.images.length, count = n ? Math.max(n, Math.ceil(16 / n) * n) : 12;
			if (still) { count = Math.min(n || 5, 5); }
			for (var i = 0; i < count; i++) {
				var pic = document.createElement(n ? 'img' : 'span');
				pic.className = 'sc-itrail__pic';
				if (n) {
					pic.alt = '';
					pic.decoding = 'async';
					pic.draggable = false;
					pic.src = s.images[i % n];
				} else {
					pic.className += ' sc-itrail__pic--card';
					pic.style.background = 'linear-gradient(135deg,hsl(' + (150 + i * 23) + ' 45% 62%),hsl(' + (185 + i * 23) + ' 45% 42%))';
				}
				layer.appendChild(pic);
				pics.push(pic);
			}
		}

		function lean() { return (Math.random() * 2 - 1) * s.lean; }

		function drop(x, y, dx, dy) {
			for (var tries = 0; tries < pics.length; tries++) {
				var pic = pics[next];
				next = (next + 1) % pics.length;
				if (pic.tagName === 'IMG' && !pic.naturalWidth) { continue; } // not loaded yet
				var rot = lean(), side = dx < 0 ? -1 : 1;
				var at = function (ox, oy, turn, scale) {
					return 'translate(' + (x + ox).toFixed(1) + 'px,' + (y + oy).toFixed(1) + 'px) translate(-50%,-50%) rotate(' + (rot + turn).toFixed(1) + 'deg) scale(' + scale + ')';
				};
				var k = (STYLES[s.style] || STYLES.pop)(at, dx, dy, side, layer.clientHeight);
				var total = 450 + s.stay * 1000 + 500, off = [0, 450 / total, (total - 500) / total, 1], ease = [OUT, 'linear', IN, 'linear'];
				pic.style.zIndex = ++z;
				if (pic.__run) { pic.__run.cancel(); }
				pic.__run = pic.animate(k.map(function (f, i) {
					var o = { transform: f[0], opacity: f[1], offset: off[i], easing: ease[i] };
					if (f[2]) { o.clipPath = f[2]; }
					return o;
				}), { duration: total });
				return;
			}
		}

		// Reduced motion: five still pictures around the edges, off the words.
		if (still) {
			var SPOTS = [[0.14, 0.3], [0.86, 0.28], [0.22, 0.78], [0.78, 0.76], [0.5, 0.14]];
			window.upwInView(el, function (inView) {
				if (!inView) { return; }
				make();
				pics.forEach(function (pic, i) {
					pic.style.opacity = '1';
					pic.style.left = SPOTS[i][0] * 100 + '%';
					pic.style.top = SPOTS[i][1] * 100 + '%';
					pic.style.transform = 'translate(-50%,-50%) rotate(' + ((i % 2 ? 1 : -1) * s.lean * 0.6) + 'deg)';
				});
			}, { rootMargin: '200px', once: true });
			return;
		}

		var lx = null, ly = null, busy = -1e9;
		/** The pointer, the finger or the loop is at (x, y) in the layer: drop pictures along the way since the last one. */
		function move(x, y) {
			if (lx === null) { lx = x; ly = y; return; }
			var d = Math.hypot(x - lx, y - ly), n = 0;
			if (d < s.spacing) { return; }
			var dx = (x - lx) / d, dy = (y - ly) / d;
			// A fast flick covers several spaces in one event: a few pictures on the way, not all of them.
			for (; d >= s.spacing && n < 3; d -= s.spacing, n++) { lx += dx * s.spacing; ly += dy * s.spacing; drop(lx, ly, dx, dy); }
			if (n === 3) { lx = x; ly = y; }
		}
		function from(e) {
			var r = layer.getBoundingClientRect();
			busy = performance.now();
			make();
			move(e.clientX - r.left, e.clientY - r.top);
		}
		host.addEventListener('pointermove', function (e) { if (e.pointerType !== 'touch') { from(e); } }, { passive: true });
		host.addEventListener('pointerleave', function () { lx = null; });
		// Touch events, not pointer events: those stop as soon as the finger starts to scroll the page.
		host.addEventListener('touchstart', function (e) { lx = null; from(e.touches[0]); }, { passive: true });
		host.addEventListener('touchmove', function (e) { from(e.touches[0]); }, { passive: true });

		var t = 0, last = 0, playing = false;
		function tick(now) {
			if (!el.isConnected) { return false; }
			var dt = last ? Math.min(50, now - last) / 1000 : 0;
			last = now;
			if (performance.now() - busy < 2500) { if (playing) { playing = false; } return; }
			if (!playing) { playing = true; lx = null; }
			t += dt;
			var w = layer.clientWidth, h = layer.clientHeight;
			move(w * (0.5 + 0.36 * Math.sin(t * 0.9)), h * (0.5 + 0.32 * Math.sin(t * 1.43 + 0.8)));
		}

		window.upwInView(el, function (inView) {
			if (inView) { make(); }
			if (!auto) { return; }
			if (inView) { last = 0; window.upwAnimRaf.add(tick); } else { window.upwAnimRaf.remove(tick); }
		}, { rootMargin: '80px' });
	}

	function boot() {
		var els = document.querySelectorAll('.sc-itrail[data-image-trail]');
		for (var i = 0; i < els.length; i++) {
			if (els[i].__itrail) { continue; }
			els[i].__itrail = 1;
			init(els[i]);
		}
	}

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }

	// Editors that insert this element's markup after the page has loaded call every entry (the scan skips what is set up).
	window.fwShortcodeInit = window.fwShortcodeInit || [];
	window.fwShortcodeInit.push(function () { boot(); });
})();
