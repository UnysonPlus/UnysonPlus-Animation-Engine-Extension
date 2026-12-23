/**
 * Scrollytelling style: Mist (WebGL). Full-screen pictures behind the scenes; when the scene changes a cloud bursts
 * from a point of the picture, covers the old one and clears on the new one. The change runs on its own clock
 * (data-story-mist "dur", 1.7 s by default), not with the scroll.
 *
 * Pictures: the style's own list (one per scene, with an optional phone list), else each scene's (or media layer's)
 * first <img>. A plain <img> under the canvas always holds the current picture, so without WebGL, with a picture
 * that cannot be drawn (another site's, no CORS) or after a lost context the change is a plain swap.
 * Reduced motion: the core lays the Stage out as plain columns and calls onPlain(), which gives each scene its
 * picture as a background. Pictures load once the section is within 2.5 screens. State is per section.
 */
(function () {
	'use strict';

	var VERT = 'attribute vec2 p;varying vec2 v;void main(){v=p*.5+.5;gl_Position=vec4(p,0.,1.);}';
	var FRAG = [
		'precision highp float;',
		'varying vec2 v;',
		'uniform sampler2D a, b;',
		'uniform float t, as;',
		'uniform vec2 n, sa, sb;',
		'uniform vec3 c;',
		'float h(vec2 p){ return fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453); }',
		'float ns(vec2 p){ vec2 i = floor(p), f = fract(p); f = f * f * (3. - 2. * f);',
		'  return mix(mix(h(i), h(i + vec2(1, 0)), f.x), mix(h(i + vec2(0, 1)), h(i + vec2(1, 1)), f.x), f.y); }',
		'float fb(vec2 p){ float s = 0., w = .5; for (int i = 0; i < 5; i++) { s += w * ns(p); p = p * 2.03 + 7.; w *= .5; } return s; }',
		'void main(){',
		'  vec2 ua = (v - .5) * sa + .5; ua.y = 1. - ua.y;',
		'  vec2 ub = (v - .5) * sb + .5; ub.y = 1. - ub.y;',
		'  if (t >= 1.) { gl_FragColor = texture2D(b, ub); return; }',
		'  vec2 q = (v - n) * vec2(as, 1.);',
		'  float f = fb(q * 3.2 + vec2(t * 1.1, -t * .7) + fb(q * 5. - t) * 1.3);',
		'  float d = length(q) / max(as, 1.) * 1.02 + (f - .5) * .62;',
		'  float e = t * 1.75 - .36;',
		'  float k = smoothstep(e + .1, e - .12, d);',
		'  vec3 col = mix(texture2D(a, ua).rgb, texture2D(b, ub).rgb, k);',
		'  float m = smoothstep(.42, .0, abs(d - e - .02)) * (.55 + .65 * f) * smoothstep(0., .1, t) * smoothstep(1., .72, t);',
		'  gl_FragColor = vec4(mix(col, c, clamp(m, 0., 1.)), 1.);',
		'}'
	].join('\n');

	function readCfg(section) {
		try { return JSON.parse(window.atob(section.getAttribute('data-story-mist') || '')) || {}; } catch (e) { return {}; }
	}
	function isPhone() { return !!(window.matchMedia && window.matchMedia('(max-width: 767px)').matches); }
	// The pictures to use, and the point the cloud starts from (fractions of the picture).
	function pick(cfg) {
		var phone = isPhone() && cfg.phone && cfg.phone.length;
		return {
			list: phone ? cfg.phone : (cfg.pics || []),
			x: +(phone ? cfg.px : cfg.x), y: +(phone ? cfg.py : cfg.y)
		};
	}
	function firstImg(node) { return node.tagName === 'IMG' ? node : node.querySelector('img'); }
	// The largest size a picture offers (its srcset), not the one the browser chose for its small box.
	function bestSrc(im) {
		var best = im.getAttribute('src') || im.getAttribute('data-src') || im.currentSrc || '', bw = 0;
		String(im.getAttribute('srcset') || im.getAttribute('data-srcset') || '').split(',').forEach(function (c) {
			var m = c.trim().match(/^(\S+)\s+(\d+(?:\.\d+)?)([wx])$/), n = m ? (m[3] === 'x' ? m[2] * 1000 : +m[2]) : 0;
			if (n > bw) { bw = n; best = m[1]; }
		});
		return best;
	}
	// "#rrggbb", "rgb(a)(…)" or "" → [r,g,b] in 0..1 (empty = a warm white).
	function rgb(s) {
		var m;
		s = String(s || '').trim();
		if ((m = s.match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i))) {
			var hx = m[1].length === 3 ? m[1].replace(/./g, '$&$&') : m[1];
			return [parseInt(hx.slice(0, 2), 16) / 255, parseInt(hx.slice(2, 4), 16) / 255, parseInt(hx.slice(4, 6), 16) / 255];
		}
		if ((m = s.match(/rgba?\(\s*([\d.]+)[ ,]+([\d.]+)[ ,]+([\d.]+)/i))) { return [m[1] / 255, m[2] / 255, m[3] / 255]; }
		return [1, 0.985, 0.97];
	}
	function cover(iw, ih, cw, ch) { var ir = iw / ih, cr = cw / ch; return ir > cr ? [cr / ir, 1] : [1, ir / cr]; }

	function makeInstance(ctx) {
		var section = ctx.section, cfg = readCfg(section), p = pick(cfg), list = p.list.slice(), own = [];
		var stage = section.classList.contains('upw-story--stage');
		if (!list.length) {
			// No pictures of its own: each scene's / layer's first picture.
			ctx.layers.forEach(function (l) {
				var im = firstImg(l);
				if (im) { own.push(im); }
				list.push(im ? bestSrc(im) : '');
			});
		}
		if (!list.some(Boolean)) { return null; }
		var dur = Math.max(0.3, +cfg.dur || 1.7), col = rgb(cfg.colour);
		var RAF = window.upwAnimRaf;

		var wrap = document.createElement('div');
		wrap.className = stage ? 'upw-story-backdrop upw-story-mist' : 'upw-story-mist upw-story-mist--panel';
		wrap.setAttribute('aria-hidden', 'true');
		var still = document.createElement('img');
		still.className = 'upw-story-mist__still';
		still.alt = '';
		still.decoding = 'async';
		var canvas = document.createElement('canvas');
		canvas.className = 'upw-story-mist__canvas';
		wrap.appendChild(still);
		wrap.appendChild(canvas);
		var host = ctx.media, bd = stage ? host.querySelector(':scope > .upw-story-backdrop') : null;
		if (bd) { host.insertBefore(wrap, bd.nextSibling); }
		else if (stage) { host.insertBefore(wrap, host.firstChild); }
		else {
			if (getComputedStyle(host).position === 'static') { host.style.position = 'relative'; }
			host.appendChild(wrap);
		}
		section.classList.add('upw-story--mist');
		if (stage) { section.classList.add('upw-story--has-backdrop'); } // photographs behind the scenes: light text
		own.forEach(function (im) { im.classList.add('upw-story-mist-src'); });

		var gl = null, prog = null, buf = null, U = {};
		try { gl = canvas.getContext('webgl', { alpha: false, antialias: false, premultipliedAlpha: false }); } catch (e) { gl = null; }
		function sh(type, src) { var o = gl.createShader(type); gl.shaderSource(o, src); gl.compileShader(o); return gl.getShaderParameter(o, gl.COMPILE_STATUS) ? o : null; }
		if (gl) {
			var vs = sh(gl.VERTEX_SHADER, VERT), fs = sh(gl.FRAGMENT_SHADER, FRAG);
			if (vs && fs) {
				prog = gl.createProgram();
				gl.attachShader(prog, vs); gl.attachShader(prog, fs);
				gl.bindAttribLocation(prog, 0, 'p');
				gl.linkProgram(prog);
				if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) { prog = null; }
			}
			if (prog) {
				gl.useProgram(prog);
				buf = gl.createBuffer();
				gl.bindBuffer(gl.ARRAY_BUFFER, buf);
				gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
				gl.enableVertexAttribArray(0);
				gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);
				['a', 'b', 't', 'as', 'n', 'sa', 'sb', 'c'].forEach(function (k) { U[k] = gl.getUniformLocation(prog, k); });
				gl.uniform1i(U.a, 0); gl.uniform1i(U.b, 1);
				gl.uniform3f(U.c, col[0], col[1], col[2]);
			} else { gl = null; }
		}
		if (!gl && canvas.parentNode) { canvas.parentNode.removeChild(canvas); }

		var imgs = [], tex = [], ready = [], from = 0, to = 0, t = 1, last = null, dead = false, loaded = false, w = 0, h = 0;
		function at(i) { return Math.max(0, Math.min(list.length - 1, i)); }

		function glOff() { // drop to the plain swap
			if (!gl) { return; }
			try { tex.forEach(function (x) { if (x) { gl.deleteTexture(x); } }); if (buf) { gl.deleteBuffer(buf); } if (prog) { gl.deleteProgram(prog); } } catch (e) {}
			gl = null;
			if (canvas.parentNode) { canvas.parentNode.removeChild(canvas); }
			wrap.classList.remove('is-gl');
		}
		canvas.addEventListener('webglcontextlost', function (e) { e.preventDefault(); RAF.remove(frame); glOff(); still.src = list[to] || still.src; });

		function upload(i) {
			if (!gl || !imgs[i] || !imgs[i].naturalWidth) { return; }
			try {
				var x = tex[i] || gl.createTexture();
				gl.activeTexture(gl.TEXTURE2);
				gl.bindTexture(gl.TEXTURE_2D, x);
				gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, false);
				gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, imgs[i]);
				gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
				gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
				gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
				gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
				tex[i] = x; ready[i] = true;
			} catch (e) { glOff(); } // a picture from another site without CORS cannot be drawn
		}
		function load() {
			if (loaded || dead) { return; }
			loaded = true;
			list.forEach(function (src, i) {
				if (!src) { return; }
				var im = new Image();
				im.decoding = 'async';
				im.onload = function () {
					if (dead) { return; }
					upload(i);
					if (i === to) { still.src = src; draw(); }
				};
				im.src = src;
				imgs[i] = im;
			});
			if (list[to]) { still.src = list[to]; }
		}

		function size() {
			if (dead) { return; }
			var r = wrap.getBoundingClientRect(), q = Math.min(window.devicePixelRatio || 1, 1.5);
			w = Math.max(1, Math.round(r.width)); h = Math.max(1, Math.round(r.height));
			if (gl) {
				canvas.width = Math.round(w * q); canvas.height = Math.round(h * q);
				gl.viewport(0, 0, canvas.width, canvas.height);
			}
			draw();
		}
		function draw() {
			if (!gl || dead || !ready[to]) { return; }
			var A = ready[from] ? from : to;
			var ib = imgs[to], ia = imgs[A];
			var sa = cover(ia.naturalWidth, ia.naturalHeight, w, h), sb = cover(ib.naturalWidth, ib.naturalHeight, w, h);
			gl.activeTexture(gl.TEXTURE0); gl.bindTexture(gl.TEXTURE_2D, tex[A]);
			gl.activeTexture(gl.TEXTURE1); gl.bindTexture(gl.TEXTURE_2D, tex[to]);
			gl.uniform1f(U.t, Math.min(1, t));
			gl.uniform1f(U.as, w / h);
			gl.uniform2f(U.sa, sa[0], sa[1]);
			gl.uniform2f(U.sb, sb[0], sb[1]);
			// The point stays on the same spot of the new picture, whatever part of it the screen shows.
			gl.uniform2f(U.n, 0.5 + ((isNaN(p.x) ? 0.5 : p.x) - 0.5) / sb[0], 0.5 - ((isNaN(p.y) ? 0.5 : p.y) - 0.5) / sb[1]);
			gl.drawArrays(gl.TRIANGLES, 0, 3);
			wrap.classList.add('is-gl');
		}
		function frame(ts) {
			if (dead) { return false; }
			if (last === null) { last = ts; }
			t += Math.min(0.06, (ts - last) / 1000) / dur;
			last = ts;
			if (t >= 1) { t = 1; from = to; still.src = list[to]; draw(); return false; }
			draw();
		}

		function onResize() { size(); }
		window.addEventListener('resize', onResize);
		var stopNear = null;
		if (typeof window.upwInView === 'function') {
			stopNear = window.upwInView(section, function (on) { if (on) { load(); } }, { rootMargin: '250% 0px', once: true });
		} else if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (en) { if (en[0].isIntersecting) { io.disconnect(); load(); } }, { rootMargin: '250% 0px' });
			io.observe(section);
			stopNear = function () { io.disconnect(); };
		} else { load(); }
		size();

		return {
			go: function (i) {
				i = at(i);
				if (dead || i === to) { return; }
				load();
				if (!list[i]) { return; }
				var smooth = gl && ready[i] && ready[to];
				from = to; to = i;
				if (!smooth) { t = 1; from = to; still.src = list[i]; draw(); return; }
				t = 0; last = null;
				RAF.remove(frame); RAF.add(frame);
			},
			dispose: function () {
				if (dead) { return; }
				RAF.remove(frame);
				glOff();
				dead = true;
				window.removeEventListener('resize', onResize);
				if (typeof stopNear === 'function') { try { stopNear(); } catch (e) {} }
				if (wrap.parentNode) { wrap.parentNode.removeChild(wrap); }
				own.forEach(function (im) { im.classList.remove('upw-story-mist-src'); });
				section.classList.remove('upw-story--mist');
			}
		};
	}

	(window.upwStoryFx = window.upwStoryFx || {}).mist = {
		onActivate: function (layer, i, ctx) {
			var section = ctx.section;
			if (section.__upwMistFailed) { return; }
			var inst = section.__upwMist;
			if (!inst) {
				inst = makeInstance(ctx);
				if (!inst) { section.__upwMistFailed = true; return; }
				section.__upwMist = inst;
				(section.__upwStoryCleanup = section.__upwStoryCleanup || []).push(function () { inst.dispose(); section.__upwMist = null; });
			}
			inst.go(i);
		},
		// Plain columns (reduced motion, or the effects switched off on phones): each scene shows its own picture.
		onPlain: function (section, scenes) {
			var p = pick(readCfg(section));
			if (!p.list.length || !scenes || !scenes.length) { return; }
			section.classList.add('upw-story--mist-plain');
			scenes.forEach(function (s, k) {
				var src = p.list[Math.min(k, p.list.length - 1)];
				if (!src) { return; }
				s.classList.add('upw-story-mist-scene');
				s.style.backgroundImage = 'url("' + String(src).replace(/["\\\n\r]/g, '') + '")';
				s.style.backgroundPosition = (Math.round((isNaN(p.x) ? 0.5 : p.x) * 100)) + '% ' + (Math.round((isNaN(p.y) ? 0.5 : p.y) * 100)) + '%';
			});
		}
	};
})();
