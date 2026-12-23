(function(){"use strict";
var API=window.upwTextApi||(window.upwTextApi={}),H=window.upwText||(window.upwText={});
var reduce=API.reduce,targetsOf=API.targetsOf,onView=API.onView,piece=API.piece,wrapPieces=API.wrapPieces,wrapLines=API.wrapLines,translateFrom=API.translateFrom,doReveal=API.doReveal,cssEffect=API.cssEffect,cssTriggered=API.cssTriggered,FLAP=API.FLAP,GLYPH=API.GLYPH;
H.countup = function (el, target) {
		// Only the text node that holds the number changes, so markup around it stays: in
		// <span>£<b>39</b></span> <small>a month</small> just "39" counts and the tags remain.
		var tw = document.createTreeWalker(target, NodeFilter.SHOW_TEXT, null), t = null, nd;
		while ((nd = tw.nextNode())) { if (/\d/.test(nd.nodeValue)) { t = nd; break; } }
		if (!t) { return; }
		var lead = t.nodeValue.match(/^\s*/)[0], trail = t.nodeValue.match(/\s*$/)[0], raw = t.nodeValue.trim();
		var m = raw.match(/^([^\d-]*)(-?[\d.,]+)(.*)$/);
		if (!m) { return; }
		var pre = m[1], numStr = m[2], suf = m[3];
		var decimals = (numStr.split('.')[1] || '').length, hasComma = numStr.indexOf(',') >= 0;
		var goal = parseFloat(numStr.replace(/,/g, ''));
		if (isNaN(goal)) { return; }
		var dur = (parseFloat(el.getAttribute('data-text-duration')) || 1.6) * 1000;
		function fmt(n) {
			var s = decimals ? n.toFixed(decimals) : Math.round(n).toString();
			if (hasComma) { var pp = s.split('.'); pp[0] = pp[0].replace(/\B(?=(\d{3})+(?!\d))/g, ','); s = pp.join('.'); }
			return lead + pre + s + suf + trail;
		}
		t.nodeValue = fmt(0);
		var runId = 0; // a newer run supersedes any in-flight one (clean click/hover replay)
		// Counts on the engine's shared frame loop (window.upwAnimRaf); returning false ends the run.
		function run() { var myId = ++runId, start = null; var f = function (tm) { if (myId !== runId) { return false; } if (!start) { start = tm; } var p = Math.min(1, (tm - start) / dur); t.nodeValue = fmt(goal * (1 - Math.pow(1 - p, 3))); if (p >= 1) { t.nodeValue = fmt(goal); return false; } }; if (f(0) !== false) { window.upwAnimRaf.add(f); } }
		API.bindTriggers(el, run);
	};
})();
