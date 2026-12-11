/* Animation Engine — Hover "magnetic_letters": split the text into chars; each pulls toward the pointer. */
(function () {
	(window.upwHoverFx = window.upwHoverFx || {}).magnetic_letters = {
		pointer: true, reduceSkip: true,
		run: function (el) {
			if (el.__upwML) { return; }
			el.__upwML = true;
			if (!(el.textContent || '').trim()) { return; }
			// Split each text node in place, so links, bold words and line breaks inside stay as they are.
			// Letters sit in an unbreakable word span; the spaces between words stay plain text.
			var nodes = [], chars = [], n;
			var walk = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
			while ((n = walk.nextNode())) { if (n.nodeValue.trim() && !/^(SCRIPT|STYLE)$/.test(n.parentNode.nodeName)) { nodes.push(n); } }
			nodes.forEach(function (node) {
				var frag = document.createDocumentFragment();
				node.nodeValue.split(/(\s+)/).forEach(function (part) {
					if (!part) { return; }
					if (!part.trim()) { frag.appendChild(document.createTextNode(part)); return; }
					var word = document.createElement('span');
					word.className = 'sc-hover-ml-word';
					Array.from(part).forEach(function (ch) {
						var sp = document.createElement('span');
						sp.className = 'sc-hover-ml-char';
						sp.textContent = ch;
						word.appendChild(sp);
						chars.push(sp);
					});
					frag.appendChild(word);
				});
				node.parentNode.replaceChild(frag, node);
			});
			var s = parseFloat(el.getAttribute('data-hover-ml-strength')) || 1;
			var MAX = 80;

			// Measure each char's RESTING centre ONCE (transforms cleared first) and cache it — so the
			// hot pointermove path never calls getBoundingClientRect per char (that was N forced reflows
			// per pointer event = classic layout thrash). Re-measured on hover-in and on resize.
			var centers = [];
			function measure() {
				for (var j = 0; j < chars.length; j++) {
					chars[j].style.transform = '';
					var r = chars[j].getBoundingClientRect();
					centers[j] = { x: r.left + r.width / 2, y: r.top + r.height / 2 };
				}
			}

			var mx = 0, my = 0, ticking = false, hovering = false;
			function apply() {
				ticking = false;
				if (!hovering) { return; }
				for (var j = 0; j < chars.length; j++) {
					var c = centers[j]; if (!c) { continue; }
					var dx = mx - c.x, dy = my - c.y;
					var dist = Math.sqrt(dx * dx + dy * dy);
					if (dist < MAX) {
						var f = (1 - dist / MAX) * s * 0.4;
						chars[j].style.transform = 'translate(' + (dx * f).toFixed(1) + 'px,' + (dy * f).toFixed(1) + 'px)';
					} else {
						chars[j].style.transform = '';
					}
				}
			}

			el.addEventListener('pointerenter', function () { hovering = true; measure(); });
			el.addEventListener('pointermove', function (e) {
				mx = e.clientX; my = e.clientY;
				if (!ticking) { ticking = true; window.upwAnimRaf.add(function () { apply(); return false; }); } // coalesce writes to one per frame, on the shared loop
			}, { passive: true });
			el.addEventListener('pointerleave', function () {
				hovering = false;
				for (var k = 0; k < chars.length; k++) { chars[k].style.transform = ''; }
			});
			window.addEventListener('resize', function () { if (hovering) { measure(); } }, { passive: true });
		}
	};
})();
