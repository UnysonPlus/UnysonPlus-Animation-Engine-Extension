/* Animation Engine — Hover "text_scramble": characters resolve from random glyphs. */
(function () {
	(window.upwHoverFx = window.upwHoverFx || {}).text_scramble = {
		pointer: false, reduceSkip: true,
		run: function (el) {
			var dur = (parseFloat(el.getAttribute('data-hover-duration')) || 0.8) * 1000;
			var chars = '!<>-_\\/[]{}=+*^?#abcdef0123456789';
			// Scramble each piece of text in place, so pictures, links and line breaks inside stay.
			var nodes = [], n, w = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
			while ((n = w.nextNode())) {
				if (n.nodeValue.trim() && !/^(SCRIPT|STYLE)$/.test(n.parentNode.nodeName)) { nodes.push({ node: n, text: n.nodeValue }); }
			}
			if (!nodes.length) { return; }
			var running = false;

			el.addEventListener('pointerenter', function () {
				if (running) { return; }
				running = true;
				var start = 0;
				nodes.forEach(function (o) {
					var len = o.text.length;
					o.th = [];
					for (var i = 0; i < len; i++) { o.th[i] = (i / len) * 0.6 + Math.random() * 0.4; }
				});

				// One step per frame on the engine's shared frame loop (window.upwAnimRaf); returning false ends it.
				function frame(ts) {
					if (!start) { start = ts; }
					var p = Math.min(1, (ts - start) / dur);
					nodes.forEach(function (o) {
						var out = '';
						for (var i = 0; i < o.text.length; i++) {
							var c = o.text.charAt(i);
							if (p >= 1 || /\s/.test(c) || p >= o.th[i]) { out += c; }
							else { out += chars.charAt(Math.floor(Math.random() * chars.length)); }
						}
						o.node.nodeValue = out;
					});
					if (p >= 1) { running = false; return false; }
				}
				window.upwAnimRaf.add(frame);
			});
		}
	};
})();
