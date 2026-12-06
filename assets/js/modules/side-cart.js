/**
 * Side cart.
 */
( function ( $ ) {
	'use strict';
	var cfg = window.bafwSideCart;
	if ( ! cfg ) {
		return;
	}
	var $sc;
	var lastFocus;

	function setBody( data ) {
		if ( ! data ) {
			return;
		}
		$sc.find( '.bafw-sc__body' ).html( data.html );
		$( '[data-bafw-count="cart"]' ).text( data.count );
		$( document.body ).trigger( 'bafw:side-cart-updated', [ $sc ] );
		if ( data.message && window.bafwUtil ) {
			window.bafwUtil.toast( data.message );
		}
	}

	function load() {
		$sc.addClass( 'is-loading' );
		return $.get( cfg.html ).done( function ( res ) {
			if ( res && res.success ) {
				setBody( res.data );
			}
		} ).always( function () {
			$sc.removeClass( 'is-loading' );
		} );
	}

	function open() {
		lastFocus = document.activeElement;
		$sc.removeAttr( 'hidden' );
		window.requestAnimationFrame( function () {
			$sc.addClass( 'is-open' );
		} );
		$( 'html' ).addClass( 'bafw-sc-open' );
		$sc.find( '.bafw-sc__panel' ).trigger( 'focus' );
		load();
	}

	function close() {
		$sc.removeClass( 'is-open' );
		$( 'html' ).removeClass( 'bafw-sc-open' );
		setTimeout( function () {
			$sc.attr( 'hidden', 'hidden' );
		}, 250 );
		if ( lastFocus && lastFocus.focus ) {
			lastFocus.focus();
		}
	}

	function setQty( $item, qty ) {
		$item.addClass( 'is-busy' );
		$.post( cfg.qty, { key: $item.data( 'key' ), qty: qty, nonce: cfg.nonce } ).done( function ( res ) {
			if ( res && res.success ) {
				setBody( res.data );
				$( document.body ).trigger( 'wc_fragment_refresh' );
			}
		} ).always( function () {
			$item.removeClass( 'is-busy' );
		} );
	}

	$( function () {
		$sc = $( '.bafw-sc' );
		if ( ! $sc.length ) {
			return;
		}
		$( document ).on( 'click', '.bafw-open-cart', function ( e ) {
			e.preventDefault();
			open();
		} );
		$sc.on( 'click', '[data-bafw-sc-close]', function ( e ) {
			e.preventDefault();
			close();
		} );
		$( document ).on( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && $sc.hasClass( 'is-open' ) ) {
				close();
			}
		} );
		$sc.on( 'click', '.bafw-sc__plus, .bafw-sc__minus, .bafw-sc__remove', function ( e ) {
			e.preventDefault();
			var $btn = $( this );
			var $item = $btn.closest( '.bafw-sc__item' );
			var qty = parseInt( $item.find( '.bafw-sc__num' ).text(), 10 ) || 0;
			if ( $btn.hasClass( 'bafw-sc__remove' ) ) {
				qty = 0;
			} else {
				qty += $btn.hasClass( 'bafw-sc__plus' ) ? 1 : -1;
			}
			setQty( $item, Math.max( 0, qty ) );
		} );

		var onAdded = function () {
			if ( cfg.autoOpen ) {
				if ( window.bafwModal && window.bafwModal.isOpen && window.bafwModal.isOpen() ) {
					window.bafwModal.close();
				}
				open();
			} else {
				$.get( cfg.html ).done( function ( res ) {
					if ( res && res.success ) {
						$( '[data-bafw-count="cart"]' ).text( res.data.count );
					}
				} );
			}
		};
		$( document.body ).on( 'added_to_cart', onAdded );
		document.body.addEventListener( 'wc-blocks_added_to_cart', onAdded );
	} );
} )( jQuery );
