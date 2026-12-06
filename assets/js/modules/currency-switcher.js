/**
 * Currency switcher dropdown.
 */
( function () {
	'use strict';
	function close( box ) {
		var btn = box.querySelector( '.bafw-currency__toggle' );
		var menu = box.querySelector( '.bafw-currency__menu' );
		if ( btn && menu ) {
			btn.setAttribute( 'aria-expanded', 'false' );
			menu.hidden = true;
			box.classList.remove( 'is-open' );
		}
	}
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest ? e.target.closest( '.bafw-currency__toggle' ) : null;
		document.querySelectorAll( '.bafw-currency--dropdown.is-open' ).forEach( function ( box ) {
			if ( ! btn || ! box.contains( btn ) ) {
				close( box );
			}
		} );
		if ( ! btn ) {
			return;
		}
		var box = btn.closest( '.bafw-currency' );
		var menu = box.querySelector( '.bafw-currency__menu' );
		var open = 'true' !== btn.getAttribute( 'aria-expanded' );
		btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		menu.hidden = ! open;
		box.classList.toggle( 'is-open', open );
		if ( open ) {
			var first = menu.querySelector( '.is-active' ) || menu.querySelector( 'a' );
			if ( first ) {
				first.focus();
			}
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		var box = e.target.closest ? e.target.closest( '.bafw-currency--dropdown.is-open' ) : null;
		if ( ! box ) {
			return;
		}
		var links = Array.prototype.slice.call( box.querySelectorAll( '.bafw-currency__menu a' ) );
		var i = links.indexOf( document.activeElement );
		if ( 'Escape' === e.key ) {
			close( box );
			box.querySelector( '.bafw-currency__toggle' ).focus();
		} else if ( 'ArrowDown' === e.key && links.length ) {
			e.preventDefault();
			links[ ( i + 1 ) % links.length ].focus();
		} else if ( 'ArrowUp' === e.key && links.length ) {
			e.preventDefault();
			links[ ( i - 1 + links.length ) % links.length ].focus();
		}
	} );
} )();
