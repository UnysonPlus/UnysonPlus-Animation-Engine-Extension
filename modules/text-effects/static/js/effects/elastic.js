(function(){"use strict";
var API=window.upwTextApi||(window.upwTextApi={}),H=window.upwText||(window.upwText={});
var wrapPieces=API.wrapPieces;
/*
 * Elastic Letters (roadmap 13h): each letter is a little spring. Towards the pointer: the letters near it stretch
 * towards it and lean in, then spring back with a wobble when it moves on. With the scroll: the scroll speed stretches
 * the letters up and down, one after another like a wave, and they bounce back when the scroll stops. Touch screens
 * have no pointer, so "towards the pointer" follows the scroll there. Runs only while on screen and while moving.
 */
H.elastic = function (el, target) {
	var pieces = wrapPieces(target, 'chars');
	if (!pieces.length || !window.upwAnimRaf) { return; }
	var hover = !!(window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches);
	var mode = el.getAttribute('data-text-drive') === 'scroll' || !hover ? 'scroll' : 'pointer';
	var amount = parseFloat(el.getAttribute('data-text-stretch')) || 0.5;
	var bounce = parseFloat(el.getAttribute('data-text-bounce'));
	if (isNaN(bounce)) { bounce = 0.5; }
	var K = 170, C = 6 + (1 - bounce) * 20; // spring stiffness and damping: less damping = more wobble
	var L = pieces.map(function (p) {
		p.style.willChange = 'transform';
		p.style.transformOrigin = mode === 'scroll' ? '50% 100%' : '50% 50%';
		return { el: p, x: 0, v: 0, t: 0, a: 0, cx: 0, cy: 0 };
	});
	var clock = 0, hist = [], lag = Math.min(0.035, 0.6 / L.length);
	function past(when) {
		for (var j = hist.length - 2; j >= 0; j -= 2) { if (hist[j] <= when) { return hist[j + 1]; } }
		return hist.length ? hist[1] : 0;
	}
	var running = false, visible = false, px = -1e5, py = -1e5, over = false, lastY = null, gust = 0;

	function measure() {
		var r = target.getBoundingClientRect();
		for (var i = 0; i < L.length; i++) {
			var q = L[i].el.getBoundingClientRect();
			L[i].cx = q.left + q.width / 2 - r.left;
			L[i].cy = q.top + q.height / 2 - r.top;
		}
		L.reach = Math.max(60, parseFloat(getComputedStyle(target).fontSize) * 2.4);
	}

	function frame(now, dtMs) {
		var dt = Math.min(0.033, (dtMs || 16) / 1000), busy = false, i, p;
		if (mode === 'pointer') {
			var r = target.getBoundingClientRect(), R = L.reach;
			for (i = 0; i < L.length; i++) {
				p = L[i];
				var dx = px - r.left - p.cx, dy = py - r.top - p.cy, d = Math.sqrt(dx * dx + dy * dy);
				if (over && d < R) { p.t = (1 - d / R) * amount; p.a = Math.atan2(dy, dx); } else { p.t = 0; }
			}
		} else {
			var y = window.upwAnimRaf.scrollY != null ? window.upwAnimRaf.scrollY : window.pageYOffset;
			if (lastY !== null) { gust += ((y - lastY) / Math.max(dt, 0.008) / 2600 - gust) * 0.35; }
			lastY = y;
			gust *= Math.pow(0.02, dt);
			var g = Math.max(-1, Math.min(1, gust)) * amount;
			// Each letter takes the scroll a little later than the one before it, so the stretch runs along as a wave.
			clock += dt;
			hist.push(clock, g);
			while (hist.length > 2 && hist[0] < clock - lag * L.length - 0.1) { hist.splice(0, 2); }
			for (i = 0; i < L.length; i++) { L[i].t = past(clock - i * lag); }
		}
		for (i = 0; i < L.length; i++) {
			p = L[i];
			p.v += (K * (p.t - p.x) - C * p.v) * dt;
			p.x += p.v * dt;
			if (Math.abs(p.x) > 0.001 || Math.abs(p.v) > 0.01 || Math.abs(p.t) > 0.001) { busy = true; } else { p.x = p.v = 0; }
			var s = p.x;
			if (mode === 'pointer') {
				var deg = p.a * 180 / Math.PI, f = s * 0.55;
				p.el.style.transform = s === 0 ? '' : 'translate(' + (Math.cos(p.a) * s * 4).toFixed(2) + 'px,' + (Math.sin(p.a) * s * 4).toFixed(2) + 'px) rotate(' + deg.toFixed(1) + 'deg) scale(' + (1 + f).toFixed(3) + ',' + (1 - f * 0.25).toFixed(3) + ') rotate(' + (-deg).toFixed(1) + 'deg) scaleY(' + (1 + Math.abs(s) * 0.3).toFixed(3) + ')';
			} else {
				var m = Math.abs(s) * 0.9;
				p.el.style.transform = s === 0 ? '' : 'skewX(' + (-s * 10).toFixed(2) + 'deg) scale(' + (1 - m * 0.25).toFixed(3) + ',' + (1 + m).toFixed(3) + ')';
			}
		}
		if (mode === 'scroll' && (Math.abs(gust) > 0.002 || Math.abs(past(clock - lag * L.length)) > 0.002)) { busy = true; }
		if (!visible) {
			// Off screen: put every letter back at rest at once, so it never waits there half stretched.
			for (i = 0; i < L.length; i++) { L[i].x = L[i].v = L[i].t = 0; L[i].el.style.transform = ''; }
			gust = 0; hist = []; running = false; return false;
		}
		if (!busy) { running = false; return false; }
		return true;
	}

	var lastT = 0;
	function tick(now) { var dtMs = lastT ? now - lastT : 16; lastT = now; return frame(now, dtMs); }
	function start() { if (!running && visible) { running = true; lastT = 0; window.upwAnimRaf.add(tick); } }

	if (mode === 'pointer') {
		el.addEventListener('pointermove', function (e) { px = e.clientX; py = e.clientY; if (!over) { over = true; measure(); } start(); }, { passive: true });
		el.addEventListener('pointerleave', function () { over = false; start(); }, { passive: true });
		window.addEventListener('resize', function () { if (over) { measure(); } }, { passive: true });
	} else {
		window.addEventListener('scroll', function () { start(); }, { passive: true });
	}
	window.upwInView(el, function (on) { visible = on; if (on) { lastY = null; start(); } }, { rootMargin: '60px' });
};
})();
