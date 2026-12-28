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

	// Animated logo (SVG / video / Lottie / Rive). With "wait for the animation", the screen stays until the
	// logo has played once, but never past capMs from the start, so the page is never held by the animation.
	var LG = CFG.logo || null;
	var box = el.querySelector('.upw-pl-logo--anim');
	// A logo reveal (CSS, running since the first paint) always finishes before the logo flies: the screen waits for
	// it, within the same cap.
	var RV = (CFG.reveal && !reduce) ? CFG.reveal : null;
	var animDone = !((LG && LG.wait && box && !reduce) || RV);
	var capMs = Math.max(3000, minMs);
	var pending = false, player = null;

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

	function finish(force) {
		if (done) return;
		if (force !== true && !animDone && Date.now() - startT < capMs) { pending = true; return; }
		done = true;
		if (counterTimer) { clearInterval(counterTimer); }
		applyProg(100);
		var wait = Math.max(0, minMs - (Date.now() - startT));
		setTimeout(function () {
			if (reduce) { el.style.transition = 'none'; } // instant hide, no fade
			flyLogo();
			el.classList.add('is-done');
			document.documentElement.classList.remove('upw-pl-lock');
			// Tell the page the preloader has ended, so elements with an entrance (Light Sweep) can start it now.
			window.upwPreloaderEnded = true;
			try { document.dispatchEvent(new CustomEvent('upw:preloader-done')); } catch (e) {}
			setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, fadeMs + 140);
		}, wait);
	}

	function animEnded() {
		if (animDone) return;
		animDone = true;
		if (pending) { finish(); }
	}
	if (!animDone) {
		setTimeout(function () { animDone = true; if (pending) { finish(); } }, Math.max(0, capMs - (Date.now() - startT)));
	}
	function loadScript(url, cb) {
		var s = document.createElement('script');
		s.src = url; s.async = true;
		s.onload = function () { cb(true); };
		s.onerror = function () { cb(false); };
		(document.head || document.documentElement).appendChild(s);
	}
	function playing() { box.classList.add('is-playing'); }
	function startLogo() {
		if (!LG || !box) { return; }
		var kind = LG.kind;
		if (kind === 'svg') {
			// Plays by itself inside the <img>; its length comes from the settings.
			setTimeout(animEnded, (LG.len || 1.2) * 1000);
			return;
		}
		if (kind === 'video') {
			var v = box.querySelector('video');
			if (!v) { animEnded(); return; }
			player = { pause: function () { try { v.pause(); } catch (e) {} },
				aspect: function () { return v.videoHeight ? v.videoWidth / v.videoHeight : 0; } };
			if (reduce) {
				v.removeAttribute('autoplay'); try { v.pause(); } catch (e) {}
				if (LG.still) { box.classList.add('is-still'); }
				else { v.addEventListener('loadeddata', function () { try { v.currentTime = Math.max(0, v.duration - 0.05); } catch (e) {} playing(); }); }
				animEnded();
				return;
			}
			v.addEventListener('playing', playing);
			if (!v.paused && v.readyState > 2) { playing(); }
			if (LG.loop) {
				var last = 0;
				v.addEventListener('timeupdate', function () { if (v.currentTime < last) { animEnded(); } last = v.currentTime; });
			} else { v.addEventListener('ended', animEnded); }
			v.addEventListener('error', animEnded);
			var pr = v.play && v.play();
			if (pr && pr.catch) { pr.catch(animEnded); }
			return;
		}
		// Lottie / Rive: with a still picture, visitors who ask for less motion never load the player.
		if (reduce && LG.still) { box.classList.add('is-still'); animEnded(); return; }
		// The players (Lottie 168 KB, Rive about 2.4 MB with its WebAssembly) compete with the page's main
		// picture for the network: on phones, slow connections and Save-Data that delays the page's largest
		// paint, so they show the still logo instead. With no still set, the header logo stands in for it.
		var cn = navigator.connection || {};
		var light = (window.matchMedia && window.matchMedia('(max-width: 767px)').matches) || cn.saveData || /(^|-)2g$/.test(cn.effectiveType || '');
		if (light) {
			if (LG.still) { box.classList.add('is-still'); }
			else if (box.parentNode) { box.parentNode.removeChild(box); box = null; }
			animEnded();
			return;
		}
		var src = box.getAttribute('data-src');
		var go = function (ok) {
			if (!ok || done) { animEnded(); return; }
			try { if (kind === 'lottie') { initLottie(src); } else { initRive(src); } } catch (e) { animEnded(); }
		};
		if (kind === 'lottie' && window.lottie) { go(true); }
		else if (kind === 'rive' && window.rive) { go(true); }
		else if (LG.player) { loadScript(LG.player, go); }
		else { animEnded(); }
	}
	function initLottie(src) {
		var a = window.lottie.loadAnimation({ container: box, renderer: 'svg', loop: !!LG.loop && !reduce, autoplay: !reduce, path: src,
			rendererSettings: { preserveAspectRatio: 'xMidYMid meet' } });
		player = { pause: function () { try { a.pause(); } catch (e) {} },
			aspect: function () { var d = a.animationData; return (d && d.h) ? d.w / d.h : 0; } };
		a.addEventListener('DOMLoaded', function () {
			playing();
			if (reduce) { a.goToAndStop(a.totalFrames - 1, true); animEnded(); }
		});
		a.addEventListener(LG.loop ? 'loopComplete' : 'complete', animEnded);
		a.addEventListener('data_failed', animEnded);
	}
	function initRive(src) {
		var R = window.rive;
		try { if (LG.wasm) { R.RuntimeLoader.setWasmUrl(LG.wasm); } } catch (e) {}
		var c = document.createElement('canvas');
		c.className = 'upw-pl-player';
		box.appendChild(c);
		var r = new R.Rive({
			src: src, canvas: c, autoplay: !reduce,
			layout: new R.Layout({ fit: R.Fit.Contain, alignment: R.Alignment.Center }),
			onLoad: function () { try { r.resizeDrawingSurfaceToCanvas(); } catch (e) {} playing(); if (reduce) { animEnded(); } },
			onLoadError: animEnded,
			onStop: animEnded,
			// A looping Rive animation: "once" holds it at the end of its first pass.
			onLoop: function () { if (!LG.loop) { try { r.pause(); } catch (e) {} } animEnded(); }
		});
		player = { pause: function () { try { r.pause(); } catch (e) {} },
			aspect: function () { try { var bb = r.bounds; return (bb && bb.maxY > bb.minY) ? (bb.maxX - bb.minX) / (bb.maxY - bb.minY) : 0; } catch (e) { return 0; } } };
	}
	startLogo();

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
	// The reveal ends when its own CSS animations do (exact, wherever the first paint was); a timer stands in where the
	// browser cannot list them. With no logo set, the header logo copy above gets the reveal: a text logo is split
	// into letters for Letter by letter; a picture (or Draw on text) fades in.
	function watchReveal(n) {
		var list = [];
		try { list = n.getAnimations ? n.getAnimations({ subtree: true }).filter(function (a) { return /^upw-pl-rev/.test(a.animationName || ''); }) : []; } catch (e) {}
		if (list.length && window.Promise) {
			Promise.all(list.map(function (a) { return a.finished; })).then(animEnded, animEnded);
		} else {
			setTimeout(animEnded, RV.len * 1000 + 50);
		}
	}
	function splitLetters(n) {
		var i = 0, walker = document.createTreeWalker(n, NodeFilter.SHOW_TEXT, null), texts = [], t;
		while ((t = walker.nextNode())) { if (t.nodeValue.trim()) { texts.push(t); } }
		texts.forEach(function (tn) {
			var f = document.createDocumentFragment(), chars = Array.from ? Array.from(tn.nodeValue) : tn.nodeValue.split('');
			chars.forEach(function (ch) {
				var sp = document.createElement('span');
				sp.className = 'upw-pl-ch';
				sp.textContent = ch;
				if (ch.trim()) { sp.style.setProperty('--i', i++); }
				f.appendChild(sp);
			});
			tn.parentNode.replaceChild(f, tn);
		});
		n.style.setProperty('--n1', Math.max(1, i - 1));
		return i;
	}
	if (RV) {
		var rvNode = el.querySelector('.upw-pl-logo[data-reveal]');
		if (!rvNode && srcLogo && srcLogo.classList.contains('upw-pl-logo--header')) {
			rvNode = srcLogo;
			var mode = RV.mode;
			if ((mode === 'letters' && (srcLogo.tagName === 'IMG' || !splitLetters(srcLogo))) || mode === 'draw') { mode = 'fade'; }
			if (mode === 'wipe') { srcLogo.setAttribute('data-from', RV.from || 'left'); }
			srcLogo.setAttribute('data-reveal', mode);
		}
		if (rvNode) { watchReveal(rvNode); } else { animEnded(); }
	}

	function flyLogo() {
		if (!target || !srcLogo || !srcLogo.animate || !document.body.animate) return;
		var a = srcLogo.getBoundingClientRect(), b = target.getBoundingClientRect();
		if (a.width < 2 || b.width < 2 || a.height < 2 || b.height < 2) return;
		var dur = (CFG.handoffDur || 0.9) * 1000;
		if (srcLogo.classList.contains('upw-pl-logo--anim')) { flyNode(a, b, dur); return; }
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

	// An animated logo flies itself (a copy would start its animation over): the node is lifted out of the
	// overlay where it stands and moved onto the header logo, holding the frame it has reached. Its drawn part
	// (the box is letterboxed) lands on the header logo's height, centred on it.
	function flyNode(a, b, dur) {
		if (player && LG && LG.loop) { player.pause(); }
		var n = srcLogo, cr = { left: a.left, top: a.top, width: a.width, height: a.height };
		var aspect = (player && player.aspect) ? player.aspect() : 0;
		if (aspect && n.classList.contains('upw-pl-logo--box')) {
			var w = a.width, h = a.width / aspect;
			if (h > a.height) { h = a.height; w = a.height * aspect; }
			cr = { left: a.left + (a.width - w) / 2, top: a.top + (a.height - h) / 2, width: w, height: h };
		}
		var k = b.height / cr.height;
		var tx = b.left + b.width / 2 - a.left - (cr.left + cr.width / 2 - a.left) * k;
		var ty = b.top - a.top - (cr.top - a.top) * k;
		var st = n.style;
		st.position = 'fixed'; st.left = a.left + 'px'; st.top = a.top + 'px'; st.width = a.width + 'px'; st.height = a.height + 'px';
		st.margin = '0'; st.maxWidth = 'none'; st.maxHeight = 'none'; st.zIndex = '2147483647'; st.pointerEvents = 'none';
		st.transformOrigin = '0 0'; st.animation = 'none';
		n.setAttribute('aria-hidden', 'true');
		document.body.appendChild(n);
		var prevVis = target.style.visibility;
		target.style.visibility = 'hidden';
		var anim = n.animate([
			{ transform: 'translate(0,0) scale(1)' },
			{ transform: 'translate(' + tx + 'px,' + ty + 'px) scale(' + k + ')' }
		], { duration: dur, easing: 'cubic-bezier(.7,0,.2,1)', fill: 'forwards' });
		anim.onfinish = function () {
			target.style.visibility = prevVis;
			n.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 160, fill: 'forwards' }).onfinish = function () {
				if (n.parentNode) n.parentNode.removeChild(n);
			};
		};
		fadeMs = Math.max(fadeMs, dur);
	}

	// Public hook: a Custom (code) preloader can call window.upwPreloaderDone() to dismiss early once its
	// own sequence completes (still honours Minimum display). Otherwise the overlay fades on load below.
	window.upwPreloaderDone = function () { finish(true); };

	if (document.readyState === 'complete') { finish(); }
	else { window.addEventListener('load', finish); }
	setTimeout(function () { finish(true); }, 8000); // safety net
})();
