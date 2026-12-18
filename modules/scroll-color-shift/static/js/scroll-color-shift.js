/**
 * Animation Engine — Scroll Color Shift runtime (and the scroll-driven theme, roadmap 12g).
 *
 * Two kinds of marked Section:
 *  - Color Shift (.sc-colorshift[data-cs-bg]): while it crosses the middle of the viewport the page
 *    (body) background, and optionally text and accent, morph to its colours.
 *  - Chapters (.sc-colorshift--chapters[data-cs-chapters]): a list of colour sets, one per chapter.
 *    The chapter is read from what the section holds: the active Scrollytelling step or Stage scene,
 *    the Carousel's active slide, the active tab, the Horizontal Scroll panel nearest the middle, or
 *    (none of those) an even split of the scroll through the section. Scope "page" recolours the body
 *    while the section is the active one; scope "section" recolours only the section itself.
 *
 * Colours are applied as plain styles plus custom properties: the text colour also feeds
 * --color-text and --h1..6-color (headings take their colour from those), the accent feeds
 * --color-primary (buttons, links, highlights) and --upw-cs-accent. --color-primary is registered as a
 * <color> property when the browser allows it, so it eases with the background instead of snapping.
 *
 * Rides the shared frame scheduler (window.upwAnimRaf). Recomputes only when the scroll moved, the
 * window resized, or a class changed inside a chapter section (a slide, tab or step switched), so it
 * costs nothing while idle. Honours "reduce motion" through the shared helper.
 */
(function () {
	'use strict';
	if (typeof window === 'undefined' || typeof document === 'undefined') return;

	var HEADS = ['--h1-color', '--h2-color', '--h3-color', '--h4-color', '--h5-color', '--h6-color'];

	function reduced() {
		var c = window.upwColorShiftCfg || {};
		return c.reducedMotion !== false && typeof window.upwReduceMotion === 'function' && window.upwReduceMotion();
	}

	/* Let --color-primary interpolate. Only when the theme already defines it (so registering cannot
	   change what an undefined var falls back to), and only once per page. */
	function registerAccent() {
		if (!window.CSS || !CSS.registerProperty) return;
		var root = getComputedStyle(document.documentElement).getPropertyValue('--color-primary').trim();
		if (!root) return;
		try { CSS.registerProperty({ name: '--color-primary', syntax: '<color>', inherits: true, initialValue: root }); } catch (e) {}
	}

	function init() {
		if (reduced()) return; // reduce motion → leave the page colours static

		var nodes = Array.prototype.slice.call(document.querySelectorAll('.sc-colorshift[data-cs-bg], .sc-colorshift--chapters[data-cs-chapters]'));
		if (!nodes.length) return;

		var items = nodes.map(function (el) {
			var it = { el: el, dur: el.getAttribute('data-cs-dur') || '0.6', idx: -1, applied: null };
			if (el.hasAttribute('data-cs-chapters')) {
				var sets = [];
				try { sets = JSON.parse(el.getAttribute('data-cs-chapters')) || []; } catch (e) {}
				it.sets = sets.filter(function (s) { return s && s.length; });
				it.scope = el.getAttribute('data-cs-scope') === 'section' ? 'section' : 'page';
			} else {
				it.sets = [[el.getAttribute('data-cs-bg'), el.getAttribute('data-cs-text') || '', el.getAttribute('data-cs-accent') || '']];
				it.scope = 'page';
			}
			return it;
		}).filter(function (it) { return it.sets.length; });
		if (!items.length) return;

		var anyAccent = items.some(function (it) { return it.sets.some(function (s) { return !!s[2]; }); });
		if (anyAccent) registerAccent();

		var body = document.body;
		var cs = getComputedStyle(body);
		var orig = { bg: cs.backgroundColor, color: cs.color };
		body.classList.add('upw-cs-on');

		/* Where the page background really is. A theme often paints it on a wrapper (.site, main) or
		   as a gradient IMAGE on body, either of which hides body's background-color: the colour
		   would change unseen while the text colour changed in plain sight (white text on cream).
		   So the page colour also goes on every painted wrapper between a page-scope section and
		   body (and on the section itself when it has a plain colour), and a background image on a
		   wrapper is switched off while a colour is applied. */
		function painted(el) {
			var c = getComputedStyle(el);
			var a = c.backgroundColor.match(/rgba?\(([^)]+)\)/);
			var alpha = a ? (a[1].split(',')[3] !== undefined ? parseFloat(a[1].split(',')[3]) : 1) : 0;
			return { color: alpha > 0, image: c.backgroundImage && c.backgroundImage !== 'none' };
		}
		var layers = [], seen = [];
		function addLayer(el) {
			if (seen.indexOf(el) !== -1) return;
			seen.push(el);
			var pt = painted(el);
			if (el === body || pt.color || pt.image) layers.push({ el: el, image: pt.image, bgImg: el.style.backgroundImage });
		}
		items.forEach(function (it) {
			if (it.scope !== 'page') return;
			// The marked section itself, when it has a plain colour of its own (a dark "band" style):
			// left alone it would cover the page colour it asks for. A photo background is left alone.
			var own = painted(it.el);
			if (own.color && !own.image) addLayer(it.el);
			for (var e = it.el.parentElement; e && e !== body && e !== document.documentElement; e = e.parentElement) addLayer(e);
		});
		addLayer(body);
		layers.forEach(function (l) { if (l.el !== body) l.el.classList.add('upw-cs-paint'); });
		items.forEach(function (it) {
			if (it.scope === 'section') {
				it.el.classList.add('upw-cs-self');
				it.orig = { bg: it.el.style.backgroundColor, color: it.el.style.color };
			}
		});

		function vhOf() { var r = window.upwAnimRaf; return (r && r.vh) || window.innerHeight || document.documentElement.clientHeight; }
		function vwOf() { return window.innerWidth || document.documentElement.clientWidth; }
		function scrollYOf() {
			var r = window.upwAnimRaf;
			return (r && typeof r.scrollY === 'number') ? r.scrollY : (window.pageYOffset || document.documentElement.scrollTop || 0);
		}

		function activeIndex(list, cls) {
			for (var i = 0; i < list.length; i++) if (list[i].classList.contains(cls)) return i;
			return -1;
		}

		/* Which chapter the section is on. Sources are looked up each time (the elements inside may
		   finish setting up after this script), cheapest and most specific first. */
		function chapterOf(it) {
			var el = it.el, list, i;
			list = el.querySelectorAll('.upw-story-scene:not(.upw-story-scene--persist)');
			if (list.length) { i = activeIndex(list, 'is-active'); return i < 0 ? it.idx : i; }
			list = el.querySelectorAll('.upw-story-step');
			if (list.length) { i = activeIndex(list, 'is-active'); return i < 0 ? Math.max(0, it.idx) : i; }
			var sp = el.querySelector('.splide');
			if (sp) {
				list = sp.querySelectorAll('.splide__slide:not(.splide__slide--clone)');
				i = activeIndex(list, 'is-active');
				if (i >= 0) return i;
				var act = sp.querySelector('.splide__slide.is-active'); // a loop clone: its label ("3 of 5") names the slide it copies
				var n = act ? parseInt(act.getAttribute('aria-label'), 10) : 0;
				if (n > 0) return n - 1;
				return Math.max(0, it.idx);
			}
			var tabs = el.querySelector('[role="tablist"], .nav-tabs, .nav-pills');
			if (tabs) {
				list = tabs.querySelectorAll('.nav-link');
				if (list.length) { i = activeIndex(list, 'active'); return i < 0 ? 0 : i; }
			}
			list = el.querySelectorAll('.upw-hs-panel');
			if (list.length) {
				i = activeIndex(list, 'upw-hs-at'); // Snap: the panel it is gliding to
				if (i >= 0) return i;
				var cx = vwOf() / 2, best = 0, bd = Infinity;
				for (i = 0; i < list.length; i++) {
					var r = list[i].getBoundingClientRect(), d = Math.abs(r.left + r.width / 2 - cx);
					if (d < bd) { bd = d; best = i; }
				}
				return best;
			}
			// No chapter element: split the scroll through the section evenly, one part per colour set.
			var b = el.getBoundingClientRect(), vh = vhOf();
			var p = (vh * 0.5 - b.top) / Math.max(1, b.height);
			p = p < 0 ? 0 : (p > 0.9999 ? 0.9999 : p);
			return Math.floor(p * it.sets.length);
		}

		function setOf(it, idx) { return it.sets[((idx % it.sets.length) + it.sets.length) % it.sets.length]; }

		function paint(target, set, base, dur) {
			var st = target.style;
			st.setProperty('--cs-dur', dur + 's');
			st.backgroundColor = set && set[0] ? set[0] : (target === body ? '' : base.bg);
			var tx = set && set[1] ? set[1] : '';
			st.color = tx || (target === body ? '' : base.color);
			target.classList.toggle('upw-cs-has-text', !!tx);
			target.classList.toggle('upw-cs-has-accent', !!(set && set[2]));
			if (tx) {
				st.setProperty('--upw-cs-text', tx);
				st.setProperty('--color-text', tx);
				for (var h = 0; h < HEADS.length; h++) st.setProperty(HEADS[h], tx);
			} else {
				st.removeProperty('--upw-cs-text');
				st.removeProperty('--color-text');
				for (var k = 0; k < HEADS.length; k++) st.removeProperty(HEADS[k]);
			}
			if (set && set[2]) { st.setProperty('--color-primary', set[2]); st.setProperty('--upw-cs-accent', set[2]); }
			else { st.removeProperty('--color-primary'); st.removeProperty('--upw-cs-accent'); }
		}

		var lastPage = null;
		function update() {
			var vh = vhOf(), mid = vh * 0.5;
			var active = null, bestTop = -Infinity, i, it;
			for (i = 0; i < items.length; i++) {
				it = items[i];
				var r = it.el.getBoundingClientRect();
				if (it.scope === 'page') {
					if (r.top <= mid && r.top > bestTop) { bestTop = r.top; active = it; }
				} else if (r.bottom > -vh && r.top < vh * 2) { // section scope: keep it current while near the screen
					var si = chapterOf(it);
					if (si !== it.idx || it.applied === null) { it.idx = si; it.applied = 1; paint(it.el, setOf(it, si), it.orig, it.dur); }
				}
			}
			var key, set = null, dur = '0.6';
			if (active) {
				var ai = active.sets.length > 1 || active.el.hasAttribute('data-cs-chapters') ? chapterOf(active) : 0;
				active.idx = ai;
				set = setOf(active, ai);
				dur = active.dur;
				key = active.el.getAttribute('data-cs-dur') + '|' + set.join('|');
			} else {
				key = 'orig';
			}
			if (key === lastPage) return;
			lastPage = key;
			paint(body, set, orig, dur);
			for (var L = 0; L < layers.length; L++) {
				var ly = layers[L];
				if (ly.el !== body) { ly.el.style.setProperty('--cs-dur', dur + 's'); ly.el.style.backgroundColor = set && set[0] ? set[0] : ''; }
				if (ly.image) ly.el.style.backgroundImage = set && set[0] ? 'none' : ly.bgImg;
			}
		}

		// Recompute when the scroll moved, the window resized, or a class changed inside a chapter
		// section (a slide / tab / step switched without any scrolling, e.g. carousel autoplay).
		var lastY = -1, dirty = true;
		function frame() {
			var y = scrollYOf();
			if (y === lastY && !dirty) return;
			dirty = y !== lastY; lastY = y; // one more look after the scroll stops: the panels may move after this in the same frame
			update();
		}
		window.addEventListener('resize', function () { dirty = true; }, { passive: true });
		if (window.MutationObserver) {
			var mo = new MutationObserver(function () { dirty = true; });
			items.forEach(function (it) {
				if (it.el.hasAttribute('data-cs-chapters')) mo.observe(it.el, { subtree: true, attributes: true, attributeFilter: ['class'] });
			});
		}

		window.upwAnimRaf.add(frame); // the shared frame scheduler (upw-raf.js, this script's dependency)
		update(); // initial paint
	}

	document.readyState !== 'loading' ? init() : document.addEventListener('DOMContentLoaded', init);
})();
