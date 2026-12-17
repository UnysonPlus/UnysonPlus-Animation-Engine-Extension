/**
 * Hanging Badge and Passes on a Strap — runtime.
 *
 * The badge is one weight on an elastic cord (the clip) with the card swinging below it and a twist around the cord
 * for the turn; the two printed straps are soft ropes drawn from the top edge to the clip. The passes are small
 * pendulums on one rope across the page. One loop drives everything, at a fixed step, and stops when nothing moves
 * or nothing is on screen.
 */
( function () {
	'use strict';

	var cfg = window.upwHangCfg || {};
	var NS = 'http://www.w3.org/2000/svg';
	var editing = /[?&]fw-live-editor(-frame)?=/.test( window.location.search || '' );
	var calm = editing || ( cfg.reducedMotion !== false && ( typeof window.upwReduceMotion === 'function'
		? window.upwReduceMotion()
		: !! window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) );
	var H = 1 / 120, G = 2600, PI = Math.PI;
	var all = [], busy = [], raf = 0, last = 0, acc = 0, uid = 0, lastY = 0, bound = false;

	function clamp( v, a, b ) { return Math.max( a, Math.min( b, v ) ); }
	function json( el ) { try { return JSON.parse( el.getAttribute( 'data-hang' ) ) || {}; } catch ( e ) { return {}; } }
	function device() { var w = window.innerWidth; return w >= 1200 ? 0 : ( w >= 768 ? 1 : 2 ); }
	function make( name, attrs, parent ) {
		var e = document.createElementNS( NS, name );
		Object.keys( attrs ).forEach( function ( k ) { e.setAttribute( k, attrs[ k ] ); } );
		parent.appendChild( e );
		return e;
	}

	/* ---- the printed strap ---- */

	function strap( svg, text, W ) {
		var id = 'sc-hang-' + ( ++uid ), g = make( 'g', {}, svg ), tp = null, filled = 0, drawn = '';
		var unit = text ? text.replace( /\s*[•|·]\s*$/, '' ).replace( /\s+/g, ' ' ) + '\u00a0\u00a0•\u00a0\u00a0' : '';
		var paths = [ [ 'e', W ], [ '', W - 3 ], [ 'k', W - 3 ], [ 's', W - 6 ], [ '', W - 9 ], [ 'k', W - 9 ], [ 'l', W * .3 ] ].map( function ( p ) {
			return make( 'path', { 'class': p[ 0 ], 'stroke-width': p[ 1 ] }, g );
		} );
		paths[ 0 ].id = id;
		if ( unit ) {
			var t = make( 'text', { 'font-size': W * .5, dy: W * .18 }, g );
			tp = make( 'textPath', { href: '#' + id }, t );
		}
		return {
			draw: function ( d ) {
				if ( d === drawn ) { return; }
				drawn = d;
				for ( var i = 0; i < paths.length; i++ ) { paths[ i ].setAttribute( 'd', d ); }
			},
			// Enough text for this length, and some more for a strap that is being pulled.
			fill: function ( len ) {
				var n = tp ? Math.ceil( ( len + 300 ) / ( unit.length * W * .3 ) ) : 0;
				if ( n > filled ) { filled = n; tp.textContent = new Array( n + 1 ).join( unit ); }
			}
		};
	}
	function curve( P ) {
		var d = 'M' + P[ 0 ].x.toFixed( 1 ) + ' ' + P[ 0 ].y.toFixed( 1 ), n = P.length - 1;
		for ( var i = 1; i < n; i++ ) {
			d += 'Q' + P[ i ].x.toFixed( 1 ) + ' ' + P[ i ].y.toFixed( 1 ) + ' ' + ( ( P[ i ].x + P[ i + 1 ].x ) / 2 ).toFixed( 1 ) + ' ' + ( ( P[ i ].y + P[ i + 1 ].y ) / 2 ).toFixed( 1 );
		}
		return d + 'L' + P[ n ].x.toFixed( 1 ) + ' ' + P[ n ].y.toFixed( 1 );
	}

	/* ---- a soft rope between two points ---- */

	function Rope( n ) {
		this.P = [];
		for ( var i = 0; i < n; i++ ) { this.P.push( { x: 0, y: 0, ox: 0, oy: 0 } ); }
	}
	Rope.prototype.lay = function ( a, b ) {
		var n = this.P.length - 1;
		this.P.forEach( function ( p, i ) {
			p.x = p.ox = a.x + ( b.x - a.x ) * i / n;
			p.y = p.oy = a.y + ( b.y - a.y ) * i / n;
		} );
	};
	Rope.prototype.step = function ( a, b, len, g ) {
		var P = this.P, n = P.length - 1, s = Math.max( len, Math.hypot( b.x - a.x, b.y - a.y ) ) / n, i, k, p, q;
		for ( i = 0; i <= n; i++ ) {
			p = P[ i ];
			var vx = ( p.x - p.ox ) * .985, vy = ( p.y - p.oy ) * .985;
			p.ox = p.x; p.oy = p.y; p.x += vx; p.y += vy + g * H * H;
		}
		for ( k = 0; k < 14; k++ ) {
			P[ 0 ].x = a.x; P[ 0 ].y = a.y; P[ n ].x = b.x; P[ n ].y = b.y;
			for ( i = 0; i < n; i++ ) {
				p = P[ i ]; q = P[ i + 1 ];
				var dx = q.x - p.x, dy = q.y - p.y, l = Math.sqrt( dx * dx + dy * dy ) || 1, f = ( l - s ) / l / 2;
				p.x += dx * f; p.y += dy * f; q.x -= dx * f; q.y -= dy * f;
			}
		}
		P[ 0 ].x = a.x; P[ 0 ].y = a.y; P[ n ].x = b.x; P[ n ].y = b.y;
	};

	/* ---- the loop ---- */

	function tick( t ) {
		var dt = Math.min( .05, ( t - last ) / 1000 || 0 ), n = 0;
		last = t; acc += dt;
		while ( acc >= H && n++ < 8 ) { busy.forEach( function ( j ) { j.step(); } ); acc -= H; }
		if ( n > 8 ) { acc = 0; }
		busy = busy.filter( function ( j ) { j.draw(); return ! j.rest(); } );
		raf = busy.length ? requestAnimationFrame( tick ) : 0;
	}
	function wake( j ) {
		if ( calm || ! j.seen ) { return; }
		if ( busy.indexOf( j ) < 0 ) { busy.push( j ); }
		if ( ! raf ) { last = performance.now(); acc = 0; raf = requestAnimationFrame( tick ); }
	}

	/* ---- the badge ---- */

	var METAL = '<defs><linearGradient id="ID" x1="0" x2="1"><stop offset="0" stop-color="#77828b"/><stop offset=".45" stop-color="#f3f7f9"/><stop offset="1" stop-color="#6d7881"/></linearGradient></defs>' +
		'<rect x="11" y="0" width="42" height="24" rx="4" fill="url(#ID)"/><path d="M15 7h34M15 17h34" stroke="#59636b" stroke-width="1.5"/><rect x="27" y="22" width="10" height="11" rx="3" fill="url(#ID)"/>' +
		'<path d="M32 33c-9 0-12 6-12 13v14a12 12 0 0 0 24 0V46c0-7-3-13-12-13Zm0 7c4 0 5.5 3 5.5 7v13a5.5 5.5 0 0 1-11 0V47c0-4 1.5-7 5.5-7Z" fill="url(#ID)" stroke="#59636b" stroke-width=".7"/>';

	function Badge( root ) {
		var o = json( root ), q = function ( s ) { return root.querySelector( s ); };
		var svg = q( '.sc-hang__straps' ), body = q( '.sc-hang__body' ), card = q( '.sc-hang__card' ), wall = q( '.sc-hang__wall' ), turn = q( '.sc-hang__turn' );
		var sides = [ q( '.sc-hang__side--front' ), q( '.sc-hang__side--back' ) ];
		// The shine is a layer of its own that only slides: a value on the card would redraw the whole card each frame.
		var shine = sides.map( function ( f ) {
			var i = f.querySelector( '.sc-hang__shine' );
			if ( ! i ) { i = document.createElement( 'i' ); i.className = 'sc-hang__shine'; i.setAttribute( 'aria-hidden', 'true' ); f.appendChild( i ); }
			return i;
		} );
		svg.textContent = '';
		q( '.sc-hang__metal' ).innerHTML = METAL.replace( /ID/g, 'sc-hang-m' + ( ++uid ) );
		var bands = [ strap( svg, o.strap, 30 ), strap( svg, o.strap, 30 ) ], ropes = [ new Rope( 12 ), new Rope( 12 ) ];
		var W = 0, L = 0, A, a1, a2, rest, held = null, side = 0, quiet = 0, dropped = false, half = 0, from = 0;
		var s = { root: root, x: 0, y: 0, vx: 0, vy: 0, q: 0, vq: 0, f: 0, vf: 0, seen: false };

		// How far above the badge its section begins, when nothing stands in between: the straps come from there.
		function above() {
			var me = root.getBoundingClientRect(), top = me.top, e = root;
			while ( e.parentElement && e.parentElement !== document.body && e.parentElement.tagName !== 'MAIN' ) {
				if ( getComputedStyle( e ).position === 'sticky' ) { break; }
				var blocked = [].some.call( e.parentElement.children, function ( c ) {
					if ( c === e || c.tagName === 'SCRIPT' || c.tagName === 'STYLE' ) { return false; }
					var r = c.getBoundingClientRect();
					return r.height > 0 && r.bottom <= top + 1 && r.right > me.left && r.left < me.right;
				} );
				if ( blocked ) { break; }
				e = e.parentElement;
				top = Math.min( top, e.getBoundingClientRect().top );
				if ( e.offsetWidth >= document.documentElement.clientWidth - 2 ) { break; } // the full-width band itself
			}
			return clamp( me.top - top, 0, 400 );
		}

		function size() {
			var w = root.clientWidth, h = root.clientHeight, d = device(), phone = d === 2;
			W = Math.max( 110, Math.min( ( o.w || [ 350, 300, 236 ] )[ d ], w * .62, ( h - 200 ) / 1.45 ) );
			var tall = W * 1.45, up = above(), open = phone ? 62 : W * .24;
			root.style.setProperty( '--w', W.toFixed( 1 ) + 'px' );
			root.style.setProperty( '--h', tall.toFixed( 1 ) + 'px' );
			root.style.setProperty( '--hg-top', ( -up ).toFixed( 1 ) + 'px' );
			L = Math.max( phone ? 92 : 100, ( h - tall ) * ( phone ? .44 : .5 ) );
			if ( L + 40 + tall > h - 8 ) { L = Math.max( 60, h - tall - 48 ); }
			A = { x: w * ( phone ? .5 : o.place || .5 ), y: 0 };
			a1 = { x: A.x - open, y: -30 - up };
			a2 = { x: A.x + open, y: -30 - up };
			rest = { x: A.x, y: L };
			bands.forEach( function ( b ) { b.fill( lens()[ 0 ] + 200 ); } );
			sides.forEach( fit );
			origin();
		}
		function fit( face, i ) {
			var t = face.querySelector( '.sc-hang__name span' );
			if ( ! t ) { return; }
			// As large as asked for, but never wider than the card. The size is in % of the card's width.
			var now = parseFloat( getComputedStyle( t ).fontSize ), wide = t.offsetWidth;
			if ( now && wide ) { root.style.setProperty( i ? '--hb-name-back' : '--hb-name', Math.min( o.name || 46, now / wide * 88 ).toFixed( 2 ) ); }
		}
		// Where the scrolled distance for "turns over by itself" is counted from.
		function origin() {
			var e = root, r;
			while ( e && e !== document.body && getComputedStyle( e ).position !== 'sticky' ) { e = e.parentElement; }
			if ( e && e !== document.body ) {
				from = e.parentElement.getBoundingClientRect().top + window.scrollY;
			} else {
				r = root.getBoundingClientRect().top + window.scrollY - window.innerHeight;
				from = Math.max( 0, r );
			}
		}
		function ends() { return [ { x: s.x - 5, y: s.y - 8 }, { x: s.x + 5, y: s.y - 8 } ]; }
		function lens() { return [ a1, a2 ].map( function ( a ) { return Math.hypot( a.x - rest.x, a.y - rest.y ) + 1; } ); }
		function layRopes() { var e = ends(); ropes[ 0 ].lay( a1, e[ 0 ] ); ropes[ 1 ].lay( a2, e[ 1 ] ); }

		s.step = function () {
			var pvx = s.vx, pvy = s.vy, dx, dy, d;
			if ( held ) {
				var tx = held.x - held.gx, ty = held.y - held.gy, m = L + 10;
				dx = tx - A.x; dy = ty - A.y; d = Math.hypot( dx, dy ) || 1;
				if ( d > m ) { var k = ( m + 190 * ( 1 - Math.exp( -( d - m ) / 260 ) ) ) / d; tx = A.x + dx * k; ty = A.y + dy * k; }
				var nx = s.x + ( tx - s.x ) * .22, ny = s.y + ( ty - s.y ) * .22;
				s.vx = ( nx - s.x ) / H; s.vy = ( ny - s.y ) / H; s.x = nx; s.y = ny;
				s.vf += ( s.vx - pvx ) * .010;
			} else {
				dx = s.x - A.x; dy = s.y - A.y; d = Math.hypot( dx, dy ) || 1;
				var over = d - L, ax = 0, ay = G;
				if ( over > -6 ) {
					var f = G + over * 190, vr = ( s.vx * dx + s.vy * dy ) / d;
					if ( f > 0 ) { f += vr * 11; ax -= f * dx / d; ay -= f * dy / d; }
				}
				s.vx = ( s.vx + ax * H ) * .988; s.vy = ( s.vy + ay * H ) * .994;
				s.x += s.vx * H; s.y += s.vy * H;
			}
			var axc = ( s.vx - pvx ) / H, ayc = ( s.vy - pvy ) / H, ln = W * .95;
			s.vq += ( -( G + Math.max( -G * .5, -ayc ) ) / ln * Math.sin( s.q ) - axc / ln * Math.cos( s.q ) ) * H * ( held ? .8 : 1 );
			s.vq = clamp( s.vq * ( held ? .985 : .988 ), -14, 14 );
			s.q = clamp( s.q + s.vq * H, -1.3, 1.3 );
			s.vf += ( ( side * PI - s.f ) * 26 - s.vf * 3.4 ) * H;
			s.f += s.vf * H;
			var e = ends(), n = lens();
			ropes[ 0 ].step( a1, e[ 0 ], n[ 0 ], G * .8 );
			ropes[ 1 ].step( a2, e[ 1 ], n[ 1 ], G * .8 );
		};
		s.draw = function () {
			var tilt = clamp( s.vy * -.00022, -.35, .35 ), rot = 'rotateZ(' + ( -s.q ).toFixed( 4 ) + 'rad)';
			body.style.transform = 'translate3d(' + s.x.toFixed( 2 ) + 'px,' + s.y.toFixed( 2 ) + 'px,0) ' + rot;
			card.style.transform = 'rotateX(' + tilt.toFixed( 4 ) + 'rad) rotateY(' + s.f.toFixed( 4 ) + 'rad)';
			var gleam = 'translate3d(' + ( -.6154 * Math.min( 130, -22 + Math.abs( Math.sin( s.f ) ) * 110 + Math.abs( s.q ) * 110 ) ).toFixed( 2 ) + '%,0,0)';
			shine[ 0 ].style.transform = shine[ 1 ].style.transform = gleam;
			wall.style.transform = 'translate3d(' + ( s.x + 26 ).toFixed( 1 ) + 'px,' + ( s.y + 74 ).toFixed( 1 ) + 'px,0) ' + rot + ' scaleX(' + Math.max( .08, Math.abs( Math.cos( s.f ) ) ).toFixed( 3 ) + ')';
			bands[ 0 ].draw( curve( ropes[ 0 ].P ) );
			bands[ 1 ].draw( curve( ropes[ 1 ].P ) );
		};
		s.rest = function () {
			quiet = ! held && Math.abs( s.vx ) + Math.abs( s.vy ) < 1.2 && Math.abs( s.vq ) < .004 && Math.abs( s.q ) < .003 && Math.abs( s.vf ) < .004 && Math.abs( side * PI - s.f ) < .004 ? quiet + 1 : 0;
			return quiet > 20 || ! s.seen;
		};
		function settle() {
			s.x = A.x; s.y = L; s.vx = s.vy = s.vq = s.q = s.vf = 0; s.f = side * PI;
			layRopes();
			// The straps find their own hang, so they do not jump when they wake.
			for ( var i = 0, e = ends(), n = lens(); i < 240; i++ ) { ropes[ 0 ].step( a1, e[ 0 ], n[ 0 ], G * .8 ); ropes[ 1 ].step( a2, e[ 1 ], n[ 1 ], G * .8 ); }
			s.draw();
		}
		function drop() {
			dropped = true;
			s.x = A.x + W * .36; s.y = -40; s.vq = -1.6; s.f = -.9;
			layRopes(); s.draw();
		}
		function odd() { return Math.abs( side % 2 ) === 1; }
		function tell() {
			var b = odd();
			turn.textContent = b ? o.back : o.turn;
			sides.forEach( function ( f, i ) { f.toggleAttribute( 'inert', b !== ( i === 1 ) ); } );
		}
		function flip( to, push ) {
			side = to; tell();
			if ( calm ) { settle(); } else { s.vx += push || 0; wake( s ); }
		}
		function over( push ) { flip( side + ( side % 2 ? -1 : 1 ), push ); }
		function at( e ) { var r = svg.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; }

		card.addEventListener( 'pointerdown', function ( e ) {
			if ( e.button || editing ) { return; }
			var p = at( e );
			held = { x: p.x, y: p.y, gx: p.x - s.x, gy: p.y - s.y, sx: e.clientX, sy: e.clientY, far: 0 };
			try { card.setPointerCapture( e.pointerId ); } catch ( x ) {}
			card.classList.add( 'is-held' );
			wake( s );
		} );
		card.addEventListener( 'pointermove', function ( e ) {
			if ( ! held ) { return; }
			var p = at( e );
			held.x = p.x; held.y = p.y;
			held.far = Math.max( held.far, Math.hypot( e.clientX - held.sx, e.clientY - held.sy ) );
			wake( s );
		} );
		function letGo( e ) {
			if ( ! held ) { return; }
			var tap = held.far < 6 && e.type === 'pointerup';
			held = null;
			card.classList.remove( 'is-held' );
			if ( tap ) { over( 60 ); return; }
			if ( ! calm ) { flip( clamp( Math.round( ( s.f + s.vf * .16 ) / PI ), side - 2, side + 2 ) ); } // thrown round, or not
		}
		card.addEventListener( 'pointerup', letGo );
		card.addEventListener( 'pointercancel', letGo );
		turn.addEventListener( 'click', function () { over( 160 ); } );

		s.scroll = function ( d ) {
			if ( ! calm && s.seen && dropped ) { d = clamp( d, -90, 90 ); s.vx += d * 1.9; s.vy -= d * 2.6; wake( s ); }
			if ( o.at && ! editing && window.innerWidth >= ( o.min || 0 ) ) {
				var h = window.scrollY - from > window.innerHeight * o.at ? 1 : 0;
				if ( h !== half ) { half = h; if ( odd() !== !! h ) { flip( side + ( h ? 1 : -1 ) ); } }
			}
		};
		s.see = function ( yes ) {
			s.seen = yes;
			if ( yes && ! dropped && ! calm ) { drop(); }
			wake( s );
		};
		s.font = function () { sides.forEach( fit ); };
		s.size = function () { size(); if ( dropped || calm ) { settle(); } else { s.x = A.x; s.y = L; } };

		tell(); size(); settle();
		clip( root );
		return s;
	}

	// The card may be pulled past the edge of the screen: the band it hangs in must not start to scroll sideways.
	function clip( root ) {
		var e = root, full = document.documentElement.clientWidth - 2;
		while ( e.parentElement && e.parentElement !== document.body && e.offsetWidth < full ) { e = e.parentElement; }
		if ( getComputedStyle( e ).overflowX === 'visible' ) { e.style.overflowX = 'clip'; }
	}

	/* ---- the passes ---- */

	function Row( svg, items, text ) { // one strap pinned at both ends, with a pendulum for each card
		var N = 40, rope = new Rope( N + 1 ), band = strap( svg, text, 34 ), w, a, b, len, held = null, quiet = 0, s = { seen: false };
		var on = items.map( function ( e ) { return { e: e, tag: e.querySelector( '.sc-hang__tag' ), q: 0, v: 0, pv: 0, i: 0 }; } );
		s.on = on;
		s.lay = function ( width, top ) {
			w = width;
			on.forEach( function ( o, i ) { o.i = Math.round( N * ( w * ( i + .5 ) / on.length + 60 ) / ( w + 120 ) ); } );
			a = { x: -60, y: top + 4 }; b = { x: w + 60, y: top + 22 };
			len = Math.hypot( b.x - a.x, b.y - a.y ) * ( w < 560 ? 1.03 : 1.02 );
			rope.lay( a, b ); band.fill( len );
			for ( var i = 0; i < 700; i++ ) { rope.step( a, b, len, 900 ); }
			on.forEach( function ( o ) { o.q = o.v = o.pv = 0; } );
			s.draw();
		};
		s.step = function () {
			rope.step( a, b, len, 900 );
			on.forEach( function ( o ) {
				var p = rope.P[ o.i ], v = ( p.x - p.ox ) / H, ac = clamp( ( v - o.pv ) / H, -4000, 4000 );
				o.pv = v;
				if ( held && held.o === o ) {
					o.v = ( Math.atan2( held.x - p.x, Math.max( 30, held.y - p.y ) ) - held.off - o.q ) * 18;
				} else {
					o.v += ( -G / 210 * Math.sin( o.q ) - ac / 210 * Math.cos( o.q ) ) * H;
				}
				o.v *= .991;
				o.q = clamp( o.q + o.v * H, -1.4, 1.4 );
				p.x += Math.sin( o.q ) * o.v * o.v * .0025; // a wide swing tugs the strap, and so its neighbours
			} );
		};
		s.draw = function () {
			band.draw( curve( rope.P ) );
			on.forEach( function ( o ) {
				var p = rope.P[ o.i ];
				o.e.style.transform = 'translate3d(' + p.x.toFixed( 2 ) + 'px,' + p.y.toFixed( 2 ) + 'px,0) rotate(' + ( -o.q ).toFixed( 4 ) + 'rad)';
			} );
		};
		s.rest = function () {
			quiet = ! held && on.every( function ( o ) { return Math.abs( o.v ) < .006 && Math.abs( o.q ) < .004; } ) ? quiet + 1 : 0;
			return quiet > 30 || ! s.seen;
		};
		s.scroll = function ( d ) {
			if ( ! s.seen || calm ) { return; }
			d = clamp( d, -60, 60 );
			on.forEach( function ( o, i ) { o.v += d * .006 * ( i % 2 ? 1 : .7 ); } );
			wake( s );
		};
		s.push = function ( o, d ) { o.v += d * .035; wake( s ); };
		s.grab = function ( o, pt ) { var p = rope.P[ o.i ]; held = { o: o, x: pt.x, y: pt.y, off: Math.atan2( pt.x - p.x, Math.max( 30, pt.y - p.y ) ) - o.q }; wake( s ); };
		s.move = function ( pt ) { if ( held ) { held.x = pt.x; held.y = pt.y; wake( s ); } };
		s.free = function () { held = null; };
		return s;
	}

	function Passes( root ) {
		var o = json( root ), line = root.querySelector( '.sc-hang__line' ), svg = root.querySelector( '.sc-hang__straps' );
		var items = [].slice.call( root.querySelectorAll( '.sc-hang__pass' ) ), rows = [], per = 0, seen = false, px = 0;
		var s = { root: root };

		function at( e ) { var r = line.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; }
		function find( e ) {
			for ( var i = 0; i < rows.length; i++ ) {
				for ( var k = 0; k < rows[ i ].on.length; k++ ) { if ( rows[ i ].on[ k ].e === e ) { return [ rows[ i ], rows[ i ].on[ k ] ]; } }
			}
			return null;
		}
		items.forEach( function ( e ) {
			var tag = e.querySelector( '.sc-hang__tag' ), mine = null;
			if ( calm ) { return; }
			tag.addEventListener( 'pointerdown', function ( ev ) {
				if ( ev.button ) { return; }
				mine = find( e );
				if ( ! mine ) { return; }
				mine[ 0 ].grab( mine[ 1 ], at( ev ) );
				try { tag.setPointerCapture( ev.pointerId ); } catch ( x ) {}
				tag.classList.add( 'is-held' );
			} );
			tag.addEventListener( 'pointermove', function ( ev ) {
				var d = ev.clientX - px;
				px = ev.clientX;
				if ( mine ) { mine[ 0 ].move( at( ev ) ); return; }
				if ( ev.pointerType !== 'mouse' || Math.abs( d ) > 80 ) { return; }
				var f = find( e );
				if ( f ) { f[ 0 ].push( f[ 1 ], d ); }
			} );
			[ 'pointerup', 'pointercancel' ].forEach( function ( n ) {
				tag.addEventListener( n, function () { if ( mine ) { mine[ 0 ].free(); mine = null; tag.classList.remove( 'is-held' ); } } );
			} );
		} );

		s.size = function () {
			var n = ( o.cols || [ 6, 3, 2 ] )[ device() ], w = line.clientWidth, y = 0;
			if ( ! w ) { return; }
			if ( n !== per ) {
				per = n; svg.textContent = '';
				rows.forEach( function ( r ) { r.seen = false; } );
				rows = [];
				for ( var i = 0; i < items.length; i += n ) { rows.push( Row( svg, items.slice( i, i + n ), o.strap ) ); rows[ rows.length - 1 ].seen = seen; }
			}
			root.style.removeProperty( '--pw' );
			var want = parseFloat( getComputedStyle( items[ 0 ].querySelector( '.sc-hang__tag' ) ).width ), most = Math.max( 1, Math.min( n, items.length ) );
			if ( want > w / most - 14 ) { root.style.setProperty( '--pw', Math.max( 80, w / most - 14 ).toFixed( 1 ) + 'px' ); }
			var min = items[ 0 ].querySelector( '.sc-hang__tag' ), base = parseFloat( getComputedStyle( min ).minHeight ) || 0, taller = false;
			rows.forEach( function ( r ) {
				var tall = Math.max.apply( null, r.on.map( function ( c ) { return c.tag.offsetHeight; } ) );
				taller = taller || tall > base + 1;
				r.lay( w, y );
				y += .087 * w + 110 + Math.max( base, tall );
			} );
			line.style.height = taller ? y.toFixed( 1 ) + 'px' : '';
		};
		s.scroll = function ( d ) { rows.forEach( function ( r ) { r.scroll( d ); } ); };
		s.see = function ( yes ) { seen = yes; rows.forEach( function ( r ) { r.seen = yes; if ( yes ) { wake( r ); } } ); };
		s.size();
		return s;
	}

	/* ---- start ---- */

	var eye = window.IntersectionObserver ? new IntersectionObserver( function ( list ) {
		list.forEach( function ( e ) { all.forEach( function ( s ) { if ( s.root === e.target ) { s.see( e.isIntersecting ); } } ); } );
	} ) : null;
	var box = window.ResizeObserver ? new ResizeObserver( function ( list ) {
		list.forEach( function ( e ) { all.forEach( function ( s ) { if ( s.root === e.target ) { measure( s ); } } ); } );
	} ) : null;

	function measure( s, force ) {
		var key = s.root.clientWidth + 'x' + ( s.root.classList.contains( 'sc-hang--badge' ) ? s.root.clientHeight : '' ) + '/' + device();
		if ( ! force && key === s.key ) { return; }
		s.key = key;
		s.size();
	}
	function sweep() { // elements the editors have replaced
		all = all.filter( function ( s ) {
			if ( s.root.isConnected ) { return true; }
			s.see( false );
			if ( eye ) { eye.unobserve( s.root ); }
			if ( box ) { box.unobserve( s.root ); }
			return false;
		} );
	}
	function start() {
		sweep();
		if ( document.body.classList.contains( 'wp-admin' ) ) { return; }
		[].forEach.call( document.querySelectorAll( '.sc-hang[data-hang]' ), function ( root ) {
			if ( all.some( function ( s ) { return s.root === root; } ) ) { return; }
			root.classList.add( 'is-live' );
			var s = root.classList.contains( 'sc-hang--badge' ) ? Badge( root ) : Passes( root );
			all.push( s );
			s.key = root.clientWidth + 'x' + ( root.classList.contains( 'sc-hang--badge' ) ? root.clientHeight : '' ) + '/' + device();
			root.classList.add( 'is-ready' );
			var r = root.getBoundingClientRect();
			if ( r.bottom > 0 && r.top < window.innerHeight ) { s.see( true ); } // no frame with the badge already at rest
			if ( eye ) { eye.observe( root ); } else { s.see( true ); }
			if ( box ) { box.observe( root ); }
		} );
		if ( bound || ! all.length ) { return; }
		bound = true;
		lastY = window.scrollY;
		window.addEventListener( 'scroll', function () {
			var y = window.scrollY, d = y - lastY;
			lastY = y;
			all.forEach( function ( s ) { s.scroll( d ); } );
		}, { passive: true } );
		window.addEventListener( 'resize', function () { all.forEach( function ( s ) { measure( s ); } ); } );
		if ( document.fonts && document.fonts.ready ) {
			document.fonts.ready.then( function () { all.forEach( function ( s ) { if ( s.font ) { s.font(); } } ); } );
		}
		all.forEach( function ( s ) { s.scroll( 0 ); } ); // a page opened half-way down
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
