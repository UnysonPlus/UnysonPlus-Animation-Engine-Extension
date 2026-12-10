/**
 * Animation Engine — Physics "pile" (Gravity Pile): the items in this element become solid objects. They fall and pile up
 * (fall), drift and bounce off the edges (float) or gather in the middle (center), bump into each other, and can be dragged
 * and thrown. A small rigid-body solver (convex shapes, separating axes, sequential impulses, 120 steps a second), no library.
 */
(function(){"use strict";
var API=window.upwPhysApi||(window.upwPhysApi={}),PH=window.upwPhys||(window.upwPhys={});
var STEP = 1 / 120, ITER = 10, DRIFT = 45;

/* ---- Shapes ---- */
function radiusOf(n, w, h) {
	var v = getComputedStyle(n).borderTopLeftRadius, r = parseFloat(v) || 0;
	if (/%/.test(v)) { r = r / 100 * Math.min(w, h); }
	var c = n.children.length === 1 ? n.children[0] : null;
	if (!r && c && Math.abs(c.offsetWidth - w) < 3 && Math.abs(c.offsetHeight - h) < 3) { return radiusOf(c, w, h); }
	return Math.min(r, w / 2, h / 2);
}
// The outline of a box (rounded when its corners are), as points around its centre, clockwise on screen.
function outline(w, h, r) {
	var x = w / 2, y = h / 2;
	if (r < Math.min(w, h) * 0.2) { return [[-x, -y], [x, -y], [x, y], [-x, y]]; }
	var pts = [], k = 3, c = [[x - r, -y + r, -90], [x - r, y - r, 0], [-x + r, y - r, 90], [-x + r, -y + r, 180]];
	c.forEach(function (q) {
		for (var i = 0; i <= k; i++) {
			var t = (q[2] + 90 * i / k) * Math.PI / 180, p = [q[0] + Math.cos(t) * r, q[1] + Math.sin(t) * r], l = pts[pts.length - 1];
			if (!l || Math.abs(l[0] - p[0]) + Math.abs(l[1] - p[1]) > 0.5) { pts.push(p); }
		}
	});
	var f = pts[0], e = pts[pts.length - 1];
	if (Math.abs(f[0] - e[0]) + Math.abs(f[1] - e[1]) < 0.5) { pts.pop(); }
	return pts;
}
function zero() { return [0, 0]; }
function shape(b, w, h, r) {
	b.w = w; b.h = h; b.p = outline(w, h, r); b.v = b.p.map(zero); b.n = b.p.map(zero);
	var m = Math.max(0.2, w * h / 4000);
	b.im = 1 / m; b.ii = 12 / (m * (w * w + h * h)); b.R = Math.sqrt(w * w + h * h) / 2;
}
function pose(b) {
	var c = Math.cos(b.a), s = Math.sin(b.a), p = b.p, v = b.v, n = b.n, k = p.length, i, j;
	for (i = 0; i < k; i++) { v[i][0] = b.x + p[i][0] * c - p[i][1] * s; v[i][1] = b.y + p[i][0] * s + p[i][1] * c; }
	for (i = 0; i < k; i++) {
		j = (i + 1) % k;
		var ex = v[j][0] - v[i][0], ey = v[j][1] - v[i][1], l = Math.sqrt(ex * ex + ey * ey) || 1;
		n[i][0] = ey / l; n[i][1] = -ex / l;
	}
}

/* ---- Contacts. The normal (nx, ny) points from B (or the wall, B = null) into A ---- */
// Speed of A against B at the contact, along (x, y).
function relative(c, x, y) {
	var A = c.A, B = c.B, vx = A.vx - A.w0 * c.ay, vy = A.vy + A.w0 * c.ax;
	if (B) { vx -= B.vx - B.w0 * c.by; vy -= B.vy + B.w0 * c.bx; }
	return vx * x + vy * y;
}
function push(c, x, y) {
	var A = c.A, B = c.B;
	A.vx += x * A.im; A.vy += y * A.im; A.w0 += (c.ax * y - c.ay * x) * A.ii;
	if (B) { B.vx -= x * B.im; B.vy -= y * B.im; B.w0 -= (c.bx * y - c.by * x) * B.ii; }
}
function contact(out, A, B, x, y, nx, ny, pen, rest) {
	var c = { A: A, B: B, nx: nx, ny: ny, jn: 0, jt: 0, ax: x - A.x, ay: y - A.y };
	var rn = c.ax * ny - c.ay * nx, rt = c.ax * nx + c.ay * ny, kn = A.im + A.ii * rn * rn, kt = A.im + A.ii * rt * rt;
	if (B) {
		c.bx = x - B.x; c.by = y - B.y;
		rn = c.bx * ny - c.by * nx; rt = c.bx * nx + c.by * ny;
		kn += B.im + B.ii * rn * rn; kt += B.im + B.ii * rt * rt;
	}
	c.mn = 1 / kn; c.mt = 1 / kt;
	var vn = relative(c, nx, ny);
	c.bias = Math.min(500, Math.max(0, pen - 0.6) * 18) + (vn < -90 ? -vn * rest : 0);
	out.push(c);
}
function separation(A, B) {
	var best = -1e9, edge = 0;
	for (var i = 0; i < A.v.length; i++) {
		var nx = A.n[i][0], ny = A.n[i][1], ox = A.v[i][0], oy = A.v[i][1], min = 1e9;
		for (var j = 0; j < B.v.length; j++) { var d = (B.v[j][0] - ox) * nx + (B.v[j][1] - oy) * ny; if (d < min) { min = d; } }
		if (min > best) { best = min; edge = i; if (best > 0) { break; } }
	}
	return [best, edge];
}
function collide(out, A, B, rest) {
	var dx = A.x - B.x, dy = A.y - B.y, R = A.R + B.R;
	if (dx * dx + dy * dy > R * R) { return; }
	var sa = separation(A, B); if (sa[0] > 0) { return; }
	var sb = separation(B, A); if (sb[0] > 0) { return; }
	var P = A, Q = B, e = sa[1];
	if (sb[0] > sa[0] + 0.1) { P = B; Q = A; e = sb[1]; }
	var nx = P.n[e][0], ny = P.n[e][1], p1 = P.v[e], p2 = P.v[(e + 1) % P.v.length], i, min = 1e9, q = 0;
	for (i = 0; i < Q.n.length; i++) { var d = Q.n[i][0] * nx + Q.n[i][1] * ny; if (d < min) { min = d; q = i; } }
	var a = Q.v[q].slice(), b = Q.v[(q + 1) % Q.v.length].slice(), tx = -ny, ty = nx;
	function clip(x, y, o) { // keep the part of a-b where (x, y) · point <= o
		var da = a[0] * x + a[1] * y - o, db = b[0] * x + b[1] * y - o;
		if (da > 0 && db > 0) { return false; }
		if (da * db < 0) {
			var t = da / (da - db), m = [a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t];
			if (da > 0) { a = m; } else { b = m; }
		}
		return true;
	}
	if (!clip(tx, ty, tx * p2[0] + ty * p2[1]) || !clip(-tx, -ty, -tx * p1[0] - ty * p1[1])) { return; }
	[a, b].forEach(function (c) {
		var s = (c[0] - p1[0]) * nx + (c[1] - p1[1]) * ny;
		if (s <= 0) { contact(out, Q, P, c[0], c[1], nx, ny, -s, rest); }
	});
}
function wall(out, b, nx, ny, o, rest) {
	if (b.x * nx + b.y * ny - o > b.R) { return; }
	b.v.map(function (v) { return [v[0] * nx + v[1] * ny - o, v]; })
		.filter(function (q) { return q[0] < 0; }).sort(function (p, q) { return p[0] - q[0]; }).slice(0, 2)
		.forEach(function (q) { contact(out, b, null, q[1][0], q[1][1], nx, ny, -q[0], rest); });
}

/* ---- The effect ---- */
PH.pile = function (host) {
	var num = API.num, mode = host.getAttribute('data-phys-mode') || 'fall', how = host.getAttribute('data-phys-pointer') || 'drag';
	var kick = host.getAttribute('data-phys-kick') !== 'no', floating = mode === 'float';
	var rest = floating ? Math.max(0.8, num(host, 'bounce', 0.3)) : num(host, 'bounce', 0.3), G = num(host, 'gravity', 1) * 1800, minH = num(host, 'height', 0);
	if (minH > 0) { host.style.minHeight = minH + 'px'; }
	var nodes = API.groupItems(host, 60);
	if (!nodes.length) { return; }
	var B = [], W = 0, H = 0, started = false, seen = false, running = false, quiet = 0, last = 0, acc = 0, grab = null, finger = null, dragged = false;
	host.classList.add('upw-pile');

	function measure() {
		W = host.clientWidth; H = host.clientHeight;
		nodes.forEach(function (n, i) {
			var r = API.restOf(host, n), b = B[i], w = n.offsetWidth || r.w, h = n.offsetHeight || r.h;
			if (!b) { b = B[i] = { el: n, x: r.x, y: r.y, a: 0, vx: 0, vy: 0, w0: 0 }; }
			b.rx = r.x; b.ry = r.y;
			if (b.w !== w || b.h !== h) { shape(b, w, h, radiusOf(n, w, h)); }
			if (started) { b.x = Math.max(w / 2, Math.min(W - w / 2, b.x)); b.y = Math.min(H - h / 2, b.y); }
		});
	}
	function draw() { B.forEach(function (b) { API.place(b.el, b.x - b.rx, b.y - b.ry, b.a); }); }
	function spawn() {
		if (mode === 'fall') {
			// Above the top edge (the element clips what is outside it), in the order they stand: the lowest row lands first.
			var low = Math.max.apply(null, B.map(function (b) { return b.ry + b.R; }));
			B.forEach(function (b, i) {
				b.y = b.ry - low - (B.length - i) * 14;
				b.x = b.R * 2 > W ? W / 2 : Math.max(b.R, Math.min(W - b.R, b.rx));
				b.a = (Math.random() - 0.5) * 0.5; b.w0 = (Math.random() - 0.5) * 2; b.vx = b.vy = 0;
			});
		}
		draw();
	}
	function step() {
		var i, j, it, c, out = [];
		B.forEach(function (b) {
			if (mode === 'fall') { b.vy += G * STEP; }
			else if (mode === 'center') {
				b.vx += (W / 2 - b.x) * G / 300 * STEP; b.vy += (H / 2 - b.y) * G / 300 * STEP;
				b.vx *= 0.985; b.vy *= 0.985; b.w0 *= 0.99;
			}
			if (finger) {
				var dx = b.x - finger.x, dy = b.y - finger.y, d = Math.sqrt(dx * dx + dy * dy) || 1, R = 70 + b.R;
				if (d < R) { var f = (1 - d / R) * 9000 * STEP; b.vx += dx / d * f; b.vy += dy / d * f; }
			}
			var sp = Math.sqrt(b.vx * b.vx + b.vy * b.vy);
			if (sp > 3500) { b.vx *= 3500 / sp; b.vy *= 3500 / sp; }
			b.w0 = Math.max(-14, Math.min(14, b.w0 * 0.996));
			pose(b);
		});
		for (i = 0; i < B.length; i++) {
			wall(out, B[i], 1, 0, 0, rest); wall(out, B[i], -1, 0, -W, rest); wall(out, B[i], 0, -1, -H, rest);
			if (mode !== 'fall') { wall(out, B[i], 0, 1, 0, rest); }
			for (j = i + 1; j < B.length; j++) { collide(out, B[i], B[j], rest); }
		}
		var fr = floating ? 0.05 : 0.45;
		for (it = 0; it < ITER; it++) {
			if (grab && grab.live) {
				var g = grab.b, gs = Math.sin(g.a), gc = Math.cos(g.a), ox = grab.lx * gc - grab.ly * gs, oy = grab.lx * gs + grab.ly * gc;
				var wx = (grab.x - g.x - ox) * 22 - (g.vx - g.w0 * oy), wy = (grab.y - g.y - oy) * 22 - (g.vy + g.w0 * ox), l = Math.sqrt(wx * wx + wy * wy);
				if (l > 0.01) { var cr = (ox * wy - oy * wx) / l, m = 1 / (g.im + g.ii * cr * cr); push({ A: g, B: null, ax: ox, ay: oy }, wx * m, wy * m); }
			}
			for (i = 0; i < out.length; i++) {
				c = out[i];
				var jn = Math.max(0, c.jn + (c.bias - relative(c, c.nx, c.ny)) * c.mn), dj = jn - c.jn;
				c.jn = jn; push(c, c.nx * dj, c.ny * dj);
				var max = fr * jn, jt = Math.max(-max, Math.min(max, c.jt - relative(c, -c.ny, c.nx) * c.mt)), dt = jt - c.jt;
				c.jt = jt; push(c, -c.ny * dt, c.nx * dt);
			}
		}
		var calm = true;
		B.forEach(function (b) {
			var s = Math.abs(b.vx) + Math.abs(b.vy) + Math.abs(b.w0) * 20;
			if (!floating && s < 26) { b.vx *= 0.92; b.vy *= 0.92; b.w0 *= 0.92; } else { calm = false; }
			if (floating) { // keep drifting: the speed goes back to a slow float after every bump or throw
				var sp = Math.sqrt(b.vx * b.vx + b.vy * b.vy) || 1, k = (DRIFT - sp) / sp * 0.004;
				b.vx += b.vx * k; b.vy += b.vy * k; b.w0 *= 0.997;
			}
			b.x += b.vx * STEP; b.y += b.vy * STEP; b.a += b.w0 * STEP;
			if (b.x !== b.x || b.y !== b.y || b.a !== b.a) { b.x = b.rx; b.y = b.ry; b.a = b.vx = b.vy = b.w0 = 0; }
			// Nothing may leave for good, however hard it is thrown.
			b.x = Math.max(0, Math.min(W, b.x)); b.y = Math.min(H, mode === 'fall' ? b.y : Math.max(0, b.y));
		});
		quiet = calm && !grab && !finger ? quiet + STEP : 0;
	}
	function loop(t) {
		if (!seen) { running = false; last = 0; return false; }
		acc += Math.min(1 / 30, last ? (t - last) / 1000 : STEP); last = t;
		while (acc >= STEP) { acc -= STEP; step(); }
		draw();
		if (quiet > 0.8) { running = false; last = 0; return false; }
		return true;
	}
	function wake() { quiet = 0; if (seen && started && !running) { running = true; last = 0; acc = 0; API.add(loop); } }
	function refresh() { measure(); if (started) { draw(); wake(); } else { spawn(); } }
	function begin() {
		if (started) { return; }
		measure(); spawn(); started = true;
		if (floating) { B.forEach(function (b) { var q = Math.random() * 6.28; b.vx = Math.cos(q) * DRIFT; b.vy = Math.sin(q) * DRIFT; b.w0 = (Math.random() - 0.5) * 0.6; }); }
		wake();
	}
	measure(); spawn();
	API.onResize(host, refresh);
	window.addEventListener('load', refresh);
	if (window.upwInView) {
		window.upwInView(host, function (v) { seen = v; if (v) { wake(); } }, { threshold: 0 });
		// Start once the element reaches three quarters of the way down the screen, so the fall is seen.
		window.upwInView(host, function (v) { if (v) { seen = true; begin(); } }, { rootMargin: '0px 0px -25% 0px', once: true });
	} else { seen = true; begin(); }

	/* ---- Pointer ---- */
	function at(e) { var r = host.getBoundingClientRect(); return { x: e.clientX - r.left - host.clientLeft, y: e.clientY - r.top - host.clientTop }; }
	function bodyOf(target) { for (var i = 0; i < B.length; i++) { if (B[i].el.contains(target)) { return B[i]; } } return null; }
	if (how === 'drag') {
		host.classList.add('upw-pile--drag');
		nodes.forEach(function (n) { n.classList.add('upw-pile__item'); });
		host.addEventListener('dragstart', function (e) { if (bodyOf(e.target)) { e.preventDefault(); } });
		host.addEventListener('pointerdown', function (e) {
			dragged = false;
			if (e.button > 0 || !started || /^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName)) { return; }
			var b = bodyOf(e.target);
			if (!b) { return; }
			var p = at(e), c = Math.cos(b.a), s = Math.sin(b.a), dx = p.x - b.x, dy = p.y - b.y;
			grab = { b: b, id: e.pointerId, sx: p.x, sy: p.y, x: p.x, y: p.y, lx: dx * c + dy * s, ly: dy * c - dx * s, live: false };
		});
		window.addEventListener('pointermove', function (e) {
			if (!grab || e.pointerId !== grab.id) { return; }
			var p = at(e);
			grab.x = p.x; grab.y = p.y;
			if (!grab.live && Math.abs(p.x - grab.sx) + Math.abs(p.y - grab.sy) > 6) { grab.live = dragged = true; host.classList.add('is-dragging'); }
			if (grab.live) { wake(); }
		}, { passive: true });
		var drop = function (e) { if (grab && e.pointerId === grab.id) { grab = null; host.classList.remove('is-dragging'); wake(); } };
		window.addEventListener('pointerup', drop);
		window.addEventListener('pointercancel', drop);
	} else if (how === 'push') {
		host.addEventListener('pointermove', function (e) { finger = at(e); wake(); }, { passive: true });
		host.addEventListener('pointerleave', function () { finger = null; });
		host.addEventListener('pointercancel', function () { finger = null; });
	}
	host.addEventListener('click', function (e) {
		if (dragged) { dragged = false; e.preventDefault(); e.stopPropagation(); return; } // the end of a drag is not a click on the link
		if (!kick || !started || e.target.closest('a,button,input,textarea,select,label')) { return; }
		var p = at(e);
		B.forEach(function (b) {
			var dx = b.x - p.x, dy = b.y - p.y, d = Math.sqrt(dx * dx + dy * dy) || 1, f = Math.max(0, 1 - d / 420) * 1100;
			b.vx += dx / d * f; b.vy += dy / d * f - (mode === 'fall' ? f * 0.7 : 0); b.w0 += (Math.random() - 0.5) * f / 110;
		});
		wake();
	}, true);
};
})();
