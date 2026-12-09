/**
 * Animation Engine — Preloader runtime.
 * Removes the overlay printed at wp_body_open once the page has loaded (after a minimum display
 * time), unlocking scroll and fading/sliding it out. Animates the counter style toward 100%.
 */
(function () {
	'use strict';
	if (typeof window === 'undefined' || typeof document === 'undefined') return;
	var el = document.querySelector('.upw-preloader');
	if (!el) return;

	var CFG = window.upwPreloaderCfg || {};
	var minMs = (CFG.minDisplay || 0) * 1000;
	var fadeMs = (CFG.fadeOut || 0.5) * 1000;
	// prefers-reduced-motion: snap the overlay away instead of fading it (CSS already stops the spinner
	// keyframes; the overlay fade is the remaining motion).
	var reduce = (window.upwReduceMotion ? window.upwReduceMotion() : (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches));
	if (reduce) { fadeMs = 0; }
	var startT = Date.now();
	var done = false;

	// Determinate progress drives the Counter number and/or the Progress ring.
	var numEl = el.querySelector('.upw-pl-num');
	var ringEl = el.querySelector('.upw-pl-ring');
	var counterTimer = null, pct = 0;
	function applyProg(v) {
		if (numEl) { numEl.textContent = v; }
		if (ringEl) { ringEl.style.setProperty('--pl-prog', v); }
	}
	if (numEl || ringEl) {
		counterTimer = setInterval(function () {
			pct += Math.max(0.6, (90 - pct) * 0.06);
			if (pct > 90) pct = 90;
			applyProg(Math.round(pct));
		}, 60);
	}

	function finish() {
		if (done) return;
		done = true;
		if (counterTimer) { clearInterval(counterTimer); }
		applyProg(100);
		var wait = Math.max(0, minMs - (Date.now() - startT));
		setTimeout(function () {
			if (reduce) { el.style.transition = 'none'; } // instant hide, no fade
			flyLogo();
			el.classList.add('is-done');
			document.documentElement.classList.remove('upw-pl-lock');
			setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, fadeMs + 140);
		}, wait);
	}

	// Logo handoff (roadmap 12a): the loader's logo flies to the header logo and lands exactly on it
	// while the overlay fades, then the real header logo takes over. Skipped for reduced motion, the
	// Custom style, or when no visible header logo is found (the overlay then just fades as before).
	var SEL = ['header img.site-logo', '.site-header img.site-logo', 'header .custom-logo',
		'header .site-logo__mark', 'header .site-title-text', 'header .navbar-brand img', 'header .navbar-brand'];
	function visible(n) {
		if (!n) return false;
		var r = n.getBoundingClientRect(), cs = getComputedStyle(n);
		return r.width > 2 && r.height > 2 && r.bottom > 0 && r.top < innerHeight && cs.display !== 'none' && cs.visibility !== 'hidden';
	}
	function findTarget() {
		var list = CFG.handoffTo ? [CFG.handoffTo] : SEL;
		for (var i = 0; i < list.length; i++) {
			var nodes;
			try { nodes = document.querySelectorAll(list[i]); } catch (e) { continue; }
			for (var j = 0; j < nodes.length; j++) {
				if (!el.contains(nodes[j]) && visible(nodes[j])) return nodes[j];
			}
		}
		return null;
	}
	var target = (CFG.handoff && !reduce) ? findTarget() : null;
	// A copy of a header node that keeps its look outside the header (header CSS no longer matches it).
	var PROPS = ['fontFamily', 'fontSize', 'fontWeight', 'fontStyle', 'letterSpacing', 'lineHeight', 'color',
		'textTransform', 'whiteSpace', 'display', 'alignItems', 'gap', 'fill', 'width', 'height'];
	function styledClone(n) {
		var c = n.cloneNode(true), src = [n].concat([].slice.call(n.querySelectorAll('*'))),
			dst = [c].concat([].slice.call(c.querySelectorAll('*')));
		for (var i = 0; i < src.length && i < dst.length; i++) {
			var cs = getComputedStyle(src[i]);
			for (var p = 0; p < PROPS.length; p++) { dst[i].style[PROPS[p]] = cs[PROPS[p]]; }
			dst[i].style.margin = '0';
			dst[i].style.whiteSpace = 'nowrap';
		}
		c.removeAttribute('id');
		return c;
	}
	var srcLogo = el.querySelector('.upw-pl-logo');
	// No loader logo set: show the header logo itself (image or text) on the loading screen, larger.
	if (target && !srcLogo) {
		var tb = target.getBoundingClientRect();
		srcLogo = styledClone(target);
		srcLogo.classList.add('upw-pl-logo', 'upw-pl-logo--header');
		srcLogo.setAttribute('aria-hidden', 'true');
		srcLogo.style.zoom = String(Math.max(1, Math.min(2.5, 64 / Math.max(1, tb.height))));
		srcLogo.style.maxWidth = 'none';
		srcLogo.style.maxHeight = 'none';
		var c = el.querySelector('.upw-pl-center');
		if (c) { c.insertBefore(srcLogo, c.firstChild); }
	}
	function flyLogo() {
		if (!target || !srcLogo || !srcLogo.animate || !document.body.animate) return;
		var a = srcLogo.getBoundingClientRect(), b = target.getBoundingClientRect();
		if (a.width < 2 || b.width < 2 || a.height < 2 || b.height < 2) return;
		var dur = (CFG.handoffDur || 0.9) * 1000;
		// The flying copy is built at the header logo's own size and place, then scaled and moved so it
		// starts exactly over the loader logo: the animation runs back to identity, so it lands pixel-true.
		var fly;
		if (srcLogo.tagName === 'IMG' && !srcLogo.classList.contains('upw-pl-logo--header')) {
			fly = document.createElement('img');
			fly.src = srcLogo.currentSrc || srcLogo.src;
			fly.alt = '';
			fly.style.objectFit = 'contain';
		} else {
			fly = styledClone(target);
		}
		fly.className = 'upw-pl-fly';
		fly.setAttribute('aria-hidden', 'true');
		fly.style.position = 'fixed';
		fly.style.zIndex = '2147483647';
		fly.style.pointerEvents = 'none';
		fly.style.transformOrigin = '0 0';
		fly.style.left = b.left + 'px';
		fly.style.top = b.top + 'px';
		fly.style.width = b.width + 'px';
		fly.style.height = b.height + 'px';
		fly.style.maxWidth = 'none';
		fly.style.maxHeight = 'none';
		fly.style.boxSizing = 'border-box';
		document.body.appendChild(fly);
		srcLogo.style.visibility = 'hidden';
		var prevVis = target.style.visibility;
		target.style.visibility = 'hidden';
		var k = a.height / b.height; // one uniform scale, so a wordmark is never squashed
		var tx = a.left + a.width / 2 - b.width * k / 2 - b.left, ty = a.top - b.top;
		var anim = fly.animate([
			{ transform: 'translate(' + tx + 'px,' + ty + 'px) scale(' + k + ')' },
			{ transform: 'translate(0,0) scale(1)' }
		], { duration: dur, easing: 'cubic-bezier(.7,0,.2,1)', fill: 'forwards' });
		anim.onfinish = function () {
			target.style.visibility = prevVis;
			fly.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 160, fill: 'forwards' }).onfinish = function () {
				if (fly.parentNode) fly.parentNode.removeChild(fly);
			};
		};
		// Keep the overlay around until the logo has landed.
		fadeMs = Math.max(fadeMs, dur);
	}

	// Public hook: a Custom (code) preloader can call window.upwPreloaderDone() to dismiss early once its
	// own sequence completes (still honours Minimum display). Otherwise the overlay fades on load below.
	window.upwPreloaderDone = finish;

	if (document.readyState === 'complete') { finish(); }
	else { window.addEventListener('load', finish); }
	setTimeout(finish, 8000); // safety net
})();
