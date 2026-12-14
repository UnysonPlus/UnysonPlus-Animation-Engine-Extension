/**
 * Effects Library (roadmap 12j): an "Effects library" button in the page builder's toolbar opens a short, curated
 * list of ready-made effects. Each card has a moving preview (plays on hover / focus, never by itself for visitors
 * who ask for less motion), its phone / less-motion / weight checks, links to its demo and docs, and "Add to page",
 * which appends the effect's section to the end of the page. Data comes from includes/effects-library.php.
 */
( function ( $ ) {
	'use strict';
	var DATA = window.upwEffectsLibrary;
	if ( ! DATA || ! DATA.effects ) { return; }
	var T = DATA.l10n || {};
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function uid() { return Math.random().toString( 16 ).slice( 2, 15 ); }
	function esc( s ) { return String( s == null ? '' : s ).replace( /[&<>"']/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ]; } ); }

	/** A deep copy with a fresh unique_id on every element and layout item. */
	function freshTree( node ) {
		var n = JSON.parse( JSON.stringify( node ) );
		( function walk( o ) {
			if ( ! o || typeof o !== 'object' ) { return; }
			if ( Array.isArray( o.atts ) || ! o.atts ) { o.atts = {}; }
			o.atts.unique_id = uid();
			( o._items || [] ).forEach( walk );
		} )( n );
		return n;
	}

	/** Every shortcode the entry uses, so it can be checked against what the builder has registered. */
	function shortcodes( node, out ) {
		out = out || [];
		if ( node.type === 'simple' ) { out.push( node.shortcode ); }
		( node._items || [] ).forEach( function ( c ) { shortcodes( c, out ); } );
		return out;
	}

	function available( builder, entry ) {
		var items = entry.items;
		if ( ! items ) { return false; }
		if ( ! builder.getRegisteredItemClassByType( items.type ) ) { return false; }
		var reg = window.page_builder_item_type_simple_data; // the builder's own list of the site's elements
		return shortcodes( items ).every( function ( sc ) { return ! reg || !! reg[ sc ]; } );
	}

	function card( e ) {
		var media = e.preview
			? '<video class="upw-fxl__vid" muted loop playsinline preload="none"' + ( e.poster ? ' poster="' + esc( e.poster ) + '"' : '' ) + ' src="' + esc( e.preview ) + '"></video>'
			: ( e.poster ? '<img class="upw-fxl__vid" alt="" src="' + esc( e.poster ) + '">' : '<div class="upw-fxl__vid upw-fxl__vid--none"></div>' );
		var w = e.weight || 'light';
		return '<article class="upw-fxl__card" data-id="' + esc( e.id ) + '" data-cat="' + esc( e.cat ) + '" tabindex="0">' +
			'<div class="upw-fxl__media">' + media + ( e.needs ? '<span class="upw-fxl__badge">' + esc( T[ e.needs ] || T.images ) + '</span>' : '' ) + '</div>' +
			'<div class="upw-fxl__body">' +
				'<h3>' + esc( e.title ) + '</h3><p>' + esc( e.desc ) + '</p>' +
				'<dl class="upw-fxl__checks">' +
					'<div><dt>' + esc( T.phone ) + '</dt><dd>' + esc( e.phone ) + '</dd></div>' +
					'<div><dt>' + esc( T.reduced ) + '</dt><dd>' + esc( e.reduced ) + '</dd></div>' +
					'<div><dt>' + esc( T.weight ) + '</dt><dd><span class="upw-fxl__w upw-fxl__w--' + esc( w ) + '">' + esc( T[ w ] || w ) + '</span></dd></div>' +
				'</dl>' +
				'<div class="upw-fxl__actions">' +
					'<button type="button" class="button button-primary upw-fxl__add">' + esc( T.add ) + '</button>' +
					( e.demo ? '<a class="button" target="_blank" rel="noopener" href="' + esc( e.demo ) + '">' + esc( T.demo ) + '</a>' : '' ) +
					( e.docs ? '<a class="button-link" target="_blank" rel="noopener" href="' + esc( e.docs ) + '">' + esc( T.docs ) + '</a>' : '' ) +
				'</div>' +
			'</div></article>';
	}

	function open( builder ) {
		var cats = DATA.cats || { all: 'All' };
		var used = { all: 1 };
		DATA.effects.forEach( function ( e ) { used[ e.cat ] = 1; } );
		var chips = Object.keys( cats ).filter( function ( k ) { return used[ k ]; } ).map( function ( k, i ) {
			return '<button type="button" class="upw-fxl__chip' + ( i ? '' : ' is-on' ) + '" data-cat="' + esc( k ) + '" aria-pressed="' + ( i ? 'false' : 'true' ) + '">' + esc( cats[ k ] ) + '</button>';
		} ).join( '' );

		var $ov = $(
			'<div class="upw-fxl" role="dialog" aria-modal="true" aria-labelledby="upw-fxl-title">' +
				'<div class="upw-fxl__panel">' +
					'<header class="upw-fxl__head"><div><h2 id="upw-fxl-title">' + esc( T.title ) + '</h2><p>' + esc( T.intro ) + '</p></div>' +
					'<button type="button" class="upw-fxl__close" aria-label="' + esc( T.close ) + '">&times;</button></header>' +
					'<nav class="upw-fxl__chips">' + chips + '</nav>' +
					'<div class="upw-fxl__grid">' + DATA.effects.map( card ).join( '' ) + '</div>' +
					'<div class="upw-fxl__toast" role="status" aria-live="polite"></div>' +
				'</div>' +
			'</div>'
		).appendTo( document.body );
		var lastFocus = document.activeElement;

		DATA.effects.forEach( function ( e ) {
			if ( ! available( builder, e ) ) {
				$ov.find( '.upw-fxl__card[data-id="' + e.id + '"]' ).addClass( 'is-missing' )
					.find( '.upw-fxl__add' ).prop( 'disabled', true ).attr( 'title', T.missing );
			}
		} );

		function close() {
			$ov.find( 'video' ).each( function () { this.pause(); } );
			$ov.remove();
			$( document ).off( 'keydown.upwfxl' );
			if ( lastFocus && lastFocus.focus ) { lastFocus.focus(); }
		}

		$ov.on( 'click', function ( ev ) { if ( ev.target === $ov[ 0 ] ) { close(); } } );
		$ov.find( '.upw-fxl__close' ).on( 'click', close ).trigger( 'focus' );
		$( document ).on( 'keydown.upwfxl', function ( ev ) { if ( ev.key === 'Escape' ) { close(); } } );

		$ov.on( 'click', '.upw-fxl__chip', function () {
			var c = $( this ).data( 'cat' );
			$ov.find( '.upw-fxl__chip' ).removeClass( 'is-on' ).attr( 'aria-pressed', 'false' );
			$( this ).addClass( 'is-on' ).attr( 'aria-pressed', 'true' );
			$ov.find( '.upw-fxl__card' ).each( function () {
				this.hidden = c !== 'all' && this.getAttribute( 'data-cat' ) !== c;
			} );
		} );

		// The preview plays only while the card is pointed at or focused, and never for visitors who ask for less motion.
		if ( ! reduce ) {
			$ov.on( 'mouseenter focusin', '.upw-fxl__card', function () {
				var v = $( this ).find( 'video' )[ 0 ];
				if ( v ) { var p = v.play(); if ( p && p.catch ) { p.catch( function () {} ); } }
			} );
			$ov.on( 'mouseleave focusout', '.upw-fxl__card', function ( ev ) {
				if ( ev.type === 'focusout' && this.contains( ev.relatedTarget ) ) { return; }
				var v = $( this ).find( 'video' )[ 0 ];
				if ( v ) { v.pause(); }
			} );
		}

		var toastTimer;
		$ov.on( 'click', '.upw-fxl__add', function () {
			var id = $( this ).closest( '.upw-fxl__card' ).data( 'id' );
			var e = DATA.effects.filter( function ( x ) { return x.id === id; } )[ 0 ];
			if ( ! e || ! e.items ) { return; }
			builder.rootItems.add( freshTree( e.items ) );
			$ov.find( '.upw-fxl__toast' ).text( e.title + ': ' + T.added ).addClass( 'is-on' );
			clearTimeout( toastTimer );
			toastTimer = setTimeout( function () { $ov.find( '.upw-fxl__toast' ).removeClass( 'is-on' ); }, 2600 );
		} );
	}

	$( document.body ).on( 'fw:option-type:builder:init', function ( ev, data ) {
		if ( ! data || ! data.builder || data.builder.get( 'type' ) !== 'page-builder' || ! data.$headerTools ) { return; }
		setTimeout( function () {
			if ( data.$headerTools.find( '.upw-fxl-open' ).length ) { return; }
			var $btn = $( '<a href="#" class="upw-fxl-open"><span class="dashicons dashicons-star-filled" aria-hidden="true"></span> ' + esc( T.button ) + '</a>' );
			$btn.on( 'click', function ( e ) { e.preventDefault(); open( data.builder ); } );
			data.$headerTools.removeClass( 'fw-hidden' ).append( $btn );
		}, 0 );
	} );
} )( jQuery );
