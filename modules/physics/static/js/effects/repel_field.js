/* Animation Engine — Physics "repel_field": every item in this element moves away from (or toward) the pointer and springs back. */
(function(){"use strict";
var API=window.upwPhysApi||(window.upwPhysApi={}),PH=window.upwPhys||(window.upwPhys={});
PH.repel_field = function (host) {
	var num = API.num, pull = host.getAttribute('data-phys-direction') === 'pull';
	var R = num(host, 'radius', 160), D = num(host, 'distance', 60), K = num(host, 'stiffness', 0.12) * 3600, C = 15;
	var turn = num(host, 'turn', 8) * Math.PI / 180;
	var items = API.groupItems(host, 200).map(function (n) { return { n: n, x: 0, y: 0, vx: 0, vy: 0, a: 0 }; });
	if (!items.length) { return; }
	var px = 0, py = 0, on = false, running = false, last = 0;
	function measure() { items.forEach(function (it) { var r = API.restOf(host, it.n); it.rx = r.x + host.clientLeft; it.ry = r.y + host.clientTop; }); }
	measure();
	API.onResize(host, measure);
	window.addEventListener('load', measure);
	function loop(t) {
		var dt = Math.min(1 / 30, last ? (t - last) / 1000 : 1 / 60), busy = on, hr = host.getBoundingClientRect();
		last = t;
		items.forEach(function (it) {
			var tx = 0, ty = 0, ta = 0;
			if (on) {
				var dx = hr.left + it.rx - px, dy = hr.top + it.ry - py, d = Math.sqrt(dx * dx + dy * dy) || 0.001;
				if (d < R) {
					var f = 1 - d / R, m = pull ? -Math.min(D * f, d * 0.6) : D * f;
					tx = dx / d * m; ty = dy / d * m; ta = dx / d * f * turn;
				}
			}
			it.vx += ((tx - it.x) * K - it.vx * C) * dt; it.x += it.vx * dt;
			it.vy += ((ty - it.y) * K - it.vy * C) * dt; it.y += it.vy * dt;
			it.a += (ta - it.a) * Math.min(1, dt * 12);
			if (Math.abs(it.x) + Math.abs(it.y) + (Math.abs(it.vx) + Math.abs(it.vy)) * 0.05 + Math.abs(it.a) * 40 > 0.2) { busy = true; it.moved = true; API.place(it.n, it.x, it.y, it.a); }
			else if (it.moved) { it.moved = false; it.x = it.y = it.vx = it.vy = it.a = 0; API.unplace(it.n); }
		});
		if (!busy) { running = false; last = 0; return false; }
		return true;
	}
	function go(x, y) {
		var r = host.getBoundingClientRect();
		px = x; py = y;
		on = x > r.left - R && x < r.right + R && y > r.top - R && y < r.bottom + R;
		if (on && !running) { running = true; last = 0; API.add(loop); }
	}
	function off() { on = false; }
	document.addEventListener('pointermove', function (e) { if (e.pointerType !== 'touch') { go(e.clientX, e.clientY); } }, { passive: true });
	document.documentElement.addEventListener('pointerleave', off);
	// On a phone the items move away from the finger while it touches, also while the page scrolls.
	function touch(e) { var p = e.touches[0]; if (p) { go(p.clientX, p.clientY); } }
	host.addEventListener('touchstart', touch, { passive: true });
	host.addEventListener('touchmove', touch, { passive: true });
	host.addEventListener('touchend', off, { passive: true });
	host.addEventListener('touchcancel', off, { passive: true });
};
})();
