/*!
 * Product Builder (Unyson+ Animation Engine).
 * Visitors build a product by clicking its parts: each part drops onto the stack in its group's
 * place (the parts above lift to make room), side parts line up beside it, an order list keeps
 * the total, and the finish button drops the lid and hands the build to the cart, a form, a
 * link or an event. Parts are cut-out pictures positioned in % of the stage, so it scales.
 */
( function () {
	'use strict';

	var G = window.upwProductBuilderCfg || {};
	var T = G.i18n || {};
	var mq = window.matchMedia ? window.matchMedia( '(prefers-reduced-motion: reduce)' ) : null;
	function still() { return G.reducedMotion !== false && mq && mq.matches; }
	function fmt( s ) { var a = [].slice.call( arguments, 1 ), i = 0; return String( s || '' ).replace( /%(\d\$)?[sd]/g, function ( m, n ) { return n ? a[ parseInt( n, 10 ) - 1 ] : a[ i++ ]; } ); }
	function el( tag, cls, text ) { var e = document.createElement( tag ); if ( cls ) { e.className = cls; } if ( text != null ) { e.textContent = text; } return e; }

	function Builder( root ) {
		var c;
		try { c = JSON.parse( root.getAttribute( 'data-product-builder' ) || '{}' ); } catch ( e ) { return; }
		this.root = root;
		this.c = c;
		this.stage = root.querySelector( '.sc-pbuild__stage' );
		this.layer = root.querySelector( '.sc-pbuild__layer' );
		this.lid = root.querySelector( '.sc-pbuild__lid' );
		this.list = root.querySelector( '.sc-pbuild__list' );
		this.totalEl = root.querySelector( '.sc-pbuild__total strong' );
		this.hint = root.querySelector( '.sc-pbuild__hint' );
		this.finishBtn = root.querySelector( '.sc-pbuild__finish' );
		this.againBtn = root.querySelector( '.sc-pbuild__again' );
		this.doneEl = root.querySelector( '.sc-pbuild__done' );
		this.sr = root.querySelector( '.sc-pbuild__sr' );
		this.items = []; // { p: part index, el: img, seq }
		this.seq = 0;
		this.closed = false;
		this.busy = false;
		this.money = this.formatter();
		var self = this;

		// Prices in the visitor's own format.
		[].forEach.call( root.querySelectorAll( '[data-amount]' ), function ( n ) {
			var v = parseFloat( n.getAttribute( 'data-amount' ) ) || 0;
			n.textContent = ( n.classList.contains( 'sc-pbuild__price' ) ? '+' : '' ) + self.money( v );
		} );

		root.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( 'button' );
			if ( ! b || ! root.contains( b ) ) { return; }
			if ( b.classList.contains( 'sc-pbuild__opt' ) ) { self.choose( parseInt( b.getAttribute( 'data-part' ), 10 ) ); }
			else if ( b.classList.contains( 'sc-pbuild__x' ) ) { self.removeOne( parseInt( b.getAttribute( 'data-part' ), 10 ), true ); }
			else if ( b === self.finishBtn ) { self.finish(); }
			else if ( b === self.againBtn ) { self.reset( true ); }
		} );

		// Fetch the part pictures once the builder is near the screen, so a drop never shows an empty frame.
		var warm = function () { ( c.parts || [] ).forEach( function ( p ) { if ( p.img ) { var i = new Image(); i.decoding = 'async'; i.src = p.img; } } ); };
		if ( 'IntersectionObserver' in window ) {
			var io = new IntersectionObserver( function ( en ) { if ( en[ 0 ].isIntersecting ) { io.disconnect(); warm(); } }, { rootMargin: '400px' } );
			io.observe( root );
		} else { warm(); }

		this.reset( false );
	}

	Builder.prototype.formatter = function () {
		var c = this.c;
		try {
			var nf = new Intl.NumberFormat( c.locale || undefined, { style: 'currency', currency: c.currency || 'USD' } );
			return function ( v ) { return nf.format( v ); };
		} catch ( e ) {
			return function ( v ) { return ( c.currency || '' ) + ' ' + Number( v ).toFixed( 2 ); };
		}
	};

	Builder.prototype.group = function ( p ) { return this.c.groups[ this.c.parts[ p ].g ]; };
	Builder.prototype.qty = function ( p ) { var n = 0; this.items.forEach( function ( it ) { if ( it.p === p ) { n++; } } ); return n; };
	Builder.prototype.inGroup = function ( g ) { var c = this.c, n = 0; this.items.forEach( function ( it ) { if ( c.parts[ it.p ].g === g ) { n++; } } ); return n; };

	/** A click on a part's button. */
	Builder.prototype.choose = function ( p ) {
		if ( this.closed || this.busy || ! this.c.parts[ p ] ) { return; }
		var part = this.c.parts[ p ], g = this.group( p ), have = this.qty( p ), self = this;
		if ( g.pick === 'one' ) {
			if ( have ) {
				if ( ! g.required ) { this.removeOne( p, true ); }
				return;
			}
			this.items.filter( function ( it ) { return self.c.parts[ it.p ].g === part.g; } ).forEach( function ( it ) { self.drop( it, false ); } );
			this.add( p, true );
			return;
		}
		if ( have && ! g.repeat ) { this.removeOne( p, true ); return; }
		if ( g.max && this.inGroup( part.g ) >= g.max ) {
			this.say( fmt( T.max, g.max, g.name ) );
			this.flash( part.g );
			return;
		}
		this.add( p, true );
	};

	Builder.prototype.add = function ( p, animate ) {
		var part = this.c.parts[ p ], g = this.c.groups[ part.g ];
		var it = { p: p, seq: ++this.seq, el: null };
		if ( g.place !== 'list' && part.img ) {
			var img = el( 'img', 'sc-pbuild__part' );
			img.alt = '';
			img.decoding = 'async';
			img.draggable = false;
			img.src = part.img;
			it.el = img;
			if ( ! part.ar ) {
				var self = this;
				img.addEventListener( 'load', function () { if ( img.naturalWidth ) { part.ar = img.naturalHeight / img.naturalWidth; self.layout( false ); } } );
			}
			this.layer.appendChild( img );
		}
		this.items.push( it );
		this.layout( animate, it );
		this.update();
		if ( animate ) { this.say( fmt( T.added, part.name ) + ' ' + this.totalSay() ); }
	};

	/** Removes one of a part (the most recent). */
	Builder.prototype.removeOne = function ( p, animate ) {
		if ( this.closed || this.busy ) { return; }
		for ( var i = this.items.length - 1; i >= 0; i-- ) {
			if ( this.items[ i ].p === p ) {
				this.drop( this.items[ i ], animate );
				this.layout( animate );
				this.update();
				if ( animate ) { this.say( fmt( T.removed, this.c.parts[ p ].name ) + ' ' + this.totalSay() ); }
				return;
			}
		}
	};

	/** Takes an item off the stage: it lifts out and fades. The caller re-lays out the rest. */
	Builder.prototype.drop = function ( it, animate ) {
		var i = this.items.indexOf( it );
		if ( i < 0 ) { return; }
		this.items.splice( i, 1 );
		var img = it.el;
		if ( ! img ) { return; }
		if ( animate && ! still() && img.animate ) {
			img.style.zIndex = 50;
			var a = img.animate( [
				{ transform: 'translateY(0)', opacity: 1 },
				{ transform: 'translateY(-' + this.stage.clientHeight * 0.25 + 'px) scale(.92)', opacity: 0 }
			], { duration: 320 / this.c.speed, easing: 'cubic-bezier(.3,0,.8,.4)', fill: 'forwards' } );
			a.onfinish = function () { img.remove(); };
		} else {
			img.remove();
		}
	};

	/**
	 * Places every item. Stack parts sit in group order (then in the order they were added),
	 * each one higher by its "adds to the stack" share of its own height; side parts line up
	 * around the side spot. Units are fractions of the stage width, so it scales.
	 */
	Builder.prototype.layout = function ( animate, fresh ) {
		var c = this.c, self = this, R = c.ratio / 100;
		var byOrder = function ( a, b ) { var ga = c.parts[ a.p ].g, gb = c.parts[ b.p ].g; return ga - gb || a.seq - b.seq; };
		var stack = [], side = [];
		this.items.forEach( function ( it ) {
			if ( ! it.el ) { return; }
			( c.groups[ c.parts[ it.p ].g ].place === 'side' ? side : stack ).push( it );
		} );
		stack.sort( byOrder );
		side.sort( byOrder );

		var place = [];
		var y = ( c.stack[ 1 ] / 100 ) * R;
		stack.forEach( function ( it, i ) {
			var part = c.parts[ it.p ], w = part.w / 100, h = w * ( part.ar || 0.4 );
			place.push( { it: it, x: c.stack[ 0 ] / 100 - w / 2, y: y - h * ( part.s || 0 ) / 100, w: w, z: 10 + i } );
			y += h * ( part.h / 100 );
		} );
		var gap = c.side[ 2 ] / 100, total = 0;
		side.forEach( function ( it, i ) { total += c.parts[ it.p ].w / 100 + ( i ? gap : 0 ); } );
		var x = c.side[ 0 ] / 100 - total / 2;
		side.forEach( function ( it, i ) {
			var w = c.parts[ it.p ].w / 100;
			place.push( { it: it, x: x, y: ( c.side[ 1 ] / 100 ) * R, w: w, z: 10 + i } );
			x += w + gap;
		} );

		var motion = animate && ! still() && !! this.stage.animate;
		var before = new Map();
		if ( motion ) {
			place.forEach( function ( s ) { if ( s.it !== fresh && s.it.el.isConnected && s.it.el.style.left ) { before.set( s.it, s.it.el.getBoundingClientRect() ); } } );
		}
		place.forEach( function ( s ) {
			var st = s.it.el.style;
			st.left = ( s.x * 100 ) + '%';
			st.bottom = ( s.y / R * 100 ) + '%';
			st.width = ( s.w * 100 ) + '%';
			st.zIndex = s.z;
		} );
		if ( ! motion ) { return; }
		var sp = this.c.speed, b = this.c.bounce;
		place.forEach( function ( s ) {
			if ( s.it === fresh ) { self.arrive( s.it ); return; }
			var was = before.get( s.it );
			if ( ! was ) { return; }
			var now = s.it.el.getBoundingClientRect(), dx = was.left - now.left, dy = was.top - now.top;
			if ( Math.abs( dx ) < 0.5 && Math.abs( dy ) < 0.5 ) { return; }
			s.it.el.animate( [
				{ transform: 'translate(' + dx + 'px,' + dy + 'px)' },
				{ transform: 'translate(0,0)' }
			], { duration: 420 / sp, easing: b > 0 ? 'cubic-bezier(.3,1.35,.5,1)' : 'cubic-bezier(.3,0,.2,1)' } );
		} );
	};

	/** The entrance of a new part. */
	Builder.prototype.arrive = function ( it ) {
		var img = it.el, part = this.c.parts[ it.p ], H = this.stage.clientHeight, W = this.stage.clientWidth;
		var sp = this.c.speed, b = this.c.bounce, fall = H * 1.05, k;
		switch ( part.arrive ) {
			case 'float':
				k = [
					{ transform: 'translateY(-' + fall * 0.8 + 'px) rotate(-14deg)', opacity: 0, offset: 0 },
					{ transform: 'translateY(-' + fall * 0.45 + 'px) rotate(9deg)', opacity: 1, offset: 0.35 },
					{ transform: 'translateY(-' + fall * 0.15 + 'px) rotate(-5deg)', offset: 0.7 },
					{ transform: 'translateY(0) rotate(0)', offset: 1 }
				];
				img.animate( k, { duration: 1100 / sp, easing: 'cubic-bezier(.3,.1,.4,1)' } );
				return;
			case 'squeeze':
				img.animate( [
					{ clipPath: 'inset(0 100% 0 0)', transform: 'translateY(-' + H * 0.03 + 'px)' },
					{ clipPath: 'inset(0 0 0 0)', transform: 'translateY(0)' }
				], { duration: 700 / sp, easing: 'cubic-bezier(.4,0,.3,1)' } );
				return;
			case 'pour':
				img.animate( [
					{ clipPath: 'inset(100% 0 0 0)', opacity: 0.6 },
					{ clipPath: 'inset(0 0 0 0)', opacity: 1 }
				], { duration: 800 / sp, easing: 'cubic-bezier(.3,0,.3,1)' } );
				return;
			case 'slide':
				var r = img.getBoundingClientRect(), s = this.stage.getBoundingClientRect();
				var fromRight = ( r.left + r.width / 2 ) > ( s.left + s.width / 2 );
				img.animate( [
					{ transform: 'translateX(' + ( fromRight ? W : -W ) + 'px)', opacity: 0 },
					{ transform: 'translateX(0)', opacity: 1 }
				], { duration: 650 / sp, easing: b > 0 ? 'cubic-bezier(.25,1.3,.5,1)' : 'cubic-bezier(.2,0,.2,1)' } );
				return;
			case 'fade':
				img.animate( [ { opacity: 0, transform: 'scale(.94)' }, { opacity: 1, transform: 'scale(1)' } ], { duration: 450 / sp, easing: 'ease-out' } );
				return;
		}
		// Drop: falls with gravity, squashes on landing, bounces once and settles.
		var hop = H * 0.05 * b;
		k = [
			{ transform: 'translateY(-' + fall + 'px) scale(.98,1.04)', offset: 0, easing: 'cubic-bezier(.5,0,1,.6)' },
			{ transform: 'translateY(0) scale(1,1)', offset: 0.6 }
		];
		if ( b > 0 ) {
			k.push(
				{ transform: 'translateY(0) scale(' + ( 1 + 0.12 * b ) + ',' + ( 1 - 0.2 * b ) + ')', offset: 0.7, easing: 'cubic-bezier(.2,.6,.4,1)' },
				{ transform: 'translateY(-' + hop + 'px) scale(' + ( 1 - 0.03 * b ) + ',' + ( 1 + 0.05 * b ) + ')', offset: 0.84, easing: 'cubic-bezier(.5,0,.8,.5)' },
				{ transform: 'translateY(0) scale(1,1)', offset: 1 }
			);
		} else {
			k[ 1 ].offset = 1;
		}
		img.animate( k, { duration: ( b > 0 ? 820 : 500 ) / sp } );
	};

	Builder.prototype.total = function () {
		var c = this.c, t = c.base || 0;
		this.items.forEach( function ( it ) { t += c.parts[ it.p ].price || 0; } );
		return Math.round( t * 100 ) / 100;
	};
	Builder.prototype.totalSay = function () { return this.c.prices ? fmt( T.total, this.money( this.total() ) ) : ''; };

	/** The lines of the order, in group order: [{ p, group, name, qty, price }]. */
	Builder.prototype.lines = function () {
		var c = this.c, out = [], seen = {};
		this.items.slice().sort( function ( a, b ) { return c.parts[ a.p ].g - c.parts[ b.p ].g || a.seq - b.seq; } ).forEach( function ( it ) {
			if ( seen[ it.p ] ) { seen[ it.p ].qty++; return; }
			var part = c.parts[ it.p ];
			seen[ it.p ] = { p: it.p, group: c.groups[ part.g ].name, name: part.name, qty: 1, price: part.price || 0 };
			out.push( seen[ it.p ] );
		} );
		return out;
	};

	Builder.prototype.missing = function () {
		var self = this, out = [];
		this.c.groups.forEach( function ( g, i ) { if ( g.required && ! self.inGroup( i ) ) { out.push( i ); } } );
		return out;
	};

	/** Refreshes the buttons, the order list, the total and the finish button. */
	Builder.prototype.update = function () {
		var self = this, c = this.c, lines = this.lines();
		[].forEach.call( this.root.querySelectorAll( '.sc-pbuild__opt' ), function ( b ) {
			var p = parseInt( b.getAttribute( 'data-part' ), 10 ), q = self.qty( p ), badge = b.querySelector( '.sc-pbuild__qty' );
			b.setAttribute( 'aria-pressed', q ? 'true' : 'false' );
			if ( badge ) { badge.hidden = q < 2; badge.textContent = '×' + q; }
		} );
		if ( this.list ) {
			this.list.textContent = '';
			if ( ! lines.length ) { this.list.appendChild( el( 'li', 'is-empty', T.empty || '' ) ); }
			lines.forEach( function ( l ) {
				var li = el( 'li' ), name = el( 'span' );
				name.appendChild( el( 'small', '', l.group ) );
				name.appendChild( document.createTextNode( l.name + ( l.qty > 1 ? ' ×' + l.qty : '' ) ) );
				li.appendChild( name );
				if ( c.prices && l.price ) { li.appendChild( el( 'span', '', self.money( l.price * l.qty ) ) ); }
				var x = el( 'button', 'sc-pbuild__x', '×' );
				x.type = 'button';
				x.setAttribute( 'data-part', l.p );
				x.setAttribute( 'aria-label', fmt( T.remove, l.name ) );
				if ( self.closed ) { x.disabled = true; }
				li.appendChild( x );
				self.list.appendChild( li );
			} );
		}
		if ( this.totalEl ) { this.totalEl.textContent = this.money( this.total() ); }
		var miss = this.missing();
		[].forEach.call( this.root.querySelectorAll( '.sc-pbuild__group' ), function ( f ) {
			f.classList.toggle( 'is-missing', miss.indexOf( parseInt( f.getAttribute( 'data-group' ), 10 ) ) > -1 && self.items.length > 0 );
		} );
		if ( this.finishBtn ) { this.finishBtn.setAttribute( 'aria-disabled', miss.length || ! this.items.length ? 'true' : 'false' ); }
		if ( this.hint && ! miss.length ) { this.hint.hidden = true; }
	};

	Builder.prototype.flash = function ( g ) {
		var f = this.root.querySelector( '.sc-pbuild__group[data-group="' + g + '"]' );
		if ( ! f || still() ) { return; }
		f.classList.remove( 'is-shake' );
		void f.offsetWidth;
		f.classList.add( 'is-shake' );
	};

	Builder.prototype.say = function ( text ) { if ( this.sr ) { this.sr.textContent = ''; this.sr.textContent = text; } };

	/** The order as plain text, for a form, a link or a message. */
	Builder.prototype.text = function () {
		var self = this, c = this.c, rows = [];
		if ( c.title ) { rows.push( c.title + ':' ); }
		this.lines().forEach( function ( l ) {
			rows.push( '- ' + l.group + ': ' + l.name + ( l.qty > 1 ? ' ×' + l.qty : '' ) + ( c.prices && l.price ? ' (' + self.money( l.price * l.qty ) + ')' : '' ) );
		} );
		if ( c.prices ) { rows.push( ( T.totalLbl || 'Total' ) + ': ' + this.money( this.total() ) ); }
		return rows.join( '\n' );
	};

	Builder.prototype.finish = function () {
		if ( this.closed || this.busy ) { return; }
		var miss = this.missing(), self = this;
		if ( ! this.items.length && ! miss.length ) { return; }
		if ( miss.length ) {
			var names = miss.map( function ( g ) { return self.c.groups[ g ].name; } ).join( ', ' );
			if ( this.hint ) { this.hint.textContent = fmt( T.choose, names ); this.hint.hidden = false; }
			this.say( fmt( T.choose, names ) );
			miss.forEach( function ( g ) { self.flash( g ); } );
			var first = this.root.querySelector( '.sc-pbuild__group[data-group="' + miss[ 0 ] + '"] .sc-pbuild__opt' );
			if ( first ) { first.focus(); }
			return;
		}
		var detail = { title: this.c.title, lines: this.lines(), total: this.total(), currency: this.c.currency, text: this.text() };
		var f = this.c.finish || {};
		this.close( true );
		this.root.dispatchEvent( new CustomEvent( 'upw:product-builder', { bubbles: true, detail: detail } ) );

		if ( f.mode === 'cart' ) { this.toCart( detail ); return; }
		if ( f.mode === 'form' ) { this.toForm( detail ); }
		if ( f.mode === 'link' && f.url ) {
			var url = f.url, enc = encodeURIComponent( detail.text ), tot = encodeURIComponent( this.money( detail.total ) );
			if ( /\{order\}|\{total\}/.test( url ) ) { url = url.replace( /\{order\}/g, enc ).replace( /\{total\}/g, tot ); }
			else { url += ( url.indexOf( '?' ) > -1 ? '&' : '?' ) + 'order=' + enc; }
			this.done();
			window.setTimeout( function () { window.location.href = url; }, still() ? 0 : 700 );
			return;
		}
		this.done();
	};

	Builder.prototype.toForm = function ( d ) {
		var sel = ( this.c.finish || {} ).field, field = null;
		try { field = sel ? document.querySelector( sel ) : null; } catch ( e ) { field = null; }
		if ( ! field ) { return; }
		if ( field.matches( 'input, textarea, select' ) ) {
			var proto = field.tagName === 'TEXTAREA' ? HTMLTextAreaElement.prototype : HTMLInputElement.prototype;
			var setter = Object.getOwnPropertyDescriptor( proto, 'value' );
			if ( setter && setter.set && field.tagName !== 'SELECT' ) { setter.set.call( field, d.text ); } else { field.value = d.text; }
			field.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			field.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		} else {
			field.textContent = d.text;
		}
		window.setTimeout( function () {
			field.scrollIntoView( { behavior: still() ? 'auto' : 'smooth', block: 'center' } );
			if ( field.focus ) { field.focus( { preventScroll: true } ); }
		}, still() ? 0 : 650 );
	};

	Builder.prototype.toCart = function ( d ) {
		var self = this, c = this.c, f = c.finish || {};
		this.busy = true;
		this.status( T.adding || '' );
		var body = new FormData();
		body.append( 'action', 'upw_product_builder' );
		body.append( 'signed', c.signed || '' );
		body.append( 'sig', c.sig || '' );
		var picks = {};
		this.items.forEach( function ( it ) { picks[ it.p ] = ( picks[ it.p ] || 0 ) + 1; } );
		body.append( 'picks', JSON.stringify( Object.keys( picks ).map( function ( k ) { return [ parseInt( k, 10 ), picks[ k ] ]; } ) ) );
		fetch( c.ajax, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( r ) { return r.json().catch( function () { return { success: false }; } ); } )
			.then( function ( res ) {
				self.busy = false;
				if ( ! res || ! res.success ) {
					self.status( ( res && res.data && res.data.message ) || T.failed, true );
					self.open();
					return;
				}
				if ( window.jQuery ) {
					window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
					window.jQuery( document.body ).trigger( 'added_to_cart', [ {}, '', null ] );
				}
				if ( f.after === 'cart' && res.data.cart ) { window.location.href = res.data.cart; return; }
				if ( f.after === 'checkout' && res.data.checkout ) { window.location.href = res.data.checkout; return; }
				self.done( res.data.cart );
			} )
			.catch( function () { self.busy = false; self.status( T.failed, true ); self.open(); } );
	};

	Builder.prototype.status = function ( text, isError ) {
		if ( ! this.doneEl ) { return; }
		this.doneEl.textContent = text;
		this.doneEl.hidden = ! text;
		this.doneEl.style.color = isError ? 'var(--pb-accent)' : '';
		this.say( text );
	};

	Builder.prototype.done = function ( cartUrl ) {
		var msg = String( ( this.c.finish || {} ).done || '' ).replace( /\{total\}/g, this.money( this.total() ) );
		this.status( msg );
		if ( cartUrl && this.doneEl ) {
			var a = el( 'a', '', T.viewCart || 'View cart' );
			a.href = cartUrl;
			this.doneEl.appendChild( a );
			this.doneEl.hidden = false;
		}
		if ( this.againBtn ) { this.againBtn.hidden = false; }
		if ( this.finishBtn ) { this.finishBtn.hidden = true; }
	};

	/** Drops the lid and locks the choices. */
	Builder.prototype.close = function ( animate ) {
		this.closed = true;
		this.root.classList.add( 'is-closed' );
		[].forEach.call( this.root.querySelectorAll( '.sc-pbuild__opt, .sc-pbuild__x' ), function ( b ) { b.disabled = true; } );
		if ( this.lid && animate && ! still() && this.lid.animate ) {
			var H = this.stage.clientHeight, b = this.c.bounce;
			var k = [
				{ transform: 'translateY(-' + H + 'px)', offset: 0, easing: 'cubic-bezier(.5,0,1,.6)' },
				{ transform: 'translateY(0) scale(1,1)', offset: b > 0 ? 0.65 : 1 }
			];
			if ( b > 0 ) {
				k.push( { transform: 'translateY(0) scale(' + ( 1 + 0.04 * b ) + ',' + ( 1 - 0.06 * b ) + ')', offset: 0.78 }, { transform: 'translateY(0) scale(1,1)', offset: 1 } );
			}
			this.lid.animate( k, { duration: 750 / this.c.speed } );
		}
	};

	/** Lifts the lid and unlocks the choices (after a failed cart call). */
	Builder.prototype.open = function () {
		var self = this;
		this.closed = false;
		[].forEach.call( this.root.querySelectorAll( '.sc-pbuild__opt, .sc-pbuild__x' ), function ( b ) { b.disabled = false; } );
		if ( this.lid && ! still() && this.lid.animate ) {
			var a = this.lid.animate( [ { transform: 'translateY(0)' }, { transform: 'translateY(-' + this.stage.clientHeight + 'px)' } ], { duration: 420 / this.c.speed, easing: 'cubic-bezier(.4,0,.8,.4)' } );
			a.onfinish = function () { if ( ! self.closed ) { self.root.classList.remove( 'is-closed' ); } };
		} else {
			this.root.classList.remove( 'is-closed' );
		}
	};

	/** Back to the starting choice. */
	Builder.prototype.reset = function ( animate ) {
		var self = this, c = this.c;
		if ( this.closed ) { this.open(); }
		this.items.slice().forEach( function ( it ) { self.drop( it, animate ); } );
		this.items = [];
		var taken = {};
		var start = [];
		( c.parts || [] ).forEach( function ( p, i ) {
			if ( ! p.on ) { return; }
			var g = c.groups[ p.g ];
			if ( g.pick === 'one' && taken[ p.g ] ) { return; }
			taken[ p.g ] = ( taken[ p.g ] || 0 ) + 1;
			if ( g.max && taken[ p.g ] > g.max ) { return; }
			start.push( i );
		} );
		var run = function () {
			start.forEach( function ( i, n ) {
				if ( animate && ! still() ) { window.setTimeout( function () { self.add( i, true ); }, n * 160 / c.speed ); }
				else { self.add( i, false ); }
			} );
			self.update();
		};
		if ( animate && ! still() ) { window.setTimeout( run, 340 / c.speed ); } else { run(); }
		if ( this.finishBtn ) { this.finishBtn.hidden = false; }
		if ( this.againBtn ) { this.againBtn.hidden = true; }
		if ( this.doneEl ) { this.doneEl.hidden = true; this.doneEl.textContent = ''; }
		if ( this.hint ) { this.hint.hidden = true; }
		this.update();
	};

	var builders = [];
	function init( scope ) {
		[].forEach.call( ( scope || document ).querySelectorAll( '.sc-pbuild[data-product-builder]' ), function ( root ) {
			if ( root.__pbuild ) { return; }
			var b = new Builder( root );
			if ( b.c ) { root.__pbuild = b; builders.push( b ); }
		} );
	}

	/** For other elements and your own code: pick a part by its name. */
	window.upwProductBuilder = {
		builders: builders,
		init: init,
		choose: function ( root, name ) {
			var b = ( typeof root === 'string' ? document.querySelector( root ) : root );
			if ( b && ! b.__pbuild && b.querySelector ) { b = b.querySelector( '.sc-pbuild' ) || ( b.closest && b.closest( '.sc-pbuild' ) ); }
			b = b && b.__pbuild;
			if ( ! b ) { return false; }
			var i = b.c.parts.findIndex( function ( p ) { return p.name.toLowerCase() === String( name ).toLowerCase(); } );
			if ( i < 0 ) { return false; }
			b.choose( i );
			return true;
		}
	};

	if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', function () { init(); } ); }
	else { init(); }
} )();
