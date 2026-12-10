/**
 * Animation Engine — Physics shared "group" helpers (on-demand chunk): effects that move MANY items inside one element
 * (Repel Field, Gravity Pile). Items move with the CSS `translate` and `rotate` properties, not `transform`, so a
 * card's own hover or entrance transform still works. Registers onto window.upwPhysApi.
 */
(function () {
	'use strict';
	var API = window.upwPhysApi;
	if (!API) { return; }

	function topMost(list) {
		return list.filter(function (n) { return !list.some(function (m) { return m !== n && m.contains(n); }); });
	}
	function all(host, sel) { return topMost(Array.prototype.slice.call(host.querySelectorAll(sel))); }
	function visibleKids(n) {
		return Array.prototype.filter.call(n.children, function (c) {
			if (/^(SCRIPT|STYLE|LINK|TEMPLATE|NOSCRIPT|BR)$/.test(c.tagName)) { return false; }
			var s = getComputedStyle(c);
			// Background layers, overlays and shape dividers are positioned out of the flow: not items.
			return s.display !== 'none' && s.position !== 'absolute' && s.position !== 'fixed' && c.offsetWidth !== 0;
		});
	}
	/** Go down through single wrappers until something holds two or more things: those are the items. */
	function directItems(host) {
		var kids = visibleKids(host), next;
		while (kids.length === 1 && (next = visibleKids(kids[0])).length) { kids = next; }
		// A button or badge often sits in a full-width wrapper: the thing people see is the item, not its wrapper.
		return kids.map(function (k) {
			var c = visibleKids(k);
			while (c.length === 1 && c[0].offsetWidth < k.offsetWidth * 0.9 && k.textContent.trim() === c[0].textContent.trim() && !drawn(k)) { k = c[0]; c = visibleKids(k); }
			return k;
		});
	}
	function drawn(n) { // has a look of its own (a card, not a bare wrapper)
		var s = getComputedStyle(n);
		return s.backgroundImage !== 'none' || !/^(transparent|rgba\(.*, 0\))$/.test(s.backgroundColor) || parseFloat(s.borderTopWidth) > 0 || s.boxShadow !== 'none';
	}
	function splitText(host, letters) {
		if (!window.upwSplit) { return []; }
		var out = [], blocks = all(host, 'h1,h2,h3,h4,h5,h6,p,li,blockquote');
		if (!blocks.length) { blocks = [host]; }
		// A flex or grid box drops the spaces between split words: wrap its text in one plain box first.
		blocks = blocks.map(function (b) {
			if (!/flex|grid/.test(getComputedStyle(b).display)) { return b; }
			var w = document.createElement('span');
			while (b.firstChild) { w.appendChild(b.firstChild); }
			b.appendChild(w);
			return w;
		});
		blocks.forEach(function (b) {
			var s = window.upwSplit(b, { type: letters ? 'chars' : 'words' });
			out = out.concat(letters ? s.chars : s.words);
		});
		return out;
	}

	API.groupItems = function (host, max) {
		var what = host.getAttribute('data-phys-items') || 'auto', list = [];
		if (what === 'letters' || what === 'words') { list = splitText(host, what === 'letters'); }
		else if (what === 'images') { list = all(host, 'img, svg, i[class]'); }
		else if (what === 'buttons') { list = all(host, 'a, button'); }
		else if (what === 'selector') {
			try { list = all(host, host.getAttribute('data-phys-selector') || ':not(*)'); } catch (e) { list = []; }
		} else { list = directItems(host); }
		list = list.filter(function (n) { var r = n.getBoundingClientRect(); return r.width > 1 && r.height > 1; }).slice(0, max);
		list.forEach(function (n) {
			var s = getComputedStyle(n);
			// `translate` has no effect on plain inline boxes.
			if (s.display === 'inline' && !/^(img|svg)$/i.test(n.tagName)) { n.style.display = 'inline-block'; }
			// A card with "transition: all" would lag behind every frame: keep its other transitions, not these two.
			if (/\b(all|translate|rotate)\b/.test(s.transitionProperty) && /[1-9]/.test(s.transitionDuration)) {
				n.style.transitionProperty = 'color, background-color, border-color, box-shadow, opacity, filter, transform';
			}
			n.style.willChange = 'translate, rotate';
		});
		return list;
	};
	API.place = function (n, x, y, a) {
		n.style.translate = x.toFixed(2) + 'px ' + y.toFixed(2) + 'px';
		n.style.rotate = (a || 0).toFixed(4) + 'rad';
	};
	API.unplace = function (n) { n.style.translate = ''; n.style.rotate = ''; };
	/** Each item's own centre, measured from the host's inner top left corner, without the effect's own movement. */
	API.restOf = function (host, n) {
		var t = n.style.translate, r = n.style.rotate;
		n.style.translate = ''; n.style.rotate = '';
		var h = host.getBoundingClientRect(), b = n.getBoundingClientRect();
		n.style.translate = t; n.style.rotate = r;
		return { x: b.left + b.width / 2 - h.left - host.clientLeft, y: b.top + b.height / 2 - h.top - host.clientTop, w: b.width, h: b.height };
	};
	/** Run fn after the host changes size (fonts, images, a turned phone). */
	API.onResize = function (host, fn) {
		if (!window.ResizeObserver) { window.addEventListener('resize', fn); return; }
		var w = host.offsetWidth, h = host.offsetHeight;
		new ResizeObserver(function () {
			if (Math.abs(host.offsetWidth - w) < 2 && Math.abs(host.offsetHeight - h) < 2) { return; }
			w = host.offsetWidth; h = host.offsetHeight; fn();
		}).observe(host);
	};
})();
