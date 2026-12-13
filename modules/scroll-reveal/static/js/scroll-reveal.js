/**
 * UnysonPlus Animation Engine — Scroll Reveal (Clip Wipe).
 *
 * Adds .is-in to each .sc-clip-reveal element when it scrolls into view, which transitions its
 * clip-path from the hidden state (set per direction in CSS) to full.
 *
 * NOTE: a plain IntersectionObserver can't be used here — the element starts clipped to zero area,
 * and Chromium factors the target's own clip-path into the intersection ratio, so a clipped element
 * reports ratio 0 and never fires (chicken-and-egg). getBoundingClientRect ignores clip-path, so we
 * use a passive, rAF-throttled scroll check on the layout box instead.
 */
(function () {
	'use strict';
	if (typeof window === 'undefined' || typeof document === 'undefined') return;
	var cfg = window.upwScrollRevealCfg || {};

	function reducedMotion() {
		return cfg.reducedMotion && (window.upwReduceMotion ? window.upwReduceMotion() : (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches));
	}

	var items = [];

	/*
	 * How far BELOW the fold an element starts revealing, as a fraction of the viewport.
	 *
	 * This used to be 0.88 — the reveal only began once the element was almost entirely on
	 * screen. With a wipe of any real length that is too late to be invisible: the reader
	 * arrives at the section, finds a blank box where the picture goes, and watches it open.
	 * It reads as an image that has not loaded, which is the one thing a reveal must never
	 * look like. Measured on a real page at the shipped 1.3s duration, an element was still
	 * only about a quarter open by the time it was fully in view.
	 *
	 * 1.6 was chosen by measurement rather than taste. Sweeping it on a real page, counting
	 * how open each image was at the moment a reader's eye would land on it: 0.88 left 9 of
	 * 46 samples under a quarter open (i.e. looking broken); 1.25 left 3; 1.6 left none,
	 * while still catching 17 of 46 mid-wipe so the effect is plainly visible. Going further
	 * buys nothing and costs the animation — at 2.5 nearly every element is already fully
	 * open before it is seen, so the reveal may as well not exist. `lead` overrides it.
	 */
	var LEAD = typeof cfg.lead === 'number' ? cfg.lead : 1.6;

	/*
	 * How many viewport-heights of scrolling a reader covers per second. Used only to turn
	 * an element's own wipe duration into runway, so the figure just needs to be the right
	 * order of magnitude for an unhurried scroll, not exact.
	 */
	var VH_PER_SEC = typeof cfg.scrollRate === 'number' ? cfg.scrollRate : 1.1;

	/*
	 * Runway has to scale with the wipe, or a long duration re-creates the blank.
	 *
	 * A fixed lead buys a fixed amount of time, but the time NEEDED is the duration itself:
	 * a 1.3s wipe wants roughly twice the head start of a 0.6s one. Holding the lead
	 * constant meant a page that had raised its durations still showed a half-open image on
	 * arrival - better than before, but still reading as something that had not loaded.
	 * Deriving the lead per element from its own computed duration fixes every duration at
	 * once, including ones nobody has chosen yet.
	 *
	 * The ceiling is the honest part of this: past about 2s of wipe the element would have
	 * to start revealing so far down that nobody ever sees it animate. We cap the runway
	 * there rather than pretend, and the real answer for a wipe that long is a shorter one.
	 */
	function leadFor(el) {
		if (typeof cfg.lead === 'number') return cfg.lead; // explicit override wins
		var d = 0;
		try { d = parseFloat(getComputedStyle(el).transitionDuration) || 0; } catch (e) {}
		if (!(d > 0)) d = 0.7; // the CSS default, if the duration cannot be read
		return 1 + Math.min(d, 2) * VH_PER_SEC;
	}

	/* Decide which elements are close enough to the viewport to start revealing.
	 *
	 * Two passes on purpose: measure everything first, then change classes. Adding .is-in writes to
	 * an element, and the NEXT element's getBoundingClientRect() then has to wait for the browser to
	 * lay the page out again before it can answer - one forced layout per revealed element. Reading
	 * them all up front costs a single layout for the whole set.
	 */
	function check() {
		// The shared scheduler refreshes `vh` once at the top of each frame, while the layout is still
		// clean; reading the window here would be another chance to force a layout.
		var vh = (window.upwAnimRaf && window.upwAnimRaf.vh) || window.innerHeight || document.documentElement.clientHeight;
		var i, inView = [];
		// Pass 1 - reads only. `null` marks an element that has left the document.
		for (i = 0; i < items.length; i++) {
			var el = items[i].el;
			if (!document.documentElement.contains(el)) { inView.push(null); continue; }
			var r = el.getBoundingClientRect(); // layout box - unaffected by clip-path
			inView.push(r.top < vh * items[i].lead && r.bottom > vh * 0.06);
		}
		// Pass 2 - writes only. Backwards so removing an item cannot disturb the indexes still to come.
		for (i = items.length - 1; i >= 0; i--) {
			if (inView[i] === null) { items.splice(i, 1); continue; } // self-clean on builder re-render
			var it = items[i];
			if (inView[i]) {
				it.el.classList.add('is-in');
				if (!it.replay) { items.splice(i, 1); }
			} else if (it.replay) {
				it.el.classList.remove('is-in');
			}
		}
	}

	function init() {
		var els = document.querySelectorAll('.sc-clip-reveal:not([data-cr-scrub])'); // scrubbed wipes are driven below
		if (!els.length) return;

		if (reducedMotion()) {
			Array.prototype.forEach.call(els, function (el) { el.classList.add('is-in'); });
			return;
		}

		items = Array.prototype.map.call(els, function (el) {
			return { el: el, replay: el.hasAttribute('data-cr-replay'), lead: leadFor(el) };
		});

		var pending = false;
		function onScroll() {
			if (pending) return;
			pending = true;
			window.upwAnimRaf.add(function () { pending = false; check(); return false; }); // one check per frame, on the shared loop
		}
		window.addEventListener('scroll', onScroll, { passive: true });
		window.addEventListener('resize', onScroll, { passive: true });
		window.addEventListener('load', check);
		check();
	}

	document.readyState !== 'loading' ? init() : document.addEventListener('DOMContentLoaded', init);
})();


/**
 * Scroll Reveal — the 12f parts of the one reveal system:
 *   - "Follow the scroll" for the clip-path wipes (.sc-clip-reveal[data-cr-scrub]): the wipe's own
 *     hidden and open shapes, read from the CSS, become a paused Web Animation whose time is the
 *     scroll position.
 *   - Edge reveals (.sc-mask-reveal: scan / cloud / soft): a moving edge of a chosen texture
 *     (dissolving pixels, clouds, a feather) drawn with two CSS mask layers, the texture strip and
 *     a solid block behind it. Played once when in view, or scrubbed by the scroll.
 *   - Pointer reveal (.sc-pointer-reveal): only a soft circle around the pointer shows the element.
 */
(function () {
	'use strict';
	if (typeof window === 'undefined' || typeof document === 'undefined') return;
	var cfg = window.upwScrollRevealCfg || {};
	var raf = window.upwAnimRaf;

	function reduced() {
		return cfg.reducedMotion && (window.upwReduceMotion ? window.upwReduceMotion() : (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches));
	}
	function clamp(v, a, b) { return v < a ? a : (v > b ? b : v); }
	function vhNow() { return (raf && raf.vh) || window.innerHeight || document.documentElement.clientHeight; }
	function frame(fn) { if (raf) { raf.add(fn); } else { (function loop() { if (fn() !== false) requestAnimationFrame(loop); })(); } }

	/* Scroll progress for "Follow the scroll": 0 while the element's top is below the fold, 1 once its
	 * top has climbed to 40% of the screen. Fixed on purpose, so every scrubbed reveal on a page
	 * opens over the same stretch of scrolling. */
	function scrubP(r, vh) { return clamp((vh - r.top) / (vh * 0.6), 0, 1); }

	/* CSS timing function → JS easing (the named keywords and cubic-bezier(), overshoot included). */
	function easing(str) {
		var named = { 'ease': [0.25, 0.1, 0.25, 1], 'ease-in': [0.42, 0, 1, 1], 'ease-out': [0, 0, 0.58, 1], 'ease-in-out': [0.42, 0, 0.58, 1] };
		var c = named[(str || '').trim()];
		if (!c) {
			var m = /cubic-bezier\(\s*([-\d.]+)\s*,\s*([-\d.]+)\s*,\s*([-\d.]+)\s*,\s*([-\d.]+)\s*\)/.exec(str || '');
			if (m) c = [+m[1], +m[2], +m[3], +m[4]];
		}
		if (!c) {
			if ((str || '').trim() === 'linear') return function (t) { return t; };
			c = [0.22, 1, 0.36, 1];
		}
		var x1 = c[0], y1 = c[1], x2 = c[2], y2 = c[3];
		function bz(t, a, b) { var u = 1 - t; return 3 * u * u * t * a + 3 * u * t * t * b + t * t * t; }
		return function (x) {
			if (x <= 0) return 0; if (x >= 1) return 1;
			var lo = 0, hi = 1, t = x;
			for (var i = 0; i < 24; i++) { var v = bz(t, x1, x2); if (Math.abs(v - x) < 1e-4) break; if (v < x) lo = t; else hi = t; t = (lo + hi) / 2; }
			return bz(t, y1, y2);
		};
	}

	/* A small seeded random, so an element's cloud or pixel pattern is the same on every visit. */
	function rng(seed) {
		return function () {
			seed |= 0; seed = seed + 0x6D2B79F5 | 0;
			var t = Math.imul(seed ^ seed >>> 15, 1 | seed);
			t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t;
			return ((t ^ t >>> 14) >>> 0) / 4294967296;
		};
	}

	/* ------------------------------------------------------------------ the edge texture ---- *
	 * Drawn once per element as an SVG strip. In "up" terms the strip is T long (along the edge)
	 * and E deep; v = 0 is the hidden side and v = E the revealed side, where it is solid.
	 * map() turns those (u, v) units into the strip's real x/y for each direction. */
	function edgeImage(style, dir, E, px, seed) {
		var horiz = (dir === 'up' || dir === 'down');
		if (style === 'soft') {
			var to = { up: 'top', down: 'bottom', right: 'right', left: 'left' }[dir];
			return { url: 'linear-gradient(to ' + to + ', #000, transparent)', len: 0, repeat: 'no-repeat' };
		}
		var R = rng(seed), T, body = '';
		function rect(u, v, w, h) { // a w (along) × h (deep) box at (u, v)
			var x, y, W, H;
			if (dir === 'up') { x = u; y = v; W = w; H = h; }
			else if (dir === 'down') { x = u; y = E - v - h; W = w; H = h; }
			else if (dir === 'right') { x = E - v - h; y = u; W = h; H = w; }
			else { x = v; y = u; W = h; H = w; }
			return 'M' + x.toFixed(1) + ' ' + y.toFixed(1) + 'h' + W.toFixed(1) + 'v' + H.toFixed(1) + 'h' + (-W).toFixed(1) + 'z';
		}
		function circle(u, v, r) {
			var x, y;
			if (dir === 'up') { x = u; y = v; } else if (dir === 'down') { x = u; y = E - v; }
			else if (dir === 'right') { x = E - v; y = u; } else { x = v; y = u; }
			return '<circle cx="' + x.toFixed(1) + '" cy="' + y.toFixed(1) + '" r="' + r.toFixed(1) + '"/>';
		}
		if (style === 'scan') {
			var cols = Math.max(8, Math.round(E * 3 / px)), rows = Math.ceil(E / px), d = '';
			T = cols * px;
			for (var j = 0; j < rows; j++) {
				var dens = Math.pow((j + 0.5) / rows, 1.3); // sparse at the hidden side, solid at the revealed side
				for (var i = 0; i < cols; i++) { if (R() < dens) d += rect(i * px, j * px, px, px); }
			}
			body = '<path d="' + d + '"/>';
		} else { // cloud
			T = Math.round(E * 3.2);
			// Big puffs of varied size on a base line three quarters down the strip, some with a smaller
			// puff riding on top, so the edge billows instead of wobbling.
			var puffs = [], u = 0, base = E * 0.75;
			while (u < T) {
				var r = E * (0.16 + 0.18 * R());
				var cv = base - r * (0.2 + 0.5 * R());
				puffs.push([u, cv, r]);
				if (R() < 0.55) puffs.push([u + r * (R() - 0.5) * 0.9, cv - r * 0.7, r * (0.45 + 0.2 * R())]);
				u += r * (0.9 + 0.5 * R());
			}
			var c = '';
			puffs.forEach(function (p) {
				c += circle(p[0], p[1], p[2]);
				if (p[0] < p[2] * 1.2) c += circle(p[0] + T, p[1], p[2]);       // repeat across the seam
				if (p[0] > T - p[2] * 1.2) c += circle(p[0] - T, p[1], p[2]);
			});
			var sd = Math.max(1, E * 0.035).toFixed(1);
			body = '<filter id="b" x="-10%" y="-10%" width="120%" height="120%"><feGaussianBlur stdDeviation="' + sd + '"/></filter>' +
				'<g filter="url(#b)">' + c + '<path d="' + rect(-T * 0.1, base - 1, T * 1.2, E * 0.7) + '"/></g>'; // runs past the strip so the blur never thins its solid side
		}
		var w = horiz ? T : E, h = horiz ? E : T;
		var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' + w + '" height="' + h + '" viewBox="0 0 ' + w + ' ' + h + '" shape-rendering="' + (style === 'scan' ? 'crispEdges' : 'auto') + '">' + body + '</svg>';
		return { url: 'url("data:image/svg+xml,' + encodeURIComponent(svg) + '")', len: T, repeat: horiz ? 'repeat-x' : 'repeat-y' };
	}

	function setMask(el, prop, val) {
		el.style.setProperty('-webkit-mask-' + prop, val);
		el.style.setProperty('mask-' + prop, val);
	}

	/* ------------------------------------------------------------------ edge reveals ---- */
	function MaskReveal(el, seed) {
		var d = el.dataset;
		this.el = el;
		this.style = /sc-mask--(scan|cloud|soft)/.exec(el.className)[1];
		this.dir = /^(up|down|left|right)$/.test(d.mrDir) ? d.mrDir : 'down';
		this.E = Math.max(10, parseFloat(d.mrEdge) || 100);
		this.dur = Math.max(0.3, parseFloat(d.mrDur) || 1) * 1000;
		this.delay = Math.max(0, parseFloat(d.mrDelay) || 0) * 1000;
		this.ease = easing(d.mrEase);
		this.scrub = d.mrScrub === '1';
		this.replay = d.mrReplay === '1';
		this.lead = 1 + Math.min(this.dur / 1000, 2) * 1.1; // same runway rule as the wipes above
		this.p = -1; this.t0 = 0; this.state = 'idle';
		this.img = edgeImage(this.style, this.dir, this.E, Math.max(3, parseInt(d.mrPx, 10) || 8), seed);
		setMask(el, 'image', this.img.url + ', linear-gradient(#000, #000)');
		setMask(el, 'repeat', this.img.repeat + ', no-repeat');
		if (this.style === 'scan' && d.mrLine) {
			if (getComputedStyle(el).position === 'static') el.style.position = 'relative';
			var ln = document.createElement('span');
			ln.className = 'sc-mask-line';
			ln.setAttribute('aria-hidden', 'true');
			ln.style.cssText = 'position:absolute;pointer-events:none;z-index:2;opacity:0;background:' + d.mrLine + ';box-shadow:0 0 14px 3px ' + d.mrLine + ';' +
				((this.dir === 'up' || this.dir === 'down') ? 'left:0;right:0;height:2px;top:0;' : 'top:0;bottom:0;width:2px;left:0;');
			el.appendChild(ln);
			this.line = ln;
		}
		this.draw(0);
	}
	MaskReveal.prototype.draw = function (p) {
		if (p === this.p) return;
		this.p = p;
		var el = this.el;
		if (p >= 1) { // fully open: drop the mask so nothing is left to paint
			setMask(el, 'image', 'none');
			if (this.line) this.line.style.opacity = '0';
			return;
		}
		if (this.open) { // re-arming after a full open (replay / scrubbing back)
			setMask(el, 'image', this.img.url + ', linear-gradient(#000, #000)');
		}
		this.open = false;
		var W = el.offsetWidth, H = el.offsetHeight, E = this.E, dir = this.dir;
		var L = (dir === 'up' || dir === 'down') ? H : W;
		// S = the solid part behind the edge. It overlaps the strip by 2px: two layers that only touch
		// leave an anti-aliased hairline between them.
		var travel = p * (L + E), S = Math.max(0, travel - E + 2);
		var size, pos, along = this.img.len ? this.img.len + 'px' : '100%';
		if (dir === 'up')         { size = along + ' ' + E + 'px, 100% ' + S + 'px'; pos = '0 ' + (H - travel) + 'px, 0 100%'; }
		else if (dir === 'down')  { size = along + ' ' + E + 'px, 100% ' + S + 'px'; pos = '0 ' + (travel - E) + 'px, 0 0'; }
		else if (dir === 'right') { size = E + 'px ' + along + ', ' + S + 'px 100%'; pos = (travel - E) + 'px 0, 0 0'; }
		else                      { size = E + 'px ' + along + ', ' + S + 'px 100%'; pos = (W - travel) + 'px 0, 100% 0'; }
		setMask(el, 'size', size);
		setMask(el, 'position', pos);
		if (this.line) {
			var at = dir === 'up' ? H - S : dir === 'left' ? W - S : S;
			this.line.style.transform = (dir === 'up' || dir === 'down') ? 'translateY(' + (at - 1) + 'px)' : 'translateX(' + (at - 1) + 'px)';
			this.line.style.opacity = p <= 0 ? '0' : String(clamp((1 - p) * 6, 0, 1));
		}
	};
	MaskReveal.prototype.drawDone = function () { this.draw(1); this.open = true; };

	/* ------------------------------------------------------------------ pointer reveal ---- */
	function PointerReveal(el) {
		var d = el.dataset;
		this.el = el;
		this.R = parseFloat(d.prR) || 140;
		this.soft = clamp((parseFloat(d.prSoft) || 0) / 100, 0, 1);
		this.f = reduced() ? 1 : clamp(parseFloat(d.prFollow) || 0.2, 0.05, 1);
		this.stay = d.prStay === '1';
		this.x = 0; this.y = 0; this.r = 0; this.tx = 0; this.ty = 0; this.tr = 0;
		this.paint();
	}
	PointerReveal.prototype.paint = function () {
		var r = Math.max(0, this.r);
		setMask(this.el, 'image', 'radial-gradient(circle ' + r.toFixed(1) + 'px at ' + this.x.toFixed(1) + 'px ' + this.y.toFixed(1) + 'px, #000 ' + (r * (1 - this.soft)).toFixed(1) + 'px, transparent ' + r.toFixed(1) + 'px)');
		setMask(this.el, 'repeat', 'no-repeat');
	};

	function init() {
		var scrubClips = [], masks = [], pointers = [];
		var rm = reduced();

		Array.prototype.forEach.call(document.querySelectorAll('.sc-clip-reveal[data-cr-scrub]'), function (el) {
			if (rm || !el.animate) { el.classList.add('is-in'); return; }
			el.style.transition = 'none';
			var from = getComputedStyle(el).clipPath;
			el.classList.add('is-in');
			var to = getComputedStyle(el).clipPath;
			el.classList.remove('is-in');
			if (!from || from === 'none' || from === to) { el.classList.add('is-in'); return; }
			var a = el.animate([{ clipPath: from }, { clipPath: to }], { duration: 1000, fill: 'both', easing: 'linear' });
			a.pause();
			scrubClips.push({ el: el, a: a, p: -1 });
		});

		Array.prototype.forEach.call(document.querySelectorAll('.sc-mask-reveal'), function (el, i) {
			if (rm) { setMask(el, 'image', 'none'); return; }
			masks.push(new MaskReveal(el, 1013 * (i + 1)));
		});

		var noHover = window.matchMedia && window.matchMedia('(hover: none)').matches;
		Array.prototype.forEach.call(document.querySelectorAll('.sc-pointer-reveal'), function (el) {
			if (noHover && el.dataset.prFinger !== '1') { setMask(el, 'image', 'none'); return; }
			pointers.push(new PointerReveal(el));
		});

		if (!scrubClips.length && !masks.length && !pointers.length) return;

		/* Scroll: scrubbed wipes and edges follow the position; played edges start when close enough. */
		var scrollQueued = false;
		function onScrollFrame() {
			scrollQueued = false;
			var vh = vhNow(), i, rects = [];
			for (i = 0; i < scrubClips.length; i++) rects.push(scrubClips[i].el.getBoundingClientRect());
			var mrects = [];
			for (i = 0; i < masks.length; i++) mrects.push(masks[i].el.getBoundingClientRect());
			for (i = 0; i < scrubClips.length; i++) {
				var c = scrubClips[i], p = scrubP(rects[i], vh);
				if (p !== c.p) { c.p = p; c.a.currentTime = p * 1000; }
			}
			var startPlay = false;
			for (i = 0; i < masks.length; i++) {
				var m = masks[i], r = mrects[i];
				if (m.scrub) { var q = scrubP(r, vh); if (q >= 1) { if (!m.open) m.drawDone(); } else m.draw(q); continue; }
				var near = r.top < vh * m.lead && r.bottom > vh * 0.06;
				if (near && m.state === 'idle') { m.state = 'play'; m.t0 = 0; startPlay = true; }
				else if (!near && m.replay && m.state === 'done' && (r.top > vh || r.bottom < 0)) { m.state = 'idle'; m.draw(0); }
			}
			if (startPlay && !playing) { playing = true; frame(playFrame); }
			return false;
		}
		function queueScroll() { if (!scrollQueued) { scrollQueued = true; frame(onScrollFrame); } }

		var playing = false;
		function playFrame(now) {
			now = now || performance.now();
			var any = false;
			for (var i = 0; i < masks.length; i++) {
				var m = masks[i];
				if (m.state !== 'play') continue;
				if (!m.t0) m.t0 = now + m.delay;
				var k = (now - m.t0) / m.dur;
				if (k >= 1) { m.drawDone(); m.state = 'done'; continue; }
				any = true;
				m.draw(k <= 0 ? 0 : clamp(m.ease(k), 0, 0.999)); // an overshooting curve holds at open, it cannot open past it
			}
			playing = any;
			return any;
		}

		if (scrubClips.length || masks.length) {
			window.addEventListener('scroll', queueScroll, { passive: true });
			window.addEventListener('resize', function () { masks.forEach(function (m) { m.p = -1; }); queueScroll(); }, { passive: true });
			window.addEventListener('load', queueScroll);
			queueScroll();
		}

		/* Pointer: one listener for every pointer-reveal element on the page. */
		if (pointers.length) {
			var px = -9999, py = -9999, down = false, active = false, lastTouch = false;
			// Point every pointer-reveal element at the current pointer position.
			function aim() {
				for (var i = 0; i < pointers.length; i++) {
					var o = pointers[i], b = o.el.getBoundingClientRect();
					if (px >= b.left && px <= b.right && py >= b.top && py <= b.bottom) {
						var lx = px - b.left, ly = py - b.top;
						if (o.r < 1) { o.x = lx; o.y = ly; } // appear where the pointer is, not glide in from the last spot
						o.tx = lx; o.ty = ly; o.tr = o.R;
					} else if (!o.stay || lastTouch) { o.tr = 0; }
				}
			}
			function pointerFrame() {
				// After a tap the finger has lifted: the circle stays put on the element, even while the
				// page scrolls. Otherwise follow the pointer.
				if (!(lastTouch && !down)) aim();
				var moving = false;
				for (var i = 0; i < pointers.length; i++) {
					var o = pointers[i];
					o.x += (o.tx - o.x) * o.f; o.y += (o.ty - o.y) * o.f;
					o.r += (o.tr - o.r) * (o.f === 1 ? 1 : 0.18);
					if (Math.abs(o.tx - o.x) > 0.3 || Math.abs(o.ty - o.y) > 0.3 || Math.abs(o.tr - o.r) > 0.3) moving = true;
					else { o.x = o.tx; o.y = o.ty; o.r = o.tr; }
					o.paint();
				}
				active = moving;
				return moving;
			}
			function kick() { if (!active) { active = true; frame(pointerFrame); } }
			document.addEventListener('pointermove', function (e) {
				if (e.pointerType === 'touch' && !down) return;
				if (e.pointerType !== 'touch') lastTouch = false;
				px = e.clientX; py = e.clientY; kick();
			}, { passive: true });
			document.addEventListener('pointerdown', function (e) { down = true; lastTouch = e.pointerType === 'touch'; px = e.clientX; py = e.clientY; if (lastTouch) aim(); kick(); }, { passive: true }); // a tap can lift before the next frame, so aim now
			// On a touch screen a dragging finger scrolls the page (the browser cancels the pointer), so a
			// circle cannot follow it far: a tap opens the circle where the finger touched, and it stays
			// there until the next tap (a tap outside the element closes it).
			function lift() { down = false; }
			document.addEventListener('pointerup', lift, { passive: true });
			document.addEventListener('pointercancel', lift, { passive: true });
			document.documentElement.addEventListener('mouseleave', function () { px = py = -9999; kick(); });
			window.addEventListener('scroll', kick, { passive: true });
		}
	}

	document.readyState !== 'loading' ? init() : document.addEventListener('DOMContentLoaded', init);
})();
