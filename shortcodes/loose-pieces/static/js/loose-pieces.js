/**
 * Animation Engine — Loose Pieces. Small turning things drawn from one sheet: a wall of them covers the screen
 * when the page opens, shakes and bursts outwards; then a few drift and tumble, small and sharp behind the
 * content, large and blurred in front, and fade wherever there are words to read.
 *
 * The layers are moved into the page's content element, so no section can trap them. The burst shares its
 * starting shot with a Travelling Picture (window.upwArrival). Rides the shared frame scheduler.
 */
(function () {
	'use strict';
	if (typeof window === 'undefined' || typeof document === 'undefined') { return; }
	var editing = /[?&]fw-live-editor(-frame)?=/.test(location.search);
	function clamp(v, a, b) { return v < a ? a : (v > b ? b : v); }
	function lerp(a, b, t) { return a + (b - a) * t; }
	function reduced() { return (window.upwLooseCfg || {}).reducedMotion !== false && window.upwReduceMotion(); }
	function y0() { return window.pageYOffset || document.documentElement.scrollTop || 0; }
	function find(s) {
		var id = document.getElementById(s.replace(/^#/, ''));
		if (id) { return id; }
		try { return document.querySelector(s); } catch (e) { return null; }
	}
	function load(src) {
		return new Promise(function (ok, no) { var i = new Image(); i.decoding = 'async'; i.onload = function () { ok(i); }; i.onerror = no; i.src = src; });
	}

	function setup(el) {
		if (el.__loose) { return; }
		el.__loose = true;
		var cfg; try { cfg = JSON.parse(el.getAttribute('data-loose')); } catch (e) { return; }
		var still = reduced(), steps = Math.max(1, Math.floor(cfg.cols * cfg.rows / cfg.kinds));
		var root = el.closest('.fw-page-builder-content') || el.closest('main') || document.body;
		root.classList.add('upw-depth');
		function layer(side) {
			var c = document.createElement('canvas'); c.className = 'sc-loose__layer sc-loose__layer--' + side;
			c.setAttribute('aria-hidden', 'true'); (editing ? el : root).appendChild(c);
			return { c: c, x: c.getContext('2d'), d: 1, used: false };
		}
		var back = layer('back'), front = layer('front');
		var W = 1, H = 1, phone = false, sharp = null, soft = null, words = [], seen = [], places = [], stay = [], wall = [], mx = -999, my = -999;

		function size(l, d) {
			l.d = d;
			var w = Math.round(W * d), h = Math.round(H * d);
			if (l.c.width !== w || l.c.height !== h) { l.c.width = w; l.c.height = h; }
		}
		function dpr(max) { return Math.min(window.devicePixelRatio || 1, max); }
		// The front pieces, out of focus: the same sheet, blurred once, cell by cell, at about half size.
		function blurred(img) {
			var cw = img.naturalWidth / cfg.cols, ch = img.naturalHeight / cfg.rows, k = Math.min(1, 130 / Math.max(cw, ch));
			var c = document.createElement('canvas'), w = Math.round(cw * k), h = Math.round(ch * k); c.width = w * cfg.cols; c.height = h * cfg.rows;
			var x = c.getContext('2d'), r = cfg.blur * w, can = 'filter' in x, tiny = document.createElement('canvas'), tx = tiny.getContext('2d');
			tiny.width = can ? w : Math.max(4, Math.round(w / (1 + r))); tiny.height = can ? h : Math.max(4, Math.round(h / (1 + r)));
			x.imageSmoothingQuality = tx.imageSmoothingQuality = 'high';
			for (var i = 0; i < cfg.cols * cfg.rows; i++) {
				var col = i % cfg.cols, row = Math.floor(i / cfg.cols);
				tx.clearRect(0, 0, tiny.width, tiny.height);
				if (can) { tx.filter = r > 0.2 ? 'blur(' + r.toFixed(1) + 'px)' : 'none'; } // elsewhere: made small and enlarged again
				tx.drawImage(img, col * cw, row * ch, cw, ch, 0, 0, tiny.width, tiny.height);
				x.drawImage(tiny, col * w, row * h, w, h);
			}
			return c;
		}
		// The same scatter on every visit.
		function dice(r) { return function () { r = (r * 16807) % 2147483647; return r / 2147483647; }; }
		function seed() {
			var rnd = dice(7), i, k = phone ? cfg.psize : 1, few = phone ? cfg.pcount : 1, nb = Math.round(cfg.count[0] * few), nf = Math.round(cfg.count[1] * few);
			stay = [];
			for (i = 0; i < nb + nf; i++) {
				var f = i < nf;
				stay.push({
					f: f, x: f ? (i % 2 ? rnd() * 0.16 : 0.84 + rnd() * 0.16) : rnd(), y: rnd() * 1.3,
					s: k * (f ? cfg.fsize * (0.8 + rnd() * 0.4) : lerp(cfg.min, Math.max(cfg.min, cfg.max), rnd())),
					k: Math.floor(rnd() * cfg.kinds), i: rnd() * steps, w: (rnd() < 0.5 ? -1 : 1) * (1.2 + rnd() * 2.4),
					p: still ? 1 : (f ? 1.5 + rnd() * 0.7 : 0.12 + rnd() * 0.38), r: rnd() * 6.28, ox: 0, oy: 0
				});
			}
		}
		function build() {
			var rnd = dice(11), st = cfg.bsize * (phone ? cfg.psize : 1) / 1.45, cx = W / 2, cy = H * 0.55, j = 0;
			wall = [];
			for (var y = -st * 0.4; y < H + st; y += st * 0.62, j++) {
				for (var x = -st * 0.5 + (j % 2) * st * 0.42; x < W + st; x += st * 0.84) {
					var hx = x + (rnd() - 0.5) * st * 0.3, hy = y + (rnd() - 0.5) * st * 0.3;
					wall.push({
						x: hx, y: hy, a: Math.atan2(hy - cy, hx - cx) + (rnd() - 0.5) * 0.5, d: (0.75 + rnd() * 0.9) * Math.hypot(W, H) * 0.62,
						s: st * (1.28 + rnd() * 0.35), k: Math.floor(rnd() * cfg.kinds), i: rnd() * steps, w: (rnd() < 0.5 ? -1 : 1) * (3 + rnd() * 7), z: 0.6 + rnd() * 1.6, t: rnd() * 0.16
					});
				}
			}
		}
		// What they keep clear of: the text itself, not the full width of its box.
		var watch = 'IntersectionObserver' in window ? new IntersectionObserver(function (en) {
			en.forEach(function (e) { e.target.__looseOn = e.isIntersecting; });
			seen = words.filter(function (q) { return q.el.__looseOn; });
		}, { rootMargin: '120px' }) : null;
		function read() {
			var list = [];
			if (cfg.avoid) { try { list = document.querySelectorAll(cfg.avoid); } catch (e) {} }
			if (watch) { watch.disconnect(); }
			words = [];
			Array.prototype.forEach.call(list, function (n) {
				if (n.closest('.upw-pieces-ok, header, .header-main, #wpadminbar')) { return; }
				var b = n.getBoundingClientRect(); if (!b.width || !b.height) { return; }
				var g = document.createRange(); g.selectNodeContents(n);
				var t = g.getBoundingClientRect(); if (!t.width || !t.height) { t = b; }
				words.push({ el: n, l: t.left - b.left, t: t.top - b.top, w: t.width, h: t.height });
				if (watch) { watch.observe(n); }
			});
			seen = watch ? words.filter(function (q) { return q.el.__looseOn; }) : words;
			places = cfg.places.map(function (p) { return { el: find(p[0]), b: p[1], f: p[2] }; }).filter(function (p) { return p.el; });
		}
		function measure() {
			var w = W, ph = phone;
			W = back.c.clientWidth || window.innerWidth; H = back.c.clientHeight || window.innerHeight; phone = window.upwIsMobile();
			size(back, dpr(2)); size(front, dpr(wall.length ? 2 : 1)); // blurred pieces need no more
			if (w !== W || ph !== phone || !stay.length) { seed(); }
			read();
		}

		function piece(l, img, x, y, s, k, i, r, a) {
			var n = ((Math.round(i) % steps) + steps) % steps + k * steps, cw = (img.naturalWidth || img.width) / cfg.cols, ch = (img.naturalHeight || img.height) / cfg.rows, q = ch / cw;
			var c = Math.cos(r) * l.d, e = Math.sin(r) * l.d;
			l.x.globalAlpha = a; l.x.setTransform(c, e, -e, c, x * l.d, y * l.d);
			l.x.drawImage(img, (n % cfg.cols) * cw, Math.floor(n / cfg.cols) * ch, cw, ch, -s / 2, -s * q / 2, s, s * q);
			l.used = true;
		}
		function wipe(l) { if (l.used) { l.x.setTransform(1, 0, 0, 1, 0, 0); l.x.clearRect(0, 0, l.c.width, l.c.height); l.used = false; } }
		// How strong they are now: every listed section counts for the part of the screen it fills.
		function strength() {
			var b = 0, f = 0, rest = 1;
			places.forEach(function (p) {
				var r = p.el.getBoundingClientRect(), q = clamp((Math.min(r.bottom, H) - Math.max(r.top, 0)) / H, 0, rest);
				b += q * p.b; f += q * p.f; rest -= q;
			});
			return [b + rest * cfg.amount[0], f + rest * cfg.amount[1]];
		}

		measure();
		var burst = cfg.burst && !still && !editing && y0() < H * 0.4, t0 = burst ? null : -1e9, last = 0, sy = y0(), clock = 0;
		function fetchSheet() {
			return load(cfg.sheet).then(function (img) {
				sharp = img;
				if (cfg.count[1]) { soft = blurred(img); }
			});
		}
		if (burst) {
			build(); size(front, dpr(2));
			window.upwArrival.join(fetchSheet().catch(function () { burst = false; wall = []; }));
			window.upwArrival.go(function () { t0 = performance.now(); });
		} else {
			window.upwArrival.join(Promise.resolve());
			var get = function () { fetchSheet().catch(function () {}); };
			if (document.readyState === 'complete') { get(); } else { window.addEventListener('load', get); }
		}

		window.upwAnimRaf.add(function (now) {
			if (!el.isConnected) { back.c.remove(); front.c.remove(); if (watch) { watch.disconnect(); } if (ro) { ro.disconnect(); } window.removeEventListener('resize', later); return false; }
			var dt = Math.min(50, now - last || 16) / 1000; last = now;
			if (!sharp || t0 === null) { return; }
			var y = y0(), quiet = still || editing;
			sy = quiet || window.__upwLenis ? y : lerp(sy, y, 1 - Math.exp(-dt * 11));
			var v = y - sy, T = (performance.now() - t0) / 1000, grow = burst ? clamp((T - 0.7) / 1.2, 0, 1) : 1;
			if (!quiet) { clock += dt * cfg.speed; }
			var V = strength(), boxes = seen.map(function (q) { var b = q.el.getBoundingClientRect(); return [b.left + q.l, b.top + q.t, b.left + q.l + q.w, b.top + q.t + q.h]; });
			wipe(back); wipe(front);
			grow = 1 - Math.pow(1 - grow, 3);
			if (grow > 0) {
				stay.forEach(function (p) {
					var al = p.f ? V[1] : V[0], span = H * 1.5;
					if (al < 0.01) { return; }
					var Y = (((p.y * H * 1.4 - sy * p.p + clock * 9 * p.p) % span) + span) % span - H * 0.25, X = p.x * W + (quiet ? 0 : Math.sin(clock / 2.6 + p.r) * 10);
					if (!quiet) {
						var dx = X + p.ox - mx, dy = Y + p.oy - my, dd = Math.hypot(dx, dy) || 1, F = cfg.push && dd < 170 ? (1 - dd / 170) * 26 : 0;
						p.ox = lerp(p.ox, p.ox * 0.96 + dx / dd * F, 0.25); p.oy = lerp(p.oy, p.oy * 0.96 + dy / dd * F, 0.25);
						p.i += dt * p.w * 2 * cfg.speed + Math.abs(v) * 0.004 * p.w;
					}
					X += p.ox; Y += p.oy;
					if (Y < -p.s || Y > H + p.s) { return; }
					for (var i = 0; i < boxes.length && al > 0.01; i++) {
						var q = boxes[i], ex = Math.max(q[0] - X, 0, X - q[2]), ey = Math.max(q[1] - Y, 0, Y - q[3]);
						al = Math.min(al, clamp((Math.hypot(ex, ey) - p.s * 0.42) / Math.max(1, cfg.gap), 0, 1));
					}
					if (al > 0.01) { piece(p.f ? front : back, p.f ? soft : sharp, X, Y, p.s * grow, p.k, p.i, p.r, al); }
				});
			}
			if (wall.length) {
				wall.forEach(function (p) {
					var q = clamp((T - 0.42 - p.t) / 1.25, 0, 1), e = 1 - Math.pow(1 - q, 2.6);
					if (q >= 1) { return; }
					var shake = T < 0.42 ? Math.sin(T * 70 + p.i) * 1.6 * clamp(T / 0.42, 0, 1) : 0;
					piece(front, sharp, p.x + Math.cos(p.a) * p.d * e + shake, p.y + Math.sin(p.a) * p.d * e + e * e * H * 0.3, p.s * (1 + e * p.z * 1.2), p.k, p.i + e * p.w * 5, 0, 1);
				});
				if (T > 2) { wall = []; burst = false; size(front, dpr(1)); }
			}
		});

		if (cfg.push && !still) {
			window.addEventListener('pointermove', function (e) { if (e.pointerType === 'mouse') { mx = e.clientX; my = e.clientY; } }, { passive: true });
		}
		var timer = 0, ro = null;
		function later() { clearTimeout(timer); timer = setTimeout(measure, 120); }
		window.addEventListener('resize', later);
		if (window.ResizeObserver) { ro = new ResizeObserver(later); ro.observe(root); }
		if (document.fonts && document.fonts.ready) { document.fonts.ready.then(later); }
	}

	function run() { Array.prototype.forEach.call(document.querySelectorAll('.sc-loose[data-loose]'), setup); }
	function ready(fn) { document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn); }
	ready(run);
	if (editing && window.MutationObserver) {
		ready(function () { var t; new MutationObserver(function () { clearTimeout(t); t = setTimeout(run, 60); }).observe(document.body, { childList: true, subtree: true }); });
	}
	window.fwShortcodeInit = window.fwShortcodeInit || [];
	window.fwShortcodeInit.push(function () { run(); });
})();
