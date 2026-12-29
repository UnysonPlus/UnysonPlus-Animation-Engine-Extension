/* Scrollytelling: the Stage layout, set up before the first paint.
 *
 * Printed inline right after a Stage host (scrollytelling-render.php), with the two settings filled in.
 * The core script arrives later (deferred). Until it did, the scenes were ordinary columns, and the moment it
 * moved them into the pinned stage the browser drew the first scene a second time: a later "largest paint"
 * for the same headline or picture. This does the layout part of setupStage() while the page is still being
 * read, so the first paint already is the stage. The core finds the wrapper and the classes and carries on.
 * Keep the item test, the persist test and the conditions the same as scrollytelling-core.js / upw-raf.js. */
(function (s, reduceOn, mobileOff) {
	var el = s && s.previousElementSibling, mq = window.matchMedia;
	if (!el || !el.classList || !el.classList.contains('upw-story') || el.getAttribute('data-story-layout') !== 'stage') { return; }
	if (el.classList.contains('upw-story--stage') || el.classList.contains('upw-story--plain')) { return; }
	if (reduceOn && mq && mq('(prefers-reduced-motion: reduce)').matches) { return; }
	if (mobileOff && mq && mq('(max-width: 767px)').matches) { return; }
	var DECOR = /(^|\s)(fw-flexbox__link|pattern-layer|sc-shape-divider|fs-background-container|fs-background-overlay|upw-bg-layer|sc-bg-layer|sc-bg-fill|sc-itrail--section|sc-ptcl--section|fw-webgl--background|upw-story-progress|upw-story-backdrop)(\s|$)/;
	var kids = function (box) {
		return Array.prototype.filter.call(box.children, function (c) {
			return !/^(SCRIPT|STYLE|TEMPLATE|NOSCRIPT|LINK)$/.test(c.tagName) && !DECOR.test(c.getAttribute('class') || '');
		});
	};
	var isFlex = function (n) { return !!(n && n.classList && n.classList.contains('fw-flexbox')); };
	var num = function (name, def) { var v = parseFloat(el.getAttribute(name)); return v || def; };
	var row = null, scenes = [], flex = false, box = el;
	if (!isFlex(el)) {
		box = el.querySelector(':scope > .fw-container, :scope > .fw-container-fluid') || el;
		if (box.querySelector(':scope > .fw-row') || !box.querySelector(':scope > .fw-flexbox')) { box = null; }
	}
	if (box) {
		flex = true;
		scenes = kids(box);
		if (scenes.length === 1 && isFlex(scenes[0]) && kids(scenes[0]).length) { box = scenes[0]; scenes = kids(box); }
		if (!scenes.length) { return; }
		row = box;
		if (box === el) {
			row = document.createElement('div');
			el.insertBefore(row, scenes[0]);
			scenes.forEach(function (c) { row.appendChild(c); });
		}
	} else {
		row = el.querySelector('.fw-row') || el.querySelector('[class*="fw-row"]');
		if (!row) { return; }
		scenes = Array.prototype.filter.call(row.children, function (c) { return c.nodeType === 1 && /(^|\s)fw-col/.test(c.className); });
		if (!scenes.length) { return; }
	}
	var persist = scenes.filter(function (c) { return /(^|\s)upw-story-persist(\s|$)/.test(c.className) || !!c.querySelector('.upw-story-persist'); });
	var beats = scenes.filter(function (c) { return persist.indexOf(c) === -1; });
	if (!beats.length) { beats = scenes; persist = []; }

	el.classList.add('upw-story--boot', 'upw-story--stage');
	document.documentElement.classList.add('upw-fullbleed');
	document.documentElement.style.setProperty('--upw-sbw', Math.max(0, window.innerWidth - document.documentElement.clientWidth) + 'px'); // a first reading; the core keeps it current
	el.style.setProperty('--story-top', (parseFloat(el.getAttribute('data-story-top')) || 0) + 'px');
	el.style.setProperty('--story-h', num('data-story-h', 100) + 'vh');
	el.style.setProperty('--story-trans', num('data-story-trans', 0.6) + 's');
	el.style.setProperty('--story-intensity', num('data-story-intensity', 0.5));
	el.style.height = 'calc(' + (beats.length * num('data-story-scenelen', 1) * 100) + 'vh + var(--story-h, 100vh))';
	row.classList.add('upw-story-stage');
	if (flex) { row.classList.add('upw-story-stage--flex'); }
	scenes.forEach(function (c) { c.classList.add('upw-story-layer', 'upw-story-scene'); });
	for (var anc = row.parentElement; anc && anc !== el; anc = anc.parentElement) { anc.style.height = '100%'; }
	persist.forEach(function (c) {
		c.classList.add('upw-story-scene--persist');
		var marker = c.querySelector('.upw-story-persist') || c, from = ((marker.className || '') + ' ' + (c.className || '')).match(/upw-persist-from-(\d+)/);
		if (!from || parseInt(from[1], 10) === 0) { c.classList.add('is-active'); }
	});
	beats[0].classList.add('is-active');
})(document.currentScript, __REDUCE__, __MOBILE__);
