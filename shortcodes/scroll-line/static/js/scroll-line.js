/**
 * Scroll Line — runtime.
 *
 * Joins every Line Stop on the page into one path and draws it as the page scrolls. The route is worked out from
 * the page as it stands: between two stops the line runs down the free space beside a stop, or down the side of
 * the page, and crosses only in the gaps between blocks. Progress is kept per stop, not by height, because inside
 * a shape the line also goes up. Scrolling back undoes it.
 */
( function () {
	'use strict';

	var cfg = window.upwScrollLineCfg || {};
	var NS = 'http://www.w3.org/2000/svg';
	var editing = /[?&]fw-live-editor(-frame)?=/.test( window.location.search || '' );
	var calm = editing || ( cfg.reducedMotion !== false && ( typeof window.upwReduceMotion === 'function'
		? window.upwReduceMotion()
		: !! window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) );
	var live = null;

	function json( el, name ) { try { return JSON.parse( el.getAttribute( name ) ) || {}; } catch ( e ) { return {}; } }
	function n( v ) { return Math.round( v * 10 ) / 10; }

	// Straight runs through the points, with rounded corners. Starts at the pen's place, so no M.
	function run( pts, R ) {
		var p = pts.filter( function ( a, i ) { return ! i || Math.hypot( a[ 0 ] - pts[ i - 1 ][ 0 ], a[ 1 ] - pts[ i - 1 ][ 1 ] ) > .5; } );
		// A point in the middle of a straight run is no corner: it would only make the next one tighter.
		p = p.filter( function ( b, i ) {
			var a = p[ i - 1 ], c = p[ i + 1 ];
			return ! a || ! c || ! ( ( Math.abs( a[ 0 ] - b[ 0 ] ) < .5 && Math.abs( b[ 0 ] - c[ 0 ] ) < .5 ) || ( Math.abs( a[ 1 ] - b[ 1 ] ) < .5 && Math.abs( b[ 1 ] - c[ 1 ] ) < .5 ) );
		} );
		var o = '';
		for ( var i = 1; i < p.length; i++ ) {
			var a = p[ i - 1 ], b = p[ i ], c = p[ i + 1 ];
			if ( ! c ) { o += 'L' + n( b[ 0 ] ) + ' ' + n( b[ 1 ] ); break; }
			var u = Math.hypot( b[ 0 ] - a[ 0 ], b[ 1 ] - a[ 1 ] ), v = Math.hypot( c[ 0 ] - b[ 0 ], c[ 1 ] - b[ 1 ] );
			var r = Math.min( R, u / ( i > 1 ? 2 : 1 ), v / ( i < p.length - 2 ? 2 : 1 ) ), q = .56;
			var A = [ b[ 0 ] - ( b[ 0 ] - a[ 0 ] ) / u * r, b[ 1 ] - ( b[ 1 ] - a[ 1 ] ) / u * r ];
			var B = [ b[ 0 ] + ( c[ 0 ] - b[ 0 ] ) / v * r, b[ 1 ] + ( c[ 1 ] - b[ 1 ] ) / v * r ];
			o += 'L' + n( A[ 0 ] ) + ' ' + n( A[ 1 ] ) + 'C' + [ A[ 0 ] + ( b[ 0 ] - A[ 0 ] ) * q, A[ 1 ] + ( b[ 1 ] - A[ 1 ] ) * q, B[ 0 ] + ( b[ 0 ] - B[ 0 ] ) * q, B[ 1 ] + ( b[ 1 ] - B[ 1 ] ) * q, B[ 0 ], B[ 1 ] ].map( n ).join( ' ' );
		}
		return o;
	}

	// Where the path is after a given length, worked out once: asking the browser measures the whole path each time.
	function points( d, total ) {
		var v = d.match( /[MLC]|-?\d+(\.\d+)?/g ) || [], out = [], x = 0, y = 0, len = 0, i = 0, c = 'M';
		var to = function ( a, b ) { if ( out.length ) { len += Math.hypot( a - x, b - y ); } out.push( [ len, x = a, y = b ] ); };
		while ( i < v.length ) {
			if ( /[MLC]/.test( v[ i ] ) ) { c = v[ i++ ]; }
			if ( c !== 'C' ) { to( +v[ i ], +v[ i + 1 ] ); i += 2; continue; }
			var p = v.slice( i, i + 6 ).map( Number ), x0 = x, y0 = y;
			for ( var k = 1; k <= 24; k++ ) {
				var t = k / 24, u = 1 - t, a = u * u * u, b = 3 * u * u * t, e = 3 * u * t * t, f = t * t * t;
				to( a * x0 + b * p[ 0 ] + e * p[ 2 ] + f * p[ 4 ], a * y0 + b * p[ 1 ] + e * p[ 3 ] + f * p[ 5 ] );
			}
			i += 6;
		}
		out.forEach( function ( q ) { q[ 0 ] *= total / len; } );
		return out;
	}
	function along( pts, l ) {
		var lo = 0, hi = pts.length - 1;
		while ( hi - lo > 1 ) { var m = ( lo + hi ) >> 1; if ( pts[ m ][ 0 ] <= l ) { lo = m; } else { hi = m; } }
		var a = pts[ lo ], b = pts[ hi ], t = b[ 0 ] > a[ 0 ] ? Math.max( 0, Math.min( 1, ( l - a[ 0 ] ) / ( b[ 0 ] - a[ 0 ] ) ) ) : 0;
		return [ a[ 1 ] + ( b[ 1 ] - a[ 1 ] ) * t, a[ 2 ] + ( b[ 2 ] - a[ 2 ] ) * t ];
	}

	function Line( el ) {
		var set = json( el, 'data-line' );
		var svg = document.createElementNS( NS, 'svg' ), path = document.createElementNS( NS, 'path' ), dot = document.createElementNS( NS, 'circle' );
		svg.setAttribute( 'class', 'sc-sline__svg' );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.setAttribute( 'focusable', 'false' );
		svg.appendChild( path );
		if ( set.dot ) { svg.appendChild( dot ); }
		var color = getComputedStyle( el ).getPropertyValue( '--sl-color' ).trim() || 'var(--color-primary, currentColor)';
		path.style.stroke = dot.style.fill = color;

		var stops = [], root, total = 0, keys = [], first = 0, cur = 0, timed = 0, raf = 0, last = 0, watch, queued = 0, gone = false, top = 0, spots = [];

		function collect() {
			stops = [].filter.call( document.querySelectorAll( '.sc-lstop[data-stop]' ), function ( s ) { return s.offsetParent !== null || s.classList.contains( 'sc-lstop--away' ); } ).map( function ( s ) {
				var o = json( s, 'data-stop' ), box = s.querySelector( '.sc-lstop__art' );
				// The still drawing of an own path gets the path's real frame.
				if ( o.kind === 'custom' && ! o.target ) { var g = s.querySelector( 'path' ).getBBox(); if ( g.width ) { s.querySelector( 'svg' ).setAttribute( 'viewBox', [ g.x, g.y, g.width, g.height ].join( ' ' ) ); } }
				if ( o.target ) { try { box = document.querySelector( o.target ); } catch ( e ) { box = null; } }
				return { el: s, o: o, box: box, d: s.querySelector( 'path' ).getAttribute( 'd' ), vh: s.querySelector( 'svg' ).viewBox.baseVal.height };
			} ).filter( function ( s ) { return s.box && s.box.getClientRects().length; } );
			return stops.length;
		}

		// The block of the page that holds every stop: its children are the blocks the line crosses between.
		function frame() {
			var r = stops[ 0 ].box.parentElement;
			stops.forEach( function ( s ) { while ( ! r.contains( s.box ) ) { r = r.parentElement; } } );
			stops.group = r;
			while ( r !== document.body && r.getBoundingClientRect().width < document.documentElement.clientWidth * .98 ) { r = r.parentElement; }
			return r;
		}

		// One shape, moved and scaled to its box. Returns its path (no M) and its two ends.
		function shape( s, b ) {
			var x0, y0, d, W = b.r - b.x, mirror = s.o.flip;
			var at = function ( x ) { return mirror ? b.x + b.r - x : x; };
			if ( s.o.kind === 'line' || s.o.kind === 'pulse' ) {
				var y = s.o.target ? b.b : s.o.kind === 'line' ? ( b.y + b.b ) / 2 : b.b - ( b.b - b.y ) * .19, x = b.x + W * .02;
				d = '';
				if ( s.o.kind === 'pulse' ) {
					var q = ( s.o.target ? Math.max( 56, Math.min( 140, window.innerWidth * .1 ) ) : b.b - b.y ) / 140, yy = y;
					d = 'L' + n( at( x ) ) + ' ' + n( y );
					[ [ 14, -20 ], [ 16, 20 ], [ 18, 0 ], [ 12, 14 ], [ 22, -124 ], [ 24, 134 ], [ 16, -24 ], [ 20, 0 ] ].forEach( function ( m ) { x += m[ 0 ] * q; yy += m[ 1 ] * q; d += 'L' + n( at( x ) ) + ' ' + n( yy ); } );
				}
				return { d: d + 'L' + n( at( b.r ) ) + ' ' + n( y ), a: [ at( b.x ), y ], z: [ at( b.r ), y ], y0: y, y1: y, flat: true };
			}
			if ( s.o.kind === 'custom' ) {
				// Any path commands: read off as a run of points, fitted to the box.
				if ( ! s.pts ) {
					var t = document.createElementNS( NS, 'path' ), box = [ 1e9, 1e9, -1e9, -1e9 ];
					t.setAttribute( 'd', s.d );
					var len = t.getTotalLength(), N = Math.min( 600, Math.max( 60, Math.round( len / 2 ) ) );
					s.pts = [];
					for ( var i = 0; i <= N && len; i++ ) {
						var p = t.getPointAtLength( len * i / N );
						s.pts.push( [ p.x, p.y ] );
						box = [ Math.min( box[ 0 ], p.x ), Math.min( box[ 1 ], p.y ), Math.max( box[ 2 ], p.x ), Math.max( box[ 3 ], p.y ) ];
					}
					s.bb = box;
				}
				if ( ! s.pts.length ) { return null; }
				var bw = s.bb[ 2 ] - s.bb[ 0 ] || 1, bh = s.bb[ 3 ] - s.bb[ 1 ] || 1, c = Math.min( W / bw, ( b.b - b.y ) / bh );
				x0 = b.x + ( W - bw * c ) / 2; y0 = b.y + ( b.b - b.y - bh * c ) / 2;
				var fit = s.pts.map( function ( p ) { return [ at( x0 + ( p[ 0 ] - s.bb[ 0 ] ) * c ), y0 + ( p[ 1 ] - s.bb[ 1 ] ) * c ]; } );
				return { d: fit.slice( 1 ).map( function ( p ) { return 'L' + n( p[ 0 ] ) + ' ' + n( p[ 1 ] ); } ).join( '' ), a: fit[ 0 ], z: fit[ fit.length - 1 ], y0: y0, y1: y0 + bh * c };
			}
			var k = Math.min( W / 400, ( b.b - b.y ) / s.vh ), j = 0, all = [];
			x0 = b.x + ( W - 400 * k ) / 2; y0 = b.y + ( b.b - b.y - s.vh * k ) / 2;
			d = s.d.replace( /-?\d+(\.\d+)?/g, function ( v ) { v = j++ % 2 ? y0 + v * k : at( x0 + v * k ); all.push( v ); return n( v ) + ' '; } );
			return { d: d.replace( /^M[^LC]*/, '' ), a: [ all[ 0 ], all[ 1 ] ], z: [ all[ all.length - 2 ], all[ all.length - 1 ] ], y0: y0, y1: y0 + s.vh * k };
		}

		function build() {
			queued = 0;
			if ( gone ) { return; }
			if ( ! document.contains( el ) || ! collect() ) { stop(); return; }
			var r0 = frame();
			if ( r0 !== root ) {
				root = r0;
				if ( getComputedStyle( root ).position === 'static' ) { root.style.position = 'relative'; }
				root.appendChild( svg );
				observe();
			}
			stops.forEach( function ( s ) { s.el.classList.remove( 'is-still' ); } );

			var m = root.getBoundingClientRect(), W = m.width, vw = window.innerWidth, phone = vw < 768, H = m.height;
			var rect = function ( e ) { var r = e.getBoundingClientRect(); return { x: r.left - m.left, y: r.top - m.top, r: r.right - m.left, b: r.bottom - m.top }; };
			var sw = set.width[ phone ? 2 : vw < 1200 ? 1 : 0 ], R = set.corner[ phone ? 1 : 0 ], edge = set.edge[ phone ? 1 : 0 ];
			var group = stops.group;

			// Content only: the boxes beside and above a stop, not its own containers, not things that take no room.
			function beside( node ) {
				return [].filter.call( node.parentElement ? node.parentElement.children : [], function ( e ) {
					if ( e === node || e === svg || e === el ) { return false; }
					var r = e.getBoundingClientRect();
					if ( r.width < 2 || r.height < 2 ) { return false; }
					var p = getComputedStyle( e ).position;
					return p !== 'fixed' && ( p !== 'absolute' || e.textContent.trim() !== '' || !! e.querySelector( 'img,video' ) );
				} ).map( rect );
			}
			// The side of the page, halfway between the screen's edge and the content.
			var inner = W;
			stops.forEach( function ( s ) {
				s.b = rect( s.box );
				s.s = shape( s, s.b );
				s.block = s.box;
				while ( s.block !== group && s.block.parentElement !== group ) { s.block = s.block.parentElement; }
				for ( var e = s.box; e && e !== root; e = e.parentElement ) {
					beside( e ).concat( [ rect( e ) ] ).forEach( function ( r ) {
						// How far in the content starts; a box that fills the width says nothing about it.
						if ( r.x > 2 ) { inner = Math.min( inner, r.x ); }
						if ( W - r.r > 2 ) { inner = Math.min( inner, W - r.r ); }
					} );
				}
			} );
			stops = stops.filter( function ( s ) { return s.s; } );
			if ( ! stops.length ) { return; }
			var side = edge || Math.max( sw * .8, Math.min( inner / 2, W * .08 ) );
			var margin = function ( left ) { return left ? side : W - side; };

			// The free space to one side of a stop: where the line can go up or down next to it.
			function lane( s, end, forced ) {
				var p = s.s[ end ], left = Math.abs( p[ 0 ] - s.b.x ) <= Math.abs( s.b.r - p[ 0 ] ), near = p[ 0 ], lim = margin( left ), found = false;
				for ( var e = s.box; e && e !== group && forced !== 'edge'; e = e.parentElement ) {
					beside( e ).forEach( function ( r ) {
						if ( r.b <= s.b.y + 2 || r.y >= s.b.b - 2 ) { return; }
						if ( left && r.r <= s.b.x + 2 && ( ! found || r.r > lim ) ) { lim = r.r; found = true; }
						if ( ! left && r.x >= s.b.r - 2 && ( ! found || r.x < lim ) ) { lim = r.x; found = true; }
					} );
				}
				var o = { left: left, edge: ! found, lo: Math.min( lim, near ), hi: Math.max( lim, near ), x: found ? ( lim + near ) / 2 : lim };
				if ( found && o.hi - o.lo < sw * 2 ) { o.x = ( lim + near ) / 2; }
				if ( ! found ) { o.x = left ? Math.min( lim, near ) : Math.max( lim, near ); }
				return o;
			}
			// Going up (or down) from a stop inside its block: the first thing in the way, and the gap before it.
			function wall( s, x, up ) {
				for ( var e = s.box; e && e !== s.block && e !== group; e = e.parentElement ) {
					var me = rect( e ), hit = null;
					beside( e ).forEach( function ( r ) {
						if ( r.x > x + sw || r.r < x - sw ) { return; }
						if ( up && r.b <= me.y + 2 ) { hit = hit === null ? r.b : Math.max( hit, r.b ); }
						if ( ! up && r.y >= me.b - 2 ) { hit = hit === null ? r.y : Math.min( hit, r.y ); }
					} );
					if ( hit !== null ) { return ( hit + ( up ? me.y : me.b ) ) / 2; }
				}
				return null;
			}
			// Where the content of a block begins and ends: the line crosses halfway between two of them.
			function inside( s, up ) {
				var r = rect( s.block ), c = getComputedStyle( s.block );
				return up ? r.y + ( parseFloat( c.paddingTop ) || 0 ) : r.b - ( parseFloat( c.paddingBottom ) || 0 );
			}
			function between( A, B ) {
				var la = lane( A, 'z', A.o.leave ), lb = lane( B, 'a', B.o.enter ), a = A.s.z, b = B.s.a;
				var same = A.block === B.block, far = false, ya, yb;
				if ( same ) {
					ya = yb = B.b.y > A.b.b ? ( A.b.b + B.b.y ) / 2 : Math.max( A.b.b, B.b.b ) + Math.max( R / 2, sw * 3 );
				} else {
					var ra = rect( A.block ), rb = rect( B.block );
					far = rb.y - ra.b > 8;
					ya = ( inside( A, false ) + ( far ? ra.b : inside( B, true ) ) ) / 2;
					yb = far ? ( rb.y + inside( B, true ) ) / 2 : ya;
					// Two blocks with no room between them: along their border.
					if ( far && ya <= inside( A, false ) ) { ya = ra.b; }
				}
				// One lane for both, when the free spaces meet and nothing stands in it.
				var lo = Math.max( la.lo, lb.lo ), hi = Math.min( la.hi, lb.hi ), x = null;
				if ( la.edge && lb.edge && la.left === lb.left ) { x = la.x; }
				else if ( hi - lo > sw * 2 && ! la.edge && ! lb.edge ) { x = ( lo + hi ) / 2; }
				var wa = wall( A, x === null ? la.x : x, false ), wb = wall( B, x === null ? lb.x : x, true );
				if ( wa !== null && ! same ) { ya = wa; far = true; }
				if ( wb !== null && ! same ) { yb = wb; far = true; }
				if ( x !== null && ( ! far || la.edge ) ) { return [ a, [ x, a[ 1 ] ], [ x, b[ 1 ] ], b ]; }
				if ( ! far ) { return [ a, [ la.x, a[ 1 ] ], [ la.x, ya ], [ lb.x, ya ], [ lb.x, b[ 1 ] ], b ]; }
				if ( la.edge ) { return [ a, [ la.x, a[ 1 ] ], [ la.x, yb ], [ lb.x, yb ], [ lb.x, b[ 1 ] ], b ]; }
				if ( lb.edge ) { return [ a, [ la.x, a[ 1 ] ], [ la.x, ya ], [ lb.x, ya ], [ lb.x, b[ 1 ] ], b ]; }
				x = margin( la.x + lb.x < W );
				return [ a, [ la.x, a[ 1 ] ], [ la.x, ya ], [ x, ya ], [ x, yb ], [ lb.x, yb ], [ lb.x, b[ 1 ] ], b ];
			}

			// The one path, and how long it is at each stop.
			var d, marks = [], vh = window.innerHeight;
			var length = function () { path.setAttribute( 'd', d ); return path.getTotalLength(); };
			stops.forEach( function ( s, i ) {
				var a = s.s.a;
				if ( ! i ) {
					var left = a[ 0 ] - s.b.x <= s.b.r - a[ 0 ];
					d = 'M' + ( set.begin === 'edge' ? ( left ? -sw : W + sw ) : n( a[ 0 ] ) ) + ' ' + n( a[ 1 ] ) + 'L' + n( a[ 0 ] ) + ' ' + n( a[ 1 ] );
				} else {
					d += run( between( stops[ i - 1 ], s ), R );
				}
				var l = i ? length() : 0;
				d += s.s.d;
				var h = s.s.y1 - s.s.y0;
				marks.push( [ s.s.flat ? s.s.y1 - vh * .12 : s.s.y0 + h * .22, l ], [ s.s.y1 + h * .02, length() ] );
			} );
			total = marks[ marks.length - 1 ][ 1 ];
			if ( set.dot ) { spots = points( d, total ); }

			// When each length is due, as the pen's place on the page: always later than the one before, and the last
			// one while there is still page left to scroll.
			top = m.top + window.pageYOffset;
			var pen0 = vh * set.pen - top;
			var end = document.documentElement.scrollHeight - vh + pen0 - 4;
			var seen = top + stops[ 0 ].s.y0 < vh;
			first = set.intro && seen ? marks[ 1 ][ 1 ] : 0;
			if ( set.intro && seen ) { marks.shift(); marks[ 0 ][ 0 ] = Math.max( marks[ 0 ][ 0 ], pen0 ); }
			marks.forEach( function ( k, i ) { if ( i ) { k[ 0 ] = Math.max( k[ 0 ], marks[ i - 1 ][ 0 ] + 40 ); } } );
			for ( var i = marks.length - 1, cap = end; i >= 0; i--, cap -= 40 ) { if ( marks[ i ][ 0 ] > cap ) { marks[ i ][ 0 ] = cap; } }
			keys = marks;

			svg.setAttribute( 'width', W );
			svg.setAttribute( 'height', H );
			path.style.strokeWidth = sw;
			dot.setAttribute( 'r', sw * 1.15 );
			path.style.strokeDasharray = total + ' ' + ( total + 9 );
			if ( calm ) { cur = total; } else { cur = Math.min( cur, total ); }
			paint();
			wake();
		}

		function goal() {
			var y = window.innerHeight * set.pen - top + window.pageYOffset; // top is kept from the build: measuring here would cost a layout a frame
			if ( y <= keys[ 0 ][ 0 ] ) { return keys[ 0 ][ 1 ]; }
			for ( var i = 1; i < keys.length; i++ ) {
				if ( y < keys[ i ][ 0 ] ) {
					var a = keys[ i - 1 ], b = keys[ i ];
					return a[ 1 ] + ( b[ 1 ] - a[ 1 ] ) * ( y - a[ 0 ] ) / ( b[ 0 ] - a[ 0 ] );
				}
			}
			return total;
		}

		function paint() {
			// Nothing drawn yet = nothing seen: a round cap would leave a spot.
			path.style.visibility = cur < .5 ? 'hidden' : '';
			path.style.strokeDashoffset = total - cur;
			if ( set.dot ) {
				var p = along( spots, cur );
				dot.setAttribute( 'cx', p[ 0 ] );
				dot.setAttribute( 'cy', p[ 1 ] );
				dot.style.opacity = cur > .5 && cur < total - 2 ? 1 : 0;
			}
		}

		function tick( now ) {
			raf = 0;
			if ( gone || ! keys.length ) { return; }
			var dt = Math.min( 50, now - last || 16 ), g = goal();
			last = now;
			timed = Math.min( 1, timed + dt / 1500 );
			// The first stop draws itself on load; scrolling takes over as soon as it is ahead.
			if ( first && timed < 1 && g <= first ) { cur = Math.max( cur, first * ( 1 - Math.pow( 1 - timed, 2.2 ) ) ); }
			else { cur += ( g - cur ) * ( 1 - Math.exp( -dt / 120 ) ); if ( Math.abs( g - cur ) < .4 ) { cur = g; } }
			paint();
			if ( cur !== g || ( first && timed < 1 && g <= first ) ) { raf = requestAnimationFrame( tick ); }
		}
		function wake() {
			if ( ! calm && ! raf && ! gone ) { last = performance.now(); raf = requestAnimationFrame( tick ); }
		}
		function again() { if ( ! queued && ! gone ) { queued = requestAnimationFrame( build ); } }

		function observe() {
			if ( ! window.ResizeObserver ) { return; }
			if ( watch ) { watch.disconnect(); }
			watch = new ResizeObserver( again );
			watch.observe( root );
			watch.observe( document.body ); // something above the line may open or close
			stops.forEach( function ( s ) { watch.observe( s.box ); if ( s.box.parentElement ) { watch.observe( s.box.parentElement ); } } );
		}
		function stop() {
			gone = true;
			if ( watch ) { watch.disconnect(); }
			window.removeEventListener( 'scroll', wake );
			window.removeEventListener( 'resize', again );
			window.removeEventListener( 'load', again );
			if ( svg.parentNode ) { svg.parentNode.removeChild( svg ); }
		}

		window.addEventListener( 'scroll', wake, { passive: true } );
		window.addEventListener( 'resize', again );
		window.addEventListener( 'load', again );
		if ( document.fonts && document.fonts.ready ) { document.fonts.ready.then( again ); }
		build();
		return { el: el, stop: stop };
	}

	function start() {
		var el = document.querySelector( '.sc-sline[data-line]' ); // one per page: the first
		if ( live ) { live.stop(); live = null; }
		if ( editing ) { [].forEach.call( document.querySelectorAll( '.sc-sline' ), function ( e ) { e.classList.add( 'is-edit' ); } ); }
		if ( el && ! document.body.classList.contains( 'wp-admin' ) ) {
			live = Line( el );
		} else {
			[].forEach.call( document.querySelectorAll( '.sc-lstop' ), function ( s ) { s.classList.add( 'is-still' ); } );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
	// Views rendered into an open page (the editors' previews) call every fwShortcodeInit entry.
	window.fwShortcodeInit = window.fwShortcodeInit || [];
	window.fwShortcodeInit.push( function () { start(); } );
}() );
