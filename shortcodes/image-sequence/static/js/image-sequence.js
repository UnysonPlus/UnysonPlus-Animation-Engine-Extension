/**
 * UnysonPlus — Image Sequence scrubbing.
 *
 * Draws a frame from a preloaded sequence to a <canvas> based on scroll position. "pin" mode
 * sticks the canvas full-screen (position:sticky over a tall wrapper) and advances the frames as
 * you scroll through it; "inview" mode advances as the element passes the viewport. Frames are
 * drawn with cover/contain fit. Reduced motion → a single static frame, no scrubbing.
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
      var frames; try { frames = JSON.parse(el.getAttribute('data-seq-frames') || '[]'); } catch (e) { frames = []; }
      if (!frames.length) return;
      var mode = el.getAttribute('data-seq-mode') || 'pin';
      var fit = el.getAttribute('data-seq-fit') || 'cover';
      var reverse = el.getAttribute('data-seq-dir') === 'reverse';
      var canvas = el.querySelector('.sc-seq__canvas'); if (!canvas) return;
      var ctx = canvas.getContext('2d');
      var host = mode === 'pin' ? (el.querySelector('.sc-seq__pin') || el) : el;
      var imgs = new Array(frames.length), loaded = new Array(frames.length), cur = -1, want = 0;
      var cw = 0, ch = 0, dpr = Math.min(2, window.devicePixelRatio || 1), firstDrawn = false;

      frames.forEach(function (src, i) {
        var im = new Image(); im.decoding = 'async';
        im.onload = function () {
          loaded[i] = true;
          if (!firstDrawn) { firstDrawn = true; resize(); draw(mode === 'auto' || mode === 'drag' ? want : indexFor()); }
          else if (i === want) draw(want); // the frame asked for while it was still loading
        };
        im.src = src; imgs[i] = im;
      });

      function resize() {
        cw = Math.max(1, host.clientWidth || host.getBoundingClientRect().width);
        ch = Math.max(1, host.clientHeight || host.getBoundingClientRect().height);
        canvas.width = Math.round(cw * dpr); canvas.height = Math.round(ch * dpr);
        canvas.style.width = cw + 'px'; canvas.style.height = ch + 'px';
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      }

      function nearestLoaded(i) { for (var d = 0; d < frames.length; d++) { if (loaded[i - d]) return i - d; if (loaded[i + d]) return i + d; } return -1; }

      function draw(i) {
        if (i < 0 || i >= frames.length) return;
        want = i;
        if (!loaded[i]) { var j = nearestLoaded(i); if (j < 0) return; i = j; }
        var im = imgs[i]; var iw = im.naturalWidth || im.width, ih = im.naturalHeight || im.height;
        if (!iw || !ih) return;
        cur = i;
        var s = fit === 'contain' ? Math.min(cw / iw, ch / ih) : Math.max(cw / iw, ch / ih);
        var w = iw * s, h = ih * s;
        ctx.clearRect(0, 0, cw, ch);
        ctx.drawImage(im, (cw - w) / 2, (ch - h) / 2, w, h);
      }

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
        var n = frames.length, pos = 0, seen = true;
        window.addEventListener('resize', function () { resize(); draw(cur < 0 ? 0 : cur); }, { passive: true });
        draw(0);
        if (REDUCE && mode === 'auto') return; // a still frame; Drag to turn stays usable (it moves only on request)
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
              if (i !== cur) { draw(i); }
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
          if (i !== cur) { draw(i); }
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

      function indexFor() { var i = Math.round(progress() * (frames.length - 1)); return reverse ? (frames.length - 1 - i) : i; }

      resize();
      if (mode === 'auto' || mode === 'drag') { playOrDrag(); return; }
      draw(indexFor());
      if (REDUCE) return; // static frame only

      // Ride the shared frame scheduler — redraw only when the scroll position changed (cheap when
      // idle, frame-synced with smooth scroll). The scheduler is this script's dependency.
      window.addEventListener('resize', function () { resize(); draw(cur < 0 ? indexFor() : cur); lastY = -1; }, { passive: true });
      var lastY = -1;
      function frame() {
        var y = window.upwAnimRaf.scrollY;
        if (y === lastY) return;
        lastY = y;
        draw(indexFor());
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
