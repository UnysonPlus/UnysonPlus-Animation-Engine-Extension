/**
 * Animation Engine — Travelling Picture. One see-through film that stays on screen down the whole page. Its
 * stops are tied to sections: between two of them its pictures run evenly with the scroll while its place and
 * size glide. The picture is drawn once per change on a canvas that the browser then moves by itself.
 *
 * The layer is moved into the page's content element, so no section can trap it; content with the class
 * upw-in-front sits over it. After the last stop's section it leaves with the page.
 * Rides the shared frame scheduler (window.upwAnimRaf) and picture loader (window.upwFrames).
 */
(function () {
	'use strict';
	if (typeof window === 'undefined' || typeof document === 'undefined') { return; }
	var editing = /[?&]fw-live-editor(-frame)?=/.test(location.search);
	function clamp(v, a, b) { return v < a ? a : (v > b ? b : v); }
	function lerp(a, b, t) { return a + (b - a) * t; }
	function reduced() { return (window.upwTravelCfg || {}).reducedMotion !== false && window.upwReduceMotion(); }
	function make(tag, cls, into) { var e = document.createElement(tag); e.className = cls; into.appendChild(e); return e; }
	function find(s) {
		if (!s) { return null; }
		var id = document.getElementById(s.replace(/^#/, ''));
		if (id) { return id; }
		try { return document.querySelector(s); } catch (e) { return null; }
	}

	function setup(el) {
		if (el.__travel) { return; }
		el.__travel = true;
		var cfg; try { cfg = JSON.parse(el.getAttribute('data-travel')); } catch (e) { return; }
		var still = reduced(), small = window.upwIsMobile();
		var list = small && cfg.phone.length ? cfg.phone : cfg.frames, n = list.length;
		var root = el.closest('.fw-page-builder-content') || el.closest('main') || document.body;
		root.classList.add('upw-depth');
		var layer = make('div', 'sc-travel__layer', editing ? el : root);
		if (cfg.alt) { layer.setAttribute('role', 'img'); layer.setAttribute('aria-label', cfg.alt); } else { layer.setAttribute('aria-hidden', 'true'); }
		var probe = make('i', 'sc-travel__vh', layer), group = make('div', 'sc-travel__group', layer);
		var steam = cfg.steam && !still ? make('canvas', 'sc-travel__steam', group) : null, sc = steam && steam.getContext('2d');
		var canvas = make('canvas', 'sc-travel__film', group), ctx = canvas.getContext('2d');

		var W = 1, H = 1, phone = false, unit = 1, big = 1, ratio = 1, natural = 0, marks = [], leave = Infinity, dirty = true;
		function y0() { return window.pageYOffset || document.documentElement.scrollTop || 0; }

		// Where on the page each stop is: [scroll position, share of the film, across, down, size].
		function measure() {
			W = layer.clientWidth || window.innerWidth; H = probe.offsetHeight || window.innerHeight;
			phone = window.upwIsMobile();
			unit = Math.min(W * (phone ? 1 : 0.72), H * 1.06);
			var doc = document.documentElement, max = Math.max(0, doc.scrollHeight - H), y = y0(), last = null, prev = 0;
			marks = [];
			cfg.stops.forEach(function (s) {
				if (s.o !== 'all' && (s.o === 'phone') !== phone) { return; }
				var sec = find(s.s), top = 0, h = doc.scrollHeight;
				if (s.s && !sec) { return; }
				if (sec) { var r = sec.getBoundingClientRect(); top = r.top + y; h = r.height; }
				var at = clamp(top + Math.max(0, h - H) * s.a + s.n * H, prev, Math.max(prev, max));
				prev = at; last = sec ? top + Math.max(0, h - H) : Infinity;
				marks.push([at, s.f].concat(phone ? s.p : s.d));
			});
			leave = last === null ? Infinity : Math.max(last, prev);
			// Less motion: one still picture where it begins, which scrolls away with the page.
			if (still && marks.length) {
				marks.length = 1; leave = Infinity;
				var up = layer.offsetParent;
				layer.style.position = 'absolute'; layer.style.bottom = 'auto';
				layer.style.top = marks[0][0] - (up && up !== document.body ? up.getBoundingClientRect().top + y : 0) + 'px';
			}
			big = 0; marks.forEach(function (m) { big = Math.max(big, m[4]); }); big = Math.max(1, big * unit);
			fit();
		}
		// The canvas holds the picture at the largest size it is ever shown.
		function fit() {
			var d = Math.min(window.devicePixelRatio || 1, 2), h = Math.max(1, Math.round(Math.min(natural || 1, big * d))), w = Math.max(1, Math.round(h * ratio));
			if (canvas.width !== w || canvas.height !== h) { canvas.width = w; canvas.height = h; }
			canvas.style.cssText = 'width:' + big * ratio + 'px;height:' + big + 'px;left:' + -big * ratio / 2 + 'px;top:' + -big / 2 + 'px';
			if (steam) {
				// From just under its start to well above the picture; small, since steam has no detail.
				if (steam.width !== 200) { steam.width = 200; steam.height = 250; }
				steam.style.cssText = 'width:' + big * 0.8 + 'px;height:' + big + 'px;left:' + -big * 0.4 + 'px;top:' + -big * 0.95 + 'px';
			}
			dirty = true;
		}
		function place(y) {
			var i = 0;
			while (i < marks.length - 1 && y >= marks[i + 1][0]) { i++; }
			var a = marks[i], b = marks[i + 1];
			if (!b || y <= a[0]) { return a; }
			var t = clamp((y - a[0]) / Math.max(1, b[0] - a[0]), 0, 1), e = t * t * (3 - 2 * t);
			return a.map(function (v, k) { return lerp(v, b[k], k === 1 ? t : e); });
		}

		function repaint() { dirty = true; }
		function index(share) { return Math.round(share * (n - 1)); }
		measure();
		var opts = { el: layer, frames: list, paint: repaint, wait: true };
		if (still) { opts.order = marks.map(function (m) { return index(m[1]); }); } // the only one it loads
		var film = window.upwFrames(opts);

		// The entrance: only for someone who opens the page at its top.
		var entrance = cfg.arrives && !still && !editing && y0() < H * 0.4;
		var ins = small && cfg.arriveP.length ? cfg.arriveP : cfg.arrive, intro = null, t0 = entrance ? null : 0;
		if (entrance && ins.length) {
			intro = window.upwFrames({ el: layer, frames: ins, paint: repaint, order: ins.map(function (u, i) { return i; }) });
			intro.load(0); intro.focus(0);
		}
		var begin = marks.length ? index(place(y0())[1]) : 0;
		film.load(begin); film.focus(begin);
		window.upwArrival.join(new Promise(function (ok) {
			if (!entrance) { ok(); return; }
			(function wait() {
				if (intro ? ins.every(function (u, i) { return intro.has(i); }) : film.nearest(0) >= 0) { (document.fonts && document.fonts.ready || Promise.resolve()).then(ok, ok); }
				else { setTimeout(wait, 60); }
			})();
		}));
		if (entrance) { window.upwArrival.go(function () { t0 = performance.now(); }); }

		var sy = y0(), last = 0, shown = '', puffs = [], lastT = '', seen = null;
		function draw(pic, key) {
			if (!pic || (!dirty && key === shown)) { return; }
			var nw = pic.width || pic.naturalWidth, nh = pic.height || pic.naturalHeight;
			if (!natural) { natural = nh; ratio = nw / nh; fit(); }
			dirty = false; shown = key;
			ctx.clearRect(0, 0, canvas.width, canvas.height);
			ctx.imageSmoothingQuality = 'high';
			ctx.drawImage(pic, 0, 0, canvas.width, canvas.height);
		}
		// One soft puff, drawn once. Stamping it is light, and unlike a faint gradient per puff it leaves no
		// dither pattern, which would show as a weave when the small canvas is enlarged.
		var puff = null;
		function stamp() {
			puff = document.createElement('canvas'); puff.width = puff.height = 128;
			var x = puff.getContext('2d'), g = x.createRadialGradient(64, 64, 0, 64, 64, 64);
			for (var i = 0; i <= 8; i++) { g.addColorStop(i / 8, 'rgba(' + cfg.steam.rgb + ',' + (1 - i / 8) + ')'); }
			x.fillStyle = g; x.fillRect(0, 0, 128, 128);
		}
		function steaming(dt, now, share, v, size) {
			var S = steam.height, until = cfg.steam.until, show = until > 1 ? 1 : clamp((until - share) / 0.18, 0, 1);
			if (!show && !puffs.length) { return; }
			if (!puff) { stamp(); }
			if (show > 0 && puffs.length < 26 && Math.random() < dt * 13) {
				puffs.push({ x: (Math.random() - 0.5) * cfg.steam.w, a: 0, l: 3 + Math.random() * 2, d: (Math.random() - 0.5) * 0.1, s: 0.035 + Math.random() * 0.04 });
			}
			sc.setTransform(1, 0, 0, 1, 0, 0); sc.clearRect(0, 0, steam.width, S);
			puffs = puffs.filter(function (p) { return (p.a += dt) < p.l; });
			puffs.forEach(function (p) {
				var q = p.a / p.l, r = S * (p.s + 0.07 * q), al = 0.085 * Math.sin(Math.PI * q) * show;
				if (al < 0.002) { return; }
				var x = steam.width / 2 + (p.x + p.d * q + 0.035 * q * Math.sin(q * 7 + now / 900 + p.x * 9)) * S;
				var y = S * (0.95 - cfg.steam.y - 0.42 * q - clamp(v * 0.4 * q / size, -0.3, 0.3));
				sc.setTransform(1, 0, 0, 2.1, x, y); sc.globalAlpha = al;
				sc.drawImage(puff, -r, -r, 2 * r, 2 * r);
			});
		}

		window.upwAnimRaf.add(function (now) {
			if (!el.isConnected) { film.stop(); if (intro) { intro.stop(); } layer.remove(); if (ro) { ro.disconnect(); } window.removeEventListener('resize', later); return false; }
			var dt = Math.min(50, now - last || 16) / 1000; last = now;
			if (t0 === null || !marks.length) { return; } // waiting for the entrance, or nowhere to be
			var y = y0(), soft = cfg.smooth && !still && !editing && !window.__upwLenis;
			sy = soft ? lerp(sy, y, 1 - Math.exp(-dt * 11)) : y;
			if (Math.abs(sy - y) < 0.1) { sy = y; }
			var K = place(sy), at = index(K[1]), x = K[2] * W, py = K[3] * H - Math.max(0, sy - leave), z = K[4], inn = 1;
			if (entrance) {
				var T = (performance.now() - t0) / 1000;
				inn = clamp((T - 0.35) / cfg.time, 0, 1);
				if (T < 0.3 && sy < H * 0.3) { return; }
				if (inn >= 1 || sy >= H * 0.3) { entrance = false; inn = 1; seen = intro; intro = null; }
			}
			if (inn < 1 && cfg.from < 1) {
				var e = 1 - Math.pow(1 - inn, 3);
				z *= lerp(cfg.from, 1, e) * (1 + 0.06 * Math.sin(Math.PI * clamp((inn - 0.5) * 2, 0, 1)));
				py += lerp(H * 0.1, 0, e);
			}
			var S = unit * z, out = x + S * ratio / 2 < 0 || x - S * ratio / 2 > W || py + S / 2 < 0 || py - S / 2 > layer.clientHeight;
			if (intro) {
				var i = Math.min(ins.length - 1, Math.floor(inn * ins.length)); intro.focus(i);
				var ni = intro.nearest(i); if (ni >= 0) { draw(intro.pic[ni], 'i' + ni); }
			} else {
				film.focus(at);
				var nf = film.nearest(at);
				if (nf >= 0 && !out) { draw(film.pic[nf], 'f' + nf); }
				if (nf >= 0 && seen) { seen.stop(); seen = null; }
			}
			// It settles as it comes to the last stop.
			var m = marks.length > 1 ? marks[marks.length - 2][0] : Infinity, calm = sy <= m ? 1 : clamp(1 - (sy - m) / Math.max(1, marks[marks.length - 1][0] - m), 0.2, 1);
			var bob = still || editing ? 0 : Math.sin(now / 1400) * cfg.bob * calm;
			if (steam && !out && inn >= 1) { steaming(dt, now, K[1], y - sy, S); }
			var tr = out || !natural ? 'hide' : 'translate3d(' + x.toFixed(2) + 'px,' + (py + bob).toFixed(2) + 'px,0) scale(' + (S / big).toFixed(5) + ')';
			if (tr !== lastT) {
				group.style.visibility = tr === 'hide' ? 'hidden' : 'visible';
				if (tr !== 'hide') { group.style.transform = tr; }
				lastT = tr;
			}
		});

		// The page's height changes as pictures, fonts and pinned sections settle: measure again.
		var timer = 0, ro = null;
		function later() { clearTimeout(timer); timer = setTimeout(measure, 80); }
		window.addEventListener('resize', later);
		window.addEventListener('load', later);
		if (window.ResizeObserver) { ro = new ResizeObserver(later); ro.observe(root); }
	}

	function run() { Array.prototype.forEach.call(document.querySelectorAll('.sc-travel[data-travel]'), setup); }
	function ready(fn) { document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn); }
	ready(run);
	if (editing && window.MutationObserver) {
		ready(function () { var t; new MutationObserver(function () { clearTimeout(t); t = setTimeout(run, 60); }).observe(document.body, { childList: true, subtree: true }); });
	}
	window.fwShortcodeInit = window.fwShortcodeInit || [];
	window.fwShortcodeInit.push(function () { run(); });
})();
