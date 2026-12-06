/**
 * Sales Notifications.
 */
( function () {
	'use strict';
	var cfg = window.bafwSales;
	if ( ! cfg || ! window.fetch ) {
		return;
	}
	var KEY = 'bafwSalesShown';
	var shown = 0;
	try {
		shown = parseInt( window.sessionStorage.getItem( KEY ) || '0', 10 ) || 0;
	} catch ( e ) {}
	if ( shown >= cfg.limit ) {
		return;
	}
	var el;
	var items = [];
	var index = 0;
	var timer;
	var closed = false;

	function esc( s ) {
		var d = document.createElement( 'div' );
		d.textContent = String( s );
		return d.innerHTML;
	}

	function build() {
		el = document.createElement( 'div' );
		el.className = 'bafw-sn ' + cfg.class;
		el.setAttribute( 'role', 'status' );
		el.setAttribute( 'aria-live', 'polite' );
		document.body.appendChild( el );
		el.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '.bafw-sn__close' ) ) {
				e.preventDefault();
				el.classList.remove( 'is-visible' );
				closed = true;
				clearTimeout( timer );
			}
		} );
	}

	function next() {
		if ( closed || shown >= cfg.limit || ! items.length ) {
			return;
		}
		var it = items[ index % items.length ];
		index++;
		var parts = cfg.parts || {};
		var name = parts.name !== false && it.name ? '<b class="bafw-sn__name">' + esc( it.name ) + '</b>' : '';
		var place = parts.place !== false && it.place ? esc( it.place ) : '';
		var who = name && place ? String( cfg.i18n.from || '%1$s from %2$s' ).replace( '%1$s', name ).replace( '%2$s', place ) : ( name || place );
		if ( ! who && it.who && parts.name !== false ) {
			who = esc( it.who );
		}
		var html = '<a class="bafw-sn__link" href="' + esc( it.url ) + '">';
		if ( parts.image !== false ) {
			html += '<img class="bafw-sn__img" src="' + esc( it.img ) + '" alt="" width="64" height="64">';
		}
		html += '<span class="bafw-sn__text"><span class="bafw-sn__who">' + ( who ? who + ' ' : '' ) + esc( it.label ) + '</span>';
		if ( parts.product !== false ) {
			html += '<strong class="bafw-sn__what">' + esc( it.what ) + '</strong>';
		}
		if ( parts.time !== false && it.when ) {
			html += '<span class="bafw-sn__when">' + ( cfg.clock || '' ) + esc( it.when ) + '</span>';
		}
		html += '</span></a><button type="button" class="bafw-sn__close" aria-label="' + esc( cfg.i18n.close ) + '">&times;</button>';
		el.innerHTML = html;
		el.classList.add( 'is-visible' );
		shown++;
		try {
			window.sessionStorage.setItem( KEY, String( shown ) );
		} catch ( e ) {}
		timer = setTimeout( function () {
			el.classList.remove( 'is-visible' );
			timer = setTimeout( next, cfg.gap );
		}, cfg.show );
	}

	window.fetch( cfg.feed, { credentials: 'same-origin' } )
		.then( function ( r ) {
			return r.json();
		} )
		.then( function ( res ) {
			items = res && res.success && res.data && res.data.items ? res.data.items : [];
			if ( ! items.length ) {
				return;
			}
			build();
			timer = setTimeout( next, cfg.delay );
		} )
		.catch( function () {} );
} )();
