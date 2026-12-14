/**
 * Explorable Scene (Animation Engine, roadmap 12l): a room or place modelled in Blender that visitors move through.
 *
 * The model's own named cameras are the STOPS: buttons, links or the page's scroll fly the camera between them.
 * Named objects can be CLICKABLE (a hover label and highlight, then: fly to a stop, look from the object - "sit here" -,
 * open a link, show a card, or send an event other elements listen to). A VIDEO can play on a named surface (a cinema
 * screen, a TV). Lighting baked in Blender (`blender glb --bake`) is drawn as it is, with no lights at all, so a rich
 * room runs smoothly on a phone.
 *
 * three.js (r186, ~200 KB gzipped) is loaded only when a scene comes near the screen. No WebGL: the poster stays, with
 * the stops as text. Reduced motion: cuts instead of flights, and videos wait for a click.
 *
 * Events, on window:   upw:explore-scene  detail { scene, type: 'stop'|'click'|'event', name, part }
 * Go to a stop from anywhere: a link to #scene-stop:<Stop name> (or data-scene-stop="<Stop name>"), or
 *   window.upwExploreScene.go('<Stop name>' [, sceneElementOrId]).
 */
(function () {
	'use strict';

	var CFG = window.upwExploreSceneCfg || {};
	var SCENES = [];
	var loading = null;

	function reduce() {
		return CFG.reducedMotion !== false && !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
	}
	function isPhone() {
		return !!(window.matchMedia && window.matchMedia('(max-width: 767px)').matches);
	}
	function norm(s) {
		return String(s || '').toLowerCase().replace(/[\s_.\-:\/\[\]]+/g, '');
	}
	// "Seat*" matches Seat-A1, Seat-B7...; a name also matches Blender's ".001" copies of it.
	function nameHit(pattern, name) {
		var p = String(pattern || '').trim();
		if (!p) { return false; }
		var n = norm(name);
		if (p.charAt(p.length - 1) === '*') {
			// A prefix is matched as written (three.js turns spaces into _), so "Seat-*" is not "Seats".
			var q = p.slice(0, -1).toLowerCase().replace(/ /g, '_');
			return q !== '' && String(name || '').toLowerCase().replace(/ /g, '_').indexOf(q) === 0;
		}
		p = norm(p);
		return n === p || n.replace(/\d{3}$/, '') === p;
	}
	function loadThree() {
		if (window.UPW_THREE) { return Promise.resolve(window.UPW_THREE); }
		if (loading) { return loading; }
		loading = new Promise(function (res, rej) {
			var s = document.createElement('script');
			s.src = CFG.three;
			s.async = true;
			s.onload = function () { window.UPW_THREE ? res(window.UPW_THREE) : rej(new Error('three')); };
			s.onerror = rej;
			document.head.appendChild(s);
		});
		return loading;
	}
	function webglOk() {
		try {
			var c = document.createElement('canvas');
			return !!(window.WebGL2RenderingContext && c.getContext('webgl2'));
		} catch (e) {
			return false;
		}
	}
	function ease(t) { return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2; }
	function label(n) { return String(n || '').replace(/_/g, ' '); }
	function emit(el, type, name, part) {
		var d = { scene: el.id || '', type: type, name: name || '', part: part || '' };
		try { window.dispatchEvent(new CustomEvent('upw:explore-scene', { detail: d })); } catch (e) {}
	}

	function Scene(el) {
		this.el = el;
		try { this.cfg = JSON.parse(el.getAttribute('data-explore-scene') || '{}'); } catch (e) { this.cfg = {}; }
		this.stage = el.querySelector('.sc-xscene__stage');
		this.hud = el.querySelector('.sc-xscene__label');
		this.cardEl = el.querySelector('.sc-xscene__card');
		this.capEl = el.querySelector('.sc-xscene__caption');
		this.stopBtns = Array.prototype.slice.call(el.querySelectorAll('[data-stop]'));
		this.reduced = reduce();
		this.scroll = this.cfg.drive === 'scroll' && !this.reduced;
		if (this.cfg.drive === 'scroll' && !this.scroll) { el.classList.add('is-static'); }
		this.started = false;
		SCENES.push(this);
		var self = this;
		this.stopBtns.forEach(function (b) {
			b.addEventListener('click', function () { self.go(b.getAttribute('data-stop'), true); });
		});
		Array.prototype.forEach.call(el.querySelectorAll('[data-part-index]'), function (b) {
			b.addEventListener('click', function () { self.act(+b.getAttribute('data-part-index'), null, b.getAttribute('data-part-name')); });
		});
		var close = el.querySelector('.sc-xscene__card-close');
		if (close) { close.addEventListener('click', function () { self.closeCard(); }); }
		el.addEventListener('keydown', function (e) { if (e.key === 'Escape') { self.closeCard(); } });
		if (!webglOk()) { el.classList.add('is-unsupported'); return; }
		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (en) {
				en.forEach(function (x) {
					self.visible = x.isIntersecting;
					if (x.isIntersecting && !self.started) { self.start(); }
					self.kick();
					self.playVideos();
				});
			}, { rootMargin: '400px 0px' });
			io.observe(el);
		} else {
			this.visible = true;
			this.start();
		}
	}

	Scene.prototype.start = function () {
		var self = this;
		this.started = true;
		loadThree().then(function (T) { self.build(T); }).catch(function () { self.el.classList.add('is-unsupported'); });
	};

	Scene.prototype.build = function (T) {
		var THREE = T.THREE, self = this, cfg = this.cfg;
		this.T = T;
		var phone = isPhone();
		var dpr = Math.min(window.devicePixelRatio || 1, phone ? 1.5 : 2);
		var r = new THREE.WebGLRenderer({ antialias: dpr < 2, alpha: !cfg.bg, powerPreference: 'high-performance' });
		r.setPixelRatio(dpr);
		r.outputColorSpace = THREE.SRGBColorSpace;
		r.toneMapping = THREE.ACESFilmicToneMapping;
		r.toneMappingExposure = cfg.exposure || 1;
		if (cfg.bg) { r.setClearColor(new THREE.Color(cfg.bg), 1); }
		r.domElement.className = 'sc-xscene__canvas';
		r.domElement.setAttribute('role', 'img');
		r.domElement.setAttribute('aria-label', cfg.alt || '');
		this.stage.insertBefore(r.domElement, this.stage.firstChild);
		this.renderer = r;
		this.scene = new THREE.Scene();
		this.camera = new THREE.PerspectiveCamera(50, 1, 0.05, 2000);
		var pm = new THREE.PMREMGenerator(r);
		this.scene.environment = pm.fromScene(new T.RoomEnvironment(), 0.04).texture;
		this.scene.environmentIntensity = cfg.light || 1;
		pm.dispose();

		var loader = new T.GLTFLoader();
		var draco = new T.DRACOLoader();
		draco.setDecoderPath(CFG.draco);
		loader.setDRACOLoader(draco);
		var bar = this.el.querySelector('.sc-xscene__bar > i');
		var url = phone && cfg.phoneModel ? cfg.phoneModel : cfg.model;
		loader.load(url, function (g) { self.ready(g); }, function (e) {
			if (bar && e.total) { bar.style.width = Math.round((e.loaded / e.total) * 100) + '%'; }
		}, function () { self.el.classList.add('is-unsupported'); });
	};

	Scene.prototype.ready = function (gltf) {
		var T = this.T, THREE = T.THREE, self = this, cfg = this.cfg;
		var root = gltf.scene;
		this.scene.add(root);
		root.updateMatrixWorld(true);
		// Lighting baked in Blender is drawn as it is: no lights, no tone mapping (`blender glb --bake` flags it).
		var baked = 0;
		root.traverse(function (o) {
			if (!o.isMesh) { return; }
			var list = Array.isArray(o.material) ? o.material : [o.material];
			var out = list.map(function (m) {
				if (!m) { return m; }
				var b = cfg.lighting === 'baked' || (cfg.lighting !== 'studio' && m.userData && m.userData.upw_baked);
				if (!b) { return m; }
				baked++;
				var nm = new THREE.MeshBasicMaterial({ map: m.map || null, color: m.map ? 0xffffff : m.color, side: m.side, transparent: m.transparent, opacity: m.opacity, alphaTest: m.alphaTest });
				nm.toneMapped = false;
				nm.name = m.name;
				nm.userData = m.userData;
				return nm;
			});
			o.material = Array.isArray(o.material) ? out : out[0];
		});
		this.baked = baked;
		// Camera stops: the model's own cameras, matched by name (the Blender object or camera name).
		var cams = [];
		root.traverse(function (o) { if (o.isCamera) { cams.push(o); } });
		(gltf.cameras || []).forEach(function (c) { if (cams.indexOf(c) < 0) { cams.push(c); } });
		var box = new THREE.Box3().setFromObject(root);
		this.box = box;
		var centre = box.getCenter(new THREE.Vector3()), size = box.getSize(new THREE.Vector3());
		this.stops = [];
		(cfg.stops || []).forEach(function (s) {
			var cam = null;
			cams.forEach(function (c) {
				var names = [c.name, c.parent && c.parent.name, c.userData && c.userData.name].filter(Boolean).map(function (n) { return String(n).replace(/_Orientation$/, ''); });
				if (!cam && names.some(function (n) { return nameHit(s.camera, n); })) { cam = c; }
			});
			var pose;
			if (cam) {
				cam.updateMatrixWorld(true);
				var p = new THREE.Vector3(), q = new THREE.Quaternion(), sc = new THREE.Vector3();
				cam.matrixWorld.decompose(p, q, sc);
				pose = { pos: p, quat: q, vfov: cam.fov || 50, aspect: cam.aspect || 16 / 9 };
			} else {
				pose = self.overview(centre, size);
				if (window.console && s.camera) { console.warn('[Explorable Scene] no camera named "' + s.camera + '" in the model. Its cameras:', cams.map(function (c) { return c.name; })); }
			}
			pose.name = s.camera;
			pose.label = s.label || s.camera;
			pose.caption = s.caption || '';
			self.stops.push(pose);
		});
		if (!this.stops.length) {
			var ov = this.overview(centre, size);
			ov.name = ov.label = 'Overview';
			ov.caption = '';
			this.stops.push(ov);
		}
		if (cfg.debug && window.console) {
			var names = [];
			root.traverse(function (o) { if (o.name) { names.push(o.name); } });
			console.info('[Explorable Scene] cameras:', cams.map(function (c) { return c.name; }), 'objects:', names, 'baked materials:', baked);
		}
		// Clickable parts: every object whose name (or a parent's) matches an entry.
		this.pickables = [];
		this.partOf = new Map();
		root.traverse(function (o) {
			if (!o.isMesh) { return; }
			// The OUTERMOST matching object wins: a seat with its arms is one seat.
			var found = null;
			for (var w = o; w && w !== root.parent; w = w.parent) {
				for (var i = 0; i < (cfg.parts || []).length; i++) {
					if (w.name && nameHit(cfg.parts[i].name, w.name)) { found = { index: i, node: w }; break; }
				}
			}
			if (found) { self.partOf.set(o, found); self.pickables.push(o); }
		});
		// Surfaces that play a video.
		this.screens = [];
		(cfg.screens || []).forEach(function (s) {
			if (!s.video) { return; }
			var meshes = [];
			root.traverse(function (o) {
				if (!o.isMesh) { return; }
				for (var w = o; w && w !== root.parent; w = w.parent) { if (w.name && nameHit(s.name, w.name)) { meshes.push(o); return; } }
			});
			if (!meshes.length) { return; }
			var v = document.createElement('video');
			v.src = s.video;
			v.muted = true;
			v.loop = s.loop !== false;
			v.playsInline = true;
			v.setAttribute('playsinline', '');
			v.crossOrigin = 'anonymous';
			v.preload = self.reduced ? 'metadata' : 'auto';
			var tex = new THREE.VideoTexture(v);
			tex.colorSpace = THREE.SRGBColorSpace;
			tex.flipY = false;
			var orig = meshes.map(function (m) { return m.material; });
			var o0 = Array.isArray(orig[0]) ? orig[0][0] : orig[0];
			// Same sides as the model's own material (Blender exports most as double-sided).
			var mat = new THREE.MeshBasicMaterial({ map: tex, toneMapped: false, side: o0 && o0.side !== undefined ? o0.side : THREE.DoubleSide });
			var shown = false;
			v.addEventListener('loadeddata', function () {
				if (!shown) { meshes.forEach(function (m) { m.material = mat; }); shown = true; }
				if (self.reduced) { try { v.currentTime = 0.05; } catch (e) {} }
				self.kick();
			});
			v.addEventListener('seeked', function () { tex.needsUpdate = true; self.kick(); });
			self.screens.push({ video: v, meshes: meshes, orig: orig, click: s.click !== false, auto: !self.reduced });
			if (s.click !== false) { meshes.forEach(function (m) { if (!self.partOf.has(m)) { self.partOf.set(m, { screen: self.screens.length - 1, node: m }); self.pickables.push(m); } }); }
		});

		this.look = { yaw: 0, pitch: 0, tyaw: 0, tpitch: 0 };
		this.current = 0;
		this.pose = this.clone(this.stops[0]);
		this.resize();
		this.bind();
		this.setStop(0, false);
		this.el.classList.add('is-loaded');
		this.playVideos();
		this.kick();
		if (this.scroll) { this.onScroll(); }
	};

	Scene.prototype.overview = function (centre, size) {
		var THREE = this.T.THREE;
		var d = Math.max(size.x, size.y, size.z) || 2;
		var pos = centre.clone().add(new THREE.Vector3(d * 0.7, d * 0.55, d * 0.9));
		var m = new THREE.Matrix4().lookAt(pos, centre, new THREE.Vector3(0, 1, 0));
		return { pos: pos, quat: new THREE.Quaternion().setFromRotationMatrix(m), vfov: 45, aspect: 16 / 9 };
	};
	Scene.prototype.clone = function (p) {
		return { pos: p.pos.clone(), quat: p.quat.clone(), vfov: p.vfov, aspect: p.aspect };
	};

	// A camera made for 16:9 keeps its sideways view in a narrower box (a phone) by widening, up to 100 degrees.
	Scene.prototype.fitFov = function (vfov, aspect) {
		var a = this.w / Math.max(1, this.h);
		var hf = 2 * Math.atan(Math.tan((vfov * Math.PI) / 360) * (aspect || a));
		var need = (2 * Math.atan(Math.tan(hf / 2) / a) * 180) / Math.PI;
		return Math.min(100, Math.max(vfov, need));
	};

	Scene.prototype.apply = function () {
		var THREE = this.T.THREE, c = this.camera, p = this.pose;
		c.position.copy(p.pos);
		c.quaternion.copy(p.quat);
		if (this.look.yaw || this.look.pitch) {
			var e = new THREE.Euler(this.look.pitch, this.look.yaw, 0, 'YXZ');
			c.quaternion.multiply(new THREE.Quaternion().setFromEuler(e));
		}
		var f = this.fitFov(p.vfov, p.aspect);
		if (Math.abs(c.fov - f) > 0.01) { c.fov = f; c.updateProjectionMatrix(); }
	};

	Scene.prototype.resize = function () {
		var w = this.stage.clientWidth || 1, h = this.stage.clientHeight || 1;
		this.w = w;
		this.h = h;
		this.renderer.setSize(w, h, false);
		this.camera.aspect = w / h;
		this.camera.updateProjectionMatrix();
		this.kick();
	};

	Scene.prototype.mix = function (a, b, t, arc) {
		var pos = a.pos.clone().lerp(b.pos, t);
		if (arc) { pos.y += Math.sin(Math.PI * t) * a.pos.distanceTo(b.pos) * 0.12; }
		return { pos: pos, quat: a.quat.clone().slerp(b.quat, t), vfov: a.vfov + (b.vfov - a.vfov) * t, aspect: a.aspect + (b.aspect - a.aspect) * t };
	};

	Scene.prototype.flyTo = function (target, done) {
		var self = this;
		this.look.tyaw = this.look.tpitch = 0;
		if (this.reduced || !this.cfg.flight) {
			this.pose = this.clone(target);
			this.look.yaw = this.look.pitch = 0;
			this.flight = null;
			this.kick();
			if (done) { done(); }
			return;
		}
		var from = this.clone(this.pose), dur = Math.max(0.2, this.cfg.flight) * 1000;
		// A short hop takes less time than crossing the room.
		var d = from.pos.distanceTo(target.pos), span = this.box ? this.box.getSize(new this.T.THREE.Vector3()).length() : d;
		dur *= Math.max(0.45, Math.min(1, d / Math.max(0.001, span * 0.5)));
		this.flight = { from: from, to: target, t0: performance.now(), dur: dur, done: done };
		this.kick();
	};

	Scene.prototype.setStop = function (i, fly) {
		if (i < 0 || i >= this.stops.length) { return; }
		var s = this.stops[i];
		this.current = i;
		this.viewing = null;
		this.stopBtns.forEach(function (b) {
			var on = norm(b.getAttribute('data-stop')) === norm(s.name);
			b.classList.toggle('is-active', on);
			b.setAttribute('aria-pressed', on ? 'true' : 'false');
		});
		if (this.capEl) {
			this.capEl.textContent = s.caption;
			this.capEl.hidden = !s.caption;
		}
		if (fly) { this.flyTo(s); } else { this.pose = this.clone(s); this.kick(); }
	};

	Scene.prototype.indexOf = function (name) {
		for (var i = 0; i < (this.stops || []).length; i++) { if (nameHit(name, this.stops[i].name) || norm(this.stops[i].label) === norm(name)) { return i; } }
		return -1;
	};

	Scene.prototype.go = function (name, fromButton) {
		if (!this.stops) { return; }
		var i = this.indexOf(name);
		if (i < 0) { return; }
		emit(this.el, 'stop', this.stops[i].name);
		if (this.scroll) {
			// The page's scroll drives the camera: scroll to the stop's place instead.
			var top = this.el.getBoundingClientRect().top + (window.pageYOffset || 0);
			var y = top + (i / Math.max(1, this.stops.length - 1)) * (this.el.offsetHeight - window.innerHeight);
			this.viewing = null;
			window.scrollTo({ top: Math.round(y), behavior: this.reduced ? 'auto' : 'smooth' });
			return;
		}
		this.setStop(i, true);
	};

	// "Look from here": the camera stands on the clicked object (a seat) at eye height and looks at another (the screen).
	Scene.prototype.viewFrom = function (node, p) {
		var THREE = this.T.THREE;
		var b = new THREE.Box3().setFromObject(node);
		var pos = b.getCenter(new THREE.Vector3());
		pos.y = b.min.y + (p.eye || 1.15);
		var target = null;
		if (p.look) {
			this.scene.traverse(function (o) { if (!target && o.name && nameHit(p.look, o.name)) { target = new THREE.Box3().setFromObject(o).getCenter(new THREE.Vector3()); } });
			if (!target && window.console) { console.warn('[Explorable Scene] nothing named "' + p.look + '" to look at.'); }
		}
		if (!target) { target = this.box.getCenter(new THREE.Vector3()); }
		var m = new THREE.Matrix4().lookAt(pos, target, new THREE.Vector3(0, 1, 0));
		this.viewing = node;
		if (this.capEl) {
			this.capEl.textContent = (p.label || '{name}').replace('{name}', label(node.name));
			this.capEl.hidden = false;
		}
		this.stopBtns.forEach(function (b2) { b2.classList.remove('is-active'); b2.setAttribute('aria-pressed', 'false'); });
		this.flyTo({ pos: pos, quat: new THREE.Quaternion().setFromRotationMatrix(m), vfov: p.fov || 55, aspect: this.w / Math.max(1, this.h) });
	};

	Scene.prototype.act = function (index, node, name) {
		var p = (this.cfg.parts || [])[index];
		if (!p) { return; }
		var partName = label(node ? node.name : (name || p.name));
		if (!node && this.scene) {
			this.scene.traverse(function (o) { if (!node && o.name && nameHit(name || p.name, o.name)) { node = o; } });
		}
		emit(this.el, 'click', p.event || '', partName);
		switch (p.action) {
			case 'stop': this.go(p.stop); break;
			case 'view': if (node) { this.viewFrom(node, p); } break;
			case 'link':
				if (p.url) { if (p.blank) { window.open(p.url, '_blank', 'noopener'); } else { window.location.href = p.url; } }
				break;
			case 'card': this.openCard(p, partName); break;
			case 'event': emit(this.el, 'event', p.event || partName, partName); break;
		}
	};

	Scene.prototype.openCard = function (p, partName) {
		var c = this.cardEl;
		if (!c) { return; }
		var t = c.querySelector('.sc-xscene__card-title'), x = c.querySelector('.sc-xscene__card-text'), im = c.querySelector('.sc-xscene__card-img');
		t.textContent = (p.title || p.label || partName || '').replace('{name}', partName || '');
		x.innerHTML = (p.text || '').replace(/\{name\}/g, String(partName || '').replace(/[<>&"]/g, ''));
		// The card's picture is made on first use, so the page holds no image without a source.
		if (p.img && !im) { im = document.createElement('img'); im.className = 'sc-xscene__card-img'; im.alt = ''; c.insertBefore(im, t); }
		if (im) { if (p.img) { im.src = p.img; im.hidden = false; } else { im.hidden = true; im.removeAttribute('src'); } }
		c.hidden = false;
		this.lastFocus = document.activeElement;
		var close = c.querySelector('.sc-xscene__card-close');
		if (close) { close.focus(); }
	};
	Scene.prototype.closeCard = function () {
		if (this.cardEl && !this.cardEl.hidden) {
			this.cardEl.hidden = true;
			if (this.lastFocus && this.lastFocus.focus) { this.lastFocus.focus(); }
		}
	};

	Scene.prototype.pick = function (ev) {
		if (!this.pickables || !this.pickables.length) { return null; }
		var THREE = this.T.THREE;
		var rc = this._rc || (this._rc = new THREE.Raycaster());
		var r = this.renderer.domElement.getBoundingClientRect();
		var v = new THREE.Vector2(((ev.clientX - r.left) / r.width) * 2 - 1, -((ev.clientY - r.top) / r.height) * 2 + 1);
		rc.setFromCamera(v, this.camera);
		// Anything in front (a wall) hides what is behind it.
		var all = rc.intersectObject(this.scene, true);
		for (var i = 0; i < all.length; i++) {
			var o = all[i].object;
			if (!o.isMesh || !o.visible) { continue; }
			return this.partOf.get(o) || null;
		}
		return null;
	};

	Scene.prototype.highlight = function (hit) {
		var THREE = this.T.THREE, self = this;
		var node = hit ? hit.node : null;
		if (node === this.hot) { return; }
		if (this.hotMats) { this.hotMats.forEach(function (x) { x.mesh.material = x.mat; }); this.hotMats = null; }
		this.hot = node;
		if (!node) { return; }
		var col = new THREE.Color(this.cfg.hover || '#ffd27a');
		this.hotMats = [];
		node.traverse(function (o) {
			if (!o.isMesh || (hit.screen === undefined && !self.partOf.has(o))) { return; }
			var m = o.material;
			if (Array.isArray(m)) { return; }
			var h = m.clone();
			if (h.isMeshBasicMaterial) {
				h.color = new THREE.Color(1, 1, 1).lerp(col, 0.7).multiplyScalar(1.75);
			} else if (h.emissive) {
				h.emissive = col.clone();
				h.emissiveIntensity = 0.5;
			}
			self.hotMats.push({ mesh: o, mat: m });
			o.material = h;
		});
	};

	Scene.prototype.showLabel = function (hit, ev) {
		var hud = this.hud;
		if (!hud) { return; }
		var p = hit && hit.index !== undefined ? this.cfg.parts[hit.index] : null;
		var text = p ? (p.label || '').replace('{name}', label(hit.node.name)) : '';
		if (!text) { hud.hidden = true; return; }
		var r = this.stage.getBoundingClientRect();
		hud.textContent = text;
		hud.hidden = false;
		hud.style.transform = 'translate(' + Math.round(ev.clientX - r.left + 14) + 'px,' + Math.round(ev.clientY - r.top + 14) + 'px)';
	};

	Scene.prototype.bind = function () {
		var self = this, cv = this.renderer.domElement, cfg = this.cfg;
		var down = null;
		cv.addEventListener('pointerdown', function (e) {
			down = { x: e.clientX, y: e.clientY, yaw: self.look.tyaw, pitch: self.look.tpitch, moved: false, id: e.pointerId };
		});
		window.addEventListener('pointermove', function (e) {
			if (down && down.id === e.pointerId && cfg.lookAround) {
				var dx = e.clientX - down.x, dy = e.clientY - down.y;
				if (Math.abs(dx) + Math.abs(dy) > 4) { down.moved = true; }
				var lim = (cfg.lookAround * Math.PI) / 180;
				self.look.tyaw = Math.max(-lim, Math.min(lim, down.yaw + dx * 0.004));
				self.look.tpitch = Math.max(-lim * 0.6, Math.min(lim * 0.6, down.pitch + dy * 0.004));
				self.kick();
				return;
			}
			if (e.target !== cv || e.pointerType === 'touch') { return; }
			if (self._moveQueued) { return; }
			self._moveQueued = true;
			requestAnimationFrame(function () {
				self._moveQueued = false;
				var hit = self.pick(e);
				self.highlight(hit);
				self.showLabel(hit, e);
				cv.style.cursor = hit ? 'pointer' : (cfg.lookAround ? 'grab' : '');
				self.kick();
			});
		});
		window.addEventListener('pointerup', function (e) {
			if (!down || down.id !== e.pointerId) { return; }
			var moved = down.moved;
			down = null;
			if (moved || e.target !== cv) { return; }
			var hit = self.pick(e);
			if (!hit) { return; }
			if (self.hud) { self.hud.hidden = true; }
			self.highlight(null);
			if (hit.screen !== undefined) {
				var v = self.screens[hit.screen].video;
				if (v.paused) { self.screens[hit.screen].auto = true; v.play().catch(function () {}); } else { self.screens[hit.screen].auto = false; v.pause(); }
				self.kick();
				return;
			}
			self.act(hit.index, hit.node);
		});
		cv.addEventListener('pointerleave', function () {
			self.highlight(null);
			if (self.hud) { self.hud.hidden = true; }
			self.kick();
		});
		if ('ResizeObserver' in window) { new ResizeObserver(function () { self.resize(); }).observe(this.stage); } else { window.addEventListener('resize', function () { self.resize(); }); }
		if (this.scroll) {
			window.addEventListener('scroll', function () { self.onScroll(); }, { passive: true });
			window.addEventListener('resize', function () { self.onScroll(); }, { passive: true });
		}
	};

	Scene.prototype.onScroll = function () {
		if (!this.stops || this.viewing) {
			if (this.viewing && this.stops) {
				// Scrolling on after "sit here" hands the camera back to the scroll.
				var dy = Math.abs((window.pageYOffset || 0) - (this._viewY === undefined ? (this._viewY = window.pageYOffset || 0) : this._viewY));
				if (dy > 60) { this.viewing = null; this._viewY = undefined; } else { return; }
			} else { return; }
		}
		var r = this.el.getBoundingClientRect();
		var run = Math.max(1, this.el.offsetHeight - window.innerHeight);
		var p = Math.max(0, Math.min(1, -r.top / run)) * (this.stops.length - 1);
		var i = Math.min(this.stops.length - 2, Math.floor(p));
		if (this.stops.length < 2) { this.target = this.stops[0]; } else {
			var f = p - i;
			// Hold on each stop for a moment, then travel.
			var hold = 0.18, t = f < hold ? 0 : f > 1 - hold ? 1 : (f - hold) / (1 - 2 * hold);
			this.target = this.mix(this.stops[i], this.stops[i + 1], ease(t), true);
			var near = Math.round(p);
			if (near !== this.current) { this.setStopUi(near); }
		}
		this.kick();
	};
	Scene.prototype.setStopUi = function (i) {
		var s = this.stops[i];
		this.current = i;
		this.stopBtns.forEach(function (b) {
			var on = norm(b.getAttribute('data-stop')) === norm(s.name);
			b.classList.toggle('is-active', on);
			b.setAttribute('aria-pressed', on ? 'true' : 'false');
		});
		if (this.capEl) { this.capEl.textContent = s.caption; this.capEl.hidden = !s.caption; }
		emit(this.el, 'stop', s.name);
	};

	Scene.prototype.playVideos = function () {
		var self = this;
		(this.screens || []).forEach(function (s) {
			if (self.visible && s.auto) { s.video.play().catch(function () {}); } else if (!self.visible) { s.video.pause(); }
		});
	};

	Scene.prototype.kick = function () {
		if (!this.renderer || this.running) { return; }
		this.running = true;
		var self = this;
		requestAnimationFrame(function f(now) {
			if (self.frame(now) === false) { self.running = false; return; }
			requestAnimationFrame(f);
		});
	};

	Scene.prototype.frame = function (now) {
		if (!this.visible) { return false; }
		var busy = false;
		if (this.flight) {
			var fl = this.flight, t = Math.min(1, (now - fl.t0) / fl.dur);
			this.pose = this.mix(fl.from, fl.to, ease(t), true);
			this.look.yaw *= 1 - t;
			this.look.pitch *= 1 - t;
			if (t >= 1) { this.flight = null; this.pose = this.clone(fl.to); if (fl.done) { fl.done(); } } else { busy = true; }
		} else if (this.scroll && this.target && !this.viewing) {
			// Smooth the scroll a little so a mouse wheel's steps don't jolt the camera.
			var k = this.reduced ? 1 : 0.16, a = this.pose, b = this.target;
			var d = a.pos.distanceTo(b.pos) + (1 - Math.abs(a.quat.dot(b.quat))) * 10 + Math.abs(a.vfov - b.vfov) * 0.01;
			if (d > 0.0005) {
				this.pose = { pos: a.pos.clone().lerp(b.pos, k), quat: a.quat.clone().slerp(b.quat, k), vfov: a.vfov + (b.vfov - a.vfov) * k, aspect: a.aspect + (b.aspect - a.aspect) * k };
				busy = true;
			} else { this.pose = this.clone(b); }
		}
		var L = this.look;
		if (!this.flight && (Math.abs(L.tyaw - L.yaw) > 1e-4 || Math.abs(L.tpitch - L.pitch) > 1e-4)) {
			L.yaw += (L.tyaw - L.yaw) * 0.2;
			L.pitch += (L.tpitch - L.pitch) * 0.2;
			busy = true;
		}
		var playing = (this.screens || []).some(function (s) { return !s.video.paused && s.video.readyState >= 2; });
		this.apply();
		this.renderer.render(this.scene, this.camera);
		if (!this.firstFrame) { this.firstFrame = true; this.el.classList.add('is-ready'); }
		return busy || playing ? true : false;
	};

	function init(root) {
		Array.prototype.forEach.call((root || document).querySelectorAll('.sc-xscene'), function (el) {
			if (el.__xscene) { return; }
			el.__xscene = new Scene(el);
		});
	}

	// Links anywhere on the page can move a scene: <a href="#scene-stop:Row F"> or data-scene-stop="Row F".
	document.addEventListener('click', function (e) {
		var a = e.target && e.target.closest ? e.target.closest('[data-scene-stop], a[href^="#scene-stop:"]') : null;
		if (!a) { return; }
		var name = a.getAttribute('data-scene-stop') || decodeURIComponent(a.getAttribute('href').slice('#scene-stop:'.length));
		var target = a.getAttribute('data-scene') ? document.getElementById(a.getAttribute('data-scene')) : null;
		e.preventDefault();
		window.upwExploreScene.go(name, target);
	});

	window.upwExploreScene = {
		go: function (name, el) {
			if (typeof el === 'string') { el = document.getElementById(el); }
			var list = el && el.__xscene ? [el.__xscene] : SCENES;
			for (var i = 0; i < list.length; i++) {
				if (list[i].stops && list[i].indexOf(name) >= 0) {
					if (!el && !list[i].scroll) { list[i].el.scrollIntoView({ behavior: list[i].reduced ? 'auto' : 'smooth', block: 'center' }); }
					list[i].go(name);
					return true;
				}
			}
			return false;
		},
		scenes: SCENES
	};

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { init(); }); } else { init(); }
	window.fwShortcodeInit = window.fwShortcodeInit || [];
	window.fwShortcodeInit.push(function () { init(); });
})();
