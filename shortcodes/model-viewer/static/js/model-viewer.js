/**
 * Model Viewer — light harness around Google's <model-viewer>.
 *
 * <model-viewer> already owns the render loop, camera, IBL lighting, poster and
 * off-screen pausing. Here we only: (1) strip auto-rotate under prefers-reduced-motion;
 * (2) drive the slim load-progress bar; (3) fall back to the poster image if 3D /
 * custom elements aren't supported.
 */
(function () {
	'use strict';

	var REDUCE = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var SUPPORTS_CE = 'customElements' in window;

	function initOne(root) {
		if (root.__modelReady) { return; }
		root.__modelReady = true;

		var mv = root.querySelector('model-viewer');
		if (!mv || !SUPPORTS_CE) { root.classList.add('is-unsupported'); return; }

		// Reduced motion: don't spin.
		if (REDUCE) { mv.removeAttribute('auto-rotate'); }

		// Scroll Choreography: drive the model's screen position / rotation / scale /
		// opacity from scroll, per keyframe.
		if (root.classList.contains('fw-model--choreo')) { initChoreo(root, mv); }

		var bar = root.querySelector('.fw-model__bar > i');

		mv.addEventListener('progress', function (e) {
			var p = (e.detail && typeof e.detail.totalProgress === 'number') ? e.detail.totalProgress : 1;
			if (bar) { bar.style.width = Math.round(p * 100) + '%'; }
			if (p >= 1) { root.classList.add('is-loaded'); }
		});

		mv.addEventListener('load', function () {
			root.classList.add('is-loaded');
			if (root.getAttribute('data-variants') !== null) { buildVariants(root, mv); }
			if (root.getAttribute('data-parts') !== null) { initParts(root, mv); }
		});

		// Model failed to load (bad URL, decode error) → show the poster fallback.
		mv.addEventListener('error', function () { root.classList.add('is-unsupported'); });
	}

	// Populate the swatch row from the model's built-in material variants.
	function buildVariants(root, mv) {
		var host = root.querySelector('.fw-model__variants');
		if (!host) { return; }
		var names = mv.availableVariants || [];
		if (!names.length) { host.style.display = 'none'; return; }

		host.innerHTML = '';
		var current = mv.variantName; // the default set via the attribute, or null
		names.forEach(function (name) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'fw-model__variant-btn';
			b.textContent = name;
			b.setAttribute('data-variant', name);
			if (name === current) { b.classList.add('is-active'); }
			b.addEventListener('click', function () {
				mv.variantName = name;
				Array.prototype.forEach.call(
					host.querySelectorAll('.fw-model__variant-btn'),
					function (x) { x.classList.remove('is-active'); }
				);
				b.classList.add('is-active');
			});
			host.appendChild(b);
		});
		// No default matched → the model's own default is showing; mark the first swatch.
		if (!host.querySelector('.is-active') && host.firstChild) {
			host.firstChild.classList.add('is-active');
		}
	}

	// ---- Parts: exploded view + glass (12h) ------------------------------------
	// <model-viewer> has no public API for moving a model's nodes, so we reach its
	// three.js scene through the element's own `scene` symbol (stable across the
	// pinned 3.5.x bundle) and move the model's top-level objects directly. A
	// "part" is a direct child of the model root (after skipping single wrapper
	// nodes), which is how Blender and most tools export separate objects.
	function sceneOf(mv) {
		var syms = Object.getOwnPropertySymbols ? Object.getOwnPropertySymbols(mv) : [];
		for (var i = 0; i < syms.length; i++) {
			if (syms[i].description === 'scene' || String(syms[i]) === 'Symbol(scene)') { return mv[syms[i]]; }
		}
		return null;
	}
	// Names are compared loosely: case, spaces, _ . - and the like are ignored (the
	// glTF loader rewrites some of them), a Blender-style ".001" copy suffix still
	// matches, and a trailing * matches every name that starts with the rest.
	function normName(s) { return String(s || '').toLowerCase().replace(/[\s_.\-:\/\[\]]+/g, ''); }
	function nameMatches(token, name) {
		var t = String(token || '').trim();
		if (!t) { return false; }
		var n = normName(name);
		if (t.charAt(t.length - 1) === '*') {
			var pre = normName(t.slice(0, -1));
			return pre !== '' && n.indexOf(pre) === 0;
		}
		t = normName(t);
		return n === t || n.replace(/\d{3}$/, '') === t;
	}
	function anyMatch(tokens, names) {
		for (var i = 0; i < tokens.length; i++) {
			for (var j = 0; j < names.length; j++) {
				if (nameMatches(tokens[i], names[j])) { return true; }
			}
		}
		return false;
	}
	function meshesOf(node) {
		var out = [];
		node.traverse(function (o) { if (o.isMesh) { out.push(o); } });
		return out;
	}
	function namesOf(node) {
		var out = [];
		node.traverse(function (o) {
			if (o.name) { out.push(o.name); }
			var m = o.material;
			(Array.isArray(m) ? m : (m ? [m] : [])).forEach(function (x) { if (x && x.name) { out.push(x.name); } });
		});
		return out;
	}

	function applyGlass(model, cfg) {
		var tokens = cfg.glass || [];
		if (!tokens.length) { return 0; }
		var done = new Map(), count = 0;
		model.traverse(function (o) {
			if (!o.isMesh || !o.material) { return; }
			// The mesh and its parents up to the model (a lens inside a "camera" part).
			var chain = [], p = o;
			while (p && p !== model) { if (p.name) { chain.push(p.name); } p = p.parent; }
			var mats = Array.isArray(o.material) ? o.material : [o.material];
			var byNode = anyMatch(tokens, chain);
			var next = mats.map(function (m) {
				if (!m || !(byNode || anyMatch(tokens, [m.name]))) { return m; }
				if (done.has(m)) { return done.get(m); }
				var g = m.clone();
				g.name = (m.name || 'glass') + '-glass';
				g.metalness = 0;
				g.roughness = Math.max(0.02, cfg.frost || 0);
				if (g.color && g.color.set) { g.color.set(cfg.tint || '#eef6ff'); }
				if (g.map) { g.map = null; }
				// See-through with reflections. Not refraction (glTF transmission): the bundled
				// renderer draws a transmissive part as an opaque white disc, so a model's own
				// refractive glass is switched to this look too.
				if (g.isMeshPhysicalMaterial) { g.transmission = 0; }
				g.transparent = true;
				g.opacity = 0.16 + (cfg.frost || 0) * 0.5;
				g.depthWrite = false;
				g.needsUpdate = true;
				done.set(m, g);
				count++;
				return g;
			});
			o.material = Array.isArray(o.material) ? next : next[0];
		});
		return count;
	}

	function initParts(root, mv) {
		if (root.__partsReady) { return; }
		var cfg;
		try { cfg = JSON.parse(root.getAttribute('data-parts') || '{}'); } catch (e) { return; }
		var sc = sceneOf(mv);
		var model = sc && (sc._model || sc.model);
		if (!model || !model.traverse) { return; }
		root.__partsReady = true;

		// The level the parts live on: skip single wrapper nodes (a glTF "Scene" node, a Blender root empty).
		var base = model;
		while (base.children.length === 1 && base.children[0].children.length > 0 && !base.children[0].isMesh) { base = base.children[0]; }
		var parts = base.children.filter(function (c) { return meshesOf(c).length > 0; });

		if (cfg.debug && window.console) {
			console.info('[Model Viewer] parts in ' + (mv.getAttribute('src') || 'the model') + ':',
				parts.map(function (p) { return p.name || '(no name)'; }));
			var matNames = [];
			model.traverse(function (o) {
				if (!o.isMesh) { return; }
				(Array.isArray(o.material) ? o.material : [o.material]).forEach(function (m) {
					if (m && m.name && matNames.indexOf(m.name) < 0) { matNames.push(m.name); }
				});
			});
			console.info('[Model Viewer] materials:', matNames);
		}

		var glassCount = applyGlass(model, cfg);
		function render() { if (sc.queueRender) { sc.queueRender(); } }
		if (glassCount) { render(); }

		if (cfg.mode === 'off' || !cfg.mode || parts.length < 2) { return; }

		// Measure every part in the base node's own space (the space its children move in).
		base.updateMatrixWorld(true);
		var inv = base.matrixWorld.clone().invert();
		var all = { min: [Infinity, Infinity, Infinity], max: [-Infinity, -Infinity, -Infinity] };
		var info = parts.map(function (part) {
			var min = [Infinity, Infinity, Infinity], max = [-Infinity, -Infinity, -Infinity];
			meshesOf(part).forEach(function (m) {
				var g = m.geometry;
				if (!g) { return; }
				if (!g.boundingBox && g.computeBoundingBox) { g.computeBoundingBox(); }
				var b = g.boundingBox;
				if (!b) { return; }
				for (var k = 0; k < 8; k++) {
					var v = b.min.clone().set(k & 1 ? b.max.x : b.min.x, k & 2 ? b.max.y : b.min.y, k & 4 ? b.max.z : b.min.z)
						.applyMatrix4(m.matrixWorld).applyMatrix4(inv);
					var a = [v.x, v.y, v.z];
					for (var d = 0; d < 3; d++) {
						if (a[d] < min[d]) { min[d] = a[d]; }
						if (a[d] > max[d]) { max[d] = a[d]; }
					}
				}
			});
			for (var d = 0; d < 3; d++) {
				all.min[d] = Math.min(all.min[d], min[d]);
				all.max[d] = Math.max(all.max[d], max[d]);
			}
			return { node: part, names: namesOf(part), centre: [(min[0] + max[0]) / 2, (min[1] + max[1]) / 2, (min[2] + max[2]) / 2], home: part.position.clone() };
		});
		var size = [all.max[0] - all.min[0], all.max[1] - all.min[1], all.max[2] - all.min[2]];
		var mid = [(all.min[0] + all.max[0]) / 2, (all.min[1] + all.max[1]) / 2, (all.min[2] + all.max[2]) / 2];
		var axis = cfg.axis === 'side' ? 0 : (cfg.axis === 'front' ? 2 : 1); // glTF is Y-up
		var dist = (cfg.dist || 80) / 100;
		var rows = cfg.rows || [];

		// Each part's layer: from the Parts rows (unlisted parts stay), or one layer each in order.
		if (rows.length) {
			info.forEach(function (it) {
				it.level = 0;
				for (var r = 0; r < rows.length; r++) {
					if (anyMatch(rows[r].n, it.names)) { it.level = rows[r].l; break; }
				}
			});
		} else {
			info.slice().sort(function (a, b) { return a.centre[axis] - b.centre[axis]; })
				.forEach(function (it, i) { it.level = cfg.style === 'spread' ? 1 : i; });
		}
		info.forEach(function (it) {
			var o = [0, 0, 0];
			if (cfg.style === 'spread') {
				for (var d = 0; d < 3; d++) { o[d] = (it.centre[d] - mid[d]) * dist * 1.5 * it.level; }
			} else {
				o[axis] = it.level * dist * (size[axis] || 1);
			}
			it.offset = o;
		});

		var shadowAt = 0;
		function apply(t, final) {
			info.forEach(function (it) {
				it.node.position.set(it.home.x + it.offset[0] * t, it.home.y + it.offset[1] * t, it.home.z + it.offset[2] * t);
			});
			// The ground shadow is measured from the model: refresh it now and then while moving, and at rest.
			var now = Date.now();
			if (sc.updateShadow && (final || now - shadowAt > 200)) { shadowAt = now; sc.updateShadow(); }
			render();
		}

		var target = cfg.mode === 'open' ? 1 : 0, shown = target;
		var raf = window.upwAnimRaf, running = false, btn = null;
		function smooth(t) { return t * t * (3 - 2 * t); }
		function scrollTarget() {
			var r = root.getBoundingClientRect(), vh = window.innerHeight || 1;
			var c = (r.top + r.height / 2) / vh;            // 1 = centre at the bottom edge, 0 = at the top
			var p = cfg.scroll === 'peak'
				? 1 - Math.min(1, Math.abs(c - 0.5) / 0.4)   // apart around the middle of the screen
				: (1 - c) / 0.5;                              // apart once the centre reaches the middle
			p = Math.min(1, Math.max(0, p));
			return REDUCE ? (p >= 0.5 ? 1 : 0) : p;
		}
		function tick() {
			if (cfg.mode === 'scroll') { target = scrollTarget(); }
			shown += (target - shown) * (REDUCE ? 1 : 0.14);
			if (Math.abs(target - shown) < 0.002) { shown = target; }
			apply(smooth(shown), shown === target);
			if (shown === target) { running = false; return false; }
		}
		function kick() {
			if (running) { return; }
			running = true;
			if (raf && raf.add) { raf.add(tick); }
			else { (function loop() { if (tick() !== false) { requestAnimationFrame(loop); } })(); }
		}

		function start() {
			if (cfg.mode === 'scroll') {
				shown = target = scrollTarget();
				apply(smooth(shown), true);
				window.addEventListener('scroll', kick, { passive: true });
				window.addEventListener('resize', kick, { passive: true });
			} else if (cfg.mode === 'button') {
				apply(0, true);
				btn = document.createElement('button');
				btn.type = 'button';
				btn.className = 'fw-model__explode-btn';
				btn.setAttribute('aria-pressed', 'false');
				btn.textContent = cfg.open || 'Take it apart';
				btn.addEventListener('click', function () {
					target = target ? 0 : 1;
					btn.setAttribute('aria-pressed', target ? 'true' : 'false');
					btn.textContent = target ? (cfg.close || 'Put it back together') : (cfg.open || 'Take it apart');
					kick();
				});
				(root.querySelector('.fw-model__fixed') || root).appendChild(btn);
			} else {
				apply(1, true);
			}
		}

		// Frame the camera around the fully-apart model so no part leaves the view, then start.
		if (cfg.fit && mv.updateFraming) {
			apply(1, true);
			Promise.resolve(mv.updateFraming()).then(start, start);
		} else {
			start();
		}
	}

	// ---- Scroll Choreography -------------------------------------------------
	// The model lives in a fixed, z-indexed layer (page sections scroll over/under
	// it); the .fw-model wrapper is a zero-height anchor we measure scroll from.
	// Each keyframe {at,x,y,s,yaw,pit,o,e} is a pose at a scroll % (0..100); we
	// interpolate between them, damp toward the scroll target (one control =
	// "smoothing"), and set a CSS transform (translate in vw/vh + scale), opacity,
	// and camera-orbit. camera tracks tightly (low interpolation-decay set in PHP)
	// so our damping is the only glide — the GSAP "cinematic scroll" pattern.
	function easeT(t, mode) {
		if (t <= 0) { return 0; }
		if (t >= 1) { return 1; }
		if (mode === 'linear') { return t; }
		if (mode === 'in') { return t * t; }
		if (mode === 'out') { return t * (2 - t); }
		return t < 0.5 ? 2 * t * t : -1 + (4 - 2 * t) * t; // in-out
	}

	// ---- Choreography guide (opt-in authoring overlay) ------------------------
	// Delegated to the shared window.upwAnimGuide builder so this guide matches the Scroll Choreography
	// guide (numbered, tinted, stacking, collapsible, click-to-flash) and co-stacks with it.
	function buildGuide(root, keys, cfg) {
		if (!window.upwAnimGuide) { return null; }
		return window.upwAnimGuide.create({
			label: (cfg && cfg.label) || 'Model Viewer',
			target: root,
			marks: keys.map(function (k) { return Math.round(k.at); }),
			sections: [{ name: 'Model', cells: ['X', 'Y', 'scale', 'turn', 'tilt', 'fade'] }],
			meta: 'travel ' + Math.max(1, (cfg && cfg.travel) || 3) + ' screens · smooth ' + ((cfg && cfg.smooth) || 0) + '%'
		});
	}
	function updateGuide(guide, pose, pct) {
		guide.update({
			pct: pct,
			rows: [{ on: pose.o > 5, fade: pose.o.toFixed(0) + '%',
				values: [pose.x.toFixed(0) + 'vw', pose.y.toFixed(0) + 'vh', pose.s.toFixed(0) + '%',
					pose.yaw.toFixed(0) + '°', pose.pit.toFixed(0) + '°', pose.o.toFixed(0) + '%'] }]
		});
	}

	function initChoreo(root, mv) {
		var cfg;
		try { cfg = JSON.parse(root.getAttribute('data-choreo') || '{}'); } catch (e) { return; }
		var keys = cfg.keys || [];
		if (!keys.length) { return; }

		var fixed  = root.querySelector('.fw-model__fixed') || root;
		var travel = Math.max(1, cfg.travel || 3);
		var damp   = Math.min(1, Math.max(0.06, 1 - (cfg.smooth || 0) / 100));
		var last   = keys[keys.length - 1];

		function poseAt(p) {
			var at = p * 100;
			if (at <= keys[0].at) { return keys[0]; }
			if (at >= last.at) { return last; }
			for (var i = 1; i < keys.length; i++) {
				if (at <= keys[i].at) {
					var a = keys[i - 1], b = keys[i];
					var span = (b.at - a.at) || 1;
					var t = easeT((at - a.at) / span, b.e);
					return {
						x: a.x + (b.x - a.x) * t, y: a.y + (b.y - a.y) * t,
						s: a.s + (b.s - a.s) * t, yaw: a.yaw + (b.yaw - a.yaw) * t,
						pit: a.pit + (b.pit - a.pit) * t, o: a.o + (b.o - a.o) * t
					};
				}
			}
			return last;
		}
		function applyPose(k) {
			mv.style.transform = 'translate(' + k.x.toFixed(2) + 'vw,' + k.y.toFixed(2) + 'vh) scale(' + (k.s / 100).toFixed(3) + ')';
			mv.style.opacity   = (k.o / 100).toFixed(3);
			mv.setAttribute('camera-orbit', k.yaw.toFixed(1) + 'deg ' + (90 - k.pit).toFixed(1) + 'deg auto');
		}

		// Reduced motion: rest at the final pose, no scrubbing (and no guide).
		if (REDUCE) { applyPose(last); fixed.style.visibility = 'visible'; return; }

		var guide = cfg.guide ? buildGuide(root, keys, cfg) : null;

		var startY = 0, vh = 1;
		function measure() {
			vh = window.innerHeight || 1;
			startY = root.getBoundingClientRect().top + (window.pageYOffset || window.scrollY || 0);
			if (guide) { guide.positionMarks(travel, vh, startY); }
		}
		function scrollY() { return window.pageYOffset || window.scrollY || 0; }
		function raw(y) { return ((y == null ? scrollY() : y) - startY) / (travel * vh); }

		var dispP = 0, running = false;
		// Runs on the shared frame scheduler (window.upwAnimRaf); returning false unsubscribes until the next kick.
		function tick() {
			var y = window.upwAnimRaf.scrollY, tp = Math.min(1, Math.max(0, raw(y)));
			dispP += (tp - dispP) * damp;
			if (Math.abs(tp - dispP) < 0.0004) { dispP = tp; }
			applyPose(poseAt(dispP));
			var r = raw(y);
			var active = r > -0.3 && r < 1.3;      // a little lead-in / lead-out
			fixed.style.visibility = active ? 'visible' : 'hidden';
			if (guide) { updateGuide(guide, poseAt(dispP), Math.round(tp * 100)); }
			if (dispP === tp && !active) { running = false; return false; }   // idle → stop the loop
		}
		function kick() { if (!running) { running = true; window.upwAnimRaf.add(tick); } }

		measure();
		dispP = Math.min(1, Math.max(0, raw()));
		applyPose(poseAt(dispP));
		if (guide) { updateGuide(guide, poseAt(dispP), Math.round(dispP * 100)); }
		window.addEventListener('scroll', kick, { passive: true });
		window.addEventListener('resize', function () { measure(); kick(); }, { passive: true });
		kick();
	}

	function init() {
		Array.prototype.forEach.call(document.querySelectorAll('.fw-model'), initOne);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}

	/* Re-init hook for surfaces that insert this element's markup after page load (the
	   block editor's preview, the Elementor editor's re-renders): they call every
	   window.fwShortcodeInit entry. The scan skips elements it has already set up, so
	   repeated calls are safe. */
	window.fwShortcodeInit = window.fwShortcodeInit || [];
	window.fwShortcodeInit.push( function () { init(); } );
})();
