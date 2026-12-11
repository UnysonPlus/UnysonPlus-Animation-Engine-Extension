/* Animation Engine — Hover "text_swap": label slides out, a second line slides in. */
(function () {
	(window.upwHoverFx = window.upwHoverFx || {}).text_swap = {
		pointer: false, reduceSkip: false,
		run: function (el) {
			if (el.__upwTextSwap) { return; }
			el.__upwTextSwap = true;
			// On a card with a picture, swap its heading (or first label), never the whole card.
			var media = 'img,picture,video,svg,canvas,iframe', host = el;
			if (el.querySelector(media)) {
				host = Array.prototype.filter.call(el.querySelectorAll('h1,h2,h3,h4,h5,h6,p,a'), function (x) {
					return x.textContent.trim() && !x.querySelector(media);
				})[0];
				if (!host) { return; }
				el.classList.add('sc-hover--swap-part');
				host.classList.add('sc-hover-swap-host');
			}
			var swap = el.getAttribute('data-hover-swap');
			var orig = host.textContent;
			if (swap === null || swap === '') { swap = orig; }
			// Rebuild as two stacked spans inside a clipped inline-block.
			host.textContent = '';
			var a = document.createElement('span');
			var b = document.createElement('span');
			a.className = 'sc-hover-swap-a';
			b.className = 'sc-hover-swap-b';
			a.textContent = orig;
			b.textContent = swap;
			b.setAttribute('aria-hidden', 'true');
			host.appendChild(a);
			host.appendChild(b);
		}
	};
})();
