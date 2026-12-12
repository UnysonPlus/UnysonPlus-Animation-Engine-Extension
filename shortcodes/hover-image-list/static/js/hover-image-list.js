/*!
 * Animation Engine — Hover Image List runtime (roadmap 12k).
 *
 * The list is complete without this script: every picture sits beside its name. With a real mouse on a wide screen the
 * script takes the pictures into one frame, which follows the pointer (or sits at the right of the list), and changes
 * between them with CSS transitions. Keyboard focus opens the frame too. Reduced motion: at once, no movement.
 */
(function () {
	'use strict';

	var CFG = window.upwHoverImageListCfg || {};
	var WIDE = '(hover: hover) and (pointer: fine) and (min-width: 768px)';

	function init(el) {
		var s, raf = window.upwAnimRaf;
		try { s = JSON.parse(el.getAttribute('data-hover-list') || '{}'); } catch (e) { return; }
		if (!raf || !window.matchMedia) { return; }
		var mq = window.matchMedia(WIDE);
		var still = CFG.reducedMotion !== false && window.upwReduceMotion && window.upwReduceMotion();
		var rows = [].slice.call(el.querySelectorAll('.sc-hil__row'));
		var frame = null, pics = [], open = -1, z = 0;
		var x = 0, y = 0, tx = 0, ty = 0, rot = 0, w = 0, h = 0, last = 0;

		function build() {
			frame = document.createElement('div');
			frame.className = 'sc-hil-frame sc-hil-frame--' + s.change + (s.side ? ' sc-hil-frame--side' : '') + (still ? ' sc-hil-frame--still' : '');
			frame.setAttribute('aria-hidden', 'true');
			// The frame may leave the element (into <body>): take its settings along.
			var cs = getComputedStyle(el);
			['--hil-w', '--hil-ratio', '--hil-r'].forEach(function (v) { frame.style.setProperty(v, cs.getPropertyValue(v)); });
			var box = document.createElement('div');
			box.className = 'sc-hil-frame__box';
			frame.appendChild(box);
			rows.forEach(function (row, i) {
				var src = row.querySelector('.sc-hil__pic');
				pics[i] = null;
				if (!src) { return; }
				var pic = document.createElement('img');
				pic.className = 'sc-hil-frame__pic is-after';
				pic.alt = '';
				pic.decoding = 'async';
				pic.src = src.currentSrc || src.src;
				box.appendChild(pic);
				pics[i] = pic;
			});
			(s.side ? el : document.body).appendChild(frame);
		}

		/** Where the frame should be: beside the pointer, kept on the screen. */
		function aim(px, py) {
			var vw = document.documentElement.clientWidth, vh = window.innerHeight, gap = 28;
			tx = px + gap;
			if (tx + w > vw - 12) { tx = px - gap - w; }
			tx = Math.max(12, Math.min(vw - w - 12, tx));
			ty = Math.max(12, Math.min(vh - h - 12, py - h / 2));
		}
		/** At the side: level with the row, inside the list's own height. */
		function beside(row) {
			var r = row.getBoundingClientRect(), b = el.getBoundingClientRect();
			frame.style.top = Math.max(0, Math.min(Math.max(0, b.height - h), r.top - b.top + r.height / 2 - h / 2)) + 'px';
		}
		function put() { frame.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0) rotate(' + rot.toFixed(2) + 'deg)'; }
		function tick(now) {
			if (!el.isConnected) { if (frame.parentNode) { frame.parentNode.removeChild(frame); } return false; }
			var dt = last ? Math.min(50, Math.max(1, now - last)) / 1000 : 0.016;
			last = now;
			var k = 1 - Math.exp(-dt * (3 + s.follow * 22)), dx = (tx - x) * k;
			x += dx; y += (ty - y) * k;
			var want = Math.max(-s.lean, Math.min(s.lean, dx / dt * s.lean / 1400));
			rot += (want - rot) * Math.min(1, dt * 9);
			if (Math.abs(tx - x) + Math.abs(ty - y) < 0.2 && Math.abs(rot) < 0.05) { rot = 0; last = 0; put(); return false; }
			put();
		}

		function show(i, px, py) {
			if (!mq.matches) { return; }
			if (!frame) { build(); }
			rows.forEach(function (r, n) { r.classList.toggle('is-on', n === i); });
			if (!pics[i]) { frame.classList.remove('is-open'); open = -1; return; }
			w = frame.offsetWidth; h = frame.offsetHeight;
			var fresh = open < 0, old = open;
			open = i;
			// The first picture is simply there when the frame opens: it must not slide in from where it was parked.
			if (fresh && !still) { frame.classList.add('sc-hil-frame--still'); }
			if (s.side) { beside(rows[i]); } else {
				aim(px, py);
				if (fresh || still) { x = tx; y = ty; rot = 0; put(); }
				if (!still) { raf.add(tick); }
			}
			pics.forEach(function (p, n) {
				if (!p) { return; }
				p.classList.toggle('is-before', n < i);
				p.classList.toggle('is-after', n > i);
			});
			if (s.change === 'wipe') {
				pics[i].style.zIndex = ++z;
				if (!fresh && !still && pics[i].animate) {
					pics[i].animate([{ clipPath: i > old ? 'inset(100% 0 0 0)' : 'inset(0 0 100% 0)' }, { clipPath: 'inset(0 0 0 0)' }], { duration: 600, easing: 'cubic-bezier(.22,1,.36,1)' });
				}
			}
			if (fresh && !still) { void frame.offsetWidth; frame.classList.remove('sc-hil-frame--still'); }
			frame.classList.add('is-open');
		}
		function hide() {
			rows.forEach(function (r) { r.classList.remove('is-on'); });
			if (frame) { frame.classList.remove('is-open'); }
			open = -1;
		}

		rows.forEach(function (row, i) {
			row.addEventListener('pointerenter', function (e) { if (e.pointerType !== 'touch') { show(i, e.clientX, e.clientY); } });
			row.addEventListener('focus', function () {
				if (!row.matches(':focus-visible')) { return; }
				var r = row.getBoundingClientRect();
				show(i, r.left + r.width / 2, r.top + r.height / 2);
			});
			row.addEventListener('blur', hide);
		});
		el.addEventListener('pointermove', function (e) {
			if (!frame || open < 0 || s.side || e.pointerType === 'touch') { return; }
			aim(e.clientX, e.clientY);
			if (still) { x = tx; y = ty; put(); } else { raf.add(tick); }
		}, { passive: true });
		el.addEventListener('pointerleave', hide);

		function mode() {
			el.classList.toggle('sc-hil--live', mq.matches);
			if (!mq.matches) { hide(); }
		}
		mode();
		if (mq.addEventListener) { mq.addEventListener('change', mode); }
		// The pictures are fetched when the list comes near the screen, so the first one is not an empty box.
		window.upwInView(el, function (inView) { if (inView && mq.matches && !frame) { build(); } }, { rootMargin: '300px' });
	}

	function boot() {
		var els = document.querySelectorAll('.sc-hil[data-hover-list]');
		for (var i = 0; i < els.length; i++) {
			if (els[i].__hil) { continue; }
			els[i].__hil = 1;
			init(els[i]);
		}
	}

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }

	// Editors that insert this element's markup after the page has loaded call every entry (the scan skips what is set up).
	window.fwShortcodeInit = window.fwShortcodeInit || [];
	window.fwShortcodeInit.push(function () { boot(); });
})();
