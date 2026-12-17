/**
 * Strike to Headline — runtime.
 *
 * Fits the passage and the heading into one pinned screen, then, as the page scrolls: a line runs through the
 * passage word by word, the struck words fade, and the kept words move from their places in the passage to
 * their places in the heading, growing on the way. Everything follows the scroll position, so scrolling back
 * undoes it.
 */
( function () {
	'use strict';

	var cfg = window.upwStrikeCfg || {};

	function clamp( v ) { return v < 0 ? 0 : v > 1 ? 1 : v; }
	function ease( t ) { return t < .5 ? 4 * t * t * t : 1 - Math.pow( -2 * t + 2, 3 ) / 2; }

	// Words measured once, on one line at a size near the final one: widths grow (all but) in step with the type,
	// so the rest can be worked out.
	function widths( els, at ) {
		var box = els.map( function ( el ) { return el.getBoundingClientRect(); } );
		var lines = [], gap = 0;
		box.forEach( function ( b, i ) {
			var same = i && Math.abs( b.bottom - box[ i - 1 ].bottom ) < at / 3;
			if ( same ) { gap = gap || ( b.left - box[ i - 1 ].right ) / at; lines[ lines.length - 1 ].push( b.width / at ); }
			else { lines.push( [ b.width / at ] ); }
		} );
		return { lines: lines, gap: gap };
	}

	// The largest size (px), up to max, at which the words fit a box of w by h.
	function size( m, w, h, max, leading, wrap, past ) {
		function fits( fs ) {
			var n = 0, room = w / fs - past;
			for ( var i = 0; i < m.lines.length; i++ ) {
				var x = 0;
				n++;
				for ( var j = 0; j < m.lines[ i ].length; j++ ) {
					var word = m.lines[ i ][ j ];
					if ( x && x + m.gap + word > room && wrap ) { n++; x = 0; }
					x += ( x ? m.gap : 0 ) + word;
					if ( x > room ) { return false; }
				}
			}
			return n * leading * fs <= h;
		}
		var lo = 8, hi = max;
		if ( fits( hi ) ) { return hi; }
		while ( hi - lo > .2 ) {
			var mid = ( lo + hi ) / 2;
			if ( fits( mid ) ) { lo = mid; } else { hi = mid; }
		}
		return lo;
	}

	function start( root ) {
		if ( root.upwStrike ) { return; }
		root.upwStrike = true;

		var stage = root.querySelector( '.sc-strike__stage' );
		var field = root.querySelector( '.sc-strike__field' );
		var passage = root.querySelector( '.sc-strike__passage' );
		var head = root.querySelector( '.sc-strike__heading' );
		var words = [].slice.call( head.querySelectorAll( '.sc-strike__word' ) );
		var places = [].slice.call( passage.querySelectorAll( 'b' ) );
		var struck = [].slice.call( passage.querySelectorAll( 'i' ) );
		struck.forEach( function ( el ) { el.upwS = 0; el.upwO = 1; } );
		var sizes = ( root.getAttribute( 'data-heading' ) || '' ).split( ',' ).map( Number );
		// The markers get a layer of their own under all the words, so one never covers a letter of the line above.
		var marks = root.classList.contains( 'sc-strike--marker' ) ? words.map( function ( el, i ) {
			var m = document.createElement( 'span' );
			m.className = 'sc-strike__mark';
			m.setAttribute( 'aria-hidden', 'true' );
			m.style.setProperty( '--n', i );
			return field.insertBefore( m, head );
		} ) : [];
		var from = [], last = -1, W = 0, H = 0, room = 0;

		function measure() {
			var w = field.clientWidth, h = field.clientHeight;
			if ( ! w || ! h ) { return; }
			W = w; H = h;
			var vw = window.innerWidth, phone = vw < 768;
			var cap = sizes[ phone ? 2 : vw < 1200 ? 1 : 0 ] || 0;
			var lines = root.classList.contains( phone ? 'sc-strike--lines-phone' : 'sc-strike--lines' );

			// The kept words take the same room in the passage as they will in the heading's type.
			var hs = getComputedStyle( head ), fs = parseFloat( hs.fontSize );
			var type = { fontFamily: hs.fontFamily, fontWeight: hs.fontWeight, fontStyle: hs.fontStyle, textTransform: hs.textTransform, letterSpacing: ( parseFloat( hs.letterSpacing ) || 0 ) / fs + 'em' };
			var past = root.classList.contains( 'sc-strike--marker' ) ? .11 : 0; // the marker reaches a little past the words
			places.forEach( function ( b ) { for ( var k in type ) { b.style[ k ] = type[ k ]; } } );
			words.forEach( function ( el ) { el.style.transform = 'none'; } );
			var max = cap || h * .3, at = Math.min( 40, Math.sqrt( w * h / passage.textContent.length ) );
			head.style.fontSize = max + 'px';
			passage.style.fontSize = at + 'px';
			head.style.whiteSpace = passage.style.whiteSpace = 'nowrap';
			passage.style.bottom = 'auto';
			var hm = widths( words, max ), pm = widths( [].slice.call( passage.querySelectorAll( 'i,b' ) ), at );

			fs = size( hm, w, h, max, 1.04, ! lines, 2 * past );
			var cs = size( pm, w, h, Number( root.getAttribute( 'data-passage' ) ) || 64, 1.42, true, 0 );
			head.style.fontSize = fs + 'px';
			head.style.whiteSpace = lines ? 'nowrap' : '';
			passage.style.whiteSpace = '';
			passage.style.fontSize = cs + 'px';
			// Some typefaces change shape with size: one look at the real thing, and a touch smaller when it is too big.
			for ( var t = 0; t < 8; t++ ) {
				var left = field.getBoundingClientRect().left, wide = 0;
				words.forEach( function ( el ) { wide = Math.max( wide, el.getBoundingClientRect().right - left + past * fs ); } );
				var over = passage.offsetHeight > h + 1, big = wide > w + 1 || head.offsetHeight > h + 1;
				if ( ! over && ! big ) { break; }
				if ( over ) { passage.style.fontSize = ( cs *= .98 ) + 'px'; }
				if ( big ) { head.style.fontSize = ( fs *= wide > w + 1 ? Math.min( .995, w / wide ) : .98 ) + 'px'; }
			}

			from = words.map( function ( el, i ) {
				var a = el.getBoundingClientRect(), b = places[ i ].getBoundingClientRect(), s = cs / fs;
				return { x: b.left - a.left, y: b.top + b.height / 2 - ( a.top + a.height * s / 2 ), s: s };
			} );
			var box = field.getBoundingClientRect(), top = root.getBoundingClientRect().top, at0 = words.map( function ( el ) { return el.getBoundingClientRect(); } );
			room = root.offsetHeight - stage.offsetHeight;
			marks.forEach( function ( m, i ) {
				var a = at0[ i ];
				m.style.cssText += ';font-size:' + fs + 'px;left:' + ( a.left - box.left ) + 'px;top:' + ( a.top - box.top ) + 'px;width:' + a.width + 'px;height:' + a.height + 'px';
			} );
			last = -1;
			draw( top );   // everything is read by now: no second layout
		}

		function draw( top ) {
			var p = room > 0 ? clamp( -( top === undefined ? root.getBoundingClientRect().top : top ) / room ) : 1;
			if ( p === last || ! from.length ) { return; }
			last = p;
			var n = struck.length;
			struck.forEach( function ( el, i ) { // only the words that change are touched
				var k = i / n;
				var s = clamp( ( p - .03 - k * .3 ) / .035 ), o = 1 - clamp( ( p - .2 - k * .3 ) / .12 );
				if ( el.upwS !== s ) { el.style.setProperty( '--s', el.upwS = s ); }
				if ( el.upwO !== o ) { el.style.opacity = el.upwO = o; }
			} );
			words.forEach( function ( el, i ) {
				var f = from[ i ], t = ease( clamp( ( p - .46 - i * .015 ) / .2 ) );
				var s = f.s + ( 1 - f.s ) * ease( clamp( ( p - .62 ) / .26 ) );
				el.style.transform = t === 1 && s === 1 ? 'none' : 'translate(' + f.x * ( 1 - t ) + 'px,' + f.y * ( 1 - t ) + 'px) scale(' + s + ')';
				if ( marks[ i ] ) { marks[ i ].style.transform = el.style.transform; }
			} );
		}

		// The default pen colour is the passage's own, not the paler colour a struck word turns to.
		passage.style.setProperty( '--st-ink', getComputedStyle( root ).color );
		root.classList.add( 'is-live' );

		// Measured once its two typefaces are in, then shown: nothing moves after it is seen.
		function font( el ) { var c = getComputedStyle( el ); return c.fontStyle + ' ' + c.fontWeight + ' 20px ' + c.fontFamily; }
		function ready() {
			if ( root.classList.contains( 'is-ready' ) ) { return; }
			measure();
			root.classList.add( 'is-ready' );
			watch();
		}
		// No face found means the fonts' stylesheet is still on its way (or the font is the system's own): ask again
		// when fonts arrive and when the page has loaded, and stop waiting after that.
		function look( done ) {
			Promise.all( [ head, passage ].map( function ( el ) { return document.fonts.load( font( el ), el.textContent ); } ) ).then( function ( f ) {
				if ( done || ( f[ 0 ].length && f[ 1 ].length ) ) { ready(); }
			}, ready );
		}
		if ( document.fonts && document.fonts.load ) {
			look();
			document.fonts.addEventListener( 'loadingdone', function () {
				if ( root.classList.contains( 'is-ready' ) ) { measure(); } else { look(); }
			} );
			if ( document.readyState === 'complete' ) { look( true ); } else { window.addEventListener( 'load', function () { setTimeout( look, 50, true ); } ); }
			setTimeout( ready, 2500 );
		} else {
			ready();
		}

		function watch() {
			// The stage is one small-viewport screen tall, so a phone's address bar sliding away changes nothing here.
			if ( window.ResizeObserver ) {
				new ResizeObserver( function () {
					if ( field.clientWidth !== W || field.clientHeight !== H ) { measure(); }
				} ).observe( field );
			} else {
				window.addEventListener( 'resize', measure );
			}
			window.addEventListener( 'scroll', function () { requestAnimationFrame( function () { draw(); } ); }, { passive: true } );

			if ( window.IntersectionObserver ) {
				var io = new IntersectionObserver( function ( es ) {
					if ( es[ es.length - 1 ].isIntersecting ) { root.classList.add( 'is-seen' ); io.disconnect(); }
				}, { threshold: .4 } );
				io.observe( stage );
			} else {
				root.classList.add( 'is-seen' );
			}
		}
	}

	function run() {
		var still = /[?&]fw-live-editor(-frame)?=/.test( window.location.search || '' ) ||
			( cfg.reducedMotion !== false && ( typeof window.upwReduceMotion === 'function'
				? window.upwReduceMotion()
				: !! window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) );
		if ( still ) {
			[].forEach.call( document.querySelectorAll( '.sc-strike.is-live' ), function ( el ) { el.classList.remove( 'is-live' ); } );
			return;
		}
		[].forEach.call( document.querySelectorAll( '.sc-strike:not([data-still])' ), start );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}
	// Views rendered into an open page (the editors' previews) call every fwShortcodeInit entry.
	window.fwShortcodeInit = window.fwShortcodeInit || [];
	window.fwShortcodeInit.push( function () { run(); } );
}() );
