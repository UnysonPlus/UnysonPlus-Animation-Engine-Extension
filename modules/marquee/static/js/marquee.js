/**
 * UnysonPlus — Marquee runtime.
 *
 * Seamless ticker for any element's content, driven by the engine's shared frame loop (window.upwAnimRaf) so
 * pause-on-hover, drag-with-momentum and scroll-reactive speed all work uniformly.
 *
 *  - Straight mode: the content is cloned into a doubled track; the track is translated by JS
 *    (modulo one fill), seamless for short text or long strips. Skew / tilt / bend (3D) ride on a
 *    warp wrapper; Wave bobs the units.
 *  - Curved mode (Curve ≠ 0, horizontal, text content): the TEXT is rendered on an SVG arc path —
 *    a real curve — and scrolled by animating the textPath startOffset (modulo one repeat).
 *
 * Guards: reduced motion + disable-on-mobile leave the content static, unclipped.
 */
(function () {
  'use strict';
  if (typeof window === 'undefined' || typeof document === 'undefined') return;

  var cfg = window.upwMarqueeCfg || {};
  var SVGNS = 'http://www.w3.org/2000/svg', XLINK = 'http://www.w3.org/1999/xlink', uid = 0;
  function ready(fn) { document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn); }
  function num(el, a, d) { var v = parseFloat(el.getAttribute(a)); return isNaN(v) ? d : v; }
  function now() { return (window.performance && performance.now) ? performance.now() : Date.now(); }

  // Pause / Play icons for the accessible control (defined at module top so build()/addControl —
  // which can run synchronously via ready() for a footer-loaded script — never see them undefined).
  var MQ_PAUSE_SVG = '<svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"></rect><rect x="14" y="5" width="4" height="14" rx="1"></rect></svg>';
  var MQ_PLAY_SVG  = '<svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"></path></svg>';

  ready(function () {
    var REDUCE = cfg.reducedMotion && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var disableMobile = cfg.disableMobile && window.innerWidth < 768;
    var els = Array.prototype.slice.call(document.querySelectorAll('.sc-marquee'));
    if (!els.length || REDUCE || disableMobile) return;

    var SPEED = { slow: 40, normal: 80, fast: 140 };
    function dirOf(c) { if (/sc-marquee--right/.test(c)) return 'right'; if (/sc-marquee--up/.test(c)) return 'up'; if (/sc-marquee--down/.test(c)) return 'down'; return 'left'; }

    var items = [];
    els.forEach(function (el) { var m = build(el); if (m) items.push(m); });
    if (!items.length) return;

    // Global scroll velocity → a decaying boost for scroll-reactive marquees.
    var lastY = window.scrollY || window.pageYOffset || 0, boost = 0;
    window.addEventListener('scroll', function () {
      var y = window.scrollY || window.pageYOffset || 0;
      boost = Math.min(8, boost + Math.abs(y - lastY) * 0.06); lastY = y;
    }, { passive: true });

    // The shared loop (static/js/upw-raf.js) pauses itself while the tab is hidden; dt is capped, so it never jumps.
    var last = 0;

    function tick(t) {
      var dt = last ? Math.min(0.05, (t - last) / 1000) : 0.016; last = t;
      boost *= 0.92;
      for (var i = 0; i < items.length; i++) {
        var m = items[i];
        if (m.dragging) { m.apply(); continue; }
        if ((m.paused || m.userPaused) && !m.momentum) continue;
        if (m.momentum) {
          m.offset += m.momentum * dt; m.momentum *= 0.94;
          if (Math.abs(m.momentum) < 3) m.momentum = 0;
        } else {
          m.offset += m.pxs * (1 + (m.scrollReactive ? boost : 0)) * dt;
        }
        m.apply();
      }
    }
    window.upwAnimRaf.add(tick);

    function build(el) {
      if (el.__mq) return null; el.__mq = true;
      var unitHTML = el.innerHTML.trim(); if (!unitHTML) return null;
      var dir = dirOf(el.className), vertical = dir === 'up' || dir === 'down', reverse = dir === 'right' || dir === 'down';
      var gap = num(el, 'data-mq-gap', 40), sep = el.getAttribute('data-mq-sep') || '';
      var pause = el.getAttribute('data-mq-pause') !== '0', fade = el.getAttribute('data-mq-fade') === '1';
      var cspeed = num(el, 'data-mq-cspeed', 0), pxs = cspeed > 0 ? cspeed : (SPEED[el.getAttribute('data-mq-speed')] || SPEED.normal);
      var curve = num(el, 'data-mq-curve', 0);
      var m = { el: el, offset: 0, pxs: pxs, reverse: reverse, vertical: vertical, paused: false, userPaused: false, dragging: false, momentum: 0,
                scrollReactive: el.getAttribute('data-mq-scrollreact') === '1', apply: function () {} };
      el.classList.add('sc-mq-live');

      var text = (el.textContent || '').replace(/\s+/g, ' ').trim();
      if (curve !== 0 && !vertical && text) buildCurved(m, el, text, sep, curve, fade);
      else buildStraight(m, el, unitHTML, vertical, gap, sep, fade);

      if (pause) { el.addEventListener('mouseenter', function () { m.paused = true; }); el.addEventListener('mouseleave', function () { m.paused = false; }); }
      if (el.getAttribute('data-mq-drag') === '1') setupDrag(m, el, vertical);
      if (el.getAttribute('data-mq-controls') === '1') addControl(m, el);
      return m;
    }

    // Accessible Pause / Play control (WCAG 2.2.2 "Pause, Stop, Hide" for auto-motion). A real
    // button so it's keyboard-focusable; its own userPaused flag is independent of hover-pause.
    // (MQ_PAUSE_SVG / MQ_PLAY_SVG are defined at module top — see the note there.)
    function addControl(m, el) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'sc-mq-ctrl';
      btn.setAttribute('aria-label', 'Pause');
      btn.setAttribute('aria-pressed', 'false');
      btn.innerHTML = MQ_PAUSE_SVG;
      btn.addEventListener('click', function () {
        m.userPaused = !m.userPaused;
        btn.setAttribute('aria-pressed', m.userPaused ? 'true' : 'false');
        btn.setAttribute('aria-label', m.userPaused ? 'Play' : 'Pause');
        btn.classList.toggle('is-paused', m.userPaused);
        btn.innerHTML = m.userPaused ? MQ_PLAY_SVG : MQ_PAUSE_SVG;
      });
      // The button sits in the marquee's corner, so the marquee must be its containing block. Only an
      // unpositioned marquee is changed: one placed absolute, fixed or sticky already is one.
      if (getComputedStyle(el).position === 'static') { el.style.position = 'relative'; }
      el.appendChild(btn);
    }

    function buildStraight(m, el, unitHTML, vertical, gap, sep, fade) {
      var track = document.createElement('div'); track.className = 'sc-mq-track' + (vertical ? ' is-vertical' : '');
      var edge = vertical ? 'marginBottom' : 'marginRight';
      function addUnit() {
        var u = document.createElement('div'); u.className = 'sc-mq-unit'; u.style[edge] = gap + 'px'; u.innerHTML = unitHTML; track.appendChild(u);
        if (sep) { var s = document.createElement('div'); s.className = 'sc-mq-sep'; s.style[edge] = gap + 'px'; s.textContent = sep; track.appendChild(s); }
      }
      var warp = document.createElement('div'); warp.className = 'sc-mq-warp' + (vertical ? ' is-vertical' : ''); warp.appendChild(track);
      el.innerHTML = ''; el.appendChild(warp);
      var span = Math.max(1, vertical ? el.clientHeight : el.clientWidth);
      var size = function () { return vertical ? track.scrollHeight : track.scrollWidth; }, g = 0;
      // Fill the track with as many copies of the content as it takes to cover the container.
      //
      // This used to be `do { addUnit(); } while (size() < span)` - append a copy, measure, repeat.
      // Each measurement follows an append, and a geometry read that follows a DOM write forces the
      // browser to lay the whole page out again before it can answer, so a strip needing twenty
      // copies cost twenty full layouts. Measured on a real page under 4x CPU throttling that was
      // 7.7ms for two marquees, out of a 57ms total forced-layout budget for the entire page.
      //
      // Instead: append one copy, measure once, work out arithmetically how many more are needed,
      // append those without measuring, then measure once to confirm. Three layouts instead of N.
      // The trailing loop is the safety net for content whose copies are not all the same size (an
      // image that has not loaded yet, say) and normally runs zero times.
      addUnit(); g++;
      var one = size();
      if (one > 0) {
        var want = Math.min(80, Math.ceil(span / one));
        while (g < want) { addUnit(); g++; }
      }
      while (size() < span && g < 80) { addUnit(); g++; }
      var fill = size(), pass = track.children.length;
      for (var i = 0; i < pass; i++) { var _cl = track.children[i].cloneNode(true); _cl.setAttribute('aria-hidden', 'true'); track.appendChild(_cl); } // seamless-loop duplicate: hide from SR so text isn't announced twice
      // Start any <video> we rebuilt/cloned into the track (a reel/clip card): the theme's bg-video play() JS
      // doesn't re-run on our nodes, so they'd sit paused. They're muted, so autoplay is allowed.
      Array.prototype.forEach.call(track.querySelectorAll('video'), function (v) {
        try { v.muted = true; v.setAttribute('playsinline', ''); var pr = v.play(); if (pr && pr.catch) { pr.catch(function () {}); } } catch (e) { /* ignore */ }
      });
      m.apply = function () {
        var pos = ((m.offset % fill) + fill) % fill, v = m.reverse ? (pos - fill) : -pos;
        track.style.transform = (vertical ? 'translateY(' : 'translateX(') + v.toFixed(1) + 'px)';
      };
      applyWarp(el, warp, false);
      var wave = num(el, 'data-mq-wave', 0);
      if (wave > 0) {
        var amp = (wave / 100 * 16).toFixed(1), us = track.querySelectorAll('.sc-mq-unit'), bd = 2.2;
        Array.prototype.forEach.call(us, function (u, i) { u.style.setProperty('--mq-amp', amp + 'px'); u.style.animation = 'sc-mq-bob ' + bd + 's ease-in-out infinite'; u.style.animationDelay = (-(i) * (bd / 10)).toFixed(2) + 's'; });
      }
      if (fade) { var gr = 'linear-gradient(' + (vertical ? '180deg' : '90deg') + ',transparent,#000 8%,#000 92%,transparent)'; el.style.webkitMaskImage = gr; el.style.maskImage = gr; }
    }

    function buildCurved(m, el, text, sep, curve, fade) {
      var cs = getComputedStyle(el);
      var fs = parseFloat(cs.fontSize) || 32, W = el.clientWidth || 600;
      var peak = curve / 100 * (W * 0.32);            // sagitta — scaled off the WIDTH so the arc is round
      var absP = Math.abs(peak), up = peak >= 0;
      var H = Math.ceil(absP + fs * 1.7 + 16);        // vertical room for the arc + the text
      var y0 = up ? (H - fs * 0.9) : (fs * 0.9);       // chord baseline (bottom for an up-curve, top for down)
      var s = Math.max(1, absP), R = (W * W / 4 + s * s) / (2 * s); // circle radius for chord W, sagitta s
      var id = 'mqpath' + (++uid);
      var svg = document.createElementNS(SVGNS, 'svg');
      svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H); svg.setAttribute('width', W); svg.setAttribute('height', H);
      svg.setAttribute('preserveAspectRatio', 'none'); svg.setAttribute('class', 'sc-mq-svg');
      el.style.minHeight = H + 'px';                   // give the container room for the taller arc
      var defs = document.createElementNS(SVGNS, 'defs'), path = document.createElementNS(SVGNS, 'path');
      path.setAttribute('id', id); path.setAttribute('fill', 'none');
      path.setAttribute('d', 'M 0 ' + y0.toFixed(1) + ' A ' + R.toFixed(2) + ' ' + R.toFixed(2) + ' 0 0 ' + (up ? 1 : 0) + ' ' + W + ' ' + y0.toFixed(1));
      defs.appendChild(path); svg.appendChild(defs);
      var t = document.createElementNS(SVGNS, 'text');
      t.setAttribute('fill', cs.color); t.setAttribute('font-family', cs.fontFamily);
      t.setAttribute('font-size', parseFloat(cs.fontSize)); t.setAttribute('font-weight', cs.fontWeight);
      t.setAttribute('dominant-baseline', 'middle'); t.setAttribute('letter-spacing', cs.letterSpacing === 'normal' ? '0' : cs.letterSpacing);
      if (el.classList.contains('sc-mq--outline')) { t.setAttribute('fill', 'none'); t.setAttribute('stroke', cs.color); t.setAttribute('stroke-width', '1'); }
      var tp = document.createElementNS(SVGNS, 'textPath');
      tp.setAttributeNS(XLINK, 'href', '#' + id); tp.setAttribute('href', '#' + id);
      var unit = text + ' ' + (sep ? sep + ' ' : '');
      tp.textContent = unit; t.appendChild(tp); svg.appendChild(t);
      el.innerHTML = ''; el.appendChild(svg);
      var unitLen = (tp.getComputedTextLength && tp.getComputedTextLength()) || (W * 0.5);
      var pathLen = (path.getTotalLength && path.getTotalLength()) || W;
      var reps = Math.ceil((pathLen + unitLen) / unitLen) + 1, full = '';
      for (var i = 0; i < reps; i++) full += unit;
      tp.textContent = full;
      m.apply = function () {
        var pos = ((m.offset % unitLen) + unitLen) % unitLen, so = m.reverse ? (pos - unitLen) : -pos;
        tp.setAttribute('startOffset', so.toFixed(1));
      };
      applyWarp(el, svg, true); // skew/tilt only — the arc IS the curve
      if (fade) { var gr = 'linear-gradient(90deg,transparent,#000 8%,#000 92%,transparent)'; el.style.webkitMaskImage = gr; el.style.maskImage = gr; }
    }

    function applyWarp(el, target, noBend) {
      var tf = [], tilt = num(el, 'data-mq-tilt', 0), sh = num(el, 'data-mq-skewh', 0), sv = num(el, 'data-mq-skewv', 0), bend = num(el, 'data-mq-bend', 0);
      if (tilt) tf.push('rotate(' + (tilt / 100 * 18).toFixed(2) + 'deg)');
      if (sh) tf.push('skewX(' + (sh / 100 * 25).toFixed(2) + 'deg)');
      if (sv) tf.push('skewY(' + (sv / 100 * 25).toFixed(2) + 'deg)');
      if (!noBend && bend) { el.style.perspective = '700px'; tf.push('rotateX(' + (bend / 100 * 45).toFixed(2) + 'deg)'); }
      if (tf.length) target.style.transform = tf.join(' ');
    }

    function setupDrag(m, el, vertical) {
      el.classList.add('sc-mq-grab');
      var startPos = 0, startOff = 0, lastPos = 0, lastT = 0, vel = 0;
      el.addEventListener('pointerdown', function (e) {
        m.dragging = true; m.momentum = 0; el.classList.add('sc-mq-grabbing');
        startPos = vertical ? e.clientY : e.clientX; startOff = m.offset; lastPos = startPos; lastT = now(); vel = 0;
        if (e.pointerId != null && el.setPointerCapture) { try { el.setPointerCapture(e.pointerId); } catch (x) {} }
      });
      window.addEventListener('pointermove', function (e) {
        if (!m.dragging) return;
        var p = vertical ? e.clientY : e.clientX;
        m.offset = startOff - (p - startPos);
        var nt = now(), d = nt - lastT;
        if (d > 0) { vel = -(p - lastPos) / d * 1000; lastPos = p; lastT = nt; }
      }, { passive: true });
      function end() { if (!m.dragging) return; m.dragging = false; el.classList.remove('sc-mq-grabbing'); m.momentum = Math.max(-2500, Math.min(2500, vel)); }
      window.addEventListener('pointerup', end); window.addEventListener('pointercancel', end);
    }
  });
})();
