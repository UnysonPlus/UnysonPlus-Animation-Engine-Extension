/* Footer Watermark Text — Animation Engine effects runtime.
 *
 * Each wordmark that uses one of these effects is printed with data-fwm-fx="<id>", and its settings
 * are pushed to window.__upwFwmFx ({ fx, s }) right after it, so the n-th config of an effect belongs
 * to the n-th wordmark with that effect. Effects: image_fill, marquee, parallax, sheen, ripple, split,
 * write_on. Reduced motion: every effect shows its final, still state.
 */
( function () {
	'use strict';

	function boot() {
		var queue = ( window.__upwFwmFx || [] ).slice();
		var reduce = !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );

		function takeConf( fx ) {
			for ( var i = 0; i < queue.length; i++ ) {
				if ( queue[ i ] && queue[ i ].fx === fx ) { return queue.splice( i, 1 )[ 0 ].s || {}; }
			}
			return {};
		}
		function num( v, d ) { v = parseFloat( v ); return isFinite( v ) ? v : d; }
		function inView( el, cb, threshold ) {
			if ( reduce || ! window.IntersectionObserver ) { cb(); return; }
			var io = new IntersectionObserver( function ( es ) {
				for ( var i = 0; i < es.length; i++ ) { if ( es[ i ].isIntersecting ) { io.disconnect(); cb(); return; } }
			}, { threshold: threshold || 0.25 } );
			io.observe( el );
		}
		// Split a text node's letters into .fwm-ch spans (spaces kept), returning them in order.
		function splitChars( t ) {
			if ( t.getAttribute( 'data-fwm-split' ) ) { return Array.prototype.slice.call( t.querySelectorAll( '.fwm-ch' ) ); }
			var text = t.textContent, out = [], chars = Array.from ? Array.from( text ) : text.split( '' );
			t.textContent = '';
			chars.forEach( function ( c ) {
				var s = document.createElement( 'span' );
				s.className = 'fwm-ch';
				s.textContent = c;
				t.appendChild( s );
				out.push( s );
			} );
			t.setAttribute( 'data-fwm-split', '1' );
			t.setAttribute( 'aria-hidden', 'true' );
			return out;
		}

		var FX = {
			image_fill: function ( w, s ) {
				var t = w.querySelector( '.footer-wordmark__text' );
				if ( ! t || ! s.img ) { return; }
				w.style.setProperty( '--fwm-fill-img', 'url("' + String( s.img ).replace( /"/g, '%22' ) + '")' );
				w.classList.add( 'fwm-fill' );
				if ( s.pan && ! reduce ) {
					w.style.setProperty( '--fwm-pan-dur', ( 600 / Math.max( 5, num( s.speed, 30 ) ) ).toFixed( 1 ) + 's' );
					w.classList.add( 'fwm-fill--pan', 'fwm-fill--pan-' + ( s.dir || 'horizontal' ) );
				}
			},

			marquee: function ( w, s ) {
				var item = w.querySelector( '.footer-wordmark__text, .footer-wordmark__img' );
				if ( ! item ) { return; }
				var track = document.createElement( 'span' );
				track.className = 'fwm-mq-track';
				item.parentNode.insertBefore( track, item );
				track.appendChild( item );
				// Enough copies to cover the width twice, so translating by -50% loops without a gap.
				var copies = 1;
				function fill() {
					var one = item.getBoundingClientRect().width || 1;
					var need = Math.max( 2, Math.ceil( ( w.clientWidth * 2 ) / one ) );
					if ( need % 2 ) { need++; }
					while ( copies < need ) { track.appendChild( item.cloneNode( true ) ); copies++; }
					var pxPerSec = Math.max( 5, num( s.speed, 40 ) ) * 3;
					track.style.setProperty( '--fwm-mq-dur', ( ( one * copies / 2 ) / pxPerSec ).toFixed( 2 ) + 's' );
				}
				w.classList.add( 'fwm-mq' );
				if ( s.dir === 'right' ) { w.classList.add( 'fwm-mq--right' ); }
				fill();
				if ( document.fonts && document.fonts.ready ) { document.fonts.ready.then( fill ); }
				window.addEventListener( 'resize', fill, { passive: true } );
			},

			parallax: function ( w, s ) {
				if ( reduce ) { return; }
				var strength = num( s.strength, 40 ), raf = 0;
				w.classList.add( 'fwm-plx' );
				function tick() {
					raf = 0;
					// The letters trail the scroll and settle in place as the page reaches its end (the
					// footer is the last thing on the page), so the wordmark always lands where it was set.
					var vh = window.innerHeight || 1;
					var left = document.documentElement.scrollHeight - ( window.pageYOffset + vh );
					var r = w.getBoundingClientRect();
					if ( r.top > vh * 1.5 ) { return; }
					w.style.setProperty( '--fwm-plx', ( Math.max( 0, Math.min( vh, left ) ) * strength / 100 * 0.4 ).toFixed( 1 ) + 'px' );
				}
				function req() { if ( ! raf ) { raf = requestAnimationFrame( tick ); } }
				window.addEventListener( 'scroll', req, { passive: true } );
				window.addEventListener( 'resize', req, { passive: true } );
				tick();
			},

			sheen: function ( w, s ) {
				var t = w.querySelector( '.footer-wordmark__text' );
				if ( ! t ) { return; }
				w.classList.add( 'fwm-sheen' );
				w.style.setProperty( '--fwm-sheen-color', s.color || '#ffffff' );
				w.style.setProperty( '--fwm-sheen-size', Math.max( 40, num( s.size, 160 ) ) + 'px' );
				if ( reduce ) { return; }
				var host = w.closest( 'footer' ) || w, raf = 0, ev = null;
				function tick() {
					raf = 0;
					if ( ! ev ) { return; }
					var r = t.getBoundingClientRect();
					t.style.setProperty( '--fwm-sx', ( ev.clientX - r.left ).toFixed( 0 ) + 'px' );
					t.style.setProperty( '--fwm-sy', ( ev.clientY - r.top ).toFixed( 0 ) + 'px' );
				}
				host.addEventListener( 'pointermove', function ( e ) { ev = e; if ( ! raf ) { raf = requestAnimationFrame( tick ); } }, { passive: true } );
				host.addEventListener( 'pointerleave', function () { ev = null; t.style.removeProperty( '--fwm-sx' ); t.style.removeProperty( '--fwm-sy' ); } );
			},

			ripple: function ( w, s ) {
				var t = w.querySelector( '.footer-wordmark__text' );
				if ( ! t ) { return; }
				var chars = splitChars( t ), n = chars.length, mid = ( n - 1 ) / 2;
				chars.forEach( function ( c, i ) {
					var order = s.from === 'end' ? ( n - 1 - i ) : ( s.from === 'center' ? Math.abs( i - mid ) : i );
					c.style.setProperty( '--fwm-i', order.toFixed( 1 ) );
				} );
				w.style.setProperty( '--fwm-rip-stagger', Math.max( 10, num( s.stagger, 45 ) ) + 'ms' );
				w.classList.add( 'fwm-rip' );
				inView( w, function () { requestAnimationFrame( function () { w.classList.add( 'is-in' ); } ); } );
			},

			split: function ( w, s ) {
				w.style.setProperty( '--fwm-split-dur', Math.max( 0.4, num( s.dur, 1.4 ) ) + 's' );
				w.classList.add( 'fwm-split' );
				inView( w, function () { requestAnimationFrame( function () { w.classList.add( 'is-in' ); } ); } );
			},

			write_on: function ( w, s ) {
				var dur = Math.max( 0.6, num( s.dur, 2.4 ) );
				var img = w.querySelector( '.footer-wordmark__img' );
				if ( img && /\.svg(\?|#|$)/i.test( img.getAttribute( 'src' ) || '' ) ) {
					writeSvg( w, img, dur );
					return;
				}
				var t = w.querySelector( '.footer-wordmark__text' );
				if ( ! t ) { return; }
				w.style.setProperty( '--fwm-write-dur', dur + 's' );
				w.classList.add( 'fwm-write' );
				if ( reduce ) { w.classList.add( 'fwm-filled', 'fwm-done' ); return; }
				inView( w, function () {
					requestAnimationFrame( function () {
						w.classList.add( 'fwm-writing' );
						setTimeout( function () { w.classList.add( 'fwm-filled' ); }, dur * 1000 * 0.85 );
						setTimeout( function () { w.classList.add( 'fwm-done' ); }, dur * 1000 + 120 );
					} );
				} );
			}
		};

		// Write On for an SVG logo: inline the file, draw every shape's outline, then fill it.
		function writeSvg( w, img, dur ) {
			if ( reduce || ! window.fetch || ! window.DOMParser ) { return; }
			fetch( img.getAttribute( 'src' ), { credentials: 'same-origin' } ).then( function ( r ) { return r.ok ? r.text() : ''; } ).then( function ( txt ) {
				if ( ! txt ) { return; }
				var doc = new DOMParser().parseFromString( txt, 'image/svg+xml' );
				var svg = doc.documentElement;
				if ( ! svg || svg.nodeName.toLowerCase() !== 'svg' || doc.querySelector( 'parsererror' ) ) { return; }
				svg.querySelectorAll( 'script, foreignObject' ).forEach( function ( n ) { n.remove(); } );
				svg.setAttribute( 'class', 'footer-wordmark__img fwm-write-svg' );
				svg.setAttribute( 'aria-hidden', 'true' );
				svg.setAttribute( 'focusable', 'false' );
				svg.removeAttribute( 'width' );
				svg.removeAttribute( 'height' );
				svg = document.importNode( svg, true );
				img.parentNode.replaceChild( svg, img );
				var shapes = svg.querySelectorAll( 'path, circle, rect, ellipse, polygon, polyline, line' );
				var color = getComputedStyle( w ).color;
				shapes.forEach( function ( p ) {
					var len = 0;
					try { len = p.getTotalLength(); } catch ( e ) { len = 0; }
					if ( ! len ) { return; }
					var fill = getComputedStyle( p ).fill;
					p.style.stroke = ( fill && fill !== 'none' ) ? fill : color;
					p.style.strokeWidth = '1.5px';
					p.style.strokeDasharray = len + ' ' + len;
					p.style.strokeDashoffset = len;
					p.style.fillOpacity = '0';
					p.style.transition = 'stroke-dashoffset ' + dur + 's cubic-bezier(.45,.05,.55,.95), fill-opacity .8s ease ' + ( dur * 0.8 ).toFixed( 2 ) + 's';
				} );
				inView( w, function () {
					requestAnimationFrame( function () {
						shapes.forEach( function ( p ) { p.style.strokeDashoffset = '0'; p.style.fillOpacity = '1'; } );
					} );
				} );
			} ).catch( function () {} );
		}

		document.querySelectorAll( '.footer-wordmark[data-fwm-fx]' ).forEach( function ( w ) {
			var fx = w.getAttribute( 'data-fwm-fx' );
			if ( ! FX[ fx ] ) { return; }
			try { FX[ fx ]( w, takeConf( fx ) ); } catch ( e ) { /* one effect failing must not break the page */ }
		} );
	}

	if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', boot ); } else { boot(); }
} )();
