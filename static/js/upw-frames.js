/**
 * Animation Engine — picture sequences (window.upwFrames): one loader for everything that plays numbered
 * pictures on a canvas (Image Sequence, the Scrollytelling Stage's backdrop).
 *
 * Loading is gradual: the picture needed now first, then (once the element is near the screen) every 16th,
 * 8th, 4th … so scrubbing works early. Pictures stay compressed in memory and only the ones around the
 * current one are decoded, ahead of time and off the main thread.
 *
 * var film = upwFrames({
 *   el, frames,          // the element to watch, the list of addresses
 *   paint: function(){}, // called whenever another picture is ready to draw
 *   round,               // the last picture is next to the first
 *   still,               // one picture only
 *   order,               // load in this order (a list of numbers) instead of every 16th, 8th, 4th …
 *   wait                 // every 16th waits until the page has loaded and settled, the others until
 *                        // the visitor does something (scroll, touch, a key)
 * });
 * film.load(i) starts at picture i; film.focus(i) keeps the pictures around i ready; film.nearest(i) is the closest
 * one that can be drawn (-1: none yet); film.pic[i] is that picture; film.has(i) says whether
 * picture i has been downloaded; film.stop() lets everything go.
 */
(function () {
	'use strict';
	if (window.upwFrames) { return; }

	window.upwFrames = function (o) {
		var frames = o.frames, n = frames.length, round = !!o.round;
		// raw[i] = downloaded, still compressed; pic[i] = ready to draw
		var AHEAD = 14, raw = {}, pic = {}, busy = {}, asked = {}, centre = -1, start = 0, stopped = false, offs = [];
		var canDecode = typeof window.createImageBitmap === 'function' && typeof window.fetch === 'function';

		function sameOrigin(src) { try { return new URL(src, location.href).origin === location.origin; } catch (e) { return false; } }
		function gap(i) { var d = Math.abs(i - centre); return round ? Math.min(d, n - d) : d; }
		function nearest(i, set) {
			set = set || pic;
			for (var d = 0; d < n; d++) {
				var a = i - d, b = i + d;
				if (round) { a = (a + n) % n; b = b % n; }
				if (set[a]) { return a; }
				if (set[b]) { return b; }
			}
			return -1;
		}
		function arrived(i, p) {
			busy[i] = 0;
			if (stopped) { if (p.close) { p.close(); } return; }
			pic[i] = p; tidy(); o.paint();
		}
		function plain(i, done) { // <img>: another site's pictures, or a browser without createImageBitmap
			var im = new Image(); im.decoding = 'async';
			im.onload = function () { arrived(i, im); if (done) { done(); } };
			im.onerror = function () { busy[i] = 0; if (done) { done(); } };
			im.src = frames[i];
		}
		function decode(i) {
			if (!raw[i] || pic[i] || busy[i]) { return; }
			busy[i] = 1;
			window.createImageBitmap(raw[i]).then(function (b) { arrived(i, b); }, function () { raw[i] = null; plain(i); });
		}
		function get(i, done) {
			if (!canDecode || !sameOrigin(frames[i])) { plain(i, done); return; }
			// The picture shown now matters; the others must not compete with the page's own files.
			window.fetch(frames[i], { priority: i === start ? 'auto' : 'low' }).then(function (r) { if (!r.ok) { throw r.status; } return r.blob(); }).then(function (b) {
				raw[i] = b;
				if (gap(i) <= AHEAD || nearest(centre) < 0) { decode(i); }
				done();
			}).catch(function () { plain(i, done); });
		}
		// Decode around the current picture, let go of the far ones (always keeping something to show).
		function focus(i) {
			if (i === centre) { return; }
			centre = i;
			var any = false;
			for (var d = 0; d <= AHEAD; d++) {
				[i + d, i - d].forEach(function (k) { if (round) { k = (k + n) % n; } if (raw[k] || pic[k]) { any = true; decode(k); } });
			}
			if (!any) { var r = nearest(i, raw); if (r >= 0) { decode(r); } }
			tidy();
		}
		function tidy() {
			var keep = nearest(centre);
			for (var k in pic) { if (pic[k] && pic[k].close && +k !== keep && gap(+k) > AHEAD + 4) { pic[k].close(); delete pic[k]; } }
		}

		// Runs fn when the page has finished loading / when the visitor first does something.
		function whenLoaded(fn) {
			if (document.readyState === 'complete') { fn(); return; }
			window.addEventListener('load', fn, { once: true });
			offs.push(function () { window.removeEventListener('load', fn); });
		}
		function whenUsed(fn) {
			var on = ['scroll', 'wheel', 'touchstart', 'pointerdown', 'keydown'];
			function off() { on.forEach(function (t) { window.removeEventListener(t, go, true); }); }
			function go() { off(); fn(); }
			if (window.pageYOffset > 0) { fn(); return; }
			on.forEach(function (t) { window.addEventListener(t, go, { passive: true, capture: true }); });
			offs.push(off);
		}

		function load(first) {
			var order = [], go = false;
			start = first;
			function add(i) { if (i >= 0 && i < n && !asked[i]) { asked[i] = 1; order.push(i); } }
			function next() { if (stopped) { return; } if (order.length) { get(order.shift(), next); } }
			function wake(k) { while (k-- > 0) { next(); } }
			function passes(list) { list.forEach(function (s) { for (var i = 0; i < n; i += s) { add(i); } }); }
			add(first); next();
			if (o.still) { return; } // one picture is all a visitor who asked for less motion needs
			function near() {
				if (o.order) { o.order.forEach(add); wake(6); return; }
				if (!o.wait) { add(n - 1); passes([16, 8, 4, 2, 1]); wake(6); return; }
				whenLoaded(function () {
					// A quiet moment after the page is in, or at once when the visitor starts.
					var t = setTimeout(function () { coarse(); }, 2000);
					function coarse() { clearTimeout(t); if (!stopped && !go) { go = true; add(n - 1); passes([16]); wake(3); } }
					offs.push(function () { clearTimeout(t); });
					whenUsed(function () { coarse(); if (!stopped) { passes([8, 4, 2, 1]); wake(6); } });
				});
			}
			if ('IntersectionObserver' in window) {
				var io = new IntersectionObserver(function (en) { if (en.some(function (e) { return e.isIntersecting; })) { io.disconnect(); near(); } }, { rootMargin: '200% 0px' });
				io.observe(o.el);
				offs.push(function () { io.disconnect(); });
			} else { near(); }
		}

		return {
			pic: pic, has: function (i) { return !!(raw[i] || pic[i]); }, nearest: function (i) { return nearest(i); }, focus: focus, load: load,
			stop: function () {
				stopped = true;
				offs.forEach(function (f) { f(); });
				for (var k in pic) { if (pic[k] && pic[k].close) { pic[k].close(); } delete pic[k]; }
				raw = {};
			}
		};
	};
})();

/**
 * window.upwArrival — one starting shot for everything that plays when the page opens (the Travelling Picture's
 * entrance, the Loose Pieces' burst), so they begin together and only once their pictures are in.
 *   upwArrival.join(promise)  wait for this too (6 s at most);
 *   upwArrival.go(fn)         fn(late) when it starts; late = true when it has already started.
 * <html> has the class upw-arriving until then (upw_arrival_script() in PHP) and upw-arrived afterwards.
 */
(function () {
	'use strict';
	if (window.upwArrival) { return; }
	var waits = [], calls = [], started = false, armed = false;
	function start() {
		if (started) { return; }
		started = true;
		document.documentElement.classList.remove('upw-arriving');
		document.documentElement.classList.add('upw-arrived');
		calls.forEach(function (f) { f(false); });
	}
	function arm() {
		if (armed) { return; }
		armed = true;
		setTimeout(start, 6000);
		// After every element on the page has had its turn to join.
		setTimeout(function () { Promise.all(waits).then(start, start); }, 0);
	}
	window.upwArrival = {
		join: function (p) { waits.push(p); if (document.readyState !== 'loading') { arm(); } else { document.addEventListener('DOMContentLoaded', arm); } },
		go: function (f) { if (started) { f(true); } else { calls.push(f); } }
	};
})();
