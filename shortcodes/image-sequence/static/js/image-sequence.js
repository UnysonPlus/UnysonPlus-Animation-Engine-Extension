/**
 * UnysonPlus — Image Sequence scrubbing.
 *
 * Draws a frame from a preloaded sequence to a <canvas> based on scroll position. "pin" mode
 * sticks the canvas full-screen (position:sticky over a tall wrapper) and advances the frames as
 * you scroll through it; "inview" mode advances as the element passes the viewport. Frames are
 * drawn with cover/contain fit. Reduced motion → a single static frame, no scrubbing.
 *
 * Loading is gradual: the picture needed now first, then (once the element is near the screen) every 16th,
 * 8th, 4th … so scrubbing works early. Pictures stay compressed in memory and only the ones around the
 * current frame are decoded, ahead of time and off the main thread. A second, lighter set can serve phones.
 * "Smooth" (scroll modes) eases to the scroll position and blends the two neighbouring pictures.
 *
 * Rides the shared frame scheduler (window.upwAnimRaf) and reads scroll position through the shared
 * window.upwScrollProgress helper, so it stays in lockstep with smooth scroll and the other scroll
 * effects; it only redraws when the scroll position actually changed. Falls back to a passive scroll
 * listener + local math if the shared util isn't present.
 */
(function () {
  'use strict';
  if (typeof window === 'undefined' || typeof document === 'undefined') return;
  var cfg = window.upwSeqCfg || {};
  function ready(fn) { document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn); }
  function clamp(v, a, b) { return v < a ? a : (v > b ? b : v); }

  function run() {
    var REDUCE = cfg.reducedMotion !== false && (typeof window.upwReduceMotion === 'function'
      ? window.upwReduceMotion()
      : (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches));
    var seqs = Array.prototype.slice.call(document.querySelectorAll('.sc-seq'));
    if (!seqs.length) return;
    seqs.forEach(setup);

    function setup(el) {
      if (el.__seq) return; el.__seq = true;
      var frames; try {
        var small = el.getAttribute('data-seq-phone'); // a lighter set of the same sequence, for phones
        frames = JSON.parse((small && window.matchMedia && window.matchMedia('(max-width: 767px)').matches ? small : el.getAttribute('data-seq-frames')) || '[]');
      } catch (e) { frames = []; }
      if (!frames.length) return;
      var mode = el.getAttribute('data-seq-mode') || 'pin';
      var fit = el.getAttribute('data-seq-fit') || 'cover';
      var reverse = el.getAttribute('data-seq-dir') === 'reverse';
      var canvas = el.querySelector('.sc-seq__canvas'); if (!canvas) return;
      var ctx = canvas.getContext('2d');
      var host = mode === 'pin' ? (el.querySelector('.sc-seq__pin') || el) : el;
      var n = frames.length, smooth = el.getAttribute('data-seq-smooth') === 'yes' && (mode === 'pin' || mode === 'inview');
      var round = mode === 'auto' || (mode === 'drag' && el.getAttribute('data-seq-wrap') !== 'no'); // the last picture is next to the first
      var still = REDUCE && mode !== 'drag', stillAt = el.getAttribute('data-seq-still');
      var want = 0, shown = '', cw = 0, ch = 0, dpr = Math.min(2, window.devicePixelRatio || 1);

      /* --- pictures: raw[i] = downloaded, still compressed; pic[i] = ready to draw --- */
      var AHEAD = 14, raw = {}, pic = {}, busy = {}, asked = {}, centre = -1;
      var canDecode = typeof window.createImageBitmap === 'function' && typeof window.fetch === 'function';
      function sameOrigin(src) { try { return new URL(src, location.href).origin === location.origin; } catch (e) { return false; } }
      function gap(i) { var d = Math.abs(i - centre); return round ? Math.min(d, n - d) : d; }
      function nearest(set, i) { for (var d = 0; d < n; d++) { var a = i - d, b = i + d; if (round) { a = (a + n) % n; b = b % n; } if (set[a]) return a; if (set[b]) return b; } return -1; }
      function arrived(i, p) { busy[i] = 0; pic[i] = p; tidy(); paint(); }
      function plain(i, done) { // <img>: another site's pictures, or a browser without createImageBitmap
        var im = new Image(); im.decoding = 'async';
        im.onload = function () { arrived(i, im); if (done) done(); };
        im.onerror = function () { busy[i] = 0; if (done) done(); };
        im.src = frames[i];
      }
      function decode(i) {
        if (!raw[i] || pic[i] || busy[i]) return;
        busy[i] = 1;
        window.createImageBitmap(raw[i]).then(function (b) { arrived(i, b); }, function () { raw[i] = null; plain(i); });
      }
      function load(i, done) {
        if (!canDecode || !sameOrigin(frames[i])) { plain(i, done); return; }
        window.fetch(frames[i]).then(function (r) { if (!r.ok) throw r.status; return r.blob(); }).then(function (b) {
          raw[i] = b;
          if (gap(i) <= AHEAD || nearest(pic, centre) < 0) { decode(i); }
          done();
        }).catch(function () { plain(i, done); });
      }
      // Decode around the current picture, let go of the far ones (always keeping something to show).
      function focus(i) {
        if (i === centre) return;
        centre = i;
        var any = false;
        for (var d = 0; d <= AHEAD; d++) { [i + d, i - d].forEach(function (k) { if (round) { k = (k + n) % n; } if (raw[k] || pic[k]) { any = true; decode(k); } }); }
        if (!any) { var r = nearest(raw, i); if (r >= 0) decode(r); }
        tidy();
      }
      function tidy() {
        var keep = nearest(pic, centre);
        for (var k in pic) { if (pic[k] && pic[k].close && +k !== keep && gap(+k) > AHEAD + 4) { pic[k].close(); delete pic[k]; } }
      }
      function loadAll(first) {
        var order = [];
        function add(i) { if (i >= 0 && i < n && !asked[i]) { asked[i] = 1; order.push(i); } }
        add(first);
        function next() { if (order.length) { load(order.shift(), next); } }
        next();
        if (still) return; // one picture is all a visitor who asked for less motion needs
        function rest() { add(n - 1); [16, 8, 4, 2, 1].forEach(function (s) { for (var i = 0; i < n; i += s) add(i); }); for (var k = 0; k < 6; k++) next(); }
        if ('IntersectionObserver' in window) {
          var io = new IntersectionObserver(function (en) { if (en.some(function (e) { return e.isIntersecting; })) { io.disconnect(); rest(); } }, { rootMargin: '200% 0px' });
          io.observe(el);
        } else { rest(); }
      }

      function resize() {
        var w = Math.max(1, host.clientWidth || host.getBoundingClientRect().width), h = Math.max(1, host.clientHeight || host.getBoundingClientRect().height);
        if (w === cw && h === ch) return;
        cw = w; ch = h; shown = '';
        canvas.width = Math.round(cw * dpr); canvas.height = Math.round(ch * dpr);
        canvas.style.width = cw + 'px'; canvas.style.height = ch + 'px';
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      }

      function put(im) {
        var iw = im.naturalWidth || im.width, ih = im.naturalHeight || im.height;
        if (!iw || !ih) return;
        var s = fit === 'contain' ? Math.min(cw / iw, ch / ih) : Math.max(cw / iw, ch / ih);
        var w = iw * s, h = ih * s;
        ctx.drawImage(im, (cw - w) / 2, (ch - h) / 2, w, h);
      }
      // Draws the wanted position: a whole number = that picture, anything between = the two blended.
      function paint() {
        var i = Math.floor(want), f = Math.round((want - i) * 20) / 20;
        if (f === 1) { i++; f = 0; }
        if (!pic[i] || (f && !pic[i + 1])) { i = nearest(pic, Math.min(n - 1, Math.round(want))); f = 0; if (i < 0) return; }
        var key = i + ':' + f;
        if (key === shown) return;
        shown = key;
        ctx.clearRect(0, 0, cw, ch);
        ctx.globalAlpha = 1 - f; put(pic[i]);
        if (f) { ctx.globalCompositeOperation = 'lighter'; ctx.globalAlpha = f; put(pic[i + 1]); ctx.globalCompositeOperation = 'source-over'; } // adds up to exactly one picture, see-through parts included
        ctx.globalAlpha = 1;
      }
      function draw(p) { want = clamp(p, 0, n - 1); focus(Math.round(want)); paint(); }

      function progress() {
        if (typeof window.upwScrollProgress === 'function') {
          return mode === 'pin'
            ? window.upwScrollProgress(el, { pin: true, stageH: window.innerHeight || 1, align: 'top' })
            : window.upwScrollProgress(host, {});
        }
        var vh = window.innerHeight || 1;
        if (mode === 'pin') { var r = el.getBoundingClientRect(), dist = r.height - vh; return dist <= 0 ? 0 : clamp(-r.top / dist, 0, 1); }
        var r2 = host.getBoundingClientRect(); return clamp((vh - r2.top) / (vh + r2.height), 0, 1);
      }
      // Autoplay + Drag to turn: driven by time or by the pointer instead of the scroll.
      function playOrDrag() {
        var pos = 0, seen = true, cur = 0;
        function go(i) { cur = i; draw(i); }
        if (still) return; // a still frame; Drag to turn stays usable (it moves only on request)
        if ('IntersectionObserver' in window) { new IntersectionObserver(function (en) { seen = en[0].isIntersecting; }).observe(el); }
        if (mode === 'auto') {
          var fps = parseFloat(el.getAttribute('data-seq-fps')) || 24, ping = el.getAttribute('data-seq-loop') === 'pingpong', t = 0, last = 0;
          (function tick(now) {
            var dt = last ? Math.min(100, now - last) : 0; last = now;
            if (seen && !document.hidden) {
              t += dt * fps / 1000;
              var k = Math.floor(t), i;
              if (ping && n > 1) { var c = k % (2 * n - 2); i = c < n ? c : 2 * n - 2 - c; } else { i = k % n; }
              if (reverse) { i = n - 1 - i; }
              if (i !== cur) { go(i); }
            }
            requestAnimationFrame(tick);
          })(0);
          return;
        }
        // Drag to turn: one full drag across the element = one pass through the frames, with a little
        // momentum after letting go; arrow keys step a frame (Shift: ten).
        var wrap = el.getAttribute('data-seq-wrap') !== 'no', down = false, x0 = 0, p0 = 0, vel = 0, lastX = 0, lastT = 0, coast = false;
        function setPos(p) {
          pos = wrap ? ((p % n) + n) % n : clamp(p, 0, n - 1);
          var i = Math.round(pos) % n; if (reverse) { i = n - 1 - i; }
          if (i !== cur) { go(i); }
        }
        el.addEventListener('pointerdown', function (e) {
          down = true; coast = false; x0 = lastX = e.clientX; p0 = pos; vel = 0; lastT = performance.now();
          el.classList.add('is-dragging');
          try { el.setPointerCapture(e.pointerId); } catch (er) {}
        });
        el.addEventListener('pointermove', function (e) {
          if (!down) return;
          var now = performance.now(), per = n / Math.max(1, cw);
          setPos(p0 - (e.clientX - x0) * per);
          if (now > lastT) { vel = -(e.clientX - lastX) * per / (now - lastT) * 16; }
          lastX = e.clientX; lastT = now;
        });
        function up() {
          if (!down) return;
          down = false; el.classList.remove('is-dragging');
          if (REDUCE || Math.abs(vel) < 0.05) return;
          coast = true;
          (function glide() {
            if (!coast) return;
            vel *= 0.92; setPos(pos + vel);
            if (Math.abs(vel) > 0.02) { requestAnimationFrame(glide); } else { coast = false; }
          })();
        }
        el.addEventListener('pointerup', up); el.addEventListener('pointercancel', up);
        el.addEventListener('keydown', function (e) {
          var step = e.shiftKey ? 10 : 1;
          if (e.key === 'ArrowRight') { coast = false; setPos(pos + step); e.preventDefault(); }
          else if (e.key === 'ArrowLeft') { coast = false; setPos(pos - step); e.preventDefault(); }
          else if (e.key === 'Home') { coast = false; setPos(0); e.preventDefault(); }
          else if (e.key === 'End') { coast = false; setPos(n - 1); e.preventDefault(); }
        });
      }

      function indexFor() { var i = Math.round(progress() * (n - 1)); return reverse ? (n - 1 - i) : i; }
      function startAt() {
        if (still && stillAt) { var i = stillAt === 'last' ? n - 1 : (stillAt === 'middle' ? Math.floor((n - 1) / 2) : 0); return reverse ? n - 1 - i : i; }
        return mode === 'auto' || mode === 'drag' ? 0 : indexFor();
      }

      var lastY = -1, pos = startAt(), goal = pos, lastT = 0;
      resize();
      draw(pos);
      loadAll(pos);
      window.addEventListener('resize', function () { resize(); lastY = -1; paint(); }, { passive: true });
      if (mode === 'auto' || mode === 'drag') { playOrDrag(); return; }
      if (still) return; // static frame only

      // Ride the shared frame scheduler — redraw only when the scroll position changed (cheap when
      // idle, frame-synced with smooth scroll). The scheduler is this script's dependency.
      function frame(now) {
        var y = window.upwAnimRaf.scrollY, dt = Math.min(50, now - lastT || 16);
        lastT = now;
        if (y !== lastY) { lastY = y; goal = indexFor(); }
        if (pos === goal) return;
        pos = smooth ? pos + (goal - pos) * (1 - Math.exp(-dt / 130)) : goal;
        if (Math.abs(goal - pos) < 0.04) { pos = goal; } // rest on a whole picture
        draw(pos);
      }
      window.upwAnimRaf.add(frame);
    }
  }
  ready(run);

  /* Re-init hook for surfaces that insert this element's markup after page load (the
     block editor's preview, the Elementor editor's re-renders): they call every
     window.fwShortcodeInit entry. The scan skips elements it has already set up, so
     repeated calls are safe. */
  window.fwShortcodeInit = window.fwShortcodeInit || [];
  window.fwShortcodeInit.push( function () { run(); } );
})();
