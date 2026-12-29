/**
 * Animation Engine — Scrollytelling core.
 *
 * For each `.upw-story` Section (or Flexbox, whose items stand in for the columns): one column is pinned as the MEDIA panel (its direct content items
 * become stacked layers) while the other column's STEPS scroll past. As each step crosses the
 * trigger line, the matching media layer (by index) is activated — the per-style CSS/JS does the
 * visual (crossfade / slide / zoom / wipe / blur / ken-burns / parallax / pixelate).
 *
 * Per-style runtimes (scrub / canvas styles only) self-register into window.upwStoryFx as
 *   upwStoryFx[<style>] = { scrub?:bool, onActivate?(layer,i,ctx), onProgress?(section,p,ctx), onPlain?(section,scenes) }
 * and load as their own on-demand partial. CSS-only styles need no entry.
 */
(function () {
	'use strict';

	var cfg = window.upwStoryCfg || {};
	var mql = window.matchMedia || function () { return { matches: false }; };
	var reduce = cfg.reducedMotion !== false && (window.upwReduceMotion ? window.upwReduceMotion() : mql('(prefers-reduced-motion: reduce)').matches);
	var isMobile = window.upwIsMobile ? window.upwIsMobile() : ((window.innerWidth || 1024) < 768);
	var FX = window.upwStoryFx || (window.upwStoryFx = {});


	// Walk down single-child wrappers (fw-col > inner > ...) to the level holding the real items.
	function contentKids(node) {
		var n = node, flex = n && n.classList.contains('fw-flexbox') ? window.upwHostItems(n) : null;
		if (flex && flex.items.length > 1) { return flex.items; } // a Flexbox: its items, without its own decoration
		if (flex) { n = flex.items[0] || n; }
		while (n && n.children && n.children.length === 1 && n.children[0].nodeType === 1) {
			n = n.children[0];
		}
		return n ? Array.prototype.filter.call(n.children, function (c) { return c.nodeType === 1; }) : [];
	}

	// The row of columns: { row, cols }. A classic Section has a real one. In a Flexbox the items are the columns and
	// the box around them is the row; `wrap` (the Stage, whose row is pinned inside the tall host) puts them in a row
	// of their own when that box is the host itself.
	function rowOf(el, wrap) {
		var flex = window.upwHostItems ? window.upwHostItems(el) : null;
		if (flex) {
			var box = flex.box;
			// The stage may already stand: stage-early.js builds it before the first paint, so nothing is moved twice.
			var pre = wrap ? box.querySelector(':scope > .upw-story-stage') : null;
			if (pre) {
				return { row: pre, cols: Array.prototype.filter.call(pre.children, function (c) {
					return c.nodeType === 1 && /(^|\s)upw-story-scene(\s|$)/.test(c.className);
				}), flex: true };
			}
			if (wrap && box === el && flex.items.length) {
				box = document.createElement('div');
				el.insertBefore(box, flex.items[0]);
				flex.items.forEach(function (c) { box.appendChild(c); });
			}
			return { row: box, cols: flex.items, flex: true };
		}
		var row = el.querySelector('.fw-row') || el.querySelector('[class*="fw-row"]');
		return row ? { row: row, cols: Array.prototype.filter.call(row.children, function (c) {
			return c.nodeType === 1 && /(^|\s)fw-col/.test(c.className);
		}) } : null;
	}

	var tracked = [];

	/* ---- Stage backdrop renderers (sequence canvas / scrubbed video / fixed image) ---- */
	function buildBackdrop(el, bcfg, teardown) {
		var wrap = document.createElement('div');
		wrap.className = 'upw-story-backdrop';
		wrap.setAttribute('aria-hidden', 'true');
		var api = { update: function () {} };

		var list = bcfg.type === 'sequence' && bcfg.frames && bcfg.frames.length > 1 ? bcfg.frames : [];
		if (bcfg.type === 'sequence' && !list.length && bcfg.pattern) {
			for (var f = 0; f < Math.max(2, bcfg.count | 0); f++) {
				var num = String((bcfg.start | 0) + f);
				while (num.length < (bcfg.pad | 0)) { num = '0' + num; }
				list.push(bcfg.pattern.replace('%d', num));
			}
		}
		// A lighter set of the same film for phones.
		var restAt = bcfg.rest | 0;
		if (list.length && bcfg.phone && bcfg.phone.length > 1 && mql('(max-width: 767px)').matches) { list = bcfg.phone; restAt = bcfg.phoneRest | 0; }
		// A film may end on repeats of its last picture, to rest there: the rest starts at the first of them
		// (same address, or files the server found identical).
		var rest = list.length - 1;
		while (rest > 0 && list[rest - 1] === list[list.length - 1]) { rest--; }
		if (restAt > 0 && restAt < rest) { rest = restAt; }
		if (list.length && window.upwFrames) {
			var canvas = document.createElement('canvas');
			wrap.appendChild(canvas);
			var ctx2d = canvas.getContext('2d');
			var want = 0, shown = -1, cw = 0, ch = 0;
			// Draws the wanted picture, or the closest one that is here.
			var paint = function () {
				var i = film.nearest(want), img = film.pic[i];
				if (i < 0 || i === shown) { return; }
				if (!cw) {
					var dpr = Math.min(2, window.devicePixelRatio || 1);
					cw = (canvas.clientWidth * dpr) | 0; ch = (canvas.clientHeight * dpr) | 0;
					if (!cw || !ch) { cw = 0; return; }
					if (canvas.width !== cw || canvas.height !== ch) { canvas.width = cw; canvas.height = ch; }
				}
				var iw = img.naturalWidth || img.width, ih = img.naturalHeight || img.height;
				if (!iw || !ih) { return; }
				var s = (bcfg.fit === 'contain' ? Math.min : Math.max)(cw / iw, ch / ih);
				shown = i;
				ctx2d.clearRect(0, 0, cw, ch);
				ctx2d.drawImage(img, (cw - iw * s) / 2, (ch - ih * s) / 2, iw * s, ih * s);
				pub.index = i; pub.size = [iw, ih]; pub.atEnd = (i >= rest);
				try { el.dispatchEvent(new CustomEvent('upw:story-frame', { detail: { index: i, count: list.length, atEnd: pub.atEnd } })); } catch (e) {}
			};
			// Published for elements that draw over the film (Hold to spray): where it is drawn, which
			// picture shows, and "hold": while true and the film shows its last picture, it stays there.
			var pub = el.__storyFilm = { wrap: wrap, canvas: canvas, fit: bcfg.fit === 'contain' ? 'contain' : 'cover', count: list.length, restFrom: rest, index: -1, size: null, atEnd: false, hold: false, repaint: function () { api.update(lastP); } };
			var lastP = 0;
			// Gradual loading, decoding around the current picture (static/js/upw-frames.js).
			var film = window.upwFrames({ el: el, frames: list, wait: true, paint: paint });
			var started = false;
			api.update = function (p) {
				lastP = p;
				want = Math.max(0, Math.min(list.length - 1, Math.round(p * (list.length - 1))));
				if (pub.hold && shown >= rest && want < rest) { want = shown; }
				film.focus(want);
				if (!started) { started = true; film.load(want); }
				paint();
			};
			var onResize = function () { cw = 0; shown = -1; paint(); };
			window.addEventListener('resize', onResize);
			teardown.push(function () { window.removeEventListener('resize', onResize); film.stop(); });
		} else if (bcfg.type === 'video' && bcfg.url) {
			var video = document.createElement('video');
			video.muted = true; video.playsInline = true; video.preload = 'auto';
			video.src = bcfg.url;
			video.style.objectFit = bcfg.fit || 'cover';
			wrap.appendChild(video);
			var seekReady = false;
			video.addEventListener('loadedmetadata', function () { seekReady = true; });
			var lastT = -1;
			api.update = function (p) {
				if (!seekReady || !isFinite(video.duration)) { return; }
				var t = p * video.duration;
				if (Math.abs(t - lastT) < 0.033) { return; } // ~1 frame @30fps
				lastT = t;
				try { video.currentTime = t; } catch (e) {}
			};
		} else if (bcfg.type === 'image' && bcfg.url) {
			var im = document.createElement('img');
			im.src = bcfg.url; im.alt = '';
			im.style.objectFit = bcfg.fit || 'cover';
			wrap.appendChild(im);
			// A still backdrop is always "at its last picture".
			el.__storyFilm = { wrap: wrap, img: im, fit: bcfg.fit === 'contain' ? 'contain' : 'cover', count: 1, restFrom: 0, index: 0, size: null, atEnd: true, hold: false, repaint: function () {} };
			im.addEventListener('load', function () { el.__storyFilm.size = [im.naturalWidth, im.naturalHeight]; try { el.dispatchEvent(new CustomEvent('upw:story-frame', { detail: { index: 0, count: 1, atEnd: true } })); } catch (e) {} });
		}
		return { el: wrap, update: api.update };
	}

	/* ---- Scene menu: the names of the scenes with a progress line. Real buttons, in reading order. ---- */
	function buildMenu(el, row, beats, teardown) {
		var mcfg = {};
		try { mcfg = JSON.parse(window.atob(el.getAttribute('data-story-menu') || '')); } catch (e) {}
		var names = mcfg.names || [];
		var nav = document.createElement('nav');
		nav.className = 'upw-story-menu';
		nav.setAttribute('aria-label', mcfg.label || 'Scenes');
		if (mcfg.colour) { nav.style.setProperty('--story-menu-on', mcfg.colour); }
		var items = beats.map(function (s, k) {
			var h = s.querySelector('h1, h2, h3, h4, h5, h6');
			var b = document.createElement('button');
			var t = document.createElement('span');
			b.type = 'button';
			t.textContent = names[k] || (h && h.textContent.trim()) || (mcfg.scene || 'Scene %d').replace('%d', k + 1);
			b.appendChild(t);
			b.addEventListener('click', function () { go(k); });
			nav.appendChild(b);
			return b;
		});
		el.classList.add('upw-story--menu');
		if (mcfg.all) { nav.classList.add('is-all'); }
		row.appendChild(nav);

		// Phones stack the scenes instead of pinning them (a site may keep the pin): the menu then follows the scene
		// in the middle of the screen, over a background of its own.
		var stacked = false, on = -1;
		function measure() {
			stacked = getComputedStyle(row).position.indexOf('sticky') < 0;
			nav.classList.toggle('is-stacked', stacked);
			// Only the current name shows when they do not all fit.
			nav.classList.remove('is-compact');
			// "Show every name on phones": never compact; the names wrap instead (CSS: .is-all).
			if (!mcfg.all && (window.innerWidth < 768 || items.some(function (b) { return b.firstChild.scrollWidth > b.firstChild.clientWidth + 1; }))) { nav.classList.add('is-compact'); }
			if (stacked && !el.classList.contains('upw-story--has-backdrop')) {
				for (var n = row, c = ''; n && n.nodeType === 1; n = n.parentElement) {
					c = getComputedStyle(n).backgroundColor;
					if (c && c !== 'transparent' && !/, ?0\)$/.test(c)) { break; }
					c = '';
				}
				nav.style.setProperty('--story-menu-bg', c || '#fff');
			}
		}
		function go(k) {
			var y;
			if (stacked) { y = beats[k].getBoundingClientRect().top + window.pageYOffset; }
			else {
				// The middle of the scene's share of the scroll, where it stands complete; the first one opens the story.
				var run = Math.max(1, el.offsetHeight - (window.innerHeight || 1));
				y = el.getBoundingClientRect().top + window.pageYOffset + (k ? run * (k + 0.5) / beats.length : 1);
			}
			if (window.__upwLenis && typeof window.__upwLenis.scrollTo === 'function') { window.__upwLenis.scrollTo(y); }
			else { window.scrollTo({ top: y, behavior: 'smooth' }); }
		}
		measure();
		window.addEventListener('resize', measure);
		if (document.fonts && document.fonts.ready) { document.fonts.ready.then(measure); }
		teardown.push(function () { window.removeEventListener('resize', measure); });

		return { update: function (vh, p) {
			var i = Math.min(beats.length - 1, Math.floor(p * beats.length));
			var parts = beats.map(function (s, k) { return p * beats.length - k; });
			if (stacked) {
				i = 0;
				parts = beats.map(function (s, k) {
					var b = s.getBoundingClientRect(), f = (vh / 2 - b.top) / (b.height || 1);
					if (f >= 0) { i = k; }
					return f;
				});
			}
			items.forEach(function (b, k) {
				var f = Math.max(0, Math.min(1, parts[k])).toFixed(3);
				if (b.__f !== f) { b.__f = f; b.style.setProperty('--f', f); }
			});
			if (i === on) { return; }
			on = i;
			items.forEach(function (b, k) {
				b.classList.toggle('is-active', k === i);
				if (k === i) { b.setAttribute('aria-current', 'true'); } else { b.removeAttribute('aria-current'); }
			});
		} };
	}

	/* ---- Full-screen Stage layout: every column is a scene; backdrop scrubs behind ---- */
	function setupStage(el, teardown) {
		var prog = el.getAttribute('data-story-progress') || 'dots';
		var sceneLen = parseFloat(el.getAttribute('data-story-scenelen')) || 1;
		var found = rowOf(el, true);
		if (!found || found.cols.length < 1) { return false; }
		var row = found.row, scenes = found.cols;

		// Persistent layer(s): a scene column marked `upw-story-persist` stays visible the WHOLE
		// time (it does not cross-fade) while the remaining "beat" scenes play in order over it.
		// Use it for a device/gallery that morphs with scroll while the copy beats change above it.
		// With NO persist scene, beats === scenes and every path below behaves exactly as before.
		// The marker may sit on the fw-col itself OR on the column's inner wrapper (that's where a
		// builder column's CSS-class lands), so check the scene and its descendants.
		var persistScenes = scenes.filter(function (s) {
			return /(^|\s)upw-story-persist(\s|$)/.test(s.className) || (s.querySelector && s.querySelector('.upw-story-persist'));
		});
		var beats = scenes.filter(function (s) { return persistScenes.indexOf(s) === -1; });
		if (beats.length < 1) { beats = scenes; persistScenes = []; } // all-persist → treat as normal
		// Publish each beat's index on its scene element so a scroll-driven child (e.g. a photo_scatter
		// gallery placed INSIDE a beat) can remap the story's global progress to its own beat's slice —
		// letting the child's motion (scatter in/hold/out) sync to when that scene enters and leaves.
		beats.forEach(function (s, k) { s.__beatIndex = k; });

		// The scenes were plain visible columns until now: stack them without a transition, or every
		// scene but the first would fade out over the opening one.
		el.classList.add('upw-story--boot', 'upw-story--stage');
		// Clip the scrollbar-gutter overshoot of the 100vw full-bleed stage at the root (see base.css
		// `html.upw-fullbleed`) — kills the stray horizontal scrollbar without breaking the sticky pin.
		document.documentElement.classList.add('upw-fullbleed');
		// The stage is 100vw wide; take a classic scrollbar off it (--upw-sbw), measured now and whenever the root's width changes.
		if (!window.__upwSbw) {
			window.__upwSbw = function () {
				var h = document.documentElement, w = Math.max(0, window.innerWidth - h.clientWidth);
				h.style.setProperty('--upw-sbw', w + 'px');
			};
			window.__upwSbw();
			// A scrollbar that appears or goes (the page grows) fires no resize: watch the root's box too.
			if ('ResizeObserver' in window) { new ResizeObserver(window.__upwSbw).observe(document.documentElement); }
			window.addEventListener('resize', window.__upwSbw, { passive: true });
		}
		el.style.setProperty('--story-top', (parseFloat(el.getAttribute('data-story-top')) || 0) + 'px');
		el.style.setProperty('--story-h', (parseFloat(el.getAttribute('data-story-h')) || 100) + 'vh');
		el.style.setProperty('--story-trans', (parseFloat(el.getAttribute('data-story-trans')) || 0.6) + 's');
		el.style.setProperty('--story-intensity', (parseFloat(el.getAttribute('data-story-intensity')) || 0.5));
		// Section height = scroll runway: one viewport for the pin + sceneLen per BEAT scene
		// (persistent layers don't own scroll time — they span the whole ride).
		el.style.height = 'calc(' + (beats.length * sceneLen * 100) + 'vh + var(--story-h, 100vh))';

		row.classList.add('upw-story-stage');
		if (found.flex) { row.classList.add('upw-story-stage--flex'); }
		scenes.forEach(function (s) { s.classList.add('upw-story-layer', 'upw-story-scene'); });
		// Group runs of 2+ consecutive CTA children (a/button) into a side-by-side row.
		scenes.forEach(function (s) {
			if (/(^|\s)fw-(flex|grid|free)(\s|$)/.test(s.className)) { return; } // a Flexbox scene lays its buttons out itself
			var run = [];
			var flush = function () {
				if (run.length > 1) {
					var wrap = document.createElement('div');
					wrap.className = 'upw-story-cta-row';
					run[0].parentNode.insertBefore(wrap, run[0]);
					run.forEach(function (n) { wrap.appendChild(n); });
				}
				run = [];
			};
			Array.prototype.slice.call(s.children).forEach(function (c) {
				if (c.nodeType === 1 && /^(a|button)$/i.test(c.tagName)) { run.push(c); } else { flush(); }
			});
			flush();
		});
		// The sticky stage needs its whole ancestor chain (container/inner wrappers)
		// to span the section's runway height, or sticky has no room to travel.
		for (var anc = row.parentElement; anc && anc !== el; anc = anc.parentElement) {
			anc.style.height = '100%';
		}

		// Backdrop (optional).
		var backdrop = null;
		var braw = el.getAttribute('data-story-backdrop');
		if (braw) {
			try { backdrop = buildBackdrop(el, JSON.parse(window.atob(braw)), teardown); } catch (e) { backdrop = null; }
			if (backdrop) { row.insertBefore(backdrop.el, row.firstChild); }
		}

		// Progress rail (dots = scenes; click scrolls to that scene's segment).
		var rail = null, dots = [];
		var menu = prog === 'menu' ? buildMenu(el, row, beats, teardown) : null;
		if (prog !== 'none' && !menu) {
			rail = document.createElement('div');
			rail.className = 'upw-story-progress upw-story-progress--' + (prog === 'bar' ? 'bar' : 'dots');
			rail.setAttribute('aria-hidden', 'true');
			if (prog === 'bar') {
				rail.__isBar = true;
				var fill = document.createElement('span'); fill.className = 'upw-story-progress__fill';
				rail.appendChild(fill);
			} else {
				beats.forEach(function (s, k) {
					var d = document.createElement('button');
					d.type = 'button'; d.className = 'upw-story-dot';
					d.addEventListener('click', function () {
						var vh = window.innerHeight || 1;
						var y = el.getBoundingClientRect().top + window.pageYOffset + k * sceneLen * vh + 2;
						if (window.__upwLenis && typeof window.__upwLenis.scrollTo === 'function') { window.__upwLenis.scrollTo(y); }
						else { window.scrollTo({ top: y, behavior: 'smooth' }); }
					});
					rail.appendChild(d); dots.push(d);
				});
			}
			row.appendChild(rail);
		}

		var style = el.getAttribute('data-story-style') || 'crossfade';
		var def = FX[style] || null;
		var ctx = { intensity: parseFloat(el.getAttribute('data-story-intensity')) || 0.5, layers: beats, steps: beats, media: row, section: el };
		el.__storyBeats = beats.length;   // published so a ranged-persist child can remap progress to its range
		// Persistent layers: mark for styling + parse an optional beat RANGE. A persist scene with
		// `upw-persist-from-A` / `upw-persist-to-B` (on the scene or its inner wrapper) is shown only
		// while the active beat is within [A,B] and cross-fades in/out at the edges — so one Stage can
		// hand a persistent element (a morphing gallery) off to a different one a few beats later. No
		// range = the whole ride. activate() toggles their is-active by range on each beat change.
		persistScenes.forEach(function (s) {
			s.classList.add('upw-story-scene--persist');
			var marker = (s.querySelector && s.querySelector('.upw-story-persist')) || s;
			var cls = (marker.className || '') + ' ' + (s.className || '');
			var mf = cls.match(/upw-persist-from-(\d+)/), mt = cls.match(/upw-persist-to-(\d+)/);
			s.__pFrom = mf ? parseInt(mf[1], 10) : 0;
			s.__pTo   = mt ? parseInt(mt[1], 10) : (beats.length - 1);
		});
		var current = -1;
		function activate(i) {
			i = Math.max(0, Math.min(beats.length - 1, i));
			if (i === current) { return; }
			current = i;
			beats.forEach(function (s, k) {
				s.classList.toggle('is-active', k === i);
				s.classList.toggle('is-past', k < i);
			});
			persistScenes.forEach(function (s) { s.classList.toggle('is-active', i >= s.__pFrom && i <= s.__pTo); });
			if (rail && !rail.__isBar) { dots.forEach(function (d, k) { d.classList.toggle('is-active', k === i); }); }
			if (def && typeof def.onActivate === 'function') {
				try { def.onActivate(beats[i], i, ctx); } catch (e) {}
			}
		}

		// Exit hand-off: near the end, fade the pinned stage out so the Section background (which the
		// author sets to the next section's colour) shows through — the ride dissolves into what
		// follows instead of hard-cutting when the pin releases.
		var exitFade = el.getAttribute('data-story-exit') === 'fade';
		var exitAt = parseFloat(el.getAttribute('data-story-exit-at'));
		if (isNaN(exitAt)) { exitAt = 0.78; }

		// Progress loop while the section is in view: scene switching + backdrop scrub. Rides the shared
		// frame scheduler (window.upwAnimRaf) — one ordered tick that pauses when the tab is hidden — and
		// falls back to a private rAF loop if the scheduler isn't present.
		var inView = true, lastFade = -1;
		// Backdrop Motion — a scroll-scrubbed CAMERA move on the backdrop (the "camera glide"), not a
		// flat parallax slide. The backdrop is treated as a PLANE the camera glides across: it pans
		// (translate) AND yaws through a real perspective (rotateY/rotateX). The yaw is the crux — it
		// gives the plane a keystone so the near edge sweeps faster than the far edge (depth-parallax
		// WITHIN the one image), which reads as a camera physically turning across the space rather
		// than a background layer sliding behind fixed content. A gentle counter-arc on the cross axis
		// adds the organic drift of a real camera. Dolly (scale) pushes in over the ride. Generous
		// cover-scale so neither the pan nor the yaw's far edge ever reveals a gap.
		var bdMotion = el.getAttribute('data-story-bd-motion') || 'none';
		var bdMedia = ( bdMotion !== 'none' && backdrop && backdrop.el ) ? backdrop.el : null;
		var bdApply = function () {};
		if ( bdMedia ) {
			var bdDir = el.getAttribute('data-story-bd-dir') || 'left';
			var bdInt = Math.max(0, Math.min(100, parseFloat(el.getAttribute('data-story-bd-intensity')) || 50)) / 100;
			var bdPan = ( bdMotion === 'pan' || bdMotion === 'pan_dolly' );
			var bdDolly = ( bdMotion === 'dolly' || bdMotion === 'pan_dolly' );
			var panMax = 11 * bdInt;      // % of travel — a real sweep, not a nudge
			var yawMax = 6 * bdInt;       // deg of camera yaw through the perspective (the depth cue)
			var arcMax = 2.2 * bdInt;     // % of gentle cross-axis drift (organic camera arc)
			var dollyMax = 0.14 * bdInt;
			var baseScale = 1.05 + ( bdPan ? ( panMax * 2 / 100 + yawMax / 60 ) : 0 );
			bdMedia.style.willChange = 'transform';
			bdMedia.style.transformOrigin = '50% 50%';
			bdApply = function ( p ) {
				var sc = baseScale + ( bdDolly ? p * dollyMax : 0 );
				var tx = 0, ty = 0, ry = 0, rx = 0;
				if ( bdPan ) {
					var d = ( 0.5 - p ) * 2;               // -1 … +1 across the ride (continuous sweep)
					var arc = Math.sin( p * Math.PI ) * arcMax; // 0 → peak → 0: a soft camera arc
					if ( bdDir === 'left' )      { tx =  d * panMax; ry = -d * yawMax; ty = -arc; }
					else if ( bdDir === 'right' ) { tx = -d * panMax; ry =  d * yawMax; ty = -arc; }
					else if ( bdDir === 'up' )    { ty =  d * panMax; rx =  d * yawMax; tx =  arc; }
					else                          { ty = -d * panMax; rx = -d * yawMax; tx =  arc; }
				}
				bdMedia.style.transform = 'perspective(1400px) translate(' + tx.toFixed(3) + '%,' + ty.toFixed(3) + '%) rotateY(' + ry.toFixed(3) + 'deg) rotateX(' + rx.toFixed(3) + 'deg) scale(' + sc.toFixed(4) + ')';
			};
		}
		var lastP = -1;
		function frame() {
			var r = el.getBoundingClientRect();
			var vh = window.innerHeight || 1;
			var runway = Math.max(1, r.height - vh);
			var p = Math.max(0, Math.min(1, -r.top / runway));
			if (p === lastP) { return; } // no scroll change while pinned → skip the whole read/write pass
			lastP = p;
			if (menu) { menu.update(vh, p); }
			el.__storyProgress = p;           // publish for child scrubbers (galleries, group moves)
			el.style.setProperty('--story-progress', p.toFixed(4));
			activate(Math.min(beats.length - 1, Math.floor(p * beats.length)));
			if (rail && rail.__isBar) { rail.firstChild.style.transform = 'scaleY(' + p + ')'; }
			if (backdrop) { backdrop.update(p); }
			bdApply(p);
			if (def && def.scrub && typeof def.onProgress === 'function') {
				try { def.onProgress(el, p, ctx); } catch (e) {}
			}
			if (exitFade) {
				// opacity eases from 1 at exitAt to 0 at p=1 (smoothstep for a soft dissolve).
				var f = p <= exitAt ? 0 : (p - exitAt) / (1 - exitAt);
				f = f * f * (3 - 2 * f);
				if (f !== lastFade) { row.style.opacity = String(1 - f); lastFade = f; }
			}
		}
		function run() {
			if (!inView) { return; }
			window.upwAnimRaf.add(frame); // the shared frame scheduler (upw-raf.js, this script's dependency)
		}
		function stop() { window.upwAnimRaf.remove(frame); }
		// Runs only while the Section is on screen (the engine's shared in-view watcher).
		var offView = window.upwInView(el, function (v) { inView = v; if (inView) { run(); } else { stop(); } }, { threshold: 0 });
		teardown.push(function () { stop(); offView(); });
		activate(0);
		if (menu) { menu.update(window.innerHeight || 1, 0); }
		// The film opens where the page is (a reload keeps the scroll position).
		if (backdrop) { var at0 = el.getBoundingClientRect(); backdrop.update(Math.max(0, Math.min(1, -at0.top / Math.max(1, at0.height - (window.innerHeight || 1))))); }
		bdApply(0);
		requestAnimationFrame(function () {
			requestAnimationFrame(function () { el.classList.remove('upw-story--boot'); });
		});
		return true;
	}

	function setup(el) {
		if (el.__storyReady) { return; }
		el.__storyReady = true;
		var teardown = [];

		var style = el.getAttribute('data-story-style') || 'crossfade';
		var side  = el.getAttribute('data-story-side') || 'left';
		var at    = parseFloat(el.getAttribute('data-story-at')) || 50;
		var prog  = el.getAttribute('data-story-progress') || 'dots';

		// Reduced motion / mobile-disabled: leave the Section as plain columns (linear fallback). A style may still
		// dress the plain columns (Mist gives each scene its picture): FX[style].onPlain(section).
		var plain = function () {
			el.classList.add('upw-story--plain');
			var pd = FX[style];
			if (pd && typeof pd.onPlain === 'function') { try { var pf = rowOf(el, false); pd.onPlain(el, pf ? pf.cols : []); } catch (e) {} }
		};
		if (reduce || (cfg.disableMobile && isMobile)) { plain(); return; }

		// Full-screen Stage layout branches off before the panel/steps wiring.
		if (el.getAttribute('data-story-layout') === 'stage') {
			if (setupStage(el, teardown)) {
				el.__storyTeardown = function () {
					teardown.forEach(function (f) { try { f(); } catch (e) {} });
					(el.__upwStoryCleanup || []).forEach(function (f) { try { f(); } catch (e) {} });
					el.__upwStoryCleanup = [];
				};
				tracked.push(el);
			} else { plain(); } // not a stage after all: show every column
			return;
		}

		var found = rowOf(el, false);
		if (!found) { return; }
		var row = found.row, cols = found.cols;
		if (cols.length < 2) { return; } // need a media column + a steps column

		var mediaCol = (side === 'right') ? cols[cols.length - 1] : cols[0];
		var stepCols = cols.filter(function (c) { return c !== mediaCol; });

		var layers = contentKids(mediaCol);
		var steps  = [];
		stepCols.forEach(function (c) { steps = steps.concat(contentKids(c)); });
		if (!layers.length || !steps.length) { return; }

		// Set CSS custom properties the base + style CSS consume.
		el.style.setProperty('--story-top', (parseFloat(el.getAttribute('data-story-top')) || 0) + 'px');
		el.style.setProperty('--story-h', (parseFloat(el.getAttribute('data-story-h')) || 100) + 'vh');
		el.style.setProperty('--story-trans', (parseFloat(el.getAttribute('data-story-trans')) || 0.6) + 's');
		el.style.setProperty('--story-intensity', (parseFloat(el.getAttribute('data-story-intensity')) || 0.5));

		// Flexbox items only have a width when they were given one; without it the media panel, whose layers are
		// stacked out of the flow, would collapse to nothing. Those share the row evenly.
		if (found.flex) {
			row.classList.add('upw-story-row');
			cols.forEach(function (c) {
				if (!/(^|\s)fw-(span|fifth|w|grow|col)-/.test(c.className) && getComputedStyle(c).flexBasis === 'auto') { c.classList.add('upw-story-even'); }
			});
		}

		// Tag the DOM so the CSS pins the media, stacks the layers and paces the steps.
		mediaCol.classList.add('upw-story-media');
		if (layers[0] && layers[0].parentNode) { layers[0].parentNode.classList.add('upw-story-layers'); }
		layers.forEach(function (l) { l.classList.add('upw-story-layer'); });
		stepCols.forEach(function (c) { c.classList.add('upw-story-steps'); });
		steps.forEach(function (s) { s.classList.add('upw-story-step'); });

		var def = FX[style] || null;
		var ctx = { intensity: parseFloat(el.getAttribute('data-story-intensity')) || 0.5, layers: layers, steps: steps, media: mediaCol, section: el };
		// Some scrub styles (Frame Sequence, Horizontal Track) drive the media from continuous
		// progress rather than the discrete step, so the core skips the per-step layer toggle for them.
		var progressMedia = !!(def && def.mediaMode === 'progress');
		var current = -1;

		function activate(i) {
			i = Math.max(0, Math.min(steps.length - 1, i));
			if (i === current) { return; }
			current = i;
			// Map the active step to a media layer proportionally, so it stays aligned even when the
			// step count differs from the layer count (e.g. an atom that renders several sibling
			// elements per caption). Equal counts collapse to a clean 1:1 mapping.
			var mediaIdx = (steps.length <= layers.length)
				? Math.min(i, layers.length - 1)
				: Math.min(layers.length - 1, Math.floor(i * layers.length / steps.length));
			if (!progressMedia) {
				layers.forEach(function (l, k) { l.classList.toggle('is-active', k === mediaIdx); });
			}
			steps.forEach(function (s, k) { s.classList.toggle('is-active', k === i); });
			if (rail) { updateRail(i); }
			if (def && typeof def.onActivate === 'function') {
				try { def.onActivate(layers[mediaIdx], i, ctx); } catch (e) {}
			}
		}

		// Progress rail (optional).
		var rail = null, dots = [];
		function updateRail(i) {
			if (rail.__isBar) { rail.firstChild.style.transform = 'scaleY(' + ((i) / Math.max(1, steps.length - 1)) + ')'; return; }
			dots.forEach(function (d, k) { d.classList.toggle('is-active', k === i); });
		}
		if (prog !== 'none') {
			rail = document.createElement('div');
			rail.className = 'upw-story-progress upw-story-progress--' + (prog === 'bar' ? 'bar' : 'dots');
			rail.setAttribute('aria-hidden', 'true');
			if (prog === 'bar') {
				rail.__isBar = true;
				var fill = document.createElement('span'); fill.className = 'upw-story-progress__fill';
				rail.appendChild(fill);
			} else {
				steps.forEach(function (s, k) {
					var d = document.createElement('button');
					d.type = 'button'; d.className = 'upw-story-dot';
					d.addEventListener('click', function () { scrollToStep(s); });
					rail.appendChild(d); dots.push(d);
				});
			}
			el.appendChild(rail);
		}

		function scrollToStep(s) {
			var top = parseFloat(el.getAttribute('data-story-top')) || 0;
			if (window.__upwLenis && typeof window.__upwLenis.scrollTo === 'function') {
				window.__upwLenis.scrollTo(s, { offset: -top });
			} else {
				s.scrollIntoView({ behavior: 'smooth', block: 'center' });
			}
		}

		// Step detection: a thin trigger band at `at`% of the viewport.
		var band = '-' + at + '% 0px -' + (100 - at) + '% 0px';
		steps.forEach(function (st) {
			var offStep = window.upwInView(st, function (v) { if (v) { activate(steps.indexOf(st)); } }, { rootMargin: band, threshold: 0 });
			teardown.push(offStep);
		});
		activate(0);

		// Scrub styles: feed 0..1 progress while the Section is in view. Rides the shared frame
		// scheduler (window.upwAnimRaf).
		if (def && def.scrub && typeof def.onProgress === 'function') {
			var inView = true, lastP = -1;
			function frame() {
				var r = el.getBoundingClientRect();
				var p = Math.max(0, Math.min(1, (window.innerHeight - r.top) / ((r.height + window.innerHeight) || 1)));
				if (p === lastP) { return; } // no scroll change → skip the scrub callback
				lastP = p;
				try { def.onProgress(el, p, ctx); } catch (e) {}
			}
			function run() {
				if (!inView) { return; }
				window.upwAnimRaf.add(frame);
			}
			function stop() { window.upwAnimRaf.remove(frame); }
			var offScrub = window.upwInView(el, function (v) { inView = v; if (inView) { run(); } else { stop(); } }, { threshold: 0 });
			teardown.push(function () { stop(); offScrub(); });
		}

		// Teardown for builder rescans: disconnect observers, stop the loop, and run any per-style
		// cleanup (e.g. liquid.js disposes its WebGL context + canvas).
		el.__storyTeardown = function () {
			teardown.forEach(function (f) { try { f(); } catch (e) {} });
			(el.__upwStoryCleanup || []).forEach(function (f) { try { f(); } catch (e) {} });
			el.__upwStoryCleanup = [];
		};
		tracked.push(el);
	}

	function init() {
		// Dispose instances whose section left the DOM (a builder re-render replaces the node).
		for (var t = tracked.length - 1; t >= 0; t--) {
			if (!document.documentElement.contains(tracked[t])) {
				try { tracked[t].__storyTeardown(); } catch (e) {}
				tracked.splice(t, 1);
			}
		}
		var els = document.querySelectorAll('.upw-story');
		for (var i = 0; i < els.length; i++) { setup(els[i]); }
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
	window.upwStoryRescan = init;
})();
