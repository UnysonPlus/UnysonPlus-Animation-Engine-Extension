/**
 * Photo Prints — paper prints scattered over a table, with a list of names.
 *
 * The places come from the stylesheet. This script reads them once per size and only writes transforms: the opening
 * (the first photo shrinks from the full screen into its print while the others fly in), the print that is pointed at,
 * and the print that is turned over. Draws only while the page scrolls or something changes.
 * Events on the element: upw:print-open { index, name } and upw:print-close.
 */
( function () {
	'use strict';

	function cl( v, a, b ) { return Math.min( b === undefined ? 1 : b, Math.max( a || 0, v ) ); }
	function mix( a, b, t ) { return a + ( b - a ) * t; }
	function io( t ) { return t < .5 ? 4 * t * t * t : 1 - Math.pow( -2 * t + 2, 3 ) / 2; }
	function out( t ) { return 1 - Math.pow( 1 - t, 3 ); }
	// In the Live Editor the prints lie still, without the long opening, so every one can be reached.
	var editing = /[?&]fw-live-editor(-frame)?=/.test( window.location.search || '' );
	var EASE = 'transform .6s cubic-bezier(.16, 1, .3, 1)';

	function start( root ) {
		if ( root.upwPrints ) { return; }
		var cfg = {};
		try { cfg = JSON.parse( root.getAttribute( 'data-prints' ) ) || {}; } catch ( e ) {}
		function $( s ) { return [].slice.call( root.querySelectorAll( s ) ); }

		var calm  = editing || !! ( window.upwReduceMotion && window.upwReduceMotion() ),
			fly   = root.classList.contains( 'sc-prints--opening' ) && ! calm,
			table = $( '.sc-prints__table' )[ 0 ], hello = $( '.sc-prints__hello' )[ 0 ],
			words = [].concat( $( '.sc-prints__title' ), $( '.sc-prints__list' ) ),
			names = $( '.sc-prints__name' ),
			off   = [], W = 0, H = 0, vh = 0, phone = false, prog = 1, lit = -1, open = -1, openY = 0, raf = 0;
		var all = $( '.sc-prints__print' ).map( function ( el, i ) {
			return { el: el, back: el.querySelector( '.sc-prints__back' ), link: el.querySelector( '.sc-prints__link' ), name: names[ i ], ar: parseFloat( el.style.getPropertyValue( '--ar' ) ) || 1 };
		} );
		if ( ! table || ! all.length ) { return; }
		function on( el, ev, fn, opt ) { el.addEventListener( ev, fn, opt ); off.push( function () { el.removeEventListener( ev, fn, opt ); } ); }

		root.classList.add( 'is-live' );
		root.classList.toggle( 'is-calm', calm );
		all.forEach( function ( p ) { p.back.inert = true; } );

		/** Where the stylesheet puts every print. */
		function measure() {
			root.style.setProperty( '--pp-vw', document.documentElement.clientWidth + 'px' );
			W = table.clientWidth;
			H = table.clientHeight;
			vh = window.innerHeight;
			phone = W <= 820;
			all.forEach( function ( p ) {
				p.w = p.el.offsetWidth;
				p.h = p.el.offsetHeight;
				p.x = p.el.offsetLeft;
				p.y = p.el.offsetTop;
				p.r = parseFloat( getComputedStyle( p.el ).getPropertyValue( phone ? '--mr' : '--r' ) ) || 0;
			} );
		}

		function draw( soft ) {
			if ( fly ) {
				prog = cl( cl( -root.getBoundingClientRect().top / Math.max( 1, root.offsetHeight - H ) ) / .8 );
				if ( hello ) {
					hello.style.opacity = 1 - cl( prog / .16 );
					hello.style.transform = 'translateY(' + ( -prog * 260 ) + 'px)';
					hello.style.visibility = prog > .16 ? 'hidden' : '';
				}
				var shown = cl( ( prog - .62 ) / .22 );
				words.forEach( function ( l ) { l.style.opacity = shown; l.style.visibility = shown ? '' : 'hidden'; } );
			}
			all.forEach( function ( p, i ) {
				if ( ! p.w ) { return; }
				var x = p.x, y = p.y, r = p.r, s = 1;
				if ( fly && ! i ) {
					// The photo itself covers the screen, a little lower than its middle; then it becomes its print.
					var pw = p.w * .91, ph = pw / p.ar, a = io( cl( prog / .62 ) ), S = Math.max( W / pw, H / ph ) * 1.025;
					var down = p.h / 2 - p.w * .045 - ph / 2;
					x = mix( W / 2, x, a );
					y = mix( H / 2 + down * S + Math.max( 0, ph * S - H ) * .14, y, a );
					s = Math.exp( mix( Math.log( S ), 0, a ) );
					r = mix( 0, r, a );
					p.el.style.zIndex = a < .97 ? 12 : '';
				} else if ( fly ) {
					var t = cl( ( prog - .3 - ( i * 37 % 11 ) * .028 ) / .3 ), e = out( t ), ang = Math.atan2( y / H * 100 - 58, x / W * 100 - 50 );
					x += Math.cos( ang ) * W * .75 * ( 1 - e );
					y += Math.sin( ang ) * H * .95 * ( 1 - e );
					r += ( i % 2 ? 50 : -50 ) * ( 1 - e );
					s = mix( 1.25, 1, e );
					p.el.style.visibility = t ? '' : 'hidden';
				}
				if ( prog > .9 ) {
					if ( i === open ) {
						var hh = Math.min( H, vh ), mid = H * ( phone ? .4 : .56 );
						s = phone ? W * .7 / p.w : Math.min( W * .27, hh * .5 * Math.min( p.ar, 1.15 ) ) / p.w;
						s = Math.max( .6, Math.min( s, hh * .8 / p.h ) );
						if ( ! fly ) {
							// The table is not pinned: the middle of the part that is in view.
							var top = table.getBoundingClientRect().top, half = p.h * s / 2 + 12;
							mid = cl( ( Math.max( 0, -top ) + Math.min( H, vh - top ) ) / 2 + hh * ( phone ? -.05 : .06 ), Math.min( half, H / 2 ), Math.max( H - half, H / 2 ) );
						}
						x = W / 2;
						y = mid;
						r = -1.5;
					} else if ( i === lit ) {
						s = 1.16;
						r *= .35;
					}
				}
				p.el.style.transition = soft ? EASE : 'none';
				p.el.style.transform = 'translate(-50%,-50%) translate(' + ( x - p.x ).toFixed( 2 ) + 'px,' + ( y - p.y ).toFixed( 2 ) + 'px) rotate(' + r.toFixed( 3 ) + 'deg) scale(' + s.toFixed( 4 ) + ')';
			} );
		}

		function light( i ) {
			if ( open >= 0 ) { i = open; }
			if ( prog < .9 ) { i = -1; }
			if ( i === lit && open < 0 && i < 0 ) { return; }
			lit = i;
			root.classList.toggle( 'is-lit', i >= 0 );
			all.forEach( function ( p, k ) {
				p.el.classList.toggle( 'is-on', k === i );
				if ( p.name ) { p.name.classList.toggle( 'is-on', k === i ); }
			} );
			draw( true );
		}

		/** A long note is written smaller until it fits the paper. */
		function fit( p ) {
			for ( var f = 1; f >= .5; f -= .06 ) {
				p.back.style.setProperty( '--fit', f.toFixed( 2 ) );
				if ( p.back.scrollHeight <= p.back.clientHeight + 1 ) { break; }
			}
		}

		function fill( name ) {
			var f, hit = null;
			if ( ! cfg.field ) { return; }
			try { f = document.querySelector( cfg.field ); } catch ( e ) { return; }
			if ( ! f ) { return; }
			if ( f.options ) {
				[].forEach.call( f.options, function ( o ) { if ( o.value === name || o.text.trim() === name ) { hit = o; } } );
				if ( ! hit ) { return; }
			}
			f.value = hit ? hit.value : name;
			[ 'input', 'change' ].forEach( function ( ev ) { f.dispatchEvent( new Event( ev, { bubbles: true } ) ); } );
		}

		function turn( i ) {
			if ( i === open || ( i >= 0 && prog < .93 ) ) { return; }
			var was = all[ open ];
			if ( was && was.name && was.back.contains( document.activeElement ) ) { was.name.focus( { preventScroll: true } ); }
			open = i;
			openY = window.scrollY;
			all.forEach( function ( p, k ) {
				p.el.classList.toggle( 'is-open', k === i );
				p.back.inert = k !== i;
				if ( p.name ) { p.name.setAttribute( 'aria-expanded', k === i ? 'true' : 'false' ); }
			} );
			light( i );
			var name = i >= 0 && all[ i ].name ? all[ i ].name.textContent : '';
			if ( i >= 0 ) { fit( all[ i ] ); fill( name ); }
			root.dispatchEvent( new CustomEvent( i >= 0 ? 'upw:print-open' : 'upw:print-close', { bubbles: true, detail: { index: i, name: name } } ) );
		}

		all.forEach( function ( p, i ) {
			[ p.el, p.name ].forEach( function ( el ) {
				if ( ! el ) { return; }
				on( el, 'pointerenter', function ( e ) { if ( e.pointerType === 'mouse' ) { light( i ); } } );
				on( el, 'pointerleave', function ( e ) { if ( e.pointerType === 'mouse' ) { light( -1 ); } } );
				on( el, 'click', function ( e ) { if ( ! e.target.closest( 'a' ) ) { turn( open === i ? -1 : i ); } } );
			} );
			if ( p.name ) {
				on( p.name, 'focus', function () { if ( open < 0 && p.name.matches( ':focus-visible' ) ) { light( i ); } } );
				on( p.name, 'blur', function () { if ( open < 0 ) { light( -1 ); } } );
				// Tab goes from the name to the link on its open print, and from there to the next name.
				on( p.name, 'keydown', function ( e ) {
					if ( e.key === 'Tab' && ! e.shiftKey && open === i && p.link ) { e.preventDefault(); p.link.focus( { preventScroll: true } ); }
				} );
			}
			if ( p.link ) {
				on( p.link, 'keydown', function ( e ) {
					var next = e.shiftKey ? p.name : names[ i + 1 ];
					if ( e.key === 'Tab' && next ) { e.preventDefault(); next.focus( { preventScroll: true } ); }
				} );
			}
		} );
		on( document, 'keydown', function ( e ) { if ( e.key === 'Escape' && open >= 0 ) { turn( -1 ); } } );
		on( document, 'click', function ( e ) {
			if ( open >= 0 && ! ( root.contains( e.target ) && e.target.closest( '.sc-prints__print, .sc-prints__name' ) ) ) { turn( -1 ); }
		} );

		var seen = true;
		on( window, 'scroll', function () {
			if ( open >= 0 && Math.abs( window.scrollY - openY ) > 24 ) { turn( -1 ); }
			if ( ! fly || raf || ! seen ) { return; }
			raf = requestAnimationFrame( function () { raf = 0; draw( false ); } );
		}, { passive: true } );
		function size() {
			if ( ! root.isConnected ) { stop(); return; }
			measure();
			draw( false );
		}
		on( window, 'resize', size );
		if ( window.ResizeObserver ) {
			var ro = new ResizeObserver( function () { if ( ! root.isConnected || table.clientWidth !== W || table.clientHeight !== H ) { size(); } } );
			ro.observe( table );
			off.push( function () { ro.disconnect(); } );
		}
		if ( fly && window.IntersectionObserver ) {
			// Off the screen it rests; drawn once more on the way in and out, so it is never left half-way.
			var eye = new IntersectionObserver( function ( en ) { seen = en[ en.length - 1 ].isIntersecting; draw( false ); }, { rootMargin: '20%' } );
			eye.observe( root );
			off.push( function () { eye.disconnect(); } );
		}
		if ( document.fonts && document.fonts.ready ) { document.fonts.ready.then( function () { if ( root.isConnected ) { size(); } } ); }

		function stop() {
			off.splice( 0 ).forEach( function ( f ) { f(); } );
			cancelAnimationFrame( raf );
			root.upwPrints = null;
		}
		root.upwPrints = { open: turn, stop: stop };

		// The other photos wait until the first one has had the line to itself.
		function deal() {
			if ( root.classList.contains( 'is-dealt' ) ) { return; }
			root.classList.add( 'is-dealt' );
			size();
		}
		root.classList.add( 'is-ready' );
		measure();
		draw( false );
		if ( ! fly || root.getBoundingClientRect().top < -40 ) { deal(); return; }
		on( window, 'scroll', deal, { passive: true, once: true } );
		if ( document.readyState === 'complete' ) { setTimeout( deal, 300 ); } else { on( window, 'load', function () { setTimeout( deal, 1200 ); }, { once: true } ); }
	}

	function init( scope ) {
		[].forEach.call( ( scope && scope.querySelectorAll ? scope : document ).querySelectorAll( '.sc-prints[data-prints]' ), start );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () { init(); } );
	} else {
		init();
	}
	// Views rendered into an open page (the editors' previews) call every fwShortcodeInit entry.
	window.fwShortcodeInit = window.fwShortcodeInit || [];
	window.fwShortcodeInit.push( function () { init(); } );
	// The Live Editor swaps in a fresh copy after every change.
	if ( editing && window.MutationObserver ) {
		new MutationObserver( function () { init(); } ).observe( document.documentElement, { childList: true, subtree: true } );
	}
}() );
