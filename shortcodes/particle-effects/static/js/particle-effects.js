/*!
 * Animation Engine — Particle Effects runtime (roadmap 12d).
 *
 * One small particle engine on a 2D canvas; every effect is a recipe for it:
 *   make( s )      → the particles (called on load and when the size changes)
 *   draw( s, t )   → one frame at time t
 * The engine owns everything the recipes share: canvas size, colours, the pointer (push / pull / swirl, each particle
 * springing back), the scroll reactions, reduced motion (one still frame), pausing off screen, and drawing fewer
 * particles on phones and on a device that can't keep up.
 *
 * Positions are a function of time (nothing accumulates), so a still frame is simply draw( s, 6 ).
 */
(function () {
	'use strict';

	var CFG = window.upwParticlesCfg || {};
	var TAU = Math.PI * 2, SEED = 20261211;

	function clamp(v, a, b) { return v < a ? a : (v > b ? b : v); }
	function fract(v) { return v - Math.floor(v); }
	function smooth(v) { v = clamp(v, 0, 1); return v * v * (3 - 2 * v); }

	/** A repeatable 0..1 random: the same element always looks the same. */
	function rng(seed) {
		return function () {
			seed = (seed + 0x6D2B79F5) | 0;
			var t = Math.imul(seed ^ (seed >>> 15), 1 | seed);
			t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
			return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
		};
	}
	function bell(R) { return (R() + R() + R()) / 1.5 - 1; } // −1..1, mostly near 0

	/* ------------------------------------------------------------ colours ------------------------------------------------------------ */
	function rgb(css) {
		var m = /^#?([0-9a-f]{3,8})$/i.exec(String(css || '').trim()), h;
		if (m) {
			h = m[1];
			if (h.length < 6) { h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2]; }
			return [parseInt(h.slice(0, 2), 16), parseInt(h.slice(2, 4), 16), parseInt(h.slice(4, 6), 16)];
		}
		m = String(css || '').match(/[\d.]+/g);
		return m && m.length >= 3 ? [+m[0], +m[1], +m[2]] : [42, 211, 139];
	}
	var STEPS = 12;
	/** The three colours as a ramp of STEPS colours. */
	function ramp(colors) {
		var c = colors.map(rgb), out = [];
		for (var i = 0; i < STEPS; i++) {
			var p = i / (STEPS - 1) * 2, a = p < 1 ? c[0] : c[1], b = p < 1 ? c[1] : c[2], k = p < 1 ? p : p - 1;
			out.push([0, 1, 2].map(function (n) { return Math.round(a[n] + (b[n] - a[n]) * k); }).join(','));
		}
		return out;
	}
	/** A round particle, drawn once per colour and stamped after that (far cheaper than a gradient each time). */
	function dot(color, glow) {
		var c = document.createElement('canvas'), x = c.getContext('2d'), n = 64;
		c.width = c.height = n;
		var g = x.createRadialGradient(n / 2, n / 2, 0, n / 2, n / 2, n / 2);
		if (glow) {
			g.addColorStop(0, 'rgba(255,255,255,1)');
			g.addColorStop(0.12, 'rgba(' + color + ',1)');
			g.addColorStop(0.3, 'rgba(' + color + ',.35)');
			g.addColorStop(1, 'rgba(' + color + ',0)');
		} else {
			g.addColorStop(0, 'rgba(' + color + ',1)');
			g.addColorStop(0.42, 'rgba(' + color + ',1)');
			g.addColorStop(0.5, 'rgba(' + color + ',0)');
		}
		x.fillStyle = g;
		x.fillRect(0, 0, n, n);
		return c;
	}

	/* ------------------------------------------------------------ shared drawing ------------------------------------------------------------ */

	/**
	 * Where the particle is drawn: its place (x, y), moved by the pointer and by the scroll scatter. The result is left
	 * in s.px / s.py (no object per particle per frame).
	 */
	function place(s, p, x, y, weight) {
		if (s.out > 0) {
			var d = s.out * s.out * (0.4 + p.k) * Math.max(s.w, s.h) * 0.7;
			x += Math.cos(p.k * 97) * d;
			y += Math.sin(p.k * 97) * d - d * 0.3;
		}
		if (s.live) {
			var ax = 0, ay = 0;
			if (s.over) {
				var dx = x + p.ox - s.mx, dy = y + p.oy - s.my, q = dx * dx + dy * dy, R = s.radius;
				if (q < R * R) {
					var r = Math.sqrt(q) || 1, f = (1 - r / R) * 5200 * (weight || 1);
					dx /= r; dy /= r;
					if (s.pointer === 'push') { ax = dx * f; ay = dy * f; }
					else if (s.pointer === 'pull') { ax = -dx * f; ay = -dy * f; }
					else { ax = -dy * f - dx * f * 0.25; ay = dx * f - dy * f * 0.25; }
				}
			}
			p.vx += (ax - p.ox * 42 - p.vx * 7) * s.dt;
			p.vy += (ay - p.oy * 42 - p.vy * 7) * s.dt;
			p.ox += p.vx * s.dt;
			p.oy += p.vy * s.dt;
			x += p.ox;
			y += p.oy;
		}
		s.px = x;
		s.py = y;
	}

	/** Stamp one round particle: size is its visible diameter in px. */
	function stamp(s, x, y, size, color, alpha) {
		if (alpha <= 0.01 || x < -50 || y < -50 || x > s.w + 50 || y > s.h + 50) { return; }
		var d = size * (s.glow ? 3.4 : 1.2);
		s.x.globalAlpha = alpha > 1 ? 1 : alpha;
		s.x.drawImage(s.dots[color < 0 ? 0 : (color >= STEPS ? STEPS - 1 : color | 0)], x - d / 2, y - d / 2, d, d);
	}

	function many(s, n, fn) {
		var list = [];
		n = Math.max(1, Math.round(n));
		for (var i = 0; i < n; i++) {
			var p = fn(i, n);
			p.k = s.R();
			p.ox = p.oy = p.vx = p.vy = 0;
			list.push(p);
		}
		return list;
	}

	/* ------------------------------------------------------------ the effects ------------------------------------------------------------ */
	var FX = {};

	FX.vortex = {
		make: function (s) {
			var R = s.R, arms = s.arms;
			s.p = many(s, 2300 * s.n, function (i) {
				// A fifth of them drift between the arms, so the gaps are dusty rather than empty.
				var loose = i % 5 === 0;
				return { u: R(), a: loose ? R() * TAU : (i % arms) / arms * TAU + bell(R) * 0.5, f: loose ? 0.45 : 1, y: bell(R), z: 0.5 + R() * R() * 1.6, c: R() };
			});
		},
		draw: function (s, t) {
			var S = Math.min(s.w * 0.5, s.h * 0.78), tl = s.tilt * Math.PI / 180, ct = Math.cos(tl), st = Math.sin(tl);
			var cy = s.h * 0.44, n = s.count(s.p.length);
			if (s.glow) { stamp(s, s.w / 2, cy + 0.43 * st * S, S * 0.11, 4, 0.28 * (1 - s.out)); }
			for (var i = 0; i < n; i++) {
				var p = s.p[i], u = fract(p.u - t * 0.035 * s.inflow * 2);
				var r = 0.03 + Math.pow(u, 0.75) * 1.12;
				var a = p.a + Math.log(r) * 1.9 - t * 0.42;
				var dip = (1 - Math.min(1, r)), d = dip * dip * dip * 0.5 + p.y * 0.05 * (0.4 + r);
				var X = Math.cos(a) * r, Z = Math.sin(a) * r, depth = 3 / (3 - Z * st * 0.9);
				place(s, p, s.w / 2 + X * S * depth, cy + (Z * ct + d * st) * S * depth);
				var alpha = Math.min(1, u * 9) * Math.min(1, (1 - u) * 4) * clamp(0.4 + depth * 0.5, 0, 1) * p.f;
				stamp(s, s.px, s.py, p.z * s.size * 2 * depth * s.unit, Math.pow(u, 0.7) * STEPS * 0.85 + p.c * 2.4, alpha);
			}
		}
	};

	FX.halo = {
		make: function (s) {
			var R = s.R;
			s.p = many(s, 1300 * s.n, function () {
				return { a: R() * TAU, r: bell(R), y: bell(R), z: 0.4 + R() * R() * 1.8, w: R() * TAU, v: 0.6 + R() * 0.8, c: R() };
			});
		},
		draw: function (s, t) {
			var S = Math.min(s.w * 0.36, s.h * (s.tilt > 45 ? 0.56 : 0.38)), tl = s.tilt * Math.PI / 180 + Math.sin(t * 0.35) * 0.06, ct = Math.cos(tl), st = Math.sin(tl);
			var n = s.count(s.p.length), th = s.thickness;
			// The soft ring of light the particles sit on.
			if (s.glow) {
				s.x.beginPath();
				for (var q = 0; q < 72; q++) {
					var b = q / 72 * TAU, o = 3 / (3 - Math.sin(b) * st);
					s.x.lineTo(s.w / 2 + Math.cos(b) * S * o, s.h / 2 + Math.sin(b) * ct * S * o);
				}
				s.x.closePath();
				s.x.strokeStyle = 'rgb(' + s.ramp[Math.round(STEPS / 2)] + ')';
				s.x.globalAlpha = 0.015 * (1 - s.out);
				for (var g = 1; g <= 9; g++) {
					s.x.lineWidth = S * 0.035 * g * (0.6 + th);
					s.x.stroke();
				}
			}
			for (var i = 0; i < n; i++) {
				var p = s.p[i], a = p.a + t * 0.16 * p.v;
				var r = 1 + p.r * th * 0.42 + Math.sin(a * 3 + t * 0.7) * 0.025;
				var X = Math.cos(a) * r, Z = Math.sin(a) * r, Y = p.y * th * 0.2 + Math.sin(a * 2 - t * 0.5) * 0.03, depth = 3 / (3 - Z * st);
				place(s, p, s.w / 2 + X * S * depth, s.h / 2 + (Z * ct - Y * st) * S * depth);
				var tw = 0.55 + 0.45 * Math.sin(t * 1.6 * p.v + p.w);
				stamp(s, s.px, s.py, p.z * s.size * 2.3 * depth * s.unit, Math.abs(p.r) * STEPS * 0.9 + p.c * 2, tw * (0.35 + 0.45 * depth) * (1 - Math.abs(p.r) * 0.5));
			}
		}
	};

	FX.dandelion = {
		make: function (s) {
			var R = s.R, n = Math.round(170 * s.n);
			s.p = many(s, n, function (i) {
				var y = 1 - (i + 0.5) / n * 2, q = Math.sqrt(1 - y * y), a = i * 2.39996;
				return { X: Math.cos(a) * q, Y: y, Z: Math.sin(a) * q, life: 16 + R() * 16, at: R(), go: R(), w: R() * TAU, d: 0.6 + R() * 0.8, c: R() };
			});
		},
		draw: function (s, t) {
			var x = s.x, S = Math.min(s.w * 0.34, s.h * 0.34), sway = Math.sin(t * 0.5) * 0.05;
			var cx = s.w * (s.w > s.h * 1.2 ? 0.42 : 0.46) + sway * S, cy = s.h * 0.4;
			var turn = t * 0.12, cs = Math.cos(turn), sn = Math.sin(turn), n = s.p.length, hair = Math.max(0.6, 0.8 * s.size);
			x.lineCap = 'round';
			// The stem, and the head the seeds sit on.
			x.globalAlpha = 0.75 * (1 - s.out);
			x.strokeStyle = 'rgb(' + s.ramp[STEPS - 2] + ')';
			x.lineWidth = Math.max(1.5, S * 0.018);
			x.beginPath();
			x.moveTo(cx, cy);
			x.quadraticCurveTo(cx + S * 0.25 - sway * S, cy + S * 1.1, cx - S * 0.1 - sway * S * 2, s.h + 10);
			x.stroke();
			stamp(s, cx, cy, S * 0.12, STEPS - 3, 0.9 * (1 - s.out));
			// A gust (a click or tap): the seeds near it, more of them the closer, are blown away from the press.
			var gust = s.gusts && s.gusts.length ? s.gusts.shift() : null, gR = gust ? S * (0.7 + s.gustPower * 1.5) : 0;
			for (var i = 0; i < n; i++) {
				var p = s.p[i], X = p.X * cs - p.Z * sn, Z = p.X * sn + p.Z * cs, Y = -p.Y;
				var depth = 3.2 / (3.2 - Z), ph = fract(t / p.life + p.at), grow = 1, flown = 0, alpha = 0.35 + 0.35 * (Z + 1);
				if (gust && !p.blow) {
					var gx = cx + X * S * 0.78 * depth - gust.x, gy = cy + Y * S * 0.78 * depth - gust.y, gd = Math.sqrt(gx * gx + gy * gy) || 1;
					if (gd < gR && p.c < s.gustPower * 1.2 * (1 - gd / gR) + 0.15) {
						p.blow = { t0: t, dx: gx / gd, dy: gy / gd, sp: 1 - gd / gR, dur: (1.2 + p.d * 1.2) * clamp(s.speed || 1, 0.3, 3) };
					}
				}
				if (p.blow) {
					var bb = (t - p.blow.t0) / p.blow.dur;
					if (bb < 1) {
						// Off on the gust: along the push, rising, turning upright, fading at the end.
						var lean2 = smooth(bb * 3), far2 = bb * bb * 0.4 + bb * 0.6, reach = S * (1.4 + p.blow.sp * 1.6) * p.d;
						var ux2 = X + (Math.sin(t * 0.9 + p.w) * 0.4 + p.blow.dx * 0.3 - X) * lean2, uy2 = Y + (-0.9 - Y) * lean2;
						var len2 = S * 0.78 * depth, bx = cx + X * len2 + p.blow.dx * far2 * reach + Math.sin(t * 1.3 + p.w) * S * 0.05 * lean2;
						var by = cy + Y * len2 + p.blow.dy * far2 * reach - far2 * S * 0.45;
						var a2 = (0.35 + 0.35 * (Z + 1)) * (1 - smooth((bb - 0.55) / 0.45)) * (1 - s.out * 0.8);
						if (a2 > 0.02) {
							x.strokeStyle = 'rgb(' + s.ramp[clamp((p.c * 4 + 2) | 0, 0, STEPS - 1)] + ')';
							x.globalAlpha = clamp(a2 * 0.55, 0, 1);
							x.lineWidth = hair * s.unit * depth;
							x.beginPath();
							x.moveTo(bx - ux2 * len2 * 0.3, by - uy2 * len2 * 0.3);
							x.lineTo(bx, by);
							var base2 = Math.atan2(uy2, ux2), h2 = S * 0.17 * depth, flat2 = Math.hypot(ux2, uy2);
							for (var k2 = -3; k2 <= 3; k2++) {
								var b2 = base2 + k2 * (0.3 + (1 - Math.min(1, flat2)) * 0.55);
								x.moveTo(bx, by);
								x.lineTo(bx + Math.cos(b2) * h2, by + Math.sin(b2) * h2);
							}
							x.stroke();
							stamp(s, bx, by, 1.7 * s.size * depth * s.unit, 0, a2);
						}
						continue;
					}
					// Then it grows back on the head.
					var back = (t - p.blow.t0 - p.blow.dur) / (1.6 * clamp(s.speed || 1, 0.3, 3));
					if (back >= 1) { p.blow = null; } else { ph = 0.02; grow = smooth(back); }
				}
				if (p.go < s.wind && !p.blow) {
					grow = smooth(ph / 0.12);
					flown = clamp((ph - 0.55) / 0.45, 0, 1);
				}
				var ux = X, uy = Y, fx = cx, fy = cy;
				if (flown > 0) {
					// On the wind: away to the right and up, turning upright like a parachute.
					var lean = smooth(flown * 3), far = flown * flown * 0.35 + flown * 0.65;
					fx += far * s.w * 0.75 * p.d + Math.sin(t * 1.1 + p.w) * S * 0.06 * lean;
					fy -= far * S * (0.5 + p.d * 0.9) - Math.sin(t * 0.8 + p.w) * S * 0.12 * lean;
					ux += (Math.sin(t * 0.9 + p.w) * 0.4 + 0.25 - ux) * lean;
					uy += (-0.9 - uy) * lean;
					alpha *= 1 - smooth((flown - 0.6) / 0.4);
				}
				var len = S * 0.78 * grow * depth, ex = fx + ux * len, ey = fy + uy * len;
				place(s, p, ex, ey, 1.4);
				var mx = s.px - ex, my = s.py - ey; // moved by the pointer / the scroll
				ex = s.px; ey = s.py;
				alpha *= grow * (1 - s.out * 0.8);
				if (alpha < 0.02) { continue; }
				// The stalk: from the head (only its tip end once it has flown).
				var from = flown > 0 || Math.abs(mx) + Math.abs(my) > S * 0.3 ? 0.7 : 0.08;
				x.strokeStyle = 'rgb(' + s.ramp[clamp((p.c * 4 + 2) | 0, 0, STEPS - 1)] + ')';
				x.globalAlpha = clamp(alpha * 0.55, 0, 1);
				x.lineWidth = hair * s.unit * depth;
				x.beginPath();
				x.moveTo(ex - ux * len * (1 - from), ey - uy * len * (1 - from));
				x.lineTo(ex, ey);
				// Its little umbrella of hairs.
				var base = Math.atan2(uy, ux), h = S * 0.17 * grow * depth, flat = Math.hypot(ux, uy);
				for (var k = -3; k <= 3; k++) {
					var b = base + k * (0.3 + (1 - Math.min(1, flat)) * 0.55);
					x.moveTo(ex, ey);
					x.lineTo(ex + Math.cos(b) * h, ey + Math.sin(b) * h);
				}
				x.stroke();
				stamp(s, ex, ey, 1.7 * s.size * depth * s.unit, 0, alpha);
			}
		}
	};

	FX.filaments = {
		make: function (s) {
			var R = s.R, n = s.strands * (s.small ? 0.6 : 1) * clamp(s.amount, 0.4, 1.6);
			s.p = many(s, n, function (i, m) {
				return { o: (i + 0.5) / m * 2 - 1, f: R() * TAU, g: R() * TAU, v: 0.5 + R(), z: 0.4 + R() * R() * 1.5, at: R(), c: i / m, nodes: [] };
			});
		},
		draw: function (s, t) {
			var x = s.x, N = s.small ? 22 : 34, i, k, grad = x.createLinearGradient(0, 0, s.w, 0);
			grad.addColorStop(0, 'rgb(' + s.ramp[STEPS - 1] + ')');
			grad.addColorStop(0.5, 'rgb(' + s.ramp[2] + ')');
			grad.addColorStop(1, 'rgb(' + s.ramp[(STEPS * 0.6) | 0] + ')');
			x.lineCap = x.lineJoin = 'round';
			var fade = 1 - s.out;
			for (i = 0; i < s.p.length; i++) {
				var p = s.p[i], pts = [], yAt = function (q) {
					var fan = 0.07 + 0.93 * Math.pow(Math.abs(q * 2 - 1), 1.5);
					return s.h / 2 + s.h * (p.o * 0.46 * s.spread * fan
						+ Math.sin(q * 3.1 + t * 0.32 + p.o * 0.8) * 0.12
						+ Math.sin(q * 7 - t * 0.5 * p.v + p.f) * 0.035 * (0.4 + fan)
						+ Math.sin(q * 13 + t * 0.7 * p.v + p.g) * 0.01);
				};
				for (k = 0; k <= N; k++) {
					var q = k / N, X = -20 + q * (s.w + 40), node = p.nodes[k] || (p.nodes[k] = { k: p.f / TAU, ox: 0, oy: 0, vx: 0, vy: 0 });
					place(s, node, X, yAt(q), 1);
					pts.push(s.px, s.py);
				}
				x.strokeStyle = grad;
				x.lineWidth = p.z * s.size * s.unit;
				x.globalAlpha = (0.16 + 0.3 * (0.5 + 0.5 * Math.sin(t * 0.6 * p.v + p.g))) * fade;
				x.beginPath();
				x.moveTo(pts[0], pts[1]);
				for (k = 2; k < pts.length - 2; k += 2) {
					x.quadraticCurveTo(pts[k], pts[k + 1], (pts[k] + pts[k + 2]) / 2, (pts[k + 1] + pts[k + 3]) / 2);
				}
				x.stroke();
				// A bead of light running along it.
				var b = fract(p.at + t * 0.05 * p.v) * N, j = b | 0, m = b - j;
				if (j < N) {
					stamp(s, pts[j * 2] + (pts[j * 2 + 2] - pts[j * 2]) * m, pts[j * 2 + 1] + (pts[j * 2 + 3] - pts[j * 2 + 1]) * m,
						(1.4 + p.z) * s.size * s.unit * 1.3, 0, 0.9 * fade * smooth(Math.min(b, N - b) / 3));
				}
			}
		}
	};

	FX.storm = {
		make: function (s) {
			var R = s.R;
			s.p = many(s, 34 * s.n, function (i, m) {
				return { a: i / m * TAU * 3 + R() * 0.5, r: 0.3 + R() * 0.8, y: (i + 0.5) / m * 2 - 1, v: 0.75 + R() * 0.5, tz: (R() - 0.5) * 0.5, ts: R() * TAU, z: 0.7 + R() * 0.45, im: i + Math.floor(i / 5) * 3 };
			});
			if (!s.cards) { loadCards(s); }
		},
		draw: function (s, t) {
			var x = s.x, list = [], S = s.w * 0.42, i, p;
			if (!s.cards.length) { return; }
			for (i = 0; i < s.p.length; i++) {
				p = s.p[i];
				var a = p.a + t * 0.16 * p.v;
				list.push({ p: p, z: Math.sin(a) * p.r, X: Math.cos(a) * p.r, a: a });
			}
			list.sort(function (m, n) { return m.z - n.z; });
			for (i = 0; i < list.length; i++) {
				p = list[i].p;
				var depth = 2.6 / (2.6 - list[i].z), card = s.cards[p.im % s.cards.length];
				place(s, p, s.w / 2 + list[i].X * S * depth, s.h / 2 + (p.y * 0.42 + Math.sin(t * 0.4 + p.ts) * 0.05) * s.h * (0.65 + depth * 0.35), 2.4);
				// Turning on its own axis: the width follows the angle, never thinner than a sliver.
				var face = Math.cos(list[i].a * 0.6 + p.ts + t * 0.15), w = s.imgSize * p.z * depth * (s.small ? 0.5 : 1) * s.size;
				var sx = (face < 0 ? -1 : 1) * Math.max(0.3, Math.abs(face)), h = w * card.height / card.width;
				if (h > w * 1.4) { w *= 1.4 * w / h; h = w * card.height / card.width; }
				x.save();
				x.globalAlpha = clamp((depth - 0.5) * 1.15, 0.12, 1) * (1 - s.out * 0.9);
				x.translate(s.px, s.py);
				x.rotate(p.tz + Math.sin(t * 0.5 + p.ts) * 0.12);
				x.scale(Math.abs(sx), 1);
				x.drawImage(card, -w / 2, -h / 2, w, h);
				x.restore();
			}
		}
	};
	/** The storm's pictures, each drawn once with its rounded corners; coloured cards until (or unless) they load. */
	function loadCards(s) {
		var card = function (w, h, fill) {
			var c = document.createElement('canvas'), x = c.getContext('2d'), r = Math.min(s.radiusPx / s.imgSize * w, w / 2, h / 2);
			c.width = w; c.height = h;
			x.beginPath();
			x.moveTo(r, 0); x.arcTo(w, 0, w, h, r); x.arcTo(w, h, 0, h, r); x.arcTo(0, h, 0, 0, r); x.arcTo(0, 0, w, 0, r);
			x.closePath();
			x.clip();
			fill(x);
			return c;
		};
		s.cards = [];
		if (!s.images || !s.images.length) {
			for (var i = 0; i < 6; i++) {
				(function (n) {
					s.cards.push(card(240, n % 2 ? 240 : 170, function (x) {
						var g = x.createLinearGradient(0, 0, 240, 300);
						g.addColorStop(0, 'rgb(' + s.ramp[(n * 2) % STEPS] + ')');
						g.addColorStop(1, 'rgb(' + s.ramp[(n * 2 + 6) % STEPS] + ')');
						x.fillStyle = g;
						x.fillRect(0, 0, 240, 300);
					}));
				})(i);
			}
			return;
		}
		s.images.forEach(function (url) {
			var im = new Image();
			im.decoding = 'async';
			im.onload = function () {
				var k = Math.min(1, 420 / Math.max(im.naturalWidth, im.naturalHeight)), w = Math.max(1, Math.round(im.naturalWidth * k)), h = Math.max(1, Math.round(im.naturalHeight * k));
				s.cards.push(card(w, h, function (x) { x.drawImage(im, 0, 0, w, h); }));
				if (s.still) { s.frame(); }
			};
			im.src = url;
		});
	}

	FX.embers = {
		make: function (s) {
			var R = s.R;
			s.p = many(s, 340 * s.n * clamp(s.w / 1100, 0.5, 1.6), function () {
				return { a: R(), b: R(), v: 0.4 + R() * 0.9, w: R() * TAU, z: 0.7 + R() * R() * R() * 5, c: R() };
			});
		},
		draw: function (s, t) {
			var side = s.dir === 'left' || s.dir === 'right', back = s.dir === 'up' || s.dir === 'left', n = s.count(s.p.length);
			for (var i = 0; i < n; i++) {
				var p = s.p[i], u = fract(p.b + t * 0.06 * p.v), along = back ? 1 - u : u, wob = Math.sin(t * 0.8 * p.v + p.w) * 0.025 + Math.sin(u * 9 + p.w) * 0.015;
				var across = p.a + wob, X = (side ? along * 1.1 - 0.05 : across) * s.w, Y = (side ? across : along * 1.1 - 0.05) * s.h;
				place(s, p, X, Y);
				var fl = 0.6 + 0.4 * Math.sin(t * (2 + p.v * 3) + p.w * 3);
				stamp(s, s.px, s.py, p.z * s.size * 1.7 * s.unit, p.c * STEPS, Math.min(1, u * 6) * smooth((1 - u) * 2.2) * fl);
			}
		}
	};

	FX.words = {
		make: function (s) {
			var R = s.R, c = document.createElement('canvas'), x = c.getContext('2d', { willReadFrequently: true });
			var lines = String(s.text).split(/\r?\n/).map(function (l) { return l.trim(); }).filter(Boolean);
			c.width = Math.max(1, Math.round(s.w)); c.height = Math.max(1, Math.round(s.h));
			var fontOf = function (px) { return s.weight + ' ' + px + 'px ' + s.font; }, px = 200, widest = 1;
			x.font = fontOf(px);
			lines.forEach(function (l) { widest = Math.max(widest, x.measureText(l).width); });
			px = Math.floor(Math.min(px * s.w * 0.88 / widest, s.h * 0.74 / (lines.length * 1.05)));
			x.font = fontOf(px);
			x.textAlign = 'center';
			x.textBaseline = 'middle';
			x.fillStyle = '#000';
			lines.forEach(function (l, i) { x.fillText(l, s.w / 2, s.h / 2 + (i - (lines.length - 1) / 2) * px * 1.05); });
			var data = x.getImageData(0, 0, c.width, c.height).data, inked = 0, i;
			for (i = 3; i < data.length; i += 4) { if (data[i] > 128) { inked++; } }
			var want = (s.small ? 1100 : 2600) * s.amount, step = Math.max(2.4, Math.sqrt(inked / Math.max(1, want)));
			s.step = step;
			var spots = [];
			for (var Y = 0; Y < c.height; Y += step) {
				for (var X = 0; X < c.width; X += step) {
					if (data[((Y | 0) * c.width + (X | 0)) * 4 + 3] > 128) { spots.push([X + (R() - 0.5) * step * 0.5, Y + (R() - 0.5) * step * 0.5]); }
				}
			}
			s.p = many(s, spots.length, function (n) {
				var a = R() * TAU, far = 0.5 + R() * 0.8;
				return { X: spots[n] ? spots[n][0] : 0, Y: spots[n] ? spots[n][1] : 0, sx: s.w / 2 + Math.cos(a) * s.w * far, sy: s.h / 2 + Math.sin(a) * s.h * far, w: R() * TAU, c: R() };
			});
		},
		draw: function (s, t) {
			var n = s.p.length, gather = s.still ? 9 : s.seen * 0.9 * Math.max(0.2, s.speed);
			for (var i = 0; i < n; i++) {
				var p = s.p[i], g = clamp((gather - 0.15 - p.k * 0.7) / 1.1, 0, 1), e = 1 - Math.pow(1 - g, 4);
				var X = p.sx + (p.X - p.sx) * e + Math.sin(t * 1.4 + p.w) * s.step * 0.13, Y = p.sy + (p.Y - p.sy) * e + Math.cos(t * 1.2 + p.w) * s.step * 0.13;
				// On the way in they curve rather than fly straight.
				X += Math.sin(e * Math.PI) * 60 * (p.c - 0.5);
				place(s, p, X, Y);
				stamp(s, s.px, s.py, s.step * (s.glow ? 0.8 : 0.85) * s.size, (p.X / s.w) * STEPS * 0.75 + p.c * 3, Math.min(1, g * 4) * (0.72 + 0.28 * Math.sin(t * 2 + p.w * 5)) * (1 - s.out * 0.7));
			}
		}
	};

	/*
	 * Your Logo: the particles gather into a picture, scatter from the pointer and come together again. The picture is
	 * read once (make): its see-through background, or a plain background the colour of its corners, is left out, and
	 * each particle keeps the colour of its spot (or takes the theme ramp).
	 */
	FX.logo = {
		make: function (s) {
			var R = s.R, im = s.img;
			s.p = [];
			if (!im || !im.naturalWidth) { return; }
			var k = Math.min(s.w * s.fit / im.naturalWidth, s.h * s.fit / im.naturalHeight), w = Math.max(1, Math.round(im.naturalWidth * k)), h = Math.max(1, Math.round(im.naturalHeight * k));
			var c = document.createElement('canvas'), x = c.getContext('2d', { willReadFrequently: true }), data;
			c.width = w; c.height = h;
			x.drawImage(im, 0, 0, w, h);
			try { data = x.getImageData(0, 0, w, h).data; } catch (e) { s.el.classList.add('sc-ptcl--plain'); return; }
			var at = function (X, Y) { return ((Y | 0) * w + (X | 0)) * 4; }, bg = null;
			// A plain background: all four corners solid and the same colour.
			var cs = [at(0, 0), at(w - 1, 0), at(0, h - 1), at(w - 1, h - 1)];
			if (cs.every(function (i) { return data[i + 3] > 200; })) {
				var b0 = cs[0];
				if (cs.every(function (i) { return Math.abs(data[i] - data[b0]) + Math.abs(data[i + 1] - data[b0 + 1]) + Math.abs(data[i + 2] - data[b0 + 2]) < 60; })) {
					bg = [data[b0], data[b0 + 1], data[b0 + 2]];
				}
			}
			var ink = function (i) {
				if (data[i + 3] < 128) { return false; }
				return !bg || Math.abs(data[i] - bg[0]) + Math.abs(data[i + 1] - bg[1]) + Math.abs(data[i + 2] - bg[2]) > 70;
			};
			var inked = 0, i;
			for (i = 0; i < data.length; i += 4) { if (ink(i)) { inked++; } }
			if (!inked) { s.el.classList.add('sc-ptcl--plain'); return; }
			var want = (s.small ? 1300 : 3000) * s.amount, step = Math.max(2.2, Math.sqrt(inked / Math.max(1, want)));
			var ox = (s.w - w) / 2, oy = (s.h - h) / 2, spots = [];
			s.step = step;
			for (var Y = 0; Y < h; Y += step) {
				for (var X = 0; X < w; X += step) {
					i = at(X, Y);
					if (ink(i)) { spots.push([ox + X + (R() - 0.5) * step * 0.4, oy + Y + (R() - 0.5) * step * 0.4, data[i], data[i + 1], data[i + 2]]); }
				}
			}
			s.p = many(s, spots.length, function (n) {
				var a = R() * TAU, far = 0.5 + R() * 0.8, q = spots[n] || [0, 0, 255, 255, 255];
				return { X: q[0], Y: q[1], rgb: q[2] + ',' + q[3] + ',' + q[4], sx: s.w / 2 + Math.cos(a) * s.w * far, sy: s.h / 2 + Math.sin(a) * s.h * far, w: R() * TAU, c: R() };
			});
		},
		draw: function (s, t) {
			var n = s.p.length, gather = s.still ? 9 : s.seen * 0.9 * Math.max(0.2, s.speed), cache = s.ownDots || (s.ownDots = {});
			for (var i = 0; i < n; i++) {
				var p = s.p[i], g = clamp((gather - 0.15 - p.k * 0.7) / 1.1, 0, 1), e = 1 - Math.pow(1 - g, 4);
				var X = p.sx + (p.X - p.sx) * e + Math.sin(t * 1.4 + p.w) * s.step * 0.1, Y = p.sy + (p.Y - p.sy) * e + Math.cos(t * 1.2 + p.w) * s.step * 0.1;
				X += Math.sin(e * Math.PI) * 60 * (p.c - 0.5);
				place(s, p, X, Y);
				var alpha = Math.min(1, g * 4) * (0.8 + 0.2 * Math.sin(t * 2 + p.w * 5)) * (1 - s.out * 0.7);
				if (s.own) {
					if (alpha <= 0.01) { continue; }
					var d = cache[p.rgb] || (cache[p.rgb] = dot(p.rgb, s.glow)), size = s.step * (s.glow ? 0.75 : 0.95) * s.size * (s.glow ? 3.4 : 1.2);
					s.x.globalAlpha = alpha > 1 ? 1 : alpha;
					s.x.drawImage(d, s.px - size / 2, s.py - size / 2, size, size);
				} else {
					stamp(s, s.px, s.py, s.step * (s.glow ? 0.75 : 0.95) * s.size, (p.X / s.w) * STEPS * 0.75 + p.c * 3, alpha);
				}
			}
		}
	};

	/*
	 * Light Path: a stream of light along a path down the element. Its head follows the scroll: it sits on the furthest
	 * point of the path that is still above the middle of the screen, so the light leads the visitor down the page.
	 * The path is sampled once (make) into points with their arc length; everything else is looked up on it.
	 */
	function pathPoints(s) {
		var pts = [], N = 420, i, q, sw = s.swing, T = s.turns;
		if (s.shape === 'custom' && s.d) {
			try {
				var NS = 'http://www.w3.org/2000/svg', svg = document.createElementNS(NS, 'svg'), el = document.createElementNS(NS, 'path');
				svg.setAttribute('style', 'position:absolute;width:0;height:0;overflow:hidden');
				el.setAttribute('d', s.d);
				svg.appendChild(el);
				document.body.appendChild(svg);
				var len = el.getTotalLength();
				for (i = 0; i <= N && len > 0; i++) {
					var pt = el.getPointAtLength(i / N * len);
					pts.push([pt.x / 100 * s.w, pt.y / 100 * s.h]);
				}
				svg.parentNode.removeChild(svg);
			} catch (e) { pts = []; }
			if (pts.length > 2) { return pts; }
		}
		var top = 0.03, span = 0.94;
		for (i = 0; i <= N; i++) {
			q = i / N;
			var X, Y = top + span * q;
			if (s.shape === 'zigzag') {
				X = 0.5 + sw * (2 / Math.PI) * Math.asin(0.97 * Math.sin(q * T * Math.PI));
			} else if (s.shape === 'loops') {
				// A stretched cycloid down the page: it curls into a loop at every bend.
				var th = q * T * TAU;
				Y = q - 1.7 * Math.sin(th) / (T * TAU);
				X = 0.5 + sw * Math.sin(th) * 0.9;
			} else if (s.shape === 'straight') {
				X = 0.5 + Math.sin(q * Math.PI * 1.5) * 0.015;
			} else {
				X = 0.5 + sw * Math.sin(q * T * Math.PI);
			}
			pts.push([X, Y]);
		}
		if (s.shape === 'loops') {
			var lo = Infinity, hi = -Infinity;
			pts.forEach(function (p) { lo = Math.min(lo, p[1]); hi = Math.max(hi, p[1]); });
			pts.forEach(function (p) { p[1] = top + span * (p[1] - lo) / (hi - lo || 1); });
		}
		return pts.map(function (p) { return [p[0] * s.w, p[1] * s.h]; });
	}

	FX.path = {
		make: function (s) {
			var R = s.R, pts = pathPoints(s), L = [0], i;
			for (i = 1; i < pts.length; i++) { L.push(L[i - 1] + Math.hypot(pts[i][0] - pts[i - 1][0], pts[i][1] - pts[i - 1][1])); }
			s.pts = pts; s.L = L; s.total = L[L.length - 1] || 1;
			s.p = many(s, 1000 * s.n, function () {
				return { u: R(), off: bell(R), v: 0.6 + R() * 0.8, w: R() * TAU, z: 0.4 + R() * R() * 1.6, c: R() };
			});
			if (s.head == null) { s.head = -1; }
		},
		/** The point at arc length a (clamped): left in s.ax, s.ay, with the unit normal in s.nx, s.ny. */
		at: function (s, a) {
			var L = s.L, lo = 0, hi = L.length - 1;
			a = clamp(a, 0, s.total);
			while (hi - lo > 1) { var mid = (lo + hi) >> 1; if (L[mid] < a) { lo = mid; } else { hi = mid; } }
			var A = s.pts[lo], B = s.pts[hi], k = (a - L[lo]) / ((L[hi] - L[lo]) || 1), dx = B[0] - A[0], dy = B[1] - A[1], d = Math.hypot(dx, dy) || 1;
			s.ax = A[0] + dx * k; s.ay = A[1] + dy * k; s.nx = -dy / d; s.ny = dx / d;
		},
		/** How far along the path the head belongs: the longest stretch whose points are all above line y. */
		target: function (s, y) {
			var best = 0, pts = s.pts;
			for (var i = 0; i < pts.length; i++) { if (pts[i][1] > y) { break; } best = s.L[i]; }
			return best;
		},
		draw: function (s, t) {
			var x = s.x, self = FX.path, i, a;
			var want = s.still ? s.total : self.target(s, (window.innerHeight || s.h) * 0.55 - s.el.getBoundingClientRect().top);
			// The head glides to its place rather than jumping with every scroll step.
			if (s.head < 0 || s.still) { s.head = want; } else { s.head += (want - s.head) * (1 - Math.exp(-(s.dt || 0.016) * 4)); }
			var head = s.head, fade = 1 - s.out, W = s.width * (s.small ? 0.7 : 1);
			var from = s.trail === 'comet' ? Math.max(0, head - Math.min(s.total * 0.3, Math.max(240, s.h * 0.25))) : 0, span = head - from;
			x.lineCap = x.lineJoin = 'round';
			var line = function (a0, a1, alpha, widths, color) {
				if (a1 - a0 < 2) { return; }
				x.beginPath();
				for (a = a0; a < a1; a += 6) { self.at(s, a); if (a === a0) { x.moveTo(s.ax, s.ay); } else { x.lineTo(s.ax, s.ay); } }
				self.at(s, a1); x.lineTo(s.ax, s.ay);
				x.strokeStyle = 'rgb(' + s.ramp[color] + ')';
				for (var g = 0; g < widths.length; g++) { x.globalAlpha = alpha[g] * fade; x.lineWidth = widths[g]; x.stroke(); }
			};
			// The way ahead: a faint thread.
			if (s.ahead) { line(head, s.total, [0.12], [1.2 * s.unit], STEPS - 2); }
			// The lit way: a soft glow under the particles.
			if (span > 2) { line(from, head, s.glow ? [0.05, 0.07, 0.22] : [0.28], s.glow ? [W * 2.2, W * 1.1, 1.6] : [Math.max(1.5, W * 0.18)], Math.round(STEPS / 3)); }
			// The stream: particles flow towards the head, thicker and brighter near it.
			var n = s.count(s.p.length), rate = 150 / Math.max(span, 300);
			for (i = 0; i < n && span > 2; i++) {
				var p = s.p[i], u = fract(p.u + t * rate * p.v), pos = from + u * span, near = u;
				self.at(s, pos);
				var spread = W * (0.25 + 0.75 * near) * 0.5, side = p.off * spread + Math.sin(t * 1.3 * p.v + p.w) * spread * 0.25;
				place(s, p, s.ax + s.nx * side, s.ay + s.ny * side);
				var alpha = s.trail === 'comet' ? Math.pow(near, 1.6) : 0.25 + 0.75 * Math.pow(near, 2);
				stamp(s, s.px, s.py, p.z * s.size * 1.9 * s.unit * (0.6 + 0.6 * near), (pos / s.total) * STEPS * 0.8 + p.c * 2.4, alpha * Math.min(1, u * 12) * fade);
			}
			// The head: a bright light with a few sparks round it.
			if (head > 1) {
				self.at(s, head);
				var hx = s.ax, hy = s.ay, pulse = 0.85 + 0.15 * Math.sin(t * 3);
				stamp(s, hx, hy, W * 1.6 * pulse, 0, 0.9 * fade);
				stamp(s, hx, hy, W * 0.6, 0, fade);
				for (i = 0; i < 14; i++) {
					var ang = i * 2.4 + t * (0.6 + (i % 3) * 0.3), r = W * (0.5 + (i % 5) * 0.32) * (0.8 + 0.2 * Math.sin(t * 2 + i));
					stamp(s, hx + Math.cos(ang) * r, hy + Math.sin(ang) * r, s.size * 2.2 * s.unit, i % STEPS, 0.7 * fade);
				}
			}
		}
	};

	/* ------------------------------------------------------------ one element ------------------------------------------------------------ */
	function init(el) {
		var canvas = el.querySelector('.sc-ptcl__canvas'), s;
		try { s = JSON.parse(el.getAttribute('data-particles') || '{}'); } catch (e) { return; }
		var fx = FX[s.effect], ctx = canvas && canvas.getContext && canvas.getContext('2d');
		if (!fx || !ctx || !window.upwAnimRaf) { return; }

		var host = el;
		if (el.classList.contains('sc-ptcl--section')) {
			// Behind the section: a direct child of it, so it fills the section rather than its own column.
			host = window.upwBandOf(el) || el;
			host.classList.add('sc-ptcl-host');
			if (el.parentElement !== host) { host.insertBefore(el, host.firstChild); }
		}

		s.el = el;
		s.x = ctx;
		s.still = CFG.reducedMotion !== false && window.upwReduceMotion && window.upwReduceMotion();
		s.ramp = ramp(s.colors);
		s.dots = s.ramp.map(function (c) { return dot(c, s.glow); });
		s.seen = 0; s.out = 0; s.over = false; s.live = false; s.dt = 0;
		s.mx = s.my = -9999;

		var time = 4, quality = 1, last = 0, slow = 0, quiet = 0, spin = 0, lastY = null, visible = false, dpr = 1;
		s.count = function (n) { return Math.max(1, Math.round(n * quality)); };

		function size() {
			var w = el.clientWidth, h = el.clientHeight;
			if (!w || !h || (s.w === w && s.h === h)) { return false; }
			s.w = w; s.h = h;
			s.small = w < 768;
			s.n = s.amount * (s.small ? 0.55 : 1);
			s.unit = s.small ? 0.85 : 1;
			dpr = Math.min(window.devicePixelRatio || 1, s.small ? 2 : 1.5);
			canvas.width = Math.round(w * dpr);
			canvas.height = Math.round(h * dpr);
			s.R = rng(SEED);
			fx.make(s);
			return true;
		}

		s.frame = function () {
			if (!s.w) { return; }
			ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
			ctx.globalCompositeOperation = 'source-over';
			ctx.globalAlpha = 1;
			ctx.clearRect(0, 0, s.w, s.h);
			if (s.glow && s.effect !== 'storm') { ctx.globalCompositeOperation = 'lighter'; }
			fx.draw(s, time);
		};

		function tick(now) {
			if (!el.isConnected) { return false; }
			var raw = last ? now - last : 16, dt = Math.min(0.05, raw / 1000);
			last = now;
			// A device that can't keep up draws fewer particles.
			if (raw < 200) {
				slow = raw > 30 ? slow + 1 : Math.max(0, slow - 1);
				if (slow > 40 && quality > 0.3) { quality *= 0.75; slow = 0; }
			}
			if (s.scroll === 'spin') {
				var y = window.upwAnimRaf.scrollY;
				if (lastY !== null) { spin = Math.min(9, spin + Math.abs(y - lastY) * 0.02); }
				lastY = y;
				spin *= Math.pow(0.04, dt);
			} else if (s.scroll === 'scatter') {
				s.out = smooth((window.upwScrollProgress(host) - 0.55) / 0.4);
			}
			time += dt * s.speed * (1 + spin);
			s.seen += dt;
			s.dt = dt;
			// The springs run while the pointer is near and for a moment after it leaves; the rest of the time they cost nothing.
			if (s.over) { quiet = 0; s.live = true; } else if (s.live && (quiet += dt) > 2.5) {
				s.live = false;
				s.p.forEach(function (p) { p.ox = p.oy = p.vx = p.vy = 0; if (p.nodes) { p.nodes = []; } });
			}
			s.frame();
		}

		function go() {
			if (!size()) { if (!s.w) { return; } }
			el.classList.add('sc-ptcl--ready');
			if (s.still) { time = 6; s.frame(); return; }
			if (visible) { last = 0; window.upwAnimRaf.add(tick); }
		}

		// A size change (the window, or the section growing as its pictures load) makes the particles again.
		if ('ResizeObserver' in window) {
			var wait = 0;
			new ResizeObserver(function () {
				clearTimeout(wait);
				wait = setTimeout(function () { if (size() && (s.still || !visible)) { s.frame(); } }, 120);
			}).observe(el);
		}

		if (s.pointer && !s.still && window.matchMedia && window.matchMedia('(hover: hover)').matches) {
			host.addEventListener('pointermove', function (e) {
				var r = el.getBoundingClientRect();
				s.mx = e.clientX - r.left; s.my = e.clientY - r.top;
				s.over = true;
			}, { passive: true });
			host.addEventListener('pointerleave', function () { s.over = false; });
		}

		// Dandelion: a click or a tap is a gust (never on a link, a button or a field).
		if (s.effect === 'dandelion' && s.gust && !s.still) {
			s.gusts = [];
			host.addEventListener('pointerdown', function (e) {
				if (e.target && e.target.closest && e.target.closest('a,button,input,select,textarea,label,[role="button"]')) { return; }
				var r = el.getBoundingClientRect();
				if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) { return; }
				if (s.gusts.length < 3) { s.gusts.push({ x: e.clientX - r.left, y: e.clientY - r.top }); }
			}, { passive: true });
		}

		var start = function () {
			window.upwInView(el, function (inView) {
				visible = inView;
				if (inView) { go(); } else { window.upwAnimRaf.remove(tick); }
			}, { rootMargin: '80px' });
			if (s.still) { go(); }
		};
		// Your Logo: the picture is loaded before the particles are made. One that cannot be read stays as the picture.
		if (s.effect === 'logo') {
			var plain = function () { el.classList.add('sc-ptcl--plain'); };
			if (!s.logo) { plain(); return; }
			var im = new Image();
			im.decoding = 'async';
			im.onload = function () {
				s.img = im;
				start();
			};
			im.onerror = plain;
			im.src = s.logo;
			return;
		}
		// Words: the theme's heading font, read from a real heading (added for a moment), and loaded before they are drawn.
		if (s.effect === 'words') {
			var font = function () {
				var probe = document.createElement('h2');
				probe.style.cssText = 'position:absolute;visibility:hidden';
				el.appendChild(probe);
				s.font = getComputedStyle(probe).fontFamily || 'sans-serif';
				el.removeChild(probe);
			};
			font();
			if (document.fonts && document.fonts.load) {
				// A font whose stylesheet comes late: make the words again in it.
				document.fonts.addEventListener('loadingdone', function () {
					font();
					if (s.w) { s.R = rng(SEED); fx.make(s); if (s.still || !visible) { s.frame(); } }
				});
				var late, loaded = function () { if (late) { clearTimeout(late); late = 0; start(); } };
				late = setTimeout(function () { late = 0; start(); }, 3000);
				document.fonts.load(s.weight + ' 100px ' + s.font, s.text).then(loaded, loaded);
				return;
			}
		}
		start();
	}

	function boot() {
		var els = document.querySelectorAll('.sc-ptcl[data-particles]');
		for (var i = 0; i < els.length; i++) {
			if (els[i].__ptcl) { continue; }
			els[i].__ptcl = 1;
			init(els[i]);
		}
	}

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }

	// Editors that insert this element's markup after the page has loaded call every entry (the scan skips what is set up).
	window.fwShortcodeInit = window.fwShortcodeInit || [];
	window.fwShortcodeInit.push(function () { boot(); });
})();
