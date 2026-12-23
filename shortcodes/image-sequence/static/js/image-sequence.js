/**
 * UnysonPlus — Image Sequence scrubbing.
 *
 * Draws a frame from a preloaded sequence to a <canvas> based on scroll position. "pin" mode
 * sticks the canvas full-screen (position:sticky over a tall wrapper) and advances the frames as
 * you scroll through it; "inview" mode advances as the element passes the viewport. Frames are
 * drawn with cover/contain fit. Reduced motion → a single static frame, no scrubbing.
 *
 * Loading is gradual (the shared loader, static/js/upw-frames.js). A second, lighter set can serve phones.
 * "Smooth" (scroll modes) eases to the scroll position and blends the two neighbouring pictures.
 *
 * "arrive" mode: pinned like "pin"; the first part plays once by itself, the rest sways while nobody scrolls, and
 * scrolling takes the entrance back. The container around the element is told how far it is: --seq-play, --seq-scroll
 * (0 to 1) and the class is-seq-arrived; a link to #replay in it plays the entrance again.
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
  var editing = /[?&]fw-live-editor(-frame)?=/.test(location.search); // the Live Editor: no entrance, no sway
  function smooth01(a, b, x) { x = clamp((x - a) / (b - a || 1), 0, 1); return x * x * (3 - 2 * x); }
  function clamp(v, a, b) { return v < a ? a : (v > b ? b : v); }

  // The pictures can be drawn by a worker, on the element's own canvas, so a film that plays or follows the
  // scroll costs the page's thread nothing. It uses nothing outside itself: it is handed to the worker as text.
  var PAINTER = function () {
    var c, x, pics = {}, cw = 1, ch = 1, fit = 'cover';
    function put(im) {
      var iw = im.width, ih = im.height;
      if (!iw || !ih) return;
      var s = fit === 'contain' ? Math.min(cw / iw, ch / ih) : Math.max(cw / iw, ch / ih), w = iw * s, h = ih * s;
      x.drawImage(im, (cw - w) / 2, (ch - h) / 2, w, h);
    }
    self.onmessage = function (m) {
      var q = m.data;
      if (q.c) {
        c = q.c; fit = q.fit; x = c.getContext('2d');
        self.postMessage(x ? 'ok' : 'no');
      } else if (!x) {
        return;
      } else if (q.size) {
        cw = q.w; ch = q.h; c.width = Math.round(cw * q.d); c.height = Math.round(ch * q.d); x.setTransform(q.d, 0, 0, q.d, 0, 0);
      } else if (q.b) {
        if (pics[q.k] && pics[q.k] !== q.b) { pics[q.k].close(); }
        pics[q.k] = q.b;
      } else if (q.drop !== undefined) {
        if (pics[q.drop]) { pics[q.drop].close(); delete pics[q.drop]; }
      } else if (q.draw) {
        var a = pics[q.i], b = q.f ? pics[q.j] : null;
        if (!a || (q.f && !b)) return;
        x.clearRect(0, 0, cw, ch);
        x.globalAlpha = 1 - q.f; put(a);
        if (b) { x.globalCompositeOperation = 'lighter'; x.globalAlpha = q.f; put(b); x.globalCompositeOperation = 'source-over'; }
        x.globalAlpha = 1;
      }
    };
  };
  function sameOrigin(src) { try { return new URL(src, location.href).origin === location.origin; } catch (e) { return false; } }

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
      var ctx = null, far = null, sure = false, sent = {};
      // The worker draws when the browser can and the pictures are this site's own; otherwise the page does.
      function near() {
        if (far) {
          far.terminate(); far = null;
          var fresh = canvas.cloneNode(false); canvas.parentNode.replaceChild(fresh, canvas); canvas = fresh; cw = ch = 0;
          // The pictures given away for good went with the worker: have them made again.
          if (sure && film) { var c = Math.round(want); for (var k in sent) { delete pic[k]; } film.focus(c ? c - 1 : c + 1); film.focus(c); }
        }
        ctx = canvas.getContext('2d'); sent = {};
      }
      if (!editing && window.Worker && window.createImageBitmap && canvas.transferControlToOffscreen && window.fetch && frames.every(sameOrigin)) {
        try {
          var u = URL.createObjectURL(new Blob(['(' + PAINTER + ')()'], { type: 'text/javascript' })), off = canvas.transferControlToOffscreen();
          far = new Worker(u); URL.revokeObjectURL(u);
          far.onerror = function () { if (far) { near(); resize(); shown = ''; paint(); } };
          far.onmessage = function (m) { if (m.data === 'ok') { sure = true; } else { far.onerror(); } };
          far.postMessage({ c: off, fit: fit }, [off]);
        } catch (e) { far = null; }
      }
      if (!far) { near(); }
      var arrive = null; if (mode === 'arrive') { try { arrive = JSON.parse(el.getAttribute('data-seq-arrive')); } catch (e) {} if (!arrive) { mode = 'pin'; } }
      var host = mode === 'pin' || arrive ? (el.querySelector('.sc-seq__pin') || el) : el;
      var n = frames.length, smooth = el.getAttribute('data-seq-smooth') === 'yes' && (mode === 'pin' || mode === 'inview');
      var round = mode === 'auto' || (mode === 'drag' && el.getAttribute('data-seq-wrap') !== 'no'); // the last picture is next to the first
      var still = REDUCE && mode !== 'drag', stillAt = el.getAttribute('data-seq-still');
      var endAt = arrive ? Math.round(arrive.end * (n - 1)) : n - 1; // the last picture of the entrance
      if (arrive && editing) { still = true; }
      var want = 0, shown = '', cw = 0, ch = 0, dpr = Math.min(2, window.devicePixelRatio || 1);

      // The pictures: gradual loading, decoding around the current one (static/js/upw-frames.js).
      var film = window.upwFrames({ el: el, frames: frames, round: round, still: still, order: arrive ? entranceOrder() : null, paint: function () { paint(); } }), pic = film.pic;

      // The entrance first, every second picture of it, so it can start early; then the ones between; then the sway.
      function entranceOrder() {
        var list = [], i;
        for (i = 0; i < n; i += 2) { list.push(at(i)); }
        for (i = 1; i < n; i += 2) { list.push(at(i)); }
        return list;
      }
      function at(i) { return reverse ? n - 1 - i : i; }

      function resize() {
        var w = Math.max(1, host.clientWidth || host.getBoundingClientRect().width), h = Math.max(1, host.clientHeight || host.getBoundingClientRect().height);
        if (w === cw && h === ch) return;
        cw = w; ch = h; shown = '';
        canvas.style.width = cw + 'px'; canvas.style.height = ch + 'px';
        if (far) { far.postMessage({ size: 1, w: cw, h: ch, d: dpr }); return; }
        canvas.width = Math.round(cw * dpr); canvas.height = Math.round(ch * dpr);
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
        if (!pic[i] || (f && !pic[i + 1])) { i = film.nearest(Math.min(n - 1, Math.round(want))); f = 0; if (i < 0) return; }
        var key = i + ':' + f;
        if (key === shown) return;
        if (far) {
          if (!hand(i) || (f && !hand(i + 1))) { near(); resize(); if (!pic[i] || (f && !pic[i + 1])) return; } // a picture the worker cannot take: the page draws from here on
          else {
            shown = key;
            for (var k in sent) { if (!pic[k]) { far.postMessage({ drop: +k }); delete sent[k]; } }
            far.postMessage({ draw: 1, i: i, j: i + 1, f: f });
            return;
          }
        }
        shown = key;
        ctx.clearRect(0, 0, cw, ch);
        ctx.globalAlpha = 1 - f; put(pic[i]);
        if (f) { ctx.globalCompositeOperation = 'lighter'; ctx.globalAlpha = f; put(pic[i + 1]); ctx.globalCompositeOperation = 'source-over'; } // adds up to exactly one picture, see-through parts included
        ctx.globalAlpha = 1;
      }
      // Hands picture k to the worker: for good once the worker has answered, a copy until then (so the
      // page can still draw them itself should the worker never start).
      function hand(k) {
        var b = pic[k];
        if (sent[k] === b) return true;
        if (!b.close) return false;
        try { if (sure) { far.postMessage({ k: k, b: b }, [b]); } else { far.postMessage({ k: k, b: b }); } } catch (e) { return false; }
        sent[k] = b;
        return true;
      }
      function draw(p) { want = clamp(p, 0, n - 1); film.focus(Math.round(want)); paint(); }

      function progress() {
        if (typeof window.upwScrollProgress === 'function') {
          return mode === 'pin' || arrive
            ? window.upwScrollProgress(el, { pin: true, stageH: window.innerHeight || 1, align: 'top' })
            : window.upwScrollProgress(host, {});
        }
        var vh = window.innerHeight || 1;
        if (mode === 'pin' || arrive) { var r = el.getBoundingClientRect(), dist = r.height - vh; return dist <= 0 ? 0 : clamp(-r.top / dist, 0, 1); }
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
        // Also turn with the scroll: about a third of a turn while the element crosses the screen, added to the drag.
        if (el.getAttribute('data-seq-turn') === 'yes' && !REDUCE) {
          var turned = turnAt(), owed = 0, lt = 0;
          setPos(turned);
          window.upwAnimRaf.add(function (now) {
            var dt = Math.min(50, now - lt || 16); lt = now;
            if (!seen) { return; }
            var t = turnAt();
            if (!down) { owed += t - turned; }
            turned = t;
            if (!owed) { return; }
            var step = Math.abs(owed) < 0.02 ? owed : owed * (1 - Math.exp(-dt / 120));
            owed -= step; p0 += step; setPos(pos + step);
          });
        }
        function turnAt() {
          var r = el.getBoundingClientRect(), vh = window.innerHeight || 1;
          return clamp(1 - (r.top + r.height / 2) / vh, -0.3, 1.3) * n * 0.36;
        }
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

      // Play on arrival, then follow the scroll.
      function arrival() {
        var box = el.parentNode, pos = 0, goal = 0, play = -1, seen = true, gone = false, t0 = 0, last = 0, born = performance.now();
        var rest = n - 1 - endAt, mx = 0, moved = false, queue = entranceOrder().slice(0, 26), told = {};
        function tell(k, v) { v = Math.round(v * 1000) / 1000; if (told[k] !== v) { told[k] = v; box.style.setProperty(k, v); } }
        function finish(now) { play = endAt; t0 = now; box.classList.add('is-seq-arrived'); }
        function show(p) { draw(reverse ? n - 1 - p : p); }
        canvas.style.transformOrigin = arrive.x + '% ' + arrive.y + '%';
        if (arrive.lean && window.matchMedia && window.matchMedia('(hover: hover)').matches) {
          window.addEventListener('pointermove', function (e) { mx = e.clientX / (window.innerWidth || 1) - 0.5; moved = true; }, { passive: true });
        }
        if ('IntersectionObserver' in window) { new IntersectionObserver(function (en) { seen = en[en.length - 1].isIntersecting; if (seen) { gone = false; } }).observe(el); }
        box.addEventListener('click', function (e) {
          var a = e.target.closest && e.target.closest('a[href$="#replay"]');
          if (!a || !box.contains(a)) { return; }
          e.preventDefault();
          var y = el.getBoundingClientRect().top + (window.pageYOffset || 0);
          if (y < (window.innerHeight || 1) / 2) { y = 0; }
          if (window.__upwLenis && typeof window.__upwLenis.scrollTo === 'function') { window.__upwLenis.scrollTo(y, { immediate: true, force: true }); }
          else { window.scrollTo({ top: y, behavior: 'instant' }); }
          box.classList.remove('is-seq-arrived');
          play = pos = goal = 0;
        });
        window.upwAnimRaf.add(function (now) {
          var dt = Math.min(50, now - last || 16); last = now;
          if (gone) { return; }
          if (!seen) { gone = true; } // one more turn, so the values stop at their ends
          var q = progress(), hard = false, r;
          if (play < 0 && q <= 0.01) {
            r = el.getBoundingClientRect();
            if (r.top < (window.innerHeight || 1) * 0.6) {
              var here = queue.every(function (i) { return film.has(i); });
              if (here || (now - born > 6000 && film.nearest(0) >= 0)) { play = 0; }
            } else { born = now; }
          }
          if (q > 0.01 && play < endAt) { finish(now); } // scrolling on before it is over: it is over
          if (play >= 0 && play < endAt) {
            play = Math.min(endAt, play + dt * arrive.fps / 1000); goal = play; hard = true;
            if (play >= endAt) { finish(now); }
          } else if (play >= endAt) {
            if (q > 0.01) { goal = Math.round(endAt * (1 - (1 - arrive.rewind) * smooth01(0, 0.8, q))); t0 = now; }
            else {
              var w = (now - t0) / 1000, ease = Math.min(1, w / 2.5), by = 0;
              if (arrive.sway) { by = rest / 2 * (1 - Math.cos(w * 2 * Math.PI / arrive.sway)); }
              else if (arrive.lean && moved) { by = rest / 2 * ease; }
              if (arrive.lean) { by += mx * rest * 0.54 * ease; }
              goal = endAt + clamp(by, 0, rest);
            }
          }
          if (pos !== goal) {
            pos = hard ? goal : pos + (goal - pos) * (1 - Math.exp(-dt / 120));
            if (Math.abs(goal - pos) < 0.04) { pos = goal; }
            show(hard ? Math.round(pos) : pos);
          }
          tell('--seq-play', play < 0 ? 0 : play / endAt);
          tell('--seq-scroll', q);
          if (told.q !== q) {
            told.q = q;
            canvas.style.transform = arrive.grow > 1 && q > 0 ? 'scale(' + (1 + (arrive.grow - 1) * smooth01(0.1, 0.75, q)).toFixed(4) + ')' : '';
            canvas.style.opacity = arrive.to > arrive.from ? (1 - smooth01(arrive.from, arrive.to, q)).toFixed(3) : '';
          }
        });
      }

      function indexFor() { var i = Math.round(progress() * (n - 1)); return reverse ? (n - 1 - i) : i; }
      function startAt() {
        if (arrive && !still) { return at(0); }
        if (still && (stillAt || arrive)) { var i = stillAt === 'entrance' || !stillAt ? endAt : stillAt === 'last' ? n - 1 : (stillAt === 'middle' ? Math.floor((n - 1) / 2) : 0); return reverse ? n - 1 - i : i; }
        return mode === 'auto' || mode === 'drag' ? 0 : indexFor();
      }

      var lastY = -1, pos = startAt(), goal = pos, lastT = 0;
      resize();
      draw(pos);
      film.load(pos);
      window.addEventListener('resize', function () { resize(); lastY = -1; paint(); }, { passive: true });
      if (mode === 'auto' || mode === 'drag') { playOrDrag(); return; }
      if (arrive && still) { // nothing moves: the finished picture, and nothing to play again
        el.parentNode.classList.add('is-seq-arrived');
        if (!editing) { Array.prototype.forEach.call(el.parentNode.querySelectorAll('a[href$="#replay"]'), function (a) { a.hidden = true; }); }
      }
      if (still) return; // static frame only
      if (arrive) { arrival(); return; }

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
  // The Live Editor replaces an element's markup without telling anyone.
  if (editing && window.MutationObserver) {
    ready(function () {
      var t; new MutationObserver(function () { clearTimeout(t); t = setTimeout(run, 60); }).observe(document.body, { childList: true, subtree: true });
    });
  }

  /* Re-init hook for surfaces that insert this element's markup after page load (the
     block editor's preview, the Elementor editor's re-renders): they call every
     window.fwShortcodeInit entry. The scan skips elements it has already set up, so
     repeated calls are safe. */
  window.fwShortcodeInit = window.fwShortcodeInit || [];
  window.fwShortcodeInit.push( function () { run(); } );
})();
