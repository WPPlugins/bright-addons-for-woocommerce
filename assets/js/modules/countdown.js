/**
 * Sale countdown.
 */
( function () {
	'use strict';
	var t = window.bafwCountdown || { d: 'd', h: 'h', m: 'm', s: 's', days: 'Days', hours: 'Hours', mins: 'Minutes', secs: 'Seconds' };
	function pad( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}
	function unit( n, label ) {
		return '<span class="bafw-countdown__unit"><b>' + n + '</b><small>' + label + '</small></span>';
	}
	function tick() {
		document.querySelectorAll( '.bafw-countdown[data-end]' ).forEach( function ( el ) {
			var left = parseInt( el.getAttribute( 'data-end' ), 10 ) - Date.now();
			var out = el.querySelector( '.bafw-countdown__time' );
			if ( left <= 0 ) {
				var ended = el.getAttribute( 'data-ended' );
				if ( ended && out ) {
					el.classList.add( 'is-ended' );
					out.textContent = ended;
				} else {
					el.style.display = 'none';
				}
				el.removeAttribute( 'data-end' );
				return;
			}
			var d = Math.floor( left / 864e5 );
			var h = Math.floor( ( left % 864e5 ) / 36e5 );
			var m = Math.floor( ( left % 36e5 ) / 6e4 );
			var s = Math.floor( ( left % 6e4 ) / 1e3 );
			if ( ! out ) {
				return;
			}
			if ( el.classList.contains( 'bafw-countdown--inline' ) ) {
				out.innerHTML = ( d ? '<b>' + d + '</b>' + t.d + ' ' : '' ) + '<b>' + pad( h ) + '</b>' + t.h + ' <b>' + pad( m ) + '</b>' + t.m + ' <b>' + pad( s ) + '</b>' + t.s;
			} else {
				out.innerHTML = unit( pad( d ), t.days ) + unit( pad( h ), t.hours ) + unit( pad( m ), t.mins ) + unit( pad( s ), t.secs );
			}
		} );
	}
	tick();
	setInterval( tick, 1000 );
} )();
