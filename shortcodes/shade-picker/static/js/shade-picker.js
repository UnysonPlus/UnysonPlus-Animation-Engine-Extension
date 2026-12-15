/**
 * Shade Picker — one product photo in every colour it comes in.
 *
 * The photo is drawn on a canvas laid over the real <img>. A mask says which pixels are the product, which are the
 * backdrop and which stay as they are. Each pixel is split into "how much pigment" and "how much white light", using the
 * colour measured in the masked pixels, and put back together with the chosen colour, so folds, shadows and shine stay.
 * A new colour spreads from the spot that was picked. An optional second photo is reached by a cross-fade or a packed clip.
 *
 * Draws only while something changes. Without WebGL the photo and a plain list of the shades are left.
 * Event on the element: upw:shade-change { index, name }.
 */
( function () {
	'use strict';

	var VERT = 'attribute vec2 a;void main(){gl_Position=vec4(a,0.,1.);}';
	var FRAG = [
		'precision highp float;',
		'uniform sampler2D A,AM,B,BM,V;uniform vec2 res;uniform vec4 fit;uniform vec2 alp;uniform float clip,mixB,asp,under;',
		'uniform vec3 sp[2],sb[2],edge;uniform vec4 bg0,nl0,bg[4],nl[4];uniform vec3 rip[4];',
		'float hi(vec3 c){return max(c.r,max(c.g,c.b));}',
		'float lo(vec3 c){return min(c.r,min(c.g,c.b));}',
		// c: the pixel, s: the colour the product has in the photo, t: the colour it should have.
		'vec3 recol(vec3 c,vec3 s,vec3 t){',
		' float cr=hi(s)-lo(s);',
		// A coloured product: the distance from grey is pigment, what is left over is white light.
		' float a=clamp((hi(c)-lo(c))/max(cr,.02),0.,1.28);',
		' vec3 p=a*t+max(lo(c)-a*lo(s),0.);',
		// A grey, white or black product has no pigment to follow: use its brightness.
		' vec3 L=vec3(.299,.587,.114);float l=dot(c,L),ls=max(dot(s,L),.03),g=l/ls;',
		' vec3 q=t*min(g,1.2)+max(l-ls*1.2,0.);',
		' return mix(q,p,smoothstep(.10,.28,cr/max(hi(s),.05)));}',
		// x: keep, y: product. Where red meets green both are half: that is still keep + product, never backdrop.
		// A cut-out carries the product in its transparency.
		'vec2 key(vec4 m,float al){return al>.5?vec2(0.,m.a):vec2(min(max(m.r-m.b,0.),1.-m.g),m.g);}',
		'void main(){',
		' vec2 p=vec2(gl_FragCoord.x,res.y-gl_FragCoord.y),u=(p-fit.xy)/fit.zw,q=clamp(u,.001,.999);',
		' vec3 c=mix(texture2D(A,q).rgb,texture2D(B,q).rgb,mixB);',
		' vec2 k=mix(key(texture2D(AM,q),alp.x),key(texture2D(BM,q),alp.y),mixB);',
		' if(clip>0.){float y=clamp(q.y/3.,.0005,.3328);',
		'  c=mix(c,texture2D(V,vec2(q.x,y)).rgb,clip);',
		'  k=mix(k,vec2(texture2D(V,vec2(q.x,y+1./3.)).g,texture2D(V,vec2(q.x,y+2./3.)).g),clip);}',
		' vec4 b=bg0,n=nl0;vec2 r=vec2(1.,asp);',
		' for(int i=0;i<4;i++){float w=1.-smoothstep(rip[i].z-.16,rip[i].z,distance(u*r,rip[i].xy*r));b=mix(b,bg[i],w);n=mix(n,nl[i],w);}',
		' float K=smoothstep(.03,.97,k.x),N=min(smoothstep(.03,.97,k.y),1.-K);',
		' vec3 s1=mix(sp[0],sp[1],mixB),s2=mix(sb[0],sb[1],mixB);',
		' vec3 o=c*K+mix(c,recol(c,s2,b.rgb),b.a)*(1.-K-N)+mix(c,recol(c,s1,n.rgb),n.a)*N;',
		' float al=1.;',
		// Tall screens: below the photo, ease into the flat backdrop (or into the page when there is none).
		' if(under>.5){float f=smoothstep(.86,1.,u.y)*b.a;o=mix(o,recol(edge,s2,b.rgb),f);al=u.y>1.?b.a:1.;}',
		' gl_FragColor=vec4(o*al,al);}'
	].join( '\n' );

	function program( gl ) {
		var p = gl.createProgram(), u = {};
		[ [ gl.VERTEX_SHADER, VERT ], [ gl.FRAGMENT_SHADER, FRAG ] ].forEach( function ( s ) {
			var o = gl.createShader( s[ 0 ] );
			gl.shaderSource( o, s[ 1 ] );
			gl.compileShader( o );
			if ( ! gl.getShaderParameter( o, gl.COMPILE_STATUS ) && ! gl.isContextLost() && window.console ) {
				console.warn( 'Shade Picker: ' + gl.getShaderInfoLog( o ) );
			}
			gl.attachShader( p, o );
		} );
		gl.bindAttribLocation( p, 0, 'a' );
		gl.linkProgram( p );
		if ( ! gl.getProgramParameter( p, gl.LINK_STATUS ) ) { return null; }
		for ( var i = 0, n = gl.getProgramParameter( p, gl.ACTIVE_UNIFORMS ); i < n; i++ ) {
			var name = gl.getActiveUniform( p, i ).name;
			u[ name.replace( '[0]', '' ) ] = gl.getUniformLocation( p, name );
		}
		return { p: p, u: u };
	}

	/** Any CSS colour (a theme variable too) as 0..1 numbers, or null. */
	function rgb( css, root ) {
		if ( ! css ) { return null; }
		var el = document.createElement( 'i' );
		el.style.color = css;
		if ( ! el.style.color ) { return null; }
		el.style.transition = 'none';
		root.appendChild( el );
		var got = getComputedStyle( el ).color;
		root.removeChild( el );
		var x = document.createElement( 'canvas' ).getContext( '2d' );
		x.fillStyle = got;
		x.fillRect( 0, 0, 1, 1 );
		var d = x.getImageData( 0, 0, 1, 1 ).data;
		return [ d[ 0 ] / 255, d[ 1 ] / 255, d[ 2 ] / 255 ];
	}
	function css( c ) { return 'rgb(' + c.map( function ( v ) { return Math.round( v * 255 ); } ).join( ',' ) + ')'; }
	function lum( c ) {
		var l = c.map( function ( v ) { return v <= .03928 ? v / 12.92 : Math.pow( ( v + .055 ) / 1.055, 2.4 ); } );
		return .2126 * l[ 0 ] + .7152 * l[ 1 ] + .0722 * l[ 2 ];
	}
	function contrast( a, b ) {
		var x = lum( a ), y = lum( b );
		return ( Math.max( x, y ) + .05 ) / ( Math.min( x, y ) + .05 );
	}
	/** A colour drawn toward black or white until it reads on `on`. */
	function readable( c, on ) {
		var end = lum( on ) > .18 ? 0 : 1;
		for ( var k = 0; k < 1; k += .1 ) {
			var t = c.map( function ( v ) { return v + ( end - v ) * k; } );
			if ( contrast( t, on ) >= 4.5 ) { return t; }
		}
		return [ end, end, end ];
	}

	function load( src, set, sizes ) {
		return new Promise( function ( ok, no ) {
			var i = new Image();
			i.decoding = 'async';
			i.onload = function () { ok( i ); };
			i.onerror = no;
			if ( set ) { i.sizes = sizes; i.srcset = set; }
			i.src = src;
		} );
	}

	function pixels( img, w, h ) {
		var c = document.createElement( 'canvas' );
		c.width = w;
		c.height = h;
		var x = c.getContext( '2d', { willReadFrequently: true } );
		x.drawImage( img, 0, 0, w, h );
		return x.getImageData( 0, 0, w, h ).data; // throws for a picture from another site
	}

	/** What colour do the product and the backdrop have in this photo? */
	function measure( img, mask ) {
		var w = 360, h = Math.max( 1, Math.round( w * img.naturalHeight / img.naturalWidth ) );
		var p = pixels( img, w, h ), out = { alpha: 0, edge: [ 0, 0, 0 ] }, prod = [], back = [], i, n = w * h;
		var m = mask ? pixels( mask, w, h ) : null;
		for ( i = 0; m && i < n; i++ ) { if ( m[ i * 4 + 3 ] < 128 ) { out.alpha = 1; break; } }
		for ( i = 0; i < n; i++ ) {
			var j = i * 4, keep = 0, pr = 0;
			if ( m ) {
				pr = out.alpha ? m[ j + 3 ] : m[ j + 1 ];
				keep = out.alpha ? 0 : Math.min( Math.max( 0, m[ j ] - m[ j + 2 ] ), 255 - m[ j + 1 ] );
			}
			var c = [ p[ j ] / 255, p[ j + 1 ] / 255, p[ j + 2 ] / 255 ];
			c.l = .299 * c[ 0 ] + .587 * c[ 1 ] + .114 * c[ 2 ];
			if ( pr > 230 ) { prod.push( c ); } else if ( pr < 12 && keep < 12 ) {
				back.push( c );
				if ( i >= n - w * 4 ) { ( out.low = out.low || [] ).push( c ); }
			}
		}
		// The lit middle of the area: not its shadows, not its shine.
		function typical( list, a, b ) {
			if ( ! list || ! list.length ) { return null; }
			list.sort( function ( x, y ) { return x.l - y.l; } );
			var cut = list.slice( Math.floor( list.length * a ), Math.max( 1, Math.ceil( list.length * b ) ) ), s = [ 0, 0, 0 ];
			cut.forEach( function ( c ) { s[ 0 ] += c[ 0 ]; s[ 1 ] += c[ 1 ]; s[ 2 ] += c[ 2 ]; } );
			return s.map( function ( v ) { return v / cut.length; } );
		}
		out.prod = typical( prod, .55, .9 ) || [ .5, .5, .5 ];
		out.back = typical( back, .5, .9 ) || [ .5, .5, .5 ];
		out.edge = typical( out.low, 0, 1 ) || out.back;
		return out;
	}

	function start( root ) {
		if ( root.shadeOn ) { return; }
		root.shadeOn = true;
		var cfg;
		try { cfg = JSON.parse( root.getAttribute( 'data-shade' ) ); } catch ( e ) { return; }

		var $ = function ( s ) { return root.querySelector( s ); }, $$ = function ( s ) { return [].slice.call( root.querySelectorAll( s ) ); };
		var media = $( '.sc-shade__media' ), photo = $( '.sc-shade__photo' ), spots = $( '.sc-shade__spots' ), toggle = $( '.sc-shade__toggle' ), say = $( '.sc-shade__say' );
		var cards = $$( '.sc-shade__card' ), picks = $$( '.sc-shade__spot, .sc-shade__swatch' ), swatches = $$( '.sc-shade__swatch' );
		var calm = window.upwReduceMotion ? window.upwReduceMotion() : matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		var tall = matchMedia( '(max-aspect-ratio: 1/1)' ), narrow = matchMedia( '(max-aspect-ratio: 8/5)' );
		var off = [];

		function plain() {
			root.classList.remove( 'is-live', 'is-turning', 'is-second', 'is-tinted' );
			root.classList.add( 'is-plain' );
			off.forEach( function ( f ) { f(); } );
		}

		// A fresh canvas each time: a lost one never gives its context back.
		var canvas = $( '.sc-shade__canvas' ), gl = null;
		try { gl = canvas.getContext( 'webgl', { antialias: false, alpha: true, premultipliedAlpha: true } ); } catch ( e ) {}
		var prog = gl && cfg.mask ? program( gl ) : null;
		if ( ! prog ) { plain(); return; }
		var u = prog.u, maxTex = Math.min( 4096, gl.getParameter( gl.MAX_TEXTURE_SIZE ) );

		var shades = cfg.shades.map( function ( s ) {
			return { name: s.name, color: rgb( s.color, root ), bg: rgb( s.bg, root ), ink: rgb( s.ink, root ) };
		} );
		// Text must read on the backdrop the visitor sees, so pick it from the colour when none was given.
		function inkOn( bg ) { return contrast( [ 1, 1, 1 ], bg ) >= 4.5 ? [ 1, 1, 1 ] : [ .08, .05, .06 ]; }
		shades.forEach( function ( s ) {
			s.own = !! s.ink;
			if ( ! s.ink && s.bg ) { s.ink = inkOn( s.bg ); }
			if ( s.ink && s.bg ) { s.on = readable( s.bg, s.ink ); }
		} );

		gl.useProgram( prog.p );
		gl.bindBuffer( gl.ARRAY_BUFFER, gl.createBuffer() );
		gl.bufferData( gl.ARRAY_BUFFER, new Float32Array( [ -1, -1, 3, -1, -1, 3 ] ), gl.STATIC_DRAW );
		gl.enableVertexAttribArray( 0 );
		gl.vertexAttribPointer( 0, 2, gl.FLOAT, false, 0, 0 );
		gl.pixelStorei( gl.UNPACK_COLORSPACE_CONVERSION_WEBGL, gl.NONE );
		[ 'A', 'AM', 'B', 'BM', 'V' ].forEach( function ( name, i ) {
			gl.activeTexture( gl.TEXTURE0 + i );
			gl.bindTexture( gl.TEXTURE_2D, gl.createTexture() );
			gl.texParameteri( gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE );
			gl.texParameteri( gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE );
			gl.texParameteri( gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR );
			gl.texParameteri( gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR );
			gl.texImage2D( gl.TEXTURE_2D, 0, gl.RGBA, 1, 1, 0, gl.RGBA, gl.UNSIGNED_BYTE, new Uint8Array( 4 ) );
			gl.uniform1i( u[ name ], i );
		} );

		var W = 1, H = 1, dpr = 1, fit = [ 0, 0, 1, 1 ], have = [ 0, 0 ];
		var cur = cfg.start, base = shades[ cur ], rips = [], second = false, turning = false, live = false;
		var mixB = 0, clip = 0, play = null, vid = null, vidAsked = false, two = null;
		var pics = [ null, null ];
		var info = { sp: [ .5, .5, .5, .5, .5, .5 ], sb: [ .5, .5, .5, .5, .5, .5 ], edge: [ .5, .5, .5 ], alp: [ 0, 0 ] };

		/** Send a picture to the card no larger than it is shown: a big photo squeezed by the card alone shimmers. */
		function put( unit, img, width ) {
			var w = Math.min( img.naturalWidth, width, maxTex ), src = img;
			if ( w < img.naturalWidth * .9 ) {
				src = document.createElement( 'canvas' );
				src.width = w;
				src.height = Math.round( w * img.naturalHeight / img.naturalWidth );
				var x = src.getContext( '2d' );
				x.imageSmoothingQuality = 'high';
				x.drawImage( img, 0, 0, src.width, src.height );
			}
			gl.activeTexture( gl.TEXTURE0 + unit );
			gl.texImage2D( gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, src );
		}
		function upload() {
			var need = Math.ceil( fit[ 2 ] * dpr / 256 ) * 256;
			pics.forEach( function ( p, i ) {
				if ( p && need > have[ i ] ) {
					put( i * 2, p.img, need );
					if ( p.mask ) { put( i * 2 + 1, p.mask, need ); }
					have[ i ] = need;
				}
			} );
		}
		function learn( i, p ) {
			var m = measure( p.img, p.mask ), at = i * 3;
			( rgb( cfg.src, root ) || m.prod ).forEach( function ( v, k ) { info.sp[ at + k ] = v; } );
			( rgb( cfg.srcBg, root ) || m.back ).forEach( function ( v, k ) { info.sb[ at + k ] = v; } );
			info.alp[ i ] = m.alpha;
			if ( ! i ) {
				info.edge = m.edge;
				// The swatch of "the photo's own colour".
				swatches.forEach( function ( b, k ) { if ( ! shades[ k ].color ) { b.style.setProperty( '--c', css( m.prod ) ); } } );
			}
			pics[ i ] = p;
		}

		function wide() {
			if ( ! cfg.over ) { return; }
			// The first thing under a site header: fit the rest of the screen.
			var top = root.getBoundingClientRect().top + window.pageYOffset;
			root.style.setProperty( '--shade-top', ( top > 0 && top < window.innerHeight * .35 ? Math.round( top ) : 0 ) + 'px' );
			if ( root.classList.contains( 'sc-shade--fill' ) ) { root.style.setProperty( '--shade-vw', document.documentElement.clientWidth + 'px' ); }
		}
		function size() {
			var w = media.clientWidth, h = media.clientHeight;
			if ( ! w || ! h ) { return; }
			W = w;
			H = h;
			dpr = Math.min( window.devicePixelRatio || 1, 2 );
			canvas.width = Math.round( W * dpr );
			canvas.height = Math.round( H * dpr );
			gl.viewport( 0, 0, canvas.width, canvas.height );
			var iw, x, y;
			if ( cfg.over && tall.matches ) {
				iw = W / cfg.pw;
				x = -iw * ( cfg.px - cfg.pw / 2 );
				y = 0;
			} else {
				iw = Math.max( W, H / cfg.ratio );
				x = -( iw - W ) * ( cfg.over && narrow.matches ? cfg.fm : cfg.fx );
				y = -( iw * cfg.ratio - H ) * cfg.fy;
			}
			fit = [ x, y, iw, iw * cfg.ratio ];
			if ( spots ) {
				[ 'left', 'top', 'width', 'height' ].forEach( function ( k, i ) { spots.style[ k ] = fit[ i ] + 'px'; } );
			}
			if ( live ) { upload(); words( false ); kick(); }
		}

		function words( speak ) {
			var s = shades[ cur ];
			cards.forEach( function ( c, i ) {
				c.classList.toggle( 'is-on', i === cur );
				c.classList.toggle( 'is-past', i < cur );
			} );
			picks.forEach( function ( b ) { b.setAttribute( 'aria-pressed', String( +b.getAttribute( 'data-i' ) === cur ) ); } );
			if ( cfg.over ) {
				// Over the photo's own backdrop the text follows the photo; under it, on a phone, the page.
				var ink = s.bg || s.own ? s.ink : ( tall.matches || ! live ? null : inkOn( info.sb.slice( 0, 3 ) ) );
				root.classList.toggle( 'is-tinted', !! s.on );
				[ [ '--shade-bg', s.bg ], [ '--shade-ink', ink ], [ '--shade-on', s.on ] ].forEach( function ( v ) {
					if ( v[ 1 ] ) { root.style.setProperty( v[ 0 ], css( v[ 1 ] ) ); } else { root.style.removeProperty( v[ 0 ] ); }
				} );
			}
			if ( speak ) { say.textContent = s.name; }
		}

		function pick( i, from, speak ) {
			if ( i === cur ) { if ( speak ) { say.textContent = shades[ i ].name; } return; }
			cur = i;
			words( speak );
			if ( cfg.field ) {
				var f = null;
				try { f = document.querySelector( cfg.field ); } catch ( e ) {}
				if ( f ) { f.value = shades[ i ].name; f.dispatchEvent( new Event( 'change', { bubbles: true } ) ); }
			}
			root.dispatchEvent( new CustomEvent( 'upw:shade-change', { bubbles: true, detail: { index: i, name: shades[ i ].name } } ) );
			if ( calm || ! live ) {
				base = shades[ i ];
				rips = [];
			} else {
				if ( rips.length === 4 ) { base = rips.shift().s; }
				// From the middle of the spot, or of what is on screen.
				var at = [ ( W / 2 - fit[ 0 ] ) / fit[ 2 ], Math.min( .6, ( H / 2 - fit[ 1 ] ) / fit[ 3 ] ) ];
				if ( ! second && from && from.classList.contains( 'sc-shade__spot' ) ) {
					at = [ ( parseFloat( from.style.left ) + parseFloat( from.style.width ) / 2 ) / 100, ( parseFloat( from.style.top ) + parseFloat( from.style.height ) / 2 ) / 100 ];
				}
				// Far enough to pass every corner, wherever it starts.
				var far = Math.sqrt( Math.pow( Math.max( at[ 0 ], 1 - at[ 0 ] ), 2 ) + Math.pow( Math.max( at[ 1 ], Math.max( 1, ( H - fit[ 1 ] ) / fit[ 3 ] ) - at[ 1 ] ) * cfg.ratio, 2 ) ) + .18;
				rips.push( { s: shades[ i ], at: at, far: far, t: performance.now(), k: 0 } );
			}
			kick();
		}

		function four( c ) { return c ? [ c[ 0 ], c[ 1 ], c[ 2 ], 1 ] : null; }
		/** A shade with no colour keeps the photo: same colour as the one before, at strength 0, so it fades instead of jumping. */
		function paint( s, key, before ) { return four( s[ key ] ) || [ before[ 0 ], before[ 1 ], before[ 2 ], 0 ]; }

		function frame( now ) {
			if ( ! live ) { return false; }
			var busy = false, done = null;
			rips.forEach( function ( r ) { r.k = Math.min( 1, Math.max( 0, ( now - r.t ) / cfg.speed ) ); } );
			while ( rips.length && rips[ 0 ].k >= 1 ) { base = rips.shift().s; }
			if ( rips.length ) { busy = true; }
			if ( play ) {
				busy = true;
				if ( play.clip ) {
					if ( vid.readyState >= 2 ) {
						gl.activeTexture( gl.TEXTURE4 );
						gl.texImage2D( gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, vid );
					}
					if ( ! play.end && ( vid.currentTime >= play.b - .03 || vid.ended || now - play.t > ( play.b - play.a ) * 1000 + 2500 ) ) {
						vid.pause();
						play.end = now;
					}
					if ( play.end ) {
						var f = Math.min( 1, ( now - play.end ) / 220 );
						mixB = play.to;
						clip = 1 - f;
						if ( f >= 1 ) { done = play.done; }
					} else {
						clip = Math.min( 1, Math.max( 0, ( vid.currentTime - play.a ) / .1 ) );
					}
				} else {
					var g = Math.min( 1, ( now - play.t ) / 600 );
					g = g * g * ( 3 - 2 * g );
					mixB = play.to ? g : 1 - g;
					if ( g >= 1 ) { done = play.done; }
				}
				if ( done ) { play = null; clip = 0; }
			}

			var b0 = paint( base, 'bg', [ .5, .5, .5 ] ), n0 = paint( base, 'color', [ .5, .5, .5 ] );
			// Strength 0 takes the next shade's colour, so the first step is a clean fade too.
			if ( rips[ 0 ] ) {
				if ( ! b0[ 3 ] && rips[ 0 ].s.bg ) { b0 = rips[ 0 ].s.bg.concat( 0 ); }
				if ( ! n0[ 3 ] && rips[ 0 ].s.color ) { n0 = rips[ 0 ].s.color.concat( 0 ); }
			}
			var rp = [], bs = [], ns = [], pb = b0, pn = n0;
			for ( var i = 0; i < 4; i++ ) {
				var r = rips[ i ];
				if ( r ) {
					pb = paint( r.s, 'bg', pb );
					pn = paint( r.s, 'color', pn );
					rp.push( r.at[ 0 ], r.at[ 1 ], ( 1 - Math.pow( 1 - r.k, 3 ) ) * r.far );
				} else { rp.push( 0, 0, -1 ); }
				bs.push.apply( bs, pb );
				ns.push.apply( ns, pn );
			}
			gl.uniform2f( u.res, canvas.width, canvas.height );
			gl.uniform4f( u.fit, fit[ 0 ] * dpr, fit[ 1 ] * dpr, fit[ 2 ] * dpr, fit[ 3 ] * dpr );
			gl.uniform1f( u.asp, cfg.ratio );
			gl.uniform1f( u.under, cfg.over && tall.matches ? 1 : 0 );
			gl.uniform1f( u.mixB, mixB );
			gl.uniform1f( u.clip, clip );
			gl.uniform2fv( u.alp, info.alp );
			gl.uniform3fv( u.sp, info.sp );
			gl.uniform3fv( u.sb, info.sb );
			gl.uniform3fv( u.edge, info.edge );
			gl.uniform4fv( u.bg0, b0 );
			gl.uniform4fv( u.nl0, n0 );
			gl.uniform4fv( u.bg, bs );
			gl.uniform4fv( u.nl, ns );
			gl.uniform3fv( u.rip, rp );
			gl.drawArrays( gl.TRIANGLES, 0, 3 );
			if ( done ) { done(); }
			return busy || !! play;
		}
		var raf = window.upwAnimRaf;
		function kick() { if ( live ) { raf.add( frame ); } }

		/* The second photo. */
		function getTwo() {
			if ( ! two ) {
				two = Promise.all( [ load( cfg.image2, cfg.set2, photo.sizes || '100vw' ), cfg.mask2 ? load( cfg.mask2 ) : null ] ).then( function ( r ) {
					learn( 1, { img: r[ 0 ], mask: r[ 1 ] } );
					upload();
				} );
			}
			return two;
		}
		function getClip() {
			if ( vidAsked || ! cfg.clip || calm ) { return; }
			vidAsked = true;
			fetch( cfg.clip ).then( function ( r ) {
				if ( ! r.ok ) { throw 0; }
				return r.blob();
			} ).then( function ( b ) {
				var v = document.createElement( 'video' );
				v.muted = true;
				v.playsInline = true;
				v.preload = 'auto';
				v.onloadeddata = function () { vid = v; };
				v.src = URL.createObjectURL( b );
				v.load();
			} ).catch( function () {} ); // no clip: the photos cross-fade
		}
		function arrive( to, focus ) {
			second = !! to;
			turning = false;
			root.classList.toggle( 'is-second', second );
			root.classList.remove( 'is-turning' );
			toggle.textContent = toggle.getAttribute( second ? 'data-back' : 'data-go' );
			if ( focus ) { toggle.focus( { preventScroll: true } ); }
		}
		function turn( to ) {
			if ( turning || second === !! to ) { return; }
			turning = true;
			var focus = root.contains( document.activeElement );
			getTwo().then( function () {
				var end = function () { arrive( to, focus ); };
				if ( calm ) { mixB = to; end(); kick(); return; }
				root.classList.add( 'is-turning' );
				var fade = function () { play = { to: to, t: performance.now(), done: end }; kick(); };
				var a = to ? 0 : cfg.back;
				if ( ! vid || ( ! to && ! cfg.back ) ) { fade(); return; }
				var b = to ? ( cfg.clipTo || ( cfg.back || vid.duration ) ) : vid.duration, gone = false;
				var go = function () {
					if ( gone ) { return; }
					gone = true;
					vid.onseeked = null;
					vid.play().then( function () {
						play = { clip: true, to: to, a: a, b: b, t: performance.now(), done: end };
						kick();
					}, fade );
				};
				if ( Math.abs( vid.currentTime - a ) < .005 ) { go(); } else {
					vid.onseeked = go;
					setTimeout( go, 800 );
					vid.currentTime = a;
				}
			}, function () { turning = false; toggle.hidden = true; } );
		}

		function on( el, ev, fn, o ) {
			el.addEventListener( ev, fn, o );
			off.push( function () { el.removeEventListener( ev, fn, o ); } );
		}
		picks.forEach( function ( b ) {
			var i = +b.getAttribute( 'data-i' );
			on( b, 'pointerenter', function ( e ) { if ( e.pointerType === 'mouse' ) { pick( i, b, false ); } } );
			on( b, 'focus', function () { pick( i, b, true ); } );
			on( b, 'click', function () { pick( i, b, true ); } );
		} );
		if ( toggle ) {
			on( toggle, 'click', function () { turn( second ? 0 : 1 ); } );
			on( root, 'pointerenter', getClip );
			on( root, 'focusin', getClip );
			on( root, 'touchstart', getClip, { passive: true } );
			on( root, 'keydown', function ( e ) { if ( e.key === 'Escape' && second ) { turn( 0 ); } } );
		}

		canvas.addEventListener( 'webglcontextlost', function () { live = false; raf.remove( frame ); plain(); } );

		// Only the first name is a heading: give the others its lettering.
		var lead = $( '.is-on .sc-shade__name' );
		if ( lead ) {
			var f = getComputedStyle( lead );
			cards.forEach( function ( c ) {
				var n = c.querySelector( '.sc-shade__name' );
				[ 'fontFamily', 'fontWeight', 'fontStyle', 'letterSpacing', 'textTransform' ].forEach( function ( k ) { if ( n !== lead ) { n.style[ k ] = f[ k ]; } } );
			} );
		}

		words( false );
		var ready = photo.complete && photo.naturalWidth ? Promise.resolve( photo ) : new Promise( function ( ok, no ) {
			photo.addEventListener( 'load', function () { ok( photo ); }, { once: true } );
			photo.addEventListener( 'error', no, { once: true } );
		} );
		Promise.all( [ ready, load( cfg.mask ) ] ).then( function ( r ) {
			learn( 0, { img: r[ 0 ], mask: r[ 1 ] } );
			wide();
			on( window, 'resize', wide );
			size();
			live = true;
			upload();
			words( false );
			frame( performance.now() );
			root.classList.add( 'is-live' );
			if ( spots ) { spots.hidden = false; }
			if ( toggle ) {
				toggle.hidden = false;
				// The second photo waits until the element is on screen.
				var near = function ( inView ) { if ( inView ) { getTwo().catch( function () { toggle.hidden = true; } ); } };
				if ( window.upwInView ) { off.push( window.upwInView( root, near, { once: true } ) ); } else { near( true ); }
			}
			if ( window.ResizeObserver ) {
				var ro = new ResizeObserver( function () { if ( media.clientWidth !== W || media.clientHeight !== H ) { size(); } } );
				ro.observe( media );
				off.push( function () { ro.disconnect(); } );
			} else { on( window, 'resize', size ); }
		} ).catch( function ( e ) {
			// A missing mask, or a picture from another site that the browser will not let us read.
			if ( window.console ) { console.warn( 'Shade Picker: the photo or its mask could not be used.', e ); }
			plain();
		} );
	}

	function init( scope ) {
		[].forEach.call( ( scope || document ).querySelectorAll( '.sc-shade[data-shade]' ), start );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () { init(); } );
	} else {
		init();
	}
	window.upwShadePicker = init;
}() );
