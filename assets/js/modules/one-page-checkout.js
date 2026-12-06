/**
 * One Page Checkout.
 */
( function ( $ ) {
	'use strict';
	var cfg = window.bafwOpc || {};

	function post( url, data, $btn ) {
		$btn.prop( 'disabled', true ).addClass( 'loading' );
		$.post( url, data )
			.always( function () {
				var target = window.location.href.split( '#' )[ 0 ];
				window.location.href = target + ( target.indexOf( '?' ) === -1 ? '?' : '&' ) + 'bafw-opc=' + Date.now() + '#bafw-opc';
			} );
	}

	$( document ).on( 'click', '.bafw-opc__add', function ( e ) {
		e.preventDefault();
		post( cfg.addUrl, { product_id: $( this ).data( 'product' ), quantity: 1 }, $( this ) );
	} );

	$( document ).on( 'click', '.bafw-opc__remove', function ( e ) {
		e.preventDefault();
		post( cfg.removeUrl, { cart_item_key: $( this ).data( 'key' ) }, $( this ) );
	} );

	// Changing the cart elsewhere on the page refreshes the order review.
	$( document.body ).on( 'added_to_cart removed_from_cart', function () {
		$( document.body ).trigger( 'update_checkout' );
	} );
} )( jQuery );
